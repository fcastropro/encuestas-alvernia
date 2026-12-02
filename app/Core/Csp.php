<?php

declare(strict_types=1);

namespace App\Core;

final class Csp
{
    private ?string $nonce = null;

    public function nonce(): string
    {
        return $this->nonce ??= base64_encode(random_bytes(16));
    }

    public function header(): string
    {
        $nonce = $this->nonce();
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            // Chart.js, Bootstrap y SweetAlert2 aplican estilos en línea a elementos generados.
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self'",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
