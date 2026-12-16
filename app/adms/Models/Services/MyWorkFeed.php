<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

use App\adms\Helpers\ProjTaskHelper;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use PDO;
use Throwable;

/**
 * Reúne, em leitura, o que está no nome de um usuário.
 * Quem não tem registro numa origem simplesmente não recebe linhas dela.
 */
class MyWorkFeed extends DbConnection
{
    private const PER_SOURCE = 80;

    /** @var array<string, bool> */
    private array $tables = [];

    /**
     * @return array{items: list<array<string, mixed>>, sources: list<string>}
     */
    public function forUser(int $userId): array
    {
        if ($userId <= 0) {
            return ['items' => [], 'sources' => []];
        }

        $buckets = [
            $this->fromTasks($userId),
            $this->fromFollowed($userId),
            $this->fromProjectStages($userId),
            $this->fromCrm($userId),
            $this->fromSstPlans($userId),
            $this->fromSstCorrective($userId),
            $this->fromSstInspections($userId),
            $this->fromPdi($userId),
            $this->fromStrategicPlans($userId),
            $this->fromActionPlans($userId),
            $this->fromChecklist('rh_onboarding_itens', 'rh_onboarding_planos', 'rh_onboarding_plano_id', 'onboarding', 'Onboarding', 'rh-onboarding-view/', $userId),
            $this->fromChecklist('rh_offboarding_itens', 'rh_offboarding_planos', 'rh_offboarding_plano_id', 'offboarding', 'Offboarding', 'rh-offboardings-view/', $userId),
            $this->fromRoomRequests($userId),
            $this->fromTrainings($userId),
        ];

        $items = [];
        $sources = [];
        foreach ($buckets as $bucket) {
            if ($bucket['items'] === []) {
                continue;
            }
            $sources[] = $bucket['label'];
            foreach ($bucket['items'] as $item) {
                $items[] = $item;
            }
        }

        return ['items' => $items, 'sources' => $sources];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromTasks(int $userId): array
    {
        $items = [];
        try {
            $rows = (new ProjTasksRepository())->listMine($userId);
        } catch (Throwable) {
            $rows = [];
        }
        foreach (array_slice($rows, 0, self::PER_SOURCE) as $task) {
            $status = (string) ($task['status'] ?? '');
            $context = trim((string) ($task['department_name'] ?? ''));
            $project = trim((string) ($task['project_name'] ?? ''));
            if ($project !== '') {
                $context = $context === '' ? $project : $context . ' · ' . $project;
            }
            $items[] = $this->item(
                'tarefa',
                'Tarefa',
                (string) ($task['title'] ?? ''),
                $context,
                (string) ($task['due_date'] ?? ''),
                ProjTaskHelper::status($status),
                ProjTaskHelper::priority((string) ($task['priority'] ?? '')),
                !ProjTaskHelper::isOpen($status),
                'update-task/' . (int) $task['id'],
                (int) $task['id']
            );
        }

        return ['label' => 'Tarefa', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromFollowed(int $userId): array
    {
        $items = [];
        try {
            $rows = (new ProjTasksRepository())->listFollowed($userId);
        } catch (Throwable) {
            $rows = [];
        }
        foreach ($rows as $task) {
            $status = (string) ($task['status'] ?? '');
            $items[] = $this->item(
                'seguindo',
                'Seguindo',
                (string) ($task['title'] ?? ''),
                (string) ($task['department_name'] ?? ''),
                (string) ($task['due_date'] ?? ''),
                ProjTaskHelper::status($status),
                ProjTaskHelper::priority((string) ($task['priority'] ?? '')),
                !ProjTaskHelper::isOpen($status),
                'update-task/' . (int) $task['id'],
                (int) $task['id']
            );
        }

        return ['label' => 'Seguindo', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromProjectStages(int $userId): array
    {
        $rows = $this->select(
            'proj_project_stages',
            'SELECT s.name, s.activity, s.status, s.completed, s.expected_end_date, p.id AS project_id, p.name AS project_name
             FROM proj_project_stages s
             INNER JOIN proj_projects p ON p.id = s.project_id
             WHERE s.responsible_user_id = :uid
             ORDER BY CASE WHEN s.completed = 1 OR s.status IN (\'CONCLUIDO\',\'CANCELADO\') THEN 1 ELSE 0 END,
                      s.expected_end_date IS NULL, s.expected_end_date ASC, s.id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $labels = [
            'NAO_INICIADO' => 'Não iniciado',
            'EM_ANDAMENTO' => 'Em andamento',
            'EM_VALIDACAO' => 'Em validação',
            'AGUARDANDO_APROVACAO' => 'Aguardando aprovação',
            'BLOQUEADO' => 'Bloqueado',
            'CONCLUIDO' => 'Concluído',
            'CANCELADO' => 'Cancelado',
        ];
        $items = [];
        foreach ($rows as $row) {
            $status = strtoupper((string) ($row['status'] ?? ''));
            $closed = !empty($row['completed']) || in_array($status, ['CONCLUIDO', 'CANCELADO'], true);
            $activity = trim((string) ($row['activity'] ?? ''));
            $project = trim((string) ($row['project_name'] ?? ''));
            $context = $project;
            if ($activity !== '') {
                $context = $project === '' ? $activity : $project . ' · ' . $activity;
            }
            $items[] = $this->item(
                'etapa',
                'Etapa de projeto',
                (string) ($row['name'] ?? ''),
                $context,
                (string) ($row['expected_end_date'] ?? ''),
                $labels[$status] ?? $status,
                '',
                $closed,
                'update-project/' . (int) $row['project_id'] . '?tab=etapas'
            );
        }

        return ['label' => 'Etapa de projeto', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromCrm(int $userId): array
    {
        $rows = $this->select(
            'crm_activities',
            'SELECT id, title, status, priority, scheduled_date, type
             FROM crm_activities
             WHERE responsible_user_id = :uid
             ORDER BY CASE WHEN status IN (\'Concluída\',\'Cancelada\') THEN 1 ELSE 0 END,
                      scheduled_date IS NULL, scheduled_date ASC, id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $types = [
            'call' => 'Ligação',
            'email' => 'E-mail',
            'meeting' => 'Reunião',
            'task' => 'Tarefa',
            'note' => 'Nota',
        ];
        $items = [];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $items[] = $this->item(
                'crm',
                'CRM',
                (string) ($row['title'] ?? ''),
                $types[(string) ($row['type'] ?? '')] ?? '',
                (string) ($row['scheduled_date'] ?? ''),
                $status,
                (string) ($row['priority'] ?? ''),
                $this->isClosed($status),
                'crm-view-activity/' . (int) $row['id']
            );
        }

        return ['label' => 'CRM', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromSstPlans(int $userId): array
    {
        $rows = $this->select(
            'adms_sst_planos_acao',
            'SELECT id, titulo, status, prazo
             FROM adms_sst_planos_acao
             WHERE responsavel_adms_user_id = :uid
             ORDER BY CASE WHEN status IN (\'Concluído\',\'Cancelado\') THEN 1 ELSE 0 END,
                      prazo IS NULL, prazo ASC, id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->item(
                'sst',
                'SST',
                (string) ($row['titulo'] ?? ''),
                'Plano de ação',
                (string) ($row['prazo'] ?? ''),
                (string) ($row['status'] ?? ''),
                '',
                $this->isClosed((string) ($row['status'] ?? '')),
                'sst-update-plano-acao/' . (int) $row['id']
            );
        }

        return ['label' => 'SST', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromSstCorrective(int $userId): array
    {
        $rows = $this->select(
            'adms_sst_equipamento_acoes_corretivas',
            'SELECT id, titulo, status, prazo
             FROM adms_sst_equipamento_acoes_corretivas
             WHERE responsavel_adms_user_id = :uid
             ORDER BY CASE WHEN status IN (\'Concluído\',\'Cancelado\') THEN 1 ELSE 0 END,
                      prazo IS NULL, prazo ASC, id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->item(
                'sst_acao',
                'SST equipamento',
                (string) ($row['titulo'] ?? ''),
                'Ação corretiva',
                (string) ($row['prazo'] ?? ''),
                (string) ($row['status'] ?? ''),
                '',
                $this->isClosed((string) ($row['status'] ?? '')),
                'sst-update-equipamento-acao-corretiva/' . (int) $row['id']
            );
        }

        return ['label' => 'SST equipamento', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromSstInspections(int $userId): array
    {
        $items = [];
        if ($this->tableExists('adms_sst_inspecoes')) {
            $inspections = $this->select(
                'adms_sst_inspecoes',
                'SELECT id, titulo, status, data_inspecao
                 FROM adms_sst_inspecoes
                 WHERE inspetor_adms_user_id = :uid
                 ORDER BY CASE WHEN status = \'Encerrada\' THEN 1 ELSE 0 END,
                          data_inspecao IS NULL, data_inspecao ASC, id DESC
                 LIMIT ' . self::PER_SOURCE,
                $userId
            );
            foreach ($inspections as $row) {
                $items[] = $this->item(
                    'sst_inspecao',
                    'Inspeção SST',
                    (string) ($row['titulo'] ?? ''),
                    'Inspeção',
                    (string) ($row['data_inspecao'] ?? ''),
                    (string) ($row['status'] ?? ''),
                    '',
                    $this->isClosed((string) ($row['status'] ?? '')) || (string) ($row['status'] ?? '') === 'Encerrada',
                    'sst-update-inspecao/' . (int) $row['id']
                );
            }
        }
        if ($this->tableExists('adms_sst_inspecao_itens') && $this->tableExists('adms_sst_inspecoes')) {
            $actions = $this->select(
                'adms_sst_inspecao_itens',
                'SELECT i.id, i.descricao, i.status, i.prazo, i.adms_sst_inspecao_id, n.titulo
                 FROM adms_sst_inspecao_itens i
                 INNER JOIN adms_sst_inspecoes n ON n.id = i.adms_sst_inspecao_id
                 WHERE i.responsavel_adms_user_id = :uid
                 ORDER BY CASE WHEN i.status = \'Concluído\' THEN 1 ELSE 0 END,
                          i.prazo IS NULL, i.prazo ASC, i.id DESC
                 LIMIT ' . self::PER_SOURCE,
                $userId
            );
            foreach ($actions as $row) {
                $title = trim((string) ($row['descricao'] ?? ''));
                if (mb_strlen($title) > 140) {
                    $title = mb_substr($title, 0, 137) . '...';
                }
                $items[] = $this->item(
                    'sst_inspecao_item',
                    'Inspeção SST',
                    $title,
                    (string) ($row['titulo'] ?? 'Item da inspeção'),
                    (string) ($row['prazo'] ?? ''),
                    (string) ($row['status'] ?? ''),
                    '',
                    $this->isClosed((string) ($row['status'] ?? '')),
                    'sst-update-inspecao/' . (int) $row['adms_sst_inspecao_id']
                );
            }
        }

        return ['label' => 'Inspeção SST', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromPdi(int $userId): array
    {
        if (!$this->tableExists('adms_pdi_actions') || !$this->tableExists('adms_pdi_plans')) {
            return ['label' => 'PDI', 'items' => []];
        }
        $rows = $this->select(
            'adms_pdi_actions',
            'SELECT a.title, a.status, a.end_date, a.priority, p.id AS plan_id, p.title AS plan_title
             FROM adms_pdi_actions a
             INNER JOIN adms_pdi_plans p ON p.id = a.pdi_plan_id
             WHERE p.user_id = :uid
             ORDER BY CASE WHEN a.status IN (\'completed\',\'cancelled\') THEN 1 ELSE 0 END,
                      a.end_date IS NULL, a.end_date ASC, a.id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $statusLabels = [
            'pending' => 'Pendente',
            'in_progress' => 'Em andamento',
            'completed' => 'Concluída',
            'cancelled' => 'Cancelada',
        ];
        $priorityLabels = ['low' => 'Baixa', 'medium' => 'Média', 'high' => 'Alta'];
        $items = [];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $items[] = $this->item(
                'pdi',
                'PDI',
                (string) ($row['title'] ?? ''),
                (string) ($row['plan_title'] ?? ''),
                (string) ($row['end_date'] ?? ''),
                $statusLabels[$status] ?? $status,
                $priorityLabels[(string) ($row['priority'] ?? '')] ?? '',
                $this->isClosed($status),
                'view-pdi-plan/' . (int) $row['plan_id']
            );
        }

        return ['label' => 'PDI', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromStrategicPlans(int $userId): array
    {
        $rows = $this->select(
            'adms_strategic_plans',
            'SELECT id, title, status, end_date, completed
             FROM adms_strategic_plans
             WHERE responsible_id = :uid
             ORDER BY CASE WHEN completed = 1 OR status = \'Concluído\' THEN 1 ELSE 0 END,
                      end_date IS NULL, end_date ASC, id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $items = [];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $items[] = $this->item(
                'estrategico',
                'Plano estratégico',
                (string) ($row['title'] ?? ''),
                '',
                (string) ($row['end_date'] ?? ''),
                $status,
                '',
                !empty($row['completed']) || $this->isClosed($status),
                'view-strategic-plan/' . (int) $row['id']
            );
        }

        return ['label' => 'Plano estratégico', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromActionPlans(int $userId): array
    {
        if (!$this->tableExists('adms_action_plans')) {
            return ['label' => 'Plano de ação', 'items' => []];
        }
        $name = $this->userName($userId);
        $where = 'created_by = :uid';
        $extra = [];
        if ($name !== '') {
            $where .= ' OR LOWER(TRIM(who)) = LOWER(TRIM(:name))';
            $extra[':name'] = $name;
        }
        $rows = $this->select(
            'adms_action_plans',
            'SELECT id, what, objective, status, when_end, who, created_by
             FROM adms_action_plans
             WHERE ' . $where . '
             ORDER BY CASE WHEN LOWER(status) IN (\'completed\',\'done\',\'concluido\',\'concluído\',\'cancelled\',\'canceled\',\'cancelado\') THEN 1 ELSE 0 END,
                      when_end IS NULL, when_end ASC, id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId,
            $extra
        );
        $items = [];
        foreach ($rows as $row) {
            $title = trim((string) ($row['what'] ?? ''));
            if ($title === '') {
                $title = trim((string) ($row['objective'] ?? ''));
            }
            $items[] = $this->item(
                'acao',
                'Plano de ação',
                $title,
                trim((string) ($row['objective'] ?? '')),
                (string) ($row['when_end'] ?? ''),
                (string) ($row['status'] ?? ''),
                '',
                $this->isClosed((string) ($row['status'] ?? '')),
                null
            );
        }

        return ['label' => 'Plano de ação', 'items' => $items];
    }

    /**
     * Checklist de onboarding ou offboarding de quem abriu o plano.
     *
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromChecklist(
        string $itemTable,
        string $planTable,
        string $planColumn,
        string $source,
        string $label,
        string $hrefPrefix,
        int $userId
    ): array {
        if (!$this->tableExists($itemTable) || !$this->tableExists($planTable)) {
            return ['label' => $label, 'items' => []];
        }
        $dueColumn = $planTable === 'rh_onboarding_planos' ? 'p.data_limite' : 'p.data_prevista';
        $rows = $this->select(
            $itemTable,
            "SELECT i.titulo, i.status, p.id AS plano_id, {$dueColumn} AS due_date, u.name AS pessoa
             FROM {$itemTable} i
             INNER JOIN {$planTable} p ON p.id = i.{$planColumn}
             LEFT JOIN adms_users u ON u.id = p.adms_user_id
             WHERE p.created_by_user_id = :uid
               AND p.status <> 'cancelado'
             ORDER BY CASE WHEN i.status IN (\'concluido\',\'dispensado\') THEN 1 ELSE 0 END,
                      due_date IS NULL, due_date ASC, i.id DESC
             LIMIT " . self::PER_SOURCE,
            $userId
        );
        $labels = [
            'pendente' => 'Pendente',
            'em_andamento' => 'Em andamento',
            'concluido' => 'Concluído',
            'dispensado' => 'Dispensado',
        ];
        $items = [];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $pessoa = trim((string) ($row['pessoa'] ?? ''));
            $items[] = $this->item(
                $source,
                $label,
                (string) ($row['titulo'] ?? ''),
                $pessoa,
                (string) ($row['due_date'] ?? ''),
                $labels[$status] ?? $status,
                '',
                in_array($status, ['concluido', 'dispensado'], true),
                $hrefPrefix . (int) $row['plano_id']
            );
        }

        return ['label' => $label, 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromRoomRequests(int $userId): array
    {
        if (!$this->tableExists('adms_booking_additional_requests') || !$this->tableExists('adms_room_bookings')) {
            return ['label' => 'Reserva de sala', 'items' => []];
        }
        $rows = $this->select(
            'adms_booking_additional_requests',
            'SELECT r.id, r.request_type, r.request_description, r.status, r.booking_id, b.title, b.start_datetime
             FROM adms_booking_additional_requests r
             INNER JOIN adms_room_bookings b ON b.id = r.booking_id
             WHERE r.responsible_user_id = :uid
             ORDER BY CASE WHEN r.status IN (\'attended\',\'cancelled\') THEN 1 ELSE 0 END,
                      b.start_datetime ASC, r.id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $statusLabels = [
            'pending' => 'Pendente',
            'in_preparation' => 'Em preparo',
            'attended' => 'Atendida',
            'cancelled' => 'Cancelada',
        ];
        $items = [];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $title = trim((string) ($row['request_description'] ?? ''));
            if ($title === '') {
                $title = trim((string) ($row['request_type'] ?? 'Solicitação da reserva'));
            }
            if (mb_strlen($title) > 140) {
                $title = mb_substr($title, 0, 137) . '...';
            }
            $items[] = $this->item(
                'sala',
                'Reserva de sala',
                $title,
                (string) ($row['title'] ?? ''),
                (string) ($row['start_datetime'] ?? ''),
                $statusLabels[$status] ?? $status,
                '',
                $this->isClosed($status),
                'view-booking/' . (int) $row['booking_id']
            );
        }

        return ['label' => 'Reserva de sala', 'items' => $items];
    }

    /**
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private function fromTrainings(int $userId): array
    {
        if (!$this->tableExists('adms_training_users') || !$this->tableExists('adms_trainings')) {
            return ['label' => 'Treinamento', 'items' => []];
        }
        $rows = $this->select(
            'adms_training_users',
            'SELECT tu.status, tu.data_agendada, tu.data_limite_primeiro_treinamento, t.nome
             FROM adms_training_users tu
             INNER JOIN adms_trainings t ON t.id = tu.adms_training_id
             WHERE tu.adms_user_id = :uid
             ORDER BY CASE WHEN tu.status IN (\'concluido\',\'cancelado\') THEN 1 ELSE 0 END,
                      COALESCE(tu.data_agendada, tu.data_limite_primeiro_treinamento) IS NULL,
                      COALESCE(tu.data_agendada, tu.data_limite_primeiro_treinamento) ASC,
                      tu.id DESC
             LIMIT ' . self::PER_SOURCE,
            $userId
        );
        $statusLabels = [
            'pendente' => 'Pendente',
            'agendado' => 'Agendado',
            'vencido' => 'Vencido',
            'concluido' => 'Concluído',
            'cancelado' => 'Cancelado',
        ];
        $items = [];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $due = (string) ($row['data_agendada'] ?? '');
            if ($due === '') {
                $due = (string) ($row['data_limite_primeiro_treinamento'] ?? '');
            }
            $items[] = $this->item(
                'treinamento',
                'Treinamento',
                (string) ($row['nome'] ?? ''),
                '',
                $due,
                $statusLabels[$status] ?? $status,
                '',
                in_array($status, ['concluido', 'cancelado'], true),
                'list-training-status'
            );
        }

        return ['label' => 'Treinamento', 'items' => $items];
    }

    /**
     * @param array<string, scalar|null> $extra
     * @return list<array<string, mixed>>
     */
    private function select(string $table, string $sql, int $userId, array $extra = []): array
    {
        if (!$this->tableExists($table)) {
            return [];
        }
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            foreach ($extra as $name => $value) {
                $stmt->bindValue($name, $value);
            }
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    private function tableExists(string $table): bool
    {
        if (isset($this->tables[$table])) {
            return $this->tables[$table];
        }
        if (!preg_match('/^[a-z0-9_]+$/', $table)) {
            return $this->tables[$table] = false;
        }
        try {
            $stmt = $this->getConnection()->query('SHOW TABLES LIKE ' . $this->getConnection()->quote($table));
            $this->tables[$table] = (bool) ($stmt && $stmt->fetchColumn());
        } catch (Throwable) {
            $this->tables[$table] = false;
        }

        return $this->tables[$table];
    }

    private function userName(int $userId): string
    {
        try {
            $stmt = $this->getConnection()->prepare('SELECT name FROM adms_users WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $name = $stmt->fetchColumn();

            return is_string($name) ? $name : '';
        } catch (Throwable) {
            return '';
        }
    }

    private function isClosed(string $status): bool
    {
        $status = mb_strtolower(trim($status));

        return in_array($status, [
            'concluída', 'concluido', 'concluído', 'completed', 'done', 'finished', 'attended', 'encerrada',
            'cancelada', 'cancelado', 'cancelled', 'canceled', 'dispensado',
        ], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function item(
        string $source,
        string $sourceLabel,
        string $title,
        string $context,
        string $due,
        string $statusLabel,
        string $priorityLabel,
        bool $closed,
        ?string $href,
        ?int $taskId = null
    ): array {
        $due = trim($due);
        if ($due !== '' && str_starts_with($due, '0000')) {
            $due = '';
        }
        if (strlen($due) >= 10) {
            $due = substr($due, 0, 10);
        }

        return [
            'source' => $source,
            'source_label' => $sourceLabel,
            'title' => $title !== '' ? $title : $sourceLabel,
            'context' => $context,
            'due_date' => $due,
            'status_label' => $statusLabel,
            'priority_label' => $priorityLabel,
            'closed' => $closed,
            'href' => $href,
            'task_id' => $taskId,
        ];
    }
}
