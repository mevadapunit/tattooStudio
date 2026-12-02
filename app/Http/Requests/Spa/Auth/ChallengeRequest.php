<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** POST /auth/login/2fa/email: "Email me a code" on the second step. */
final class ChallengeRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['challenge' => ['required', 'string', 'min:16', 'max:128']];
    }
}
