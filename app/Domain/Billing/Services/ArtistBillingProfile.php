<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\AchDetail;
use App\Models\Subscription;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionSuccessLog;
use App\Models\User;

/** Admin › Subscriptions › one artist: current plan, history, banks, payments, failures, plans. */
final class ArtistBillingProfile
{
    public function __construct(
        private readonly SubscriptionPresenter $present,
        private readonly SubscriptionLedger $ledger,
        private readonly PlanCatalog $catalog,
    ) {}

    /** @return array<string, mixed> */
    public function forAdmin(User $artist): array
    {
        $current = $this->ledger->current((int) $artist->id);
        $rep = $artist->created_by ? User::query()->whereKey($artist->created_by)->where('type', 'sales')->value('name') : null;

        return [
            'artist' => $this->present->artist($artist) + [
                'phone' => $artist->phone,
                'accountHold' => (int) $artist->account_hold === 1,
                'isActive' => (int) $artist->account_hold !== 1,
                'joinedAt' => $this->present->stamp($artist->created_at),
                'salesRep' => $rep,
                'stripeCustomerId' => $artist->stripe_customer_id,
            ],
            'current' => $current ? $this->present->subscription($current) : null,
            'history' => Subscription::query()->where('user_id', $artist->id)->orderByDesc('created_at')->orderByDesc('id')->limit(100)->get()
                ->map(fn (Subscription $s): array => $this->present->subscription($s))->all(),
            'banks' => AchDetail::query()->where('user_id', $artist->id)->orderByDesc('is_primary')->orderByDesc('created_at')->get()
                ->map(fn (AchDetail $a): array => $this->present->bank($a))->all(),
            'payments' => SubscriptionSuccessLog::query()->where('user_id', $artist->id)->orderByDesc('paid_at')->limit(50)->get()
                ->map(fn (SubscriptionSuccessLog $l): array => [
                    'id' => (int) $l->id,
                    'date' => $this->present->stamp($l->paid_at),
                    'planName' => (string) $l->plan_name,
                    'amount' => (float) $l->amount_paid,
                    'paymentIntentId' => $l->stripe_payment_intent_id,
                ])->all(),
            'failures' => SubscriptionFailureLog::query()->where('user_id', $artist->id)->orderByDesc('created_at')->limit(50)->get()
                ->map(fn (SubscriptionFailureLog $f): array => [
                    'id' => (int) $f->id,
                    'date' => $this->present->stamp($f->created_at),
                    'planName' => (string) $f->plan_name,
                    'amount' => (float) $f->payment_price,
                    'code' => $f->failure_code,
                    'reason' => $f->failure_reason,
                    'attempt' => (int) $f->attempt_number,
                    'status' => (string) $f->status,
                ])->all(),
            'plans' => $this->catalog->plans()->map(fn ($p): array => $this->present->plan($p))->values()->all(),
        ];
    }
}
