<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

/** POST /sales/{id}/delete: keep their artists (admin-managed) or reassign them to another sales user. */
final class SalesDeleteRequest extends SalesAccessRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:keep,reassign'],
            'toSalesId' => ['nullable', 'required_if:mode,reassign', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['toSalesId.required_if' => 'Choose who takes over these artists', 'mode.*' => 'Choose what happens to their artists'];
    }

    public function targetId(): ?int
    {
        return $this->input('mode') === 'reassign' ? $this->integer('toSalesId') : null;
    }
}
