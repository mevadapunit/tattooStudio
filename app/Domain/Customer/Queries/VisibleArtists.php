<?php

declare(strict_types=1);

namespace App\Domain\Customer\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Artists a customer can find and request quotes from: artist accounts that aren't on hold. */
final class VisibleArtists
{
    /** @return Builder<User> */
    public function query(): Builder
    {
        return User::query()->where('users.type', 'artist')->where(fn (Builder $q) => $q->where('users.account_hold', 0)->orWhereNull('users.account_hold'));
    }

    public function find(int $id): ?User
    {
        return $this->query()->with(['artistData'])->whereKey($id)->first();
    }
}
