<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Limitador de ventana fija almacenado en MySQL. Las claves se guardan como HMAC con APP_KEY,
 * por lo que la IP u otros identificadores no quedan en texto plano y los registros expiran.
 */
final class RateLimiter
{
    public function __construct(private readonly Database $db)
    {
    }

    public static function hash(string $value): string
    {
        $key = (string) config('app.key', '');
        if ($key === '') {
            $key = 'alvernia-dev-key';
        }
        return hash_hmac('sha256', $value, $key);
    }

    /** Registra un intento y devuelve true si sigue dentro del límite. */
    public function hit(string $key, int $max, int $windowSeconds): bool
    {
        $hash = self::hash($key);
        $now = gmdate('Y-m-d H:i:s');
        $expires = gmdate('Y-m-d H:i:s', time() + $windowSeconds);
        $this->db->execute(
            'INSERT INTO rate_limits (key_hash, hits, window_started_at, expires_at) VALUES (?, 1, ?, ?)
             ON DUPLICATE KEY UPDATE
                hits = IF(expires_at <= VALUES(window_started_at), 1, hits + 1),
                window_started_at = IF(expires_at <= VALUES(window_started_at), VALUES(window_started_at), window_started_at),
                expires_at = IF(expires_at <= VALUES(window_started_at), VALUES(expires_at), expires_at)',
            [$hash, $now, $expires]
        );
        $hits = (int) $this->db->fetchValue('SELECT hits FROM rate_limits WHERE key_hash = ?', [$hash]);
        return $hits <= $max;
    }

    public function tooManyAttempts(string $key, int $max): bool
    {
        $row = $this->db->fetch('SELECT hits, expires_at FROM rate_limits WHERE key_hash = ?', [self::hash($key)]);
        return $row !== null && $row['expires_at'] > gmdate('Y-m-d H:i:s') && (int) $row['hits'] >= $max;
    }

    public function availableIn(string $key): int
    {
        $expires = $this->db->fetchValue('SELECT expires_at FROM rate_limits WHERE key_hash = ?', [self::hash($key)]);
        return $expires ? max(0, strtotime($expires . ' UTC') - time()) : 0;
    }

    public function clear(string $key): void
    {
        $this->db->execute('DELETE FROM rate_limits WHERE key_hash = ?', [self::hash($key)]);
    }

    public function prune(): int
    {
        return $this->db->execute('DELETE FROM rate_limits WHERE expires_at < ?', [gmdate('Y-m-d H:i:s')]);
    }
}
