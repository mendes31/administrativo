<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\UsersRepository;
use App\adms\Models\Repository\projects\ProjProjectsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Views\Services\LoadViewService;

class ListDepartmentWork
{
    private array|string|null $data = null;

    public function index(): void
    {
        $departmentId = ProjTaskAccess::departmentFilter(isset($_GET['department_id']) ? (string) $_GET['department_id'] : null);
        $filters = [
            'department_id' => $departmentId ?? '',
            'status' => $_GET['status'] ?? '',
            'assignee_user_id' => $_GET['assignee_user_id'] ?? '',
            'project_id' => $_GET['project_id'] ?? '',
            'q' => $_GET['q'] ?? '',
            'due_from' => $_GET['due_from'] ?? '',
            'due_to' => $_GET['due_to'] ?? '',
            'overdue' => $_GET['overdue'] ?? '',
            'list_id' => $_GET['list_id'] ?? '',
        ];

        $repoFilters = $filters;
        if ($departmentId === null) {
            unset($repoFilters['department_id']);
        } else {
            $repoFilters['department_id'] = $departmentId;
        }

        $tasks = [];
        if ($departmentId !== 0) {
            $tasks = (new ProjTasksRepository())->listForBoard($repoFilters);
        }

        $this->data['tasks'] = $tasks;
        $this->data['filters'] = $filters;
        $this->data['department_choice'] = ProjTaskAccess::seesAllDepartments()
            ? (($_GET['department_id'] ?? '') !== '' ? (string) $_GET['department_id'] : (string) (ProjTaskAccess::departmentId() ?: 'all'))
            : (string) ProjTaskAccess::departmentId();
        $this->data['seesAllDepartments'] = ProjTaskAccess::seesAllDepartments();
        $this->data['missingDepartment'] = $departmentId === 0;
        $this->data['currentUserId'] = ProjTaskAccess::userId();
        $this->data['moveCsrf'] = CSRFHelper::generateCSRFToken('form_move_task');
        $this->data['listUsers'] = (new UsersRepository())->getAllUsersForSelect();
        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $this->data['listProjects'] = (new ProjProjectsRepository())->getAllForSelect();
        $catalog = new ProjWorkCatalogRepository();
        $this->data['workStatuses'] = $catalog->boardStatuses($departmentId, $tasks);
        $this->data['workLists'] = ($departmentId !== null && $departmentId > 0) ? $catalog->lists($departmentId) : [];

        $pageElements = [
            'title_head' => 'Trabalho do setor',
            'menu' => 'list-department-work',
            'buttonPermission' => [
                'ListMyTasks',
                'ListDepartmentWork',
                'CreateTask',
                'UpdateTask',
                'DeleteTask',
                'KanbanDepartmentWork',
                'DepartmentWorkPanel',
                'ViewAllDepartmentWork',
            ],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));

        $loadView = new LoadViewService('adms/Views/projects/tasks/department', $this->data);
        $loadView->loadView();
    }
}
