<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoConsultaNavegador extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }

        $grupo = $this->fetchRow("SELECT adms_groups_page_id AS id FROM adms_pages WHERE controller = 'ViewDocument' LIMIT 1");
        $grupoId = $grupo ? (int) $grupo['id'] : 1;
        $agora = date('Y-m-d H:i:s');
        $existe = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'DocumentoConsulta' LIMIT 1");
        if (!$existe) {
            $this->table('adms_pages')->insert([
                'name' => 'Consulta de documento no navegador',
                'controller' => 'DocumentoConsulta',
                'controller_url' => 'documento-consulta',
                'directory' => 'documents',
                'obs' => 'Leitura do documento controlado no navegador. Não numera via e não entrega o arquivo. A via controlada continua no visualizador.',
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
        $pagina = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'DocumentoConsulta' LIMIT 1");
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

    public function down(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $pagina = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'DocumentoConsulta' LIMIT 1");
        if ($pagina && $this->hasTable('adms_access_levels_pages')) {
            $this->execute('DELETE FROM adms_access_levels_pages WHERE adms_page_id = ' . (int) $pagina['id']);
        }
        $this->execute("DELETE FROM adms_pages WHERE controller = 'DocumentoConsulta'");
    }
}
