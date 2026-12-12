$publicado = Join-Path $PSScriptRoot "bin\Release\net8.0-windows\publish\Tiaraju.Visualizador.exe"
if (-not (Test-Path $publicado)) {
    Write-Error "Publique antes: dotnet publish -c Release"
    exit 1
}

$comando = "`"$publicado`" `"%1`""
New-Item -Path "HKCU:\Software\Classes\tiaraju" -Force | Out-Null
Set-ItemProperty -Path "HKCU:\Software\Classes\tiaraju" -Name "(default)" -Value "URL:Tiaraju Visualizador"
New-ItemProperty -Path "HKCU:\Software\Classes\tiaraju" -Name "URL Protocol" -Value "" -Force | Out-Null
New-Item -Path "HKCU:\Software\Classes\tiaraju\shell\open\command" -Force | Out-Null
Set-ItemProperty -Path "HKCU:\Software\Classes\tiaraju\shell\open\command" -Name "(default)" -Value $comando
Write-Output "Protocolo tiaraju:// registrado para $publicado"

$config = Join-Path $PSScriptRoot "appsettings.json"
$origem = "http://localhost"
if (Test-Path $config) {
    $url = (Get-Content $config -Raw | ConvertFrom-Json).UrlBase
    if ($url) {
        $partes = [Uri]$url
        $origem = $partes.GetLeftPart([UriPartial]::Authority)
    }
}
$regra = '{"allowed_origins":["' + $origem + '"],"protocol":"tiaraju"}'
$liberou = $false
foreach ($politica in @(
    "HKCU:\Software\Policies\Google\Chrome\AutoLaunchProtocolsFromOrigins",
    "HKCU:\Software\Policies\Microsoft\Edge\AutoLaunchProtocolsFromOrigins"
)) {
    try {
        New-Item -Path $politica -Force -ErrorAction Stop | Out-Null
        New-ItemProperty -Path $politica -Name "1" -Value $regra -PropertyType String -Force -ErrorAction Stop | Out-Null
        $liberou = $true
    } catch {
        Write-Output "Não foi possível gravar $politica. O navegador continua perguntando se pode abrir o programa."
    }
}
if ($liberou) {
    Write-Output "Chrome ou Edge podem abrir tiaraju:// a partir de $origem sem perguntar. Feche o navegador por completo e abra de novo."
}
