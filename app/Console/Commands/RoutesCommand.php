<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Router;

final class RoutesCommand extends Command
{
    public function __construct(private readonly Router $router)
    {
    }

    public static function description(): string
    {
        return 'Lista las rutas registradas y sus middleware';
    }

    public function handle(array $args, array $options): int
    {
        foreach ($this->router->routes() as $route) {
            $this->line(str_pad($route['method'], 7) . str_pad($route['pattern'], 48) . implode(', ', $route['middleware']));
        }
        return 0;
    }
}
