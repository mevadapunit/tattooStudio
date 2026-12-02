<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Billing;

use App\Domain\Billing\Services\RetryLinks;
use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\SubscriptionFailureLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A failed ACH payment with the admin's email / retry-link actions. @mixin SubscriptionFailureLog */
final class FailureLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $present = app(SubscriptionPresenter::class);
        $closed = app(RetryLinks::class)->isClosed($this->resource);

        return [
            'id' => (int) $this->id,
            'artist' => $present->artist($this->user) ?? ['id' => (int) $this->user_id, 'name' => 'Deleted artist', 'email' => '', 'username' => null, 'avatarUrl' => null],
            'stripe' => [
                'customerId' => $this->stripe_customer_id,
                'paymentMethodId' => $this->ach_payment_method_id,
                'paymentIntentId' => $this->stripe_payment_intent_id,
                'setupIntentId' => $this->setup_intent_id,
            ],
            'planName' => (string) $this->plan_name,
            'price' => (float) $this->payment_price,
            'code' => $this->failure_code,
            'reason' => $this->failure_reason,
            'attempt' => (int) $this->attempt_number,
            'retryAllowed' => (bool) $this->retry_allowed,
            'status' => (string) $this->status,
            'emailSentAt' => $present->stamp($this->email_sent_at),
            'reminderSentAt' => $present->stamp($this->reminder_sent_at),
            'linkExpiresAt' => $present->stamp($this->next_retry_at),
            'createdAt' => $present->stamp($this->created_at),
            'canSendEmail' => ! $closed,
            'canSendLink' => ! $closed && (bool) $this->retry_allowed,
        ];
    }
}
