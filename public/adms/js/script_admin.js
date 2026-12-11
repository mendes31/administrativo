function preencherAssinaturaNoFormulario(form, dados) {
    [['motivo_codigo', dados.motivo_codigo], ['motivo_texto', dados.motivo_texto], ['password', dados.password]].forEach(function (par) {
        var campo = form.querySelector('input[name="' + par[0] + '"]');
        if (!campo) {
            campo = document.createElement('input');
            campo.type = 'hidden';
            campo.name = par[0];
            form.appendChild(campo);
        }
        campo.value = par[1];
    });
}

function garantirModalAssinatura() {
    var modal = document.getElementById('modalAssinaturaEletronica');
    if (modal) {
        return modal;
    }
    modal = document.createElement('div');
    modal.id = 'modalAssinaturaEletronica';
    modal.className = 'modal fade';
    modal.tabIndex = -1;
    modal.setAttribute('aria-hidden', 'true');
    modal.innerHTML =
        '<div class="modal-dialog">' +
            '<div class="modal-content">' +
                '<div class="modal-header">' +
                    '<h5 class="modal-title" id="assinaturaEletronicaTitulo">Assinatura eletrônica</h5>' +
                    '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>' +
                '</div>' +
                '<div class="modal-body">' +
                    '<p id="assinaturaEletronicaPergunta" class="fw-semibold"></p>' +
                    '<label class="form-label" for="assinaturaMotivoCodigo">Motivo *</label>' +
                    '<select id="assinaturaMotivoCodigo" class="form-select mb-2"></select>' +
                    '<label class="form-label" for="assinaturaJustificativa">Justificativa *</label>' +
                    '<textarea id="assinaturaJustificativa" class="form-control" rows="3" placeholder="Descreva o motivo. No item Outro, use pelo menos 15 caracteres."></textarea>' +
                    '<label class="form-label mt-2" for="assinaturaSenha">Senha *</label>' +
                    '<input type="password" id="assinaturaSenha" class="form-control" autocomplete="current-password" placeholder="Digite sua senha para assinar">' +
                    '<div id="assinaturaEletronicaErro" class="text-danger small mt-2 d-none"></div>' +
                '</div>' +
                '<div class="modal-footer">' +
                    '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>' +
                    '<button type="button" class="btn btn-danger" id="assinaturaEletronicaConfirmar">Confirmar</button>' +
                '</div>' +
            '</div>' +
        '</div>';
    document.body.appendChild(modal);
    document.getElementById('assinaturaEletronicaConfirmar').addEventListener('click', function () {
        var codigo = document.getElementById('assinaturaMotivoCodigo').value;
        var texto = document.getElementById('assinaturaJustificativa').value.trim();
        var senha = document.getElementById('assinaturaSenha').value;
        var erro = document.getElementById('assinaturaEletronicaErro');
        if (!codigo) {
            erro.textContent = 'Selecione o motivo.';
            erro.classList.remove('d-none');
            return;
        }
        var minimo = codigo === 'outro' ? 15 : 10;
        if (texto.length < minimo) {
            erro.textContent = 'Digite a justificativa com pelo menos ' + minimo + ' caracteres.';
            erro.classList.remove('d-none');
            return;
        }
        if (senha === '') {
            erro.textContent = 'Digite sua senha para assinar.';
            erro.classList.remove('d-none');
            return;
        }
        modal.dataset.confirmado = '1';
        modal.dataset.reabrir = '';
        var resolver = modal._resolver;
        document.getElementById('assinaturaSenha').value = '';
        bootstrap.Modal.getOrCreateInstance(modal).hide();
        if (typeof resolver === 'function') {
            modal._resolver = null;
            resolver({ motivo_codigo: codigo, motivo_texto: texto, password: senha });
        }
    });
    modal.addEventListener('hidden.bs.modal', function () {
        var reabrirId = modal.dataset.reabrir || '';
        modal.dataset.reabrir = '';
        if (modal.dataset.confirmado === '1') {
            modal.dataset.confirmado = '';
            return;
        }
        if (reabrirId) {
            var anterior = document.getElementById(reabrirId);
            if (anterior) {
                bootstrap.Modal.getOrCreateInstance(anterior).show();
            }
        }
        if (typeof modal._resolver === 'function') {
            var resolver = modal._resolver;
            modal._resolver = null;
            resolver(null);
        }
    });
    return modal;
}

function abrirAssinaturaEletronica(opcoes) {
    opcoes = opcoes || {};
    return new Promise(function (resolve) {
        var modal = garantirModalAssinatura();
        var select = document.getElementById('assinaturaMotivoCodigo');
        var motivos = window.MOTIVOS_TRILHA || {};
        select.innerHTML = '<option value="">Selecione</option>';
        Object.keys(motivos).forEach(function (codigo) {
            var option = document.createElement('option');
            option.value = codigo;
            option.textContent = String(motivos[codigo]);
            select.appendChild(option);
        });
        document.getElementById('assinaturaEletronicaTitulo').textContent = opcoes.titulo || 'Assinatura eletrônica';
        document.getElementById('assinaturaEletronicaPergunta').textContent = opcoes.pergunta || 'Deseja realmente confirmar esta ação?';
        document.getElementById('assinaturaEletronicaConfirmar').textContent = opcoes.botao || 'Confirmar';
        document.getElementById('assinaturaJustificativa').value = '';
        document.getElementById('assinaturaSenha').value = '';
        document.getElementById('assinaturaEletronicaErro').classList.add('d-none');
        modal.dataset.confirmado = '';
        modal.dataset.reabrir = '';
        modal._resolver = resolve;
        var anterior = document.querySelector('.modal.show');
        if (anterior && anterior.id !== modal.id) {
            modal.dataset.reabrir = anterior.id;
            anterior.addEventListener('hidden.bs.modal', function abrirAssinaturaDepois() {
                anterior.removeEventListener('hidden.bs.modal', abrirAssinaturaDepois);
                bootstrap.Modal.getOrCreateInstance(modal).show();
            });
            bootstrap.Modal.getOrCreateInstance(anterior).hide();
            return;
        }
        bootstrap.Modal.getOrCreateInstance(modal).show();
    });
}

function confirmDeletionComMotivo(event, formId, pergunta) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    abrirAssinaturaEletronica({
        titulo: 'Confirmar exclusão',
        pergunta: pergunta || 'Deseja realmente excluir este registro?',
        botao: 'Excluir'
    }).then(function (dados) {
        if (!dados) {
            return;
        }
        var form = document.getElementById(formId);
        if (!form) {
            return;
        }
        preencherAssinaturaNoFormulario(form, dados);
        form.submit();
    });
}

function confirmExclusaoUsuario(event, formId, nome) {
    confirmDeletionComMotivo(event, formId, 'Deseja realmente excluir o usuário ' + (nome || '') + '?');
}

document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || !form.classList || !form.classList.contains('js-assinatura-eletronica')) {
        return;
    }
    if (form.dataset.assinaturaOk === '1') {
        return;
    }
    event.preventDefault();
    event.stopPropagation();
    abrirAssinaturaEletronica({
        titulo: 'Assinatura eletrônica',
        pergunta: form.getAttribute('data-assinatura-pergunta') || 'Deseja realmente salvar esta alteração?',
        botao: 'Confirmar'
    }).then(function (dados) {
        if (!dados) {
            return;
        }
        preencherAssinaturaNoFormulario(form, dados);
        form.dataset.assinaturaOk = '1';
        form.submit();
    });
}, true);

function confirmDeletion(event, id){

    event.preventDefault();

    Swal.fire({
        title: "Tem certeza que deseja excluir esse registro?",
        text: "Você não poderá reverter esta ação!",
        icon: "warning",
        showCancelButton: true,
        cancelButtonColor: "#0d6efd",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "#dc3545",
        confirmButtonText: "Sim, excluir!"
      }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById(`formDelete${id}`).submit();
        }
      });

}

// Apresentar no botão "Processando..." e também o ícone quando o usuário clicar no botão
function showProcessing(buttom){

  // Substituir o texto e o ícone do botão - fa-spin adiciona a animação de rotação
  buttom.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processando...';

  // Desabilitar o botão para evitar que o usuário clicar novamente
  buttom.classList.add('disabled');
}

function textoLog(valor) {
    if (valor === null || valor === undefined || String(valor) === '') {
        return '—';
    }
    return String(valor);
}

function escaparLog(valor) {
    return textoLog(valor)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function dataLog(valor) {
    if (!valor) {
        return '—';
    }
    var texto = String(valor).replace(' ', 'T');
    var data = new Date(texto);
    if (isNaN(data.getTime())) {
        return String(valor);
    }
    var p = function (n) { return String(n).padStart(2, '0'); };
    return p(data.getDate()) + '/' + p(data.getMonth() + 1) + '/' + data.getFullYear() + ' ' + p(data.getHours()) + ':' + p(data.getMinutes());
}

function rotuloOperacao(operacao) {
    var mapa = { INSERT: 'Inclusão', UPDATE: 'Alteração', DELETE: 'Exclusão', RECALCULO: 'Recálculo de prazo' };
    return mapa[operacao] || operacao || 'Alteração';
}

function garantirModalLogModificacoes() {
    var modal = document.getElementById('modalLogModificacoes');
    if (modal) {
        return modal;
    }
    modal = document.createElement('div');
    modal.id = 'modalLogModificacoes';
    modal.className = 'modal fade';
    modal.tabIndex = -1;
    modal.innerHTML =
        '<div class="modal-dialog modal-xl modal-dialog-scrollable">' +
            '<div class="modal-content">' +
                '<div class="modal-header">' +
                    '<h5 class="modal-title" id="logModTitulo">Log de modificações</h5>' +
                    '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>' +
                '</div>' +
                '<div class="modal-body">' +
                    '<div id="logModCriador" class="fw-semibold mb-2 d-none"></div>' +
                    '<div id="logModAviso" class="alert alert-info py-2 d-none"></div>' +
                    '<div class="table-responsive">' +
                        '<table class="table table-sm table-hover align-middle mb-2">' +
                            '<thead id="logModCabecalho"><tr>' +
                                '<th>#</th><th>Instância</th><th>Operação</th><th>Atualizado</th><th>Atualizado por</th>' +
                            '</tr></thead>' +
                            '<tbody id="logModCorpo"></tbody>' +
                        '</table>' +
                    '</div>' +
                    '<p class="small text-muted mb-0">Selecione uma instância para ver só ela. Sem seleção, Mostrar diferenças abre todas.</p>' +
                '</div>' +
                '<div class="modal-footer">' +
                    '<a id="logModRelatorio" class="btn btn-outline-secondary me-auto" href="#">Abrir relatório completo</a>' +
                    '<button type="button" class="btn btn-primary" id="logModMostrar">Mostrar diferenças</button>' +
                    '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>' +
                '</div>' +
            '</div>' +
        '</div>';
    document.body.appendChild(modal);

    var diferencas = document.createElement('div');
    diferencas.id = 'modalLogDiferencas';
    diferencas.className = 'modal fade';
    diferencas.tabIndex = -1;
    diferencas.style.zIndex = '1065';
    diferencas.innerHTML =
        '<div class="modal-dialog modal-xl modal-dialog-scrollable">' +
            '<div class="modal-content">' +
                '<div class="modal-header">' +
                    '<h5 class="modal-title" id="logDifTitulo">Diferenças</h5>' +
                    '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>' +
                '</div>' +
                '<div class="modal-body p-0">' +
                    '<div id="logDifCriador" class="px-3 py-2 border-bottom fw-semibold d-none"></div>' +
                    '<div class="table-responsive">' +
                        '<table class="table table-sm table-bordered align-middle mb-0">' +
                            '<thead class="table-light" id="logDifCabecalho"><tr>' +
                                '<th style="width:3rem;">#</th>' +
                                '<th style="width:9rem;">Data</th>' +
                                '<th>Campo modificado</th>' +
                                '<th>Valor anterior</th>' +
                                '<th>Novo valor</th>' +
                                '<th>Nome do usuário</th>' +
                                '<th>Justificativa</th>' +
                            '</tr></thead>' +
                            '<tbody id="logDifCorpo"></tbody>' +
                        '</table>' +
                    '</div>' +
                '</div>' +
                '<div class="modal-footer">' +
                    '<button type="button" class="btn btn-outline-secondary" id="logDifImprimir">Imprimir</button>' +
                    '<button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>' +
                '</div>' +
            '</div>' +
        '</div>';
    document.body.appendChild(diferencas);
    diferencas.addEventListener('hidden.bs.modal', function () {
        if (modal.classList.contains('show')) {
            document.body.classList.add('modal-open');
        }
    });

    document.getElementById('logModMostrar').addEventListener('click', function () {
        desenharDiferencasLog(modal._instancias || [], modal._selecionada || null, modal._titulo || '');
    });
    document.getElementById('logDifImprimir').addEventListener('click', imprimirDiferencasLog);
    return modal;
}

function htmlImpressaoDiferencas(rodape) {
    var titulo = document.getElementById('logDifTitulo');
    var criador = document.getElementById('logDifCriador');
    var cabeca = document.getElementById('logDifCabecalho');
    var corpo = document.getElementById('logDifCorpo');
    var tituloTexto = escaparLog(titulo ? titulo.textContent : 'Diferenças');
    var criadorHtml = criador && !criador.classList.contains('d-none')
        ? '<p class="criador">' + escaparLog(criador.textContent) + '</p>'
        : '';
    rodape = rodape || {};
    var rodapeHtml = '<div class="rodape"><div>' + escaparLog(rodape.classificacao) + '</div><div>Impresso por ' +
        escaparLog(rodape.usuario) + ' (id ' + escaparLog(rodape.usuario_id) + ') em ' + escaparLog(rodape.emitido_em) +
        ' · IP ' + escaparLog(rodape.ip) + ' · ' + escaparLog(rodape.hostname) +
        ' · registro ' + escaparLog(rodape.registro) +
        ' · versão ' + escaparLog(rodape.versao) +
        '</div><div class="pag"></div></div>';
    return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>' +
        tituloTexto + '</title><style>' +
        '@page { size: A4 landscape; margin: 12mm 10mm 20mm 10mm; }' +
        'html, body { margin: 0; padding: 0; }' +
        'body { font-family: Arial, sans-serif; color: #222; font-size: 10px; }' +
        'h1 { font-size: 14px; margin: 0 0 4px; }' +
        '.criador { margin: 0 0 8px; font-weight: 600; }' +
        'table { width: 100%; border-collapse: collapse; table-layout: fixed; }' +
        'th, td { border: 1px solid #ccc; padding: 3px 4px; vertical-align: top; word-wrap: break-word; overflow-wrap: anywhere; min-width: 0 !important; white-space: normal !important; }' +
        'th { background: #f3f3f3; text-align: left; }' +
        'col.c1 { width: 5%; } col.c2 { width: 12%; } col.c3 { width: 16%; } col.c4 { width: 16%; } col.c5 { width: 16%; } col.c6 { width: 15%; } col.c7 { width: 20%; }' +
        '.rodape { position: fixed; left: 0; right: 0; bottom: 0; font-size: 8px; line-height: 1.35; border-top: 1px solid #666; padding-top: 2px; }' +
        '.pag::after { content: "Página " counter(page) " de " counter(pages); }' +
        '</style></head><body><h1>' + tituloTexto + '</h1>' +
        criadorHtml +
        '<table><colgroup><col class="c1"><col class="c2"><col class="c3"><col class="c4"><col class="c5"><col class="c6"><col class="c7"></colgroup><thead>' +
        (cabeca ? cabeca.innerHTML : '') + '</thead><tbody>' +
        (corpo ? corpo.innerHTML : '') + '</tbody></table>' + rodapeHtml +
        '<script>window.addEventListener("load", function () { window.print(); });<\/script></body></html>';
}

function escreverNaJanelaImpressao(janela, html) {
    janela.document.open();
    janela.document.write(html);
    janela.document.close();
}

function imprimirDiferencasLog() {
    var modal = document.getElementById('modalLogModificacoes');
    var url = modal && modal._impressaoUrl;
    if (!url) {
        window.alert('Abra o log de novo antes de imprimir.');
        return;
    }
    var janela = window.open('', '_blank');
    if (!janela) {
        window.alert('O navegador bloqueou a janela de impressão. Permita pop-ups deste site e tente de novo.');
        return;
    }
    escreverNaJanelaImpressao(janela, '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Impressão</title></head><body><p style="font-family:Arial,sans-serif">Registrando a impressão...</p></body></html>');
    fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (resposta) { return resposta.json(); })
        .then(function (dados) {
            if (!dados.success) {
                escreverNaJanelaImpressao(janela, '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Impressão</title></head><body><p style="font-family:Arial,sans-serif">' + escaparLog(dados.message || 'Não foi possível registrar a impressão.') + '</p></body></html>');
                return;
            }
            escreverNaJanelaImpressao(janela, htmlImpressaoDiferencas(dados.rodape || {}));
            janela.focus();
        })
        .catch(function () {
            escreverNaJanelaImpressao(janela, '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Impressão</title></head><body><p style="font-family:Arial,sans-serif">Não foi possível registrar a impressão.</p></body></html>');
        });
}

function corInstanciaLog(numero) {
    return numero % 2 === 0
        ? { faixa: '#ffd3b8', texto: '#9a3d12', borda: '#F26222', fundo: '#ffd3b8' }
        : { faixa: '#c5e6d4', texto: '#1f6b45', borda: '#2E9263', fundo: '#c5e6d4' };
}

function textoJustificativaLog(item) {
    var texto = item.justificativa
        ? escaparLog(item.justificativa).replace(/\n/g, '<br>')
        : '—';
    if (item.assinatura) {
        texto += '<div class="small text-muted mt-1">' + escaparLog(item.assinatura) + '</div>';
    }
    return texto;
}

function linhaDiferencaLog(item, campoHtml, anterior, atualHtml, justificativaHtml) {
    var cor = corInstanciaLog(item.numero);
    var fundo = 'background:' + cor.fundo + ';';
    var html = '<tr>' +
        '<td style="' + fundo + 'border-left:4px solid ' + cor.borda + ';">' + item.numero + '</td>' +
        '<td style="' + fundo + '">' + escaparLog(dataLog(item.atualizado_em)) + '</td>' +
        '<td style="' + fundo + '">' + campoHtml + '</td>' +
        '<td style="' + fundo + '"><div class="small" style="white-space:pre-wrap;">' + escaparLog(anterior) + '</div></td>' +
        '<td style="' + fundo + '"><div class="small" style="white-space:pre-wrap;">' + atualHtml + '</div></td>' +
        '<td style="' + fundo + '">' + escaparLog(item.atualizado_por) + '</td>';
    if (justificativaHtml !== null) {
        html += '<td rowspan="' + justificativaHtml.linhas + '" style="' + fundo + 'vertical-align:top;min-width:12rem;"><div class="small" style="white-space:pre-wrap;">' + justificativaHtml.texto + '</div></td>';
    }
    return html + '</tr>';
}

function preencherCriadorLog(id, quando, quem) {
    var el = document.getElementById(id);
    if (!el) {
        return;
    }
    if (!quando && !quem) {
        el.textContent = '';
        el.classList.add('d-none');
        return;
    }
    el.classList.remove('d-none');
    el.textContent = 'Criado em ' + dataLog(quando) + ' por ' + (quem || '—');
}

function desenharDiferencasLog(instancias, selecionada, titulo) {
    var alvo = document.getElementById('logDifCorpo');
    var lista = selecionada
        ? instancias.filter(function (item) { return item.id === selecionada; })
        : instancias.slice().reverse();
    var origem = (instancias && instancias[0]) || {};
    preencherCriadorLog('logDifCriador', origem.criado_em, origem.criado_por);
    document.getElementById('logDifTitulo').textContent = titulo ? 'Diferenças — ' + titulo : 'Diferenças';
    var cabeca = document.getElementById('logDifCabecalho');
    if (cabeca) {
        cabeca.innerHTML = '<tr>' +
            '<th style="width:3rem;">#</th>' +
            '<th style="width:9rem;">Data</th>' +
            '<th>Campo modificado</th>' +
            '<th>Valor anterior</th>' +
            '<th>Novo valor</th>' +
            '<th>Nome do usuário</th>' +
            '<th>Justificativa</th>' +
            '</tr>';
    }
    if (!lista.length) {
        alvo.innerHTML = '<tr><td colspan="7">Não há instância para comparar.</td></tr>';
    } else {
        var html = '';
        lista.forEach(function (item) {
            var campos = (item.diferencas && item.diferencas.length) ? item.diferencas : [null];
            var justificativa = { linhas: campos.length, texto: textoJustificativaLog(item) };
            campos.forEach(function (dif, indice) {
                var campoHtml;
                var anterior = '';
                var atual = '';
                if (!dif) {
                    campoHtml = '<div class="text-muted">Sem comparação gravada</div>';
                    atual = escaparLog('Gravação antiga que não guardou o valor anterior e o novo.');
                } else {
                    var rotulo = dif.rotulo || dif.campo;
                    campoHtml = '<div class="fw-semibold">' + escaparLog(rotulo) + '</div>';
                    if (dif.campo && dif.campo !== rotulo) {
                        campoHtml += '<div class="small text-muted">' + escaparLog(dif.campo) + '</div>';
                    }
                    anterior = dif.anterior;
                    atual = escaparLog(dif.atual);
                }
                html += linhaDiferencaLog(item, campoHtml, anterior, atual, indice === 0 ? justificativa : null);
            });
        });
        alvo.innerHTML = html;
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalLogDiferencas')).show();
}

function abrirLogModificacoes(botao) {
    var modal = garantirModalLogModificacoes();
    var titulo = botao.getAttribute('data-titulo') || '';
    document.getElementById('logModTitulo').textContent = titulo ? 'Log de modificações — ' + titulo : 'Log de modificações';
    modal._titulo = titulo;
    modal._impressaoUrl = (botao.getAttribute('data-endpoint') || '').replace(/instancias\/?$/, 'impressao')
        + '?tabela=' + encodeURIComponent(botao.getAttribute('data-tabela') || '')
        + '&objeto_id=' + encodeURIComponent(botao.getAttribute('data-objeto-id') || '');
    document.getElementById('logModRelatorio').href = botao.getAttribute('data-relatorio-url') || '#';
    document.getElementById('logModCorpo').innerHTML = '<tr><td colspan="7">Carregando...</td></tr>';
    document.getElementById('logModAviso').classList.add('d-none');
    preencherCriadorLog('logModCriador', '', '');
    modal._instancias = [];
    modal._selecionada = null;
    bootstrap.Modal.getOrCreateInstance(modal).show();

    var url = botao.getAttribute('data-endpoint')
        + '?tabela=' + encodeURIComponent(botao.getAttribute('data-tabela') || '')
        + '&objeto_id=' + encodeURIComponent(botao.getAttribute('data-objeto-id') || '');
    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(function (resposta) { return resposta.json(); })
        .then(function (dados) {
            if (!dados.success) {
                document.getElementById('logModCorpo').innerHTML = '<tr><td colspan="7">' + escaparLog(dados.message) + '</td></tr>';
                return;
            }
            modal._instancias = dados.instancias || [];
            var criadoEm = dados.criado_em || (modal._instancias[0] && modal._instancias[0].criado_em);
            var criadoPor = dados.criado_por || (modal._instancias[0] && modal._instancias[0].criado_por);
            preencherCriadorLog('logModCriador', criadoEm, criadoPor);
            if (dados.total > dados.exibidas) {
                var aviso = document.getElementById('logModAviso');
                aviso.textContent = 'Mostrando as ' + dados.exibidas + ' modificações mais recentes de ' + dados.total + '. O relatório completo tem o restante.';
                aviso.classList.remove('d-none');
            }
            if (!modal._instancias.length) {
                document.getElementById('logModCorpo').innerHTML = '<tr><td colspan="7">Nenhuma modificação registrada para este cadastro.</td></tr>';
                return;
            }
            var temCriado = modal._instancias.some(function (item) { return !!item.criado_em; });
            var temCriadoPor = modal._instancias.some(function (item) { return !!item.criado_por; });
            var cabecalho = '<tr><th>#</th><th>Instância</th><th>Operação</th><th>Atualizado</th><th>Atualizado por</th>';
            if (temCriado) {
                cabecalho += '<th>Criado</th>';
            }
            if (temCriadoPor) {
                cabecalho += '<th>Criado por</th>';
            }
            cabecalho += '</tr>';
            document.getElementById('logModCabecalho').innerHTML = cabecalho;
            var corpo = '';
            modal._instancias.slice().reverse().forEach(function (item) {
                corpo += '<tr data-id="' + item.id + '" style="cursor:pointer">' +
                    '<td>' + item.numero + '</td>' +
                    '<td>' + item.numero + '</td>' +
                    '<td>' + escaparLog(rotuloOperacao(item.operacao)) + '</td>' +
                    '<td>' + escaparLog(dataLog(item.atualizado_em)) + '</td>' +
                    '<td>' + escaparLog(item.atualizado_por) + '</td>';
                if (temCriado) {
                    corpo += '<td>' + escaparLog(dataLog(item.criado_em)) + '</td>';
                }
                if (temCriadoPor) {
                    corpo += '<td>' + escaparLog(item.criado_por) + '</td>';
                }
                corpo += '</tr>';
            });
            document.getElementById('logModCorpo').innerHTML = corpo;
        })
        .catch(function () {
            document.getElementById('logModCorpo').innerHTML = '<tr><td colspan="7">Não foi possível carregar o log deste cadastro.</td></tr>';
        });
}

document.addEventListener('click', function (event) {
    var botao = event.target.closest('[data-log-modificacoes]');
    if (botao) {
        event.preventDefault();
        abrirLogModificacoes(botao);
        return;
    }
    var linha = event.target.closest('#logModCorpo tr[data-id]');
    if (!linha) {
        return;
    }
    var modal = document.getElementById('modalLogModificacoes');
    var id = Number(linha.getAttribute('data-id'));
    modal._selecionada = modal._selecionada === id ? null : id;
    linha.parentNode.querySelectorAll('tr').forEach(function (tr) {
        tr.classList.toggle('table-primary', Number(tr.getAttribute('data-id')) === modal._selecionada);
    });
});