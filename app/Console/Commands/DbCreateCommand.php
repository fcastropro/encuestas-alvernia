<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Database;

/**
 * Crea la base de datos configurada si no existe. Nunca elimina ni modifica una base existente:
 * si ya existe y contiene tablas ajenas al proyecto, se detiene.
 */
final class DbCreateCommand extends Command
{
    public static function description(): string
    {
        return 'Crea la base de datos configurada (utf8mb4) si no existe, sin tocar bases ajenas';
    }

    public function handle(array $args, array $options): int
    {
        $config = (array) config('database');
        $name = (string) $config['database'];
        Database::assertIdentifier($name);
        if (config('app.env') === 'production' && empty($options['force-production'])) {
            $this->error('En producción la base se crea mediante el procedimiento de despliegue autorizado (use --force-production).');
            return 1;
        }

        $pdo = Database::connectServer($config);
        $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([$name]);
        if ($stmt->fetchColumn()) {
            $stmt = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
            $stmt->execute([$name]);
            $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);
            if ($tables !== [] && !in_array('migrations', $tables, true)) {
                $this->error("La base '{$name}' ya existe y contiene tablas que no pertenecen a este proyecto. Operación cancelada.");
                return 1;
            }
            $this->info("La base '{$name}' ya existe y pertenece al proyecto (o está vacía). No se modifica.");
            return 0;
        }
        $pdo->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->info("Base de datos '{$name}' creada (utf8mb4_unicode_ci).");
        return 0;
    }
}
