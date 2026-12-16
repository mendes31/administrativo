<?php
$buttons = $this->data['buttonPermission'] ?? [];
$base = $_ENV['URL_ADM'];
$boardView = $boardView ?? '';
$views = [
    'table' => ['ListDepartmentWork', 'list-department-work', 'Tabela'],
    'kanban' => ['KanbanDepartmentWork', 'kanban-department-work', 'Kanban'],
    'panel' => ['DepartmentWorkPanel', 'department-work-panel', 'Painel'],
    'mine' => ['ListMyTasks', 'list-my-tasks', 'Meu trabalho'],
];
?>
<div class="monday-views">
    <?php foreach ($views as $key => $view): ?>
        <?php if (!in_array($view[0], $buttons, true)) {
            continue;
        } ?>
        <a href="<?= $base . $view[1] ?>" class="monday-view<?= $boardView === $key ? ' is-active' : '' ?>"><?= $view[2] ?></a>
    <?php endforeach; ?>
    <?php if (in_array('CreateTask', $buttons, true)): ?>
        <?php
        $createDept = (string) ($this->data['department_choice'] ?? '');
        $createReturn = match ($boardView) {
            'table' => 'board',
            'kanban' => 'kanban',
            'panel' => 'panel',
            'mine' => 'mine',
            default => 'mine',
        };
        $createHref = $base . 'create-task?return_to=' . $createReturn;
        if ($createDept !== '' && $createDept !== 'all') {
            $createHref .= '&department_id=' . (int) $createDept;
        }
        ?>
        <a href="<?= htmlspecialchars($createHref) ?>" class="monday-view monday-view-add">Nova tarefa</a>
    <?php endif; ?>
</div>
