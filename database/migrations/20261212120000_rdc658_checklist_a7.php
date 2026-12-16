<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Rdc658ChecklistA7 extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }

        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = 'feito',
                 evidence = :evidence,
                 done_at = COALESCE(done_at, NOW()),
                 updated_at = NOW()
             WHERE code = 'A7'"
        );
        $stmt->execute([
            'evidence' => 'A URL direta de public/adms/uploads responde 403. Política e informativo abrem para qualquer colaborador logado, inclusive no PWA. A foto do evento no convite de fora continua sem login. O ícone do aplicativo na tela de entrada permanece público.',
        ]);
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $this->execute(
            "UPDATE adms_rdc658_items
             SET status = 'pendente', evidence = NULL, done_at = NULL, updated_at = NOW()
             WHERE code = 'A7'"
        );
    }
}
