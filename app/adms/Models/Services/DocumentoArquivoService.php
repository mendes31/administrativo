<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

final class DocumentoArquivoService
{
    private const MAXIMO = 20 * 1024 * 1024;

    /** @var array<string, list<string>> */
    private const TIPOS = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    ];

    public static function validar(array $arquivo): ?string
    {
        $erro = (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($erro === UPLOAD_ERR_NO_FILE || ($arquivo['name'] ?? '') === '') {
            return null;
        }
        if ($erro !== UPLOAD_ERR_OK) {
            return 'Não foi possível receber o arquivo.';
        }
        if ((int) ($arquivo['size'] ?? 0) > self::MAXIMO) {
            return 'O arquivo passa de 20 MB.';
        }
        $extensao = strtolower(pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION));
        if (!isset(self::TIPOS[$extensao])) {
            return 'Envie PDF, Word ou Excel.';
        }
        $mime = '';
        if (function_exists('finfo_open') && is_file((string) ($arquivo['tmp_name'] ?? ''))) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $lido = $finfo ? finfo_file($finfo, (string) $arquivo['tmp_name']) : false;
            if ($finfo) {
                finfo_close($finfo);
            }
            $mime = is_string($lido) ? $lido : '';
        }
        if ($mime !== '' && !in_array($mime, self::TIPOS[$extensao], true)) {
            return 'O conteúdo do arquivo não corresponde à extensão.';
        }

        return null;
    }

    public static function guardar(int $documentoId, array $arquivo): array
    {
        $erro = self::validar($arquivo);
        if ($erro !== null) {
            throw new \RuntimeException($erro);
        }
        $extensao = strtolower(pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION));
        $pasta = self::pasta($documentoId);
        if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
            throw new \RuntimeException('Não foi possível guardar o arquivo.');
        }
        $disco = bin2hex(random_bytes(16)) . '.' . $extensao;
        $destino = $pasta . DIRECTORY_SEPARATOR . $disco;
        if (!move_uploaded_file((string) $arquivo['tmp_name'], $destino)) {
            throw new \RuntimeException('Não foi possível guardar o arquivo.');
        }
        $nome = basename(str_replace(['\\', '/'], '', (string) $arquivo['name']));

        return [
            'arquivo_nome' => $nome !== '' ? $nome : $disco,
            'arquivo_extensao' => $extensao,
            'arquivo_tamanho' => (int) ($arquivo['size'] ?? 0),
            'arquivo_caminho' => 'documentos/' . $documentoId . '/' . $disco,
        ];
    }

    public static function hashArquivo(string $relativo): string
    {
        $caminho = self::caminhoAbsoluto($relativo);
        if ($caminho === null) {
            throw new \RuntimeException('Arquivo da revisão não encontrado para calcular o hash.');
        }
        $hash = hash_file('sha256', $caminho);
        if (!is_string($hash) || strlen($hash) !== 64) {
            throw new \RuntimeException('Não foi possível calcular o hash do arquivo.');
        }

        return $hash;
    }

    public static function caminhoAbsoluto(string $relativo): ?string
    {
        $relativo = str_replace('\\', '/', trim($relativo));
        if ($relativo === '' || str_contains($relativo, '..') || !str_starts_with($relativo, 'documentos/')) {
            return null;
        }
        $raiz = (defined('APP_ROOT') && APP_ROOT !== '') ? APP_ROOT : dirname(__DIR__, 4);
        $caminho = $raiz . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private'
            . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativo);

        return is_file($caminho) ? $caminho : null;
    }

    public static function tamanhoLegivel(mixed $bytes): string
    {
        $valor = (int) $bytes;
        if ($valor <= 0) {
            return '—';
        }
        if ($valor < 1024) {
            return $valor . ' B';
        }
        if ($valor < 1048576) {
            return number_format($valor / 1024, 1, ',', '.') . ' KB';
        }

        return number_format($valor / 1048576, 1, ',', '.') . ' MB';
    }

    private static function pasta(int $documentoId): string
    {
        $raiz = (defined('APP_ROOT') && APP_ROOT !== '') ? APP_ROOT : dirname(__DIR__, 4);

        return $raiz . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private'
            . DIRECTORY_SEPARATOR . 'documentos' . DIRECTORY_SEPARATOR . $documentoId;
    }
}
