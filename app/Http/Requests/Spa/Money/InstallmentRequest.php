<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

use App\Domain\Money\DTOs\InstallmentInput;

/** POST /money/payments/{id}/installments. */
final class InstallmentRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.self::MONEY_MAX],
            'method' => ['required', 'string', 'max:40'],
            'tips' => $this->moneyRule(false),
            'tipMethod' => ['nullable', 'string', 'max:40'],
            'sendReceipt' => ['nullable', 'boolean'],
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
        return ['amount.required' => 'Enter at least $0.01', 'amount.min' => 'Enter at least $0.01', 'method.required' => 'Choose a payment method'];
    }

    public function data(): InstallmentInput
    {
        return InstallmentInput::from($this->validated());
    }
}
