<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

/** POST /auth/sessions/revoke: `ids` (own sessions only, enforced in the query) or `all: true`. */
final class RevokeSessionsRequest extends SpaFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['ids' => ['array', 'max:100'], 'ids.*' => ['string', 'max:64'], 'all' => ['boolean']];
    }

    public function everyOtherDevice(): bool
    {
        return $this->boolean('all');
    }
}
