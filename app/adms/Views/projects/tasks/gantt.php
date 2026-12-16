<?php

$project = $this->data['project'] ?? [];
$bars = [];
$push = static function (string $kind, string $title, ?string $start, ?string $end) use (&$bars): void {
    $start = $start && preg_match('/^\d{4}-\d{2}-\d{2}/', $start) ? substr($start, 0, 10) : '';
    $end = $end && preg_match('/^\d{4}-\d{2}-\d{2}/', $end) ? substr($end, 0, 10) : '';
    if ($start === '' && $end === '') {
        return;
    }
    if ($start === '') {
        $start = $end;
    }
    if ($end === '' || $end < $start) {
        $end = $start;
    }
    $bars[] = ['kind' => $kind, 'title' => $title, 'start' => $start, 'end' => $end];
};
foreach ($this->data['stages'] ?? [] as $stage) {
    $push('Etapa', (string) ($stage['name'] ?? ''), (string) ($stage['expected_start_date'] ?? $stage['start_date'] ?? ''), (string) ($stage['expected_end_date'] ?? ''));
}
foreach ($this->data['tasks'] ?? [] as $task) {
    $push('Tarefa', (string) ($task['title'] ?? ''), (string) ($task['start_date'] ?: $task['created_at'] ?? ''), (string) ($task['due_date'] ?? ''));
}
$min = null;
$max = null;
foreach ($bars as $bar) {
    $min = $min === null || $bar['start'] < $min ? $bar['start'] : $min;
    $max = $max === null || $bar['end'] > $max ? $bar['end'] : $max;
}
$span = 1;
if ($min !== null && $max !== null) {
    $span = max(1, (int) ((strtotime($max) - strtotime($min)) / 86400) + 1);
}
?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Linha do tempo</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>list-projects" class="text-decoration-none">Projetos</a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars((string) ($project['name'] ?? '')) ?></li>
        </ol>
    </div>
    <div class="card mb-4 border-light shadow">
        <div class="card-header">
            <a class="btn btn-sm btn-outline-secondary" href="<?= $_ENV['URL_ADM'] ?>update-project/<?= (int) ($project['id'] ?? 0) ?>">Voltar ao projeto</a>
        </div>
        <div class="card-body">
            <?php if ($bars === []): ?>
                <p class="text-muted">Não há etapas nem tarefas com data neste projeto.</p>
            <?php else: ?>
                <p class="small text-muted"><?= htmlspecialchars((string) $min) ?> a <?= htmlspecialchars((string) $max) ?></p>
                <?php foreach ($bars as $bar): ?>
                    <?php
                    $offset = (int) ((strtotime($bar['start']) - strtotime((string) $min)) / 86400);
                    $length = max(1, (int) ((strtotime($bar['end']) - strtotime($bar['start'])) / 86400) + 1);
                    $left = round($offset / $span * 100, 2);
                    $width = max(2, round($length / $span * 100, 2));
                    ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div style="width: 220px;" class="small text-truncate" title="<?= htmlspecialchars($bar['title']) ?>">
                            <span class="text-muted"><?= htmlspecialchars($bar['kind']) ?></span>
                            <?= htmlspecialchars($bar['title']) ?>
                        </div>
                        <div class="flex-grow-1 bg-light rounded position-relative" style="height: 18px;">
                            <div class="rounded position-absolute <?= $bar['kind'] === 'Etapa' ? 'bg-primary' : 'bg-success' ?>" style="top: 2px; height: 14px; left: <?= $left ?>%; width: <?= $width ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
