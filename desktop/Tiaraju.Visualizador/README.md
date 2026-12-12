# Visualizador de documentos controlados — passo a passo para o desenvolvedor

Programa Windows que abre o documento vigente fora do navegador. O usuário é o mesmo do Tiaraju. A janela fica de fora do Print Screen e do Recorte. O DocView e o ExcelView da SoftExpert não entram neste projeto: são programas proprietários deles e só abrem documento do sistema deles.

O esqueleto já está nesta pasta. Falta publicar, registrar o atalho e criar as três rotas no PHP.

## O que já existe

| Arquivo | Função |
| --- | --- |
| `App.xaml.cs` | Lê `--demo` ou `tiaraju://view/?codigo=...` e abre a janela |
| `ProtocoloAbertura.cs` | Tira o `codigo` da URL do atalho |
| `ClienteTiaraju.cs` | Troca o código pela sessão, baixa a página e pede a impressão |
| `ProtecaoCaptura.cs` | Chama `SetWindowDisplayAffinity` com `WDA_EXCLUDEFROMCAPTURE` (0x11) |
| `MainWindow.xaml` | Uma imagem por vez, anterior, próxima, imprimir e cópia controlada |
| `appsettings.json` | `UrlBase` do Tiaraju |
| `registrar-protocolo.ps1` | Registra `tiaraju://` no usuário atual do Windows |

## Como funciona

```
Usuário logado no Tiaraju
        │
        ▼
Botão "Abrir no visualizador"
        │
        ▼
PHP grava um código de um uso (cerca de 1 minuto)
ligado a: user_id, documento, versão, ver / imprimir / cópia controlada
        │
        ▼
Navegador abre tiaraju://view/?codigo=...
        │
        ▼
Programa Windows troca o código por um token curto
        │
        ▼
Cada página chega como imagem PNG, com marca d'água
O PDF original não é gravado no PC
        │
        ▼
Imprimir só depois que o PHP autoriza e grava o evento
```

O programa não tem senha nem tabela de usuários. O login do Windows não identifica a pessoa. No PC compartilhado, vale quem estava logado no Tiaraju no momento em que o código foi gerado.

Foto do monitor com celular continua possível. A proteção cobre Print Screen, Ferramenta de Captura e gravação da janela no Windows 10 versão 2004 ou mais nova.

## Como rodar

### 1. SDK

Instalar o .NET 8 SDK: https://dotnet.microsoft.com/download/dotnet/8.0

```powershell
dotnet --version
```

Nesta máquina de origem o comando existe, mas o SDK não está instalado. Sem o SDK o `dotnet run` não compila.

### 2. Demonstração, sem o PHP

Na pasta `desktop/Tiaraju.Visualizador`:

```powershell
dotnet run -- --demo
```

Abre duas páginas de teste, com o botão Imprimir habilitado e Cópia controlada desabilitado. Conferir:

- A janela mostra o nome "Usuário de demonstração".
- Print Screen e Win+Shift+S gravam essa janela preta.
- Ctrl+S e Ctrl+P não disparam salvar nem imprimir pelo atalho.
- Imprimir manda uma via para a impressora padrão e não abre o diálogo do Chrome.

A impressora padrão do PC precisa ser a impressora física. Se a padrão for "Microsoft Print to PDF", o Windows ainda gera arquivo. Isso é configuração do PC, não um botão do programa.

### 3. Publicar e registrar o atalho

```powershell
dotnet publish -c Release
powershell -ExecutionPolicy Bypass -File registrar-protocolo.ps1
```

O script aponta `HKCU\Software\Classes\tiaraju` para:

`bin\Release\net8.0-windows\publish\Tiaraju.Visualizador.exe`

O registro vale só para o usuário do Windows que rodou o script. O mesmo script libera o Chrome e o Edge para abrir `tiaraju://` a partir do endereço do Tiaraju sem a pergunta "quer abrir esse aplicativo". Feche o navegador por completo depois do script. A TI repete nos PCs da área regulada. Celular e navegador sem o programa continuam na consulta web, com marca d'água de cópia não controlada.

Teste do atalho, no Executar do Windows:

```text
tiaraju://view/?codigo=teste
```

Sem a rota do PHP, a janela abre e mostra o erro do servidor. Com `--demo`, o código da URL é ignorado.

### 4. Apontar para o Tiaraju

Em `appsettings.json`, `UrlBase` é a raiz do sistema, sem barra no final. O arquivo publicado é o que vale, ao lado do `.exe`.

```json
{
  "UrlBase": "http://localhost/administrativo"
}
```

## Contrato que o PHP precisa cumprir

As rotas abaixo já existem no Tiaraju. O cliente chama estes caminhos.

### Abrir sessão

`POST {UrlBase}/visualizador/sessao`

```json
{ "codigo": "o-codigo-de-um-uso" }
```

Resposta 200:

```json
{
  "token": "sessao-curta",
  "titulo": "POP-012 Limpeza",
  "usuario": "Maria Souza",
  "paginas": 4,
  "pode_imprimir": true,
  "pode_copia_controlada": false
}
```

O PHP confere o código, o prazo e o usuário ativo, apaga o código e devolve o token. Código repetido, vencido ou de usuário inativo responde erro e o programa mostra a mensagem. O token segue no cabeçalho `Authorization: Bearer ...` nas chamadas seguintes.

### Página

`GET {UrlBase}/visualizador/pagina/1`

Cabeçalho: `Authorization: Bearer sessao-curta`

Corpo: bytes `image/png` daquela página, já com a marca d'água do usuário, data e hora. Não devolver o PDF. Fora do intervalo, ou token inválido, responder erro.

### Impressão

`POST {UrlBase}/visualizador/impressao`

```json
{ "tipo": "nao_controlada" }
```

ou

```json
{ "tipo": "controlada" }
```

Resposta:

```json
{
  "permitido": true,
  "mensagem": "",
  "numero_copia": null,
  "registro": 12,
  "marca": "CÓPIA NÃO CONTROLADA — Maria Souza — 11/12/2026 16:12"
}
```

O programa então pede `GET {UrlBase}/visualizador/folha/{registro}` e imprime essa imagem. O rodapé traz classificação, número da cópia, registro da impressão, quem imprimiu, data e hora, IP, computador e versão do sistema. Cópia não controlada deixa o número da cópia como não emitido. Cópia controlada, quando a permissão existir, devolve `numero_copia` com o número emitido e a marca correspondente. O PHP grava quem pediu, o documento, a versão, o tipo, a data, o IP e o número da via antes de responder `permitido: true`. Sem permissão, `permitido: false` e a mensagem na barra de status. O programa não numera via sozinho e não imprime se `permitido` for falso.

## Regras para quem for completar

- Permissão sai do PHP. Os botões só refletem `pode_imprimir` e `pode_copia_controlada`.
- Uma via por pedido. `PrintTicket.CopyCount = 1`. Não abrir `PrintDialog.ShowDialog`, porque esse diálogo oferece "Salvar como PDF" e várias cópias.
- Não gravar o PDF nem a imagem em pasta do usuário. A página fica em memória.
- Ao trocar a senha, inativar o usuário ou vencer o token, as rotas passam a falhar e a janela deixa de virar página.
- O primeiro formato é PDF convertido em imagem no servidor. Word e Excel ficam para outra etapa.
- A captura preta depende do Windows. No código, `ProtecaoCaptura.Aplicar` roda em `SourceInitialized`, quando a janela já tem handle.

## Ordem sugerida de entrega

1. Rodar `--demo` e confirmar a janela preta na captura.
2. Publicar e registrar `tiaraju://` num PC de teste.
3. Criar as três rotas no PHP, com código de um uso ligado ao `user_id` da sessão web.
4. Botão no documento vigente que gera o código e redireciona para `tiaraju://view/?codigo=...`.
5. Trocar a impressora padrão do PC de teste para a impressora física e imprimir uma via não controlada.
6. Repetir a cópia controlada só com um usuário que tenha essa permissão, e conferir o número gravado na trilha.
