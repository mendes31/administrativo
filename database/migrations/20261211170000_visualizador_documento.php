<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class VisualizadorDocumento extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_visualizador_codigos')) {
            $this->table('adms_visualizador_codigos')
                ->addColumn('codigo_hash', 'string', ['limit' => 64, 'null' => false])
                ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('usuario_nome', 'string', ['limit' => 191, 'null' => false])
                ->addColumn('tabela', 'string', ['limit' => 64, 'null' => false])
                ->addColumn('objeto_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('pode_imprimir', 'boolean', ['null' => false, 'default' => true])
                ->addColumn('pode_copia_controlada', 'boolean', ['null' => false, 'default' => false])
                ->addColumn('expira_em', 'datetime', ['null' => false])
                ->addColumn('usado_em', 'datetime', ['null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['codigo_hash'], ['unique' => true])
                ->create();
        }

        if (!$this->hasTable('adms_visualizador_sessoes')) {
            $this->table('adms_visualizador_sessoes')
                ->addColumn('token_hash', 'string', ['limit' => 64, 'null' => false])
                ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('usuario_nome', 'string', ['limit' => 191, 'null' => false])
                ->addColumn('tabela', 'string', ['limit' => 64, 'null' => false])
                ->addColumn('objeto_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('pode_imprimir', 'boolean', ['null' => false, 'default' => true])
                ->addColumn('pode_copia_controlada', 'boolean', ['null' => false, 'default' => false])
                ->addColumn('expira_em', 'datetime', ['null' => false])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['token_hash'], ['unique' => true])
                ->create();
        }

        if (!$this->hasTable('adms_visualizador_eventos')) {
            $this->table('adms_visualizador_eventos')
                ->addColumn('sessao_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('tabela', 'string', ['limit' => 64, 'null' => false])
                ->addColumn('objeto_id', 'integer', ['signed' => false, 'null' => false])
                ->addColumn('evento', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('numero_copia', 'integer', ['signed' => false, 'null' => true])
                ->addColumn('ip', 'string', ['limit' => 64, 'null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['tabela', 'objeto_id', 'evento'])
                ->create();
        }

        $this->registrarPaginas();
    }

    public function down(): void
    {
        foreach (['adms_visualizador_eventos', 'adms_visualizador_sessoes', 'adms_visualizador_codigos'] as $tabela) {
            if ($this->hasTable($tabela)) {
                $this->table($tabela)->drop()->save();
            }
        }
        if ($this->hasTable('adms_pages')) {
            $this->execute("DELETE FROM adms_pages WHERE controller IN ('Visualizador', 'VisualizadorAbrir')");
        }
    }

    private function registrarPaginas(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }

        $grupo = $this->fetchRow("SELECT adms_groups_page_id AS id FROM adms_pages WHERE controller = 'ViewDocument' LIMIT 1");
        $grupoId = $grupo ? (int) $grupo['id'] : 1;
        $agora = date('Y-m-d H:i:s');

        $this->inserirPagina('Visualizador', 'visualizador', 1, 'Sessão, página e impressão do visualizador. O acesso vale pelo código e pelo token, sem sessão do navegador.', $grupoId, $agora);
        $this->inserirPagina('VisualizadorAbrir', 'visualizador-abrir', 0, 'Gera o código de um uso e abre o programa do visualizador para quem pode ver o documento.', $grupoId, $agora);

        if (!$this->hasTable('adms_access_levels_pages')) {
            return;
        }

        $abrir = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'VisualizadorAbrir' LIMIT 1");
        $ver = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'ViewDocument' LIMIT 1");
        if (!$abrir || !$ver) {
            return;
        }
        $abrirId = (int) $abrir['id'];
        $verId = (int) $ver['id'];
        $this->execute(
            "INSERT IGNORE INTO adms_access_levels_pages (permission, adms_access_level_id, adms_page_id, created_at, updated_at)
             SELECT 0, al.id, {$abrirId}, '{$agora}', '{$agora}' FROM adms_access_levels al"
        );
        $this->execute(
            "INSERT INTO adms_access_levels_pages (permission, adms_access_level_id, adms_page_id, created_at, updated_at)
             SELECT 1, alp.adms_access_level_id, {$abrirId}, '{$agora}', '{$agora}'
             FROM adms_access_levels_pages alp
             WHERE alp.adms_page_id = {$verId} AND alp.permission = 1
             ON DUPLICATE KEY UPDATE permission = 1, updated_at = '{$agora}'"
        );
    }

    private function inserirPagina(string $controller, string $url, int $publica, string $obs, int $grupoId, string $agora): void
    {
        $existe = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = '" . addslashes($controller) . "' LIMIT 1");
        if ($existe) {
            return;
        }
        $this->table('adms_pages')->insert([
            'name' => $controller === 'Visualizador' ? 'Visualizador de documento' : 'Abrir visualizador de documento',
            'controller' => $controller,
            'controller_url' => $url,
            'directory' => 'documents',
            'obs' => $obs,
            'public_page' => $publica,
            'default_page' => 0,
            'page_status' => 1,
            'adms_packages_page_id' => 1,
            'adms_groups_page_id' => $grupoId,
            'created_at' => $agora,
            'updated_at' => $agora,
        ])->save();
    }
}
