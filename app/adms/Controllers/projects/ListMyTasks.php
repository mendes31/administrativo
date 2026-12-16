<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Models\Services\MyWorkFeed;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Views\Services\LoadViewService;

class ListMyTasks
{
    private array|string|null $data = null;

    public function index(): void
    {
        $userId = ProjTaskAccess::userId();
        $feed = (new MyWorkFeed())->forUser($userId);
        $today = date('Y-m-d');
        $groups = [
            'overdue' => [],
            'today' => [],
            'upcoming' => [],
            'done' => [],
        ];
        foreach ($feed['items'] as $item) {
            if (!empty($item['closed'])) {
                $groups['done'][] = $item;
                continue;
            }
            $due = (string) ($item['due_date'] ?? '');
            if ($due !== '' && $due < $today) {
                $groups['overdue'][] = $item;
            } elseif ($due === $today) {
                $groups['today'][] = $item;
            } else {
                $groups['upcoming'][] = $item;
            }
        }
        foreach ($groups as $key => $rows) {
            usort($rows, static function (array $a, array $b): int {
                $dueA = (string) ($a['due_date'] ?? '');
                $dueB = (string) ($b['due_date'] ?? '');
                if ($dueA === $dueB) {
                    return strcmp((string) $a['title'], (string) $b['title']);
                }
                if ($dueA === '') {
                    return 1;
                }
                if ($dueB === '') {
                    return -1;
                }

                return $dueA <=> $dueB;
            });
            $groups[$key] = $rows;
        }
        $this->data['groups'] = $groups;
        $this->data['sources'] = $feed['sources'];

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
