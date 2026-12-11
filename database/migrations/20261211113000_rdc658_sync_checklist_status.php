<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * A produção recebeu o checklist só com status pendente.
 * Copia a situação já concluída na trilha (seção B e o A5).
 */
final class Rdc658SyncChecklistStatus extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }

        $itens = [
            ['A5', 'feito', 'A falha de login grava o usuário, não a senha digitada. GenerateLog também omite a chave password.'],
            ['B1', 'feito', 'Na exclusão, cada campo do snapshot anterior entra na trilha quando o estado posterior não traz o campo. Teste unitário LogAlteracaoComparacaoTest.'],
            ['B2', 'feito', 'Nulo, vazio e zero passam a ser valores diferentes. Texto numérico sem zero à esquerda continua igual ao inteiro. Teste unitário.'],
            ['B3', 'em_andamento', 'Cadastro e exclusão de usuário gravam o dado e a trilha na mesma transação; se a trilha falha, a operação desfaz. Os demais métodos do núcleo ainda gravam fora dessa transação.'],
            ['B5', 'feito', 'Os 11 repositórios do núcleo (usuários, acessos, treinamentos, documentos e políticas) chamam registrarAlteracao. Conferido com scripts/audit_log_alteracoes_coverage.php --strict-nucleus.'],
            ['B6', 'feito', 'O workflow .github/workflows/audit-trilha-nucleo.yml executa esse script e falha se algum repositório do núcleo gravar sem a chamada.'],
            ['B7', 'em_andamento', 'Na KingHost o usuário da aplicação não tem privilégio TRIGGER, então o bloqueio de UPDATE/DELETE no banco não foi criado. Na homologação, com usuário administrador, o teste de UPDATE foi recusado.'],
            ['B8', 'feito', 'Cadeia SHA-256 (registro + hash anterior) gravada pela migration 20261211110000. A listagem alerta se a cadeia quebrar.'],
            ['B9', 'feito', 'Abrir a trilha e exportar CSV, Excel ou PDF grava usuário, filtros, IP e data em adms_log_consultas.'],
            ['B13', 'em_andamento', 'A aplicação usa America/Sao_Paulo. Sem APP_TIMEZONE válido o padrão deixa de ser UTC. Falta evidência de NTP do provedor.'],
            ['B15', 'feito', 'GenerateLog omite senha, token e formulário grande. A falha de login não grava a senha. O log de arquivo da validação de senha não grava mais o prefixo do hash.'],
        ];

        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = :status,
                 evidence = :evidence,
                 done_at = IF(:status_feito = 'feito', COALESCE(done_at, NOW()), NULL),
                 updated_at = NOW()
             WHERE code = :code"
        );
        foreach ($itens as [$code, $status, $evidence]) {
            $stmt->execute([
                'status' => $status,
                'evidence' => $evidence,
                'status_feito' => $status,
                'code' => $code,
            ]);
        }
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $this->execute(
            "UPDATE adms_rdc658_items
             SET status = 'pendente', evidence = NULL, done_at = NULL, updated_at = NOW()
             WHERE code IN ('A5','B1','B2','B3','B5','B6','B7','B8','B9','B13','B15')"
        );
    }
}
