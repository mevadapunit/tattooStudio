<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

use App\Domain\Billing\DTOs\PlanData;

/** POST /billing/admin/plans and PUT /billing/admin/plans/{id}. */
final class SavePlanRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter a plan name',
            'name.max' => 'At most 120 characters',
            'price.required' => 'Enter a price',
            'price.numeric' => 'Enter a price',
            'price.min' => "Price can't be negative",
            'price.max' => 'That price is too high',
            'price.decimal' => 'Use at most 2 decimals',
            'description.max' => 'At most 2000 characters',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name', ''))]);
    }

    public function data(): PlanData
    {
        return new PlanData((string) $this->input('name'), round((float) $this->input('price'), 2), $this->text('description'));
    }
}
