# Envia o pacote montado por montar.ps1 ao InfinityFree, por FTP criptografado.
# A senha da hospedagem e digitada por voce e nunca vai para o Git.
#
# Tudo:               .\deploy\infinityfree\enviar.ps1
# So alguns arquivos: .\deploy\infinityfree\enviar.ps1 -Apenas core/resources/views/privacidade.blade.php
param(
    [string[]]$Apenas
)

$saida = Join-Path $PSScriptRoot '..\..\infinityfree'
$envArq = "$saida\htdocs\core\.env"
if (-not (Test-Path $envArq)) { Write-Host 'Pacote nao encontrado. Rode montar.ps1 antes.'; return }
$texto = [IO.File]::ReadAllText($envArq)
$usuario = ([regex]::Match($texto, '(?m)^DB_USERNAME=(\S+)')).Groups[1].Value

$segura = Read-Host 'Cole a senha da hospedagem (ela nao aparece) e aperte Enter' -AsSecureString
$senha = ([Net.NetworkCredential]::new('', $segura).Password).Trim()
if (-not $senha) { Write-Host 'Nenhuma senha digitada. Rode de novo.'; return }

if ($Apenas) {
    # Com -File, uma lista separada por virgulas chega como um texto so.
    $Apenas = @($Apenas -split ',')
    $envios =@($Apenas | ForEach-Object { , @("htdocs\$($_.Replace('/', '\'))", $_) })
} else {
    # No InfinityFree a senha do banco e a mesma da hospedagem.
    $texto = [regex]::Replace($texto, '(?m)^DB_PASSWORD=[^\r\n]*', { 'DB_PASSWORD="' + $senha + '"' })
    [IO.File]::WriteAllText($envArq, $texto, (New-Object Text.UTF8Encoding $false))

    # A ordem importa: primeiro o bloqueio da pasta core, depois o .env.
    $envios = @(
        @('htdocs\core\.htaccess', 'core/.htaccess'),
        @('htdocs\core\.env', 'core/.env')
    )
    Get-ChildItem "$saida\htdocs" -File -Force | ForEach-Object { $envios += , @("htdocs\$($_.Name)", $_.Name) }
    Get-ChildItem "$saida\envio" -Filter 'pacote-*.zip' | ForEach-Object { $envios += , @("envio\$($_.Name)", $_.Name) }
    $envios += , @('envio\instalar.php', 'instalar.php')
}

$n = 0
foreach ($e in $envios) {
    $n++
    Write-Host "[$n/$($envios.Count)] enviando $($e[1]) ..."
    $local = (Join-Path (Resolve-Path $saida).Path $e[0]).Replace('\', '/')
    $config = @(
        "user = `"${usuario}:$senha`"",
        'ssl-reqd', 'ftp-create-dirs', 'silent', 'show-error', 'retry = 2',
        "upload-file = `"$local`"",
        "url = `"ftp://ftpupload.net/htdocs/$($e[1])`""
    )
    $config | curl.exe -K -
    if ($LASTEXITCODE -eq 67) { Write-Host 'SENHA RECUSADA. Copie a senha de novo e rode outra vez.'; return }
    if ($LASTEXITCODE -ne 0) { Write-Host "ERRO no envio (curl $LASTEXITCODE)."; return }
}
Write-Host 'ENVIO CONCLUIDO.'
