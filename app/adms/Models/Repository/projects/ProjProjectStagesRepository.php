<?php

namespace App\adms\Models\Repository\projects;

use App\adms\Models\Services\DbConnection;
use App\adms\Models\Services\LogAlteracaoService;
use App\adms\Helpers\GenerateLog;
use PDO;
use Exception;

class ProjProjectStagesRepository extends DbConnection
{
    /**
     * Retorna todas as etapas de um projeto, com informações auxiliares.
     *
     * @param int $projectId
     * @return array
     */
    public function getByProject(int $projectId): array
    {
        if ($projectId <= 0) {
            return [];
        }

        $sql = "SELECT 
                    s.id,
                    s.project_id,
                    s.stage_id,
                    s.name,
                    s.activity,
                    s.description,
                    s.sequence,
                    s.is_cost_stage,
                    s.status,
                    s.percent_complete,
                    s.start_date,
                    s.expected_end_date,
                    s.end_date,
                    s.completed,
                    s.responsible_user_id,
                    s.depends_on_stage_id,
                    u.name AS responsible_name
                FROM proj_project_stages s
                LEFT JOIN adms_users u ON u.id = s.responsible_user_id
                WHERE s.project_id = :project_id
                ORDER BY s.sequence ASC, s.start_date ASC, s.id ASC";

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Grava as etapas do projeto sem trocar o identificador das que já existem.
     *
     * Linha com `id` deste projeto é atualizada. Linha sem `id` é incluída.
     * Etapa que saiu da lista é excluída. Comentário e tarefa permanecem na etapa
     * cujo id foi mantido.
     *
     * `depends_on_index` aponta para `slot` (índice do formulário) quando a linha
     * traz `slot`; caso contrário, para a posição no array.
     *
     * @param int   $projectId
     * @param array $lines
     * @return bool
     */
    public function replaceForProject(int $projectId, array $lines): bool
    {
        if ($projectId <= 0) {
            return false;
        }

        $conn = $this->getConnection();

        try {
            $stagesBefore = $this->fetchProjectStagesRaw($projectId);
            $currentById = [];
            foreach ($stagesBefore as $row) {
                $currentById[(int) $row['id']] = $row;
            }

            $conn->beginTransaction();

            $clear = $conn->prepare(
                'UPDATE proj_project_stages SET depends_on_stage_id = NULL WHERE project_id = :project_id'
            );
            $clear->bindValue(':project_id', $projectId, PDO::PARAM_INT);
            $clear->execute();

            $persisted = [];
            $kept = [];
            foreach ($lines as $idx => $line) {
                $name = trim((string) ($line['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $key = array_key_exists('slot', $line) ? (int) $line['slot'] : (int) $idx;
                $existingId = (int) ($line['id'] ?? 0);
                if ($existingId > 0 && isset($currentById[$existingId]) && !isset($kept[$existingId])) {
                    $this->updateStage($conn, $existingId, $line, $currentById[$existingId]);
                    $persisted[$key] = $existingId;
                    $kept[$existingId] = true;
                    continue;
                }
                $newId = $this->insertStage($conn, $projectId, $line);
                if ($newId > 0) {
                    $persisted[$key] = $newId;
                    $kept[$newId] = true;
                }
            }

            if ($kept === []) {
                $stmtDelete = $conn->prepare('DELETE FROM proj_project_stages WHERE project_id = :project_id');
                $stmtDelete->bindValue(':project_id', $projectId, PDO::PARAM_INT);
                $stmtDelete->execute();
            } else {
                $placeholders = implode(',', array_fill(0, count($kept), '?'));
                $stmtDelete = $conn->prepare(
                    "DELETE FROM proj_project_stages WHERE project_id = ? AND id NOT IN ({$placeholders})"
                );
                $bindIndex = 1;
                $stmtDelete->bindValue($bindIndex++, $projectId, PDO::PARAM_INT);
                foreach (array_keys($kept) as $keptId) {
                    $stmtDelete->bindValue($bindIndex++, (int) $keptId, PDO::PARAM_INT);
                }
                $stmtDelete->execute();
            }

            if ($persisted !== []) {
                $stmtDep = $conn->prepare(
                    'UPDATE proj_project_stages SET depends_on_stage_id = :dep_id WHERE id = :id AND project_id = :project_id'
                );
                foreach ($lines as $idx => $line) {
                    $key = array_key_exists('slot', $line) ? (int) $line['slot'] : (int) $idx;
                    $depKey = isset($line['depends_on_index']) && $line['depends_on_index'] !== '' && $line['depends_on_index'] !== null
                        ? (int) $line['depends_on_index'] : null;
                    $myId = $persisted[$key] ?? 0;
                    $depId = $depKey === null ? 0 : (int) ($persisted[$depKey] ?? 0);
                    if ($myId <= 0 || $depId <= 0 || $depId === $myId) {
                        continue;
                    }
                    $stmtDep->bindValue(':dep_id', $depId, PDO::PARAM_INT);
                    $stmtDep->bindValue(':id', $myId, PDO::PARAM_INT);
                    $stmtDep->bindValue(':project_id', $projectId, PDO::PARAM_INT);
                    $stmtDep->execute();
                }
            }

            $conn->commit();

            $stagesAfter = $this->fetchProjectStagesRaw($projectId);
            $encBefore = json_encode($stagesBefore, JSON_UNESCAPED_UNICODE);
            $encAfter = json_encode($stagesAfter, JSON_UNESCAPED_UNICODE);
            if ($encBefore !== $encAfter) {
                $usuarioId = (int) ($_SESSION['user_id'] ?? 1);
                LogAlteracaoService::registrarAlteracao(
                    'proj_projects',
                    $projectId,
                    $usuarioId,
                    'UPDATE',
                    ['project_stages_snapshot' => $encBefore],
                    ['project_stages_snapshot' => $encAfter]
                );
            }

            return true;
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            GenerateLog::generateLog('error', 'Falha ao salvar etapas do projeto', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @param array<string, mixed> $line
     * @param array<string, mixed> $current
     */
    private function updateStage(PDO $conn, int $id, array $line, array $current): void
    {
        $sql = 'UPDATE proj_project_stages SET
                    stage_id = :stage_id,
                    name = :name,
                    activity = :activity,
                    description = :description,
                    sequence = :sequence,
                    is_cost_stage = :is_cost_stage,
                    status = :status,
                    percent_complete = :percent_complete,
                    start_date = :start_date,
                    expected_end_date = :expected_end_date,
                    end_date = :end_date,
                    completed = :completed,
                    responsible_user_id = :responsible_user_id,
                    depends_on_stage_id = NULL
                WHERE id = :id';
        $stmt = $conn->prepare($sql);
        $this->bindStageLine($stmt, $line, $current);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * @param array<string, mixed> $line
     */
    private function insertStage(PDO $conn, int $projectId, array $line): int
    {
        $sql = 'INSERT INTO proj_project_stages (
                    project_id, stage_id, name, activity, description, sequence,
                    is_cost_stage, status, percent_complete, start_date, expected_end_date,
                    end_date, completed, responsible_user_id, depends_on_stage_id, created_at
                ) VALUES (
                    :project_id, :stage_id, :name, :activity, :description, :sequence,
                    :is_cost_stage, :status, :percent_complete, :start_date, :expected_end_date,
                    :end_date, :completed, :responsible_user_id, NULL, :created_at
                )';
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $this->bindStageLine($stmt, $line, null);
        $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
        $stmt->execute();

        return (int) $conn->lastInsertId();
    }

    /**
     * @param array<string, mixed> $line
     * @param array<string, mixed>|null $current
     */
    private function bindStageLine(\PDOStatement $stmt, array $line, ?array $current): void
    {
        $catalogId = !empty($line['stage_id']) ? (int) $line['stage_id'] : 0;
        $responsibleId = !empty($line['responsible_user_id']) ? (int) $line['responsible_user_id'] : 0;
        $isCost = $current !== null
            ? (!empty($current['is_cost_stage']) ? 1 : 0)
            : (!empty($line['is_cost_stage']) ? 1 : 0);
        $percent = $current !== null
            ? (float) ($current['percent_complete'] ?? 0)
            : (float) ($line['percent_complete'] ?? 0);

        $stmt->bindValue(':stage_id', $catalogId > 0 ? $catalogId : null, $catalogId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':name', trim((string) ($line['name'] ?? '')));
        $stmt->bindValue(':activity', $line['activity'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':description', $line['description'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':sequence', (int) ($line['sequence'] ?? 1), PDO::PARAM_INT);
        $stmt->bindValue(':is_cost_stage', $isCost, PDO::PARAM_INT);
        $stmt->bindValue(':status', $line['status'] ?? 'NAO_INICIADO');
        $stmt->bindValue(':percent_complete', $percent);
        $stmt->bindValue(':start_date', $line['start_date'] ?? null);
        $stmt->bindValue(':expected_end_date', $line['expected_end_date'] ?? null);
        $stmt->bindValue(':end_date', $line['end_date'] ?? null);
        $stmt->bindValue(':completed', !empty($line['completed']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':responsible_user_id', $responsibleId > 0 ? $responsibleId : null, $responsibleId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchProjectStagesRaw(int $projectId): array
    {
        if ($projectId <= 0) {
            return [];
        }
        $stmt = $this->getConnection()->prepare(
            'SELECT * FROM proj_project_stages WHERE project_id = :project_id ORDER BY sequence ASC, id ASC'
        );
        $stmt->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

