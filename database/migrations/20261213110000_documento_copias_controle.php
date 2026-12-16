<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoCopiasControle extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('adms_documents') && !$this->table('adms_documents')->hasColumn('uso')) {
            $this->table('adms_documents')
                ->addColumn('uso', 'string', [
                    'limit' => 20,
                    'null' => false,
                    'default' => 'posto',
                    'after' => 'classificacao',
                ])
                ->update();
        }

        if (!$this->hasTable('adms_documento_copias')) {
            $this->table('adms_documento_copias')
                ->addColumn('documento_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('evento_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('revisao', 'string', ['limit' => 40, 'null' => false])
                ->addColumn('numero_copia', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('uso', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('department_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('department_nome', 'string', ['limit' => 191, 'null' => false])
                ->addColumn('motivo_emissao', 'string', ['limit' => 40, 'null' => false])
                ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('usuario_nome', 'string', ['limit' => 191, 'null' => false])
                ->addColumn('ip', 'string', ['limit' => 64, 'null' => true])
                ->addColumn('computador', 'string', ['limit' => 191, 'null' => true])
                ->addColumn('situacao', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('recebida_em', 'datetime', ['null' => true])
                ->addColumn('recebida_usuario_id', 'integer', ['signed' => false, 'null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addColumn('updated_at', 'datetime', ['null' => false])
                ->addIndex(['documento_id', 'situacao'])
                ->addIndex(['evento_id'], ['unique' => true])
                ->create();
        }

        $this->registrarPagina();
        $this->marcarChecklist();
    }

    public function down(): void
    {
        if ($this->hasTable('adms_documento_copias')) {
            $this->table('adms_documento_copias')->drop()->save();
        }
        if ($this->hasTable('adms_documents') && $this->table('adms_documents')->hasColumn('uso')) {
            $this->table('adms_documents')->removeColumn('uso')->update();
        }
        if ($this->hasTable('adms_pages')) {
            $pagina = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'PainelCopias' LIMIT 1");
            if ($pagina && $this->hasTable('adms_access_levels_pages')) {
                $this->execute('DELETE FROM adms_access_levels_pages WHERE adms_page_id = ' . (int) $pagina['id']);
            }
            $this->execute("DELETE FROM adms_pages WHERE controller = 'PainelCopias'");
        }
        if ($this->hasTable('adms_rdc658_items')) {
            $this->execute(
                "UPDATE adms_rdc658_items
                 SET status = 'pendente', evidence = NULL, updated_at = NOW()
                 WHERE code = 'D5'"
            );
        }
    }

    private function registrarPagina(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $grupo = $this->fetchRow("SELECT adms_groups_page_id AS id FROM adms_pages WHERE controller = 'ViewDocument' LIMIT 1");
        $grupoId = $grupo ? (int) $grupo['id'] : 1;
        $agora = date('Y-m-d H:i:s');
        $existe = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'PainelCopias' LIMIT 1");
        if (!$existe) {
            $this->table('adms_pages')->insert([
                'name' => 'Painel de cópias controladas',
                'controller' => 'PainelCopias',
                'controller_url' => 'painel-copias',
                'directory' => 'documents',
                'obs' => 'Vias numeradas por setor: em uso, a recolher e formulários emitidos.',
                'public_page' => 0,
                'default_page' => 0,
                'page_status' => 1,
                'adms_packages_page_id' => 1,
                'adms_groups_page_id' => $grupoId,
                'created_at' => $agora,
                'updated_at' => $agora,
            ])->save();
        }
        if (!$this->hasTable('adms_access_levels_pages')) {
            return;
        }
        $pagina = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'PainelCopias' LIMIT 1");
        $ver = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'ViewDocument' LIMIT 1");
        if (!$pagina || !$ver) {
            return;
        }
        $paginaId = (int) $pagina['id'];
        $verId = (int) $ver['id'];
        $this->execute(
            "INSERT IGNORE INTO adms_access_levels_pages (permission, adms_access_level_id, adms_page_id, created_at, updated_at)
             SELECT 0, al.id, {$paginaId}, '{$agora}', '{$agora}' FROM adms_access_levels al"
        );
        $this->execute(
            "INSERT INTO adms_access_levels_pages (permission, adms_access_level_id, adms_page_id, created_at, updated_at)
             SELECT 1, alp.adms_access_level_id, {$paginaId}, '{$agora}', '{$agora}'
             FROM adms_access_levels_pages alp
             WHERE alp.adms_page_id = {$verId} AND alp.permission = 1
             ON DUPLICATE KEY UPDATE permission = 1, updated_at = '{$agora}'"
        );
    }

    private function marcarChecklist(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = 'em_andamento',
                 evidence = :evidence,
                 updated_at = NOW()
             WHERE code = 'D5'"
        );
        $stmt->execute([
            'evidence' => 'A via controlada grava setor, motivo da emissão e senha de quem emitiu. O painel lista vias em uso, a recolher e formulários da revisão anterior. O recebimento ainda é confirmação no painel, sem assinatura de quem recebe.',
        ]);
    }
}
