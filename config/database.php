<?php

declare(strict_types=1);

return [
    'driver' => env('DB_CONNECTION', 'mysql'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', 3306),
    'database' => env('DB_DATABASE', 'alvernia_encuestas'),
    'username' => env('DB_USERNAME', ''),
    'password' => (string) env('DB_PASSWORD', ''),
    'charset' => env('DB_CHARSET', 'utf8mb4'),
    'collation' => 'utf8mb4_unicode_ci',
    // Modo estricto por sesión: el servidor DEV tiene sql_mode global vacío.
    'sql_mode' => 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,ONLY_FULL_GROUP_BY',
    'ssl_ca' => (string) env('DB_SSL_CA', ''),
    'ssl_verify' => (bool) env('DB_SSL_VERIFY', true),
    'timeout' => 5,
];
