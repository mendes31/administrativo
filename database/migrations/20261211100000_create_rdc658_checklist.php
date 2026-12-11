<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Checklist vivo da adequação RDC 658 / IN 134.
 * A página nasce sem permissão na matriz: só o nível Super Administrador (id 1) entra,
 * pelo bypass de acesso total e pela checagem no controller.
 */
final class CreateRdc658Checklist extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_rdc658_sections')) {
            $this->table('adms_rdc658_sections')
                ->addColumn('code', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('title', 'string', ['limit' => 160, 'null' => false])
                ->addColumn('note', 'text', ['null' => true])
                ->addColumn('sort_order', 'integer', ['default' => 0, 'null' => false])
                ->addColumn('created_at', 'datetime', ['null' => true])
                ->addColumn('updated_at', 'datetime', ['null' => true])
                ->addIndex(['code'], ['unique' => true, 'name' => 'uk_rdc658_sections_code'])
                ->create();
        }

        if (!$this->hasTable('adms_rdc658_items')) {
            $this->table('adms_rdc658_items')
                ->addColumn('section_id', 'integer', ['null' => false, 'signed' => false])
                ->addColumn('code', 'string', ['limit' => 20, 'null' => false])
                ->addColumn('title', 'text', ['null' => false])
                ->addColumn('status', 'string', ['limit' => 20, 'default' => 'pendente', 'null' => false])
                ->addColumn('evidence', 'text', ['null' => true])
                ->addColumn('sort_order', 'integer', ['default' => 0, 'null' => false])
                ->addColumn('origin', 'string', ['limit' => 20, 'default' => 'sistema', 'null' => false])
                ->addColumn('done_at', 'datetime', ['null' => true])
                ->addColumn('updated_by', 'integer', ['null' => true, 'signed' => false])
                ->addColumn('created_at', 'datetime', ['null' => true])
                ->addColumn('updated_at', 'datetime', ['null' => true])
                ->addIndex(['code'], ['unique' => true, 'name' => 'uk_rdc658_items_code'])
                ->addIndex(['section_id'], ['name' => 'idx_rdc658_items_section'])
                ->addIndex(['status'], ['name' => 'idx_rdc658_items_status'])
                ->addForeignKey('section_id', 'adms_rdc658_sections', 'id', [
                    'delete' => 'RESTRICT',
                    'update' => 'CASCADE',
                    'constraint' => 'fk_rdc658_items_section',
                ])
                ->create();
        }

        $this->seedItems();
        $this->registerPages();
    }

    public function down(): void
    {
        if ($this->hasTable('adms_pages')) {
            foreach (['Rdc658Checklist', 'SaveRdc658ChecklistItem'] as $controller) {
                $row = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = '{$controller}' LIMIT 1");
                if (!$row) {
                    continue;
                }
                $pid = (int) $row['id'];
                if ($this->hasTable('adms_access_levels_pages')) {
                    $this->execute("DELETE FROM adms_access_levels_pages WHERE adms_page_id = {$pid}");
                }
                $this->execute("DELETE FROM adms_pages WHERE id = {$pid} LIMIT 1");
            }
        }

        if ($this->hasTable('adms_rdc658_items')) {
            $this->table('adms_rdc658_items')->drop()->save();
        }
        if ($this->hasTable('adms_rdc658_sections')) {
            $this->table('adms_rdc658_sections')->drop()->save();
        }
    }

    private function seedItems(): void
    {
        $seedFile = dirname(__DIR__) . '/seeds/rdc658_checklist_seed.php';
        if (!is_file($seedFile)) {
            return;
        }
        /** @var array{sections: list<array{0:string,1:string,2:?string,3:int}>, items: array<string, list<array{0:string,1:string}>>} $seed */
        $seed = require $seedFile;
        $now = date('Y-m-d H:i:s');
        $sectionIds = [];

        foreach ($seed['sections'] as $section) {
            $code = $section[0];
            $existing = $this->fetchRow("SELECT id FROM adms_rdc658_sections WHERE code = '" . addslashes($code) . "' LIMIT 1");
            if ($existing) {
                $sectionIds[$code] = (int) $existing['id'];
                continue;
            }
            $this->table('adms_rdc658_sections')->insert([
                'code' => $code,
                'title' => $section[1],
                'note' => $section[2],
                'sort_order' => $section[3],
                'created_at' => $now,
                'updated_at' => $now,
            ])->save();
            $row = $this->fetchRow('SELECT LAST_INSERT_ID() AS id');
            $sectionIds[$code] = (int) ($row['id'] ?? 0);
        }

        $rows = [];
        foreach ($seed['items'] as $sectionCode => $items) {
            $sectionId = (int) ($sectionIds[$sectionCode] ?? 0);
            if ($sectionId <= 0) {
                continue;
            }
            $sort = 10;
            foreach ($items as $item) {
                $exists = $this->fetchRow("SELECT id FROM adms_rdc658_items WHERE code = '" . addslashes($item[0]) . "' LIMIT 1");
                if ($exists) {
                    $sort += 10;
                    continue;
                }
                $rows[] = [
                    'section_id' => $sectionId,
                    'code' => $item[0],
                    'title' => $item[1],
                    'status' => 'pendente',
                    'evidence' => null,
                    'sort_order' => $sort,
                    'origin' => 'sistema',
                    'done_at' => null,
                    'updated_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $sort += 10;
            }
        }

        if ($rows !== []) {
            $this->table('adms_rdc658_items')->insert($rows)->save();
        }
    }

    private function registerPages(): void
    {
        if (!$this->hasTable('adms_pages')) {
            return;
        }

        $ref = $this->fetchRow("SELECT adms_groups_page_id FROM adms_pages WHERE controller = 'ListLogAlteracoes' LIMIT 1");
        $groupId = (int) ($ref['adms_groups_page_id'] ?? 0);
        if ($groupId <= 0) {
            $group = $this->fetchRow("SELECT id FROM adms_groups_pages WHERE name = 'Logs' LIMIT 1");
            $groupId = (int) ($group['id'] ?? 0);
        }
        if ($groupId <= 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->ensurePage(
            'Adequação RDC 658',
            'Rdc658Checklist',
            'rdc658-checklist',
            'Acompanhamento da adequação à RDC 658 / IN 134. Somente Super Administrador.',
            $groupId,
            $now
        );
        $this->ensurePage(
            'Salvar item RDC 658',
            'SaveRdc658ChecklistItem',
            'save-rdc658-checklist-item',
            'Grava status, evidência ou item novo do checklist RDC 658. Somente Super Administrador.',
            $groupId,
            $now
        );
        $this->bumpMenuPermissionCache();
    }

    private function ensurePage(
        string $name,
        string $controller,
        string $controllerUrl,
        string $obs,
        int $groupId,
        string $now
    ): void {
        $exists = $this->fetchRow("SELECT id FROM adms_pages WHERE controller = '{$controller}' LIMIT 1");
        if ($exists) {
            return;
        }

        $this->table('adms_pages')->insert([
            'name' => $name,
            'controller' => $controller,
            'controller_url' => $controllerUrl,
            'directory' => 'compliance',
            'obs' => $obs,
            'public_page' => 0,
            'default_page' => 0,
            'page_status' => 1,
            'adms_packages_page_id' => 1,
            'adms_groups_page_id' => $groupId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->save();

        $newRow = $this->fetchRow('SELECT LAST_INSERT_ID() AS id');
        $newId = (int) ($newRow['id'] ?? 0);
        if ($newId <= 0 || !$this->hasTable('adms_access_levels_pages')) {
            return;
        }

        $this->execute(
            "INSERT IGNORE INTO adms_access_levels_pages (permission, adms_access_level_id, adms_page_id, created_at, updated_at)
             SELECT 0, al.id, {$newId}, '{$now}', '{$now}'
             FROM adms_access_levels al"
        );
    }

    private function bumpMenuPermissionCache(): void
    {
        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'system';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . DIRECTORY_SEPARATOR . 'menu_permission_version.txt', (string) time());
    }
}
