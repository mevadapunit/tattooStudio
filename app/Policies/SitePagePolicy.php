<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Spa\Site\SitePage;
use App\Models\User;
use App\Spa\SpaSession;

/**
 * Admin › Site pages (pages, header & footer, reusable sections, media): admins only. The website itself is
 * public and goes through RedirectResolver, not this policy.
 */
final class SitePagePolicy
{
    public function viewAny(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(?User $user, SitePage $page): bool
    {
        return $this->isAdmin($user);
    }

    public function create(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(?User $user, SitePage $page): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(?User $user, SitePage $page): bool
    {
        return $this->isAdmin($user);
    }

    /** Header & footer, reusable sections and the media library. */
    public function manageSite(?User $user): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(?User $user): bool
    {
        return $user !== null && SpaSession::role() === 'ADMIN' && SpaSession::user()?->id === $user->id;
    }
}
