<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$form = $this->data['form'] ?? [];
$seesAll = !empty($this->data['seesAllDepartments']);
?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Cadastrar tarefa</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Nova tarefa</li>
        </ol>
    </div>
    <div class="card mb-4 border-light shadow">
        <div class="card-header hstack gap-2 flex-wrap">
            <span>A tarefa pode existir sem projeto.</span>
            <?php include __DIR__ . '/_nav.php'; ?>
        </div>
        <div class="card-body">
            <?php include './app/adms/Views/partials/alerts.php'; ?>
            <form method="POST" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_create_task') ?>">
                <input type="hidden" name="return_to" value="<?= htmlspecialchars((string) ($form['return_to'] ?? '')) ?>">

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
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="department_id">Setor</label>
                        <select name="department_id" id="department_id" class="form-select">
                            <option value="">Setor do responsável</option>
                            <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                                <option value="<?= (int) $dep['id'] ?>" <?= (string) ($form['department_id'] ?? '') === (string) $dep['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Em branco, a tarefa fica no departamento do responsável.</small>
                    </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <label class="form-label" for="priority">Prioridade</label>
                    <select name="priority" id="priority" class="form-select">
                        <?php foreach (ProjTaskHelper::PRIORITIES as $code => $label): ?>
                            <option value="<?= $code ?>" <?= ($form['priority'] ?? 'MEDIA') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select">
                        <?php foreach (ProjTaskHelper::STATUSES as $code => $label): ?>
                            <option value="<?= $code ?>" <?= ($form['status'] ?? 'A_FAZER') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="due_date">Prazo</label>
                    <input type="date" name="due_date" id="due_date" class="form-control" value="<?= htmlspecialchars((string) ($form['due_date'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="project_id">Projeto (opcional)</label>
                    <select name="project_id" id="project_id" class="form-select" onchange="if (this.value) { window.location = '<?= $_ENV['URL_ADM'] ?>create-task?project_id=' + this.value + '&return_to=' + encodeURIComponent('<?= htmlspecialchars((string) ($form['return_to'] ?? '')) ?>'); }">
                        <option value="">Sem projeto</option>
                        <?php foreach ($this->data['listProjects'] ?? [] as $project): ?>
                            <option value="<?= (int) $project['id'] ?>" <?= (string) ($form['project_id'] ?? '') === (string) $project['id'] ? 'selected' : '' ?>><?= htmlspecialchars($project['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="proj_project_stage_id">Etapa (opcional)</label>
                    <select name="proj_project_stage_id" id="proj_project_stage_id" class="form-select">
                        <option value="">Sem etapa</option>
                        <?php foreach ($this->data['projectStages'] ?? [] as $stage): ?>
                            <option value="<?= (int) $stage['id'] ?>" <?= (string) ($form['proj_project_stage_id'] ?? '') === (string) $stage['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $stage['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Descrição</label>
                    <textarea name="description" id="description" rows="3" class="form-control"><?= htmlspecialchars((string) ($form['description'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="checklist_lines">Checklist</label>
                    <textarea name="checklist_lines" id="checklist_lines" rows="4" class="form-control" placeholder="Um item por linha"><?= htmlspecialchars((string) ($form['checklist_lines'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success btn-sm">Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>
