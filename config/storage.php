<?php

declare(strict_types=1);

return [
    // Directorios privados (fuera de public/): nunca deben servirse directamente.
    'logs' => storage_path('logs'),
    'cache' => storage_path('cache'),
    'exports' => storage_path('exports'),
    'qr' => storage_path('qr'),
    'sessions' => storage_path('sessions'),
    // Logotipos institucionales: públicos porque se muestran en la encuesta. Se re-codifican con GD al subir.
    'branding_dir' => base_path('public/uploads/branding'),
    'branding_url' => '/uploads/branding',
    // Conservación de datos técnicos temporales (horas).
    'retention' => [
        'login_attempts_hours' => 24 * 30,
        'rate_limits_hours' => 24,
        'logs_days' => 90,
    ],
];
