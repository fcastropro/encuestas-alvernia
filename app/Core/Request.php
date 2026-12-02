<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /** @var array<string, string> */
    private array $routeParams = [];
    /** @var array<string, mixed> */
    private array $attributes = [];
    private ?array $json = null;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     * @param array<string, string> $cookies
     * @param array<string, mixed> $files
     */
    public function __construct(
        private string $method,
        private string $path,
        private array $query = [],
        private array $post = [],
        private array $server = [],
        private array $cookies = [],
        private array $files = [],
        private string $body = '',
    ) {
        $this->method = strtoupper($method);
        $this->path = '/' . trim(rawurldecode($path), '/');
    }

    public static function fromGlobals(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $post = $_POST;
        // Permite PUT/PATCH/DELETE desde formularios HTML mediante _method (solo sobre POST).
        if ($method === 'POST' && isset($post['_method']) && in_array(strtoupper((string) $post['_method']), ['PUT', 'PATCH', 'DELETE'], true)) {
            $method = strtoupper((string) $post['_method']);
        }
        return new self($method, $path, $_GET, $post, $_SERVER, $_COOKIE, $_FILES, (string) file_get_contents('php://input'));
    }

    /** Construye peticiones sintéticas (pruebas funcionales). */
    public static function create(string $method, string $uri, array $data = [], array $server = [], array $cookies = [], array $files = []): self
    {
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);
        $method = strtoupper($method);
        $body = '';
        $post = [];
        if ($method === 'GET') {
            $query = array_merge($query, $data);
        } elseif (($server['CONTENT_TYPE'] ?? '') === 'application/json') {
            $body = (string) json_encode($data);
        } else {
            $post = $data;
            if ($method === 'POST' && isset($post['_method'])) {
                $method = strtoupper((string) $post['_method']);
            }
        }
        $server = array_merge([
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => $uri,
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_HOST' => 'alvernia.test',
            'HTTP_USER_AGENT' => 'PHPUnit',
        ], $server);
        return new self($method, $path, $query, $post, $server, $cookies, $files, $body);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function allQuery(): array
    {
        return $this->query;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function int(string $key, ?int $default = null): ?int
    {
        $value = $this->input($key);
        if ($value === null || $value === '' || !is_scalar($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
            return $default;
        }
        return (int) $value;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->input($key, false), FILTER_VALIDATE_BOOLEAN);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json());
    }

    /** @return array<string, mixed> */
    public function post(): array
    {
        return array_merge($this->post, $this->json());
    }

    /** @return array<string, mixed> */
    public function json(): array
    {
        if ($this->json === null) {
            $this->json = [];
            if (str_contains($this->header('Content-Type') ?? '', 'application/json') && $this->body !== '') {
                $decoded = json_decode($this->body, true);
                $this->json = is_array($decoded) ? $decoded : [];
            }
        }
        return $this->json;
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) && isset($file['tmp_name']) ? $file : null;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (strtolower($name) === 'content-type') {
            return $this->server['CONTENT_TYPE'] ?? $this->server[$key] ?? null;
        }
        return isset($this->server[$key]) ? (string) $this->server[$key] : null;
    }

    public function cookie(string $name): ?string
    {
        return isset($this->cookies[$name]) ? (string) $this->cookies[$name] : null;
    }

    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }

    public function wantsJson(): bool
    {
        return str_contains($this->header('Accept') ?? '', 'application/json')
            || str_starts_with($this->path, '/admin/api/')
            || $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /** IP del cliente; solo confía en X-Forwarded-For si la conexión viene de un proxy de confianza. */
    public function ip(): string
    {
        $remote = (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
        $trusted = (array) config('app.trusted_proxies', []);
        if ($trusted !== [] && (in_array($remote, $trusted, true) || in_array('*', $trusted, true))) {
            $forwarded = (string) ($this->server['HTTP_X_FORWARDED_FOR'] ?? '');
            if ($forwarded !== '') {
                $parts = array_map('trim', explode(',', $forwarded));
                $candidate = $parts[0];
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    return $candidate;
                }
            }
        }
        return $remote;
    }

    public function isSecure(): bool
    {
        $https = $this->server['HTTPS'] ?? '';
        if ($https !== '' && strtolower((string) $https) !== 'off') {
            return true;
        }
        $trusted = (array) config('app.trusted_proxies', []);
        $remote = (string) ($this->server['REMOTE_ADDR'] ?? '');
        if ($trusted !== [] && (in_array($remote, $trusted, true) || in_array('*', $trusted, true))) {
            return strtolower((string) ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        }
        return false;
    }

    public function userAgent(): string
    {
        return mb_substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function route(string $key, ?string $default = null): ?string
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }
}
