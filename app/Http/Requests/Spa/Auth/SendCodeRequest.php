<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Support\AuthRules;
use Illuminate\Validation\Rule;

/** POST /auth/otp/send: a new email-verification code. */
final class SendCodeRequest extends SpaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseEmail('email');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => AuthRules::email(), 'purpose' => ['required', Rule::in(['verify_email'])]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AuthRules::messages();
    }
}
