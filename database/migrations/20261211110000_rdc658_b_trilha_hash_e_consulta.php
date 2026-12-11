<?php

declare(strict_types=1);

use App\adms\Models\Services\LogAlteracaoService;
use Phinx\Migration\AbstractMigration;

/**
 * Encadeia a trilha por hash, impede UPDATE/DELETE nas tabelas de log
 * e registra consulta e exportação da trilha.
 */
final class Rdc658BTrilhaHashEConsulta extends AbstractMigration
{
    private bool $avisoTriggerEmitido = false;
    public function up(): void
    {
        if ($this->hasTable('adms_log_alteracoes')) {
            $table = $this->table('adms_log_alteracoes');
            if (!$table->hasColumn('prev_hash')) {
                $table->addColumn('prev_hash', 'string', ['limit' => 64, 'null' => true])->update();
            }
            $table = $this->table('adms_log_alteracoes');
            if (!$table->hasColumn('row_hash')) {
                $table->addColumn('row_hash', 'string', ['limit' => 64, 'null' => true])->update();
            }
            $this->preencherCadeia();
        }

        if (!$this->hasTable('adms_log_consultas')) {
            $this->table('adms_log_consultas')
                ->addColumn('usuario_id', 'integer', ['null' => true])
                ->addColumn('acao', 'string', ['limit' => 20])
                ->addColumn('formato', 'string', ['limit' => 20, 'null' => true])
                ->addColumn('filtros', 'text', ['null' => true])
                ->addColumn('ip', 'string', ['limit' => 45, 'null' => true])
                ->addColumn('hostname', 'string', ['limit' => 255, 'null' => true])
                ->addColumn('user_agent', 'string', ['limit' => 255, 'null' => true])
                ->addColumn('criado_em', 'datetime')
                ->addIndex(['usuario_id'])
                ->addIndex(['criado_em'])
                ->create();
        }

        $this->bloquearEscrita('adms_log_alteracoes', 'log_alteracoes');
        $this->bloquearEscrita('adms_log_alteracoes_detalhes', 'log_alteracoes_det');
        $this->bloquearEscrita('adms_log_justificativas', 'log_justificativas');
        $this->bloquearEscrita('adms_log_acessos', 'log_acessos');
        $this->bloquearEscrita('adms_log_consultas', 'log_consultas');
    }

    public function down(): void
    {
        foreach ([
            'log_alteracoes',
            'log_alteracoes_det',
            'log_justificativas',
            'log_acessos',
            'log_consultas',
        ] as $sufixo) {
            $this->removerTrigger('trg_' . $sufixo . '_no_update');
            $this->removerTrigger('trg_' . $sufixo . '_no_delete');
        }

        if ($this->hasTable('adms_log_consultas')) {
            $this->table('adms_log_consultas')->drop()->save();
        }

        if ($this->hasTable('adms_log_alteracoes')) {
            $table = $this->table('adms_log_alteracoes');
            if ($table->hasColumn('row_hash')) {
                $table->removeColumn('row_hash');
            }
            if ($table->hasColumn('prev_hash')) {
                $table->removeColumn('prev_hash');
            }
            $table->update();
        }
    }

    private function preencherCadeia(): void
    {
        $pendente = $this->fetchRow('SELECT COUNT(*) AS c FROM adms_log_alteracoes WHERE row_hash IS NULL');
        if ((int) ($pendente['c'] ?? 0) === 0) {
            return;
        }

        $temHostname = $this->table('adms_log_alteracoes')->hasColumn('hostname');
        $colunas = 'id, tabela, objeto_id, usuario_id, data_alteracao, tipo_operacao, ip, user_agent, criado_por';
        if ($temHostname) {
            $colunas .= ', hostname';
        }

        $prev = null;
        $lastId = 0;
        while (true) {
            $rows = $this->fetchAll(
                'SELECT ' . $colunas . ' FROM adms_log_alteracoes WHERE id > ' . $lastId . ' ORDER BY id ASC LIMIT 1000'
            );
            if ($rows === []) {
                break;
            }

            $ids = [];
            foreach ($rows as $row) {
                $ids[] = (int) $row['id'];
            }
            $minId = $ids[0];
            $maxId = $ids[count($ids) - 1];
            $detalhes = $this->fetchAll(
                'SELECT log_alteracao_id, campo, valor_anterior, valor_novo
                 FROM adms_log_alteracoes_detalhes
                 WHERE log_alteracao_id BETWEEN ' . $minId . ' AND ' . $maxId . '
                 ORDER BY log_alteracao_id ASC, campo ASC, id ASC'
            );
            $porLog = [];
            foreach ($detalhes as $detalhe) {
                $porLog[(int) $detalhe['log_alteracao_id']][] = [
                    'campo' => (string) $detalhe['campo'],
                    'valor_anterior' => $detalhe['valor_anterior'],
                    'valor_novo' => $detalhe['valor_novo'],
                ];
            }

            $casoPrev = [];
            $casoHash = [];
            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $hash = LogAlteracaoService::calcularHash($prev, [
                    'tabela' => $row['tabela'],
                    'objeto_id' => $row['objeto_id'],
                    'usuario_id' => $row['usuario_id'],
                    'data_alteracao' => (string) $row['data_alteracao'],
                    'tipo_operacao' => (string) ($row['tipo_operacao'] ?? ''),
                    'ip' => (string) ($row['ip'] ?? ''),
                    'hostname' => (string) ($row['hostname'] ?? ''),
                    'user_agent' => (string) ($row['user_agent'] ?? ''),
                    'criado_por' => $row['criado_por'],
                ], $porLog[$id] ?? []);
                $casoPrev[] = 'WHEN ' . $id . ' THEN ' . ($prev === null ? 'NULL' : ("'" . $prev . "'"));
                $casoHash[] = 'WHEN ' . $id . " THEN '" . $hash . "'";
                $prev = $hash;
                $lastId = $id;
            }

            $this->execute(
                'UPDATE adms_log_alteracoes
                 SET prev_hash = CASE id ' . implode(' ', $casoPrev) . ' END,
                     row_hash = CASE id ' . implode(' ', $casoHash) . ' END
                 WHERE id BETWEEN ' . $minId . ' AND ' . $maxId
            );
        }
    }

    private function bloquearEscrita(string $tabela, string $sufixo): void
    {
        if (!$this->hasTable($tabela)) {
            return;
        }
        $atualizacao = 'trg_' . $sufixo . '_no_update';
        $exclusao = 'trg_' . $sufixo . '_no_delete';
        if (!$this->removerTrigger($atualizacao) || !$this->removerTrigger($exclusao)) {
            return;
        }
        $mensagem = 'A trilha de auditoria nao pode ser alterada nem apagada.';
        try {
            $this->execute(
                "CREATE TRIGGER {$atualizacao} BEFORE UPDATE ON {$tabela}
                 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$mensagem}'"
            );
            $this->execute(
                "CREATE TRIGGER {$exclusao} BEFORE DELETE ON {$tabela}
                 FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$mensagem}'"
            );
        } catch (\Throwable $e) {
            if (!$this->privilegioDeTriggerNegado($e)) {
                throw $e;
            }
            $this->avisarSemTrigger();
        }
    }

    private function removerTrigger(string $nome): bool
    {
        try {
            $this->execute('DROP TRIGGER IF EXISTS ' . $nome);

            return true;
        } catch (\Throwable $e) {
            if (!$this->privilegioDeTriggerNegado($e)) {
                throw $e;
            }
            $this->avisarSemTrigger();

            return false;
        }
    }

    private function privilegioDeTriggerNegado(\Throwable $e): bool
    {
        $mensagem = $e->getMessage();

        return str_contains($mensagem, '1142') || stripos($mensagem, 'TRIGGER command denied') !== false;
    }

    private function avisarSemTrigger(): void
    {
        if ($this->avisoTriggerEmitido) {
            return;
        }
        $this->avisoTriggerEmitido = true;
        $this->getOutput()?->writeln(
            '<comment>O usuário do banco não tem privilégio TRIGGER. A cadeia de hash foi gravada; o bloqueio de UPDATE/DELETE no banco não foi criado.</comment>'
        );
    }
}
