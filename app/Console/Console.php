<?php

declare(strict_types=1);

namespace App\Console;

use App\Core\Application;

/**
 * Ejecutor de comandos CLI: php bin/console <comando> [--opcion=valor]
 */
final class Console
{
    /** @var array<string, class-string<Command>> */
    private array $commands = [
        'db:check' => Commands\DbCheckCommand::class,
        'db:create' => Commands\DbCreateCommand::class,
        'migrate' => Commands\MigrateCommand::class,
        'migrate:status' => Commands\MigrateStatusCommand::class,
        'db:seed' => Commands\SeedCommand::class,
        'survey:seed-bar' => Commands\SeedBarSurveyCommand::class,
        'user:create' => Commands\UserCreateCommand::class,
        'key:generate' => Commands\KeyGenerateCommand::class,
        'maintenance:prune' => Commands\PruneCommand::class,
        'install' => Commands\InstallCommand::class,
        'dev:demo-responses' => Commands\DemoResponsesCommand::class,
        'routes' => Commands\RoutesCommand::class,
    ];

    public function __construct(private readonly Application $app)
    {
    }

    /** @param array<int, string> $argv */
    public function run(array $argv): int
    {
        $name = $argv[1] ?? 'list';
        if ($name === 'list' || $name === '--help' || $name === '-h') {
            $this->list();
            return 0;
        }
        if (!isset($this->commands[$name])) {
            fwrite(STDERR, "Comando desconocido: {$name}" . PHP_EOL);
            $this->list();
            return 1;
        }
        [$args, $options] = self::parse(array_slice($argv, 2));
        /** @var Command $command */
        $command = $this->app->build($this->commands[$name]);
        try {
            return $command->handle($args, $options);
        } catch (\Throwable $e) {
            fwrite(STDERR, '[ERROR] ' . $e->getMessage() . PHP_EOL);
            return 1;
        }
    }

    private function list(): void
    {
        echo 'Alvernia Encuestas - comandos disponibles:' . PHP_EOL;
        foreach ($this->commands as $name => $class) {
            echo '  ' . str_pad($name, 20) . $class::description() . PHP_EOL;
        }
    }

    /**
     * @param array<int, string> $tokens
     * @return array{0: array<int, string>, 1: array<string, string|bool>}
     */
    public static function parse(array $tokens): array
    {
        $args = [];
        $options = [];
        foreach ($tokens as $token) {
            if (str_starts_with($token, '--')) {
                $parts = explode('=', substr($token, 2), 2);
                $options[$parts[0]] = $parts[1] ?? true;
            } else {
                $args[] = $token;
            }
        }
        return [$args, $options];
    }
}
