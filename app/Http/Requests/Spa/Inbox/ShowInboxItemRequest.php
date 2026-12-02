<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Inbox;

/** GET /spa-api/admin/{contact|advertise}/{id} */
final class ShowInboxItemRequest extends InboxRequest
{
    public function authorize(): bool
    {
        return $this->allows('view', $this->row());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
