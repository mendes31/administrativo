<?php

declare(strict_types=1);

namespace App\adms\Helpers;

/**
 * Reserva memória para ainda conseguir desenhar uma saída quando o PHP
 * estoura o limite no meio da página (por exemplo, um PDF grande).
 */
final class FatalErrorPage
{
    private static ?string $reserva = null;

    public static function register(): void
    {
        if (self::$reserva !== null) {
            return;
        }
        self::$reserva = str_repeat('R', 524288);
        register_shutdown_function([self::class, 'onShutdown']);
    }

    public static function onShutdown(): void
    {
        self::$reserva = null;
        if (PHP_SAPI === 'cli') {
            return;
        }
        $erro = error_get_last();
        if (!is_array($erro)) {
            return;
        }
        $tipo = (int) ($erro['type'] ?? 0);
        if (!in_array($tipo, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }

        $mensagem = 'A página parou porque a memória do servidor acabou.';
        $texto = (string) ($erro['message'] ?? '');
        if ($texto !== '' && !str_contains($texto, 'Allowed memory size')) {
            $mensagem = 'A página parou por um erro e não conseguiu terminar.';
        }

        echo self::barra($mensagem);
    }

    public static function interromper(string $mensagem): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Não foi possível concluir</title></head><body style="margin:0;font-family:sans-serif">';
        echo self::barra($mensagem);
        echo '</body></html>';
        exit;
    }

    /**
     * Encerra a página de erro do roteador com saída visível.
     * Voltar usa o histórico do navegador. Ir para o início abre o dashboard.
     */
    public static function saida(string $mensagem): void
    {
        echo self::bloco($mensagem);
        exit;
    }

    private static function bloco(string $mensagem): string
    {
        $dashboard = htmlspecialchars(self::urlInicio() . 'dashboard', ENT_QUOTES, 'UTF-8');
        $texto = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');

        return '<div style="font-family:sans-serif;background:#fff;color:#212529;padding:20px 24px;max-width:720px">'
            . '<p style="margin:0 0 16px;font-size:16px;line-height:1.45;color:#212529">' . $texto . '</p>'
            . '<a href="javascript:history.back()" style="display:inline-block;background:#F26222;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;margin:0 8px 8px 0;font-weight:700">Voltar</a>'
            . '<a href="' . $dashboard . '" style="display:inline-block;background:#2E9263;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;margin:0 8px 8px 0;font-weight:700">Ir para o início</a>'
            . '</div>';
    }

    private static function urlInicio(): string
    {
        $inicio = (string) ($_ENV['URL_ADM'] ?? '/');
        if ($inicio !== '' && !str_ends_with($inicio, '/')) {
            $inicio .= '/';
        }

        return $inicio;
    }

    private static function barra(string $mensagem): string
    {
        $dashboard = htmlspecialchars(self::urlInicio() . 'dashboard', ENT_QUOTES, 'UTF-8');
        $texto = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');

        return '<div style="position:fixed;left:0;right:0;bottom:0;z-index:99999;background:#146c43;color:#fff;padding:16px 20px;font-family:sans-serif;box-shadow:0 -2px 8px rgba(0,0,0,.2)">'
            . '<p style="margin:0 0 12px;font-size:16px">' . $texto . '</p>'
            . '<a href="javascript:history.back()" style="display:inline-block;background:#fff;color:#146c43;text-decoration:none;padding:8px 14px;border-radius:4px;margin-right:8px;font-weight:700">Voltar</a>'
            . '<a href="' . $dashboard . '" style="display:inline-block;background:transparent;color:#fff;text-decoration:none;padding:8px 14px;border:1px solid #fff;border-radius:4px">Ir para o início</a>'
            . '</div>';
    }
}
