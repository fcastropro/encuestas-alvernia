<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Validators\PasswordValidator;

final class AuthService
{
    private const SESSION_USER = 'auth_user_id';
    private const SESSION_LOGIN_AT = 'auth_login_at';
    private const SESSION_LAST_ACTIVITY = 'auth_last_activity';

    private ?array $user = null;
    private bool $resolved = false;
    /** @var array<int, string>|null */
    private ?array $permissions = null;

    public function __construct(
        private readonly Database $db,
        private readonly Session $session,
        private readonly Csrf $csrf,
        private readonly UserRepository $users,
        private readonly AuditService $audit,
    ) {
    }

    /** @return array{ok: bool, error?: string, user?: array<string, mixed>} */
    public function attempt(string $username, string $password, Request $request): array
    {
        $username = mb_strtolower(trim($username));
        $userHash = RateLimiter::hash('login-user|' . $username);
        $ipHash = RateLimiter::hash('login-ip|' . $request->ip());
        $limits = (array) config('security.rate_limits');
        $window = gmdate('Y-m-d H:i:s', time() - (int) $limits['login_user']['window']);

        $userFailures = (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM login_attempts WHERE username_hash = ? AND successful = 0 AND attempted_at > ?',
            [$userHash, $window]
        );
        $ipFailures = (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND successful = 0 AND attempted_at > ?',
            [$ipHash, $window]
        );
        if ($userFailures >= (int) $limits['login_user']['max'] || $ipFailures >= (int) $limits['login_ip']['max']) {
            $this->audit->log('login_blocked', null, 'user', null, 'Inicio de sesión bloqueado temporalmente por exceso de intentos', [], $request);
            $minutes = (int) ceil((int) $limits['login_user']['window'] / 60);
            return ['ok' => false, 'error' => "Demasiados intentos fallidos. Inténtalo nuevamente en {$minutes} minutos."];
        }

        $user = $username !== '' && mb_strlen($username) <= 50 ? $this->users->findActiveByUsername($username) : null;
        // Verificación ficticia cuando el usuario no existe para igualar tiempos de respuesta.
        $hash = $user['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid || !(int) $user['is_active']) {
            $this->db->insert('login_attempts', ['username_hash' => $userHash, 'ip_hash' => $ipHash, 'successful' => 0]);
            $this->audit->log(
                'login_failed',
                $user ? ['id' => $user['id'], 'username' => $user['username']] : null,
                'user',
                $user['id'] ?? null,
                $user ? ($valid ? 'Intento de acceso con cuenta inactiva' : 'Contraseña incorrecta') : 'Usuario inexistente',
                [],
                $request
            );
            return ['ok' => false, 'error' => 'Usuario o contraseña incorrectos.'];
        }

        $this->db->insert('login_attempts', ['username_hash' => $userHash, 'ip_hash' => $ipHash, 'successful' => 1]);

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->update((int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        $this->users->update((int) $user['id'], ['last_login_at' => gmdate('Y-m-d H:i:s')]);

        $this->session->regenerate();
        $this->csrf->rotate();
        $this->session->put(self::SESSION_USER, (int) $user['id']);
        $this->session->put(self::SESSION_LOGIN_AT, time());
        $this->session->put(self::SESSION_LAST_ACTIVITY, time());
        $this->user = $user;
        $this->resolved = true;
        $this->permissions = null;

        $this->audit->log('login', $user, 'user', $user['id'], 'Inicio de sesión', [], $request);
        return ['ok' => true, 'user' => $user];
    }

    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->user;
        }
        $this->resolved = true;
        $id = $this->session->get(self::SESSION_USER);
        if (!is_int($id)) {
            return null;
        }
        $now = time();
        $idle = (int) config('session.lifetime', 120) * 60;
        $absolute = (int) config('session.absolute_lifetime', 480) * 60;
        $last = (int) $this->session->get(self::SESSION_LAST_ACTIVITY, 0);
        $loginAt = (int) $this->session->get(self::SESSION_LOGIN_AT, 0);
        if ($now - $last > $idle || $now - $loginAt > $absolute) {
            $this->clearSession();
            $this->session->flash('warning', 'Tu sesión expiró por inactividad. Inicia sesión nuevamente.');
            return null;
        }
        $user = $this->users->find($id);
        if ($user === null || !(int) $user['is_active']) {
            $this->clearSession();
            return null;
        }
        $this->session->put(self::SESSION_LAST_ACTIVITY, $now);
        return $this->user = $user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        $user = $this->user();
        return $user ? (int) $user['id'] : null;
    }

    public function isSuperAdmin(): bool
    {
        $user = $this->user();
        return $user !== null && (int) $user['is_super'] === 1;
    }

    public function can(string $permission): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }
        if ((int) $user['is_super'] === 1) {
            return true;
        }
        $this->permissions ??= $this->users->permissionsForRole((int) $user['role_id']);
        return in_array($permission, $this->permissions, true);
    }

    public function logout(?Request $request = null): void
    {
        $user = $this->user();
        if ($user) {
            $this->audit->log('logout', $user, 'user', $user['id'], 'Cierre de sesión', [], $request);
        }
        $this->clearSession();
    }

    private function clearSession(): void
    {
        $this->session->forget(self::SESSION_USER);
        $this->session->forget(self::SESSION_LOGIN_AT);
        $this->session->forget(self::SESSION_LAST_ACTIVITY);
        $this->session->regenerate();
        $this->csrf->rotate();
        $this->user = null;
        $this->permissions = null;
    }

    /** @return array<int, string> errores */
    public function changePassword(array $user, string $current, string $new, string $confirmation, ?Request $request = null): array
    {
        $fresh = $this->users->find((int) $user['id']);
        if ($fresh === null || !password_verify($current, $fresh['password_hash'])) {
            return ['La contraseña actual no es correcta.'];
        }
        if ($new !== $confirmation) {
            return ['La confirmación no coincide con la nueva contraseña.'];
        }
        if (password_verify($new, $fresh['password_hash'])) {
            return ['La nueva contraseña debe ser distinta de la actual.'];
        }
        $errors = PasswordValidator::validate($new, $fresh['username']);
        if ($errors !== []) {
            return $errors;
        }
        $this->users->update((int) $fresh['id'], [
            'password_hash' => password_hash($new, PASSWORD_DEFAULT),
            'must_change_password' => 0,
            'password_changed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->session->regenerate();
        $this->resolved = false;
        $this->audit->log('password_changed', $fresh, 'user', $fresh['id'], 'Cambio de contraseña', [], $request);
        return [];
    }
}
