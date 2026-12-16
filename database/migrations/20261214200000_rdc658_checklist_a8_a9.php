<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Rdc658ChecklistA8A9 extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }

        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = :status,
                 evidence = :evidence,
                 done_at = IF(:status_feito = 'feito', COALESCE(done_at, NOW()), NULL),
                 updated_at = NOW()
             WHERE code = :code"
        );
        foreach ([
            [
                'A8',
                'em_andamento',
                'O deploy continua a publicar push em dev-master e main. A branch producao e a exigência de pull request ainda não foram criadas.',
            ],
            [
                'A9',
                'feito',
                'Na base local o erro continua visível; fora dela fica desligado. time-debug.php, public_test_kpi.php e diagnostico_php_apache.php respondem 403 e não entram no FTP. CreateTestData e TestNotification recusam o acesso fora da base local, e o menu some em produção.',
            ],
        ] as [$code, $status, $evidence]) {
            $stmt->execute([
                'code' => $code,
                'status' => $status,
                'evidence' => $evidence,
                'status_feito' => $status,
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
             WHERE code IN ('A8','A9')"
        );
    }
}
