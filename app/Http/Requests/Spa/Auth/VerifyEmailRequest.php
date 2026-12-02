<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;

/** POST /auth/otp/verify-email. */
final class VerifyEmailRequest extends SpaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseEmail('email');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => AuthRules::email(), 'code' => ['required', 'regex:/^\d{6}$/']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AuthRules::messages();
    }
}
