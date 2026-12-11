<?php

namespace App\adms\Controllers\policies;

use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\PoliciesRepository;
use App\adms\Models\Services\SensitiveActionService;

class DeletePolicy
{
    public function index(string $id = ''): void
    {
        $form = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];
        $policyId = (int) ($form['id'] ?? 0);
        $motivoCodigo = trim((string) ($form['motivo_codigo'] ?? ''));
        $motivoTexto = trim((string) ($form['motivo_texto'] ?? ''));
        $password = (string) ($form['password'] ?? '');

        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST'
            || $policyId <= 0
            || !isset($form['csrf_token'])
            || !CSRFHelper::validateCSRFToken('form_delete_policy', (string) $form['csrf_token'])
        ) {
            $_SESSION['msg'] = '<div class="alert alert-danger">Não foi possível excluir a política. Use o botão da tela e informe o motivo.</div>';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-policies');
            return;
        }

        $assinatura = SensitiveActionService::validarAssinatura($motivoCodigo, $motivoTexto, $password);
        if (!$assinatura['success']) {
            $_SESSION['msg'] = '<div class="alert alert-danger">' . htmlspecialchars($assinatura['message']) . '</div>';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-policies');
            return;
        }

        $repo = new PoliciesRepository();

        try {
            $ok = $repo->deletePolicy($policyId, $motivoCodigo, $motivoTexto, true);
            $_SESSION['msg'] = $ok
                ? '<div class="alert alert-success">Política excluída com sucesso.</div>'
                : '<div class="alert alert-danger">Erro ao excluir política.</div>';
        } catch (\Throwable $e) {
            $_SESSION['msg'] = '<div class="alert alert-danger">Erro ao excluir política: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }

        header('Location: ' . $_ENV['URL_ADM'] . 'list-policies');
    }
}
