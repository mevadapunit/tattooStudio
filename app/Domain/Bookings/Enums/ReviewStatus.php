<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Enums;

/** Where a review request stands (derived from the row). */
enum ReviewStatus: string
{
    case Waiting = 'waiting';
    case Reviewed = 'reviewed';
    case Expired = 'expired';
    case NoEmail = 'no_email';
}
