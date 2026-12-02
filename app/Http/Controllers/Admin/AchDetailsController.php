<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Models\AchDetail;
use App\Models\Referral;
use App\Models\SubscriptionPlan;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionSuccessLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AchDetailsController extends Controller
{
    public function show(Request $request)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return redirect()->route('artistLogin');
        }

        // No active plan -> Limited Access by default (skipped for admin/sales impersonation)
        if (!session()->has('admin_id') && !session()->has('sales_id')) {
            if (app(\App\Services\LimitedPlanService::class)->ensureDefaultPlan($user->id)) {
                session()->forget('trial_expired');
                session()->now('plan_notice', 'You do not have an active plan, so you have been moved to the Limited Access plan. Upgrade your subscription anytime to unlock all features.');
            }
        }

        // Check if we're coming from a plan change with specific plan selected
        $selectedPlanId = $request->query('plan_id');
        $selectedPlanPrice = $request->query('plan_price');
        $selectedPlanName = $request->query('plan_name');

        // Get all ACH details for this user
        //$achDetails = AchDetail::forUser($user->id)->get();
        $achDetails = AchDetail::forUser($user->id)->latest()->take(1)->get();
        $primaryAch = AchDetail::primary($user->id)->first();

        $subscriptions = Subscription::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $currentSubscription = Subscription::where('user_id', $user->id)
            // ->where('is_plan_active', 1)
            // ->where('status', 'Paid')
            // ->where('expires_at', '>=', Carbon::now()->toDateString())
            ->where('is_plan_active', 1)
            ->where('expires_at', '>', Carbon::now('America/Los_Angeles'))
            ->where(function($query) {
                $query->where('status', 'Paid')
                    ->orWhere('status', 'Processing Payment')
                    ->orWhere('subscription_id', 4); // Free plan
            })
            ->latest()
            ->first();

        $plans = SubscriptionPlan::orderBy('price', 'asc')->get()->toArray();

        $hasActivePaidPlan = $currentSubscription && $currentSubscription->subscription_plan > 0;

        $availablePlans = [];
        foreach ($plans as $plan) {
            if ($plan['price'] == 0 && $hasActivePaidPlan) {
                continue;
            }
            $availablePlans[] = $plan;
        }

        $currentPlan = null;
        if ($currentSubscription) {
            $currentPlan = [
                'id' => $currentSubscription->subscription_id,
                'name' => $currentSubscription->plan_name,
                'price' => $currentSubscription->subscription_plan,
                'expires_at' => $currentSubscription->expires_at
            ];
        }

        $selectedPlan = null;
        if ($selectedPlanId) {
            $selectedPlan = [
                'id' => $selectedPlanId,
                'price' => $selectedPlanPrice,
                'name' => $selectedPlanName
            ];
        }

        $processingSubscription = Subscription::where('user_id', $user->id)
            ->where('status', 'Processing Payment')
            ->where('is_plan_active', 1)
            ->latest()
            ->first();

        $failureLog = SubscriptionFailureLog::where('user_id', $user->id)
            ->where('status', 'Pending')
            ->where('retry_allowed', true)
            ->where('attempt_number', '<', 3)
            ->latest()
            ->first();

        if ($failureLog) {
            $resolvedAfter = SubscriptionSuccessLog::where('subscription_id', $failureLog->subscription_id)
                ->where('created_at', '>', $failureLog->created_at)
                ->exists();

            if ($resolvedAfter) {
                $failureLog = null;
            }
        }

        $maxAttemptsLog = SubscriptionFailureLog::where('user_id', $user->id)
            ->where('status', 'Stopped')
            ->where('attempt_number', '>=', 3)
            ->latest()
            ->first();

        if ($maxAttemptsLog) {
            $newerSubExists = Subscription::where('user_id', $user->id)
                ->where('id', '!=', $maxAttemptsLog->subscription_id)
                ->where('created_at', '>', $maxAttemptsLog->created_at)
                ->exists();

            if ($newerSubExists) {
                $maxAttemptsLog = null;
            }
        }

        $retriedLog = SubscriptionFailureLog::where('user_id', $user->id)
            ->where('status', 'Retried')
            ->latest()
            ->first();

        if ($retriedLog) {
            $newerSubExists = Subscription::where('user_id', $user->id)
                ->where('id', '!=', $retriedLog->subscription_id)
                ->where('created_at', '>', $retriedLog->created_at)
                ->exists();

            if ($newerSubExists) {
                $retriedLog = null;
            }
        }

        $successLog = SubscriptionSuccessLog::where('user_id', $user->id)
            ->whereHas('subscription', function($q) {
                $q->where('is_plan_active', 1);
            })
            ->latest()
            ->first();

        return view('admin.subscriptions.ach_details', compact(
            'user', 'subscriptions', 'plans', 'availablePlans',
            'currentPlan', 'achDetails', 'primaryAch', 'selectedPlan','failureLog', 'maxAttemptsLog', 'successLog','retriedLog' ,'processingSubscription'
        ));
    }
    public function show_BK(Request $request)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return redirect()->route('artistLogin');
        }

        // Get all ACH details for this user
        $achDetails = AchDetail::forUser($user->id)->get();
        $primaryAch = AchDetail::primary($user->id)->first();

        $subscriptions = Subscription::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $currentSubscription = Subscription::where('user_id', $user->id)
            ->where('is_plan_active', 1)
            ->where('status', 'Paid')
            ->where('expires_at', '>=', Carbon::now('America/Los_Angeles')->toDateString())
            ->latest()
            ->first();

        $plans = SubscriptionPlan::orderBy('price', 'asc')->get()->toArray();

        $hasActivePaidPlan = $currentSubscription && $currentSubscription->subscription_plan > 0;

        $availablePlans = [];
        foreach ($plans as $plan) {
            if ($plan['price'] == 0 && $hasActivePaidPlan) {
                continue;
            }
            $availablePlans[] = $plan;
        }

        $currentPlan = null;
        if ($currentSubscription) {
            $currentPlan = [
                'id' => $currentSubscription->subscription_id,
                'name' => $currentSubscription->plan_name,
                'price' => $currentSubscription->subscription_plan,
                'expires_at' => $currentSubscription->expires_at
            ];
        }

        return view('admin.subscriptions.ach_details', compact(
            'user', 'subscriptions', 'plans', 'availablePlans',
            'currentPlan', 'achDetails', 'primaryAch'
        ));
    }

    public function store(Request $request)
    {

        $user = Auth::guard('artists')->user();
        if (!$user) {
            return redirect()->route('artistLogin');
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'acc_hold_type' => 'required|in:Personal,Business',
            'ach_bank_name' => 'nullable|string|max:255',
            'ach_type' => 'nullable|string|max:255',
            'ach_routing_number' => 'nullable|string|max:9',
            'ach_account_number' => 'nullable|string|max:20',
            'ref_info' => 'required|string|max:255',
            'fc_account_id' => 'required|string|max:255',
        ]);

        // Check if this is the first ACH detail for the user
        $isFirstAch = AchDetail::where('user_id', $user->id)->doesntExist();

        $stripe = new StripeService($request);

        try {
            // Ensure user has a Stripe customer
            $stripeCustomerId = $user->stripe_customer_id;
            if (!$stripeCustomerId) {
                $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
                $stripeCustomerId = $stripeCustomer->id;
                $user->stripe_customer_id = $stripeCustomerId;
                $user->save();
            }

            // Create a VERIFIED payment method from the Financial Connections account (instant verification)
            $accountHolderType = $validated['acc_hold_type'] === 'Personal' ? 'individual' : 'company';
            $result = $stripe->attachUsBankFromFc($stripeCustomerId, $validated['fc_account_id'], $request, $validated['full_name']);
            $bankInfo = $stripe->bankAccountInfo($result['payment_method']);

            // Create new ACH detail
            $achDetail = AchDetail::create([
                'user_id' => $user->id,
                'bank_name' => $bankInfo['bank_name'] ?? $validated['ach_bank_name'] ?? 'Bank account',
                'account_type' => $bankInfo['account_type'] ?? 'Checking',
                'routing_number' => $bankInfo['routing_number'] ? '••••' . substr($bankInfo['routing_number'], -4) : null,
                'account_number' => $bankInfo['last4'] ? '••••' . $bankInfo['last4'] : null,
                'account_holder_name' => $validated['full_name'],
                'account_holder_type' => $validated['acc_hold_type'],
                'is_primary' => $isFirstAch,
                'reference_info' => $validated['ref_info'],
                'financial_connections_account_id' => $validated['fc_account_id'],
                'verification_method' => 'financial_connections',
            ]);

            \Log::info("Bank account linked + verified instantly for user #{$user->id} (FC " . $validated['fc_account_id'] . ").");

            return redirect()->route('artist.ach.details')
                ->with('success', 'Bank account linked and verified successfully!');

        } catch (\Exception $e) {
            \Log::error('ACH save error: ' . $e->getMessage());
            return back()->with('error', 'Failed to link bank account: ' . $e->getMessage());
        }
    }


    public function edit($id)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $achDetail = AchDetail::where('user_id', $user->id)->findOrFail($id);

        return response()->json([
            'success' => true,
            'achDetail' => $achDetail
        ]);
    }
    public function update_bk_without_detach(Request $request, $id)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $achDetail = AchDetail::where('user_id', $user->id)->findOrFail($id);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'acc_hold_type' => 'required|in:Personal,Business',
            'ach_bank_name' => 'required|string|max:255',
            'ach_type' => 'required|in:Checking,Savings',
            'ach_routing_number' => 'required|digits:9',
            'ach_account_number' => 'required|digits_between:8,18',
            'ref_info' => 'required|string|max:255',
        ]);

        $achDetail->update([
            'bank_name' => $validated['ach_bank_name'],
            'account_type' => $validated['ach_type'],
            'routing_number' => $validated['ach_routing_number'],
            'account_number' => $validated['ach_account_number'],
            'account_holder_name' => $validated['full_name'],
            'account_holder_type' => $validated['acc_hold_type'],
            'reference_info' => $validated['ref_info']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ACH details updated successfully!',
            'achDetail' => $achDetail
        ]);
    }
    public function update(Request $request, $id)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $achDetail = AchDetail::where('user_id', $user->id)->findOrFail($id);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'acc_hold_type' => 'required|in:Personal,Business',
            'ach_bank_name' => 'nullable|string|max:255',
            'ach_type' => 'nullable|string|max:255',
            'ach_routing_number' => 'nullable|string|max:9',
            'ach_account_number' => 'nullable|string|max:20',
            'ref_info' => 'required|string|max:255',
            'fc_account_id' => 'nullable|string|max:255',
        ]);

        $stripe = new StripeService($request);

        try {
            // With Financial Connections, a bank edit always means a re-linked account
            $fcAccountId = $validated['fc_account_id'] ?? null;
            $detailsChanged = $fcAccountId && $fcAccountId !== $achDetail->financial_connections_account_id;

            if ($detailsChanged) {
                // Match the user's current subscription(s). Prefer those already linked
                // to this ACH detail, but fall back to the user's active/current plans so
                // a bank update always records history even when ach_detail_id was not
                // set on the subscription at creation time (e.g. free/Limited plan).
                $now = Carbon::now('America/Los_Angeles');
                $subscriptions = Subscription::where('user_id', $user->id)
                    ->where('ach_detail_id', $achDetail->id)
                    ->whereIn('status', ['Active', 'Paid', 'Renew', 'Processing Payment', 'Pending Verification','Failed'])
                    // ->where('is_plan_active', 0)
                    ->where('expires_at', '>', $now)
                    ->get();

                if ($subscriptions->isEmpty()) {
                    $subscriptions = Subscription::where('user_id', $user->id)
                        ->whereIn('status', ['Active', 'Paid', 'Renew', 'Processing Payment', 'Pending Verification','Failed'])
                        ->where(function ($q) use ($now) {
                            $q->where('expires_at', '>', $now)->orWhereNull('expires_at');
                        })
                        ->orderByDesc('id')
                        ->get();
                }

                // Back-fill the ACH detail link so future lookups (and renewal) use this bank
                foreach ($subscriptions as $sub) {
                    if ($sub->ach_detail_id != $achDetail->id) {
                        $sub->update(['ach_detail_id' => $achDetail->id]);
                    }
                }



                // ✅ STEP 2: Detach old PaymentMethod from Stripe for each subscription
                foreach ($subscriptions as $subscription) {
                    if ($subscription->ach_payment_method_id && $user->stripe_customer_id) {
                        try {
                            $stripe->detachPaymentMethod(
                                $subscription->ach_payment_method_id,
                                $user->stripe_customer_id
                            );
                            \Log::info("Detached old PaymentMethod {$subscription->ach_payment_method_id} for ACH update");
                        } catch (\Exception $e) {
                            \Log::warning("Could not detach old PaymentMethod: " . $e->getMessage());
                        }
                    }
                }
                // Update subscriptions: stop future payments
                // foreach ($subscriptions as $subscription) {
                //     $subscription->update([
                //         'future_payments_stopped' => true,
                //         'future_payments_stopped_at' => Carbon::now('America/Los_Angeles'),
                //     ]);
                // }

                // ✅ STEP 3: Ensure user has Stripe customer ID
                if (!$user->stripe_customer_id) {
                    $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
                    $user->stripe_customer_id = $stripeCustomer->id;
                    $user->save();
                }

                // ✅ STEP 4: Create new VERIFIED PaymentMethod from the linked Financial Connections account (instant)

                $result = $stripe->attachUsBankFromFc(
                    $user->stripe_customer_id,
                    $fcAccountId,
                    $request,
                    $validated['full_name']
                );
                $bankInfo = $stripe->bankAccountInfo($result['payment_method']);

                /*$newPaymentMethodId = $result['payment_method']->id;
                $newSetupIntentId = $result['setup_intent']->id;
                $requiresVerification = false;
                $verificationUrl = null;

                // ✅ STEP 5: Check if verification is required
                if (isset($result['setup_intent']->status) && $result['setup_intent']->status === 'requires_action') {
                    if (isset($result['setup_intent']->next_action->verify_with_microdeposits->hosted_verification_url)) {
                        $verificationUrl = $result['setup_intent']->next_action->verify_with_microdeposits->hosted_verification_url;
                        $requiresVerification = true;
                    }
                }

                // ✅ STEP 6: Update all subscriptions with new PaymentMethod
                foreach ($subscriptions as $subscription) {
                    $subscription->update([
                        'ach_payment_method_id' => $newPaymentMethodId,
                        'setup_intent_id' => $newSetupIntentId,
                        'verification_required' => $requiresVerification,
                        'verification_url' => $verificationUrl,
                        'status' => $requiresVerification ? 'Action Required' : ($subscription->status === 'Paid' ? 'Paid' : 'Pending Verification'),
                    ]);
                }*/


                foreach ($subscriptions as $subscription) {
                    $subscription->update([
                        'ach_payment_method_id' => $result['payment_method']->id,
                    ]);
                }

                $verificationUrl = null;
                $verificationStatus = 'succeeded'; // Financial Connections = instant verification

                $oldAccountNumber = $achDetail->getOriginal('account_number');
                $oldRoutingNumber = $achDetail->getOriginal('routing_number');
                $oldBankName = $achDetail->getOriginal('bank_name');
                $oldHolderName = $achDetail->getOriginal('account_holder_name');
                $oldAccountType = $achDetail->getOriginal('account_type');
                $oldHolderType = $achDetail->getOriginal('account_holder_type');

                $latestSubscription = $subscriptions->sortByDesc('id')->first();

                if ($latestSubscription) {
                    $relatedFailureLog = \App\Models\SubscriptionFailureLog::where('subscription_id', $latestSubscription->id)
                        ->whereIn('status', ['Pending', 'Stopped'])
                        ->latest()
                        ->first();

                    \DB::table('ach_update_history')->insert([
                        'user_id' => $user->id,
                        'subscription_id' => $latestSubscription->id,
                        'failure_log_id' => $relatedFailureLog->id ?? null,

                        'old_ach_detail_id' => $achDetail->id,
                        'old_account_number' => $oldAccountNumber,
                        'old_routing_number' => $oldRoutingNumber,
                        'old_bank_name' => $oldBankName,
                        'old_account_holder_name' => $oldHolderName,
                        'old_account_type' => $oldAccountType,
                        'old_account_holder_type' => $oldHolderType,
                        'old_payment_method_id' => $latestSubscription->getOriginal('ach_payment_method_id'),

                        'new_ach_detail_id' => $achDetail->id,
                        'new_account_number' => $bankInfo['last4'] ? '••••' . $bankInfo['last4'] : null,
                        'new_routing_number' => $bankInfo['routing_number'] ? '••••' . substr($bankInfo['routing_number'], -4) : null,
                        'new_bank_name' => $bankInfo['bank_name'] ?? $validated['ach_bank_name'],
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

                // ✅ STEP 6: (Removed) Bank detail change should NOT charge the current
                // plan instantly. The new verified bank is only used when a payment is
                // actually needed (renewal / next billing cycle), so the current active
                // plan is never stopped or re-charged just because the user updated
                // their bank account details.

                //    $requiresVerification = false;
            //    $verificationUrl = null;
            //    $setupIntentId = $result['setup_intent']->id;

            //    if (isset($result['setup_intent']->status) && $result['setup_intent']->status === 'requires_action') {
            //        if (isset($result['setup_intent']->next_action->verify_with_microdeposits->hosted_verification_url)) {
            //            $verificationUrl = $result['setup_intent']->next_action->verify_with_microdeposits->hosted_verification_url;
            //            $requiresVerification = true;
            //        }
            //    }

            //    foreach ($subscriptions as $subscription) {
            //         $subscription->update([
            //             'ach_payment_method_id' => $result['payment_method']->id,
            //             'setup_intent_id' => $setupIntentId,
            //             'verification_required' => $requiresVerification,
            //             'verification_url' => $verificationUrl,
            //         ]);
            //     }

            //     if ($requiresVerification) {
            //         try {
            //             \Mail::send('emails.bank_verification', [
            //                 'user' => $user,
            //                 'subscription' => $subscriptions->first(),
            //                 'verificationUrl' => $verificationUrl,
            //             ], function($message) use ($user) {
            //                 $message->to($user->email)
            //                         ->subject('Action Required: Verify Your Bank Account for TattooMe');
            //             });

            //             \Log::info("Verification email sent to {$user->email} after ACH update");

            //         } catch (\Exception $e) {
            //             \Log::error("Failed to send verification email: " . $e->getMessage());
            //         }
            //     }

            //     if (isset($result['setup_intent']->status) && $result['setup_intent']->status === 'succeeded') {
            //         \Log::info("ACH update: SetupIntent succeeded for user #{$user->id} — new PM attached, existing subscription continues.");
            //     }

                // ✅ STEP 7: Update ACH detail record
                $achDetail->update([
                    'bank_name' => $bankInfo['bank_name'] ?? $validated['ach_bank_name'] ?? 'Bank account',
                    'account_type' => $bankInfo['account_type'] ?? 'Checking',
                    'routing_number' => $bankInfo['routing_number'] ? '••••' . substr($bankInfo['routing_number'], -4) : null,
                    'account_number' => $bankInfo['last4'] ? '••••' . $bankInfo['last4'] : null,
                    'account_holder_name' => $validated['full_name'],
                    'account_holder_type' => $validated['acc_hold_type'],
                    'reference_info' => $validated['ref_info'],
                    'financial_connections_account_id' => $fcAccountId,
                    'verification_method' => 'financial_connections',
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'ACH details updated successfully! Old payment method detached, new one attached.',
                    'achDetail' => $achDetail,
                    // 'requiresVerification' => $requiresVerification,
                    // 'verificationUrl' => $verificationUrl,
                    // 'newPaymentMethodId' => $newPaymentMethodId,
                    // 'subscriptionsUpdated' => $subscriptions->count()
                ]);


            } else {
                // No changed bank account, just update the record metadata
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

                return response()->json([
                    'success' => true,
                    'message' => 'ACH details updated successfully!',
                    'achDetail' => $achDetail
                ]);
            }

        } catch (\Stripe\Exception\ApiErrorException $e) {
            \Log::error("Stripe error updating ACH: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'ACH update failed: ' . $e->getMessage()], 422);
        } catch (\Exception $e) {
            \Log::error('Error updating ACH details: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update ACH details: ' . $e->getMessage()], 500);
        }
    }

    public function setPrimary(Request $request, $id)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $achDetail = AchDetail::where('user_id', $user->id)->findOrFail($id);

        // Remove primary flag from all other ACH details for this user
        AchDetail::where('user_id', $user->id)->update(['is_primary' => false]);

        // Set this one as primary
        $achDetail->update(['is_primary' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Primary ACH detail updated successfully!',
            'achDetail' => $achDetail
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $achDetail = AchDetail::where('user_id', $user->id)->findOrFail($id);

        // Prevent deleting primary ACH if it's the only one
        $achCount = AchDetail::where('user_id', $user->id)->count();
        if ($achDetail->is_primary && $achCount === 1) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete the only primary ACH detail. Add another ACH detail first.'
            ], 422);
        }

        // If deleting primary, set another as primary
        if ($achDetail->is_primary) {
            $newPrimary = AchDetail::where('user_id', $user->id)->where('id', '!=', $id)->first();
            if ($newPrimary) {
                $newPrimary->update(['is_primary' => true]);
            }
        }

        $achDetail->delete();

        return response()->json([
            'success' => true,
            'message' => 'ACH detail deleted successfully!'
        ]);
    }

    public function getPrimaryAch(Request $request)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['achDetail' => null]);
        }

        $primaryAch = AchDetail::primary($user->id)->first();

        return response()->json([
            'achDetail' => $primaryAch,
            'hasAch' => $primaryAch !== null
        ]);
    }

    public function subscribeWithAch(Request $request)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'plan_id' => 'required|integer',
            'plan_price' => 'required|numeric',
            'plan_name' => 'required|string',
            'ach_detail_id' => 'nullable|exists:ach_details,id',
            'fc_account_id' => 'nullable|string|max:255',
            'full_name' => 'nullable|string|max:255',
            'acc_hold_type' => 'nullable|in:Personal,Business',
            'ref_info' => 'nullable|string|max:255',
        ]);

        // Resolve the linked bank account: existing record OR newly linked via Financial Connections
        $achDetail = null;
        if (!empty($validated['ach_detail_id'])) {
            $achDetail = AchDetail::where('user_id', $user->id)->findOrFail($validated['ach_detail_id']);
        } elseif (!empty($validated['fc_account_id'])) {
            $achDetail = AchDetail::create([
                'user_id' => $user->id,
                'bank_name' => null,
                'account_type' => 'Checking',
                'routing_number' => null,
                'account_number' => null,
                'account_holder_name' => $validated['full_name'] ?? $user->name,
                'account_holder_type' => $validated['acc_hold_type'] ?? 'Personal',
                'is_primary' => !AchDetail::where('user_id', $user->id)->exists(),
                'reference_info' => $validated['ref_info'] ?? 'TattooMe Subscription',
                'financial_connections_account_id' => $validated['fc_account_id'],
                'verification_method' => 'financial_connections',
            ]);
        }

        if (!$achDetail) {
            return response()->json(['success' => false, 'message' => 'Please link your bank account first.'], 422);
        }

        $selectedPlan = SubscriptionPlan::find($validated['plan_id']);

        if (!$selectedPlan) {
            return response()->json(['success' => false, 'message' => 'Plan not found'], 404);
        }


        $subscriptionDate = $this->calculateSubscriptionDate();
        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $validated['plan_price']);

        $isActive = $validated['plan_price'] == 0 ? 0 : 1;
        $status = $validated['plan_price'] == 0 ? 'Pending Verification' : 'Processing Payment';

        $subscriptionData = [
            'user_id' => $user->id,
            'subscription_id' => $validated['plan_id'],
            'subscription_plan' => $validated['plan_price'],
            'plan_name' => $validated['plan_name'],
            'status' => $status,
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
            'is_plan_active' => $isActive,
            'ach_detail_id' => $achDetail->id,
            'amount_paid' => null // Will be set when payment succeeds
        ];

        $stripe = new StripeService($request);

        try {
            $stripeCustomerId = $user->stripe_customer_id;
            if (!$stripeCustomerId) {
                $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
                $stripeCustomerId = $stripeCustomer->id;
                $user->stripe_customer_id = $stripeCustomerId;
                $user->save();
            }

            $accountHolderType = $achDetail->account_holder_type === 'Personal' ? 'individual' : 'company';

            // Instant verification via Financial Connections when available; otherwise legacy fallback.
            if ($achDetail->financial_connections_account_id) {
                $result = $stripe->attachUsBankFromFc(
                    $stripeCustomerId,
                    $achDetail->financial_connections_account_id,
                    $request,
                    $achDetail->account_holder_name
                );
            } else {
                $result = $stripe->createSetupIntentForFreePlan(
                    $stripeCustomerId,
                    $achDetail->account_number,
                    $achDetail->routing_number,
                    $achDetail->account_holder_name,
                    $accountHolderType,
                    $request
                );
            }

            $subscriptionData['stripe_customer_id'] = $stripeCustomerId;
            $subscriptionData['setup_intent_id'] = $result['setup_intent']->id;
            $subscriptionData['ach_payment_method_id'] = $result['payment_method']->id;
            $subscriptionData['verification_method'] = 'financial_connections';
            $subscriptionData['verification_required'] = false;
            $subscriptionData['verification_url'] = null;

            // If the AchDetail was just created from a fresh FC link, populate masked bank info
            if (!$achDetail->bank_name && $achDetail->financial_connections_account_id) {
                $bankInfo = $stripe->bankAccountInfo($result['payment_method']);
                $achDetail->update([
                    'bank_name' => $bankInfo['bank_name'] ?? 'Bank account',
                    'account_type' => $bankInfo['account_type'] ?? 'Checking',
                    'routing_number' => $bankInfo['routing_number'] ? '••••' . substr($bankInfo['routing_number'], -4) : null,
                    'account_number' => $bankInfo['last4'] ? '••••' . $bankInfo['last4'] : null,
                ]);
                $subscriptionData['ach_bank_name'] = $achDetail->bank_name;
                $subscriptionData['ach_type'] = $achDetail->account_type;
                $subscriptionData['ach_routing_number'] = $achDetail->routing_number;
                $subscriptionData['ach_account_number'] = $achDetail->account_number;
            }

            // // Deactivate all other subscriptions for this user
            // Subscription::where('user_id', $user->id)->update(['is_plan_active' => 0]);
            // Subscription::where('user_id', $user->id)->update(['is_plan_active' => 0, 'status' => 'Inactive']);

            $subscription = Subscription::create($subscriptionData);

           $resolvedCount = SubscriptionFailureLog::where('user_id', $user->id)
                ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
                ->update([
                    'status' => 'Resolved'
                ]);

            if ($resolvedCount > 0) {
                \Log::info("Resolved {$resolvedCount} pending failure logs for user #{$user->id} before new subscription");
            }


            // If this is a paid plan and SetupIntent succeeded, create PaymentIntent
            if ($validated['plan_price'] > 0 && $result['setup_intent']->status === 'succeeded') {
                $this->createPaymentIntentForSubscription($user, $subscription, $stripe);
            }

            return response()->json([
                'success' => true,
                'message' => 'Subscription submitted successfully! Bank verified instantly.',
                'subscription' => $subscription,
                'requiresVerification' => false,
                'verificationUrl' => null
            ]);

        } catch (\Stripe\Exception\CardException $e) {
            \Log::error("Stripe CardException: " . $e->getError()->message);
            return response()->json(['success' => false, 'message' => 'ACH validation failed: ' . $e->getError()->message], 422);
        } catch (\Exception $e) {
            \Log::error('ACH submission error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to submit subscription: ' . $e->getMessage()], 500);
        }
    }

    public function cancelAchSubscription(Request $request)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'subscription_id' => 'required|exists:subscriptions,id',
            'new_ach_detail_id' => 'nullable|exists:ach_details,id'
        ]);

        $subscription = Subscription::where('user_id', $user->id)
            ->findOrFail($validated['subscription_id']);

        // Verify new ACH detail belongs to user if provided
        $newAchDetail = null;
        if ($validated['new_ach_detail_id']) {
            $newAchDetail = AchDetail::where('user_id', $user->id)
                ->findOrFail($validated['new_ach_detail_id']);
        }

        try {
            // Cancel the current subscription
            $subscription->update([
                'status' => 'Cancelled',
                'is_plan_active' => 0
            ]);

            SubscriptionFailureLog::where('user_id', $user->id)
                ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
                ->update(['status' => 'Resolved']);

            // If new ACH detail is provided, create a new subscription with it
            if ($newAchDetail) {
                $currentPlan = SubscriptionPlan::find($subscription->subscription_id);

                if ($currentPlan) {
                    $subscriptionDate = $this->calculateSubscriptionDate();
                    $expirationDate = $this->calculateExpirationDate($subscriptionDate, $currentPlan->price);

                    $pmId = null;
                    $siId = null;
                    if ($newAchDetail->financial_connections_account_id) {
                        try {
                            $stripeService = new StripeService(request());
                            $fcResult = $stripeService->attachUsBankFromFc(
                                $user->stripe_customer_id,
                                $newAchDetail->financial_connections_account_id,
                                request(),
                                $newAchDetail->account_holder_name
                            );
                            $pmId = $fcResult['payment_method']->id;
                            $siId = $fcResult['setup_intent']->id;
                            \Log::info("cancelAchSubscription: instant-verified PM {$pmId} for user #{$user->id}");
                        } catch (\Exception $e) {
                            \Log::warning("cancelAchSubscription FC mint failed: " . $e->getMessage());
                        }
                    }

                    $newSubscription = Subscription::create([
                        'user_id' => $user->id,
                        'subscription_id' => $currentPlan->id,
                        'subscription_plan' => $currentPlan->price,
                        'plan_name' => $currentPlan->name,
                        'status' => $currentPlan->price == 0 ? 'Active' : 'Pending Verification',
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
                        'is_plan_active' => $currentPlan->price == 0 ? 1 : 0,
                        'ach_detail_id' => $newAchDetail->id,
                        'stripe_customer_id' => $user->stripe_customer_id,
                        'ach_payment_method_id' => $pmId,
                        'setup_intent_id' => $siId,
                        'verification_method' => 'financial_connections',
                    ]);

                    return response()->json([
                        'success' => true,
                        'message' => 'Subscription cancelled and new ACH details applied for next payment!',
                        'newSubscription' => $newSubscription
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Subscription cancelled successfully!'
            ]);

        } catch (\Exception $e) {
            \Log::error('ACH cancellation error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to cancel subscription: ' . $e->getMessage()], 500);
        }
    }

    protected function createPaymentIntentForSubscription($user, $subscription, $stripeService)
    {
        try {
            $referral = Referral::where('artist_id', $user->id)
                ->where('status', 'Credit')
                ->where('credit', '>', 0)
                ->first();

            $amount = $subscription->subscription_plan * 100;
            $finalAmount = $amount;
            $creditApplied = 0;

            if ($referral && $referral->credit > 0) {
                $creditAmount = min($referral->credit, $subscription->subscription_plan);
                $creditApplied = $creditAmount * 100;
                $finalAmount = $amount - $creditApplied;

                $newCredit = $referral->credit - $creditAmount;
                // $referral->update([
                //     'credit' => $newCredit,
                //     'status' => ($newCredit <= 0) ? 'Debit' : 'Credit'
                // ]);
                 // ✅ FIX: Change status to Debit BUT DON'T deduct credit
                $referral->update([
                    'status' => 'Debit'  // Status changes to Debit
                    // credit remains unchanged (25.00)
                ]);

                \Log::info("Applied $" . $creditAmount . " referral credit to subscription #" . $subscription->id);
            }

            if ($finalAmount > 0) {
                $paymentIntent = $stripeService->createPaymentIntent(
                    $subscription->stripe_customer_id,
                    $subscription->ach_payment_method_id,
                    $finalAmount,
                    'usd',
                    "Payment for " . $subscription->plan_name . " subscription",
                    'sub_' . $subscription->id . '_t' . ($subscription->created_at ? $subscription->created_at->timestamp : '')
                );

                $subscription->update([
                    'payment_intent_id' => $paymentIntent->id,
                    'amount_paid' => ($amount - $finalAmount) / 100,
                ]);

                \Log::info("Created PaymentIntent " . $paymentIntent->id . " for subscription #" . $subscription->id);
            } else {

                $this->deactivateOtherActiveSubscriptions($user->id, $subscription->id, $stripeService);

                $subscription->update([
                    'status' => 'Paid',
                    'is_plan_active' => 1,
                    'amount_paid' => $subscription->subscription_plan,
                ]);

                \Log::info("Subscription #" . $subscription->id . " fully covered by referral credit.");
            }

        } catch (\Exception $e) {
            \Log::error("Failed to create PaymentIntent: " . $e->getMessage());
            throw $e;
        }
    }

    protected function calculateSubscriptionDate_old($date = null)
    {
       $date = $date ?: Carbon::now('America/Los_Angeles');
        if ($date->day <= 15) {
            return $date->copy()->timezone('America/Los_Angeles')->day(15);
        } else {
            return $date->copy()->timezone('America/Los_Angeles')->addMonth()->day(1);
        }
    }

    protected function calculateSubscriptionDate($date = null)
    {
        return Carbon::now('America/Los_Angeles');
    }

    protected function calculateExpirationDate($subscriptionDate, $planPrice)
    {
        $subscriptionDate = Carbon::parse($subscriptionDate)->timezone('America/Los_Angeles');

        if ($planPrice == 0) {
            return $subscriptionDate->copy()->addMonths(2)->timezone('America/Los_Angeles');
        } else {
            return $subscriptionDate->copy()->addMonth()->timezone('America/Los_Angeles');
        }
    }

    /**
     * Detach ACH PaymentMethod and stop future payments
     * Uses ach_payment_method_id from subscriptions table (not from AchDetail model)
     */
    public function detachAchPaymentMethod(Request $request, $id)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $achDetail = AchDetail::where('user_id', $user->id)->findOrFail($id);

        // Get all ACTIVE subscriptions using this ACH detail
        $subscriptions = Subscription::where('user_id', $user->id)
            ->where('ach_detail_id', $achDetail->id)
            ->whereIn('status', ['Active', 'Paid', 'Renew', 'Processing Payment'])
            ->where('expires_at', '>', Carbon::now('America/Los_Angeles'))
            ->get();

        if ($subscriptions->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No active subscriptions found using this ACH detail.'
            ], 404);
        }

        $stripe = new StripeService($request);
        $detachedCount = 0;
        $errors = [];

        try {
            // Detach each PaymentMethod from Stripe
            foreach ($subscriptions as $subscription) {
                if ($subscription->ach_payment_method_id && $user->stripe_customer_id) {
                    try {
                        $stripe->detachPaymentMethod(
                            $subscription->ach_payment_method_id,  // ← FROM subscriptions table
                            $user->stripe_customer_id
                        );
                        $detachedCount++;
                        \Log::info("Detached PaymentMethod {$subscription->ach_payment_method_id} from customer {$user->stripe_customer_id}");
                    } catch (\Exception $e) {
                        \Log::warning("Could not detach PaymentMethod {$subscription->ach_payment_method_id}: " . $e->getMessage());
                        $errors[] = "PaymentMethod {$subscription->ach_payment_method_id}: " . $e->getMessage();
                    }
                }
            }

            // Update subscriptions: stop future payments
            foreach ($subscriptions as $subscription) {
                $subscription->update([
                    'future_payments_stopped' => true,
                    'future_payments_stopped_at' => Carbon::now('America/Los_Angeles'),
                    // 'status' => 'Active (Future Payments Stopped)',
                    // 'ach_payment_method_id' => null,  // Clear Stripe PM ID
                ]);
            }

            /*// If this was primary ACH, set another as primary
            if ($achDetail->is_primary) {
                $newPrimary = AchDetail::where('user_id', $user->id)
                    ->where('id', '!=', $id)
                    ->orderBy('created_at')
                    ->first();

                if ($newPrimary) {
                    $newPrimary->update(['is_primary' => true]);
                }
                $achDetail->update(['is_primary' => false]);
            }*/

            $expiresAt = $subscriptions->first()->expires_at
                ? Carbon::parse($subscriptions->first()->expires_at)->format('M d, Y')
                : 'expiration';

            return response()->json([
                'success' => true,
                'message' => "Future payments stopped. Your subscription remains active until {$expiresAt}.",
                'subscriptions_affected' => $subscriptions->count(),
                'payment_methods_detached' => $detachedCount,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            \Log::error('Error detaching ACH payment method: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to stop future payments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update subscription plan with ACH handling
     */
    public function updatePlan(Request $request)
    {
        $user = Auth::guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'current_subscription_id' => 'required|exists:subscriptions,id',
            'new_plan_id' => 'required|integer',
            'new_plan_price' => 'required|numeric',
            'new_plan_name' => 'required|string',
            'new_ach_detail_id' => 'nullable|exists:ach_details,id'
        ]);

        $currentSubscription = Subscription::where('user_id', $user->id)
            ->findOrFail($validated['current_subscription_id']);

        // Verify the current subscription belongs to the user
        if ($currentSubscription->user_id != $user->id) {
            return response()->json(['success' => false, 'message' => 'Subscription not found'], 404);
        }

        $newAchDetail = null;
        if ($validated['new_ach_detail_id']) {
            $newAchDetail = AchDetail::where('user_id', $user->id)
                ->findOrFail($validated['new_ach_detail_id']);
        }

        $stripe = new StripeService($request);

        try {
            // Case 1: Same ACH detail - just update the amount
            if ($newAchDetail && $newAchDetail->id == $currentSubscription->ach_detail_id) {
                return $this->updatePlanSameAch($currentSubscription, $validated, $user, $stripe);
            }
            // Case 2: Different or no ACH detail - detach old, attach new
            else {
                return $this->updatePlanDifferentAch($currentSubscription, $validated, $user, $newAchDetail, $stripe);
            }

        } catch (\Exception $e) {
            \Log::error('Error updating subscription plan: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update plan: ' . $e->getMessage()], 500);
        }
    }

    protected function updatePlanSameAch($currentSubscription, $validated, $user, $stripe)
    {

       $resolvedCount = SubscriptionFailureLog::where('user_id', $user->id)
               ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update([
                'status' => 'Resolved'
            ]);

        if ($resolvedCount > 0) {
            \Log::info("Resolved {$resolvedCount} pending/stopped/retried failure logs during same ACH plan change for user #{$user->id}");
        }

        // ✅ STEP 1: Inactivate the OLD subscription (don't update it)
        // $currentSubscription->update([
        //     'is_plan_active' => 0,
        //     // 'status' => 'Inactive',
        //     'verification_required' => 0,
        //     'future_payments_stopped' => true,
        //     'future_payments_stopped_at' => Carbon::now('America/Los_Angeles')
        // ]);

        // ✅ STEP 2: Create NEW subscription with same ACH details
        $subscriptionDate = $this->calculateSubscriptionDate();
        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $validated['new_plan_price']);

        // ✅ FIX: Fresh AchDetail fetch karo, purani subscription se copy mat karo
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
            'ach_payment_method_id' => $currentSubscription->ach_payment_method_id, // Same PM
            'ach_detail_id' => $currentSubscription->ach_detail_id, // Same ACH detail
            'amount_paid' => null
        ]);

        // ✅ STEP 3: Ensure PaymentMethod is attached to Customer
        try {
            $paymentMethod = $stripe->retrievePaymentMethod($newSubscription->ach_payment_method_id);

            // If not attached, attach it
            if ($paymentMethod->customer !== $newSubscription->stripe_customer_id) {
                $paymentMethod->attach(['customer' => $newSubscription->stripe_customer_id]);
                \Log::info("Reattached PaymentMethod {$paymentMethod->id} to customer {$newSubscription->stripe_customer_id}");
            }

            // ✅ STEP 4: Create PaymentIntent with NEW amount
            if ($validated['new_plan_price'] > 0) {
                return $this->createNewPaymentIntentForPlanChange($newSubscription, $validated, $user, $stripe);
            }

            // Free plan - just activate
            $newSubscription->update(['status' => 'Active', 'is_plan_active' => 1]);

            return response()->json([
                'success' => true,
                'message' => 'Free plan updated successfully!',
                'old_subscription' => $currentSubscription->fresh(),
                'new_subscription' => $newSubscription,
                'subscription_id' => $newSubscription->id,  // ✅ Add this
                'requiresVerification' => false
            ]);

        } catch (\Stripe\Exception\ApiErrorException $e) {
            \Log::error("PaymentMethod attachment failed: " . $e->getMessage());

            // If attachment fails, create new SetupIntent
            return $this->createNewSetupIntentForPlanChange($newSubscription, $validated, $user, $stripe);
        }
    }

    protected function updatePlanDifferentAch($currentSubscription, $validated, $user, $newAchDetail, $stripe)
    {
        $resolvedCount = SubscriptionFailureLog::where('user_id', $user->id)
           ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update([
                'status' => 'Resolved'
            ]);

        if ($resolvedCount > 0) {
            \Log::info("Resolved {$resolvedCount} pending/stopped/retried failure logs during plan change for user #{$user->id}");
        }

        // Inactivate old subscription
        // $currentSubscription->update([
        //     'is_plan_active' => 0,
        //     // 'status' => 'Inactive',
        //     'verification_required' => 0,
        //     'future_payments_stopped' => true,
        //     'future_payments_stopped_at' => Carbon::now('America/Los_Angeles')
        // ]);

        // // Detach old PaymentMethod
        // if ($currentSubscription->ach_payment_method_id && $user->stripe_customer_id) {
        //     try {
        //         $stripe->detachPaymentMethod(
        //             $currentSubscription->ach_payment_method_id,
        //             $user->stripe_customer_id
        //         );
        //     } catch (\Exception $e) {
        //         \Log::warning("Could not detach old PaymentMethod: " . $e->getMessage());
        //     }
        // }

        // Create new subscription with new ACH
        $subscriptionDate = $this->calculateSubscriptionDate();
        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $validated['new_plan_price']);

        if (!$user->stripe_customer_id) {
            $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
            $user->stripe_customer_id = $stripeCustomer->id;
            $user->save();
        }

        $accountHolderType = $newAchDetail->account_holder_type === 'Personal' ? 'individual' : 'company';

        // Instant verification via Financial Connections when available; otherwise legacy fallback.
        if ($newAchDetail->financial_connections_account_id) {
            $result = $stripe->attachUsBankFromFc(
                $user->stripe_customer_id,
                $newAchDetail->financial_connections_account_id,
                request(),
                $newAchDetail->account_holder_name
            );
        } else {
            $result = $stripe->createSetupIntentForFreePlan(
                $user->stripe_customer_id,
                $newAchDetail->account_number,
                $newAchDetail->routing_number,
                $newAchDetail->account_holder_name,
                $accountHolderType,
                request()
            );
        }
        $status = $validated['new_plan_price'] == 0 ? 'Active' : 'Processing Payment';
        // Financial Connections verifies instantly — no action required
        $requiresVerification = false;
        $verificationUrl = null;

        $newSubscription = Subscription::create([
            'user_id' => $user->id,
            'subscription_id' => $validated['new_plan_id'],
            'subscription_plan' => $validated['new_plan_price'],
            'plan_name' => $validated['new_plan_name'],
            // 'status' => 'Pending Verification',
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
            'status' => $status,

        ]);

        if ($validated['new_plan_price'] > 0 && $result['setup_intent']->status === 'succeeded') {
            $this->createPaymentIntentForSubscription($user, $newSubscription, $stripe);
        }

        return response()->json([
            'success' => true,
            'message' => 'Plan changed with new payment method! Old subscription inactive, new plan active.',
            'old_subscription' => $currentSubscription->fresh(),
            'new_subscription' => $newSubscription,
            'subscription_id' => $newSubscription->id,
            'requiresVerification' => false,
            'verificationUrl' => null
        ]);
    }

    /**
     * Create new PaymentIntent for plan change
     */
    protected function createNewPaymentIntentForPlanChange($subscription, $validated, $user, $stripe)
    {
        try {
            // Check for referral credit
            $referral = Referral::where('artist_id', $user->id)
                ->where('status', 'Credit')
                ->where('credit', '>', 0)
                ->first();

            $amountInCents = (int)($validated['new_plan_price'] * 100);
            $finalAmount = $amountInCents;
            $creditApplied = 0;

            if ($referral && $referral->credit > 0) {
                $creditAmount = min($referral->credit, $validated['new_plan_price']);
                $creditApplied = $creditAmount * 100;
                $finalAmount = $amountInCents - $creditApplied;

                // $referral->update([
                //     'credit' => $referral->credit - $creditAmount,
                //     'status' => ($referral->credit <= 0) ? 'Debit' : 'Credit'
                // ]);

                // ✅ FIX: Change status to Debit BUT DON'T deduct credit
                $referral->update([
                    'status' => 'Debit'  // Status changes to Debit
                    // credit remains unchanged (25.00)
                ]);
            }

            if ($finalAmount > 0) {
                $paymentIntent = $stripe->createPaymentIntent(
                    $subscription->stripe_customer_id,
                    $subscription->ach_payment_method_id,
                    $finalAmount,
                    'usd',
                    "Updated payment for " . $validated['new_plan_name'] . " subscription",
                    'sub_' . $subscription->id . '_t' . ($subscription->created_at ? $subscription->created_at->timestamp : '')
                );

                $subscription->update([
                    'payment_intent_id' => $paymentIntent->id,
                    'amount_paid' => $validated['new_plan_price'] - ($creditApplied / 100),
                    'referral_credit_applied' => $creditApplied / 100,
                    'referral_id' => $referral->id ?? null,
                    'status' => 'Processing Payment'
                ]);
            } else {
                $this->deactivateOtherActiveSubscriptions($user->id, $subscription->id, $stripe);

                $subscription->update([
                    'status' => 'Paid',
                     'is_plan_active' => 1,
                    'amount_paid' => $validated['new_plan_price'],
                    'referral_credit_applied' => $creditApplied / 100,
                    'referral_id' => $referral->id ?? null
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Plan changed successfully! New subscription created with updated amount.',
                'old_subscription' => $subscription->wasRecentlyCreated ? null : $subscription->fresh(),
                'new_subscription' => $subscription,
                'subscription_id' => $subscription->id,
                'requiresVerification' => false
            ]);

        } catch (\Exception $e) {
            \Log::error("PaymentIntent creation failed: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to create payment: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Create new SetupIntent if PaymentMethod is invalid
     */
    protected function createNewSetupIntentForPlanChange($subscription, $validated, $user, $stripe)
    {
        try {
            $achDetail = AchDetail::find($subscription->ach_detail_id);
            if (!$achDetail) {
                return response()->json(['success' => false, 'message' => 'ACH details not found'], 404);
            }

            $accountHolderType = $achDetail->account_holder_type === 'Personal' ? 'individual' : 'company';

            // Instant verification via Financial Connections when available; otherwise legacy fallback.
            if ($achDetail->financial_connections_account_id) {
                $result = $stripe->attachUsBankFromFc(
                    $subscription->stripe_customer_id,
                    $achDetail->financial_connections_account_id,
                    request(),
                    $achDetail->account_holder_name
                );
            } else {
                $result = $stripe->createSetupIntentForFreePlan(
                    $subscription->stripe_customer_id,
                    $achDetail->account_number,
                    $achDetail->routing_number,
                    $achDetail->account_holder_name,
                    $accountHolderType,
                    request()
                );
            }

            $subscription->update([
                'setup_intent_id' => $result['setup_intent']->id,
                'ach_payment_method_id' => $result['payment_method']->id,
                'verification_method' => 'financial_connections',
                'verification_url' => null,
                'verification_required' => false,
                'status' => 'Pending Verification'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Plan changed! New payment method is verified instantly.',
                'old_subscription' => $subscription->wasRecentlyCreated ? null : $subscription->fresh(),
                'new_subscription' => $subscription,
                'requiresVerification' => false
            ]);

        } catch (\Exception $e) {
            \Log::error("SetupIntent creation failed: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to verify payment method: ' . $e->getMessage()], 500);
        }
    }


    protected function deactivateOtherActiveSubscriptions($userId, $exceptSubscriptionId, $stripe = null)
    {
        $oldSubs = Subscription::where('user_id', $userId)
            ->where('id', '!=', $exceptSubscriptionId)
            ->where('is_plan_active', 1)
            ->get();

        foreach ($oldSubs as $oldSub) {
            if ($stripe && $oldSub->ach_payment_method_id && $oldSub->stripe_customer_id) {
                try {
                    $stripe->detachPaymentMethod($oldSub->ach_payment_method_id, $oldSub->stripe_customer_id);
                } catch (\Exception $e) {
                    \Log::warning("Could not detach old PaymentMethod for subscription #{$oldSub->id}: " . $e->getMessage());
                }
            }

            $oldSub->update([
                'is_plan_active' => 0,
                'future_payments_stopped' => true,
                'future_payments_stopped_at' => Carbon::now('America/Los_Angeles'),
            ]);

            \Log::info("Old subscription #{$oldSub->id} deactivated after new subscription #{$exceptSubscriptionId} succeeded.");
        }
    }
}