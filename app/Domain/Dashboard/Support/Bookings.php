<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Support;

use Illuminate\Database\Query\Builder;

/** Booking states the dashboard counts with (appointments.appointment_status, quotes.status). */
final class Bookings
{
    /** Cancelled or refunded: not a live booking. */
    public const DEAD = ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED'];

    /** Quotes still waiting on someone (Laravel names of REQUESTED / PRICE_PROPOSED / DISCOUNT_OFFERED). */
    public const OPEN_QUOTE = ['Requested', 'PriceProposed', 'DiscountOffered'];

    /** Not cancelled / refunded. Legacy rows can have a NULL status, which NOT IN would drop. */
    public static function live(Builder $q, string $column = 'appointment_status'): Builder
    {
        return $q->where(fn (Builder $w) => $w->whereNull($column)->orWhereNotIn($column, self::DEAD));
    }
}
