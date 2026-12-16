<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoCopiaJustificativa extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_documento_copias')) {
            return;
        }
        $tabela = $this->table('adms_documento_copias');
        if (!$tabela->hasColumn('justificativa')) {
            $tabela->addColumn('justificativa', 'string', ['limit' => 500, 'null' => true, 'after' => 'motivo_emissao']);
        }
        if (!$tabela->hasColumn('impressora')) {
            $tabela->addColumn('impressora', 'string', ['limit' => 191, 'null' => true, 'after' => 'justificativa']);
        }
        $tabela->update();
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_documento_copias')) {
            return;
        }
        $tabela = $this->table('adms_documento_copias');
        if ($tabela->hasColumn('impressora')) {
            $tabela->removeColumn('impressora');
        }
        if ($tabela->hasColumn('justificativa')) {
            $tabela->removeColumn('justificativa');
        }
        $tabela->update();
    }
}
