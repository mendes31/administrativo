<?php

use App\adms\Helpers\CSRFHelper;

// Gera o token CSRF para proteger o formulário de deleção
$csrf_token = CSRFHelper::generateCSRFToken('form_delete_document');
$csrfCiclo = CSRFHelper::generateCSRFToken('form_ciclo_documento');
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

                if (in_array('UpdateDocument', $this->data['buttonPermission']) && \App\adms\Models\Repository\DocumentsRepository::editavel($this->data['document'] ?? [])) {
                    echo "<a href='{$_ENV['URL_ADM']}update-document/$id' class='btn btn-warning btn-sm me-1 mb-1'><i class='fa-solid fa-pen-to-square'></i> Editar</a>";
                }
                $log_resumo = $this->data['log_resumo'] ?? [];
                $log_btn_class = 'btn btn-outline-info btn-sm me-1 mb-1';
                include __DIR__ . '/../partials/button_log_alteracoes.php';
                if ($id !== '' && \App\adms\Models\Repository\DocumentsRepository::podeAbrirControlado($this->data['document'] ?? [])) {
                    echo "<a href='{$_ENV['URL_ADM']}documento-consulta/$id' class='btn btn-sm me-1 mb-1 text-white' style='background:#F26222;border-color:#F26222'><i class='fa-regular fa-eye'></i> Ver no navegador</a>";
                    echo "<button type='button' class='btn btn-outline-success btn-sm me-1 mb-1' onclick='abrirVisualizadorDocumento($id)'><i class='fa-solid fa-display'></i> Abrir no visualizador</button>";
                }
                if (in_array('DeleteDocument', $this->data['buttonPermission']) && \App\adms\Models\Repository\DocumentsRepository::podeApagar($this->data['document'] ?? [])) {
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
                            <?php if (!empty($arquivo_hash)) { ?>
                                <div class="form-text">SHA-256 do arquivo: <?php echo htmlspecialchars((string) $arquivo_hash, ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php } ?>
                        <?php } else { ?>
                            Nenhum arquivo enviado. O cadastro ainda só tem os dados de identificação.
                        <?php } ?>
                    </dd>

                    <dt class="col-sm-3">Classificação: </dt>
                    <dd class="col-sm-9">
                        <?php if (($classificacao ?? '') === 'controlado') { ?>
                            <span class="badge text-bg-warning">Controlado</span>
                            <div class="form-text">Ver no navegador é só consulta: não numera via e não vale para uso. A via controlada sai no visualizador, no computador da empresa.</div>
                            <div class="mt-1">Uso: <?php echo \App\adms\Models\Repository\DocumentsRepository::rotuloUso($uso ?? ''); ?>.
                                <?php echo ($uso ?? '') === 'formulario'
                                    ? 'A via preenchida à mão não é recolhida.'
                                    : 'A via fica no setor e é recolhida quando a revisão mudar.'; ?>
                                <a href="<?php echo $_ENV['URL_ADM']; ?>painel-copias">Abrir o painel de cópias</a>
                            </div>
                        <?php } else { ?>
                            <span class="badge text-bg-secondary">Não controlado</span>
                            <div class="form-text">Permanece no navegador. Não exige o programa do visualizador.</div>
                        <?php } ?>
                    </dd>

                    <dt class="col-sm-3">Situação: </dt>
                    <dd class="col-sm-9">
                        <?php
                        $rotuloSituacao = \App\adms\Models\Repository\DocumentsRepository::rotuloSituacao($this->data['document'] ?? []);
                        $cicloAtual = (string) ($ciclo ?? 'vigente');
                        ?>
                        <span class="badge text-bg-<?php echo $cicloAtual === 'vigente' && ($classificacao ?? '') === 'controlado' ? 'success' : (($cicloAtual === 'obsoleto') ? 'secondary' : 'warning'); ?>"><?php echo htmlspecialchars($rotuloSituacao, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if (($classificacao ?? '') === 'controlado') { ?>
                            <div class="form-text">Editar continua nesta revisão enquanto ela não tiver sido aprovada nesta tela. Depois de Aprovar, a edição fecha e a mudança é Nova revisão. Obsoleto não se edita.</div>
                            <?php if (in_array('UpdateDocument', $this->data['buttonPermission'] ?? [], true)) {
                                foreach (\App\adms\Models\Repository\DocumentsRepository::destinos($cicloAtual) as $destino => $rotuloDestino) {
                                    $significado = \App\adms\Models\Services\ElectronicSignatureService::rotulo(
                                        \App\adms\Models\Services\ElectronicSignatureService::significadoDaPassagem($cicloAtual, $destino)
                                    ); ?>
                                    <button type="button" class="btn btn-sm me-1 mt-2 text-white" style="background:#F26222;border-color:#F26222" data-ciclo data-acao="transicao" data-destino="<?php echo htmlspecialchars($destino, ENT_QUOTES, 'UTF-8'); ?>" data-texto="<?php echo htmlspecialchars($rotuloDestino . '. Você assina como ' . $significado . '. A senha não é gravada.', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($rotuloDestino, ENT_QUOTES, 'UTF-8'); ?></button>
                                <?php }
                            } ?>
                            <?php if ($cicloAtual === 'vigente' && in_array('CreateDocument', $this->data['buttonPermission'] ?? [], true)) { ?>
                                <button type="button" class="btn btn-sm me-1 mt-2 text-white" style="background:#2E9263;border-color:#2E9263" data-ciclo data-acao="nova_revisao" data-destino="" data-texto="Abre um rascunho com o mesmo código. Você assina como Elaborado. A revisão vigente continua valendo até a nova ser aprovada. A senha não é gravada.">Nova revisão</button>
                            <?php } ?>
                            <?php $passos = $this->data['transicoes'] ?? []; ?>
                            <?php if ($passos !== []) { ?>
                                <ul class="mt-2 mb-0 small">
                                    <?php foreach ($passos as $passo) { ?>
                                        <li>
                                            <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime((string) $passo['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                                            — <?php echo htmlspecialchars(\App\adms\Models\Repository\DocumentsRepository::rotuloCiclo($passo['de_ciclo']), ENT_QUOTES, 'UTF-8'); ?>
                                            → <?php echo htmlspecialchars(\App\adms\Models\Repository\DocumentsRepository::rotuloCiclo($passo['para_ciclo']), ENT_QUOTES, 'UTF-8'); ?>
                                            — <?php echo htmlspecialchars((string) $passo['assinatura'], ENT_QUOTES, 'UTF-8'); ?>
                                        </li>
                                    <?php } ?>
                                </ul>
                            <?php } ?>
                            <?php
                            $leituras = $this->data['leituras'] ?? [];
                            $pendentesLeitura = 0;
                            $minhaLeitura = null;
                            foreach ($leituras as $leitura) {
                                if (($leitura['situacao'] ?? '') === 'pendente') {
                                    $pendentesLeitura++;
                                }
                                if ((int) ($leitura['usuario_id'] ?? 0) === (int) ($_SESSION['user_id'] ?? 0)) {
                                    $minhaLeitura = $leitura;
                                }
                            }
                            ?>
                            <div class="mt-3">
                                <strong>Leitura dos cargos</strong>
                                <?php if ($cicloAtual === 'vigente') { ?>
                                    <span class="ms-1"><?php echo count($leituras); ?> pessoa(s), <?php echo $pendentesLeitura; ?> pendente(s).</span>
                                    <?php if ($leituras === []) { ?>
                                        <div class="form-text">Ninguém entrou na pendência. Marque o cargo em Cargos/Treinamentos. Entram os colaboradores ativos desse cargo.</div>
                                    <?php } ?>
                                    <?php if (is_array($minhaLeitura) && ($minhaLeitura['situacao'] ?? '') === 'pendente') { ?>
                                        <button type="button" class="btn btn-sm mt-2 text-white" style="background:#2E9263;border-color:#2E9263" data-ciclo data-acao="leitura" data-destino="" data-texto="Você assina como Ciente de que leu esta revisão. A senha não é gravada.">Confirmar minha leitura</button>
                                    <?php } ?>
                                    <?php if ($leituras !== []) { ?>
                                        <ul class="mt-2 mb-0 small">
                                            <?php foreach (array_slice($leituras, 0, 20) as $leitura) { ?>
                                                <li>
                                                    <?php echo htmlspecialchars((string) $leitura['usuario_nome'], ENT_QUOTES, 'UTF-8'); ?>
                                                    <?php if (!empty($leitura['cargo_nome'])) { ?>
                                                        — <?php echo htmlspecialchars((string) $leitura['cargo_nome'], ENT_QUOTES, 'UTF-8'); ?>
                                                    <?php } ?>
                                                    — <?php echo ($leitura['situacao'] ?? '') === 'ciente' ? 'Ciente' : 'Pendente'; ?>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    <?php } ?>
                                <?php } else { ?>
                                    <div class="form-text">A pendência de leitura nasce quando esta revisão fica vigente, para os cargos marcados como obrigatórios.</div>
                                <?php } ?>
                                <?php if (in_array('ListDocumentPositions', $this->data['buttonPermission'] ?? [], true)) { ?>
                                    <div class="mt-1"><a href="<?php echo $_ENV['URL_ADM']; ?>list-document-positions/<?php echo (int) $id; ?>">Cargos obrigatórios</a></div>
                                <?php } ?>
                            </div>
                        <?php } ?>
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
document.addEventListener('DOMContentLoaded', function () {
    var caixa = document.getElementById('modalCiclo');
    if (!caixa || typeof bootstrap === 'undefined') {
        return;
    }
    var modal = new bootstrap.Modal(caixa);
    document.querySelectorAll('[data-ciclo]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            document.getElementById('cicloAcao').value = botao.getAttribute('data-acao') || '';
            document.getElementById('cicloDestino').value = botao.getAttribute('data-destino') || '';
            document.getElementById('textoCiclo').textContent = botao.getAttribute('data-texto') || '';
            document.getElementById('cicloSenha').value = '';
            modal.show();
        });
    });
});
</script>

<div class="modal fade" id="modalCiclo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?php echo $_ENV['URL_ADM']; ?>view-document/<?php echo (int) ($this->data['document']['id'] ?? 0); ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar com senha</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p id="textoCiclo" class="mb-3"></p>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfCiclo, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="acao" id="cicloAcao" value="">
                    <input type="hidden" name="destino" id="cicloDestino" value="">
                    <label for="cicloSenha" class="form-label">Senha de quem está logado</label>
                    <input type="password" name="senha" id="cicloSenha" class="form-control" autocomplete="current-password" required>
                    <div class="form-text">A senha não é gravada. Ficam o significado, o hash do conteúdo, o IP e o horário.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn text-white" style="background:#F26222;border-color:#F26222">Confirmar</button>
                </div>
            </form>
        </div>
    </div>
</div>