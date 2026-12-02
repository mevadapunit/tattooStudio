<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Inbox;

/** POST /spa-api/admin/contact/bulk-delete { ids: number[] } */
final class BulkDeleteContactRequest extends InboxRequest
{
    public function authorize(): bool
    {
        return $this->allows('delete');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer', 'min:1']];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->validated('ids'))));
    }
}
