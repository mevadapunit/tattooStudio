<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

/** Bulk actions: { ids: number[], archived?: boolean }. */
final class IdsRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer', 'min:1'], 'archived' => ['nullable', 'boolean']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['ids.required' => 'Select at least one row', 'ids.min' => 'Select at least one row'];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_unique(array_map('intval', $this->validated('ids'))));
    }

    public function archived(): bool
    {
        return $this->boolean('archived', true);
    }
}
