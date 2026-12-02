<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Models\Notification;
use App\Models\Subscription;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionSuccessLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Small writes shared by the plan changes: closing plans and failures, success logs, notifications. */
final class SubscriptionLedger
{
    /** Serialise plan changes for one artist (inside a transaction). */
    public function lock(int $userId): void
    {
        User::query()->whereKey($userId)->lockForUpdate()->first();
    }

    public function current(int $userId): ?Subscription
    {
        return Subscription::query()->where('user_id', $userId)->where('is_plan_active', 1)->orderByDesc('created_at')->orderByDesc('id')->first();
    }

    public function closeActive(int $userId, string $status): void
    {
        Subscription::query()->where('user_id', $userId)->where('is_plan_active', 1)->update(['is_plan_active' => 0, 'status' => $status]);
    }

    /** Open failures stop counting once a new plan replaces the old one. */
    public function resolveOpenFailures(int $userId): void
    {
        SubscriptionFailureLog::query()->where('user_id', $userId)->whereIn('status', ['Pending', 'Stopped', 'Retried'])->update(['status' => 'Resolved']);
    }

    public function logSuccess(Subscription $s, float $amount, ?string $paymentIntentId = null): void
    {
        SubscriptionSuccessLog::create([
            'subscription_id' => $s->id,
            'user_id' => $s->user_id,
            'stripe_customer_id' => $s->stripe_customer_id,
            'stripe_payment_intent_id' => $paymentIntentId,
            'plan_name' => $s->plan_name,
            'amount_paid' => $amount,
            'paid_at' => now('America/Los_Angeles'),
        ]);
    }

    public function notify(int $receiverId, ?int $senderId, string $title, string $message): void
    {
        try {
            Notification::create(['receiver_id' => $receiverId, 'sender_id' => $senderId, 'title' => $title, 'message' => $message, 'eRead' => false]);
        } catch (Throwable $e) {
            Log::warning('Billing notification failed: '.$e->getMessage());
        }
    }
}
