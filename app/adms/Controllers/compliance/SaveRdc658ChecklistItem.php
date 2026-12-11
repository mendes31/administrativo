<?php

declare(strict_types=1);

namespace App\adms\Controllers\compliance;

use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\Rdc658ChecklistRepository;

class SaveRdc658ChecklistItem
{
    public function index(): void
    {
        Rdc658Access::denyUnlessSuperAdmin();

        $back = $this->backUrl();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Location: ' . $back);
            exit;
        }
        if (!CSRFHelper::validateCSRFToken('form_rdc658_checklist', (string) ($_POST['csrf_token'] ?? ''), false)) {
            $_SESSION['msg'] = 'Token de segurança inválido. Atualize a página e tente novamente.';
            $_SESSION['msg_type'] = 'danger';
            header('Location: ' . $back);
            exit;
        }

        $repo = new Rdc658ChecklistRepository();
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? 'update');

        if ($action === 'create') {
            $sectionMode = (string) ($_POST['section_mode'] ?? 'existing');
            $payload = [
                'code' => (string) ($_POST['code'] ?? ''),
                'title' => (string) ($_POST['title'] ?? ''),
            ];
            if ($sectionMode === 'new') {
                $payload['section_code'] = (string) ($_POST['new_section_code'] ?? '');
                $payload['section_title'] = (string) ($_POST['new_section_title'] ?? '');
            } else {
                $payload['section_id'] = (int) ($_POST['section_id'] ?? 0);
            }
            $result = $repo->create($payload, $userId);
            if (!$result['ok']) {
                $_SESSION['msg'] = (string) ($result['error'] ?? 'Não foi possível incluir o item.');
                $_SESSION['msg_type'] = 'danger';
            } else {
                $_SESSION['msg'] = 'Item incluído no checklist.';
                $_SESSION['msg_type'] = 'success';
                $back .= (str_contains($back, '?') ? '&' : '?') . 'item=' . (int) ($result['id'] ?? 0) . '#item-' . (int) ($result['id'] ?? 0);
            }
            header('Location: ' . $back);
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $status = (string) ($_POST['status'] ?? '');
        $evidence = trim((string) ($_POST['evidence'] ?? ''));
        if ($id <= 0 || $title === '') {
            $_SESSION['msg'] = 'Informe o texto do item.';
            $_SESSION['msg_type'] = 'danger';
            header('Location: ' . $back);
            exit;
        }
        if (!in_array($status, Rdc658ChecklistRepository::STATUSES, true)) {
            $_SESSION['msg'] = 'Situação inválida.';
            $_SESSION['msg_type'] = 'danger';
            header('Location: ' . $back);
            exit;
        }

        $saved = $repo->update($id, [
            'title' => $title,
            'status' => $status,
            'evidence' => $evidence === '' ? null : $evidence,
        ], $userId);

        if ($saved) {
            $_SESSION['msg'] = 'Item atualizado.';
            $_SESSION['msg_type'] = 'success';
            $back .= (str_contains($back, '?') ? '&' : '?') . 'item=' . $id . '#item-' . $id;
        } else {
            $_SESSION['msg'] = 'Não foi possível atualizar o item.';
            $_SESSION['msg_type'] = 'danger';
        }
        header('Location: ' . $back);
        exit;
    }

    private function backUrl(): string
    {
        $base = ($_ENV['URL_ADM'] ?? '/') . 'rdc658-checklist';
        $params = [];
        $section = trim((string) ($_POST['filter_secao'] ?? $_GET['secao'] ?? ''));
        $status = trim((string) ($_POST['filter_status'] ?? $_GET['status'] ?? ''));
        if ($section !== '') {
            $params['secao'] = $section;
        }
        if ($status !== '') {
            $params['status'] = $status;
        }

        return $params === [] ? $base : $base . '?' . http_build_query($params);
    }
}
