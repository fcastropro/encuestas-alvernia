<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Application;
use Database\Seeders\Seeder;

final class SeedCommand extends Command
{
    /** Seeders base idempotentes, en orden. */
    public const DEFAULT = [
        \Database\Seeders\RolesPermissionsSeeder::class,
        \Database\Seeders\SystemSettingsSeeder::class,
        \Database\Seeders\CatalogSeeder::class,
        \Database\Seeders\BarSurveySeeder::class,
    ];

    public function __construct(private readonly Application $app)
    {
    }

    public static function description(): string
    {
        return 'Ejecuta los seeders idempotentes (--class=Nombre para uno específico)';
    }

    public function handle(array $args, array $options): int
    {
        $classes = self::DEFAULT;
        if (!empty($options['class']) && is_string($options['class'])) {
            $class = 'Database\\Seeders\\' . preg_replace('/[^A-Za-z0-9]/', '', $options['class']);
            if (!str_ends_with($class, 'Seeder')) {
                $class .= 'Seeder';
            }
            if (!class_exists($class)) {
                $this->error("Seeder no encontrado: {$class}");
                return 1;
            }
            $classes = [$class];
        }
        foreach ($classes as $class) {
            /** @var Seeder $seeder */
            $seeder = $this->app->build($class);
            $seeder->setOutput(fn (string $m) => $this->info('  ' . $m));
            $this->line('Ejecutando ' . (new \ReflectionClass($class))->getShortName());
            $seeder->run();
        }
        return 0;
    }
}
