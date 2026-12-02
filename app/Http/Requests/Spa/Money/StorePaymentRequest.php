<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

use App\Domain\Money\DTOs\PaymentInput;

/** POST /money/payments: walk-in payment or "Make payment" for an appointment. */
final class StorePaymentRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'artistId' => ['nullable', 'integer', 'min:1'],
            'appointmentId' => ['nullable', 'integer', 'min:1'],
            'customerId' => [$this->filled('appointmentId') ? 'nullable' : 'required', 'integer', 'min:1'],
            'design' => ['required', 'string', 'max:150'],
            'placementId' => ['nullable', 'integer', 'exists:placements,id'],
            'price' => ['required', 'numeric', 'gt:0', 'max:'.self::MONEY_MAX],
            'amount' => $this->moneyRule(false),
            'method' => ['required', 'string', 'max:40'],
            'tips' => $this->moneyRule(false),
            'tipMethod' => ['nullable', 'string', 'max:40'],
            'date' => ['nullable', self::DAY],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sendReceipt' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ((float) $this->input('tips', 0) <= 0) {
            $this->merge(['tipMethod' => null]);
        }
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
        return [
            'customerId.required' => 'Choose a customer',
            'design.required' => 'Enter the design',
            'price.required' => 'Enter the price',
            'price.gt' => 'Enter the price',
            'price.max' => 'Price looks too large',
            'amount.min' => "Amount can't be negative",
            'tips.min' => "Tips can't be negative",
            'method.required' => 'Choose a payment method',
            'date.date_format' => 'Pick a valid date',
        ];
    }

    public function data(): PaymentInput
    {
        $v = $this->validated();
        $v['customerId'] = (int) ($v['customerId'] ?? 0);

        return PaymentInput::from($v);
    }
}
