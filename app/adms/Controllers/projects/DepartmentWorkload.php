<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Views\Services\LoadViewService;

class DepartmentWorkload
{
    private array|string|null $data = null;

    public function index(): void
    {
        $departmentId = ProjTaskAccess::departmentFilter(isset($_GET['department_id']) ? (string) $_GET['department_id'] : null);
        $rows = [];
        if ($departmentId !== 0) {
            $rows = (new ProjWorkCatalogRepository())->workload($departmentId);
        }
        $max = 0.0;
        foreach ($rows as $row) {
            $max = max($max, (float) ($row['estimated_hours'] ?? 0));
        }
        $this->data['rows'] = $rows;
        $this->data['maxHours'] = $max > 0 ? $max : 1;
        $this->data['missingDepartment'] = $departmentId === 0;
        $this->data['seesAllDepartments'] = ProjTaskAccess::seesAllDepartments();
        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $this->data['department_choice'] = ProjTaskAccess::seesAllDepartments()
            ? (($_GET['department_id'] ?? '') !== '' ? (string) $_GET['department_id'] : (string) (ProjTaskAccess::departmentId() ?: 'all'))
            : (string) ProjTaskAccess::departmentId();

        $pageElements = [
            'title_head' => 'Carga do setor',
            'menu' => 'department-workload',
            'buttonPermission' => ['DepartmentWorkload', 'ListDepartmentWork', 'ListMyTasks'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));
        (new LoadViewService('adms/Views/projects/tasks/workload', $this->data))->loadView();
    }
}
