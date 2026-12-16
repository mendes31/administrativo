<?php
$counts = $this->data['counts'] ?? [];
$sections = $this->data['sections'] ?? [];
$grouped = $this->data['grouped'] ?? [];
$filterSecao = (string) ($this->data['filter_secao'] ?? '');
$filterStatus = (string) ($this->data['filter_status'] ?? '');
$csrf = (string) ($this->data['csrf_token'] ?? '');
$canSave = in_array('SaveRdc658ChecklistItem', $this->data['buttonPermission'] ?? [], true);
$statusLabels = [
    'pendente' => 'Pendente',
    'em_andamento' => 'Em andamento',
    'feito' => 'Feito',
    'dispensado' => 'Dispensado',
];
$statusClass = [
    'pendente' => 'secondary',
    'em_andamento' => 'warning',
    'feito' => 'success',
    'dispensado' => 'dark',
];
$percent = (int) ($counts['percent'] ?? 0);
$h = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};
?>

<div class="container-fluid px-4">
    <?php include __DIR__ . '/../partials/alerts.php'; ?>

    <div class="mb-1 hstack gap-2 flex-wrap">
        <h2 class="mt-3">
            <i class="fas fa-clipboard-check me-2"></i>Adequação RDC 658
        </h2>
        <div class="ms-auto mb-3 mt-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard">Dashboard</a></li>
                <li class="breadcrumb-item">Administração</li>
                <li class="breadcrumb-item">Logs</li>
                <li class="breadcrumb-item active">RDC 658</li>
            </ol>
        </div>
    </div>

    <div class="alert alert-light border small">
        Acompanhamento da adequação à RDC 658 e à IN 134. Esta tela só abre para o nível
        <strong>Super Administrador</strong>. A matriz de permissões não libera o acesso.
        Itens dispensados ficam de fora do percentual.
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Feitos</div>
                <div class="fs-4 fw-semibold text-success"><?= (int) ($counts['feito'] ?? 0) ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Em andamento</div>
                <div class="fs-4 fw-semibold text-warning"><?= (int) ($counts['em_andamento'] ?? 0) ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Pendentes</div>
                <div class="fs-4 fw-semibold"><?= (int) ($counts['pendente'] ?? 0) ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Andamento</div>
                <div class="fs-4 fw-semibold"><?= $percent ?>%</div>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar bg-success" style="width: <?= $percent ?>%;"></div>
                </div>
            </div></div>
        </div>
    </div>

    <form method="get" action="<?= $_ENV['URL_ADM'] ?>rdc658-checklist" class="row g-2 align-items-end mb-3">
        <div class="col-md-4">
            <label class="form-label small mb-1" for="secao">Seção</label>
            <select class="form-select form-select-sm" id="secao" name="secao">
                <option value="">Todas</option>
                <?php foreach ($sections as $section): ?>
                    <option value="<?= $h((string) $section['code']) ?>" <?= $filterSecao === (string) $section['code'] ? 'selected' : '' ?>>
                        <?= $h((string) $section['code'] . ' — ' . $section['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1" for="status">Situação</label>
            <select class="form-select form-select-sm" id="status" name="status">
                <option value="">Todas</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= $h($value) ?>" <?= $filterStatus === $value ? 'selected' : '' ?>><?= $h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto">
            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $_ENV['URL_ADM'] ?>rdc658-checklist">Limpar</a>
        </div>
    </form>

    <?php if ($canSave): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <button class="btn btn-link text-decoration-none p-0" type="button" data-bs-toggle="collapse" data-bs-target="#novo-item-rdc">
                    Incluir item
                </button>
            </div>
            <div class="collapse" id="novo-item-rdc">
                <div class="card-body">
                    <form method="post" action="<?= $_ENV['URL_ADM'] ?>save-rdc658-checklist-item" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="filter_secao" value="<?= $h($filterSecao) ?>">
                        <input type="hidden" name="filter_status" value="<?= $h($filterStatus) ?>">
                        <div class="col-md-4">
                            <label class="form-label" for="section_mode">Seção</label>
                            <select class="form-select" id="section_mode" name="section_mode">
                                <option value="existing">Seção existente</option>
                                <option value="new">Nova seção</option>
                            </select>
                        </div>
                        <div class="col-md-8" id="section-existing">
                            <label class="form-label" for="section_id">Seção existente</label>
                            <select class="form-select" id="section_id" name="section_id">
                                <?php foreach ($sections as $section): ?>
                                    <option value="<?= (int) $section['id'] ?>"><?= $h((string) $section['code'] . ' — ' . $section['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-none" id="section-new-code">
                            <label class="form-label" for="new_section_code">Código da seção</label>
                            <input class="form-control" id="new_section_code" name="new_section_code" maxlength="20" placeholder="Ex.: G">
                        </div>
                        <div class="col-md-5 d-none" id="section-new-title">
                            <label class="form-label" for="new_section_title">Nome da seção</label>
                            <input class="form-control" id="new_section_title" name="new_section_title" maxlength="160">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="code">Código do item</label>
                            <input class="form-control" id="code" name="code" maxlength="20" required placeholder="Ex.: A10">
                        </div>
                        <div class="col-md-9">
                            <label class="form-label" for="new_title">Texto</label>
                            <input class="form-control" id="new_title" name="title" required maxlength="2000">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-sm">Incluir</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($grouped === []): ?>
        <div class="alert alert-info">Nenhum item neste filtro.</div>
    <?php endif; ?>

    <div class="accordion" id="rdc658-accordion">
        <?php foreach ($grouped as $section): ?>
            <?php
            $sectionDom = 'sec-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $section['code']);
            $doneInSection = 0;
            $doingInSection = 0;
            foreach ($section['items'] as $itemRow) {
                if (($itemRow['status'] ?? '') === 'feito') {
                    $doneInSection++;
                } elseif (($itemRow['status'] ?? '') === 'em_andamento') {
                    $doingInSection++;
                }
            }
            ?>
            <div class="accordion-item mb-2 border shadow-sm">
                <h2 class="accordion-header" id="head-<?= $h($sectionDom) ?>">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $h($sectionDom) ?>">
                        <span class="me-2 fw-semibold"><?= $h((string) $section['code']) ?></span>
                        <?= $h((string) $section['title']) ?>
                        <span class="badge bg-light text-dark ms-2"><?= $doneInSection ?>/<?= count($section['items']) ?> feitos</span>
                        <?php if ($doingInSection > 0): ?>
                            <span class="badge bg-warning text-dark ms-1"><?= $doingInSection ?> em andamento</span>
                        <?php endif; ?>
                    </button>
                </h2>
                <div id="<?= $h($sectionDom) ?>" class="accordion-collapse collapse" data-bs-parent="#rdc658-accordion">
                    <div class="accordion-body">
                        <?php if ($section['note'] !== ''): ?>
                            <p class="text-muted small"><?= $h((string) $section['note']) ?></p>
                        <?php endif; ?>
                        <?php foreach ($section['items'] as $item): ?>
                            <?php
                            $itemId = (int) $item['id'];
                            $itemStatus = (string) ($item['status'] ?? 'pendente');
                            ?>
                            <form method="post" action="<?= $_ENV['URL_ADM'] ?>save-rdc658-checklist-item" class="border rounded p-3 mb-3" id="item-<?= $itemId ?>">
                                <input type="hidden" name="csrf_token" value="<?= $h($csrf) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= $itemId ?>">
                                <input type="hidden" name="filter_secao" value="<?= $h($filterSecao) ?>">
                                <input type="hidden" name="filter_status" value="<?= $h($filterStatus) ?>">
                                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                    <span class="badge bg-primary"><?= $h((string) $item['code']) ?></span>
                                    <span class="badge bg-<?= $h($statusClass[$itemStatus] ?? 'secondary') ?>"><?= $h($statusLabels[$itemStatus] ?? $itemStatus) ?></span>
                                    <?php if (($item['origin'] ?? '') === 'manual'): ?>
                                        <span class="badge bg-info text-dark">incluído depois</span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['updated_by_name'])): ?>
                                        <span class="text-muted small ms-auto">
                                            <?= $h((string) $item['updated_by_name']) ?>
                                            <?php if (!empty($item['updated_at'])): ?>
                                                · <?= $h((string) $item['updated_at']) ?>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small mb-1" for="title-<?= $itemId ?>">Item</label>
                                    <textarea class="form-control form-control-sm" id="title-<?= $itemId ?>" name="title" rows="2" <?= $canSave ? '' : 'readonly' ?>><?= $h((string) $item['title']) ?></textarea>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1" for="status-<?= $itemId ?>">Situação</label>
                                        <select class="form-select form-select-sm" id="status-<?= $itemId ?>" name="status" <?= $canSave ? '' : 'disabled' ?>>
                                            <?php foreach ($statusLabels as $value => $label): ?>
                                                <option value="<?= $h($value) ?>" <?= $itemStatus === $value ? 'selected' : '' ?>><?= $h($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-7">
                                        <label class="form-label small mb-1" for="evidence-<?= $itemId ?>">Evidência</label>
                                        <input class="form-control form-control-sm" id="evidence-<?= $itemId ?>" name="evidence" maxlength="4000" value="<?= $h((string) ($item['evidence'] ?? '')) ?>" <?= $canSave ? '' : 'readonly' ?> placeholder="Data, link, commit ou observação">
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <?php if ($canSave): ?>
                                            <button type="submit" class="btn btn-primary btn-sm w-100">Salvar</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
(function () {
    var mode = document.getElementById('section_mode');
    if (!mode) return;
    var existing = document.getElementById('section-existing');
    var newCode = document.getElementById('section-new-code');
    var newTitle = document.getElementById('section-new-title');
    function sync() {
        var isNew = mode.value === 'new';
        existing.classList.toggle('d-none', isNew);
        newCode.classList.toggle('d-none', !isNew);
        newTitle.classList.toggle('d-none', !isNew);
    }
    mode.addEventListener('change', sync);
    sync();
    if (window.location.hash) {
        var target = document.querySelector(window.location.hash);
        if (target) {
            var pane = target.closest('.accordion-collapse');
            if (pane) pane.classList.add('show');
            target.scrollIntoView({block: 'center'});
        }
    }
})();
</script>
