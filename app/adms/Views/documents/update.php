<?php

use App\adms\Helpers\CSRFHelper;

$nome = $this->data['form']['name'] ?? $this->data['form']['name_doc'] ?? '';
$status = $this->data['form']['page_status'] ?? $this->data['form']['active'] ?? '';
$classificacao = $this->data['form']['classificacao'] ?? 'nao_controlado';
$id = $this->data['form']['id'] ?? '';

?>

<div class="container-fluid px-4">

    <div class="mb-1 d-flex flex-column flex-sm-row gap-2">
        <h2 class="mt-3">Documento</h2>

        <ol class="breadcrumb mb-3 mt-0 mt-sm-3 ms-auto">
            <li class="breadcrumb-item">
                <a href="<?php echo $_ENV['URL_ADM']; ?>dashboard" class="text-decoration-none">Dashboard</a>
            </li>
            <li class="breadcrumb-item">
                <a href="<?php echo $_ENV['URL_ADM']; ?>list-documents" class="text-decoration-none">Documentos</a>
            </li>
            <li class="breadcrumb-item">Editar</li>
        </ol>
    </div>

    <div class="card mb-4 border-light shadow">

        <div class="card-header hstack gap-2">
            <span>Editar</span>
            <span class="ms-auto d-sm-flex flex-row">
            <?php
                if (in_array('ListDocuments', $this->data['buttonPermission'])) {
                    echo "<a href='{$_ENV['URL_ADM']}list-documents' class='btn btn-info btn-sm me-1 mb-1'><i class='fa-solid fa-list'></i> Listar</a> ";
                }
                if (in_array('ViewDocument', $this->data['buttonPermission']) && $id !== '') {
                    echo "<a href='{$_ENV['URL_ADM']}view-document/$id' class='btn btn-primary btn-sm me-1 mb-1'><i class='fa-regular fa-eye'></i> Visualizar</a> ";
                }
            ?>
            </span>
        </div>

        <div class="card-body">

            <?php include './app/adms/Views/partials/alerts.php'; ?>

            <?php if (!empty($this->data['errors'])): ?>
                <div class="alert alert-danger">
                    <?php foreach ($this->data['errors'] as $error) {
                        echo '<p>' . htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') . '</p>';
                    } ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" class="row g-3 js-assinatura-eletronica" data-assinatura-pergunta="<?= htmlspecialchars('Deseja realmente salvar a alteração do documento ' . $nome . '?', ENT_QUOTES, 'UTF-8') ?>">

                <input type="hidden" name="csrf_token" value="<?php echo CSRFHelper::generateCSRFToken('form_update_document'); ?>">
                <input type="hidden" name="id" id="id" value="<?php echo htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="col-12">
                    <label for="cod_doc" class="form-label">Código Documento</label>
                    <input type="text" name="cod_doc" class="form-control" id="cod_doc" value="<?php echo htmlspecialchars((string) ($this->data['form']['cod_doc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-12">
                    <label for="name" class="form-label">Nome</label>
                    <input type="text" name="name" class="form-control" id="name" value="<?php echo htmlspecialchars((string) $nome, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-md-4 col-sm-12">
                    <label for="version" class="form-label">Revisão</label>
                    <input type="text" name="version" class="form-control" id="version" value="<?php echo htmlspecialchars((string) ($this->data['form']['version'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-md-4 col-sm-12">
                    <label for="data_revisao" class="form-label">Data da revisão</label>
                    <input type="date" name="data_revisao" class="form-control" id="data_revisao" value="<?php echo htmlspecialchars(substr((string) ($this->data['form']['data_revisao'] ?? ''), 0, 10), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-md-4 col-sm-12">
                    <label for="data_aprovacao" class="form-label">Data da aprovação</label>
                    <input type="date" name="data_aprovacao" class="form-control" id="data_aprovacao" value="<?php echo htmlspecialchars(substr((string) ($this->data['form']['data_aprovacao'] ?? ''), 0, 10), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-12">
                    <label for="arquivo" class="form-label">Arquivo</label>
                    <input type="file" name="arquivo" class="form-control" id="arquivo" accept=".pdf,.doc,.docx,.xls,.xlsx">
                    <div class="form-text">
                        <?php if (!empty($this->data['form']['arquivo_nome'])) { ?>
                            Arquivo atual: <?php echo htmlspecialchars((string) $this->data['form']['arquivo_nome'], ENT_QUOTES, 'UTF-8'); ?>.
                            Envie outro só para substituir.
                        <?php } else { ?>
                            Este registro ainda não tem arquivo. Envie PDF, Word ou Excel, até 20 MB.
                        <?php } ?>
                    </div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <label for="page_status" class="form-label">Status</label>
                    <select name="page_status" class="form-select" id="page_status">
                        <option value="1" <?php echo (string) $status === '1' ? 'selected' : ''; ?>>Ativa</option>
                        <option value="0" <?php echo (string) $status === '0' ? 'selected' : ''; ?>>Inativa</option>
                    </select>
                </div>

                <div class="col-12">
                    <label for="classificacao" class="form-label">Classificação</label>
                    <select name="classificacao" class="form-select" id="classificacao">
                        <option value="nao_controlado" <?php echo $classificacao !== 'controlado' ? 'selected' : ''; ?>>Não controlado</option>
                        <option value="controlado" <?php echo $classificacao === 'controlado' ? 'selected' : ''; ?>>Controlado</option>
                    </select>
                    <div class="form-text">Não controlado permanece no navegador. Controlado em rascunho, revisão ou aprovação ainda se edita. Vigente e obsoleto não. A consulta e a via numerada abrem só na revisão vigente.</div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <label for="uso" class="form-label">Uso da via controlada</label>
                    <?php $uso = ($this->data['form']['uso'] ?? '') === 'formulario' ? 'formulario' : 'posto'; ?>
                    <select name="uso" class="form-select" id="uso">
                        <option value="posto" <?php echo $uso === 'posto' ? 'selected' : ''; ?>>Posto — recolher quando a revisão mudar</option>
                        <option value="formulario" <?php echo $uso === 'formulario' ? 'selected' : ''; ?>>Formulário — impresso e preenchido à mão</option>
                    </select>
                    <div class="form-text">Posto fica no setor e entra na lista de recolhimento. Formulário preenchido à mão não volta.</div>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-warning btn-sm">Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>
