<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Inbox;

/** DELETE /spa-api/admin/{contact|advertise}/{id} */
final class DeleteInboxItemRequest extends InboxRequest
{
    public function authorize(): bool
    {
        return $this->allows('delete', $this->row());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
