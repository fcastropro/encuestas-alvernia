<?php

declare(strict_types=1);

// Servidor embebido de PHP (php -S): servir archivos estáticos existentes directamente.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

/** @var \App\Core\Application $app */
$app = require dirname(__DIR__) . '/bootstrap/app.php';

$response = $app->handle(\App\Core\Request::fromGlobals());
$response->send();
$app->terminate();
