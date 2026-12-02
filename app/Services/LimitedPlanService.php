<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionSuccessLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Limited Access plan (subscription_id = 4, tier_state = tier_l) helpers.
 *
 * Limited is the default plan: an artist with no active plan is placed on it,
 * and an artist can switch to it whenever they are not on an active paid plan.
 */
class LimitedPlanService
{
    const PLAN_ID = 4;

    /**
     * Active statuses that count as a usable plan (mirrors CheckArtistSubscription).
     */
    const ACTIVE_STATUSES = ['Paid', 'Active', 'Processing Payment', 'Renew', 'Limited'];

    public function now(): Carbon
    {
        return Carbon::now('America/Los_Angeles');
    }

    /**
     * Current usable (active + not expired) subscription, or null.
     */
    public function activeSubscription(int $userId): ?Subscription
    {
        $now = $this->now();

        return Subscription::where('user_id', $userId)
            ->where('is_plan_active', 1)
            ->where('expires_at', '>', $now)
            ->where(function ($q) {
                $q->whereIn('status', self::ACTIVE_STATUSES)
                    ->orWhere('subscription_id', self::PLAN_ID);
            })
            ->latest('id')
            ->first();
    }

    /**
     * Active, not expired, paid plan (price > 0), or null.
     */
    public function activePaidSubscription(int $userId): ?Subscription
    {
        return Subscription::where('user_id', $userId)
            ->where('is_plan_active', 1)
            ->where('subscription_plan', '>', 0)
            ->whereIn('status', ['Paid', 'Active', 'Processing Payment', 'Renew'])
            ->where('expires_at', '>', $this->now())
            ->latest('id')
            ->first();
    }

    /**
     * Active Limited Access subscription (any expiry), or null.
     */
    public function activeLimitedSubscription(int $userId): ?Subscription
    {
        return Subscription::where('user_id', $userId)
            ->where('subscription_id', self::PLAN_ID)
            ->where('is_plan_active', 1)
            ->where('tier_state', Subscription::TIER_STATE_LIMITED)
            ->latest('id')
            ->first();
    }

    /**
     * Put the artist on Limited Access.
     *
     * - Already on an active Limited plan  -> returns it (no duplicate rows).
     * - On an active paid plan             -> returns null (caller decides).
     * - Otherwise: closes any active free/trial rows and creates a Limited plan.
     *
     * Paid rows that are inactive/failed are left untouched so payment retry
     * flows keep working; a later successful payment deactivates the Limited row.
     */
    public function activate(int $userId): ?Subscription
    {
        if ($this->activePaidSubscription($userId)) {
            return null;
        }

        return DB::transaction(function () use ($userId) {
            $now = $this->now();

            $existing = $this->activeLimitedSubscription($userId);
            if ($existing && $existing->expires_at && Carbon::parse($existing->expires_at)->endOfDay()->isFuture()) {
                return $existing;
            }

            // Close the expired trial / free plan rows (and an expired Limited row).
            Subscription::where('user_id', $userId)
                ->where('subscription_id', self::PLAN_ID)
                ->where('is_plan_active', 1)
                ->get()
                ->each(function ($sub) {
                    $sub->update([
                        'is_plan_active' => 0,
                        'status' => $sub->tier_state === Subscription::TIER_STATE_LIMITED ? 'Inactive' : 'Expired',
                    ]);
                });

            $limited = Subscription::create([
                'user_id' => $userId,
                'subscription_id' => self::PLAN_ID,
                'subscription_plan' => 0,
                'plan_name' => 'Limited',
                'tier_state' => Subscription::TIER_STATE_LIMITED,
                'status' => 'Limited',
                'is_plan_active' => 1,
                'subscription_date' => $now->format('Y-m-d'),
                'expires_at' => $now->copy()->addMonth()->format('Y-m-d'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->createSuccessLog($limited);

            Log::info("Limited Access plan #{$limited->id} activated for user #{$userId}");

            return $limited;
        });
    }

    /**
     * Give Limited Access by default when the artist has no usable plan.
     * Returns the new Limited subscription, or null when nothing changed.
     */
    public function ensureDefaultPlan(int $userId): ?Subscription
    {
        if ($this->activeSubscription($userId)) {
            return null;
        }

        return $this->activate($userId);
    }

    /**
     * Daily safety net: every artist whose plan ended (free/trial plan expired,
     * paid plan expired, renewal or payment failed, plan cancelled) and who has
     * no usable plan left is moved to Limited Access, so access is never lost.
     * Returns the number of artists moved to Limited.
     */
    public function applyToArtistsWithoutPlan(): int
    {
        $now = $this->now();

        $userIds = Subscription::query()
            ->select('user_id')
            ->distinct()
            ->whereNotExists(function ($q) use ($now) {
                $q->select(DB::raw(1))
                    ->from('subscriptions as s2')
                    ->whereColumn('s2.user_id', 'subscriptions.user_id')
                    ->where('s2.is_plan_active', 1)
                    ->where('s2.expires_at', '>', $now)
                    ->where(function ($w) {
                        $w->whereIn('s2.status', self::ACTIVE_STATUSES)
                            ->orWhere('s2.subscription_id', self::PLAN_ID);
                    });
            })
            ->whereIn('user_id', function ($q) {
                $q->select('id')->from('users');
            })
            ->pluck('user_id');

        $count = 0;
        foreach ($userIds as $userId) {
            try {
                if ($this->ensureDefaultPlan((int) $userId)) {
                    $count++;
                }
            } catch (\Exception $e) {
                Log::error("Limited Access auto-apply failed for user #{$userId}: " . $e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Close the Limited plan once a paid plan becomes active.
     */
    public function deactivateLimited(int $userId): void
    {
        Subscription::where('user_id', $userId)
            ->where('subscription_id', self::PLAN_ID)
            ->where('tier_state', Subscription::TIER_STATE_LIMITED)
            ->where('is_plan_active', 1)
            ->update(['is_plan_active' => 0, 'status' => 'Inactive']);
    }

    protected function createSuccessLog(Subscription $subscription): void
    {
        try {
            SubscriptionSuccessLog::create([
                'subscription_id' => $subscription->id,
                'user_id' => $subscription->user_id,
                'stripe_customer_id' => null,
                'stripe_payment_intent_id' => null,
                'plan_name' => 'Limited Access',
                'amount_paid' => 0,
                'paid_at' => $this->now(),
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to create success log for subscription #{$subscription->id}: " . $e->getMessage());
        }
    }
}
