<?php

declare(strict_types=1);

namespace App\adms\Models\Repository;

use App\adms\Controllers\Services\RequestHelper;
use App\adms\Models\Services\DbConnection;
use PDO;

class DocumentoCopiaRepository extends DbConnection
{
    public const MOTIVOS = [
        'distribuicao' => 'Distribuição',
        'reposicao' => 'Reposição',
        'formulario_operacao' => 'Formulário para a operação',
    ];

    public const SITUACOES = [
        'em_uso' => 'Em uso',
        'recebida' => 'Recebida',
        'recolhida' => 'Recolhida',
        'extraviada' => 'Extraviada',
        'substituida' => 'Substituída',
        'emitida' => 'Emitida',
        'inutilizada' => 'Em branco inutilizada',
    ];

    public function departamentos(): array
    {
        $stmt = $this->getConnection()->query('SELECT id, name FROM adms_departments ORDER BY name ASC');
        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($linhas) ? $linhas : [];
    }

    public function emitir(array $sessao, array $documento, array $dados): array
    {
        $conexao = $this->getConnection();
        $conexao->beginTransaction();
        try {
            $stmt = $conexao->prepare(
                'SELECT COALESCE(MAX(numero_copia), 0) + 1
                 FROM adms_visualizador_eventos
                 WHERE tabela = :tabela AND objeto_id = :objeto AND evento = :evento
                 FOR UPDATE'
            );
            $stmt->bindValue(':tabela', 'adms_documents');
            $stmt->bindValue(':objeto', (int) $documento['id'], PDO::PARAM_INT);
            $stmt->bindValue(':evento', 'controlada');
            $stmt->execute();
            $numeroInicial = (int) $stmt->fetchColumn();
            $quantidade = max(1, min(5, (int) ($dados['quantidade'] ?? 1)));
            $agora = date('Y-m-d H:i:s');
            $registros = [];
            $numeros = [];
            $evento = $conexao->prepare(
                'INSERT INTO adms_visualizador_eventos
                (sessao_id, usuario_id, tabela, objeto_id, evento, numero_copia, ip, created_at)
                VALUES (:sessao_id, :usuario_id, :tabela, :objeto_id, :evento, :numero, :ip, :created_at)'
            );
            $uso = DocumentsRepository::normalizarUso($documento['uso'] ?? '');
            $copia = $conexao->prepare(
                'INSERT INTO adms_documento_copias
                (documento_id, evento_id, revisao, numero_copia, uso, department_id, department_nome, motivo_emissao,
                 justificativa, impressora, usuario_id, usuario_nome, ip, computador, situacao, created_at, updated_at)
                VALUES
                (:documento_id, :evento_id, :revisao, :numero, :uso, :department_id, :department_nome, :motivo,
                 :justificativa, :impressora, :usuario_id, :usuario_nome, :ip, :computador, :situacao, :created_at, :updated_at)'
            );
            for ($i = 0; $i < $quantidade; $i++) {
                $numero = $numeroInicial + $i;
                $evento->bindValue(':sessao_id', (int) $sessao['id'], PDO::PARAM_INT);
                $evento->bindValue(':usuario_id', (int) $sessao['usuario_id'], PDO::PARAM_INT);
                $evento->bindValue(':tabela', 'adms_documents');
                $evento->bindValue(':objeto_id', (int) $documento['id'], PDO::PARAM_INT);
                $evento->bindValue(':evento', 'controlada');
                $evento->bindValue(':numero', $numero, PDO::PARAM_INT);
                $evento->bindValue(':ip', RequestHelper::getClientIp());
                $evento->bindValue(':created_at', $agora);
                $evento->execute();
                $eventoId = (int) $conexao->lastInsertId();
                $copia->bindValue(':documento_id', (int) $documento['id'], PDO::PARAM_INT);
                $copia->bindValue(':evento_id', $eventoId, PDO::PARAM_INT);
                $copia->bindValue(':revisao', (string) ($documento['version'] ?? ''));
                $copia->bindValue(':numero', $numero, PDO::PARAM_INT);
                $copia->bindValue(':uso', $uso);
                $copia->bindValue(':department_id', (int) $dados['department_id'], PDO::PARAM_INT);
                $copia->bindValue(':department_nome', (string) $dados['department_nome']);
                $copia->bindValue(':motivo', (string) $dados['motivo']);
                $copia->bindValue(':justificativa', (string) ($dados['justificativa'] ?? ''));
                $copia->bindValue(':impressora', (string) ($dados['impressora'] ?? ''));
                $copia->bindValue(':usuario_id', (int) $sessao['usuario_id'], PDO::PARAM_INT);
                $copia->bindValue(':usuario_nome', (string) $sessao['usuario_nome']);
                $copia->bindValue(':ip', RequestHelper::getClientIp());
                $copia->bindValue(':computador', RequestHelper::getClientHostname());
                $copia->bindValue(':situacao', $uso === 'formulario' ? 'emitida' : 'em_uso');
                $copia->bindValue(':created_at', $agora);
                $copia->bindValue(':updated_at', $agora);
                $copia->execute();
                $registros[] = $eventoId;
                $numeros[] = $numero;
            }
            $conexao->commit();

            return [
                'numero' => $numeros[0],
                'registro' => $registros[0],
                'registros' => $registros,
                'numeros' => $numeros,
            ];
        } catch (\Throwable $e) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }
            throw $e;
        }
    }

    public function porEvento(int $eventoId): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT * FROM adms_documento_copias WHERE evento_id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $eventoId, PDO::PARAM_INT);
        $stmt->execute();
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($linha) ? $linha : null;
    }

    public function nomeDepartamento(int $id): ?string
    {
        $stmt = $this->getConnection()->prepare('SELECT name FROM adms_departments WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $nome = $stmt->fetchColumn();

        return is_string($nome) && $nome !== '' ? $nome : null;
    }

    public function indicadores(): array
    {
        $conexao = $this->getConnection();
        $emUso = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias c
             INNER JOIN adms_documents d ON d.id = c.documento_id
             WHERE c.uso = 'posto' AND c.situacao IN ('em_uso', 'recebida') AND c.revisao = d.version AND d.ciclo <> 'obsoleto'"
        )->fetchColumn();
        $recolher = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias c
             INNER JOIN adms_documents d ON d.id = c.documento_id
             WHERE c.uso = 'posto' AND c.situacao IN ('em_uso', 'recebida') AND (c.revisao <> d.version OR d.ciclo = 'obsoleto')"
        )->fetchColumn();
        $semRecebimento = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias WHERE uso = 'posto' AND situacao = 'em_uso'"
        )->fetchColumn();
        $extraviadas = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias WHERE situacao = 'extraviada'"
        )->fetchColumn();
        $inicio = date('Y-m-01 00:00:00');
        $stmt = $conexao->prepare(
            "SELECT COUNT(*) FROM adms_documento_copias
             WHERE uso = 'formulario' AND created_at >= :inicio"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->execute();
        $formulariosMes = (int) $stmt->fetchColumn();
        $revisaoAnterior = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias c
             INNER JOIN adms_documents d ON d.id = c.documento_id
             WHERE c.uso = 'formulario' AND c.situacao = 'emitida' AND (c.revisao <> d.version OR d.ciclo = 'obsoleto')"
        )->fetchColumn();

        $total = (int) $conexao->query('SELECT COUNT(*) FROM adms_documento_copias')->fetchColumn();
        $pendentes = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias WHERE situacao IN ('em_uso', 'emitida')"
        )->fetchColumn();
        $confirmadas = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias WHERE situacao = 'recebida'"
        )->fetchColumn();
        $recolhidas = (int) $conexao->query(
            "SELECT COUNT(*) FROM adms_documento_copias WHERE situacao = 'recolhida'"
        )->fetchColumn();

        return [
            'total' => $total,
            'pendentes' => $pendentes,
            'confirmadas' => $confirmadas,
            'recolhidas' => $recolhidas,
            'em_uso' => $emUso,
            'recolher' => $recolher,
            'sem_recebimento' => $semRecebimento,
            'extraviadas' => $extraviadas,
            'formularios_mes' => $formulariosMes,
            'formularios_revisao_anterior' => $revisaoAnterior,
        ];
    }

    public function listarRecentes(): array
    {
        $linhas = $this->getConnection()->query(
            'SELECT c.*, d.cod_doc, d.name_doc, d.version AS revisao_atual
             FROM adms_documento_copias c
             INNER JOIN adms_documents d ON d.id = c.documento_id
             ORDER BY c.id DESC
             LIMIT 40'
        )->fetchAll(PDO::FETCH_ASSOC);

        return is_array($linhas) ? $linhas : [];
    }

    public static function codigo(array $linha): string
    {
        $ano = date('Y', strtotime((string) ($linha['created_at'] ?? 'now')));

        return 'CC-' . $ano . '-' . str_pad((string) ($linha['id'] ?? 0), 6, '0', STR_PAD_LEFT);
    }

    public static function rotuloPainel(string $situacao): string
    {
        return match ($situacao) {
            'em_uso', 'emitida' => 'Pendente',
            'recebida' => 'Confirmada',
            'recolhida' => 'Recolhida',
            default => self::SITUACOES[$situacao] ?? $situacao,
        };
    }

    public function listar(string $lista): array
    {
        $sql = 'SELECT c.*, d.cod_doc, d.name_doc, d.version AS revisao_atual
                FROM adms_documento_copias c
                INNER JOIN adms_documents d ON d.id = c.documento_id';
        if ($lista === 'recolher') {
            $sql .= " WHERE c.uso = 'posto' AND c.situacao IN ('em_uso', 'recebida') AND (c.revisao <> d.version OR d.ciclo = 'obsoleto')";
        } elseif ($lista === 'sem_recebimento') {
            $sql .= " WHERE c.uso = 'posto' AND c.situacao = 'em_uso'";
        } elseif ($lista === 'extraviadas') {
            $sql .= " WHERE c.situacao = 'extraviada'";
        } elseif ($lista === 'formularios_anteriores') {
            $sql .= " WHERE c.uso = 'formulario' AND c.situacao = 'emitida' AND (c.revisao <> d.version OR d.ciclo = 'obsoleto')";
        } else {
            $sql .= " WHERE c.uso = 'posto' AND c.situacao IN ('em_uso', 'recebida') AND c.revisao = d.version AND d.ciclo <> 'obsoleto'";
        }
        $sql .= ' ORDER BY c.created_at DESC, c.numero_copia DESC';
        $linhas = $this->getConnection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        return is_array($linhas) ? $linhas : [];
    }

    public function formulariosDoMes(): array
    {
        $stmt = $this->getConnection()->prepare(
            "SELECT c.department_nome, c.revisao, d.cod_doc, COUNT(*) AS quantidade
             FROM adms_documento_copias c
             INNER JOIN adms_documents d ON d.id = c.documento_id
             WHERE c.uso = 'formulario' AND c.created_at >= :inicio
             GROUP BY c.department_nome, c.revisao, d.cod_doc
             ORDER BY c.department_nome, d.cod_doc"
        );
        $stmt->bindValue(':inicio', date('Y-m-01 00:00:00'));
        $stmt->execute();
        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($linhas) ? $linhas : [];
    }

    public function alterarSituacao(int $id, string $situacao, int $usuarioId, ?string $assinatura = null): bool
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT c.*, d.version AS revisao_atual
             FROM adms_documento_copias c
             INNER JOIN adms_documents d ON d.id = c.documento_id
             WHERE c.id = :id LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $copia = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($copia) || !$this->transicaoPermitida($copia, $situacao)) {
            return false;
        }

        $agora = date('Y-m-d H:i:s');
        $sql = 'UPDATE adms_documento_copias SET situacao = :situacao, updated_at = :agora';
        if ($situacao === 'recebida') {
            $sql .= ', recebida_em = :recebida_em, recebida_usuario_id = :usuario, assinatura_recebimento = :assinatura';
        }
        if ($situacao === 'recolhida') {
            $sql .= ', recolhida_em = :recolhida_em, recolhida_usuario_id = :usuario, assinatura_recolhimento = :assinatura';
        }
        $sql .= ' WHERE id = :id';
        $atualiza = $this->getConnection()->prepare($sql);
        $atualiza->bindValue(':situacao', $situacao);
        $atualiza->bindValue(':agora', $agora);
        $atualiza->bindValue(':id', $id, PDO::PARAM_INT);
        if ($situacao === 'recebida' || $situacao === 'recolhida') {
            $atualiza->bindValue(':usuario', $usuarioId, PDO::PARAM_INT);
            $atualiza->bindValue(':assinatura', (string) $assinatura);
        }
        if ($situacao === 'recebida') {
            $atualiza->bindValue(':recebida_em', $agora);
        }
        if ($situacao === 'recolhida') {
            $atualiza->bindValue(':recolhida_em', $agora);
        }

        return $atualiza->execute();
    }

    private function transicaoPermitida(array $copia, string $situacao): bool
    {
        $atual = (string) $copia['situacao'];
        $uso = (string) $copia['uso'];
        if ($uso === 'formulario') {
            if ($atual === 'emitida' && $situacao === 'recebida') {
                return true;
            }
            return $atual === 'emitida'
                && $situacao === 'inutilizada'
                && (string) $copia['revisao'] !== (string) $copia['revisao_atual'];
        }
        $permitidas = [
            'em_uso' => ['recebida', 'recolhida', 'extraviada'],
            'recebida' => ['recolhida', 'extraviada', 'substituida'],
        ];

        return in_array($situacao, $permitidas[$atual] ?? [], true);
    }
}
