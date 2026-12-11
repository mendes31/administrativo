<?php

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use App\adms\Helpers\GenerateLog;
use PDO;
use Exception;

class TrainingApplicationsRepository extends DbConnection
{
    /**
     * Insere um novo registro de aplicação/agendamento de treinamento
     */
    public function insert(array $data): int|bool
    {
        try {
            // Log de debug antes do insert
            $logFile = __DIR__ . '/../../../logs/debug_training_applications.log';
            $logContent = "\n==== NOVO INSERT ====".PHP_EOL.date('Y-m-d H:i:s').PHP_EOL.print_r($data, true);
            
            // Verificar se consegue escrever no log
            if (!file_put_contents($logFile, $logContent, FILE_APPEND)) {
                error_log("⚠️ FALHA AO ESCREVER NO LOG: $logFile");
            } else {
                error_log("✓ Log escrito em: $logFile");
            }
            
            // Log também no error_log do PHP
            error_log("TrainingApplicationsRepository::insert() chamado com: " . print_r($data, true));
            $createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');

            // Evita duplicata por reenvio: mesma conclusão já registrada (mesmo colaborador, treinamento e data)
            if (($data['status'] ?? '') === 'concluido' && !empty($data['data_realizacao'])) {
                $sqlCheckConcluido = 'SELECT id FROM adms_training_applications
                    WHERE adms_user_id = :adms_user_id
                      AND adms_training_id = :adms_training_id
                      AND status = \'concluido\'
                      AND data_realizacao = :data_realizacao
                    ORDER BY id DESC
                    LIMIT 1';
                $stmtCheckConcluido = $this->getConnection()->prepare($sqlCheckConcluido);
                $stmtCheckConcluido->bindValue(':adms_user_id', $data['adms_user_id'], PDO::PARAM_INT);
                $stmtCheckConcluido->bindValue(':adms_training_id', $data['adms_training_id'], PDO::PARAM_INT);
                $stmtCheckConcluido->bindValue(':data_realizacao', $data['data_realizacao'], PDO::PARAM_STR);
                $stmtCheckConcluido->execute();
                $existingConcluido = $stmtCheckConcluido->fetch(PDO::FETCH_ASSOC);
                if ($existingConcluido && isset($existingConcluido['id'])) {
                    file_put_contents(__DIR__ . '/../../../logs/debug_training_applications.log', "\nConclusão já existe: ".print_r($existingConcluido, true), FILE_APPEND);
                    return (int) $existingConcluido['id'];
                }
            }

            // Verifica se já existe aplicação igual (mesmo user, treinamento, nota e created_at)
            $sqlCheck = 'SELECT id FROM adms_training_applications WHERE adms_user_id = :adms_user_id AND adms_training_id = :adms_training_id AND ((nota IS NULL AND :nota IS NULL) OR nota = :nota) AND created_at = :created_at';
            $stmtCheck = $this->getConnection()->prepare($sqlCheck);
            $stmtCheck->bindValue(':adms_user_id', $data['adms_user_id'], PDO::PARAM_INT);
            $stmtCheck->bindValue(':adms_training_id', $data['adms_training_id'], PDO::PARAM_INT);
            $stmtCheck->bindValue(':nota', $data['nota'] ?? null, PDO::PARAM_STR);
            $stmtCheck->bindValue(':created_at', $createdAt, PDO::PARAM_STR);
            $stmtCheck->execute();
            $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if ($existing && isset($existing['id'])) {
                file_put_contents(__DIR__ . '/../../../logs/debug_training_applications.log', "\nRegistro já existe: ".print_r($existing, true), FILE_APPEND);
                return $existing['id']; // Já existe, não insere novamente
            }
            $sql = 'INSERT INTO adms_training_applications (
                        adms_user_id, adms_training_id, data_realizacao, data_avaliacao, data_agendada, instrutor_nome, instrutor_email, instructor_user_id, real_instructor_nome, real_instructor_email, aplicado_por, nota, observacoes, status, created_at, updated_at
                    ) VALUES (
                        :adms_user_id, :adms_training_id, :data_realizacao, :data_avaliacao, :data_agendada, :instrutor_nome, :instrutor_email, :instructor_user_id, :real_instructor_nome, :real_instructor_email, :aplicado_por, :nota, :observacoes, :status, :created_at, NOW()
                    )';
            file_put_contents(__DIR__ . '/../../../logs/debug_training_applications.log', "\nSQL: ".$sql.PHP_EOL, FILE_APPEND);
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':adms_user_id', $data['adms_user_id'], PDO::PARAM_INT);
            $stmt->bindValue(':adms_training_id', $data['adms_training_id'], PDO::PARAM_INT);
            $stmt->bindValue(':data_realizacao', $data['data_realizacao'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':data_avaliacao', $data['data_avaliacao'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':data_agendada', $data['data_agendada'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':instrutor_nome', $data['instrutor_nome'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':instrutor_email', $data['instrutor_email'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':instructor_user_id', $data['instructor_user_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':real_instructor_nome', $data['real_instructor_nome'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':real_instructor_email', $data['real_instructor_email'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':aplicado_por', $data['aplicado_por'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':nota', $data['nota'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':observacoes', $data['observacoes'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':status', $data['status'] ?? 'agendado', PDO::PARAM_STR);
            $stmt->bindValue(':created_at', $createdAt, PDO::PARAM_STR);
            // Log de debug dos parâmetros
            file_put_contents(__DIR__ . '/../../../logs/debug_training_applications.log', "\nPARAMS: ".print_r([
                ':adms_user_id' => $data['adms_user_id'],
                ':adms_training_id' => $data['adms_training_id'],
                ':data_realizacao' => $data['data_realizacao'] ?? null,
                ':data_avaliacao' => $data['data_avaliacao'] ?? null,
                ':data_agendada' => $data['data_agendada'] ?? null,
                ':instrutor_nome' => $data['instrutor_nome'] ?? null,
                ':instrutor_email' => $data['instrutor_email'] ?? null,
                ':instructor_user_id' => $data['instructor_user_id'] ?? null,
                ':real_instructor_nome' => $data['real_instructor_nome'] ?? null,
                ':real_instructor_email' => $data['real_instructor_email'] ?? null,
                ':aplicado_por' => $data['aplicado_por'] ?? null,
                ':nota' => $data['nota'] ?? null,
                ':observacoes' => $data['observacoes'] ?? null,
                ':status' => $data['status'] ?? 'agendado',
                ':created_at' => $createdAt,
            ], true), FILE_APPEND);
            $conn = $this->getConnection();
            $transacaoPropria = !$conn->inTransaction();
            if ($transacaoPropria) {
                $conn->beginTransaction();
            }
            $executeResult = $stmt->execute();
            
            error_log("Execute result: " . ($executeResult ? 'TRUE' : 'FALSE'));
            
            if (!$executeResult) {
                $errorInfo = $stmt->errorInfo();
                error_log("⚠️ ERRO SQL: " . print_r($errorInfo, true));
                throw new Exception("Erro SQL: " . ($errorInfo[2] ?? 'Desconhecido'));
            }
            
            $novoId = $this->getConnection()->lastInsertId();
            error_log("Last Insert ID: " . $novoId);
            
            file_put_contents(__DIR__ . '/../../../logs/debug_training_applications.log', "\nNovo ID: ".$novoId.PHP_EOL, FILE_APPEND);
            
            // Log de inserção
            if ($novoId) {
                $dadosDepois = [
                    'id' => $novoId,
                    'adms_user_id' => $data['adms_user_id'],
                    'adms_training_id' => $data['adms_training_id'],
                    'data_realizacao' => $data['data_realizacao'] ?? null,
                    'data_avaliacao' => $data['data_avaliacao'] ?? null,
                    'data_agendada' => $data['data_agendada'] ?? null,
                    'instrutor_nome' => $data['instrutor_nome'] ?? null,
                    'instrutor_email' => $data['instrutor_email'] ?? null,
                    'instructor_user_id' => $data['instructor_user_id'] ?? null,
                    'real_instructor_nome' => $data['real_instructor_nome'] ?? null,
                    'real_instructor_email' => $data['real_instructor_email'] ?? null,
                    'aplicado_por' => $data['aplicado_por'] ?? null,
                    'nota' => $data['nota'] ?? null,
                    'observacoes' => $data['observacoes'] ?? null,
                    'status' => $data['status'] ?? 'agendado',
                    'created_at' => $data['created_at'] ?? date('Y-m-d H:i:s'),
                ];
                \App\adms\Models\Services\LogAlteracaoService::registrarAlteracao(
                    'adms_training_applications',
                    (int) $novoId,
                    (int) ($_SESSION['user_id'] ?? 0),
                    'insert',
                    [],
                    $dadosDepois
                );
            }
            if ($transacaoPropria && $conn->inTransaction()) {
                $conn->commit();
            }
            return $novoId;
        } catch (Exception $e) {
            if (isset($transacaoPropria, $conn) && $transacaoPropria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            GenerateLog::generateLog("error", "Aplicação de treinamento não cadastrada.", [
                'user_id' => $data['adms_user_id'] ?? '',
                'training_id' => $data['adms_training_id'] ?? '',
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Atualiza um registro de aplicação/agendamento
     */
    public function update(int $id, array $data): bool
    {
        try {
            // Captura os dados antigos antes da alteração
            $dadosAntes = $this->getById($id);
            $motivoCodigo = trim((string) ($data['motivo_codigo'] ?? ''));
            $motivoTexto = trim((string) ($data['motivo_texto'] ?? ''));
            unset($data['motivo_codigo'], $data['motivo_texto']);
            $conn = $this->getConnection();
            $transacaoPropria = !$conn->inTransaction();
            if ($transacaoPropria) {
                $conn->beginTransaction();
            }
            
            $sql = 'UPDATE adms_training_applications SET
                        data_realizacao = :data_realizacao,
                        data_avaliacao = :data_avaliacao,
                        data_agendada = :data_agendada,
                        instrutor_nome = :instrutor_nome,
                        instrutor_email = :instrutor_email,
                        instructor_user_id = :instructor_user_id,
                        real_instructor_nome = :real_instructor_nome,
                        real_instructor_email = :real_instructor_email,
                        aplicado_por = :aplicado_por,
                        nota = :nota,
                        observacoes = :observacoes,
                        status = :status,
                        updated_at = NOW()
                    WHERE id = :id';
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':data_realizacao', $data['data_realizacao'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':data_avaliacao', $data['data_avaliacao'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':data_agendada', $data['data_agendada'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':instrutor_nome', $data['instrutor_nome'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':instrutor_email', $data['instrutor_email'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':instructor_user_id', $data['instructor_user_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':real_instructor_nome', $data['real_instructor_nome'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':real_instructor_email', $data['real_instructor_email'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':aplicado_por', $data['aplicado_por'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':nota', $data['nota'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':observacoes', $data['observacoes'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':status', $data['status'] ?? 'agendado', PDO::PARAM_STR);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $result = $stmt->execute();
            
            // Se atualização bem-sucedida, registra o log de alteração
            if ($result && $dadosAntes) {
                $dadosDepois = [
                    'id' => $id,
                    'adms_user_id' => $dadosAntes['adms_user_id'],
                    'adms_training_id' => $dadosAntes['adms_training_id'],
                    'data_realizacao' => $data['data_realizacao'] ?? null,
                    'data_avaliacao' => $data['data_avaliacao'] ?? null,
                    'data_agendada' => $data['data_agendada'] ?? null,
                    'instrutor_nome' => $data['instrutor_nome'] ?? null,
                    'instrutor_email' => $data['instrutor_email'] ?? null,
                    'instructor_user_id' => $data['instructor_user_id'] ?? null,
                    'real_instructor_nome' => $data['real_instructor_nome'] ?? null,
                    'real_instructor_email' => $data['real_instructor_email'] ?? null,
                    'aplicado_por' => $data['aplicado_por'] ?? null,
                    'nota' => $data['nota'] ?? null,
                    'observacoes' => $data['observacoes'] ?? null,
                    'status' => $data['status'] ?? 'agendado',
                ];
                $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
                \App\adms\Models\Services\LogAlteracaoService::registrarAlteracao(
                    'adms_training_applications',
                    $id,
                    $usuarioId,
                    'update',
                    $dadosAntes,
                    $dadosDepois
                );
                if ($motivoCodigo !== '' && $motivoTexto !== '') {
                    (new LogJustificativasRepository())->vincularAoUltimoLog(
                        'adms_training_applications',
                        $id,
                        $usuarioId,
                        LogJustificativasRepository::textoMotivo($motivoCodigo, $motivoTexto)
                    );
                }
            }
            if ($transacaoPropria && $conn->inTransaction()) {
                $conn->commit();
            }
            return $result;
        } catch (Exception $e) {
            if (isset($transacaoPropria, $conn) && $transacaoPropria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            GenerateLog::generateLog("error", "Aplicação de treinamento não editada.", [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Busca o histórico de aplicações/agendamentos de um usuário para um treinamento
     */
    public function getHistory(int $userId, int $trainingId): array
    {
        $sql = 'SELECT * FROM adms_training_applications WHERE adms_user_id = ? AND adms_training_id = ? ORDER BY data_realizacao DESC, data_agendada DESC, id DESC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $trainingId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Busca o histórico de aplicações/agendamentos de um usuário para um treinamento após uma data específica
     */
    public function getHistoryAfter(int $userId, int $trainingId, ?string $dataVinculo): array
    {
        $sql = 'SELECT * FROM adms_training_applications WHERE adms_user_id = ? AND adms_training_id = ?';
        $params = [$userId, $trainingId];
        if ($dataVinculo) {
            $sql .= ' AND created_at >= ?';
            $params[] = $dataVinculo;
        }
        $sql .= ' ORDER BY data_realizacao DESC, data_agendada DESC, id DESC';
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $i => $param) {
            $stmt->bindValue($i+1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retorna o ID de uma aplicação concluída com a mesma data de realização.
     */
    public function findCompletedApplicationId(int $userId, int $trainingId, string $dataRealizacao): ?int
    {
        $sql = 'SELECT id FROM adms_training_applications
                WHERE adms_user_id = :user_id
                  AND adms_training_id = :training_id
                  AND status = \'concluido\'
                  AND data_realizacao = :data_realizacao
                ORDER BY id DESC
                LIMIT 1';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':training_id', $trainingId, PDO::PARAM_INT);
        $stmt->bindValue(':data_realizacao', $dataRealizacao, PDO::PARAM_STR);
        $stmt->execute();
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    /**
     * Última aplicação concluída de um colaborador para um treinamento.
     */
    public function getLatestCompletedApplication(int $userId, int $trainingId): ?array
    {
        $sql = 'SELECT * FROM adms_training_applications
                WHERE adms_user_id = :user_id
                  AND adms_training_id = :training_id
                  AND status = \'concluido\'
                ORDER BY data_realizacao DESC, id DESC
                LIMIT 1';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':training_id', $trainingId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Busca um registro específico pelo id
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT * FROM adms_training_applications WHERE id = ?';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(1, $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Retorna as aplicações mais recentes
     */
    public function getRecentApplications(int $limit = 10): array
    {
        $sql = 'SELECT 
                    ta.*,
                    u.name as user_name,
                    t.nome as training_name,
                    t.codigo as training_code
                FROM adms_training_applications ta
                INNER JOIN adms_users u ON u.id = ta.adms_user_id
                INNER JOIN adms_trainings t ON t.id = ta.adms_training_id
                ORDER BY ta.created_at DESC
                LIMIT ?';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Aplicações de treino no período: realizadas (data_realizacao) ou pendentes/agendadas sem realização com data_agendada ou cadastro no período.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForPeopleReportsByPeriod(string $periodStart, string $periodEnd): array
    {
        // SQL simplificado: sem comparar DATE a '' (strict SQL); placeholders posicionais (compatível com qualquer EMULATE_PREPARES).
        $sql = 'SELECT
                    ta.id,
                    ta.status,
                    ta.data_realizacao,
                    ta.data_agendada,
                    ta.created_at,
                    ta.nota,
                    u.id AS user_id,
                    u.name AS user_name,
                    d.name AS department_name,
                    p.name AS position_name,
                    t.id AS training_id,
                    t.nome AS training_name,
                    t.codigo AS training_code,
                    t.versao AS training_version
                FROM adms_training_applications ta
                INNER JOIN adms_users u ON u.id = ta.adms_user_id
                LEFT JOIN adms_departments d ON d.id = u.user_department_id
                LEFT JOIN adms_positions p ON p.id = u.user_position_id
                INNER JOIN adms_trainings t ON t.id = ta.adms_training_id
                WHERE (
                    (ta.data_realizacao IS NOT NULL AND DATE(ta.data_realizacao) BETWEEN ? AND ?)
                    OR (
                        ta.data_realizacao IS NULL
                        AND LOWER(COALESCE(ta.status, \'\')) NOT IN (\'concluido\', \'concluído\')
                        AND (
                            (ta.data_agendada IS NOT NULL AND DATE(ta.data_agendada) BETWEEN ? AND ?)
                            OR (ta.data_agendada IS NULL AND DATE(ta.created_at) BETWEEN ? AND ?)
                        )
                    )
                )
                ORDER BY
                    u.name ASC,
                    u.id ASC,
                    CASE WHEN ta.data_realizacao IS NOT NULL THEN 0 ELSE 1 END,
                    COALESCE(ta.data_realizacao, ta.data_agendada, ta.created_at) DESC,
                    ta.id DESC';

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(1, $periodStart, PDO::PARAM_STR);
        $stmt->bindValue(2, $periodEnd, PDO::PARAM_STR);
        $stmt->bindValue(3, $periodStart, PDO::PARAM_STR);
        $stmt->bindValue(4, $periodEnd, PDO::PARAM_STR);
        $stmt->bindValue(5, $periodStart, PDO::PARAM_STR);
        $stmt->bindValue(6, $periodEnd, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as $k => $row) {
            $rows[$k]['report_row_type'] = !empty($row['data_realizacao']) ? 'realizado' : 'pendente';
        }

        return $rows;
    }

    /**
     * Busca conclusões do colaborador em um treinamento com a mesma data de realização.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findCompletedByUserTrainingAndDate(int $userId, int $trainingId, ?string $dataRealizacao): array
    {
        if ($dataRealizacao === null || $dataRealizacao === '') {
            return [];
        }

        $sql = 'SELECT *
                FROM adms_training_applications
                WHERE adms_user_id = :user_id
                  AND adms_training_id = :training_id
                  AND status = \'concluido\'
                  AND data_realizacao = :data_realizacao
                ORDER BY id DESC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':training_id', $trainingId, PDO::PARAM_INT);
        $stmt->bindValue(':data_realizacao', $dataRealizacao, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Conta outras aplicações concluídas do mesmo colaborador/treinamento.
     */
    public function countOtherCompletedApplications(int $excludeId, int $userId, int $trainingId): int
    {
        $sql = 'SELECT COUNT(*) FROM adms_training_applications
                WHERE adms_user_id = :user_id
                  AND adms_training_id = :training_id
                  AND status = \'concluido\'
                  AND id != :exclude_id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':training_id', $trainingId, PDO::PARAM_INT);
        $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        $stmt->execute();

        return (int)($stmt->fetchColumn() ?: 0);
    }

    /**
     * Exclui uma aplicação de treinamento com registro de auditoria.
     */
    public function delete(int $id, string $motivoCodigo = '', string $motivoTexto = ''): bool
    {
        $conn = $this->getConnection();
        $transacaoPropria = !$conn->inTransaction();
        try {
            $dadosAntes = $this->getById($id);
            if (!$dadosAntes) {
                return false;
            }
            if ($transacaoPropria) {
                $conn->beginTransaction();
            }

            $sql = 'DELETE FROM adms_training_applications WHERE id = :id LIMIT 1';
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $result = $stmt->execute();

            if ($result) {
                $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
                \App\adms\Models\Services\LogAlteracaoService::registrarAlteracao(
                    'adms_training_applications',
                    $id,
                    $usuarioId,
                    'delete',
                    $dadosAntes,
                    []
                );
                if (trim($motivoCodigo) !== '' && trim($motivoTexto) !== '') {
                    (new LogJustificativasRepository())->vincularAoUltimoLog(
                        'adms_training_applications',
                        $id,
                        $usuarioId,
                        LogJustificativasRepository::textoMotivo($motivoCodigo, $motivoTexto)
                    );
                }
            }
            if ($transacaoPropria && $conn->inTransaction()) {
                $conn->commit();
            }

            return $result;
        } catch (Exception $e) {
            if ($transacaoPropria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            GenerateLog::generateLog('error', 'Aplicação de treinamento não excluída.', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
} 