<?php

namespace App\adms\Controllers\projects;

use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\UserAccessHelper;
use App\adms\Models\Repository\MenuPermissionUserRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Services\ProjTaskAccess;

class MoveTaskStatus
{
    public function index(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $token = (string) ($payload['csrf_token'] ?? '');
        if ($token === '' || !CSRFHelper::validateCSRFToken('form_move_task', $token, false)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Token inválido. Atualize o quadro.']);

            return;
        }

        if (!UserAccessHelper::hasFullSystemAccess()) {
            $allowed = (new MenuPermissionUserRepository())->getAllowedControllersForUser();
            if (!in_array('UpdateTask', $allowed, true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Sem permissão para alterar a tarefa.']);

                return;
            }
        }

        $id = (int) ($payload['id'] ?? 0);
        $status = (string) ($payload['status'] ?? '');
        $repo = new ProjTasksRepository();
        $task = $repo->getById($id);
        if (!$task || !ProjTaskAccess::canTouch($task)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Tarefa fora do seu setor.']);

            return;
        }

        $result = $repo->changeStatus($id, $status, (string) ($payload['blocked_reason'] ?? ''));
        if (empty($result['ok'])) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $result['error'] ?? 'Não foi possível mover.']);

            return;
        }

        echo json_encode([
            'success' => true,
            'warning' => (string) ($result['warning'] ?? ''),
        ]);
    }
}
