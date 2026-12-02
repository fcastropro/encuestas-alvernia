<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\DatabaseTestCase;

final class SecurityTest extends DatabaseTestCase
{
    public function test_unauthenticated_cannot_access_admin_api_dashboard(): void
    {
        $response = $this->get('/admin/api/dashboard', [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);
        self::assertSame(401, $response->status());
    }

    public function test_unauthenticated_cannot_access_reportes(): void
    {
        $response = $this->get('/admin/reportes');
        $this->assertRedirect($response, '/admin/login');
    }

    public function test_unauthenticated_cannot_access_respuestas(): void
    {
        $response = $this->get('/admin/respuestas');
        $this->assertRedirect($response, '/admin/login');
    }

    public function test_unauthenticated_cannot_access_estadisticas(): void
    {
        $response = $this->get('/admin/estadisticas');
        $this->assertRedirect($response, '/admin/login');
    }

    public function test_csrf_required_for_admin_post(): void
    {
        $response = $this->post('/admin/login', [
            'username' => 'x',
            'password' => 'y',
        ]);
        self::assertSame(419, $response->status());
    }
}
