<?php

namespace App\adms\Models\Services;

use App\adms\Models\Services\DbConnection;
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
        'usuario_id' => ['adms_users', 'name'],
        'user_branch_id' => ['adms_branches', 'name'],
        'categoria_id' => ['adms_policies_categorias', 'name'],
    ];

    /** @var array<string, string> */
    private static array $cache = [];

    public static function apresentar(string $campo, mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }
        $texto = trim((string) $valor);
        if ($texto === '' || !preg_match('/^[1-9]\d*$/', $texto)) {
            return $texto;
        }
        $mapa = self::MAPA[strtolower($campo)] ?? null;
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
}
