<?php

declare(strict_types=1);

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use PDO;

class VisualizadorRepository extends DbConnection
{
    public function criarCodigo(array $dados): string
    {
        $codigo = bin2hex(random_bytes(24));
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO adms_visualizador_codigos
            (codigo_hash, usuario_id, usuario_nome, tabela, objeto_id, pode_imprimir, pode_copia_controlada, expira_em, created_at)
            VALUES (:hash, :usuario_id, :usuario_nome, :tabela, :objeto_id, :imprimir, :controlada, :expira_em, :created_at)'
        );
        $agora = date('Y-m-d H:i:s');
        $stmt->bindValue(':hash', hash('sha256', $codigo));
        $stmt->bindValue(':usuario_id', $dados['usuario_id'], PDO::PARAM_INT);
        $stmt->bindValue(':usuario_nome', $dados['usuario_nome']);
        $stmt->bindValue(':tabela', $dados['tabela']);
        $stmt->bindValue(':objeto_id', $dados['objeto_id'], PDO::PARAM_INT);
        $stmt->bindValue(':imprimir', !empty($dados['pode_imprimir']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':controlada', !empty($dados['pode_copia_controlada']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':expira_em', date('Y-m-d H:i:s', time() + 60));
        $stmt->bindValue(':created_at', $agora);
        $stmt->execute();

        return $codigo;
    }

    public function trocarCodigo(string $codigo): ?array
    {
        $conexao = $this->getConnection();
        $conexao->beginTransaction();
        try {
            $stmt = $conexao->prepare(
                'SELECT * FROM adms_visualizador_codigos
                 WHERE codigo_hash = :hash AND usado_em IS NULL AND expira_em >= :agora
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->bindValue(':hash', hash('sha256', $codigo));
            $stmt->bindValue(':agora', date('Y-m-d H:i:s'));
            $stmt->execute();
            $linha = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($linha)) {
                $conexao->rollBack();
                return null;
            }

            $token = bin2hex(random_bytes(24));
            $agora = date('Y-m-d H:i:s');
            $marca = $conexao->prepare('UPDATE adms_visualizador_codigos SET usado_em = :agora WHERE id = :id');
            $marca->bindValue(':agora', $agora);
            $marca->bindValue(':id', (int) $linha['id'], PDO::PARAM_INT);
            $marca->execute();

            $insere = $conexao->prepare(
                'INSERT INTO adms_visualizador_sessoes
                (token_hash, usuario_id, usuario_nome, tabela, objeto_id, pode_imprimir, pode_copia_controlada, expira_em, created_at)
                VALUES (:hash, :usuario_id, :usuario_nome, :tabela, :objeto_id, :imprimir, :controlada, :expira_em, :created_at)'
            );
            $insere->bindValue(':hash', hash('sha256', $token));
            $insere->bindValue(':usuario_id', (int) $linha['usuario_id'], PDO::PARAM_INT);
            $insere->bindValue(':usuario_nome', (string) $linha['usuario_nome']);
            $insere->bindValue(':tabela', (string) $linha['tabela']);
            $insere->bindValue(':objeto_id', (int) $linha['objeto_id'], PDO::PARAM_INT);
            $insere->bindValue(':imprimir', (int) $linha['pode_imprimir'], PDO::PARAM_INT);
            $insere->bindValue(':controlada', (int) $linha['pode_copia_controlada'], PDO::PARAM_INT);
            $insere->bindValue(':expira_em', date('Y-m-d H:i:s', time() + 8 * 3600));
            $insere->bindValue(':created_at', $agora);
            $insere->execute();
            $sessaoId = (int) $conexao->lastInsertId();
            $this->registrarEventoNaConexao($conexao, $sessaoId, $linha, 'abertura', null);
            $conexao->commit();

            return [
                'token' => $token,
                'titulo' => '',
                'usuario' => (string) $linha['usuario_nome'],
                'usuario_id' => (int) $linha['usuario_id'],
                'tabela' => (string) $linha['tabela'],
                'objeto_id' => (int) $linha['objeto_id'],
                'paginas' => 1,
                'pode_imprimir' => (bool) $linha['pode_imprimir'],
                'pode_copia_controlada' => (bool) $linha['pode_copia_controlada'],
                'sessao_id' => $sessaoId,
            ];
        } catch (\Throwable $e) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }
            throw $e;
        }
    }

    public function sessaoPeloToken(string $token): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT * FROM adms_visualizador_sessoes
             WHERE token_hash = :hash AND expira_em >= :agora LIMIT 1'
        );
        $stmt->bindValue(':hash', hash('sha256', $token));
        $stmt->bindValue(':agora', date('Y-m-d H:i:s'));
        $stmt->execute();
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($linha) ? $linha : null;
    }

    public function registrarImpressao(array $sessao, string $tipo): array
    {
        $conexao = $this->getConnection();
        $conexao->beginTransaction();
        try {
            $numero = null;
            if ($tipo === 'controlada') {
                $stmt = $conexao->prepare(
                    'SELECT COALESCE(MAX(numero_copia), 0) + 1
                     FROM adms_visualizador_eventos
                     WHERE tabela = :tabela AND objeto_id = :objeto AND evento = :evento
                     FOR UPDATE'
                );
                $stmt->bindValue(':tabela', (string) $sessao['tabela']);
                $stmt->bindValue(':objeto', (int) $sessao['objeto_id'], PDO::PARAM_INT);
                $stmt->bindValue(':evento', 'controlada');
                $stmt->execute();
                $numero = (int) $stmt->fetchColumn();
            }
            $registro = $this->registrarEventoNaConexao($conexao, (int) $sessao['id'], $sessao, $tipo, $numero);
            $conexao->commit();

            return ['numero' => $numero, 'registro' => $registro];
        } catch (\Throwable $e) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }
            throw $e;
        }
    }

    public function registrarConsulta(int $usuarioId, string $usuarioNome, int $documentoId): int
    {
        $conexao = $this->getConnection();
        $conexao->beginTransaction();
        try {
            $agora = date('Y-m-d H:i:s');
            $insere = $conexao->prepare(
                'INSERT INTO adms_visualizador_sessoes
                (token_hash, usuario_id, usuario_nome, tabela, objeto_id, pode_imprimir, pode_copia_controlada, expira_em, created_at)
                VALUES (:hash, :usuario_id, :usuario_nome, :tabela, :objeto_id, 0, 0, :expira_em, :created_at)'
            );
            $insere->bindValue(':hash', hash('sha256', bin2hex(random_bytes(24))));
            $insere->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
            $insere->bindValue(':usuario_nome', $usuarioNome);
            $insere->bindValue(':tabela', 'adms_documents');
            $insere->bindValue(':objeto_id', $documentoId, PDO::PARAM_INT);
            $insere->bindValue(':expira_em', $agora);
            $insere->bindValue(':created_at', $agora);
            $insere->execute();
            $sessaoId = (int) $conexao->lastInsertId();
            $registro = $this->registrarEventoNaConexao($conexao, $sessaoId, [
                'usuario_id' => $usuarioId,
                'tabela' => 'adms_documents',
                'objeto_id' => $documentoId,
            ], 'consulta', null);
            $conexao->commit();

            return $registro;
        } catch (\Throwable $e) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }
            throw $e;
        }
    }

    public function consultaDoUsuario(int $usuarioId, int $documentoId, int $registro): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT * FROM adms_visualizador_eventos
             WHERE id = :id AND usuario_id = :usuario AND tabela = :tabela
               AND objeto_id = :objeto AND evento = :evento
             LIMIT 1'
        );
        $stmt->bindValue(':id', $registro, PDO::PARAM_INT);
        $stmt->bindValue(':usuario', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':tabela', 'adms_documents');
        $stmt->bindValue(':objeto', $documentoId, PDO::PARAM_INT);
        $stmt->bindValue(':evento', 'consulta');
        $stmt->execute();
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($linha) ? $linha : null;
    }

    public function eventoDaSessao(int $sessaoId, int $registro): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT * FROM adms_visualizador_eventos WHERE id = :id AND sessao_id = :sessao LIMIT 1'
        );
        $stmt->bindValue(':id', $registro, PDO::PARAM_INT);
        $stmt->bindValue(':sessao', $sessaoId, PDO::PARAM_INT);
        $stmt->execute();
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($linha) ? $linha : null;
    }

    private function registrarEventoNaConexao(PDO $conexao, int $sessaoId, array $origem, string $evento, ?int $numero): int
    {
        $stmt = $conexao->prepare(
            'INSERT INTO adms_visualizador_eventos
            (sessao_id, usuario_id, tabela, objeto_id, evento, numero_copia, ip, created_at)
            VALUES (:sessao_id, :usuario_id, :tabela, :objeto_id, :evento, :numero, :ip, :created_at)'
        );
        $stmt->bindValue(':sessao_id', $sessaoId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', (int) $origem['usuario_id'], PDO::PARAM_INT);
        $stmt->bindValue(':tabela', (string) $origem['tabela']);
        $stmt->bindValue(':objeto_id', (int) $origem['objeto_id'], PDO::PARAM_INT);
        $stmt->bindValue(':evento', $evento);
        if ($numero === null) {
            $stmt->bindValue(':numero', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':numero', $numero, PDO::PARAM_INT);
        }
        $stmt->bindValue(':ip', \App\adms\Controllers\Services\RequestHelper::getClientIp());
        $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
        $stmt->execute();

        return (int) $conexao->lastInsertId();
    }
}
