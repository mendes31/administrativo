<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Helpers\UserAccessHelper;
use App\adms\Models\Repository\MenuPermissionUserRepository;

/**
 * Quem vê e quem altera uma tarefa.
 * Sem ViewAllDepartmentWork, o recorte é o departamento da sessão.
 */
final class ProjTaskAccess
{
    public static function userId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public static function departmentId(): int
    {
        return (int) ($_SESSION['user_department_id'] ?? 0);
    }

    public static function seesAllDepartments(): bool
    {
        if (UserAccessHelper::hasFullSystemAccess()) {
            return true;
        }

        $allowed = (new MenuPermissionUserRepository())->getAllowedControllersForUser();

        return in_array('ViewAllDepartmentWork', $allowed, true);
    }

    /**
     * @param array<string, mixed> $task
     */
    public static function canTouch(array $task): bool
    {
        if (self::seesAllDepartments()) {
            return true;
        }

        $uid = self::userId();
        $dept = self::departmentId();
        if ($dept > 0 && (int) ($task['department_id'] ?? 0) === $dept) {
            return true;
        }
        if ($uid > 0 && (int) ($task['assignee_user_id'] ?? 0) === $uid) {
            return true;
        }
        if ($uid > 0 && (int) ($task['created_by'] ?? 0) === $uid) {
            return true;
        }
        if ($uid > 0 && (int) ($task['owner_user_id'] ?? 0) === $uid) {
            return true;
        }
        if ($uid > 0 && (int) ($task['stage_responsible_user_id'] ?? 0) === $uid) {
            return true;
        }
        if ($uid > 0 && (new \App\adms\Models\Repository\projects\ProjWorkCatalogRepository())->isFollower((int) ($task['id'] ?? 0), $uid)) {
            return true;
        }

        return false;
    }

    /**
     * Setor aplicado na consulta. null = todos os setores (só quem tem a permissão).
     */
    public static function originMenu(string $returnTo): string
    {
        return match ($returnTo) {
            'board' => 'list-department-work',
            'kanban' => 'kanban-department-work',
            'panel' => 'department-work-panel',
            'project' => 'list-projects',
            default => 'list-my-tasks',
        };
    }

    public static function departmentFilter(?string $raw): ?int
    {
        if (!self::seesAllDepartments()) {
            return self::departmentId();
        }
        $raw = trim((string) $raw);
        if ($raw === 'all') {
            return null;
        }
        if ($raw === '' || $raw === '0') {
            $own = self::departmentId();

            return $own > 0 ? $own : null;
        }

        return (int) $raw;
    }
}
