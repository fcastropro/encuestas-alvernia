<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

/** Obliga a cambiar la contraseña temporal antes de usar cualquier módulo administrativo. */
final class PasswordChangedMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly AuthService $auth, private readonly Session $session)
    {
    }

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        $user = $this->auth->user();
        if ($user !== null && (int) $user['must_change_password'] === 1) {
            if ($request->wantsJson()) {
                throw new HttpException(403, 'Debe cambiar su contraseña antes de continuar.');
            }
            $this->session->flash('warning', 'Por seguridad, debes cambiar tu contraseña temporal antes de continuar.');
            return Response::redirect('/admin/cambiar-contrasena');
        }
        return $next($request);
    }
}
