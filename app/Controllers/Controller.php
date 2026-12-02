<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Application;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditService;
use App\Services\AuthService;

abstract class Controller
{
    protected function app(): Application
    {
        return Application::getInstance();
    }

    /** @param array<string, mixed> $data */
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return Response::html($this->app()->get(View::class)->render($template, $data), $status);
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect($to);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function session(): Session
    {
        return $this->app()->get(Session::class);
    }

    protected function flash(string $type, string $message): void
    {
        $this->session()->flash($type, $message);
    }

    protected function auth(): AuthService
    {
        return $this->app()->get(AuthService::class);
    }

    /** @return array<string, mixed> */
    protected function user(): array
    {
        $user = $this->auth()->user();
        if ($user === null) {
            throw new HttpException(401, 'Autenticación requerida.');
        }
        return $user;
    }

    protected function audit(string $action, ?string $entityType = null, int|string|null $entityId = null, ?string $description = null, array $metadata = [], ?Request $request = null): void
    {
        $this->app()->get(AuditService::class)->log($action, $this->auth()->user(), $entityType, $entityId, $description, $metadata, $request ?? $this->app()->get(Request::class));
    }

    protected function routeId(Request $request, string $key = 'id'): int
    {
        $value = $request->route($key);
        if ($value === null || !ctype_digit($value)) {
            throw new HttpException(404, 'Recurso no encontrado.');
        }
        return (int) $value;
    }

    protected function notFound(string $message = 'Recurso no encontrado.'): never
    {
        throw new HttpException(404, $message);
    }

    protected function authorize(string $permission): void
    {
        if (!$this->auth()->can($permission)) {
            throw new HttpException(403, 'No tienes permisos para realizar esta acción.');
        }
    }
}
