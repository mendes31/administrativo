<?php

use App\adms\Helpers\CSRFHelper;
use App\adms\Models\Repository\DocumentoCopiaRepository;

$csrf = CSRFHelper::generateCSRFToken('form_copias');
$indicadores = $this->data['indicadores'] ?? [];
$cartoes = [
    ['Cópias', (int) ($indicadores['total'] ?? 0), '#212529'],
    ['Pendentes', (int) ($indicadores['pendentes'] ?? 0), '#F26222'],
    ['Confirmadas', (int) ($indicadores['confirmadas'] ?? 0), '#2E9263'],
    ['Recolhidas', (int) ($indicadores['recolhidas'] ?? 0), '#6c757d'],
];

$acoesDaVia = static function (array $linha): array {
    $situacao = (string) ($linha['situacao'] ?? '');
    $uso = (string) ($linha['uso'] ?? '');
    if ($uso === 'formulario' && $situacao === 'emitida' && (string) ($linha['revisao'] ?? '') !== (string) ($linha['revisao_atual'] ?? '')) {
        return ['inutilizada' => 'Inutilizar em branco'];
    }
    if ($situacao === 'em_uso') {
        return ['recebida' => 'Confirmar recebimento', 'recolhida' => 'Recolher', 'extraviada' => 'Extraviada'];
    }
    if ($situacao === 'recebida') {
        return ['recolhida' => 'Recolher', 'extraviada' => 'Extraviada', 'substituida' => 'Substituída'];
    }

    return [];
};

$tabela = static function (string $titulo, string $texto, array $linhas) use ($csrf, $acoesDaVia): void {
    echo '<div class="card mb-4 border-light shadow"><div class="card-header">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</div><div class="card-body">';
    echo '<p class="text-muted">' . htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') . '</p>';
    if ($linhas === []) {
        echo '<p class="mb-0">Nenhuma via nesta lista.</p></div></div>';
        return;
    }
    echo '<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr>';
    echo '<th>Documento</th><th>Via</th><th>Revisão</th><th>Setor</th><th>Situação</th><th>Emitida</th><th></th>';
    echo '</tr></thead><tbody>';
    foreach ($linhas as $linha) {
        $codigo = trim((string) ($linha['cod_doc'] ?? '') . ' ' . (string) ($linha['name_doc'] ?? ''));
        $situacao = DocumentoCopiaRepository::SITUACOES[$linha['situacao']] ?? (string) $linha['situacao'];
        echo '<tr>';
        echo '<td>' . htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . (int) $linha['numero_copia'] . '</td>';
        echo '<td>' . htmlspecialchars((string) $linha['revisao'], ENT_QUOTES, 'UTF-8');
        if ((string) $linha['revisao'] !== (string) ($linha['revisao_atual'] ?? '')) {
            echo ' <span class="badge text-bg-warning">atual ' . htmlspecialchars((string) $linha['revisao_atual'], ENT_QUOTES, 'UTF-8') . '</span>';
        }
        echo '</td>';
        echo '<td>' . htmlspecialchars((string) $linha['department_nome'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($situacao, ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(date('d/m/Y H:i', strtotime((string) $linha['created_at'])), ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td class="text-end">';
        foreach ($acoesDaVia($linha) as $codigoSituacao => $rotulo) {
            if (in_array($codigoSituacao, ['recebida', 'recolhida'], true)) {
                $texto = $codigoSituacao === 'recebida'
                    ? 'Confirme o recebimento da via ' . DocumentoCopiaRepository::codigo($linha) . '.'
                    : 'Confirme o recolhimento da via ' . DocumentoCopiaRepository::codigo($linha) . '.';
                echo '<button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1" data-assinar="1" data-copia="' . (int) $linha['id'] . '" data-situacao="' . htmlspecialchars($codigoSituacao, ENT_QUOTES, 'UTF-8') . '" data-texto="' . htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') . '</button>';
                continue;
            }
            echo '<form method="post" action="' . htmlspecialchars($_ENV['URL_ADM'] . 'painel-copias', ENT_QUOTES, 'UTF-8') . '" class="d-inline">';
            echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') . '">';
            echo '<input type="hidden" name="copia_id" value="' . (int) $linha['id'] . '">';
            echo '<input type="hidden" name="situacao" value="' . htmlspecialchars($codigoSituacao, ENT_QUOTES, 'UTF-8') . '">';
            echo '<button type="submit" class="btn btn-sm btn-outline-secondary me-1 mb-1">' . htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') . '</button>';
            echo '</form>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div></div></div>';
};
?>
<div class="container-fluid px-4">
    <div class="mb-1 d-flex flex-column flex-sm-row gap-2">
        <h2 class="mt-3">Cópias controladas</h2>
        <ol class="breadcrumb mb-3 mt-0 mt-sm-3 ms-auto">
            <li class="breadcrumb-item"><a href="<?php echo $_ENV['URL_ADM']; ?>dashboard" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo $_ENV['URL_ADM']; ?>list-documents" class="text-decoration-none">Documentos</a></li>
            <li class="breadcrumb-item">Cópias</li>
        </ol>
    </div>

    <?php include './app/adms/Views/partials/alerts.php'; ?>

    <div class="row g-3 mb-4">
        <?php foreach ($cartoes as $cartao) { ?>
            <div class="col-md-3 col-6">
                <div class="card border-light shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted"><?php echo htmlspecialchars($cartao[0], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="display-6" style="color:<?php echo htmlspecialchars($cartao[2], ENT_QUOTES, 'UTF-8'); ?>"><?php echo (int) $cartao[1]; ?></div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>

    <h3 class="h5 mb-3">Controle de cópias</h3>
    <?php $recentes = $this->data['recentes'] ?? []; ?>
    <?php if ($recentes === []) { ?>
        <div class="card mb-4 border-light shadow"><div class="card-body">Nenhuma via numerada ainda. A cópia nasce no visualizador, com setor, quantidade, justificativa e senha.</div></div>
    <?php } ?>
    <?php foreach ($recentes as $linha) {
        $situacao = (string) ($linha['situacao'] ?? '');
        $rotulo = DocumentoCopiaRepository::rotuloPainel($situacao);
        $cor = match ($rotulo) {
            'Pendente' => '#F26222',
            'Confirmada' => '#2E9263',
            default => '#6c757d',
        };
        $acao = null;
        if (in_array($situacao, ['em_uso', 'emitida'], true)) {
            $acao = ['recebida', 'Confirmar'];
        } elseif ($situacao === 'recebida' && (string) ($linha['uso'] ?? '') !== 'formulario') {
            $acao = ['recolhida', 'Recolher'];
        }
        $detalhe = trim((string) ($linha['cod_doc'] ?? '') . ' ' . (string) ($linha['name_doc'] ?? ''));
        $detalhe .= ' · ' . (string) ($linha['department_nome'] ?? '');
        if (!empty($linha['impressora'])) {
            $detalhe .= ' · ' . (string) $linha['impressora'];
        }
        ?>
        <div class="card mb-3 border-light shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-2">
                    <div>
                        <div class="fw-semibold"><?php echo htmlspecialchars(DocumentoCopiaRepository::codigo($linha), ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="text-muted small"><?php echo htmlspecialchars($detalhe, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if (!empty($linha['justificativa'])) { ?>
                            <div class="small mt-1"><?php echo htmlspecialchars((string) $linha['justificativa'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php } ?>
                    </div>
                    <div class="fw-semibold" style="color:<?php echo $cor; ?>"><?php echo htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <?php if (!empty($linha['assinatura_recebimento'])) { ?>
                    <div class="small text-muted mt-2">Recebimento: <?php echo htmlspecialchars((string) $linha['assinatura_recebimento'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php } ?>
                <?php if ($acao !== null) {
                    $textoAcao = $acao[0] === 'recebida'
                        ? 'Confirme o recebimento da via ' . DocumentoCopiaRepository::codigo($linha) . '. A senha é a de quem está logado e não é gravada.'
                        : 'Confirme o recolhimento da via ' . DocumentoCopiaRepository::codigo($linha) . '. A senha é a de quem está logado e não é gravada.';
                    ?>
                    <button type="button" class="btn btn-outline-secondary w-100 mt-3" data-assinar="1"
                        data-copia="<?php echo (int) $linha['id']; ?>"
                        data-situacao="<?php echo htmlspecialchars($acao[0], ENT_QUOTES, 'UTF-8'); ?>"
                        data-texto="<?php echo htmlspecialchars($textoAcao, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($acao[1], ENT_QUOTES, 'UTF-8'); ?></button>
                <?php } ?>
            </div>
        </div>
    <?php } ?>

    <?php
    $tabela('Vias de posto em uso', 'Revisão atual. A consulta no navegador não entra aqui.', $this->data['em_uso'] ?? []);
    $tabela('A recolher', 'Revisão anterior ou obsoleta que ainda está em uso ou recebida no setor.', $this->data['recolher'] ?? []);
    $tabela('Sem recebimento', 'A via foi emitida e ninguém confirmou o recebimento.', $this->data['sem_recebimento'] ?? []);
    $tabela('Formulários da revisão anterior', 'O papel preenchido não volta. Use Inutilizar em branco só na via que ainda não foi usada. Entra aqui a revisão diferente ou a que ficou obsoleta.', $this->data['formularios_anteriores'] ?? []);
    $tabela('Extraviadas', 'Vias marcadas como extraviadas.', $this->data['extraviadas'] ?? []);
    ?>

    <div class="card mb-4 border-light shadow">
        <div class="card-header">Formulários emitidos neste mês</div>
        <div class="card-body">
            <?php $resumo = $this->data['formularios_mes'] ?? []; ?>
            <?php if ($resumo === []) { ?>
                <p class="mb-0">Nenhum formulário emitido neste mês.</p>
            <?php } else { ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Documento</th><th>Revisão</th><th>Setor</th><th>Quantidade</th></tr></thead>
                        <tbody>
                        <?php foreach ($resumo as $linha) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string) $linha['cod_doc'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string) $linha['revisao'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string) $linha['department_nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $linha['quantidade']; ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAssinatura" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?php echo $_ENV['URL_ADM']; ?>painel-copias">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar com senha</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p id="textoAssinatura" class="mb-3"></p>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="copia_id" id="assinaturaCopia" value="">
                    <input type="hidden" name="situacao" id="assinaturaSituacao" value="">
                    <label for="assinaturaSenha" class="form-label">Senha de quem está logado</label>
                    <input type="password" name="senha" id="assinaturaSenha" class="form-control" autocomplete="current-password" required>
                    <div class="form-text">A senha não é gravada. O registro fica como senha confirmada nesta ação.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn text-white" style="background:#F26222;border-color:#F26222">Confirmar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var caixa = document.getElementById('modalAssinatura');
    if (!caixa || typeof bootstrap === 'undefined') {
        return;
    }
    var modal = new bootstrap.Modal(caixa);
    document.querySelectorAll('[data-assinar]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            document.getElementById('assinaturaCopia').value = botao.getAttribute('data-copia') || '';
            document.getElementById('assinaturaSituacao').value = botao.getAttribute('data-situacao') || '';
            document.getElementById('textoAssinatura').textContent = botao.getAttribute('data-texto') || '';
            document.getElementById('assinaturaSenha').value = '';
            modal.show();
        });
    });
});
</script>
