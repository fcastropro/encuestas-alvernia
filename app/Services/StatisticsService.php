<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\DateHelper;

/**
 * Cálculo centralizado de métricas. Dashboard, API, reportes PDF y Excel usan exclusivamente este servicio,
 * de modo que los criterios son idénticos en todas las salidas.
 *
 * Reglas:
 *  - Satisfacción (%) = respuestas 4 y 5 / respuestas válidas × 100 (válida = valor numérico, se excluye "No aplica").
 *  - Insatisfacción (%) = 1 y 2 / válidas; Neutralidad (%) = 3 / válidas; Promedio = suma / válidas.
 *  - Recomendación (%) = Sí / (Sí + Tal vez + No) × 100.
 *  - Selección múltiple: denominador = participantes que respondieron la pregunta (los porcentajes pueden sumar > 100 %).
 *  - Sin respuestas válidas => null ("Sin datos"), nunca 0 %.
 *  - Supresión de grupos pequeños: si el conjunto filtrado tiene menos de k respuestas no se muestran resultados;
 *    en desagregaciones, los grupos con menos de k se ocultan (con supresión secundaria para evitar deducciones por diferencia).
 */
final class StatisticsService
{
    public const FILTER_KEYS = ['survey_id', 'version_id', 'period_id', 'date_from', 'date_to', 'group', 'level_id', 'course_id', 'section_id', 'frequency', 'category', 'question', 'satisfaction'];

    /** @var array<string, array<string, string>> */
    private array $labelCache = [];

    public function __construct(private readonly Database $db, private readonly SettingsService $settings)
    {
    }

    public function k(): int
    {
        return $this->settings->minGroupSize();
    }

    // ------------------------------------------------------------------ Filtros

    /**
     * Normaliza y valida filtros recibidos por GET/POST. Valores no válidos se descartan.
     * @param array<string, mixed> $input
     * @return array<string, int|string|null>
     */
    public function normalizeFilters(array $input): array
    {
        $int = static fn ($v): ?int => (is_scalar($v) && ctype_digit((string) $v) && (int) $v > 0) ? (int) $v : null;
        $code = static fn ($v): ?string => (is_string($v) && preg_match('/^[a-z0-9_]{1,60}$/', $v)) ? $v : null;
        $date = static fn ($v): ?string => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false) ? $v : null;

        $filters = [
            'survey_id' => $int($input['survey_id'] ?? null),
            'version_id' => $int($input['version_id'] ?? null),
            'period_id' => $int($input['period_id'] ?? null),
            'date_from' => $date($input['date_from'] ?? null),
            'date_to' => $date($input['date_to'] ?? null),
            'group' => $code($input['group'] ?? null),
            'level_id' => $int($input['level_id'] ?? null),
            'course_id' => $int($input['course_id'] ?? null),
            'section_id' => $int($input['section_id'] ?? null),
            'frequency' => $code($input['frequency'] ?? null),
            'category' => $code($input['category'] ?? null),
            'question' => $code($input['question'] ?? null),
            'satisfaction' => null,
        ];
        $sat = $input['satisfaction'] ?? null;
        if (is_scalar($sat) && in_array((string) $sat, ['1', '2', '3', '4', '5'], true)) {
            $filters['satisfaction'] = (int) $sat;
        }
        if ($filters['survey_id'] === null) {
            $filters['survey_id'] = $this->defaultSurveyId();
        }
        if ($filters['date_from'] && $filters['date_to'] && $filters['date_from'] > $filters['date_to']) {
            [$filters['date_from'], $filters['date_to']] = [$filters['date_to'], $filters['date_from']];
        }
        return $filters;
    }

    public function defaultSurveyId(): ?int
    {
        $id = $this->db->fetchValue(
            "SELECT id FROM surveys WHERE deleted_at IS NULL AND status <> 'draft'
             ORDER BY FIELD(status, 'active', 'scheduled', 'closed', 'archived'), created_at DESC LIMIT 1"
        ) ?? $this->db->fetchValue('SELECT id FROM surveys WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 1');
        return $id ? (int) $id : null;
    }

    /** Filtros aplicados en texto legible (reportes). @return array<string, string> */
    public function describeFilters(array $f): array
    {
        $out = [];
        if ($f['survey_id']) {
            $out['Encuesta'] = (string) $this->db->fetchValue('SELECT title FROM surveys WHERE id = ?', [$f['survey_id']]);
        }
        if ($f['version_id']) {
            $out['Versión'] = 'v' . $this->db->fetchValue('SELECT version_number FROM survey_versions WHERE id = ?', [$f['version_id']]);
        }
        if ($f['period_id']) {
            $out['Período académico'] = (string) $this->db->fetchValue('SELECT name FROM academic_periods WHERE id = ?', [$f['period_id']]);
        }
        if ($f['date_from']) {
            $out['Desde'] = date('d/m/Y', (int) strtotime($f['date_from']));
        }
        if ($f['date_to']) {
            $out['Hasta'] = date('d/m/Y', (int) strtotime($f['date_to']));
        }
        if ($f['group']) {
            $out['Grupo'] = $this->labels((int) $f['survey_id'], 'participant_group')[$f['group']] ?? $f['group'];
        }
        if ($f['level_id']) {
            $out['Nivel'] = (string) $this->db->fetchValue('SELECT name FROM educational_levels WHERE id = ?', [$f['level_id']]);
        }
        if ($f['course_id']) {
            $out['Curso'] = (string) $this->db->fetchValue('SELECT name FROM courses WHERE id = ?', [$f['course_id']]);
        }
        if ($f['section_id']) {
            $out['Paralelo'] = (string) $this->db->fetchValue('SELECT name FROM course_sections WHERE id = ?', [$f['section_id']]);
        }
        if ($f['frequency']) {
            $out['Frecuencia'] = $this->labels((int) $f['survey_id'], 'consumption_frequency')[$f['frequency']] ?? $f['frequency'];
        }
        if ($f['category']) {
            $out['Categoría'] = $this->categoryLabels((int) $f['survey_id'])[$f['category']] ?? $f['category'];
        }
        if ($f['question']) {
            $out['Pregunta'] = $this->questionLabels((int) $f['survey_id'])[$f['question']] ?? $f['question'];
        }
        if ($f['satisfaction']) {
            $out['Nivel de satisfacción general'] = (string) (config('surveys.likert')[$f['satisfaction']]['label'] ?? $f['satisfaction']);
        }
        return $out;
    }

    /** @return array{0: string, 1: array<int, mixed>} */
    public function where(array $f, string $alias = 'r'): array
    {
        $sql = ["{$alias}.survey_id = ?"];
        $params = [(int) $f['survey_id']];
        if ($f['version_id']) {
            $sql[] = "{$alias}.survey_version_id = ?";
            $params[] = $f['version_id'];
        }
        if ($f['period_id']) {
            $sql[] = "{$alias}.academic_period_id = ?";
            $params[] = $f['period_id'];
        }
        if ($f['date_from'] && ($from = DateHelper::localDateStartUtc((string) $f['date_from']))) {
            $sql[] = "{$alias}.submitted_at >= ?";
            $params[] = $from;
        }
        if ($f['date_to'] && ($to = DateHelper::localDateEndUtc((string) $f['date_to']))) {
            $sql[] = "{$alias}.submitted_at < ?";
            $params[] = $to;
        }
        if ($f['group']) {
            $sql[] = "{$alias}.participant_group = ?";
            $params[] = $f['group'];
        }
        if ($f['level_id']) {
            $sql[] = "{$alias}.course_id IN (SELECT id FROM courses WHERE educational_level_id = ?)";
            $params[] = $f['level_id'];
        }
        if ($f['course_id']) {
            $sql[] = "{$alias}.course_id = ?";
            $params[] = $f['course_id'];
        }
        if ($f['section_id']) {
            $sql[] = "{$alias}.course_section_id = ?";
            $params[] = $f['section_id'];
        }
        if ($f['frequency']) {
            $sql[] = "{$alias}.consumption_frequency = ?";
            $params[] = $f['frequency'];
        }
        if ($f['satisfaction']) {
            $sql[] = "EXISTS (SELECT 1 FROM answers sa JOIN questions sq ON sq.id = sa.question_id
                      WHERE sa.survey_response_id = {$alias}.id AND sq.code = 'overall_satisfaction' AND sa.numeric_value = ?)";
            $params[] = $f['satisfaction'];
        }
        return [implode(' AND ', $sql), $params];
    }

    /** Opciones para los selectores de filtros. @return array<string, mixed> */
    public function filterOptions(?int $surveyId, ?int $courseId = null): array
    {
        $surveys = $this->db->fetchAll("SELECT id, title, status FROM surveys WHERE deleted_at IS NULL ORDER BY created_at DESC");
        $sections = $courseId ? $this->db->fetchAll(
            'SELECT cs.id, cs.name, p.name AS period FROM course_sections cs JOIN academic_periods p ON p.id = cs.academic_period_id
             WHERE cs.course_id = ? AND cs.deleted_at IS NULL ORDER BY p.start_date DESC, cs.sort_order',
            [$courseId]
        ) : [];
        return [
            'surveys' => $surveys,
            'versions' => $surveyId ? $this->db->fetchAll('SELECT id, version_number FROM survey_versions WHERE survey_id = ? ORDER BY version_number DESC', [$surveyId]) : [],
            'periods' => $this->db->fetchAll('SELECT id, name FROM academic_periods ORDER BY start_date DESC'),
            'levels' => $this->db->fetchAll('SELECT id, name FROM educational_levels ORDER BY sort_order'),
            'courses' => $this->db->fetchAll('SELECT c.id, c.name, c.educational_level_id FROM courses c JOIN educational_levels l ON l.id = c.educational_level_id WHERE c.deleted_at IS NULL ORDER BY l.sort_order, c.sort_order'),
            'sections' => $sections,
            'groups' => $surveyId ? $this->labels($surveyId, 'participant_group') : [],
            'frequencies' => $surveyId ? $this->labels($surveyId, 'consumption_frequency') : [],
            'categories' => $surveyId ? array_filter($this->categoryLabels($surveyId), static fn ($k) => $k !== 'general', ARRAY_FILTER_USE_KEY) : [],
            'questions' => $surveyId ? $this->questionLabels($surveyId, true) : [],
            'likert' => (array) config('surveys.likert'),
        ];
    }

    // ------------------------------------------------------------------ Utilidades

    public static function pct(int|float $part, int|float $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 2) : null;
    }

    /** @return array{label: string, class: string, color: string} */
    public function classify(?float $pct): array
    {
        if ($pct === null) {
            return ['label' => 'Sin datos', 'class' => 'nodata', 'color' => '#78909c'];
        }
        $levels = array_values((array) config('surveys.semaphore'));
        foreach ($this->thresholds() as $i => $min) {
            $levels[$i]['min'] = $min;
        }
        foreach ($levels as $level) {
            if ($pct >= $level['min']) {
                return ['label' => $level['label'], 'class' => $level['class'], 'color' => $level['color']];
            }
        }
        $last = end($levels);
        return ['label' => $last['label'], 'class' => $last['class'], 'color' => $last['color']];
    }

    /** Etiquetas de opciones por código de pregunta (versión más reciente prevalece). @return array<string, string> */
    public function labels(int $surveyId, string $questionCode): array
    {
        $key = $surveyId . '|' . $questionCode;
        if (isset($this->labelCache[$key])) {
            return $this->labelCache[$key];
        }
        $rows = $this->db->fetchAll(
            'SELECT o.code, o.label FROM question_options o
             JOIN questions q ON q.id = o.question_id
             JOIN survey_versions v ON v.id = q.survey_version_id
             WHERE v.survey_id = ? AND q.code = ?
             ORDER BY v.version_number ASC, o.sort_order',
            [$surveyId, $questionCode]
        );
        $labels = [];
        foreach ($rows as $r) {
            $labels[$r['code']] = $r['label'];
        }
        return $this->labelCache[$key] = $labels;
    }

    /** @return array<string, string> code => texto */
    public function questionLabels(int $surveyId, bool $likertOnly = false): array
    {
        $rows = $this->db->fetchAll(
            'SELECT q.code, q.text, q.number_label FROM questions q JOIN survey_versions v ON v.id = q.survey_version_id
             WHERE v.survey_id = ?' . ($likertOnly ? " AND q.type = 'likert'" : '') . '
             ORDER BY v.version_number ASC, q.survey_section_id, q.sort_order',
            [$surveyId]
        );
        $labels = [];
        foreach ($rows as $r) {
            $labels[$r['code']] = ($r['number_label'] ? $r['number_label'] . '. ' : '') . $r['text'];
        }
        return $labels;
    }

    /** @return array<string, string> category_key => título de sección */
    public function categoryLabels(int $surveyId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT s.category_key, s.title FROM survey_sections s JOIN survey_versions v ON v.id = s.survey_version_id
             WHERE v.survey_id = ? AND s.category_key IS NOT NULL ORDER BY v.version_number ASC, s.sort_order',
            [$surveyId]
        );
        $labels = [];
        foreach ($rows as $r) {
            $labels[$r['category_key']] = $r['title'];
        }
        return $labels;
    }

    /**
     * Supresión primaria (< k) y secundaria (si solo un grupo quedaría oculto, se oculta también el menor visible).
     * @param array<int, array{key: string|int|null, label: string, count: int}> $rows
     * @return array<int, array{key: string|int|null, label: string, count: ?int, suppressed: bool}>
     */
    public function suppress(array $rows): array
    {
        $k = $this->k();
        $suppressedCount = 0;
        foreach ($rows as &$row) {
            $row['suppressed'] = $row['count'] < $k;
            $suppressedCount += $row['suppressed'] ? 1 : 0;
        }
        unset($row);
        if ($suppressedCount === 1 && count($rows) > 1) {
            $minIndex = null;
            foreach ($rows as $i => $row) {
                if (!$row['suppressed'] && ($minIndex === null || $row['count'] < $rows[$minIndex]['count'])) {
                    $minIndex = $i;
                }
            }
            if ($minIndex !== null) {
                $rows[$minIndex]['suppressed'] = true;
            }
        }
        foreach ($rows as &$row) {
            if ($row['suppressed']) {
                $row['count'] = null;
            }
        }
        unset($row);
        return $rows;
    }

    // ------------------------------------------------------------------ Métricas

    public function totalResponses(array $f): int
    {
        if (!$f['survey_id']) {
            return 0;
        }
        [$where, $params] = $this->where($f);
        return (int) $this->db->fetchValue("SELECT COUNT(*) FROM survey_responses r WHERE {$where}", $params);
    }

    /**
     * Estadísticas de escala para un conjunto de preguntas (por código o categoría).
     * @return array{valid: int, na: int, positive: int, neutral: int, negative: int, sum: int, avg: ?float, satisfaction_pct: ?float, dissatisfaction_pct: ?float, neutral_pct: ?float, distribution: array<int, int>}
     */
    public function scaleStats(array $f, ?string $questionCode = null, ?string $categoryKey = null, bool $excludeOverall = false): array
    {
        [$where, $params] = $this->where($f);
        $cond = ["q.type = 'likert'"];
        if ($questionCode !== null) {
            $cond[] = 'q.code = ?';
            $params[] = $questionCode;
        }
        if ($categoryKey !== null) {
            $cond[] = 's.category_key = ? AND q.include_in_metrics = 1';
            $params[] = $categoryKey;
        }
        if ($excludeOverall) {
            $cond[] = "q.code <> 'overall_satisfaction'";
        }
        $row = $this->db->fetch(
            'SELECT
                SUM(a.numeric_value IS NOT NULL) AS valid,
                SUM(a.is_na = 1) AS na,
                SUM(a.numeric_value >= 4) AS positive,
                SUM(a.numeric_value = 3) AS neutral,
                SUM(a.numeric_value <= 2) AS negative,
                COALESCE(SUM(a.numeric_value), 0) AS total_sum,
                SUM(a.numeric_value = 1) AS d1, SUM(a.numeric_value = 2) AS d2, SUM(a.numeric_value = 3) AS d3,
                SUM(a.numeric_value = 4) AS d4, SUM(a.numeric_value = 5) AS d5
             FROM answers a
             JOIN survey_responses r ON r.id = a.survey_response_id
             JOIN questions q ON q.id = a.question_id
             JOIN survey_sections s ON s.id = q.survey_section_id
             WHERE ' . $where . ' AND ' . implode(' AND ', $cond),
            $params
        ) ?? [];
        $valid = (int) ($row['valid'] ?? 0);
        $sum = (int) ($row['total_sum'] ?? 0);
        return [
            'valid' => $valid,
            'na' => (int) ($row['na'] ?? 0),
            'positive' => (int) ($row['positive'] ?? 0),
            'neutral' => (int) ($row['neutral'] ?? 0),
            'negative' => (int) ($row['negative'] ?? 0),
            'sum' => $sum,
            'avg' => $valid > 0 ? round($sum / $valid, 2) : null,
            'satisfaction_pct' => self::pct((int) ($row['positive'] ?? 0), $valid),
            'dissatisfaction_pct' => self::pct((int) ($row['negative'] ?? 0), $valid),
            'neutral_pct' => self::pct((int) ($row['neutral'] ?? 0), $valid),
            'distribution' => [1 => (int) ($row['d1'] ?? 0), 2 => (int) ($row['d2'] ?? 0), 3 => (int) ($row['d3'] ?? 0), 4 => (int) ($row['d4'] ?? 0), 5 => (int) ($row['d5'] ?? 0)],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function categories(array $f): array
    {
        $labels = $this->categoryLabels((int) $f['survey_id']);
        $out = [];
        foreach ($labels as $key => $label) {
            if ($key === 'general' || ($f['category'] && $f['category'] !== $key)) {
                continue;
            }
            $stats = $this->scaleStats($f, null, $key, true);
            $out[] = ['key' => $key, 'label' => $label] + $stats + ['semaphore' => $this->classify($stats['satisfaction_pct'])];
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public function perQuestion(array $f): array
    {
        $surveyId = (int) $f['survey_id'];
        $rows = $this->db->fetchAll(
            "SELECT q.code, MAX(s.category_key) AS category_key FROM questions q
             JOIN survey_sections s ON s.id = q.survey_section_id
             JOIN survey_versions v ON v.id = q.survey_version_id
             WHERE v.survey_id = ? AND q.type = 'likert'
             GROUP BY q.code ORDER BY MIN(s.sort_order), MIN(q.sort_order)",
            [$surveyId]
        );
        $labels = $this->questionLabels($surveyId, true);
        $categoryLabels = $this->categoryLabels($surveyId);
        $out = [];
        foreach ($rows as $r) {
            if ($f['question'] && $f['question'] !== $r['code']) {
                continue;
            }
            if ($f['category'] && $f['category'] !== $r['category_key']) {
                continue;
            }
            $stats = $this->scaleStats($f, (string) $r['code']);
            $out[] = [
                'code' => $r['code'],
                'label' => $labels[$r['code']] ?? $r['code'],
                'category' => $categoryLabels[$r['category_key']] ?? null,
                'category_key' => $r['category_key'],
            ] + $stats + ['semaphore' => $this->classify($stats['satisfaction_pct'])];
        }
        return $out;
    }

    /**
     * Distribución de una pregunta de selección (única o múltiple).
     * @return array{respondents: int, options: array<int, array{code: string, label: string, count: int, pct: ?float}>}
     */
    public function choiceDistribution(array $f, string $questionCode): array
    {
        [$where, $params] = $this->where($f);
        $respondents = (int) $this->db->fetchValue(
            "SELECT COUNT(DISTINCT a.id) FROM answers a
             JOIN survey_responses r ON r.id = a.survey_response_id
             JOIN questions q ON q.id = a.question_id
             WHERE {$where} AND q.code = ? AND EXISTS (SELECT 1 FROM answer_options ao WHERE ao.answer_id = a.id)",
            array_merge($params, [$questionCode])
        );
        $counts = $this->db->fetchAll(
            "SELECT o.code, COUNT(*) AS total FROM answer_options ao
             JOIN answers a ON a.id = ao.answer_id
             JOIN survey_responses r ON r.id = a.survey_response_id
             JOIN questions q ON q.id = a.question_id
             JOIN question_options o ON o.id = ao.option_id
             WHERE {$where} AND q.code = ?
             GROUP BY o.code",
            array_merge($params, [$questionCode])
        );
        $byCode = array_column($counts, 'total', 'code');
        $options = [];
        foreach ($this->labels((int) $f['survey_id'], $questionCode) as $code => $label) {
            $count = (int) ($byCode[$code] ?? 0);
            $options[] = ['code' => (string) $code, 'label' => $label, 'count' => $count, 'pct' => self::pct($count, $respondents)];
        }
        return ['respondents' => $respondents, 'options' => $options];
    }

    /** @return array<string, mixed> */
    public function recommendation(array $f): array
    {
        $dist = $this->choiceDistribution($f, 'recommendation');
        $by = [];
        foreach ($dist['options'] as $o) {
            $by[$o['code']] = $o['count'];
        }
        $base = ($by['yes'] ?? 0) + ($by['maybe'] ?? 0) + ($by['no'] ?? 0);
        $options = array_map(static function ($o) use ($base) {
            $o['pct_valid'] = in_array($o['code'], ['yes', 'maybe', 'no'], true) ? self::pct($o['count'], $base) : null;
            return $o;
        }, $dist['options']);
        return [
            'valid' => $base,
            'respondents' => $dist['respondents'],
            'recommendation_pct' => self::pct($by['yes'] ?? 0, $base),
            'options' => $options,
        ];
    }

    /**
     * Conteos por una columna desnormalizada con supresión de grupos pequeños.
     * @return array<int, array<string, mixed>>
     */
    public function participationBy(array $f, string $dimension): array
    {
        [$where, $params] = $this->where($f);
        $surveyId = (int) $f['survey_id'];
        switch ($dimension) {
            case 'group':
                $rows = $this->db->fetchAll("SELECT r.participant_group AS k, COUNT(*) AS c FROM survey_responses r WHERE {$where} AND r.participant_group IS NOT NULL GROUP BY r.participant_group", $params);
                $labels = $this->labels($surveyId, 'participant_group');
                $data = [];
                foreach ($labels as $code => $label) {
                    $count = 0;
                    foreach ($rows as $r) {
                        if ($r['k'] === $code) {
                            $count = (int) $r['c'];
                        }
                    }
                    $data[] = ['key' => $code, 'label' => $label, 'count' => $count];
                }
                return $this->suppressNonZero($data);
            case 'frequency':
                $rows = $this->db->fetchAll("SELECT r.consumption_frequency AS k, COUNT(*) AS c FROM survey_responses r WHERE {$where} AND r.consumption_frequency IS NOT NULL GROUP BY r.consumption_frequency", $params);
                $byKey = array_column($rows, 'c', 'k');
                $data = [];
                foreach ($this->labels($surveyId, 'consumption_frequency') as $code => $label) {
                    $data[] = ['key' => $code, 'label' => $label, 'count' => (int) ($byKey[$code] ?? 0)];
                }
                return $this->suppressNonZero($data);
            case 'course':
                $rows = $this->db->fetchAll(
                    "SELECT c.id AS k, c.name AS label, COUNT(*) AS c FROM survey_responses r
                     JOIN courses c ON c.id = r.course_id
                     JOIN educational_levels l ON l.id = c.educational_level_id
                     WHERE {$where} GROUP BY c.id, c.name, l.sort_order, c.sort_order ORDER BY l.sort_order, c.sort_order",
                    $params
                );
                return $this->suppress(array_map(static fn ($r) => ['key' => (int) $r['k'], 'label' => $r['label'], 'count' => (int) $r['c']], $rows));
            case 'section':
                $rows = $this->db->fetchAll(
                    "SELECT cs.id AS k, CONCAT(c.name, ' ', cs.name) AS label, COUNT(*) AS c FROM survey_responses r
                     JOIN course_sections cs ON cs.id = r.course_section_id
                     JOIN courses c ON c.id = cs.course_id
                     JOIN educational_levels l ON l.id = c.educational_level_id
                     WHERE {$where} GROUP BY cs.id, c.name, cs.name, l.sort_order, c.sort_order, cs.sort_order
                     ORDER BY l.sort_order, c.sort_order, cs.sort_order",
                    $params
                );
                return $this->suppress(array_map(static fn ($r) => ['key' => (int) $r['k'], 'label' => $r['label'], 'count' => (int) $r['c']], $rows));
        }
        return [];
    }

    /** Las categorías con 0 respuestas no revelan información; solo se suprimen las de 1..k-1. */
    private function suppressNonZero(array $rows): array
    {
        $nonZero = array_values(array_filter($rows, static fn ($r) => $r['count'] > 0));
        $suppressed = $this->suppress($nonZero);
        $byKey = [];
        foreach ($suppressed as $r) {
            $byKey[(string) $r['key']] = $r;
        }
        return array_map(static fn ($r) => $byKey[(string) $r['key']] ?? $r + ['suppressed' => false], $rows);
    }

    /** @return array<int, array{date: string, count: int}> */
    public function daily(array $f): array
    {
        [$where, $params] = $this->where($f);
        $offset = DateHelper::localOffset();
        $rows = $this->db->fetchAll(
            "SELECT DATE(CONVERT_TZ(r.submitted_at, '+00:00', ?)) AS d, COUNT(*) AS c
             FROM survey_responses r WHERE {$where} GROUP BY d ORDER BY d",
            array_merge([$offset], $params)
        );
        return array_map(static fn ($r) => ['date' => (string) $r['d'], 'count' => (int) $r['c']], $rows);
    }

    /**
     * Satisfacción general comparada entre grupos o cursos (solo grupos con al menos k respuestas válidas).
     * @return array<int, array<string, mixed>>
     */
    public function overallBy(array $f, string $dimension): array
    {
        [$where, $params] = $this->where($f);
        $k = $this->k();
        $column = $dimension === 'course' ? 'r.course_id' : 'r.participant_group';
        $rows = $this->db->fetchAll(
            "SELECT {$column} AS k, SUM(a.numeric_value IS NOT NULL) AS valid, SUM(a.numeric_value >= 4) AS positive,
                    COALESCE(SUM(a.numeric_value), 0) AS total_sum, COUNT(DISTINCT r.id) AS responses
             FROM answers a
             JOIN survey_responses r ON r.id = a.survey_response_id
             JOIN questions q ON q.id = a.question_id
             WHERE {$where} AND q.code = 'overall_satisfaction' AND {$column} IS NOT NULL
             GROUP BY {$column}",
            $params
        );
        if ($dimension === 'course') {
            $names = [];
            foreach ($this->db->fetchAll('SELECT c.id, c.name FROM courses c JOIN educational_levels l ON l.id = c.educational_level_id ORDER BY l.sort_order, c.sort_order') as $c) {
                $names[(string) $c['id']] = $c['name'];
            }
        } else {
            $names = $this->labels((int) $f['survey_id'], 'participant_group');
        }
        $byKey = [];
        foreach ($rows as $r) {
            $byKey[(string) $r['k']] = $r;
        }
        $out = [];
        foreach ($names as $key => $label) {
            if (!isset($byKey[(string) $key])) {
                continue;
            }
            $r = $byKey[(string) $key];
            $valid = (int) $r['valid'];
            $suppressed = (int) $r['responses'] < $k || $valid < $k;
            $pct = $suppressed ? null : self::pct((int) $r['positive'], $valid);
            $out[] = [
                'key' => (string) $key,
                'label' => $label,
                'valid' => $suppressed ? null : $valid,
                'satisfaction_pct' => $pct,
                'avg' => $suppressed || $valid === 0 ? null : round((int) $r['total_sum'] / $valid, 2),
                'suppressed' => $suppressed,
                'semaphore' => $this->classify($pct),
            ];
        }
        return $out;
    }

    /** Comparación histórica entre ediciones de la misma serie (o versiones si solo hay una encuesta). */
    public function historical(array $f): array
    {
        $surveyId = (int) $f['survey_id'];
        $series = $this->db->fetchValue('SELECT series_key FROM surveys WHERE id = ?', [$surveyId]);
        $surveys = $series
            ? $this->db->fetchAll(
                "SELECT s.id, s.title, p.name AS period FROM surveys s LEFT JOIN academic_periods p ON p.id = s.academic_period_id
                 WHERE s.series_key = ? AND s.deleted_at IS NULL ORDER BY COALESCE(p.start_date, s.created_at), s.id",
                [$series]
            )
            : $this->db->fetchAll('SELECT s.id, s.title, NULL AS period FROM surveys s WHERE s.id = ?', [$surveyId]);
        $categoryKeys = array_keys(array_filter($this->categoryLabels($surveyId), static fn ($k) => $k !== 'general', ARRAY_FILTER_USE_KEY));
        $k = $this->k();
        $out = [];
        foreach ($surveys as $s) {
            // Mismos filtros demográficos aplicados a cada edición; fechas y versión no aplican entre ediciones.
            $ef = array_merge($f, ['survey_id' => (int) $s['id'], 'version_id' => null, 'date_from' => null, 'date_to' => null, 'period_id' => null]);
            $total = $this->totalResponses($ef);
            $suppressed = $total < $k;
            $overall = $suppressed ? null : $this->scaleStats($ef, 'overall_satisfaction');
            $cats = [];
            foreach ($categoryKeys as $key) {
                $cats[$key] = $suppressed ? null : $this->scaleStats($ef, null, $key, true)['satisfaction_pct'];
            }
            $out[] = [
                'survey_id' => (int) $s['id'],
                'label' => $s['period'] ? $s['period'] : $s['title'],
                'title' => $s['title'],
                'total' => $suppressed ? null : $total,
                'suppressed' => $suppressed,
                'overall_pct' => $overall['satisfaction_pct'] ?? null,
                'overall_avg' => $overall['avg'] ?? null,
                'categories' => $cats,
            ];
        }
        return ['categories' => array_intersect_key($this->categoryLabels($surveyId), array_flip($categoryKeys)), 'editions' => $out];
    }

    public function suggestionsCount(array $f): int
    {
        [$where, $params] = $this->where($f);
        return (int) $this->db->fetchValue(
            "SELECT COUNT(DISTINCT r.id) FROM survey_responses r
             JOIN answers a ON a.survey_response_id = r.id
             JOIN questions q ON q.id = a.question_id
             WHERE {$where} AND q.code IN ('menu_suggestions', 'additional_suggestions') AND a.text_value IS NOT NULL AND a.text_value <> ''",
            $params
        );
    }

    /**
     * Conjunto completo de indicadores usado por el dashboard, la página de estadísticas y los reportes.
     * @return array<string, mixed>
     */
    public function dashboard(array $f): array
    {
        $k = $this->k();
        $base = [
            'filters' => $f,
            'k' => $k,
            'generated_at' => DateHelper::toLocal(gmdate('Y-m-d H:i:s'))->format('d/m/Y H:i'),
            'methodology' => $this->methodology($k),
        ];
        if (!$f['survey_id']) {
            return $base + ['state' => 'empty', 'total' => 0, 'message' => 'No existen encuestas registradas.'];
        }
        $total = $this->totalResponses($f);
        if ($total === 0) {
            return $base + ['state' => 'empty', 'total' => 0, 'message' => 'Sin datos: no existen respuestas para los filtros seleccionados.'];
        }
        if ($total < $k) {
            return $base + [
                'state' => 'suppressed',
                'total' => null,
                'message' => "Resultados ocultos por privacidad: el conjunto seleccionado tiene menos de {$k} respuestas.",
            ];
        }

        $overall = $this->scaleStats($f, 'overall_satisfaction');
        $categories = $this->categories($f);
        $ranked = array_values(array_filter($categories, static fn ($c) => $c['satisfaction_pct'] !== null));
        usort($ranked, static fn ($a, $b) => $b['satisfaction_pct'] <=> $a['satisfaction_pct']);
        $questions = $this->perQuestion($f);
        $rankedQuestions = array_values(array_filter($questions, static fn ($q) => $q['satisfaction_pct'] !== null));
        usort($rankedQuestions, static fn ($a, $b) => $a['satisfaction_pct'] <=> $b['satisfaction_pct']);
        $groups = $this->participationBy($f, 'group');
        $groupCount = static function (string $code) use ($groups): ?int {
            foreach ($groups as $g) {
                if ($g['key'] === $code) {
                    return $g['count'];
                }
            }
            return 0;
        };
        $improvements = $this->choiceDistribution($f, 'improvement_areas');
        usort($improvements['options'], static fn ($a, $b) => $b['count'] <=> $a['count']);
        $reasons = $this->choiceDistribution($f, 'non_consumption_reasons');
        usort($reasons['options'], static fn ($a, $b) => $b['count'] <=> $a['count']);
        $recommendation = $this->recommendation($f);

        return $base + [
            'state' => 'ok',
            'total' => $total,
            'kpis' => [
                'total' => $total,
                'students' => $groupCount('student'),
                'teachers' => $groupCount('teacher'),
                'administrative' => $groupCount('administrative'),
                'parents' => $groupCount('parent'),
                'overall_avg' => $overall['avg'],
                'overall_valid' => $overall['valid'],
                'satisfaction_pct' => $overall['satisfaction_pct'],
                'dissatisfaction_pct' => $overall['dissatisfaction_pct'],
                'neutral_pct' => $overall['neutral_pct'],
                'recommendation_pct' => $recommendation['recommendation_pct'],
                'recommendation_valid' => $recommendation['valid'],
                'suggestions' => $this->suggestionsCount($f),
                'best_category' => $ranked[0] ?? null,
                'worst_category' => $ranked !== [] ? $ranked[count($ranked) - 1] : null,
                'overall_semaphore' => $this->classify($overall['satisfaction_pct']),
            ],
            'overall' => $overall,
            'categories' => $categories,
            'questions' => $questions,
            'opportunities' => array_slice($rankedQuestions, 0, 5),
            'strengths' => array_slice(array_reverse($rankedQuestions), 0, 5),
            'critical' => array_values(array_filter($rankedQuestions, static fn ($q) => $q['satisfaction_pct'] < 60)),
            'participation' => [
                'group' => $groups,
                'course' => $this->participationBy($f, 'course'),
                'section' => $this->participationBy($f, 'section'),
                'frequency' => $this->participationBy($f, 'frequency'),
                'daily' => $this->daily($f),
            ],
            'comparison' => [
                'course' => $this->overallBy($f, 'course'),
                'group' => $this->overallBy($f, 'group'),
            ],
            'recommendation' => $recommendation,
            'improvements' => $improvements,
            'non_consumption' => $reasons,
            'historical' => $this->historical($f),
        ];
    }

    /** @return array<int, float> umbrales mínimos de Excelente, Muy bueno, Bueno y Requiere mejora */
    public function thresholds(): array
    {
        $t = $this->settings->get('semaphore');
        if (is_array($t) && count($t) === 4) {
            return array_map('floatval', array_values($t));
        }
        return array_map(static fn ($l) => (float) $l['min'], array_slice((array) config('surveys.semaphore'), 0, 4));
    }

    /** @return array<int, string> */
    public function methodology(int $k): array
    {
        $n = static fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
        [$t1, $t2, $t3, $t4] = $this->thresholds();
        return [
            'Satisfacción (%) = respuestas "Satisfecho" (4) y "Muy satisfecho" (5) / respuestas válidas × 100.',
            'Insatisfacción (%) = respuestas 1 y 2 / respuestas válidas × 100. Neutralidad (%) = respuestas 3 / respuestas válidas × 100.',
            'Promedio = suma de valores (1 a 5) / respuestas válidas. Es una calificación sobre 5, distinta del porcentaje de satisfacción.',
            'Respuestas válidas: se excluyen "No aplica / No puedo evaluarlo" y las preguntas omitidas por condiciones.',
            'Satisfacción por categoría: porcentaje de respuestas 4 y 5 sobre todas las respuestas válidas de las preguntas de escala de la categoría.',
            'Recomendación (%) = respuestas "Sí" / (Sí + Tal vez + No) × 100. "No puedo evaluarlo" no forma parte del denominador.',
            'Selección múltiple: el denominador es el número de participantes que respondieron la pregunta; los porcentajes pueden sumar más de 100 %.',
            "Privacidad: no se muestran resultados de conjuntos o grupos con menos de {$k} participantes (supresión de grupos pequeños).",
            "Semaforización (criterio interno, no estándar oficial): {$n($t1)}-100 % Excelente; {$n($t2)}-<{$n($t1)} % Muy bueno; {$n($t3)}-<{$n($t2)} % Bueno; {$n($t4)}-<{$n($t3)} % Requiere mejora; <{$n($t4)} % Crítico.",
            'Una encuesta anónima mediante QR no garantiza una única participación por persona.',
        ];
    }
}
