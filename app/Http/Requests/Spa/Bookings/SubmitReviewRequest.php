<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Bookings;

/** POST /public/reviews/{token}: the customer's stars and comment. */
final class SubmitReviewRequest extends BookingsRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rating.required' => 'Tap a star',
            'rating.integer' => 'Tap a star',
            'rating.min' => 'Tap a star',
            'rating.max' => 'Tap a star',
            'comment.max' => 'Keep it under 2000 characters',
        ];
    }
}
