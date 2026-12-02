<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use App\Repositories\UserRepository;
use App\Services\AuditService;
use App\Validators\PasswordValidator;

/**
 * Crea un usuario administrativo solicitando la contraseña con entrada oculta.
 * Idempotente: si el usuario ya existe NO modifica su contraseña ni sus datos.
 *
 * Uso: php bin/console user:create --username=admin --name="Administrador" --role=superadmin
 *      Opcional --password-stdin para automatización (lee la contraseña desde la entrada estándar).
 */
final class UserCreateCommand extends Command
{
    public function __construct(private readonly UserRepository $users, private readonly AuditService $audit)
    {
    }

    public static function description(): string
    {
        return 'Crea un administrador (contraseña oculta; no restablece usuarios existentes)';
    }

    public function handle(array $args, array $options): int
    {
        $username = mb_strtolower(trim((string) ($options['username'] ?? $this->ask('Usuario', 'admin'))));
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $this->error('Usuario inválido: use 3 a 50 caracteres (letras minúsculas, números, punto, guion).');
            return 1;
        }
        if ($this->users->exists($username)) {
            $this->warn("El usuario '{$username}' ya existe. No se modifica su contraseña ni sus datos.");
            return 0;
        }

        $name = trim((string) ($options['name'] ?? $this->ask('Nombre para mostrar', 'Administrador del sistema')));
        $roleSlug = (string) ($options['role'] ?? 'superadmin');
        $roleId = $this->users->roleIdBySlug($roleSlug);
        if ($roleId === null) {
            $this->error("Rol no encontrado: {$roleSlug}. Ejecute primero: php bin/console db:seed");
            return 1;
        }

        if (!empty($options['password-stdin'])) {
            $password = rtrim((string) stream_get_contents(STDIN), "\r\n");
            $confirmation = $password;
        } else {
            $password = $this->secret('Contraseña temporal (no se mostrará)');
            $confirmation = $this->secret('Confirme la contraseña');
        }
        if ($password !== $confirmation) {
            $this->error('Las contraseñas no coinciden.');
            return 1;
        }
        $errors = PasswordValidator::validate($password, $username);
        if ($errors !== []) {
            $this->error("La contraseña no cumple la política:\n - " . implode("\n - ", $errors));
            return 1;
        }

        $id = $this->users->create([
            'username' => $username,
            'name' => mb_substr($name, 0, 120),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => $roleId,
            'is_active' => 1,
            'must_change_password' => empty($options['no-force-change']) ? 1 : 0,
        ]);
        unset($password, $confirmation);
        $this->audit->log('user_created', ['id' => null, 'username' => 'cli'], 'user', $id, "Usuario {$username} creado por CLI", ['role' => $roleSlug]);
        $this->info("Usuario '{$username}' creado con rol {$roleSlug}. Deberá cambiar la contraseña en el primer inicio de sesión.");
        return 0;
    }
}
