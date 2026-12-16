<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$form = $this->data['form'] ?? [];
$seesAll = !empty($this->data['seesAllDepartments']);
$returnTo = (string) ($form['return_to'] ?? '');
$showBlockedReason = false;
foreach ($this->data['workStatuses'] ?? [] as $statusRow) {
    if ((string) ($form['status'] ?? 'A_FAZER') === (string) ($statusRow['code'] ?? '') && ($statusRow['category'] ?? '') === 'BLOQUEADO') {
        $showBlockedReason = true;
    }
}
$boardView = match ($returnTo) {
    'board' => 'table',
    'kanban' => 'kanban',
    'panel' => 'panel',
    'mine' => 'mine',
    default => '',
};
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/task-form.css">
<div class="container-fluid px-4 task-page">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Cadastrar tarefa</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Nova tarefa</li>
        </ol>
    </div>
    <div class="monday-toolbar">
        <?php include __DIR__ . '/_nav.php'; ?>
    </div>
    <?php include './app/adms/Views/partials/alerts.php'; ?>
    <form method="POST" class="task-layout">
        <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_create_task') ?>">
        <input type="hidden" name="return_to" value="<?= htmlspecialchars((string) ($form['return_to'] ?? '')) ?>">

        <div class="task-main">
            <div class="mb-3">
                <label class="form-label" for="title">Título</label>
                <input type="text" name="title" id="title" class="form-control task-title-input" required value="<?= htmlspecialchars((string) ($form['title'] ?? '')) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Descrição</label>
                <textarea name="description" id="description" rows="3" class="form-control" placeholder="O que precisa ser feito"><?= htmlspecialchars((string) ($form['description'] ?? '')) ?></textarea>
            </div>
            <details class="task-fold" <?= trim((string) ($form['checklist_lines'] ?? '')) !== '' ? 'open' : '' ?>>
                <summary>Checklist</summary>
                <div class="task-fold-body">
                    <label class="form-label" for="checklist_lines">Um item por linha</label>
                    <textarea name="checklist_lines" id="checklist_lines" rows="3" class="form-control" placeholder="Um item por linha"><?= htmlspecialchars((string) ($form['checklist_lines'] ?? '')) ?></textarea>
                </div>
            </details>
            <details class="task-fold" <?= ($form['project_id'] ?? '') !== '' || ($form['depends_on_task_id'] ?? '') !== '' ? 'open' : '' ?>>
                <summary>Projeto, etapa e dependência</summary>
                <div class="task-fold-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="project_id">Projeto</label>
                            <select name="project_id" id="project_id" class="form-select" onchange="if (this.value) { window.location = '<?= $_ENV['URL_ADM'] ?>create-task?project_id=' + this.value + '&return_to=' + encodeURIComponent('<?= htmlspecialchars((string) ($form['return_to'] ?? '')) ?>'); }">
                                <option value="">Sem projeto</option>
                                <?php foreach ($this->data['listProjects'] ?? [] as $project): ?>
                                    <option value="<?= (int) $project['id'] ?>" <?= (string) ($form['project_id'] ?? '') === (string) $project['id'] ? 'selected' : '' ?>><?= htmlspecialchars($project['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="depends_on_task_id">Depende de</label>
                            <select name="depends_on_task_id" id="depends_on_task_id" class="form-select">
                                <option value="">Nenhuma</option>
                                <?php foreach ($this->data['dependencyOptions'] ?? [] as $option): ?>
                                    <option value="<?= (int) $option['id'] ?>" <?= (string) ($form['depends_on_task_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $option['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Opcional. Sem conclusão da anterior, esta tarefa permanece em A fazer. Cancelar continua livre.</small>
                        </div>
                        <div class="col-md-6" id="stage-field" <?= ($form['project_id'] ?? '') === '' ? 'hidden' : '' ?>>
                            <label class="form-label" for="proj_project_stage_id">Etapa</label>
                            <select name="proj_project_stage_id" id="proj_project_stage_id" class="form-select" onchange="if (document.getElementById('project_id').value) { window.location = '<?= $_ENV['URL_ADM'] ?>create-task?project_id=' + encodeURIComponent(document.getElementById('project_id').value) + '&stage_id=' + encodeURIComponent(this.value) + '&return_to=' + encodeURIComponent('<?= htmlspecialchars((string) ($form['return_to'] ?? '')) ?>'); }">
                                <option value="">Sem etapa</option>
                                <?php foreach ($this->data['projectStages'] ?? [] as $stage): ?>
                                    <option value="<?= (int) $stage['id'] ?>" <?= (string) ($form['proj_project_stage_id'] ?? '') === (string) $stage['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $stage['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </details>
            <?php include __DIR__ . '/_task_extra.php'; ?>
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
                    <?php endif; ?>
                    <div class="col-12">
                        <label class="form-label" for="status">Status</label>
                        <select name="status" id="status" class="form-select">
                            <?php foreach (($this->data['workStatuses'] ?? []) as $status): ?>
                                <option value="<?= htmlspecialchars((string) $status['code']) ?>" <?= ($form['status'] ?? 'A_FAZER') === $status['code'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $status['label']) ?></option>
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
                                <option value="<?= $code ?>" <?= ($form['priority'] ?? 'MEDIA') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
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
                <button type="submit" class="btn btn-success w-100">Salvar</button>
            </div>
        </aside>
    </form>
</div>
