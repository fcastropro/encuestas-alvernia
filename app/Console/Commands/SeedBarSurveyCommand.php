<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Application;
use Database\Seeders\BarSurveySeeder;

final class SeedBarSurveyCommand extends Command
{
    public function __construct(private readonly Application $app)
    {
    }

    public static function description(): string
    {
        return 'Inicializa la encuesta de satisfacción del bar (idempotente)';
    }

    public function handle(array $args, array $options): int
    {
        $seeder = $this->app->build(BarSurveySeeder::class);
        $seeder->setOutput(fn (string $m) => $this->info($m));
        $seeder->run();
        return 0;
    }
}
