<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Config;
use App\Core\Database;
use App\Core\ErrorHandler;
use App\Core\Logger;
use App\Core\Session;
use App\Core\View;
use Dotenv\Dotenv;

$basePath = dirname(__DIR__);

require_once $basePath . '/vendor/autoload.php';

// Todas las fechas se manejan internamente en UTC; la presentación usa APP_TIMEZONE.
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

$envFile = (getenv('APP_ENV') === 'testing' || ($_ENV['APP_ENV'] ?? null) === 'testing') ? '.env.testing' : '.env';
if (is_file($basePath . '/' . $envFile)) {
    Dotenv::createImmutable($basePath, $envFile)->safeLoad();
}

$config = Config::fromDirectory($basePath . '/config');
$app = new Application($basePath, $config);

$app->singleton(Logger::class, static fn () => new Logger(
    (string) $config->get('storage.logs'),
    (string) env('LOG_LEVEL', $config->get('app.debug') ? 'debug' : 'warning')
));

$app->singleton(Database::class, static fn () => new Database((array) $config->get('database')));

$app->singleton(Session::class, static fn () => new Session(
    PHP_SAPI !== 'cli' && getenv('APP_ENV') !== 'testing',
    (array) $config->get('session')
));

$app->singleton(View::class, static fn () => new View($basePath . '/resources/views'));

$app->singleton(\App\Services\Migrator::class, static fn (Application $app) => new \App\Services\Migrator(
    $app->get(Database::class),
    $basePath . '/database/migrations'
));

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing') {
    ErrorHandler::registerGlobal((bool) $config->get('app.debug'), $app->get(Logger::class));
}

(require $basePath . '/routes/web.php')($app->router());

return $app;
