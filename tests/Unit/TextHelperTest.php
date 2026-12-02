<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Text;
use PHPUnit\Framework\TestCase;

final class TextHelperTest extends TestCase
{
    public function test_e_escapes_html_xss(): void
    {
        $raw = '<script>alert("xss")</script>';
        $escaped = e($raw);
        self::assertStringNotContainsString('<script>', $escaped);
        self::assertStringContainsString('&lt;script&gt;', $escaped);
        self::assertSame('', e(null));
    }

    public function test_clean_strips_tags_and_control_chars(): void
    {
        $dirty = "  Hola <b>mundo</b>\x00\n\n\n  ";
        $clean = Text::clean($dirty);
        self::assertSame("Hola mundo", $clean);
        self::assertStringNotContainsString('<b>', $clean);
    }

    public function test_redact_personal_data(): void
    {
        $text = 'Escribir a juan@example.com o al 0991234567';
        $redacted = Text::redactPersonalData($text);
        self::assertStringContainsString('[correo]', $redacted);
        self::assertStringNotContainsString('juan@example.com', $redacted);
        self::assertMatchesRegularExpression('/\[teléfono\]|\[número\]/', $redacted);
    }

    public function test_is_formula_like(): void
    {
        self::assertTrue(Text::isFormulaLike('=SUM(A1)'));
        self::assertTrue(Text::isFormulaLike('+cmd'));
        self::assertFalse(Text::isFormulaLike('texto normal'));
        self::assertFalse(Text::isFormulaLike(''));
    }

    public function test_slug(): void
    {
        self::assertSame('encuesta-satisfaccion', Text::slug(' Encuesta Satisfacción '));
    }
}
