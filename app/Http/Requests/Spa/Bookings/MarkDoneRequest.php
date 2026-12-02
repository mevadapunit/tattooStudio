<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Bookings;

/** POST /appointments/{id}/done { done?: bool } (scope is checked by the controller's lookup). */
final class MarkDoneRequest extends BookingsRequest
{
    public function authorize(): bool
    {
        return $this->actor() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['done' => ['sometimes', 'boolean']];
    }

    public function done(): bool
    {
        return $this->boolean('done', true);
    }
}
