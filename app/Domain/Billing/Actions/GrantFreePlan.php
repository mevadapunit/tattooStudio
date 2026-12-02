<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\AdminActionType;
use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Services\SubscriptionLedger;
use App\Domain\Billing\Support\BillingRules;
use App\Mail\FreePlanAssignedMail;
use App\Models\Subscription;
use App\Models\SubscriptionAdminLog;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Admin grants the free plan (plan 4) with full access for 2 months; the artist is emailed. */
final class GrantFreePlan
{
    public function __construct(private readonly SubscriptionLedger $ledger) {}

    public function handle(User $artist, User $admin, ?string $notes): Subscription
    {
        $plan = SubscriptionPlan::find(BillingRules::LIMITED_PLAN_ID) ?? throw BillingFailure::notFound('The free plan');
        $today = Carbon::now(BillingRules::TZ)->startOfDay();
        $expires = $today->copy()->addMonthsNoOverflow(2);

        $row = DB::transaction(function () use ($artist, $admin, $plan, $notes, $today, $expires): Subscription {
            $this->ledger->lock((int) $artist->id);
            $old = $this->ledger->current((int) $artist->id);
            $this->ledger->closeActive((int) $artist->id, 'Inactive');
            $this->ledger->resolveOpenFailures((int) $artist->id);
            $row = Subscription::create([
                'user_id' => $artist->id,
                'subscription_id' => $plan->id,
                'subscription_plan' => '0',
                'plan_name' => $plan->name,
                'status' => 'Active',
                'is_plan_active' => 1,
                'is_admin_assigned' => 1,
                'tier_state' => null,
                'full_name' => $artist->name,
                'ref_info' => 'TattooMe Subscription',
                'amount_paid' => 0,
                'subscription_date' => $today->toDateString(),
                'expires_at' => $expires->toDateString(),
            ]);
            $this->ledger->logSuccess($row, 0.0);
            SubscriptionAdminLog::create([
                'user_id' => $artist->id,
                'admin_id' => $admin->id,
                'old_subscription_id' => $old?->id,
                'new_subscription_id' => $row->id,
                'old_plan_id' => $old?->subscription_id,
                'new_plan_id' => $plan->id,
                'old_plan_name' => $old?->plan_name,
                'new_plan_name' => $plan->name,
                'old_plan_price' => $old ? (float) $old->subscription_plan : null,
                'new_plan_price' => 0,
                'expiry_date' => $expires->toDateString(),
                'action_type' => AdminActionType::FreePlan->value,
                'duration_type' => 'free_plan',
                'notes' => $notes,
                'status' => 'completed',
            ]);

            return $row;
        });

        try {
            Mail::to($artist->email)->send(new FreePlanAssignedMail($artist, $admin, $row, $expires->format('M j, Y')));
        } catch (Throwable $e) {
            Log::error('Free plan email failed for artist #'.$artist->id.': '.$e->getMessage());
        }
        $this->ledger->notify((int) $artist->id, (int) $admin->id, 'Free plan assigned', "You have full access until {$expires->format('M j, Y')}.");

        return $row;
    }
}
