<?php

use App\adms\Helpers\CSRFHelper;

// Gera o token CSRF para proteger o formulário de deleção
$csrf_token = CSRFHelper::generateCSRFToken('form_delete_document');
include __DIR__ . '/../partials/motivo_trilha_script.php';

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
            <li class="breadcrumb-item">Visualizar</li>

        </ol>

    </div>

    <div class="card mb-4 border-light shadow">

        <div class="card-header d-flex flex-column flex-sm-row gap-2">
            <span>Visualizar</span>

            <span class="ms-sm-auto d-sm-flex flex-row">
                <?php
                if (in_array('ListDocuments', $this->data['buttonPermission'])) {
                    echo "<a href='{$_ENV['URL_ADM']}list-documents' class='btn btn-info btn-sm me-1 mb-1'><i class='fa-solid fa-list'></i> Listar</a> ";
                }

                $id = ($this->data['document']['id'] ?? '');

                if (in_array('UpdateDocument', $this->data['buttonPermission'])) {
                    echo "<a href='{$_ENV['URL_ADM']}update-document/$id' class='btn btn-warning btn-sm me-1 mb-1'><i class='fa-solid fa-pen-to-square'></i> Editar</a>";
                }
                $log_resumo = $this->data['log_resumo'] ?? [];
                $log_btn_class = 'btn btn-outline-info btn-sm me-1 mb-1';
                include __DIR__ . '/../partials/button_log_alteracoes.php';
                if ($id !== '' && ($this->data['document']['classificacao'] ?? '') === 'controlado') {
                    echo "<button type='button' class='btn btn-success btn-sm me-1 mb-1' onclick='abrirVisualizadorDocumento($id)'><i class='fa-solid fa-display'></i> Abrir no visualizador</button>";
                }
                if (in_array('DeleteDocument', $this->data['buttonPermission'])) {
                ?>

                    <!-- Formulário para deletar nível de acesso -->
                        <form id="formDelete<?php echo ($this->data['document']['id'] ?? ''); ?>" action="<?php echo $_ENV['URL_ADM']; ?>delete-document" method="POST">

                        <!-- Campo oculto para o token CSRF -->
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                        <!-- Campo oculto para o ID do nível de acesso -->
                        <input type="hidden" name="id" id="id" value="<?php echo ($this->data['document']['id'] ?? ''); ?>">

                        <!-- Botão para submeter o formulário -->
                        <button type="button" class="btn btn-danger btn-sm me-1 mb-1" onclick="confirmDeletionComMotivo(event, 'formDelete<?php echo ($this->data['document']['id'] ?? ''); ?>', <?= htmlspecialchars(json_encode('Deseja realmente excluir o documento ' . ($this->data['document']['cod_doc'] ?? '') . ' — ' . ($this->data['document']['name_doc'] ?? '') . '?', JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"><i class="fa-regular fa-trash-can"></i> Apagar</button>

                    </form>
                <?php } ?>
                </form>

            </span>
        </div>

        <div class="card-body">

            <?php // Inclui o arquivo que exibe mensagens de sucesso e erro
            include './app/adms/Views/partials/alerts.php';

            // Verifica se há usuários no array
            if (isset($this->data['document'])) {

                // Extrai variáveis do array $this->data['document'] para fácil acesso
                extract($this->data['document']);
            ?>

                <dl class="row">

                    <dt class="col-sm-3">ID: </dt>
                    <dd class="col-sm-9"><?php echo $id; ?></dd>

                    <dt class="col-sm-3">Código: </dt>
                    <dd class="col-sm-9"><?php echo $cod_doc; ?></dd>

                    <dt class="col-sm-3">Nome: </dt>
                    <dd class="col-sm-9"><?php echo $name_doc; ?></dd>

                    <dt class="col-sm-3">Revisão: </dt>
                    <dd class="col-sm-9"><?php echo $version; ?></dd>

                    <dt class="col-sm-3">Data da revisão: </dt>
                    <dd class="col-sm-9"><?php echo !empty($data_revisao) ? date('d/m/Y', strtotime((string) $data_revisao)) : '—'; ?></dd>

                    <dt class="col-sm-3">Data da aprovação: </dt>
                    <dd class="col-sm-9"><?php echo !empty($data_aprovacao) ? date('d/m/Y', strtotime((string) $data_aprovacao)) : '—'; ?></dd>

                    <dt class="col-sm-3">Arquivo: </dt>
                    <dd class="col-sm-9">
                        <?php if (!empty($arquivo_nome)) { ?>
                            <?php echo htmlspecialchars((string) $arquivo_nome, ENT_QUOTES, 'UTF-8'); ?>
                            (<?php echo htmlspecialchars(strtoupper((string) ($arquivo_extensao ?? '')), ENT_QUOTES, 'UTF-8'); ?>,
                            <?php echo \App\adms\Models\Services\DocumentoArquivoService::tamanhoLegivel($arquivo_tamanho ?? 0); ?>)
                        <?php } else { ?>
                            Nenhum arquivo enviado. O cadastro ainda só tem os dados de identificação.
                        <?php } ?>
                    </dd>

                    <dt class="col-sm-3">Classificação: </dt>
                    <dd class="col-sm-9">
                        <?php if (($classificacao ?? '') === 'controlado') { ?>
                            <span class="badge text-bg-warning">Controlado</span>
                            <div class="form-text">Abre no programa instalado. Se este computador não tiver o visualizador, o conteúdo não abre no navegador. Os dados deste cadastro continuam nesta tela.</div>
                        <?php } else { ?>
                            <span class="badge text-bg-secondary">Não controlado</span>
                            <div class="form-text">Permanece no navegador. Não exige o programa do visualizador.</div>
                        <?php } ?>
                    </dd>

                    <dt class="col-sm-3">Status: </dt>
                    <dd class="col-sm-9">
                        <?php echo $active ? "<span class='badge text-bg-success'>Ativa</span>" : "<span class='badge text-bg-danger'>Inativa</span>"; ?>
                    </dd>

                    <dt class="col-sm-3">Cadastrado: </dt>
                    <dd class="col-sm-9"><?php echo ($created_at ? date('d/m/Y H:i:s', strtotime($created_at)) : ""); ?></dd>

                    <dt class="col-sm-3">Editado: </dt>
                    <dd class="col-sm-9"><?php echo ($updated_at ? date('d/m/Y H:i:s', strtotime($updated_at)) : ""); ?></dd>
                </dl>

            <?php
            } else { // Caso o documento não seja encontrado
                echo "<div class='alert alert-danger' role='alert'>Documento não encontrado!</div>";
            }
            ?>

        </div>

    </div>

</div>
<script>
function abrirVisualizadorDocumento(id) {
    fetch('<?php echo $_ENV['URL_ADM']; ?>visualizador-abrir/' + id + '?formato=json', {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
    }).then(function (resposta) {
        return resposta.json();
    }).then(function (dados) {
        if (!dados.url) {
            window.alert(dados.message || 'Não foi possível abrir o visualizador.');
            return;
        }
        var enlace = document.createElement('a');
        enlace.href = dados.url;
        document.body.appendChild(enlace);
        enlace.click();
        enlace.remove();
    }).catch(function () {
        window.alert('Não foi possível pedir o visualizador. A tela do documento permanece aqui.');
    });
}
</script>