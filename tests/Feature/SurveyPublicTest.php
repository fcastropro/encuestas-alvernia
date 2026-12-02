<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use Database\Seeders\BarSurveySeeder;
use Tests\DatabaseTestCase;

final class SurveyPublicTest extends DatabaseTestCase
{
    public function test_get_active_survey_renders_form(): void
    {
        $response = $this->get('/encuesta/' . BarSurveySeeder::SLUG);
        $this->assertStatus($response, 200);
        $body = $response->content();
        self::assertStringContainsString('satisfacción', mb_strtolower($body));
        // CSRF expuesto en meta (envío vía JS) o campo oculto.
        self::assertTrue(
            str_contains($body, 'csrf-token') || str_contains($body, 'name="_token"'),
            'La encuesta activa debe exponer un token CSRF'
        );
    }

    public function test_closed_survey_is_unavailable(): void
    {
        $db = $this->app()->get(Database::class);
        $db->execute(
            "UPDATE surveys SET status = 'closed' WHERE slug = ?",
            [BarSurveySeeder::SLUG]
        );

        $response = $this->get('/encuesta/' . BarSurveySeeder::SLUG);
        $this->assertStatus($response, 200);
        $body = mb_strtolower($response->content());
        self::assertTrue(
            str_contains($body, 'cerrada') || str_contains($body, 'no recibe') || str_contains($body, 'no está disponible') || str_contains($body, 'finalizado'),
            'Se esperaba mensaje de encuesta no disponible'
        );
    }

    public function test_post_to_closed_survey_is_blocked(): void
    {
        $db = $this->app()->get(Database::class);
        $db->execute(
            "UPDATE surveys SET status = 'closed' WHERE slug = ?",
            [BarSurveySeeder::SLUG]
        );

        $this->get('/encuesta/' . BarSurveySeeder::SLUG);
        $token = $this->csrfToken();

        $response = $this->post('/encuesta/' . BarSurveySeeder::SLUG . '/enviar', [
            '_token' => $token,
            'form_token' => 'deadbeefdeadbeefdeadbeefdeadbeef',
            'idempotency_key' => 'test-idempotency-key-01',
            'answers' => [],
        ], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertSame(403, $response->status());
    }

    public function test_post_without_csrf_is_rejected(): void
    {
        $response = $this->post('/encuesta/' . BarSurveySeeder::SLUG . '/enviar', [
            'form_token' => 'x',
            'idempotency_key' => 'test-idempotency-key-02',
            'answers' => [],
        ], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertSame(419, $response->status());
    }
}
