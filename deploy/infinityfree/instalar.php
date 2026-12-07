<?php
// Descompacta o app no servidor e depois se apaga.
if (! hash_equals('__TOKEN__', (string) ($_GET['t'] ?? ''))) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(300);
$p = (int) ($_GET['p'] ?? 0);

if ($p >= 1 && $p <= __PARTES__) {
    $arquivo = __DIR__."/pacote-$p.zip";
    $zip = new ZipArchive;
    if ($zip->open($arquivo) !== true) {
        exit("ERRO ao abrir o pacote $p");
    }
    $ok = $zip->extractTo(__DIR__);
    $zip->close();
    if (! $ok) {
        exit("ERRO ao descompactar o pacote $p");
    }
    unlink($arquivo);
    exit("OK pacote $p");
}

if (isset($_GET['fim'])) {
    echo 'PHP '.PHP_VERSION."\n";
    echo 'vendor '.(is_file(__DIR__.'/core/vendor/autoload.php') ? 'OK' : 'FALTANDO')."\n";
    echo 'pdo_mysql '.(extension_loaded('pdo_mysql') ? 'OK' : 'FALTANDO')."\n";
    unlink(__FILE__);
}