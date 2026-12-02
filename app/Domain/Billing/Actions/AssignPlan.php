<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\DTOs\AssignPlanData;
use App\Domain\Billing\Enums\AdminActionType;
use App\Domain\Billing\Enums\AssignDuration;
use App\Domain\Billing\Exceptions\BillingFailure;
use App\Domain\Billing\Services\SubscriptionLedger;
use App\Domain\Billing\Support\BillingRules;
use App\Models\Subscription;
use App\Models\SubscriptionAdminLog;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Admin assigns a plan by hand: the active plan is cancelled, a new admin-assigned row starts today
 * (recorded as $0, no Stripe, never auto-renews), plus a $0 success log and an audit log entry.
 */
final class AssignPlan
{
    public function __construct(private readonly SubscriptionLedger $ledger) {}

    public function handle(User $artist, User $admin, AssignPlanData $data): Subscription
    {
        $plan = SubscriptionPlan::find($data->planId) ?? throw BillingFailure::invalid('Choose a plan', ['planId' => 'Choose a plan']);
        $today = Carbon::now(BillingRules::TZ)->startOfDay();
        $expires = $this->expiry($data, $today);
        $price = (float) $plan->price;
        $free = (int) $plan->id === BillingRules::LIMITED_PLAN_ID || $price <= 0;

        $row = DB::transaction(function () use ($artist, $admin, $plan, $data, $today, $expires, $price, $free): Subscription {
            $this->ledger->lock((int) $artist->id);
            $old = $this->ledger->current((int) $artist->id);
            $this->ledger->closeActive((int) $artist->id, 'Cancelled');
            $this->ledger->resolveOpenFailures((int) $artist->id);

            $row = Subscription::create([
                'user_id' => $artist->id,
                'subscription_id' => $plan->id,
                'subscription_plan' => number_format($price, 2, '.', ''),
                'plan_name' => $plan->name,
                'status' => $free ? 'Active' : 'Paid',
                'is_plan_active' => 1,
                'is_admin_assigned' => 1,
                'tier_state' => null,
                'full_name' => $artist->name,
                'amount_paid' => 0,
                'subscription_date' => $today->toDateString(),
                'expires_at' => $expires->toDateString(),
                'ref_info' => 'Assigned by admin',
            ]);
            // Admin assignments record $0 (the old screen logged the plan price as revenue).
            $this->ledger->logSuccess($row, 0.0);
            $oldPrice = $old ? (float) $old->subscription_plan : 0.0;
            SubscriptionAdminLog::create([
                'user_id' => $artist->id,
                'admin_id' => $admin->id,
                'old_subscription_id' => $old?->id,
                'new_subscription_id' => $row->id,
                'old_plan_id' => $old?->subscription_id,
                'new_plan_id' => $plan->id,
                'old_plan_name' => $old?->plan_name,
                'new_plan_name' => $plan->name,
                'old_plan_price' => $old ? $oldPrice : null,
                'new_plan_price' => $price,
                'expiry_date' => $expires->toDateString(),
                'action_type' => ($old ? AdminActionType::forPriceChange($oldPrice, $price) : AdminActionType::ManualAssign)->value,
                'duration_type' => $data->duration->stored(),
                'manual_years' => $data->duration === AssignDuration::Years ? $data->years : null,
                'notes' => $data->notes,
                'status' => 'completed',
            ]);

            return $row;
        });

        $this->ledger->notify((int) $artist->id, (int) $admin->id, 'Your plan was updated', "You're now on {$plan->name} until {$expires->format('M j, Y')}.");

        return $row;
    }

    private function expiry(AssignPlanData $data, CarbonInterface $today): CarbonInterface
    {
        return match ($data->duration) {
            AssignDuration::Years => $today->copy()->addYearsNoOverflow(max(1, (int) $data->years)),
            AssignDuration::Date => $this->customDate((string) $data->expiryDate, $today),
            AssignDuration::Auto => $today->copy()->addYearNoOverflow(),
        };
    }

    private function customDate(string $value, CarbonInterface $today): CarbonInterface
    {
        $date = Carbon::parse($value, BillingRules::TZ)->startOfDay();
        if ($date->lte($today)) {
            throw BillingFailure::invalid('The expiry date must be after today.', ['expiryDate' => 'Pick a date after today']);
        }

        return $date;
    }
}
