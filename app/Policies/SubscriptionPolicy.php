<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * Who may use the billing screens. Admin runs the catalog, reports, logs and manual plans;
 * an artist manages their own plan and bank (never the front desk); sales see their artists' plans.
 */
final class SubscriptionPolicy
{
    public function manageCatalog(User $user): Response
    {
        return $this->isAdmin() ? Response::allow() : Response::deny('Only admins can change plans and features.');
    }

    public function viewAny(User $user): Response
    {
        return $this->isAdmin() ? Response::allow() : Response::deny('Only admins can see every subscription.');
    }

    public function assign(User $user, ?User $artist = null): Response
    {
        return $this->isAdmin() ? Response::allow() : Response::deny('Only admins can assign plans.');
    }

    public function manageOwn(User $user): Response
    {
        if (SpaSession::role() !== 'ARTIST') {
            return Response::deny('Only artists have a subscription.');
        }

        return SpaSession::isStudioAdmin()
            ? Response::deny('This section is not available for Studio Admin. You can use Dashboard, Walk-ins and Appointments.')
            : Response::allow();
    }

    public function viewOwnArtists(User $user): Response
    {
        return SpaSession::role() === 'SALES' ? Response::allow() : Response::deny('Only the sales team can see this list.');
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $this->isAdmin() || (SpaSession::role() === 'ARTIST' && (int) $subscription->user_id === (int) $user->id);
    }

    private function isAdmin(): bool
    {
        return SpaSession::role() === 'ADMIN';
    }
}
