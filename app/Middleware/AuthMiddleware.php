<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly AuthService $auth, private readonly Session $session)
    {
    }

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        if (!$this->auth->check()) {
            if ($request->wantsJson()) {
                throw new HttpException(401, 'Autenticación requerida.');
            }
            if ($request->isMethod('GET')) {
                $this->session->put('_intended', $request->path());
            }
            return Response::redirect('/admin/login');
        }
        return $next($request);
    }
}
