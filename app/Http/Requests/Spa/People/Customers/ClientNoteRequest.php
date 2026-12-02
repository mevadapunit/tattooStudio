<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Models\Customers;

/** PUT /studio-customers/{id}/note { note: string|null } (clientNoteSchema). */
final class ClientNoteRequest extends CustomersRequest
{
    public function authorize(): bool
    {
        return $this->can('viewStudio', Customers::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:5000']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.max' => 'At most 5000 characters'];
    }

    public function note(): ?string
    {
        return $this->text('note');
    }
}
