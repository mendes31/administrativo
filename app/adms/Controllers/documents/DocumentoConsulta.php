<?php

declare(strict_types=1);

namespace App\adms\Controllers\documents;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Models\Repository\DocumentsRepository;
use App\adms\Models\Repository\VisualizadorRepository;
use App\adms\Models\Services\DocumentoRenderService;
use App\adms\Models\Services\VisualizadorFolha;
use App\adms\Views\Services\LoadViewService;

/**
 * Leitura do documento controlado no navegador.
 * Não entrega o arquivo e não numera via. A via controlada continua no programa Windows.
 */
class DocumentoConsulta
{
    private array|string|null $data = null;

    public function index(int|string|null $parametro = null): void
    {
        $texto = trim((string) $parametro);
        if (preg_match('#^pagina/(\d+)/(\d+)$#', $texto, $partes)) {
            $this->pagina((int) $partes[1], (int) $partes[2]);
            return;
        }

        $this->tela((int) $texto);
    }

    private function tela(int $documentoId): void
    {
        $documento = $this->documentoControlado($documentoId);
        if ($documento === null) {
            return;
        }

        $nome = trim((string) ($_SESSION['user_name'] ?? ''));
        $registro = (new VisualizadorRepository())->registrarConsulta(
            (int) $_SESSION['user_id'],
            $nome !== '' ? $nome : 'Usuário',
            $documentoId
        );
        $total = DocumentoRenderService::total($documento);

        $this->data['document'] = $documento;
        $this->data['registro'] = $registro;
        $this->data['paginas'] = $total > 0 ? $total : (!empty($documento['arquivo_caminho']) ? 1 : 0);
        $this->data['title_head'] = 'Consulta do documento';
        $this->data['menu'] = 'list-documents';
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements([
            'title_head' => 'Consulta do documento',
            'menu' => 'list-documents',
            'buttonPermission' => ['ListDocuments'],
        ]));
        $loadView = new LoadViewService('adms/Views/documents/consulta', $this->data);
        $loadView->loadView();
    }

    private function pagina(int $documentoId, int $numero): void
    {
        @set_time_limit(180);
        $documento = $this->documentoControlado($documentoId);
        if ($documento === null) {
            return;
        }
        $registro = (int) ($_GET['registro'] ?? 0);
        $evento = (new VisualizadorRepository())->consultaDoUsuario((int) $_SESSION['user_id'], $documentoId, $registro);
        if ($evento === null || $numero < 1) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Consulta não encontrada.';
            return;
        }

        $codigo = trim((string) ($documento['cod_doc'] ?? ''));
        $rotulo = $codigo !== '' ? $codigo : 'documento ' . $documentoId;
        $quando = date('d/m/Y H:i:s', strtotime((string) $evento['created_at']));
        $nome = trim((string) ($_SESSION['user_name'] ?? ''));
        $linhas = [
            'CÓPIA NÃO CONTROLADA — apenas para consulta — ' . $rotulo,
            'Cópia deste documento: não numerada',
            'Registro interno: ' . (int) $evento['id'],
            'Consultado por: ' . ($nome !== '' ? $nome : 'Usuário') . ' (usuário ' . (int) $_SESSION['user_id'] . ')',
            'Data e hora: ' . $quando,
            'IP: ' . (string) ($evento['ip'] ?? '') . '  Origem: navegador',
            'Versão do sistema: ' . (string) ($_ENV['APP_VERSION'] ?? '1.0'),
        ];
        $total = DocumentoRenderService::total($documento);
        $paginacao = $total > 0 ? 'Página ' . $numero . ' de ' . $total : 'Página ' . $numero;

        header('Content-Type: image/png');
        header('Cache-Control: no-store');
        header('Content-Disposition: inline; filename="consulta.png"');
        try {
            $png = DocumentoRenderService::png($documento, $numero);
            if ($png !== null) {
                echo VisualizadorFolha::compor($png, $linhas, $paginacao, 'Cópia não controlada');
                return;
            }
        } catch (\Throwable $e) {
            // Sem o arquivo preparado, a ficha ainda identifica a consulta.
        }
        echo VisualizadorFolha::png(
            $documento,
            $nome !== '' ? $nome : 'Usuário',
            $linhas[0],
            $linhas,
            $paginacao,
            'Cópia não controlada'
        );
    }

    private function documentoControlado(int $documentoId): ?array
    {
        if ($documentoId <= 0 || (int) ($_SESSION['user_id'] ?? 0) <= 0) {
            $_SESSION['error'] = 'Abra a consulta a partir de um documento, com um usuário logado.';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-documents');
            return null;
        }
        $documento = (new DocumentsRepository())->getDocument($documentoId);
        if (!is_array($documento)) {
            $_SESSION['error'] = 'Documento não encontrado.';
            header('Location: ' . $_ENV['URL_ADM'] . 'list-documents');
            return null;
        }
        if (($documento['classificacao'] ?? '') !== 'controlado') {
            $_SESSION['error'] = 'Este documento não é controlado. A consulta desta tela é só para documento controlado.';
            header('Location: ' . $_ENV['URL_ADM'] . 'view-document/' . $documentoId);
            return null;
        }
        if (!DocumentsRepository::podeAbrirControlado($documento)) {
            $_SESSION['error'] = 'Só a revisão vigente abre para consulta.';
            header('Location: ' . $_ENV['URL_ADM'] . 'view-document/' . $documentoId);
            return null;
        }

        return $documento;
    }
}
