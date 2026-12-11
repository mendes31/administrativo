<?php

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use PDO;
use Exception;

class LogAlteracoesRepository extends DbConnection
{
    public function getAll($pagina = 1, $perPage = 10, $filtros = [], $orderBy = 'id', $orderDirection = 'DESC')
    {
        $offset = ($pagina - 1) * $perPage;
        $where = [];
        $params = [];
        
        // Se há filtro por identificador, buscar IDs correspondentes primeiro
        if (!empty($filtros['identificador'])) {
            $idsFiltrados = $this->buscarIdsPorIdentificador($filtros['identificador']);
            if (empty($idsFiltrados)) {
                return []; // Nenhum resultado encontrado
            }
            $where[] = 'log.id IN (' . implode(',', $idsFiltrados) . ')';
        }
        
        if (!empty($filtros['tabela'])) {
            $where[] = 'log.tabela LIKE :tabela';
            $params[':tabela'] = '%' . $filtros['tabela'] . '%';
        }
        if (!empty($filtros['objeto_id'])) {
            // Igualdade exata: LIKE com % incluía substrings (ex.: filtro "1" retornava objeto_id 18).
            $where[] = 'log.objeto_id = :objeto_id';
            $params[':objeto_id'] = (string) $filtros['objeto_id'];
        }
        if (!empty($filtros['usuario_id'])) {
            $where[] = 'log.usuario_id = :usuario_id';
            $params[':usuario_id'] = $filtros['usuario_id'];
        }
        if (!empty($filtros['usuario_nome'])) {
            $where[] = 'usr.name LIKE :usuario_nome';
            $params[':usuario_nome'] = '%' . $filtros['usuario_nome'] . '%';
        }
        if (!empty($filtros['data_inicio'])) {
            $where[] = 'log.data_alteracao >= :data_inicio';
            $params[':data_inicio'] = $filtros['data_inicio'] . ' 00:00:00';
        }
        if (!empty($filtros['data_fim'])) {
            $where[] = 'log.data_alteracao <= :data_fim';
            $params[':data_fim'] = $filtros['data_fim'] . ' 23:59:59';
        }
        if (!empty($filtros['tipo'])) {
            $where[] = 'log.tipo_operacao = :tipo';
            $params[':tipo'] = $filtros['tipo'];
        }
        if (!empty($filtros['strategic_plan_context'])) {
            $spId = (int) $filtros['strategic_plan_context'];
            if ($spId > 0) {
                $where[] = '((log.tabela = \'adms_strategic_plans\' AND log.objeto_id = :sp_ctx_plan) OR (log.tabela = \'adms_strategic_plan_observations\' AND log.objeto_id IN (SELECT id FROM adms_strategic_plan_observations WHERE strategic_plan_id = :sp_ctx_obs_plan)))';
                $params[':sp_ctx_plan'] = $spId;
                $params[':sp_ctx_obs_plan'] = $spId;
            }
        }
        if (!empty($filtros['inventory_item_context'])) {
            $iid = (int) $filtros['inventory_item_context'];
            if ($iid > 0) {
                $where[] = '((log.tabela = \'inv_items\' AND log.objeto_id = :inv_ctx_item) OR (log.tabela = \'inv_item_bom\' AND log.objeto_id = :inv_ctx_bom) OR (log.tabela = \'inv_item_operations\' AND log.objeto_id = :inv_ctx_ops) OR (log.tabela = \'inv_balances\' AND log.objeto_id IN (SELECT id FROM inv_balances WHERE inv_item_id = :inv_ctx_bal)) OR (log.tabela = \'inv_movements\' AND log.objeto_id IN (SELECT DISTINCT inv_movement_id FROM inv_movement_items WHERE inv_item_id = :inv_ctx_mov)))';
                $params[':inv_ctx_item'] = $iid;
                $params[':inv_ctx_bom'] = $iid;
                $params[':inv_ctx_ops'] = $iid;
                $params[':inv_ctx_bal'] = $iid;
                $params[':inv_ctx_mov'] = $iid;
            }
        }

        $sql = 'SELECT log.*, usr.name as usuario_nome FROM adms_log_alteracoes log LEFT JOIN adms_users usr ON log.usuario_id = usr.id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        
        // Mapear campos de ordenação para nomes corretos da tabela
        $orderByMap = [
            'id' => 'log.id',
            'tabela' => 'log.tabela',
            'objeto_id' => 'log.objeto_id',
            'usuario_nome' => 'usr.name',
            'data_alteracao' => 'log.data_alteracao',
            'tipo_operacao' => 'log.tipo_operacao',
            'ip' => 'log.ip',
            'hostname' => 'log.hostname'
        ];
        
        $orderField = $orderByMap[$orderBy] ?? 'log.id';
        $sql .= ' ORDER BY ' . $orderField . ' ' . strtoupper($orderDirection) . ' LIMIT :limit OFFSET :offset';
        
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Buscar identificador principal de cada registro
        foreach ($logs as &$log) {
            $identificador = '-';
            try {
                switch ($log['tabela']) {
                    case 'adms_users':
                        $repo = new \App\adms\Models\Repository\UsersRepository();
                        $user = $repo->getUser((int)$log['objeto_id']);
                        $identificador = $user && !empty($user['name']) ? $user['name'] : $log['objeto_id'];
                        break;
                    case 'adms_customer':
                        $repo = new \App\adms\Models\Repository\CustomerRepository();
                        $customer = $repo->getCustomer((int)$log['objeto_id']);
                        $identificador = $customer && !empty($customer['card_name']) ? $customer['card_name'] : $log['objeto_id'];
                        break;
                    case 'adms_departments':
                        $repo = new \App\adms\Models\Repository\DepartmentsRepository();
                        $dep = $repo->getDepartment((int)$log['objeto_id']);
                        $identificador = $dep && !empty($dep['name']) ? $dep['name'] : $log['objeto_id'];
                        break;
                    case 'adms_pay':
                        $repo = new \App\adms\Models\Repository\PayRepository();
                        $pay = $repo->getPay((int)$log['objeto_id']);
                        if ($pay) {
                            // Nota-Parcela-Fornecedor
                            $identificador = ($pay['num_doc'] ?? '') . '-' . ($pay['installment_number'] ?? '') . '-' . ($pay['description'] ?? '');
                            $identificador = trim($identificador, '-');
                        } else {
                            $identificador = $log['objeto_id'];
                        }
                        break;
                    case 'adms_receive':
                        $repo = new \App\adms\Models\Repository\ReceiptsRepository();
                        $rec = $repo->getReceive((int)$log['objeto_id']);
                        if ($rec) {
                            $identificador = ($rec['num_doc'] ?? '') . '-' . ($rec['installment_number'] ?? '') . '-' . ($rec['description'] ?? '');
                            $identificador = trim($identificador, '-');
                        } else {
                            $identificador = $log['objeto_id'];
                        }
                        break;
                    case 'adms_training_users':
                        if ((int) $log['objeto_id'] === 0) {
                            $identificador = 'Recálculo automático de status';
                            break;
                        }
                        $repo = new \App\adms\Models\Repository\TrainingUsersRepository();
                        $rel = $repo->getById((int)$log['objeto_id']);
                        if ($rel && isset($rel['adms_user_id'], $rel['adms_training_id'])) {
                            $userRepo = new \App\adms\Models\Repository\UsersRepository();
                            $trainingRepo = new \App\adms\Models\Repository\TrainingsRepository();
                            $user = $userRepo->getUser((int)$rel['adms_user_id']);
                            $training = $trainingRepo->getTraining((int)$rel['adms_training_id']);
                            $nomeUsuario = is_array($user) ? trim((string) ($user['name'] ?? '')) : '';
                            $nomeTreinamento = is_array($training) ? trim((string) ($training['nome'] ?? '')) : '';
                            if ($nomeUsuario !== '' && $nomeTreinamento !== '') {
                                $identificador = $nomeUsuario . ' — ' . $nomeTreinamento;
                            } elseif ($nomeUsuario !== '') {
                                $identificador = $nomeUsuario;
                            } else {
                                $identificador = (string) $log['objeto_id'];
                            }
                        } else {
                            $identificador = $log['objeto_id'];
                        }
                        break;
                    case 'adms_trainings':
                        $repo = new \App\adms\Models\Repository\TrainingsRepository();
                        $training = $repo->getTraining((int)$log['objeto_id']);
                        $identificador = is_array($training) && !empty($training['nome']) ? $training['nome'] : $log['objeto_id'];
                        break;
                    case 'adms_movements':
                        // Buscar o registro de movimentação
                        $movRepo = new \App\adms\Models\Repository\FinancialMovementsRepository();
                        $mov = $movRepo->getMovementById((int)$log['objeto_id']);
                        if ($mov && isset($mov['movement'], $mov['movement_id'])) {
                            if ($mov['movement'] === 'Conta à Pagar') {
                                $payRepo = new \App\adms\Models\Repository\PayRepository();
                                $pay = $payRepo->getPay((int)$mov['movement_id']);
                                if ($pay) {
                                    $identificador = ($pay['num_doc'] ?? '') . '-' . ($pay['installment_number'] ?? '') . '-' . ($pay['description'] ?? '');
                                    $identificador = trim($identificador, '-');
                                } else {
                                    $identificador = $mov['movement_id'];
                                }
                            } elseif ($mov['movement'] === 'Conta à Receber') {
                                $recRepo = new \App\adms\Models\Repository\ReceiptsRepository();
                                $rec = $recRepo->getReceive((int)$mov['movement_id']);
                                if ($rec) {
                                    $identificador = ($rec['num_doc'] ?? '') . '-' . ($rec['installment_number'] ?? '') . '-' . ($rec['description'] ?? '');
                                    $identificador = trim($identificador, '-');
                                } else {
                                    $identificador = $mov['movement_id'];
                                }
                            } else {
                                $identificador = $mov['movement_id'];
                            }
                        } else {
                            $identificador = $log['objeto_id'];
                        }
                        break;
                    case 'inv_item_bom':
                    case 'inv_item_operations':
                        $invItRepo = new \App\adms\Models\Repository\inventory\InvItemsRepository();
                        $invIt = $invItRepo->getOne((int) $log['objeto_id']);
                        $identificador = $invIt && !empty($invIt['description'])
                            ? ('Item #' . $log['objeto_id'] . ': ' . $invIt['description'])
                            : (string) $log['objeto_id'];
                        break;
                    case 'inv_balances':
                        $balRepo = new \App\adms\Models\Repository\inventory\InvBalancesRepository();
                        $bRow = $balRepo->getBalanceRowById((int) $log['objeto_id']);
                        $identificador = is_array($bRow)
                            ? ('Saldo item ' . ($bRow['inv_item_id'] ?? '') . ' / balanço #' . $log['objeto_id'])
                            : (string) $log['objeto_id'];
                        break;
                    case 'inv_movements':
                        $identificador = 'Movimento estoque #' . $log['objeto_id'];
                        break;
                    case 'adms_dashboard_reports':
                    case 'adms_dashboard_relationships':
                        $dashRepo = new DashboardsRepository();
                        $dash = $dashRepo->getById((int) $log['objeto_id']);
                        $suffix = $log['tabela'] === 'adms_dashboard_reports' ? 'relatórios no dashboard' : 'relações entre relatórios';
                        $identificador = $dash && !empty($dash['name'])
                            ? ($dash['name'] . ' · ' . $suffix)
                            : ('Dashboard #' . $log['objeto_id'] . ' · ' . $suffix);
                        break;
                    case 'adms_dynamic_report_shared_users':
                        $drRepo = new DynamicReportsRepository();
                        $dr = $drRepo->getById((int) $log['objeto_id']);
                        $identificador = $dr && !empty($dr['name'])
                            ? ($dr['name'] . ' · partilhas')
                            : ('Relatório #' . $log['objeto_id'] . ' · partilhas');
                        break;
                    case 'adms_kpi_widgets':
                        $kpiRepo = new KpiDashboardRepository();
                        $did = $kpiRepo->findWidgetDashboardId((int) $log['objeto_id']);
                        $kdash = $did !== null ? $kpiRepo->findById($did) : null;
                        $identificador = $kdash && !empty($kdash['name'])
                            ? ($kdash['name'] . ' · widget #' . $log['objeto_id'])
                            : ('Widget KPI #' . $log['objeto_id']);
                        break;
                    // Adicione outros cases específicos conforme necessário
                    default:
                        // Tenta buscar dinamicamente um campo textual comum
                        $identificador = $this->getIdentificadorGenerico($log['tabela'], (int)$log['objeto_id']);
                        if ($identificador === '-' || empty($identificador)) {
                            $identificador = $log['objeto_id'];
                        }
                }
            } catch (\Throwable $e) {
                $identificador = $log['objeto_id'];
            }
            $log['identificador'] = $identificador;
        }
        unset($log);
        return $logs;
    }

    /**
     * Busca IDs de logs que correspondem ao filtro de identificador
     */
    private function buscarIdsPorIdentificador(string $termo): array
    {
        $ids = [];
        $sql = 'SELECT id, tabela, objeto_id FROM adms_log_alteracoes ORDER BY data_alteracao DESC';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($logs as $log) {
            $identificador = $this->getIdentificadorParaLog($log);
            if (stripos($identificador, $termo) !== false) {
                $ids[] = $log['id'];
            }
        }

        return $ids;
    }

    /**
     * Obtém o identificador para um log específico
     */
    private function getIdentificadorParaLog(array $log): string
    {
        $identificador = '-';
        try {
            switch ($log['tabela']) {
                case 'adms_users':
                    $repo = new \App\adms\Models\Repository\UsersRepository();
                    $user = $repo->getUser((int)$log['objeto_id']);
                    $identificador = $user && !empty($user['name']) ? $user['name'] : $log['objeto_id'];
                    break;
                case 'adms_customer':
                    $repo = new \App\adms\Models\Repository\CustomerRepository();
                    $customer = $repo->getCustomer((int)$log['objeto_id']);
                    $identificador = $customer && !empty($customer['card_name']) ? $customer['card_name'] : $log['objeto_id'];
                    break;
                case 'adms_departments':
                    $repo = new \App\adms\Models\Repository\DepartmentsRepository();
                    $dep = $repo->getDepartment((int)$log['objeto_id']);
                    $identificador = $dep && !empty($dep['name']) ? $dep['name'] : $log['objeto_id'];
                    break;
                case 'adms_pay':
                    $repo = new \App\adms\Models\Repository\PayRepository();
                    $pay = $repo->getPay((int)$log['objeto_id']);
                    if ($pay) {
                        $identificador = ($pay['num_doc'] ?? '') . '-' . ($pay['installment_number'] ?? '') . '-' . ($pay['description'] ?? '');
                        $identificador = trim($identificador, '-');
                    } else {
                        $identificador = $log['objeto_id'];
                    }
                    break;
                case 'adms_receive':
                    $repo = new \App\adms\Models\Repository\ReceiptsRepository();
                    $rec = $repo->getReceive((int)$log['objeto_id']);
                    if ($rec) {
                        $identificador = ($rec['num_doc'] ?? '') . '-' . ($rec['installment_number'] ?? '') . '-' . ($rec['description'] ?? '');
                        $identificador = trim($identificador, '-');
                    } else {
                        $identificador = $log['objeto_id'];
                    }
                    break;
                case 'adms_training_users':
                    if ((int) $log['objeto_id'] === 0) {
                        $identificador = 'Recálculo automático de status';
                        break;
                    }
                    $repo = new \App\adms\Models\Repository\TrainingUsersRepository();
                    $rel = $repo->getById((int)$log['objeto_id']);
                    if ($rel && isset($rel['adms_user_id'], $rel['adms_training_id'])) {
                        $userRepo = new \App\adms\Models\Repository\UsersRepository();
                        $trainingRepo = new \App\adms\Models\Repository\TrainingsRepository();
                        $user = $userRepo->getUser((int)$rel['adms_user_id']);
                        $training = $trainingRepo->getTraining((int)$rel['adms_training_id']);
                        $nomeUsuario = is_array($user) ? trim((string) ($user['name'] ?? '')) : '';
                        $nomeTreinamento = is_array($training) ? trim((string) ($training['nome'] ?? '')) : '';
                        if ($nomeUsuario !== '' && $nomeTreinamento !== '') {
                            $identificador = $nomeUsuario . ' — ' . $nomeTreinamento;
                        } elseif ($nomeUsuario !== '') {
                            $identificador = $nomeUsuario;
                        } else {
                            $identificador = (string) $log['objeto_id'];
                        }
                    } else {
                        $identificador = $log['objeto_id'];
                    }
                    break;
                case 'adms_trainings':
                    $repo = new \App\adms\Models\Repository\TrainingsRepository();
                    $training = $repo->getTraining((int)$log['objeto_id']);
                    $identificador = is_array($training) && !empty($training['nome']) ? $training['nome'] : $log['objeto_id'];
                    break;
                case 'adms_movements':
                    $movRepo = new \App\adms\Models\Repository\FinancialMovementsRepository();
                    $mov = $movRepo->getMovementById((int)$log['objeto_id']);
                    if ($mov && isset($mov['movement'], $mov['movement_id'])) {
                        if ($mov['movement'] === 'Conta à Pagar') {
                            $payRepo = new \App\adms\Models\Repository\PayRepository();
                            $pay = $payRepo->getPay((int)$mov['movement_id']);
                            if ($pay) {
                                $identificador = ($pay['num_doc'] ?? '') . '-' . ($pay['installment_number'] ?? '') . '-' . ($pay['description'] ?? '');
                                $identificador = trim($identificador, '-');
                            } else {
                                $identificador = $mov['movement_id'];
                            }
                        } elseif ($mov['movement'] === 'Conta à Receber') {
                            $recRepo = new \App\adms\Models\Repository\ReceiptsRepository();
                            $rec = $recRepo->getReceive((int)$mov['movement_id']);
                            if ($rec) {
                                $identificador = ($rec['num_doc'] ?? '') . '-' . ($rec['installment_number'] ?? '') . '-' . ($rec['description'] ?? '');
                                $identificador = trim($identificador, '-');
                            } else {
                                $identificador = $mov['movement_id'];
                            }
                        } else {
                            $identificador = $mov['movement_id'];
                        }
                    } else {
                        $identificador = $log['objeto_id'];
                    }
                    break;
                case 'inv_item_bom':
                case 'inv_item_operations':
                    $invItRepo2 = new \App\adms\Models\Repository\inventory\InvItemsRepository();
                    $invIt2 = $invItRepo2->getOne((int) $log['objeto_id']);
                    $identificador = $invIt2 && !empty($invIt2['description'])
                        ? ('Item #' . $log['objeto_id'] . ': ' . $invIt2['description'])
                        : (string) $log['objeto_id'];
                    break;
                case 'inv_balances':
                    $balRepo2 = new \App\adms\Models\Repository\inventory\InvBalancesRepository();
                    $bRow2 = $balRepo2->getBalanceRowById((int) $log['objeto_id']);
                    $identificador = is_array($bRow2)
                        ? ('Saldo item ' . ($bRow2['inv_item_id'] ?? '') . ' / balanço #' . $log['objeto_id'])
                        : (string) $log['objeto_id'];
                    break;
                case 'inv_movements':
                    $identificador = 'Movimento estoque #' . $log['objeto_id'];
                    break;
                case 'adms_dashboard_reports':
                case 'adms_dashboard_relationships':
                    $dashRepo2 = new DashboardsRepository();
                    $dash2 = $dashRepo2->getById((int) $log['objeto_id']);
                    $suffix2 = $log['tabela'] === 'adms_dashboard_reports' ? 'relatórios no dashboard' : 'relações entre relatórios';
                    $identificador = $dash2 && !empty($dash2['name'])
                        ? ($dash2['name'] . ' · ' . $suffix2)
                        : ('Dashboard #' . $log['objeto_id'] . ' · ' . $suffix2);
                    break;
                case 'adms_dynamic_report_shared_users':
                    $drRepo2 = new DynamicReportsRepository();
                    $dr2 = $drRepo2->getById((int) $log['objeto_id']);
                    $identificador = $dr2 && !empty($dr2['name'])
                        ? ($dr2['name'] . ' · partilhas')
                        : ('Relatório #' . $log['objeto_id'] . ' · partilhas');
                    break;
                case 'adms_kpi_widgets':
                    $kpiRepo2 = new KpiDashboardRepository();
                    $did2 = $kpiRepo2->findWidgetDashboardId((int) $log['objeto_id']);
                    $kdash2 = $did2 !== null ? $kpiRepo2->findById($did2) : null;
                    $identificador = $kdash2 && !empty($kdash2['name'])
                        ? ($kdash2['name'] . ' · widget #' . $log['objeto_id'])
                        : ('Widget KPI #' . $log['objeto_id']);
                    break;
                default:
                    $identificador = $this->getIdentificadorGenerico($log['tabela'], (int)$log['objeto_id']);
                    if ($identificador === '-' || empty($identificador)) {
                        $identificador = $log['objeto_id'];
                    }
            }
        } catch (\Throwable $e) {
            $identificador = $log['objeto_id'];
        }
        return $identificador;
    }

    /**
     * Instâncias de um cadastro, da mais antiga para a mais recente, no máximo $limite das últimas.
     *
     * @return array{total:int,linhas:array<int,array<string,mixed>>}
     */
    public function listarInstanciasDoObjeto(string $tabela, string $objetoId, int $limite = 200): array
    {
        $limite = max(1, min(200, $limite));
        $count = $this->getConnection()->prepare(
            'SELECT COUNT(*) FROM adms_log_alteracoes WHERE tabela = :tabela AND objeto_id = :objeto_id'
        );
        $count->bindValue(':tabela', $tabela);
        $count->bindValue(':objeto_id', $objetoId);
        $count->execute();
        $total = (int) $count->fetchColumn();
        if ($total === 0) {
            return ['total' => 0, 'linhas' => []];
        }

        $sql = 'SELECT log.id, log.objeto_id, log.usuario_id, log.data_alteracao, log.tipo_operacao,
                       usr.name AS usuario_nome
                FROM adms_log_alteracoes log
                LEFT JOIN adms_users usr ON usr.id = log.usuario_id
                WHERE log.tabela = :tabela AND log.objeto_id = :objeto_id
                ORDER BY log.data_alteracao DESC, log.id DESC
                LIMIT :limite';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':tabela', $tabela);
        $stmt->bindValue(':objeto_id', $objetoId);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        $linhas = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);

        return ['total' => $total, 'linhas' => $linhas];
    }

    /**
     * Data de criação gravada no próprio cadastro, quando a tabela tem created_at.
     */
    public function dataCriacaoDoCadastro(string $tabela, int $id): ?string
    {
        if ($id <= 0 || !preg_match('/^[a-z0-9_]{1,64}$/', $tabela)) {
            return null;
        }
        try {
            $coluna = $this->getConnection()->prepare(
                'SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND COLUMN_NAME = \'created_at\''
            );
            $coluna->bindValue(':tabela', $tabela);
            $coluna->execute();
            if (!$coluna->fetchColumn()) {
                return null;
            }
            $stmt = $this->getConnection()->prepare(
                'SELECT created_at FROM `' . $tabela . '` WHERE id = :id LIMIT 1'
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetchColumn();
            if (!is_string($data) || $data === '' || str_starts_with($data, '0000-00-00')) {
                return null;
            }

            return $data;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Nome de quem incluiu o cadastro, quando a tabela guarda created_by ou criado_por.
     */
    public function autorCriacaoDoCadastro(string $tabela, int $id): ?string
    {
        if ($id <= 0 || !preg_match('/^[a-z0-9_]{1,64}$/', $tabela)) {
            return null;
        }
        try {
            $coluna = $this->getConnection()->prepare(
                'SELECT COLUMN_NAME FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela
                   AND COLUMN_NAME IN (\'created_by\', \'criado_por\')
                 ORDER BY FIELD(COLUMN_NAME, \'created_by\', \'criado_por\')
                 LIMIT 1'
            );
            $coluna->bindValue(':tabela', $tabela);
            $coluna->execute();
            $nomeColuna = $coluna->fetchColumn();
            if (!is_string($nomeColuna) || $nomeColuna === '') {
                return null;
            }
            $stmt = $this->getConnection()->prepare(
                'SELECT c.`' . $nomeColuna . '` AS autor_id, u.name AS autor_nome
                 FROM `' . $tabela . '` c
                 LEFT JOIN adms_users u ON u.id = c.`' . $nomeColuna . '`
                 WHERE c.id = :id LIMIT 1'
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $linha = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($linha) || (int) ($linha['autor_id'] ?? 0) <= 0) {
                return null;
            }
            $nome = trim((string) ($linha['autor_nome'] ?? ''));

            return $nome !== '' ? $nome : 'Usuário ' . (int) $linha['autor_id'];
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getById(int $id): array|bool
    {
        $sql = 'SELECT log.*, usr.name as usuario_nome FROM adms_log_alteracoes log LEFT JOIN adms_users usr ON log.usuario_id = usr.id WHERE log.id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function insert(array $data): int|bool
    {
        try {
            $sql = 'INSERT INTO adms_log_alteracoes (tabela, objeto_id, usuario_id, data_alteracao, tipo_operacao, ip, hostname, user_agent, criado_por) VALUES (:tabela, :objeto_id, :usuario_id, :data_alteracao, :tipo_operacao, :ip, :hostname, :user_agent, :criado_por)';
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':tabela', $data['tabela']);
            $stmt->bindValue(':objeto_id', $data['objeto_id']);
            $stmt->bindValue(':usuario_id', $data['usuario_id']);
            $stmt->bindValue(':data_alteracao', $data['data_alteracao']);
            $stmt->bindValue(':tipo_operacao', $data['tipo_operacao']);
            $stmt->bindValue(':ip', $data['ip']);
            $stmt->bindValue(':hostname', $data['hostname'] ?? null);
            $stmt->bindValue(':user_agent', $data['user_agent']);
            $stmt->bindValue(':criado_por', $data['criado_por']);
            $stmt->execute();
            return $this->getConnection()->lastInsertId();
        } catch (Exception $e) {
            return false;
        }
    }

    public function countAll($filtros = [])
    {
        $where = [];
        $params = [];
        
        // Se há filtro por identificador, buscar IDs correspondentes primeiro
        if (!empty($filtros['identificador'])) {
            $idsFiltrados = $this->buscarIdsPorIdentificador($filtros['identificador']);
            if (empty($idsFiltrados)) {
                return 0; // Nenhum resultado encontrado
            }
            $where[] = 'id IN (' . implode(',', $idsFiltrados) . ')';
        }
        
        if (!empty($filtros['tabela'])) {
            $where[] = 'tabela LIKE :tabela';
            $params[':tabela'] = '%' . $filtros['tabela'] . '%';
        }
        if (!empty($filtros['objeto_id'])) {
            $where[] = 'objeto_id = :objeto_id';
            $params[':objeto_id'] = (string) $filtros['objeto_id'];
        }
        if (!empty($filtros['usuario_nome'])) {
            $where[] = 'usuario_id IN (SELECT id FROM adms_users WHERE name LIKE :usuario_nome)';
            $params[':usuario_nome'] = '%' . $filtros['usuario_nome'] . '%';
        }
        if (!empty($filtros['data_inicio'])) {
            $where[] = 'data_alteracao >= :data_inicio';
            $params[':data_inicio'] = $filtros['data_inicio'] . ' 00:00:00';
        }
        if (!empty($filtros['data_fim'])) {
            $where[] = 'data_alteracao <= :data_fim';
            $params[':data_fim'] = $filtros['data_fim'] . ' 23:59:59';
        }
        if (!empty($filtros['tipo'])) {
            $where[] = 'tipo_operacao = :tipo';
            $params[':tipo'] = $filtros['tipo'];
        }
        if (!empty($filtros['strategic_plan_context'])) {
            $spId = (int) $filtros['strategic_plan_context'];
            if ($spId > 0) {
                $where[] = '((tabela = \'adms_strategic_plans\' AND objeto_id = :sp_ctx_plan_c) OR (tabela = \'adms_strategic_plan_observations\' AND objeto_id IN (SELECT id FROM adms_strategic_plan_observations WHERE strategic_plan_id = :sp_ctx_obs_plan_c)))';
                $params[':sp_ctx_plan_c'] = $spId;
                $params[':sp_ctx_obs_plan_c'] = $spId;
            }
        }
        if (!empty($filtros['inventory_item_context'])) {
            $iid = (int) $filtros['inventory_item_context'];
            if ($iid > 0) {
                $where[] = '((tabela = \'inv_items\' AND objeto_id = :inv_ctx_item_c) OR (tabela = \'inv_item_bom\' AND objeto_id = :inv_ctx_bom_c) OR (tabela = \'inv_item_operations\' AND objeto_id = :inv_ctx_ops_c) OR (tabela = \'inv_balances\' AND objeto_id IN (SELECT id FROM inv_balances WHERE inv_item_id = :inv_ctx_bal_c)) OR (tabela = \'inv_movements\' AND objeto_id IN (SELECT DISTINCT inv_movement_id FROM inv_movement_items WHERE inv_item_id = :inv_ctx_mov_c)))';
                $params[':inv_ctx_item_c'] = $iid;
                $params[':inv_ctx_bom_c'] = $iid;
                $params[':inv_ctx_ops_c'] = $iid;
                $params[':inv_ctx_bal_c'] = $iid;
                $params[':inv_ctx_mov_c'] = $iid;
            }
        }
        $sql = 'SELECT COUNT(*) as total FROM adms_log_alteracoes';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($result['total'] ?? 0);
    }

    /**
     * Busca um campo identificador genérico para tabelas não mapeadas
     */
    private function getIdentificadorGenerico(string $tabela, int $id): string
    {
        $camposPossiveis = ['name', 'description', 'title', 'card_name', 'num_doc', 'email'];
        try {
            $sql = 'SELECT * FROM ' . $tabela . ' WHERE id = :id LIMIT 1';
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                foreach ($camposPossiveis as $campo) {
                    if (!empty($row[$campo])) {
                        return $row[$campo];
                    }
                }
                // Se não encontrar campo textual, retorna o ID
                return $row['id'] ?? '-';
            }
        } catch (\Throwable $e) {
            // ignora
        }
        return '-';
    }

    /**
     * Trava a última linha da cadeia até o fim da transação corrente.
     */
    public function bloquearUltimoHash(): ?string
    {
        $sql = 'SELECT row_hash FROM adms_log_alteracoes ORDER BY id DESC LIMIT 1 FOR UPDATE';
        $stmt = $this->getConnection()->query($sql);
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        if (!$row) {
            return null;
        }
        $hash = $row['row_hash'] ?? null;

        return ($hash !== null && $hash !== '') ? (string) $hash : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function inserirTrilha(array $data): int
    {
        $sql = 'INSERT INTO adms_log_alteracoes
            (tabela, objeto_id, usuario_id, data_alteracao, tipo_operacao, ip, hostname, user_agent, criado_por, prev_hash, row_hash)
            VALUES
            (:tabela, :objeto_id, :usuario_id, :data_alteracao, :tipo_operacao, :ip, :hostname, :user_agent, :criado_por, :prev_hash, :row_hash)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':tabela', $data['tabela']);
        $stmt->bindValue(':objeto_id', $data['objeto_id'], PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $data['usuario_id'], PDO::PARAM_INT);
        $stmt->bindValue(':data_alteracao', $data['data_alteracao']);
        $stmt->bindValue(':tipo_operacao', $data['tipo_operacao']);
        $stmt->bindValue(':ip', $data['ip']);
        $stmt->bindValue(':hostname', $data['hostname'] ?? null, ($data['hostname'] ?? null) === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $agent = $data['user_agent'] ?? null;
        $stmt->bindValue(':user_agent', $agent, $agent === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':criado_por', $data['criado_por'], PDO::PARAM_INT);
        $prev = $data['prev_hash'] ?? null;
        $stmt->bindValue(':prev_hash', $prev, $prev === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':row_hash', $data['row_hash']);
        $stmt->execute();

        return (int) $this->getConnection()->lastInsertId();
    }

    public function primeiraQuebraDeCadeia(): ?int
    {
        try {
            $stmt = $this->getConnection()->query(
                'SELECT id, row_hash FROM adms_log_alteracoes ORDER BY id DESC LIMIT 1'
            );
            $ultimo = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
            if (!$ultimo) {
                return null;
            }

            $maxId = (int) $ultimo['id'];
            $hashUltimo = (string) ($ultimo['row_hash'] ?? '');
            $cache = $this->lerCacheCadeia();
            $ate = (int) ($cache['checked_until_id'] ?? 0);

            if ($cache !== null && $ate === $maxId) {
                $quebra = $cache['quebra_id'] ?? null;

                return ($quebra === null || $quebra === '') ? null : (int) $quebra;
            }

            if ($cache !== null && $ate > 0 && $ate < $maxId && empty($cache['quebra_id'])) {
                $resultado = $this->varrerCadeiaDesde($ate, (string) ($cache['last_hash'] ?? ''));
            } elseif ($hashUltimo === '') {
                $resultado = [
                    'checked_until_id' => $maxId,
                    'last_hash' => '',
                    'quebra_id' => $maxId,
                    'checked_at' => time(),
                ];
            } else {
                $resultado = [
                    'checked_until_id' => $maxId,
                    'last_hash' => $hashUltimo,
                    'quebra_id' => null,
                    'checked_at' => time(),
                ];
            }

            $this->gravarCacheCadeia($resultado);
            $quebra = $resultado['quebra_id'] ?? null;

            return ($quebra === null || $quebra === '') ? null : (int) $quebra;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array{checked_until_id:int,last_hash:string,quebra_id:?int,checked_at:int}|null
     */
    private function lerCacheCadeia(): ?array
    {
        $arquivo = $this->arquivoCacheCadeia();
        if (!is_file($arquivo)) {
            return null;
        }
        $json = file_get_contents($arquivo);
        $dados = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($dados) || !isset($dados['checked_until_id'])) {
            return null;
        }

        return $dados;
    }

    /**
     * @param array{checked_until_id:int,last_hash:string,quebra_id:?int,checked_at:int} $dados
     */
    private function gravarCacheCadeia(array $dados): void
    {
        $arquivo = $this->arquivoCacheCadeia();
        $pasta = dirname($arquivo);
        if (!is_dir($pasta) && !@mkdir($pasta, 0775, true) && !is_dir($pasta)) {
            return;
        }
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }
        file_put_contents($arquivo, $json, LOCK_EX);
    }

    private function arquivoCacheCadeia(): string
    {
        return dirname(__DIR__, 4) . '/storage/cache/trilha_cadeia.json';
    }

    /**
     * @return array{checked_until_id:int,last_hash:string,quebra_id:?int,checked_at:int}
     */
    private function varrerCadeiaDesde(int $aposId, string $hashAnterior): array
    {
        $ultimoId = $aposId;
        $ultimoHash = $hashAnterior;

        while (true) {
            $stmt = $this->getConnection()->prepare(
                'SELECT id, prev_hash, row_hash FROM adms_log_alteracoes WHERE id > :id ORDER BY id ASC LIMIT 500'
            );
            $stmt->bindValue(':id', $ultimoId, PDO::PARAM_INT);
            $stmt->execute();
            $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($linhas === []) {
                break;
            }
            foreach ($linhas as $linha) {
                $id = (int) $linha['id'];
                $prev = $linha['prev_hash'] === null ? '' : (string) $linha['prev_hash'];
                $hash = (string) ($linha['row_hash'] ?? '');
                if ($hash === '' || $prev !== $ultimoHash) {
                    return [
                        'checked_until_id' => $ultimoId,
                        'last_hash' => $ultimoHash,
                        'quebra_id' => $id,
                        'checked_at' => time(),
                    ];
                }
                $ultimoId = $id;
                $ultimoHash = $hash;
            }
            if (count($linhas) < 500) {
                break;
            }
        }

        return [
            'checked_until_id' => $ultimoId,
            'last_hash' => $ultimoHash,
            'quebra_id' => null,
            'checked_at' => time(),
        ];
    }
} 