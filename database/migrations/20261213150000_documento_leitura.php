<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoLeitura extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_documento_leituras')) {
            $this->table('adms_documento_leituras')
                ->addColumn('documento_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('usuario_nome', 'string', ['limit' => 191, 'null' => false])
                ->addColumn('cargo_id', 'integer', ['signed' => false, 'null' => true])
                ->addColumn('cargo_nome', 'string', ['limit' => 191, 'null' => true])
                ->addColumn('situacao', 'string', ['limit' => 20, 'default' => 'pendente', 'null' => false])
                ->addColumn('assinatura', 'string', ['limit' => 255, 'null' => true])
                ->addColumn('ciente_em', 'datetime', ['null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['documento_id', 'usuario_id'], ['unique' => true])
                ->create();
        }

        if ($this->hasTable('adms_documents') && $this->hasTable('adms_document_positions') && $this->hasTable('adms_users')) {
            $this->execute(
                "INSERT INTO adms_documento_leituras
                    (documento_id, usuario_id, usuario_nome, cargo_id, cargo_nome, situacao, created_at)
                 SELECT d.id, u.id, u.name, p.id, p.name, 'pendente', NOW()
                 FROM adms_documents d
                 INNER JOIN adms_document_positions dp ON dp.adms_document_id = d.id AND dp.mandatory = 1
                 INNER JOIN adms_users u ON u.user_position_id = dp.adms_position_id AND u.status = 'Ativo'
                 INNER JOIN adms_positions p ON p.id = dp.adms_position_id
                 WHERE d.classificacao = 'controlado' AND d.ciclo = 'vigente'
                 AND NOT EXISTS (
                     SELECT 1 FROM adms_documento_leituras l
                     WHERE l.documento_id = d.id AND l.usuario_id = u.id
                 )"
            );
        }

        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = 'em_andamento', evidence = :evidence, updated_at = NOW()
             WHERE code = 'DOC-D8'"
        );
        $stmt->execute([
            'evidence' => 'Ao ficar vigente, cada colaborador ativo do cargo obrigatório ganha pendência de leitura. A confirmação pede a senha de quem lê; a senha não é gravada. A nova revisão herda os cargos. O treinamento da matriz ainda não abre sozinho.',
        ]);
    }

    public function down(): void
    {
        if ($this->hasTable('adms_documento_leituras')) {
            $this->table('adms_documento_leituras')->drop()->save();
        }
    }
}
