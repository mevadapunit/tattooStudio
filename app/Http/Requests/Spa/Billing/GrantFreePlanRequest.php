<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** POST /billing/admin/artists/{id}/free-plan { notes? }. */
final class GrantFreePlanRequest extends BillingRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn ($u) => $this->policy()->assign($u));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['notes' => ['nullable', 'string', 'max:1000']];
    }

    public function notes(): ?string
    {
        return $this->text('notes');
    }
}
