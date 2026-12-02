<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

/** A notification belongs to its receiver only. */
final class NotificationPolicy
{
    public function update(User $user, Notification $notification): bool
    {
        return (int) $notification->receiver_id === (int) $user->id;
    }

    public function delete(User $user, Notification $notification): bool
    {
        return $this->update($user, $notification);
    }
}
