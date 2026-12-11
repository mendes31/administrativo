<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Guarda quem incluiu o usuário. A trilha antiga não tinha esse nome.
 */
final class AddCreatedByToAdmsUsers extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_users')) {
            return;
        }

        $table = $this->table('adms_users');
        if (!$table->hasColumn('created_by')) {
            $table->addColumn('created_by', 'integer', [
                'signed' => false,
                'null' => true,
                'default' => null,
                'comment' => 'Usuário que incluiu este cadastro',
                'after' => 'created_at',
            ])->update();
        }

        if (!$this->hasTable('adms_log_alteracoes')) {
            return;
        }

        $this->execute(
            "UPDATE adms_users u
             INNER JOIN (
                SELECT objeto_id, MIN(id) AS log_id
                FROM adms_log_alteracoes
                WHERE tabela = 'adms_users' AND UPPER(tipo_operacao) = 'INSERT'
                GROUP BY objeto_id
             ) primeiro ON primeiro.objeto_id = u.id
             INNER JOIN adms_log_alteracoes l ON l.id = primeiro.log_id
             SET u.created_by = l.usuario_id
             WHERE u.created_by IS NULL AND l.usuario_id > 0"
        );
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_users')) {
            return;
        }
        $table = $this->table('adms_users');
        if ($table->hasColumn('created_by')) {
            $table->removeColumn('created_by')->update();
        }
    }
}
