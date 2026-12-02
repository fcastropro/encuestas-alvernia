<?php

declare(strict_types=1);

return [
    'password' => [
        'min_length' => 12,
        'require_upper' => true,
        'require_lower' => true,
        'require_digit' => true,
        'require_symbol' => true,
    ],
    'rate_limits' => [
        'survey_submit' => [
            'max' => (int) env('RATE_LIMIT_SURVEY_MAX', 120),
            'window' => (int) env('RATE_LIMIT_SURVEY_WINDOW', 600),
        ],
        // Límite adicional por sesión de navegador (independiente de la red compartida).
        'survey_submit_session' => ['max' => 10, 'window' => 600],
        'login_user' => [
            'max' => (int) env('RATE_LIMIT_LOGIN_MAX_USER', 5),
            'window' => (int) env('RATE_LIMIT_LOGIN_WINDOW', 900),
        ],
        'login_ip' => [
            'max' => (int) env('RATE_LIMIT_LOGIN_MAX_IP', 20),
            'window' => (int) env('RATE_LIMIT_LOGIN_WINDOW', 900),
        ],
    ],
    // Tiempo mínimo (segundos) entre cargar el formulario y enviarlo; envíos más rápidos se tratan como automatizados.
    'survey_min_seconds' => 5,
    // Vigencia del token de formulario de encuesta (segundos).
    'form_token_ttl' => 7200,
    // Cookie anónima para advertir participación previa (días). No contiene identificadores.
    'participation_cookie_days' => 120,
    'upload' => [
        'logo_max_bytes' => 1024 * 1024,
        'logo_mimes' => ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'],
    ],
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'Cross-Origin-Resource-Policy' => 'same-origin',
    ],
];
