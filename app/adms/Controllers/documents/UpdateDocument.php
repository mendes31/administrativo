<?php

namespace App\adms\Controllers\documents;

use App\adms\Controllers\Services\PageLayoutService;
use App\adms\Controllers\Services\Validation\ValidationDocumentService;
use App\adms\Helpers\CSRFHelper;
use App\adms\Helpers\GenerateLog;
use App\adms\Models\Repository\GroupsPagesRepository;
use App\adms\Models\Repository\PackagesRepository;
use App\adms\Models\Repository\DocumentsRepository;
use App\adms\Models\Services\DocumentoArquivoService;
use App\adms\Views\Services\LoadViewService;

/**
 * Controller para editar documentos
 *
 * Esta classe é responsável por gerenciar a edição de informações de um documento existente. Inclui a validação dos dados
 * do formulário, a atualização das informações do documento no repositório e a renderização da visualização apropriada.
 * Caso haja algum problema, como um documento não encontrado ou dados inválidos, mensagens de erro são exibidas e registradas.
 *
 * @package App\adms\Controllers\documents
 * @author Rafael Mendes
 */
class UpdateDocument
{
    /** @var array|string|null $data Dados que devem ser enviados para a VIEW */
    private array|string|null $data = null;

    /**
     * Editar o documento.
     *
     * Este método gerencia o processo de edição de um documento. Recebe os dados do formulário, valida o CSRF token e
     * a existência do documento, e chama o método adequado para editar o documento ou carregar a visualização de edição.
     *
     * @param int|string $id ID do documento a ser editado.
     * 
     * @return void
     */
    public function index(int|string $id): void
    {
        // Receber os dados do formulário
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if (is_array($this->data['form']) && isset($this->data['form']['csrf_token'])) {
            if (!CSRFHelper::validateCSRFToken('form_update_document', $this->data['form']['csrf_token'])) {
                $_SESSION['error'] = 'Não foi possível confirmar o formulário. Abra a edição de novo.';
                header("Location: {$_ENV['URL_ADM']}update-document/$id");
                return;
            }
            $this->data['form']['id'] = (int) $id;
            $this->editDocument();
            return;
        }

        $viewDocument = new DocumentsRepository();
        $this->data['form'] = $viewDocument->getDocument((int) $id);
        if (is_array($this->data['form']) && !DocumentsRepository::editavel($this->data['form'])) {
            $_SESSION['error'] = 'Revisão vigente ou obsoleta não se edita. Na visualização, abra uma nova revisão.';
            header("Location: {$_ENV['URL_ADM']}view-document/$id");
            return;
        }
        if (!$this->data['form']) {
            GenerateLog::generateLog("error", "Documento não encontrado", ['id' => (int) $id]);
            $_SESSION['error'] = "Documento não encontrado!";
            header("Location: {$_ENV['URL_ADM']}list-documents");
            return;
        }

        $this->viewDocument();
    }

    /**
    * Carregar a visualização para edição do documento.
     *
     * Este método define o título do documento e
     * 
     * @return void
     */
    private function viewDocument(): void
    {
        // Instanciar o repositório para recuperar os pacotes
        $listPackagesPages = new PackagesRepository();
        $this->data['listPackagesPages'] = $listPackagesPages->getAllPackagesSelect();

        // Instanciar o repositório para recuperar os grupos
        $listgroupsPages = new GroupsPagesRepository();
        $this->data['listgroupsPages'] = $listgroupsPages->getAllGroupsPagesSelect();

        // Definir o título do documento
        // Ativar o item de menu
        // Apresentar ou ocultar botão 

        $pageElements = [
            'title_head' => 'Editar Documento',
            'menu' => 'list-documents',
            'buttonPermission' => ['ListDocuments', 'ViewDocument'],
        ];
        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements($pageElements));

        // Carregar a VIEW
        $loadView = new LoadViewService("adms/Views/documents/update", $this->data);
        $loadView->loadView();
    }

    /**
     * Editar o documento.
     *
     * Este método valida os dados do formulário, atualiza as informações do documento no repositório e lida com o resultado
     * da operação. Se a atualização for bem-sucedida, o documento é redirecionado para a visualização do documento editado.
     * Caso contrário, uma mensagem de erro é exibida e a visualização de edição é recarregada.
     * 
     * @return void
     */
    private function editDocument(): void
    {
        $senhaAssinatura = (string) ($this->data['form']['password'] ?? '');
        unset($this->data['form']['password']);

        // Validar os dados do formulário
        $this->data['form']['name_doc'] = $this->data['form']['name'] ?? $this->data['form']['name_doc'] ?? '';
        $this->data['form']['active'] = $this->data['form']['page_status'] ?? $this->data['form']['active'] ?? 1;
        $erroArquivo = DocumentoArquivoService::validar($_FILES['arquivo'] ?? []);
        if ($erroArquivo !== null) {
            $this->data['errors'][] = $erroArquivo;
        }
        $validationDocument = new ValidationDocumentService();
        $this->data['errors'] = $validationDocument->validate($this->data['form']);
        $assinatura = \App\adms\Models\Services\SensitiveActionService::validarAssinatura(
            trim((string) ($this->data['form']['motivo_codigo'] ?? '')),
            trim((string) ($this->data['form']['motivo_texto'] ?? '')),
            $senhaAssinatura
        );
        if (!$assinatura['success']) {
            $this->data['errors'][] = $assinatura['message'];
        }

        // Se houver erros de validação, recarregar a visualização
        if (!empty($this->data['errors'])) {
            $this->viewDocument();
            return;
        }

        // Atualizar o documento
        $documentUpdate = new DocumentsRepository();
        $atual = $documentUpdate->getDocument((int) $this->data['form']['id']);
        if (is_array($atual) && !DocumentsRepository::editavel($atual)) {
            $_SESSION['error'] = 'Revisão vigente ou obsoleta não se edita. Na visualização, abra uma nova revisão.';
            header("Location: {$_ENV['URL_ADM']}view-document/{$this->data['form']['id']}");
            return;
        }
        $enviado = $_FILES['arquivo'] ?? [];
        if ((int) ($enviado['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && ($enviado['name'] ?? '') !== '') {
            $this->data['form'] = array_merge(
                $this->data['form'],
                DocumentoArquivoService::guardar((int) $this->data['form']['id'], $enviado)
            );
        }
        $this->data['form']['senha_confirmada'] = '1';
        $result = $documentUpdate->updateDocument($this->data['form']);

        // Verificar o resultado da atualização
        if ($result) {
            $_SESSION['success'] = "Documento editado com sucesso!";
            header("Location: {$_ENV['URL_ADM']}view-document/{$this->data['form']['id']}");
        } else {
            $this->data['errors'][] = "Documento não editado!";
            $this->viewDocument();
        }
    }
}
