<?php

declare(strict_types=1);

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use App\adms\Models\Services\LogAlteracaoService;
use PDO;

class Rdc658ChecklistRepository extends DbConnection
{
    public const STATUSES = ['pendente', 'em_andamento', 'feito', 'dispensado'];

    /**
     * @return array{total:int,pendente:int,em_andamento:int,feito:int,dispensado:int,percent:int}
     */
    public function counts(): array
    {
        $sql = 'SELECT status, COUNT(*) AS qty FROM adms_rdc658_items GROUP BY status';
        $stmt = $this->getConnection()->query($sql);
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $counts = [
            'total' => 0,
            'pendente' => 0,
            'em_andamento' => 0,
            'feito' => 0,
            'dispensado' => 0,
            'percent' => 0,
        ];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $qty = (int) ($row['qty'] ?? 0);
            if (isset($counts[$status])) {
                $counts[$status] = $qty;
            }
            $counts['total'] += $qty;
        }
        $base = $counts['total'] - $counts['dispensado'];
        $counts['percent'] = $base > 0 ? (int) round(($counts['feito'] / $base) * 100) : 0;

        return $counts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listSections(): array
    {
        $sql = 'SELECT id, code, title, note, sort_order
                FROM adms_rdc658_sections
                ORDER BY sort_order ASC, id ASC';
        $stmt = $this->getConnection()->query($sql);

        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listItems(?string $sectionCode, ?string $status): array
    {
        $sql = 'SELECT i.id, i.section_id, i.code, i.title, i.status, i.evidence, i.sort_order, i.origin,
                       i.done_at, i.updated_by, i.updated_at,
                       s.code AS section_code, s.title AS section_title, s.note AS section_note, s.sort_order AS section_sort,
                       u.name AS updated_by_name
                FROM adms_rdc658_items i
                INNER JOIN adms_rdc658_sections s ON s.id = i.section_id
                LEFT JOIN adms_users u ON u.id = i.updated_by
                WHERE 1 = 1';
        $params = [];
        if ($sectionCode !== null && $sectionCode !== '') {
            $sql .= ' AND s.code = :section_code';
            $params['section_code'] = $sectionCode;
        }
        if ($status !== null && $status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND i.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY s.sort_order ASC, i.sort_order ASC, i.id ASC';

        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $sql = 'SELECT i.*, s.code AS section_code
                FROM adms_rdc658_items i
                INNER JOIN adms_rdc658_sections s ON s.id = i.section_id
                WHERE i.id = :id
                LIMIT 1';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @param array{title:string,status:string,evidence:?string} $data
     */
    public function update(int $id, array $data, int $userId): bool
    {
        $before = $this->find($id);
        if ($before === null) {
            return false;
        }

        $status = $data['status'];
        $wasDone = (string) ($before['status'] ?? '') === 'feito';
        $doneAt = $before['done_at'] ?? null;
        if ($status === 'feito' && !$wasDone) {
            $doneAt = date('Y-m-d H:i:s');
        } elseif ($status !== 'feito') {
            $doneAt = null;
        }

        $sql = 'UPDATE adms_rdc658_items
                SET title = :title,
                    status = :status,
                    evidence = :evidence,
                    done_at = :done_at,
                    updated_by = :updated_by,
                    updated_at = :updated_at
                WHERE id = :id';
        $now = date('Y-m-d H:i:s');
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':title', $data['title'], PDO::PARAM_STR);
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':evidence', $data['evidence'], $data['evidence'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':done_at', $doneAt, $doneAt === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':updated_by', $userId > 0 ? $userId : null, $userId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $ok = $stmt->execute();

        if ($ok && $userId > 0) {
            LogAlteracaoService::registrarAlteracao(
                'adms_rdc658_items',
                $id,
                $userId,
                'UPDATE',
                [
                    'title' => (string) ($before['title'] ?? ''),
                    'status' => (string) ($before['status'] ?? ''),
                    'evidence' => (string) ($before['evidence'] ?? ''),
                ],
                [
                    'title' => $data['title'],
                    'status' => $status,
                    'evidence' => (string) ($data['evidence'] ?? ''),
                ]
            );
        }

        return $ok;
    }

    /**
     * @param array{section_id?:int,section_code?:string,section_title?:string,code:string,title:string} $data
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function create(array $data, int $userId): array
    {
        $code = strtoupper(trim($data['code']));
        if ($code === '' || !preg_match('/^[A-Z0-9][A-Z0-9._-]{0,19}$/', $code)) {
            return ['ok' => false, 'error' => 'O código deve ter até 20 caracteres (letras, números, ponto, hífen ou sublinhado).'];
        }
        if ($this->codeExists($code)) {
            return ['ok' => false, 'error' => 'Já existe um item com o código ' . $code . '.'];
        }

        $title = trim($data['title']);
        if ($title === '') {
            return ['ok' => false, 'error' => 'Informe o texto do item.'];
        }

        $conn = $this->getConnection();
        $conn->beginTransaction();
        try {
            $sectionId = (int) ($data['section_id'] ?? 0);
            if ($sectionId <= 0) {
                $sectionCode = strtoupper(trim((string) ($data['section_code'] ?? '')));
                $sectionTitle = trim((string) ($data['section_title'] ?? ''));
                if ($sectionCode === '' || !preg_match('/^[A-Z0-9][A-Z0-9._-]{0,19}$/', $sectionCode)) {
                    $conn->rollBack();
                    return ['ok' => false, 'error' => 'Informe um código de seção válido.'];
                }
                if ($sectionTitle === '') {
                    $conn->rollBack();
                    return ['ok' => false, 'error' => 'Informe o nome da nova seção.'];
                }
                $existing = $this->findSectionByCode($sectionCode);
                if ($existing !== null) {
                    $sectionId = (int) $existing['id'];
                } else {
                    $sectionId = $this->insertSection($sectionCode, $sectionTitle);
                }
            } elseif ($this->findSectionById($sectionId) === null) {
                $conn->rollBack();
                return ['ok' => false, 'error' => 'Seção não encontrada.'];
            }

            $sort = $this->nextItemSort($sectionId);
            $now = date('Y-m-d H:i:s');
            $sql = 'INSERT INTO adms_rdc658_items
                        (section_id, code, title, status, evidence, sort_order, origin, updated_by, created_at, updated_at)
                    VALUES
                        (:section_id, :code, :title, :status, NULL, :sort_order, :origin, :updated_by, :created_at, :updated_at)';
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':section_id', $sectionId, PDO::PARAM_INT);
            $stmt->bindValue(':code', $code, PDO::PARAM_STR);
            $stmt->bindValue(':title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':status', 'pendente', PDO::PARAM_STR);
            $stmt->bindValue(':sort_order', $sort, PDO::PARAM_INT);
            $stmt->bindValue(':origin', 'manual', PDO::PARAM_STR);
            $stmt->bindValue(':updated_by', $userId > 0 ? $userId : null, $userId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
            $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
            $stmt->execute();
            $id = (int) $conn->lastInsertId();
            $conn->commit();
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            return ['ok' => false, 'error' => 'Não foi possível incluir o item.'];
        }

        if ($userId > 0 && $id > 0) {
            LogAlteracaoService::registrarAlteracao(
                'adms_rdc658_items',
                $id,
                $userId,
                'INSERT',
                [],
                ['code' => $code, 'title' => $title, 'status' => 'pendente']
            );
        }

        return ['ok' => true, 'id' => $id];
    }

    private function codeExists(string $code): bool
    {
        $stmt = $this->getConnection()->prepare('SELECT id FROM adms_rdc658_items WHERE code = :code LIMIT 1');
        $stmt->bindValue(':code', $code, PDO::PARAM_STR);
        $stmt->execute();

        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findSectionByCode(string $code): ?array
    {
        $stmt = $this->getConnection()->prepare('SELECT id, code, title FROM adms_rdc658_sections WHERE code = :code LIMIT 1');
        $stmt->bindValue(':code', $code, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findSectionById(int $id): ?array
    {
        $stmt = $this->getConnection()->prepare('SELECT id, code, title FROM adms_rdc658_sections WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function insertSection(string $code, string $title): int
    {
        $sortStmt = $this->getConnection()->query('SELECT COALESCE(MAX(sort_order), 0) + 10 AS next_sort FROM adms_rdc658_sections');
        $sort = (int) ($sortStmt ? $sortStmt->fetch(PDO::FETCH_ASSOC)['next_sort'] ?? 10 : 10);
        $now = date('Y-m-d H:i:s');
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO adms_rdc658_sections (code, title, note, sort_order, created_at, updated_at)
             VALUES (:code, :title, NULL, :sort_order, :created_at, :updated_at)'
        );
        $stmt->bindValue(':code', $code, PDO::PARAM_STR);
        $stmt->bindValue(':title', $title, PDO::PARAM_STR);
        $stmt->bindValue(':sort_order', $sort, PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $now, PDO::PARAM_STR);
        $stmt->bindValue(':updated_at', $now, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->getConnection()->lastInsertId();
    }

    private function nextItemSort(int $sectionId): int
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT COALESCE(MAX(sort_order), 0) + 10 AS next_sort FROM adms_rdc658_items WHERE section_id = :section_id'
        );
        $stmt->bindValue(':section_id', $sectionId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['next_sort'] ?? 10);
    }
}
