<?php

declare(strict_types=1);

namespace App\adms\Models\Repository\projects;

use App\adms\Helpers\GenerateLog;
use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Services\DbConnection;
use App\adms\Models\Services\LogAlteracaoService;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Models\Services\ProjWorkFlow;
use PDO;
use PDOException;

class ProjTasksRepository extends DbConnection
{
    private const SELECT = 'SELECT
            t.id, t.title, t.description, t.department_id, t.list_id, t.assignee_user_id, t.priority, t.status,
            t.class_of_service, t.blocked_reason, t.start_date, t.estimated_hours, t.recurrence_every,
            t.due_date, t.project_id, t.proj_project_stage_id, t.depends_on_task_id, t.created_by,
            t.completed_at, t.created_at, t.updated_at,
            d.name AS department_name,
            a.name AS assignee_name,
            p.name AS project_name,
            p.owner_user_id,
            ps.name AS stage_name,
            ps.responsible_user_id AS stage_responsible_user_id,
            dep.title AS depends_title,
            dep.status AS depends_status,
            wl.name AS list_name
        FROM proj_tasks t
        INNER JOIN adms_departments d ON d.id = t.department_id
        LEFT JOIN adms_users a ON a.id = t.assignee_user_id
        LEFT JOIN proj_projects p ON p.id = t.project_id
        LEFT JOIN proj_project_stages ps ON ps.id = t.proj_project_stage_id
        LEFT JOIN proj_tasks dep ON dep.id = t.depends_on_task_id
        LEFT JOIN proj_work_lists wl ON wl.id = t.list_id';

    public function getById(int $id): array|false
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->getConnection()->prepare(self::SELECT . ' WHERE t.id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMine(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $sql = self::SELECT . ' WHERE t.assignee_user_id = :uid
            ORDER BY
                CASE WHEN t.status IN (\'CONCLUIDA\', \'CANCELADA\') THEN 1 ELSE 0 END,
                t.due_date IS NULL, t.due_date ASC, t.id DESC
            LIMIT 300';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Tarefas em que a pessoa segue, sem ser a responsável.
     *
     * @return list<array<string, mixed>>
     */
    public function listFollowed(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $sql = self::SELECT . ' INNER JOIN proj_task_followers f ON f.task_id = t.id AND f.user_id = :uid
            WHERE (t.assignee_user_id IS NULL OR t.assignee_user_id <> :assignee)
            ORDER BY
                CASE WHEN t.status IN (\'CONCLUIDA\', \'CANCELADA\') THEN 1 ELSE 0 END,
                t.due_date IS NULL, t.due_date ASC, t.id DESC
            LIMIT 80';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':assignee', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{data: list<array<string, mixed>>, total: int}
     */
    public function listDepartment(int $page, int $limit, array $filters): array
    {
        $page = max(1, $page);
        $limit = max(1, $limit);
        $offset = ($page - 1) * $limit;
        [$whereSql, $params] = $this->departmentWhere($filters);

        $sql = self::SELECT . $whereSql . ' ORDER BY t.due_date IS NULL, t.due_date ASC, t.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $this->countDepartment($filters),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countDepartment(array $filters): int
    {
        [$whereSql, $params] = $this->departmentWhere($filters);
        $sql = 'SELECT COUNT(*) AS total FROM proj_tasks t' . $whereSql;
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listForBoard(array $filters, int $limit = 400): array
    {
        [$whereSql, $params] = $this->departmentWhere($filters);
        $sql = self::SELECT . $whereSql . ' ORDER BY t.due_date IS NULL, t.due_date ASC, t.id DESC LIMIT :limit';
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getByProject(int $projectId): array
    {
        if ($projectId <= 0) {
            return [];
        }
        $sql = self::SELECT . ' WHERE t.project_id = :project_id ORDER BY ps.sequence ASC, t.id ASC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Tarefas que podem ser predecessoras: mesma etapa, ou mesma rotina sem etapa.
     *
     * @return list<array<string, mixed>>
     */
    public function listDependencyOptions(int $selfId, ?int $stageId, ?int $projectId, int $departmentId): array
    {
        if ($stageId !== null && $stageId > 0) {
            $sql = 'SELECT id, title, status FROM proj_tasks
                    WHERE proj_project_stage_id = :stage AND id <> :self
                    ORDER BY title ASC';
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':stage', $stageId, PDO::PARAM_INT);
            $stmt->bindValue(':self', $selfId, PDO::PARAM_INT);
        } else {
            $sql = 'SELECT id, title, status FROM proj_tasks
                    WHERE proj_project_stage_id IS NULL
                      AND department_id = :dept
                      AND id <> :self
                      AND ((project_id IS NULL AND :project = 0) OR project_id = :project_id)
                    ORDER BY title ASC';
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':dept', $departmentId, PDO::PARAM_INT);
            $stmt->bindValue(':self', $selfId, PDO::PARAM_INT);
            $project = (int) ($projectId ?? 0);
            $stmt->bindValue(':project', $project, PDO::PARAM_INT);
            $stmt->bindValue(':project_id', $project, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int|false
    {
        try {
            $departmentId = (int) ($data['department_id'] ?? 0);
            $status = ProjTaskHelper::normalizeStatus(
                (string) ($data['status'] ?? 'A_FAZER'),
                (new ProjWorkCatalogRepository())->statusCodes($departmentId)
            );
            $sql = 'INSERT INTO proj_tasks (
                        title, description, department_id, list_id, assignee_user_id, priority, status,
                        class_of_service, blocked_reason, start_date, estimated_hours, recurrence_every, due_date,
                        project_id, proj_project_stage_id, depends_on_task_id, created_by, completed_at, created_at
                    ) VALUES (
                        :title, :description, :department_id, :list_id, :assignee_user_id, :priority, :status,
                        :class_of_service, :blocked_reason, :start_date, :estimated_hours, :recurrence_every, :due_date,
                        :project_id, :stage_id, :depends_on_task_id, :created_by, :completed_at, :created_at
                    )';
            $stmt = $this->getConnection()->prepare($sql);
            $this->bindWrite($stmt, $data, $status);
            $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
            $stmt->execute();
            $newId = (int) $this->getConnection()->lastInsertId();
            if ($newId > 0) {
                $this->logRow($newId, 'INSERT', null);
                (new ProjWorkCatalogRepository())->logStatus($newId, null, $status, ProjTaskAccess::userId());
                $projectId = (int) ($data['project_id'] ?? 0);
                if ($projectId > 0) {
                    (new ProjProjectsRepository())->refreshProgress($projectId);
                }
            }

            return $newId > 0 ? $newId : false;
        } catch (PDOException $e) {
            GenerateLog::generateLog('error', 'Falha ao criar tarefa', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $old = $this->getById($id);
        if (!$old) {
            return false;
        }
        try {
            $departmentId = (int) ($data['department_id'] ?? $old['department_id'] ?? 0);
            $status = ProjTaskHelper::normalizeStatus(
                (string) ($data['status'] ?? $old['status']),
                (new ProjWorkCatalogRepository())->statusCodes($departmentId)
            );
            $sql = 'UPDATE proj_tasks SET
                        title = :title,
                        description = :description,
                        department_id = :department_id,
                        list_id = :list_id,
                        assignee_user_id = :assignee_user_id,
                        priority = :priority,
                        status = :status,
                        class_of_service = :class_of_service,
                        blocked_reason = :blocked_reason,
                        start_date = :start_date,
                        estimated_hours = :estimated_hours,
                        recurrence_every = :recurrence_every,
                        due_date = :due_date,
                        project_id = :project_id,
                        proj_project_stage_id = :stage_id,
                        depends_on_task_id = :depends_on_task_id,
                        created_by = :created_by,
                        completed_at = :completed_at,
                        updated_at = :updated_at
                    WHERE id = :id';
            $stmt = $this->getConnection()->prepare($sql);
            $data['created_by'] = $old['created_by'] ?? null;
            $this->bindWrite($stmt, $data, $status);
            $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $ok = $stmt->execute();
            if ($ok) {
                $this->logRow($id, 'UPDATE', $old);
                $projects = array_unique(array_filter([
                    (int) ($old['project_id'] ?? 0),
                    (int) ($data['project_id'] ?? 0),
                ]));
                $projectsRepo = new ProjProjectsRepository();
                foreach ($projects as $projectId) {
                    $projectsRepo->refreshProgress($projectId);
                }
                ProjWorkFlow::afterStatus($old, $status);
            }

            return $ok;
        } catch (PDOException $e) {
            GenerateLog::generateLog('error', 'Falha ao atualizar tarefa', ['id' => $id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    /**
     * @return array{ok: bool, error?: string, warning?: string}
     */
    public function changeStatus(int $id, string $status, string $blockedReason = ''): array
    {
        $task = $this->getById($id);
        if (!$task) {
            return ['ok' => false, 'error' => 'Tarefa não encontrada.'];
        }
        $catalog = new ProjWorkCatalogRepository();
        $departmentId = (int) $task['department_id'];
        $status = ProjTaskHelper::normalizeStatus($status, $catalog->statusCodes($departmentId));
        $statusRow = $catalog->statusRow($departmentId, $status);
        $category = (string) ($statusRow['category'] ?? ProjTaskHelper::categoryOfDefault($status));
        if ($category === 'BLOQUEADO' && trim($blockedReason) === '' && trim((string) ($task['blocked_reason'] ?? '')) === '') {
            return ['ok' => false, 'error' => 'Informe o motivo do bloqueio.'];
        }
        $block = $this->dependencyBlock($task, $status, (int) ($task['depends_on_task_id'] ?? 0));
        if ($block !== null) {
            return ['ok' => false, 'error' => $block];
        }
        $warning = '';
        if ($status !== (string) $task['status']) {
            $wip = $catalog->wipState($departmentId, $status, $id);
            if ($wip['block']) {
                return ['ok' => false, 'error' => $wip['message']];
            }
            if ($wip['over']) {
                $warning = $wip['message'];
            }
        }
        $completedAt = $category === 'CONCLUIDO'
            ? ($task['completed_at'] ?: date('Y-m-d H:i:s'))
            : null;
        $reason = $category === 'BLOQUEADO'
            ? (trim($blockedReason) !== '' ? trim($blockedReason) : (string) ($task['blocked_reason'] ?? ''))
            : null;
        $stmt = $this->getConnection()->prepare(
            'UPDATE proj_tasks
                SET status = :status, completed_at = :completed_at, blocked_reason = :blocked_reason, updated_at = :updated_at
              WHERE id = :id'
        );
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':completed_at', $completedAt);
        $stmt->bindValue(':blocked_reason', $reason !== null && $reason !== '' ? $reason : null);
        $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $ok = $stmt->execute();
        if (!$ok) {
            return ['ok' => false, 'error' => 'Não foi possível atualizar o status.'];
        }
        if (!empty($task['project_id'])) {
            (new ProjProjectsRepository())->refreshProgress((int) $task['project_id']);
        }
        $this->logRow($id, 'UPDATE', $task);
        ProjWorkFlow::afterStatus($task, $status);

        return $warning !== '' ? ['ok' => true, 'warning' => $warning] : ['ok' => true];
    }

    public function assign(int $id, int $userId): void
    {
        $old = $this->getById($id);
        $stmt = $this->getConnection()->prepare(
            'UPDATE proj_tasks SET assignee_user_id = :user_id, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        if ($stmt->execute() && is_array($old)) {
            $this->logRow($id, 'UPDATE', $old);
        }
    }

    public function clearRecurrence(int $id): void
    {
        $stmt = $this->getConnection()->prepare(
            'UPDATE proj_tasks SET recurrence_every = NULL, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete(int $id): bool
    {
        $old = $this->getById($id);
        if (!$old) {
            return false;
        }
        $stmt = $this->getConnection()->prepare('DELETE FROM proj_tasks WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $ok = $stmt->execute();
        if ($ok) {
            $usuarioId = (int) ($_SESSION['user_id'] ?? 1);
            LogAlteracaoService::registrarAlteracao('proj_tasks', $id, $usuarioId, 'DELETE', $old, []);
            if (!empty($old['project_id'])) {
                (new ProjProjectsRepository())->refreshProgress((int) $old['project_id']);
            }
        }

        return $ok;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getChecklist(int $taskId): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id, task_id, label, done, sequence FROM proj_task_checklist WHERE task_id = :id ORDER BY sequence ASC, id ASC'
        );
        $stmt->bindValue(':id', $taskId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param list<array{label: string, done: int}> $items
     */
    public function replaceChecklist(int $taskId, array $items): void
    {
        $conn = $this->getConnection();
        $del = $conn->prepare('DELETE FROM proj_task_checklist WHERE task_id = :id');
        $del->bindValue(':id', $taskId, PDO::PARAM_INT);
        $del->execute();
        if ($items === []) {
            return;
        }
        $ins = $conn->prepare(
            'INSERT INTO proj_task_checklist (task_id, label, done, sequence, created_at)
             VALUES (:task_id, :label, :done, :sequence, :created_at)'
        );
        $seq = 1;
        foreach ($items as $item) {
            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            if (mb_strlen($label) > 255) {
                $label = mb_substr($label, 0, 255);
            }
            $ins->bindValue(':task_id', $taskId, PDO::PARAM_INT);
            $ins->bindValue(':label', $label);
            $ins->bindValue(':done', !empty($item['done']) ? 1 : 0, PDO::PARAM_INT);
            $ins->bindValue(':sequence', $seq, PDO::PARAM_INT);
            $ins->bindValue(':created_at', date('Y-m-d H:i:s'));
            $ins->execute();
            $seq++;
        }
    }

    public function stageProjectId(int $stageId): int
    {
        if ($stageId <= 0) {
            return 0;
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT project_id FROM proj_project_stages WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $stageId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['project_id'] ?? 0);
    }

    public function departmentIdOfUser(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $stmt = $this->getConnection()->prepare('SELECT user_department_id FROM adms_users WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['user_department_id'] ?? 0);
    }

    /**
     * @param array<string, mixed> $task
     */
    public function dependencyBlock(array $task, string $newStatus, int $dependsId): ?string
    {
        if ($dependsId <= 0) {
            return null;
        }
        if ($dependsId === (int) ($task['id'] ?? 0)) {
            return 'A tarefa não pode depender dela mesma.';
        }
        $pred = $this->getById($dependsId);
        if (!$pred) {
            return 'A tarefa predecessora não existe.';
        }
        $stageA = (int) ($task['proj_project_stage_id'] ?? 0);
        $stageB = (int) ($pred['proj_project_stage_id'] ?? 0);
        if ($stageA > 0 || $stageB > 0) {
            if ($stageA <= 0 || $stageA !== $stageB) {
                return 'A dependência precisa ser outra tarefa da mesma etapa.';
            }
        } else {
            $sameProject = (int) ($task['project_id'] ?? 0) === (int) ($pred['project_id'] ?? 0);
            $sameDept = (int) ($task['department_id'] ?? 0) === (int) ($pred['department_id'] ?? 0);
            if (!$sameProject || !$sameDept) {
                return 'Tarefas sem etapa só dependem de outra tarefa do mesmo setor e do mesmo vínculo de projeto.';
            }
        }
        $current = strtoupper((string) ($task['status'] ?? ''));
        $newStatus = strtoupper($newStatus);
        if ($current !== '' && $current === $newStatus) {
            return null;
        }

        $catalog = new ProjWorkCatalogRepository();
        $predCategory = $this->statusCategory($catalog, (int) ($pred['department_id'] ?? 0), (string) ($pred['status'] ?? ''));
        if ($predCategory === 'CONCLUIDO') {
            return null;
        }

        $departmentId = (int) ($task['department_id'] ?? 0);
        $newCategory = $this->statusCategory($catalog, $departmentId, $newStatus);
        if ($newCategory === 'CANCELADO' || $this->isTodoStatus($catalog, $departmentId, $newStatus)) {
            return null;
        }

        return 'A tarefa predecessora ainda não está concluída. Ela permanece em A fazer até a anterior ser concluída.';
    }

    private function statusCategory(ProjWorkCatalogRepository $catalog, int $departmentId, string $code): string
    {
        $row = $departmentId > 0 ? $catalog->statusRow($departmentId, $code) : null;

        return (string) ($row['category'] ?? ProjTaskHelper::categoryOfDefault($code));
    }

    private function isTodoStatus(ProjWorkCatalogRepository $catalog, int $departmentId, string $code): bool
    {
        if (strtoupper($code) === 'A_FAZER') {
            return true;
        }
        if ($departmentId <= 0) {
            return false;
        }
        foreach ($catalog->statuses($departmentId) as $row) {
            if ((string) ($row['category'] ?? '') !== 'ABERTO') {
                continue;
            }

            return strtoupper($code) === strtoupper((string) $row['code']);
        }

        return false;
    }

    /**
     * @return list<array{task_id: int, catalog_stage_id: int}>
     */
    public function snapshotCatalogLinks(PDO $conn, int $projectId): array
    {
        $stmt = $conn->prepare(
            'SELECT t.id AS task_id, s.stage_id AS catalog_stage_id
             FROM proj_tasks t
             INNER JOIN proj_project_stages s ON s.id = t.proj_project_stage_id
             WHERE t.project_id = :project_id AND s.stage_id IS NOT NULL'
        );
        $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'task_id' => (int) $row['task_id'],
                'catalog_stage_id' => (int) $row['catalog_stage_id'],
            ];
        }

        return $out;
    }

    /**
     * @param list<array{task_id: int, catalog_stage_id: int}> $links
     */
    public function relinkByCatalog(PDO $conn, int $projectId, array $links): void
    {
        if ($links === []) {
            return;
        }
        $stmt = $conn->prepare(
            'SELECT id, stage_id FROM proj_project_stages
             WHERE project_id = :project_id AND stage_id IS NOT NULL
             ORDER BY sequence ASC, id ASC'
        );
        $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $catalog = (int) $row['stage_id'];
            if ($catalog > 0 && !isset($map[$catalog])) {
                $map[$catalog] = (int) $row['id'];
            }
        }
        $upd = $conn->prepare(
            'UPDATE proj_tasks SET proj_project_stage_id = :stage_id WHERE id = :id AND project_id = :project_id'
        );
        foreach ($links as $link) {
            $stageId = $map[$link['catalog_stage_id']] ?? 0;
            if ($stageId <= 0) {
                continue;
            }
            $upd->bindValue(':stage_id', $stageId, PDO::PARAM_INT);
            $upd->bindValue(':id', $link['task_id'], PDO::PARAM_INT);
            $upd->bindValue(':project_id', $projectId, PDO::PARAM_INT);
            $upd->execute();
        }
    }

    public function seedFromGroup(int $projectId, int $groupId, int $departmentId, int $createdBy, int $assigneeId): int
    {
        if ($projectId <= 0 || $groupId <= 0 || $departmentId <= 0) {
            return 0;
        }
        $templates = (new ProjStageGroupsRepository())->getTaskTemplates($groupId);
        if ($templates === []) {
            return 0;
        }
        $stages = (new ProjProjectStagesRepository())->getByProject($projectId);
        $byCatalog = [];
        foreach ($stages as $stage) {
            $catalog = (int) ($stage['stage_id'] ?? 0);
            if ($catalog > 0 && !isset($byCatalog[$catalog])) {
                $byCatalog[$catalog] = (int) $stage['id'];
            }
        }
        $created = 0;
        foreach ($templates as $template) {
            $catalog = (int) ($template['stage_id'] ?? 0);
            $stageRowId = $byCatalog[$catalog] ?? 0;
            if ($stageRowId <= 0) {
                continue;
            }
            $title = trim((string) ($template['title'] ?? ''));
            if ($title === '' || $this->taskTitleExistsOnStage($projectId, $stageRowId, $title)) {
                continue;
            }
            $id = $this->create([
                'title' => $title,
                'description' => null,
                'department_id' => $departmentId,
                'assignee_user_id' => $assigneeId > 0 ? $assigneeId : ($createdBy > 0 ? $createdBy : null),
                'priority' => (string) ($template['priority'] ?? 'MEDIA'),
                'status' => 'A_FAZER',
                'due_date' => null,
                'project_id' => $projectId,
                'proj_project_stage_id' => $stageRowId,
                'depends_on_task_id' => null,
                'created_by' => $createdBy > 0 ? $createdBy : null,
            ]);
            if ($id) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, int|string>}
     */
    private function departmentWhere(array $filters): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['department_id'])) {
            $where[] = 't.department_id = :department_id';
            $params[':department_id'] = (int) $filters['department_id'];
        }
        if (!empty($filters['status'])) {
            $code = strtoupper(trim((string) $filters['status']));
            $code = preg_replace('/[^A-Z0-9_]/', '', $code) ?? '';
            if ($code !== '') {
                $where[] = 't.status = :status';
                $params[':status'] = $code;
            }
        }
        if (!empty($filters['list_id'])) {
            $where[] = 't.list_id = :list_id';
            $params[':list_id'] = (int) $filters['list_id'];
        }
        if (!empty($filters['assignee_user_id'])) {
            $where[] = 't.assignee_user_id = :assignee_user_id';
            $params[':assignee_user_id'] = (int) $filters['assignee_user_id'];
        }
        if (!empty($filters['project_id'])) {
            $where[] = 't.project_id = :project_id';
            $params[':project_id'] = (int) $filters['project_id'];
        }
        if (!empty($filters['q'])) {
            $where[] = 't.title LIKE :q';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['due_from'])) {
            $where[] = 't.due_date >= :due_from';
            $params[':due_from'] = (string) $filters['due_from'];
        }
        if (!empty($filters['due_to'])) {
            $where[] = 't.due_date <= :due_to';
            $params[':due_to'] = (string) $filters['due_to'];
        }
        if (!empty($filters['overdue'])) {
            $where[] = "t.status NOT IN ('CONCLUIDA','CANCELADA') AND t.due_date IS NOT NULL AND t.due_date < CURDATE()";
        }

        return [$where ? (' WHERE ' . implode(' AND ', $where)) : '', $params];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function bindWrite(\PDOStatement $stmt, array $data, string $status): void
    {
        $assignee = (int) ($data['assignee_user_id'] ?? 0);
        $projectId = (int) ($data['project_id'] ?? 0);
        $stageId = (int) ($data['proj_project_stage_id'] ?? 0);
        $depends = (int) ($data['depends_on_task_id'] ?? 0);
        $createdBy = (int) ($data['created_by'] ?? 0);
        $listId = (int) ($data['list_id'] ?? 0);
        $due = trim((string) ($data['due_date'] ?? ''));
        $start = trim((string) ($data['start_date'] ?? ''));
        $hours = $data['estimated_hours'] ?? null;
        $hours = is_numeric($hours) && (float) $hours > 0 ? (float) $hours : null;
        $recurrence = ProjTaskHelper::normalizeRecurrence((string) ($data['recurrence_every'] ?? ''));
        $departmentId = (int) ($data['department_id'] ?? 0);
        $statusRow = (new ProjWorkCatalogRepository())->statusRow($departmentId, $status);
        $category = (string) ($statusRow['category'] ?? ProjTaskHelper::categoryOfDefault($status));
        if (array_key_exists('completed_at', $data) && $data['completed_at'] !== null && $data['completed_at'] !== '') {
            $completedAt = (string) $data['completed_at'];
        } else {
            $completedAt = $category === 'CONCLUIDO' ? date('Y-m-d H:i:s') : null;
        }
        $reason = trim((string) ($data['blocked_reason'] ?? ''));

        $stmt->bindValue(':title', trim((string) ($data['title'] ?? '')));
        $description = trim((string) ($data['description'] ?? ''));
        $stmt->bindValue(':description', $description !== '' ? $description : null);
        $stmt->bindValue(':department_id', $departmentId, PDO::PARAM_INT);
        $stmt->bindValue(':list_id', $listId > 0 ? $listId : null, $listId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':assignee_user_id', $assignee > 0 ? $assignee : null, $assignee > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':priority', ProjTaskHelper::normalizePriority((string) ($data['priority'] ?? 'MEDIA')));
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':class_of_service', ProjTaskHelper::normalizeClass((string) ($data['class_of_service'] ?? 'PADRAO')));
        $stmt->bindValue(':blocked_reason', $category === 'BLOQUEADO' && $reason !== '' ? $reason : null);
        $stmt->bindValue(':start_date', preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) ? $start : null);
        $stmt->bindValue(':estimated_hours', $hours);
        $stmt->bindValue(':recurrence_every', $recurrence !== '' ? $recurrence : null);
        $stmt->bindValue(':due_date', $due !== '' ? $due : null);
        $stmt->bindValue(':project_id', $projectId > 0 ? $projectId : null, $projectId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':stage_id', $stageId > 0 ? $stageId : null, $stageId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':depends_on_task_id', $depends > 0 ? $depends : null, $depends > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':created_by', $createdBy > 0 ? $createdBy : null, $createdBy > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':completed_at', $completedAt);
    }

    /**
     * @param array<string, mixed>|null $old
     */
    private function logRow(int $id, string $action, ?array $old): void
    {
        $stmt = $this->getConnection()->prepare('SELECT * FROM proj_tasks WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return;
        }
        $usuarioId = (int) ($_SESSION['user_id'] ?? 1);
        LogAlteracaoService::registrarAlteracao('proj_tasks', $id, $usuarioId, $action, $old ?? [], $row);
    }

    private function taskTitleExistsOnStage(int $projectId, int $stageId, string $title): bool
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id FROM proj_tasks
             WHERE project_id = :project_id AND proj_project_stage_id = :stage_id AND title = :title
             LIMIT 1'
        );
        $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $stmt->bindValue(':stage_id', $stageId, PDO::PARAM_INT);
        $stmt->bindValue(':title', $title);
        $stmt->execute();

        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{by_status: array<string, int>, overdue: list<array<string, mixed>>, by_assignee: list<array<string, mixed>>}
     */
    public function departmentPanel(?int $departmentId): array
    {
        $where = '';
        $params = [];
        if ($departmentId !== null && $departmentId > 0) {
            $where = ' WHERE department_id = :department_id';
            $params[':department_id'] = $departmentId;
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT status, COUNT(*) AS total FROM proj_tasks' . $where . ' GROUP BY status'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmt->execute();
        $byStatus = [];
        foreach (array_keys(ProjTaskHelper::STATUSES) as $code) {
            $byStatus[$code] = 0;
        }
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $byStatus[(string) $row['status']] = (int) $row['total'];
        }

        $overdueSql = self::SELECT . " WHERE t.status NOT IN ('CONCLUIDA','CANCELADA')
            AND t.due_date IS NOT NULL AND t.due_date < CURDATE()";
        if ($departmentId !== null && $departmentId > 0) {
            $overdueSql .= ' AND t.department_id = :department_id';
        }
        $overdueSql .= ' ORDER BY t.due_date ASC LIMIT 20';
        $stmtOver = $this->getConnection()->prepare($overdueSql);
        if ($departmentId !== null && $departmentId > 0) {
            $stmtOver->bindValue(':department_id', $departmentId, PDO::PARAM_INT);
        }
        $stmtOver->execute();

        $loadSql = 'SELECT COALESCE(a.name, \'Sem responsável\') AS assignee_name,
                           COUNT(*) AS total
                    FROM proj_tasks t
                    LEFT JOIN adms_users a ON a.id = t.assignee_user_id
                    WHERE t.status NOT IN (\'CONCLUIDA\', \'CANCELADA\')';
        if ($departmentId !== null && $departmentId > 0) {
            $loadSql .= ' AND t.department_id = :department_id';
        }
        $loadSql .= ' GROUP BY t.assignee_user_id, a.name ORDER BY total DESC, assignee_name ASC';
        $stmtLoad = $this->getConnection()->prepare($loadSql);
        if ($departmentId !== null && $departmentId > 0) {
            $stmtLoad->bindValue(':department_id', $departmentId, PDO::PARAM_INT);
        }
        $stmtLoad->execute();

        return [
            'by_status' => $byStatus,
            'overdue' => $stmtOver->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'by_assignee' => $stmtLoad->fetchAll(PDO::FETCH_ASSOC) ?: [],
        ];
    }
}
