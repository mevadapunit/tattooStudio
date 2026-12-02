<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

/** PUT /money/payments/{id}. */
final class UpdatePaymentRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'design' => ['required', 'string', 'max:150'],
            'placementId' => ['nullable', 'integer', 'exists:placements,id'],
            'price' => ['required', 'numeric', 'gt:0', 'max:'.self::MONEY_MAX],
            'tips' => $this->moneyRule(false),
            'tipMethod' => ['nullable', 'string', 'max:40'],
            'tipReimbursed' => ['nullable', 'boolean'],
            'date' => ['required', self::DAY],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v): void {
            if ((float) $this->input('tips', 0) > 0 && ! $this->filled('tipMethod')) {
                $v->errors()->add('tipMethod', 'Choose how the tip was paid');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['design.required' => 'Enter the design', 'price.required' => 'Enter the price', 'price.gt' => 'Enter the price', 'date.required' => 'Pick a valid date', 'date.date_format' => 'Pick a valid date'];
    }
}
