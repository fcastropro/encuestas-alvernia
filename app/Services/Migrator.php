<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use RuntimeException;

/**
 * Ejecuta migraciones SQL versionadas (database/migrations/NNNN_nombre.sql) una sola vez cada una.
 * Nota: en MySQL las sentencias DDL hacen commit implícito, por lo que una migración no es atómica.
 */
final class Migrator
{
    public function __construct(private readonly Database $db, private readonly string $directory)
    {
    }

    public function ensureTable(): void
    {
        $this->db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                migration VARCHAR(190) NOT NULL,
                batch INT UNSIGNED NOT NULL,
                executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_migrations_migration (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** @return array<int, string> */
    public function files(): array
    {
        $files = glob($this->directory . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        return array_map(static fn ($f) => basename($f, '.sql'), $files);
    }

    /** @return array<int, string> */
    public function executed(): array
    {
        $this->ensureTable();
        return $this->db->fetchColumn('SELECT migration FROM migrations ORDER BY migration');
    }

    /** @return array<int, string> */
    public function pending(): array
    {
        return array_values(array_diff($this->files(), $this->executed()));
    }

    /**
     * @param callable(string):void|null $output
     * @return array<int, string> migraciones ejecutadas
     */
    public function migrate(?callable $output = null): array
    {
        $pending = $this->pending();
        if ($pending === []) {
            return [];
        }
        $batch = (int) $this->db->fetchValue('SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations');
        foreach ($pending as $name) {
            $sql = (string) file_get_contents($this->directory . '/' . $name . '.sql');
            foreach (self::splitStatements($sql) as $statement) {
                try {
                    $this->db->pdo()->exec($statement);
                } catch (\PDOException $e) {
                    throw new RuntimeException("Error en la migración {$name}: " . $e->getMessage(), 0, $e);
                }
            }
            $this->db->query('INSERT INTO migrations (migration, batch) VALUES (?, ?)', [$name, $batch]);
            if ($output) {
                $output($name);
            }
        }
        return $pending;
    }

    /** @return array<int, string> */
    public static function splitStatements(string $sql): array
    {
        $lines = array_filter(
            preg_split('/\R/', $sql) ?: [],
            static fn ($line) => !str_starts_with(ltrim($line), '--')
        );
        $statements = array_map('trim', explode(';', implode("\n", $lines)));
        return array_values(array_filter($statements, static fn ($s) => $s !== ''));
    }
}
