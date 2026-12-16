<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$form = $this->data['form'] ?? [];
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<?php $boardView = ''; ?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Solicitar ao setor</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Solicitar</li>
        </ol>
    </div>
    <div class="monday-toolbar"><?php include __DIR__ . '/_nav.php'; ?></div>
    <div class="card mb-4 border-light shadow">
        <div class="card-body">
            <?php include './app/adms/Views/partials/alerts.php'; ?>
            <p class="text-muted">A solicitação entra na lista Solicitações do setor, em A fazer. O responsável pode ser escolhido depois.</p>
            <form method="POST" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_request_work') ?>">
                <div class="col-md-8">
                    <label class="form-label" for="title">O que você precisa</label>
                    <input class="form-control" name="title" id="title" required value="<?= htmlspecialchars((string) ($form['title'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="department_id">Setor</label>
                    <select class="form-select" name="department_id" id="department_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                            <option value="<?= (int) $dep['id'] ?>" <?= (string) ($form['department_id'] ?? '') === (string) $dep['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="priority">Prioridade</label>
                    <select class="form-select" name="priority" id="priority">
                        <?php foreach (ProjTaskHelper::PRIORITIES as $code => $label): ?>
                            <option value="<?= $code ?>" <?= ($form['priority'] ?? 'MEDIA') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="due_date">Prazo desejado</label>
                    <input class="form-control" type="date" name="due_date" id="due_date" value="<?= htmlspecialchars((string) ($form['due_date'] ?? '')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Detalhe</label>
                    <textarea class="form-control" name="description" id="description" rows="4"><?= htmlspecialchars((string) ($form['description'] ?? '')) ?></textarea>
                </div>
                <div class="col-12"><button class="btn btn-success btn-sm" type="submit">Enviar solicitação</button></div>
            </form>
        </div>
    </div>
</div>
