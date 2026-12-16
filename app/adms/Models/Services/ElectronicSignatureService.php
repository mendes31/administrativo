<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Controllers\Services\RequestHelper;
use App\adms\Models\Repository\ElectronicSignatureRepository;

/**
 * Assinatura eletrônica do núcleo. A senha confirma quem assina e não é gravada.
 */
final class ElectronicSignatureService
{
    /** @var array<string, string> */
    public const SIGNIFICADOS = [
        'elaborado' => 'Elaborado',
        'revisado' => 'Revisado',
        'aprovado' => 'Aprovado',
        'verificado' => 'Verificado',
        'ciente' => 'Ciente',
        'liberado' => 'Liberado',
        'obsoleto' => 'Tornado obsoleto',
    ];

    private static bool $senhaConfirmada = false;

    /**
     * @return array{ok: bool, mensagem: string, texto: string, hash: string}
     */
    public static function assinar(
        string $senha,
        string $significado,
        string $tabela,
        int $registroId,
        string $conteudo,
        ?string $hashInformado = null
    ): array {
        $significado = strtolower(trim($significado));
        if (!isset(self::SIGNIFICADOS[$significado])) {
            return self::falha('Significado da assinatura não reconhecido.');
        }
        if ($registroId <= 0 || trim($tabela) === '') {
            return self::falha('Registro da assinatura incompleto.');
        }
        if (!self::$senhaConfirmada) {
            $confirmacao = SensitiveActionService::validarConfirmacao($senha, null, false);
            if (empty($confirmacao['success'])) {
                return self::falha((string) ($confirmacao['message'] ?? 'Senha incorreta.'));
            }
            self::$senhaConfirmada = true;
        }

        $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
        $nome = trim((string) ($_SESSION['user_name'] ?? ''));
        if ($nome === '') {
            $nome = 'Usuário';
        }
        $hash = (is_string($hashInformado) && preg_match('/^[a-f0-9]{64}$/', $hashInformado) === 1)
            ? $hashInformado
            : hash('sha256', $conteudo);
        $texto = 'usuário ' . $usuarioId . ' (' . $nome . '); ' . self::SIGNIFICADOS[$significado]
            . '; senha confirmada nesta ação';
        if (mb_strlen($texto) > 255) {
            $texto = mb_substr($texto, 0, 255);
        }

        (new ElectronicSignatureRepository())->inserir([
            'usuario_id' => $usuarioId,
            'usuario_nome' => mb_substr($nome, 0, 150),
            'significado' => $significado,
            'tabela' => mb_substr(trim($tabela), 0, 64),
            'registro_id' => $registroId,
            'conteudo_hash' => $hash,
            'ip' => mb_substr(RequestHelper::getClientIp(), 0, 45),
            'texto' => $texto,
        ]);

        return [
            'ok' => true,
            'mensagem' => '',
            'texto' => $texto,
            'hash' => $hash,
        ];
    }

    public static function significadoDaPassagem(string $de, string $para): string
    {
        if ($para === 'vigente') {
            return 'aprovado';
        }
        if ($para === 'obsoleto') {
            return 'obsoleto';
        }
        if ($para === 'aprovacao') {
            return 'revisado';
        }
        if ($para === 'revisao' && $de === 'rascunho') {
            return 'elaborado';
        }
        if ($para === 'rascunho' && in_array($de, ['', 'novo', 'vigente'], true)) {
            return 'elaborado';
        }

        return 'verificado';
    }

    public static function rotulo(string $significado): string
    {
        return self::SIGNIFICADOS[strtolower(trim($significado))] ?? 'Assinado';
    }

    /** @return array{ok: bool, mensagem: string, texto: string, hash: string} */
    private static function falha(string $mensagem): array
    {
        return [
            'ok' => false,
            'mensagem' => $mensagem,
            'texto' => '',
            'hash' => '',
        ];
    }
}
