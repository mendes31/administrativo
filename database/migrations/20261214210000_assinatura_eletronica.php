<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AssinaturaEletronica extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_signatures')) {
            $this->table('adms_signatures')
                ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('usuario_nome', 'string', ['limit' => 150, 'null' => false])
                ->addColumn('significado', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('tabela', 'string', ['limit' => 64, 'null' => false])
                ->addColumn('registro_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('conteudo_hash', 'string', ['limit' => 64, 'null' => false])
                ->addColumn('ip', 'string', ['limit' => 45, 'null' => false])
                ->addColumn('texto', 'string', ['limit' => 255, 'null' => false])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['tabela', 'registro_id'], ['name' => 'idx_signatures_registro'])
                ->create();
        }

        if ($this->hasTable('adms_documents') && !$this->table('adms_documents')->hasColumn('arquivo_hash')) {
            $this->table('adms_documents')
                ->addColumn('arquivo_hash', 'string', ['limit' => 64, 'null' => true])
                ->update();
        }
        $this->preencherHashExistente();

        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = :status,
                 evidence = :evidence,
                 done_at = IF(:status_feito = 'feito', COALESCE(done_at, NOW()), NULL),
                 updated_at = NOW()
             WHERE code = :code"
        );
        foreach ([
            [
                'C1',
                'feito',
                'Cada assinatura pede a senha de quem está logado; a senha não é gravada. O registro em adms_signatures guarda significado, hash do conteúdo, IP e horário. O ciclo do documento e a leitura usam elaborado, revisado, aprovado, verificado, ciente e tornado obsoleto. Liberado permanece disponível no serviço.',
            ],
            [
                'DOC-D1',
                'em_andamento',
                'Cada passagem do ciclo grava assinatura com significado e hash. A senha não é gravada. Aprovar torna obsoleta a vigente anterior. A revisão aprovada nesta tela não se edita. Documento vigente anterior a esta regra continua editável até alguém aprovar. Quem elaborou ainda pode aprovar o mesmo registro (C3).',
            ],
            [
                'DOC-D3',
                'feito',
                'O arquivo fica em storage/private/documentos e não é entregue ao navegador. A aprovação grava o SHA-256 do arquivo publicado em adms_documents.arquivo_hash e na assinatura.',
            ],
            [
                'DOC-D8',
                'em_andamento',
                'Ao ficar vigente, cada colaborador ativo do cargo obrigatório ganha pendência de leitura. Confirmar grava assinatura com significado Ciente e hash do arquivo. A senha não é gravada. O treinamento da matriz ainda não abre sozinho.',
            ],
        ] as [$code, $status, $evidence]) {
            $stmt->execute([
                'code' => $code,
                'status' => $status,
                'evidence' => $evidence,
                'status_feito' => $status,
            ]);
        }
    }

    private function preencherHashExistente(): void
    {
        if (!$this->hasTable('adms_documents')) {
            return;
        }
        $docs = $this->fetchAll("SELECT id, arquivo_caminho FROM adms_documents WHERE arquivo_caminho IS NOT NULL AND arquivo_caminho <> ''");
        if (!is_array($docs)) {
            return;
        }
        $upd = $this->getAdapter()->getConnection()->prepare(
            'UPDATE adms_documents SET arquivo_hash = :hash WHERE id = :id AND (arquivo_hash IS NULL OR arquivo_hash = \'\')'
        );
        $raiz = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR;
        foreach ($docs as $doc) {
            $relativo = str_replace('\\', '/', trim((string) ($doc['arquivo_caminho'] ?? '')));
            if ($relativo === '' || str_contains($relativo, '..') || !str_starts_with($relativo, 'documentos/')) {
                continue;
            }
            $caminho = $raiz . str_replace('/', DIRECTORY_SEPARATOR, $relativo);
            if (!is_file($caminho)) {
                continue;
            }
            $hash = hash_file('sha256', $caminho);
            if (!is_string($hash) || strlen($hash) !== 64) {
                continue;
            }
            $upd->execute([
                'hash' => $hash,
                'id' => (int) $doc['id'],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->hasTable('adms_signatures')) {
            $this->table('adms_signatures')->drop()->save();
        }
        if ($this->hasTable('adms_documents') && $this->table('adms_documents')->hasColumn('arquivo_hash')) {
            $this->table('adms_documents')->removeColumn('arquivo_hash')->update();
        }
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $this->execute(
            "UPDATE adms_rdc658_items
             SET status = 'pendente', evidence = NULL, done_at = NULL, updated_at = NOW()
             WHERE code = 'C1'"
        );
    }
}
