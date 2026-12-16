<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoCopiaAssinatura extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('adms_documento_copias')) {
            $tabela = $this->table('adms_documento_copias');
            if (!$tabela->hasColumn('assinatura_recebimento')) {
                $tabela->addColumn('assinatura_recebimento', 'string', ['limit' => 255, 'null' => true]);
            }
            if (!$tabela->hasColumn('assinatura_recolhimento')) {
                $tabela->addColumn('assinatura_recolhimento', 'string', ['limit' => 255, 'null' => true]);
            }
            if (!$tabela->hasColumn('recolhida_em')) {
                $tabela->addColumn('recolhida_em', 'datetime', ['null' => true]);
            }
            if (!$tabela->hasColumn('recolhida_usuario_id')) {
                $tabela->addColumn('recolhida_usuario_id', 'integer', ['signed' => false, 'null' => true]);
            }
            $tabela->update();
        }

        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = 'em_andamento',
                 evidence = :evidence,
                 updated_at = NOW()
             WHERE code = 'D5'"
        );
        $stmt->execute([
            'evidence' => 'A via grava setor, justificativa e senha de quem emitiu. Confirmar e recolher pedem a senha de quem está logado; a senha não é gravada. Falta o ciclo vigente/obsoleto para a lista de recolhimento nascer sozinha.',
        ]);
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_documento_copias')) {
            return;
        }
        $tabela = $this->table('adms_documento_copias');
        foreach (['recolhida_usuario_id', 'recolhida_em', 'assinatura_recolhimento', 'assinatura_recebimento'] as $coluna) {
            if ($tabela->hasColumn($coluna)) {
                $tabela->removeColumn($coluna);
            }
        }
        $tabela->update();
    }
}
