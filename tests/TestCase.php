<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Application;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use ReflectionObject;

abstract class TestCase extends PHPUnitTestCase
{
    /** Contraseña solo para pruebas; nunca reutilizar credenciales reales. */
    public const TEST_ADMIN_PASSWORD = 'Test!Passw0rd#99';
    public const TEST_ADMIN_USERNAME = 'phpunit_admin';

    private static ?Application $app = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app(); // config()/helpers requieren Application inicializada
        $this->resetSessionAndAuth();
    }

    protected static function bootApplication(): Application
    {
        if (self::$app === null) {
            self::$app = require dirname(__DIR__) . '/bootstrap/app.php';
        }
        return self::$app;
    }

    protected function app(): Application
    {
        return self::bootApplication();
    }

    protected function get(string $uri, array $query = [], array $server = []): Response
    {
        if ($query !== []) {
            $uri .= (str_contains($uri, '?') ? '&' : '?') . http_build_query($query);
        }
        return $this->call('GET', $uri, [], $server);
    }

    protected function post(string $uri, array $data = [], array $server = []): Response
    {
        return $this->call('POST', $uri, $data, $server);
    }

    protected function put(string $uri, array $data = [], array $server = []): Response
    {
        $data['_method'] = 'PUT';
        return $this->call('POST', $uri, $data, $server);
    }

    protected function delete(string $uri, array $data = [], array $server = []): Response
    {
        $data['_method'] = 'DELETE';
        return $this->call('POST', $uri, $data, $server);
    }

    /** @param array<string, mixed> $data */
    protected function call(string $method, string $uri, array $data = [], array $server = []): Response
    {
        $request = Request::create($method, $uri, $data, $server);
        $response = $this->app()->handle($request);
        $this->app()->terminate();
        return $response;
    }

    protected function csrfToken(): string
    {
        // Asegura sesión iniciada y token disponible.
        $this->app()->get(Session::class)->start(Request::create('GET', '/'));
        return $this->app()->get(Csrf::class)->token();
    }

    /**
     * Crea o actualiza un usuario de prueba con contraseña conocida (solo tests).
     * @return array<string, mixed>
     */
    protected function ensureTestAdmin(
        string $username = self::TEST_ADMIN_USERNAME,
        string $password = self::TEST_ADMIN_PASSWORD,
        bool $mustChangePassword = false,
        string $role = 'superadmin',
    ): array {
        $users = $this->app()->get(UserRepository::class);
        $roleId = $users->roleIdBySlug($role);
        self::assertNotNull($roleId, "Rol '{$role}' no encontrado; ejecute los seeders en la BD de prueba.");

        $existing = $users->findActiveByUsername($username);
        if ($existing !== null) {
            $users->update((int) $existing['id'], [
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'must_change_password' => $mustChangePassword ? 1 : 0,
                'is_active' => 1,
            ]);
            $fresh = $users->find((int) $existing['id']);
            self::assertNotNull($fresh);
            return $fresh;
        }

        $id = $users->create([
            'username' => $username,
            'name' => 'PHPUnit Admin',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => $roleId,
            'is_active' => 1,
            'must_change_password' => $mustChangePassword ? 1 : 0,
        ]);
        $fresh = $users->find($id);
        self::assertNotNull($fresh);
        return $fresh;
    }

    /** Autentica al admin de prueba colocando la sesión (sin depender del rate limit de login). */
    protected function loginAsAdmin(
        string $username = self::TEST_ADMIN_USERNAME,
        string $password = self::TEST_ADMIN_PASSWORD,
        bool $mustChangePassword = false,
    ): array {
        $user = $this->ensureTestAdmin($username, $password, $mustChangePassword);
        $this->get('/admin/login');
        $session = $this->app()->get(Session::class);
        $session->put('auth_user_id', (int) $user['id']);
        $session->put('auth_login_at', time());
        $session->put('auth_last_activity', time());
        $this->resetAuthService();
        return $user;
    }

    protected function assertRedirect(Response $response, ?string $location = null): void
    {
        self::assertTrue($response->isRedirect(), 'Se esperaba una redirección, status=' . $response->status());
        if ($location !== null) {
            self::assertSame($location, $response->getHeader('Location'));
        }
    }

    protected function assertStatus(Response $response, int $status): void
    {
        self::assertSame($status, $response->status(), 'Body: ' . mb_substr($response->content(), 0, 500));
    }

    protected function resetSessionAndAuth(): void
    {
        if (self::$app === null) {
            return;
        }
        $session = self::$app->get(Session::class);
        $ref = new ReflectionObject($session);
        foreach (['memory' => [], 'started' => false] as $prop => $value) {
            if ($ref->hasProperty($prop)) {
                $p = $ref->getProperty($prop);
                $p->setAccessible(true);
                $p->setValue($session, $value);
            }
        }
        $this->resetAuthService();
    }

    protected function resetAuthService(): void
    {
        $auth = $this->app()->get(AuthService::class);
        $ref = new ReflectionObject($auth);
        foreach (['user' => null, 'resolved' => false, 'permissions' => null] as $prop => $value) {
            if ($ref->hasProperty($prop)) {
                $p = $ref->getProperty($prop);
                $p->setAccessible(true);
                $p->setValue($auth, $value);
            }
        }
    }
}
