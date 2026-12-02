<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

use App\Domain\Money\Enums\ExpenseCategory;
use Illuminate\Validation\Rule;

/** Admin catalog: list (GET) and save (POST / PUT) expense items. */
final class ExpenseItemRequest extends MoneyRequest
{
    public function authorize(): bool
    {
        return $this->catalogAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('GET') || $this->isMethod('DELETE')) {
            return ['category' => ['nullable', Rule::enum(ExpenseCategory::class)], 'q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer'], 'pageSize' => ['nullable', 'integer'], 'sort' => ['nullable', 'string', 'max:40']];
        }

        return ['description' => ['required', 'string', 'min:2', 'max:150'], 'category' => ['required', Rule::enum(ExpenseCategory::class)]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['description.required' => 'Enter a description', 'description.min' => 'Enter a description', 'category.required' => 'Choose a category', 'category.enum' => 'Choose a category'];
    }
}
