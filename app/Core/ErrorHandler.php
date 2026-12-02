<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use Throwable;

final class ErrorHandler
{
    private const TITLES = [
        400 => 'Solicitud no válida',
        403 => 'Acceso denegado',
        404 => 'Página no encontrada',
        405 => 'Método no permitido',
        419 => 'Sesión expirada',
        422 => 'Datos no válidos',
        429 => 'Demasiadas solicitudes',
        500 => 'Error interno',
        503 => 'Servicio no disponible',
    ];

    public function __construct(
        private readonly Config $config,
        private readonly Logger $logger,
        private readonly View $view,
        private readonly Session $session,
    ) {
    }

    public function render(Throwable $e, Request $request): Response
    {
        if ($e instanceof ValidationException) {
            if ($request->wantsJson()) {
                return Response::json(['ok' => false, 'message' => $e->getMessage(), 'errors' => $e->errors()], 422);
            }
            $this->session->flash('_errors', $e->errors());
            $this->session->flash('_old_input', $this->safeOldInput($request->post()));
            $this->session->flash('error', $e->getMessage());
            return Response::redirect($this->backUrl($request));
        }

        $status = $e instanceof HttpException ? $e->status() : 500;
        $message = $e instanceof HttpException ? $e->getMessage() : 'Ocurrió un error inesperado. El incidente fue registrado.';

        if ($status >= 500) {
            $this->logger->error($e->getMessage(), [
                'exception' => $e::class,
                'file' => $e->getFile() . ':' . $e->getLine(),
                'path' => $request->path(),
                'method' => $request->method(),
            ]);
        }

        $debug = (bool) $this->config->get('app.debug') && !$e instanceof HttpException;

        if ($request->wantsJson()) {
            $payload = ['ok' => false, 'message' => $message];
            if ($debug) {
                $payload['debug'] = ['exception' => $e::class, 'error' => $e->getMessage(), 'file' => $e->getFile() . ':' . $e->getLine()];
            }
            $response = Response::json($payload, $status);
        } else {
            try {
                $html = $this->view->render('errors/error', [
                    'status' => $status,
                    'title' => self::TITLES[$status] ?? 'Error',
                    'message' => $message,
                    'debug' => $debug ? $e : null,
                ]);
            } catch (Throwable) {
                $html = '<!doctype html><meta charset="utf-8"><title>Error</title><h1>' . e(self::TITLES[$status] ?? 'Error') . '</h1><p>' . e($message) . '</p>';
            }
            $response = Response::html($html, $status);
        }

        if ($e instanceof HttpException) {
            foreach ($e->headers() as $name => $value) {
                $response->header($name, $value);
            }
        }
        return $response;
    }

    private function backUrl(Request $request): string
    {
        $referer = (string) $request->header('Referer');
        if ($referer !== '') {
            $host = parse_url($referer, PHP_URL_HOST);
            $requestHost = (string) $request->server('HTTP_HOST', '');
            $requestHost = explode(':', $requestHost)[0];
            if ($host === $requestHost) {
                $path = (string) parse_url($referer, PHP_URL_PATH);
                $query = parse_url($referer, PHP_URL_QUERY);
                return $path . ($query ? '?' . $query : '');
            }
        }
        return $request->path();
    }

    /** @param array<string, mixed> $input */
    private function safeOldInput(array $input): array
    {
        foreach (array_keys($input) as $key) {
            if (str_contains((string) $key, 'password') || $key === '_token') {
                unset($input[$key]);
            }
        }
        return $input;
    }

    /** Registra manejadores globales para errores PHP no capturados (fuera del kernel). */
    public static function registerGlobal(bool $debug, Logger $logger): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        set_exception_handler(static function (Throwable $e) use ($logger, $debug): void {
            $logger->critical($e->getMessage(), ['exception' => $e::class, 'file' => $e->getFile() . ':' . $e->getLine()]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
                exit(1);
            }
            http_response_code(500);
            echo $debug ? '<pre>' . e((string) $e) . '</pre>' : 'Error interno del servidor.';
        });
    }
}
