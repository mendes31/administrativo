<?php

namespace App\adms\Controllers\users;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Controllers\Services\Validation\ValidationUserRakitService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\GenerateLog;
use App\adms\Helpers\UserAccessHelper;
use App\adms\Helpers\UserFormHelper;
use App\adms\Controllers\Services\SecurityService;
use App\adms\Models\Repository\DepartmentsRepository;
use App\adms\Models\Repository\PositionsRepository;
use App\adms\Models\Repository\UserEducationsRepository;
use App\adms\Models\Repository\UsersRepository;
use App\adms\Models\Repository\WorkShiftsRepository;
use App\adms\Models\Services\SuperUsuarioAccessLevelsSyncService;
use App\adms\Models\Services\UserEducationService;
use App\adms\Views\Services\LoadViewService;

// Reforço do carregamento do .env
if (!isset($_ENV['DB_HOST'])) {
    require_once __DIR__ . '/../../Helpers/EnvLoader.php';
    \App\adms\Helpers\EnvLoader::load();
}

//var_dump($_ENV);
// exit;

/**
 * Controller para editar usuário
 *
 * Esta classe é responsável por gerenciar a edição de informações de um usuário existente. Inclui a validação dos dados
 * do formulário, a atualização das informações do usuário no repositório e a renderização da visualização apropriada.
 * Caso haja algum problema, como um usuário não encontrado ou dados inválidos, mensagens de erro são exibidas e registradas.
 *
 * @package App\adms\Controllers\users
 * @author Rafael Mendes <raffaell_mendez@hotmail.com>
 */
class UpdateUser
{
    // /** @var array|null $dataForm Recebe os dados do FORMULARIO */
    // private array|null $dataForm;

    /** @var array|string|null $data Recebe os dados que devem ser enviados para a VIEW */
    private array|string|null $data = null;

    /**
     * Editar o usuário.
     *
     * Este método gerencia o processo de edição de um usuário. Recebe os dados do formulário, valida o CSRF token e
     * a existência do usuário, e chama o método adequado para editar o usuário ou carregar a visualização de edição.
     *
     * @param int|string $id ID do usuário a ser editado.
     * 
     * @return void
     */
    public function index(int|string $id): void
    {

        // Receber os dados do formulário
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_DEFAULT);

            // Acessar o IF se existir o CSRF e for valido o CSRF
        if (isset($this->data['form']['csrf_token']) and CSRFHelper::validateCSRFToken('form_update_user', $this->data['form']['csrf_token'])) {

            // Chamar o método editar
            $this->editUser();
           

        } else {
            
            // Instanciar o Repository para recuperar o registro do banco de dados
            $viewUser = new UsersRepository();
            $userRow = $viewUser->getUser((int) $id);

            // Verificar se existe o registro no banco de dados
            if (!$userRow) {

                // Chamar o método para salvar o log
                GenerateLog::generateLog("error", "Usuário não encontrado.", ['id' => (int) $id]);

                // Criar a mensagem de erro 
                $_SESSION['error'] = "Usuário não encontrado.";

                // Redirecionar o usuário para página listar
                header("Location: {$_ENV['URL_ADM']}list-users");
                return;
            }

            // Montar o formulário com os mesmos valores/significados do banco (e da visualização)
            $this->data['form'] = UserFormHelper::hydrateUserFormFromRow($userRow);

            // Chamar método carregar a view
            $this->viewUser();
        }
    }

    /**
     * Carregar a visualização para edição do usuário.
     *
     * Este método define o título da página e carrega a visualização de edição do usuário com os dados necessários.
     * 
     * @return void
     */
    private function viewUser(): void
    {
        // Instanciar o repositório para recuperar os departamentos
        $listDepartments = new DepartmentsRepository();
        $this->data['listDepartments'] = $listDepartments->getAllDepartmentsSelect();

        // Instanciar o repositório para recuperar os cargos
        $listPositions = new PositionsRepository();
        $this->data['listPositions'] = $listPositions->getAllPositionsSelect();
        
        // Lista de usuários ativos para selecionar como supervisor
        $usersRepo = new UsersRepository();
        $this->data['listSupervisors'] = $usersRepo->getAllUsersSelect();

        $listWorkShifts = new WorkShiftsRepository();
        $this->data['listWorkShifts'] = $listWorkShifts->getAllWorkShiftsSelect();

        $postedEducations = $_POST['educations'] ?? null;
        $this->data['educations'] = is_array($postedEducations)
            ? $postedEducations
            : (new UserEducationsRepository())->getByUserId((int) ($this->data['form']['id'] ?? 0));

        $userIdForAcessos = (int) ($this->data['form']['id'] ?? 0);
        $this->data['ti_acessos'] = $userIdForAcessos > 0
            ? (new \App\adms\Models\Repository\TiAcessoRepository())->listByUser($userIdForAcessos)
            : [];

        $accessLevelsRepo = new \App\adms\Models\Repository\UsersAccessLevelsRepository();
        $userLevels = $userIdForAcessos > 0
            ? $accessLevelsRepo->getUserAccessLevelArray($userIdForAcessos)
            : [];
        $this->data['userAccessLevelsArray'] = is_array($userLevels) ? $userLevels : [];
        $allLevels = $accessLevelsRepo->getAllAccessLevels();
        $this->data['userAllAccessLevelsArray'] = is_array($allLevels) ? $allLevels : [];
        $this->data['whistleblowing_access_level_ids'] = \App\adms\Models\Services\WhistleblowingPermissionService::protectedAccessLevelIds();
        $this->data['can_manage_whistleblowing_levels'] = \App\adms\Models\Services\WhistleblowingPermissionService::canManageAccessLevelsAssignment();

        // Contar quantos subordinados este usuário tem
        $hierarchyService = new \App\adms\Models\Services\HierarchyManagementService();
        $subordinatesInfo = $hierarchyService::checkSubordinates((int)$this->data['form']['id']);
        $this->data['subordinates_count'] = $subordinatesInfo['count'];

        // Definir o título da página
        // Ativar o item de menu
        // Apresentar ou ocultar botão 
        $pageElements = [
            'title_head' => 'Editar Usuário',
            'menu' => 'list-users',
            'buttonPermission' => ['ListUsers', 'ViewUser', 'UpdateUserAccessLevels', 'TiAcessosCreate', 'TiAcessosUpdate', 'TiAcessosRevoke', 'TiSistemasView'],
        ];
        
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements($pageElements));

        $targetId = (int)($this->data['form']['id'] ?? 0);
        if ($targetId > 0) {
            $this->data['log_resumo'] = \App\adms\Models\Services\LogResumoService::getResumo(
                'adms_users',
                $targetId,
                $_ENV['URL_ADM'] . 'update-user/' . $targetId
            );
        }
        $sessionUid = (int)($_SESSION['user_id'] ?? 0);
        $this->data['editing_own_user'] = $targetId > 0 && $targetId === $sessionUid;
        $this->data['can_manage_super_usuario_for_this_user'] = UserAccessHelper::canManageSuperUsuarioForOthers()
            && !$this->data['editing_own_user'];

        // Carregar a VIEW
        $loadView = new LoadViewService("adms/Views/users/update", $this->data);
        $loadView->loadView();
    }

   /**
     * Editar o usuário.
     *
     * Este método valida os dados do formulário, atualiza as informações do usuário no repositório e lida com o resultado
     * da operação. Se a atualização for bem-sucedida, o usuário é redirecionado para a página de visualização do usuário.
     * Caso contrário, uma mensagem de erro é exibida e a visualização de edição é recarregada.
     * 
     * @return void
     */
    private function editUser(): void 
    {
        $senhaAssinatura = (string) ($this->data['form']['password'] ?? '');
        unset($this->data['form']['password']);

        if (array_key_exists('adms_work_shift_id', $this->data['form'])) {
            $ws = $this->data['form']['adms_work_shift_id'];
            $this->data['form']['adms_work_shift_id'] = ($ws !== null && $ws !== '' && $ws !== false) ? $ws : null;
        }

        // Desbloquear só pelo flag: se o switch Bloqueado veio desligado e a conta
        // estava bloqueada, libera já (antes da validação). Assim o Salvar não fica
        // impedido por campos obrigatórios em falta (ex.: empresa contratante).
        $targetIdForUnlock = (int) ($this->data['form']['id'] ?? 0);
        $wantsUnblocked = !isset($this->data['form']['bloqueado']) || $this->data['form']['bloqueado'] !== 'Sim';
        if ($targetIdForUnlock > 0 && $wantsUnblocked) {
            $usersRepoUnlock = new UsersRepository();
            $currentForUnlock = $usersRepoUnlock->getUser($targetIdForUnlock);
            $wasBlocked = $currentForUnlock && UserFormHelper::isUserBlocked($currentForUnlock['bloqueado'] ?? null);
            if ($wasBlocked && $usersRepoUnlock->desbloquearUsuario($targetIdForUnlock)) {
                $this->data['form']['bloqueado'] = 'Não';
                $this->data['form']['tentativas_login'] = 0;
                GenerateLog::generateLog('info', 'Usuário desbloqueado via flag Bloqueado na edição.', [
                    'target_user_id' => $targetIdForUnlock,
                    'actor_user_id' => (int) ($_SESSION['user_id'] ?? 0),
                ]);
            }
        }

        // Instanciar a classe validar os dados do formulário
        $validationUser = new ValidationUserRakitService();
        $this->data['errors'] = $validationUser->validate($this->data['form']);
        $educationRows = is_array($_POST['educations'] ?? null) ? $_POST['educations'] : [];
        $educationFiles = is_array($_FILES['education_files'] ?? null) ? $_FILES['education_files'] : null;
        $educationService = new UserEducationService();
        $this->data['errors'] = array_merge(
            $this->data['errors'],
            $educationService->validateRows($educationRows, $educationFiles)
        );
        $assinatura = \App\adms\Models\Services\SensitiveActionService::validarAssinatura(
            trim((string) ($this->data['form']['motivo_codigo'] ?? '')),
            trim((string) ($this->data['form']['motivo_texto'] ?? '')),
            $senhaAssinatura
        );
        if (!$assinatura['success']) {
            $this->data['errors'][] = $assinatura['message'];
        }

        // Acessa o IF quando existir campo com dados incorretos
        if (!empty($this->data['errors'])) {
            $posted = is_array($this->data['form'] ?? null) ? $this->data['form'] : [];
            $targetId = (int) ($posted['id'] ?? 0);
            if ($targetId > 0) {
                $dbRow = (new UsersRepository())->getUser($targetId);
                if (is_array($dbRow)) {
                    $this->data['form'] = UserFormHelper::overlayPostedUserFormOnHydrated(
                        UserFormHelper::hydrateUserFormFromRow($dbRow),
                        $posted
                    );
                }
            }
            // Mesmo comportamento em qualquer aba: abrir a aba do primeiro erro
            $this->data['form']['user_form_active_tab'] = UserFormHelper::resolveTabForFormErrors($this->data['errors']);
            $this->viewUser();
            return;
        }

        // Capturar dados antigos para verificar mudanças
        $userUpdate = new UsersRepository();
        $userAntigo = $userUpdate->getUser($this->data['form']['id']);
        $statusAnterior = $userAntigo['status'] ?? 'Ativo';
        $cargoAnterior = $userAntigo['user_position_id'] ?? null;
        $dataDesligAnterior = $userAntigo['data_desligamento'] ?? null;
        $welcomeEmailAnterior = $userAntigo['enviar_boas_vindas_email'] ?? 0;
        $welcomeWhatsAnterior = $userAntigo['enviar_boas_vindas_whatsapp'] ?? 0;
        $oldSuperFlag = (int)($userAntigo['super_usuario'] ?? 0) === 1 ? 1 : 0;

        $targetUserId = (int)($this->data['form']['id'] ?? 0);
        $sessionUid = (int)($_SESSION['user_id'] ?? 0);
        $canManageSuperForTarget = UserAccessHelper::canManageSuperUsuarioForOthers() && $targetUserId !== $sessionUid;

        // Instanciar Repository para editar o usuário
        $form = $this->data['form'];
        $form['data_nascimento'] = !empty($_POST['data_nascimento']) ? $_POST['data_nascimento'] : null;
        $form['data_admissao'] = !empty($_POST['data_admissao']) ? $_POST['data_admissao'] : null;
        // Se data_desligamento estiver vazia, definir como null (permite limpar o campo)
        $form['data_desligamento'] = !empty($_POST['data_desligamento']) ? $_POST['data_desligamento'] : null;
        // Se data_desligamento for null, motivo também deve ser null
        $form['motivo_desligamento'] = (!empty($form['data_desligamento']) && !empty($_POST['motivo_desligamento'])) ? $_POST['motivo_desligamento'] : null;
        if (!empty($form['data_desligamento'])) {
            $form['tipo_impacto_desligamento'] = UserFormHelper::normalizeTipoImpactoDesligamento($_POST['tipo_impacto_desligamento'] ?? null);
        } else {
            $form['tipo_impacto_desligamento'] = null;
        }
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && !empty($form['id'])) {
            $uploadDir = 'public/adms/uploads/users/' . $form['id'] . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('user_') . '.' . $ext;
            $destPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
                $form['image'] = 'users/' . $form['id'] . '/' . $fileName;
            }
        }
        $this->data['form'] = $form;
        // Normalização dos campos booleanos
        $form['status'] = isset($form['status']) && $form['status'] === 'Ativo' ? 'Ativo' : 'Inativo';
        // Com data de desligamento, o colaborador não pode permanecer "Ativo" (evita erro operacional do RH).
        if (!empty($form['data_desligamento'])) {
            $form['status'] = 'Inativo';
        }
        $form['bloqueado'] = isset($form['bloqueado']) && $form['bloqueado'] === 'Sim' ? 'Sim' : 'Não';
        $form['senha_nunca_expira'] = isset($form['senha_nunca_expira']) && $form['senha_nunca_expira'] === 'Sim' ? 'Sim' : 'Não';
        $form['modificar_senha_proximo_logon'] = isset($form['modificar_senha_proximo_logon']) && $form['modificar_senha_proximo_logon'] === 'Sim' ? 'Sim' : 'Não';

        $postedWantsSuper = !empty($form['super_usuario']);
        if (!$canManageSuperForTarget) {
            if ($postedWantsSuper) {
                if (UserAccessHelper::canManageSuperUsuarioForOthers() && $targetUserId === $sessionUid) {
                    GenerateLog::generateLog('warning', 'UpdateUser: tentativa de ativar super_usuario no próprio cadastro (ignorado).', [
                        'user_id' => $sessionUid,
                    ]);
                } elseif (!UserAccessHelper::canManageSuperUsuarioForOthers()) {
                    GenerateLog::generateLog('warning', 'UpdateUser: POST super_usuario sem privilégio de gestão total (ignorado).', [
                        'actor_id' => $sessionUid,
                        'target_id' => $targetUserId,
                    ]);
                }
            }
            unset($form['super_usuario']);
        } else {
            $form['super_usuario'] = $postedWantsSuper ? 1 : 0;
        }
        $form['sexo'] = UserFormHelper::normalizeSexo($form['sexo'] ?? '');
        $form['filhos'] = UserFormHelper::normalizeFilhos($form['filhos'] ?? '');
        $form['estado_civil'] = UserFormHelper::normalizeEstadoCivil($_POST['estado_civil'] ?? null);
        $form['escolaridade'] = UserFormHelper::normalizeEscolaridade($_POST['escolaridade'] ?? null);
        $form['raca'] = UserFormHelper::normalizeRaca($_POST['raca'] ?? null);
        $form = UserFormHelper::applyEmpresaContratanteToForm($form, $_POST['empresa_contratante'] ?? null);
        $form['matricula'] = UserFormHelper::normalizeOptionalText($_POST['matricula'] ?? null, 40);
        $form['pais_residencia_iso'] = UserFormHelper::normalizePaisResidenciaIso($_POST['pais_residencia_iso'] ?? null);
        $form['email_pessoal'] = UserFormHelper::normalizeEmailPessoal($_POST['email_pessoal'] ?? null);
        $form['endereco'] = UserFormHelper::normalizeOptionalText($_POST['endereco'] ?? null, 255);
        $form['numero_endereco'] = UserFormHelper::normalizeOptionalText($_POST['numero_endereco'] ?? null, 20);
        $form['complemento_endereco'] = UserFormHelper::normalizeOptionalText($_POST['complemento_endereco'] ?? null, 80);
        $form['bairro'] = UserFormHelper::normalizeOptionalText($_POST['bairro'] ?? null, 120);
        $form['cep'] = UserFormHelper::normalizeCep($_POST['cep'] ?? null);
        $form['municipio'] = UserFormHelper::normalizeOptionalText($_POST['municipio'] ?? null, 120);
        $form['uf'] = UserFormHelper::normalizeUf($_POST['uf'] ?? null);
        $newSuperFlag = array_key_exists('super_usuario', $form)
            ? (((int) $form['super_usuario'] === 1) ? 1 : 0)
            : $oldSuperFlag;

        $this->data['form'] = $form;
        $this->data['form']['senha_confirmada'] = '1';
        $result = $userUpdate->updateUser($this->data['form']);

        // Forçar logout se admin inativar ou bloquear o usuário
        if (
            (isset($this->data['form']['status']) && $this->data['form']['status'] === 'Inativo') ||
            (isset($this->data['form']['bloqueado']) && $this->data['form']['bloqueado'] === 'Sim')
        ) {
            $securityService = new \App\adms\Controllers\Services\SecurityService();
            $securityService->forcarLogoutUsuario($this->data['form']['id']);
        }

        // Acessa o IF se o repository retornou TRUE
        if($result){
            try {
                $educationService->saveRows(
                    $targetUserId,
                    $educationRows,
                    $educationFiles,
                    (int) ($_SESSION['user_id'] ?? 0) ?: null
                );
            } catch (\Throwable $e) {
                GenerateLog::generateLog('error', 'Falha ao guardar formações do usuário.', [
                    'user_id' => $targetUserId,
                    'error' => $e->getMessage(),
                ]);
                $_SESSION['error'] = 'Os dados do usuário foram atualizados, mas não foi possível guardar as formações: '
                    . $e->getMessage();
                $activeTab = UserFormHelper::normalizeUserFormActiveTab(
                    $_POST['user_form_active_tab'] ?? 'formacoes'
                );
                header("Location: {$_ENV['URL_ADM']}update-user/{$targetUserId}?tab={$activeTab}#tab-{$activeTab}");
                return;
            }

            $superLevelsSyncFailed = false;
            if ($oldSuperFlag !== $newSuperFlag) {
                try {
                    (new SuperUsuarioAccessLevelsSyncService())->sync($targetUserId, $oldSuperFlag, $newSuperFlag);
                } catch (\Throwable $e) {
                    $superLevelsSyncFailed = true;
                }
            }
            if ($targetUserId > 0 && $targetUserId === (int) ($_SESSION['user_id'] ?? 0)) {
                (new SecurityService())->refreshSessionFromDatabase($targetUserId);
            }
            $matrixService = new \App\adms\Controllers\trainings\TrainingMatrixService();
            
            // Verificar mudanças de status do usuário
            $statusNovo = $form['status'];
            
            if ($statusAnterior === 'Ativo' && $statusNovo === 'Inativo') {
                // Usuário foi inativado - remover vínculos ativos
                $trainingUsersRepo = new \App\adms\Models\Repository\TrainingUsersRepository();
                $trainingUsersRepo->removeActiveLinksByUser($form['id']);
                
                // Cancelar avaliações pendentes/em andamento
                $cancelEvaluationController = new \App\adms\Controllers\evaluations\CancelEvaluationAssignment();
                $resultadoCancelamento = $cancelEvaluationController->cancelarAvaliacoesUsuario(
                    $form['id'],
                    $_SESSION['user_id'] ?? 0,
                    'Usuário inativado pelo administrador'
                );
                
                // Transferir subordinados para o nível superior (hierarquia)
                $hierarchyService = new \App\adms\Models\Services\HierarchyManagementService();
                $subordinatesCheck = $hierarchyService->checkSubordinates($form['id']);
                
                if ($subordinatesCheck['has_subordinates']) {
                    // Promover subordinados para o supervisor do usuário inativado
                    $promotionResult = $hierarchyService->promoteSubordinates($form['id']);
                    
                    \App\adms\Helpers\GenerateLog::generateLog(
                        "info", 
                        "Subordinados promovidos automaticamente ao inativar usuário", 
                        [
                            'user_id' => $form['id'],
                            'user_name' => $userAntigo['name'] ?? '',
                            'subordinados_promovidos' => $promotionResult['promoted_count'] ?? 0,
                            'novo_supervisor_id' => $promotionResult['new_supervisor_id'] ?? null,
                            'admin_user_id' => $_SESSION['user_id'] ?? 0
                        ]
                    );
                    
                    // Adicionar mensagem informativa na sessão
                    if ($promotionResult['success'] && $promotionResult['promoted_count'] > 0) {
                        $_SESSION['hierarchy_change_info'] = [
                            'message' => "Atenção: {$promotionResult['promoted_count']} subordinado(s) foram automaticamente transferidos para o nível superior.",
                            'details' => $subordinatesCheck['subordinates']
                        ];
                    }
                }
                
                // Limpar histórico de senhas ao inativar o usuário
                try {
                    $conn = $userUpdate->getConnection();
                    $sqlHist = 'DELETE FROM adms_password_history WHERE user_id = :user_id';
                    $stmtHist = $conn->prepare($sqlHist);
                    $stmtHist->bindValue(':user_id', $form['id'], \PDO::PARAM_INT);
                    $stmtHist->execute();
                } catch (\Throwable $e) {
                    \App\adms\Helpers\GenerateLog::generateLog(
                        "error",
                        "Falha ao limpar histórico de senhas ao inativar usuário",
                        [
                            'user_id' => $form['id'],
                            'error' => $e->getMessage(),
                        ]
                    );
                }

                // Log da ação
                \App\adms\Helpers\GenerateLog::generateLog(
                    "info", 
                    "Usuário inativado - vínculos e avaliações removidos", 
                    [
                        'user_id' => $form['id'],
                        'user_name' => $userAntigo['name'] ?? '',
                        'admin_user_id' => $_SESSION['user_id'] ?? 0,
                        'avaliacoes_canceladas' => $resultadoCancelamento['total_canceladas'] ?? 0,
                        'avaliacoes_encontradas' => $resultadoCancelamento['total_encontradas'] ?? 0
                    ]
                );
            } elseif ($statusAnterior === 'Inativo' && $statusNovo === 'Ativo') {
                // Usuário foi reativado - recriar vínculos necessários
                $results = $matrixService->recreateLinksForReactivatedUser($form['id']);
                
                // Log da ação
                \App\adms\Helpers\GenerateLog::generateLog(
                    "info", 
                    "Usuário reativado - vínculos recriados", 
                    [
                        'user_id' => $form['id'],
                        'user_name' => $userAntigo['name'] ?? '',
                        'admin_user_id' => $_SESSION['user_id'] ?? 0,
                        'trainings_added' => $results['trainings_added'],
                        'trainings_skipped' => $results['trainings_skipped'],
                        'reciclagem_added' => $results['reciclagem_added']
                    ]
                );
            } else {
                // Verificar se o cargo foi alterado
                $cargoNovo = $form['user_position_id'] ?? null;
                
                if ($cargoAnterior !== $cargoNovo) {
                    // Cargo foi alterado - verificar e corrigir vínculos
                    $results = $matrixService->checkAndFixUserLinks($form['id']);
                    
                    // Log da ação
                    \App\adms\Helpers\GenerateLog::generateLog(
                        "info", 
                        "Cargo do usuário alterado - vínculos corrigidos", 
                        [
                            'user_id' => $form['id'],
                            'user_name' => $userAntigo['name'] ?? '',
                            'cargo_anterior' => $cargoAnterior,
                            'cargo_novo' => $cargoNovo,
                            'admin_user_id' => $_SESSION['user_id'] ?? 0,
                            'converted_to_cargo' => $results['converted_to_cargo'],
                            'kept_individual' => $results['kept_individual'],
                            'no_changes' => $results['no_changes']
                        ]
                    );
                } else {
                    // Atualização normal - atualizar matriz
                    $matrixService->updateMatrixForUser($form['id']);
                }
            }

            try {
                $lntService = new \App\adms\Models\Services\TrainingLntEventService();
                $actorId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                $dataDesligNova = $form['data_desligamento'] ?? null;
                $cargoNovo = $form['user_position_id'] ?? null;
                $desligou = ($statusAnterior === 'Ativo' && $statusNovo === 'Inativo')
                    || (!empty($dataDesligNova) && empty($dataDesligAnterior));

                if ($desligou) {
                    $lntService->registerColaboradorDesligado((int)$form['id'], $actorId, $userAntigo);
                } elseif ((string)$cargoAnterior !== (string)$cargoNovo) {
                    $lntService->registerAlteracaoCargo(
                        (int)$form['id'],
                        $cargoAnterior !== null && $cargoAnterior !== '' ? (int)$cargoAnterior : null,
                        $cargoNovo !== null && $cargoNovo !== '' ? (int)$cargoNovo : null,
                        $actorId
                    );
                }
            } catch (\Throwable $e) {
                \App\adms\Helpers\GenerateLog::generateLog('error', 'Falha ao registrar evento LNT na edição de usuário.', [
                    'user_id' => $form['id'],
                    'error' => $e->getMessage(),
                ]);
            }
            
            // Criar a mensagem de sucesso
            $_SESSION['success'] = $superLevelsSyncFailed
                ? 'Usuário atualizado, porém falhou a sincronização dos níveis de acesso (super usuário). Salve o cadastro novamente ou contacte o suporte.'
                : 'Usuário editado com suscesso!';

            // Permanecer na edição, na mesma aba que estava sendo visualizada
            $activeTab = UserFormHelper::normalizeUserFormActiveTab(
                $_POST['user_form_active_tab'] ?? ($form['user_form_active_tab'] ?? 'usuario')
            );
            header("Location: {$_ENV['URL_ADM']}update-user/{$form['id']}?tab={$activeTab}#tab-{$activeTab}");
            return;
        }else {
            // Criar a mensagem de erro
            $this->data['errors'][] = "Usuário não editado!";

            // Chamar método carregar a view
            $this->viewUser();
        }

    }
}
