<?php

declare(strict_types=1);

namespace App\adms\Controllers\compliance;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\Rdc658ChecklistRepository;
use App\adms\Views\Services\LoadViewService;

class Rdc658Checklist
{
    public function index(): void
    {
        Rdc658Access::denyUnlessSuperAdmin();

        $section = trim((string) ($_GET['secao'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        if ($status !== '' && !in_array($status, Rdc658ChecklistRepository::STATUSES, true)) {
            $status = '';
        }

        $repo = new Rdc658ChecklistRepository();
        $items = $repo->listItems($section !== '' ? $section : null, $status !== '' ? $status : null);
        $grouped = [];
        foreach ($items as $item) {
            $key = (string) ($item['section_code'] ?? '');
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'code' => $key,
                    'title' => (string) ($item['section_title'] ?? ''),
                    'note' => (string) ($item['section_note'] ?? ''),
                    'items' => [],
                ];
            }
            $grouped[$key]['items'][] = $item;
        }

        $data = [
            'title_head' => 'Adequação RDC 658',
            'menu' => 'rdc658-checklist',
            'buttonPermission' => ['Rdc658Checklist', 'SaveRdc658ChecklistItem'],
            'counts' => $repo->counts(),
            'sections' => $repo->listSections(),
            'grouped' => $grouped,
            'filter_secao' => $section,
            'filter_status' => $status,
            'statuses' => Rdc658ChecklistRepository::STATUSES,
            'csrf_token' => CSRFHelper::generateCSRFToken('form_rdc658_checklist'),
        ];

        $pageLayout = new PageLayoutService();
        $data = array_merge($data, $pageLayout->configurePageElements($data));

        $loadView = new LoadViewService('adms/Views/compliance/rdc658_checklist', $data);
        $loadView->loadView();
    }
}
