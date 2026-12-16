<?php

namespace App\adms\Models\Services;

use App\adms\Helpers\ProjTaskHelper;
use PDO;
use Throwable;

/**
 * Quando a trilha gravou o id de outro cadastro, a tela mostra o id e a descrição.
 */
class LogValorReferencia extends DbConnection
{
    /** @var array<string, array{0:string,1:string}> */
    private const MAPA = [
        'adms_work_shift_id' => ['adms_work_shifts', 'description'],
        'user_department_id' => ['adms_departments', 'name'],
        'department_id' => ['adms_departments', 'name'],
        'user_position_id' => ['adms_positions', 'name'],
        'immediate_supervisor_id' => ['adms_users', 'name'],
        'created_by' => ['adms_users', 'name'],
        'assignee_user_id' => ['adms_users', 'name'],
        'usuario_id' => ['adms_users', 'name'],
        'user_branch_id' => ['adms_branches', 'name'],
        'categoria_id' => ['adms_policies_categorias', 'name'],
    ];

    /** @var array<string, string> */
    private static array $cache = [];

    public static function apresentar(string $campo, mixed $valor, ?string $tabela = null): string
    {
        if ($valor === null) {
            return '';
        }
        $texto = trim((string) $valor);
        if ($texto === '') {
            return '';
        }
        $campo = strtolower(trim($campo));
        if (strtolower(trim((string) $tabela)) === 'proj_tasks') {
            $tarefa = self::tarefa($campo, $texto);
            if ($tarefa !== null) {
                return $tarefa;
            }
        }
        if (!preg_match('/^[1-9]\d*$/', $texto)) {
            return $texto;
        }
        $mapa = self::MAPA[$campo] ?? null;
        if ($mapa === null) {
            return $texto;
        }
        $descricao = self::descricao($mapa[0], $mapa[1], (int) $texto);
        if ($descricao === null || $descricao === '' || $descricao === $texto) {
            return $texto;
        }

        return $texto . ' — ' . $descricao;
    }

    private static function descricao(string $tabela, string $coluna, int $id): ?string
    {
        $chave = $tabela . ':' . $id;
        if (array_key_exists($chave, self::$cache)) {
            return self::$cache[$chave];
        }
        try {
            $sql = 'SELECT `' . $coluna . '` FROM `' . $tabela . '` WHERE id = :id LIMIT 1';
            $stmt = (new self())->getConnection()->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $nome = $stmt->fetchColumn();
            self::$cache[$chave] = is_string($nome) ? trim($nome) : '';
        } catch (Throwable $e) {
            self::$cache[$chave] = '';
        }

        return self::$cache[$chave] !== '' ? self::$cache[$chave] : null;
    }

    private static function tarefa(string $campo, string $texto): ?string
    {
        $codigo = strtoupper($texto);
        if ($campo === 'status') {
            if (isset(ProjTaskHelper::STATUSES[$codigo])) {
                return ProjTaskHelper::STATUSES[$codigo];
            }
            $rotulo = self::rotuloStatus($codigo);

            return $rotulo !== '' ? $rotulo : $texto;
        }
        if ($campo === 'priority') {
            return ProjTaskHelper::PRIORITIES[$codigo] ?? $texto;
        }
        if ($campo === 'class_of_service') {
            return ProjTaskHelper::CLASSES[$codigo] ?? $texto;
        }
        if ($campo === 'recurrence_every') {
            return ProjTaskHelper::RECURRENCE[$codigo] ?? $texto;
        }
        if (in_array($campo, ['due_date', 'start_date'], true)) {
            $data = date_create($texto);

            return $data ? $data->format('d/m/Y') : $texto;
        }
        if (in_array($campo, ['created_at', 'updated_at', 'completed_at'], true)) {
            $data = date_create($texto);

            return $data ? $data->format('d/m/Y H:i') : $texto;
        }

        $referencias = [
            'project_id' => ['proj_projects', 'name'],
            'proj_project_stage_id' => ['proj_project_stages', 'name'],
            'depends_on_task_id' => ['proj_tasks', 'title'],
            'list_id' => ['proj_work_lists', 'name'],
        ];
        if (!isset($referencias[$campo]) || !preg_match('/^[1-9]\d*$/', $texto)) {
            return null;
        }
        $nome = self::descricao($referencias[$campo][0], $referencias[$campo][1], (int) $texto);

        return ($nome !== null && $nome !== '') ? $texto . ' — ' . $nome : $texto;
    }

    private static function rotuloStatus(string $codigo): string
    {
        $chave = 'proj_work_statuses:' . $codigo;
        if (array_key_exists($chave, self::$cache)) {
            return self::$cache[$chave];
        }
        try {
            $stmt = (new self())->getConnection()->prepare(
                'SELECT label FROM proj_work_statuses WHERE code = :code ORDER BY id LIMIT 1'
            );
            $stmt->bindValue(':code', $codigo);
            $stmt->execute();
            $nome = $stmt->fetchColumn();
            self::$cache[$chave] = is_string($nome) ? trim($nome) : '';
        } catch (Throwable $e) {
            self::$cache[$chave] = '';
        }

        return self::$cache[$chave];
    }
}
