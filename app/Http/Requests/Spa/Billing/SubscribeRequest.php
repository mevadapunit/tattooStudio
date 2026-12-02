<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** POST /billing/subscribe { planId } — the price is always looked up server-side. */
final class SubscribeRequest extends ArtistBillingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['planId' => ['required', 'integer', 'min:1', 'exists:subscription_plan,id']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['planId.required' => 'Choose a plan', 'planId.min' => 'Choose a plan', 'planId.exists' => 'Choose a plan'];
    }
}
