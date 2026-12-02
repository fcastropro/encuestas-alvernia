<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Text;

/**
 * Comentarios abiertos: consulta, revisión, clasificación, solicitudes frecuentes y exportación depurada.
 * Por privacidad no se muestran curso, paralelo ni hora exacta junto a los comentarios.
 */
final class SuggestionService
{
    private const STOPWORDS = ['de', 'la', 'que', 'el', 'en', 'y', 'a', 'los', 'del', 'se', 'las', 'por', 'un', 'para', 'con', 'no', 'una', 'su', 'al', 'lo', 'como', 'mas', 'más', 'pero', 'sus', 'le', 'ya', 'o', 'este', 'si', 'sí', 'porque', 'esta', 'entre', 'cuando', 'muy', 'sin', 'sobre', 'tambien', 'también', 'me', 'hay', 'donde', 'quien', 'desde', 'todo', 'nos', 'durante', 'todos', 'uno', 'les', 'ni', 'contra', 'otros', 'ese', 'eso', 'ante', 'ellos', 'e', 'esto', 'mi', 'antes', 'algunos', 'que', 'unos', 'yo', 'otro', 'otras', 'otra', 'tanto', 'esa', 'estos', 'mucho', 'quienes', 'nada', 'muchos', 'cual', 'poco', 'ella', 'estar', 'estas', 'algunas', 'algo', 'nosotros', 'bar', 'colegio', 'gustaria', 'gustaría', 'mejor', 'mejorar', 'deberian', 'deberían', 'seria', 'sería', 'haya', 'hubiera', 'es', 'son', 'ser', 'tener', 'tengan', 'pongan', 'poner', 'vendan', 'vender', 'productos', 'producto', 'comida', 'alimentos', 'menu', 'menú', 'etc', 'bien', 'buen', 'buena', 'buenas', 'buenos'];

    public function __construct(private readonly Database $db, private readonly StatisticsService $stats)
    {
    }

    /**
     * @param array<string, mixed> $f filtros normalizados de StatisticsService
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public function search(array $f, string $status = '', string $category = '', string $search = '', string $questionCode = '', int $page = 1, int $perPage = 25): array
    {
        if (!$f['survey_id']) {
            return ['rows' => [], 'total' => 0];
        }
        [$where, $params] = $this->stats->where($f);
        $cond = ["{$where}", "((q.type IN ('short_text','long_text') AND a.text_value IS NOT NULL AND a.text_value <> '') OR (a.other_text IS NOT NULL AND a.other_text <> ''))"];
        if (in_array($status, ['pending', 'reviewed', 'discarded'], true)) {
            $cond[] = "COALESCE(sr.status, 'pending') = ?";
            $params[] = $status;
        }
        if ($category !== '' && array_key_exists($category, (array) config('surveys.suggestion_categories'))) {
            $cond[] = 'sr.category = ?';
            $params[] = $category;
        }
        if ($search !== '') {
            $cond[] = '(a.text_value LIKE ? OR a.other_text LIKE ?)';
            $like = '%' . addcslashes(mb_substr($search, 0, 100), '%_\\') . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($questionCode !== '' && preg_match('/^[a-z0-9_]+$/', $questionCode)) {
            $cond[] = 'q.code = ?';
            $params[] = $questionCode;
        }
        $from = 'FROM answers a
                 JOIN survey_responses r ON r.id = a.survey_response_id
                 JOIN questions q ON q.id = a.question_id
                 LEFT JOIN suggestion_reviews sr ON sr.answer_id = a.id
                 LEFT JOIN users u ON u.id = sr.reviewed_by
                 WHERE ' . implode(' AND ', $cond);
        $total = (int) $this->db->fetchValue("SELECT COUNT(*) {$from}", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->db->fetchAll(
            "SELECT a.id AS answer_id, a.text_value, a.other_text, q.code AS question_code, q.number_label, q.text AS question_text,
                    r.participant_group, DATE(r.submitted_at) AS submitted_date, r.submitted_at,
                    COALESCE(sr.status, 'pending') AS status, sr.category, sr.sanitized_text, sr.admin_note, sr.reviewed_at, u.name AS reviewer
             {$from} ORDER BY r.submitted_at DESC, a.id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public function review(int $answerId, string $status, ?string $category, ?string $sanitized, ?string $note, int $userId): void
    {
        $sanitized = $sanitized !== null ? Text::clean($sanitized) : null;
        $this->db->execute(
            'INSERT INTO suggestion_reviews (answer_id, status, category, sanitized_text, admin_note, reviewed_by, reviewed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), category = VALUES(category), sanitized_text = VALUES(sanitized_text),
                 admin_note = VALUES(admin_note), reviewed_by = VALUES(reviewed_by), reviewed_at = VALUES(reviewed_at)',
            [$answerId, $status, $category ?: null, $sanitized ?: null, $note ? mb_substr(Text::clean($note), 0, 500) : null, $userId, gmdate('Y-m-d H:i:s')]
        );
    }

    public function answerExists(int $answerId): bool
    {
        return (bool) $this->db->fetchValue(
            "SELECT 1 FROM answers a JOIN questions q ON q.id = a.question_id
             WHERE a.id = ? AND ((q.type IN ('short_text','long_text') AND a.text_value IS NOT NULL) OR a.other_text IS NOT NULL)",
            [$answerId]
        );
    }

    /**
     * Términos más frecuentes en solicitudes de productos (pregunta menu_suggestions), contados por participante.
     * @return array<int, array{term: string, count: int}>
     */
    public function frequentTerms(array $f, int $limit = 20): array
    {
        if (!$f['survey_id'] || $this->stats->totalResponses($f) < $this->stats->k()) {
            return [];
        }
        [$where, $params] = $this->stats->where($f);
        $texts = $this->db->fetchColumn(
            "SELECT a.text_value FROM answers a JOIN survey_responses r ON r.id = a.survey_response_id JOIN questions q ON q.id = a.question_id
             WHERE {$where} AND q.code = 'menu_suggestions' AND a.text_value IS NOT NULL AND a.text_value <> ''",
            $params
        );
        $counts = [];
        foreach ($texts as $text) {
            $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $text)) ?: [];
            $unique = [];
            foreach ($words as $w) {
                if (mb_strlen($w) < 3 || in_array($w, self::STOPWORDS, true) || ctype_digit($w)) {
                    continue;
                }
                $unique[$w] = true;
            }
            foreach (array_keys($unique) as $w) {
                $counts[$w] = ($counts[$w] ?? 0) + 1;
            }
        }
        // Un término mencionado por una sola persona no se considera solicitud frecuente.
        $counts = array_filter($counts, static fn ($c) => $c >= 2);
        arsort($counts);
        $out = [];
        foreach (array_slice($counts, 0, $limit, true) as $term => $count) {
            $out[] = ['term' => (string) $term, 'count' => $count];
        }
        return $out;
    }

    /**
     * Sugerencias revisadas para reportes/exportación: solo texto depurado (o enmascarado automáticamente).
     * @return array<int, array<string, mixed>>
     */
    public function reviewedForExport(array $f, int $limit = 500): array
    {
        if (!$f['survey_id'] || $this->stats->totalResponses($f) < $this->stats->k()) {
            return [];
        }
        [$where, $params] = $this->stats->where($f);
        $rows = $this->db->fetchAll(
            "SELECT q.number_label, q.text AS question_text, sr.category, sr.sanitized_text, a.text_value, a.other_text,
                    DATE(r.submitted_at) AS submitted_date, sr.reviewed_at
             FROM suggestion_reviews sr
             JOIN answers a ON a.id = sr.answer_id
             JOIN survey_responses r ON r.id = a.survey_response_id
             JOIN questions q ON q.id = a.question_id
             WHERE {$where} AND sr.status = 'reviewed'
             ORDER BY sr.category, r.submitted_at DESC LIMIT {$limit}",
            $params
        );
        $categories = (array) config('surveys.suggestion_categories');
        return array_map(static fn ($r) => [
            'question' => trim(($r['number_label'] ? $r['number_label'] . '. ' : '') . $r['question_text']),
            'category' => $categories[$r['category']] ?? 'Sin clasificar',
            'text' => $r['sanitized_text'] ?: Text::redactPersonalData((string) ($r['text_value'] ?: $r['other_text'])),
            'date' => $r['submitted_date'],
        ], $rows);
    }
}
