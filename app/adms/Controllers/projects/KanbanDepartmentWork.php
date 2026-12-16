<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Views\Services\LoadViewService;

class KanbanDepartmentWork
{
    private array|string|null $data = null;

    public function index(): void
    {
        $departmentId = ProjTaskAccess::departmentFilter(isset($_GET['department_id']) ? (string) $_GET['department_id'] : null);
        $filters = [];
        if ($departmentId !== null) {
            $filters['department_id'] = $departmentId;
        }

        $columns = [];
        foreach (array_keys(ProjTaskHelper::STATUSES) as $code) {
            $columns[$code] = [];
        }
        if ($departmentId !== 0) {
            foreach ((new ProjTasksRepository())->listForBoard($filters) as $task) {
                $status = ProjTaskHelper::normalizeStatus((string) ($task['status'] ?? ''));
                $columns[$status][] = $task;
            }
        }

        $this->data['columns'] = $columns;
        $this->data['missingDepartment'] = $departmentId === 0;
        $this->data['seesAllDepartments'] = ProjTaskAccess::seesAllDepartments();
        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $this->data['department_choice'] = ProjTaskAccess::seesAllDepartments()
            ? (($_GET['department_id'] ?? '') !== '' ? (string) $_GET['department_id'] : (string) (ProjTaskAccess::departmentId() ?: 'all'))
            : (string) ProjTaskAccess::departmentId();
        $this->data['moveCsrf'] = CSRFHelper::generateCSRFToken('form_move_task');

        $pageElements = [
            'title_head' => 'Quadro do setor',
            'menu' => 'kanban-department-work',
            'buttonPermission' => [
                'ListMyTasks',
                'ListDepartmentWork',
                'CreateTask',
                'UpdateTask',
                'KanbanDepartmentWork',
                'DepartmentWorkPanel',
            ],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));

        $loadView = new LoadViewService('adms/Views/projects/tasks/kanban', $this->data);
        $loadView->loadView();
    }
}
