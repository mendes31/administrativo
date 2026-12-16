<?php

declare(strict_types=1);

namespace App\adms\Controllers\projects;

use App\adms\Models\Services\ProjTaskDueAlerts;

/**
 * Rotina de prazo das tarefas. O uso normal é o primeiro login ou dashboard do dia.
 * Chamada forçada: GET .../proj-task-due-cron?token=<CRON_PROJ_TASKS_TOKEN>
 */
final class ProjTaskDueCron
{
    public function index(string|null $param = null): void
    {
        $secret = trim((string) ($_ENV['CRON_PROJ_TASKS_TOKEN'] ?? ''));
        $token = trim((string) ($_GET['token'] ?? ''));
        if ($secret === '' || $token === '' || !hash_equals($secret, $token)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo "Acesso negado. Defina CRON_PROJ_TASKS_TOKEN no .env e passe ?token=...\n";
            exit;
        }

        $sent = ProjTaskDueAlerts::run();
        header('Content-Type: text/plain; charset=utf-8');
        echo 'OK amanha=' . (int) $sent['amanha'] . ' hoje=' . (int) $sent['hoje'] . ' atraso=' . (int) $sent['atraso'] . "\n";
        exit;
    }
}
