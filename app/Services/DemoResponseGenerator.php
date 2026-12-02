<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\SurveyRepository;
use App\Validators\SurveySubmissionValidator;

/**
 * Genera respuestas simuladas (solo DEV y pruebas) recorriendo el mismo validador y la misma persistencia
 * que el formulario público. Se identifican por el prefijo DEMO_PREFIX en idempotency_key para poder retirarlas.
 */
final class DemoResponseGenerator
{
    public const DEMO_PREFIX = 'demo';

    private const SUGGESTIONS = [
        'Más frutas picadas y ensaladas', 'Jugos naturales sin azúcar', 'Sánduches integrales', 'Yogur con granola',
        'Más opciones saludables y frutas', 'Agua sin gas en botellas pequeñas', 'Empanadas al horno', 'Batidos de frutas',
        'Wraps de pollo', 'Galletas integrales', 'Opciones vegetarianas', 'Jugos naturales y frutas de temporada',
    ];
    private const ADDITIONAL = [
        'Que haya dos filas en el recreo largo', 'Mejorar la rapidez en la hora del recreo', 'Publicar los precios en un lugar visible',
        'Que acepten pagos con transferencia', 'Más mesas cerca del bar', 'Mantener la amabilidad del personal',
    ];
    private const OFFSETS = ['prices' => -0.8, 'price_quality' => -0.5, 'queue_organization' => -0.7, 'service_speed' => -0.4, 'healthy_options' => -0.5, 'staff_kindness' => 0.4, 'facility_cleanliness' => 0.2];

    public function __construct(
        private readonly Database $db,
        private readonly SurveyRepository $surveys,
        private readonly SurveySubmissionService $submissions,
    ) {
    }

    /** @return int respuestas creadas */
    public function generate(array $survey, int $count, int $days = 14, ?int $seed = null): int
    {
        if ($seed !== null) {
            mt_srand($seed);
        }
        $versionId = (int) $survey['current_version_id'];
        $structure = $this->surveys->structure($versionId);
        $courses = $this->submissions->coursesFor($survey);
        $created = 0;
        for ($i = 0; $i < $count; $i++) {
            $input = $this->randomInput($structure, $courses);
            $answers = SurveySubmissionValidator::validate($structure, $input, $courses);
            $submittedAt = gmdate('Y-m-d H:i:s', time() - mt_rand(0, max(0, $days) * 86400));
            $key = self::DEMO_PREFIX . bin2hex(random_bytes(30));
            $this->submissions->persist($survey, $versionId, $key, $answers, mt_rand(60, 420), $submittedAt);
            $created++;
        }
        return $created;
    }

    public function count(int $surveyId): int
    {
        return (int) $this->db->fetchValue('SELECT COUNT(*) FROM survey_responses WHERE survey_id = ? AND idempotency_key LIKE ?', [$surveyId, self::DEMO_PREFIX . '%']);
    }

    /** Elimina solo respuestas simuladas (answers, opciones y revisiones se eliminan en cascada). */
    public function purge(int $surveyId): int
    {
        return $this->db->execute('DELETE FROM survey_responses WHERE survey_id = ? AND idempotency_key LIKE ?', [$surveyId, self::DEMO_PREFIX . '%']);
    }

    /** @return array<string, array<string, mixed>> */
    private function randomInput(array $structure, array $courses): array
    {
        $mood = 2.4 + mt_rand(0, 240) / 100; // 2.4 a 4.8
        $input = [];
        foreach ($structure['questions'] as $qid => $q) {
            $code = (string) $q['code'];
            $options = $q['options'];
            switch ($q['type']) {
                case 'single_choice':
                case 'dropdown':
                case 'yes_no':
                    $input[$qid] = ['option' => (string) $this->pickOption($code, $options, $mood)];
                    if ($this->optionIsOther($options, (int) $input[$qid]['option'])) {
                        $input[$qid]['other'] = 'Otra opción (demostración)';
                    }
                    break;
                case 'multiple_choice':
                    $input[$qid] = $this->pickMultiple($options, $mood);
                    break;
                case 'likert':
                    if ((int) $q['allow_na'] === 1 && mt_rand(1, 100) <= 5) {
                        $input[$qid] = ['na' => true];
                        break;
                    }
                    $value = (int) round($mood + (self::OFFSETS[$code] ?? 0) + (mt_rand(-80, 80) / 100));
                    $input[$qid] = ['value' => (string) max((int) ($q['scale_min'] ?? 1), min((int) ($q['scale_max'] ?? 5), $value))];
                    break;
                case 'long_text':
                case 'short_text':
                    $pool = $code === 'menu_suggestions' ? self::SUGGESTIONS : self::ADDITIONAL;
                    if (mt_rand(1, 100) <= 40) {
                        $input[$qid] = ['text' => $pool[mt_rand(0, count($pool) - 1)]];
                    }
                    break;
                case 'course_section':
                    if ($courses !== []) {
                        $course = $courses[mt_rand(0, count($courses) - 1)];
                        $sections = $course['sections'];
                        $input[$qid] = ['course' => (string) $course['id'], 'section' => $sections !== [] ? (string) $sections[mt_rand(0, count($sections) - 1)]['id'] : ''];
                    }
                    break;
            }
        }
        return $input;
    }

    private function pickOption(string $code, array $options, float $mood): int
    {
        $weights = match ($code) {
            'participant_group' => ['student' => 60, 'teacher' => 14, 'administrative' => 8, 'parent' => 18],
            'consumption_frequency' => ['daily' => 30, 'three_four_week' => 28, 'one_two_week' => 20, 'occasionally' => 15, 'never' => 7],
            'recommendation' => $mood >= 4 ? ['yes' => 80, 'maybe' => 15, 'no' => 3, 'cannot_evaluate' => 2] : ($mood >= 3 ? ['yes' => 35, 'maybe' => 45, 'no' => 15, 'cannot_evaluate' => 5] : ['yes' => 8, 'maybe' => 32, 'no' => 55, 'cannot_evaluate' => 5]),
            default => [],
        };
        $pool = [];
        foreach ($options as $o) {
            $w = $weights[$o['code']] ?? ($weights === [] ? 10 : 0);
            for ($j = 0; $j < $w; $j++) {
                $pool[] = (int) $o['id'];
            }
        }
        return $pool !== [] ? $pool[mt_rand(0, count($pool) - 1)] : (int) $options[0]['id'];
    }

    /** @return array{options: array<int, string>, other?: string} */
    private function pickMultiple(array $options, float $mood): array
    {
        $exclusive = array_values(array_filter($options, static fn ($o) => (int) $o['is_exclusive'] === 1));
        if ($exclusive !== [] && $mood >= 4.2 && mt_rand(1, 100) <= 55) {
            return ['options' => [(string) $exclusive[0]['id']]];
        }
        $regular = array_values(array_filter($options, static fn ($o) => (int) $o['is_exclusive'] === 0 && (int) $o['is_other'] === 0));
        shuffle($regular);
        $picked = array_slice($regular, 0, mt_rand(1, min(3, max(1, count($regular)))));
        $result = ['options' => array_map(static fn ($o) => (string) $o['id'], $picked)];
        $other = array_values(array_filter($options, static fn ($o) => (int) $o['is_other'] === 1));
        if ($other !== [] && mt_rand(1, 100) <= 5) {
            $result['options'][] = (string) $other[0]['id'];
            $result['other'] = 'Otro aspecto (demostración)';
        }
        return $result;
    }

    private function optionIsOther(array $options, int $id): bool
    {
        foreach ($options as $o) {
            if ((int) $o['id'] === $id) {
                return (int) $o['is_other'] === 1;
            }
        }
        return false;
    }
}
