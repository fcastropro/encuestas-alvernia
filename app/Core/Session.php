<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sesión con almacenamiento nativo (HTTP) o en memoria (CLI/pruebas) y mensajes flash de una petición.
 */
final class Session
{
    /** @var array<string, mixed> */
    private array $memory = [];
    private bool $started = false;
    private string $memoryId;

    public function __construct(private readonly bool $native, private readonly array $config = [])
    {
        $this->memoryId = bin2hex(random_bytes(16));
    }

    public function start(Request $request): void
    {
        if ($this->started) {
            $this->ageFlash();
            return;
        }
        if ($this->native && session_status() !== PHP_SESSION_ACTIVE) {
            $path = (string) ($this->config['path'] ?? '');
            if ($path !== '' && is_dir($path) && is_writable($path)) {
                session_save_path($path);
            }
            session_name((string) ($this->config['name'] ?? 'alv_session'));
            $secure = (bool) ($this->config['secure'] ?? false) || $request->isSecure();
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => (string) ($this->config['same_site'] ?? 'Lax'),
            ]);
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_trans_sid', '0');
            ini_set('session.gc_maxlifetime', (string) (max(1, (int) ($this->config['absolute_lifetime'] ?? 480)) * 60));
            session_start();
        }
        $this->started = true;
        $this->ageFlash();
    }

    private function &store(): array
    {
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            return $_SESSION;
        }
        return $this->memory;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $store = &$this->store();
        return $store[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $store = &$this->store();
        $store[$key] = $value;
    }

    public function has(string $key): bool
    {
        $store = &$this->store();
        return array_key_exists($key, $store);
    }

    public function forget(string $key): void
    {
        $store = &$this->store();
        unset($store[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);
        return $value;
    }

    public function flash(string $key, mixed $value): void
    {
        $store = &$this->store();
        $store['_flash_new'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $store = &$this->store();
        return $store['_flash_new'][$key] ?? $store['_flash_old'][$key] ?? $default;
    }

    /** Los flash creados en la petición anterior quedan disponibles solo durante la petición actual. */
    private function ageFlash(): void
    {
        $store = &$this->store();
        $store['_flash_old'] = $store['_flash_new'] ?? [];
        $store['_flash_new'] = [];
    }

    public function regenerate(): void
    {
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        } else {
            $this->memoryId = bin2hex(random_bytes(16));
        }
    }

    public function invalidate(): void
    {
        $store = &$this->store();
        $store = [];
        $this->regenerate();
    }

    public function id(): string
    {
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            return (string) session_id();
        }
        return $this->memoryId;
    }

    public function save(): void
    {
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}
