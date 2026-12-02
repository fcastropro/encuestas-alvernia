<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validators\PasswordValidator;
use Tests\TestCase;

final class PasswordValidatorTest extends TestCase
{
    public function test_accepts_strong_password(): void
    {
        $errors = PasswordValidator::validate('Test!Passw0rd#99', 'phpunit_admin');
        self::assertSame([], $errors);
    }

    public function test_rejects_short_password(): void
    {
        $errors = PasswordValidator::validate('Ab1!short', 'user');
        self::assertNotEmpty($errors);
        self::assertTrue($this->containsMessage($errors, 'al menos'));
    }

    public function test_requires_upper_lower_digit_symbol(): void
    {
        self::assertNotEmpty(PasswordValidator::validate('alllowercase1!', 'user'));
        self::assertNotEmpty(PasswordValidator::validate('ALLUPPERCASE1!', 'user'));
        self::assertNotEmpty(PasswordValidator::validate('NoDigitsHere!!', 'user'));
        self::assertNotEmpty(PasswordValidator::validate('NoSymbolHere12', 'user'));
    }

    public function test_rejects_password_containing_username(): void
    {
        $errors = PasswordValidator::validate('xxAdminName99!!', 'adminname');
        self::assertTrue($this->containsMessage($errors, 'usuario'));
    }

    public function test_rejects_overlong_password(): void
    {
        $long = str_repeat('Aa1!', 40); // 160 chars
        $errors = PasswordValidator::validate($long);
        self::assertTrue($this->containsMessage($errors, '128'));
    }

    /** @param array<int, string> $errors */
    private function containsMessage(array $errors, string $needle): bool
    {
        foreach ($errors as $error) {
            if (stripos($error, $needle) !== false) {
                return true;
            }
        }
        return false;
    }
}
