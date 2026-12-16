<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$groups = $this->data['groups'] ?? [];
$sections = [
    'overdue' => 'Atrasadas',
    'today' => 'Hoje',
    'upcoming' => 'Próximas',
    'done' => 'Concluídas e canceladas',
];
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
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

    <div class="card mb-4 border-light shadow">
        <div class="card-header hstack gap-2 flex-wrap">
            <span>Tarefas sob sua responsabilidade, com ou sem projeto.</span>
            <?php include __DIR__ . '/_nav.php'; ?>
        </div>
        <div class="card-body">
            <?php include './app/adms/Views/partials/alerts.php'; ?>
            <?php foreach ($sections as $key => $label): ?>
                <?php $rows = $groups[$key] ?? []; ?>
                <h3 class="h6 mt-3"><?= htmlspecialchars($label) ?> <span class="text-muted">(<?= count($rows) ?>)</span></h3>
                <?php if ($rows === []): ?>
                    <p class="text-muted mb-2">Nenhuma tarefa neste grupo.</p>
                <?php else: ?>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Tarefa</th>
                                    <th>Setor</th>
                                    <th>Projeto</th>
                                    <th>Prazo</th>
                                    <th>Prioridade</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $task): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) $task['title']) ?></td>
                                        <td><?= htmlspecialchars((string) ($task['department_name'] ?? '')) ?></td>
                                        <td><?= htmlspecialchars((string) ($task['project_name'] ?? '—')) ?></td>
                                        <td><?= htmlspecialchars((string) ($task['due_date'] ?: '—')) ?></td>
                                        <td><?= htmlspecialchars(ProjTaskHelper::priority((string) $task['priority'])) ?></td>
                                        <td><span class="badge <?= ProjTaskHelper::statusClass((string) $task['status']) ?>"><?= htmlspecialchars(ProjTaskHelper::status((string) $task['status'])) ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <?php if (in_array('UpdateTask', $this->data['buttonPermission'] ?? [], true)): ?>
                                                <a class="btn btn-warning btn-sm" href="<?= $_ENV['URL_ADM'] ?>update-task/<?= (int) $task['id'] ?>"><i class="fas fa-pen-to-square"></i></a>
                                            <?php endif; ?>
                                            <?php if (in_array('DeleteTask', $this->data['buttonPermission'] ?? [], true)): ?>
                                                <form action="<?= $_ENV['URL_ADM'] ?>delete-task" method="POST" class="d-inline" onsubmit="return confirm('Apagar esta tarefa?');">
                                                    <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_delete_task') ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                                                    <button class="btn btn-danger btn-sm" type="submit"><i class="fa-regular fa-trash-can"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
