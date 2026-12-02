<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\ValidationException;
use App\Helpers\Text;
use App\Validators\FormValidator;

/**
 * Constructor de secciones y preguntas. Todas las operaciones verifican previamente que la versión sea editable
 * (SurveyVersionService::assertEditable) y se ejecutan en transacción.
 * Regla de condiciones: un destino solo puede depender de una pregunta de selección ubicada antes que él.
 */
final class QuestionBuilderService
{
    public const CHOICE_TYPES = ['single_choice', 'multiple_choice', 'dropdown', 'yes_no'];
    public const RESERVED_CODES = ['participant_group', 'course', 'consumption_frequency', 'non_consumption_reasons', 'overall_satisfaction', 'recommendation', 'improvement_areas', 'menu_suggestions', 'additional_suggestions'];

    public function __construct(private readonly Database $db, private readonly SurveyVersionService $versions)
    {
    }

    // ------------------------------------------------------------------ Secciones

    /** @return array<string, mixed> */
    public function validateSection(array $input): array
    {
        $categories = implode(',', array_keys(self::categoryOptions()));
        return FormValidator::validate($input, [
            'title' => 'required|max:200',
            'description' => 'nullable|text|max:2000',
            'category_key' => 'nullable|in:' . $categories,
            'is_active' => 'bool',
        ], ['title' => 'Título', 'description' => 'Descripción', 'category_key' => 'Categoría']);
    }

    public function createSection(int $versionId, array $input): int
    {
        $this->versions->assertEditable($versionId);
        $data = $this->validateSection($input + ['is_active' => '1']);
        return $this->db->transaction(function () use ($versionId, $data, $input): int {
            $order = (int) $this->db->fetchValue('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM survey_sections WHERE survey_version_id = ?', [$versionId]);
            $id = $this->db->insert('survey_sections', $data + ['survey_version_id' => $versionId, 'sort_order' => $order]);
            $this->syncConditions($versionId, null, $id, (array) ($input['conditions'] ?? []));
            return $id;
        });
    }

    public function updateSection(array $section, array $input): void
    {
        $this->versions->assertEditable((int) $section['survey_version_id']);
        $data = $this->validateSection($input);
        $this->db->transaction(function () use ($section, $data, $input): void {
            $this->db->update('survey_sections', $data, ['id' => (int) $section['id']]);
            $this->syncConditions((int) $section['survey_version_id'], null, (int) $section['id'], (array) ($input['conditions'] ?? []));
        });
    }

    public function deleteSection(array $section): void
    {
        $this->versions->assertEditable((int) $section['survey_version_id']);
        $dependents = $this->db->fetchAll(
            'SELECT DISTINCT q.text FROM question_conditions c JOIN questions q ON q.id = c.depends_on_question_id
             WHERE q.survey_section_id = ? AND ((c.question_id IS NOT NULL AND c.question_id NOT IN (SELECT id FROM questions WHERE survey_section_id = ?))
                   OR (c.survey_section_id IS NOT NULL AND c.survey_section_id <> ?))',
            [(int) $section['id'], (int) $section['id'], (int) $section['id']]
        );
        if ($dependents !== []) {
            throw new ValidationException(['section' => 'Otras preguntas o secciones dependen de preguntas de esta sección: ' . implode('; ', array_map(static fn ($d) => mb_strimwidth((string) $d['text'], 0, 60, '…'), $dependents)) . '. Elimina esas condiciones primero.'], 'No se puede eliminar la sección.');
        }
        $this->db->execute('DELETE FROM survey_sections WHERE id = ?', [(int) $section['id']]);
    }

    public function moveSection(array $section, string $direction): void
    {
        $this->versions->assertEditable((int) $section['survey_version_id']);
        $this->db->transaction(function () use ($section, $direction): void {
            $ids = $this->renumber('survey_sections', 'survey_version_id = ?', [(int) $section['survey_version_id']]);
            $this->swap('survey_sections', $ids, (int) $section['id'], $direction);
            $this->assertConditionsOrder((int) $section['survey_version_id']);
        });
    }

    // ------------------------------------------------------------------ Preguntas

    public function saveQuestion(int $versionId, ?array $question, int $sectionId, array $input): int
    {
        $this->versions->assertEditable($versionId);
        $types = implode(',', array_keys((array) config('surveys.question_types')));
        $data = FormValidator::validate($input, [
            'code' => 'required|code|max:60',
            'number_label' => 'nullable|max:10',
            'text' => 'required|max:500',
            'help_text' => 'nullable|max:500',
            'type' => 'required|in:' . $types,
            'is_required' => 'bool',
            'is_active' => 'bool',
            'allow_na' => 'bool',
            'include_in_metrics' => 'bool',
            'show_privacy_hint' => 'bool',
            'max_length' => 'nullable|int|min:10|max:5000',
            'survey_section_id' => 'nullable|int',
        ], [
            'code' => 'Código', 'number_label' => 'Numeración', 'text' => 'Texto de la pregunta', 'help_text' => 'Texto de ayuda',
            'type' => 'Tipo', 'max_length' => 'Longitud máxima', 'survey_section_id' => 'Sección',
        ]);
        $errors = [];
        $targetSection = (int) ($data['survey_section_id'] ?? $sectionId);
        if (!$this->db->fetchValue('SELECT 1 FROM survey_sections WHERE id = ? AND survey_version_id = ?', [$targetSection, $versionId])) {
            $errors['survey_section_id'] = 'La sección no pertenece a esta versión.';
        }
        $dup = $this->db->fetchValue('SELECT id FROM questions WHERE survey_version_id = ? AND code = ?' . ($question ? ' AND id <> ?' : ''), $question ? [$versionId, $data['code'], (int) $question['id']] : [$versionId, $data['code']]);
        if ($dup) {
            $errors['code'] = 'Ya existe otra pregunta con ese código en esta versión.';
        }
        if ($data['type'] === 'course_section' && $data['code'] !== 'course') {
            $errors['code'] = 'La pregunta de curso y paralelo debe usar el código "course".';
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa los campos marcados.');
        }

        $isLikert = $data['type'] === 'likert';
        $isText = in_array($data['type'], ['short_text', 'long_text'], true);
        $row = [
            'survey_section_id' => $targetSection,
            'code' => $data['code'],
            'number_label' => $data['number_label'],
            'text' => $data['text'],
            'help_text' => $data['help_text'],
            'type' => $data['type'],
            'is_required' => $data['is_required'],
            'is_active' => $question ? $data['is_active'] : 1,
            'allow_na' => $isLikert ? $data['allow_na'] : 0,
            'include_in_metrics' => $isLikert ? $data['include_in_metrics'] : 0,
            'show_privacy_hint' => $isText ? $data['show_privacy_hint'] : 0,
            'max_length' => $isText ? ($data['max_length'] ?? ($data['type'] === 'short_text' ? 255 : 1000)) : null,
            'scale_min' => $isLikert ? 1 : null,
            'scale_max' => $isLikert ? 5 : null,
        ];
        $options = in_array($data['type'], self::CHOICE_TYPES, true) ? $this->normalizeOptions($data['type'], (array) ($input['options'] ?? [])) : [];

        return $this->db->transaction(function () use ($versionId, $question, $row, $options, $input): int {
            if ($question) {
                if ((int) $question['survey_section_id'] !== $row['survey_section_id']) {
                    $row['sort_order'] = (int) $this->db->fetchValue('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM questions WHERE survey_section_id = ?', [$row['survey_section_id']]);
                }
                $this->db->update('questions', $row, ['id' => (int) $question['id']]);
                $id = (int) $question['id'];
            } else {
                $row['sort_order'] = (int) $this->db->fetchValue('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM questions WHERE survey_section_id = ?', [$row['survey_section_id']]);
                $id = $this->db->insert('questions', $row + ['survey_version_id' => $versionId]);
            }
            $this->syncOptions($id, $options);
            $this->syncConditions($versionId, $id, null, (array) ($input['conditions'] ?? []));
            $this->assertConditionsOrder($versionId);
            return $id;
        });
    }

    public function deleteQuestion(array $question): void
    {
        $this->versions->assertEditable((int) $question['survey_version_id']);
        $dependents = (int) $this->db->fetchValue('SELECT COUNT(*) FROM question_conditions WHERE depends_on_question_id = ?', [(int) $question['id']]);
        if ($dependents > 0) {
            throw new ValidationException(['question' => "{$dependents} condición(es) dependen de esta pregunta. Elimínalas antes de borrar la pregunta o desactívala."], 'No se puede eliminar la pregunta.');
        }
        $this->db->execute('DELETE FROM questions WHERE id = ?', [(int) $question['id']]);
    }

    public function toggleQuestion(array $question): int
    {
        $this->versions->assertEditable((int) $question['survey_version_id']);
        $new = (int) $question['is_active'] === 1 ? 0 : 1;
        $this->db->update('questions', ['is_active' => $new], ['id' => (int) $question['id']]);
        return $new;
    }

    public function moveQuestion(array $question, string $direction): void
    {
        $this->versions->assertEditable((int) $question['survey_version_id']);
        $this->db->transaction(function () use ($question, $direction): void {
            $ids = $this->renumber('questions', 'survey_section_id = ?', [(int) $question['survey_section_id']]);
            $this->swap('questions', $ids, (int) $question['id'], $direction);
            $this->assertConditionsOrder((int) $question['survey_version_id']);
        });
    }

    // ------------------------------------------------------------------ Datos para formularios

    /** Preguntas de selección de la versión, en orden, con opciones (para construir condiciones). */
    public function conditionSources(int $versionId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT q.id, q.code, q.number_label, q.text, q.type, s.sort_order AS s_order, q.sort_order AS q_order, s.id AS section_id
             FROM questions q JOIN survey_sections s ON s.id = q.survey_section_id
             WHERE q.survey_version_id = ? AND q.type IN ('single_choice','multiple_choice','dropdown','yes_no')
             ORDER BY s.sort_order, s.id, q.sort_order, q.id",
            [$versionId]
        );
        $options = $rows === [] ? [] : $this->db->fetchAll(
            'SELECT id, question_id, label FROM question_options WHERE question_id IN ' . Database::placeholders(count($rows)) . ' ORDER BY sort_order, id',
            array_map(static fn ($r) => (int) $r['id'], $rows)
        );
        $byQ = [];
        foreach ($options as $o) {
            $byQ[(int) $o['question_id']][] = ['id' => (int) $o['id'], 'label' => $o['label']];
        }
        return array_map(static fn ($r) => [
            'id' => (int) $r['id'],
            'label' => trim(($r['number_label'] ? $r['number_label'] . '. ' : '') . $r['text']),
            'section_id' => (int) $r['section_id'],
            'position' => [(int) $r['s_order'], (int) $r['q_order']],
            'options' => $byQ[(int) $r['id']] ?? [],
        ], $rows);
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return ['productos' => 'Calidad de los productos', 'atencion' => 'Atención y servicio', 'higiene' => 'Higiene y limpieza', 'precios' => 'Precios', 'general' => 'Satisfacción general (no se promedia como categoría)'];
    }

    // ------------------------------------------------------------------ Internos

    /** @return array<int, array<string, mixed>> */
    private function normalizeOptions(string $type, array $rows): array
    {
        $clean = [];
        $codes = [];
        $errors = [];
        foreach (array_values($rows) as $i => $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = Text::clean((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            if (mb_strlen($label) > 255) {
                $errors["options.{$i}"] = 'Cada opción debe tener como máximo 255 caracteres.';
                continue;
            }
            $code = strtolower(trim((string) ($row['code'] ?? '')));
            if ($code === '') {
                $code = substr(str_replace('-', '_', Text::slug($label)), 0, 50) ?: 'opcion';
                if (!preg_match('/^[a-z]/', $code)) {
                    $code = 'op_' . $code;
                }
            }
            if (!preg_match('/^[a-z][a-z0-9_]{0,59}$/', $code)) {
                $errors["options.{$i}"] = "El código de la opción «{$label}» no es válido (minúsculas, números y guion bajo).";
                continue;
            }
            $base = $code;
            $n = 2;
            while (isset($codes[$code])) {
                $code = substr($base, 0, 55) . '_' . $n++;
            }
            $codes[$code] = true;
            $clean[] = [
                'id' => isset($row['id']) && ctype_digit((string) $row['id']) ? (int) $row['id'] : null,
                'code' => $code,
                'label' => $label,
                'is_exclusive' => $type === 'multiple_choice' && !empty($row['is_exclusive']) ? 1 : 0,
                'is_other' => in_array($type, ['single_choice', 'multiple_choice', 'dropdown'], true) && !empty($row['is_other']) ? 1 : 0,
                'is_na' => in_array($type, ['single_choice', 'dropdown'], true) && !empty($row['is_na']) ? 1 : 0,
                'is_active' => !isset($row['is_active']) || !empty($row['is_active']) ? 1 : 0,
            ];
        }
        if ($type === 'yes_no' && $clean === []) {
            $clean = [
                ['id' => null, 'code' => 'yes', 'label' => 'Sí', 'is_exclusive' => 0, 'is_other' => 0, 'is_na' => 0, 'is_active' => 1],
                ['id' => null, 'code' => 'no', 'label' => 'No', 'is_exclusive' => 0, 'is_other' => 0, 'is_na' => 0, 'is_active' => 1],
            ];
        }
        if (count(array_filter($clean, static fn ($o) => $o['is_active'] === 1)) < 2 && $errors === []) {
            $errors['options'] = 'Las preguntas de selección necesitan al menos dos opciones activas.';
        }
        if (count(array_filter($clean, static fn ($o) => $o['is_other'] === 1)) > 1) {
            $errors['options'] = 'Solo puede existir una opción «Otro» por pregunta.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa las opciones de respuesta.');
        }
        return $clean;
    }

    private function syncOptions(int $questionId, array $options): void
    {
        $existing = array_map('intval', $this->db->fetchColumn('SELECT id FROM question_options WHERE question_id = ?', [$questionId]));
        $keep = [];
        // Primero se liberan códigos para evitar choques del índice único al reordenar o renombrar.
        if ($existing !== []) {
            $this->db->execute("UPDATE question_options SET code = CONCAT('tmp_', id) WHERE question_id = ?", [$questionId]);
        }
        foreach ($options as $i => $o) {
            $row = ['code' => $o['code'], 'label' => $o['label'], 'is_exclusive' => $o['is_exclusive'], 'is_other' => $o['is_other'], 'is_na' => $o['is_na'], 'is_active' => $o['is_active'], 'sort_order' => ($i + 1) * 10];
            if ($o['id'] !== null && in_array($o['id'], $existing, true)) {
                $this->db->update('question_options', $row, ['id' => $o['id']]);
                $keep[] = $o['id'];
            } else {
                $keep[] = $this->db->insert('question_options', $row + ['question_id' => $questionId]);
            }
        }
        $remove = array_values(array_diff($existing, $keep));
        if ($remove !== []) {
            $this->db->execute('DELETE FROM question_options WHERE id IN ' . Database::placeholders(count($remove)), $remove);
        }
    }

    private function syncConditions(int $versionId, ?int $questionId, ?int $sectionId, array $rows): void
    {
        $errors = [];
        $clean = [];
        foreach (array_values($rows) as $i => $row) {
            if (!is_array($row) || empty($row['depends_on']) || empty($row['option_id'])) {
                continue;
            }
            $dependsOn = (int) $row['depends_on'];
            $optionId = (int) $row['option_id'];
            $operator = ($row['operator'] ?? 'selected') === 'not_selected' ? 'not_selected' : 'selected';
            $source = $this->db->fetch(
                "SELECT q.id FROM questions q JOIN question_options o ON o.question_id = q.id
                 WHERE q.id = ? AND o.id = ? AND q.survey_version_id = ? AND q.type IN ('single_choice','multiple_choice','dropdown','yes_no')",
                [$dependsOn, $optionId, $versionId]
            );
            if ($source === null || $dependsOn === $questionId) {
                $errors["conditions.{$i}"] = 'Una de las condiciones hace referencia a una pregunta u opción no válida.';
                continue;
            }
            $clean[$dependsOn . '|' . $optionId . '|' . $operator] = ['depends_on_question_id' => $dependsOn, 'option_id' => $optionId, 'operator' => $operator];
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa las condiciones de visualización.');
        }
        if ($questionId !== null) {
            $this->db->execute('DELETE FROM question_conditions WHERE question_id = ?', [$questionId]);
        } else {
            $this->db->execute('DELETE FROM question_conditions WHERE survey_section_id = ?', [$sectionId]);
        }
        foreach ($clean as $c) {
            $this->db->insert('question_conditions', $c + ['survey_version_id' => $versionId, 'question_id' => $questionId, 'survey_section_id' => $sectionId]);
        }
    }

    /** Verifica que cada condición dependa de una pregunta anterior a su destino. */
    public function assertConditionsOrder(int $versionId): void
    {
        $rows = $this->db->fetchAll(
            'SELECT c.id, dq.text AS depends_text, ds.sort_order AS d_s, dq.sort_order AS d_q, ds.id AS d_sid,
                    tq.text AS target_q_text, tqs.sort_order AS t_qs, tq.sort_order AS t_q, tqs.id AS t_qsid,
                    ts.title AS target_s_title, ts.sort_order AS t_s, ts.id AS t_sid
             FROM question_conditions c
             JOIN questions dq ON dq.id = c.depends_on_question_id
             JOIN survey_sections ds ON ds.id = dq.survey_section_id
             LEFT JOIN questions tq ON tq.id = c.question_id
             LEFT JOIN survey_sections tqs ON tqs.id = tq.survey_section_id
             LEFT JOIN survey_sections ts ON ts.id = c.survey_section_id
             WHERE c.survey_version_id = ?',
            [$versionId]
        );
        foreach ($rows as $r) {
            $before = $r['target_q_text'] !== null
                ? [(int) $r['d_s'], (int) $r['d_sid'], (int) $r['d_q']] < [(int) $r['t_qs'], (int) $r['t_qsid'], (int) $r['t_q']]
                : [(int) $r['d_s'], (int) $r['d_sid']] < [(int) $r['t_s'], (int) $r['t_sid']];
            if (!$before) {
                $target = $r['target_q_text'] ?? ('sección «' . $r['target_s_title'] . '»');
                throw new ValidationException(['conditions' => 'La condición de «' . mb_strimwidth((string) $target, 0, 70, '…') . '» depende de «' . mb_strimwidth((string) $r['depends_text'], 0, 70, '…') . '», que debe ubicarse antes (en una sección anterior si el destino es una sección).'], 'Orden de condiciones no válido.');
            }
        }
    }

    /** Renumera sort_order (10, 20, …) y devuelve los ids en orden. @return array<int, int> */
    private function renumber(string $table, string $where, array $params): array
    {
        Database::assertIdentifier($table);
        $ids = array_map('intval', $this->db->fetchColumn("SELECT id FROM `{$table}` WHERE {$where} ORDER BY sort_order, id", $params));
        foreach ($ids as $i => $id) {
            $this->db->execute("UPDATE `{$table}` SET sort_order = ? WHERE id = ?", [($i + 1) * 10, $id]);
        }
        return $ids;
    }

    private function swap(string $table, array $ids, int $id, string $direction): void
    {
        $pos = array_search($id, $ids, true);
        $other = $direction === 'up' ? $pos - 1 : $pos + 1;
        if ($pos === false || !isset($ids[$other])) {
            return;
        }
        $this->db->execute("UPDATE `{$table}` SET sort_order = ? WHERE id = ?", [($other + 1) * 10, $id]);
        $this->db->execute("UPDATE `{$table}` SET sort_order = ? WHERE id = ?", [($pos + 1) * 10, $ids[$other]]);
    }
}
