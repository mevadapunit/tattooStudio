<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Spa\Enums\PanelRole;
use App\Models\Referral;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/**
 * Artist-to-artist referrals. Artists (not the front desk, not on Limited Access) refer and
 * manage their own; the referred artist answers the ones sent to their email; admins oversee all.
 * Rows outside these rules are looked up as 404 by the controller.
 */
final class ReferralPolicy
{
    public function viewAny(User $user): Response
    {
        $role = $this->role();
        if ($role !== PanelRole::Artist || SpaSession::isStudioAdmin()) {
            return Response::deny('Referrals are for artists.');
        }
        $plan = SpaSession::plan($user, $role->value, false);

        return $plan['limited'] ? Response::deny((string) $plan['message'], 'PLAN_RESTRICTED') : Response::allow();
    }

    public function create(User $user): Response
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Referral $referral): bool
    {
        return $this->viewAny($user)->allowed() && (int) $referral->artist_id === (int) $user->id;
    }

    public function delete(User $user, Referral $referral): bool
    {
        return $this->update($user, $referral);
    }

    /** The referred artist accepting or rejecting from Incoming requests. */
    public function answer(User $user, Referral $referral): bool
    {
        return $this->viewAny($user)->allowed()
            && (int) $referral->artist_id !== (int) $user->id
            && strcasecmp(trim((string) $referral->referred_email), trim((string) $user->email)) === 0;
    }

    public function oversee(User $user): Response
    {
        return $this->role() === PanelRole::Admin ? Response::allow() : Response::deny('Only admins can see every referral.');
    }

    private function role(): ?PanelRole
    {
        return PanelRole::tryFrom((string) SpaSession::role());
    }
}
