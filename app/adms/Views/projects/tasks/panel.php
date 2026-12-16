<?php

use App\adms\Helpers\ProjTaskHelper;

$panel = $this->data['panel'] ?? ['by_status' => [], 'overdue' => [], 'by_assignee' => []];
$choice = (string) ($this->data['department_choice'] ?? '');
$seesAll = !empty($this->data['seesAllDepartments']);
$byStatus = $panel['by_status'] ?? [];
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<?php $boardView = 'panel'; ?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Painel do setor</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Painel</li>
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

            <p class="mb-3">
                Tempo médio até concluir, nos últimos 90 dias:
                <strong><?= $this->data['cycleDays'] === null ? 'sem conclusões neste recorte.' : htmlspecialchars(number_format((float) $this->data['cycleDays'], 1, ',', '.')) . ' dias' ?></strong>
            </p>
            <div class="row g-2 mb-4">
                <?php foreach ($this->data['workStatuses'] ?? [] as $status): ?>
                    <div class="col-6 col-md">
                        <div class="border rounded p-2 h-100">
                            <div class="small text-muted"><?= htmlspecialchars((string) $status['label']) ?></div>
                            <div class="fs-4"><?= (int) ($byStatus[$status['code']] ?? 0) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="row g-3">
                <div class="col-lg-7">
                    <h3 class="h6">Atrasadas</h3>
                    <?php if (empty($panel['overdue'])): ?>
                        <p class="text-muted">Nenhuma tarefa atrasada.</p>
                    <?php else: ?>
                        <ul class="list-group">
                            <?php foreach ($panel['overdue'] as $task): ?>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>
                                        <a href="<?= $_ENV['URL_ADM'] ?>update-task/<?= (int) $task['id'] ?>?return_to=panel"><?= htmlspecialchars((string) $task['title']) ?></a>
                                        <small class="text-muted d-block"><?= htmlspecialchars((string) ($task['assignee_name'] ?? 'Sem responsável')) ?></small>
                                    </span>
                                    <span class="text-danger"><?= htmlspecialchars((string) $task['due_date']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="col-lg-5">
                    <h3 class="h6">Em aberto por responsável</h3>
                    <?php if (empty($panel['by_assignee'])): ?>
                        <p class="text-muted">Nenhuma tarefa em aberto.</p>
                    <?php else: ?>
                        <table class="table table-sm">
                            <thead><tr><th>Responsável</th><th class="text-end">Tarefas</th></tr></thead>
                            <tbody>
                                <?php foreach ($panel['by_assignee'] as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) $row['assignee_name']) ?></td>
                                        <td class="text-end"><?= (int) $row['total'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
