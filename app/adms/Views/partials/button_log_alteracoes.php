<?php
/**
 * Botão "Log de modificações" do cadastro aberto.
 * Só aparece com a permissão ListLogAlteracoes.
 * Quando a URL traz tabela e objeto, abre o quadro de instâncias deste registro.
 * Consultas de vários registros (plano, estoque) continuam indo para o relatório.
 *
 * Variáveis:
 * - $log_resumo: array de LogResumoService::getResumo
 * - $log_btn_class (opcional)
 * - $log_titulo (opcional): nome do cadastro no título do quadro
 */
static $canListLogAlteracoes = null;
if ($canListLogAlteracoes === null) {
    $allowedLog = (new \App\adms\Models\Repository\ButtonPermissionUserRepository())
        ->buttonPermission(['ListLogAlteracoes']);
    $canListLogAlteracoes = in_array('ListLogAlteracoes', (array) $allowedLog, true);
}
if (!$canListLogAlteracoes) {
    return;
}

$log_resumo = $log_resumo ?? [];
$log_btn_class = $log_btn_class ?? 'btn btn-outline-info btn-sm';
$listUrl = (string) ($log_resumo['list_url'] ?? '');
if ($listUrl === '') {
    return;
}

$query = [];
$parts = parse_url($listUrl);
parse_str((string) ($parts['query'] ?? ''), $query);
$tabela = (string) ($log_resumo['tabela'] ?? ($query['tabela'] ?? ''));
$objetoId = (string) ($log_resumo['objeto_id'] ?? ($query['objeto_id'] ?? ''));
$count = (int) ($log_resumo['count'] ?? 0);
$rotulo = 'Log de modificações' . ($count > 0 ? ' (' . $count . ')' : '');
$titulo = trim((string) ($log_titulo ?? ''));

if ($tabela !== '' && $objetoId !== '') {
    $endpoint = rtrim((string) ($_ENV['URL_ADM'] ?? ''), '/') . '/list-log-alteracoes/instancias';
    ?>
    <button type="button"
            class="<?= htmlspecialchars($log_btn_class, ENT_QUOTES, 'UTF-8') ?>"
            data-log-modificacoes="1"
            data-endpoint="<?= htmlspecialchars($endpoint, ENT_QUOTES, 'UTF-8') ?>"
            data-tabela="<?= htmlspecialchars($tabela, ENT_QUOTES, 'UTF-8') ?>"
            data-objeto-id="<?= htmlspecialchars($objetoId, ENT_QUOTES, 'UTF-8') ?>"
            data-titulo="<?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>"
            data-relatorio-url="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>">
        <i class="fas fa-history me-1"></i><?= htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') ?>
    </button>
    <?php
    return;
}

if ($count <= 0) {
    return;
}
?>
<a href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>"
   class="<?= htmlspecialchars($log_btn_class, ENT_QUOTES, 'UTF-8') ?>">
    <i class="fas fa-history me-1"></i><?= htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') ?>
</a>
