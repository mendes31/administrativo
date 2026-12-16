<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$form = $this->data['form'] ?? [];
$task = $this->data['task'] ?? $form;
$returnTo = (string) ($form['return_to'] ?? '');
$boardView = match ($returnTo) {
    'board' => 'table',
    'kanban' => 'kanban',
    'panel' => 'panel',
    'mine' => 'mine',
    default => '',
};
$seesAll = !empty($this->data['seesAllDepartments']);
$checklist = $this->data['checklist'] ?? [];
$buttons = $this->data['buttonPermission'] ?? [];
$showBlockedReason = false;
foreach ($this->data['workStatuses'] ?? [] as $statusRow) {
    if ((string) ($form['status'] ?? '') === (string) ($statusRow['code'] ?? '') && ($statusRow['category'] ?? '') === 'BLOQUEADO') {
        $showBlockedReason = true;
    }
}
$linkOpen = ($form['project_id'] ?? '') !== ''
    || ($form['proj_project_stage_id'] ?? '') !== ''
    || ($form['depends_on_task_id'] ?? '') !== '';
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/task-form.css">
<div class="container-fluid px-4 task-page">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Editar tarefa</h2>
        <?php
        if (!empty($this->data['log_resumo'])) {
            $log_resumo = $this->data['log_resumo'];
            $log_titulo = (string) ($task['title'] ?? 'Tarefa');
            $log_btn_class = 'btn btn-outline-info btn-sm mt-3';
            include './app/adms/Views/partials/button_log_alteracoes.php';
        }
        ?>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Tarefa</li>
        </ol>
    </div>
    <div class="monday-toolbar">
        <?php include __DIR__ . '/_nav.php'; ?>
    </div>
    <?php include './app/adms/Views/partials/alerts.php'; ?>

    <form method="POST" class="task-layout">
        <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_update_task') ?>">
        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">

        <div class="task-main">
            <div class="mb-3">
                <label class="form-label" for="title">Título</label>
                <input type="text" name="title" id="title" class="form-control task-title-input" required value="<?= htmlspecialchars((string) ($form['title'] ?? '')) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Descrição</label>
                <textarea name="description" id="description" rows="4" class="form-control"><?= htmlspecialchars((string) ($form['description'] ?? '')) ?></textarea>
            </div>

            <details class="task-fold" <?= $linkOpen ? 'open' : '' ?>>
                <summary>Projeto, etapa e dependência</summary>
                <div class="task-fold-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="project_id">Projeto</label>
                            <select name="project_id" id="project_id" class="form-select">
                                <option value="">Sem projeto</option>
                                <?php foreach ($this->data['listProjects'] ?? [] as $project): ?>
                                    <option value="<?= (int) $project['id'] ?>" <?= (string) ($form['project_id'] ?? '') === (string) $project['id'] ? 'selected' : '' ?>><?= htmlspecialchars($project['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6" id="stage-field" <?= ($form['project_id'] ?? '') === '' ? 'hidden' : '' ?>>
                            <label class="form-label" for="proj_project_stage_id">Etapa</label>
                            <select name="proj_project_stage_id" id="proj_project_stage_id" class="form-select">
                                <option value="">Sem etapa</option>
                                <?php foreach ($this->data['projectStages'] ?? [] as $stage): ?>
                                    <option value="<?= (int) $stage['id'] ?>" <?= (string) ($form['proj_project_stage_id'] ?? '') === (string) $stage['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $stage['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="depends_on_task_id">Depende de</label>
                            <select name="depends_on_task_id" id="depends_on_task_id" class="form-select">
                                <option value="">Nenhuma</option>
                                <?php foreach ($this->data['dependencyOptions'] ?? [] as $option): ?>
                                    <option value="<?= (int) $option['id'] ?>" <?= (string) ($form['depends_on_task_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $option['title']) ?> (<?= htmlspecialchars(ProjTaskHelper::status((string) $option['status'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Opcional. Sem conclusão da anterior, esta tarefa permanece em A fazer. Cancelar continua livre.</small>
                        </div>
                    </div>
                </div>
            </details>
            <?php include __DIR__ . '/_task_extra.php'; ?>

            <div class="task-block">
                <h3>Checklist</h3>
                <div id="checklist-box">
                    <?php foreach ($checklist as $idx => $item): ?>
                        <div class="input-group input-group-sm mb-1">
                            <div class="input-group-text">
                                <input type="checkbox" name="checklist_done[<?= (int) $idx ?>]" value="1" <?= !empty($item['done']) ? 'checked' : '' ?>>
                            </div>
                            <input type="text" class="form-control" name="checklist_label[<?= (int) $idx ?>]" value="<?= htmlspecialchars((string) $item['label']) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm" id="add-check">Adicionar item</button>
            </div>
        </div>

        <aside class="task-side">
            <div class="task-essentials">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="assignee_user_id">Responsável</label>
                        <select name="assignee_user_id" id="assignee_user_id" class="form-select" required>
                            <option value="">Selecione</option>
                            <?php foreach ($this->data['listUsers'] ?? [] as $user): ?>
                                <option value="<?= (int) $user['id'] ?>" <?= (string) ($form['assignee_user_id'] ?? '') === (string) $user['id'] ? 'selected' : '' ?>><?= htmlspecialchars($user['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($seesAll): ?>
                        <div class="col-12">
                            <label class="form-label" for="department_id">Setor</label>
                            <select name="department_id" id="department_id" class="form-select">
                                <option value="">Setor do responsável</option>
                                <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                                    <option value="<?= (int) $dep['id'] ?>" <?= (string) ($form['department_id'] ?? '') === (string) $dep['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="col-12">
                            <label class="form-label">Setor</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars((string) ($task['department_name'] ?? '')) ?>" readonly>
                        </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <label class="form-label" for="status">Status</label>
                        <select name="status" id="status" class="form-select">
                            <?php foreach (($this->data['workStatuses'] ?? []) as $status): ?>
                                <option value="<?= htmlspecialchars((string) $status['code']) ?>" <?= ($form['status'] ?? '') === $status['code'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $status['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12" id="blocked-reason-wrap" <?= $showBlockedReason ? '' : 'hidden' ?>>
                        <label class="form-label" for="blocked_reason">Motivo do bloqueio</label>
                        <input type="text" name="blocked_reason" id="blocked_reason" class="form-control" value="<?= htmlspecialchars((string) ($form['blocked_reason'] ?? '')) ?>" placeholder="Por que parou">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="priority">Prioridade</label>
                        <select name="priority" id="priority" class="form-select">
                            <?php foreach (ProjTaskHelper::PRIORITIES as $code => $label): ?>
                                <option value="<?= $code ?>" <?= ($form['priority'] ?? '') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="due_date">Prazo</label>
                        <input type="date" name="due_date" id="due_date" class="form-control" value="<?= htmlspecialchars((string) ($form['due_date'] ?? '')) ?>">
                    </div>
                </div>
            </div>
            <div class="task-save">
                <button type="submit" class="btn btn-warning w-100">Salvar</button>
            </div>
        </aside>
    </form>

    <div class="task-block">
        <h3>Horas lançadas</h3>
        <form method="POST" class="row g-2">
            <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_task_time') ?>">
            <input type="hidden" name="add_time" value="1">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">
            <div class="col-md-3">
                <label class="form-label" for="work_date">Data</label>
                <input type="date" class="form-control form-control-sm" name="work_date" id="work_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="hours">Horas</label>
                <input type="number" step="0.25" min="0.25" class="form-control form-control-sm" name="hours" id="hours" required>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="time_note">Nota</label>
                <input type="text" class="form-control form-control-sm" name="time_note" id="time_note">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-outline-primary btn-sm" type="submit">Lançar</button>
            </div>
        </form>
        <?php if (!empty($this->data['timeEntries'])): ?>
            <ul class="list-group list-group-flush mt-2 mb-0">
                <?php foreach ($this->data['timeEntries'] as $entry): ?>
                    <li class="list-group-item px-0 py-1 small">
                        <?= htmlspecialchars((string) $entry['work_date']) ?>
                        · <?= htmlspecialchars(number_format((float) $entry['hours'], 2, ',', '.')) ?> h
                        · <?= htmlspecialchars((string) ($entry['user_name'] ?? '')) ?>
                        <?php if (!empty($entry['note'])): ?>
                            · <?= htmlspecialchars((string) $entry['note']) ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="task-block">
        <h3>Comentários</h3>
        <?php if (empty($this->data['comments'])): ?>
            <p class="text-muted">Nenhum comentário.</p>
        <?php else: ?>
            <ul class="list-group mb-3">
                <?php foreach ($this->data['comments'] as $comment): ?>
                    <li class="list-group-item">
                        <strong><?= htmlspecialchars((string) ($comment['user_name'] ?? '')) ?></strong>
                        <small class="text-muted"><?= htmlspecialchars((string) ($comment['created_at'] ?? '')) ?></small>
                        <div><?= nl2br(htmlspecialchars((string) ($comment['body'] ?? ''))) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <form method="POST" class="row g-2">
            <input type="hidden" name="add_comment" value="1">
            <input type="hidden" name="csrf_token_comment" value="<?= CSRFHelper::generateCSRFToken('form_task_comment') ?>">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo) ?>">
            <div class="col-12 position-relative">
                <label class="visually-hidden" for="comment_body">Novo comentário</label>
                <textarea name="comment_body" id="comment_body" rows="2" class="form-control" placeholder="Escreva um comentário. Digite @ para mencionar." data-users="<?= htmlspecialchars(json_encode($this->data['followerCandidates'] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"></textarea>
                <div id="mention-suggest" class="list-group position-absolute shadow-sm" hidden style="z-index: 5; max-width: 28rem;"></div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary btn-sm">Comentar</button>
            </div>
        </form>
    </div>

    <?php if (in_array('DeleteTask', $buttons, true)): ?>
        <form action="<?= $_ENV['URL_ADM'] ?>delete-task" method="POST" class="mt-3 mb-4" onsubmit="return confirm('Apagar esta tarefa?');">
            <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_delete_task') ?>">
            <input type="hidden" name="id" value="<?= (int) ($task['id'] ?? 0) ?>">
            <button type="submit" class="btn btn-link btn-sm text-danger px-0">Apagar tarefa</button>
        </form>
    <?php endif; ?>
</div>
<script>
(function () {
    var area = document.getElementById('comment_body');
    var box = document.getElementById('mention-suggest');
    if (!area || !box) {
        return;
    }
    var users = [];
    try {
        users = JSON.parse(area.getAttribute('data-users') || '[]');
    } catch (e) {
        users = [];
    }
    function hide() {
        box.hidden = true;
        box.innerHTML = '';
    }
    function show() {
        var pos = area.selectionStart || 0;
        var text = area.value.slice(0, pos);
        var at = text.lastIndexOf('@');
        if (at < 0) {
            hide();
            return;
        }
        var q = text.slice(at + 1);
        if (q.length < 1 || q.length > 60 || /[\n]/.test(q)) {
            hide();
            return;
        }
        var needle = q.toLocaleLowerCase();
        var matches = users.filter(function (user) {
            return String(user.name || '').toLocaleLowerCase().indexOf(needle) >= 0;
        }).slice(0, 8);
        if (!matches.length) {
            hide();
            return;
        }
        box.innerHTML = '';
        matches.forEach(function (user) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action py-1';
            btn.textContent = user.name + (user.department_name ? ' · ' + user.department_name : '');
            btn.addEventListener('mousedown', function (event) {
                event.preventDefault();
                var caret = area.selectionStart || 0;
                var value = area.value;
                var start = value.lastIndexOf('@', caret - 1);
                if (start < 0) {
                    return;
                }
                var insert = '@' + user.name + ' ';
                area.value = value.slice(0, start) + insert + value.slice(caret);
                var next = start + insert.length;
                area.focus();
                area.setSelectionRange(next, next);
                hide();
            });
            box.appendChild(btn);
        });
        box.hidden = false;
    }
    area.addEventListener('input', show);
    area.addEventListener('keyup', show);
    area.addEventListener('blur', function () {
        setTimeout(hide, 150);
    });
})();
document.getElementById('add-check')?.addEventListener('click', function () {
    var box = document.getElementById('checklist-box');
    var idx = box.querySelectorAll('input[type="text"]').length;
    var row = document.createElement('div');
    row.className = 'input-group input-group-sm mb-1';
    row.innerHTML = '<div class="input-group-text"><input type="checkbox" name="checklist_done[' + idx + ']" value="1"></div>'
        + '<input type="text" class="form-control" name="checklist_label[' + idx + ']" value="">';
    box.appendChild(row);
});
</script>
