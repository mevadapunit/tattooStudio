<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ContactUs;
use App\Models\User;
use App\Spa\SpaSession;

/** Admin inbox for the public website form behind `ContactUs`: admins only (the form itself is public). */
final class ContactUsPolicy
{
    public function viewAny(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(?User $user, ContactUs $row): bool
    {
        return $this->isAdmin($user);
    }

    public function update(?User $user, ContactUs $row): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(?User $user, ?ContactUs $row = null): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(?User $user): bool
    {
        return $user !== null && SpaSession::role() === 'ADMIN' && SpaSession::user()?->id === $user->id;
    }
}
