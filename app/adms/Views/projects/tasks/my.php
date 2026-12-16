<?php

$groups = $this->data['groups'] ?? [];
$sections = [
    'overdue' => 'Atrasadas',
    'today' => 'Hoje',
    'upcoming' => 'Próximas',
    'done' => 'Concluídas e canceladas',
];
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/task-form.css">
<?php $boardView = 'mine'; ?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Minhas atividades</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Minhas atividades</li>
        </ol>
    </div>

    <div class="monday-toolbar">
        <?php include __DIR__ . '/_nav.php'; ?>
    </div>
    <?php include './app/adms/Views/partials/alerts.php'; ?>
    <?php
    $openCount = count($groups['overdue'] ?? []) + count($groups['today'] ?? []) + count($groups['upcoming'] ?? []);
    $canUpdate = in_array('UpdateTask', $this->data['buttonPermission'] ?? [], true);
    ?>
    <?php if ($openCount === 0 && ($groups['done'] ?? []) === []): ?>
        <p class="text-muted">Nenhuma atividade no seu nome.</p>
    <?php endif; ?>
    <?php foreach ($sections as $key => $label): ?>
        <?php
        $rows = $groups[$key] ?? [];
        if ($rows === []) {
            continue;
        }
        $late = $key === 'overdue';
        ob_start();
        ?>
        <div class="table-responsive mb-2">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 8rem;">Origem</th>
                        <th>Atividade</th>
                        <th style="width: 14%;">Contexto</th>
                        <th style="width: 8rem;">Prazo</th>
                        <th style="width: 7rem;">Prioridade</th>
                        <th style="width: 8rem;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $item): ?>
                        <?php
                        $href = '';
                        if (!empty($item['task_id']) && $canUpdate) {
                            $href = $_ENV['URL_ADM'] . 'update-task/' . (int) $item['task_id'] . '?return_to=mine';
                        } elseif (!empty($item['href'])) {
                            $href = $_ENV['URL_ADM'] . ltrim((string) $item['href'], '/');
                        }
                        ?>
                        <tr>
                            <td><span class="badge text-bg-light border"><?= htmlspecialchars((string) ($item['source_label'] ?? '')) ?></span></td>
                            <td>
                                <?php if ($href !== ''): ?>
                                    <a href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars((string) ($item['title'] ?? '')) ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string) ($item['title'] ?? '')) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string) (($item['context'] ?? '') !== '' ? $item['context'] : '—')) ?></td>
                            <td class="<?= $late ? 'text-danger fw-semibold' : '' ?>"><?= htmlspecialchars((string) (($item['due_date'] ?? '') !== '' ? $item['due_date'] : '—')) ?></td>
                            <td><?= htmlspecialchars((string) (($item['priority_label'] ?? '') !== '' ? $item['priority_label'] : '—')) ?></td>
                            <td><?= htmlspecialchars((string) (($item['status_label'] ?? '') !== '' ? $item['status_label'] : '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php $table = ob_get_clean(); ?>
        <?php if ($key === 'done'): ?>
            <details class="task-fold">
                <summary><?= htmlspecialchars($label) ?> (<?= count($rows) ?>)</summary>
                <div class="task-fold-body"><?= $table ?></div>
            </details>
        <?php else: ?>
            <h3 class="h6 mt-3<?= $late ? ' text-danger' : '' ?>"><?= htmlspecialchars($label) ?> <span class="text-muted">(<?= count($rows) ?>)</span></h3>
            <?= $table ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
