<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoClassificacao extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_documents') || $this->table('adms_documents')->hasColumn('classificacao')) {
            return;
        }

        $this->table('adms_documents')
            ->addColumn('classificacao', 'string', [
                'limit' => 20,
                'null' => false,
                'default' => 'nao_controlado',
                'after' => 'active',
            ])
            ->update();
    }

    public function down(): void
    {
        if ($this->hasTable('adms_documents') && $this->table('adms_documents')->hasColumn('classificacao')) {
            $this->table('adms_documents')->removeColumn('classificacao')->update();
        }
    }
}
