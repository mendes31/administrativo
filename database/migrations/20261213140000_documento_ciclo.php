<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoCiclo extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('adms_documents') && !$this->table('adms_documents')->hasColumn('ciclo')) {
            $this->table('adms_documents')
                ->addColumn('ciclo', 'string', ['limit' => 20, 'default' => 'vigente', 'null' => false])
                ->update();
            $this->execute("UPDATE adms_documents SET ciclo = IF(active = 1, 'vigente', 'obsoleto')");
        }

        if (!$this->hasTable('adms_documento_ciclo')) {
            $this->table('adms_documento_ciclo')
                ->addColumn('documento_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('de_ciclo', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('para_ciclo', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('assinatura', 'string', ['limit' => 255, 'null' => false])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['documento_id'])
                ->create();
        }

        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = :status, evidence = :evidence, updated_at = NOW()
             WHERE code = :code"
        );
        $stmt->execute([
            'code' => 'DOC-D1',
            'status' => 'em_andamento',
            'evidence' => 'Documento controlado passa por rascunho, revisão, aprovação, vigente e obsoleto. Cada passagem pede a senha de quem está logado; a senha não é gravada. Vigente e obsoleto não se editam. Aprovar uma revisão nova torna obsoleta a vigente do mesmo código. A assinatura com significado e hash do arquivo continua no item C1.',
        ]);
        $stmt->execute([
            'code' => 'DOC-D5',
            'status' => 'em_andamento',
            'evidence' => 'A via grava setor, justificativa e senha de quem emitiu. Confirmar e recolher pedem a senha de quem está logado; a senha não é gravada. Revisão obsoleta entra na lista de recolhimento mesmo sem mudar o número da revisão.',
        ]);
    }

    public function down(): void
    {
        if ($this->hasTable('adms_documento_ciclo')) {
            $this->table('adms_documento_ciclo')->drop()->save();
        }
        if ($this->hasTable('adms_documents') && $this->table('adms_documents')->hasColumn('ciclo')) {
            $this->table('adms_documents')->removeColumn('ciclo')->update();
        }
    }
}
