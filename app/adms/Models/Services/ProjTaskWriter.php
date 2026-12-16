<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Repository\NotificationsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;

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

        $status = ProjTaskHelper::normalizeStatus((string) ($form['status'] ?? 'A_FAZER'));
        $depends = (int) ($form['depends_on_task_id'] ?? 0);
        $shape = [
            'id' => (int) ($existing['id'] ?? 0),
            'proj_project_stage_id' => $stageId > 0 ? $stageId : null,
            'project_id' => $projectId > 0 ? $projectId : null,
            'department_id' => $departmentId,
        ];
        $block = $repo->dependencyBlock($shape, $status, $depends);
        if ($block !== null) {
            $empty['error'] = $block;

            return $empty;
        }

        return [
            'ok' => true,
            'error' => '',
            'data' => [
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
        $actor = ProjTaskAccess::userId();
        if ($taskId <= 0 || $assigneeId <= 0 || $assigneeId === $actor || $assigneeId === $previousAssigneeId) {
            return;
        }
        $link = rtrim((string) ($_ENV['URL_ADM'] ?? ''), '/') . '/update-task/' . $taskId;
        (new NotificationsRepository())->create([
            'user_id' => $assigneeId,
            'type' => 'proj_task',
            'title' => 'Tarefa atribuída',
            'message' => 'Você foi definido como responsável da tarefa "' . $title . '".',
            'link_url' => $link,
            'entity_type' => 'proj_task',
            'entity_id' => $taskId,
        ]);
    }
}
