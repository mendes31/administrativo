<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Completa created_by quando havia mais de uma sessão antiga aberta
 * e só um login nas quatro horas da inclusão.
 */
final class BackfillUsersCreatedByRemaining extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_users') || !$this->hasTable('adms_log_acessos')) {
            return;
        }
        if (!$this->table('adms_users')->hasColumn('created_by')) {
            return;
        }

        $pendentes = $this->fetchAll(
            'SELECT id, created_at FROM adms_users WHERE created_by IS NULL AND created_at IS NOT NULL'
        );
        foreach ($pendentes as $usuario) {
            $quando = (string) ($usuario['created_at'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $quando)) {
                continue;
            }
            $logins = $this->fetchAll(
                "SELECT DISTINCT usuario_id
                 FROM adms_log_acessos
                 WHERE tipo_acesso = 'LOGIN' AND usuario_id > 0
                   AND data_acesso <= '{$quando}'
                   AND data_acesso >= DATE_SUB('{$quando}', INTERVAL 4 HOUR)"
            );
            if (count($logins) !== 1) {
                continue;
            }
            $autor = (int) ($logins[0]['usuario_id'] ?? 0);
            if ($autor <= 0) {
                continue;
            }
            $this->execute(
                'UPDATE adms_users SET created_by = ' . $autor . ' WHERE id = ' . (int) $usuario['id'] . ' AND created_by IS NULL'
            );
        }
    }

    public function down(): void
    {
    }
}
