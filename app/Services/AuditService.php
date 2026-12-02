<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use Throwable;

final class AuditService
{
    public function __construct(private readonly Database $db, private readonly Logger $logger)
    {
    }

    /**
     * @param array<string, mixed> $metadata Información técnica mínima; se redactan claves sensibles.
     */
    public function log(
        string $action,
        ?array $user = null,
        ?string $entityType = null,
        int|string|null $entityId = null,
        ?string $description = null,
        array $metadata = [],
        ?Request $request = null,
    ): void {
        try {
            $this->db->insert('audit_logs', [
                'user_id' => $user['id'] ?? null,
                'username' => isset($user['username']) ? mb_substr((string) $user['username'], 0, 50) : null,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId !== null ? (string) $entityId : null,
                'description' => $description !== null ? mb_substr($description, 0, 255) : null,
                'metadata' => $metadata === [] ? null : json_encode(Logger::redact($metadata), JSON_UNESCAPED_UNICODE),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);
        } catch (Throwable $e) {
            $this->logger->error('No se pudo registrar auditoría', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }
}
