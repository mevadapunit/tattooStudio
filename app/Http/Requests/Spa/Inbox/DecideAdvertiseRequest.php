<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Inbox;

/** POST /spa-api/admin/advertise/{id}/approve | reject */
final class DecideAdvertiseRequest extends InboxRequest
{
    public function authorize(): bool
    {
        return $this->allows('update', $this->row());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
