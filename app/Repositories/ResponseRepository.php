<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Services\StatisticsService;

final class ResponseRepository
{
    public function __construct(
        private readonly Database $db,
        private readonly StatisticsService $stats,
    ) {
    }

    /**
     * Listado paginado de respuestas con filtros de estadísticas y búsqueda libre.
     *
     * @param array<string, mixed> $f filtros normalizados de StatisticsService
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function search(array $f, string $q = '', int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        if (!$f['survey_id']) {
            return ['rows' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage];
        }

        [$where, $params] = $this->stats->where($f);
        $cond = [$where];
        if ($q !== '') {
            $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
            $cond[] = '(r.public_id LIKE ? OR c.name LIKE ? OR cs.name LIKE ? OR r.participant_group LIKE ? OR r.consumption_frequency LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $from = 'FROM survey_responses r
                 JOIN surveys s ON s.id = r.survey_id
                 JOIN survey_versions v ON v.id = r.survey_version_id
                 LEFT JOIN courses c ON c.id = r.course_id
                 LEFT JOIN course_sections cs ON cs.id = r.course_section_id
                 WHERE ' . implode(' AND ', $cond);

        $total = (int) $this->db->fetchValue("SELECT COUNT(*) {$from}", $params);
        $offset = ($page - 1) * $perPage;
        $rows = $this->db->fetchAll(
            "SELECT r.id, r.public_id, r.submitted_at, r.participant_group, r.consumption_frequency,
                    r.course_id, r.course_section_id, r.survey_id, r.survey_version_id, r.academic_period_id,
                    s.title AS survey_title, v.version_number,
                    c.name AS course_name, cs.name AS section_name
             {$from}
             ORDER BY r.submitted_at DESC, r.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $groupLabels = $this->stats->labels((int) $f['survey_id'], 'participant_group');
        $freqLabels = $this->stats->labels((int) $f['survey_id'], 'consumption_frequency');
        foreach ($rows as &$row) {
            $row['participant_group_label'] = $groupLabels[$row['participant_group']] ?? $row['participant_group'];
            $row['frequency_label'] = $freqLabels[$row['consumption_frequency']] ?? $row['consumption_frequency'];
        }
        unset($row);

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    /** @return array<string, mixed>|null */
    public function findByPublicId(string $uuid): ?array
    {
        if (!preg_match('/^[a-f0-9-]{36}$/i', $uuid)) {
            return null;
        }
        $row = $this->db->fetch(
            'SELECT r.id, r.public_id, r.submitted_at, r.participant_group, r.consumption_frequency,
                    r.course_id, r.course_section_id, r.survey_id, r.survey_version_id, r.academic_period_id,
                    r.duration_seconds,
                    s.title AS survey_title, v.version_number,
                    c.name AS course_name, cs.name AS section_name, p.name AS period_name
             FROM survey_responses r
             JOIN surveys s ON s.id = r.survey_id
             JOIN survey_versions v ON v.id = r.survey_version_id
             LEFT JOIN courses c ON c.id = r.course_id
             LEFT JOIN course_sections cs ON cs.id = r.course_section_id
             LEFT JOIN academic_periods p ON p.id = r.academic_period_id
             WHERE r.public_id = ?',
            [$uuid]
        );
        if ($row === null) {
            return null;
        }
        $groupLabels = $this->stats->labels((int) $row['survey_id'], 'participant_group');
        $freqLabels = $this->stats->labels((int) $row['survey_id'], 'consumption_frequency');
        $row['participant_group_label'] = $groupLabels[$row['participant_group']] ?? $row['participant_group'];
        $row['frequency_label'] = $freqLabels[$row['consumption_frequency']] ?? $row['consumption_frequency'];
        return $row;
    }

    /**
     * Preguntas y respuestas de una participación (sin IP ni datos de red).
     * @return array<int, array<string, mixed>>
     */
    public function detailAnswers(int $responseId): array
    {
        $answers = $this->db->fetchAll(
            'SELECT a.id AS answer_id, a.numeric_value, a.text_value, a.is_na, a.other_text,
                    a.course_id AS answer_course_id, a.course_section_id AS answer_section_id,
                    q.id AS question_id, q.code, q.type, q.number_label, q.text AS question_text,
                    ss.title AS section_title, ss.sort_order AS section_order, q.sort_order AS question_order,
                    ac.name AS answer_course_name, acs.name AS answer_section_name
             FROM answers a
             JOIN questions q ON q.id = a.question_id
             JOIN survey_sections ss ON ss.id = q.survey_section_id
             LEFT JOIN courses ac ON ac.id = a.course_id
             LEFT JOIN course_sections acs ON acs.id = a.course_section_id
             WHERE a.survey_response_id = ?
             ORDER BY ss.sort_order, q.sort_order, a.id',
            [$responseId]
        );
        if ($answers === []) {
            return [];
        }

        $answerIds = array_map(static fn ($a) => (int) $a['answer_id'], $answers);
        $placeholders = Database::placeholders(count($answerIds));
        $optionRows = $this->db->fetchAll(
            "SELECT ao.answer_id, o.code, o.label
             FROM answer_options ao
             JOIN question_options o ON o.id = ao.option_id
             WHERE ao.answer_id IN {$placeholders}
             ORDER BY o.sort_order, o.id",
            $answerIds
        );
        $optionsByAnswer = [];
        foreach ($optionRows as $opt) {
            $optionsByAnswer[(int) $opt['answer_id']][] = [
                'code' => (string) $opt['code'],
                'label' => (string) $opt['label'],
            ];
        }

        $likert = (array) config('surveys.likert');
        $out = [];
        foreach ($answers as $a) {
            $answerId = (int) $a['answer_id'];
            $display = $this->formatAnswerDisplay($a, $optionsByAnswer[$answerId] ?? [], $likert);
            $out[] = [
                'answer_id' => $answerId,
                'question_id' => (int) $a['question_id'],
                'code' => (string) $a['code'],
                'type' => (string) $a['type'],
                'number_label' => $a['number_label'],
                'question_text' => (string) $a['question_text'],
                'section_title' => (string) $a['section_title'],
                'numeric_value' => $a['numeric_value'] !== null ? (int) $a['numeric_value'] : null,
                'text_value' => $a['text_value'],
                'other_text' => $a['other_text'],
                'is_na' => (int) $a['is_na'] === 1,
                'options' => $optionsByAnswer[$answerId] ?? [],
                'display' => $display,
            ];
        }
        return $out;
    }

    /**
     * Conteo de respuestas del mismo grupo+curso en la encuesta (privacidad k-anonimato).
     */
    public function groupCourseCount(int $surveyId, ?string $participantGroup, ?int $courseId): int
    {
        return (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM survey_responses
             WHERE survey_id = ? AND participant_group <=> ? AND course_id <=> ?',
            [$surveyId, $participantGroup, $courseId]
        );
    }

    /**
     * @param array<string, mixed> $answer
     * @param array<int, array{code:string,label:string}> $options
     * @param array<int|string, array<string, mixed>> $likert
     */
    private function formatAnswerDisplay(array $answer, array $options, array $likert): string
    {
        if ((int) $answer['is_na'] === 1) {
            return (string) config('surveys.likert_na_label', 'No aplica');
        }
        if ($options !== []) {
            $labels = array_map(static fn ($o) => $o['label'], $options);
            $text = implode(', ', $labels);
            if (!empty($answer['other_text'])) {
                $text .= ($text !== '' ? ' · ' : '') . 'Otro: ' . $answer['other_text'];
            }
            return $text;
        }
        if ($answer['type'] === 'course_section') {
            $parts = array_filter([
                $answer['answer_course_name'] ?? null,
                $answer['answer_section_name'] ?? null,
            ]);
            return $parts !== [] ? implode(' · ', $parts) : '—';
        }
        if ($answer['numeric_value'] !== null) {
            $n = (int) $answer['numeric_value'];
            $label = $likert[$n]['label'] ?? null;
            return $label ? "{$n} · {$label}" : (string) $n;
        }
        if ($answer['text_value'] !== null && $answer['text_value'] !== '') {
            return (string) $answer['text_value'];
        }
        if ($answer['other_text'] !== null && $answer['other_text'] !== '') {
            return (string) $answer['other_text'];
        }
        return '—';
    }
}
