$ErrorActionPreference = 'Stop'
$raiz = Split-Path $PSScriptRoot -Parent
$pedido = Join-Path $raiz 'storage\private\documentos\render-pedido.json'
$saida = Join-Path $raiz 'storage\private\documentos\render-saida.txt'
try {
    $dados = Get-Content -LiteralPath $pedido -Raw | ConvertFrom-Json
    $texto = & (Join-Path $PSScriptRoot 'documento_render.ps1') -Fonte $dados.Fonte -Cache $dados.Cache -Pagina ([int]$dados.Pagina)
    Set-Content -LiteralPath $saida -Value ($texto -join "`n") -Encoding ascii
} catch {
    Set-Content -LiteralPath $saida -Value ("ERRO " + $_.Exception.Message) -Encoding ascii
}
