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

$statuses = $this->data['workStatuses'] ?? [];
$statusMap = [];
foreach ($statuses as $status) {
    $statusMap[(string) $status['code']] = $status;
}
$grouped = [];
foreach ($statuses as $status) {
    $grouped[(string) $status['code']] = [];
}
foreach ($this->data['tasks'] ?? [] as $task) {
    $code = strtoupper(trim((string) ($task['status'] ?? '')));
    if (!isset($grouped[$code])) {
        $grouped[$code] = [];
    }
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
<div class="container-fluid px-4 work-board-page">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Trabalho do setor</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Trabalho do setor</li>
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
        <?php if (!empty($this->data['workLists'])): ?>
            <select name="list_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Lista</option>
                <?php foreach ($this->data['workLists'] as $list): ?>
                    <option value="<?= (int) $list['id'] ?>" <?= (string) ($filters['list_id'] ?? '') === (string) $list['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $list['name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button class="btn btn-sm btn-outline-secondary" type="submit">Filtrar</button>
        <a class="btn btn-sm btn-link" href="<?= $_ENV['URL_ADM'] ?>list-department-work">Limpar</a>
    </form>

    <?php if (array_sum(array_map('count', $grouped)) === 0): ?>
        <p class="text-muted">Nenhuma tarefa neste setor. O filtro acima define qual departamento está na tela. Escreva o título e clique em Adicionar no status desejado.</p>
    <?php endif; ?>

    <div id="monday-board"
         data-move-url="<?= htmlspecialchars($_ENV['URL_ADM'] . 'move-task-status') ?>"
         data-csrf="<?= htmlspecialchars((string) ($this->data['moveCsrf'] ?? '')) ?>"
         data-can-move="<?= $canEdit ? '1' : '0' ?>">
        <?php foreach ($statuses as $statusRow): ?>
            <?php
            $code = (string) $statusRow['code'];
            $label = (string) $statusRow['label'];
            $color = (string) ($statusRow['color'] ?: ProjTaskHelper::statusColor($code));
            $category = (string) ($statusRow['category'] ?? 'ABERTO');
            $count = count($grouped[$code] ?? []);
            $wipLimit = $statusRow['wip_limit'] !== null && $statusRow['wip_limit'] !== '' ? (int) $statusRow['wip_limit'] : 0;
            $overWip = $wipLimit > 0 && $count >= $wipLimit;
            ?>
            <section class="monday-group<?= $overWip ? ' is-wip-over' : '' ?>">
                <div class="monday-group-head" style="color: <?= htmlspecialchars($color) ?>">
                    <span class="monday-group-bar" style="background: <?= htmlspecialchars($color) ?>"></span>
                    <?= htmlspecialchars($label) ?>
                    <span class="text-muted fw-normal small"><?= $count ?><?= $wipLimit > 0 ? ' / ' . $wipLimit : '' ?></span>
                </div>
                <?php if ($count > 0): ?>
                <table class="monday-table">
                    <thead>
                        <tr>
                            <th style="width: 28%;">Tarefa</th>
                            <th style="width: 12%;">Pessoa</th>
                            <th style="width: 18%;">Status</th>
                            <th style="width: 14%;">Prioridade</th>
                            <th style="width: 14%;">Data</th>
                            <th style="width: 14%;">Projeto</th>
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
                                    <a class="monday-item-name" href="<?= $_ENV['URL_ADM'] ?>update-task/<?= (int) $task['id'] ?>?return_to=board"><?= htmlspecialchars((string) $task['title']) ?></a>
                                </td>
                                <td>
                                    <span class="monday-person" title="<?= htmlspecialchars((string) ($task['assignee_name'] ?? 'Sem responsável')) ?>"><?= htmlspecialchars($initials($task['assignee_name'] ?? '')) ?></span>
                                </td>
                                <td>
                                    <?php
                                    $ink = '#fff';
                                    $hex = ltrim($color, '#');
                                    if (strlen($hex) === 6) {
                                        $luma = (0.299 * hexdec(substr($hex, 0, 2)))
                                            + (0.587 * hexdec(substr($hex, 2, 2)))
                                            + (0.114 * hexdec(substr($hex, 4, 2)));
                                        if ($luma > 170) {
                                            $ink = '#323338';
                                        }
                                    }
                                    ?>
                                    <?php if ($canEdit): ?>
                                        <select class="monday-status" data-task-id="<?= (int) $task['id'] ?>" data-previous="<?= htmlspecialchars($code) ?>" style="background: <?= htmlspecialchars($color) ?>; color: <?= $ink ?>">
                                            <?php foreach ($statuses as $option): ?>
                                                <option value="<?= htmlspecialchars((string) $option['code']) ?>" data-category="<?= htmlspecialchars((string) ($option['category'] ?? '')) ?>" data-color="<?= htmlspecialchars((string) ($option['color'] ?? '')) ?>" <?= $code === $option['code'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $option['label']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <span class="monday-status" style="background: <?= htmlspecialchars($color) ?>"><?= htmlspecialchars($label) ?></span>
                                    <?php endif; ?>
                                </td>
                                        <td class="monday-priority">
                                            <?= htmlspecialchars(ProjTaskHelper::priority((string) $task['priority'])) ?>
                                            <?php if (($task['class_of_service'] ?? 'PADRAO') !== 'PADRAO' && ($task['class_of_service'] ?? '') !== ''): ?>
                                                <span class="badge text-bg-light border"><?= htmlspecialchars(ProjTaskHelper::classOfService((string) $task['class_of_service'])) ?></span>
                                            <?php endif; ?>
                                        </td>
                                <td class="monday-date<?= $late ? ' is-late' : '' ?>"><?= htmlspecialchars((string) ($task['due_date'] ?: '')) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars((string) ($task['project_name'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
                <?php if ($canCreate && $currentUserId > 0): ?>
                    <form class="monday-add-bar" method="POST" action="<?= $_ENV['URL_ADM'] ?>create-task">
                        <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_create_task') ?>">
                        <input type="hidden" name="return_to" value="board">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($code) ?>">
                        <?php if (!empty($filters['list_id'])): ?>
                            <input type="hidden" name="list_id" value="<?= (int) $filters['list_id'] ?>">
                        <?php endif; ?>
                        <?php if ($choice !== '' && $choice !== 'all'): ?>
                            <input type="hidden" name="department_id" value="<?= (int) $choice ?>">
                        <?php endif; ?>
                        <input type="hidden" name="assignee_user_id" value="<?= $currentUserId ?>">
                        <input type="hidden" name="priority" value="MEDIA">
                        <input type="text" name="title" placeholder="Nova tarefa" autocomplete="off" required>
                        <button type="submit">Adicionar</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</div>
<script src="<?= $_ENV['URL_ADM'] ?>public/adms/js/projects/work-board.js"></script>
