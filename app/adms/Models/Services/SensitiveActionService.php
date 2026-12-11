<?php

namespace App\adms\Models\Services;

use App\adms\Models\Repository\LoginRepository;
use App\adms\Models\Repository\LogJustificativasRepository;

/**
 * Serviço para validação de ações sensíveis (edições/exclusões),
 * exigindo senha e, opcionalmente, justificativa.
 *
 * Pode ser reutilizado em qualquer módulo.
 */
class SensitiveActionService
{
    /**
     * Valida senha do usuário logado e justificativa.
     *
     * @param string $password Senha informada no formulário
     * @param string|null $justificativa Texto de justificativa/motivo
     * @param bool $justificativaObrigatoria Se true, exige justificativa não vazia
     * @return array ['success' => bool, 'message' => string]
     */
    public static function validarConfirmacao(string $password, ?string $justificativa, bool $justificativaObrigatoria = true): array
    {
        if (empty($_SESSION['user_id']) || empty($_SESSION['user_username'])) {
            return [
                'success' => false,
                'message' => 'Usuário não autenticado.',
            ];
        }

        if ($justificativaObrigatoria && (trim((string)$justificativa) === '')) {
            return [
                'success' => false,
                'message' => 'Justificativa é obrigatória.',
            ];
        }

        if ($password === '') {
            return [
                'success' => false,
                'message' => 'Senha de confirmação é obrigatória.',
            ];
        }

        $loginRepo = new LoginRepository();
        $user = $loginRepo->getUser($_SESSION['user_username']);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Usuário não encontrado.',
            ];
        }

        if (!password_verify($password, $user['password'])) {
            return [
                'success' => false,
                'message' => 'Senha incorreta.',
            ];
        }

        return [
            'success' => true,
            'message' => 'OK',
        ];
    }

    /**
     * Padrão de assinatura eletrônica: motivo da lista, justificativa e senha de quem está logado.
     * A senha não é gravada. O retorno só diz se a confirmação vale.
     *
     * @return array{success: bool, message: string}
     */
    public static function validarAssinatura(string $motivoCodigo, string $justificativa, string $password): array
    {
        $erroMotivo = LogJustificativasRepository::motivoValido(trim($motivoCodigo), trim($justificativa));
        if ($erroMotivo !== null) {
            return [
                'success' => false,
                'message' => $erroMotivo,
            ];
        }

        return self::validarConfirmacao($password, $justificativa, true);
    }
}


