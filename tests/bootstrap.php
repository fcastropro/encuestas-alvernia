<?php

declare(strict_types=1);

/**
 * Arranque de PHPUnit: fuerza APP_ENV=testing y se niega a operar contra una BD que no sea *_test.
 */
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

$basePath = dirname(__DIR__);

require_once $basePath . '/vendor/autoload.php';

use Dotenv\Dotenv;

if (!is_file($basePath . '/.env.testing')) {
    fwrite(STDERR, "Falta .env.testing. Copie .env.testing.example y ajuste la base *_test.\n");
    exit(1);
}

Dotenv::createImmutable($basePath, '.env.testing')->safeLoad();

$database = (string) ($_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '');
if ($database === '' || !str_ends_with($database, '_test')) {
    fwrite(STDERR, "REFUSAL: DB_DATABASE debe terminar en _test (recibido: '{$database}'). Abortando pruebas.\n");
    exit(1);
}

// La aplicación se carga de forma perezosa desde TestCase::app().
// Migración/seed idempotente: Tests\DatabaseTestCase::setUpBeforeClass.
