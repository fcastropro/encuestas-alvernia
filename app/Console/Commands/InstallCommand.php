<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Application;

/** Instalación DEV: crea la base (si no existe), migra y ejecuta los seeders idempotentes. */
final class InstallCommand extends Command
{
    public function __construct(private readonly Application $app)
    {
    }

    public static function description(): string
    {
        return 'db:create + migrate + db:seed (idempotente)';
    }

    public function handle(array $args, array $options): int
    {
        foreach ([DbCreateCommand::class, MigrateCommand::class, SeedCommand::class] as $class) {
            $code = $this->app->build($class)->handle([], $options);
            if ($code !== 0) {
                return $code;
            }
        }
        $this->info('Instalación completada. Cree el administrador con: php bin/console user:create');
        return 0;
    }
}
