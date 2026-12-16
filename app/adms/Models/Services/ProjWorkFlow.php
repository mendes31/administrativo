<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;
use DateTimeImmutable;

/**
 * Efeitos de uma mudança de status: histórico, automação e recorrência.
 */
final class ProjWorkFlow
{
    /**
     * @param array<string, mixed> $before
     */
    public static function afterStatus(array $before, string $newStatus): void
    {
        $taskId = (int) ($before['id'] ?? 0);
        $oldStatus = (string) ($before['status'] ?? '');
        if ($taskId <= 0 || $oldStatus === $newStatus) {
            return;
        }
        $catalog = new ProjWorkCatalogRepository();
        $catalog->logStatus($taskId, $oldStatus !== '' ? $oldStatus : null, $newStatus, ProjTaskAccess::userId());
        $departmentId = (int) ($before['department_id'] ?? 0);
        ProjTaskNotice::statusChanged(
            $taskId,
            (string) ($before['title'] ?? ''),
            (int) ($before['assignee_user_id'] ?? 0),
            self::statusLabel($catalog, $departmentId, $oldStatus),
            self::statusLabel($catalog, $departmentId, $newStatus),
            $catalog->followerIds($taskId)
        );
        self::runAutomations($before, $newStatus, $catalog);
        self::spawnRecurrence($before, $newStatus, $catalog);
    }

    private static function statusLabel(ProjWorkCatalogRepository $catalog, int $departmentId, string $code): string
    {
        $row = $departmentId > 0 ? $catalog->statusRow($departmentId, $code) : null;
        $label = trim((string) ($row['label'] ?? ''));

        return $label !== '' ? $label : ProjTaskHelper::status($code);
    }

    /**
     * @param array<string, mixed> $before
     */
    private static function runAutomations(array $before, string $newStatus, ProjWorkCatalogRepository $catalog): void
    {
        $taskId = (int) $before['id'];
        $departmentId = (int) ($before['department_id'] ?? 0);
        foreach ($catalog->automations($departmentId) as $rule) {
            if (empty($rule['active']) || (string) $rule['when_status'] !== $newStatus) {
                continue;
            }
            $action = (string) $rule['action_type'];
            if ($action === 'NOTIFICAR_SEGUIDORES') {
                continue;
            }
            if ($action === 'DEFINIR_RESPONSAVEL') {
                $userId = (int) ($rule['action_user_id'] ?? 0);
                if ($userId > 0) {
                    $tasks = new ProjTasksRepository();
                    $current = $tasks->getById($taskId);
                    if (is_array($current) && (int) ($current['assignee_user_id'] ?? 0) !== $userId) {
                        $tasks->assign($taskId, $userId);
                        ProjTaskWriter::notifyAssigned($taskId, (string) ($before['title'] ?? ''), $userId, (int) ($current['assignee_user_id'] ?? 0));
                    }
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $before
     */
    private static function spawnRecurrence(array $before, string $newStatus, ProjWorkCatalogRepository $catalog): void
    {
        $every = ProjTaskHelper::normalizeRecurrence((string) ($before['recurrence_every'] ?? ''));
        if ($every === '') {
            return;
        }
        $departmentId = (int) ($before['department_id'] ?? 0);
        $row = $catalog->statusRow($departmentId, $newStatus);
        $category = (string) ($row['category'] ?? ProjTaskHelper::categoryOfDefault($newStatus));
        if ($category !== 'CONCLUIDO' && $newStatus !== 'CONCLUIDA') {
            return;
        }
        $base = (string) ($before['due_date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $base)) {
            $base = date('Y-m-d');
        }
        $date = new DateTimeImmutable($base);
        $next = match ($every) {
            'DIARIA' => $date->modify('+1 day'),
            'MENSAL' => $date->modify('+1 month'),
            default => $date->modify('+7 days'),
        };
        $tasks = new ProjTasksRepository();
        $newId = $tasks->create([
            'title' => (string) ($before['title'] ?? ''),
            'description' => (string) ($before['description'] ?? ''),
            'department_id' => $departmentId,
            'assignee_user_id' => (int) ($before['assignee_user_id'] ?? 0),
            'priority' => (string) ($before['priority'] ?? 'MEDIA'),
            'status' => 'A_FAZER',
            'due_date' => $next->format('Y-m-d'),
            'start_date' => $next->format('Y-m-d'),
            'project_id' => (int) ($before['project_id'] ?? 0),
            'proj_project_stage_id' => (int) ($before['proj_project_stage_id'] ?? 0),
            'depends_on_task_id' => null,
            'created_by' => (int) ($before['created_by'] ?? 0),
            'list_id' => (int) ($before['list_id'] ?? 0),
            'class_of_service' => (string) ($before['class_of_service'] ?? 'PADRAO'),
            'blocked_reason' => '',
            'estimated_hours' => $before['estimated_hours'] ?? null,
            'recurrence_every' => $every,
            'completed_at' => null,
        ]);
        if (!$newId) {
            return;
        }
        $tasks->clearRecurrence((int) $before['id']);
        $catalog->setFollowers((int) $newId, $catalog->followerIds((int) $before['id']));
        $items = [];
        foreach ($tasks->getChecklist((int) $before['id']) as $item) {
            $items[] = ['label' => (string) $item['label'], 'done' => 0];
        }
        if ($items !== []) {
            $tasks->replaceChecklist((int) $newId, $items);
        }
    }
}
