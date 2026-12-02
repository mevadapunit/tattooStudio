<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\TierOneExport;
use App\Exports\TierTwoExport;
use App\Exports\TierThreeExport;
use Maatwebsite\Excel\Facades\Excel;
use App\core\notification\NotificationInterface;
use App\Mail\SubscriptionMail;
use App\Mail\ReferralCreditMail;
use App\Mail\FreePlanAssignedMail;
use App\Mail\BankVerificationMail;
use App\Models\ExpenseModel;
use App\Models\ExpenseItem;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionSuccessLog;
use App\Models\User;
use App\Models\Referral;
use App\Models\AchDetail;
use App\Helper\UserHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Services\StripeService;

class SubscriptionController extends Controller
{
    private $notificationInterface;

    public function __construct(NotificationInterface $notificationInterface)
    {
        $this->notificationInterface = $notificationInterface;
    }

    protected function calculateSubscriptionDate_old($date = null)
    {
        $date = $date ?: Carbon::now('America/Los_Angeles');
        if ($date->day <= 15) {
            return $date->copy()->day(15);
        } else {
            return $date->copy()->addMonth()->day(1);
        }
    }

    protected function calculateSubscriptionDate($date = null)
    {
        return Carbon::now('America/Los_Angeles');
    }

    protected function calculateExpirationDate($subscriptionDate, $planPrice)
    {
        $subscriptionDate = Carbon::parse($subscriptionDate, 'America/Los_Angeles');
        if ($planPrice == 0) {
            return $subscriptionDate->copy()->addMonths(2);
        } else {
            return $subscriptionDate->copy()->addMonth();
        }
    }
    public function index()
    {
        $plans = \App\Models\SubscriptionPlan::orderBy('price')->get();

        // Build dynamic compareData from database
        $features = \App\Models\SubscriptionPlanFeature::active()->ordered()->get();

        $sectionOrder = [
            'USAGE' => 1,
            'SCHEDULING' => 2,
            'SOFTWARE FEATURES' => 3,
            'COMMUNICATION' => 4,
            'ARTIST PROFILE PAGE' => 5,
            'ADVANCED FEATURES' => 6,
            'ELITE FEATURES' => 7,
        ];

        $groupedFeatures = $features->groupBy('section');
        $sortedSections = collect($sectionOrder)->keys()->intersect($groupedFeatures->keys())->toArray();
        $remainingSections = $groupedFeatures->keys()->diff($sortedSections)->toArray();
        $finalOrder = array_merge($sortedSections, $remainingSections);

        $compareData = [];
        foreach ($finalOrder as $section) {
            $sectionFeatures = $groupedFeatures->get($section, collect());
            $compareData[$section] = [];
            foreach ($sectionFeatures as $feature) {
                $row = [
                    'label' => $feature->name,
                    'note' => $feature->note,
                    'values' => [],
                ];
                foreach ($plans as $plan) {
                    $value = $feature->plans()->where('subscription_plan_id', $plan->id)->first();
                    $row['values'][$plan->id] = $value ? $value->pivot->is_enabled : false;
                }
                $compareData[$section][] = $row;
            }
        }

        if (!auth()->guard('artists')->check()) {
            return view('admin.subscriptions.index', compact('plans', 'compareData'));
        }

        $user = auth()->guard('artists')->user();

        // No active plan -> Limited Access by default (skipped for admin/sales impersonation)
        if (!session()->has('admin_id') && !session()->has('sales_id')) {
            if (app(\App\Services\LimitedPlanService::class)->ensureDefaultPlan($user->id)) {
                session()->forget('trial_expired');
                session()->now('plan_notice', 'You do not have an active plan, so you have been moved to the Limited Access plan. Upgrade your subscription anytime to unlock all features.');
            }
        }
        /*$userSubscription = Subscription::where('user_id', $user->id)
            ->where('is_plan_active', 1)
            ->where('status', 'Paid')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();*/

        $userSubscription = Subscription::where('user_id', $user->id)
            ->where('is_plan_active', 1)
            ->where(function($query) {
                $query->where('expires_at', '>', Carbon::now('America/Los_Angeles'))
                    ->where(function($q) {
                        $q->where('status', 'Paid')
                            ->orWhere('status', 'Processing Payment')
                            ->orWhere('subscription_id', 4);
                    })
                    ->orWhere(function($q) {
                        $q->where('subscription_id', 4)
                            ->where('tier_state', 'tier_t');
                    });
            })
            ->latest()
            ->first();


        $subscriptions = Subscription::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($subscriptions as $sub) {
            if ($sub->status === 'Failed') {
                $failureLog = SubscriptionFailureLog::where('subscription_id', $sub->id)
                    ->where('status', 'Pending')
                    ->latest()
                    ->first();
                $sub->failure_reason = $failureLog ? $failureLog->failure_reason : null;
            } else {
                $sub->failure_reason = null;
            }
        }

        $achDetails = AchDetail::forUser($user->id)->latest()->take(1)->get();
        $primaryAch = AchDetail::primary($user->id)->first();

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

        return view('admin.subscriptions.index', compact('plans', 'compareData', 'userSubscription', 'subscriptions','achDetails','primaryAch','failureLog','maxAttemptsLog','successLog','retriedLog','processingSubscription'));
    }

    public function subscriptionDetails()
    {
        $plans = SubscriptionPlan::orderBy('price', 'asc')->get();

        if (!auth()->guard('artists')->check()) {
            return redirect()->route('admin.subscriptions')->with('error', 'You are not logged in as an artist.');
        }

        $userId = auth()->guard('artists')->user();
        $subscription = Subscription::where('user_id', $userId->id)
            ->where('is_plan_active', 1)
            ->whereIn('status', ['Paid', 'Active', 'Processing Payment', 'Renew'])
            ->latest()
            ->first();
        if ($subscription && in_array($subscription->status, ['Paid', 'Active', 'Processing Payment', 'Renew']) && Carbon::parse($subscription->expires_at)->isFuture()) {
            $sales = User::where('id', $userId->created_by)->first();
            return view('admin.subscriptions.details', compact('subscription', 'sales', 'plans'));
        }

        return redirect()->route('admin.subscriptions')->with('error', 'You are not currently enrolled in any subscription.');
    }

    public function report(Request $request)
    {
        $query = Subscription::query();
        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('payment_option')) $query->where('payment_option', $request->payment_option);
        if ($request->filled('plan_name')) $query->where('plan_name', 'LIKE', '%' . $request->plan_name . '%');
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('created_at', [$request->date_from, $request->date_to]);
        }
        $subscriptions = $query->orderBy('id', 'desc')->get();
        return view('admin.subscriptions.report', compact('subscriptions'));
    }

    public function exportInExcelSubsOne(Request $request) {
        return Excel::download(new TierOneExport(['status' => $request->status, 'plan_name' => $request->plan_name]), 'tier_1_subscriptions_' . date('Y-m-d_His') . '.xlsx');
    }
    public function exportInExcelSubsTwo(Request $request) {
        return Excel::download(new TierTwoExport(['status' => $request->status, 'plan_name' => $request->plan_name]), 'tier_2_subscriptions_' . date('Y-m-d_His') . '.xlsx');
    }
    public function exportInExcelSubsThree(Request $request) {
        return Excel::download(new TierThreeExport(['status' => $request->status, 'plan_name' => $request->plan_name]), 'tier_3_subscriptions_' . date('Y-m-d_His') . '.xlsx');
    }

    public function create(Request $request)
    {
        if (!auth()->guard('artists')->check()) {
            return redirect()->back()->with('error', 'You are not registered as an artist.');
        }
        $userId = auth()->guard('artists')->user()->id;
        $subscriptionPlan = $request->query('plan', '');
        $plans = SubscriptionPlan::orderBy('price', 'asc')->get();
        return view('admin.subscriptions.create', compact('subscriptionPlan', 'userId', 'plans'));
    }

    public function store(Request $request)
    {
        if (!auth()->guard('artists')->check()) {
            return redirect()->back()->with('error', 'You are not registered as an artist.');
        }

        $user = auth()->guard('artists')->user();
        $salesdata = User::where('id', $user->created_by)->first();
        $adminEmail = (string) env('ADMIN_EMAIL', config('mail.from.address'));
        $userId = $user->id;

        if ($request->payment_option !== 'ach') {
            // Non-ACH (Zelle) plans can be activated immediately, so it is safe to
            // deactivate the previous plan upfront. ACH plans are handled inside
            // storeStripe and only deactivate the old plan once payment succeeds,
            // so the user's current plan is never stopped during verification/upgrade.
            Subscription::where('user_id', $userId)->update(['is_plan_active' => 0,'status' => 'Inactive']);
        }

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'subscription_plan' => 'required|string|max:255',
            'plan_name' => 'string|max:255',
            'status' => 'required|string',
            'payment_option' => 'nullable|string|max:255',
            'zell_email' => 'nullable|email|max:255',
            'zell_phone' => 'nullable|string',
            'ach_bank_name' => 'nullable|string|max:255',
            'ach_type' => 'nullable|string|max:255',
            'ach_routing_number' => 'nullable|string|max:255',
            'ach_account_number' => 'nullable|string|max:255',
            'fc_account_id' => 'nullable|string|max:255',
            'subscription_date' => 'nullable|string',
            'full_name' => 'required|string|max:255',
            'acc_hold_type' => 'required|string|in:Personal,Business',
            'ref_info' => 'nullable|string',
        ]);

        $subscriptionDate = $this->calculateSubscriptionDate();
        $validated['subscription_date'] = $subscriptionDate->format('Y-m-d');

        list($price, $name, $subscriptionId) = explode('|', $validated['subscription_plan']);
        $validated['subscription_plan'] = $price;
        $validated['plan_name'] = $name;

        $matchedPlan = SubscriptionPlan::where('price', $price)->where('name', $name)->first();
        $validated['subscription_id'] = $matchedPlan->id ?? null;

        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $price);
        $validated['expires_at'] = $expirationDate->format('Y-m-d');

        if ($price == 0) {
            $validated['is_plan_active'] = 0;
            $validated['status'] = 'Pending Verification';
        } else {
            $validated['is_plan_active'] = 1;
        }

        if ($request->payment_option === 'ach') {
            return $this->storeStripe($request, $validated, $user, $salesdata, $adminEmail);
        }

        $subscription = Subscription::create($validated);
        $subscriptionData = array_merge($validated, ['created_at' => $subscription->created_at]);

        if (isset($validated['ref_info'])) {
            $this->handleReferral($user, $subscription);
        }

        $this->sendSubscriptionEmails($user, $subscriptionData, $salesdata, $adminEmail);

        return redirect()->route('admin.subscriptions')->with('success', 'Subscription created successfully!');
    }

    protected function storeStripe(Request $request, $validated, $user, $salesdata, $adminEmail)
    {

        SubscriptionFailureLog::where('user_id', $user->id)
             ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update(['status' => 'Resolved']);

        $stripe = new StripeService($request);

        try {
            $stripeCustomerId = $user->stripe_customer_id;
            if (!$stripeCustomerId) {
                $stripeCustomer = $stripe->createCustomer($user->name, $user->email);
                $stripeCustomerId = $stripeCustomer->id;
                $user->stripe_customer_id = $stripeCustomerId;
                $user->save();
            }

            $accountHolderType = $validated['acc_hold_type'] === 'Personal' ? 'individual' : 'company';

            // Instant verification via Financial Connections when available; otherwise legacy fallback.
            if (!empty($validated['fc_account_id'])) {
                $result = $stripe->attachUsBankFromFc(
                    $stripeCustomerId,
                    $validated['fc_account_id'],
                    $request
                );
            } else {
                if (empty($validated['ach_routing_number']) || empty($validated['ach_account_number'])) {
                    throw new \Exception('Please link your bank account first (Financial Connections).');
                }
                $result = $stripe->attachBankAccount(
                    $stripeCustomerId,
                    $validated['ach_account_number'],
                    $validated['ach_routing_number'],
                    $validated['full_name'],
                    $accountHolderType,
                    $request
                );
            }

            \Log::info("Stripe IDs for subscription:", [
                'stripe_customer_id' => $stripeCustomerId,
                'setup_intent_id' => $result['setup_intent']->id,
                'payment_method_id' => $result['payment_method']->id,
            ]);

            $validated['ach_payment_method_id'] = $result['payment_method']->id;
            $validated['setup_intent_id'] = $result['setup_intent']->id;
            $validated['stripe_customer_id'] = $stripeCustomerId;
            $validated['verification_method'] = !empty($validated['fc_account_id']) ? 'financial_connections' : 'micro_deposit';

            $setupSucceeded = ($result['setup_intent']->status ?? null) === 'succeeded';

            // Financial Connections verifies instantly, so no micro-deposit verification is needed.
            $verified = $setupSucceeded || !empty($validated['fc_account_id']);

            if ($validated['subscription_plan'] != 0 && !$verified) {
                $validated['status'] = 'Pending Verification';
            }

            // Persist the linked bank as an ACH detail record so it does not need
            // to be saved manually afterwards (issue: bank links but no ACH row).
            $bankInfo = $stripe->bankAccountInfo($result['payment_method']);
            $isFirstAch = AchDetail::where('user_id', $user->id)->doesntExist();
            $achDetail = AchDetail::create([
                'user_id' => $user->id,
                'bank_name' => $bankInfo['bank_name'] ?? $validated['ach_bank_name'] ?? 'Bank account',
                'account_type' => $bankInfo['account_type'] ?? 'Checking',
                'routing_number' => $bankInfo['routing_number'] ? '••••' . substr($bankInfo['routing_number'], -4) : null,
                'account_number' => $bankInfo['last4'] ? '••••' . $bankInfo['last4'] : null,
                'account_holder_name' => $validated['full_name'],
                'account_holder_type' => $validated['acc_hold_type'],
                'is_primary' => $isFirstAch,
                'reference_info' => $validated['ref_info'] ?? 'TattooMe Subscription',
                'financial_connections_account_id' => $validated['fc_account_id'] ?? null,
                'verification_method' => !empty($validated['fc_account_id']) ? 'financial_connections' : 'micro_deposit',
            ]);
            $validated['ach_detail_id'] = $achDetail->id;
            $validated['verification_required'] = !$verified;
            $validated['verification_url'] = null;

            $subscription = Subscription::create($validated);
            $subscriptionData = array_merge($validated, ['created_at' => $subscription->created_at]);

            if (isset($validated['ref_info'])) {
                $this->handleReferral($user, $subscription);
            }

            // With Financial Connections the SetupIntent already succeeded synchronously,
            // so charge immediately instead of waiting for the setup_intent.succeeded
            // webhook. The payment_intent.succeeded webhook then activates the plan and
            // deactivates the old one, so the user's current plan is never left stopped.
            if ($validated['subscription_plan'] > 0 && $verified && !$subscription->payment_intent_id) {
                $this->createPaymentIntentForSubscription($user, $subscription, $stripe);
            }

            $this->sendSubscriptionEmails($user, $subscriptionData, $salesdata, $adminEmail);

            if ($validated['subscription_plan'] == 0) {
                if ($verified) {
                    $subscription->update(['status' => 'Active', 'is_plan_active' => 1, 'verification_required' => false]);
                    $this->deactivateOtherActiveSubscriptions($user->id, $subscription->id);
                    $this->createSuccessLog($subscription, null);
                }
                return redirect()->route('artist.ach.details')
                    ->with('success', 'Free plan selected! Bank account verified instantly.');
            }

            return redirect()->route('admin.subscriptions')
                ->with('success', $verified
                    ? 'Subscription created and charged! Bank account verified instantly.'
                    : 'Subscription created! Bank account verification is in progress.');

        } catch (\Stripe\Exception\CardException $e) {
            \Log::error("Stripe CardException in storeStripe: " . $e->getError()->message);
            return back()->with('error', 'ACH validation failed: ' . $e->getError()->message);
        } catch (\Exception $e) {
            \Log::error('Subscription creation error in storeStripe: ' . $e->getMessage());
            return back()->with('error', 'Failed to create subscription: ' . $e->getMessage());
        }
    }

    /**
     * Create a PaymentIntent for an already-verified (Financial Connections) subscription.
     * Guards against duplicate charges if the setup_intent.succeeded webhook also fires.
     */
    protected function createPaymentIntentForSubscription($user, $subscription, $stripeService)
    {
        try {

            $locked = \DB::transaction(function () use ($subscription) {
                $fresh = Subscription::where('id', $subscription->id)->lockForUpdate()->first();
                if ($fresh->payment_intent_id) {
                    return false;
                }
                $fresh->update(['status' => 'Processing Payment']);
                return true;
            });

            if (!$locked) {
                \Log::info("Subscription #{$subscription->id} already has a PaymentIntent - skipping duplicate charge (locked check).");
                return null;
            }

            $subscription->refresh();

            $referral = Referral::where('artist_id', $user->id)
                ->where('status', 'Credit')
                ->where('credit', '>', 0)
                ->first();

            $amountInCents = (int)($subscription->subscription_plan * 100);
            $finalAmount = $amountInCents;
            $creditApplied = 0;

            if ($referral && $referral->credit > 0) {
                $creditAmount = min($referral->credit, $subscription->subscription_plan);
                $creditApplied = $creditAmount * 100;
                $finalAmount = $amountInCents - $creditApplied;

                $referral->update(['status' => 'Debit']);

                $subscription->update([
                    'referral_id' => $referral->id,
                    'referral_credit_applied' => $creditAmount,
                ]);
                \Log::info("Applied $" . $creditAmount . " referral credit to subscription #" . $subscription->id);
            }

            if ($finalAmount <= 0) {
                // Fully covered by referral credit — activate without charging.
                $this->deactivateOtherActiveSubscriptions($user->id, $subscription->id);
                $subscription->update([
                    'status' => 'Paid',
                    'is_plan_active' => 1,
                    'amount_paid' => $subscription->subscription_plan,
                    'verification_required' => false,
                ]);
                $this->createSuccessLog($subscription, null);
                return null;
            }

            $paymentIntent = $stripeService->createPaymentIntent(
                $subscription->stripe_customer_id,
                $subscription->ach_payment_method_id,
                $finalAmount,
                'usd',
                "Payment for {$subscription->plan_name}",
                'sub_' . $subscription->id . '_t' . ($subscription->created_at ? $subscription->created_at->timestamp : '')
            );

            $subscription->update([
                'payment_intent_id' => $paymentIntent->id,
                'status' => 'Processing Payment',
                'amount_paid' => $subscription->subscription_plan,
                'verification_required' => false,
            ]);

            \Log::info("Created PaymentIntent " . $paymentIntent->id . " for subscription #" . $subscription->id);
            return $paymentIntent;

        } catch (\Exception $e) {
            \Log::error("Failed to create PaymentIntent for subscription #{$subscription->id}: " . $e->getMessage());
            throw $e;
        }
    }

    public function edit($id)
    {
        $plans = SubscriptionPlan::orderBy('price', 'asc')->get();
        $artist = auth()->guard('artists')->user();
        if (!$artist) {
            return redirect()->back()->with('error', 'You are not registered as an artist.');
        }
        $subscription = Subscription::findOrFail($id);
        $userId = $artist->id;
        return view('admin.subscriptions.edit', compact('subscription', 'userId', 'plans'));
    }

    public function update(Request $request, $id)
    {
        $artist = auth()->guard('artists')->user();
        if (!$artist) {
            return redirect()->back()->with('error', 'You are not registered as an artist.');
        }

        $subscription = Subscription::findOrFail($id);

        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'subscription_plan' => 'required|string|max:255',
            'status' => 'required|string',
            'payment_option' => 'nullable|string|max:255',
            'subscription_date' => 'nullable|string',
            'full_name' => 'required|string|max:255',
            'acc_hold_type' => 'required|string|max:255',
            'ref_info' => 'required|string|max:255',
        ]);

        if ($request->payment_option == 'zelle') {
            $request->validate(['zell_email' => 'required|email|max:255', 'zell_phone' => 'required|string']);
        } elseif ($request->payment_option == 'ach') {
            $request->validate([
                'ach_bank_name' => 'required|string|max:255',
                'ach_type' => 'required|string|max:255',
                'ach_routing_number' => 'required|digits:9',
                'ach_account_number' => 'required|digits_between:8,18',
            ]);
        }

        list($price, $name, $subscriptionIdFromFile) = explode('|', $request->subscription_plan);

        $subscriptionDate = $request->subscription_date;
        if (!empty($subscriptionDate)) {
            try {
                if (strpos($subscriptionDate, ' ') !== false) {
                    $subscriptionDate = Carbon::parse($subscriptionDate)->format('Y-m-d');
                } elseif (preg_match('/^\d{2}-\d{2}-\d{4}$/', $subscriptionDate)) {
                    $subscriptionDate = Carbon::createFromFormat('m-d-Y', $subscriptionDate)->format('Y-m-d');
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $subscriptionDate)) {
                    $subscriptionDate = Carbon::parse($subscriptionDate)->format('Y-m-d');
                } else {
                    $subscriptionDate = Carbon::parse($subscriptionDate)->format('Y-m-d');
                }
            } catch (\Exception $e) {
                $subscriptionDate = $subscription->subscription_date;
            }
        } else {
            $now = Carbon::now('America/Los_Angeles');
            $nextFirst = $now->copy()->timezone('America/Los_Angeles')->day(1);
            $nextFifteenth = $now->copy()->timezone('America/Los_Angeles')->day(15);

            if ($now->day > 15) $nextFirst->addMonth();
            if ($now->day > 1) $nextFirst = $nextFifteenth;
            if ($nextFirst->isPast()) $subscriptionDate = $nextFifteenth->format('Y-m-d');
            else $subscriptionDate = $nextFirst->format('Y-m-d');
        }

        $expirationDate = $this->calculateExpirationDate($subscriptionDate, $price);

        $subscription->update([
            'user_id' => $request->user_id,
            'subscription_id' => $subscriptionIdFromFile,
            'subscription_plan' => $price,
            'plan_name' => $name,
            'status' => $request->status,
            'payment_option' => $request->payment_option,
            'zell_email' => $request->zell_email,
            'zell_phone' => $request->zell_phone,
            'ach_bank_name' => $request->ach_bank_name,
            'ach_type' => $request->ach_type,
            'ach_routing_number' => $request->ach_routing_number,
            'ach_account_number' => $request->ach_account_number,
            'subscription_date' => $subscriptionDate,
            'expires_at' => $expirationDate->format('Y-m-d'),
            'full_name' => $request->full_name,
            'acc_hold_type' => $request->acc_hold_type,
            'ref_info' => $request->ref_info,
        ]);

        $userdata = $artist;
        $salesdata = User::find($artist->created_by);
        $adminEmail = (string) env('ADMIN_EMAIL', config('mail.from.address'));
        $subscriptionData = $subscription->fresh()->toArray();
        $mailsubject = 'Artist ' . $subscriptionData['status'];

        if ($salesdata && $salesdata->email) {
            try { Mail::to($salesdata->email)->send(new SubscriptionMail($userdata, $subscriptionData, $salesdata, $mailsubject)); }
            catch (\Exception $e) { Log::error('Failed to send email to sales rep: ' . $e->getMessage()); }
        }
        try { Mail::to($adminEmail)->send(new SubscriptionMail($userdata, $subscriptionData, $salesdata, $mailsubject)); }
        catch (\Exception $e) { Log::error('Failed to send email to admin: ' . $e->getMessage()); }

        return redirect()->route('admin.subscriptions')->with('success', 'Subscription updated successfully!');
    }

    public function cronCreateExpance()
    {
        $subscriptionList = Subscription::where("status", "Renew")->whereNotNull("subscription_date")->get();
        $successCount = 0; $failCount = 0;

        foreach ($subscriptionList as $subscription) {
            try {
                $subscriptionDate = Carbon::parse($subscription->subscription_date);
                $currentDate = Carbon::now('America/Los_Angeles');
                $daysDifference = $subscriptionDate->diffInDays($currentDate);

                if ($daysDifference % 30 === 0) {
                    $expense_items = 'Marketing & Advertising';
                    $expenseItem = ExpenseItem::where('description', 'LIKE', "%{$expense_items}%")->first();
                    $expance = new ExpenseModel();

                    $expance->user_id = $subscription->user_id;
                    $expance->amount = $subscription->subscription_plan;
                    $expance->note = "Expense for subscription";
                    $expance->payment_method = $subscription->payment_option;
                    $expance->transaction_date = now('America/Los_Angeles');
                    $expance->created_at = now('America/Los_Angeles');
                    $expance->expense_items = $expenseItem ? $expenseItem->description : "advertising";
                    $expance->expense_item_id = $expenseItem ? $expenseItem->id : null;
                    $expance->save();
                    $successCount++;
                }
            } catch (\Exception $e) { $failCount++; }
        }

        if ($successCount > 0 && $failCount === 0) return response()->json(['status' => 'success', 'message' => 'All expenses created successfully!', 'success_count' => $successCount, 'fail_count' => $failCount]);
        elseif ($successCount > 0 && $failCount > 0) return response()->json(['status' => 'partial_success', 'message' => "Expenses created successfully for $successCount subscriptions, but $failCount failed.", 'success_count' => $successCount, 'fail_count' => $failCount]);
        elseif ($successCount === 0 && $failCount > 0) return response()->json(['status' => 'failure', 'message' => 'Expense creation failed for all subscriptions.', 'success_count' => $successCount, 'fail_count' => $failCount]);
        else return response()->json(['status' => 'empty', 'message' => 'No subscriptions found for processing.', 'success_count' => $successCount, 'fail_count' => $failCount]);
    }
    public function cronCreateExpenseNew()
    {
        $successCount = 0;
        $failCount = 0;
        $skipCount = 0;

        // Get active subscriptions that need processing
        $subscriptions = Subscription::whereIn('status', ['Paid', 'Renew'])
            ->whereNotNull('subscription_date')
            ->whereNotNull('expires_at')
            ->where('is_plan_active', 1)
            ->with('user')
            ->get();
        // Get the TattooMe expense item
        $expenseItem = ExpenseItem::where('description', 'TattooMe')->first();

        foreach ($subscriptions as $subscription) {
            try {
                $subscriptionDate = Carbon::parse($subscription->subscription_date);
                $expiresAt = Carbon::parse($subscription->expires_at);
                $today = Carbon::now('America/Los_Angeles');

                // Skip if subscription hasn't started or has expired
                if ($today->lt($subscriptionDate) || $today->gt($expiresAt)) {
                    $skipCount++;
                    continue;
                }

                // Calculate days since subscription start
                $daysSinceStart = $subscriptionDate->diffInDays($today);

                // Check if today is a billing day (every 30 days from start)
                $isBillingDay = $daysSinceStart % 30 === 0;

                // Also check for the exact subscription start day (day 0)
                $isStartDay = $daysSinceStart === 0;

                if ($isBillingDay || $isStartDay) {
                    // Check if expense already exists for this period
                    $existingExpense = ExpenseModel::where('user_id', $subscription->user_id)
                        ->where('transaction_date', $today->format('Y-m-d'))
                        ->where('note', 'like', '%Subscription for ' . $subscription->plan_name . '%')
                        ->exists();

                    if (!$existingExpense) {
                        $expense = new ExpenseModel();
                        $expense->user_id = $subscription->user_id;
                        $expense->amount = $subscription->subscription_plan;
                        $expense->note = "Subscription for " . $subscription->plan_name . " (Period: " . $subscriptionDate->format('Y-m-d') . " to " . $expiresAt->format('Y-m-d') . ")";
                        $expense->payment_method = $subscription->payment_option ?? 'ach';
                        $expense->transaction_date = $today;
                        $expense->created_at = now('America/Los_Angeles');
                        $expense->expense_items = $expenseItem ? $expenseItem->description : "TattooMe";
                        $expense->expense_item_id = $expenseItem ? $expenseItem->id : 74; // Fallback to TattooMe ID
                        $expense->expense_type = 'Software & Subscriptions';
                        $expense->save();

                        $successCount++;
                    } else {
                        $skipCount++;
                    }
                }

            } catch (\Exception $e) {
                Log::channel('cron')->error("Error processing subscription {$subscription->id}: " . $e->getMessage());
                $failCount++;
            }
        }

        return response()->json([
            'status' => $failCount === 0 ? 'success' : ($successCount > 0 ? 'partial_success' : 'failure'),
            'message' => $this->getStatusMessage($successCount, $failCount, $skipCount),
            'success_count' => $successCount,
            'fail_count' => $failCount,
            'skip_count' => $skipCount,
            'processed_at' => now('America/Los_Angeles')
        ]);
    }

    private function getStatusMessage($success, $fail, $skip)
    {
        $parts = [];
        if ($success > 0) $parts[] = "$success expenses created";
        if ($skip > 0) $parts[] = "$skip subscriptions skipped";
        if ($fail > 0) $parts[] = "$fail failed";

        return implode(', ', $parts) ?: 'No subscriptions processed';
    }

    public function handleStripeWebhook(Request $request)
    {
        \Log::info("Webhook received");
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
        $payload = $request->getContent();
        $sig_header = $request->header('Stripe-Signature');
        $event = null;

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sig_header, env('STRIPE_WEBHOOK_SECRET'));
        } catch (\UnexpectedValueException $e) {
            \Log::error('Invalid payload: ' . $e->getMessage());
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            \Log::error('Invalid signature: ' . $e->getMessage());
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        \Log::info("Event Type: " . $event->type);
        \Log::info("Event Data:", ['data' => $event->data->object]);

        switch ($event->type) {
            case 'setup_intent.created':
                $this->handleSetupIntentCreated($event);
                break;
            case 'setup_intent.requires_action':
                $this->handleSetupIntentRequiresAction($event);
                break;
            case 'setup_intent.succeeded':
                $this->handleSetupIntentSucceeded($event);
                break;
            case 'setup_intent.setup_failed':
                $this->handleSetupIntentFailed($event);
                break;
            case 'payment_intent.created':
                $this->handlePaymentIntentCreated($event);
                break;
            case 'payment_intent.processing':
                $this->handlePaymentIntentProcessing($event);
                break;
            case 'payment_intent.succeeded':
                $this->handlePaymentIntentSucceeded($event);
                break;
            case 'payment_intent.payment_failed':
                $this->handlePaymentIntentFailed($event);
                break;
            case 'payment_method.attached':
                $this->handlePaymentMethodAttached($event);
                break;
            case 'customer.created':
                $this->handleCustomerCreated($event);
                break;
            case 'charge.pending':
                $this->handleChargePending($event);
                break;
            case 'charge.succeeded':
                $this->handleChargeSucceeded($event);
                break;
            case 'charge.failed':
                $this->handleChargeFailed($event);
                break;
            default:
                \Log::info('Received unknown event type: ' . $event->type);
        }

        return response()->json(['success' => true]);
    }

    protected function handleSetupIntentCreated($event)
    {
        $setupIntent = $event->data->object;
        $subscription = Subscription::where('setup_intent_id', $setupIntent->id)->first();
        if ($subscription) {
            $subscription->update(['status' => 'Verification Started']);
            \Log::info("ACH verification started for subscription #{$subscription->id}");
        }
    }

    protected function handleSetupIntentRequiresAction($event)
    {
        $setupIntent = $event->data->object;
        $subscription = Subscription::where('setup_intent_id', $setupIntent->id)->first();

        if ($subscription) {
            // Extract the hosted verification URL for microdeposits
            $verificationUrl = null;
            if (isset($setupIntent->next_action->verify_with_microdeposits->hosted_verification_url)) {
                $verificationUrl = $setupIntent->next_action->verify_with_microdeposits->hosted_verification_url;
            }

            $subscription->update([
                'status' => 'Action Required',
                'verification_url' => $verificationUrl,
                'verification_required' => true
            ]);

            \Log::info("ACH verification required for subscription #{$subscription->id}. Verification URL: " . ($verificationUrl ? 'Provided' : 'Not available'));

            // Send email notification with verification URL
            if ($verificationUrl) {
                $this->sendVerificationEmail($subscription, $verificationUrl);
            }
        }
    }


    protected function sendVerificationEmail($subscription, $verificationUrl)
    {
        $user = User::find($subscription->user_id);
        if (!$user || !$user->email) {
            \Log::warning("Could not send verification email: User not found or no email for subscription #{$subscription->id}");
            return;
        }

        try {
            Mail::to($user->email)->send(
                new BankVerificationMail($subscription, $verificationUrl)
            );
            \Log::info("Verification email sent to {$user->email} for subscription #{$subscription->id}");
        } catch (\Exception $e) {
            \Log::error("Failed to send verification email: " . $e->getMessage());
        }
    }

    // handleSetupIntentSucceeded to clear verification flags
    protected function handleSetupIntentSucceeded($event)
    {
        $setupIntent = $event->data->object;
        \Log::info("Webhook: SetupIntent succeeded - ID: " . $setupIntent->id);

        $subscription = Subscription::where('setup_intent_id', $setupIntent->id)->first();

        if (!$subscription) {
            \Log::error("Webhook: No subscription found for SetupIntent: " . $setupIntent->id);
            return;
        }

        \DB::table('ach_update_history')
            ->where('setup_intent_id', $setupIntent->id)
            ->update([
                'verification_status' => 'succeeded',
                'verification_completed_at' => Carbon::now('America/Los_Angeles'),
                'updated_at' => Carbon::now('America/Los_Angeles'),
            ]);

        // Skip if future payments are stopped
        if ($subscription->future_payments_stopped) {
            \Log::info("Webhook: Skipping - future payments stopped for subscription #{$subscription->id}");
            return;
        }

        try {
            $paymentMethod = \Stripe\PaymentMethod::retrieve($setupIntent->payment_method);

            if (!$paymentMethod->customer) {
                $paymentMethod->attach(['customer' => $subscription->stripe_customer_id]);
            }

            // Update subscription with ach_payment_method_id
            $subscription->update([
                'ach_payment_method_id' => $paymentMethod->id,
                'verification_required' => false,
                'verification_url' => null
            ]);
             \Log::info("Webhook: Before free plan check - subscription_plan = " . $subscription->subscription_plan);

            // Handle free plans
            if ($subscription->subscription_plan == 0) {
                \Log::info(" FREE PLAN DETECTED! Creating success log for subscription #{$subscription->id}");
                $this->deactivateOtherActiveSubscriptions($subscription->user_id, $subscription->id);
                $subscription->update([
                    'status' => 'Active',
                    'is_plan_active' => 1,
                ]);
                $expiresAt = Carbon::parse($subscription->subscription_date, 'America/Los_Angeles')->addMonths(2);
                $subscription->update(['expires_at' => $expiresAt->format('Y-m-d')]);

                \Log::info("FREE PLAN: Calling createSuccessLog() for subscription #{$subscription->id}");

                $this->createSuccessLog($subscription, null);

                \Log::info("FREE PLAN: createSuccessLog() completed for subscription #{$subscription->id}");
                return;
            }

            // ACH update scenario: if subscription already Active/Paid and not expired,
            // just confirm verification done, don't charge — new PM used at next renewal.
            if (in_array($subscription->status, ['Active', 'Paid']) && $subscription->is_plan_active == 1
                && Carbon::parse($subscription->expires_at, 'America/Los_Angeles')->isFuture()) {
                $subscription->update(['status' => $subscription->status]);
                \Log::info("Webhook: Subscription #{$subscription->id} already {$subscription->status} — verification confirmed, skipping charge. New PM saved.");
                return;
            }

            // Guard against double-charge: with Financial Connections the SetupIntent is
            // confirmed synchronously, so storeStripe already created the PaymentIntent for
            // the paid plan. If this webhook fires for the same subscription (Stripe may
            // deliver setup_intent.succeeded even for synchronously-confirmed setup intents),
            // do NOT create a second PaymentIntent.
            if ($subscription->payment_intent_id
                || in_array($subscription->status, ['Processing Payment', 'Paid', 'Active'])
                    && $subscription->is_plan_active == 1) {
                \Log::info("Webhook: Subscription #{$subscription->id} already processed (status={$subscription->status}, PI=" . ($subscription->payment_intent_id ?? 'none') . ") — skipping duplicate charge.");
                if ($subscription->status === 'Processing Payment') {
                    $subscription->update(['verification_required' => false, 'verification_url' => null]);
                }
                return;
            }

            // Handle paid plans
            $stripeService = new StripeService(request());
            $user = User::find($subscription->user_id);

            if (!$user) {
                $subscription->update(['status' => 'Verification Failed']);
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | Check whether user already completed at least one paid subscription
            |--------------------------------------------------------------------------
            |
            | First paid plan:
            |      No previous paid subscription => NO referral credit
            |
            | Second paid plan onwards:
            |      Previous paid subscription exists => Referral credit allowed
            |
            */
            \Log::info("Webhook: handleSetupIntentSucceeded user_id -#{$user->id}");
            \Log::info("Webhook: handleSetupIntentSucceeded subscription_id -#{$subscription->id}");
            $isReferralEligible = Subscription::where('user_id', $user->id)
                ->where('subscription_plan', '>', 0)
                ->where('status', 'Paid')
                ->where('id', '!=', $subscription->id)
                ->exists();
            \Log::info("Webhook: isReferralEligible  -{$isReferralEligible}");
            $referral = null;

            if ($isReferralEligible) {

                $referral = Referral::where('artist_id', $user->id)
                    ->where('status', 'Credit')
                    ->where('credit', '>', 0)
                    ->first();
                \Log::info("Webhook: referral  -{$isReferralEligible}");
                \Log::info("{$isReferralEligible}");
            }
            //End


            // Referral credit logic
            // $referral = Referral::where('artist_id', $user->id)
            //     ->where('status', 'Credit')
            //     ->where('credit', '>', 0)
            //     ->first();

            $amountInCents = (int)($subscription->subscription_plan * 100);
            $finalAmountInCents = $amountInCents;

            if ($referral && $referral->credit > 0) {
                $creditInCents = (int)($referral->credit * 100);
                $creditToApplyInCents = min($creditInCents, $amountInCents);
                $finalAmountInCents = $amountInCents - $creditToApplyInCents;

                $subscription->update([
                    'referral_id' => $referral->id,
                    'referral_credit_applied' => $creditToApplyInCents / 100,
                ]);
            }

            if ($finalAmountInCents > 0) {
                $paymentIntent = $stripeService->createPaymentIntent(
                    $subscription->stripe_customer_id,
                    $subscription->ach_payment_method_id,  // ← FROM subscriptions table
                    $finalAmountInCents,
                    'usd',
                    "Payment for {$subscription->plan_name}",
                    'sub_' . $subscription->id . '_t' . ($subscription->created_at ? $subscription->created_at->timestamp : '')
                );

                $subscription->update([
                    'payment_intent_id' => $paymentIntent->id,
                    'status' => 'Processing Payment',
                    'amount_paid' => $finalAmountInCents / 100,
                ]);
            } else {
                $subscription->update([
                    'status' => 'Paid',
                    'is_plan_active' => 1,
                    'amount_paid' => $subscription->subscription_plan,
                ]);
            }

       } catch (\Stripe\Exception\ApiErrorException $e) {
            if (str_contains(strtolower($e->getMessage()), 'idempotent')) {
                \Log::info("Webhook: idempotency conflict for subscription — payment already being processed, not marking failed.");
                return;
            }
            \Log::error("Webhook Stripe error in handleSetupIntentSucceeded: " . $e->getMessage());
            if (isset($subscription)) {
                $subscription->update(['status' => 'Verification Failed']);
            }
        } catch (\Exception $e) {
            \Log::error("Webhook Error in handleSetupIntentSucceeded: " . $e->getMessage());
        }
    }

    public function getVerificationStatus_old(Request $request)
    {
        if (!auth()->guard('artists')->check()) {
            return response()->json(['requires_verification' => false]);
        }

        $user = auth()->guard('artists')->user();

        // Check for subscriptions that need verification
        $subscription = Subscription::where('user_id', $user->id)
            ->where(function($query) {
                $query->where('verification_required', true)
                    ->orWhere('status', 'Action Required');
            })
            ->whereNotNull('verification_url')
            ->latest()
            ->first();

        // If no URL but status is Action Required, try to fetch from Stripe
        if (!$subscription) {
            $subscription = Subscription::where('user_id', $user->id)
                ->where('status', 'Action Required')
                ->whereNull('verification_url')
                ->latest()
                ->first();

            if ($subscription && $subscription->setup_intent_id) {
                try {
                    \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
                    $setupIntent = \Stripe\SetupIntent::retrieve($subscription->setup_intent_id);

                    if (isset($setupIntent->next_action->verify_with_microdeposits->hosted_verification_url)) {
                        $verificationUrl = $setupIntent->next_action->verify_with_microdeposits->hosted_verification_url;
                        return response()->json([
                            'requires_verification' => true,
                            'verification_url' => $verificationUrl,
                            'subscription_id' => $subscription->id,
                            'status' => $subscription->status
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error("Failed to retrieve verification URL from Stripe: " . $e->getMessage());
                }
            }
        }

        return response()->json([
            'requires_verification' => $subscription !== null,
            'verification_url' => $subscription ? $subscription->verification_url : null,
            'subscription_id' => $subscription ? $subscription->id : null,
            'status' => $subscription ? $subscription->status : null
        ]);
    }
    public function getVerificationStatus(Request $request)
    {
        if (!auth()->guard('artists')->check()) {
            return response()->json(['requires_verification' => false]);
        }

        $user = auth()->guard('artists')->user();

        // First, check for subscriptions that NEED verification
        $subscription = Subscription::where('user_id', $user->id)
            ->where(function($query) {
                $query->where('verification_required', true)
                    ->orWhere('status', 'Action Required');
            })
            ->whereNotNull('verification_url')
            ->latest()
            ->first();

        // If no URL but status is Action Required, try to fetch from Stripe
        if (!$subscription) {
            $subscription = Subscription::where('user_id', $user->id)
                ->where('status', 'Action Required')
                ->whereNull('verification_url')
                ->latest()
                ->first();

            if ($subscription && $subscription->setup_intent_id) {
                try {
                    \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
                    $setupIntent = \Stripe\SetupIntent::retrieve($subscription->setup_intent_id);

                    if (isset($setupIntent->next_action->verify_with_microdeposits->hosted_verification_url)) {
                        $verificationUrl = $setupIntent->next_action->verify_with_microdeposits->hosted_verification_url;
                        return response()->json([
                            'requires_verification' => true,
                            'verification_url' => $verificationUrl,
                            'subscription_id' => $subscription->id,
                            'status' => $subscription->status
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error("Failed to retrieve verification URL from Stripe: " . $e->getMessage());
                }
            }
        }

        // If we found a subscription needing verification, return it
        if ($subscription) {
            return response()->json([
                'requires_verification' => true,
                'verification_url' => $subscription->verification_url,
                'subscription_id' => $subscription->id,
                'status' => $subscription->status
            ]);
        }

        // 🔥 NEW: Always return latest subscription for polling
        $latestSubscription = Subscription::where('user_id', $user->id)
            ->latest()
            ->first();

        return response()->json([
            'requires_verification' => false,
            'verification_url' => null,
            'subscription_id' => $latestSubscription ? $latestSubscription->id : null,
            'status' => $latestSubscription ? $latestSubscription->status : null
        ]);
    }

    protected function handleSetupIntentFailed($event)
    {
        $setupIntent = $event->data->object;
        $subscription = Subscription::where('setup_intent_id', $setupIntent->id)->first();
        if ($subscription) {
            $subscription->update(['status' => 'Verification Failed']);
            \Log::error("ACH verification failed for subscription #{$subscription->id}");
        }
    }

    protected function handlePaymentIntentCreated($event)
    {
        $paymentIntent = $event->data->object;
        $subscription = Subscription::where('stripe_customer_id', $paymentIntent->customer)
            ->where('payment_intent_id', $paymentIntent->id)
            ->first();
        if ($subscription) {
            \Log::info("Payment intent created for subscription #{$subscription->id}");
        }
    }

    protected function handlePaymentIntentProcessing($event)
    {
        $paymentIntent = $event->data->object;
        $subscription = Subscription::where('stripe_customer_id', $paymentIntent->customer)
            ->where('payment_intent_id', $paymentIntent->id)
            ->first();
        if ($subscription) {
            $subscription->update(['status' => 'Processing Payment']);
            \Log::info("Payment processing for subscription #{$subscription->id}");
        }
    }



    protected function handlePaymentIntentSucceeded($event)
    {
        $paymentIntent = $event->data->object;
        $subscription = Subscription::where('stripe_customer_id', $paymentIntent->customer)
            ->where('payment_intent_id', $paymentIntent->id)
            ->first();

        if (!$subscription) {
            return;
        }

        // Skip if future payments are stopped
        if ($subscription->future_payments_stopped) {
            \Log::info("Webhook: Skipping PaymentIntent succeeded - future payments stopped for subscription #{$subscription->id}");
            return;
        }

        // Apply referral credit
        if ($subscription->referral_id && $subscription->referral_credit_applied > 0) {
            $referral = Referral::find($subscription->referral_id);
            if ($referral) {
                // $referral->update([
                //     'credit' => $referral->credit - $subscription->referral_credit_applied,
                //     'status' => ($referral->credit <= 0) ? 'Debit' : 'Credit'
                // ]);
                 // ✅ FIX: Change status to Debit BUT DON'T deduct credit
                $referral->update([
                    'status' => 'Debit'  // Status changes to Debit
                    // credit remains unchanged (25.00)
                ]);
            }
        }
        //To add credit to the referring artist when a referred artist subscribes successfully:
        $this->handleReferralForSubscription($subscription);

        $this->deactivateOtherActiveSubscriptions($subscription->user_id, $subscription->id);

        // Update subscription
        $subscription->update([
            'status' => 'Paid',
            'is_plan_active' => 1,
            'amount_paid' => $subscription->subscription_plan,
        ]);

        \Log::info("Payment succeeded for subscription #" . $subscription->id);

        $this->createSuccessLog($subscription, $paymentIntent);

        $failureLog = SubscriptionFailureLog::where('subscription_id', $subscription->id)
            ->whereIn('status', ['Pending', 'Retried'])
            ->latest()
            ->first();

        if ($failureLog) {
            $failureLog->update([
                'status' => 'Resolved'
            ]);

            // Resolve ALL remaining stale pending/retried logs for this
            // subscription so the front side never shows an old payment
            // as still "processing" after a payment succeeded.
            $resolvedCount = SubscriptionFailureLog::where('subscription_id', $subscription->id)
                ->whereIn('status', ['Pending', 'Retried'])
                ->update([
                    'status' => 'Resolved'
                ]);

            if ($resolvedCount > 1) {
                \Log::info("Resolved {$resolvedCount} stale failure logs for subscription #{$subscription->id} after payment succeeded");
            }
        }

        if ($failureLog) {
            $this->sendPaymentResolvedEmail($subscription, $failureLog);
        } else {
            $this->sendPaymentSuccessEmail($subscription, $paymentIntent);
        }
    }

    /**
     * Create success log for any plan (paid or free)
     */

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

            SubscriptionSuccessLog::create([
                'subscription_id' => $subscription->id,
                'user_id' => $subscription->user_id,
                'stripe_customer_id' => $subscription->stripe_customer_id ?? null,
                'stripe_payment_intent_id' => $paymentIntent->id ?? null,
                'plan_name' => $displayPlanName,
                'amount_paid' => $subscription->subscription_plan ?? 0,
                'paid_at' => now('America/Los_Angeles'),
            ]);

            \Log::info("Success log created for subscription #{$subscription->id} - Plan: {$displayPlanName}");

        } catch (\Exception $e) {
            \Log::error("Failed to create success log for subscription #{$subscription->id}: " . $e->getMessage());
        }
    }

    protected function handlePaymentIntentFailed($event)
    {
        $paymentIntent = $event->data->object;

        $subscription = Subscription::where('payment_intent_id', $paymentIntent->id)
            ->when(!empty($paymentIntent->customer), function ($q) use ($paymentIntent) {
                $q->where('stripe_customer_id', $paymentIntent->customer);
            })
            ->first();

        // Fallback: customer-only match (intent id may not be saved on the subscription yet)
        if (!$subscription && !empty($paymentIntent->customer)) {
            $subscription = Subscription::where('stripe_customer_id', $paymentIntent->customer)
                ->whereIn('status', ['Processing Payment', 'Active', 'Paid', 'Renew'])
                ->latest('id')
                ->first();
        }

        if (!$subscription) {
            \Log::warning("ACH payment failed but no matching subscription found for PaymentIntent {$paymentIntent->id} - reason NOT logged");
            return;
        }

        $this->markSubscriptionPaymentFailed($subscription);

        // ===== CREATE FAILURE LOG (extracts reason from intent/charge) =====
        $this->createFailureLog($subscription, $paymentIntent);
    }

    /**
     * ACH debits are returned asynchronously by the bank - the authoritative
     * failure reason (failure_code / failure_message, e.g. R01 insufficient funds)
     * lives on the Charge object delivered via this event.
     */
    protected function handleChargeFailed($event)
    {
        $charge = $event->data->object;

        $subscription = Subscription::where('payment_intent_id', $charge->payment_intent)
            ->when(!empty($charge->customer), function ($q) use ($charge) {
                $q->where('stripe_customer_id', $charge->customer);
            })
            ->first();

        if (!$subscription && !empty($charge->customer)) {
            $subscription = Subscription::where('stripe_customer_id', $charge->customer)
                ->whereIn('status', ['Processing Payment', 'Active', 'Paid', 'Renew'])
                ->latest('id')
                ->first();
        }

        if (!$subscription) {
            \Log::warning("Webhook charge.failed: no matching subscription for Charge {$charge->id} (PI " . ($charge->payment_intent ?? 'N/A') . ")");
            return;
        }

        $this->markSubscriptionPaymentFailed($subscription);

        // createFailureLog is idempotent per PaymentIntent - safe even when
        // payment_intent.payment_failed already created a log entry
        $this->createFailureLog($subscription, $charge);
    }

    /**
     * Shared side-effects when an ACH payment fails (status + referral credit reset)
     */
    protected function markSubscriptionPaymentFailed($subscription)
    {
        $alreadyFailed = $subscription->status === 'Failed' && $subscription->is_plan_active == 0;
        if (!$alreadyFailed) {
            $subscription->update(['is_plan_active' => 0, 'status' => 'Failed']);
            \Log::error("ACH Payment failed for subscription #{$subscription->id}");
        }

        // Payment failed -> keep access on Limited Access (only when no other usable plan is left)
        try {
            app(\App\Services\LimitedPlanService::class)->ensureDefaultPlan($subscription->user_id);
        } catch (\Exception $e) {
            \Log::error("Limited Access auto-apply failed after payment failure for subscription #{$subscription->id}: " . $e->getMessage());
        }

        if ($subscription->referral_id && $subscription->referral_credit_applied > 0) {
            $referral = \App\Models\Referral::find($subscription->referral_id);
            if ($referral) {
                $referral->update(['status' => 'Credit']);
            }

            $subscription->update([
                'referral_id' => null,
                'referral_credit_applied' => 0,
            ]);
            \Log::info("Restored referral credit for failed payment on subscription #" . $subscription->id);
        }
    }

    /**
     * Create a failure log entry when an ACH payment fails
     *
     * Accepts either a PaymentIntent or a Charge object. For ACH Direct Debit
     * (us_bank_account) the authoritative return reason lives on the Charge
     * (failure_code / failure_message) and arrives via charge.failed.
     */
    protected function createFailureLog($subscription, $paymentIntent)
    {
        try {
            // ===== IDEMPOTENCY: Stripe fires BOTH payment_intent.payment_failed AND charge.failed for ACH returns =====
            $piId = ($paymentIntent->object ?? null) === 'charge'
                ? ($paymentIntent->payment_intent ?? null)
                : $paymentIntent->id;

            if (!$piId || SubscriptionFailureLog::where('stripe_payment_intent_id', $piId)->exists()) {
                \Log::info("Failure log already exists for PaymentIntent {$piId} - skipping duplicate");
                return;
            }

            // ===== Locate the Charge (ACH reason lives here) =====
            $chargeData = null;
            try {
                if (($paymentIntent->object ?? null) === 'charge') {
                    $chargeData = $paymentIntent; // already a Charge (charge.failed event)
                } elseif (!empty($paymentIntent->latest_charge)) {
                    $chargeData = \Stripe\Charge::retrieve($paymentIntent->latest_charge);
                } elseif (!empty($paymentIntent->charges->data[0])) { // older payload style
                    $chargeData = $paymentIntent->charges->data[0];
                }
            } catch (\Exception $e) {
                \Log::warning("Could not retrieve charge for {$paymentIntent->id}: " . $e->getMessage());
            }

            // ===== Extract machine-readable code + human-readable message =====
            $stripeCode = $chargeData->failure_code
                ?? $paymentIntent->last_payment_error->decline_code
                ?? $paymentIntent->last_payment_error->code
                ?? null;

            $stripeMessage = $chargeData->failure_message
                ?? $paymentIntent->last_payment_error->message
                ?? null;

            // 1) Prefer an ACH R-code if one is embedded in the code/message
            $failureCode = null;
            foreach ([(string) $stripeCode, (string) $stripeMessage] as $candidate) {
                if ($candidate !== '' && preg_match('/\bR\d{2}\b/i', $candidate, $matches)) {
                    $failureCode = strtoupper($matches[0]);
                    break;
                }
            }

            // 2) Otherwise normalize Stripe's own code to match config keys
            //    e.g. "insufficient_funds" -> INSUFFICIENT_FUNDS
            if (!$failureCode && !empty($stripeCode)) {
                $failureCode = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '_', $stripeCode), '_'));
            }

           $codeInfo = $failureCode
                ? config("ach_failure_codes.{$failureCode}")
                : null;

            $failureReason = $codeInfo['reason']
                ?? ($stripeMessage ?: config('ach_failure_codes.default.reason'));

            $retryAllowed = $codeInfo['retry_allowed']
                ?? config('ach_failure_codes.default.retry_allowed');

            // Determine attempt number
            $existingLogs = SubscriptionFailureLog::where('subscription_id', $subscription->id)
                ->where('status', '!=', 'Resolved')
                ->count();

            $attemptNumber = $existingLogs + 1;

            if ($attemptNumber >= 3) {
                $retryAllowed = false;
            }

            $retryToken = $retryAllowed ? \Illuminate\Support\Str::random(64) : null;
            $retryLink = $retryToken ? route('subscription.retry.show', ['token' => $retryToken]) : null;

            $failureLog = SubscriptionFailureLog::firstOrCreate(
                [
                    'subscription_id' => $subscription->id,
                    'stripe_payment_intent_id' => $piId,
                ],
                [
                    'user_id' => $subscription->user_id,
                    'stripe_customer_id' => $subscription->stripe_customer_id,
                    'plan_name' => $subscription->plan_name,
                    'payment_price' => $subscription->subscription_plan,
                    'failure_code' => $failureCode,
                    'failure_reason' => $failureReason,
                    'retry_allowed' => $retryAllowed,
                    'attempt_number' => $attemptNumber,
                    'retry_token' => $retryToken,
                    'retry_payment_link' => $retryLink,
                    'status' => $retryAllowed ? 'Pending' : 'Stopped',
                    'next_retry_at' => $retryAllowed ? now('America/Los_Angeles')->addHours(48) : null,
                    'ach_payment_method_id' => $subscription->ach_payment_method_id,
                    'setup_intent_id' => $subscription->setup_intent_id,
                ]
            );

            if (!$failureLog->wasRecentlyCreated) {
                \Log::info("Duplicate failure log skipped for PI: {$piId}");
                return $failureLog;
            }

            \Log::info("Failure log #{$failureLog->id} created for subscription #{$subscription->id}. Code: " . ($failureCode ?? 'N/A') . ", Reason: {$failureReason}, Retry Allowed: " . ($retryAllowed ? 'Yes' : 'No'));

            if ($attemptNumber <= 3) {
                $this->sendFailureEmail($subscription, $failureLog, $attemptNumber);
            }

        } catch (\Exception $e) {
            \Log::error("Failed to create failure log for subscription #{$subscription->id}: " . $e->getMessage());
        }
    }

    /**
     * Send failure/retry email (#1 or #2 final warning)
     */
    protected function sendFailureEmail($subscription, $failureLog, $emailNumber)
    {
        $user = User::find($subscription->user_id);
        if (!$user || !$user->email) {
            \Log::warning("Cannot send failure email #{$emailNumber}: user/email missing for subscription #{$subscription->id}");
            return;
        }

        try {
            Mail::to($user->email)->send(
                new \App\Mail\PaymentFailedMail($user, $failureLog, $emailNumber)
            );

            $failureLog->update([
                'email_sent' => true,
                'email_sent_at' => now('America/Los_Angeles'),
            ]);

            \Log::info("Payment failed email #{$emailNumber} sent to {$user->email} for failure log #{$failureLog->id}");
        } catch (\Exception $e) {
            \Log::error("Failed to send payment failed email #{$emailNumber}: " . $e->getMessage());
        }
    }

    protected function handlePaymentMethodAttached($event)
    {
        $paymentMethod = $event->data->object;
        $subscription = Subscription::where('ach_payment_method_id', $paymentMethod->id)->first();
        if ($subscription) {
            \Log::info("ACH Payment method attached for subscription #{$subscription->id}");
        }
    }

    protected function handleCustomerCreated($event)
    {
        $customer = $event->data->object;
        $user = User::where('email', $customer->email)->first();
    }

    protected function handleChargePending($event)
    {
        $charge = $event->data->object;
        \Log::info("Charge pending for PaymentIntent: " . ($charge->payment_intent ?? 'N/A'));
    }

    protected function handleChargeSucceeded($event)
    {
        $charge = $event->data->object;
        $subscription = Subscription::where('stripe_customer_id', $charge->customer)
            ->where('payment_intent_id', $charge->payment_intent)
            ->first();

        if ($subscription) {
            $subscription->update([
                'status' => 'Paid',
                'is_plan_active' => 1,
                'amount_paid' => $charge->amount / 100,
            ]);
            // Paid plan is active again -> close the temporary Limited plan
            app(\App\Services\LimitedPlanService::class)->deactivateLimited($subscription->user_id);
            \Log::info("Charge succeeded for subscription #{$subscription->id}");
        }
    }

    public function hasFreePlan($artistId)
    {
        return Subscription::where('user_id', $artistId)
            ->where('plan_name', 'Limited')
            ->where('is_plan_active', 1)
            ->exists();
    }

    public function assignFreePlan(Request $request)
    {
        if (!session()->has('admin_id') && !session()->has('sales_id') && !auth()->guard('artists')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $validated = $request->validate([
            'artist_id' => 'required|exists:users,id',
            'subscription_plan' => 'required|string',
            // 'status' => 'required|in:Renew,Cancel',
            'full_name' => 'required|string|max:255',
        ]);

        Subscription::where('user_id', $validated['artist_id'])->update(['is_plan_active' => 0, 'status' => 'Inactive']);

        SubscriptionFailureLog::where('user_id', $validated['artist_id'])
            ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update(['status' => 'Resolved']);

        list($price, $name, $subscriptionId) = explode('|', $validated['subscription_plan']);
        $assignedBy = User::find(session('admin_id'));
        $artist = User::find($validated['artist_id']);

        $stripe = new StripeService($request);

        try {

            $today = Carbon::now('America/Los_Angeles');
            $subscriptionDate = $this->calculateSubscriptionDate($today);
            $expiresAt = $this->calculateExpirationDate($subscriptionDate, 0);

            $subscription = Subscription::create([
                'user_id' => $validated['artist_id'],
                'subscription_id' => $subscriptionId,
                'subscription_plan' => $price,
                'plan_name' => $name,
                'status' => 'Active',
                'full_name' => $validated['full_name'],
                'ref_info' => 'TattooMe Subscription',
                'subscription_date' => $subscriptionDate->format('Y-m-d'),
                'expires_at' => $expiresAt->format('Y-m-d'),
                'is_plan_active' => 1,
                'amount_paid' => 0
            ]);

            $this->createSuccessLog($subscription, null);

            $formattedExpiresAt = $expiresAt->format('M d, Y');

            try {
                Mail::to($artist->email)->send(
                    new FreePlanAssignedMail($artist, $assignedBy, $subscription, $formattedExpiresAt)
                );
            } catch (\Exception $e) {
                \Log::error("Failed to send free plan assigned email: " . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Free plan assigned! Plan expires on ' . $formattedExpiresAt . '.',
            ]);

        } catch (\Stripe\Exception\CardException $e) {
            \Log::error("Stripe CardException: " . $e->getError()->message);
            return response()->json(['success' => false, 'message' => 'ACH validation failed: ' . $e->getError()->message], 422);
        } catch (\Exception $e) {
            \Log::error('Free plan assignment error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to assign free plan: ' . $e->getMessage()], 500);
        }
    }
    public function assignFreePlan_with_ACH(Request $request)
    {
        if (!session()->has('admin_id') && !session()->has('sales_id') && !auth()->guard('artists')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $validated = $request->validate([
            'artist_id' => 'required|exists:users,id',
            'subscription_plan' => 'required|string',
            'status' => 'required|in:Renew,Cancel',
            'full_name' => 'required|string|max:255',
            'acc_hold_type' => 'required|in:Personal,Business',
            'ach_bank_name' => 'required|string|max:255',
            'ach_type' => 'required|in:Checking,Savings',
            'ach_routing_number' => 'required|digits:9',
            'ach_account_number' => 'required|digits_between:8,18',
            'ref_info' => 'required|string|max:255',
        ]);

        Subscription::where('user_id', $validated['artist_id'])->update(['is_plan_active' => 0, 'status' => 'Inactive']);

        SubscriptionFailureLog::where('user_id', $validated['artist_id'])
            ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update(['status' => 'Resolved']);

        list($price, $name, $subscriptionId) = explode('|', $validated['subscription_plan']);
        $assignedBy = User::find(session('admin_id'));
        $artist = User::find($validated['artist_id']);

        $stripe = new StripeService($request);

        try {
            $achDetail = AchDetail::create([
                'user_id' => $validated['artist_id'],
                'bank_name' => $validated['ach_bank_name'],
                'account_type' => $validated['ach_type'],
                'routing_number' => $validated['ach_routing_number'],
                'account_number' => $validated['ach_account_number'],
                'account_holder_name' => $validated['full_name'],
                'account_holder_type' => $validated['acc_hold_type'],
                'is_primary' => true,
                'reference_info' => $validated['ref_info']
            ]);

            $today = Carbon::now('America/Los_Angeles');
            $subscriptionDate = $this->calculateSubscriptionDate($today);
            $expiresAt = $this->calculateExpirationDate($subscriptionDate, 0);

            $subscription = Subscription::create([
                'user_id' => $validated['artist_id'],
                'subscription_id' => $subscriptionId,
                'subscription_plan' => $price,
                'plan_name' => $name,
                'status' => 'Active',
                'full_name' => $validated['full_name'],
                'acc_hold_type' => $validated['acc_hold_type'],
                'ach_bank_name' => $validated['ach_bank_name'],
                'ach_type' => $validated['ach_type'],
                'ach_routing_number' => $validated['ach_routing_number'],
                'ach_account_number' => $validated['ach_account_number'],
                'ref_info' => $validated['ref_info'],
                'subscription_date' => $subscriptionDate->format('Y-m-d'),
                'expires_at' => $expiresAt->format('Y-m-d'),
                'is_plan_active' => 1,
                'ach_detail_id' => $achDetail->id,
                'amount_paid' => 0
            ]);

            $this->createSuccessLog($subscription, null);

            $formattedExpiresAt = $expiresAt->format('M d, Y');

            try {
                Mail::to($artist->email)->send(
                    new FreePlanAssignedMail($artist, $assignedBy, $subscription, $formattedExpiresAt)
                );
            } catch (\Exception $e) {
                \Log::error("Failed to send free plan assigned email: " . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Free plan assigned! Plan expires on ' . $formattedExpiresAt . '.',
            ]);

        } catch (\Stripe\Exception\CardException $e) {
            \Log::error("Stripe CardException: " . $e->getError()->message);
            return response()->json(['success' => false, 'message' => 'ACH validation failed: ' . $e->getError()->message], 422);
        } catch (\Exception $e) {
            \Log::error('Free plan assignment error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to assign free plan: ' . $e->getMessage()], 500);
        }
    }

    public function assignFreePlan_used_stipe(Request $request)
    {
        if (!session()->has('admin_id') && !session()->has('sales_id') && !auth()->guard('artists')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $validated = $request->validate([
            'artist_id' => 'required|exists:users,id',
            'subscription_plan' => 'required|string',
            'status' => 'required|in:Renew,Cancel',
            'full_name' => 'required|string|max:255',
            'acc_hold_type' => 'required|in:Personal,Business',
            'ach_bank_name' => 'nullable|string|max:255',
            'ach_type' => 'nullable|in:Checking,Savings',
            'ach_routing_number' => 'nullable|digits:9',
            'ach_account_number' => 'nullable|digits_between:8,18',
            'ref_info' => 'required|string|max:255',
            'fc_account_id' => 'nullable|string|max:255',
        ]);

        Subscription::where('user_id', $validated['artist_id'])->update(['is_plan_active' => 0, 'status' => 'Inactive']);

        SubscriptionFailureLog::where('user_id', $validated['artist_id'])
            ->whereIn('status', ['Pending', 'Stopped', 'Retried'])
            ->update(['status' => 'Resolved']);

        list($price, $name, $subscriptionId) = explode('|', $validated['subscription_plan']);
        $assignedBy = User::find(session('admin_id'));
        $artist = User::find($validated['artist_id']);

        $stripe = new StripeService($request);

        try {
            $stripeCustomerId = $artist->stripe_customer_id;
            if (!$stripeCustomerId) {
                $stripeCustomer = $stripe->createCustomer($artist->name, $artist->email);
                $stripeCustomerId = $stripeCustomer->id;
                $artist->stripe_customer_id = $stripeCustomerId;
                $artist->save();
            }

            $accountHolderType = $validated['acc_hold_type'] === 'Personal' ? 'individual' : 'company';

            // Instant verification via Financial Connections when available; otherwise legacy fallback.
            if (!empty($validated['fc_account_id'])) {
                $result = $stripe->attachUsBankFromFc(
                    $stripeCustomerId,
                    $validated['fc_account_id'],
                    $request
                );
            } else {
                $result = $stripe->createSetupIntentForFreePlan(
                    $stripeCustomerId,
                    $validated['ach_account_number'],
                    $validated['ach_routing_number'],
                    $validated['full_name'],
                    $accountHolderType,
                    $request
                );
            }

            $verified = !empty($validated['fc_account_id']);

            $achDetail = AchDetail::create([
                'user_id' => $validated['artist_id'],
                'bank_name' => $validated['ach_bank_name'] ?? null,
                'account_type' => $validated['ach_type'] ?? null,
                'routing_number' => $validated['ach_routing_number'] ?? null,
                'account_number' => $validated['ach_account_number'] ?? null,
                'account_holder_name' => $validated['full_name'],
                'account_holder_type' => $validated['acc_hold_type'],
                'is_primary' => true,
                'reference_info' => $validated['ref_info'],
                'financial_connections_account_id' => $validated['fc_account_id'] ?? null,
                'verification_method' => $verified ? 'financial_connections' : 'micro_deposit',
            ]);

            $today = Carbon::now('America/Los_Angeles');
            $subscriptionDate = $this->calculateSubscriptionDate($today);
            $expiresAt = $this->calculateExpirationDate($subscriptionDate, 0);

            $subscription = Subscription::create([
                'user_id' => $validated['artist_id'],
                'subscription_id' => $subscriptionId,
                'subscription_plan' => $price,
                'plan_name' => $name,
                'status' => $verified ? 'Active' : 'Pending Verification',
                'payment_option' => 'ach',
                'full_name' => $validated['full_name'],
                'acc_hold_type' => $validated['acc_hold_type'],
                'ach_bank_name' => $validated['ach_bank_name'],
                'ach_type' => $validated['ach_type'],
                'ach_routing_number' => $validated['ach_routing_number'],
                'ach_account_number' => $validated['ach_account_number'],
                'ref_info' => $validated['ref_info'],
                'subscription_date' => $subscriptionDate->format('Y-m-d'),
                'expires_at' => $expiresAt->format('Y-m-d'),
                'is_plan_active' => $verified ? 1 : 0,
                'stripe_customer_id' => $stripeCustomerId,
                'setup_intent_id' => $result['setup_intent']->id,
                'ach_payment_method_id' => $result['payment_method']->id,
                'ach_detail_id' => $achDetail->id,
                'verification_method' => $verified ? 'financial_connections' : 'micro_deposit',
                'verification_required' => false,
                'verification_url' => null,
                'amount_paid' => null
            ]);

            $formattedExpiresAt = $expiresAt->format('M d, Y');

            try {
                Mail::to($artist->email)->send(
                    new FreePlanAssignedMail($artist, $assignedBy, $subscription, $formattedExpiresAt)
                );
            } catch (\Exception $e) {
                \Log::error("Failed to send free plan assigned email: " . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => $verified
                    ? 'Free plan assigned! Bank account verified instantly. Plan expires on ' . $formattedExpiresAt . '.'
                    : 'Free plan assigned! Bank account verification is in progress. Plan expires on ' . $formattedExpiresAt . '.',
            ]);

        } catch (\Stripe\Exception\CardException $e) {
            \Log::error("Stripe CardException: " . $e->getError()->message);
            return response()->json(['success' => false, 'message' => 'ACH validation failed: ' . $e->getError()->message], 422);
        } catch (\Exception $e) {
            \Log::error('Free plan assignment error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to assign free plan: ' . $e->getMessage()], 500);
        }
    }

    public function getAssignedFreePlanArtists()
    {
        $assignedArtists = Subscription::where('plan_name', 'Limited')
            ->where('is_plan_active', 1)
            ->pluck('user_id')
            ->toArray();

        return response()->json(['assignedArtists' => $assignedArtists]);
    }

    public function getAvailablePlans(Request $request)
    {
        $user = auth()->guard('artists')->user();
        if (!$user) {
            return response()->json(['plans' => []]);
        }

        $plans = SubscriptionPlan::orderBy('price', 'asc')->get()->toArray();

        $currentSubscription = Subscription::where('user_id', $user->id)
            ->where('is_plan_active', 1)
            ->whereIn('status', ['Paid', 'Active', 'Processing Payment', 'Renew'])
            ->where('expires_at', '>=', Carbon::now('America/Los_Angeles')->toDateString())
            ->latest()
            ->first();

        $hasActivePaidPlan = $currentSubscription && $currentSubscription->subscription_plan > 0;

        $availablePlans = array_filter($plans, function($plan) use ($hasActivePaidPlan) {
            if ($plan['price'] == 0 && $hasActivePaidPlan) {
                return false;
            }
            return true;
        });

        return response()->json(['plans' => array_values($availablePlans)]);
    }

    /**
     * Award credit to referring artist when referred user subscribes
     */
    protected function handleReferralForSubscription($subscription)
    {

        // Find the referral record for this user
        $referral = Referral::where('referred_user_id', $subscription->user_id)
            ->where('status','Accept')
            ->first();

        if (!$referral) {
            return;
        }

        // Award credit to the referring artist (artist_id)
        $referral->update([
            'status' => 'Credit',
            'credit' => 25.00,  // Fixed credit amount
            'referred_user_id' => $subscription->user_id,
        ]);

        // Notify the referring artist
        $referringArtist = User::find($referral->artist_id);
        $referredArtist = User::find($subscription->user_id);

        if ($referringArtist && $referredArtist) {
            try {
                Mail::to($referringArtist->email)->send(
                    new ReferralCreditMail($referral, $referringArtist, $referredArtist, true)
                );

                // Create notification
                $notificationData = [
                    'receiver_id' => $referringArtist->id,
                    'sender_id' => null,
                    'title' => 'Referral Credit Earned!',
                    'message' => "You earned \$25 credit for referring {$referredArtist->name} who just subscribed.",
                    'eRead' => false,
                    'created_at' => now('America/Los_Angeles'),
                ];
                $this->notificationInterface->createNotification($notificationData);

            } catch (\Exception $e) {
                \Log::error("Failed to send referral notification: " . $e->getMessage());
            }
        }
    }
    protected function handleReferral($user, $subscription)
    {
        $referral = Referral::where('referred_user_id', $user->id)
            ->where('status', 'InProgress')
            ->first();

        if ($referral) {
            $referral->update(['status' => 'Credit', 'credit' => 25.00]);
            $this->sendReferralEmails($referral, $user);
        }
    }

    protected function sendSubscriptionEmails($user, $subscriptionData, $salesdata, $adminEmail)
    {
        $mailsubject = 'New Artist';
        if (!empty($salesdata->email)) {
            try { Mail::to($salesdata->email)->send(new SubscriptionMail($user, $subscriptionData, $salesdata, $mailsubject)); }
            catch (\Exception $e) { Log::error('Failed to send email to sales rep: ' . $e->getMessage()); }
        }
        try { Mail::to($adminEmail)->send(new SubscriptionMail($user, $subscriptionData, $salesdata, $mailsubject)); }
        catch (\Exception $e) { Log::error('Failed to send email to admin: ' . $e->getMessage()); }
    }

    protected function sendReferralEmails(Referral $referral, User $referredArtist)
    {
        $referringArtist = User::find($referral->artist_id);
        if ($referringArtist && $referredArtist) {
            try {
                Mail::to($referringArtist->email)->send(new ReferralCreditMail($referral, $referringArtist, $referredArtist, true));
                $notificationData = [
                    'receiver_id' => $referringArtist->id,
                    'sender_id' => null,
                    'title' => 'Referral Credit Notification',
                    'message' => UserHelper::buildReferralCreditNotificationForReferringArtist($referral, $referringArtist, $referredArtist),
                    'eRead' => false,
                    'created_at' => now('America/Los_Angeles'),
                ];
                $this->notificationInterface->createNotification($notificationData);
            } catch (\Exception $e) {
                Log::error('Failed to send referral email: ' . $e->getMessage());
            }
        }
    }
    /**
     * Get current subscription as JSON (for AJAX requests)
     */
    public function getCurrentSubscriptionJson(Request $request)
    {
        // if (!$request->wantsJson()) {
        //     return response()->json(['error' => 'Not found'], 404);
        // }

        if (!auth()->guard('artists')->check()) {
            return response()->json([
                'subscription' => null,
                'message' => 'Not logged in as artist'
            ]);
        }

        $user = auth()->guard('artists')->user();
        $subscription = Subscription::where('user_id', $user->id)
            ->where('is_plan_active', 1)
            ->whereIn('status', ['Paid', 'Active', 'Processing Payment', 'Renew'])
            ->where('expires_at', '>', Carbon::now('America/Los_Angeles'))
            ->latest()
            ->first();

        if ($subscription) {
            return response()->json([
                'subscription' => $subscription,
                'has_active_subscription' => true
            ]);
        }

        return response()->json([
            'subscription' => null,
            'has_active_subscription' => false,
            'message' => 'No active subscription found'
        ]);
    }
    /**
     * Get subscription status for polling
     */
    public function getSubscriptionStatus($id, Request $request)
    {
        $user = auth()->guard('artists')->user();
        if (!$user) {
            return response()->json(['subscription' => null]);
        }

        $subscription = Subscription::where('user_id', $user->id)
            ->where('id', $id)
            ->first();

        if (!$subscription) {
            return response()->json(['subscription' => null]);
        }

        return response()->json([
            'subscription' => $subscription
        ]);
    }



   public function continueWithLimitedAccess(Request $request)
    {
        $user = auth()->guard('artists')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $limitedPlanService = app(\App\Services\LimitedPlanService::class);

        // Switching to Limited is allowed from an expired trial/free plan, an expired
        // paid plan, or no plan at all; only an active paid plan blocks it.
        if ($limitedPlanService->activePaidSubscription($user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active paid plan. Limited Access will be available after it ends.'
            ]);
        }

        $limitedSubscription = $limitedPlanService->activate($user->id);

        if (!$limitedSubscription) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to activate Limited Access. Please try again.'
            ]);
        }

        session()->forget('trial_expired');

        return response()->json([
            'success' => true,
            'message' => 'Limited access activated.',
            'subscription_id' => $limitedSubscription->id
        ]);
    }

    protected function sendPaymentSuccessEmail($subscription, $paymentIntent)
    {
        $user = User::find($subscription->user_id);
        if (!$user || !$user->email) {
            \Log::warning("Cannot send success email: user/email missing for subscription #{$subscription->id}");
            return;
        }

        try {
            Mail::to($user->email)->send(
                new \App\Mail\PaymentSuccessMail($user, $subscription)
            );
            \Log::info("Payment success email sent to {$user->email} for subscription #{$subscription->id}");
        } catch (\Exception $e) {
            \Log::error("Failed to send payment success email: " . $e->getMessage());
        }
    }

    protected function sendPaymentResolvedEmail($subscription, $failureLog)
    {
        $user = User::find($subscription->user_id);
        if (!$user || !$user->email) {
            \Log::warning("Cannot send resolved email: user/email missing for subscription #{$subscription->id}");
            return;
        }

        try {
            Mail::to($user->email)->send(
                new \App\Mail\PaymentResolvedMail($user, $subscription, $failureLog)
            );
            \Log::info("Payment resolved email sent to {$user->email} for subscription #{$subscription->id}");
        } catch (\Exception $e) {
            \Log::error("Failed to send payment resolved email: " . $e->getMessage());
        }
    }

    protected function deactivateOtherActiveSubscriptions($userId, $exceptSubscriptionId)
    {
        $oldSubs = Subscription::where('user_id', $userId)
            ->where('id', '!=', $exceptSubscriptionId)
            ->where('is_plan_active', 1)
            ->get();

        if ($oldSubs->isEmpty()) return;

        $stripeService = null;
        try { $stripeService = new StripeService(request()); }
        catch (\Exception $e) { \Log::warning('StripeService init failed: ' . $e->getMessage()); }

        foreach ($oldSubs as $oldSub) {
            if ($stripeService && $oldSub->ach_payment_method_id && $oldSub->stripe_customer_id) {
                try {
                    $stripeService->detachPaymentMethod($oldSub->ach_payment_method_id, $oldSub->stripe_customer_id);
                } catch (\Exception $e) {
                    \Log::warning("Could not detach old PM for subscription #{$oldSub->id}: " . $e->getMessage());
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