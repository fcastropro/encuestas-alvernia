<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use App\Services\StatisticsService;
use Database\Seeders\BarSurveySeeder;
use Tests\DatabaseTestCase;

final class StatisticsPrivacyTest extends DatabaseTestCase
{
    public function test_empty_dashboard_returns_sin_datos_not_fake_zero(): void
    {
        $db = $this->app()->get(Database::class);
        $surveyId = (int) $db->fetchValue('SELECT id FROM surveys WHERE slug = ?', [BarSurveySeeder::SLUG]);
        self::assertGreaterThan(0, $surveyId);

        /** @var StatisticsService $stats */
        $stats = $this->app()->get(StatisticsService::class);
        $filters = $stats->normalizeFilters([
            'survey_id' => (string) $surveyId,
            // Rango futuro: cero respuestas
            'date_from' => '2099-01-01',
            'date_to' => '2099-01-31',
        ]);
        $dash = $stats->dashboard($filters);

        self::assertSame('empty', $dash['state']);
        self::assertSame(0, $dash['total']);
        self::assertStringContainsString('Sin datos', (string) $dash['message']);
        self::assertArrayNotHasKey('kpis', $dash);
    }

    public function test_small_group_is_suppressed(): void
    {
        /** @var StatisticsService $stats */
        $stats = $this->app()->get(StatisticsService::class);
        $k = $stats->k();
        self::assertGreaterThanOrEqual(3, $k);

        $rows = $stats->suppress([
            ['key' => 'solo', 'label' => 'Solo', 'count' => max(1, $k - 1)],
        ]);
        self::assertTrue($rows[0]['suppressed']);
        self::assertNull($rows[0]['count']);
    }

    public function test_pct_null_formats_as_sin_datos(): void
    {
        self::assertNull(StatisticsService::pct(0, 0));
        self::assertSame('Sin datos', fmt_percent(null));
        self::assertSame('Sin datos', fmt_number(null));
        // Un 0 % real (0/10) sí es cero — distinto de "sin datos".
        self::assertSame(0.0, StatisticsService::pct(0, 10));
    }

    public function test_suppressed_dashboard_when_total_below_k(): void
    {
        $db = $this->app()->get(Database::class);
        $survey = $db->fetch('SELECT id, current_version_id FROM surveys WHERE slug = ?', [BarSurveySeeder::SLUG]);
        self::assertNotNull($survey);

        /** @var StatisticsService $stats */
        $stats = $this->app()->get(StatisticsService::class);
        $k = $stats->k();

        // Inserta < k respuestas en una ventana de fechas aislada (sin mezclar datos demo).
        $n = max(1, $k - 1);
        for ($i = 0; $i < $n; $i++) {
            $db->insert('survey_responses', [
                'public_id' => sprintf('00000000-0000-4000-8000-%012d', $i + 1),
                'survey_id' => (int) $survey['id'],
                'survey_version_id' => (int) $survey['current_version_id'],
                'idempotency_key' => hash('sha256', 'privacy-test-' . $i),
                'participant_group' => 'teacher',
                'submitted_at' => '2098-06-15 12:00:00',
            ]);
        }

        $filters = $stats->normalizeFilters([
            'survey_id' => (string) $survey['id'],
            'date_from' => '2098-06-01',
            'date_to' => '2098-06-30',
        ]);
        self::assertSame($n, $stats->totalResponses($filters));

        $dash = $stats->dashboard($filters);
        self::assertSame('suppressed', $dash['state']);
        self::assertNull($dash['total']);
        self::assertStringContainsString('privacidad', mb_strtolower((string) $dash['message']));
        self::assertArrayNotHasKey('kpis', $dash);
    }
}
