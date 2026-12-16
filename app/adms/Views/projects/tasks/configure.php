<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\ProjTaskHelper;

$departmentId = (int) ($this->data['departmentId'] ?? 0);
$choice = (string) ($this->data['department_choice'] ?? '');
$token = CSRFHelper::generateCSRFToken('form_configure_work');
?>
<link rel="stylesheet" href="<?= $_ENV['URL_ADM'] ?>public/adms/css/projects/work-board.css">
<?php $boardView = ''; ?>
<div class="container-fluid px-4">
    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Configurar trabalho do setor</h2>
        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?= $_ENV['URL_ADM'] ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item">Gestão de Projetos</li>
            <li class="breadcrumb-item active">Configurar</li>
        </ol>
    </div>
    <div class="monday-toolbar"><?php include __DIR__ . '/_nav.php'; ?></div>
    <?php include './app/adms/Views/partials/alerts.php'; ?>
    <?php if (!empty($this->data['seesAllDepartments'])): ?>
        <form method="GET" class="mb-3">
            <select name="department_id" class="form-select form-select-sm" style="max-width: 320px;" onchange="this.form.submit()">
                <option value="">Escolha o setor</option>
                <?php foreach ($this->data['listDepartments'] ?? [] as $dep): ?>
                    <option value="<?= (int) $dep['id'] ?>" <?= (string) $dep['id'] === $choice ? 'selected' : '' ?>><?= htmlspecialchars($dep['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php endif; ?>
    <?php if (!empty($this->data['missingDepartment']) || !empty($this->data['needsChoice'])): ?>
        <div class="alert alert-warning">Escolha um setor para configurar listas, status e automações.</div>
    <?php else: ?>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border-light shadow-sm">
                    <div class="card-header">Listas</div>
                    <div class="card-body">
                        <ul class="list-group mb-3">
                            <?php foreach ($this->data['lists'] ?? [] as $list): ?>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span><?= htmlspecialchars((string) $list['name']) ?> <small class="text-muted"><?= htmlspecialchars((string) $list['kind']) ?></small></span>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                        <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                                        <input type="hidden" name="action" value="delete_list">
                                        <input type="hidden" name="id" value="<?= (int) $list['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remover</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form method="POST" class="row g-2">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                            <input type="hidden" name="action" value="save_list">
                            <div class="col-7"><input class="form-control form-control-sm" name="name" placeholder="Nome da lista" required></div>
                            <div class="col-5">
                                <select name="kind" class="form-select form-select-sm">
                                    <option value="ROTINA">Rotina</option>
                                    <option value="PROJETO">Projeto</option>
                                    <option value="SOLICITACOES">Solicitações</option>
                                </select>
                            </div>
                            <div class="col-12"><button class="btn btn-sm btn-success" type="submit">Adicionar lista</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-light shadow-sm">
                    <div class="card-header">Status</div>
                    <div class="card-body">
                        <ul class="list-group mb-3">
                            <?php foreach ($this->data['statuses'] ?? [] as $status): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="d-inline-flex align-items-center gap-2 flex-wrap">
                                        <span class="rounded-circle d-inline-block border" style="width: 12px; height: 12px; background: <?= htmlspecialchars((string) $status['color']) ?>"></span>
                                        <span><?= htmlspecialchars((string) $status['label']) ?></span>
                                        <span class="badge text-bg-light border"><?= htmlspecialchars(ProjTaskHelper::STATUS_CATEGORIES[$status['category']] ?? (string) $status['category']) ?></span>
                                        <?php if ($status['wip_limit'] !== null && $status['wip_limit'] !== ''): ?>
                                            <small class="text-muted">até <?= (int) $status['wip_limit'] ?><?= !empty($status['wip_enforce']) ? ', bloqueia' : '' ?></small>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ((int) ($status['id'] ?? 0) > 0): ?>
                                        <form method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                            <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                                            <input type="hidden" name="action" value="delete_status">
                                            <input type="hidden" name="id" value="<?= (int) $status['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Remover</button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form method="POST" class="row g-2">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                            <input type="hidden" name="action" value="save_status">
                            <div class="col-md-5">
                                <label class="form-label small mb-0">Nome</label>
                                <input class="form-control form-control-sm" name="label" placeholder="Nome do status" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-0">Cor</label>
                                <input class="form-control form-control-color form-control-sm w-100" type="color" name="color" value="#c4c4c4" title="Cor">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small mb-0">Categoria</label>
                                <select name="category" class="form-select form-select-sm">
                                    <?php foreach (ProjTaskHelper::STATUS_CATEGORIES as $code => $label): ?>
                                        <option value="<?= $code ?>"><?= htmlspecialchars($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-0">Limite na coluna</label>
                                <input class="form-control form-control-sm" type="number" min="1" name="wip_limit" placeholder="Sem limite">
                            </div>
                            <div class="col-8 form-check mt-2 ms-2">
                                <input class="form-check-input" type="checkbox" name="wip_enforce" value="1" id="wip_enforce">
                                <label class="form-check-label" for="wip_enforce">Impedir ao passar do limite</label>
                            </div>
                            <div class="col-12"><button class="btn btn-sm btn-success" type="submit">Adicionar status</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-light shadow-sm">
                    <div class="card-header">Campos da tarefa</div>
                    <div class="card-body">
                        <ul class="list-group mb-3">
                            <?php foreach ($this->data['fields'] ?? [] as $field): ?>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span><?= htmlspecialchars((string) $field['name']) ?> <small class="text-muted"><?= htmlspecialchars((string) $field['field_type']) ?></small></span>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                        <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                                        <input type="hidden" name="action" value="delete_field">
                                        <input type="hidden" name="id" value="<?= (int) $field['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remover</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form method="POST" class="row g-2">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                            <input type="hidden" name="action" value="save_field">
                            <div class="col-6"><input class="form-control form-control-sm" name="name" placeholder="Nome do campo" required></div>
                            <div class="col-6">
                                <select name="field_type" class="form-select form-select-sm">
                                    <option value="TEXTO">Texto</option>
                                    <option value="NUMERO">Número</option>
                                    <option value="DATA">Data</option>
                                    <option value="LISTA">Lista</option>
                                </select>
                            </div>
                            <div class="col-12"><input class="form-control form-control-sm" name="options" placeholder="Opções da lista, separadas por vírgula"></div>
                            <div class="col-12"><button class="btn btn-sm btn-success" type="submit">Adicionar campo</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-light shadow-sm">
                    <div class="card-header">Automações</div>
                    <div class="card-body">
                        <ul class="list-group mb-3">
                            <?php foreach ($this->data['automations'] ?? [] as $rule): ?>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span><?= htmlspecialchars((string) $rule['name']) ?> <small class="text-muted">quando <?= htmlspecialchars((string) $rule['when_status']) ?></small></span>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                        <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                                        <input type="hidden" name="action" value="delete_automation">
                                        <input type="hidden" name="id" value="<?= (int) $rule['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remover</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form method="POST" class="row g-2">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="department_id" value="<?= $departmentId ?>">
                            <input type="hidden" name="action" value="save_automation">
                            <div class="col-12"><input class="form-control form-control-sm" name="name" placeholder="Nome" required></div>
                            <div class="col-6">
                                <select name="when_status" class="form-select form-select-sm" required>
                                    <?php foreach ($this->data['statuses'] ?? [] as $status): ?>
                                        <option value="<?= htmlspecialchars((string) $status['code']) ?>"><?= htmlspecialchars((string) $status['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <select name="action_type" class="form-select form-select-sm">
                                    <option value="NOTIFICAR_SEGUIDORES">Avisar quem segue</option>
                                    <option value="DEFINIR_RESPONSAVEL">Definir responsável</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <select name="action_user_id" class="form-select form-select-sm">
                                    <option value="">Responsável da automação</option>
                                    <?php foreach ($this->data['listUsers'] ?? [] as $user): ?>
                                        <option value="<?= (int) $user['id'] ?>"><?= htmlspecialchars($user['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12"><button class="btn btn-sm btn-success" type="submit">Adicionar automação</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
