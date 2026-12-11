<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * A primeira tentativa criou adms_rdc658_items com section_id INT assinado
 * e falhou na chave estrangeira (id da seção é INT UNSIGNED). A reexecução
 * viu a tabela e não recriou a coluna. Este passo alinha o tipo e cria a FK.
 */
final class FixRdc658ItemsSectionFk extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_rdc658_items') || !$this->hasTable('adms_rdc658_sections')) {
            return;
        }

        $col = $this->fetchRow("SHOW COLUMNS FROM adms_rdc658_items LIKE 'section_id'");
        $type = strtolower((string) ($col['Type'] ?? ''));
        if ($type !== '' && !str_contains($type, 'unsigned')) {
            $this->execute('ALTER TABLE adms_rdc658_items MODIFY section_id INT UNSIGNED NOT NULL');
        }

        $fk = $this->fetchRow(
            "SELECT CONSTRAINT_NAME
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'adms_rdc658_items'
               AND CONSTRAINT_NAME = 'fk_rdc658_items_section'
             LIMIT 1"
        );
        if (!$fk) {
            $this->execute(
                'ALTER TABLE adms_rdc658_items
                 ADD CONSTRAINT fk_rdc658_items_section
                 FOREIGN KEY (section_id) REFERENCES adms_rdc658_sections (id)
                 ON DELETE RESTRICT ON UPDATE CASCADE'
            );
        }
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $fk = $this->fetchRow(
            "SELECT CONSTRAINT_NAME
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'adms_rdc658_items'
               AND CONSTRAINT_NAME = 'fk_rdc658_items_section'
             LIMIT 1"
        );
        if ($fk) {
            $this->execute('ALTER TABLE adms_rdc658_items DROP FOREIGN KEY fk_rdc658_items_section');
        }
    }
}
