<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tarefas de trabalho (com ou sem projeto), checklist, comentário na tarefa
 * e tarefas padrão de grupo de etapas.
 */
final class CreateProjWorkTasks extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('proj_tasks')) {
            $this->table('proj_tasks')
                ->addColumn('title', 'string', [
                    'limit' => 255,
                    'null' => false,
                ])
                ->addColumn('description', 'text', [
                    'null' => true,
                    'default' => null,
                ])
                ->addColumn('department_id', 'integer', [
                    'null' => false,
                    'signed' => false,
                    'comment' => 'Setor responsável (adms_departments.id)',
                ])
                ->addColumn('assignee_user_id', 'integer', [
                    'null' => true,
                    'signed' => false,
                    'comment' => 'Responsável (adms_users.id)',
                ])
                ->addColumn('priority', 'string', [
                    'limit' => 20,
                    'null' => false,
                    'default' => 'MEDIA',
                    'comment' => 'BAIXA, MEDIA, ALTA, URGENTE',
                ])
                ->addColumn('status', 'string', [
                    'limit' => 20,
                    'null' => false,
                    'default' => 'A_FAZER',
                    'comment' => 'A_FAZER, EM_ANDAMENTO, BLOQUEADA, CONCLUIDA, CANCELADA',
                ])
                ->addColumn('due_date', 'date', [
                    'null' => true,
                    'default' => null,
                ])
                ->addColumn('project_id', 'integer', [
                    'null' => true,
                    'signed' => false,
                    'comment' => 'Projeto opcional (proj_projects.id)',
                ])
                ->addColumn('proj_project_stage_id', 'integer', [
                    'null' => true,
                    'signed' => false,
                    'comment' => 'Etapa do projeto opcional',
                ])
                ->addColumn('depends_on_task_id', 'integer', [
                    'null' => true,
                    'signed' => false,
                    'comment' => 'Tarefa predecessora da mesma etapa',
                ])
                ->addColumn('created_by', 'integer', [
                    'null' => true,
                    'signed' => false,
                ])
                ->addColumn('completed_at', 'datetime', [
                    'null' => true,
                    'default' => null,
                ])
                ->addColumn('created_at', 'datetime', [
                    'null' => false,
                    'default' => 'CURRENT_TIMESTAMP',
                ])
                ->addColumn('updated_at', 'datetime', [
                    'null' => true,
                    'default' => null,
                ])
                ->addIndex(['department_id'])
                ->addIndex(['assignee_user_id'])
                ->addIndex(['status'])
                ->addIndex(['due_date'])
                ->addIndex(['project_id'])
                ->addIndex(['proj_project_stage_id'])
                ->addIndex(['depends_on_task_id'])
                ->addForeignKey('department_id', 'adms_departments', 'id', [
                    'delete' => 'RESTRICT',
                    'update' => 'CASCADE',
                ])
                ->addForeignKey('assignee_user_id', 'adms_users', 'id', [
                    'delete' => 'SET NULL',
                    'update' => 'CASCADE',
                ])
                ->addForeignKey('project_id', 'proj_projects', 'id', [
                    'delete' => 'CASCADE',
                    'update' => 'CASCADE',
                ])
                ->addForeignKey('proj_project_stage_id', 'proj_project_stages', 'id', [
                    'delete' => 'SET NULL',
                    'update' => 'CASCADE',
                ])
                ->addForeignKey('created_by', 'adms_users', 'id', [
                    'delete' => 'SET NULL',
                    'update' => 'CASCADE',
                ])
                ->create();

            $this->table('proj_tasks')
                ->addForeignKey('depends_on_task_id', 'proj_tasks', 'id', [
                    'delete' => 'SET NULL',
                    'update' => 'CASCADE',
                ])
                ->update();
        }

        if (!$this->hasTable('proj_task_checklist')) {
            $this->table('proj_task_checklist')
                ->addColumn('task_id', 'integer', [
                    'null' => false,
                    'signed' => false,
                ])
                ->addColumn('label', 'string', [
                    'limit' => 255,
                    'null' => false,
                ])
                ->addColumn('done', 'boolean', [
                    'null' => false,
                    'default' => 0,
                ])
                ->addColumn('sequence', 'integer', [
                    'null' => false,
                    'default' => 1,
                    'signed' => false,
                ])
                ->addColumn('created_at', 'datetime', [
                    'null' => false,
                    'default' => 'CURRENT_TIMESTAMP',
                ])
                ->addIndex(['task_id'])
                ->addForeignKey('task_id', 'proj_tasks', 'id', [
                    'delete' => 'CASCADE',
                    'update' => 'CASCADE',
                ])
                ->create();
        }

        if ($this->hasTable('proj_comments')) {
            $comments = $this->table('proj_comments');
            if ($comments->hasColumn('project_id')) {
                $comments->changeColumn('project_id', 'integer', [
                    'null' => true,
                    'signed' => false,
                    'comment' => 'Projeto; nulo quando o comentário é só da tarefa avulsa',
                ])->update();
            }
            $comments = $this->table('proj_comments');
            if (!$comments->hasColumn('proj_task_id')) {
                $comments->addColumn('proj_task_id', 'integer', [
                    'null' => true,
                    'signed' => false,
                    'comment' => 'Tarefa (proj_tasks.id), opcional',
                ])
                    ->addIndex(['proj_task_id'])
                    ->addForeignKey('proj_task_id', 'proj_tasks', 'id', [
                        'delete' => 'CASCADE',
                        'update' => 'CASCADE',
                    ])
                    ->update();
            }
        }

        if (!$this->hasTable('proj_stage_group_task_templates')) {
            $this->table('proj_stage_group_task_templates')
                ->addColumn('stage_group_id', 'integer', [
                    'null' => false,
                    'signed' => false,
                ])
                ->addColumn('stage_id', 'integer', [
                    'null' => false,
                    'signed' => false,
                    'comment' => 'Etapa do catálogo (proj_stages.id)',
                ])
                ->addColumn('title', 'string', [
                    'limit' => 255,
                    'null' => false,
                ])
                ->addColumn('priority', 'string', [
                    'limit' => 20,
                    'null' => false,
                    'default' => 'MEDIA',
                ])
                ->addColumn('sequence', 'integer', [
                    'null' => false,
                    'default' => 1,
                    'signed' => false,
                ])
                ->addColumn('created_at', 'datetime', [
                    'null' => false,
                    'default' => 'CURRENT_TIMESTAMP',
                ])
                ->addIndex(['stage_group_id'])
                ->addIndex(['stage_id'])
                ->addForeignKey('stage_group_id', 'proj_stage_groups', 'id', [
                    'delete' => 'CASCADE',
                    'update' => 'CASCADE',
                ])
                ->addForeignKey('stage_id', 'proj_stages', 'id', [
                    'delete' => 'CASCADE',
                    'update' => 'CASCADE',
                ])
                ->create();
        }
    }

    public function down(): void
    {
        if ($this->hasTable('proj_stage_group_task_templates')) {
            $this->table('proj_stage_group_task_templates')->drop()->save();
        }

        if ($this->hasTable('proj_comments')) {
            $comments = $this->table('proj_comments');
            if ($comments->hasColumn('proj_task_id')) {
                $comments->dropForeignKey('proj_task_id')->save();
                $this->table('proj_comments')->removeColumn('proj_task_id')->save();
            }
        }

        if ($this->hasTable('proj_task_checklist')) {
            $this->table('proj_task_checklist')->drop()->save();
        }
        if ($this->hasTable('proj_tasks')) {
            $this->table('proj_tasks')->drop()->save();
        }
    }
}
