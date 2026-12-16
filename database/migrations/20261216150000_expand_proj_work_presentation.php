<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Quadro configurável, fluxo e carga para apresentação do trabalho por setor.
 * Continua em proj_tasks. Não cria um esquema paralelo.
 */
final class ExpandProjWorkPresentation extends AbstractMigration
{
    private const PAGES = [
        ['ConfigureDepartmentWork', 'configure-department-work', 'Configurar trabalho do setor', 'Listas, status, campos e automações do setor.'],
        ['RequestDepartmentWork', 'request-department-work', 'Solicitar ao setor', 'Abre uma solicitação na fila do setor, sem escolher responsável.'],
        ['DepartmentWorkload', 'department-workload', 'Carga do setor', 'Horas previstas e lançadas por pessoa.'],
        ['ProjectGantt', 'project-gantt', 'Gantt do projeto', 'Linha do tempo das etapas e tarefas do projeto.'],
    ];

    public function up(): void
    {
        $this->lists();
        $this->statuses();
        $this->taskColumns();
        $this->followers();
        $this->fields();
        $this->timeEntries();
        $this->statusLog();
        $this->automations();
        $this->pages();
    }

    public function down(): void
    {
        foreach ([
            'proj_work_automations',
            'proj_task_status_log',
            'proj_task_time_entries',
            'proj_custom_field_values',
            'proj_custom_fields',
            'proj_task_followers',
            'proj_work_statuses',
        ] as $table) {
            if ($this->hasTable($table)) {
                $this->table($table)->drop()->save();
            }
        }
        if ($this->hasTable('proj_tasks')) {
            $table = $this->table('proj_tasks');
            foreach (['list_id', 'class_of_service', 'blocked_reason', 'start_date', 'estimated_hours', 'recurrence_every'] as $column) {
                if ($table->hasColumn($column)) {
                    if ($column === 'list_id') {
                        $this->dropForeignKeyIfExists('proj_tasks', 'list_id');
                    }
                    $table->removeColumn($column);
                }
            }
            $table->update();
        }
        if ($this->hasTable('proj_work_lists')) {
            $this->table('proj_work_lists')->drop()->save();
        }
        $this->dropPages();
    }

    private function lists(): void
    {
        if ($this->hasTable('proj_work_lists')) {
            return;
        }
        $this->table('proj_work_lists')
            ->addColumn('department_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('kind', 'string', ['limit' => 20, 'null' => false, 'default' => 'ROTINA'])
            ->addColumn('position', 'integer', ['null' => false, 'default' => 1])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['department_id'])
            ->addForeignKey('department_id', 'adms_departments', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }

    private function statuses(): void
    {
        if ($this->hasTable('proj_work_statuses')) {
            return;
        }
        $this->table('proj_work_statuses')
            ->addColumn('department_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('code', 'string', ['limit' => 40, 'null' => false])
            ->addColumn('label', 'string', ['limit' => 80, 'null' => false])
            ->addColumn('color', 'string', ['limit' => 20, 'null' => false, 'default' => '#c4c4c4'])
            ->addColumn('category', 'string', ['limit' => 20, 'null' => false, 'default' => 'ABERTO'])
            ->addColumn('position', 'integer', ['null' => false, 'default' => 1])
            ->addColumn('wip_limit', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('wip_enforce', 'boolean', ['default' => false])
            ->addIndex(['department_id', 'code'], ['unique' => true, 'name' => 'uq_proj_work_status'])
            ->addForeignKey('department_id', 'adms_departments', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }

    private function taskColumns(): void
    {
        if (!$this->hasTable('proj_tasks')) {
            return;
        }
        $table = $this->table('proj_tasks');
        if ($table->hasColumn('status')) {
            $table->changeColumn('status', 'string', [
                'limit' => 40,
                'null' => false,
                'default' => 'A_FAZER',
            ]);
        }
        if (!$table->hasColumn('list_id')) {
            $table->addColumn('list_id', 'integer', ['signed' => false, 'null' => true, 'after' => 'department_id']);
        }
        if (!$table->hasColumn('class_of_service')) {
            $table->addColumn('class_of_service', 'string', [
                'limit' => 20,
                'null' => false,
                'default' => 'PADRAO',
            ]);
        }
        if (!$table->hasColumn('blocked_reason')) {
            $table->addColumn('blocked_reason', 'text', ['null' => true]);
        }
        if (!$table->hasColumn('start_date')) {
            $table->addColumn('start_date', 'date', ['null' => true]);
        }
        if (!$table->hasColumn('estimated_hours')) {
            $table->addColumn('estimated_hours', 'decimal', ['precision' => 8, 'scale' => 2, 'null' => true]);
        }
        if (!$table->hasColumn('recurrence_every')) {
            $table->addColumn('recurrence_every', 'string', ['limit' => 20, 'null' => true]);
        }
        $table->update();

        $table = $this->table('proj_tasks');
        if ($table->hasColumn('list_id') && !$this->foreignKeyExists('proj_tasks', 'list_id')) {
            $table->addIndex(['list_id'])
                ->addForeignKey('list_id', 'proj_work_lists', 'id', ['delete' => 'SET NULL', 'update' => 'CASCADE'])
                ->update();
        }
    }

    private function followers(): void
    {
        if ($this->hasTable('proj_task_followers')) {
            return;
        }
        $this->table('proj_task_followers')
            ->addColumn('task_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('user_id', 'integer', ['signed' => false, 'null' => false])
            ->addIndex(['task_id', 'user_id'], ['unique' => true, 'name' => 'uq_proj_task_follower'])
            ->addIndex(['user_id'])
            ->addForeignKey('task_id', 'proj_tasks', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->addForeignKey('user_id', 'adms_users', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }

    private function fields(): void
    {
        if (!$this->hasTable('proj_custom_fields')) {
            $this->table('proj_custom_fields')
                ->addColumn('department_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('name', 'string', ['limit' => 80, 'null' => false])
                ->addColumn('field_type', 'string', ['limit' => 20, 'null' => false, 'default' => 'TEXTO'])
                ->addColumn('options', 'text', ['null' => true])
                ->addColumn('position', 'integer', ['null' => false, 'default' => 1])
                ->addIndex(['department_id'])
                ->addForeignKey('department_id', 'adms_departments', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
                ->create();
        }
        if (!$this->hasTable('proj_custom_field_values')) {
            $this->table('proj_custom_field_values')
                ->addColumn('field_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('task_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('value', 'text', ['null' => true])
                ->addIndex(['field_id', 'task_id'], ['unique' => true, 'name' => 'uq_proj_field_value'])
                ->addForeignKey('field_id', 'proj_custom_fields', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
                ->addForeignKey('task_id', 'proj_tasks', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
                ->create();
        }
    }

    private function timeEntries(): void
    {
        if ($this->hasTable('proj_task_time_entries')) {
            return;
        }
        $this->table('proj_task_time_entries')
            ->addColumn('task_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('user_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('work_date', 'date', ['null' => false])
            ->addColumn('hours', 'decimal', ['precision' => 8, 'scale' => 2, 'null' => false])
            ->addColumn('note', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['task_id'])
            ->addIndex(['user_id', 'work_date'])
            ->addForeignKey('task_id', 'proj_tasks', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->addForeignKey('user_id', 'adms_users', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }

    private function statusLog(): void
    {
        if ($this->hasTable('proj_task_status_log')) {
            return;
        }
        $this->table('proj_task_status_log')
            ->addColumn('task_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('from_status', 'string', ['limit' => 40, 'null' => true])
            ->addColumn('to_status', 'string', ['limit' => 40, 'null' => false])
            ->addColumn('user_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['task_id', 'created_at'])
            ->addForeignKey('task_id', 'proj_tasks', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->addForeignKey('user_id', 'adms_users', 'id', ['delete' => 'SET NULL', 'update' => 'CASCADE'])
            ->create();
    }

    private function automations(): void
    {
        if ($this->hasTable('proj_work_automations')) {
            return;
        }
        $this->table('proj_work_automations')
            ->addColumn('department_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('when_status', 'string', ['limit' => 40, 'null' => false])
            ->addColumn('action_type', 'string', ['limit' => 40, 'null' => false])
            ->addColumn('action_user_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('active', 'boolean', ['default' => true])
            ->addIndex(['department_id', 'when_status'])
            ->addForeignKey('department_id', 'adms_departments', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->addForeignKey('action_user_id', 'adms_users', 'id', ['delete' => 'SET NULL', 'update' => 'CASCADE'])
            ->create();
    }

    private function pages(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $conn = $this->getAdapter()->getConnection();
        $ref = $this->fetchRow(
            "SELECT id, adms_groups_page_id AS gid FROM adms_pages WHERE controller = 'ListProjects' LIMIT 1"
        );
        if (!$ref) {
            return;
        }
        $gid = (int) $ref['gid'];
        $now = date('Y-m-d H:i:s');
        foreach (self::PAGES as [$controller, $url, $name, $obs]) {
            $existing = $this->fetchRow(
                'SELECT id FROM adms_pages WHERE controller = ' . $conn->quote($controller) . ' LIMIT 1'
            );
            if (!$existing) {
                $this->execute(
                    'INSERT INTO adms_pages
                        (name, controller, controller_url, directory, obs, public_page, default_page, page_status,
                         adms_packages_page_id, adms_groups_page_id, created_at, updated_at)
                     VALUES ('
                    . $conn->quote($name) . ', '
                    . $conn->quote($controller) . ', '
                    . $conn->quote($url) . ', '
                    . $conn->quote('projects') . ', '
                    . $conn->quote($obs) . ', '
                    . '0, 0, 1, 1, '
                    . $gid . ', '
                    . $conn->quote($now) . ', '
                    . $conn->quote($now)
                    . ')'
                );
            }
            if (!$this->hasTable('adms_access_levels_pages')) {
                continue;
            }
            $source = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'ListProjects' LIMIT 1");
            $row = $this->fetchRow(
                'SELECT id FROM adms_pages WHERE controller = ' . $conn->quote($controller) . ' LIMIT 1'
            );
            if (!$source || !$row) {
                continue;
            }
            $sourceId = (int) $source['id'];
            $pageId = (int) $row['id'];
            $this->execute(
                "INSERT INTO adms_access_levels_pages (permission, adms_access_level_id, adms_page_id, created_at, updated_at)
                 SELECT alp.permission, alp.adms_access_level_id, {$pageId}, "
                . $conn->quote($now) . ', ' . $conn->quote($now) . "
                 FROM adms_access_levels_pages alp
                 WHERE alp.adms_page_id = {$sourceId}
                   AND NOT EXISTS (
                       SELECT 1 FROM adms_access_levels_pages x
                       WHERE x.adms_access_level_id = alp.adms_access_level_id
                         AND x.adms_page_id = {$pageId}
                   )"
            );
        }
        $cacheDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'system';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents($cacheDir . DIRECTORY_SEPARATOR . 'menu_permission_version.txt', (string) time());
    }

    private function dropPages(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $conn = $this->getAdapter()->getConnection();
        foreach (self::PAGES as [$controller]) {
            $row = $this->fetchRow(
                'SELECT id FROM adms_pages WHERE controller = ' . $conn->quote($controller) . ' LIMIT 1'
            );
            if (!$row) {
                continue;
            }
            $pid = (int) $row['id'];
            if ($this->hasTable('adms_access_levels_pages')) {
                $this->execute("DELETE FROM adms_access_levels_pages WHERE adms_page_id = {$pid}");
            }
            $this->execute("DELETE FROM adms_pages WHERE id = {$pid}");
        }
    }

    private function foreignKeyExists(string $table, string $column): bool
    {
        $rows = $this->fetchAll(
            "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}'
               AND COLUMN_NAME = '{$column}' AND REFERENCED_TABLE_NAME IS NOT NULL"
        );

        return $rows !== [];
    }

    private function dropForeignKeyIfExists(string $table, string $column): void
    {
        $rows = $this->fetchAll(
            "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}'
               AND COLUMN_NAME = '{$column}' AND REFERENCED_TABLE_NAME IS NOT NULL"
        );
        foreach ($rows as $row) {
            $name = (string) ($row['CONSTRAINT_NAME'] ?? '');
            if ($name !== '') {
                $this->execute("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
            }
        }
    }
}
