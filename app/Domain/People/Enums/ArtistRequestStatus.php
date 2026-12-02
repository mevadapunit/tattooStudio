<?php

declare(strict_types=1);

namespace App\Domain\People\Enums;

/**
 * Artist request state. The table has no status column, so it is derived: onboarded when an
 * artist with that email exists, otherwise the latest approve / reject in the activity log.
 */
enum ArtistRequestStatus: string
{
    case New = 'new';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Onboarded = 'onboarded';
}
