<?php

declare(strict_types=1);

namespace App\Domain\Search\Enums;

/** Result groups of the global search (scope chips in the ⌘K palette). */
enum SearchScope: string
{
    case All = 'all';
    case Artists = 'artists';
    case Customers = 'customers';
    case Sales = 'sales';
    case Requests = 'requests';
    case Subscriptions = 'subscriptions';
    case Appointments = 'appointments';
    case Quotes = 'quotes';
    case Payments = 'payments';
    case Artworks = 'artworks';

    public function includes(self $group): bool
    {
        return $this === self::All || $this === $group;
    }

    /** Hits per group: a few of each for "All", more when one group is picked. */
    public function take(): int
    {
        return $this === self::All ? 5 : 20;
    }
}
