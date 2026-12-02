<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdvertiseHere;
use App\Models\User;
use App\Spa\SpaSession;

/** Admin inbox for the public website form behind `AdvertiseHere`: admins only (the form itself is public). */
final class AdvertiseHerePolicy
{
    public function viewAny(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(?User $user, AdvertiseHere $row): bool
    {
        return $this->isAdmin($user);
    }

    public function update(?User $user, AdvertiseHere $row): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(?User $user, ?AdvertiseHere $row = null): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(?User $user): bool
    {
        return $user !== null && SpaSession::role() === 'ADMIN' && SpaSession::user()?->id === $user->id;
    }
}
