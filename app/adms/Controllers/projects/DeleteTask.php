<?php

namespace App\adms\Controllers\projects;

use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Services\ProjTaskAccess;

class DeleteTask
{
    /** @var array<string, mixed>|null */
    private ?array $data = null;

    public function index(): void
    {
        $this->data = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];
        $id = (int) ($this->data['id'] ?? 0);
        $back = $_ENV['URL_ADM'] . 'list-department-work';

        if ($id <= 0 || empty($this->data['csrf_token'])
            || !CSRFHelper::validateCSRFToken('form_delete_task', $this->data['csrf_token'])) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Requisição inválida.</div>";
            header('Location: ' . $back);

            return;
        }

        $repo = new ProjTasksRepository();
        $task = $repo->getById($id);
        if (!$task || !ProjTaskAccess::canTouch($task)) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Você não pode apagar esta tarefa.</div>";
            header('Location: ' . $back);

            return;
        }

        if ($repo->delete($id)) {
            $_SESSION['msg'] = "<div class='alert alert-success' role='alert'>Tarefa apagada.</div>";
        } else {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Erro ao apagar a tarefa.</div>";
        }
        header('Location: ' . $back);
    }
}
