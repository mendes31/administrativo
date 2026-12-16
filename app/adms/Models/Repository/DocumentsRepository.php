<?php

namespace App\adms\Models\Repository;

use App\adms\Helpers\GenerateLog;
use App\adms\Models\Services\DbConnection;
use App\adms\Models\Services\DocumentoArquivoService;
use App\adms\Models\Services\ElectronicSignatureService;
use App\adms\Models\Services\LogAlteracaoService;
use Exception;
use PDO;

/**
 * Repository responsável por buscar e manipular documentos no banco de dados.
 *
 * Esta classe fornece métodos para recuperar, criar, atualizar e deletar documentos no banco de dados.
 * Ela estende a classe `DbConnection` para gerenciar conexões com o banco de dados e utiliza o `GenerateLog`
 * para registrar erros que ocorrem durante as operações.
 *
 * @package App\adms\Models\Repository
 * @author Cesar <cesar@celke.com.br>
 */
class DocumentsRepository extends DbConnection
{   

    /**
     * Recuperar todos os documentos com paginação e filtros.
     *
     * @param int $page Número da página para recuperação de documentos (começa do 1).
     * @param int $limitResult Número máximo de resultados por página.
     * @param string $filterCodDoc Filtro de busca pelo código (parcial ou inteiro).
     * @param string $filterName Filtro de busca pelo nome (parcial ou inteiro).
     * @param string $filterVersion Filtro de busca pela versão (parcial ou inteiro).
     * @param string $filterStatus Filtro de busca pelo status ('1', '0' ou '').
     * @return array Lista de documentos recuperados do banco de dados.
     */
    public function getAllDocuments(int $page = 1, int $limitResult = 10, string $filterCodDoc = '', string $filterName = '', string $filterVersion = '', string $filterStatus = ''): array
    {
        $offset = max(0, ($page - 1) * $limitResult);
        $sql = 'SELECT id, cod_doc, name_doc, version, active, classificacao, ciclo, ciclo_formal, data_revisao, data_aprovacao, arquivo_nome, arquivo_extensao, arquivo_tamanho
                FROM adms_documents';
        $where = [];
        $params = [];
        if (!empty($filterCodDoc)) {
            $where[] = 'cod_doc LIKE :cod_doc';
            $params[':cod_doc'] = '%' . $filterCodDoc . '%';
        }
        if (!empty($filterName)) {
            $where[] = 'name_doc LIKE :name_doc';
            $params[':name_doc'] = '%' . $filterName . '%';
        }
        if (!empty($filterVersion)) {
            $where[] = 'version LIKE :version';
            $params[':version'] = '%' . $filterVersion . '%';
        }
        if ($filterStatus !== '' && ($filterStatus === '0' || $filterStatus === '1')) {
            $where[] = 'active = :active';
            $params[':active'] = (int)$filterStatus;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY name_doc ASC
                LIMIT :limit OFFSET :offset';
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limitResult, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Recuperar a quantidade total de documentos para paginação e filtros.
     *
     * @param string $filterCodDoc Filtro de busca pelo código (parcial ou inteiro).
     * @param string $filterName Filtro de busca pelo nome (parcial ou inteiro).
     * @param string $filterVersion Filtro de busca pela versão (parcial ou inteiro).
     * @param string $filterStatus Filtro de busca pelo status ('1', '0' ou '').
     * @return int Quantidade total de documentos encontrados no banco de dados.
     */
    public function getAmountDocuments(string $filterCodDoc = '', string $filterName = '', string $filterVersion = '', string $filterStatus = ''): int
    {
        $sql = 'SELECT COUNT(id) as amount_records
                FROM adms_documents';
        $where = [];
        $params = [];
        if (!empty($filterCodDoc)) {
            $where[] = 'cod_doc LIKE :cod_doc';
            $params[':cod_doc'] = '%' . $filterCodDoc . '%';
        }
        if (!empty($filterName)) {
            $where[] = 'name_doc LIKE :name_doc';
            $params[':name_doc'] = '%' . $filterName . '%';
        }
        if (!empty($filterVersion)) {
            $where[] = 'version LIKE :version';
            $params[':version'] = '%' . $filterVersion . '%';
        }
        if ($filterStatus !== '' && ($filterStatus === '0' || $filterStatus === '1')) {
            $where[] = 'active = :active';
            $params[':active'] = (int)$filterStatus;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $stmt = $this->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) ($stmt->fetch(PDO::FETCH_ASSOC)['amount_records'] ?? 0);
    }

    /**
     * Recuperar um documento específico pelo ID.
     *
     * @param int $id ID do documento a ser recuperado.
     * @return array|bool Detalhes do documento recuperado ou `false` se não encontrado.
     */
    public function getDocument(int $id): array|bool
    {
        // QUERY para recuperar o registro do banco de dados
        $sql = 'SELECT id, cod_doc, name_doc, version, active, classificacao, uso, ciclo, ciclo_formal, data_revisao, data_aprovacao, arquivo_nome, arquivo_extensao, arquivo_tamanho, arquivo_caminho, arquivo_hash, created_at, updated_at
                FROM adms_documents
                WHERE id = :id
                ORDER BY name_doc ASC';

        // Preparar a QUERY
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        // Executar a QUERY
        $stmt->execute();

        // Ler o registro e retornar
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Cadastrar um novo documento.
     *
     * Este método insere um novo documento na tabela `adms_documents`. Em caso de erro, um log é gerado.
     *
     * @param array $data Dados do documento a ser cadastrado, incluindo `cod_doc`, `name_doc`, `version`, `active`.
     * @return bool|int `true` se o documento foi criado com sucesso ou `false` em caso de erro.
     */
    public function createDocument(array $data): bool|int
    {
        try {            

            // QUERY para cadastrar documento
            $classificacao = self::normalizarClassificacao($data['classificacao'] ?? '');
            $ciclo = $classificacao === 'controlado' ? 'rascunho' : 'vigente';
            $sql = 'INSERT INTO adms_documents (cod_doc, name_doc, version, active, classificacao, uso, ciclo, data_revisao, data_aprovacao, created_at) VALUES (:cod_doc, :name_doc, :version, :active, :classificacao, :uso, :ciclo, :data_revisao, :data_aprovacao, :created_at)';

            // Preparar a QUERY
            $stmt = $this->getConnection()->prepare($sql);

            // Substituir os parâmetros da QUERY pelos valores
            $stmt->bindValue(':cod_doc', $data['cod_doc'], PDO::PARAM_STR);
            $stmt->bindValue(':name_doc', $data['name_doc'], PDO::PARAM_STR);   
            $stmt->bindValue(':version', $data['version'], PDO::PARAM_STR);
            $stmt->bindValue(':active', $ciclo === 'rascunho' ? 1 : $data['active'], PDO::PARAM_BOOL);
            $stmt->bindValue(':classificacao', $classificacao);
            $stmt->bindValue(':uso', self::normalizarUso($data['uso'] ?? ''));
            $stmt->bindValue(':ciclo', $ciclo);
            $this->bindData($stmt, ':data_revisao', self::dataOuNulo($data['data_revisao'] ?? null));
            $this->bindData($stmt, ':data_aprovacao', self::dataOuNulo($data['data_aprovacao'] ?? null));
            $stmt->bindValue(':created_at', date("Y-m-d H:i:s"));

            // Executar a QUERY
            $stmt->execute();

            // Retornar o ID do documento recém-cadastrado
            $documentId = $this->getConnection()->lastInsertId();

            // Registrar log de alteração
            if ($documentId) {
                $usuarioId = $_SESSION['user_id'] ?? 1; // ID do usuário logado ou 1 como padrão
                $logData = [
                    'cod_doc' => $data['cod_doc'],
                    'name_doc' => $data['name_doc'],
                    'version' => $data['version'],
                    'active' => $ciclo === 'rascunho' ? 1 : $data['active'],
                    'classificacao' => $classificacao,
                    'uso' => self::normalizarUso($data['uso'] ?? ''),
                    'ciclo' => $ciclo,
                    'data_revisao' => self::dataOuNulo($data['data_revisao'] ?? null),
                    'data_aprovacao' => self::dataOuNulo($data['data_aprovacao'] ?? null),
                    'created_at' => date("Y-m-d H:i:s")
                ];
                
                LogAlteracaoService::registrarAlteracao(
                    'adms_documents',
                    $documentId,
                    $usuarioId,
                    'INSERT',
                    [],
                    $logData
                );
            }

            return $documentId;
        } catch (Exception $e) {
            // Gerar log de erro
            GenerateLog::generateLog("error", "Documento não cadastrado.", ['cod_doc' => $data['cod_doc'], 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Atualizar os dados de um documento existente.
     *
     * Este método atualiza as informações de um documento existente. Em caso de erro, um log é gerado.
     *
     * @param array $data Dados atualizados do documento, incluindo `id`, `cod_doc`, `name_doc`, `version`, `active`.
     * @return bool `true` se a atualização foi bem-sucedida ou `false` em caso de erro.
     */
    public function updateDocument(array $data): bool
    {
        $conn = $this->getConnection();
        $transacaoPropria = !$conn->inTransaction();
        try {
            if ($transacaoPropria) {
                $conn->beginTransaction();
            }
            // Recuperar dados antigos antes da atualização
            $oldData = $this->getDocument($data['id']);
            if (is_array($oldData) && !self::editavel($oldData)) {
                if ($transacaoPropria && $conn->inTransaction()) {
                    $conn->rollBack();
                }
                return false;
            }
            
            // QUERY para atualizar documento
            $classificacaoNova = self::normalizarClassificacao($data['classificacao'] ?? '');
            $cicloGravar = is_array($oldData) ? (string) ($oldData['ciclo'] ?? 'vigente') : 'vigente';
            if ($classificacaoNova === 'controlado' && is_array($oldData) && ($oldData['classificacao'] ?? '') !== 'controlado') {
                $cicloGravar = 'rascunho';
            }
            if ($classificacaoNova !== 'controlado') {
                $cicloGravar = !empty($data['active']) ? 'vigente' : 'obsoleto';
            }
            $sql = 'UPDATE adms_documents SET 
                    cod_doc = :cod_doc, 
                    name_doc = :name_doc, 
                    version = :version, 
                    active = :active,
                    classificacao = :classificacao,
                    uso = :uso,
                    ciclo = :ciclo,
                    data_revisao = :data_revisao,
                    data_aprovacao = :data_aprovacao,
                    updated_at = :updated_at';
            $comArquivo = isset($data['arquivo_nome']);
            if ($comArquivo) {
                $sql .= ', arquivo_nome = :arquivo_nome, arquivo_extensao = :arquivo_extensao, arquivo_tamanho = :arquivo_tamanho, arquivo_caminho = :arquivo_caminho';
            }

            $sql .= ' WHERE id = :id';

            // Preparar a QUERY
            $stmt = $this->getConnection()->prepare($sql);

            // Substituir os parâmetros da QUERY pelos valores 
            $stmt->bindValue(':cod_doc', $data['cod_doc'], PDO::PARAM_STR);
            $stmt->bindValue(':name_doc', $data['name_doc'], PDO::PARAM_STR);
            $stmt->bindValue(':version', $data['version'], PDO::PARAM_STR);
            $stmt->bindValue(':active', $data['active'], PDO::PARAM_BOOL);
            $stmt->bindValue(':classificacao', $classificacaoNova);
            $stmt->bindValue(':uso', self::normalizarUso($data['uso'] ?? ''));
            $stmt->bindValue(':ciclo', $cicloGravar);
            $this->bindData($stmt, ':data_revisao', self::dataOuNulo($data['data_revisao'] ?? null));
            $this->bindData($stmt, ':data_aprovacao', self::dataOuNulo($data['data_aprovacao'] ?? null));
            if ($comArquivo) {
                $stmt->bindValue(':arquivo_nome', (string) $data['arquivo_nome']);
                $stmt->bindValue(':arquivo_extensao', (string) $data['arquivo_extensao']);
                $stmt->bindValue(':arquivo_tamanho', (int) $data['arquivo_tamanho'], PDO::PARAM_INT);
                $stmt->bindValue(':arquivo_caminho', (string) $data['arquivo_caminho']);
            }
            $stmt->bindValue(':updated_at', date("Y-m-d H:i:s"));
            $stmt->bindValue(':id', $data['id'], PDO::PARAM_INT);

            // Executar a QUERY
            $result = $stmt->execute();

            // Registrar log de alteração se a atualização foi bem-sucedida
            if ($result && $oldData) {
                $usuarioId = $_SESSION['user_id'] ?? 1; // ID do usuário logado ou 1 como padrão
                $newData = array_merge($oldData, [
                    'cod_doc' => $data['cod_doc'],
                    'name_doc' => $data['name_doc'],
                    'version' => $data['version'],
                    'active' => $data['active'],
                    'classificacao' => $classificacaoNova,
                    'uso' => self::normalizarUso($data['uso'] ?? ''),
                    'ciclo' => $cicloGravar,
                    'data_revisao' => self::dataOuNulo($data['data_revisao'] ?? null),
                    'data_aprovacao' => self::dataOuNulo($data['data_aprovacao'] ?? null),
                    'arquivo_nome' => $data['arquivo_nome'] ?? ($oldData['arquivo_nome'] ?? null),
                    'arquivo_extensao' => $data['arquivo_extensao'] ?? ($oldData['arquivo_extensao'] ?? null),
                    'arquivo_tamanho' => $data['arquivo_tamanho'] ?? ($oldData['arquivo_tamanho'] ?? null),
                    'updated_at' => date("Y-m-d H:i:s")
                ]);
                
                LogAlteracaoService::registrarAlteracao(
                    'adms_documents',
                    $data['id'],
                    $usuarioId,
                    'UPDATE',
                    $oldData,
                    $newData
                );
                (new LogJustificativasRepository())->exigirEVincular(
                    'adms_documents',
                    (int) $data['id'],
                    (int) $usuarioId,
                    (string) ($data['motivo_codigo'] ?? ''),
                    (string) ($data['motivo_texto'] ?? ''),
                    ($data['senha_confirmada'] ?? '') === '1'
                );
            }
            if ($transacaoPropria && $conn->inTransaction()) {
                $conn->commit();
            }

            return $result;
        } catch (Exception $e) {
            if (isset($transacaoPropria, $conn) && $transacaoPropria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            // Gerar log de erro
            GenerateLog::generateLog("error", "Documento não editado.", ['id' => $data['id'], 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Deletar um documento pelo ID.
     *
     * Este método remove um documento específico da tabela `adms_documents`. Em caso de erro, um log é gerado.
     *
     * @param int $id ID do documento a ser deletado.
     * @return bool `true` se o documento foi deletado com sucesso ou `false` em caso de erro.
     */
        public function deleteDocument(int $id, string $motivoCodigo = '', string $motivoTexto = '', bool $senhaConfirmada = false): bool
    {
        $conn = $this->getConnection();
        $transacaoPropria = !$conn->inTransaction();
        try {
            if ($transacaoPropria) {
                $conn->beginTransaction();
            }
            // Recuperar dados antes da exclusão
            $oldData = $this->getDocument($id);
            if (is_array($oldData) && !self::podeApagar($oldData)) {
                if ($transacaoPropria && $conn->inTransaction()) {
                    $conn->rollBack();
                }
                return false;
            }
           
            $sql = 'DELETE FROM adms_documents WHERE id = :id LIMIT 1';

            // Preparar a QUERY
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);

            // Executar a QUERY
            $stmt->execute();

            // Verificar o número de linhas afetadas
            $affectedRows = $stmt->rowCount();

            if ($affectedRows > 0) {
                // Registrar log de alteração se a exclusão foi bem-sucedida
                if ($oldData) {
                    $usuarioId = $_SESSION['user_id'] ?? 1; // ID do usuário logado ou 1 como padrão
                    LogAlteracaoService::registrarAlteracao(
                        'adms_documents',
                        $id,
                        $usuarioId,
                        'DELETE',
                        $oldData,
                        []
                    );
                    (new LogJustificativasRepository())->exigirEVincular(
                        'adms_documents',
                        $id,
                        (int) $usuarioId,
                        $motivoCodigo,
                        $motivoTexto,
                        $senhaConfirmada
                    );
                }
            if ($transacaoPropria && $conn->inTransaction()) {
                $conn->commit();
            }
                
                return true;
            } else {
                // Gerar log de erro
                GenerateLog::generateLog("error", "Documento não apagado.", ['id' => $id]);

                return false;
            }
        } catch (Exception $e) {
            if ($transacaoPropria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            // Gerar log de erro
            GenerateLog::generateLog("error", "Documento não apagado.", ['id' => $id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function getDocumentsArray(): array|bool
    {

        // QUERY para recuperar os registros do banco de dados
        $sql = 'SELECT id
                FROM adms_documents';

        // Preparar a QUERY
        $stmt = $this->getConnection()->prepare($sql);

        // Executar a QUERY
        $stmt->execute();

        // Ler os registros
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Retornar apenas os valores de 'id' como array simples
        return $result ? array_column($result, 'id') : false;
    }

    public function getAllDocumentsFull(): array
    {

        // QUERY para recuperar os registros do banco de dados
        $sql = 'SELECT id, cod_doc, name_doc, version, active, classificacao, ciclo, ciclo_formal, data_revisao, data_aprovacao, arquivo_nome, arquivo_extensao, arquivo_tamanho
                FROM adms_documents
                ORDER BY name_doc ASC';

        // Preparar a QUERY
        $stmt = $this->getConnection()->prepare($sql);

        // Executar a QUERY
        $stmt->execute();

        // Ler os registros e retornar
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function normalizarClassificacao(mixed $valor): string
    {
        return $valor === 'controlado' ? 'controlado' : 'nao_controlado';
    }

    public static function normalizarUso(mixed $valor): string
    {
        return $valor === 'formulario' ? 'formulario' : 'posto';
    }

    public static function rotuloUso(mixed $valor): string
    {
        return self::normalizarUso($valor) === 'formulario' ? 'Formulário' : 'Posto';
    }

    public static function rotuloClassificacao(mixed $valor): string
    {
        return self::normalizarClassificacao($valor) === 'controlado' ? 'Controlado' : 'Não controlado';
    }

    public function gravarArquivo(int $id, array $arquivo): bool
    {
        $hash = null;
        try {
            $hash = DocumentoArquivoService::hashArquivo((string) $arquivo['arquivo_caminho']);
        } catch (\RuntimeException) {
            $hash = null;
        }
        $stmt = $this->getConnection()->prepare(
            'UPDATE adms_documents
             SET arquivo_nome = :nome, arquivo_extensao = :extensao, arquivo_tamanho = :tamanho, arquivo_caminho = :caminho, arquivo_hash = :hash, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->bindValue(':nome', $arquivo['arquivo_nome']);
        $stmt->bindValue(':extensao', $arquivo['arquivo_extensao']);
        $stmt->bindValue(':tamanho', (int) $arquivo['arquivo_tamanho'], PDO::PARAM_INT);
        $stmt->bindValue(':caminho', $arquivo['arquivo_caminho']);
        if ($hash === null) {
            $stmt->bindValue(':hash', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':hash', $hash);
        }
        $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public static function dataOuNulo(mixed $valor): ?string
    {
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }
        $data = \DateTime::createFromFormat('Y-m-d', substr($texto, 0, 10));

        return $data instanceof \DateTime ? $data->format('Y-m-d') : null;
    }

    private function bindData(\PDOStatement $stmt, string $chave, ?string $valor): void
    {
        if ($valor === null) {
            $stmt->bindValue($chave, null, PDO::PARAM_NULL);
            return;
        }
        $stmt->bindValue($chave, $valor);
    }

    public static function rotuloCiclo(mixed $valor): string
    {
        return match ((string) $valor) {
            'rascunho' => 'Rascunho',
            'revisao' => 'Revisão',
            'aprovacao' => 'Aprovação',
            'obsoleto' => 'Obsoleto',
            'novo' => 'Nova revisão',
            default => 'Vigente',
        };
    }

    public static function rotuloSituacao(array $documento): string
    {
        if (($documento['classificacao'] ?? '') === 'controlado') {
            return self::rotuloCiclo($documento['ciclo'] ?? 'vigente');
        }

        return !empty($documento['active']) ? 'Ativa' : 'Inativa';
    }

    /** @return array<string, string> */
    public static function destinos(string $ciclo): array
    {
        return match ($ciclo) {
            'rascunho' => ['revisao' => 'Enviar para revisão'],
            'revisao' => ['aprovacao' => 'Enviar para aprovação', 'rascunho' => 'Devolver ao rascunho'],
            'aprovacao' => ['vigente' => 'Aprovar', 'revisao' => 'Devolver à revisão'],
            'vigente' => ['obsoleto' => 'Tornar obsoleto'],
            default => [],
        };
    }

    public static function editavel(array $documento): bool
    {
        if (($documento['classificacao'] ?? '') !== 'controlado') {
            return true;
        }

        $ciclo = (string) ($documento['ciclo'] ?? 'vigente');
        if (in_array($ciclo, ['rascunho', 'revisao', 'aprovacao'], true)) {
            return true;
        }

        return $ciclo === 'vigente' && (int) ($documento['ciclo_formal'] ?? 0) !== 1;
    }

    public static function podeApagar(array $documento): bool
    {
        if (($documento['classificacao'] ?? '') !== 'controlado') {
            return true;
        }

        return (string) ($documento['ciclo'] ?? 'vigente') === 'rascunho';
    }

    public static function podeAbrirControlado(array $documento): bool
    {
        return ($documento['classificacao'] ?? '') === 'controlado'
            && (string) ($documento['ciclo'] ?? 'vigente') === 'vigente';
    }

    /** @return list<array<string, mixed>> */
    public function transicoes(int $documentoId): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT de_ciclo, para_ciclo, assinatura, created_at
             FROM adms_documento_ciclo
             WHERE documento_id = :id
             ORDER BY id DESC
             LIMIT 8'
        );
        $stmt->bindValue(':id', $documentoId, PDO::PARAM_INT);
        $stmt->execute();
        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($linhas) ? $linhas : [];
    }

    public function transicionar(int $id, string $destino, int $usuarioId, string $senha): string
    {
        $conn = $this->getConnection();
        $propria = !$conn->inTransaction();
        try {
            if ($propria) {
                $conn->beginTransaction();
            }
            $documento = $this->bloquear($id);
            if ($documento === null) {
                throw new \RuntimeException('Documento não encontrado.');
            }
            if (($documento['classificacao'] ?? '') !== 'controlado') {
                throw new \RuntimeException('Documento não controlado não usa este ciclo.');
            }
            $atual = (string) ($documento['ciclo'] ?? 'vigente');
            if (!array_key_exists($destino, self::destinos($atual))) {
                throw new \RuntimeException('Essa passagem não é permitida.');
            }
            if ($destino === 'vigente' && trim((string) ($documento['arquivo_caminho'] ?? '')) === '') {
                throw new \RuntimeException('Envie o arquivo antes de aprovar.');
            }
            if ($destino === 'vigente' && $this->revisaoVigenteIgual($documento)) {
                throw new \RuntimeException('A revisão vigente já usa este número. Altere a revisão antes de aprovar.');
            }

            $this->gravarCiclo($documento, $destino, $usuarioId, $senha);
            if ($destino === 'vigente') {
                $this->obsoletarAnteriores($documento, $usuarioId, $senha);
                (new DocumentoLeituraRepository())->gerar((int) $documento['id']);
            }
            if ($propria && $conn->inTransaction()) {
                $conn->commit();
            }

            return '';
        } catch (\RuntimeException $e) {
            if ($propria && $conn->inTransaction()) {
                $conn->rollBack();
            }

            return $e->getMessage();
        } catch (Exception $e) {
            if ($propria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            GenerateLog::generateLog('error', 'Ciclo do documento não atualizado.', ['id' => $id, 'error' => $e->getMessage()]);

            return 'Não foi possível mudar a situação.';
        }
    }

    /** @return array{id: int, erro: string} */
    public function novaRevisao(int $id, int $usuarioId, string $senha): array
    {
        $conn = $this->getConnection();
        $propria = !$conn->inTransaction();
        try {
            if ($propria) {
                $conn->beginTransaction();
            }
            $documento = $this->bloquear($id);
            if ($documento === null || !self::podeAbrirControlado($documento)) {
                throw new \RuntimeException('A nova revisão nasce a partir da revisão vigente.');
            }
            $stmt = $conn->prepare(
                'INSERT INTO adms_documents (cod_doc, name_doc, version, active, classificacao, uso, ciclo, created_at)
                 VALUES (:cod_doc, :name_doc, :version, 1, :classificacao, :uso, :ciclo, :created_at)'
            );
            $stmt->bindValue(':cod_doc', $documento['cod_doc']);
            $stmt->bindValue(':name_doc', $documento['name_doc']);
            $stmt->bindValue(':version', $documento['version']);
            $stmt->bindValue(':classificacao', 'controlado');
            $stmt->bindValue(':uso', self::normalizarUso($documento['uso'] ?? ''));
            $stmt->bindValue(':ciclo', 'rascunho');
            $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
            $stmt->execute();
            $novoId = (int) $conn->lastInsertId();
            $this->copiarCargos($id, $novoId);
            $assinado = ElectronicSignatureService::assinar(
                $senha,
                'elaborado',
                'adms_documents',
                $novoId,
                (string) $documento['cod_doc'] . '|' . (string) $documento['version'] . '|novo|rascunho'
            );
            if (!$assinado['ok']) {
                throw new \RuntimeException($assinado['mensagem']);
            }
            $this->registrarPassagem($novoId, '', 'rascunho', $usuarioId, $assinado['texto']);
            LogAlteracaoService::registrarAlteracao(
                'adms_documents',
                $novoId,
                $usuarioId,
                'INSERT',
                [],
                [
                    'cod_doc' => $documento['cod_doc'],
                    'name_doc' => $documento['name_doc'],
                    'version' => $documento['version'],
                    'ciclo' => 'rascunho',
                    'origem_id' => $id,
                ]
            );
            if ($propria && $conn->inTransaction()) {
                $conn->commit();
            }

            return ['id' => $novoId, 'erro' => ''];
        } catch (\RuntimeException $e) {
            if ($propria && $conn->inTransaction()) {
                $conn->rollBack();
            }

            return ['id' => 0, 'erro' => $e->getMessage()];
        } catch (Exception $e) {
            if ($propria && $conn->inTransaction()) {
                $conn->rollBack();
            }
            GenerateLog::generateLog('error', 'Nova revisão não aberta.', ['id' => $id, 'error' => $e->getMessage()]);

            return ['id' => 0, 'erro' => 'Não foi possível abrir a nova revisão.'];
        }
    }

    /** @return array<string, mixed>|null */
    private function bloquear(int $id): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT id, cod_doc, name_doc, version, active, classificacao, uso, ciclo, data_revisao, data_aprovacao, arquivo_caminho
             FROM adms_documents WHERE id = :id FOR UPDATE'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $documento = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($documento) ? $documento : null;
    }

    /** @param array<string, mixed> $documento */
    private function revisaoVigenteIgual(array $documento): bool
    {
        $stmt = $this->getConnection()->prepare(
            "SELECT id FROM adms_documents
             WHERE cod_doc = :cod AND ciclo = 'vigente' AND id <> :id AND version = :version
             LIMIT 1"
        );
        $stmt->bindValue(':cod', $documento['cod_doc']);
        $stmt->bindValue(':id', (int) $documento['id'], PDO::PARAM_INT);
        $stmt->bindValue(':version', $documento['version']);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $documento */
    private function gravarCiclo(array $documento, string $destino, int $usuarioId, string $senha, string $complemento = ''): void
    {
        $atual = (string) ($documento['ciclo'] ?? 'vigente');
        $conteudo = $this->conteudoDaPassagem($documento, $atual, $destino);
        $assinado = ElectronicSignatureService::assinar(
            $senha,
            ElectronicSignatureService::significadoDaPassagem($atual, $destino),
            'adms_documents',
            (int) $documento['id'],
            $conteudo,
            $destino === 'vigente' ? $conteudo : null
        );
        if (!$assinado['ok']) {
            throw new \RuntimeException($assinado['mensagem']);
        }
        $assinatura = $assinado['texto'];
        if ($complemento !== '') {
            $assinatura = mb_substr($assinatura . '; ' . $complemento, 0, 255);
        }
        $sql = 'UPDATE adms_documents SET ciclo = :ciclo, active = :active, ciclo_formal = :ciclo_formal, updated_at = :updated_at';
        if ($destino === 'vigente') {
            $sql .= ', data_aprovacao = :data_aprovacao';
        }
        if ($destino === 'revisao' && trim((string) ($documento['data_revisao'] ?? '')) === '') {
            $sql .= ', data_revisao = :data_revisao';
        }
        $sql .= ' WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':ciclo', $destino);
        $stmt->bindValue(':active', $destino === 'obsoleto' ? 0 : 1, PDO::PARAM_INT);
        $stmt->bindValue(':ciclo_formal', in_array($destino, ['vigente', 'obsoleto'], true) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
        if ($destino === 'vigente') {
            $stmt->bindValue(':data_aprovacao', date('Y-m-d'));
        }
        if ($destino === 'revisao' && trim((string) ($documento['data_revisao'] ?? '')) === '') {
            $stmt->bindValue(':data_revisao', date('Y-m-d'));
        }
        $stmt->bindValue(':id', (int) $documento['id'], PDO::PARAM_INT);
        $stmt->execute();
        $this->registrarPassagem((int) $documento['id'], $atual, $destino, $usuarioId, $assinatura);
        $novo = $documento;
        $novo['ciclo'] = $destino;
        $novo['active'] = $destino === 'obsoleto' ? 0 : 1;
        LogAlteracaoService::registrarAlteracao(
            'adms_documents',
            (int) $documento['id'],
            $usuarioId,
            'UPDATE',
            $documento,
            $novo
        );
    }

    /** @param array<string, mixed> $documento */
    private function obsoletarAnteriores(array $documento, int $usuarioId, string $senha): void
    {
        $stmt = $this->getConnection()->prepare(
            "SELECT id, cod_doc, name_doc, version, active, classificacao, uso, ciclo, arquivo_caminho
             FROM adms_documents
             WHERE cod_doc = :cod AND ciclo = 'vigente' AND id <> :id
             FOR UPDATE"
        );
        $stmt->bindValue(':cod', $documento['cod_doc']);
        $stmt->bindValue(':id', (int) $documento['id'], PDO::PARAM_INT);
        $stmt->execute();
        $anteriores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!is_array($anteriores)) {
            return;
        }
        $nota = 'substituída pela revisão ' . (string) $documento['version'];
        foreach ($anteriores as $anterior) {
            if (is_array($anterior)) {
                $this->gravarCiclo($anterior, 'obsoleto', $usuarioId, $senha, $nota);
            }
        }
    }

    private function copiarCargos(int $origemId, int $destinoId): void
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO adms_document_positions (mandatory, adms_document_id, adms_position_id, created_at)
             SELECT mandatory, :destino, adms_position_id, :criado
             FROM adms_document_positions
             WHERE adms_document_id = :origem'
        );
        $stmt->bindValue(':destino', $destinoId, PDO::PARAM_INT);
        $stmt->bindValue(':criado', date('Y-m-d H:i:s'));
        $stmt->bindValue(':origem', $origemId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** @param array<string, mixed> $documento */
    private function conteudoDaPassagem(array $documento, string $de, string $para): string
    {
        $caminho = (string) ($documento['arquivo_caminho'] ?? '');
        $hashArquivo = '';
        if ($caminho !== '') {
            try {
                $hashArquivo = DocumentoArquivoService::hashArquivo($caminho);
            } catch (\RuntimeException $e) {
                if ($para === 'vigente') {
                    throw $e;
                }
            }
        } elseif ($para === 'vigente') {
            throw new \RuntimeException('Envie o arquivo antes de aprovar.');
        }
        if ($para === 'vigente') {
            $this->guardarHash((int) $documento['id'], $hashArquivo);

            return $hashArquivo;
        }

        return (string) ($documento['cod_doc'] ?? '') . '|' . (string) ($documento['version'] ?? '')
            . '|' . $de . '|' . $para . '|' . $hashArquivo;
    }

    private function guardarHash(int $id, string $hash): void
    {
        $stmt = $this->getConnection()->prepare(
            'UPDATE adms_documents SET arquivo_hash = :hash WHERE id = :id'
        );
        $stmt->bindValue(':hash', $hash);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function registrarPassagem(int $documentoId, string $de, string $para, int $usuarioId, string $assinatura): void
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO adms_documento_ciclo (documento_id, de_ciclo, para_ciclo, usuario_id, assinatura, created_at)
             VALUES (:documento_id, :de_ciclo, :para_ciclo, :usuario_id, :assinatura, :created_at)'
        );
        $stmt->bindValue(':documento_id', $documentoId, PDO::PARAM_INT);
        $stmt->bindValue(':de_ciclo', $de === '' ? 'novo' : $de);
        $stmt->bindValue(':para_ciclo', $para);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':assinatura', mb_substr($assinatura, 0, 255));
        $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
        $stmt->execute();
    }
}
