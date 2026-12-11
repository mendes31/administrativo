<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Controllers\Services\RequestHelper;
use App\adms\Helpers\EnvLoader;
use App\adms\Helpers\GenerateLog;
use App\adms\Models\Repository\LogConsultasRepository;
use Throwable;

class LogConsultaService
{
    /**
     * @param array<string, mixed> $filtros
     */
    public static function registrar(string $acao, ?string $formato, array $filtros, bool $obrigatorio = false): int
    {
        try {
            EnvLoader::loadWithTimezone();
            $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
            $repo = new LogConsultasRepository();

            return $repo->insert([
                'usuario_id' => $usuarioId > 0 ? $usuarioId : null,
                'acao' => $acao === 'exportacao' ? 'exportacao' : 'consulta',
                'formato' => $formato !== null && $formato !== '' ? substr($formato, 0, 20) : null,
                'filtros' => self::filtrosJson($filtros),
                'ip' => RequestHelper::getClientIp(),
                'hostname' => RequestHelper::getClientHostname(),
                'user_agent' => RequestHelper::getUserAgent(),
                'criado_em' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            GenerateLog::generateLog('error', 'Falha ao registrar consulta da trilha.', [
                'acao' => $acao,
                'formato' => $formato,
                'error' => $e->getMessage(),
            ]);
            if ($obrigatorio) {
                throw $e;
            }
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $filtros
     */
    private static function filtrosJson(array $filtros): ?string
    {
        $permitidos = [
            'tabela',
            'objeto_id',
            'identificador',
            'usuario_nome',
            'tipo',
            'data_inicio',
            'data_fim',
            'strategic_plan_context',
            'inventory_item_context',
            'detalhes',
        ];
        $limpo = [];
        foreach ($permitidos as $chave) {
            if (!isset($filtros[$chave]) || $filtros[$chave] === '') {
                continue;
            }
            $limpo[$chave] = mb_substr((string) $filtros[$chave], 0, 200);
        }
        if ($limpo === []) {
            return null;
        }
        $json = json_encode($limpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json === false ? null : $json;
    }
}
