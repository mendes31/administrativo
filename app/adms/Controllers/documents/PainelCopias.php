<?php

declare(strict_types=1);

namespace App\adms\Controllers\documents;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\DocumentoCopiaRepository;
use App\adms\Models\Services\SensitiveActionService;
use App\adms\Views\Services\LoadViewService;

class PainelCopias
{
    private array|string|null $data = null;

    public function index(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $this->situacao();
            return;
        }

        $repo = new DocumentoCopiaRepository();
        $this->data['indicadores'] = $repo->indicadores();
        $this->data['em_uso'] = $repo->listar('em_uso');
        $this->data['recolher'] = $repo->listar('recolher');
        $this->data['sem_recebimento'] = $repo->listar('sem_recebimento');
        $this->data['extraviadas'] = $repo->listar('extraviadas');
        $this->data['formularios_anteriores'] = $repo->listar('formularios_anteriores');
        $this->data['formularios_mes'] = $repo->formulariosDoMes();
        $this->data['recentes'] = $repo->listarRecentes();
        $this->data['title_head'] = 'Cópias controladas';
        $this->data['menu'] = 'painel-copias';
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements([
            'title_head' => 'Cópias controladas',
            'menu' => 'painel-copias',
            'buttonPermission' => ['ListDocuments'],
        ]));
        $loadView = new LoadViewService('adms/Views/documents/painel_copias', $this->data);
        $loadView->loadView();
    }

    private function situacao(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!CSRFHelper::validateCSRFToken('form_copias', $token)) {
            $_SESSION['error'] = 'Não foi possível confirmar a alteração. Abra o painel de novo.';
            header('Location: ' . $_ENV['URL_ADM'] . 'painel-copias');
            return;
        }
        $id = (int) ($_POST['copia_id'] ?? 0);
        $situacao = trim((string) ($_POST['situacao'] ?? ''));
        $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
        $assinatura = null;
        if (in_array($situacao, ['recebida', 'recolhida'], true)) {
            $confirmacao = SensitiveActionService::validarConfirmacao((string) ($_POST['senha'] ?? ''), null, false);
            if (empty($confirmacao['success'])) {
                $_SESSION['error'] = (string) ($confirmacao['message'] ?? 'Senha incorreta.');
                header('Location: ' . $_ENV['URL_ADM'] . 'painel-copias');
                return;
            }
            $nome = trim((string) ($_SESSION['user_name'] ?? ''));
            $assinatura = 'usuário ' . $usuarioId . ' (' . ($nome !== '' ? $nome : 'Usuário') . '); senha confirmada nesta ação';
        }
        $ok = $usuarioId > 0 && (new DocumentoCopiaRepository())->alterarSituacao($id, $situacao, $usuarioId, $assinatura);
        $_SESSION[$ok ? 'success' : 'error'] = $ok
            ? 'Situação da via atualizada.'
            : 'Essa via não aceita essa situação.';
        header('Location: ' . $_ENV['URL_ADM'] . 'painel-copias');
    }
}
