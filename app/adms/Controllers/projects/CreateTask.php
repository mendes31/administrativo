<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\UsersRepository;
use App\adms\Models\Repository\projects\ProjProjectStagesRepository;
use App\adms\Models\Repository\projects\ProjProjectsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Models\Services\ProjTaskWriter;
use App\adms\Views\Services\LoadViewService;

class CreateTask
{
    private array|string|null $data = null;

    public function index(): void
    {
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];
        if ($this->data['form'] === []) {
            $this->data['form'] = [
                'project_id' => $_GET['project_id'] ?? '',
                'proj_project_stage_id' => $_GET['stage_id'] ?? '',
                'return_to' => $_GET['return_to'] ?? '',
                'priority' => 'MEDIA',
                'status' => 'A_FAZER',
                'assignee_user_id' => ProjTaskAccess::userId(),
                'department_id' => (int) ($_GET['department_id'] ?? 0) > 0
                    ? (int) $_GET['department_id']
                    : ProjTaskAccess::departmentId(),
            ];
        }

        if (!empty($this->data['form']['csrf_token'])
            && CSRFHelper::validateCSRFToken('form_create_task', $this->data['form']['csrf_token'])) {
            $this->create();

            return;
        }

        $this->view();
    }

    private function view(): void
    {
        $usersRepo = new UsersRepository();
        $this->data['listUsers'] = $usersRepo->getAllUsersForSelect();
        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $this->data['listProjects'] = (new ProjProjectsRepository())->getAllForSelect();
        $this->data['seesAllDepartments'] = ProjTaskAccess::seesAllDepartments();
        $projectId = (int) ($this->data['form']['project_id'] ?? 0);
        $this->data['projectStages'] = $projectId > 0
            ? (new ProjProjectStagesRepository())->getByProject($projectId)
            : [];
        $stageId = (int) ($this->data['form']['proj_project_stage_id'] ?? 0);
        $departmentId = (int) ($this->data['form']['department_id'] ?? 0);
        if ($departmentId <= 0) {
            $departmentId = ProjTaskAccess::departmentId();
        }
        $catalog = new ProjWorkCatalogRepository();
        $this->data['workStatuses'] = $catalog->statuses($departmentId);
        $this->data['workLists'] = $catalog->lists($departmentId);
        $this->data['workFields'] = $catalog->fields($departmentId);
        $this->data['fieldValues'] = is_array($this->data['form']['custom_field'] ?? null) ? $this->data['form']['custom_field'] : [];
        $this->data['followerIds'] = is_array($this->data['form']['follower_user_ids'] ?? null)
            ? array_map('intval', $this->data['form']['follower_user_ids'])
            : [];
        $this->data['followerCandidates'] = $usersRepo->listActiveUsersWithProjectAccess();
        $this->data['dependencyOptions'] = (new ProjTasksRepository())->listDependencyOptions(
            0,
            $stageId > 0 ? $stageId : null,
            $projectId > 0 ? $projectId : null,
            $departmentId
        );

        $pageElements = [
            'title_head' => 'Cadastrar tarefa',
            'menu' => ProjTaskAccess::originMenu((string) ($this->data['form']['return_to'] ?? '')),
            'buttonPermission' => ['ListMyTasks', 'ListDepartmentWork', 'CreateTask'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));

        $loadView = new LoadViewService('adms/Views/projects/tasks/create', $this->data);
        $loadView->loadView();
    }

    private function create(): void
    {
        $form = $this->data['form'] ?? [];
        $built = ProjTaskWriter::build($form);
        if (!$built['ok']) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>" . htmlspecialchars($built['error']) . '</div>';
            $this->view();

            return;
        }

        $repo = new ProjTasksRepository();
        $newId = $repo->create($built['data']);
        if (!$newId) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Erro ao cadastrar a tarefa.</div>";
            $this->view();

            return;
        }

        $lines = preg_split('/\r\n|\r|\n/', (string) ($form['checklist_lines'] ?? '')) ?: [];
        $repo->replaceChecklist((int) $newId, ProjTaskHelper::checklistFromLines($lines));
        $catalog = new ProjWorkCatalogRepository();
        $followers = is_array($form['follower_user_ids'] ?? null) ? array_map('intval', $form['follower_user_ids']) : [];
        $catalog->setFollowers((int) $newId, (new UsersRepository())->filterActiveProjectUserIds($followers));
        $catalog->saveFieldValues((int) $newId, (int) $built['data']['department_id'], is_array($form['custom_field'] ?? null) ? $form['custom_field'] : []);
        ProjTaskWriter::notifyAssigned((int) $newId, (string) $built['data']['title'], (int) $built['data']['assignee_user_id'], 0);

        $_SESSION['msg'] = "<div class='alert alert-success' role='alert'>Tarefa cadastrada.</div>";
        $projectId = (int) ($built['data']['project_id'] ?? 0);
        if (($form['return_to'] ?? '') === 'project' && $projectId > 0) {
            header('Location: ' . $_ENV['URL_ADM'] . 'update-project/' . $projectId . '?tab=etapas');

            return;
        }
        $returnTo = (string) ($form['return_to'] ?? '');
        $back = match ($returnTo) {
            'board' => 'list-department-work',
            'kanban' => 'kanban-department-work',
            'panel' => 'department-work-panel',
            'mine' => 'list-my-tasks',
            default => '',
        };
        if ($back !== '') {
            header('Location: ' . $_ENV['URL_ADM'] . $back);

            return;
        }
        header('Location: ' . $_ENV['URL_ADM'] . 'update-task/' . (int) $newId);
    }
}
