<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Spa\Auth\UserSession;
use App\Models\User;

/** "Where you're signed in": people see and sign out only their own browsers. */
final class UserSessionPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function revoke(User $actor, UserSession $session): bool
    {
        return (int) $session->user_id === (int) $actor->id;
    }
}
