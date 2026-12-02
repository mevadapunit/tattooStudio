<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Support\BillingRules;
use App\Domain\Billing\Support\SubscriptionPresenter;
use App\Models\AchDetail;
use App\Models\Subscription;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionSuccessLog;
use App\Models\User;
use App\Services\LimitedPlanService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Artist › Subscription & billing: plans with their button state, current / active paid plan,
 * status banner, banks, next charge, referral credit, periods and payments.
 */
final class ArtistBillingOverview
{
    public const MOVED_TO_LIMITED = 'You do not have an active plan, so you have been moved to the Limited Access plan. Upgrade your subscription anytime to unlock all features.';

    public function __construct(
        private readonly SubscriptionPresenter $present,
        private readonly PlanCatalog $catalog,
        private readonly LimitedPlanService $limited,
        private readonly ReferralCredit $credit,
        private readonly StripeGateway $stripe,
    ) {}

    /** @return array<string, mixed> */
    public function build(User $artist, bool $impersonating): array
    {
        // No usable plan → Limited Access by default (not while an admin or sales rep is impersonating).
        $moved = ! $impersonating && $this->limited->ensureDefaultPlan((int) $artist->id);
        $today = $this->present->today();
        $catalog = $this->catalog->catalog();
        $current = Subscription::query()->where('user_id', $artist->id)->where('is_plan_active', 1)->orderByDesc('created_at')->orderByDesc('id')->first();
        $activePaid = $this->activePaid((int) $artist->id);
        $rows = Subscription::query()->where('user_id', $artist->id)->orderByDesc('created_at')->orderByDesc('id')->limit(100)->get();
        $successes = SubscriptionSuccessLog::query()->where('user_id', $artist->id)->orderByDesc('paid_at')->limit(50)->get();
        $failures = SubscriptionFailureLog::query()->where('user_id', $artist->id)->orderByDesc('created_at')->limit(50)->get();

        $onLimited = $current && $current->tier_state === 'tier_l';
        $onTrial = $current && ! $onLimited && $this->present->planIdOf($current) === BillingRules::LIMITED_PLAN_ID && ! $this->present->isExpired($current);
        $lastNonLimited = $rows->first(fn (Subscription $r) => $r->tier_state !== 'tier_l');
        $trialEnded = $onLimited && $lastNonLimited && $this->present->planIdOf($lastNonLimited) === BillingRules::LIMITED_PLAN_ID && (int) $lastNonLimited->is_plan_active !== 1
            && $lastNonLimited->expires_at && Carbon::parse($lastNonLimited->expires_at, BillingRules::TZ)->gt($today->copy()->subDays(45)) ? $lastNonLimited : null;

        $plans = array_map(function (array $p) use ($onLimited, $onTrial, $activePaid): array {
            $state = match (true) {
                $p['id'] === BillingRules::LIMITED_PLAN_ID || $p['price'] <= 0 => $onLimited ? 'limited_active' : ($activePaid ? 'unavailable' : ($onTrial ? 'trial_active' : 'continue_limited')),
                $activePaid && $this->present->planIdOf($activePaid) === $p['id'] => 'current',
                default => $activePaid ? 'switch' : 'subscribe',
            };

            return $p + ['state' => $state];
        }, $catalog['plans']);

        $failedReason = [];
        foreach ($failures as $f) {
            $failedReason[(int) $f->subscription_id] ??= $f->failure_reason;
        }

        return [
            'stripe' => ['configured' => $this->stripe->configured(), 'publishableKey' => $this->stripe->publishableKey(), 'mode' => $this->stripe->mode()],
            'plans' => $plans,
            'sections' => $catalog['sections'],
            'current' => $current ? $this->present->subscription($current) : null,
            'activePaid' => $activePaid ? $this->present->subscription($activePaid) : null,
            'banner' => $this->banner($rows, $successes, $failures, $activePaid, $today),
            'notice' => $moved ? ['kind' => 'moved_to_limited', 'trialEnded' => (bool) session('trial_expired'), 'message' => self::MOVED_TO_LIMITED] : null,
            'trialExpired' => (bool) session('trial_expired') || $current?->tier_state === 'tier_t' || (bool) $trialEnded,
            'trialEndedId' => $trialEnded?->id ?? ($current?->tier_state === 'tier_t' ? $current->id : null),
            'banks' => AchDetail::query()->where('user_id', $artist->id)->orderByDesc('is_primary')->orderByDesc('created_at')->get()->map(fn (AchDetail $a) => $this->present->bank($a))->all(),
            'nextCharge' => $this->nextCharge($artist, $activePaid),
            'availableCredit' => $this->credit->available((int) $artist->id),
            'history' => $rows->map(fn (Subscription $r): array => $this->present->subscription($r) + ['failureReason' => $r->status === 'Failed' ? ($failedReason[(int) $r->id] ?? null) : null])->all(),
            'payments' => $this->payments($successes, $failures),
        ];
    }

    /** The active paid plan (Paid / Active / Processing / Renew, price > 0, not expired). */
    public function activePaid(int $userId): ?Subscription
    {
        return Subscription::query()->where('user_id', $userId)->where('is_plan_active', 1)
            ->whereIn('status', BillingRules::PAID_STATUSES)
            ->where('expires_at', '>', Carbon::now(BillingRules::TZ))
            ->whereRaw('CAST(subscription_plan AS DECIMAL(12,2)) > 0')
            ->orderByDesc('created_at')->orderByDesc('id')->first();
    }

    /** @return array{date:?string, amount:float, credit:float, net:float}|null */
    private function nextCharge(User $artist, ?Subscription $paid): ?array
    {
        if (! $paid || $paid->future_payments_stopped || $paid->is_admin_assigned || ! $paid->ach_payment_method_id) {
            return null;
        }
        $amount = (float) $paid->subscription_plan;

        return ['date' => $this->present->day($paid->expires_at), 'amount' => $amount] + $this->credit->preview((int) $artist->id, $amount);
    }

    /**
     * First match wins, as in the Blade page: failed → max attempts / stopped → verification →
     * retrying → processing → active.
     *
     * @param  Collection<int, Subscription>  $rows
     * @param  Collection<int, SubscriptionSuccessLog>  $successes
     * @param  Collection<int, SubscriptionFailureLog>  $failures
     * @return array<string, mixed>|null
     */
    private function banner(Collection $rows, Collection $successes, Collection $failures, ?Subscription $paid, $today): ?array
    {
        $latestAt = $rows->first()?->created_at;
        $newer = fn (SubscriptionFailureLog $l): bool => $latestAt && Carbon::parse($latestAt)->gt(Carbon::parse($l->created_at));

        $pending = $failures->first(fn (SubscriptionFailureLog $l) => $l->status === 'Pending' && $l->retry_allowed && (int) $l->attempt_number < RetryLinks::MAX_ATTEMPTS);
        if ($pending && ! $successes->contains(fn (SubscriptionSuccessLog $s) => (int) $s->subscription_id === (int) $pending->subscription_id && Carbon::parse($s->created_at)->gt(Carbon::parse($pending->created_at)))) {
            $expires = $pending->next_retry_at;

            return [
                'kind' => 'failed',
                'failureLogId' => (int) $pending->id,
                'planName' => (string) $pending->plan_name,
                'amount' => (float) $pending->payment_price,
                'reason' => $pending->failure_reason,
                'attempt' => (int) $pending->attempt_number,
                'attemptsLeft' => max(0, RetryLinks::MAX_ATTEMPTS - (int) $pending->attempt_number),
                'expiresAt' => $this->present->stamp($expires),
                'expired' => ! $expires || Carbon::parse($expires)->isPast(),
            ];
        }
        $stopped = $failures->first(fn (SubscriptionFailureLog $l) => $l->status === 'Stopped');
        if ($stopped && ! $newer($stopped)) {
            return ['kind' => (int) $stopped->attempt_number >= RetryLinks::MAX_ATTEMPTS ? 'max_attempts' : 'stopped', 'planName' => (string) $stopped->plan_name, 'reason' => $stopped->failure_reason];
        }
        $verifying = $rows->first(fn (Subscription $r) => (in_array($r->status, BillingRules::VERIFICATION_STATUSES, true) || $r->verification_required) && $r->expires_at && ! $this->present->isExpired($r));
        if ($verifying) {
            return ['kind' => 'verification', 'subscriptionId' => (int) $verifying->id, 'planName' => (string) $verifying->plan_name, 'verificationUrl' => $verifying->verification_url];
        }
        $retried = $failures->first(fn (SubscriptionFailureLog $l) => $l->status === 'Retried');
        if ($retried && ! $newer($retried)) {
            return ['kind' => 'retrying', 'planName' => (string) $retried->plan_name, 'subscriptionId' => $retried->subscription_id ? (int) $retried->subscription_id : null];
        }
        $processing = $rows->first(fn (Subscription $r) => $r->status === 'Processing Payment' && (int) $r->is_plan_active === 1);
        if ($processing) {
            return ['kind' => 'processing', 'subscriptionId' => (int) $processing->id, 'planName' => (string) $processing->plan_name];
        }

        return $paid ? ['kind' => 'active', 'planName' => (string) $paid->plan_name] : null;
    }

    /**
     * @param  Collection<int, SubscriptionSuccessLog>  $successes
     * @param  Collection<int, SubscriptionFailureLog>  $failures
     * @return list<array<string, mixed>>
     */
    private function payments(Collection $successes, Collection $failures): array
    {
        $rows = $successes->map(fn (SubscriptionSuccessLog $s): array => [
            'id' => 's'.$s->id, 'kind' => 'success', 'date' => $this->present->stamp($s->paid_at), 'planName' => (string) $s->plan_name,
            'amount' => (float) $s->amount_paid, 'status' => 'Paid', 'reason' => null, 'reference' => $s->stripe_payment_intent_id,
        ])->concat($failures->map(fn (SubscriptionFailureLog $f): array => [
            'id' => 'f'.$f->id, 'kind' => 'failure', 'date' => $this->present->stamp($f->created_at), 'planName' => (string) $f->plan_name,
            'amount' => (float) $f->payment_price, 'status' => (string) $f->status, 'reason' => $f->failure_reason, 'reference' => $f->stripe_payment_intent_id,
        ]));

        return $rows->sortByDesc('date')->take(60)->values()->all();
    }
}
