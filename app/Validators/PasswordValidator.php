<?php

declare(strict_types=1);

namespace App\Validators;

final class PasswordValidator
{
    /** @return array<int, string> Lista de incumplimientos (vacía si es válida). */
    public static function validate(string $password, ?string $username = null): array
    {
        $rules = (array) config('security.password', []);
        $errors = [];
        $min = (int) ($rules['min_length'] ?? 12);
        if (mb_strlen($password) < $min) {
            $errors[] = "Debe tener al menos {$min} caracteres.";
        }
        if (mb_strlen($password) > 128) {
            $errors[] = 'No debe superar 128 caracteres.';
        }
        if (!empty($rules['require_upper']) && !preg_match('/\p{Lu}/u', $password)) {
            $errors[] = 'Debe incluir al menos una letra mayúscula.';
        }
        if (!empty($rules['require_lower']) && !preg_match('/\p{Ll}/u', $password)) {
            $errors[] = 'Debe incluir al menos una letra minúscula.';
        }
        if (!empty($rules['require_digit']) && !preg_match('/\d/', $password)) {
            $errors[] = 'Debe incluir al menos un número.';
        }
        if (!empty($rules['require_symbol']) && !preg_match('/[^\p{L}\d]/u', $password)) {
            $errors[] = 'Debe incluir al menos un símbolo.';
        }
        if ($username !== null && $username !== '' && stripos($password, $username) !== false) {
            $errors[] = 'No debe contener el nombre de usuario.';
        }
        return $errors;
    }
}
