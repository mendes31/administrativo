<?php

namespace App\adms\Controllers\projects;

/**
 * Página de permissão. Quem a possui enxerga tarefas de todos os setores.
 */
class ViewAllDepartmentWork
{
    public function index(): void
    {
        header('Location: ' . $_ENV['URL_ADM'] . 'list-department-work?department_id=all');
    }
}
