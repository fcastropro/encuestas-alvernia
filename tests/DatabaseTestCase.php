<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use App\Services\Migrator;
use Database\Seeders\BarSurveySeeder;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesPermissionsSeeder;
use Database\Seeders\SystemSettingsSeeder;

/**
 * Feature tests contra MySQL *_test: migra/seed una vez y usa transacciones con rollback por prueba.
 */
abstract class DatabaseTestCase extends TestCase
{
    private static bool $prepared = false;
    private bool $inTransaction = false;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        if (self::$prepared) {
            return;
        }

        $app = self::bootApplication();
        $config = (array) $app->config()->get('database');
        $dbName = (string) ($config['database'] ?? '');
        if (!str_ends_with($dbName, '_test')) {
            self::fail("BD de prueba inválida: {$dbName}");
        }

        self::ensureDatabaseExists($app->get(Database::class), $config);

        /** @var Migrator $migrator */
        $migrator = $app->get(Migrator::class);
        $migrator->migrate();

        foreach ([
            RolesPermissionsSeeder::class,
            SystemSettingsSeeder::class,
            CatalogSeeder::class,
            BarSurveySeeder::class,
        ] as $class) {
            /** @var \Database\Seeders\Seeder $seeder */
            $seeder = $app->build($class);
            $seeder->run();
        }

        self::$prepared = true;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->app()->get(Database::class)->beginTransaction();
        $this->inTransaction = true;
    }

    protected function tearDown(): void
    {
        if ($this->inTransaction) {
            $this->app()->get(Database::class)->rollBack();
            $this->inTransaction = false;
        }
        parent::tearDown();
    }

    /** @param array<string, mixed> $config */
    private static function ensureDatabaseExists(Database $db, array $config): void
    {
        $name = (string) $config['database'];
        Database::assertIdentifier($name);

        $server = Database::connectServer($config);
        $stmt = $server->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([$name]);
        if (!$stmt->fetchColumn()) {
            $server->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        // Asegura conexión al schema de prueba.
        $ref = new \ReflectionObject($db);
        if ($ref->hasProperty('pdo')) {
            $p = $ref->getProperty('pdo');
            $p->setAccessible(true);
            $p->setValue($db, null);
        }
        $db->pdo()->query('SELECT 1');
    }
}
