<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

/** Optional cancellation reason. */
final class CancelAppointmentRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['nullable', 'string', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['reason.max' => 'Keep it under 500 characters'];
    }

    public function reason(): ?string
    {
        $r = trim((string) ($this->validated()['reason'] ?? ''));

        return $r === '' ? null : $r;
    }
}
