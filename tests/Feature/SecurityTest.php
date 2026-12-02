<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\DatabaseTestCase;

final class SecurityTest extends DatabaseTestCase
{
    public function test_unauthenticated_cannot_access_results(): void
    {
        $response = $this->get('/admin/resultados');
        $this->assertRedirect($response, '/admin/login');
    }

    public function test_unauthenticated_cannot_access_questions(): void
    {
        $response = $this->get('/admin/preguntas');
        $this->assertRedirect($response, '/admin/login');
    }

    public function test_unauthenticated_cannot_access_qr(): void
    {
        $response = $this->get('/admin/qr');
        $this->assertRedirect($response, '/admin/login');
    }

    public function test_unauthenticated_cannot_access_excel_export(): void
    {
        $this->get('/admin/login');
        $response = $this->post('/admin/resultados/excel', [
            '_token' => $this->csrfToken(),
        ]);
        // Sin sesión de admin: middleware auth redirige o 401/403 según Accept.
        self::assertTrue(in_array($response->status(), [302, 401, 403], true), 'Status=' . $response->status());
    }

    public function test_csrf_required_for_admin_post(): void
    {
        $response = $this->post('/admin/login', [
            'username' => 'x',
            'password' => 'y',
        ]);
        self::assertSame(419, $response->status());
    }

    public function test_authenticated_can_open_results_and_qr(): void
    {
        $this->loginAsAdmin(mustChangePassword: false);
        $results = $this->get('/admin/resultados');
        $this->assertStatus($results, 200);
        self::assertStringContainsString('Resultados', $results->content());

        $qr = $this->get('/admin/qr');
        $this->assertStatus($qr, 200);
        self::assertStringContainsString('Código QR', $qr->content());

        $questions = $this->get('/admin/preguntas');
        $this->assertStatus($questions, 200);
    }
}
