<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Services\Migrator;

final class MigrateStatusCommand extends Command
{
    public function __construct(private readonly Migrator $migrator)
    {
    }

    public static function description(): string
    {
        return 'Muestra el estado de las migraciones';
    }

    public function handle(array $args, array $options): int
    {
        $executed = $this->migrator->executed();
        foreach ($this->migrator->files() as $file) {
            $this->line((in_array($file, $executed, true) ? '[ejecutada] ' : '[pendiente] ') . $file);
        }
        return 0;
    }
}
