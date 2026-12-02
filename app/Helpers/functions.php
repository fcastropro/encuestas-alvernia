<?php

declare(strict_types=1);

use App\Core\Application;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false || $value === null) {
            return $default;
        }
        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

if (!function_exists('app')) {
    /**
     * @template T
     * @param class-string<T>|string|null $id
     * @return ($id is null ? Application : mixed)
     */
    function app(?string $id = null): mixed
    {
        $app = Application::getInstance();
        return $id === null ? $app : $app->get($id);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Application::getInstance()->config()->get($key, $default);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = '', array $query = []): string
    {
        $base = rtrim((string) config('app.url', ''), '/');
        $path = '/' . ltrim($path, '/');
        $url = $base . ($path === '/' ? '/' : $path);
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        return $url;
    }
}

if (!function_exists('path')) {
    /** Ruta relativa a la raíz del sitio (independiente del host), útil detrás de proxies. */
    function path(string $path = '', array $query = []): string
    {
        $path = '/' . ltrim($path, '/');
        if ($query !== []) {
            $query = array_filter($query, static fn ($v) => $v !== null && $v !== '' && $v !== []);
            if ($query !== []) {
                $path .= '?' . http_build_query($query);
            }
        }
        return $path;
    }
}

if (!function_exists('public_url')) {
    /** URL absoluta pública (QR/afiches). Usa PUBLIC_URL si está configurada. */
    function public_url(string $path = ''): string
    {
        $base = rtrim((string) (config('app.public_url') ?: config('app.url')), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = base_path('public/assets/' . $path);
        $version = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '0';
        return '/assets/' . $path . '?v=' . $version;
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $base = dirname(__DIR__, 2);
        return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/'));
    }
}

if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string
    {
        return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return app(\App\Core\Csrf::class)->token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('csp_nonce')) {
    function csp_nonce(): string
    {
        return app(\App\Core\Csp::class)->nonce();
    }
}

if (!function_exists('local_datetime')) {
    /** Convierte una fecha almacenada en UTC a la zona horaria de presentación. */
    function local_datetime(?string $utc, string $format = 'd/m/Y H:i'): string
    {
        if ($utc === null || $utc === '') {
            return '';
        }
        return \App\Helpers\DateHelper::toLocal($utc)->format($format);
    }
}

if (!function_exists('fmt_number')) {
    function fmt_number(?float $value, int $decimals = 2): string
    {
        if ($value === null) {
            return 'Sin datos';
        }
        return number_format($value, $decimals, ',', '.');
    }
}

if (!function_exists('fmt_percent')) {
    function fmt_percent(?float $value, int $decimals = 2): string
    {
        if ($value === null) {
            return 'Sin datos';
        }
        return number_format($value, $decimals, ',', '.') . ' %';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $old = app(\App\Core\Session::class)->getFlash('_old_input', []);
        return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    }
}

if (!function_exists('field_error')) {
    /** Mensaje de validación del último envío para un campo (o null). */
    function field_error(string $key): ?string
    {
        $errors = app(\App\Core\Session::class)->getFlash('_errors', []);
        return is_array($errors) && isset($errors[$key]) && is_string($errors[$key]) ? $errors[$key] : null;
    }
}

if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return app(\App\Services\AuthService::class)->can($permission);
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(\App\Services\SettingsService::class)->get($key, $default);
    }
}
