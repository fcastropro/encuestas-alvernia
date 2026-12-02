<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class SurveyRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetch('SELECT * FROM surveys WHERE slug = ? AND deleted_at IS NULL', [$slug]);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM surveys WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    public function findVersion(int $versionId): ?array
    {
        return $this->db->fetch('SELECT * FROM survey_versions WHERE id = ?', [$versionId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function versions(int $surveyId): array
    {
        return $this->db->fetchAll(
            'SELECT v.*, (SELECT COUNT(*) FROM survey_responses r WHERE r.survey_version_id = v.id) AS responses_count,
                    (SELECT COUNT(*) FROM questions q WHERE q.survey_version_id = v.id) AS questions_count
             FROM survey_versions v WHERE v.survey_id = ? ORDER BY v.version_number DESC',
            [$surveyId]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function all(bool $includeArchived = true): array
    {
        $sql = 'SELECT s.*, v.version_number, v.status AS version_status, p.name AS period_name,
                       (SELECT COUNT(*) FROM survey_responses r WHERE r.survey_id = s.id) AS responses_count
                FROM surveys s
                LEFT JOIN survey_versions v ON v.id = s.current_version_id
                LEFT JOIN academic_periods p ON p.id = s.academic_period_id
                WHERE s.deleted_at IS NULL' . ($includeArchived ? '' : " AND s.status <> 'archived'") . '
                ORDER BY FIELD(s.status, "active", "scheduled", "draft", "closed", "archived"), s.created_at DESC';
        return $this->db->fetchAll($sql);
    }

    /** @return array<int, array<string, mixed>> Encuestas visibles públicamente (activas o programadas ya iniciadas). */
    public function publicActive(): array
    {
        $now = gmdate('Y-m-d H:i:s');
        return $this->db->fetchAll(
            "SELECT id, slug, title, description, ends_at FROM surveys
             WHERE deleted_at IS NULL AND current_version_id IS NOT NULL
               AND (status = 'active' OR (status = 'scheduled' AND starts_at IS NOT NULL AND starts_at <= ?))
               AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?)
             ORDER BY created_at DESC",
            [$now, $now, $now]
        );
    }

    public function responsesCount(int $surveyId, ?int $versionId = null): int
    {
        if ($versionId !== null) {
            return (int) $this->db->fetchValue('SELECT COUNT(*) FROM survey_responses WHERE survey_version_id = ?', [$versionId]);
        }
        return (int) $this->db->fetchValue('SELECT COUNT(*) FROM survey_responses WHERE survey_id = ?', [$surveyId]);
    }

    /**
     * Estructura completa de una versión: secciones > preguntas > opciones, con condiciones.
     * @return array{sections: array<int, array<string, mixed>>, questions: array<int, array<string, mixed>>}
     */
    public function structure(int $versionId, bool $activeOnly = true): array
    {
        $active = $activeOnly ? ' AND is_active = 1' : '';
        $sections = $this->db->fetchAll(
            "SELECT * FROM survey_sections WHERE survey_version_id = ?{$active} ORDER BY sort_order, id",
            [$versionId]
        );
        $questions = $this->db->fetchAll(
            "SELECT * FROM questions WHERE survey_version_id = ?{$active} ORDER BY sort_order, id",
            [$versionId]
        );
        $options = $this->db->fetchAll(
            "SELECT o.* FROM question_options o JOIN questions q ON q.id = o.question_id
             WHERE q.survey_version_id = ?" . ($activeOnly ? ' AND o.is_active = 1' : '') . ' ORDER BY o.sort_order, o.id',
            [$versionId]
        );
        $conditions = $this->db->fetchAll(
            'SELECT c.*, o.label AS option_label, dq.text AS depends_text, dq.number_label AS depends_number
             FROM question_conditions c
             JOIN question_options o ON o.id = c.option_id
             JOIN questions dq ON dq.id = c.depends_on_question_id
             WHERE c.survey_version_id = ? ORDER BY c.id',
            [$versionId]
        );

        $optionsByQuestion = [];
        foreach ($options as $o) {
            $optionsByQuestion[(int) $o['question_id']][] = self::castOption($o);
        }
        $qConditions = [];
        $sConditions = [];
        foreach ($conditions as $c) {
            $cond = [
                'id' => (int) $c['id'],
                'depends_on' => (int) $c['depends_on_question_id'],
                'operator' => $c['operator'],
                'option_id' => (int) $c['option_id'],
                'option_label' => $c['option_label'],
                'depends_text' => $c['depends_text'],
                'depends_number' => $c['depends_number'],
            ];
            if ($c['question_id'] !== null) {
                $qConditions[(int) $c['question_id']][] = $cond;
            } elseif ($c['survey_section_id'] !== null) {
                $sConditions[(int) $c['survey_section_id']][] = $cond;
            }
        }

        $flat = [];
        $bySection = [];
        foreach ($questions as $q) {
            $q = self::castQuestion($q);
            $q['options'] = $optionsByQuestion[$q['id']] ?? [];
            $q['conditions'] = $qConditions[$q['id']] ?? [];
            $flat[$q['id']] = $q;
            $bySection[$q['survey_section_id']][] = $q;
        }
        $result = [];
        foreach ($sections as $s) {
            $sid = (int) $s['id'];
            $result[] = [
                'id' => $sid,
                'title' => $s['title'],
                'description' => $s['description'],
                'category_key' => $s['category_key'],
                'sort_order' => (int) $s['sort_order'],
                'is_active' => (int) $s['is_active'],
                'conditions' => $sConditions[$sid] ?? [],
                'questions' => $bySection[$sid] ?? [],
            ];
        }
        // Las preguntas de secciones inactivas no forman parte del formulario.
        $activeSectionIds = array_column($result, 'id');
        $flat = array_filter($flat, static fn ($q) => in_array($q['survey_section_id'], $activeSectionIds, true));
        return ['sections' => $result, 'questions' => $flat];
    }

    /** @param array<string, mixed> $q */
    private static function castQuestion(array $q): array
    {
        foreach (['id', 'survey_version_id', 'survey_section_id', 'is_required', 'is_active', 'allow_na', 'include_in_metrics', 'show_privacy_hint', 'sort_order'] as $k) {
            $q[$k] = (int) $q[$k];
        }
        foreach (['max_length', 'scale_min', 'scale_max'] as $k) {
            $q[$k] = $q[$k] !== null ? (int) $q[$k] : null;
        }
        return $q;
    }

    /** @param array<string, mixed> $o */
    private static function castOption(array $o): array
    {
        foreach (['id', 'question_id', 'is_exclusive', 'is_other', 'is_na', 'sort_order', 'is_active'] as $k) {
            $o[$k] = (int) $o[$k];
        }
        $o['numeric_value'] = $o['numeric_value'] !== null ? (int) $o['numeric_value'] : null;
        return $o;
    }

    public function getSetting(int $surveyId, string $key, ?string $default = null): ?string
    {
        $value = $this->db->fetchValue('SELECT setting_value FROM survey_settings WHERE survey_id = ? AND setting_key = ?', [$surveyId, $key]);
        return $value !== null ? (string) $value : $default;
    }
}
