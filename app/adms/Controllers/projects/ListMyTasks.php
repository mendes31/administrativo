<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Views\Services\LoadViewService;

class ListMyTasks
{
    private array|string|null $data = null;

    public function index(): void
    {
        $userId = ProjTaskAccess::userId();
        $tasks = (new ProjTasksRepository())->listMine($userId);
        $today = date('Y-m-d');
        $groups = [
            'overdue' => [],
            'today' => [],
            'upcoming' => [],
            'done' => [],
        ];
        foreach ($tasks as $task) {
            $status = (string) ($task['status'] ?? '');
            if (in_array($status, ['CONCLUIDA', 'CANCELADA'], true)) {
                $groups['done'][] = $task;
                continue;
            }
            $due = (string) ($task['due_date'] ?? '');
            if ($due !== '' && $due < $today) {
                $groups['overdue'][] = $task;
            } elseif ($due === $today) {
                $groups['today'][] = $task;
            } else {
                $groups['upcoming'][] = $task;
            }
        }
        $this->data['groups'] = $groups;

        $pageElements = [
            'title_head' => 'Minhas atividades',
            'menu' => 'list-my-tasks',
            'buttonPermission' => [
                'ListMyTasks',
                'ListDepartmentWork',
                'CreateTask',
                'UpdateTask',
                'DeleteTask',
                'KanbanDepartmentWork',
                'DepartmentWorkPanel',
            ],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));

        $loadView = new LoadViewService('adms/Views/projects/tasks/my', $this->data);
        $loadView->loadView();
    }
}
