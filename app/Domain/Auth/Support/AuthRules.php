<?php

declare(strict_types=1);

namespace App\Domain\Auth\Support;

use Closure;

/** Validation rules and messages shared by the auth forms (from @tattoome/shared schemas). */
final class AuthRules
{
    /** passwordSchema: 8–72 characters with a lowercase, an uppercase letter and a number. @return list<mixed> */
    public static function password(): array
    {
        return ['required', 'string', static function (string $attribute, mixed $value, Closure $fail): void {
            $v = (string) $value;
            $message = match (true) {
                strlen($v) < 8 => 'At least 8 characters',
                strlen($v) > 72 => 'At most 72 characters',
                ! preg_match('/[a-z]/', $v) => 'Add a lowercase letter',
                ! preg_match('/[A-Z]/', $v) => 'Add an uppercase letter',
                ! preg_match('/\d/', $v) => 'Add a number',
                default => null,
            };
            if ($message) {
                $fail($message);
            }
        }];
    }

    /** @return list<string> */
    public static function email(): array
    {
        return ['required', 'string', 'email', 'max:191'];
    }

    /** @return list<string> */
    public static function username(): array
    {
        return ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.]+$/'];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'email.required' => 'Enter a valid email address',
            'email.email' => 'Enter a valid email address',
            'email.max' => 'At most 191 characters',
            'username.required' => 'At least 3 characters',
            'username.min' => 'At least 3 characters',
            'username.max' => 'At most 50 characters',
            'username.regex' => 'Letters, numbers, dots and underscores only',
            'code.required' => 'Enter the 6-digit code',
            'code.regex' => 'Enter the 6-digit code',
            'confirmPassword.required' => 'Please re-enter your password',
            'confirmPassword.same' => 'Passwords do not match',
            'captchaId.required' => 'Please wait for the security question to load',
            'captchaAnswer.required' => 'Please answer the security question',
            'acceptTerms.accepted' => 'Please accept the terms to continue',
            'firstName.required' => 'First name is required',
            'lastName.required' => 'Last name is required',
        ];
    }
}
