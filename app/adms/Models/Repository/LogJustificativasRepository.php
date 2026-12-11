<?php

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use PDO;
use Exception;

class LogJustificativasRepository extends DbConnection
{
    /** Motivos de alteração ou exclusão manual de registro do núcleo. */
    public const MOTIVOS = [
        'correcao_lancamento' => 'Correção de lançamento',
        'erro_cadastro' => 'Erro de cadastro',
        'retificacao' => 'Retificação de data, nota ou instrutor',
        'registro_indevido' => 'Registro indevido',
        'outro' => 'Outro',
    ];

    public static function motivoValido(string $codigo, string $texto): ?string
    {
        $texto = trim($texto);
        if (!isset(self::MOTIVOS[$codigo])) {
            return 'Selecione o motivo da alteração.';
        }
        $minimo = $codigo === 'outro' ? 15 : 10;
        if (mb_strlen($texto) < $minimo) {
            return 'Descreva o motivo com pelo menos ' . $minimo . ' caracteres.';
        }

        return null;
    }

    public static function textoMotivo(string $codigo, string $texto): string
    {
        $rotulo = self::MOTIVOS[$codigo] ?? $codigo;

        return 'Motivo: ' . $rotulo . "\n" . trim($texto);
    }

    /**
     * A assinatura identifica o usuário e registra que a senha foi conferida.
     * Não guarda o nome da sessão sozinho.
     */
    public static function assinaturaConfirmada(): string
    {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        $nome = trim((string) ($_SESSION['user_name'] ?? ''));
        if ($nome === '') {
            $nome = 'sem nome na sessão';
        }

        return 'usuário ' . $id . ' (' . $nome . '); senha confirmada nesta ação';
    }

    public function vincularAoUltimoLog(string $tabela, int $objetoId, int $usuarioId, string $justificativa): void
    {
        $sql = 'SELECT id FROM adms_log_alteracoes
                WHERE tabela = :tabela AND objeto_id = :objeto_id AND usuario_id = :usuario_id
                ORDER BY id DESC LIMIT 1';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':tabela', $tabela, PDO::PARAM_STR);
        $stmt->bindValue(':objeto_id', $objetoId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        $logId = (int) ($stmt->fetchColumn() ?: 0);
        if ($logId < 1) {
            throw new \RuntimeException('Falha ao gravar o motivo na trilha.');
        }
        $gravou = $this->insert([
            'log_alteracao_id' => $logId,
            'justificativa' => $justificativa,
            'assinatura' => self::assinaturaConfirmada(),
            'data_justificativa' => date('Y-m-d H:i:s'),
        ]);
        if ($gravou === false) {
            throw new \RuntimeException('Falha ao gravar o motivo na trilha.');
        }
    }

    public function getByLogAlteracaoId(int $logAlteracaoId): array|bool
    {
        $sql = 'SELECT * FROM adms_log_justificativas WHERE log_alteracao_id = :log_alteracao_id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':log_alteracao_id', $logAlteracaoId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function insert(array $data): int|bool
    {
        try {
            $sql = 'INSERT INTO adms_log_justificativas (log_alteracao_id, justificativa, assinatura, data_justificativa) VALUES (:log_alteracao_id, :justificativa, :assinatura, :data_justificativa)';
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':log_alteracao_id', $data['log_alteracao_id']);
            $stmt->bindValue(':justificativa', $data['justificativa']);
            $stmt->bindValue(':assinatura', $data['assinatura']);
            $stmt->bindValue(':data_justificativa', $data['data_justificativa']);
            $stmt->execute();
            return $this->getConnection()->lastInsertId();
        } catch (Exception $e) {
            return false;
        }
    }
} 