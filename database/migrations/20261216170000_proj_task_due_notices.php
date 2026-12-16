<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Registro dos avisos de prazo e a página pública da rotina diária.
 */
final class ProjTaskDueNotices extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('proj_task_due_notices')) {
            $this->table('proj_task_due_notices')
                ->addColumn('task_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('kind', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('due_date', 'date', ['null' => false])
                ->addColumn('sent_at', 'datetime', ['null' => false])
                ->addIndex(['task_id', 'kind', 'due_date'], ['unique' => true])
                ->addForeignKey('task_id', 'proj_tasks', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
                ->create();
        }

        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $conn = $this->getAdapter()->getConnection();
        $existing = $this->fetchRow(
            "SELECT id FROM adms_pages WHERE controller = 'ProjTaskDueCron' LIMIT 1"
        );
        if ($existing) {
            return;
        }
        $ref = $this->fetchRow(
            "SELECT adms_groups_page_id AS gid FROM adms_pages WHERE controller = 'ListProjects' LIMIT 1"
        );
        if (!$ref) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->execute(
            'INSERT INTO adms_pages
                (name, controller, controller_url, directory, obs, public_page, default_page, page_status,
                 adms_packages_page_id, adms_groups_page_id, created_at, updated_at)
             VALUES ('
            . $conn->quote('Cron — prazo das tarefas') . ', '
            . $conn->quote('ProjTaskDueCron') . ', '
            . $conn->quote('proj-task-due-cron') . ', '
            . $conn->quote('projects') . ', '
            . $conn->quote('Avisa o responsável no dia anterior ao prazo e no dia do vencimento. Token CRON_PROJ_TASKS_TOKEN.') . ', '
            . '1, 0, 1, 1, '
            . (int) $ref['gid'] . ', '
            . $conn->quote($now) . ', '
            . $conn->quote($now)
            . ')'
        );
    }

    public function down(): void
    {
        if ($this->hasTable('proj_task_due_notices')) {
            $this->table('proj_task_due_notices')->drop()->save();
        }
        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $row = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'ProjTaskDueCron' LIMIT 1");
        if (!$row) {
            return;
        }
        $pid = (int) $row['id'];
        if ($this->hasTable('adms_access_levels_pages')) {
            $this->execute('DELETE FROM adms_access_levels_pages WHERE adms_page_id = ' . $pid);
        }
        $this->execute('DELETE FROM adms_pages WHERE id = ' . $pid . ' LIMIT 1');
    }
}
