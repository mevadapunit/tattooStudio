<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

/** POST /money/payments/walk-in-customers: quick-add a walk-in customer. */
final class WalkInCustomerRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'artistId' => ['nullable', 'integer', 'min:1'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'email', 'max:190', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s()+.-]{7,}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.required' => "Enter the customer's name", 'name.min' => "Enter the customer's name", 'email.email' => 'Enter a valid email', 'email.required_without' => 'Add an email or a phone number', 'phone.regex' => 'Enter a valid phone number'];
    }
}
