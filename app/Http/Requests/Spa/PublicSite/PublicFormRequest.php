<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\PublicSite;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for the public website forms (no sign-in): the honeypot (`website`), the math CAPTCHA fields
 * and the US phone rule shared by the contact, advertise and convention forms.
 */
abstract class PublicFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Honeypot: hidden from people, only bots fill it (the API then pretends success). */
    public function isSpam(): bool
    {
        return trim((string) $this->input('website', '')) !== '';
    }

    /** @return array<string, mixed> */
    protected function spamRules(): array
    {
        return [
            'website' => ['nullable', 'string', 'max:500'],
            'captchaId' => ['required', 'string', 'max:64'],
            'captchaAnswer' => ['required', 'regex:/^\d{1,2}$/'],
        ];
    }

    /** @return array<string, string> */
    protected function spamMessages(): array
    {
        return [
            'captchaId.required' => 'Please wait for the security question to load',
            'captchaAnswer.required' => 'Please answer the security question',
            'captchaAnswer.regex' => 'Please answer the security question',
        ];
    }

    /** A North American number (10 digits, or 11 starting with 1), as the reference phone field accepts. */
    protected function phoneRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $digits = preg_replace('/\D/', '', (string) $value);
            if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
                $digits = substr($digits, 1);
            }
            if (! preg_match('/^[2-9]\d{9}$/', $digits)) {
                $fail("This isn't a valid phone number for United States. Check the area code and digits.");
            }
        };
    }

    /** Ten digits for storage ("+1 (555) 123-4567" → "5551234567"); null when empty. */
    public function digits(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        if ($d === '' || $d === '1') {
            return null;
        }

        return strlen($d) === 11 && str_starts_with($d, '1') ? substr($d, 1) : $d;
    }

    protected function optional(string $key): ?string
    {
        $v = trim((string) $this->validated($key, ''));

        return $v === '' ? null : $v;
    }
}
