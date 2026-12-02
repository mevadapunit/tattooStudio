<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\SubscriptionSuccessLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A successful subscription payment or activation. @mixin SubscriptionSuccessLog */
final class SuccessLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $present = app(SubscriptionPresenter::class);

        return [
            'id' => (int) $this->id,
            'artist' => $present->artist($this->user) ?? ['id' => (int) $this->user_id, 'name' => 'Deleted artist', 'email' => '', 'username' => null, 'avatarUrl' => null],
            'planName' => (string) $this->plan_name,
            'amountPaid' => (float) $this->amount_paid,
            'stripeCustomerId' => $this->stripe_customer_id,
            'paymentIntentId' => $this->stripe_payment_intent_id,
            'subscriptionId' => $this->subscription_id ? (int) $this->subscription_id : null,
            'paidAt' => $present->stamp($this->paid_at),
        ];
    }
}
