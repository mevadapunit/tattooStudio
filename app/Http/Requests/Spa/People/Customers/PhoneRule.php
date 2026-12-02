<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** US / Canada phone (+1): 10 digits, area code not starting with 0 or 1 (tattoome-next phoneField). */
final class PhoneRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $raw = trim((string) $value);
        if (! preg_match('/\d/', $raw)) {
            $fail('Enter a phone number');

            return;
        }
        if (preg_match('/[a-z]/i', preg_replace('/ext\.?|x/i', '', $raw) ?? '')) {
            $fail('Use digits only');

            return;
        }
        $digits = self::national($raw);
        if (strlen($digits) < 10) {
            $fail('This number is too short for the United States (10 digits)');
        } elseif (strlen($digits) > 10) {
            $fail('This number is too long for the United States (10 digits)');
        } elseif (! preg_match('/^[2-9]\d{9}$/', $digits)) {
            $fail("This isn't a valid phone number for the United States. Check the area code and digits.");
        }
    }

    /** The 10 national digits ("+1 (555) 123-4567" → "5551234567"). */
    public static function national(?string $raw): string
    {
        $digits = preg_replace('/\D/', '', (string) $raw) ?? '';

        return strlen($digits) === 11 && str_starts_with($digits, '1') ? substr($digits, 1) : $digits;
    }

    /** Empty, or just the "+1" the phone input sends when untouched. */
    public static function blank(?string $raw): bool
    {
        $raw = trim((string) $raw);

        return $raw === '' || (bool) preg_match('/^\+\d{1,4}$/', $raw);
    }
}
