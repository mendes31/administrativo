<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Cadastros anteriores à coluna created_by ficam com o usuário que estava
 * logado na hora. Importação entra no mesmo critério: quem operou a sessão.
 */
final class BackfillUsersCreatedByFromAccess extends AbstractMigration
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
            $autor = $this->autorDaSessao($quando);
            if ($autor <= 0) {
                continue;
            }
            $this->execute(
                'UPDATE adms_users SET created_by = ' . $autor . ' WHERE id = ' . (int) $usuario['id'] . ' AND created_by IS NULL'
            );
        }

        $this->execute(
            'UPDATE adms_users
             SET created_by = id
             WHERE created_by IS NULL
               AND id = (SELECT primeiro FROM (SELECT MIN(id) AS primeiro FROM adms_users) base)'
        );
    }

    public function down(): void
    {
    }

    private function autorDaSessao(string $quando): int
    {
        $abertos = $this->fetchAll(
            "SELECT a.usuario_id
             FROM adms_log_acessos a
             INNER JOIN (
                SELECT usuario_id, MAX(id) AS mid
                FROM adms_log_acessos
                WHERE data_acesso <= '{$quando}' AND usuario_id > 0
                GROUP BY usuario_id
             ) ult ON ult.mid = a.id
             WHERE a.tipo_acesso = 'LOGIN'"
        );
        if (count($abertos) === 1) {
            return (int) ($abertos[0]['usuario_id'] ?? 0);
        }

        $logins = $this->fetchAll(
            "SELECT DISTINCT usuario_id
             FROM adms_log_acessos
             WHERE tipo_acesso = 'LOGIN' AND usuario_id > 0
               AND data_acesso <= '{$quando}'
               AND data_acesso >= DATE_SUB('{$quando}', INTERVAL 4 HOUR)"
        );
        if (count($logins) === 1) {
            return (int) ($logins[0]['usuario_id'] ?? 0);
        }

        return 0;
    }
}
