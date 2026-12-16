<?php

declare(strict_types=1);

namespace App\adms\Models\Repository\projects;

use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Services\DbConnection;
use PDO;
use Throwable;

/**
 * Listas, status, campos, seguidores, horas, histórico e automações do setor.
 */
class ProjWorkCatalogRepository extends DbConnection
{
    /**
     * @return list<array<string, mixed>>
     */
    public function statuses(int $departmentId): array
    {
        if ($departmentId <= 0) {
            return $this->defaultStatusRows();
        }
        $rows = $this->statusRows($departmentId);
        if ($rows === []) {
            $this->seedStatuses($departmentId);
            $rows = $this->statusRows($departmentId);
        }

        return $rows !== [] ? $rows : $this->defaultStatusRows();
    }

    /**
     * @param list<array<string, mixed>> $tasks
     * @return list<array<string, mixed>>
     */
    public function boardStatuses(?int $departmentId, array $tasks): array
    {
        $rows = ($departmentId !== null && $departmentId > 0)
            ? $this->statuses($departmentId)
            : $this->defaultStatusRows();
        $known = [];
        foreach ($rows as $row) {
            $known[(string) $row['code']] = true;
        }
        foreach ($tasks as $task) {
            $code = strtoupper(trim((string) ($task['status'] ?? '')));
            if ($code === '' || isset($known[$code])) {
                continue;
            }
            $rows[] = [
                'code' => $code,
                'label' => ProjTaskHelper::status($code),
                'color' => ProjTaskHelper::statusColor($code),
                'category' => ProjTaskHelper::categoryOfDefault($code),
                'wip_limit' => null,
                'wip_enforce' => 0,
            ];
            $known[$code] = true;
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function statusCodes(int $departmentId): array
    {
        $codes = [];
        foreach ($this->statuses($departmentId) as $row) {
            $codes[] = (string) $row['code'];
        }

        return $codes;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function statusRow(int $departmentId, string $code): ?array
    {
        foreach ($this->statuses($departmentId) as $row) {
            if ((string) $row['code'] === strtoupper($code)) {
                return $row;
            }
        }

        return null;
    }

    public function isClosed(int $departmentId, string $code): bool
    {
        $row = $this->statusRow($departmentId, $code);
        $category = (string) ($row['category'] ?? ProjTaskHelper::categoryOfDefault($code));

        return in_array($category, ['CONCLUIDO', 'CANCELADO'], true);
    }

    /**
     * @return array{over: bool, block: bool, message: string}
     */
    public function wipState(int $departmentId, string $status, int $ignoreTaskId = 0): array
    {
        $empty = ['over' => false, 'block' => false, 'message' => ''];
        $row = $this->statusRow($departmentId, $status);
        if ($row === null || $row['wip_limit'] === null || $row['wip_limit'] === '') {
            return $empty;
        }
        $limit = (int) $row['wip_limit'];
        if ($limit <= 0) {
            return $empty;
        }
        $sql = 'SELECT COUNT(*) FROM proj_tasks WHERE department_id = :dept AND status = :status AND id <> :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $ignoreTaskId, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int) $stmt->fetchColumn();
        if ($count < $limit) {
            return $empty;
        }
        $message = 'O limite de "' . $row['label'] . '" é ' . $limit . '. Esta coluna ficaria com ' . ($count + 1) . '.';

        return [
            'over' => true,
            'block' => !empty($row['wip_enforce']),
            'message' => $message,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lists(int $departmentId): array
    {
        if ($departmentId <= 0 || !$this->tableReady('proj_work_lists')) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT id, name, kind, position FROM proj_work_lists WHERE department_id = :dept ORDER BY position ASC, id ASC'
        );
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function listBelongs(int $listId, int $departmentId): bool
    {
        if ($listId <= 0) {
            return false;
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT id FROM proj_work_lists WHERE id = :id AND department_id = :dept LIMIT 1'
        );
        $stmt->bindValue(':id', $listId, PDO::PARAM_INT);
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    public function ensureRequestList(int $departmentId): int
    {
        foreach ($this->lists($departmentId) as $list) {
            if ((string) $list['kind'] === 'SOLICITACOES') {
                return (int) $list['id'];
            }
        }

        return $this->saveList($departmentId, 'Solicitações', 'SOLICITACOES');
    }

    public function saveList(int $departmentId, string $name, string $kind): int
    {
        $name = trim($name);
        if ($departmentId <= 0 || $name === '') {
            return 0;
        }
        if (!in_array($kind, ['ROTINA', 'PROJETO', 'SOLICITACOES'], true)) {
            $kind = 'ROTINA';
        }
        $position = count($this->lists($departmentId)) + 1;
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO proj_work_lists (department_id, name, kind, position, created_at)
             VALUES (:dept, :name, :kind, :position, :created_at)'
        );
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':kind', $kind);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
        $stmt->execute();

        return (int) $this->getConnection()->lastInsertId();
    }

    /**
     * @return array{ok: bool, error: string}
     */
    public function saveStatus(int $departmentId, string $label, string $category, string $color, ?int $wipLimit, bool $enforce, string $code = ''): array
    {
        if ($departmentId <= 0 || trim($label) === '') {
            return ['ok' => false, 'error' => 'Informe o nome do status.'];
        }
        if (!isset(ProjTaskHelper::STATUS_CATEGORIES[$category])) {
            $category = 'ABERTO';
        }
        $code = $code !== '' ? ProjTaskHelper::normalizeStatus($code, [$code]) : ProjTaskHelper::codeFromLabel($label);
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#c4c4c4';
        }
        $existing = $this->statusRow($departmentId, $code);
        if ($existing && (int) ($existing['id'] ?? 0) > 0) {
            $stmt = $this->getConnection()->prepare(
                'UPDATE proj_work_statuses
                    SET label = :label, color = :color, category = :category, wip_limit = :wip_limit, wip_enforce = :wip_enforce
                  WHERE id = :id AND department_id = :dept'
            );
            $stmt->bindValue(':id', (int) $existing['id'], PDO::PARAM_INT);
        } else {
            $position = count($this->statuses($departmentId)) + 1;
            $stmt = $this->getConnection()->prepare(
                'INSERT INTO proj_work_statuses
                    (department_id, code, label, color, category, position, wip_limit, wip_enforce)
                 VALUES
                    (:dept, :code, :label, :color, :category, :position, :wip_limit, :wip_enforce)'
            );
            $stmt->bindValue(':code', $code);
            $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        }
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->bindValue(':label', trim($label));
        $stmt->bindValue(':color', $color);
        $stmt->bindValue(':category', $category);
        $stmt->bindValue(':wip_limit', $wipLimit !== null && $wipLimit > 0 ? $wipLimit : null, $wipLimit !== null && $wipLimit > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':wip_enforce', $enforce ? 1 : 0, PDO::PARAM_INT);
        $stmt->execute();

        return ['ok' => true, 'error' => ''];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fields(int $departmentId): array
    {
        if ($departmentId <= 0 || !$this->tableReady('proj_custom_fields')) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT id, name, field_type, options, position FROM proj_custom_fields
             WHERE department_id = :dept ORDER BY position ASC, id ASC'
        );
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function saveField(int $departmentId, string $name, string $type, string $options): int
    {
        $name = trim($name);
        if ($departmentId <= 0 || $name === '') {
            return 0;
        }
        if (!in_array($type, ['TEXTO', 'NUMERO', 'DATA', 'LISTA'], true)) {
            $type = 'TEXTO';
        }
        $position = count($this->fields($departmentId)) + 1;
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO proj_custom_fields (department_id, name, field_type, options, position)
             VALUES (:dept, :name, :type, :options, :position)'
        );
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':options', trim($options) !== '' ? trim($options) : null);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->getConnection()->lastInsertId();
    }

    /**
     * @return array<int, string>
     */
    public function fieldValues(int $taskId): array
    {
        if ($taskId <= 0 || !$this->tableReady('proj_custom_field_values')) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT field_id, value FROM proj_custom_field_values WHERE task_id = :task'
        );
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->execute();
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $out[(int) $row['field_id']] = (string) ($row['value'] ?? '');
        }

        return $out;
    }

    /**
     * @param array<int|string, mixed> $values
     */
    public function saveFieldValues(int $taskId, int $departmentId, array $values): void
    {
        if ($taskId <= 0) {
            return;
        }
        $allowed = [];
        foreach ($this->fields($departmentId) as $field) {
            $allowed[(int) $field['id']] = true;
        }
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO proj_custom_field_values (field_id, task_id, value)
             VALUES (:field, :task, :value)
             ON DUPLICATE KEY UPDATE value = VALUES(value)'
        );
        foreach ($values as $fieldId => $value) {
            $fieldId = (int) $fieldId;
            if ($fieldId <= 0 || !isset($allowed[$fieldId])) {
                continue;
            }
            $text = trim((string) $value);
            $stmt->bindValue(':field', $fieldId, PDO::PARAM_INT);
            $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
            $stmt->bindValue(':value', $text !== '' ? $text : null);
            $stmt->execute();
        }
    }

    /**
     * @return list<int>
     */
    public function followerIds(int $taskId): array
    {
        if ($taskId <= 0 || !$this->tableReady('proj_task_followers')) {
            return [];
        }
        $stmt = $this->getConnection()->prepare('SELECT user_id FROM proj_task_followers WHERE task_id = :task');
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->execute();
        $ids = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $ids[] = (int) $row['user_id'];
        }

        return $ids;
    }

    public function isFollower(int $taskId, int $userId): bool
    {
        return $taskId > 0 && $userId > 0 && in_array($userId, $this->followerIds($taskId), true);
    }

    /**
     * @param list<int> $userIds
     */
    public function setFollowers(int $taskId, array $userIds): void
    {
        if ($taskId <= 0 || !$this->tableReady('proj_task_followers')) {
            return;
        }
        $delete = $this->getConnection()->prepare('DELETE FROM proj_task_followers WHERE task_id = :task');
        $delete->bindValue(':task', $taskId, PDO::PARAM_INT);
        $delete->execute();
        $insert = $this->getConnection()->prepare(
            'INSERT IGNORE INTO proj_task_followers (task_id, user_id) VALUES (:task, :user)'
        );
        $seen = [];
        foreach ($userIds as $userId) {
            $userId = (int) $userId;
            if ($userId <= 0 || isset($seen[$userId])) {
                continue;
            }
            $seen[$userId] = true;
            $insert->bindValue(':task', $taskId, PDO::PARAM_INT);
            $insert->bindValue(':user', $userId, PDO::PARAM_INT);
            $insert->execute();
        }
    }

    public function logStatus(int $taskId, ?string $from, string $to, int $userId): void
    {
        if ($taskId <= 0 || $to === '' || !$this->tableReady('proj_task_status_log')) {
            return;
        }
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO proj_task_status_log (task_id, from_status, to_status, user_id, created_at)
             VALUES (:task, :from_status, :to_status, :user_id, :created_at)'
        );
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->bindValue(':from_status', $from !== null && $from !== '' ? $from : null);
        $stmt->bindValue(':to_status', $to);
        $stmt->bindValue(':user_id', $userId > 0 ? $userId : null, $userId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
        $stmt->execute();
    }

    public function addTime(int $taskId, int $userId, string $date, float $hours, string $note): bool
    {
        if ($taskId <= 0 || $userId <= 0 || $hours <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO proj_task_time_entries (task_id, user_id, work_date, hours, note, created_at)
             VALUES (:task, :user, :work_date, :hours, :note, :created_at)'
        );
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->bindValue(':user', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':work_date', $date);
        $stmt->bindValue(':hours', $hours);
        $stmt->bindValue(':note', trim($note) !== '' ? trim($note) : null);
        $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));

        return $stmt->execute();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function timeEntries(int $taskId): array
    {
        if ($taskId <= 0 || !$this->tableReady('proj_task_time_entries')) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT e.work_date, e.hours, e.note, u.name AS user_name
             FROM proj_task_time_entries e
             INNER JOIN adms_users u ON u.id = e.user_id
             WHERE e.task_id = :task
             ORDER BY e.work_date DESC, e.id DESC
             LIMIT 30'
        );
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function automations(int $departmentId): array
    {
        if ($departmentId <= 0 || !$this->tableReady('proj_work_automations')) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT id, name, when_status, action_type, action_user_id, active
             FROM proj_work_automations WHERE department_id = :dept ORDER BY id ASC'
        );
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function saveAutomation(int $departmentId, string $name, string $whenStatus, string $action, int $userId): int
    {
        $name = trim($name);
        if ($departmentId <= 0 || $name === '' || $whenStatus === '') {
            return 0;
        }
        if (!in_array($action, ['NOTIFICAR_SEGUIDORES', 'DEFINIR_RESPONSAVEL'], true)) {
            return 0;
        }
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO proj_work_automations (department_id, name, when_status, action_type, action_user_id, active)
             VALUES (:dept, :name, :when_status, :action, :user_id, 1)'
        );
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':when_status', $whenStatus);
        $stmt->bindValue(':action', $action);
        $stmt->bindValue(':user_id', $userId > 0 ? $userId : null, $userId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->execute();

        return (int) $this->getConnection()->lastInsertId();
    }

    public function deleteOwned(string $table, int $id, int $departmentId): void
    {
        $allowed = [
            'proj_work_lists' => true,
            'proj_work_statuses' => true,
            'proj_custom_fields' => true,
            'proj_work_automations' => true,
        ];
        if ($id <= 0 || $departmentId <= 0 || !isset($allowed[$table])) {
            return;
        }
        $stmt = $this->getConnection()->prepare("DELETE FROM {$table} WHERE id = :id AND department_id = :dept");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function cycleDays(?int $departmentId): ?float
    {
        if (!$this->tableReady('proj_task_status_log')) {
            return null;
        }
        $sql = 'SELECT AVG(TIMESTAMPDIFF(HOUR, COALESCE(started.at, t.created_at), t.completed_at)) / 24 AS days
                FROM proj_tasks t
                LEFT JOIN (
                    SELECT task_id, MIN(created_at) AS at
                    FROM proj_task_status_log
                    WHERE to_status = \'EM_ANDAMENTO\'
                    GROUP BY task_id
                ) started ON started.task_id = t.id
                WHERE t.completed_at IS NOT NULL
                  AND t.completed_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)';
        if ($departmentId !== null && $departmentId > 0) {
            $sql .= ' AND t.department_id = :dept';
        }
        $stmt = $this->getConnection()->prepare($sql);
        if ($departmentId !== null && $departmentId > 0) {
            $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $days = $stmt->fetchColumn();
        if ($days === null || $days === false) {
            return null;
        }

        return round((float) $days, 1);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function workload(?int $departmentId): array
    {
        $sql = 'SELECT COALESCE(a.name, \'Sem responsável\') AS assignee_name,
                       t.assignee_user_id,
                       COUNT(*) AS open_count,
                       COALESCE(SUM(t.estimated_hours), 0) AS estimated_hours,
                       COALESCE((
                           SELECT SUM(e.hours) FROM proj_task_time_entries e
                           INNER JOIN proj_tasks t2 ON t2.id = e.task_id
                           WHERE t2.assignee_user_id <=> t.assignee_user_id
                             AND e.work_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                             AND (' . ($departmentId !== null && $departmentId > 0 ? 't2.department_id = :dept_log' : '1=1') . ')
                       ), 0) AS logged_hours
                FROM proj_tasks t
                LEFT JOIN adms_users a ON a.id = t.assignee_user_id
                WHERE t.status NOT IN (\'CONCLUIDA\', \'CANCELADA\')';
        if ($departmentId !== null && $departmentId > 0) {
            $sql .= ' AND t.department_id = :dept';
        }
        $sql .= ' GROUP BY t.assignee_user_id, a.name ORDER BY estimated_hours DESC, open_count DESC';
        $stmt = $this->getConnection()->prepare($sql);
        if ($departmentId !== null && $departmentId > 0) {
            $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
            $stmt->bindValue(':dept_log', $departmentId, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function statusRows(int $departmentId): array
    {
        if (!$this->tableReady('proj_work_statuses')) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT id, code, label, color, category, position, wip_limit, wip_enforce
             FROM proj_work_statuses WHERE department_id = :dept ORDER BY position ASC, id ASC'
        );
        $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function seedStatuses(int $departmentId): void
    {
        $position = 1;
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO proj_work_statuses
                (department_id, code, label, color, category, position, wip_limit, wip_enforce)
             VALUES
                (:dept, :code, :label, :color, :category, :position, NULL, 0)'
        );
        foreach ($this->defaultStatusRows() as $row) {
            $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
            $stmt->bindValue(':code', $row['code']);
            $stmt->bindValue(':label', $row['label']);
            $stmt->bindValue(':color', $row['color']);
            $stmt->bindValue(':category', $row['category']);
            $stmt->bindValue(':position', $position, PDO::PARAM_INT);
            $stmt->execute();
            $position++;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defaultStatusRows(): array
    {
        $rows = [];
        foreach (ProjTaskHelper::STATUSES as $code => $label) {
            $rows[] = [
                'id' => 0,
                'code' => $code,
                'label' => $label,
                'color' => ProjTaskHelper::statusColor($code),
                'category' => ProjTaskHelper::categoryOfDefault($code),
                'wip_limit' => null,
                'wip_enforce' => 0,
            ];
        }

        return $rows;
    }

    private function tableReady(string $table): bool
    {
        try {
            $stmt = $this->getConnection()->query('SHOW TABLES LIKE ' . $this->getConnection()->quote($table));

            return (bool) ($stmt && $stmt->fetchColumn());
        } catch (Throwable) {
            return false;
        }
    }
}
