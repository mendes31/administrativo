<?php

declare(strict_types=1);

namespace App\adms\Controllers\documents;

use App\adms\Controllers\Services\RequestHelper;
use App\adms\Models\Repository\DocumentsRepository;
use App\adms\Models\Repository\VisualizadorRepository;
use App\adms\Models\Services\DocumentoRenderService;
use App\adms\Models\Services\VisualizadorFolha;

/**
 * Rotas do programa Windows. Não usam a sessão do navegador.
 * O código de um uso e o token é que identificam o usuário.
 */
class Visualizador
{
    public function index(string|int|null $parametro = null): void
    {
        $texto = trim((string) $parametro);
        if (preg_match('#^pagina/(\d+)$#', $texto, $partes)) {
            $this->pagina((int) $partes[1]);
            return;
        }
        if (preg_match('#^folha/(\d+)$#', $texto, $partes)) {
            $this->folha((int) $partes[1]);
            return;
        }
        $this->json(404, ['success' => false, 'message' => 'Rota do visualizador não encontrada.']);
    }

    public function sessao(): void
    {
        $corpo = $this->corpo();
        $codigo = trim((string) ($corpo['codigo'] ?? ''));
        if ($codigo === '') {
            $this->json(400, ['success' => false, 'message' => 'Código não informado.']);
            return;
        }

        $repo = new VisualizadorRepository();
        $sessao = $repo->trocarCodigo($codigo);
        if ($sessao === null) {
            $this->json(401, ['success' => false, 'message' => 'Código inválido ou vencido. Abra o documento de novo pelo Tiaraju.']);
            return;
        }

        $documento = (new DocumentsRepository())->getDocument((int) $sessao['objeto_id']);
        if (!is_array($documento) || ($documento['classificacao'] ?? '') !== 'controlado') {
            $this->json(403, ['success' => false, 'message' => 'Este documento não está classificado como controlado.']);
            return;
        }
        $titulo = is_array($documento)
            ? trim((string) ($documento['cod_doc'] ?? '') . ' ' . (string) ($documento['name_doc'] ?? ''))
            : 'Documento';
        $paginas = max(1, DocumentoRenderService::total($documento));

        $this->json(200, [
            'token' => $sessao['token'],
            'titulo' => $titulo !== '' ? $titulo : 'Documento',
            'usuario' => $sessao['usuario'],
            'paginas' => $paginas,
            'pode_imprimir' => $sessao['pode_imprimir'],
            'pode_copia_controlada' => $sessao['pode_copia_controlada'],
        ]);
    }

    public function pagina(int $numero = 1): void
    {
        $sessao = $this->sessaoAtual();
        if ($sessao === null) {
            $this->json(401, ['success' => false, 'message' => 'Sessão do visualizador vencida.']);
            return;
        }
        if ($numero < 1 || (string) $sessao['tabela'] !== 'adms_documents') {
            $this->json(404, ['success' => false, 'message' => 'Página não encontrada.']);
            return;
        }

        $documento = (new DocumentsRepository())->getDocument((int) $sessao['objeto_id']);
        if (!is_array($documento) || ($documento['classificacao'] ?? '') !== 'controlado') {
            $this->json(404, ['success' => false, 'message' => 'Documento controlado não encontrado.']);
            return;
        }

        $registro = (int) ($_GET['registro'] ?? 0);
        $linhas = $registro > 0
            ? $this->linhasImpressao($sessao, $registro, $documento)
            : ['CÓPIA NÃO CONTROLADA — ' . (string) $sessao['usuario_nome'] . ' — ' . date('d/m/Y H:i:s')];
        if ($linhas === null) {
            $this->json(404, ['success' => false, 'message' => 'Impressão não encontrada.']);
            return;
        }
        $this->emitirPagina($documento, $numero, (string) $sessao['usuario_nome'], $linhas);
    }

    public function impressao(): void
    {
        $sessao = $this->sessaoAtual();
        if ($sessao === null) {
            $this->json(401, ['success' => false, 'message' => 'Sessão do visualizador vencida.']);
            return;
        }

        $tipo = trim((string) ($this->corpo()['tipo'] ?? ''));
        if ($tipo === 'nao_controlada' && empty($sessao['pode_imprimir'])) {
            $this->json(200, ['permitido' => false, 'mensagem' => 'Sem permissão para imprimir.', 'numero_copia' => null, 'marca' => '']);
            return;
        }
        if ($tipo === 'controlada' && empty($sessao['pode_copia_controlada'])) {
            $this->json(200, ['permitido' => false, 'mensagem' => 'Sem permissão para emitir cópia controlada.', 'numero_copia' => null, 'marca' => '']);
            return;
        }
        if (!in_array($tipo, ['nao_controlada', 'controlada'], true)) {
            $this->json(400, ['permitido' => false, 'mensagem' => 'Tipo de impressão inválido.', 'numero_copia' => null, 'marca' => '']);
            return;
        }

        $gravado = (new VisualizadorRepository())->registrarImpressao($sessao, $tipo);
        $numero = $gravado['numero'];
        $documento = (new DocumentsRepository())->getDocument((int) $sessao['objeto_id']);
        $codigo = is_array($documento) ? trim((string) ($documento['cod_doc'] ?? '')) : '';
        $nome = (string) $sessao['usuario_nome'];
        $quando = date('d/m/Y H:i:s');
        $marca = $tipo === 'controlada'
            ? 'CÓPIA CONTROLADA Nº ' . $numero . ($codigo !== '' ? ' — ' . $codigo : '') . ' — ' . $nome . ' — ' . $quando
            : 'CÓPIA NÃO CONTROLADA' . ($codigo !== '' ? ' — ' . $codigo : '') . ' — ' . $nome . ' — ' . $quando;

        $this->json(200, [
            'permitido' => true,
            'mensagem' => '',
            'numero_copia' => $numero === null ? null : (string) $numero,
            'registro' => $gravado['registro'],
            'marca' => $marca,
        ]);
    }

    public function folha(int $registro = 0): void
    {
        $sessao = $this->sessaoAtual();
        if ($sessao === null) {
            $this->json(401, ['success' => false, 'message' => 'Sessão do visualizador vencida.']);
            return;
        }
        $evento = (new VisualizadorRepository())->eventoDaSessao((int) $sessao['id'], $registro);
        if (!is_array($evento) || !in_array((string) $evento['evento'], ['nao_controlada', 'controlada'], true)) {
            $this->json(404, ['success' => false, 'message' => 'Impressão não encontrada.']);
            return;
        }
        $documento = (new DocumentsRepository())->getDocument((int) $sessao['objeto_id']);
        if (!is_array($documento)) {
            $this->json(404, ['success' => false, 'message' => 'Documento não encontrado.']);
            return;
        }

        $linhas = $this->linhasDoEvento($sessao, $evento, $documento);
        $this->emitirPagina($documento, 1, (string) $sessao['usuario_nome'], $linhas);
    }

    private function linhasImpressao(array $sessao, int $registro, array $documento): ?array
    {
        $evento = (new VisualizadorRepository())->eventoDaSessao((int) $sessao['id'], $registro);
        if (!is_array($evento) || !in_array((string) $evento['evento'], ['nao_controlada', 'controlada'], true)) {
            return null;
        }

        return $this->linhasDoEvento($sessao, $evento, $documento);
    }

    private function linhasDoEvento(array $sessao, array $evento, array $documento): array
    {
        $quando = date('d/m/Y H:i:s', strtotime((string) $evento['created_at']));
        $controlada = (string) $evento['evento'] === 'controlada';
        $codigo = trim((string) ($documento['cod_doc'] ?? ''));
        $rotulo = $codigo !== '' ? $codigo : 'documento ' . (int) $sessao['objeto_id'];
        $numero = $evento['numero_copia'] !== null ? (string) $evento['numero_copia'] : '';

        return [
            $controlada ? 'CÓPIA CONTROLADA Nº ' . $numero . ' — ' . $rotulo : 'CÓPIA NÃO CONTROLADA — ' . $rotulo,
            $controlada ? 'Cópia deste documento: ' . $numero : 'Cópia deste documento: não numerada',
            'Registro interno: ' . (int) $evento['id'],
            'Impresso por: ' . (string) $sessao['usuario_nome'] . ' (usuário ' . (int) $sessao['usuario_id'] . ')',
            'Data e hora: ' . $quando,
            'IP: ' . (string) ($evento['ip'] ?? '') . '  Computador: ' . RequestHelper::getClientHostname(),
            'Versão do sistema: ' . (string) ($_ENV['APP_VERSION'] ?? '1.0'),
        ];
    }

    private function emitirPagina(array $documento, int $numero, string $usuario, array $linhas): void
    {
        @set_time_limit(180);
        header('Content-Type: image/png');
        header('Cache-Control: no-store');
        $paginacao = $this->paginacao($documento, $numero);
        $marcaDagua = str_starts_with((string) ($linhas[0] ?? ''), 'CÓPIA CONTROLADA') ? '' : 'Cópia não controlada';
        try {
            $png = DocumentoRenderService::png($documento, $numero);
            if ($png !== null) {
                echo VisualizadorFolha::compor($png, $linhas, $paginacao, $marcaDagua);
                return;
            }
        } catch (\Throwable $e) {
            // Sem o arquivo ou sem o Word, a ficha identifica o registro.
        }
        $marca = $linhas[0] ?? ('CÓPIA NÃO CONTROLADA — ' . $usuario);
        echo VisualizadorFolha::png($documento, $usuario, $marca, $linhas, $paginacao, $marcaDagua);
    }

    private function paginacao(array $documento, int $numero): string
    {
        $total = DocumentoRenderService::total($documento);
        if ($total < 1) {
            try {
                $total = DocumentoRenderService::quantidade($documento);
            } catch (\Throwable $e) {
                $total = 0;
            }
        }

        return $total > 0 ? 'Página ' . $numero . ' de ' . $total : 'Página ' . $numero;
    }

    private function sessaoAtual(): ?array
    {
        $token = self::tokenRecebido();
        if ($token === '') {
            return null;
        }

        return (new VisualizadorRepository())->sessaoPeloToken($token);
    }

    public static function tokenRecebido(): string
    {
        $direto = trim((string) ($_SERVER['HTTP_X_TIARAJU_TOKEN'] ?? ''));
        if ($direto !== '') {
            return $direto;
        }
        $autorizacao = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/Bearer\s+(\S+)/i', $autorizacao, $partes)) {
            return $partes[1];
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $nome => $valor) {
                if (strcasecmp((string) $nome, 'X-Tiaraju-Token') === 0) {
                    return trim((string) $valor);
                }
            }
        }

        return '';
    }

    private function corpo(): array
    {
        $json = json_decode((string) file_get_contents('php://input'), true);

        return is_array($json) ? $json : [];
    }

    private function json(int $status, array $dados): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    }
}
