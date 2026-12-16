<?php

use App\adms\Helpers\ProjTaskHelper;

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
    <div class="monday-toolbar">
        <?php include __DIR__ . '/_nav.php'; ?>
    </div>
    <div class="card mb-4 border-light shadow">
        <div class="card-body">
            <?php include './app/adms/Views/partials/alerts.php'; ?>
            <?php if (!empty($this->data['missingDepartment'])): ?>
                <div class="alert alert-warning">Seu usuário não tem departamento.</div>
            <?php endif; ?>
            <form method="GET" class="row g-2 mb-3">
                <?php if ($seesAll): ?>
                    <div class="col-md-3">
                        <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" <?= $choice === 'all' ? 'selected' : '' ?>>Todos os setores</option>
                            <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                                <option value="<?= (int) $dep['id'] ?>" <?= (string) $dep['id'] === $choice ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <select name="lane" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Sem raia</option>
                        <option value="assignee" <?= ($this->data['lane'] ?? '') === 'assignee' ? 'selected' : '' ?>>Por pessoa</option>
                        <option value="class" <?= ($this->data['lane'] ?? '') === 'class' ? 'selected' : '' ?>>Por classe de serviço</option>
                        <option value="priority" <?= ($this->data['lane'] ?? '') === 'priority' ? 'selected' : '' ?>>Por prioridade</option>
                    </select>
                </div>
                <?php if (!empty($this->data['workLists'])): ?>
                    <div class="col-md-3">
                        <select name="list_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todas as listas</option>
                            <?php foreach ($this->data['workLists'] as $list): ?>
                                <option value="<?= (int) $list['id'] ?>" <?= (string) ($this->data['list_id'] ?? '') === (string) $list['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $list['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </form>

            <div class="work-kanban-board" id="work-kanban" style="flex-wrap: wrap;"
                 data-move-url="<?= htmlspecialchars($_ENV['URL_ADM'] . 'move-task-status') ?>"
                 data-csrf="<?= htmlspecialchars((string) ($this->data['moveCsrf'] ?? '')) ?>"
                 data-can-move="<?= $canMove ? '1' : '0' ?>">
                <?php foreach ($this->data['lanes'] ?? [] as $lane): ?>
                    <?php if (($lane['label'] ?? '') !== ''): ?>
                        <h3 class="h6 w-100 mt-2"><?= htmlspecialchars((string) $lane['label']) ?></h3>
                    <?php endif; ?>
                    <?php foreach ($this->data['statuses'] ?? [] as $status): ?>
                        <?php
                        $code = (string) $status['code'];
                        $count = count($lane['columns'][$code] ?? []);
                        $wipLimit = $status['wip_limit'] !== null && $status['wip_limit'] !== '' ? (int) $status['wip_limit'] : 0;
                        $overWip = $wipLimit > 0 && $count >= $wipLimit;
                        ?>
                        <section class="work-kanban-column">
                            <header class="work-kanban-column-header" style="<?= $overWip ? 'color:#df2f4a' : '' ?>">
                                <?= htmlspecialchars((string) $status['label']) ?>
                                <span class="badge text-bg-light"><?= $count ?><?= $wipLimit > 0 ? '/' . $wipLimit : '' ?></span>
                            </header>
                            <div class="work-kanban-column-body" data-status="<?= htmlspecialchars($code) ?>" data-category="<?= htmlspecialchars((string) ($status['category'] ?? '')) ?>">
                                <?php foreach ($lane['columns'][$code] ?? [] as $task): ?>
                                    <?php
                                    $overdue = ProjTaskHelper::isOpen((string) $task['status'])
                                        && !empty($task['due_date'])
                                        && $task['due_date'] < date('Y-m-d');
                                    ?>
                                    <article class="work-kanban-card <?= $overdue ? 'is-overdue' : '' ?>" data-task-id="<?= (int) $task['id'] ?>">
                                        <a href="<?= $_ENV['URL_ADM'] ?>update-task/<?= (int) $task['id'] ?>?return_to=kanban"><?= htmlspecialchars((string) $task['title']) ?></a>
                                        <div class="small text-muted"><?= htmlspecialchars((string) ($task['assignee_name'] ?? 'Sem responsável')) ?></div>
                                        <?php if (($task['class_of_service'] ?? 'PADRAO') !== 'PADRAO' && ($task['class_of_service'] ?? '') !== ''): ?>
                                            <div class="small"><?= htmlspecialchars(ProjTaskHelper::classOfService((string) $task['class_of_service'])) ?></div>
                                        <?php endif; ?>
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
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script src="<?= $_ENV['URL_ADM'] ?>public/adms/js/projects/work-kanban.js"></script>
