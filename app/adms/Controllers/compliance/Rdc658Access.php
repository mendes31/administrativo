<?php

declare(strict_types=1);

namespace App\adms\Controllers\compliance;

use App\adms\Helpers\UserAccessHelper;

/**
 * A adequação RDC 658 só abre para o nível Super Administrador (id 1).
 * A flag de super usuário e a matriz de permissões não liberam esta tela.
 */
final class Rdc658Access
{
    public static function denyUnlessSuperAdmin(): void
    {
        if (UserAccessHelper::isSuperAdminLevel()) {
            return;
        }

        $_SESSION['error'] = 'A adequação RDC 658 só pode ser consultada pelo Super Administrador.';
        header('Location: ' . ($_ENV['URL_ADM'] ?? '/') . 'dashboard');
        exit;
    }
}
