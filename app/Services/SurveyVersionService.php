<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\HttpException;

/**
 * Versionado de encuestas.
 *  - Una versión en borrador se edita libremente.
 *  - Una versión publicada sin respuestas puede corregirse directamente (los cambios se ven en línea de inmediato).
 *  - Una versión publicada con respuestas, o retirada, es inmutable: los cambios requieren crear una nueva versión.
 */
final class SurveyVersionService
{
    public function __construct(private readonly Database $db)
    {
    }

    /** Versión que debe abrirse en el editor: el borrador más reciente o, si no existe, la versión vigente. */
    public function defaultVersionId(array $survey): ?int
    {
        $draft = $this->db->fetchValue("SELECT id FROM survey_versions WHERE survey_id = ? AND status = 'draft' ORDER BY version_number DESC LIMIT 1", [(int) $survey['id']]);
        if ($draft) {
            return (int) $draft;
        }
        return $survey['current_version_id'] ? (int) $survey['current_version_id'] : null;
    }

    /** @return array{editable: bool, reason: ?string, responses: int} */
    public function editability(array $version): array
    {
        $responses = (int) $this->db->fetchValue('SELECT COUNT(*) FROM survey_responses WHERE survey_version_id = ?', [(int) $version['id']]);
        if ($version['status'] === 'retired') {
            return ['editable' => false, 'reason' => 'Esta versión fue reemplazada y es de solo lectura.', 'responses' => $responses];
        }
        if ($version['status'] === 'published' && $responses > 0) {
            return ['editable' => false, 'reason' => "La versión publicada tiene {$responses} respuesta(s) y no puede modificarse. Crea una nueva versión para hacer cambios.", 'responses' => $responses];
        }
        return ['editable' => true, 'reason' => null, 'responses' => $responses];
    }

    /** @return array<string, mixed> versión editable o excepción 409 */
    public function assertEditable(int $versionId): array
    {
        $version = $this->db->fetch('SELECT * FROM survey_versions WHERE id = ?', [$versionId]);
        if ($version === null) {
            throw new HttpException(404, 'Versión no encontrada.');
        }
        $state = $this->editability($version);
        if (!$state['editable']) {
            throw new HttpException(409, (string) $state['reason']);
        }
        return $version;
    }

    /** Crea una nueva versión en borrador copiando la estructura de la versión vigente (o la indicada). */
    public function createDraft(array $survey, ?int $fromVersionId, ?int $userId, ?string $notes = null): int
    {
        $surveyId = (int) $survey['id'];
        if ($this->db->fetchValue("SELECT 1 FROM survey_versions WHERE survey_id = ? AND status = 'draft'", [$surveyId])) {
            throw new HttpException(409, 'Ya existe una versión en borrador. Edítala o publícala antes de crear otra.');
        }
        return $this->db->transaction(function () use ($surveyId, $fromVersionId, $userId, $notes): int {
            $next = (int) $this->db->fetchValue('SELECT COALESCE(MAX(version_number), 0) + 1 FROM survey_versions WHERE survey_id = ?', [$surveyId]);
            $versionId = $this->db->insert('survey_versions', [
                'survey_id' => $surveyId,
                'version_number' => $next,
                'status' => 'draft',
                'notes' => $notes ? mb_substr($notes, 0, 255) : null,
                'created_by' => $userId,
            ]);
            if ($fromVersionId) {
                $this->copyStructure($fromVersionId, $versionId);
            }
            return $versionId;
        });
    }

    /** Publica una versión en borrador: la anterior pasa a retirada y la nueva queda vigente. */
    public function publish(array $survey, int $versionId): void
    {
        $version = $this->db->fetch('SELECT * FROM survey_versions WHERE id = ? AND survey_id = ?', [$versionId, (int) $survey['id']]);
        if ($version === null) {
            throw new HttpException(404, 'Versión no encontrada.');
        }
        if ($version['status'] !== 'draft') {
            throw new HttpException(409, 'Solo se pueden publicar versiones en borrador.');
        }
        $problems = $this->validateStructure($versionId);
        if ($problems !== []) {
            throw new HttpException(422, 'No se puede publicar: ' . implode(' ', $problems));
        }
        $this->db->transaction(function () use ($survey, $versionId): void {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->execute("UPDATE survey_versions SET status = 'retired' WHERE survey_id = ? AND status = 'published'", [(int) $survey['id']]);
            $this->db->execute("UPDATE survey_versions SET status = 'published', published_at = ? WHERE id = ?", [$now, $versionId]);
            $this->db->execute('UPDATE surveys SET current_version_id = ? WHERE id = ?', [$versionId, (int) $survey['id']]);
        });
    }

    /** @return array<int, string> problemas que impiden publicar */
    public function validateStructure(int $versionId): array
    {
        $problems = [];
        $questions = $this->db->fetchAll(
            'SELECT q.id, q.code, q.type, q.number_label, q.text,
                    (SELECT COUNT(*) FROM question_options o WHERE o.question_id = q.id AND o.is_active = 1) AS options
             FROM questions q JOIN survey_sections s ON s.id = q.survey_section_id
             WHERE q.survey_version_id = ? AND q.is_active = 1 AND s.is_active = 1',
            [$versionId]
        );
        if ($questions === []) {
            $problems[] = 'La versión no tiene preguntas activas.';
        }
        foreach ($questions as $q) {
            if (in_array($q['type'], ['single_choice', 'multiple_choice', 'dropdown', 'yes_no'], true) && (int) $q['options'] < 2) {
                $problems[] = 'La pregunta "' . mb_strimwidth((string) $q['text'], 0, 60, '…') . '" necesita al menos dos opciones activas.';
            }
        }
        return $problems;
    }

    /** Copia secciones, preguntas, opciones y condiciones de una versión a otra, remapeando identificadores. */
    public function copyStructure(int $fromVersionId, int $toVersionId): void
    {
        $sectionMap = [];
        $questionMap = [];
        $optionMap = [];
        foreach ($this->db->fetchAll('SELECT * FROM survey_sections WHERE survey_version_id = ? ORDER BY sort_order, id', [$fromVersionId]) as $s) {
            $sectionMap[(int) $s['id']] = $this->db->insert('survey_sections', [
                'survey_version_id' => $toVersionId,
                'title' => $s['title'],
                'description' => $s['description'],
                'category_key' => $s['category_key'],
                'sort_order' => (int) $s['sort_order'],
                'is_active' => (int) $s['is_active'],
            ]);
        }
        foreach ($this->db->fetchAll('SELECT * FROM questions WHERE survey_version_id = ? ORDER BY sort_order, id', [$fromVersionId]) as $q) {
            $questionMap[(int) $q['id']] = $this->db->insert('questions', [
                'survey_version_id' => $toVersionId,
                'survey_section_id' => $sectionMap[(int) $q['survey_section_id']],
                'code' => $q['code'],
                'number_label' => $q['number_label'],
                'text' => $q['text'],
                'help_text' => $q['help_text'],
                'type' => $q['type'],
                'is_required' => (int) $q['is_required'],
                'is_active' => (int) $q['is_active'],
                'allow_na' => (int) $q['allow_na'],
                'max_length' => $q['max_length'],
                'scale_min' => $q['scale_min'],
                'scale_max' => $q['scale_max'],
                'include_in_metrics' => (int) $q['include_in_metrics'],
                'show_privacy_hint' => (int) $q['show_privacy_hint'],
                'sort_order' => (int) $q['sort_order'],
            ]);
        }
        if ($questionMap !== []) {
            $ids = array_keys($questionMap);
            $options = $this->db->fetchAll(
                'SELECT * FROM question_options WHERE question_id IN ' . Database::placeholders(count($ids)) . ' ORDER BY question_id, sort_order, id',
                $ids
            );
            foreach ($options as $o) {
                $optionMap[(int) $o['id']] = $this->db->insert('question_options', [
                    'question_id' => $questionMap[(int) $o['question_id']],
                    'code' => $o['code'],
                    'label' => $o['label'],
                    'numeric_value' => $o['numeric_value'],
                    'is_exclusive' => (int) $o['is_exclusive'],
                    'is_other' => (int) $o['is_other'],
                    'is_na' => (int) $o['is_na'],
                    'sort_order' => (int) $o['sort_order'],
                    'is_active' => (int) $o['is_active'],
                ]);
            }
        }
        foreach ($this->db->fetchAll('SELECT * FROM question_conditions WHERE survey_version_id = ? ORDER BY id', [$fromVersionId]) as $c) {
            $this->db->insert('question_conditions', [
                'survey_version_id' => $toVersionId,
                'question_id' => $c['question_id'] !== null ? $questionMap[(int) $c['question_id']] : null,
                'survey_section_id' => $c['survey_section_id'] !== null ? $sectionMap[(int) $c['survey_section_id']] : null,
                'depends_on_question_id' => $questionMap[(int) $c['depends_on_question_id']],
                'operator' => $c['operator'],
                'option_id' => $optionMap[(int) $c['option_id']],
            ]);
        }
    }

    /** Duplica una encuesta completa como borrador (misma serie para comparación histórica). */
    public function duplicateSurvey(array $survey, ?int $userId): int
    {
        return $this->db->transaction(function () use ($survey, $userId): int {
            $base = mb_substr((string) $survey['slug'], 0, 100) . '-copia';
            $slug = $base;
            $n = 2;
            while ($this->db->fetchValue('SELECT 1 FROM surveys WHERE slug = ?', [$slug])) {
                $slug = $base . '-' . $n++;
            }
            $newId = $this->db->insert('surveys', [
                'slug' => $slug,
                'series_key' => $survey['series_key'],
                'title' => mb_substr($survey['title'] . ' (copia)', 0, 200),
                'description' => $survey['description'],
                'objective' => $survey['objective'],
                'welcome_message' => $survey['welcome_message'],
                'thank_you_message' => $survey['thank_you_message'],
                'status' => 'draft',
                'academic_period_id' => $survey['academic_period_id'],
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
            $versionId = $this->db->insert('survey_versions', ['survey_id' => $newId, 'version_number' => 1, 'status' => 'draft', 'notes' => 'Copia de la encuesta #' . $survey['id'], 'created_by' => $userId]);
            $source = $survey['current_version_id'] ?: $this->db->fetchValue('SELECT id FROM survey_versions WHERE survey_id = ? ORDER BY version_number DESC LIMIT 1', [(int) $survey['id']]);
            if ($source) {
                $this->copyStructure((int) $source, $versionId);
            }
            foreach ($this->db->fetchAll('SELECT setting_key, setting_value FROM survey_settings WHERE survey_id = ?', [(int) $survey['id']]) as $s) {
                $this->db->insert('survey_settings', ['survey_id' => $newId, 'setting_key' => $s['setting_key'], 'setting_value' => $s['setting_value']]);
            }
            return $newId;
        });
    }
}
