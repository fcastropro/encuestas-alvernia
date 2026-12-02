<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Database;

final class DbCheckCommand extends Command
{
    public static function description(): string
    {
        return 'Verifica la conexión MySQL, versión y existencia de la base configurada';
    }

    public function handle(array $args, array $options): int
    {
        $config = (array) config('database');
        $this->line("Servidor: {$config['host']}:{$config['port']}  Usuario: {$config['username']}  Base: {$config['database']}");
        $pdo = Database::connectServer($config);
        $this->info('Conexión correcta. MySQL ' . $pdo->query('SELECT VERSION()')->fetchColumn());
        $ssl = $pdo->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch();
        $this->line('TLS: ' . (!empty($ssl['Value']) ? 'activo (' . $ssl['Value'] . ')' : 'no utilizado'));
        $stmt = $pdo->prepare('SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([$config['database']]);
        $schema = $stmt->fetch();
        if (!$schema) {
            $this->warn('La base de datos no existe. Ejecuta: php bin/console db:create');
            return 0;
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
        $stmt->execute([$config['database']]);
        $this->info("La base existe ({$schema['DEFAULT_CHARACTER_SET_NAME']} / {$schema['DEFAULT_COLLATION_NAME']}), tablas: " . $stmt->fetchColumn());
        return 0;
    }
}
