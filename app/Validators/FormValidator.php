<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Exceptions\ValidationException;
use App\Helpers\DateHelper;
use App\Helpers\Text;

/**
 * Validación de formularios administrativos. Reglas separadas por "|":
 * required, nullable, string, text, int, min:N, max:N, between:A,B, in:a,b, slug, code, hex, date, datetime, bool.
 * Devuelve los datos normalizados (texto limpio, enteros, fechas locales convertidas a UTC con "datetime").
 */
final class FormValidator
{
    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     * @return array<string, mixed>
     */
    public static function validate(array $input, array $rules, array $labels = []): array
    {
        $errors = [];
        $data = [];
        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? $field;
            $rules_ = explode('|', $ruleString);
            $raw = $input[$field] ?? null;
            if (in_array('bool', $rules_, true)) {
                $data[$field] = !empty($raw) && $raw !== '0' ? 1 : 0;
                continue;
            }
            $value = is_scalar($raw) ? trim((string) $raw) : ($raw === null ? '' : null);
            if ($value === null) {
                $errors[$field] = "El campo {$label} no es válido.";
                continue;
            }
            if ($value === '') {
                if (in_array('required', $rules_, true)) {
                    $errors[$field] = "El campo {$label} es obligatorio.";
                }
                $data[$field] = null;
                continue;
            }
            $isText = in_array('text', $rules_, true);
            $value = $isText ? Text::clean($value) : Text::clean(str_replace(["\r", "\n"], ' ', $value));
            $typed = $value;
            foreach ($rules_ as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $error = match ($name) {
                    'int' => ctype_digit(ltrim($value, '-')) ? null : "El campo {$label} debe ser un número entero.",
                    'min' => in_array('int', $rules_, true)
                        ? ((int) $value >= (int) $param ? null : "El campo {$label} debe ser al menos {$param}.")
                        : (mb_strlen($value) >= (int) $param ? null : "El campo {$label} debe tener al menos {$param} caracteres."),
                    'max' => in_array('int', $rules_, true)
                        ? ((int) $value <= (int) $param ? null : "El campo {$label} no debe ser mayor que {$param}.")
                        : (mb_strlen($value) <= (int) $param ? null : "El campo {$label} no debe superar {$param} caracteres."),
                    'in' => in_array($value, explode(',', (string) $param), true) ? null : "El valor de {$label} no es válido.",
                    'slug' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) ? null : "El campo {$label} solo admite minúsculas, números y guiones.",
                    'code' => preg_match('/^[a-z][a-z0-9_]{0,59}$/', $value) ? null : "El campo {$label} debe comenzar con una letra y usar solo minúsculas, números y guion bajo.",
                    'hex' => preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? null : "El campo {$label} debe ser un color hexadecimal (#RRGGBB).",
                    'date' => self::isDate($value) ? null : "El campo {$label} debe ser una fecha válida.",
                    'datetime' => DateHelper::localToUtc($value) !== null && preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', $value) ? null : "El campo {$label} debe ser una fecha y hora válidas.",
                    default => null,
                };
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
            if (isset($errors[$field])) {
                continue;
            }
            if (in_array('int', $rules_, true)) {
                $typed = (int) $value;
            } elseif (in_array('datetime', $rules_, true)) {
                $typed = DateHelper::localToUtc($value);
            } elseif (in_array('hex', $rules_, true)) {
                $typed = strtolower($value);
            }
            $data[$field] = $typed;
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa los campos marcados.');
        }
        return $data;
    }

    private static function isDate(string $value): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
