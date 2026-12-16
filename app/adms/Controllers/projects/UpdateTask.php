<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\NotificationsRepository;
use App\adms\Models\Repository\UsersRepository;
use App\adms\Models\Repository\projects\ProjCommentsRepository;
use App\adms\Models\Repository\projects\ProjProjectStagesRepository;
use App\adms\Models\Repository\projects\ProjProjectsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Models\Services\ProjTaskWriter;
use App\adms\Views\Services\LoadViewService;

class UpdateTask
{
    private array|string|null $data = null;

    public function index(int|string $id): void
    {
        $taskId = (int) $id;
        $userId = ProjTaskAccess::userId();
        if ($userId > 0 && isset($_GET['mark_notification']) && is_numeric($_GET['mark_notification'])) {
            (new NotificationsRepository())->markAsRead((int) $_GET['mark_notification'], $userId);
        }

        $repo = new ProjTasksRepository();
        $task = $repo->getById($taskId);
        if (!$task || !ProjTaskAccess::canTouch($task)) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Tarefa não encontrada ou fora do seu setor.</div>";
            header('Location: ' . $_ENV['URL_ADM'] . 'list-my-tasks');

            return;
        }

        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];

        if (!empty($this->data['form']['add_comment'])) {
            $this->addComment($task);

            return;
        }

        if (!empty($this->data['form']['csrf_token'])
            && CSRFHelper::validateCSRFToken('form_update_task', $this->data['form']['csrf_token'])) {
            $this->update($task);

            return;
        }

        $this->data['form'] = array_merge($task, $this->data['form']);
        $this->data['task'] = $task;
        $this->view($task);
    }

    /**
     * @param array<string, mixed> $task
     */
    private function view(array $task): void
    {
        $taskId = (int) $task['id'];
        $repo = new ProjTasksRepository();
        $this->data['listUsers'] = (new UsersRepository())->getAllUsersForSelect();
        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $this->data['listProjects'] = (new ProjProjectsRepository())->getAllForSelect();
        $this->data['seesAllDepartments'] = ProjTaskAccess::seesAllDepartments();
        $projectId = (int) ($this->data['form']['project_id'] ?? $task['project_id'] ?? 0);
        $this->data['projectStages'] = $projectId > 0
            ? (new ProjProjectStagesRepository())->getByProject($projectId)
            : [];
        $this->data['checklist'] = $repo->getChecklist($taskId);
        $stageId = (int) ($task['proj_project_stage_id'] ?? 0);
        $this->data['dependencyOptions'] = $repo->listDependencyOptions(
            $taskId,
            $stageId > 0 ? $stageId : null,
            !empty($task['project_id']) ? (int) $task['project_id'] : null,
            (int) $task['department_id']
        );
        $this->data['comments'] = (new ProjCommentsRepository())->listByTask($taskId);
        $this->data['task'] = $task;

        $pageElements = [
            'title_head' => 'Editar tarefa',
            'menu' => 'list-my-tasks',
            'buttonPermission' => ['ListMyTasks', 'ListDepartmentWork', 'UpdateTask', 'DeleteTask', 'CreateTask'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));

        $loadView = new LoadViewService('adms/Views/projects/tasks/update', $this->data);
        $loadView->loadView();
    }

    /**
     * @param array<string, mixed> $task
     */
    private function update(array $task): void
    {
        $form = $this->data['form'] ?? [];
        $built = ProjTaskWriter::build($form, $task);
        if (!$built['ok']) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>" . htmlspecialchars($built['error']) . '</div>';
            $this->data['form'] = array_merge($task, $form);
            $this->view($task);

            return;
        }

        $repo = new ProjTasksRepository();
        $ok = $repo->update((int) $task['id'], $built['data']);
        if (!$ok) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Erro ao atualizar a tarefa.</div>";
            $this->view($task);

            return;
        }

        $labels = is_array($form['checklist_label'] ?? null) ? $form['checklist_label'] : [];
        $done = is_array($form['checklist_done'] ?? null) ? $form['checklist_done'] : [];
        $repo->replaceChecklist((int) $task['id'], ProjTaskWriter::checklistFromArrays($labels, $done));
        ProjTaskWriter::notifyAssigned(
            (int) $task['id'],
            (string) $built['data']['title'],
            (int) $built['data']['assignee_user_id'],
            (int) ($task['assignee_user_id'] ?? 0)
        );

        $_SESSION['msg'] = "<div class='alert alert-success' role='alert'>Tarefa atualizada.</div>";
        header('Location: ' . $_ENV['URL_ADM'] . 'update-task/' . (int) $task['id']);
    }

    /**
     * @param array<string, mixed> $task
     */
    private function addComment(array $task): void
    {
        $token = (string) ($this->data['form']['csrf_token_comment'] ?? '');
        if (!CSRFHelper::validateCSRFToken('form_task_comment', $token)) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Token inválido.</div>";
            header('Location: ' . $_ENV['URL_ADM'] . 'update-task/' . (int) $task['id']);

            return;
        }

        $body = trim((string) ($this->data['form']['comment_body'] ?? ''));
        if ($body === '') {
            $_SESSION['msg'] = "<div class='alert alert-warning' role='alert'>Escreva o comentário.</div>";
            header('Location: ' . $_ENV['URL_ADM'] . 'update-task/' . (int) $task['id']);

            return;
        }

        $userId = ProjTaskAccess::userId();
        $mentionIds = isset($this->data['form']['mention_user_ids']) && is_array($this->data['form']['mention_user_ids'])
            ? array_map('intval', $this->data['form']['mention_user_ids'])
            : [];
        $users = (new UsersRepository())->getAllUsersForSelect();
        foreach ($users as $user) {
            $name = trim((string) ($user['name'] ?? ''));
            if ($name !== '' && mb_stripos($body, '@' . $name) !== false) {
                $mentionIds[] = (int) $user['id'];
            }
        }
        $mentionIds = array_values(array_unique($mentionIds));

        $projectId = !empty($task['project_id']) ? (int) $task['project_id'] : null;
        $stageId = !empty($task['proj_project_stage_id']) ? (int) $task['proj_project_stage_id'] : null;
        $commentId = (new ProjCommentsRepository())->createForTask(
            $projectId,
            $stageId,
            (int) $task['id'],
            $userId,
            $body,
            $mentionIds
        );
        if (!$commentId) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Erro ao salvar o comentário.</div>";
            header('Location: ' . $_ENV['URL_ADM'] . 'update-task/' . (int) $task['id']);

            return;
        }

        $authorName = 'Alguém';
        foreach ($users as $user) {
            if ((int) $user['id'] === $userId && !empty($user['name'])) {
                $authorName = (string) $user['name'];
                break;
            }
        }
        $baseUrl = $_ENV['URL_ADM'] . 'update-task/' . (int) $task['id'];
        $notifRepo = new NotificationsRepository();
        foreach ($mentionIds as $mentionedId) {
            if ($mentionedId === $userId || $mentionedId <= 0) {
                continue;
            }
            $notifId = $notifRepo->create([
                'user_id' => $mentionedId,
                'type' => 'comentario_mencao',
                'title' => 'Menção em tarefa',
                'message' => $authorName . ' mencionou você na tarefa "' . ($task['title'] ?? '') . '".',
                'link_url' => $baseUrl,
                'entity_type' => 'proj_task',
                'entity_id' => (int) $task['id'],
            ]);
            if ($notifId) {
                $notifRepo->updateLinkUrl($notifId, $baseUrl . '?mark_notification=' . $notifId);
            }
        }

        $_SESSION['msg'] = "<div class='alert alert-success' role='alert'>Comentário adicionado.</div>";
        header('Location: ' . $baseUrl);
    }
}
