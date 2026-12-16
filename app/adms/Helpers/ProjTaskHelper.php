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

    public const CLASSES = [
        'PADRAO' => 'Padrão',
        'EXPEDITE' => 'Urgente de fluxo',
        'DATA_FIXA' => 'Data fixa',
        'INTANGIVEL' => 'Intangível',
    ];

    public const RECURRENCE = [
        '' => 'Não repetir',
        'DIARIA' => 'Todo dia',
        'SEMANAL' => 'Toda semana',
        'MENSAL' => 'Todo mês',
    ];

    public const STATUS_CATEGORIES = [
        'ABERTO' => 'Em aberto',
        'BLOQUEADO' => 'Bloqueado',
        'CONCLUIDO' => 'Concluído',
        'CANCELADO' => 'Cancelado',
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

    /**
     * @param list<string> $allowed códigos extras do setor, além dos cinco padrões
     */
    public static function normalizeStatus(string $code, array $allowed = []): string
    {
        $code = strtoupper(trim($code));
        $code = preg_replace('/[^A-Z0-9_]/', '', $code) ?? '';
        if ($code === '') {
            return 'A_FAZER';
        }
        if (isset(self::STATUSES[$code]) || in_array($code, $allowed, true)) {
            return $code;
        }

        return 'A_FAZER';
    }

    public static function codeFromLabel(string $label): string
    {
        $map = [
            'Á' => 'A', 'À' => 'A', 'Ã' => 'A', 'Â' => 'A',
            'É' => 'E', 'Ê' => 'E',
            'Í' => 'I',
            'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O',
            'Ú' => 'U', 'Ü' => 'U',
            'Ç' => 'C',
        ];
        $label = strtr(mb_strtoupper(trim($label)), $map);
        $code = preg_replace('/[^A-Z0-9]+/', '_', $label) ?? '';
        $code = trim($code, '_');
        if ($code === '') {
            $code = 'STATUS';
        }

        return substr($code, 0, 40);
    }

    public static function classOfService(string $code): string
    {
        $code = strtoupper(trim($code));

        return self::CLASSES[$code] ?? self::CLASSES['PADRAO'];
    }

    public static function normalizeClass(string $code): string
    {
        $code = strtoupper(trim($code));

        return isset(self::CLASSES[$code]) ? $code : 'PADRAO';
    }

    public static function normalizeRecurrence(string $code): string
    {
        $code = strtoupper(trim($code));

        return isset(self::RECURRENCE[$code]) ? $code : '';
    }

    public static function categoryOfDefault(string $code): string
    {
        return match (strtoupper($code)) {
            'BLOQUEADA' => 'BLOQUEADO',
            'CONCLUIDA' => 'CONCLUIDO',
            'CANCELADA' => 'CANCELADO',
            default => 'ABERTO',
        };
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
