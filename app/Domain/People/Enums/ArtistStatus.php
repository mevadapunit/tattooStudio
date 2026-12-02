<?php

declare(strict_types=1);

namespace App\Domain\People\Enums;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Artist list tabs. Blocked = users.status 0, on hold = users.account_hold 1,
 * agreement pending = users.artist_verified not "Verified".
 */
enum ArtistStatus: string
{
    case All = 'all';
    case Active = 'active';
    case Hold = 'hold';
    case Unverified = 'unverified';
    case Blocked = 'blocked';

    /** @param Builder<User> $query */
    public function apply(Builder $query): Builder
    {
        return match ($this) {
            self::All => $query,
            self::Active => $query->where('users.status', '!=', 0)->where(fn (Builder $w) => $w->whereNull('users.account_hold')->orWhere('users.account_hold', '!=', 1)),
            self::Hold => $query->where('users.account_hold', 1),
            self::Unverified => $query->where(fn (Builder $w) => $w->whereNull('users.artist_verified')->orWhere('users.artist_verified', '!=', 'Verified')),
            self::Blocked => $query->where('users.status', 0),
        };
    }
}
