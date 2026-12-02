<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

use Closure;

/** Password rules for staff-set passwords (tattoome-next passwordSchema), first failing message wins. */
final class StaffPassword
{
    public static function problem(string $value, bool $special = false): ?string
    {
        return match (true) {
            strlen($value) < 8 => 'At least 8 characters',
            strlen($value) > 72 => 'At most 72 characters',
            ! preg_match('/[a-z]/', $value) => 'Add a lowercase letter',
            ! preg_match('/[A-Z]/', $value) => 'Add an uppercase letter',
            ! preg_match('/\d/', $value) => 'Add a number',
            $special && ! preg_match('/[^A-Za-z0-9]/', $value) => 'Password must contain at least one uppercase letter, one lowercase letter, one number and one special character',
            default => null,
        };
    }

    /** Validation rule closure. */
    public static function rule(bool $special = false): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($special): void {
            $m = self::problem((string) $value, $special);
            if ($m !== null) {
                $fail($m);
            }
        };
    }
}
