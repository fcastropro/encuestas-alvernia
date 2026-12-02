<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Determina qué secciones y preguntas son visibles según las respuestas, replicando la lógica del frontend.
 * Una pregunta oculta (o de una sección oculta) se considera sin respuesta para las condiciones dependientes.
 */
final class ConditionEvaluator
{
    /**
     * @param array{sections: array<int, array<string, mixed>>} $structure
     * @param array<int, array<int, int>> $selectedOptions question_id => option_ids seleccionados
     * @return array{sections: array<int, bool>, questions: array<int, bool>}
     */
    public static function evaluate(array $structure, array $selectedOptions): array
    {
        $visibleSections = [];
        $visibleQuestions = [];
        $effective = [];

        foreach ($structure['sections'] as $section) {
            $sectionVisible = self::passes($section['conditions'] ?? [], $effective);
            $visibleSections[$section['id']] = $sectionVisible;
            foreach ($section['questions'] as $question) {
                $visible = $sectionVisible && (int) $question['is_active'] === 1 && self::passes($question['conditions'] ?? [], $effective);
                $visibleQuestions[$question['id']] = $visible;
                if ($visible && isset($selectedOptions[$question['id']])) {
                    $effective[$question['id']] = $selectedOptions[$question['id']];
                }
            }
        }
        return ['sections' => $visibleSections, 'questions' => $visibleQuestions];
    }

    /**
     * @param array<int, array<string, mixed>> $conditions
     * @param array<int, array<int, int>> $effective
     */
    private static function passes(array $conditions, array $effective): bool
    {
        foreach ($conditions as $c) {
            $selected = in_array((int) $c['option_id'], $effective[(int) $c['depends_on']] ?? [], true);
            if ($c['operator'] === 'selected' && !$selected) {
                return false;
            }
            if ($c['operator'] === 'not_selected' && $selected) {
                return false;
            }
        }
        return true;
    }
}
