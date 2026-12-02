<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Bookings;

use App\Domain\Bookings\DTOs\ReviewFilters;
use App\Policies\CustomerReviewPolicy;

/** GET /reviews and /reviews/summary: tab, dates, artists (admin), search, one row. */
final class ListReviewsRequest extends BookingsRequest
{
    public function authorize(CustomerReviewPolicy $policy): bool
    {
        return $this->decide(fn ($u) => $policy->viewAny($u));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:all,waiting,reviewed,expired,no_email'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'artistId' => ['nullable', 'regex:/^\d+(,\d+)*$/'],
            'reviewId' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', 'in:requestedAt,-requestedAt,submittedAt,-submittedAt,rating,-rating,customerName,-customerName'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): ReviewFilters
    {
        $artists = array_values(array_filter(array_map('intval', explode(',', (string) $this->query('artistId', '')))));

        return new ReviewFilters(
            status: (string) ($this->query('status') ?: 'all'),
            from: $this->query('from') ?: null,
            to: $this->query('to') ?: null,
            artistIds: $artists,
            reviewId: $this->integer('reviewId') ?: null,
            search: trim((string) $this->query('q', '')),
        );
    }
}
