<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

use App\Domain\Money\DTOs\PaymentFilters;

/** Ledger list / summary / export / printed report filters. */
final class PaymentFiltersRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:active,archived,all'],
            'from' => ['nullable', self::DAY],
            'to' => ['nullable', self::DAY, 'after_or_equal:from'],
            'customerId' => ['nullable', 'integer', 'min:1'],
            'method' => ['nullable', 'string', 'max:40'],
            'artistId' => ['nullable', 'integer', 'min:1'],
            'balance' => ['nullable', 'in:all,due,paid'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'max:40'],
            'format' => ['nullable', 'in:preview,xlsx,csv,pdf'],
            'columns' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['to.after_or_equal' => 'End date cannot be earlier than start date.'];
    }

    /** Printed reports include archived payments by default. */
    public function filters(string $defaultStatus = 'active'): PaymentFilters
    {
        return PaymentFilters::from(['status' => $this->validated('status') ?? $defaultStatus] + $this->validated());
    }
}
