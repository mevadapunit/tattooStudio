<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use Illuminate\Validation\Rule;

/** POST /forgot-password: the older emailed-link reset (artist and customer accounts). */
final class LegacyForgotPasswordRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['role' => ['required', Rule::in(['artist', 'customer'])], 'email' => ['required', 'email', 'max:191']];
    }
}
