<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** An artist card with the current plan (Admin › Subscriptions, Sales › Subscriptions). @mixin User */
final class ArtistPlanCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $present = app(SubscriptionPresenter::class);
        $s = $this->resource->subscription;

        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'username' => (string) $this->username,
            'email' => (string) $this->email,
            'phone' => $this->phone,
            'avatarUrl' => $present->artist($this->resource)['avatarUrl'] ?? null,
            'plan' => $present->badge($s),
            'planId' => $s ? $present->planIdOf($s) : null,
            'pill' => $s ? $present->pill($s) : null,
            'expiresAt' => $s ? $present->day($s->expires_at) : null,
            'expired' => $s ? $present->isExpired($s) : false,
            'isAdminAssigned' => (bool) ($s?->is_admin_assigned ?? false),
            'futurePaymentsStopped' => (bool) ($s?->future_payments_stopped ?? false),
        ];
    }
}
