<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;

/** POST /auth/password/forgot (email + CAPTCHA). */
final class ForgotPasswordRequest extends SpaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseEmail('email');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => AuthRules::email(), 'captchaId' => ['nullable', 'string'], 'captchaAnswer' => ['nullable']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AuthRules::messages();
    }
}
