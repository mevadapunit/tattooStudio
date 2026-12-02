<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscription;
use App\Models\Referral;
use App\Models\AchDetail;
use App\Models\SubscriptionSuccessLog;
use App\Services\StripeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RenewAchSubscriptions extends Command
{
    protected $signature = 'subscriptions:renew-ach';
    protected $description = 'Process ACH subscriptions due today - reuses payment methods and applies available referral credits';

    public function handle(StripeService $stripe)
    {
        $this->info('Starting ACH subscription renewal process...');

        // Deactivate all previously expired free plan subscriptions
        // Subscription::where('subscription_id', 4)
        //     ->where('expires_at', '<', Carbon::now('America/Los_Angeles'))
        //     ->update(['is_plan_active' => 0, 'status' => 'Inactive']);


        // ============================================================
        // FREE / LIMITED PLAN (subscription_id = 4) — Auto-Renew or Deactivate
        // ============================================================
        $limitedToday = Carbon::now('America/Los_Angeles')->startOfDay();

        $expiredLimited = Subscription::where('subscription_id', 4)
            ->where('is_plan_active', 1)
            ->where('expires_at', '<', $limitedToday->toDateString())
            ->get();

        $limitedRenewed = 0;
        $limitedSkipped = 0;

        foreach ($expiredLimited as $sub) {
            $hasPaidPlan = Subscription::where('user_id', $sub->user_id)
                ->where('is_plan_active', 1)
                ->where('status', 'Paid')
                ->where('expires_at', '>', $limitedToday->toDateString())
                ->exists();

            $sub->update(['is_plan_active' => 0, 'status' => 'Inactive']);

            if ($hasPaidPlan) {
                $limitedSkipped++;
                continue;
            }

            if ($sub->tier_state === 'tier_l') {
                $newSub = Subscription::create([
                    'user_id'           => $sub->user_id,
                    'subscription_id'   => 4,
                    'subscription_plan' => 0,
                    'plan_name'         => 'Limited',
                    'tier_state'        => 'tier_l',
                    'status'            => 'Limited',
                    'is_plan_active'    => 1,
                    'subscription_date' => Carbon::parse($sub->expires_at)->format('Y-m-d'),
                    'expires_at'        => Carbon::parse($sub->expires_at)->addMonth()->format('Y-m-d'),
                ]);

                $this->createSuccessLog($newSub, null);

                $limitedRenewed++;
            }
        }

        $this->info("Limited plan: {$limitedRenewed} renewed, {$limitedSkipped} skipped (upgraded to paid)");

        //Free Plan (Limited) Check End

        Subscription::where('subscription_plan', '>', 0)
            ->where('expires_at', '<', Carbon::now('America/Los_Angeles'))
            ->where('is_plan_active', 1)
            ->update(['is_plan_active' => 0, 'status' => 'Inactive']);

        $today = Carbon::now('America/Los_Angeles')->startOfDay();
        $successCount = 0;
        $failCount = 0;

        $subscriptions = Subscription::where('is_plan_active', 1)
            ->where('status', 'Paid')
            ->where('payment_option', 'ach')
            ->where('expires_at', $today->toDateString())
            ->where('future_payments_stopped', 0)
            ->whereNull('future_payments_stopped_at')
            ->with('user')
            ->get();

        $this->info("Found " . $subscriptions->count() . " subscriptions expiring today.");

        foreach ($subscriptions as $oldSubscription) {
            try {
                // 1. Calculate next billing and expiration dates
                $nextBillingDate = $this->alignToBillingCycle($oldSubscription->expires_at);
                $nextExpirationDate = $nextBillingDate->copy()->timezone('America/Los_Angeles')->addMonth();

                // 2. Fetch the corresponding ACH details
                $achDetail = AchDetail::where('user_id', $oldSubscription->user_id)
                    ->where('id', $oldSubscription->ach_detail_id)
                    ->firstOrFail();

                // 3. Find a fresh/available referral credit for this artist (not the old copied one)
                $referralCreditApplied = 0;
                $referralId = null;

                $referral = Referral::where('artist_id', $oldSubscription->user_id)
                    ->where('status', 'Credit')
                    ->where('credit', '>', 0)
                    ->first();

                if ($referral) {
                    $referralId = $referral->id;
                    $referralCreditApplied = min($referral->credit, $oldSubscription->subscription_plan);
                }

                $finalAmount = $oldSubscription->subscription_plan - $referralCreditApplied;

                // 4. Create new subscription reusing existing Stripe IDs (No re-verification needed)
                $newSubscriptionData = [
                    'user_id'               => $oldSubscription->user_id,
                    'subscription_id'       => $oldSubscription->subscription_id,
                    'subscription_plan'     => $oldSubscription->subscription_plan,
                    'plan_name'             => $oldSubscription->plan_name,
                    'status'                => $finalAmount > 0 ? 'Processing Payment' : 'Paid',
                    'payment_option'        => 'ach',
                    'full_name'             => $achDetail->account_holder_name,
                    'acc_hold_type'         => $achDetail->account_holder_type,
                    'ach_bank_name'         => $achDetail->bank_name,
                    'ach_type'              => $achDetail->account_type,
                    'ach_routing_number'    => $achDetail->routing_number,
                    'ach_account_number'    => $achDetail->account_number,
                    'ref_info'              => $achDetail->reference_info,
                    'subscription_date'     => $nextBillingDate->format('Y-m-d'),
                    'expires_at'            => $nextExpirationDate->format('Y-m-d'),
                    'is_plan_active'        => 1,
                    'ach_detail_id'         => $achDetail->id,
                    'stripe_customer_id'    => $oldSubscription->stripe_customer_id,
                    'ach_payment_method_id' => $oldSubscription->ach_payment_method_id,
                    'setup_intent_id'       => $oldSubscription->setup_intent_id,
                    'referral_id'           => $referralId,
                    'referral_credit_applied' => $referralCreditApplied,
                    'amount_paid'           => $finalAmount == 0 ? $oldSubscription->subscription_plan : null,
                ];

                $newSubscription = Subscription::create($newSubscriptionData);

                // 5. Charge or complete setup
                if ($finalAmount > 0) {
                    if ($referral) {
                        $referral->update(['status' => 'Debit']);
                    }

                    try {
                        $paymentIntent = $stripe->createPaymentIntent(
                            $oldSubscription->stripe_customer_id,
                            $oldSubscription->ach_payment_method_id,
                            (int)($finalAmount * 100),
                            'usd',
                            "Recurring payment for {$oldSubscription->plan_name}",
                            'sub_' . $newSubscription->id . '_t' . ($newSubscription->created_at ? $newSubscription->created_at->timestamp : '')
                        );

                        $newSubscription->update([
                            'payment_intent_id' => $paymentIntent->id,
                        ]);
                    } catch (\Exception $e) {
                        if ($referral) {
                            $referral->update(['status' => 'Credit']);
                        }
                        throw $e;
                    }
                } else {
                    if ($referral) {
                        $referral->update(['status' => 'Debit']);
                    }
                }

                // // 6. Deactivate old subscription
                // $oldSubscription->update(['status' => 'Inactive', 'is_plan_active' => 0]);
                // 6. Deactivate old subscription
                $oldSubscription->update(['is_plan_active' => 0]);


                $successCount++;
                Log::info("Renewal: Subscription #{$newSubscription->id} created via existing PM. Referral applied: {$referralId}, Credit: \${$referralCreditApplied}, Charge Amount: \${$finalAmount}");

            } catch (\Exception $e) {
                Log::error("Failed to renew subscription #{$oldSubscription->id}: " . $e->getMessage());
                // $oldSubscription->update(['status' => 'Renewal Failed']);
                $oldSubscription->update(['is_plan_active' => 0]);
                $failCount++;
            }
        }

        $this->info("Completed: {$successCount} success, {$failCount} failed");

        // Plan ended (free/trial expired, paid expired, renewal failed or cancelled) and
        // no usable plan left -> auto-apply Limited Access so the artist keeps access.
        try {
            $limitedApplied = app(\App\Services\LimitedPlanService::class)->applyToArtistsWithoutPlan();
            $this->info("Limited Access auto-applied to {$limitedApplied} artist(s) without an active plan");
            Log::info("Limited Access auto-applied to {$limitedApplied} artist(s) without an active plan");
        } catch (\Exception $e) {
            Log::error('Limited Access auto-apply sweep failed: ' . $e->getMessage());
        }

        return 0;
    }

    protected function alignToBillingCycle($date)
    {
        return Carbon::parse($date)->timezone('America/Los_Angeles');
    }

    protected function createSuccessLog($subscription, $paymentIntent = null)
    {
        try {
            $displayPlanName = $subscription->plan_name ?? 'Limited';

            if ($subscription->tier_state === 'tier_l' && $subscription->plan_name === 'Limited') {
                $displayPlanName = 'Limited Access';
            }

            if ($subscription->tier_state === 'tier_t') {
                $displayPlanName = 'Trial Expired';
            }

            \App\Models\SubscriptionSuccessLog::create([
                'subscription_id' => $subscription->id,
                'user_id' => $subscription->user_id,
                'stripe_customer_id' => $subscription->stripe_customer_id ?? null,
                'stripe_payment_intent_id' => $paymentIntent ? $paymentIntent->id : null,
                'plan_name' => $displayPlanName,
                'amount_paid' => $subscription->subscription_plan ?? 0,
                'paid_at' => now('America/Los_Angeles'),
            ]);

            \Log::info("Success log created for subscription #{$subscription->id} - Plan: {$displayPlanName}");

        } catch (\Exception $e) {
            \Log::error("Failed to create success log for subscription #{$subscription->id}: " . $e->getMessage());
        }
    }
}