<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Views\Services\LoadViewService;

class DepartmentWorkPanel
{
    private array|string|null $data = null;

    public function index(): void
    {
        $departmentId = ProjTaskAccess::departmentFilter(isset($_GET['department_id']) ? (string) $_GET['department_id'] : null);
        $panel = [
            'by_status' => [],
            'overdue' => [],
            'by_assignee' => [],
        ];
        if ($departmentId !== 0) {
            $panel = (new ProjTasksRepository())->departmentPanel($departmentId);
        }

        $this->data['panel'] = $panel;
        $this->data['missingDepartment'] = $departmentId === 0;
        $this->data['seesAllDepartments'] = ProjTaskAccess::seesAllDepartments();
        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $catalog = new ProjWorkCatalogRepository();
        $this->data['workStatuses'] = $catalog->boardStatuses($departmentId, []);
        $this->data['cycleDays'] = $departmentId === 0 ? null : $catalog->cycleDays($departmentId);
        $this->data['department_choice'] = ProjTaskAccess::seesAllDepartments()
            ? (($_GET['department_id'] ?? '') !== '' ? (string) $_GET['department_id'] : (string) (ProjTaskAccess::departmentId() ?: 'all'))
            : (string) ProjTaskAccess::departmentId();

        $pageElements = [
            'title_head' => 'Painel do setor',
            'menu' => 'department-work-panel',
            'buttonPermission' => [
                'ListMyTasks',
                'ListDepartmentWork',
                'CreateTask',
                'KanbanDepartmentWork',
                'DepartmentWorkPanel',
                'UpdateTask',
            ],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));

        $loadView = new LoadViewService('adms/Views/projects/tasks/panel', $this->data);
        $loadView->loadView();
    }
}
