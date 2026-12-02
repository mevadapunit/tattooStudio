<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

use App\Domain\Money\DTOs\ExpenseFilters;
use App\Domain\Money\Enums\ExpenseCategory;
use Illuminate\Validation\Rule;

final class ExpenseFiltersRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:active,archived,all'],
            'from' => ['nullable', self::DAY],
            'to' => ['nullable', self::DAY, 'after_or_equal:from'],
            'itemId' => ['nullable', 'integer', 'min:1'],
            'category' => ['nullable', Rule::enum(ExpenseCategory::class)],
            'paymentMethod' => ['nullable', 'string', 'max:40'],
            'artistId' => ['nullable', 'integer', 'min:1'],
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

    public function filters(): ExpenseFilters
    {
        return ExpenseFilters::from($this->validated());
    }
}
