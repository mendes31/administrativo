<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$filters = $this->data['filters'] ?? [];
$choice = (string) ($this->data['department_choice'] ?? '');
$seesAll = !empty($this->data['seesAllDepartments']);
$canEdit = in_array('UpdateTask', $this->data['buttonPermission'] ?? [], true);
$canCreate = in_array('CreateTask', $this->data['buttonPermission'] ?? [], true);
$currentUserId = (int) ($this->data['currentUserId'] ?? 0);
$boardView = 'table';

$boardName = 'Meu setor';
if ($choice === 'all') {
    $boardName = 'Todos os setores';
} else {
    foreach ($this->data['listDepartments'] ?? [] as $dep) {
        if ((string) $dep['id'] === $choice) {
            $boardName = (string) $dep['name'];
            break;
        }
    }
}

$grouped = [];
foreach (array_keys(ProjTaskHelper::STATUSES) as $code) {
    $grouped[$code] = [];
}
foreach ($this->data['tasks'] ?? [] as $task) {
    $code = ProjTaskHelper::normalizeStatus((string) ($task['status'] ?? ''));
    $grouped[$code][] = $task;
}

$initials = static function (?string $name): string {
    $name = trim((string) $name);
    if ($name === '') {
        return '?';
    }
    $parts = preg_split('/\s+/', $name) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    return $letters !== '' ? $letters : '?';
};
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3"><?= htmlspecialchars($boardName) ?></h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Quadro</li>
        </ol>
    </div>

    <?php include './app/adms/Views/partials/alerts.php'; ?>

    <?php if (!empty($this->data['missingDepartment'])): ?>
        <div class="alert alert-warning">Seu usuário não tem departamento. Peça o vínculo no cadastro para ver o quadro do setor.</div>
    <?php endif; ?>

    <div class="monday-toolbar">
        <?php include __DIR__ . '/_nav.php'; ?>
    </div>

    <form method="GET" class="monday-filters">
        <?php if ($seesAll): ?>
            <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="all" <?= $choice === 'all' ? 'selected' : '' ?>>Todos os setores</option>
                <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                    <option value="<?= (int) $dep['id'] ?>" <?= (string) $dep['id'] === $choice ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar tarefa" value="<?= htmlspecialchars((string) ($filters['q'] ?? '')) ?>">
        <select name="assignee_user_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Pessoa</option>
            <?php foreach ($this->data['listUsers'] ?? [] as $user): ?>
                <option value="<?= (int) $user['id'] ?>" <?= (string) ($filters['assignee_user_id'] ?? '') === (string) $user['id'] ? 'selected' : '' ?>><?= htmlspecialchars($user['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="project_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Projeto</option>
            <?php foreach ($this->data['listProjects'] ?? [] as $project): ?>
                <option value="<?= (int) $project['id'] ?>" <?= (string) ($filters['project_id'] ?? '') === (string) $project['id'] ? 'selected' : '' ?>><?= htmlspecialchars($project['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-outline-secondary" type="submit">Filtrar</button>
        <a class="btn btn-sm btn-link" href="<?= $_ENV['URL_ADM'] ?>list-department-work">Limpar</a>
    </form>

    <div id="monday-board"
         data-move-url="<?= htmlspecialchars($_ENV['URL_ADM'] . 'move-task-status') ?>"
         data-csrf="<?= htmlspecialchars((string) ($this->data['moveCsrf'] ?? '')) ?>"
         data-can-move="<?= $canEdit ? '1' : '0' ?>">
        <?php foreach (ProjTaskHelper::STATUSES as $code => $label): ?>
            <?php $color = ProjTaskHelper::statusColor($code); ?>
            <section class="monday-group">
                <div class="monday-group-head" style="color: <?= htmlspecialchars($color) ?>">
                    <span class="monday-group-bar" style="background: <?= htmlspecialchars($color) ?>"></span>
                    <?= htmlspecialchars($label) ?>
                    <span class="text-muted fw-normal small"><?= count($grouped[$code]) ?></span>
                </div>
                <table class="monday-table">
                    <thead>
                        <tr>
                            <th style="width: 34%;">Tarefa</th>
                            <th style="width: 16%;">Pessoa</th>
                            <th style="width: 18%;">Status</th>
                            <th style="width: 12%;">Prioridade</th>
                            <th style="width: 12%;">Data</th>
                            <th>Projeto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grouped[$code] as $task): ?>
                            <?php
                            $late = ProjTaskHelper::isOpen((string) $task['status'])
                                && !empty($task['due_date'])
                                && $task['due_date'] < date('Y-m-d');
                            ?>
                            <tr>
                                <td>
                                    <a class="monday-item-name" href="<?= $_ENV['URL_ADM'] ?>update-task/<?= (int) $task['id'] ?>"><?= htmlspecialchars((string) $task['title']) ?></a>
                                </td>
                                <td>
                                    <span class="monday-person" title="<?= htmlspecialchars((string) ($task['assignee_name'] ?? 'Sem responsável')) ?>"><?= htmlspecialchars($initials($task['assignee_name'] ?? '')) ?></span>
                                </td>
                                <td>
                                    <?php if ($canEdit): ?>
                                        <select class="monday-status" data-task-id="<?= (int) $task['id'] ?>" data-previous="<?= htmlspecialchars($code) ?>" style="background: <?= htmlspecialchars(ProjTaskHelper::statusColor((string) $task['status'])) ?>">
                                            <?php foreach (ProjTaskHelper::STATUSES as $statusCode => $statusLabel): ?>
                                                <option value="<?= $statusCode ?>" <?= $code === $statusCode ? 'selected' : '' ?>><?= htmlspecialchars($statusLabel) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <span class="monday-status" style="background: <?= htmlspecialchars($color) ?>"><?= htmlspecialchars($label) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="monday-priority"><?= htmlspecialchars(ProjTaskHelper::priority((string) $task['priority'])) ?></td>
                                <td class="monday-date<?= $late ? ' is-late' : '' ?>"><?= htmlspecialchars((string) ($task['due_date'] ?: '')) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars((string) ($task['project_name'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($canCreate && $currentUserId > 0): ?>
                            <tr class="monday-add">
                                <td colspan="6">
                                    <form method="POST" action="<?= $_ENV['URL_ADM'] ?>create-task">
                                        <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_create_task') ?>">
                                        <input type="hidden" name="return_to" value="board">
                                        <input type="hidden" name="status" value="<?= htmlspecialchars($code) ?>">
                                        <input type="hidden" name="assignee_user_id" value="<?= $currentUserId ?>">
                                        <input type="hidden" name="priority" value="MEDIA">
                                        <input type="text" name="title" placeholder="+ Adicionar tarefa" autocomplete="off">
                                    </form>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        <?php endforeach; ?>
    </div>
</div>
<script src="<?= $_ENV['URL_ADM'] ?>public/adms/js/projects/work-board.js"></script>
