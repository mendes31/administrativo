<?php

$rows = $this->data['rows'] ?? [];
$max = (float) ($this->data['maxHours'] ?? 1);
$choice = (string) ($this->data['department_choice'] ?? '');
$seesAll = !empty($this->data['seesAllDepartments']);
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<?php $boardView = ''; ?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Carga do setor</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Carga</li>
        </ol>
    </div>
    <div class="monday-toolbar"><?php include __DIR__ . '/_nav.php'; ?></div>
    <div class="card mb-4 border-light shadow">
        <div class="card-body">
            <?php include './app/adms/Views/partials/alerts.php'; ?>
            <?php if (!empty($this->data['missingDepartment'])): ?>
                <div class="alert alert-warning">Seu usuário não tem departamento.</div>
            <?php endif; ?>
            <?php if ($seesAll): ?>
                <form method="GET" class="mb-3">
                    <select name="department_id" class="form-select form-select-sm" style="max-width: 320px;" onchange="this.form.submit()">
                        <option value="all" <?= $choice === 'all' ? 'selected' : '' ?>>Todos os setores</option>
                        <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                            <option value="<?= (int) $dep['id'] ?>" <?= (string) $dep['id'] === $choice ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
            <p class="text-muted">Horas previstas das tarefas em aberto e horas lançadas nos últimos 7 dias.</p>
            <?php if ($rows === []): ?>
                <p class="text-muted">Nenhuma tarefa em aberto neste recorte.</p>
            <?php else: ?>
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Pessoa</th>
                            <th class="text-end">Em aberto</th>
                            <th>Horas previstas</th>
                            <th class="text-end">Lançadas (7 dias)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <?php $width = max(4, (int) round(((float) $row['estimated_hours'] / $max) * 100)); ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $row['assignee_name']) ?></td>
                                <td class="text-end"><?= (int) $row['open_count'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="flex-grow-1 bg-light rounded" style="height: 10px;">
                                            <div class="bg-warning rounded" style="height: 10px; width: <?= $width ?>%;"></div>
                                        </div>
                                        <span class="small"><?= htmlspecialchars(number_format((float) $row['estimated_hours'], 1, ',', '.')) ?> h</span>
                                    </div>
                                </td>
                                <td class="text-end"><?= htmlspecialchars(number_format((float) $row['logged_hours'], 1, ',', '.')) ?> h</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
