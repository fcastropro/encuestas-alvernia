<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use RuntimeException;

/**
 * Crea una encuesta completa (versión, secciones, preguntas, opciones y condiciones) a partir de un arreglo.
 * Las condiciones se expresan con códigos: ['question' => 'consumption_frequency', 'option' => 'never', 'operator' => 'not_selected'].
 */
final class SurveyDefinitionImporter
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @param array<string, mixed> $def */
    public function import(array $def, ?int $userId = null): int
    {
        return $this->db->transaction(function () use ($def, $userId): int {
            $surveyId = $this->db->insert('surveys', [
                'slug' => $def['slug'],
                'series_key' => $def['series_key'] ?? null,
                'title' => $def['title'],
                'description' => $def['description'] ?? null,
                'objective' => $def['objective'] ?? null,
                'welcome_message' => $def['welcome_message'] ?? null,
                'thank_you_message' => $def['thank_you_message'] ?? null,
                'status' => $def['status'] ?? 'draft',
                'academic_period_id' => $def['academic_period_id'] ?? null,
                'starts_at' => $def['starts_at'] ?? null,
                'ends_at' => $def['ends_at'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $published = ($def['version_status'] ?? 'published') === 'published';
            $versionId = $this->db->insert('survey_versions', [
                'survey_id' => $surveyId,
                'version_number' => 1,
                'status' => $published ? 'published' : 'draft',
                'notes' => $def['version_notes'] ?? 'Versión inicial',
                'published_at' => $published ? gmdate('Y-m-d H:i:s') : null,
                'created_by' => $userId,
            ]);
            $this->db->update('surveys', ['current_version_id' => $versionId], ['id' => $surveyId]);

            $this->importSections($versionId, $def['sections']);

            foreach ((array) ($def['settings'] ?? []) as $key => $value) {
                $this->db->insert('survey_settings', ['survey_id' => $surveyId, 'setting_key' => $key, 'setting_value' => (string) $value]);
            }
            return $surveyId;
        });
    }

    /** @param array<int, array<string, mixed>> $sections */
    public function importSections(int $versionId, array $sections): void
    {
        $questionIds = [];
        $optionIds = [];
        $pendingConditions = [];

        foreach ($sections as $sIndex => $section) {
            $sectionId = $this->db->insert('survey_sections', [
                'survey_version_id' => $versionId,
                'title' => $section['title'],
                'description' => $section['description'] ?? null,
                'category_key' => $section['category_key'] ?? null,
                'sort_order' => ($sIndex + 1) * 10,
                'is_active' => 1,
            ]);
            foreach ((array) ($section['conditions'] ?? []) as $cond) {
                $pendingConditions[] = ['section_id' => $sectionId, 'question_id' => null] + $cond;
            }

            foreach ($section['questions'] as $qIndex => $q) {
                $type = $q['type'];
                $isLikert = $type === 'likert';
                $questionId = $this->db->insert('questions', [
                    'survey_version_id' => $versionId,
                    'survey_section_id' => $sectionId,
                    'code' => $q['code'],
                    'number_label' => $q['number'] ?? null,
                    'text' => $q['text'],
                    'help_text' => $q['help'] ?? null,
                    'type' => $type,
                    'is_required' => !empty($q['required']) ? 1 : 0,
                    'is_active' => 1,
                    'allow_na' => !empty($q['allow_na']) ? 1 : 0,
                    'max_length' => $q['max_length'] ?? null,
                    'scale_min' => $isLikert ? ($q['scale_min'] ?? 1) : null,
                    'scale_max' => $isLikert ? ($q['scale_max'] ?? 5) : null,
                    'include_in_metrics' => $isLikert ? (int) ($q['metrics'] ?? 1) : 0,
                    'show_privacy_hint' => !empty($q['privacy_hint']) ? 1 : 0,
                    'sort_order' => ($qIndex + 1) * 10,
                ]);
                $questionIds[$q['code']] = $questionId;

                $options = $q['options'] ?? [];
                if ($type === 'yes_no' && $options === []) {
                    $options = [['code' => 'yes', 'label' => 'Sí'], ['code' => 'no', 'label' => 'No']];
                }
                foreach ($options as $oIndex => $opt) {
                    $optionIds[$q['code']][$opt['code']] = $this->db->insert('question_options', [
                        'question_id' => $questionId,
                        'code' => $opt['code'],
                        'label' => $opt['label'],
                        'numeric_value' => $opt['value'] ?? null,
                        'is_exclusive' => !empty($opt['exclusive']) ? 1 : 0,
                        'is_other' => !empty($opt['other']) ? 1 : 0,
                        'is_na' => !empty($opt['na']) ? 1 : 0,
                        'sort_order' => ($oIndex + 1) * 10,
                        'is_active' => 1,
                    ]);
                }
                foreach ((array) ($q['conditions'] ?? []) as $cond) {
                    $pendingConditions[] = ['section_id' => null, 'question_id' => $questionId] + $cond;
                }
            }
        }

        foreach ($pendingConditions as $cond) {
            $dependsCode = $cond['question'];
            if (!isset($questionIds[$dependsCode], $optionIds[$dependsCode][$cond['option']])) {
                throw new RuntimeException("Condición inválida: {$dependsCode}.{$cond['option']}");
            }
            $this->db->insert('question_conditions', [
                'survey_version_id' => $versionId,
                'question_id' => $cond['question_id'],
                'survey_section_id' => $cond['section_id'],
                'depends_on_question_id' => $questionIds[$dependsCode],
                'operator' => $cond['operator'] ?? 'selected',
                'option_id' => $optionIds[$dependsCode][$cond['option']],
            ]);
        }
    }
}
