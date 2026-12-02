<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\DatabaseTestCase;

final class AuthTest extends DatabaseTestCase
{
    public function test_login_success_redirects_to_results(): void
    {
        $this->ensureTestAdmin(mustChangePassword: false);
        $this->get('/admin/login');
        $token = $this->csrfToken();

        $response = $this->post('/admin/login', [
            '_token' => $token,
            'username' => self::TEST_ADMIN_USERNAME,
            'password' => self::TEST_ADMIN_PASSWORD,
        ]);

        $this->assertRedirect($response, '/admin/resultados');
    }

    public function test_login_failure_stays_on_login(): void
    {
        $this->ensureTestAdmin(mustChangePassword: false);
        $this->get('/admin/login');
        $token = $this->csrfToken();

        $response = $this->post('/admin/login', [
            '_token' => $token,
            'username' => self::TEST_ADMIN_USERNAME,
            'password' => 'Wrong!Passw0rd#00',
        ]);

        $this->assertRedirect($response, '/admin/login');
    }

    public function test_protected_results_redirects_guests(): void
    {
        $response = $this->get('/admin/resultados');
        $this->assertRedirect($response, '/admin/login');
    }

    public function test_logout_clears_session(): void
    {
        $this->loginAsAdmin(mustChangePassword: false);
        $token = $this->csrfToken();

        $response = $this->post('/admin/logout', ['_token' => $token]);
        $this->assertRedirect($response, '/admin/login');

        $this->resetAuthService();
        $results = $this->get('/admin/resultados');
        $this->assertRedirect($results, '/admin/login');
    }

    public function test_must_change_password_redirects_to_change_form(): void
    {
        $username = 'phpunit_must_change';
        $this->ensureTestAdmin($username, self::TEST_ADMIN_PASSWORD, mustChangePassword: true);
        $this->get('/admin/login');
        $token = $this->csrfToken();

        $login = $this->post('/admin/login', [
            '_token' => $token,
            'username' => $username,
            'password' => self::TEST_ADMIN_PASSWORD,
        ]);
        $this->assertRedirect($login, '/admin/cambiar-contrasena');

        $results = $this->get('/admin/resultados');
        $this->assertRedirect($results, '/admin/cambiar-contrasena');
    }

    public function test_login_page_renders(): void
    {
        $response = $this->get('/admin/login');
        $this->assertStatus($response, 200);
        self::assertStringContainsString('Iniciar sesión', $response->content());
    }
}
