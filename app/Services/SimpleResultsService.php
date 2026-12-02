<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\DateHelper;
use App\Helpers\Text;
use Database\Seeders\BarSurveySeeder;

/**
 * Resultados simplificados para la encuesta fija de padres.
 */
final class SimpleResultsService
{
    public function __construct(
        private readonly Database $db,
        private readonly StatisticsService $stats,
    ) {
    }

    public function survey(): ?array
    {
        return $this->db->fetch(
            'SELECT * FROM surveys WHERE slug = ? AND deleted_at IS NULL',
            [BarSurveySeeder::SLUG]
        );
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string|null>
     */
    public function filters(array $input, array $survey): array
    {
        $f = $this->stats->normalizeFilters($input);
        $f['survey_id'] = (int) $survey['id'];
        // Por defecto: versión vigente (códigos de padres).
        if (empty($f['version_id']) && !empty($survey['current_version_id'])) {
            $f['version_id'] = (int) $survey['current_version_id'];
        }
        return $f;
    }

    /**
     * @param array<string, int|string|null> $f
     * @return array<string, mixed>
     */
    public function summary(array $f): array
    {
        $codes = (array) config('surveys.codes');
        $total = $this->stats->totalResponses($f);
        $overall = $this->stats->scaleStats($f, (string) $codes['overall']);
        $consumption = $this->stats->choiceDistribution($f, (string) $codes['consumption']);
        $improvements = $this->stats->choiceDistribution($f, (string) $codes['improvements']);
        usort($improvements['options'], static fn ($a, $b) => $b['count'] <=> $a['count']);

        $perQuestion = [];
        foreach ((array) ($codes['likert_questions'] ?? []) as $code) {
            $labels = $this->stats->questionLabels((int) $f['survey_id'], true);
            $stats = $this->stats->scaleStats($f, (string) $code);
            $perQuestion[] = [
                'code' => $code,
                'label' => $labels[$code] ?? $code,
            ] + $stats;
        }

        return [
            'total' => $total,
            'overall' => $overall,
            'satisfaction_pct' => $overall['satisfaction_pct'],
            'avg' => $overall['avg'],
            'consumption' => $consumption,
            'per_question' => $perQuestion,
            'improvements' => $improvements,
            'suggestions' => $this->suggestions($f),
            'generated_at' => DateHelper::toLocal(gmdate('Y-m-d H:i:s'))->format('d/m/Y H:i'),
        ];
    }

    /**
     * @param array<string, int|string|null> $f
     * @return array<int, array{text: string, date: string}>
     */
    public function suggestions(array $f, int $limit = 200): array
    {
        if (!$f['survey_id']) {
            return [];
        }
        [$where, $params] = $this->stats->where($f);
        $code = (string) config('surveys.codes.additional_suggestions');
        $rows = $this->db->fetchAll(
            "SELECT a.text_value, DATE(CONVERT_TZ(r.submitted_at, '+00:00', ?)) AS d
             FROM answers a
             JOIN survey_responses r ON r.id = a.survey_response_id
             JOIN questions q ON q.id = a.question_id
             WHERE {$where} AND q.code = ? AND a.text_value IS NOT NULL AND TRIM(a.text_value) <> ''
             ORDER BY r.submitted_at DESC LIMIT {$limit}",
            array_merge([DateHelper::localOffset()], $params, [$code])
        );
        return array_map(static fn ($r) => [
            'text' => Text::redactPersonalData((string) $r['text_value']),
            'date' => (string) $r['d'],
        ], $rows);
    }
}
