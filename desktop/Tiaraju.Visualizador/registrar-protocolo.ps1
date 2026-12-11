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
