<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

final class WalkInConsentRequest extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'artistId' => ['nullable', 'integer', 'min:1'],
            'customerId' => ['required', 'integer', 'min:1'],
            'design' => ['nullable', 'string', 'max:150'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:'.self::MONEY_MAX],
            'placementId' => ['nullable', 'integer', 'exists:placements,id'],
        ];
    }
}
