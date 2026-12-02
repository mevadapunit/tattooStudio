<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

final class ReimburseRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reimbursed' => ['required', 'boolean']];
    }
}
