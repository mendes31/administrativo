<?php

use App\adms\Helpers\ProjTaskHelper;

$form = $form ?? ($this->data['form'] ?? []);
$statuses = $this->data['workStatuses'] ?? [];
$lists = $this->data['workLists'] ?? [];
$fields = $this->data['workFields'] ?? [];
$values = $this->data['fieldValues'] ?? [];
$followers = $this->data['followerIds'] ?? [];
if (!is_array($followers)) {
    $followers = [];
}
$planOpen = ($form['start_date'] ?? '') !== ''
    || ($form['estimated_hours'] ?? '') !== ''
    || (($form['class_of_service'] ?? 'PADRAO') !== 'PADRAO' && ($form['class_of_service'] ?? '') !== '')
    || ($form['recurrence_every'] ?? '') !== ''
    || ($form['list_id'] ?? '') !== '';
?>
<details class="task-fold" <?= $planOpen ? 'open' : '' ?>>
    <summary>Planejamento</summary>
    <div class="task-fold-body">
        <div class="row g-3">
<div class="col-md-6">
    <label class="form-label" for="start_date">Início</label>
    <input type="date" name="start_date" id="start_date" class="form-control" value="<?= htmlspecialchars(substr((string) ($form['start_date'] ?? ''), 0, 10)) ?>">
</div>
<div class="col-md-6">
    <label class="form-label" for="estimated_hours">Horas previstas</label>
    <input type="number" step="0.5" min="0" name="estimated_hours" id="estimated_hours" class="form-control" value="<?= htmlspecialchars((string) ($form['estimated_hours'] ?? '')) ?>">
</div>
<div class="col-md-6">
    <label class="form-label" for="class_of_service">Classe de serviço</label>
    <select name="class_of_service" id="class_of_service" class="form-select">
        <?php foreach (ProjTaskHelper::CLASSES as $code => $label): ?>
            <option value="<?= $code ?>" <?= ($form['class_of_service'] ?? 'PADRAO') === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="col-md-6">
    <label class="form-label" for="recurrence_every">Repetir ao concluir</label>
    <select name="recurrence_every" id="recurrence_every" class="form-select">
        <?php foreach (ProjTaskHelper::RECURRENCE as $code => $label): ?>
            <option value="<?= htmlspecialchars($code) ?>" <?= (string) ($form['recurrence_every'] ?? '') === (string) $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="col-md-6">
    <label class="form-label" for="list_id">Lista</label>
    <select name="list_id" id="list_id" class="form-select">
        <option value="">Sem lista</option>
        <?php foreach ($lists as $list): ?>
            <option value="<?= (int) $list['id'] ?>" <?= (string) ($form['list_id'] ?? '') === (string) $list['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $list['name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
        </div>
    </div>
</details>
<?php
$followerCandidates = $this->data['followerCandidates'] ?? [];
$followerNames = [];
foreach ($followerCandidates as $candidate) {
    $followerNames[(int) $candidate['id']] = (string) $candidate['name'];
}
$followerPicked = [];
foreach ($followers as $followerId) {
    $followerId = (int) $followerId;
    if ($followerId > 0 && isset($followerNames[$followerId])) {
        $followerPicked[] = ['id' => $followerId, 'name' => $followerNames[$followerId]];
    }
}
?>
<details class="task-fold" <?= $followerPicked !== [] ? 'open' : '' ?>>
    <summary>Seguidores</summary>
    <div class="task-fold-body">
    <label class="form-label" for="follower_search">Quem acompanha</label>
    <div class="work-follower-picker" id="follower_picker"
         data-users="<?= htmlspecialchars(json_encode($followerCandidates, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>">
        <div class="work-follower-picked">
            <?php foreach ($followerPicked as $picked): ?>
                <span class="work-follower-chip" data-id="<?= (int) $picked['id'] ?>">
                    <?= htmlspecialchars($picked['name']) ?>
                    <button type="button" aria-label="Remover">×</button>
                    <input type="hidden" name="follower_user_ids[]" value="<?= (int) $picked['id'] ?>">
                </span>
            <?php endforeach; ?>
        </div>
        <div class="work-follower-add">
            <input type="search" id="follower_search" class="form-control" placeholder="Buscar pessoa" autocomplete="off">
            <button type="button" class="btn btn-outline-primary" id="follower_add">Adicionar</button>
        </div>
        <div class="work-follower-results" hidden></div>
    </div>
    <small class="text-muted">Só pessoas ativas com acesso ao módulo. Quem segue vê a tarefa em Minhas atividades.</small>
    </div>
</details>
<style>
.work-follower-picked { display: flex; flex-wrap: wrap; gap: 0.35rem; margin-bottom: 0.5rem; }
.work-follower-chip { display: inline-flex; align-items: center; gap: 0.35rem; background: #e5f4ff; border-radius: 999px; padding: 0.15rem 0.55rem; font-size: 0.85rem; }
.work-follower-chip button { border: 0; background: transparent; line-height: 1; font-size: 1rem; }
.work-follower-add { display: flex; gap: 0.5rem; max-width: 28rem; }
.work-follower-add input { min-width: 0; flex: 1; }
.work-follower-results { border: 1px solid #e6e9ef; border-radius: 6px; margin-top: 0.35rem; max-height: 12rem; overflow: auto; }
.work-follower-results button { display: block; width: 100%; text-align: left; border: 0; background: #fff; padding: 0.4rem 0.6rem; }
.work-follower-results button:hover { background: #f4f6f8; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var picker = document.getElementById('follower_picker');
    if (!picker) return;
    var users = [];
    try { users = JSON.parse(picker.getAttribute('data-users') || '[]'); } catch (e) { users = []; }
    var input = document.getElementById('follower_search');
    var addButton = document.getElementById('follower_add');
    var results = picker.querySelector('.work-follower-results');
    var picked = picker.querySelector('.work-follower-picked');
    var matches = [];

    function selectedIds() {
        return Array.prototype.map.call(picked.querySelectorAll('input'), function (field) {
            return String(field.value);
        });
    }

    function addUser(user) {
        if (!user || selectedIds().indexOf(String(user.id)) !== -1) return;
        var chip = document.createElement('span');
        chip.className = 'work-follower-chip';
        chip.innerHTML = '<span></span><button type="button" aria-label="Remover">×</button><input type="hidden" name="follower_user_ids[]">';
        chip.querySelector('span').textContent = user.name;
        chip.querySelector('input').value = user.id;
        chip.querySelector('button').addEventListener('click', function () { chip.remove(); });
        picked.appendChild(chip);
        input.value = '';
        results.hidden = true;
        results.innerHTML = '';
    }

    function render() {
        var term = input.value.trim().toLocaleLowerCase();
        results.innerHTML = '';
        matches = [];
        if (term.length < 2) {
            results.hidden = true;
            return;
        }
        var chosen = selectedIds();
        users.forEach(function (user) {
            if (chosen.indexOf(String(user.id)) !== -1) return;
            var haystack = (user.name + ' ' + (user.department_name || '')).toLocaleLowerCase();
            if (haystack.indexOf(term) === -1) return;
            matches.push(user);
        });
        matches.slice(0, 8).forEach(function (user) {
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = user.department_name ? user.name + ' · ' + user.department_name : user.name;
            button.addEventListener('click', function () { addUser(user); });
            results.appendChild(button);
        });
        results.hidden = results.childElementCount === 0;
    }

    picked.querySelectorAll('.work-follower-chip button').forEach(function (button) {
        button.addEventListener('click', function () { button.parentElement.remove(); });
    });
    input.addEventListener('input', render);
    input.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (matches[0]) addUser(matches[0]);
    });
    addButton.addEventListener('click', function () {
        if (matches[0]) addUser(matches[0]);
    });
});
</script>
<?php
$customOpen = false;
foreach ($values as $currentValue) {
    if (trim((string) $currentValue) !== '') {
        $customOpen = true;
        break;
    }
}
?>
<?php if ($fields !== []): ?>
<details class="task-fold" <?= $customOpen ? 'open' : '' ?>>
    <summary>Campos do setor</summary>
    <div class="task-fold-body">
        <div class="row g-3">
<?php endif; ?>
<?php foreach ($fields as $field): ?>
    <?php
    $fieldId = (int) $field['id'];
    $current = (string) ($values[$fieldId] ?? ($form['custom_field'][$fieldId] ?? ''));
    $type = (string) ($field['field_type'] ?? 'TEXTO');
    ?>
    <div class="col-md-4">
        <label class="form-label" for="custom_field_<?= $fieldId ?>"><?= htmlspecialchars((string) $field['name']) ?></label>
        <?php if ($type === 'LISTA'): ?>
            <select class="form-select" name="custom_field[<?= $fieldId ?>]" id="custom_field_<?= $fieldId ?>">
                <option value="">Selecione</option>
                <?php foreach (array_filter(array_map('trim', explode(',', (string) ($field['options'] ?? '')))) as $option): ?>
                    <option value="<?= htmlspecialchars($option) ?>" <?= $current === $option ? 'selected' : '' ?>><?= htmlspecialchars($option) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($type === 'DATA'): ?>
            <input class="form-control" type="date" name="custom_field[<?= $fieldId ?>]" id="custom_field_<?= $fieldId ?>" value="<?= htmlspecialchars($current) ?>">
        <?php elseif ($type === 'NUMERO'): ?>
            <input class="form-control" type="number" step="any" name="custom_field[<?= $fieldId ?>]" id="custom_field_<?= $fieldId ?>" value="<?= htmlspecialchars($current) ?>">
        <?php else: ?>
            <input class="form-control" type="text" name="custom_field[<?= $fieldId ?>]" id="custom_field_<?= $fieldId ?>" value="<?= htmlspecialchars($current) ?>">
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php if ($fields !== []): ?>
        </div>
    </div>
</details>
<?php endif; ?>
<?php if ($statuses !== []): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var status = document.getElementById('status');
    var reason = document.getElementById('blocked_reason');
    if (!status || !reason) return;
    var blocked = <?= json_encode(array_values(array_map(static fn ($row) => (string) $row['code'], array_filter($statuses, static fn ($row) => ($row['category'] ?? '') === 'BLOQUEADO'))), JSON_UNESCAPED_UNICODE) ?>;
    var wrap = document.getElementById('blocked-reason-wrap');
    var project = document.getElementById('project_id');
    var stageField = document.getElementById('stage-field');
    function syncReason() {
        var needsReason = blocked.indexOf(status.value) !== -1;
        reason.required = needsReason;
        if (wrap) {
            wrap.hidden = !needsReason;
        }
    }
    if (project && stageField) {
        project.addEventListener('change', function () {
            stageField.hidden = project.value === '';
            if (project.value === '') {
                var stage = document.getElementById('proj_project_stage_id');
                if (stage) {
                    stage.value = '';
                }
            }
        });
    }
    status.addEventListener('change', syncReason);
    syncReason();
});
</script>
<?php endif; ?>
