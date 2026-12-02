<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Services;

use App\Domain\Dashboard\Support\ShopClock;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A user's in-app notifications (same table as the Blade bell: receiver_id, eRead 0/1).
 * Every query is scoped to the receiver; the Blade endpoints accepted any id.
 */
final class NotificationInbox
{
    public function __construct(private readonly ShopClock $clock) {}

    /** @return Builder<Notification> */
    public function query(User $user, bool $unreadOnly = false, ?string $search = null): Builder
    {
        return Notification::query()
            ->where('receiver_id', $user->id)
            ->when($unreadOnly, fn (Builder $q) => $q->where('eRead', 0))
            ->when($search, fn (Builder $q, string $s) => $q->where(function (Builder $w) use ($s): void {
                $like = '%'.addcslashes($s, '%_\\').'%';
                $w->where('title', 'like', $like)->orWhere('message', 'like', $like);
            }));
    }

    public function unread(User $user): int
    {
        return $this->query($user, true)->count();
    }

    /** @return Collection<int, Notification> */
    public function latest(User $user, int $take = 6)
    {
        return $this->query($user)->latest('id')->limit($take)->get();
    }

    public function markRead(Notification $notification): void
    {
        $notification->update(['eRead' => 1, 'read_at' => $this->clock->now()]);
    }

    /** @return int how many were unread */
    public function markAllRead(User $user): int
    {
        return $this->query($user, true)->update(['eRead' => 1, 'read_at' => $this->clock->now()]);
    }

    /** @param list<int> $ids */
    public function delete(User $user, array $ids): int
    {
        return $this->query($user)->whereIn('id', array_slice($ids, 0, 500))->delete();
    }

    public function find(User $user, int $id): ?Notification
    {
        return $this->query($user)->find($id);
    }
}
