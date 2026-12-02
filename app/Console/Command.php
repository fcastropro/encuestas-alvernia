<?php

declare(strict_types=1);

namespace App\Console;

abstract class Command
{
    abstract public static function description(): string;

    /**
     * @param array<int, string> $args
     * @param array<string, string|bool> $options
     */
    abstract public function handle(array $args, array $options): int;

    protected function line(string $message = ''): void
    {
        echo $message . PHP_EOL;
    }

    protected function info(string $message): void
    {
        echo "\033[32m" . $message . "\033[0m" . PHP_EOL;
    }

    protected function warn(string $message): void
    {
        echo "\033[33m" . $message . "\033[0m" . PHP_EOL;
    }

    protected function error(string $message): void
    {
        fwrite(STDERR, "\033[31m" . $message . "\033[0m" . PHP_EOL);
    }

    protected function ask(string $question, string $default = ''): string
    {
        echo $question . ($default !== '' ? " [{$default}]" : '') . ': ';
        $answer = trim((string) fgets(STDIN));
        return $answer === '' ? $default : $answer;
    }

    /** Lee un secreto sin eco en la terminal (Windows mediante PowerShell, Unix mediante stty). */
    protected function secret(string $question): string
    {
        echo $question . ': ';
        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = 'powershell -NoProfile -Command "$s = Read-Host -AsSecureString; '
                . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); '
                . '[Runtime.InteropServices.Marshal]::PtrToStringAuto($b)"';
            $value = rtrim((string) shell_exec($cmd), "\r\n");
            echo PHP_EOL;
            return $value;
        }
        $hasStty = trim((string) shell_exec('command -v stty 2>/dev/null')) !== '';
        if ($hasStty) {
            shell_exec('stty -echo');
        }
        $value = rtrim((string) fgets(STDIN), "\r\n");
        if ($hasStty) {
            shell_exec('stty echo');
        }
        echo PHP_EOL;
        return $value;
    }

    protected function confirm(string $question): bool
    {
        return in_array(strtolower($this->ask($question . ' (s/N)', 'n')), ['s', 'si', 'sí', 'y', 'yes'], true);
    }
}
