<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Helpers\GenerateLog;
use App\adms\Helpers\SendEmailService;
use App\adms\Models\Repository\NotificationsRepository;
use PDO;

/**
 * Aviso interno e e-mail sobre tarefa atribuída ou prazo.
 */
final class ProjTaskNotice
{
    public static function assigned(int $taskId, string $title, int $assigneeId, int $previousAssigneeId): void
    {
        $actor = ProjTaskAccess::userId();
        if ($taskId <= 0 || $assigneeId <= 0 || $assigneeId === $actor || $assigneeId === $previousAssigneeId) {
            return;
        }
        $link = self::link($taskId);
        $message = 'Você foi definido como responsável da tarefa "' . $title . '".';
        self::bell($assigneeId, $taskId, 'Tarefa atribuída', $message, $link);
        self::mail($assigneeId, 'Tarefa atribuída: ' . $title, $message, $link);
    }

    /**
     * @param list<int> $followerIds
     */
    public static function statusChanged(int $taskId, string $title, int $assigneeId, string $oldLabel, string $newLabel, array $followerIds = []): void
    {
        $actor = ProjTaskAccess::userId();
        if ($taskId <= 0) {
            return;
        }
        $recipients = [];
        foreach (array_merge([$assigneeId], $followerIds) as $userId) {
            $userId = (int) $userId;
            if ($userId <= 0 || $userId === $actor || in_array($userId, $recipients, true)) {
                continue;
            }
            $recipients[] = $userId;
        }
        if ($recipients === []) {
            return;
        }
        $link = self::link($taskId);
        $taskTitle = trim($title) !== '' ? trim($title) : 'Tarefa';
        $change = trim($oldLabel) !== '' ? $oldLabel . ' → ' . $newLabel : $newLabel;
        $sentence = 'A tarefa "' . $taskTitle . '" saiu de ' . $oldLabel . ' e foi para ' . $newLabel . '.';
        foreach ($recipients as $userId) {
            self::bell($userId, $taskId, $taskTitle, $change, $link);
            self::mail($userId, $taskTitle . ': ' . $change, $sentence, $link);
        }
    }

    public static function due(int $taskId, string $title, int $assigneeId, string $when): void
    {
        if ($taskId <= 0 || $assigneeId <= 0) {
            return;
        }
        $link = self::link($taskId);
        if ($when === 'ATRASO') {
            $heading = 'Tarefa com prazo vencido';
            $message = 'A tarefa "' . $title . '" está com o prazo vencido.';
        } elseif ($when === 'HOJE') {
            $heading = 'Tarefa vence hoje';
            $message = 'A tarefa "' . $title . '" vence hoje.';
        } else {
            $heading = 'Tarefa vence amanhã';
            $message = 'A tarefa "' . $title . '" vence amanhã.';
        }
        self::bell($assigneeId, $taskId, $heading, $message, $link);
        self::mail($assigneeId, $heading . ': ' . $title, $message, $link);
    }

    private static function link(int $taskId): string
    {
        return rtrim((string) ($_ENV['URL_ADM'] ?? ''), '/') . '/update-task/' . $taskId;
    }

    private static function bell(int $userId, int $taskId, string $title, string $message, string $link): void
    {
        (new NotificationsRepository())->create([
            'user_id' => $userId,
            'type' => 'proj_task',
            'title' => $title,
            'message' => $message,
            'link_url' => $link,
            'entity_type' => 'proj_task',
            'entity_id' => $taskId,
        ]);
    }

    private static function mail(int $userId, string $subject, string $message, string $link): void
    {
        $person = self::person($userId);
        $email = trim((string) ($person['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $name = trim((string) ($person['name'] ?? ''));
        if ($name === '') {
            $name = $email;
        }
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
        $body = '<p>' . $safeMessage . '</p><p><a href="' . $safeLink . '">Abrir a tarefa</a></p>';
        $alt = $message . "\n\n" . $link;
        try {
            SendEmailService::sendEmail($email, $name, $subject, $body, $alt);
        } catch (\Throwable $e) {
            GenerateLog::generateLog('error', 'Falha ao enviar e-mail de tarefa', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array{name: string, email: string}
     */
    private static function person(int $userId): array
    {
        $stmt = (new NotificationsRepository())->getConnection()->prepare(
            'SELECT name, email FROM adms_users WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'name' => (string) ($row['name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
        ];
    }
}
