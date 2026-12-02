<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

/** ?date=yyyy-mm-dd for the slot picker. */
final class SlotsRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['date' => ['required', 'date_format:Y-m-d']];
    }

    public function day(): string
    {
        return (string) $this->validated()['date'];
    }
}
