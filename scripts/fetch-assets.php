<?php

declare(strict_types=1);

/**
 * Descarga las dependencias frontend con versiones fijas a public/assets/vendor
 * y registra el hash SHA-256 de cada archivo en manifest.json.
 * Los archivos resultantes se versionan para que la encuesta no dependa de CDNs en ejecución.
 *
 * Uso: php scripts/fetch-assets.php [--verify]
 */

$base = 'https://cdn.jsdelivr.net/npm/';
$target = dirname(__DIR__) . '/public/assets/vendor';

$assets = [
    'bootstrap/css/bootstrap.min.css' => 'bootstrap@5.3.3/dist/css/bootstrap.min.css',
    'bootstrap/js/bootstrap.bundle.min.js' => 'bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    'bootstrap-icons/bootstrap-icons.min.css' => 'bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
    'bootstrap-icons/fonts/bootstrap-icons.woff2' => 'bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2',
    'bootstrap-icons/fonts/bootstrap-icons.woff' => 'bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff',
    'chartjs/chart.umd.min.js' => 'chart.js@4.4.4/dist/chart.umd.js',
    'sweetalert2/sweetalert2.min.js' => 'sweetalert2@11.14.5/dist/sweetalert2.min.js',
    'sweetalert2/sweetalert2.min.css' => 'sweetalert2@11.14.5/dist/sweetalert2.min.css',
];

$manifestPath = $target . '/manifest.json';
$verify = in_array('--verify', $argv, true);

if ($verify) {
    $manifest = json_decode((string) @file_get_contents($manifestPath), true) ?: [];
    $ok = true;
    foreach ($manifest['files'] ?? [] as $file => $info) {
        $path = $target . '/' . $file;
        $hash = is_file($path) ? hash_file('sha256', $path) : null;
        $status = $hash === $info['sha256'] ? 'OK' : 'FALLA';
        $ok = $ok && $status === 'OK';
        echo str_pad($status, 7) . $file . PHP_EOL;
    }
    exit($ok ? 0 : 1);
}

$manifest = ['generated_at' => gmdate('c'), 'files' => []];
foreach ($assets as $local => $remote) {
    $url = $base . $remote;
    $context = stream_context_create(['http' => ['timeout' => 30], 'ssl' => ['verify_peer' => true]]);
    $content = @file_get_contents($url, false, $context);
    if ($content === false || $content === '') {
        fwrite(STDERR, "No se pudo descargar $url" . PHP_EOL);
        exit(1);
    }
    $path = $target . '/' . $local;
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    file_put_contents($path, $content);
    $manifest['files'][$local] = ['source' => $url, 'sha256' => hash('sha256', $content)];
    echo "Descargado $local (" . strlen($content) . " bytes)" . PHP_EOL;
}

file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
echo "Manifest actualizado en public/assets/vendor/manifest.json" . PHP_EOL;
