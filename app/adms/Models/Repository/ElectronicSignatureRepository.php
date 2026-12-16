<?php

declare(strict_types=1);

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use PDO;

class ElectronicSignatureRepository extends DbConnection
{
    /** @param array{usuario_id: int, usuario_nome: string, significado: string, tabela: string, registro_id: int, conteudo_hash: string, ip: string, texto: string} $dados */
    public function inserir(array $dados): void
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO adms_signatures
                (usuario_id, usuario_nome, significado, tabela, registro_id, conteudo_hash, ip, texto, created_at)
             VALUES
                (:usuario_id, :usuario_nome, :significado, :tabela, :registro_id, :conteudo_hash, :ip, :texto, :created_at)'
        );
        $stmt->bindValue(':usuario_id', $dados['usuario_id'], PDO::PARAM_INT);
        $stmt->bindValue(':usuario_nome', $dados['usuario_nome']);
        $stmt->bindValue(':significado', $dados['significado']);
        $stmt->bindValue(':tabela', $dados['tabela']);
        $stmt->bindValue(':registro_id', $dados['registro_id'], PDO::PARAM_INT);
        $stmt->bindValue(':conteudo_hash', $dados['conteudo_hash']);
        $stmt->bindValue(':ip', $dados['ip']);
        $stmt->bindValue(':texto', $dados['texto']);
        $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
        $stmt->execute();
    }
}
