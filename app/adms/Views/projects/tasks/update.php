<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$form = $this->data['form'] ?? [];
$task = $this->data['task'] ?? $form;
$seesAll = !empty($this->data['seesAllDepartments']);
$checklist = $this->data['checklist'] ?? [];
$buttons = $this->data['buttonPermission'] ?? [];
?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Editar tarefa</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Tarefa</li>
        </ol>
    </div>
    <div class="card mb-4 border-light shadow">
        <div class="card-header hstack gap-2 flex-wrap">
            <span><?= htmlspecialchars((string) ($task['title'] ?? 'Tarefa')) ?></span>
            <?php include __DIR__ . '/_nav.php'; ?>
        </div>
        <div class="card-body">
            <?php include './app/adms/Views/partials/alerts.php'; ?>

            <form method="POST" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_update_task') ?>">

                <div class="col-12 col-md-8">
                    <label class="form-label" for="title">Título</label>
                    <input type="text" name="title" id="title" class="form-control" required value="<?= htmlspecialchars((string) ($form['title'] ?? '')) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="assignee_user_id">Responsável</label>
                    <select name="assignee_user_id" id="assignee_user_id" class="form-select" required>
                        <option value="">Selecione</option>
                        <?php foreach ($this->data['listUsers'] ?? [] as $user): ?>
                            <option value="<?= (int) $user['id'] ?>" <?= (string) ($form['assignee_user_id'] ?? '') === (string) $user['id'] ? 'selected' : '' ?>><?= htmlspecialchars($user['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($seesAll): ?>
                    <div class="col-md-4">
                        <label class="form-label" for="department_id">Setor</label>
                        <select name="department_id" id="department_id" class="form-select">
                            <option value="">Setor do responsável</option>
                            <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                                <option value="<?= (int) $dep['id'] ?>" <?= (string) ($form['department_id'] ?? '') === (string) $dep['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <div class="col-md-4">
                        <label class="form-label">Setor</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars((string) ($task['department_name'] ?? '')) ?>" readonly>
                    </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <label class="form-label" for="priority">Prioridade</label>
                    <select name="priority" id="priority" class="form-select">
                        <?php foreach (ProjTaskHelper::PRIORITIES as $code => $label): ?>
                            <option value="<?= $code ?>" <?= ($form['priority'] ?? '') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select">
                        <?php foreach (ProjTaskHelper::STATUSES as $code => $label): ?>
                            <option value="<?= $code ?>" <?= ($form['status'] ?? '') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="due_date">Prazo</label>
                    <input type="date" name="due_date" id="due_date" class="form-control" value="<?= htmlspecialchars((string) ($form['due_date'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="project_id">Projeto</label>
                    <select name="project_id" id="project_id" class="form-select">
                        <option value="">Sem projeto</option>
                        <?php foreach ($this->data['listProjects'] ?? [] as $project): ?>
                            <option value="<?= (int) $project['id'] ?>" <?= (string) ($form['project_id'] ?? '') === (string) $project['id'] ? 'selected' : '' ?>><?= htmlspecialchars($project['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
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
                    <small class="text-muted">Só outra tarefa da mesma etapa. Enquanto a predecessora não estiver concluída, esta não avança.</small>
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Descrição</label>
                    <textarea name="description" id="description" rows="3" class="form-control"><?= htmlspecialchars((string) ($form['description'] ?? '')) ?></textarea>
                </div>

                <div class="col-12">
                    <h3 class="h6">Checklist</h3>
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

                <div class="col-12">
                    <button type="submit" class="btn btn-warning btn-sm">Salvar</button>
                </div>
            </form>
            <?php if (in_array('DeleteTask', $buttons, true)): ?>
                <form action="<?= $_ENV['URL_ADM'] ?>delete-task" method="POST" class="mt-2" onsubmit="return confirm('Apagar esta tarefa?');">
                    <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_delete_task') ?>">
                    <input type="hidden" name="id" value="<?= (int) ($task['id'] ?? 0) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Apagar</button>
                </form>
            <?php endif; ?>

            <hr>
            <h3 class="h6">Comentários</h3>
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
                <div class="col-12">
                    <label class="form-label" for="comment_body">Novo comentário</label>
                    <textarea name="comment_body" id="comment_body" rows="2" class="form-control" placeholder="Use @Nome para mencionar"></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="mention_user_ids">Mencionar</label>
                    <select name="mention_user_ids[]" id="mention_user_ids" class="form-select" multiple>
                        <?php foreach ($this->data['listUsers'] ?? [] as $user): ?>
                            <option value="<?= (int) $user['id'] ?>"><?= htmlspecialchars($user['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">Comentar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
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
