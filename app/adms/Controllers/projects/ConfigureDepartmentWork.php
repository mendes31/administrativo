<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\UsersRepository;
use App\adms\Models\Repository\projects\ProjWorkCatalogRepository;
use App\adms\Models\Services\ProjTaskAccess;
use App\adms\Views\Services\LoadViewService;

class ConfigureDepartmentWork
{
    private array|string|null $data = null;

    public function index(): void
    {
        $posted = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];
        $rawDepartment = (string) ($posted['department_id'] ?? $_GET['department_id'] ?? '');
        $departmentId = ProjTaskAccess::departmentFilter($rawDepartment);
        if (!empty($posted['csrf_token'])
            && CSRFHelper::validateCSRFToken('form_configure_work', (string) $posted['csrf_token'])
            && $departmentId !== null
            && $departmentId > 0) {
            $this->apply($departmentId, $posted);
        }

        $catalog = new ProjWorkCatalogRepository();
        $this->data['departmentId'] = $departmentId;
        $this->data['missingDepartment'] = $departmentId === 0;
        $this->data['needsChoice'] = $departmentId === null;
        $this->data['seesAllDepartments'] = ProjTaskAccess::seesAllDepartments();
        $this->data['listDepartments'] = (new DepartmentsRepository())->getAllDepartmentsSelect();
        $this->data['listUsers'] = (new UsersRepository())->getAllUsersForSelect();
        $this->data['lists'] = ($departmentId !== null && $departmentId > 0) ? $catalog->lists($departmentId) : [];
        $this->data['statuses'] = ($departmentId !== null && $departmentId > 0) ? $catalog->statuses($departmentId) : [];
        $this->data['fields'] = ($departmentId !== null && $departmentId > 0) ? $catalog->fields($departmentId) : [];
        $this->data['automations'] = ($departmentId !== null && $departmentId > 0) ? $catalog->automations($departmentId) : [];
        $this->data['department_choice'] = $rawDepartment !== '' ? $rawDepartment : (string) (ProjTaskAccess::departmentId() ?: '');

        $pageElements = [
            'title_head' => 'Configurar trabalho do setor',
            'menu' => 'configure-department-work',
            'buttonPermission' => ['ConfigureDepartmentWork', 'ListDepartmentWork', 'ListMyTasks'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));
        (new LoadViewService('adms/Views/projects/tasks/configure', $this->data))->loadView();
    }

    /**
     * @param array<string, mixed> $form
     */
    private function apply(int $departmentId, array $form): void
    {
        $catalog = new ProjWorkCatalogRepository();
        $action = (string) ($form['action'] ?? '');
        $ok = true;
        $message = 'Configuração salva.';
        if ($action === 'save_list') {
            $ok = $catalog->saveList($departmentId, (string) ($form['name'] ?? ''), (string) ($form['kind'] ?? 'ROTINA')) > 0;
            $message = 'Lista criada.';
        } elseif ($action === 'save_status') {
            $wip = trim((string) ($form['wip_limit'] ?? ''));
            $result = $catalog->saveStatus(
                $departmentId,
                (string) ($form['label'] ?? ''),
                (string) ($form['category'] ?? 'ABERTO'),
                (string) ($form['color'] ?? '#c4c4c4'),
                $wip !== '' ? (int) $wip : null,
                !empty($form['wip_enforce']),
                (string) ($form['code'] ?? '')
            );
            $ok = $result['ok'];
            $message = $result['ok'] ? 'Status salvo.' : $result['error'];
        } elseif ($action === 'save_field') {
            $ok = $catalog->saveField(
                $departmentId,
                (string) ($form['name'] ?? ''),
                (string) ($form['field_type'] ?? 'TEXTO'),
                (string) ($form['options'] ?? '')
            ) > 0;
            $message = 'Campo criado.';
        } elseif ($action === 'save_automation') {
            $ok = $catalog->saveAutomation(
                $departmentId,
                (string) ($form['name'] ?? ''),
                (string) ($form['when_status'] ?? ''),
                (string) ($form['action_type'] ?? ''),
                (int) ($form['action_user_id'] ?? 0)
            ) > 0;
            $message = 'Automação criada.';
        } elseif ($action === 'delete_list') {
            $catalog->deleteOwned('proj_work_lists', (int) ($form['id'] ?? 0), $departmentId);
            $message = 'Lista removida. As tarefas continuam no quadro, na lista Geral.';
        } elseif ($action === 'delete_status') {
            $catalog->deleteOwned('proj_work_statuses', (int) ($form['id'] ?? 0), $departmentId);
            $message = 'Status removido. Tarefas que já estavam nele continuam com o código antigo.';
        } elseif ($action === 'delete_field') {
            $catalog->deleteOwned('proj_custom_fields', (int) ($form['id'] ?? 0), $departmentId);
            $message = 'Campo removido.';
        } elseif ($action === 'delete_automation') {
            $catalog->deleteOwned('proj_work_automations', (int) ($form['id'] ?? 0), $departmentId);
            $message = 'Automação removida.';
        }
        $class = $ok ? 'success' : 'danger';
        $_SESSION['msg'] = "<div class='alert alert-{$class}' role='alert'>" . htmlspecialchars($message) . '</div>';
        header('Location: ' . $_ENV['URL_ADM'] . 'configure-department-work?department_id=' . $departmentId);
        exit;
    }
}
