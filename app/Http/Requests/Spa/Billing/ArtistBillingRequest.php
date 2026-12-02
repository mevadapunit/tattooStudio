<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** An artist managing their own plan and bank (never the front desk). */
class ArtistBillingRequest extends BillingRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn ($u) => $this->policy()->manageOwn($u));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
