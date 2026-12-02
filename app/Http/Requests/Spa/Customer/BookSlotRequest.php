<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

use App\Domain\Customer\DTOs\SlotChoice;

/** Book or reschedule: a slot on a date (shop time). */
final class BookSlotRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'travelConfirmed' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['date.*' => 'Pick a date', 'time.*' => 'Pick a time slot'];
    }

    public function slot(): SlotChoice
    {
        $v = $this->validated();

        return new SlotChoice($v['date'], $v['time'], (bool) ($v['travelConfirmed'] ?? false));
    }
}
