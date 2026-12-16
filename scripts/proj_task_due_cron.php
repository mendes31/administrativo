<?php

declare(strict_types=1);

/**
 * Força o aviso de prazo. No dia a dia ele dispara no login e no dashboard.
 *
 * Ex.: php scripts/proj_task_due_cron.php
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require APP_ROOT . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createUnsafeImmutable(APP_ROOT);
$dotenv->load();
\App\adms\Helpers\EnvLoader::applyTimezone();

use App\adms\Models\Services\ProjTaskDueAlerts;

$sent = ProjTaskDueAlerts::run();
fwrite(STDOUT, 'proj_task_due_cron: amanha=' . (int) $sent['amanha'] . ' hoje=' . (int) $sent['hoje'] . ' atraso=' . (int) $sent['atraso'] . PHP_EOL);
