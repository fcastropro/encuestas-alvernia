<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;

final class KeyGenerateCommand extends Command
{
    public static function description(): string
    {
        return 'Genera APP_KEY en el archivo .env si está vacía (--show solo la imprime)';
    }

    public function handle(array $args, array $options): int
    {
        $key = 'base64:' . base64_encode(random_bytes(32));
        if (!empty($options['show'])) {
            $this->line($key);
            return 0;
        }
        $file = base_path('.env');
        if (!is_file($file)) {
            $this->error('No existe el archivo .env. Copie .env.example a .env primero.');
            return 1;
        }
        $content = (string) file_get_contents($file);
        if (preg_match('/^APP_KEY=(.+)$/m', $content, $m) && trim($m[1]) !== '' && empty($options['force'])) {
            $this->warn('APP_KEY ya está definida. Use --force para reemplazarla (invalida contadores de rate limiting).');
            return 0;
        }
        $content = preg_match('/^APP_KEY=.*$/m', $content)
            ? (string) preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $content)
            : rtrim($content) . PHP_EOL . 'APP_KEY=' . $key . PHP_EOL;
        file_put_contents($file, $content);
        $this->info('APP_KEY generada en .env');
        return 0;
    }
}
