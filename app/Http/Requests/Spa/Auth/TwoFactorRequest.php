<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Models\User;
use App\Policies\AccountSecurityPolicy;

/** Two-step login settings without a body (start app setup, email a code). */
class TwoFactorRequest extends SpaFormRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn (User $user) => app(AccountSecurityPolicy::class)->manageTwoFactor($user));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
