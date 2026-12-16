<?php

use App\adms\Helpers\CSRFHelper;

?>
<div class="container-fluid px-4">

    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Documento</h2>

        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item">
                <a href="<?php echo $_ENV['URL_ADM']; ?>dashboard" class="text-decoration-none">Dashboard</a>
            </li>
            <li class="breadcrumb-item">
                <a href="<?php echo $_ENV['URL_ADM']; ?>list-documents" class="text-decoration-none">Documentos</a>
            </li>
            <li class="breadcrumb-item">Cadastrar</li>

        </ol>

    </div>

    <div class="card mb-4 border-light shadow">

        <div class="card-header hstack gap-2">
            <span>Cadastrar</span>

            <span class="ms-auto d-sm-flex flex-row">
            <?php
                if (in_array('ListDocuments', $this->data['buttonPermission'])) {
                    echo "<a href='{$_ENV['URL_ADM']}list-documents' class='btn btn-info btn-sm me-1 mb-1'><i class='fa-solid fa-list'></i> Listar</a> ";
                }
                ?>
            </span>

        </div>

        <div class="card-body">

            <?php include './app/adms/Views/partials/alerts.php'; ?>

            <?php if (!empty($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <?php if (!empty($this->data['errors'])): ?>
                <div class="alert alert-danger">
                    <?php foreach ($this->data['errors'] as $error) {
                        echo "<p>$error</p>";
                    } ?>
                </div>
            <?php endif; ?>

            <!-- Formulário para cadastrar um novo documento -->
            <form action="" method="POST" class="row g-3" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token" value="<?php echo CSRFHelper::generateCSRFToken('form_create_document'); ?>">

                <div class="col-12">
                    <label for="cod_doc" class="form-label">Código Documento</label>
                    <input type="text" name="cod_doc" class="form-control" id="cod_doc" placeholder="Código do documento" value="<?php echo $this->data['form']['cod_doc'] ?? ''; ?>">
                </div>

                <div class="col-12">
                    <label for="name" class="form-label">Nome</label>
                    <input type="text" name="name" class="form-control" id="name" placeholder="Nome do documento" value="<?php echo $this->data['form']['name'] ?? ''; ?>">
                </div>

                <div class="col-md-4 col-sm-12">
                    <label for="version" class="form-label">Revisão</label>
                    <input type="text" name="version" class="form-control" id="version" placeholder="Ex.: 1" value="<?php echo $this->data['form']['version'] ?? ''; ?>">
                </div>

                <div class="col-md-4 col-sm-12">
                    <label for="data_revisao" class="form-label">Data da revisão</label>
                    <input type="date" name="data_revisao" class="form-control" id="data_revisao" value="<?php echo htmlspecialchars((string) ($this->data['form']['data_revisao'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-md-4 col-sm-12">
                    <label for="data_aprovacao" class="form-label">Data da aprovação</label>
                    <input type="date" name="data_aprovacao" class="form-control" id="data_aprovacao" value="<?php echo htmlspecialchars((string) ($this->data['form']['data_aprovacao'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="col-12">
                    <label for="arquivo" class="form-label">Arquivo</label>
                    <input type="file" name="arquivo" class="form-control" id="arquivo" accept=".pdf,.doc,.docx,.xls,.xlsx">
                    <div class="form-text">PDF, Word ou Excel, até 20 MB. É o documento em si. Código e nome identificam o registro; o arquivo fica no servidor.</div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <label for="classificacao" class="form-label">Classificação</label>
                    <select name="classificacao" class="form-select" id="classificacao">
                        <?php $classificacao = $this->data['form']['classificacao'] ?? 'nao_controlado'; ?>
                        <option value="nao_controlado" <?php echo $classificacao === 'nao_controlado' ? 'selected' : ''; ?>>Não controlado</option>
                        <option value="controlado" <?php echo $classificacao === 'controlado' ? 'selected' : ''; ?>>Controlado</option>
                    </select>
                    <div class="form-text">Não controlado permanece nesta tela. Controlado nasce em rascunho. A consulta e a via numerada abrem só depois que a revisão estiver vigente.</div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <label for="uso" class="form-label">Uso da via controlada</label>
                    <select name="uso" class="form-select" id="uso">
                        <?php $uso = ($this->data['form']['uso'] ?? '') === 'formulario' ? 'formulario' : 'posto'; ?>
                        <option value="posto" <?php echo $uso === 'posto' ? 'selected' : ''; ?>>Posto — recolher quando a revisão mudar</option>
                        <option value="formulario" <?php echo $uso === 'formulario' ? 'selected' : ''; ?>>Formulário — impresso e preenchido à mão</option>
                    </select>
                    <div class="form-text">Vale para documento controlado. Posto fica no setor e entra na lista de recolhimento. Formulário não volta depois de preenchido.</div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <label for="page_status" class="form-label">Status</label>
                    <select name="page_status" class="form-select" id="page_status">
                        <option value="" selected>Selecione</option>
                        <option value="1" <?php echo isset($this->data['form']['page_status']) && $this->data['form']['page_status'] == 1 ? 'selected' : ''; ?>>Ativa</option>
                        <option value="0" <?php echo isset($this->data['form']['page_status']) && $this->data['form']['page_status'] == 0 ? 'selected' : ''; ?>>Inativa</option>
                    </select>
                </div>

                
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">Cadastrar</button>
                </div>

            </form>

        </div>

    </div>

</div>