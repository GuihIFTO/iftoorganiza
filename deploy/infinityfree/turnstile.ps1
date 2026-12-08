# Liga a verificacao da Cloudflare no login: pede as duas chaves, grava no .env do
# pacote e envia o .env ao site. As chaves nunca vao para o Git.
#
# Ligar:     .\deploy\infinityfree\turnstile.ps1
# Desligar:  .\deploy\infinityfree\turnstile.ps1 -Desligar
param(
    [switch]$Desligar
)

$envArq = Join-Path $PSScriptRoot '..\..\infinityfree\htdocs\core\.env'
if (-not (Test-Path $envArq)) { Write-Host 'Pacote nao encontrado. Rode montar.ps1 antes.'; return }
$envArq = (Resolve-Path $envArq).Path

$chave = ''
$segredo = ''
if (-not $Desligar) {
    $chave = (Read-Host 'Cole a CHAVE DO SITE (Site Key) e aperte Enter').Trim()
    $segura = Read-Host 'Cole a CHAVE SECRETA (Secret Key, ela nao aparece) e aperte Enter' -AsSecureString
    $segredo = ([Net.NetworkCredential]::new('', $segura).Password).Trim()
    if ($chave -notmatch '^0x[\w-]{10,}$' -or $segredo -notmatch '^0x[\w-]{20,}$') {
        Write-Host 'As chaves da Cloudflare comecam com 0x. Nada foi alterado; rode de novo.'; return
    }
    # A chave secreta e mais longa que a do site. Trocadas, a secreta apareceria na tela de entrada.
    if ($chave.Length -ge $segredo.Length) {
        Write-Host 'As chaves parecem trocadas ou iguais. Nada foi alterado; rode de novo.'; return
    }
}

$texto = [IO.File]::ReadAllText($envArq)
$texto = [regex]::Replace($texto, '(?m)^TURNSTILE_(SITE|SECRET)_KEY=[^\r\n]*\r?\n?', '')
$texto = $texto.TrimEnd() + "`r`nTURNSTILE_SITE_KEY=`"$chave`"`r`nTURNSTILE_SECRET_KEY=`"$segredo`"`r`n"
[IO.File]::WriteAllText($envArq, $texto, (New-Object Text.UTF8Encoding $false))

Write-Host 'Agora envio o .env ao site.'
& (Join-Path $PSScriptRoot 'enviar.ps1') -Apenas core/.env
