<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * Sincroniza roles y permisos desde config/permissions.php (idempotente).
 * Solo asigna permisos por defecto a un rol cuando se crea; no revierte cambios hechos desde la administración.
 */
final class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = (array) config('permissions');

        foreach ($catalog['permissions'] as $slug => $perm) {
            $this->db->execute(
                'INSERT INTO permissions (slug, name, module, is_sensitive) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), module = VALUES(module), is_sensitive = VALUES(is_sensitive)',
                [$slug, $perm['name'], $perm['module'], !empty($perm['sensitive']) ? 1 : 0]
            );
        }

        foreach ($catalog['roles'] as $slug => $role) {
            $existing = $this->db->fetchValue('SELECT id FROM roles WHERE slug = ?', [$slug]);
            if ($existing) {
                $roleId = (int) $existing;
                $created = false;
            } else {
                $roleId = $this->db->insert('roles', [
                    'slug' => $slug,
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'is_system' => 1,
                    'is_super' => !empty($role['all']) ? 1 : 0,
                ]);
                $created = true;
                $this->log("Rol creado: {$role['name']}");
            }

            $slugs = !empty($role['all']) ? array_keys($catalog['permissions']) : ($role['permissions'] ?? []);
            // El SuperAdministrador siempre recibe todos los permisos; los demás roles solo al crearse.
            if (!empty($role['all']) || $created) {
                foreach ($slugs as $permSlug) {
                    $this->db->execute(
                        'INSERT IGNORE INTO role_permissions (role_id, permission_id)
                         SELECT ?, id FROM permissions WHERE slug = ?',
                        [$roleId, $permSlug]
                    );
                }
            }
        }
        $this->log('Roles y permisos sincronizados.');
    }
}
