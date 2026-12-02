<?php

declare(strict_types=1);

return [
    'name' => env('SESSION_NAME', 'alv_session'),
    // Minutos de inactividad antes de expirar la sesión administrativa.
    'lifetime' => (int) env('SESSION_LIFETIME', 120),
    // Duración máxima absoluta de una sesión administrativa (minutos).
    'absolute_lifetime' => (int) env('SESSION_ABSOLUTE_LIFETIME', 480),
    'secure' => (bool) env('SESSION_SECURE_COOKIE', false),
    'http_only' => true,
    'same_site' => 'Lax',
    'path' => storage_path('sessions'),
];
