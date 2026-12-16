<?php

use App\adms\Helpers\ProjTaskHelper;

$columns = $this->data['columns'] ?? [];
$choice = (string) ($this->data['department_choice'] ?? '');
$seesAll = !empty($this->data['seesAllDepartments']);
$canMove = in_array('UpdateTask', $this->data['buttonPermission'] ?? [], true);
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-kanban.css">
<?php $boardView = 'kanban'; ?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Quadro do setor</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Quadro</li>
        </ol>
    </div>
    <div class="card mb-4 border-light shadow">
        <div class="card-header hstack gap-2 flex-wrap">
            <span>Arraste o cartão para mudar o status.</span>
            <?php include __DIR__ . '/_nav.php'; ?>
        </div>
        <div class="card-body">
            <?php include './app/adms/Views/partials/alerts.php'; ?>
            <?php if (!empty($this->data['missingDepartment'])): ?>
                <div class="alert alert-warning">Seu usuário não tem departamento.</div>
            <?php endif; ?>
            <?php if ($seesAll): ?>
                <form method="GET" class="row g-2 mb-3">
                    <div class="col-md-4">
                        <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" <?= $choice === 'all' ? 'selected' : '' ?>>Todos os setores</option>
                            <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                                <option value="<?= (int) $dep['id'] ?>" <?= (string) $dep['id'] === $choice ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            <?php endif; ?>

            <div class="work-kanban-board" id="work-kanban"
                 data-move-url="<?= htmlspecialchars($_ENV['URL_ADM'] . 'move-task-status') ?>"
                 data-csrf="<?= htmlspecialchars((string) ($this->data['moveCsrf'] ?? '')) ?>"
                 data-can-move="<?= $canMove ? '1' : '0' ?>">
                <?php foreach (ProjTaskHelper::STATUSES as $code => $label): ?>
                    <section class="work-kanban-column">
                        <header class="work-kanban-column-header">
                            <?= htmlspecialchars($label) ?>
                            <span class="badge text-bg-light"><?= count($columns[$code] ?? []) ?></span>
                        </header>
                        <div class="work-kanban-column-body" data-status="<?= htmlspecialchars($code) ?>">
                            <?php foreach ($columns[$code] ?? [] as $task): ?>
                                <?php
                                $overdue = ProjTaskHelper::isOpen((string) $task['status'])
                                    && !empty($task['due_date'])
                                    && $task['due_date'] < date('Y-m-d');
                                ?>
                                <article class="work-kanban-card <?= $overdue ? 'is-overdue' : '' ?>" data-task-id="<?= (int) $task['id'] ?>">
                                    <a href="<?= $_ENV['URL_ADM'] ?>update-task/<?= (int) $task['id'] ?>"><?= htmlspecialchars((string) $task['title']) ?></a>
                                    <div class="small text-muted"><?= htmlspecialchars((string) ($task['assignee_name'] ?? 'Sem responsável')) ?></div>
                                    <div class="small">
                                        <?= htmlspecialchars((string) ($task['project_name'] ?? 'Sem projeto')) ?>
                                        <?php if (!empty($task['due_date'])): ?>
                                            · <?= htmlspecialchars((string) $task['due_date']) ?>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script src="<?= $_ENV['URL_ADM'] ?>public/adms/js/projects/work-kanban.js"></script>
