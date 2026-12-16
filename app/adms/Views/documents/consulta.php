<?php
$documento = $this->data['document'] ?? [];
$id = (int) ($documento['id'] ?? 0);
$registro = (int) ($this->data['registro'] ?? 0);
$paginas = (int) ($this->data['paginas'] ?? 0);
$codigo = trim((string) ($documento['cod_doc'] ?? ''));
$nome = trim((string) ($documento['name_doc'] ?? ''));
$titulo = trim($codigo . ' ' . $nome);
$base = $_ENV['URL_ADM'] . 'documento-consulta/pagina/' . $id . '/';
?>
<div class="container-fluid px-4">
    <div class="mb-1 d-flex flex-column flex-sm-row gap-2">
        <h2 class="mt-3">Consulta</h2>
        <ol class="breadcrumb mb-3 mt-0 mt-sm-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?php echo $_ENV['URL_ADM']; ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo $_ENV['URL_ADM']; ?>list-documents" class="text-decoration-none">Documentos</a></li>
            <li class="breadcrumb-item"><a href="<?php echo $_ENV['URL_ADM']; ?>view-document/<?php echo $id; ?>" class="text-decoration-none">Documento</a></li>
            <li class="breadcrumb-item">Consulta</li>
        </ol>
    </div>

    <div class="card mb-4 border-light shadow">
        <div class="card-header d-flex flex-column flex-sm-row gap-2">
            <span><?php echo htmlspecialchars($titulo !== '' ? $titulo : 'Documento', ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="ms-sm-auto d-sm-flex flex-row flex-wrap">
                <a href="<?php echo $_ENV['URL_ADM']; ?>view-document/<?php echo $id; ?>" class="btn btn-info btn-sm me-1 mb-1"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
                <button type="button" class="btn btn-outline-secondary btn-sm me-1 mb-1" onclick="abrirVisualizadorDocumento(<?php echo $id; ?>)"><i class="fa-solid fa-display"></i> Abrir no visualizador</button>
            </span>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                Consulta. Esta leitura não é a via oficial e não vale para uso.
                O papel impresso pelo navegador continua sem número de via.
                A via controlada sai no visualizador, no computador da empresa.
            </div>
            <?php if ($paginas < 1) { ?>
                <p class="mb-0">Este documento ainda não tem arquivo para consultar.</p>
            <?php } else { ?>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-sm text-white" style="background:#F26222;border-color:#F26222" id="consulta-anterior">Anterior</button>
                    <button type="button" class="btn btn-sm text-white" style="background:#F26222;border-color:#F26222" id="consulta-proxima">Próxima</button>
                    <span class="align-self-center" id="consulta-rotulo">Página 1 de <?php echo $paginas; ?></span>
                </div>
                <img id="consulta-pagina" alt="Página da consulta" class="img-fluid border bg-white" style="max-width:100%" src="<?php echo htmlspecialchars($base . '1?registro=' . $registro, ENT_QUOTES, 'UTF-8'); ?>">
            <?php } ?>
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
        window.alert('A via controlada abre no visualizador do computador da empresa. Esta consulta permanece no navegador.');
    });
}
(function () {
    var imagem = document.getElementById('consulta-pagina');
    if (!imagem) {
        return;
    }
    var pagina = 1;
    var total = <?php echo $paginas; ?>;
    var base = <?php echo json_encode($base); ?>;
    var registro = <?php echo $registro; ?>;
    var rotulo = document.getElementById('consulta-rotulo');
    function mostrar() {
        imagem.src = base + pagina + '?registro=' + registro;
        rotulo.textContent = 'Página ' + pagina + ' de ' + total;
    }
    document.getElementById('consulta-anterior').addEventListener('click', function () {
        if (pagina > 1) {
            pagina -= 1;
            mostrar();
        }
    });
    document.getElementById('consulta-proxima').addEventListener('click', function () {
        if (pagina < total) {
            pagina += 1;
            mostrar();
        }
    });
})();
</script>
