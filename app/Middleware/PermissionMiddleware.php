<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

/** Uso en rutas: 'perm:surveys.manage' o 'perm:a,b' (requiere todos). */
final class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        if (!$this->auth->check()) {
            throw new HttpException(401, 'Autenticación requerida.');
        }
        foreach ($params as $permission) {
            if (!$this->auth->can($permission)) {
                throw new HttpException(403, 'No tienes permisos para realizar esta acción.');
            }
        }
        return $next($request);
    }
}
