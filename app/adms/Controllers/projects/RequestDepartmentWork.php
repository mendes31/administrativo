<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Models\Services\ProjTaskWriter;
use App\adms\Views\Services\LoadViewService;

class RequestDepartmentWork
{
    private array|string|null $data = null;

    public function index(): void
    {
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];
        if (!empty($this->data['form']['csrf_token'])
            && CSRFHelper::validateCSRFToken('form_request_work', (string) $this->data['form']['csrf_token'])) {
            $built = ProjTaskWriter::buildRequest($this->data['form']);
            if (!$built['ok']) {
                $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>" . htmlspecialchars($built['error']) . '</div>';
            } else {
                $newId = (new ProjTasksRepository())->create($built['data']);
                if (!$newId) {
                    $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Não foi possível abrir a solicitação.</div>";
                } else {
                    $_SESSION['msg'] = "<div class='alert alert-success' role='alert'>Solicitação enviada ao setor.</div>";
                    header('Location: ' . $_ENV['URL_ADM'] . 'request-department-work');

                    return;
                }
            }
        }

        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $pageElements = [
            'title_head' => 'Solicitar ao setor',
            'menu' => 'request-department-work',
            'buttonPermission' => ['RequestDepartmentWork', 'ListMyTasks'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));
        (new LoadViewService('adms/Views/projects/tasks/request', $this->data))->loadView();
    }
}
