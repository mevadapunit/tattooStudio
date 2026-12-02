<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

/** POST /money/expenses and PUT /money/expenses/{id}. */
final class SaveExpenseRequest extends MoneyRequest
{
    public const METHODS = ['Credit Card', 'Cash', 'Debit Card', 'Check', 'Zelle', 'PayPal', 'Venmo', 'ACH'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'artistId' => ['nullable', 'integer', 'min:1'],
            'transactionDate' => ['required', self::DAY],
            'paymentMethod' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'min:0', 'max:'.self::MONEY_MAX],
            'expenseItemId' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'transactionDate.required' => 'Pick a valid date',
            'transactionDate.date_format' => 'Pick a valid date',
            'paymentMethod.required' => 'Please select payment method.',
            'amount.required' => 'Amount must be a number.',
            'amount.numeric' => 'Amount must be a number.',
            'amount.min' => 'Amount must be at least 0.',
            'expenseItemId.required' => 'Please select an expense item.',
            'expenseItemId.integer' => 'Please select an expense item.',
        ];
    }
}
