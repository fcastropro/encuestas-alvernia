<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Services\Migrator;

final class MigrateCommand extends Command
{
    public function __construct(private readonly Migrator $migrator)
    {
    }

    public static function description(): string
    {
        return 'Ejecuta las migraciones pendientes';
    }

    public function handle(array $args, array $options): int
    {
        if (config('app.env') === 'production' && empty($options['force-production'])) {
            $this->error('Migraciones en producción requieren autorización explícita (use --force-production).');
            return 1;
        }
        $ran = $this->migrator->migrate(fn (string $name) => $this->info("Migrada: {$name}"));
        $this->line($ran === [] ? 'No hay migraciones pendientes.' : count($ran) . ' migraciones ejecutadas.');
        return 0;
    }
}
