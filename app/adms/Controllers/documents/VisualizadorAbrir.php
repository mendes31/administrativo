<?php

declare(strict_types=1);

namespace App\adms\Controllers\documents;

use App\adms\Helpers\UserAccessHelper;
use App\adms\Models\Repository\DocumentsRepository;
use App\adms\Models\Repository\VisualizadorRepository;

class VisualizadorAbrir
{
    public function index(int|string|null $id = null): void
    {
        $documentoId = (int) $id;
        if ($documentoId <= 0 || (int) ($_SESSION['user_id'] ?? 0) <= 0) {
            $_SESSION['error'] = 'Abra o visualizador a partir de um documento, com um usuário logado.';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-documents');
            return;
        }

        $documento = (new DocumentsRepository())->getDocument($documentoId);
        if (!is_array($documento)) {
            $_SESSION['error'] = 'Documento não encontrado.';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-documents');
            return;
        }
        if (($documento['classificacao'] ?? '') !== 'controlado') {
            $_SESSION['error'] = 'Este documento não é controlado. Ele permanece no navegador e não abre no visualizador.';
            header('Location: ' . $_ENV['URL_ADM'] . 'view-document/' . $documentoId);
            return;
        }
        if (!DocumentsRepository::podeAbrirControlado($documento)) {
            $_SESSION['error'] = 'Só a revisão vigente abre no visualizador.';
            header('Location: ' . $_ENV['URL_ADM'] . 'view-document/' . $documentoId);
            return;
        }

        $nome = trim((string) ($_SESSION['user_name'] ?? ''));
        $codigo = (new VisualizadorRepository())->criarCodigo([
            'usuario_id' => (int) $_SESSION['user_id'],
            'usuario_nome' => $nome !== '' ? $nome : 'Usuário',
            'tabela' => 'adms_documents',
            'objeto_id' => $documentoId,
            'pode_imprimir' => true,
            'pode_copia_controlada' => UserAccessHelper::isSuperAdminLevel(),
        ]);

        $url = 'tiaraju://view/?codigo=' . rawurlencode($codigo);
        $voltar = $_ENV['URL_ADM'] . 'view-document/' . $documentoId;
        $querJson = (($_GET['formato'] ?? '') === 'json')
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($querJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['url' => $url, 'voltar' => $voltar], JSON_UNESCAPED_UNICODE);
            return;
        }

        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Abrir visualizador</title></head>'
            . '<body style="font-family:Arial,sans-serif;padding:24px">'
            . '<p>O visualizador foi solicitado. Esta página volta ao documento.</p>'
            . '<script>'
            . 'var enlace=document.createElement("a");enlace.href=' . json_encode($url) . ';document.body.appendChild(enlace);enlace.click();'
            . 'setTimeout(function(){window.location.replace(' . json_encode($voltar) . ');},700);'
            . '</script></body></html>';
    }
}
