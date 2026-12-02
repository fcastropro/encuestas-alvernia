<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\StatisticsService;
use Tests\TestCase;

/**
 * Lógica pura / API pública de fórmulas: pct, classify, methodology, suppress.
 * satisfaction = (4+5)/valid*100; sin válidas => null (nunca 0 % inventado).
 */
final class StatisticsFormulasTest extends TestCase
{
    public function test_pct_matches_satisfaction_formula(): void
    {
        // 3 positivas (4/5) de 10 válidas => 30 %
        self::assertSame(30.0, StatisticsService::pct(3, 10));
        // 7 de 10 => 70 %
        self::assertSame(70.0, StatisticsService::pct(7, 10));
        // vacío => null, no 0
        self::assertNull(StatisticsService::pct(0, 0));
        self::assertNull(StatisticsService::pct(5, 0));
    }

    public function test_classify_null_is_sin_datos(): void
    {
        $svc = $this->app()->get(StatisticsService::class);
        $result = $svc->classify(null);
        self::assertSame('Sin datos', $result['label']);
        self::assertSame('nodata', $result['class']);
    }

    public function test_classify_semaphore_bands(): void
    {
        $svc = $this->app()->get(StatisticsService::class);
        self::assertSame('Excelente', $svc->classify(95.0)['label']);
        self::assertSame('Muy bueno', $svc->classify(85.0)['label']);
        self::assertSame('Bueno', $svc->classify(75.0)['label']);
        self::assertSame('Requiere mejora', $svc->classify(65.0)['label']);
        self::assertSame('Crítico', $svc->classify(10.0)['label']);
    }

    public function test_methodology_mentions_formulas_and_privacy(): void
    {
        $svc = $this->app()->get(StatisticsService::class);
        $lines = $svc->methodology(5);
        $joined = implode(' ', $lines);
        self::assertStringContainsString('Satisfacción', $joined);
        self::assertStringContainsString('4', $joined);
        self::assertStringContainsString('5', $joined);
        self::assertStringContainsString('Recomendación', $joined);
        self::assertStringContainsString('5', $joined); // k
        self::assertStringContainsString('privacidad', mb_strtolower($joined));
    }

    public function test_suppress_hides_groups_below_k(): void
    {
        $svc = $this->app()->get(StatisticsService::class);
        $k = $svc->k();
        self::assertGreaterThanOrEqual(3, $k);

        $rows = $svc->suppress([
            ['key' => 'a', 'label' => 'A', 'count' => $k],
            ['key' => 'b', 'label' => 'B', 'count' => $k - 1],
            ['key' => 'c', 'label' => 'C', 'count' => $k + 2],
        ]);

        $byKey = [];
        foreach ($rows as $row) {
            $byKey[$row['key']] = $row;
        }
        // Primaria: b < k. Secundaria: al quedar un solo oculto, también se oculta el menor visible (a).
        self::assertTrue($byKey['b']['suppressed']);
        self::assertNull($byKey['b']['count']);
        self::assertTrue($byKey['a']['suppressed']);
        self::assertNull($byKey['a']['count']);
        self::assertFalse($byKey['c']['suppressed']);
        self::assertSame($k + 2, $byKey['c']['count']);
    }
}
