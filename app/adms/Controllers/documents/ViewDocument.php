<?php

namespace App\adms\Controllers\documents;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\GenerateLog;
use App\adms\Models\Repository\DocumentoLeituraRepository;
use App\adms\Models\Repository\DocumentsRepository;
use App\adms\Models\Services\LogResumoService;
use App\adms\Models\Services\SensitiveActionService;
use App\adms\Views\Services\LoadViewService;

/**
 * Controller para visualizar um documento
 *
 * Esta classe é responsável por exibir as informações detalhadas de um documento específico. Ela recupera os dados
 * do documento a partir do repositório, valida se o documento existe e carrega a visualização apropriada. Se o documento
 * não for encontrado, uma mensagem de erro é exibida e o usuário é redirecionado para a página de lista de documentos.
 *
 * @package App\adms\Controllers\documents
 * @author Rafael Mendes de Oliveira
 */
class ViewDocument
{
    /** @var array|string|null $data Dados que devem ser enviados para a VIEW */
    private array|string|null $data = null;

    /**
     * Recuperar os detalhes do documento.
     *
     * Este método gerencia a recuperação e exibição dos detalhes de um documento específico. Ele valida o ID fornecido,
     * recupera os dados do documento do repositório e carrega a visualização. Se o documento não for encontrado, registra
     * um erro, exibe uma mensagem e redireciona para a página de lista de documentos.
     *
     * @param int|string $id ID do documento a ser visualizado.
     * 
     * @return void
     */
    public function index(int|string $id): void
    {
        // Validar se o ID é um valor inteiro
        if (!(int) $id) {
            // Registrar o erro e redirecionar
            GenerateLog::generateLog("error", "Documento não encontrado", ['id' => (int) $id]);
            $_SESSION['error'] = "Documento não encontrado!";
            header("Location: {$_ENV['URL_ADM']}list-documents");
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $this->ciclo((int) $id);
            return;
        }

        // Instanciar o Repository para recuperar o registro do banco de dados
        $viewDocuments = new DocumentsRepository();
        $this->data['document'] = $viewDocuments->getDocument((int) $id);

        // Verificar se encontrou o registro no banco de dados
        if (!$this->data['document']) {
            // Registrar o erro e redirecionar
            GenerateLog::generateLog("error", "Documento não encontrado", ['id' => (int) $id]);
            $_SESSION['error'] = "Documento não encontrado!";
            header("Location: {$_ENV['URL_ADM']}list-documents");
            return;
        }

        // Registrar a visualização do documento
        GenerateLog::generateLog("info", "Visualizado o documento.", ['id' => (int) $id]);

        $docId = (int) $id;
        $returnUrl = $_ENV['URL_ADM'] . 'view-document/' . $docId;
        $this->data['log_resumo'] = LogResumoService::getResumo('adms_documents', $docId, $returnUrl);
        $this->data['transicoes'] = (new DocumentsRepository())->transicoes($docId);
        $leituras = new DocumentoLeituraRepository();
        if (is_array($this->data['document']) && DocumentsRepository::podeAbrirControlado($this->data['document'])) {
            $leituras->gerar($docId);
        }
        $this->data['leituras'] = $leituras->listar($docId);

        // Definir o título da página
        $this->data['title_head'] = " Documento";

        // Ativar o item de menu
        $this->data['menu'] = "list-documents";

        // Definir o título da página
        // Ativar o item de menu
        // Apresentar ou ocultar botão 
        $pageElements = [
            'title_head' => 'Visualizar Documento',
            'menu' => 'list-documents',
            'buttonPermission' => ['ListDocuments', 'UpdateDocument', 'DeleteDocument', 'CreateDocument', 'ListDocumentPositions'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements($pageElements));

        // Carregar a VIEW
        $loadView = new LoadViewService("adms/Views/documents/view", $this->data);
        $loadView->loadView();
    }

    private function ciclo(int $id): void
    {
        $voltar = $_ENV['URL_ADM'] . 'view-document/' . $id;
        if (!CSRFHelper::validateCSRFToken('form_ciclo_documento', (string) ($_POST['csrf_token'] ?? ''))) {
            $_SESSION['error'] = 'Não foi possível confirmar. Abra o documento de novo.';
            header('Location: ' . $voltar);
            return;
        }
        $confirmacao = SensitiveActionService::validarConfirmacao((string) ($_POST['senha'] ?? ''), null, false);
        if (empty($confirmacao['success'])) {
            $_SESSION['error'] = (string) ($confirmacao['message'] ?? 'Senha incorreta.');
            header('Location: ' . $voltar);
            return;
        }
        $permissoes = (new PageLayoutService())->configurePageElements([
            'buttonPermission' => ['UpdateDocument', 'CreateDocument'],
        ]);
        $botoes = $permissoes['buttonPermission'] ?? [];
        $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
        $senha = (string) ($_POST['senha'] ?? '');
        $repositorio = new DocumentsRepository();
        if (($_POST['acao'] ?? '') === 'leitura') {
            $erroLeitura = (new DocumentoLeituraRepository())->confirmar($id, $usuarioId, $senha);
            $_SESSION[$erroLeitura === '' ? 'success' : 'error'] = $erroLeitura === ''
                ? 'Leitura confirmada.'
                : $erroLeitura;
            header('Location: ' . $voltar);
            return;
        }
        if (($_POST['acao'] ?? '') === 'nova_revisao') {
            if (!in_array('CreateDocument', $botoes, true)) {
                $_SESSION['error'] = 'Sem permissão para abrir uma nova revisão.';
                header('Location: ' . $voltar);
                return;
            }
            $resultado = $repositorio->novaRevisao($id, $usuarioId, $senha);
            if (($resultado['id'] ?? 0) > 0) {
                $_SESSION['success'] = 'Nova revisão aberta em rascunho. Altere o número da revisão e envie o arquivo. A revisão vigente continua valendo até a nova ser aprovada.';
                header('Location: ' . $_ENV['URL_ADM'] . 'view-document/' . $resultado['id']);
                return;
            }
            $_SESSION['error'] = (string) ($resultado['erro'] ?? 'Não foi possível abrir a nova revisão.');
            header('Location: ' . $voltar);
            return;
        }
        if (!in_array('UpdateDocument', $botoes, true)) {
            $_SESSION['error'] = 'Sem permissão para mudar a situação do documento.';
            header('Location: ' . $voltar);
            return;
        }
        $erro = $repositorio->transicionar($id, trim((string) ($_POST['destino'] ?? '')), $usuarioId, $senha);
        $_SESSION[$erro === '' ? 'success' : 'error'] = $erro === '' ? 'Situação do documento atualizada.' : $erro;
        header('Location: ' . $voltar);
    }
}
