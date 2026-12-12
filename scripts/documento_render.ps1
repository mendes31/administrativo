param(
    [Parameter(Mandatory = $true)][string]$Fonte,
    [Parameter(Mandatory = $true)][string]$Cache,
    [int]$Pagina = 0
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Runtime.WindowsRuntime

function Await-WinRt($WinRtTask, $ResultType) {
    $metodo = ([System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
        $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 -and $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1'
    })[0]
    $tarefa = $metodo.MakeGenericMethod($ResultType).Invoke($null, @($WinRtTask))
    $tarefa.Wait(-1) | Out-Null
    $tarefa.Result
}

function Await-Acao($WinRtAction) {
    $metodo = ([System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
        $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 -and -not $_.IsGenericMethod
    })[0]
    $tarefa = $metodo.Invoke($null, @($WinRtAction))
    $tarefa.Wait(-1) | Out-Null
}

function Exportar-Pdf([string]$origem, [string]$destino) {
    $ext = [IO.Path]::GetExtension($origem).ToLowerInvariant()
    if ($ext -eq '.pdf') {
        if ((Resolve-Path $origem).Path -ne (Resolve-Path $destino -ErrorAction SilentlyContinue).Path) {
            Copy-Item $origem $destino -Force
        }
        return
    }
    if ($ext -in @('.doc', '.docx')) {
        $antes = @(Get-Process WINWORD -ErrorAction SilentlyContinue | ForEach-Object Id)
        $app = New-Object -ComObject Word.Application
        Start-Sleep -Milliseconds 400
        $novos = @(Get-Process WINWORD -ErrorAction SilentlyContinue | Where-Object { $antes -notcontains $_.Id })
        $instanciaNova = $novos.Count -gt 0
        if ($instanciaNova) {
            $app.Visible = $false
            $app.DisplayAlerts = 0
        }
        try {
            $doc = $app.Documents.Open($origem, $false, $true, $false)
            $doc.ExportAsFixedFormat($destino, 17)
            $doc.Close($false)
        } finally {
            if ($instanciaNova) {
                $app.Quit()
            }
        }
        return
    }
    if ($ext -in @('.xls', '.xlsx')) {
        $app = New-Object -ComObject Excel.Application
        $app.Visible = $false
        $app.DisplayAlerts = $false
        try {
            $livro = $app.Workbooks.Open($origem, 0, $true)
            $livro.ExportAsFixedFormat(0, $destino)
            $livro.Close($false)
        } finally {
            $app.Quit()
        }
        return
    }
    throw "Extensão não suportada: $ext"
}

New-Item -ItemType Directory -Force -Path $Cache | Out-Null
$pdf = Join-Path $Cache 'origem.pdf'
$fonteItem = Get-Item -LiteralPath $Fonte
$pdfPronto = (Test-Path $pdf) -and ((Get-Item $pdf).LastWriteTime -ge $fonteItem.LastWriteTime) -and ((Get-Item $pdf).Length -gt 0)
if (-not $pdfPronto) {
    Get-ChildItem $Cache -Filter 'pagina-*.png' -ErrorAction SilentlyContinue | Remove-Item -Force
    Exportar-Pdf $fonteItem.FullName $pdf
}

[Windows.Storage.StorageFile, Windows.Storage, ContentType = WindowsRuntime] | Out-Null
[Windows.Data.Pdf.PdfDocument, Windows.Data.Pdf, ContentType = WindowsRuntime] | Out-Null
[Windows.Storage.Streams.InMemoryRandomAccessStream, Windows.Storage.Streams, ContentType = WindowsRuntime] | Out-Null
[Windows.Storage.Streams.DataReader, Windows.Storage.Streams, ContentType = WindowsRuntime] | Out-Null

$arquivoPdf = Await-WinRt ([Windows.Storage.StorageFile]::GetFileFromPathAsync($pdf)) ([Windows.Storage.StorageFile])
$documento = Await-WinRt ([Windows.Data.Pdf.PdfDocument]::LoadFromFileAsync($arquivoPdf)) ([Windows.Data.Pdf.PdfDocument])
if ($Pagina -le 0) {
    Write-Output ("PAGINAS " + $documento.PageCount)
    exit 0
}
if ($Pagina -gt $documento.PageCount) {
    throw "Página $Pagina fora do documento."
}

$nome = 'pagina-{0:D4}.png' -f $Pagina
$png = Join-Path $Cache $nome
$pngPronto = (Test-Path $png) -and ((Get-Item $png).LastWriteTime -ge (Get-Item $pdf).LastWriteTime)
if (-not $pngPronto) {
    $paginaPdf = $documento.GetPage($Pagina - 1)
    $fluxo = New-Object Windows.Storage.Streams.InMemoryRandomAccessStream
    $opcao = New-Object Windows.Data.Pdf.PdfPageRenderOptions
    $opcao.DestinationWidth = [uint32]1240
    Await-Acao ($paginaPdf.RenderToStreamAsync($fluxo, $opcao))
    $fluxo.Seek(0) | Out-Null
    $leitor = New-Object Windows.Storage.Streams.DataReader ($fluxo.GetInputStreamAt(0))
    $null = Await-WinRt ($leitor.LoadAsync([uint32]$fluxo.Size)) ([uint32])
    $bytes = New-Object byte[] ([int]$fluxo.Size)
    $leitor.ReadBytes($bytes)
    [IO.File]::WriteAllBytes($png, $bytes)
}
Write-Output ("ARQUIVO " + $png)
