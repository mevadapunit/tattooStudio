<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

/** Direct deposit: how it was paid and the confirmation number (optional when a receipt photo is attached). */
final class SubmitDepositRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'paymentMethod' => ['required', 'string', 'max:60'],
            'transactionId' => ['nullable', 'string', 'min:3', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'paymentMethod.required' => 'Choose how you paid',
            'paymentMethod.max' => 'Keep it under 60 characters',
            'transactionId.min' => 'Enter the transaction / confirmation number',
            'transactionId.max' => 'Keep it under 120 characters',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['paymentMethod', 'transactionId'] as $k) {
            if (is_string($this->input($k))) {
                $this->merge([$k => trim($this->input($k)) === '' ? null : trim($this->input($k))]);
            }
        }
    }
}
