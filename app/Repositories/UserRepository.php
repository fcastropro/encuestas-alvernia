<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function findActiveByUsername(string $username): ?array
    {
        return $this->db->fetch(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.is_super
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.username = ? AND u.deleted_at IS NULL',
            [$username]
        );
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.is_super
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.deleted_at IS NULL',
            [$id]
        );
    }

    public function exists(string $username): bool
    {
        return (bool) $this->db->fetchValue('SELECT 1 FROM users WHERE username = ?', [$username]);
    }

    /** @return array<int, string> */
    public function permissionsForRole(int $roleId): array
    {
        return $this->db->fetchColumn(
            'SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?',
            [$roleId]
        );
    }

    public function roleIdBySlug(string $slug): ?int
    {
        $id = $this->db->fetchValue('SELECT id FROM roles WHERE slug = ?', [$slug]);
        return $id ? (int) $id : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll(
            'SELECT u.id, u.username, u.name, u.email, u.is_active, u.must_change_password, u.last_login_at, u.created_at,
                    r.name AS role_name, r.slug AS role_slug, r.is_super
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.deleted_at IS NULL ORDER BY u.username'
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function roles(): array
    {
        return $this->db->fetchAll('SELECT * FROM roles ORDER BY is_super DESC, name');
    }

    public function create(array $data): int
    {
        return $this->db->insert('users', $data);
    }

    public function update(int $id, array $data): void
    {
        $this->db->update('users', $data, ['id' => $id]);
    }

    public function countActiveSuperAdmins(): int
    {
        return (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.is_super = 1 AND u.is_active = 1 AND u.deleted_at IS NULL'
        );
    }
}
