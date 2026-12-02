<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Middleware\MiddlewareInterface;
use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;
use Throwable;

/**
 * Contenedor de servicios con autowiring y kernel HTTP.
 */
final class Application
{
    private static ?self $instance = null;

    /** @var array<string, mixed> */
    private array $instances = [];
    /** @var array<string, Closure> */
    private array $factories = [];
    private Router $router;

    /** @var array<string, class-string<MiddlewareInterface>> */
    private array $middlewareAliases = [
        'auth' => \App\Middleware\AuthMiddleware::class,
        'guest' => \App\Middleware\GuestMiddleware::class,
        'perm' => \App\Middleware\PermissionMiddleware::class,
        'password.changed' => \App\Middleware\PasswordChangedMiddleware::class,
        'nocache' => \App\Middleware\NoCacheMiddleware::class,
    ];

    public function __construct(private readonly string $basePath, private readonly Config $config)
    {
        self::$instance = $this;
        $this->instances[self::class] = $this;
        $this->instances[Config::class] = $config;
        $this->router = new Router();
        $this->instances[Router::class] = $this->router;
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            throw new RuntimeException('La aplicación no ha sido inicializada.');
        }
        return self::$instance;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function environment(): string
    {
        return (string) $this->config->get('app.env', 'production');
    }

    public function isProduction(): bool
    {
        return $this->environment() === 'production';
    }

    public function singleton(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
        unset($this->instances[$id]);
    }

    public function instance(string $id, mixed $value): void
    {
        $this->instances[$id] = $value;
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id]) || isset($this->factories[$id]) || class_exists($id);
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }
        if (isset($this->factories[$id])) {
            return $this->instances[$id] = ($this->factories[$id])($this);
        }
        return $this->instances[$id] = $this->build($id);
    }

    /** Crea una instancia nueva resolviendo dependencias del constructor por tipo. */
    public function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new RuntimeException("Servicio no encontrado: {$class}");
        }
        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $class();
        }
        $args = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $args[] = $this->get($type->getName());
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                throw new RuntimeException("No se puede resolver {$class}::\${$param->getName()}");
            }
        }
        return $reflection->newInstanceArgs($args);
    }

    public function handle(Request $request): Response
    {
        $this->instances[Request::class] = $request;
        try {
            $response = $this->dispatch($request);
        } catch (Throwable $e) {
            $response = $this->get(ErrorHandler::class)->render($e, $request);
        }
        return $this->applySecurityHeaders($request, $response);
    }

    private function dispatch(Request $request): Response
    {
        if ($this->config->get('app.force_https') && !$request->isSecure()) {
            $host = parse_url((string) $this->config->get('app.url'), PHP_URL_HOST) ?: 'localhost';
            $uri = (string) $request->server('REQUEST_URI', '/');
            return new Response('', 301, ['Location' => 'https://' . $host . $uri]);
        }

        $session = $this->get(Session::class);
        $session->start($request);

        $route = $this->router->match($request);
        $request->setRouteParams($route['params']);

        if (!in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $token = $request->header('X-CSRF-Token') ?? (is_string($request->input('_token')) ? $request->input('_token') : null);
            if (!$this->get(Csrf::class)->validate($token)) {
                throw new HttpException(419, 'La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.');
            }
        }

        [$class, $method] = $route['handler'];
        $core = function (Request $req) use ($class, $method): Response {
            $controller = $this->get($class);
            $result = $controller->{$method}($req);
            return $result instanceof Response ? $result : Response::html((string) $result);
        };

        $pipeline = array_reduce(
            array_reverse($route['middleware']),
            function (Closure $next, string $definition): Closure {
                [$alias, $params] = array_pad(explode(':', $definition, 2), 2, '');
                $class = $this->middlewareAliases[$alias] ?? $alias;
                $middleware = $this->get($class);
                $args = $params === '' ? [] : explode(',', $params);
                return static fn (Request $req): Response => $middleware->handle($req, $next, ...$args);
            },
            $core
        );

        return $pipeline($request);
    }

    private function applySecurityHeaders(Request $request, Response $response): Response
    {
        foreach ((array) $this->config->get('security.headers', []) as $name => $value) {
            if (!$response->hasHeader($name)) {
                $response->header($name, (string) $value);
            }
        }
        if (!$response->hasHeader('Content-Security-Policy')) {
            $response->header('Content-Security-Policy', $this->get(Csp::class)->header());
        }
        if ($this->config->get('app.force_https') || $request->isSecure()) {
            $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if (str_starts_with($request->path(), '/admin') && !$response->hasHeader('Cache-Control')) {
            $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->header('Pragma', 'no-cache');
        }
        $response->header('X-Robots-Tag', str_starts_with($request->path(), '/admin') ? 'noindex, nofollow' : 'noindex');
        return $response;
    }

    public function terminate(): void
    {
        if (isset($this->instances[Session::class])) {
            $this->instances[Session::class]->save();
        }
    }
}
