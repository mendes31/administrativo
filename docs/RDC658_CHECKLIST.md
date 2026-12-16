# Checklist de adequação — RDC 658 / IN 134

A lista viva está na tela **Administração → Logs → Adequação RDC 658**
(`rdc658-checklist`). Só o nível Super Administrador abre essa tela.
Este arquivo permanece como cópia de referência do plano inicial.

Base: análise do código local (11/12/2026) cruzada com o plano de 11/12/2026
(commit `8b574fc` de 23/11/2026). Norma de sistemas computadorizados: **IN 134/2022**.
A RDC 658/2022 é a BPF; o Guia 33/2020 da Anvisa orienta o dossiê de validação.

Como marcar: trocar `- [ ]` por `- [x]` e acrescentar a data e a evidência na linha seguinte.

Núcleo proposto até a Garantia da Qualidade assinar a avaliação de impacto:
documentos controlados, treinamentos de BPF, usuários/acessos e trilha de auditoria.
SAC e portaria só entram se a GQ decidir. Produção (cache BEAS), CRM, financeiro,
folha, SST, comunicação e gamificação ficam fora da validação formal.

## Decisões da Garantia da Qualidade

Sem estas respostas o núcleo não fecha. Não bloqueiam a contenção da seção A.

- [ ] D1. O SAC registra reclamação de produto? Se sim, entra no núcleo.
- [ ] D2. A portaria é evidência de acesso a área produtiva ou restrita?
- [ ] D3. Estoque/lote deste sistema é registro oficial ou o saldo oficial está no SAP?
- [ ] D4. O núcleo permanece na KingHost compartilhada ou vai para VPS/nuvem qualificável?
- [ ] D5. Onde fica a cópia externa do backup e quem confere o relatório diário?
- [ ] D6. Prazos de retenção por tipo de registro.
- [ ] D7. RPO e RTO aceitos (proposta: 24 h e 8 h).
- [ ] D8. Assinatura só com senha, ou senha + OTP na aprovação de documento?
- [ ] D9. Documentos e políticas atuais: migrar com aprovação retroativa ou reemitir?
- [ ] D10. Dono do processo (GQ) e administrador do sistema são pessoas diferentes.

## A — Contenção

Fazer antes de protocolo de validação. Itens de GitHub e de senha são ação humana;
o código entra em seguida.

- [ ] A1. Tornar privados os repositórios `administrativo`, `administrativo1` e `administrativo2`.
- [ ] A2. Trocar senhas e chaves de banco, SAP, FTP, e-mail e APIs depois de confirmar exposição.
- [ ] A3. Retirar do histórico do Git logs, `storage/private` e uploads com dado pessoal (`git filter-repo`), com cópia de segurança do repositório antes.
- [ ] A4. Avaliar com o DPO se a exposição de dado pessoal exige comunicação de incidente (LGPD).
- [x] A5. Parar de gravar a senha digitada no log de falha de login (`ValidationUserLogin.php`). Evidência: o log passa a gravar o usuário; `GenerateLog` omite a chave `password`.
- [x] A6. Bloquear `scripts/*.php` no `.htaccess` (hoje a pasta está liberada para diagnóstico). Evidência: `scripts/.htaccess` nega o navegador; a regra `^scripts/` responde 403. `php scripts/...` na linha de comando continua.
- [x] A7. Servir anexos de políticas, informativos e demais uploads só com sessão e permissão. Hoje `FileServer` exige sessão apenas para `rh_candidatos/`, e o arquivo está em `public/adms/uploads`. Evidência: a URL direta de `public/adms/uploads` responde 403. Política e informativo abrem para qualquer colaborador logado, inclusive no PWA. A foto do evento no convite de fora continua sem login. O ícone do aplicativo na tela de entrada permanece público.
- [ ] A8. Criar branch de produção, proteger com pull request e fazer o `deploy.yml` publicar só a partir dela. Hoje o workflow dispara em `main` e `dev-master`.
- [x] A9. Desligar `display_errors` em produção e tirar do pacote publicado `time-debug.php`, `public_test_kpi.php`, `diagnostico_php_apache.php`, `CreateTestData` e `TestNotification`. Evidência: na base local o erro continua visível; fora dela fica desligado. Os três scripts da raiz respondem 403 e não entram no FTP. `CreateTestData` e `TestNotification` recusam o acesso fora da base local, e o menu some em produção.

## B — Trilha de auditoria e identidade

- [x] B1. Na exclusão, gravar o snapshot anterior. Hoje `LogAlteracaoService` só percorre `dadosDepois`; se vier vazio, os valores apagados não entram na trilha. Evidência: `camposAlterados` grava os campos anteriores; teste unitário.
- [x] B2. Comparar valor antigo e novo de forma estrita. Hoje `!=` trata nulo, vazio e zero como iguais. Evidência: nulo, vazio e zero são diferentes; teste unitário.
- [ ] B3. Gravar dado e trilha na mesma transação. Se a trilha falhar, a alteração do núcleo não conclui. Em andamento: cadastro e exclusão de usuário já desfazem a operação se a trilha falhar. Os demais métodos do núcleo ainda não.
- [ ] B4. Exigir motivo (lista + texto) em alteração e exclusão de registro do núcleo. O campo `assinatura` da justificativa deixa de guardar só o nome da sessão.
- [x] B5. Cobrir com trilha os repositórios do núcleo que ainda gravam sem `registrarAlteracao`. Evidência: 11 repositórios do núcleo chamam a trilha (`--strict-nucleus`).
- [x] B6. Teste no CI que falha se um repositório do núcleo grava sem trilha (`scripts/audit_log_alteracoes_coverage.php`). Evidência: workflow `audit-trilha-nucleo.yml`.
- [ ] B7. Usuário de banco da aplicação sem `UPDATE`/`DELETE` nas tabelas de log, com trigger de bloqueio. Em andamento: na KingHost o usuário da aplicação não tem privilégio `TRIGGER`. Na homologação, com usuário administrador, o teste de `UPDATE` foi recusado.
- [x] B8. Encadear a trilha por hash (registro + hash anterior) e alerta se a cadeia quebrar. Evidência: 90167 registros encadeados, sem quebra; alerta na listagem.
- [x] B9. Registrar quem consultou e quem exportou a trilha. Evidência: tabela `adms_log_consultas`.
- [ ] B10. Exclusão lógica no núcleo. Usuário nunca é apagado (`UsersRepository::deleteUser` hoje faz `DELETE`) e login/matrícula não são reutilizados.
- [ ] B11. Conta compartilhada e usuário `manager` sem escrita no núcleo. Integração com usuário técnico identificado na trilha.
- [ ] B12. Superusuário deixa de ser bypass permanente: acesso emergencial com motivo, prazo e trilha.
- [ ] B13. Uma fonte de data/hora, fuso `America/Sao_Paulo`, e evidência de NTP do provedor. Em andamento: aplicação e MySQL usam `America/Sao_Paulo` e bateram o relógio. Falta a evidência de NTP.
- [ ] B14. Desligamento no RH inativa o usuário no mesmo dia, com evidência.
- [x] B15. Log de arquivo (Monolog) sem senha, token ou formulário completo. Evidência: `GenerateLog` omite esses dados; a falha de login não grava a senha.

## C — Assinatura eletrônica

Extrair o padrão do holerite (`SignPayrollDocument`). Certificado ICP-Brasil não é exigência para uso interno.

- [x] C1. `ElectronicSignatureService`: senha a cada assinatura, significado (elaborado, revisado, aprovado, verificado, ciente, liberado), hash do conteúdo, IP, data/hora, tabela `adms_signatures`. Evidência: a senha não é gravada. O ciclo do documento e a confirmação de leitura gravam o significado, o hash, o IP e o horário. Tornar obsoleto usa o significado Tornado obsoleto. Liberado fica disponível no serviço.
- [ ] C2. Alterar o registro depois invalida a assinatura e exige nova assinatura. Versão aprovada não se edita.
- [ ] C3. Quem elaborou não aprova o mesmo documento.
- [ ] C4. Falha de senha na assinatura conta para o bloqueio e gera evento.
- [ ] C5. Aplicar em documento, ciência de POP e treinamento (instrutor e treinando).
- [ ] C6. Termo, assinado uma vez por usuário, de que a assinatura eletrônica equivale à manuscrita.
- [ ] C7. Delegação de aprovação com período, motivo, trilha e assinatura de quem delega.

## D — Documentos e cópias

Substitui o cadastro atual de Garantia da Qualidade e o fluxo de políticas quando o documento for controlado.

Consulta no navegador: o documento controlado abre para leitura, com marca de cópia não controlada e sem número de via. A via numerada continua só no visualizador do Windows.

- [ ] D1. Ciclo Rascunho → Revisão → Aprovação → Vigente → Obsoleto, cada transição com assinatura. Versão aprovada é imutável. Em andamento: cada passagem grava assinatura com significado e hash. A senha não é gravada. Aprovar torna obsoleta a vigente anterior. A revisão aprovada nesta tela não se edita. Documento vigente anterior a esta regra continua editável até alguém aprovar. Quem elaborou ainda pode aprovar o mesmo registro (C3).
- [ ] D2. Tipo de documento com classificação Público, Interno, Controlado ou Restrito, e flags de download, impressão, marca d'água, ciência e revisão periódica. Documento individual só restringe, nunca afrouxa o tipo.
- [x] D3. Arquivo em `storage/private`, servido por rota autenticada, com hash SHA-256 da versão publicada. Evidência: o arquivo não é entregue ao navegador. A aprovação grava o SHA-256 em `adms_documents.arquivo_hash` e na assinatura.
- [ ] D4. Visualizador: página vira imagem no servidor, com marca d'água do usuário, URL de vida curta, sem entregar o PDF ao navegador. Impressão e download só pelos botões do sistema, quando o tipo permitir.
- [ ] D5. Cópia controlada numerada: destino, emissão, recebimento assinado, recolhimento quando a versão ficar obsoleta. Em andamento: a via grava setor, justificativa e senha de quem emitiu. Confirmar e recolher pedem a senha de quem está logado; a senha não é gravada. Revisão obsoleta entra na lista de recolhimento mesmo sem mudar o número da revisão.
- [ ] D6. Cópia não controlada com tarja de usuário, data e hora, e registro do evento.
- [ ] D7. Cada abertura, impressão, download e tentativa bloqueada entra na trilha.
- [ ] D8. Nova versão vigente gera pendência de leitura/treinamento para os cargos vinculados. Em andamento: ao ficar vigente, cada colaborador ativo do cargo obrigatório ganha pendência de leitura. A confirmação pede a senha de quem lê; a senha não é gravada. A nova revisão herda os cargos. O treinamento da matriz ainda não abre sozinho.
- [ ] D9. Rodapé padrão em PDF do núcleo: versão do sistema, usuário, data e hora, classificação da cópia.
- [ ] D10. Limite registrado para a GQ: print de tela e foto do monitor não são impedíveis. O controle é marca d'água, trilha e procedimento.

## E — Backup, restore e mudança

- [ ] E1. Backup diário de banco e de `storage/private`, compactado, cifrado, com hash.
- [ ] E2. Segunda cópia fora da KingHost.
- [ ] E3. E-mail se o backup falhar.
- [ ] E4. Retenção proposta: 7 diários, 4 semanais, 12 mensais e 1 anual pelo prazo do registro. Ajustar com a GQ (D6).
- [ ] E5. Primeiro teste de restore documentado (contagem, cadeia da trilha, abertura de documento).
- [ ] E6. Teste de restore trimestral, com protocolo assinado.
- [ ] E7. Ambiente de homologação separado, com dado mascarado, para o OQ.
- [ ] E8. Change control: impacto GxP, branch, pull request, testes, homologação, aprovação da GQ e tag de versão no rodapé.
- [ ] E9. Migrations que alteram dado do núcleo só com mudança aprovada e backup imediatamente antes. Sem script solto em produção.
- [ ] E10. Correção direta no banco de registro do núcleo vira correção controlada (pedido, aprovação, antes/depois).

## F — Dossiê de validação

Produzir com a Garantia da Qualidade, na ordem.

- [ ] F1. Avaliação de impacto GxP assinada (fecha D1–D3).
- [ ] F2. URS numerada do núcleo.
- [ ] F3. Análise de risco por requisito.
- [ ] F4. Plano de validação.
- [ ] F5. Avaliação de fornecedores: KingHost, GitHub, e-mail, WhatsApp e IA.
- [ ] F6. Especificação funcional e de desenho (os ADRs existentes são a base).
- [ ] F7. POPs: uso, acessos, backup/restore, mudanças, incidentes, revisão de trilha, revisão de acessos, contingência e arquivamento.
- [ ] F8. IQ em produção (versão, hashes, PHP/MySQL, fuso, backup instalado).
- [ ] F9. OQ em homologação, inclusive testes negativos de trilha, assinatura, obsoleto, cópia e restore.
- [ ] F10. PQ com usuários-chave.
- [ ] F11. Matriz de rastreabilidade URS → risco → especificação → teste → resultado.
- [ ] F12. Relatório de validação e liberação para uso GxP.
- [ ] F13. Revisão periódica anual do estado validado.

## Fora do núcleo até nova decisão

Não entram na validação formal enquanto a avaliação de impacto não disser o contrário. Podem reutilizar trilha e assinatura sem protocolo de OQ.

- Produção: painel e cache do BEAS. Nenhuma decisão de lote neste sistema. Lote, ordem e liberação permanecem no SAP/BEAS, com validação própria.
- Estoque e custeio, se D3 confirmar que o saldo oficial é o SAP.
- Folha, SST, RH operacional, CRM, financeiro, formação de preço, comunicação, LGPD, denúncias, salas e gamificação.
