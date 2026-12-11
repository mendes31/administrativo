<?php

declare(strict_types=1);

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use PDO;

class LogConsultasRepository extends DbConnection
{
    /**
     * @param array{usuario_id:?int,acao:string,formato:?string,filtros:?string,ip:?string,hostname:?string,user_agent:?string,criado_em:string} $data
     */
    public function insert(array $data): int
    {
        $sql = 'INSERT INTO adms_log_consultas
            (usuario_id, acao, formato, filtros, ip, hostname, user_agent, criado_em)
            VALUES
            (:usuario_id, :acao, :formato, :filtros, :ip, :hostname, :user_agent, :criado_em)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':usuario_id', $data['usuario_id'], $data['usuario_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':acao', $data['acao'], PDO::PARAM_STR);
        $stmt->bindValue(':formato', $data['formato'], $data['formato'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':filtros', $data['filtros'], $data['filtros'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':ip', $data['ip'], $data['ip'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':hostname', $data['hostname'], $data['hostname'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':user_agent', $data['user_agent'], $data['user_agent'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':criado_em', $data['criado_em'], PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->getConnection()->lastInsertId();
    }
}
