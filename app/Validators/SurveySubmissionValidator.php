<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Exceptions\ValidationException;
use App\Services\ConditionEvaluator;
use App\Helpers\Text;

/**
 * Valida un envío contra la estructura de la versión publicada. Solo se aceptan opciones de la propia pregunta,
 * valores de escala dentro del rango y cursos/paralelos activos. Las preguntas ocultas por condiciones se descartan.
 */
final class SurveySubmissionValidator
{
    private const DEFAULT_SHORT = 255;
    private const DEFAULT_LONG = 1000;
    private const OTHER_MAX = 255;

    /**
     * @param array{sections: array<int, array<string, mixed>>, questions: array<int, array<string, mixed>>} $structure
     * @param array<string|int, mixed> $input question_id => valor
     * @param array<int, array{id:int, sections: array<int, array{id:int}>}> $courses cursos activos con paralelos
     * @return array<int, array{question_id:int, code:string, type:string, numeric_value:?int, text_value:?string, is_na:int, other_text:?string, course_id:?int, course_section_id:?int, option_ids: array<int,int>, option_codes: array<int,string>}>
     */
    public static function validate(array $structure, array $input, array $courses): array
    {
        $questions = $structure['questions'];

        // 1) Opciones seleccionadas (para evaluar condiciones) a partir de la entrada cruda.
        $selected = [];
        foreach ($questions as $qid => $q) {
            $raw = $input[(string) $qid] ?? $input[$qid] ?? null;
            if (!is_array($raw)) {
                continue;
            }
            $validIds = array_column($q['options'], 'id');
            if (in_array($q['type'], ['single_choice', 'dropdown', 'yes_no'], true) && isset($raw['option']) && self::isInt($raw['option'])) {
                $id = (int) $raw['option'];
                if (in_array($id, $validIds, true)) {
                    $selected[$qid] = [$id];
                }
            } elseif ($q['type'] === 'multiple_choice' && isset($raw['options']) && is_array($raw['options'])) {
                $ids = array_values(array_unique(array_map('intval', array_filter($raw['options'], [self::class, 'isInt']))));
                $selected[$qid] = array_values(array_intersect($ids, $validIds));
            }
        }

        $visibility = ConditionEvaluator::evaluate($structure, $selected);
        $errors = [];
        $answers = [];
        $coursesById = [];
        foreach ($courses as $c) {
            $coursesById[$c['id']] = $c;
        }

        foreach ($questions as $qid => $q) {
            if (empty($visibility['questions'][$qid])) {
                continue; // Oculta por condición: no se valida ni se almacena.
            }
            $raw = $input[(string) $qid] ?? $input[$qid] ?? null;
            $raw = is_array($raw) ? $raw : [];
            $required = (int) $q['is_required'] === 1;
            $answer = [
                'question_id' => (int) $qid, 'code' => (string) $q['code'], 'type' => (string) $q['type'],
                'numeric_value' => null, 'text_value' => null, 'is_na' => 0, 'other_text' => null,
                'course_id' => null, 'course_section_id' => null, 'option_ids' => [], 'option_codes' => [],
            ];
            $optionsById = [];
            foreach ($q['options'] as $o) {
                $optionsById[$o['id']] = $o;
            }
            $key = (string) $qid;

            switch ($q['type']) {
                case 'single_choice':
                case 'dropdown':
                case 'yes_no':
                    if (!isset($raw['option']) || $raw['option'] === '' || $raw['option'] === null) {
                        if ($required) {
                            $errors[$key] = 'Selecciona una opción.';
                        }
                        continue 2;
                    }
                    if (!self::isInt($raw['option']) || !isset($optionsById[(int) $raw['option']])) {
                        $errors[$key] = 'La opción seleccionada no es válida.';
                        continue 2;
                    }
                    $opt = $optionsById[(int) $raw['option']];
                    $answer['option_ids'] = [$opt['id']];
                    $answer['option_codes'] = [$opt['code']];
                    $answer['is_na'] = (int) $opt['is_na'];
                    if ($opt['is_other']) {
                        $answer['other_text'] = self::cleanText($raw['other'] ?? null, self::OTHER_MAX, $errors, $key);
                    }
                    break;

                case 'multiple_choice':
                    $ids = isset($raw['options']) && is_array($raw['options']) ? $raw['options'] : [];
                    if ($ids === []) {
                        if ($required) {
                            $errors[$key] = 'Selecciona al menos una opción.';
                        }
                        continue 2;
                    }
                    $clean = [];
                    foreach ($ids as $id) {
                        if (!self::isInt($id) || !isset($optionsById[(int) $id])) {
                            $errors[$key] = 'Una de las opciones seleccionadas no es válida.';
                            continue 3;
                        }
                        $clean[(int) $id] = $optionsById[(int) $id];
                    }
                    $exclusive = array_filter($clean, static fn ($o) => $o['is_exclusive'] === 1);
                    if ($exclusive !== [] && count($clean) > 1) {
                        $label = reset($exclusive)['label'];
                        $errors[$key] = "La opción \"{$label}\" no puede combinarse con otras.";
                        continue 2;
                    }
                    $answer['option_ids'] = array_keys($clean);
                    $answer['option_codes'] = array_values(array_map(static fn ($o) => $o['code'], $clean));
                    if (array_filter($clean, static fn ($o) => $o['is_other'] === 1) !== []) {
                        $answer['other_text'] = self::cleanText($raw['other'] ?? null, self::OTHER_MAX, $errors, $key);
                    }
                    break;

                case 'likert':
                    $na = !empty($raw['na']) && filter_var($raw['na'], FILTER_VALIDATE_BOOLEAN);
                    $hasValue = isset($raw['value']) && $raw['value'] !== '' && $raw['value'] !== null;
                    if ($na) {
                        if (!(int) $q['allow_na']) {
                            $errors[$key] = 'Esta pregunta no admite "No aplica".';
                            continue 2;
                        }
                        if ($hasValue) {
                            $errors[$key] = 'Selecciona una calificación o "No aplica", no ambas.';
                            continue 2;
                        }
                        $answer['is_na'] = 1;
                        break;
                    }
                    if (!$hasValue) {
                        if ($required) {
                            $errors[$key] = 'Selecciona una calificación.';
                        }
                        continue 2;
                    }
                    $min = $q['scale_min'] ?? 1;
                    $max = $q['scale_max'] ?? 5;
                    if (!self::isInt($raw['value']) || (int) $raw['value'] < $min || (int) $raw['value'] > $max) {
                        $errors[$key] = "La calificación debe estar entre {$min} y {$max}.";
                        continue 2;
                    }
                    $answer['numeric_value'] = (int) $raw['value'];
                    break;

                case 'short_text':
                case 'long_text':
                    $max = $q['max_length'] ?? ($q['type'] === 'short_text' ? self::DEFAULT_SHORT : self::DEFAULT_LONG);
                    $text = self::cleanText($raw['text'] ?? null, $max, $errors, $key);
                    if ($text === null) {
                        if ($required && !isset($errors[$key])) {
                            $errors[$key] = 'Esta pregunta es obligatoria.';
                        }
                        continue 2;
                    }
                    $answer['text_value'] = $text;
                    break;

                case 'course_section':
                    $courseId = isset($raw['course']) && self::isInt($raw['course']) ? (int) $raw['course'] : null;
                    $sectionId = isset($raw['section']) && self::isInt($raw['section']) ? (int) $raw['section'] : null;
                    if ($courseId === null) {
                        if ($required && $coursesById !== []) {
                            $errors[$key] = 'Selecciona tu curso.';
                        }
                        continue 2;
                    }
                    if (!isset($coursesById[$courseId])) {
                        $errors[$key] = 'El curso seleccionado no es válido.';
                        continue 2;
                    }
                    $sectionIds = array_column($coursesById[$courseId]['sections'], 'id');
                    if ($sectionId === null && $sectionIds !== [] && $required) {
                        $errors[$key] = 'Selecciona tu paralelo.';
                        continue 2;
                    }
                    if ($sectionId !== null && !in_array($sectionId, $sectionIds, true)) {
                        $errors[$key] = 'El paralelo seleccionado no corresponde al curso.';
                        continue 2;
                    }
                    $answer['course_id'] = $courseId;
                    $answer['course_section_id'] = $sectionId;
                    break;

                default:
                    continue 2;
            }
            $answers[(int) $qid] = $answer;
        }

        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa las preguntas marcadas antes de enviar.');
        }
        return $answers;
    }

    /** @param array<string, string> $errors */
    private static function cleanText(mixed $value, int $max, array &$errors, string $key): ?string
    {
        if ($value === null || !is_scalar($value)) {
            return null;
        }
        $text = Text::clean((string) $value);
        if ($text === '') {
            return null;
        }
        if (mb_strlen($text) > $max) {
            $errors[$key] = "El texto no debe superar {$max} caracteres.";
            return null;
        }
        return $text;
    }

    private static function isInt(mixed $value): bool
    {
        return is_int($value) || (is_string($value) && ctype_digit($value));
    }
}
