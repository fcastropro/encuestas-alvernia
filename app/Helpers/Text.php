<?php

declare(strict_types=1);

namespace App\Helpers;

final class Text
{
    /** Normaliza texto libre: elimina etiquetas HTML, caracteres de control y espacios redundantes. */
    public static function clean(string $value): string
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        $value = strip_tags($value);
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $value = (string) preg_replace("/\r\n?/", "\n", $value);
        $value = (string) preg_replace("/[ \t]+/u", ' ', $value);
        $value = (string) preg_replace("/\n{3,}/", "\n\n", $value);
        return trim($value);
    }

    /**
     * Enmascara patrones de datos personales evidentes (correos, teléfonos, cédulas) en comentarios.
     * Es una ayuda para la depuración manual, no una garantía de anonimización.
     */
    public static function redactPersonalData(string $value): string
    {
        $value = (string) preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/iu', '[correo]', $value);
        $value = (string) preg_replace('/(?<!\d)(\+?593[\s-]?)?0?9\d[\s-]?\d{3}[\s-]?\d{4}(?!\d)/u', '[teléfono]', $value);
        $value = (string) preg_replace('/(?<!\d)\d{10}(?!\d)/u', '[número]', $value);
        return $value;
    }

    /** Protección contra inyección de fórmulas en hojas de cálculo. */
    public static function isFormulaLike(string $value): bool
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true);
    }

    public static function slug(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = strtr($value, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        $value = (string) preg_replace('/[^a-z0-9]+/', '-', $value);
        return trim($value, '-');
    }
}
