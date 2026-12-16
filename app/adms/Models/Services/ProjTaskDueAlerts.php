<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Models\Repository\projects\ProjTaskDueAlertRepository;
use DateTimeImmutable;

/**
 * Avisa o responsável no dia anterior ao prazo e no dia em que ele vence.
 * Sem agendador do sistema: o primeiro login ou o dashboard do dia dispara a rotina.
 * Cada combinação de tarefa, tipo e data sai uma vez.
 */
final class ProjTaskDueAlerts
{
    private const INTERVAL_SECONDS = 86400;

    public static function ensureUpdated(bool $force = false): void
    {
        try {
            $cacheDir = dirname(__DIR__, 4)
                . DIRECTORY_SEPARATOR . 'storage'
                . DIRECTORY_SEPARATOR . 'cache'
                . DIRECTORY_SEPARATOR . 'system';
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0775, true);
            }
            $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'proj_task_due_last_run.json';
            $now = time();
            if (!$force && is_file($cacheFile)) {
                $data = json_decode((string) file_get_contents($cacheFile), true);
                if (is_array($data) && isset($data['last_run']) && ($now - (int) $data['last_run']) < self::INTERVAL_SECONDS) {
                    return;
                }
            }
            $sent = self::run();
            file_put_contents($cacheFile, json_encode([
                'last_run' => $now,
                'datetime' => date('Y-m-d H:i:s', $now),
                'sent' => $sent,
            ], JSON_UNESCAPED_UNICODE));
        } catch (\Throwable $e) {
            error_log('ProjTaskDueAlerts::ensureUpdated error: ' . $e->getMessage());
        }
    }

    /**
     * @return array{amanha: int, hoje: int, atraso: int}
     */
    public static function run(?string $today = null): array
    {
        $day = new DateTimeImmutable($today ?: date('Y-m-d'));
        $todayDate = $day->format('Y-m-d');
        $tomorrow = $day->modify('+1 day')->format('Y-m-d');
        $repo = new ProjTaskDueAlertRepository();
        $sent = ['amanha' => 0, 'hoje' => 0, 'atraso' => 0];
        foreach (['AMANHA' => $tomorrow, 'HOJE' => $todayDate] as $kind => $date) {
            foreach ($repo->openTasksDueOn($date) as $task) {
                if (!$repo->claim($task['id'], $kind, $date)) {
                    continue;
                }
                ProjTaskNotice::due($task['id'], $task['title'], $task['assignee_user_id'], $kind);
                $sent[$kind === 'HOJE' ? 'hoje' : 'amanha']++;
            }
        }
        foreach ($repo->openTasksOverdue($todayDate) as $task) {
            if (!$repo->claim($task['id'], 'ATRASO', $task['due_date'])) {
                continue;
            }
            ProjTaskNotice::due($task['id'], $task['title'], $task['assignee_user_id'], 'ATRASO');
            $sent['atraso']++;
        }

        return $sent;
    }
}
