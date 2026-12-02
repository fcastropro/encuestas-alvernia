<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Logger de archivo diario. Redacta claves sensibles antes de escribir.
 */
final class Logger
{
    private const LEVELS = ['debug' => 100, 'info' => 200, 'notice' => 250, 'warning' => 300, 'error' => 400, 'critical' => 500];
    private const SENSITIVE = ['password', 'pass', 'secret', 'token', '_token', 'csrf', 'authorization', 'cookie', 'session', 'key', 'idempotency_key', 'form_token'];

    public function __construct(private readonly string $directory, private readonly string $minLevel = 'debug')
    {
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        if ((self::LEVELS[$level] ?? 0) < (self::LEVELS[$this->minLevel] ?? 100)) {
            return;
        }
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s %s\n",
            gmdate('Y-m-d\TH:i:s\Z'),
            strtoupper($level),
            str_replace(["\r", "\n"], ' ', $message),
            $context === [] ? '' : json_encode(self::redact($context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR)
        );
        @file_put_contents($this->directory . '/app-' . gmdate('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    /** @param array<mixed> $context */
    public static function redact(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_string($key)) {
                $lower = strtolower($key);
                foreach (self::SENSITIVE as $needle) {
                    if ($lower === $needle || str_contains($lower, 'password') || str_contains($lower, 'token') || str_contains($lower, 'secret')) {
                        $context[$key] = '[REDACTADO]';
                        continue 2;
                    }
                }
            }
            if (is_array($value)) {
                $context[$key] = self::redact($value);
            }
        }
        return $context;
    }
}
