<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoCicloFormal extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('adms_documents') && !$this->table('adms_documents')->hasColumn('ciclo_formal')) {
            $this->table('adms_documents')
                ->addColumn('ciclo_formal', 'integer', ['limit' => \Phinx\Db\Adapter\MysqlAdapter::INT_TINY, 'signed' => false, 'default' => 0, 'null' => false])
                ->update();
        }
    }

    public function down(): void
    {
        if ($this->hasTable('adms_documents') && $this->table('adms_documents')->hasColumn('ciclo_formal')) {
            $this->table('adms_documents')->removeColumn('ciclo_formal')->update();
        }
    }
}
