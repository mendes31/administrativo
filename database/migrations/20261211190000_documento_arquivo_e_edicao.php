<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class DocumentoArquivoEEdicao extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('adms_documents')) {
            $tabela = $this->table('adms_documents');
            if (!$tabela->hasColumn('data_revisao')) {
                $tabela->addColumn('data_revisao', 'date', ['null' => true, 'after' => 'classificacao'])->update();
            }
            $tabela = $this->table('adms_documents');
            if (!$tabela->hasColumn('data_aprovacao')) {
                $tabela->addColumn('data_aprovacao', 'date', ['null' => true, 'after' => 'data_revisao'])->update();
            }
            $tabela = $this->table('adms_documents');
            if (!$tabela->hasColumn('arquivo_nome')) {
                $tabela->addColumn('arquivo_nome', 'string', ['limit' => 255, 'null' => true, 'after' => 'data_aprovacao'])->update();
            }
            $tabela = $this->table('adms_documents');
            if (!$tabela->hasColumn('arquivo_extensao')) {
                $tabela->addColumn('arquivo_extensao', 'string', ['limit' => 10, 'null' => true, 'after' => 'arquivo_nome'])->update();
            }
            $tabela = $this->table('adms_documents');
            if (!$tabela->hasColumn('arquivo_tamanho')) {
                $tabela->addColumn('arquivo_tamanho', 'integer', ['signed' => false, 'null' => true, 'after' => 'arquivo_extensao'])->update();
            }
            $tabela = $this->table('adms_documents');
            if (!$tabela->hasColumn('arquivo_caminho')) {
                $tabela->addColumn('arquivo_caminho', 'string', ['limit' => 255, 'null' => true, 'after' => 'arquivo_tamanho'])->update();
            }
        }

        $this->registrarPagina('UpdateDocument', 'update-document', 'Editar documento');
        $this->registrarPagina('DeleteDocument', 'delete-document', 'Apagar documento');
        $this->copiarPermissao('UpdateDocument');
        $this->copiarPermissao('DeleteDocument');
        $this->bumpMenuCache();
    }

    public function down(): void
    {
        if ($this->hasTable('adms_pages')) {
            $this->execute("DELETE FROM adms_pages WHERE controller IN ('UpdateDocument', 'DeleteDocument')");
        }
    }

    private function registrarPagina(string $controller, string $url, string $nome): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }
        $existe = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = '" . addslashes($controller) . "' LIMIT 1");
        if ($existe) {
            return;
        }
        $grupo = $this->fetchRow("SELECT adms_groups_page_id AS id FROM adms_pages WHERE controller = 'ViewDocument' LIMIT 1");
        $grupoId = $grupo ? (int) $grupo['id'] : 1;
        $agora = date('Y-m-d H:i:s');
        $this->table('adms_pages')->insert([
            'name' => $nome,
            'controller' => $controller,
            'controller_url' => $url,
            'directory' => 'documents',
            'obs' => $nome . ' do cadastro de documentos da qualidade.',
            'public_page' => 0,
            'default_page' => 0,
            'page_status' => 1,
            'adms_packages_page_id' => 1,
            'adms_groups_page_id' => $grupoId,
            'created_at' => $agora,
            'updated_at' => $agora,
        ])->save();
    }

    private function copiarPermissao(string $controller): void
    {
        if (!$this->hasTable('adms_access_levels_pages') || !$this->hasTable('adms_pages')) {
            return;
        }
        $pagina = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = '" . addslashes($controller) . "' LIMIT 1");
        $ver = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = 'ViewDocument' LIMIT 1");
        if (!$pagina || !$ver) {
            return;
        }
        $paginaId = (int) $pagina['id'];
        $verId = (int) $ver['id'];
        $agora = date('Y-m-d H:i:s');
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

    private function bumpMenuCache(): void
    {
        $cacheDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'system';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents($cacheDir . DIRECTORY_SEPARATOR . 'menu_permission_version.txt', (string) time());
    }
}
