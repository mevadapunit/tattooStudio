<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Models\AchDetail;
use App\Models\Referral;
use App\Models\Subscription;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\StripeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\CardException;

/**
 * Artist ACH (Stripe) actions, copied from App\Http\Controllers\Admin\AchDetailsController
 * (store, update, setPrimary, detachAchPaymentMethod, subscribeWithAch, updatePlan and their
 * helpers). Same Stripe calls, same rows, same logs; only the return values changed:
 * every method returns ['success' => bool, 'status' => http status, 'message' => …, …].
 *
 * Changes on purpose:
 *  - plan id/price/name come from the subscription_plan row, not from the request.
 *  - bank rows are always looked up through the signed-in artist (ownership).
 */
final class AchBilling
{
    public function __construct(private readonly Request $request, private readonly StripeGateway $gateway) {}

    private function stripe(): StripeService
    {
        return $this->gateway->client();
    }

    // ── AchDetailsController@store ─────────────────────────────────────────────────────────

    public function linkBank(User $user, array $validated): array
    {
        $isFirstAch = AchDetail::where('user_id', $user->id)->doesntExist();
        $stripe = $this->stripe();

        try {
            $stripeCustomerId = $user->stripe_customer_id;
            if (! $stripeCustomerId) {
                $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
                $stripeCustomerId = $stripeCustomer->id;
                $user->stripe_customer_id = $stripeCustomerId;
                $user->save();
            }

            $result = $stripe->attachUsBankFromFc($stripeCustomerId, $validated['fc_account_id'], $this->request, $validated['full_name']);
            $bankInfo = $stripe->bankAccountInfo($result['payment_method']);

            $achDetail = AchDetail::create([
                'user_id' => $user->id,
                'bank_name' => $bankInfo['bank_name'] ?? $validated['ach_bank_name'] ?? 'Bank account',
                'account_type' => $bankInfo['account_type'] ?? 'Checking',
                'routing_number' => $bankInfo['routing_number'] ? '••••'.substr($bankInfo['routing_number'], -4) : null,
                'account_number' => $bankInfo['last4'] ? '••••'.$bankInfo['last4'] : null,
                'account_holder_name' => $validated['full_name'],
                'account_holder_type' => $validated['acc_hold_type'],
                'is_primary' => $isFirstAch,
                'reference_info' => $validated['ref_info'],
                'financial_connections_account_id' => $validated['fc_account_id'],
                'verification_method' => 'financial_connections',
            ]);

            Log::info("Bank account linked + verified instantly for user #{$user->id} (FC ".$validated['fc_account_id'].').');

            return ['success' => true, 'status' => 200, 'message' => 'Bank account linked and verified successfully!', 'achDetail' => $achDetail];
        } catch (\Exception $e) {
            Log::error('ACH save error: '.$e->getMessage());

            return ['success' => false, 'status' => 422, 'message' => 'Failed to link bank account: '.$e->getMessage()];
        }
    }

    // ── AchDetailsController@update ────────────────────────────────────────────────────────

    public function updateBank(User $user, AchDetail $achDetail, array $validated): array
    {
        $stripe = $this->stripe();

        try {
            $fcAccountId = $validated['fc_account_id'] ?? null;
            $detailsChanged = $fcAccountId && $fcAccountId !== $achDetail->financial_connections_account_id;

            if (! $detailsChanged) {
                $achDetail->update([
                    'bank_name' => $validated['ach_bank_name'] ?? $achDetail->bank_name,
                    'account_type' => $validated['ach_type'] ?? $achDetail->account_type,
                    'routing_number' => $validated['ach_routing_number'] ?? $achDetail->routing_number,
                    'account_number' => $validated['ach_account_number'] ?? $achDetail->account_number,
                    'account_holder_name' => $validated['full_name'],
                    'account_holder_type' => $validated['acc_hold_type'],
                    'reference_info' => $validated['ref_info'],
                    'financial_connections_account_id' => $fcAccountId ?? $achDetail->financial_connections_account_id,
                ]);

                return ['success' => true, 'status' => 200, 'message' => 'ACH details updated successfully!', 'achDetail' => $achDetail];
            }

            $now = Carbon::now('America/Los_Angeles');
            $subscriptions = Subscription::where('user_id', $user->id)
                ->where('ach_detail_id', $achDetail->id)
                ->whereIn('status', ['Active', 'Paid', 'Renew', 'Processing Payment', 'Pending Verification', 'Failed'])
                ->where('expires_at', '>', $now)
                ->get();

            if ($subscriptions->isEmpty()) {
                $subscriptions = Subscription::where('user_id', $user->id)
                    ->whereIn('status', ['Active', 'Paid', 'Renew', 'Processing Payment', 'Pending Verification', 'Failed'])
                    ->where(fn ($q) => $q->where('expires_at', '>', $now)->orWhereNull('expires_at'))
                    ->orderByDesc('id')
                    ->get();
            }

            foreach ($subscriptions as $sub) {
                if ($sub->ach_detail_id != $achDetail->id) {
                    $sub->update(['ach_detail_id' => $achDetail->id]);
                }
            }

            foreach ($subscriptions as $subscription) {
                if ($subscription->ach_payment_method_id && $user->stripe_customer_id) {
                    try {
                        $stripe->detachPaymentMethod($subscription->ach_payment_method_id, $user->stripe_customer_id);
                        Log::info("Detached old PaymentMethod {$subscription->ach_payment_method_id} for ACH update");
                    } catch (\Exception $e) {
                        Log::warning('Could not detach old PaymentMethod: '.$e->getMessage());
                    }
                }
            }

            if (! $user->stripe_customer_id) {
                $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
                $user->stripe_customer_id = $stripeCustomer->id;
                $user->save();
            }

            $result = $stripe->attachUsBankFromFc($user->stripe_customer_id, $fcAccountId, $this->request, $validated['full_name']);
            $bankInfo = $stripe->bankAccountInfo($result['payment_method']);

            foreach ($subscriptions as $subscription) {
                $subscription->update(['ach_payment_method_id' => $result['payment_method']->id]);
            }

            $latestSubscription = $subscriptions->sortByDesc('id')->first();
            if ($latestSubscription) {
                $relatedFailureLog = SubscriptionFailureLog::where('subscription_id', $latestSubscription->id)
                    ->whereIn('status', ['Pending', 'Stopped'])
                    ->latest()
                    ->first();

                DB::table('ach_update_history')->insert([
                    'user_id' => $user->id,
                    'subscription_id' => $latestSubscription->id,
                    'failure_log_id' => $relatedFailureLog->id ?? null,
                    'old_ach_detail_id' => $achDetail->id,
                    'old_account_number' => $achDetail->getOriginal('account_number'),
                    'old_routing_number' => $achDetail->getOriginal('routing_number'),
                    'old_bank_name' => $achDetail->getOriginal('bank_name'),
                    'old_account_holder_name' => $achDetail->getOriginal('account_holder_name'),
                    'old_account_type' => $achDetail->getOriginal('account_type'),
                    'old_account_holder_type' => $achDetail->getOriginal('account_holder_type'),
                    'old_payment_method_id' => $latestSubscription->getOriginal('ach_payment_method_id'),
                    'new_ach_detail_id' => $achDetail->id,
                    'new_account_number' => $bankInfo['last4'] ? '••••'.$bankInfo['last4'] : null,
                    'new_routing_number' => $bankInfo['routing_number'] ? '••••'.substr($bankInfo['routing_number'], -4) : null,
                    'new_bank_name' => $bankInfo['bank_name'] ?? $validated['ach_bank_name'] ?? null,
                    'new_account_holder_name' => $validated['full_name'],
                    'new_account_type' => $bankInfo['account_type'] ?? 'Checking',
                    'new_account_holder_type' => $validated['acc_hold_type'],
                    'new_payment_method_id' => $result['payment_method']->id,
                    'stripe_customer_id' => $user->stripe_customer_id,
                    'setup_intent_id' => $result['setup_intent']->id,
                    'financial_connections_account_id' => $fcAccountId,
                    'verification_url' => null,
                    'verification_status' => 'succeeded',
                    'verification_completed_at' => Carbon::now('America/Los_Angeles'),
                    'created_at' => Carbon::now('America/Los_Angeles'),
                    'updated_at' => Carbon::now('America/Los_Angeles'),
                ]);
            }

            // A bank change never charges the current plan; the new bank is used from the next payment.
            $achDetail->update([
                'bank_name' => $bankInfo['bank_name'] ?? $validated['ach_bank_name'] ?? 'Bank account',
                'account_type' => $bankInfo['account_type'] ?? 'Checking',
                'routing_number' => $bankInfo['routing_number'] ? '••••'.substr($bankInfo['routing_number'], -4) : null,
                'account_number' => $bankInfo['last4'] ? '••••'.$bankInfo['last4'] : null,
                'account_holder_name' => $validated['full_name'],
                'account_holder_type' => $validated['acc_hold_type'],
                'reference_info' => $validated['ref_info'],
                'financial_connections_account_id' => $fcAccountId,
                'verification_method' => 'financial_connections',
            ]);

            return ['success' => true, 'status' => 200, 'message' => 'ACH details updated successfully! Old payment method detached, new one attached.', 'achDetail' => $achDetail];
        } catch (ApiErrorException $e) {
            Log::error('Stripe error updating ACH: '.$e->getMessage());

            return ['success' => false, 'status' => 422, 'message' => 'ACH update failed: '.$e->getMessage()];
        } catch (\Exception $e) {
            Log::error('Error updating ACH details: '.$e->getMessage());

            return ['success' => false, 'status' => 500, 'message' => 'Failed to update ACH details: '.$e->getMessage()];
        }
    }

    // ── AchDetailsController@detachAchPaymentMethod ("Stop future payments") ──────────────

    public function stopFuturePayments(User $user, AchDetail $achDetail): array
    {
        $subscriptions = Subscription::where('user_id', $user->id)
            ->where('ach_detail_id', $achDetail->id)
            ->whereIn('status', ['Active', 'Paid', 'Renew', 'Processing Payment'])
            ->where('expires_at', '>', Carbon::now('America/Los_Angeles'))
            ->get();

        if ($subscriptions->isEmpty()) {
            return ['success' => false, 'status' => 404, 'message' => 'No active subscriptions found using this ACH detail.'];
        }

        $stripe = $this->stripe();
        $detachedCount = 0;
        $errors = [];

        try {
            foreach ($subscriptions as $subscription) {
                if ($subscription->ach_payment_method_id && $user->stripe_customer_id) {
                    try {
                        $stripe->detachPaymentMethod($subscription->ach_payment_method_id, $user->stripe_customer_id);
                        $detachedCount++;
                        Log::info("Detached PaymentMethod {$subscription->ach_payment_method_id} from customer {$user->stripe_customer_id}");
                    } catch (\Exception $e) {
                        Log::warning("Could not detach PaymentMethod {$subscription->ach_payment_method_id}: ".$e->getMessage());
                        $errors[] = "PaymentMethod {$subscription->ach_payment_method_id}: ".$e->getMessage();
                    }
                }
            }

            foreach ($subscriptions as $subscription) {
                $subscription->update([
                    'future_payments_stopped' => true,
                    'future_payments_stopped_at' => Carbon::now('America/Los_Angeles'),
                ]);
            }

            $expiresAt = $subscriptions->first()->expires_at
                ? Carbon::parse($subscriptions->first()->expires_at)->format('M d, Y')
                : 'expiration';

            return [
                'success' => true,
                'status' => 200,
                'message' => "Future payments stopped. Your subscription remains active until {$expiresAt}.",
                'subscriptionsAffected' => $subscriptions->count(),
                'paymentMethodsDetached' => $detachedCount,
                'errors' => $errors,
            ];
        } catch (\Exception $e) {
            Log::error('Error detaching ACH payment method: '.$e->getMessage());

            return ['success' => false, 'status' => 500, 'message' => 'Failed to stop future payments: '.$e->getMessage()];
        }
    }

    // ── AchDetailsController@subscribeWithAch (existing bank record) ─────────────────────

    public function subscribe(User $user, SubscriptionPlan $plan, AchDetail $achDetail): array
    {
        $price = (float) $plan->price;
        $subscriptionDate = $this->calculateSubscriptionDate();
        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $price);

        $subscriptionData = [
            'user_id' => $user->id,
            'subscription_id' => $plan->id,
            'subscription_plan' => $price,
            'plan_name' => $plan->name,
            'status' => $price == 0 ? 'Pending Verification' : 'Processing Payment',
            'payment_option' => 'ach',
            'full_name' => $achDetail->account_holder_name,
            'acc_hold_type' => $achDetail->account_holder_type,
            'ach_bank_name' => $achDetail->bank_name,
            'ach_type' => $achDetail->account_type,
            'ach_routing_number' => $achDetail->routing_number,
            'ach_account_number' => $achDetail->account_number,
            'ref_info' => $achDetail->reference_info,
            'subscription_date' => $subscriptionDate->format('Y-m-d'),
            'expires_at' => $expirationDate->format('Y-m-d'),
            'is_plan_active' => $price == 0 ? 0 : 1,
            'ach_detail_id' => $achDetail->id,
            'amount_paid' => null,
        ];

        $stripe = $this->stripe();

        try {
            $stripeCustomerId = $user->stripe_customer_id;
            if (! $stripeCustomerId) {
                $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
                $stripeCustomerId = $stripeCustomer->id;
                $user->stripe_customer_id = $stripeCustomerId;
                $user->save();
            }

            $accountHolderType = $achDetail->account_holder_type === 'Personal' ? 'individual' : 'company';

            if ($achDetail->financial_connections_account_id) {
                $result = $stripe->attachUsBankFromFc($stripeCustomerId, $achDetail->financial_connections_account_id, $this->request, $achDetail->account_holder_name);
            } else {
                $result = $stripe->createSetupIntentForFreePlan($stripeCustomerId, $achDetail->account_number, $achDetail->routing_number, $achDetail->account_holder_name, $accountHolderType, $this->request);
            }

            $subscriptionData['stripe_customer_id'] = $stripeCustomerId;
            $subscriptionData['setup_intent_id'] = $result['setup_intent']->id;
            $subscriptionData['ach_payment_method_id'] = $result['payment_method']->id;
            $subscriptionData['verification_method'] = 'financial_connections';
            $subscriptionData['verification_required'] = false;
            $subscriptionData['verification_url'] = null;

            if (! $achDetail->bank_name && $achDetail->financial_connections_account_id) {
                $bankInfo = $stripe->bankAccountInfo($result['payment_method']);
                $achDetail->update([
                    'bank_name' => $bankInfo['bank_name'] ?? 'Bank account',
                    'account_type' => $bankInfo['account_type'] ?? 'Checking',
                    'routing_number' => $bankInfo['routing_number'] ? '••••'.substr($bankInfo['routing_number'], -4) : null,
                    'account_number' => $bankInfo['last4'] ? '••••'.$bankInfo['last4'] : null,
                ]);
                $subscriptionData['ach_bank_name'] = $achDetail->bank_name;
                $subscriptionData['ach_type'] = $achDetail->account_type;
                $subscriptionData['ach_routing_number'] = $achDetail->routing_number;
                $subscriptionData['ach_account_number'] = $achDetail->account_number;
            }

            $subscription = Subscription::create($subscriptionData);

            $resolvedCount = SubscriptionFailureLog::where('user_id', $user->id)
                ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
                ->update(['status' => 'Resolved']);
            if ($resolvedCount > 0) {
                Log::info("Resolved {$resolvedCount} pending failure logs for user #{$user->id} before new subscription");
            }

            if ($price > 0 && $result['setup_intent']->status === 'succeeded') {
                $this->createPaymentIntentForSubscription($user, $subscription, $stripe);
            }

            return ['success' => true, 'status' => 200, 'message' => 'Subscription submitted successfully! Bank verified instantly.', 'subscriptionId' => $subscription->id];
        } catch (CardException $e) {
            Log::error('Stripe CardException: '.$e->getError()->message);

            return ['success' => false, 'status' => 422, 'message' => 'ACH validation failed: '.$e->getError()->message];
        } catch (\Exception $e) {
            Log::error('ACH submission error: '.$e->getMessage());

            return ['success' => false, 'status' => 500, 'message' => 'Failed to submit subscription: '.$e->getMessage()];
        }
    }

    // ── AchDetailsController@updatePlan (+ updatePlanSameAch / updatePlanDifferentAch) ────

    public function changePlan(User $user, Subscription $currentSubscription, SubscriptionPlan $plan, ?AchDetail $newAchDetail): array
    {
        $validated = ['new_plan_id' => $plan->id, 'new_plan_price' => (float) $plan->price, 'new_plan_name' => $plan->name];
        $stripe = $this->stripe();

        try {
            if ($newAchDetail && $newAchDetail->id == $currentSubscription->ach_detail_id) {
                return $this->updatePlanSameAch($currentSubscription, $validated, $user, $stripe);
            }
            if (! $newAchDetail) {
                return ['success' => false, 'status' => 422, 'message' => 'Please add ACH details first.'];
            }

            return $this->updatePlanDifferentAch($currentSubscription, $validated, $user, $newAchDetail, $stripe);
        } catch (\Exception $e) {
            Log::error('Error updating subscription plan: '.$e->getMessage());

            return ['success' => false, 'status' => 500, 'message' => 'Failed to update plan: '.$e->getMessage()];
        }
    }

    private function updatePlanSameAch(Subscription $currentSubscription, array $validated, User $user, StripeService $stripe): array
    {
        $resolvedCount = SubscriptionFailureLog::where('user_id', $user->id)
            ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update(['status' => 'Resolved']);
        if ($resolvedCount > 0) {
            Log::info("Resolved {$resolvedCount} pending/stopped/retried failure logs during same ACH plan change for user #{$user->id}");
        }

        $subscriptionDate = $this->calculateSubscriptionDate();
        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $validated['new_plan_price']);
        $achDetail = AchDetail::find($currentSubscription->ach_detail_id);

        $newSubscription = Subscription::create([
            'user_id' => $user->id,
            'subscription_id' => $validated['new_plan_id'],
            'subscription_plan' => $validated['new_plan_price'],
            'plan_name' => $validated['new_plan_name'],
            'status' => $validated['new_plan_price'] == 0 ? 'Pending Verification' : 'Processing Payment',
            'payment_option' => 'ach',
            'full_name' => $achDetail->account_holder_name,
            'acc_hold_type' => $achDetail->account_holder_type,
            'ach_bank_name' => $achDetail->bank_name,
            'ach_type' => $achDetail->account_type,
            'ach_routing_number' => $achDetail->routing_number,
            'ach_account_number' => $achDetail->account_number,
            'ref_info' => $achDetail->reference_info,
            'subscription_date' => $subscriptionDate->format('Y-m-d'),
            'expires_at' => $expirationDate->format('Y-m-d'),
            'is_plan_active' => $validated['new_plan_price'] == 0 ? 0 : 1,
            'stripe_customer_id' => $currentSubscription->stripe_customer_id,
            'ach_payment_method_id' => $currentSubscription->ach_payment_method_id,
            'ach_detail_id' => $currentSubscription->ach_detail_id,
            'amount_paid' => null,
        ]);

        try {
            $paymentMethod = $stripe->retrievePaymentMethod($newSubscription->ach_payment_method_id);
            if ($paymentMethod->customer !== $newSubscription->stripe_customer_id) {
                $paymentMethod->attach(['customer' => $newSubscription->stripe_customer_id]);
                Log::info("Reattached PaymentMethod {$paymentMethod->id} to customer {$newSubscription->stripe_customer_id}");
            }

            if ($validated['new_plan_price'] > 0) {
                return $this->createNewPaymentIntentForPlanChange($newSubscription, $validated, $user, $stripe);
            }

            $newSubscription->update(['status' => 'Active', 'is_plan_active' => 1]);

            return ['success' => true, 'status' => 200, 'message' => 'Free plan updated successfully!', 'subscriptionId' => $newSubscription->id];
        } catch (ApiErrorException $e) {
            Log::error('PaymentMethod attachment failed: '.$e->getMessage());

            return $this->createNewSetupIntentForPlanChange($newSubscription, $stripe);
        }
    }

    private function updatePlanDifferentAch(Subscription $currentSubscription, array $validated, User $user, AchDetail $newAchDetail, StripeService $stripe): array
    {
        $resolvedCount = SubscriptionFailureLog::where('user_id', $user->id)
            ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update(['status' => 'Resolved']);
        if ($resolvedCount > 0) {
            Log::info("Resolved {$resolvedCount} pending/stopped/retried failure logs during plan change for user #{$user->id}");
        }

        $subscriptionDate = $this->calculateSubscriptionDate();
        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $validated['new_plan_price']);

        if (! $user->stripe_customer_id) {
            $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
            $user->stripe_customer_id = $stripeCustomer->id;
            $user->save();
        }

        $accountHolderType = $newAchDetail->account_holder_type === 'Personal' ? 'individual' : 'company';

        if ($newAchDetail->financial_connections_account_id) {
            $result = $stripe->attachUsBankFromFc($user->stripe_customer_id, $newAchDetail->financial_connections_account_id, $this->request, $newAchDetail->account_holder_name);
        } else {
            $result = $stripe->createSetupIntentForFreePlan($user->stripe_customer_id, $newAchDetail->account_number, $newAchDetail->routing_number, $newAchDetail->account_holder_name, $accountHolderType, $this->request);
        }

        $newSubscription = Subscription::create([
            'user_id' => $user->id,
            'subscription_id' => $validated['new_plan_id'],
            'subscription_plan' => $validated['new_plan_price'],
            'plan_name' => $validated['new_plan_name'],
            'payment_option' => 'ach',
            'full_name' => $newAchDetail->account_holder_name,
            'acc_hold_type' => $newAchDetail->account_holder_type,
            'ach_bank_name' => $newAchDetail->bank_name,
            'ach_type' => $newAchDetail->account_type,
            'ach_routing_number' => $newAchDetail->routing_number,
            'ach_account_number' => $newAchDetail->account_number,
            'ref_info' => $newAchDetail->reference_info,
            'subscription_date' => $subscriptionDate->format('Y-m-d'),
            'expires_at' => $expirationDate->format('Y-m-d'),
            'is_plan_active' => $validated['new_plan_price'] == 0 ? 0 : 1,
            'stripe_customer_id' => $user->stripe_customer_id,
            'setup_intent_id' => $result['setup_intent']->id,
            'ach_payment_method_id' => $result['payment_method']->id,
            'ach_detail_id' => $newAchDetail->id,
            'amount_paid' => null,
            'verification_url' => null,
            'verification_required' => false,
            'verification_method' => 'financial_connections',
            'status' => $validated['new_plan_price'] == 0 ? 'Active' : 'Processing Payment',
        ]);

        if ($validated['new_plan_price'] > 0 && $result['setup_intent']->status === 'succeeded') {
            $this->createPaymentIntentForSubscription($user, $newSubscription, $stripe);
        }

        return ['success' => true, 'status' => 200, 'message' => 'Plan changed with new payment method! Old subscription inactive, new plan active.', 'subscriptionId' => $newSubscription->id];
    }

    private function createNewPaymentIntentForPlanChange(Subscription $subscription, array $validated, User $user, StripeService $stripe): array
    {
        try {
            $referral = Referral::where('artist_id', $user->id)->where('status', 'Credit')->where('credit', '>', 0)->first();

            $amountInCents = (int) ($validated['new_plan_price'] * 100);
            $finalAmount = $amountInCents;
            $creditApplied = 0;

            if ($referral && $referral->credit > 0) {
                $creditAmount = min($referral->credit, $validated['new_plan_price']);
                $creditApplied = $creditAmount * 100;
                $finalAmount = $amountInCents - $creditApplied;
                // Status changes to Debit, credit stays as is (same as Blade).
                $referral->update(['status' => 'Debit']);
            }

            if ($finalAmount > 0) {
                $paymentIntent = $stripe->createPaymentIntent(
                    $subscription->stripe_customer_id,
                    $subscription->ach_payment_method_id,
                    $finalAmount,
                    'usd',
                    'Updated payment for '.$validated['new_plan_name'].' subscription',
                    'sub_'.$subscription->id.'_t'.($subscription->created_at ? $subscription->created_at->timestamp : '')
                );

                $subscription->update([
                    'payment_intent_id' => $paymentIntent->id,
                    'amount_paid' => $validated['new_plan_price'] - ($creditApplied / 100),
                    'referral_credit_applied' => $creditApplied / 100,
                    'referral_id' => $referral->id ?? null,
                    'status' => 'Processing Payment',
                ]);
            } else {
                $this->deactivateOtherActiveSubscriptions($user->id, $subscription->id, $stripe);
                $subscription->update([
                    'status' => 'Paid',
                    'is_plan_active' => 1,
                    'amount_paid' => $validated['new_plan_price'],
                    'referral_credit_applied' => $creditApplied / 100,
                    'referral_id' => $referral->id ?? null,
                ]);
            }

            return ['success' => true, 'status' => 200, 'message' => 'Plan changed successfully! New subscription created with updated amount.', 'subscriptionId' => $subscription->id];
        } catch (\Exception $e) {
            Log::error('PaymentIntent creation failed: '.$e->getMessage());

            return ['success' => false, 'status' => 500, 'message' => 'Failed to create payment: '.$e->getMessage()];
        }
    }

    private function createNewSetupIntentForPlanChange(Subscription $subscription, StripeService $stripe): array
    {
        try {
            $achDetail = AchDetail::find($subscription->ach_detail_id);
            if (! $achDetail) {
                return ['success' => false, 'status' => 404, 'message' => 'ACH details not found'];
            }

            $accountHolderType = $achDetail->account_holder_type === 'Personal' ? 'individual' : 'company';

            if ($achDetail->financial_connections_account_id) {
                $result = $stripe->attachUsBankFromFc($subscription->stripe_customer_id, $achDetail->financial_connections_account_id, $this->request, $achDetail->account_holder_name);
            } else {
                $result = $stripe->createSetupIntentForFreePlan($subscription->stripe_customer_id, $achDetail->account_number, $achDetail->routing_number, $achDetail->account_holder_name, $accountHolderType, $this->request);
            }

            $subscription->update([
                'setup_intent_id' => $result['setup_intent']->id,
                'ach_payment_method_id' => $result['payment_method']->id,
                'verification_method' => 'financial_connections',
                'verification_url' => null,
                'verification_required' => false,
                'status' => 'Pending Verification',
            ]);

            return ['success' => true, 'status' => 200, 'message' => 'Plan changed! New payment method is verified instantly.', 'subscriptionId' => $subscription->id];
        } catch (\Exception $e) {
            Log::error('SetupIntent creation failed: '.$e->getMessage());

            return ['success' => false, 'status' => 500, 'message' => 'Failed to verify payment method: '.$e->getMessage()];
        }
    }

    /** AchDetailsController@createPaymentIntentForSubscription. */
    private function createPaymentIntentForSubscription(User $user, Subscription $subscription, StripeService $stripeService): void
    {
        try {
            $referral = Referral::where('artist_id', $user->id)->where('status', 'Credit')->where('credit', '>', 0)->first();

            $amount = $subscription->subscription_plan * 100;
            $finalAmount = $amount;

            if ($referral && $referral->credit > 0) {
                $creditAmount = min($referral->credit, $subscription->subscription_plan);
                $finalAmount = $amount - $creditAmount * 100;
                $referral->update(['status' => 'Debit']);
                Log::info('Applied $'.$creditAmount.' referral credit to subscription #'.$subscription->id);
            }

            if ($finalAmount > 0) {
                $paymentIntent = $stripeService->createPaymentIntent(
                    $subscription->stripe_customer_id,
                    $subscription->ach_payment_method_id,
                    $finalAmount,
                    'usd',
                    'Payment for '.$subscription->plan_name.' subscription',
                    'sub_'.$subscription->id.'_t'.($subscription->created_at ? $subscription->created_at->timestamp : '')
                );

                $subscription->update([
                    'payment_intent_id' => $paymentIntent->id,
                    'amount_paid' => ($amount - $finalAmount) / 100,
                ]);
                Log::info('Created PaymentIntent '.$paymentIntent->id.' for subscription #'.$subscription->id);
            } else {
                $this->deactivateOtherActiveSubscriptions($user->id, $subscription->id, $stripeService);
                $subscription->update(['status' => 'Paid', 'is_plan_active' => 1, 'amount_paid' => $subscription->subscription_plan]);
                Log::info('Subscription #'.$subscription->id.' fully covered by referral credit.');
            }
        } catch (\Exception $e) {
            Log::error('Failed to create PaymentIntent: '.$e->getMessage());
            throw $e;
        }
    }

    /** AchDetailsController@deactivateOtherActiveSubscriptions. */
    private function deactivateOtherActiveSubscriptions(int $userId, int $exceptSubscriptionId, ?StripeService $stripe = null): void
    {
        $oldSubs = Subscription::where('user_id', $userId)->where('id', '!=', $exceptSubscriptionId)->where('is_plan_active', 1)->get();

        foreach ($oldSubs as $oldSub) {
            if ($stripe && $oldSub->ach_payment_method_id && $oldSub->stripe_customer_id) {
                try {
                    $stripe->detachPaymentMethod($oldSub->ach_payment_method_id, $oldSub->stripe_customer_id);
                } catch (\Exception $e) {
                    Log::warning("Could not detach old PaymentMethod for subscription #{$oldSub->id}: ".$e->getMessage());
                }
            }
            $oldSub->update([
                'is_plan_active' => 0,
                'future_payments_stopped' => true,
                'future_payments_stopped_at' => Carbon::now('America/Los_Angeles'),
            ]);
            Log::info("Old subscription #{$oldSub->id} deactivated after new subscription #{$exceptSubscriptionId} succeeded.");
        }
    }

    private function calculateSubscriptionDate(): Carbon
    {
        return Carbon::now('America/Los_Angeles');
    }

    private function calculateExpirationDate($subscriptionDate, $planPrice): Carbon
    {
        $subscriptionDate = Carbon::parse($subscriptionDate)->timezone('America/Los_Angeles');

        return $planPrice == 0
            ? $subscriptionDate->copy()->addMonths(2)->timezone('America/Los_Angeles')
            : $subscriptionDate->copy()->addMonth()->timezone('America/Los_Angeles');
    }
}
