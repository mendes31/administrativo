<?php

namespace App\adms\Models\Services;

use App\adms\Controllers\Services\RequestHelper;
use App\adms\Helpers\EnvLoader;
use App\adms\Models\Repository\LogAlteracoesDetalhesRepository;
use App\adms\Models\Repository\LogAlteracoesRepository;
use PDO;
use RuntimeException;
use Throwable;

class LogAlteracaoService
{
    /** Tabelas que não devem ser registadas aqui (recursão, infra sensível ou volume excessivo). */
    private const TABLES_BLOCKED_FROM_ALTERACAO_LOG = [
        'adms_log_alteracoes',
        'adms_log_alteracoes_detalhes',
        'adms_log_justificativas',
        'adms_log_acessos',
        'adms_log_consultas',
        'adms_sessions',
        'adms_slow_request_profiles',
    ];

    private static ?bool $cadeiaDisponivel = null;

    /**
     * Registra uma alteração sensível no sistema.
     *
     * Se o chamador já abriu uma transação na conexão compartilhada, a trilha
     * entra nela: falha no insert desfaz a alteração junto. Sem transação,
     * a trilha é gravada na própria transação e a falha é lançada.
     *
     * @param array<string, mixed> $dadosAntes
     * @param array<string, mixed> $dadosDepois
     */
    public static function registrarAlteracao(
        string $tabela,
        int $objetoId,
        int $usuarioId,
        string $tipoOperacao,
        array $dadosAntes,
        array $dadosDepois
    ): void {
        EnvLoader::loadWithTimezone();

        $tabelaNorm = strtolower(trim($tabela));
        if ($tabelaNorm !== '' && in_array($tabelaNorm, self::TABLES_BLOCKED_FROM_ALTERACAO_LOG, true)) {
            return;
        }

        $tipoOperacao = strtoupper(trim($tipoOperacao));
        $linhas = self::camposAlterados($tipoOperacao, $dadosAntes, $dadosDepois);

        $logRepo = new LogAlteracoesRepository();
        $detalheRepo = new LogAlteracoesDetalhesRepository();
        $conn = $logRepo->getConnection();
        $propria = !$conn->inTransaction();

        if ($propria) {
            $conn->beginTransaction();
        }

        try {
            $dataAlteracao = date('Y-m-d H:i:s');
            $cabecalho = [
                'tabela' => $tabela,
                'objeto_id' => $objetoId,
                'usuario_id' => $usuarioId,
                'data_alteracao' => $dataAlteracao,
                'tipo_operacao' => $tipoOperacao,
                'ip' => RequestHelper::getClientIp(),
                'hostname' => RequestHelper::getClientHostname(),
                'user_agent' => RequestHelper::getUserAgent(),
                'criado_por' => $usuarioId,
            ];

            if (self::cadeiaDisponivel($conn)) {
                $prev = $logRepo->bloquearUltimoHash();
                $cabecalho['prev_hash'] = $prev;
                $cabecalho['row_hash'] = self::calcularHash($prev, $cabecalho, $linhas);
                $logId = $logRepo->inserirTrilha($cabecalho);
            } else {
                $logId = $logRepo->insert($cabecalho);
                if ($logId === false || (int) $logId <= 0) {
                    throw new RuntimeException('Falha ao gravar a trilha de auditoria.');
                }
                $logId = (int) $logId;
            }

            foreach ($linhas as $linha) {
                $detalheRepo->inserirTrilha($logId, $linha);
            }

            if ($propria) {
                $conn->commit();
            }
        } catch (Throwable $e) {
            if ($propria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            if ($e instanceof RuntimeException && $e->getMessage() === 'Falha ao gravar a trilha de auditoria.') {
                throw $e;
            }
            throw new RuntimeException('Falha ao gravar a trilha de auditoria.', 0, $e);
        }
    }

    /**
     * Nulo, string vazia e zero são valores diferentes. Inteiro e a string
     * numérica sem zero à esquerda continuam iguais, porque o MySQL devolve texto.
     */
    public static function valoresDiferem(mixed $antigo, mixed $novo): bool
    {
        return self::canonico($antigo) !== self::canonico($novo);
    }

    /**
     * @param array<string, mixed> $dadosAntes
     * @param array<string, mixed> $dadosDepois
     * @return list<array{campo:string,valor_anterior:?string,valor_novo:?string}>
     */
    public static function camposAlterados(string $tipoOperacao, array $dadosAntes, array $dadosDepois): array
    {
        $tipoOperacao = strtoupper(trim($tipoOperacao));
        $chaves = array_unique(array_merge(array_keys($dadosAntes), array_keys($dadosDepois)));
        $linhas = [];

        foreach ($chaves as $campo) {
            if (!is_string($campo) && !is_int($campo)) {
                continue;
            }
            $campo = (string) $campo;
            $temAntes = array_key_exists($campo, $dadosAntes);
            $temDepois = array_key_exists($campo, $dadosDepois);
            if ($tipoOperacao === 'DELETE' && !$temAntes) {
                continue;
            }
            if ($tipoOperacao === 'INSERT' && !$temDepois) {
                continue;
            }
            // Na alteração, chave que só existe no registro antigo não foi mexida.
            // Quem esvazia um campo de propósito manda a chave com valor nulo.
            if (!in_array($tipoOperacao, ['INSERT', 'DELETE'], true) && !$temDepois) {
                continue;
            }

            $antigo = $temAntes ? $dadosAntes[$campo] : null;
            $novo = $temDepois ? $dadosDepois[$campo] : null;
            if (!$temDepois && $tipoOperacao === 'DELETE') {
                $novo = null;
            }
            if (!self::valoresDiferem($antigo, $novo)) {
                continue;
            }

            $linhas[] = [
                'campo' => mb_substr($campo, 0, 100),
                'valor_anterior' => self::textoValor($campo, $antigo),
                'valor_novo' => self::textoValor($campo, $novo),
            ];
        }

        usort($linhas, static fn (array $a, array $b): int => strcmp($a['campo'], $b['campo']));

        return $linhas;
    }

    /**
     * Linhas que a tela deve mostrar. Ignora senha e valor igual.
     * Em alteração antiga, a ficha inteira foi gravada com o novo valor vazio;
     * se a mesma instância também tem campo com valor novo, esses vazios saem da lista.
     *
     * @param list<array<string, mixed>> $detalhes
     * @return list<array<string, mixed>>
     */
    public static function filtrarDetalhesExibicao(string $tipo, array $detalhes): array
    {
        $tipo = strtoupper(trim($tipo));
        $visiveis = [];
        foreach ($detalhes as $detalhe) {
            if (!is_array($detalhe)) {
                continue;
            }
            $campo = (string) ($detalhe['campo'] ?? '');
            if ($campo === '' || self::campoSensivel($campo)) {
                continue;
            }
            $anterior = $detalhe['valor_anterior'] ?? null;
            $novo = $detalhe['valor_novo'] ?? null;
            if ($anterior === '') {
                $anterior = null;
            }
            if ($novo === '') {
                $novo = null;
            }
            if (!self::valoresDiferem($anterior, $novo)) {
                continue;
            }
            $detalhe['valor_anterior'] = $anterior;
            $detalhe['valor_novo'] = $novo;
            $visiveis[] = $detalhe;
        }

        if (!in_array($tipo, ['UPDATE', 'RECALCULO'], true)) {
            return $visiveis;
        }

        $comNovo = 0;
        $semNovo = 0;
        foreach ($visiveis as $detalhe) {
            if (($detalhe['valor_novo'] ?? null) === null) {
                $semNovo++;
            } else {
                $comNovo++;
            }
        }
        if ($comNovo > 0 && $semNovo >= 8 && $semNovo > ($comNovo * 3)) {
            $visiveis = array_values(array_filter(
                $visiveis,
                static fn (array $detalhe): bool => ($detalhe['valor_novo'] ?? null) !== null
            ));
        }

        return $visiveis;
    }

    /**
     * @param array<string, mixed> $cabecalho
     * @param list<array{campo:string,valor_anterior:?string,valor_novo:?string}> $linhas
     */
    public static function calcularHash(?string $prevHash, array $cabecalho, array $linhas): string
    {
        $payload = [
            'prev' => $prevHash ?? '',
            'tabela' => (string) ($cabecalho['tabela'] ?? ''),
            'objeto_id' => (int) ($cabecalho['objeto_id'] ?? 0),
            'usuario_id' => (int) ($cabecalho['usuario_id'] ?? 0),
            'data_alteracao' => (string) ($cabecalho['data_alteracao'] ?? ''),
            'tipo_operacao' => (string) ($cabecalho['tipo_operacao'] ?? ''),
            'ip' => (string) ($cabecalho['ip'] ?? ''),
            'hostname' => (string) ($cabecalho['hostname'] ?? ''),
            'user_agent' => (string) ($cabecalho['user_agent'] ?? ''),
            'criado_por' => (int) ($cabecalho['criado_por'] ?? 0),
            'detalhes' => array_map(static function (array $linha): array {
                return [
                    'campo' => (string) ($linha['campo'] ?? ''),
                    'valor_anterior' => $linha['valor_anterior'] === null ? null : (string) $linha['valor_anterior'],
                    'valor_novo' => $linha['valor_novo'] === null ? null : (string) $linha['valor_novo'],
                ];
            }, $linhas),
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash('sha256', $json === false ? '' : $json);
    }

    private static function canonico(mixed $valor): string
    {
        if ($valor === null) {
            return 'NULL';
        }
        if (is_bool($valor)) {
            return $valor ? 'B:1' : 'B:0';
        }
        if (is_int($valor)) {
            return 'N:' . $valor;
        }
        if (is_float($valor)) {
            if (is_nan($valor)) {
                return 'F:NAN';
            }
            if (!is_infinite($valor) && floor($valor) === $valor) {
                return 'N:' . (string) (int) $valor;
            }

            return 'F:' . rtrim(rtrim(sprintf('%.8F', $valor), '0'), '.');
        }
        if (is_string($valor)) {
            if (preg_match('/^-?(0|[1-9]\d*)$/', $valor) === 1) {
                return 'N:' . (string) (int) $valor;
            }

            return 'S:' . $valor;
        }
        if (is_array($valor)) {
            $json = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return 'A:' . ($json === false ? '' : $json);
        }

        return 'O:' . (string) $valor;
    }

    private static function textoValor(string $campo, mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        if (self::campoSensivel($campo)) {
            return '[redigido]';
        }
        if (is_bool($valor)) {
            $texto = $valor ? '1' : '0';
        } elseif (is_array($valor) || is_object($valor)) {
            $json = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $texto = $json === false ? '' : $json;
        } else {
            $texto = (string) $valor;
        }
        if (strlen($texto) > 60000) {
            $texto = substr($texto, 0, 60000) . '…';
        }

        return $texto;
    }

    private static function campoSensivel(string $campo): bool
    {
        $campo = strtolower($campo);
        if (in_array($campo, ['password', 'senha', 'passwd', 'token', 'secret', 'otp', 'csrf', 'csrf_token', 'authorization', 'cookie', 'api_key', 'apikey'], true)) {
            return true;
        }

        return (bool) preg_match('/(password|passwd|_token|token_|secret|api[_-]?key)/', $campo);
    }

    private static function cadeiaDisponivel(PDO $conn): bool
    {
        if (self::$cadeiaDisponivel !== null) {
            return self::$cadeiaDisponivel;
        }
        try {
            $stmt = $conn->query("SHOW COLUMNS FROM adms_log_alteracoes LIKE 'row_hash'");
            self::$cadeiaDisponivel = (bool) ($stmt && $stmt->fetch(PDO::FETCH_ASSOC));
        } catch (Throwable) {
            self::$cadeiaDisponivel = false;
        }

        return self::$cadeiaDisponivel;
    }
}
