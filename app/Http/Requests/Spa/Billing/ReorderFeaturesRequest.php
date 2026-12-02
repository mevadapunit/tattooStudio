<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** POST /billing/admin/features/reorder { items: [{ id, sortOrder, sectionOrder }] }. */
final class ReorderFeaturesRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'items.*.sortOrder' => ['required', 'integer', 'min:0', 'max:10000'],
            'items.*.sectionOrder' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['items.required' => 'Nothing to reorder', 'items.min' => 'Nothing to reorder'];
    }

    /** @return list<array{id:int, sortOrder:int, sectionOrder:int}> */
    public function items(): array
    {
        return array_map(static fn (array $i): array => ['id' => (int) $i['id'], 'sortOrder' => (int) $i['sortOrder'], 'sectionOrder' => (int) $i['sectionOrder']], array_values((array) $this->input('items')));
    }
}
