<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use App\Services\SimpleExcelExportService;
use App\Services\SimpleResultsService;
use Database\Seeders\BarSurveySeeder;
use Tests\DatabaseTestCase;

final class SimpleAdminTest extends DatabaseTestCase
{
    public function test_results_show_sin_datos_without_fake_zeros(): void
    {
        $this->loginAsAdmin(mustChangePassword: false);
        $response = $this->get('/admin/resultados');
        $this->assertStatus($response, 200);
        $body = $response->content();
        self::assertTrue(
            str_contains($body, 'Sin datos') || str_contains($body, 'aún no hay respuestas'),
            'Sin respuestas debe mostrarse estado vacío, no métricas inventadas'
        );
    }

    public function test_excel_export_generates_file(): void
    {
        $this->loginAsAdmin(mustChangePassword: false);
        $svc = $this->app()->get(SimpleResultsService::class);
        $survey = $svc->survey();
        self::assertNotNull($survey);
        $filters = $svc->filters([], $survey);
        $data = $svc->summary($filters);
        $file = $this->app()->get(SimpleExcelExportService::class)->generate($survey, $filters, $data);
        self::assertNotSame('', $file['content']);
        self::assertStringEndsWith('.xlsx', $file['filename']);
    }

    public function test_qr_png_requires_auth_and_returns_image_when_logged_in(): void
    {
        $guest = $this->get('/admin/qr.png');
        $this->assertRedirect($guest, '/admin/login');

        $this->loginAsAdmin(mustChangePassword: false);
        $png = $this->get('/admin/qr.png');
        $this->assertStatus($png, 200);
        self::assertStringStartsWith("\x89PNG", $png->content());
    }

    public function test_parents_version_preserves_historical_structure_marker(): void
    {
        $db = $this->app()->get(Database::class);
        $this->app()->build(BarSurveySeeder::class)->run();
        $current = (int) $db->fetchValue('SELECT current_version_id FROM surveys WHERE slug = ?', [BarSurveySeeder::SLUG]);
        self::assertTrue((bool) $db->fetchValue(
            'SELECT 1 FROM questions WHERE survey_version_id = ? AND code = ?',
            [$current, BarSurveySeeder::MARKER_CODE]
        ));
    }
}
