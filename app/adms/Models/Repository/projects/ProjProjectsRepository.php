<?php

namespace App\adms\Models\Repository\projects;

use App\adms\Models\Services\DbConnection;
use App\adms\Models\Services\LogAlteracaoService;
use App\adms\Helpers\GenerateLog;
use PDO;
use Exception;

class ProjProjectsRepository extends DbConnection
{
    public function getAll(int $page = 1, int $limit = 10, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $limit);

        $where = [];
        $params = [];

        if (!empty($filters['name'])) {
            $where[] = 'p.name LIKE :name';
            $params[':name'] = '%' . $filters['name'] . '%';
        }
        if (!empty($filters['type'])) {
            $where[] = 'p.type = :type';
            $params[':type'] = $filters['type'];
        }
        if ($filters['status'] !== '' && $filters['status'] !== null) {
            $where[] = 'p.status = :status';
            $params[':status'] = $filters['status'];
        }
        if ($filters['active'] !== '' && $filters['active'] !== null) {
            $where[] = 'p.active = :active';
            $params[':active'] = (int)$filters['active'];
        }
        if (!empty($filters['department_id'])) {
            $where[] = 'u.user_department_id = :department_id';
            $params[':department_id'] = (int)$filters['department_id'];
        }
        if (!empty($filters['overdue'])) {
            $where[] = "EXISTS (
                SELECT 1 FROM proj_tasks t
                WHERE t.project_id = p.id
                  AND t.status NOT IN ('CONCLUIDA','CANCELADA')
                  AND t.due_date IS NOT NULL
                  AND t.due_date < CURDATE()
            )";
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sql = "SELECT 
                    p.id,
                    p.name,
                    p.type,
                    p.status,
                    p.start_date,
                    p.expected_end_date,
                    p.end_date,
                    p.percent_complete,
                    p.open_activities,
                    p.pn_code,
                    p.pn_name,
                    p.active,
                    u.name AS owner_name,
                    dep.name AS owner_department_name,
                    (
                        SELECT COUNT(*) FROM proj_tasks t
                        WHERE t.project_id = p.id
                          AND t.status NOT IN ('CONCLUIDA','CANCELADA')
                          AND t.due_date IS NOT NULL
                          AND t.due_date < CURDATE()
                    ) AS overdue_tasks
                FROM proj_projects p
                LEFT JOIN adms_users u ON u.id = p.owner_user_id
                LEFT JOIN adms_departments dep ON dep.id = u.user_department_id
                {$whereSql}
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'data' => $data,
            'total' => $this->countAll($filters),
        ];
    }

    public function countAll(array $filters = []): int
    {
        $where = [];
        $params = [];

        if (!empty($filters['name'])) {
            $where[] = 'p.name LIKE :name';
            $params[':name'] = '%' . $filters['name'] . '%';
        }
        if (!empty($filters['type'])) {
            $where[] = 'p.type = :type';
            $params[':type'] = $filters['type'];
        }
        if ($filters['status'] !== '' && $filters['status'] !== null) {
            $where[] = 'p.status = :status';
            $params[':status'] = $filters['status'];
        }
        if ($filters['active'] !== '' && $filters['active'] !== null) {
            $where[] = 'p.active = :active';
            $params[':active'] = (int)$filters['active'];
        }
        if (!empty($filters['department_id'])) {
            $where[] = 'u.user_department_id = :department_id';
            $params[':department_id'] = (int)$filters['department_id'];
        }
        if (!empty($filters['overdue'])) {
            $where[] = "EXISTS (
                SELECT 1 FROM proj_tasks t
                WHERE t.project_id = p.id
                  AND t.status NOT IN ('CONCLUIDA','CANCELADA')
                  AND t.due_date IS NOT NULL
                  AND t.due_date < CURDATE()
            )";
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "SELECT COUNT(*) AS total
                FROM proj_projects p
                LEFT JOIN adms_users u ON u.id = p.owner_user_id
                {$whereSql}";

        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    }

    public function getOne(int $id): array|bool
    {
        $sql = "SELECT * FROM proj_projects WHERE id = :id LIMIT 1";
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    public function create(array $data): int|bool
    {
        try {
            $sql = "INSERT INTO proj_projects 
                        (type, name, status, start_date, expected_end_date, end_date, open_activities, percent_complete,
                         pn_id, pn_code, pn_name, contact_user_id, owner_user_id, description, active, created_at)
                    VALUES
                        (:type, :name, :status, :start_date, :expected_end_date, :end_date, :open_activities, :percent_complete,
                         :pn_id, :pn_code, :pn_name, :contact_user_id, :owner_user_id, :description, :active, :created_at)";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':type', $data['type'] ?? 'INTERNAL');
            $stmt->bindValue(':name', $data['name']);
            $stmt->bindValue(':status', $data['status'] ?? 'INICIADO');
            $stmt->bindValue(':start_date', $data['start_date'] ?? null);
            $stmt->bindValue(':expected_end_date', $data['expected_end_date'] ?? null);
            $stmt->bindValue(':end_date', $data['end_date'] ?? null);
            $stmt->bindValue(':open_activities', (int)($data['open_activities'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':percent_complete', (float)($data['percent_complete'] ?? 0));
            $this->bindNullableInt($stmt, ':pn_id', $data['pn_id'] ?? null);
            $stmt->bindValue(':pn_code', $data['pn_code'] ?? null);
            $stmt->bindValue(':pn_name', $data['pn_name'] ?? null);
            $stmt->bindValue(':contact_user_id', $data['contact_user_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':owner_user_id', $data['owner_user_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':description', $data['description'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':active', isset($data['active']) ? (int)$data['active'] : 1, PDO::PARAM_INT);
            $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
            $stmt->execute();

            $newId = (int) $this->getConnection()->lastInsertId();
            if ($newId > 0) {
                $row = $this->getOne($newId);
                if (is_array($row)) {
                    $usuarioId = (int) ($_SESSION['user_id'] ?? 1);
                    LogAlteracaoService::registrarAlteracao(
                        'proj_projects',
                        $newId,
                        $usuarioId,
                        'INSERT',
                        [],
                        $row
                    );
                }
            }

            return $newId;
        } catch (Exception $e) {
            GenerateLog::generateLog('error', 'Falha ao criar projeto', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function update(int $id, array $data): bool
    {
        try {
            $oldRow = $this->getOne($id);
            $sql = "UPDATE proj_projects
                       SET type = :type,
                           name = :name,
                           status = :status,
                           start_date = :start_date,
                           expected_end_date = :expected_end_date,
                           end_date = :end_date,
                           open_activities = :open_activities,
                           percent_complete = :percent_complete,
                           pn_id = :pn_id,
                           pn_code = :pn_code,
                           pn_name = :pn_name,
                           contact_user_id = :contact_user_id,
                           owner_user_id = :owner_user_id,
                           description = :description,
                           active = :active,
                           updated_at = :updated_at
                     WHERE id = :id";

            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':type', $data['type'] ?? 'INTERNAL');
            $stmt->bindValue(':name', $data['name']);
            $stmt->bindValue(':status', $data['status'] ?? 'INICIADO');
            $stmt->bindValue(':start_date', $data['start_date'] ?? null);
            $stmt->bindValue(':expected_end_date', $data['expected_end_date'] ?? null);
            $stmt->bindValue(':end_date', $data['end_date'] ?? null);
            $stmt->bindValue(':open_activities', (int)($data['open_activities'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':percent_complete', (float)($data['percent_complete'] ?? 0));
            $this->bindNullableInt($stmt, ':pn_id', $data['pn_id'] ?? null);
            $stmt->bindValue(':pn_code', $data['pn_code'] ?? null);
            $stmt->bindValue(':pn_name', $data['pn_name'] ?? null);
            $stmt->bindValue(':contact_user_id', $data['contact_user_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':owner_user_id', $data['owner_user_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':description', $data['description'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':active', isset($data['active']) ? (int)$data['active'] : 1, PDO::PARAM_INT);
            $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);

            $ok = $stmt->execute();
            if ($ok && is_array($oldRow)) {
                $newRow = $this->getOne($id);
                if (is_array($newRow)) {
                    $usuarioId = (int) ($_SESSION['user_id'] ?? 1);
                    LogAlteracaoService::registrarAlteracao(
                        'proj_projects',
                        $id,
                        $usuarioId,
                        'UPDATE',
                        $oldRow,
                        $newRow
                    );
                }
            }

            return $ok;
        } catch (Exception $e) {
            GenerateLog::generateLog('error', 'Falha ao atualizar projeto', ['id' => $id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function delete(int $id): bool
    {
        try {
            $oldRow = $this->getOne($id);
            $sql = "DELETE FROM proj_projects WHERE id = :id LIMIT 1";
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $ok = $stmt->execute();
            if ($ok && is_array($oldRow)) {
                $usuarioId = (int) ($_SESSION['user_id'] ?? 1);
                LogAlteracaoService::registrarAlteracao(
                    'proj_projects',
                    $id,
                    $usuarioId,
                    'DELETE',
                    $oldRow,
                    []
                );
            }

            return $ok;
        } catch (Exception $e) {
            GenerateLog::generateLog('error', 'Falha ao apagar projeto', ['id' => $id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * @return list<array{id: int|string, name: string}>
     */
    public function getAllForSelect(): array
    {
        $stmt = $this->getConnection()->query(
            'SELECT id, name FROM proj_projects WHERE active = 1 ORDER BY name ASC'
        );

        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    /**
     * Recalcula atividades em aberto e percentual.
     * Com tarefas, usa as tarefas (canceladas fora da conta).
     * Sem tarefas, usa o campo completed das etapas.
     */
    public function refreshProgress(int $projectId): void
    {
        if ($projectId <= 0) {
            return;
        }

        $conn = $this->getConnection();
        $stmt = $conn->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status <> 'CANCELADA' AND NOT EXISTS (
                    SELECT 1 FROM proj_work_statuses s
                    WHERE s.department_id = proj_tasks.department_id
                      AND s.code = proj_tasks.status
                      AND s.category = 'CANCELADO'
                ) THEN 1 ELSE 0 END) AS countable,
                SUM(CASE WHEN status = 'CONCLUIDA' OR EXISTS (
                    SELECT 1 FROM proj_work_statuses s
                    WHERE s.department_id = proj_tasks.department_id
                      AND s.code = proj_tasks.status
                      AND s.category = 'CONCLUIDO'
                ) THEN 1 ELSE 0 END) AS done,
                SUM(CASE WHEN status NOT IN ('CONCLUIDA','CANCELADA') AND NOT EXISTS (
                    SELECT 1 FROM proj_work_statuses s
                    WHERE s.department_id = proj_tasks.department_id
                      AND s.code = proj_tasks.status
                      AND s.category IN ('CONCLUIDO','CANCELADO')
                ) THEN 1 ELSE 0 END) AS open_count
             FROM proj_tasks
             WHERE project_id = :id"
        );
        $stmt->bindValue(':id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $total = (int) ($row['total'] ?? 0);

        if ($total > 0) {
            $countable = (int) ($row['countable'] ?? 0);
            $done = (int) ($row['done'] ?? 0);
            $open = (int) ($row['open_count'] ?? 0);
            $percent = $countable > 0 ? round($done / $countable * 100, 2) : 0.0;
            $this->writeProgress($projectId, $open, $percent);

            return;
        }

        $stages = $conn->prepare(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN completed = 1 THEN 1 ELSE 0 END) AS done
             FROM proj_project_stages
             WHERE project_id = :id'
        );
        $stages->bindValue(':id', $projectId, PDO::PARAM_INT);
        $stages->execute();
        $stageRow = $stages->fetch(PDO::FETCH_ASSOC) ?: [];
        $stageTotal = (int) ($stageRow['total'] ?? 0);
        if ($stageTotal <= 0) {
            return;
        }
        $stageDone = (int) ($stageRow['done'] ?? 0);
        $percent = round($stageDone / $stageTotal * 100, 2);
        $this->writeProgress($projectId, $stageTotal - $stageDone, $percent);
    }

    private function writeProgress(int $projectId, int $open, float $percent): void
    {
        $stmt = $this->getConnection()->prepare(
            'UPDATE proj_projects
                SET open_activities = :open_activities,
                    percent_complete = :percent_complete,
                    updated_at = :updated_at
              WHERE id = :id'
        );
        $stmt->bindValue(':open_activities', max(0, $open), PDO::PARAM_INT);
        $stmt->bindValue(':percent_complete', $percent);
        $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
        $stmt->bindValue(':id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function bindNullableInt(\PDOStatement $stmt, string $name, mixed $value): void
    {
        if ($value === null || $value === '' || (int) $value <= 0) {
            $stmt->bindValue($name, null, PDO::PARAM_NULL);
            return;
        }
        $stmt->bindValue($name, (int) $value, PDO::PARAM_INT);
    }
}

