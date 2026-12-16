<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Páginas de tarefas e trabalho por setor no grupo Gestão de Projetos.
 * ViewAllDepartmentWork fica sem ACL copiada: só super administrador até o PMO atribuir.
 */
final class RegisterProjWorkPages extends AbstractMigration
{
    private const PAGES = [
        [
            'controller' => 'ListMyTasks',
            'url' => 'list-my-tasks',
            'name' => 'Minhas atividades',
            'obs' => 'Tarefas atribuídas ao usuário logado, com ou sem projeto.',
            'copy_from' => 'ListProjects',
        ],
        [
            'controller' => 'ListDepartmentWork',
            'url' => 'list-department-work',
            'name' => 'Trabalho do setor',
            'obs' => 'Lista de tarefas do departamento do usuário.',
            'copy_from' => 'ListProjects',
        ],
        [
            'controller' => 'CreateTask',
            'url' => 'create-task',
            'name' => 'Cadastrar tarefa',
            'obs' => 'Cria tarefa avulsa ou vinculada a projeto e etapa.',
            'copy_from' => 'ListProjects',
        ],
        [
            'controller' => 'UpdateTask',
            'url' => 'update-task',
            'name' => 'Editar tarefa',
            'obs' => 'Atualiza tarefa, checklist, dependência e comentários.',
            'copy_from' => 'ListProjects',
        ],
        [
            'controller' => 'DeleteTask',
            'url' => 'delete-task',
            'name' => 'Apagar tarefa',
            'obs' => 'Exclui uma tarefa de trabalho.',
            'copy_from' => 'DeleteProject',
        ],
        [
            'controller' => 'KanbanDepartmentWork',
            'url' => 'kanban-department-work',
            'name' => 'Quadro do setor',
            'obs' => 'Kanban das tarefas do departamento por status.',
            'copy_from' => 'ListProjects',
        ],
        [
            'controller' => 'DepartmentWorkPanel',
            'url' => 'department-work-panel',
            'name' => 'Painel do setor',
            'obs' => 'Contagem, atrasos e carga por responsável do departamento.',
            'copy_from' => 'ListProjects',
        ],
        [
            'controller' => 'MoveTaskStatus',
            'url' => 'move-task-status',
            'name' => 'Mover status da tarefa',
            'obs' => 'Endpoint do quadro para alterar o status da tarefa.',
            'copy_from' => 'ListProjects',
        ],
        [
            'controller' => 'ViewAllDepartmentWork',
            'url' => 'view-all-department-work',
            'name' => 'Ver trabalho de todos os setores',
            'obs' => 'Permissão para listar e filtrar tarefas de qualquer departamento. Sem esta página, o usuário vê só o próprio setor.',
            'copy_from' => '',
        ],
    ];

    public function up(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $conn = $this->getAdapter()->getConnection();

        $ref = $this->fetchRow(
            "SELECT id, adms_groups_page_id AS gid FROM adms_pages WHERE controller = 'ListProjects' LIMIT 1"
        );
        if (!$ref) {
            return;
        }
        $gid = (int) $ref['gid'];

        foreach (self::PAGES as $page) {
            $existing = $this->fetchRow(
                'SELECT id FROM adms_pages WHERE controller = ' . $conn->quote($page['controller']) . ' LIMIT 1'
            );
            if (!$existing) {
                $this->execute(
                    'INSERT INTO adms_pages
                        (name, controller, controller_url, directory, obs, public_page, default_page, page_status,
                         adms_packages_page_id, adms_groups_page_id, created_at, updated_at)
                     VALUES ('
                    . $conn->quote($page['name']) . ', '
                    . $conn->quote($page['controller']) . ', '
                    . $conn->quote($page['url']) . ', '
                    . $conn->quote('projects') . ', '
                    . $conn->quote($page['obs']) . ', '
                    . '0, 0, 1, 1, '
                    . $gid . ', '
                    . $conn->quote($now) . ', '
                    . $conn->quote($now)
                    . ')'
                );
            }

            $copyFrom = (string) ($page['copy_from'] ?? '');
            if ($copyFrom === '' || !$this->hasTable('adms_access_levels_pages')) {
                continue;
            }

            $source = $this->fetchRow(
                'SELECT id FROM adms_pages WHERE controller = ' . $conn->quote($copyFrom) . ' LIMIT 1'
            );
            $row = $this->fetchRow(
                'SELECT id FROM adms_pages WHERE controller = ' . $conn->quote($page['controller']) . ' LIMIT 1'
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

        $this->bumpMenuCache();
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $conn = $this->getAdapter()->getConnection();
        foreach (self::PAGES as $page) {
            $row = $this->fetchRow(
                'SELECT id FROM adms_pages WHERE controller = ' . $conn->quote($page['controller']) . ' LIMIT 1'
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
        $this->bumpMenuCache();
    }

    private function bumpMenuCache(): void
    {
        $cacheDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'system';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents(
            $cacheDir . DIRECTORY_SEPARATOR . 'menu_permission_version.txt',
            (string) time()
        );
    }
}
