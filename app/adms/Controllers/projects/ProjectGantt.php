<?php

namespace App\adms\Controllers\projects;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Models\Repository\projects\ProjProjectStagesRepository;
use App\adms\Models\Repository\projects\ProjProjectsRepository;
use App\adms\Models\Repository\projects\ProjTasksRepository;
use App\adms\Views\Services\LoadViewService;

class ProjectGantt
{
    private array|string|null $data = null;

    public function index(int|string $id): void
    {
        $projectId = (int) $id;
        $project = (new ProjProjectsRepository())->getOne($projectId);
        if (!is_array($project) || empty($project['id'])) {
            $_SESSION['msg'] = "<div class='alert alert-danger' role='alert'>Projeto não encontrado.</div>";
            header('Location: ' . $_ENV['URL_ADM'] . 'list-projects');

            return;
        }

        $this->data['project'] = $project;
        $this->data['stages'] = (new ProjProjectStagesRepository())->getByProject($projectId);
        $this->data['tasks'] = (new ProjTasksRepository())->getByProject($projectId);

        $pageElements = [
            'title_head' => 'Linha do tempo do projeto',
            'menu' => 'list-projects',
            'buttonPermission' => ['ProjectGantt', 'ListProjects', 'UpdateProject', 'ListMyTasks'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data ?? [], $pageLayoutService->configurePageElements($pageElements));
        (new LoadViewService('adms/Views/projects/tasks/gantt', $this->data))->loadView();
    }
}
