<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Spa\Enums\PanelRole;
use App\Models\Spa\Reviews\CustomerReview;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * Reviews are for the artist (their own) and admins only. Sales, the front desk (Studio Admin)
 * and customers never see them.
 */
final class CustomerReviewPolicy
{
    public function viewAny(User $user): Response
    {
        if (SpaSession::isStudioAdmin()) {
            return Response::deny('Reviews are only for the artist.');
        }

        return in_array($this->role(), [PanelRole::Admin, PanelRole::Artist], true) ? Response::allow() : Response::deny('You do not have access to this area.');
    }

    public function view(User $user, CustomerReview $review): bool
    {
        return $this->viewAny($user)->allowed() && ($this->role() === PanelRole::Admin || (int) $review->artist_id === (int) $user->id);
    }

    public function resend(User $user, CustomerReview $review): Response
    {
        return $this->role() === PanelRole::Admin && ! SpaSession::isStudioAdmin() ? Response::allow() : Response::deny('Only an admin can resend review emails.');
    }

    private function role(): ?PanelRole
    {
        return PanelRole::tryFrom((string) SpaSession::role());
    }
}
