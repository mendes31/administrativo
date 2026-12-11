<?php
namespace App\adms\Controllers\trainings;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Models\Repository\UsersRepository;
use App\adms\Models\Repository\TrainingUsersRepository;
use App\adms\Views\Services\LoadViewService;
use App\adms\Helpers\ScreenResolutionHelper;

class LinkTrainingUsers
{
    private array|string|null $data = null;

    public function index(int|string $id)
    {
        // Obter configurações responsivas
        $resolution = ScreenResolutionHelper::getScreenResolution();
        $responsiveClasses = ScreenResolutionHelper::getResponsiveClasses($resolution['category']);
        $paginationSettings = ScreenResolutionHelper::getPaginationSettings($resolution['category']);
        
        if (!is_numeric($id)) {
            // Se não for numérico, redireciona para a listagem
            header('Location: ' . $_ENV['URL_ADM'] . 'list-trainings');
            exit;
        }
        $id = (int)$id;
        $usersRepo = new UsersRepository();
        $this->data['training_id'] = $id;

        // Buscar informações do treinamento
        $trainingsRepo = new \App\adms\Models\Repository\TrainingsRepository();
        $training = $trainingsRepo->getTraining($id);
        if (!$training) {
            $_SESSION['error'] = 'Treinamento não encontrado.';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-trainings');
            exit;
        }
        if (isset($training['is_current_version']) && (int)$training['is_current_version'] !== 1) {
            $_SESSION['error'] = 'Somente a versão atual pode gerenciar vínculos de colaboradores.';
            header('Location: ' . $_ENV['URL_ADM'] . 'view-training/' . $id);
            exit;
        }
        $this->data['training_info'] = [
            'nome' => $training['nome'] ?? '',
            'codigo' => $training['codigo'] ?? '',
            'versao' => $training['versao'] ?? '',
            'tipo' => $training['tipo'] ?? '',
        ];

        // Buscar cargos obrigatórios para o treinamento
        $positionsRepo = new \App\adms\Models\Repository\TrainingPositionsRepository();
        $cargosObrigatorios = $positionsRepo->getPositionIdsByTraining($id);

        // Buscar usuários já vinculados (direto ou por cargo obrigatório)
        $trainingUsersRepo = new TrainingUsersRepository();
        // Auto-correção: ao abrir a tela de vínculo de um treinamento,
        // materializa vínculos obrigatórios por cargo na adms_training_users.
        $syncOk = $trainingUsersRepo->syncMandatoryCargoLinksForAllActiveUsers($id, 0);
        if (!$syncOk) {
            \App\adms\Helpers\GenerateLog::generateLog(
                "error",
                "Falha ao sincronizar vínculos obrigatórios por cargo na abertura da tela de vínculo.",
                ['training_id' => $id]
            );
        }
        $this->data['vinculados'] = $trainingUsersRepo->getAllVinculadosPorTreinamento($id);
        $vinculadosIds = array_column($this->data['vinculados'], 'id');

        // Buscar todos os usuários (apenas ativos)
        $todos = $usersRepo->getAllUsersSelect();
        // Filtrar: só mostrar no select quem NÃO está em cargos obrigatórios E NÃO está vinculado direto E está ATIVO
        // Precisamos buscar o status do usuário para filtrar
        $todosComStatus = [];
        foreach ($todos as $user) {
            $userFull = $usersRepo->getUser($user['id']);
            if ($userFull && $userFull['status'] === 'Ativo') {
                $todosComStatus[] = array_merge($user, ['user_position_id' => $userFull['user_position_id'] ?? null]);
            }
        }
        $this->data['users'] = array_filter($todosComStatus, function($u) use ($vinculadosIds, $cargosObrigatorios) {
            return !in_array($u['id'], $vinculadosIds) && !in_array($u['user_position_id'] ?? null, $cargosObrigatorios);
        });

        $pageElements = [
            'title_head' => 'Vincular Colaboradores ao Treinamento',
            'menu' => 'list-trainings',
            'buttonPermission' => ['LinkTrainingUsers'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements($pageElements));
        
        // Adicionar configurações responsivas
        $this->data['responsiveClasses'] = $responsiveClasses;
        $this->data['paginationSettings'] = $paginationSettings;

        $loadView = new LoadViewService("adms/Views/trainings/linkTrainingUsers", $this->data);
        $loadView->loadView();
    }

    // Nova página para exibir confirmação de vínculo (GET)
    public function storePage()
    {
        // Apenas exibe uma página de confirmação ou redireciona
        header('Location: ' . $_ENV['URL_ADM'] . 'list-trainings');
        exit;
    }

    // Processa o POST de vínculo
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . $_ENV['URL_ADM'] . 'list-trainings');
            exit;
        }
        $trainingId = isset($_POST['training_id']) ? (int)$_POST['training_id'] : null;
        $userIds = $_POST['user_ids'] ?? [];
        if ($trainingId && !empty($userIds)) {
            $repo = new TrainingUsersRepository();
            try {
                $repo->vincularUsuariosTreinamento($trainingId, $userIds);
            } catch (\Throwable $e) {
                $_SESSION['msg'] = '<div class="alert alert-danger">Não foi possível vincular. O que não entrou na trilha não foi gravado.</div>';
                header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? ($_ENV['URL_ADM'] . 'list-trainings')));
                exit;
            }
            $_SESSION['msg'] = '<div class="alert alert-success">Colaboradores vinculados com sucesso!</div>';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-trainings');
            exit;
        } else {
            $_SESSION['msg'] = '<div class="alert alert-danger">Selecione pelo menos um colaborador.</div>';
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit;
        }
    }
} 