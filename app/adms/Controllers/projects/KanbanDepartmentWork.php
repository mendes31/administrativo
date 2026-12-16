<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;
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

        $lane = (string) ($_GET['lane'] ?? '');
        if (!in_array($lane, ['assignee', 'class', 'priority'], true)) {
            $lane = '';
        }
        if (!empty($_GET['list_id'])) {
            $filters['list_id'] = (int) $_GET['list_id'];
        }
        $tasks = $departmentId === 0 ? [] : (new ProjTasksRepository())->listForBoard($filters);
        $catalog = new ProjWorkCatalogRepository();
        $statuses = $catalog->boardStatuses($departmentId, $tasks);
        $buckets = [];
        foreach ($tasks as $task) {
            $key = match ($lane) {
                'assignee' => (string) ($task['assignee_name'] ?? 'Sem responsável'),
                'class' => ProjTaskHelper::classOfService((string) ($task['class_of_service'] ?? 'PADRAO')),
                'priority' => ProjTaskHelper::priority((string) ($task['priority'] ?? '')),
                default => '',
            };
            $code = strtoupper(trim((string) ($task['status'] ?? '')));
            $buckets[$key][$code][] = $task;
        }
        if ($buckets === []) {
            $buckets[''] = [];
        }
        $lanes = [];
        foreach ($buckets as $label => $columns) {
            $lanes[] = ['label' => (string) $label, 'columns' => $columns];
        }

        $this->data['lanes'] = $lanes;
        $this->data['statuses'] = $statuses;
        $this->data['lane'] = $lane;
        $this->data['workLists'] = ($departmentId !== null && $departmentId > 0) ? $catalog->lists($departmentId) : [];
        $this->data['list_id'] = (string) ($_GET['list_id'] ?? '');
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
