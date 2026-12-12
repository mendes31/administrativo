<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

final class DocumentoRenderService
{
    public static function quantidade(array $documento): int
    {
        $saida = self::executar($documento, 0);
        if (preg_match('/PAGINAS\s+(\d+)/', $saida, $partes)) {
            $total = (int) $partes[1];
            self::gravarTotal($documento, $total);

            return $total;
        }

        return 0;
    }

    public static function total(array $documento): int
    {
        $fonte = self::arquivo($documento);
        if ($fonte === null) {
            return 0;
        }
        $arquivo = dirname($fonte) . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'contagem.txt';
        if (is_file($arquivo)) {
            $total = (int) trim((string) file_get_contents($arquivo));
            if ($total > 0) {
                return $total;
            }
        }
        $prontas = glob(dirname($fonte) . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'pagina-*.png') ?: [];

        return count($prontas);
    }

    public static function png(array $documento, int $pagina): ?string
    {
        if ($pagina < 1) {
            return null;
        }
        $fonte = self::arquivo($documento);
        if ($fonte !== null) {
            $pronta = dirname($fonte) . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . sprintf('pagina-%04d.png', $pagina);
            if (is_file($pronta) && filesize($pronta) > 0 && filemtime($pronta) >= filemtime($fonte)) {
                return $pronta;
            }
        }
        $saida = self::executar($documento, $pagina);
        if (!preg_match('/ARQUIVO\s+(.+)/', $saida, $partes)) {
            return null;
        }
        $caminho = trim($partes[1]);

        return is_file($caminho) ? $caminho : null;
    }

    private static function gravarTotal(array $documento, int $total): void
    {
        $fonte = self::arquivo($documento);
        if ($fonte === null || $total < 1) {
            return;
        }
        $pasta = dirname($fonte) . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
            return;
        }
        file_put_contents($pasta . DIRECTORY_SEPARATOR . 'contagem.txt', (string) $total);
    }

    private static function executar(array $documento, int $pagina): string
    {
        $fonte = self::arquivo($documento);
        if ($fonte === null) {
            return '';
        }
        $cache = dirname($fonte) . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($cache) && !mkdir($cache, 0775, true) && !is_dir($cache)) {
            throw new \RuntimeException('Não foi possível preparar a página do documento.');
        }
        $raiz = dirname(__DIR__, 4);
        $fila = $raiz . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'documentos';
        if (!is_dir($fila) && !mkdir($fila, 0775, true) && !is_dir($fila)) {
            throw new \RuntimeException('Não foi possível preparar a página do documento.');
        }
        $trava = fopen($cache . DIRECTORY_SEPARATOR . 'conversao.lock', 'c');
        if ($trava === false) {
            throw new \RuntimeException('Não foi possível preparar a página do documento.');
        }
        $pedido = $fila . DIRECTORY_SEPARATOR . 'render-pedido.json';
        $resultado = $fila . DIRECTORY_SEPARATOR . 'render-saida.txt';
        try {
            $limiteTrava = time() + 15;
            while (!flock($trava, LOCK_EX | LOCK_NB)) {
                if (time() >= $limiteTrava) {
                    throw new \RuntimeException('O documento ainda está sendo preparado. Feche o visualizador e abra de novo.');
                }
                usleep(200000);
            }
            file_put_contents($pedido, json_encode([
                'Fonte' => $fonte,
                'Cache' => $cache,
                'Pagina' => $pagina,
            ], JSON_UNESCAPED_UNICODE));
            if (is_file($resultado)) {
                unlink($resultado);
            }
            exec('schtasks /Run /TN TiarajuRenderDocumento', $linhas, $codigo);
            if ($codigo !== 0) {
                throw new \RuntimeException('A conversão pelo Word não está agendada neste computador.');
            }
            $limite = time() + 90;
            while (time() < $limite) {
                if (is_file($resultado)) {
                    $texto = (string) file_get_contents($resultado);
                    if (str_starts_with($texto, 'ERRO')) {
                        throw new \RuntimeException(trim(substr($texto, 4)) ?: 'O Word não conseguiu montar as páginas.');
                    }

                    return $texto;
                }
                usleep(400000);
            }
            throw new \RuntimeException('O Word demorou para montar as páginas.');
        } finally {
            flock($trava, LOCK_UN);
            fclose($trava);
        }
    }

    private static function arquivo(array $documento): ?string
    {
        $relativo = str_replace('\\', '/', trim((string) ($documento['arquivo_caminho'] ?? '')));
        if ($relativo === '' || str_contains($relativo, '..') || !str_starts_with($relativo, 'documentos/')) {
            return null;
        }
        $raiz = (defined('APP_ROOT') && APP_ROOT !== '') ? APP_ROOT : dirname(__DIR__, 4);
        $caminho = $raiz . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private'
            . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativo);

        return is_file($caminho) ? $caminho : null;
    }
}
