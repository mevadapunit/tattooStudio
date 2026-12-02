<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Exceptions\AuthFailure;

/** POST /auth/login/2fa: the challenge from /login and a 6-digit or backup code. */
final class TwoStepLoginRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['challenge' => ['required', 'string', 'min:16', 'max:128'], 'code' => ['required', 'string', 'max:32']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['code.required' => 'Enter the code'];
    }

    protected function passedValidation(): void
    {
        $code = $this->code();
        if (! preg_match('/^\d{6}$/', $code) && ! preg_match('/^[a-z0-9]{4}-?[a-z0-9]{4}$/i', $code)) {
            throw AuthFailure::field('code', 'Enter the 6-digit code or a backup code');
        }
    }

    public function code(): string
    {
        return (string) preg_replace('/\s+/', '', (string) $this->input('code'));
    }
}
