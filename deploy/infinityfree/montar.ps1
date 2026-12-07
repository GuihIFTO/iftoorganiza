# Monta em infinityfree\ o pacote para publicar no InfinityFree.
# Usa o ultimo commit do Git. Os dados do banco so sao pedidos na primeira vez;
# depois o .env que ja existe e mantido.
#
# Exemplo:
#   .\deploy\infinityfree\montar.ps1 -Url https://seu-site.infinityfree.io `
#       -BancoHost sql000.infinityfree.com -Banco if0_000_organiza -Usuario if0_000
param(
    [string]$Url,
    [string]$BancoHost,
    [string]$Banco,
    [string]$Usuario,
    [string]$Php = 'php',
    [string]$Composer = 'composer',
    [string]$Saida
)

$ErrorActionPreference = 'Stop'
$repo = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
if (-not $Saida) { $Saida = Join-Path $repo 'infinityfree' }
$htdocs = Join-Path $Saida 'htdocs'
$envio = Join-Path $Saida 'envio'
$core = Join-Path $htdocs 'core'
$utf8 = New-Object Text.UTF8Encoding $false

$envAtual = $null
if (Test-Path "$core\.env") { $envAtual = [IO.File]::ReadAllText("$core\.env") }
elseif (-not ($Url -and $BancoHost -and $Banco -and $Usuario)) {
    throw 'Primeira montagem: informe -Url, -BancoHost, -Banco e -Usuario.'
}

foreach ($pasta in $htdocs, $envio) {
    if (Test-Path $pasta) { Remove-Item $pasta -Recurse -Force }
}
New-Item -ItemType Directory -Force $core, $envio | Out-Null
# O .env volta logo, para nao se perder se algo falhar adiante.
if ($envAtual) { [IO.File]::WriteAllText("$core\.env", $envAtual, $utf8) }

# Codigo do Laravel em core\ e arquivos publicos na raiz.
$tar = Join-Path $envio 'codigo.tar'
git -C $repo archive -o $tar HEAD app bootstrap config database routes resources storage artisan composer.json composer.lock
if ($LASTEXITCODE -ne 0) { throw 'git archive falhou.' }
tar -xf $tar -C $core
git -C $repo archive -o $tar 'HEAD:public'
tar -xf $tar -C $htdocs
Remove-Item $tar

$argumentos = 'install', "--working-dir=$core", '--no-dev', '--no-scripts', '--no-interaction',
    '--no-progress', '--prefer-dist', '--optimize-autoloader', '--ignore-platform-req=php'
$ErrorActionPreference = 'Continue'
if ($Composer -like '*.phar') { & $Php $Composer @argumentos } else { & $Composer @argumentos }
if ($LASTEXITCODE -ne 0) { throw 'composer install falhou.' }
$ErrorActionPreference = 'Stop'

Copy-Item "$PSScriptRoot\index.php" "$htdocs\index.php" -Force
Copy-Item "$PSScriptRoot\.htaccess" "$htdocs\.htaccess" -Force
Copy-Item "$PSScriptRoot\core.htaccess" "$core\.htaccess" -Force

if (-not $envAtual) {
    $bytes = New-Object byte[] 32
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    $texto = [IO.File]::ReadAllText("$PSScriptRoot\env.exemplo")
    $texto = $texto.Replace('__APP_KEY__', 'base64:' + [Convert]::ToBase64String($bytes))
    $texto = $texto.Replace('__APP_URL__', $Url).Replace('__DB_HOST__', $BancoHost)
    $texto = $texto.Replace('__DB_DATABASE__', $Banco).Replace('__DB_USERNAME__', $Usuario)
    [IO.File]::WriteAllText("$core\.env", $texto, $utf8)
}

# Compacta core\ em partes pequenas (o InfinityFree limita cada arquivo a 10 MB).
Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem
$arquivos = Get-ChildItem $core -Recurse -File -Force |
    Where-Object { $_.FullName -ne "$core\.env" -and $_.FullName -ne "$core\.htaccess" }
$parte = 0; $tamanho = 0; $zip = $null
foreach ($a in $arquivos) {
    if ($null -eq $zip -or $tamanho + $a.Length -gt 16MB) {
        if ($zip) { $zip.Dispose() }
        $parte++; $tamanho = 0
        $zip = [IO.Compression.ZipFile]::Open("$envio\pacote-$parte.zip", 'Create')
    }
    $nome = $a.FullName.Substring($htdocs.Length + 1).Replace('\', '/')
    # Data antiga de proposito: o fuso do servidor e diferente e, com a data do
    # computador, o Laravel nao percebia um arquivo atualizado depois por FTP.
    $a.LastWriteTime = [datetime]'2020-01-01'
    [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $a.FullName, $nome, 'Optimal') | Out-Null
    $tamanho += $a.Length
}
$zip.Dispose()

$bytes = New-Object byte[] 18
[Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
$token = ([BitConverter]::ToString($bytes) -replace '-', '').ToLower()
$instalar = [IO.File]::ReadAllText("$PSScriptRoot\instalar.php")
$instalar = $instalar.Replace('__TOKEN__', $token).Replace('__PARTES__', "$parte")
[IO.File]::WriteAllText("$envio\instalar.php", $instalar, $utf8)

$endereco = ([regex]::Match([IO.File]::ReadAllText("$core\.env"), '(?m)^APP_URL=(\S+)')).Groups[1].Value
Write-Host "Pacote pronto: $($arquivos.Count) arquivos em $parte parte(s)."
Write-Host 'Agora rode enviar.ps1 e depois abra, nesta ordem:'
1..$parte | ForEach-Object { Write-Host "  $endereco/instalar.php?t=$token&p=$_" }
Write-Host "  $endereco/instalar.php?t=$token&fim=1"
