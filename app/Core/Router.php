<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, handler:array{0:class-string,1:string}, middleware:array<int,string>, name:?string}> */
    private array $routes = [];
    /** @var array<int, array{prefix:string, middleware:array<int,string>}> */
    private array $groupStack = [];

    public function get(string $path, array $handler, array $middleware = []): self
    {
        return $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): self
    {
        return $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array $handler, array $middleware = []): self
    {
        return $this->add('PUT', $path, $handler, $middleware);
    }

    public function patch(string $path, array $handler, array $middleware = []): self
    {
        return $this->add('PATCH', $path, $handler, $middleware);
    }

    public function delete(string $path, array $handler, array $middleware = []): self
    {
        return $this->add('DELETE', $path, $handler, $middleware);
    }

    /** @param callable(self):void $callback */
    public function group(string $prefix, array $middleware, callable $callback): void
    {
        $this->groupStack[] = ['prefix' => $prefix, 'middleware' => $middleware];
        $callback($this);
        array_pop($this->groupStack);
    }

    private function add(string $method, string $path, array $handler, array $middleware): self
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= '/' . trim($group['prefix'], '/');
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware']);
        }
        $full = '/' . trim($prefix . '/' . trim($path, '/'), '/');
        $full = preg_replace('#/+#', '/', $full) ?: '/';
        $regex = '#^' . preg_replace_callback(
            '/\{([a-zA-Z_]+)(?::([^}]+))?\}/',
            static fn (array $m) => '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')',
            $full
        ) . '$#u';
        $this->routes[] = [
            'method' => $method,
            'pattern' => $full,
            'regex' => $regex,
            'handler' => $handler,
            'middleware' => array_merge($groupMiddleware, $middleware),
            'name' => null,
        ];
        return $this;
    }

    /**
     * @return array{handler:array{0:class-string,1:string}, middleware:array<int,string>, params:array<string,string>}
     */
    public function match(Request $request): array
    {
        $path = $request->path();
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            $method = $request->method();
            if ($route['method'] !== $method && !($method === 'HEAD' && $route['method'] === 'GET')) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($matches, static fn ($k) => is_string($k), ARRAY_FILTER_USE_KEY);
            return ['handler' => $route['handler'], 'middleware' => $route['middleware'], 'params' => $params];
        }
        if ($allowed !== []) {
            throw new HttpException(405, 'Método no permitido.', ['Allow' => implode(', ', array_unique($allowed))]);
        }
        throw new HttpException(404, 'La página solicitada no existe.');
    }

    /** @return array<int, array{method:string, pattern:string, middleware:array<int,string>}> */
    public function routes(): array
    {
        return array_map(static fn ($r) => ['method' => $r['method'], 'pattern' => $r['pattern'], 'middleware' => $r['middleware']], $this->routes);
    }
}
