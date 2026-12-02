<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use Tests\DatabaseTestCase;

final class DatabaseConnectionTest extends DatabaseTestCase
{
    public function test_connects_to_test_database(): void
    {
        $db = $this->app()->get(Database::class);
        $name = $db->databaseName();
        self::assertStringEndsWith('_test', $name);
        self::assertSame('alvernia_encuestas_test', $name);

        $value = $db->fetchValue('SELECT DATABASE()');
        self::assertSame($name, $value);

        $one = $db->fetchValue('SELECT 1');
        self::assertSame(1, (int) $one);
    }

    public function test_migrations_table_exists(): void
    {
        $db = $this->app()->get(Database::class);
        $count = (int) $db->fetchValue(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'migrations'"
        );
        self::assertSame(1, $count);
    }
}
