<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** POST /billing/fc/status { sessionId } */
final class FcStatusRequest extends ArtistBillingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['sessionId' => ['required', 'string', 'max:255', 'regex:/^fcsess_[A-Za-z0-9]+$/']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['sessionId.regex' => 'Invalid session', 'sessionId.required' => 'Invalid session'];
    }
}
