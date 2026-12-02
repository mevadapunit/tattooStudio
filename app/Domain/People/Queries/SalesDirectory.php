<?php

declare(strict_types=1);

namespace App\Domain\People\Queries;

use App\Models\Spa\Auth\PasswordInvite;
use App\Models\Spa\Auth\UserSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Sales users with their artist counts, last sign-in and invite state (Admin › Sales team). */
final class SalesDirectory
{
    /** @return Builder<User> */
    public function search(?string $q): Builder
    {
        $q = trim((string) $q);

        return User::query()->select('users.*')->where('users.type', 'sales')
            ->addSelect(['artists_count' => User::query()->from('users as a')->selectRaw('count(*)')->where('a.type', 'artist')->whereColumn('a.created_by', 'users.id')])
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w->where('users.name', 'like', "%{$q}%")
                ->orWhere('users.email', 'like', "%{$q}%")
                ->orWhere('users.username', 'like', "%{$q}%")
                ->orWhere('users.phone', 'like', '%'.(preg_replace('/\D/', '', $q) ?: $q).'%')));
    }

    /**
     * Last sign-in and pending invite per user id (one query each).
     *
     * @param  Collection<int, User>  $users
     * @return array{logins: Collection<int, string>, invites: Collection<int, string>}
     */
    public function signals(Collection $users): array
    {
        $ids = $users->pluck('id')->all();
        $logins = $ids ? UserSession::query()->whereIn('user_id', $ids)->where('login_as', false)->where('studio_admin', false)
            ->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id') : collect();
        $emails = $users->pluck('email')->filter()->all();
        $invites = $emails ? PasswordInvite::query()->whereIn('email', $emails)->whereNull('used_at')->where('expires_at', '>', now())->pluck('email') : collect();

        return ['logins' => $logins, 'invites' => $invites];
    }

    /** @return Collection<int, User> active sales users for "reassign to" pickers */
    public function options(): Collection
    {
        return User::query()->where('type', 'sales')->where('status', '!=', 0)->orderBy('name')->get(['id', 'name', 'email']);
    }

    /** @return array{artists: int, activeArtists: int, customers: int} */
    public function stats(User $sales): array
    {
        $artists = User::query()->where('type', 'artist')->where('created_by', $sales->id);

        return [
            'artists' => (clone $artists)->count(),
            'activeArtists' => (clone $artists)->where('status', '!=', 0)->where(fn (Builder $w) => $w->whereNull('account_hold')->orWhere('account_hold', '!=', 1))->count(),
            'customers' => User::query()->whereIn('type', ['customer', 'Walk-In'])->where('created_by', $sales->id)->count(),
        ];
    }

    /** @return Collection<int, User> the 50 newest artists this sales user onboarded */
    public function artists(User $sales): Collection
    {
        return User::query()->where('type', 'artist')->where('created_by', $sales->id)->with('subscription')->latest('created_at')->limit(50)->get();
    }
}
