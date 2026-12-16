<?php

declare(strict_types=1);

namespace App\adms\Models\Repository;

use App\adms\Models\Services\DbConnection;
use App\adms\Models\Services\DocumentoArquivoService;
use App\adms\Models\Services\ElectronicSignatureService;
use App\adms\Models\Services\LogAlteracaoService;
use PDO;

class DocumentoLeituraRepository extends DbConnection
{
    public function gerar(int $documentoId): void
    {
        $stmt = $this->getConnection()->prepare(
            "INSERT INTO adms_documento_leituras
                (documento_id, usuario_id, usuario_nome, cargo_id, cargo_nome, situacao, created_at)
             SELECT dp.adms_document_id, u.id, u.name, p.id, p.name, 'pendente', :criado
             FROM adms_document_positions dp
             INNER JOIN adms_users u ON u.user_position_id = dp.adms_position_id AND u.status = 'Ativo'
             INNER JOIN adms_positions p ON p.id = dp.adms_position_id
             INNER JOIN adms_documents d ON d.id = dp.adms_document_id
             WHERE dp.adms_document_id = :documento
               AND dp.mandatory = 1
               AND d.classificacao = 'controlado'
               AND d.ciclo = 'vigente'
               AND NOT EXISTS (
                   SELECT 1 FROM adms_documento_leituras l
                   WHERE l.documento_id = dp.adms_document_id AND l.usuario_id = u.id
               )"
        );
        $stmt->bindValue(':criado', date('Y-m-d H:i:s'));
        $stmt->bindValue(':documento', $documentoId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** @return list<array<string, mixed>> */
    public function listar(int $documentoId): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id, usuario_id, usuario_nome, cargo_nome, situacao, assinatura, ciente_em
             FROM adms_documento_leituras
             WHERE documento_id = :documento
             ORDER BY situacao DESC, usuario_nome ASC'
        );
        $stmt->bindValue(':documento', $documentoId, PDO::PARAM_INT);
        $stmt->execute();
        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($linhas) ? $linhas : [];
    }

    public function confirmar(int $documentoId, int $usuarioId, string $senha): string
    {
        $conn = $this->getConnection();
        $propria = !$conn->inTransaction();
        try {
            if ($propria) {
                $conn->beginTransaction();
            }
            $busca = $conn->prepare(
                "SELECT id, situacao FROM adms_documento_leituras
                 WHERE documento_id = :documento AND usuario_id = :usuario
                 LIMIT 1 FOR UPDATE"
            );
            $busca->bindValue(':documento', $documentoId, PDO::PARAM_INT);
            $busca->bindValue(':usuario', $usuarioId, PDO::PARAM_INT);
            $busca->execute();
            $linha = $busca->fetch(PDO::FETCH_ASSOC);
            if (!is_array($linha) || (string) $linha['situacao'] !== 'pendente') {
                if ($propria && $conn->inTransaction()) {
                    $conn->rollBack();
                }

                return 'Não há leitura pendente para quem está logado.';
            }
            $conteudo = $this->conteudoDaLeitura($documentoId);
            $assinado = ElectronicSignatureService::assinar(
                $senha,
                'ciente',
                'adms_documento_leituras',
                (int) $linha['id'],
                $conteudo,
                preg_match('/^[a-f0-9]{64}$/', $conteudo) === 1 ? $conteudo : null
            );
            if (!$assinado['ok']) {
                throw new \RuntimeException($assinado['mensagem']);
            }
            $assinatura = $assinado['texto'];
            $stmt = $conn->prepare(
                "UPDATE adms_documento_leituras
                 SET situacao = 'ciente', assinatura = :assinatura, ciente_em = :ciente_em
                 WHERE id = :id AND situacao = 'pendente'"
            );
            $quando = date('Y-m-d H:i:s');
            $stmt->bindValue(':assinatura', mb_substr($assinatura, 0, 255));
            $stmt->bindValue(':ciente_em', $quando);
            $stmt->bindValue(':id', (int) $linha['id'], PDO::PARAM_INT);
            $stmt->execute();
            LogAlteracaoService::registrarAlteracao(
                'adms_documento_leituras',
                (int) $linha['id'],
                $usuarioId,
                'UPDATE',
                ['situacao' => 'pendente'],
                ['situacao' => 'ciente', 'assinatura' => mb_substr($assinatura, 0, 255), 'ciente_em' => $quando]
            );
            if ($propria && $conn->inTransaction()) {
                $conn->commit();
            }

            return '';
        } catch (\RuntimeException $e) {
            if ($propria && $conn->inTransaction()) {
                $conn->rollBack();
            }

            return $e->getMessage();
        } catch (\Throwable $e) {
            if ($propria && $conn->inTransaction()) {
                $conn->rollBack();
            }

            return 'Não foi possível confirmar a leitura.';
        }
    }

    private function conteudoDaLeitura(int $documentoId): string
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT cod_doc, version, arquivo_caminho FROM adms_documents WHERE id = :id'
        );
        $stmt->bindValue(':id', $documentoId, PDO::PARAM_INT);
        $stmt->execute();
        $documento = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($documento)) {
            return 'leitura|' . $documentoId;
        }
        $caminho = (string) ($documento['arquivo_caminho'] ?? '');
        if ($caminho !== '') {
            try {
                return DocumentoArquivoService::hashArquivo($caminho);
            } catch (\RuntimeException) {
            }
        }

        return (string) ($documento['cod_doc'] ?? '') . '|' . (string) ($documento['version'] ?? '') . '|leitura';
    }
}
