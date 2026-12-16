<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;

/**
 * Monta o payload de uma tarefa a partir do formulário e avisa o responsável.
 */
final class ProjTaskWriter
{
    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed>|null $existing
     * @return array{ok: bool, error: string, data: array<string, mixed>}
     */
    public static function build(array $form, ?array $existing = null): array
    {
        $empty = ['ok' => false, 'error' => '', 'data' => []];
        $title = trim((string) ($form['title'] ?? ''));
        if ($title === '') {
            $empty['error'] = 'Informe o título da tarefa.';

            return $empty;
        }

        $assignee = (int) ($form['assignee_user_id'] ?? 0);
        if ($assignee <= 0) {
            $empty['error'] = 'Informe o responsável.';

            return $empty;
        }

        $repo = new ProjTasksRepository();
        $departmentId = $repo->departmentIdOfUser($assignee);
        if (ProjTaskAccess::seesAllDepartments() && (int) ($form['department_id'] ?? 0) > 0) {
            $departmentId = (int) $form['department_id'];
        }
        if ($departmentId <= 0) {
            $departmentId = ProjTaskAccess::departmentId();
        }
        if ($departmentId <= 0) {
            $empty['error'] = 'Defina o setor do responsável antes de criar a tarefa.';

            return $empty;
        }

        $projectId = (int) ($form['project_id'] ?? 0);
        $stageId = (int) ($form['proj_project_stage_id'] ?? 0);
        if ($stageId > 0) {
            $stageProject = $repo->stageProjectId($stageId);
            if ($stageProject <= 0) {
                $empty['error'] = 'A etapa informada não existe.';

                return $empty;
            }
            if ($projectId > 0 && $projectId !== $stageProject) {
                $empty['error'] = 'A etapa não pertence ao projeto selecionado.';

                return $empty;
            }
            $projectId = $stageProject;
        }

        $catalog = new ProjWorkCatalogRepository();
        $status = ProjTaskHelper::normalizeStatus(
            (string) ($form['status'] ?? 'A_FAZER'),
            $catalog->statusCodes($departmentId)
        );
        $depends = (int) ($form['depends_on_task_id'] ?? 0);
        $shape = [
            'id' => (int) ($existing['id'] ?? 0),
            'status' => (string) ($existing['status'] ?? ''),
            'proj_project_stage_id' => $stageId > 0 ? $stageId : null,
            'project_id' => $projectId > 0 ? $projectId : null,
            'department_id' => $departmentId,
        ];
        $block = $repo->dependencyBlock($shape, $status, $depends);
        if ($block !== null) {
            $empty['error'] = $block;

            return $empty;
        }

        $extra = self::presentation($form, $existing, $catalog, $departmentId, $status);
        if ($extra['error'] !== '') {
            $empty['error'] = $extra['error'];

            return $empty;
        }

        return [
            'ok' => true,
            'error' => '',
            'data' => array_merge([
                'title' => $title,
                'description' => trim((string) ($form['description'] ?? '')),
                'department_id' => $departmentId,
                'assignee_user_id' => $assignee,
                'priority' => ProjTaskHelper::normalizePriority((string) ($form['priority'] ?? 'MEDIA')),
                'status' => $status,
                'due_date' => trim((string) ($form['due_date'] ?? '')),
                'project_id' => $projectId > 0 ? $projectId : null,
                'proj_project_stage_id' => $stageId > 0 ? $stageId : null,
                'depends_on_task_id' => $depends > 0 ? $depends : null,
                'created_by' => (int) ($existing['created_by'] ?? ProjTaskAccess::userId()),
            ], $extra['data']),
        ];
    }

    /**
     * Pedido de outro setor: o responsável pode ficar em aberto.
     *
     * @param array<string, mixed> $form
     * @return array{ok: bool, error: string, data: array<string, mixed>}
     */
    public static function buildRequest(array $form): array
    {
        $empty = ['ok' => false, 'error' => '', 'data' => []];
        $title = trim((string) ($form['title'] ?? ''));
        if ($title === '') {
            $empty['error'] = 'Informe o que você precisa.';

            return $empty;
        }
        $departmentId = (int) ($form['department_id'] ?? 0);
        if ($departmentId <= 0) {
            $empty['error'] = 'Escolha o setor que vai atender.';

            return $empty;
        }
        $catalog = new ProjWorkCatalogRepository();
        $listId = $catalog->ensureRequestList($departmentId);
        $assignee = (int) ($form['assignee_user_id'] ?? 0);

        return [
            'ok' => true,
            'error' => '',
            'data' => [
                'title' => $title,
                'description' => trim((string) ($form['description'] ?? '')),
                'department_id' => $departmentId,
                'list_id' => $listId > 0 ? $listId : null,
                'assignee_user_id' => $assignee > 0 ? $assignee : null,
                'priority' => ProjTaskHelper::normalizePriority((string) ($form['priority'] ?? 'MEDIA')),
                'status' => 'A_FAZER',
                'due_date' => trim((string) ($form['due_date'] ?? '')),
                'project_id' => null,
                'proj_project_stage_id' => null,
                'depends_on_task_id' => null,
                'created_by' => ProjTaskAccess::userId(),
                'class_of_service' => 'PADRAO',
                'blocked_reason' => '',
                'start_date' => '',
                'estimated_hours' => null,
                'recurrence_every' => '',
                'completed_at' => null,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed>|null $existing
     * @return array{error: string, data: array<string, mixed>}
     */
    private static function presentation(array $form, ?array $existing, ProjWorkCatalogRepository $catalog, int $departmentId, string $status): array
    {
        $row = $catalog->statusRow($departmentId, $status);
        $category = (string) ($row['category'] ?? ProjTaskHelper::categoryOfDefault($status));
        $reason = trim((string) ($form['blocked_reason'] ?? ''));
        if ($category === 'BLOQUEADO' && $reason === '') {
            return ['error' => 'Informe o motivo do bloqueio.', 'data' => []];
        }
        $listId = (int) ($form['list_id'] ?? 0);
        if ($listId > 0 && !$catalog->listBelongs($listId, $departmentId)) {
            return ['error' => 'A lista não pertence a este setor.', 'data' => []];
        }
        $taskId = (int) ($existing['id'] ?? 0);
        $oldStatus = (string) ($existing['status'] ?? '');
        if ($status !== $oldStatus) {
            $wip = $catalog->wipState($departmentId, $status, $taskId);
            if ($wip['block']) {
                return ['error' => $wip['message'], 'data' => []];
            }
        }
        $hoursRaw = str_replace(',', '.', trim((string) ($form['estimated_hours'] ?? '')));
        $hours = is_numeric($hoursRaw) && (float) $hoursRaw > 0 ? (float) $hoursRaw : null;
        $completedAt = null;
        if ($category === 'CONCLUIDO') {
            $previous = (string) ($existing['completed_at'] ?? '');
            $completedAt = $previous !== '' ? $previous : date('Y-m-d H:i:s');
        }

        return [
            'error' => '',
            'data' => [
                'list_id' => $listId > 0 ? $listId : null,
                'class_of_service' => ProjTaskHelper::normalizeClass((string) ($form['class_of_service'] ?? 'PADRAO')),
                'blocked_reason' => $category === 'BLOQUEADO' ? $reason : '',
                'start_date' => trim((string) ($form['start_date'] ?? '')),
                'estimated_hours' => $hours,
                'recurrence_every' => ProjTaskHelper::normalizeRecurrence((string) ($form['recurrence_every'] ?? '')),
                'completed_at' => $completedAt,
            ],
        ];
    }

    /**
     * @param list<string> $labels
     * @param array<int|string, mixed> $doneMap
     * @return list<array{label: string, done: int}>
     */
    public static function checklistFromArrays(array $labels, array $doneMap): array
    {
        $items = [];
        foreach ($labels as $idx => $label) {
            $text = trim((string) $label);
            if ($text === '') {
                continue;
            }
            $items[] = [
                'label' => $text,
                'done' => !empty($doneMap[$idx]) ? 1 : 0,
            ];
        }

        return $items;
    }

    public static function notifyAssigned(int $taskId, string $title, int $assigneeId, int $previousAssigneeId): void
    {
        ProjTaskNotice::assigned($taskId, $title, $assigneeId, $previousAssigneeId);
    }
}
