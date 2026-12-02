<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Alvernia Encuestas'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
    'public_url' => rtrim((string) env('PUBLIC_URL', ''), '/'),
    // Zona horaria de presentación. El almacenamiento siempre es UTC.
    'timezone' => env('APP_TIMEZONE', 'America/Guayaquil'),
    'locale' => env('APP_LOCALE', 'es'),
    'key' => (string) env('APP_KEY', ''),
    'force_https' => (bool) env('APP_FORCE_HTTPS', false),
    'trusted_proxies' => array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))),
    'version' => '1.0.0',
];
