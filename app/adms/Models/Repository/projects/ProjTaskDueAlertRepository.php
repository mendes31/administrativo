<?php

declare(strict_types=1);

namespace App\adms\Models\Repository\projects;

use App\adms\Models\Services\DbConnection;
use PDO;

/**
 * Tarefas em aberto com prazo e o registro de que o aviso daquele dia já saiu.
 */
class ProjTaskDueAlertRepository extends DbConnection
{
    /**
     * @return list<array{id: int, title: string, due_date: string, assignee_user_id: int}>
     */
    public function openTasksDueOn(string $date): array
    {
        $sql = 'SELECT t.id, t.title, t.due_date, t.assignee_user_id
                FROM proj_tasks t
                WHERE t.due_date IS NOT NULL
                  AND DATE(t.due_date) = :due
                  AND t.assignee_user_id IS NOT NULL
                  AND t.assignee_user_id > 0
                  AND t.status NOT IN (\'CONCLUIDA\', \'CANCELADA\')
                  AND NOT EXISTS (
                      SELECT 1 FROM proj_work_statuses s
                      WHERE s.department_id = t.department_id
                        AND s.code = t.status
                        AND s.category IN (\'CONCLUIDO\', \'CANCELADO\')
                  )';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':due', $date);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'due_date' => substr((string) $row['due_date'], 0, 10),
                'assignee_user_id' => (int) $row['assignee_user_id'],
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id: int, title: string, due_date: string, assignee_user_id: int}>
     */
    public function openTasksOverdue(string $today): array
    {
        $sql = 'SELECT t.id, t.title, t.due_date, t.assignee_user_id
                FROM proj_tasks t
                WHERE t.due_date IS NOT NULL
                  AND DATE(t.due_date) < :today
                  AND t.assignee_user_id IS NOT NULL
                  AND t.assignee_user_id > 0
                  AND t.status NOT IN (\'CONCLUIDA\', \'CANCELADA\')
                  AND NOT EXISTS (
                      SELECT 1 FROM proj_work_statuses s
                      WHERE s.department_id = t.department_id
                        AND s.code = t.status
                        AND s.category IN (\'CONCLUIDO\', \'CANCELADO\')
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM proj_task_due_notices n
                      WHERE n.task_id = t.id
                        AND n.kind = \'ATRASO\'
                        AND n.due_date = DATE(t.due_date)
                  )
                ORDER BY t.due_date ASC
                LIMIT 100';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':today', $today);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'due_date' => substr((string) $row['due_date'], 0, 10),
                'assignee_user_id' => (int) $row['assignee_user_id'],
            ];
        }

        return $out;
    }

    public function claim(int $taskId, string $kind, string $dueDate): bool
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT IGNORE INTO proj_task_due_notices (task_id, kind, due_date, sent_at)
             VALUES (:task, :kind, :due, :sent)'
        );
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->bindValue(':kind', $kind);
        $stmt->bindValue(':due', $dueDate);
        $stmt->bindValue(':sent', date('Y-m-d H:i:s'));
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function alreadySent(int $taskId, string $kind, string $dueDate): bool
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id FROM proj_task_due_notices
             WHERE task_id = :task AND kind = :kind AND due_date = :due
             LIMIT 1'
        );
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->bindValue(':kind', $kind);
        $stmt->bindValue(':due', $dueDate);
        $stmt->execute();

        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function markSent(int $taskId, string $kind, string $dueDate): void
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT IGNORE INTO proj_task_due_notices (task_id, kind, due_date, sent_at)
             VALUES (:task, :kind, :due, :sent)'
        );
        $stmt->bindValue(':task', $taskId, PDO::PARAM_INT);
        $stmt->bindValue(':kind', $kind);
        $stmt->bindValue(':due', $dueDate);
        $stmt->bindValue(':sent', date('Y-m-d H:i:s'));
        $stmt->execute();
    }
}
