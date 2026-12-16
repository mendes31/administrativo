<?php

declare(strict_types=1);

namespace App\adms\Helpers;

/**
 * Status, prioridade e rótulos das tarefas de trabalho.
 */
final class ProjTaskHelper
{
    public const STATUSES = [
        'A_FAZER' => 'A fazer',
        'EM_ANDAMENTO' => 'Em andamento',
        'BLOQUEADA' => 'Bloqueada',
        'CONCLUIDA' => 'Concluída',
        'CANCELADA' => 'Cancelada',
    ];

    public const STATUS_COLORS = [
        'A_FAZER' => '#c4c4c4',
        'EM_ANDAMENTO' => '#fdab3d',
        'BLOQUEADA' => '#df2f4a',
        'CONCLUIDA' => '#00c875',
        'CANCELADA' => '#676879',
    ];

    public const PRIORITIES = [
        'BAIXA' => 'Baixa',
        'MEDIA' => 'Média',
        'ALTA' => 'Alta',
        'URGENTE' => 'Urgente',
    ];

    public static function status(string $code): string
    {
        $code = strtoupper($code);

        return self::STATUSES[$code] ?? $code;
    }

    public static function priority(string $code): string
    {
        $code = strtoupper($code);

        return self::PRIORITIES[$code] ?? $code;
    }

    public static function normalizeStatus(string $code): string
    {
        $code = strtoupper(trim($code));

        return isset(self::STATUSES[$code]) ? $code : 'A_FAZER';
    }

    public static function normalizePriority(string $code): string
    {
        $code = strtoupper(trim($code));

        return isset(self::PRIORITIES[$code]) ? $code : 'MEDIA';
    }

    public static function isOpen(string $status): bool
    {
        return !in_array(strtoupper($status), ['CONCLUIDA', 'CANCELADA'], true);
    }

    public static function statusColor(string $code): string
    {
        $code = strtoupper($code);

        return self::STATUS_COLORS[$code] ?? '#c4c4c4';
    }

    public static function statusClass(string $code): string
    {
        return match (strtoupper($code)) {
            'EM_ANDAMENTO' => 'text-bg-primary',
            'BLOQUEADA' => 'text-bg-warning',
            'CONCLUIDA' => 'text-bg-success',
            'CANCELADA' => 'text-bg-dark',
            default => 'text-bg-secondary',
        };
    }

    /**
     * @param list<string> $lines
     * @return list<array{label: string, done: int}>
     */
    public static function checklistFromLines(array $lines): array
    {
        $items = [];
        foreach ($lines as $line) {
            $label = trim((string) $line);
            if ($label === '') {
                continue;
            }
            if (mb_strlen($label) > 255) {
                $label = mb_substr($label, 0, 255);
            }
            $items[] = ['label' => $label, 'done' => 0];
        }

        return $items;
    }
}
