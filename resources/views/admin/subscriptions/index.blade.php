{{-- resources/views/admin/subscriptions/index.blade.php --}}
@extends('admin.layout.main')
 @php
$role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Subscription Plans')

@section('content')
<style>
    .sp-status-action-required {
        background-color: #ffc107;
        color: #000;
    }
    .btn-warning.text-dark {
        background-color: #ffc107;
        border-color: #ffc107;
        color: #000 !important;
    }
    .btn-warning.text-dark:hover {
        background-color: #e0a800;
        border-color: #d39e00;
        color: #000 !important;
    }

    /* Processing Overlay Styles - High z-index to ensure visibility */
    .sp-processing-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        z-index: 10000 !important;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sp-processing-content {
        text-align: center;
        background: #000;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
        color: #fff;
    }

    .sp-processing-content .spinner-border {
        width: 3rem;
        height: 3rem;
        border-width: 0.3em;
    }

    /* Ensure overlay is above all modals */
    .modal { z-index: 1050; }
    .modal-backdrop { z-index: 1040; }

    /* ===== Feature Comparison Table (Tier T / Tier L work) ===== */
    .sp-compare-wrap {
        overflow-x: auto;
    }
    .sp-compare-table {
        width: 100%;
        min-width: 760px;
        border-collapse: separate;
        border-spacing: 0;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
    }
    .sp-compare-table th, .sp-compare-table td {
        border: 1px solid #e9ecef;
        padding: 10px 14px;
        vertical-align: middle;
    }
    .sp-compare-head-feature {
        background: #f1f3f5;
        text-align: left;
        min-width: 260px;
        font-weight: 700;
        color: #212529;
    }
    .sp-compare-head-plan {
        text-align: center !important;
        min-width: 110px;
    }
    .sp-compare-head-plan .plan-name {
        display: block;
        font-weight: 800;
        letter-spacing: .03em;
        font-size: .95rem;
    }
    .sp-compare-head-plan .plan-cycle {
        display: block;
        font-size: .72rem;
        opacity: .85;
        font-weight: 500;
    }
    .sp-compare-head-plan .plan-price {
        display: block;
        font-weight: 800;
        font-size: 1rem;
        margin-top: 2px;
    }
    .sp-compare-plan-limited  { background: #fff3b0; color: #5c4b00; }
    .sp-compare-plan-starter  { background: #2f9e44; color: #fff; }
    .sp-compare-plan-premium  { background: #1c5fc9; color: #fff; }
    .sp-compare-plan-elite    { background: #e03131; color: #fff; }

    .sp-compare-category td {
        background: #a9c9ec;
        color: #10263f;
        font-weight: 700;
        text-align: center !important;
        text-transform: uppercase;
        letter-spacing: .03em;
        font-size: .82rem;
        padding: 8px 14px;
    }
    .sp-compare-feature-name {
        text-align: left;
        color: #343a40;
    }
    .sp-compare-feature-name small {
        display: block;
        color: #868e96;
        font-weight: 500;
        font-size: .72rem;
    }
    .sp-compare-row:nth-child(even) td.sp-compare-feature-name {
        background: #f8f9fa;
    }
    .sp-compare-check, .sp-compare-cross {
        text-align: center;
        font-size: 1.05rem;
    }
    .sp-compare-check i { color: #2f9e44; }
    .sp-compare-cross i { color: #ced4da; }
    .sp-compare-footnote {
        font-size: .8rem;
        color: #868e96;
        font-style: italic;
    }
      /* Professional Light UI */
    .tm-trial-modal .modal-content {
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.15);
        background-color: #ffffff;
    }

    .tm-trial-modal {
        background-color: rgba(15, 23, 42, 0.6) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
    }

    .tm-trial-layout {
        display: flex;
        flex-direction: column;
    }

    /* Desktop View Grid */
    @media (min-width: 768px) {
        .tm-trial-layout {
            display: grid;
            grid-template-columns: 1fr 1.15fr;
        }
    }

    /* Left Banner / Highlight Section */
    .tm-trial-sidebar {
        background: linear-gradient(180deg, #f8fafc 0%, #edf2f7 100%);
        padding: 40px 32px;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .tm-trial-sidebar .tm-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background-color: #fef3c7;
        color: #d97706;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        padding: 6px 14px;
        border-radius: 50px;
        margin-bottom: 20px;
        width: fit-content;
        border: 1px solid #fde68a;
    }

    .tm-trial-sidebar h3 {
        color: #0f172a;
        font-weight: 800;
        font-size: 1.6rem;
        line-height: 1.25;
        margin-bottom: 12px;
        letter-spacing: -0.02em;
    }

    .tm-trial-sidebar p {
        color: #475569;
        font-size: 0.92rem;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .tm-popular-tag {
        display: inline-block;
        background-color: #e0e7ff;
        color: #4338ca;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        margin-top: 4px;
    }

    /* Right Content Area */
    .tm-trial-main {
        padding: 40px 36px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background-color: #ffffff;
    }

    /* Limited Access Info Box */
    .tm-info-card {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        margin-bottom: 24px;
    }

    .tm-info-card .tm-card-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        color: #1e293b;
        font-size: 0.95rem;
        margin-bottom: 8px;
    }

    .tm-info-card .tm-card-title i {
        color: #2563eb;
    }

    .tm-info-card p {
        color: #475569;
        font-size: 0.88rem;
        line-height: 1.55;
        margin-bottom: 0;
    }

    .tm-info-card .tm-card-warning {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px dashed #cbd5e1;
        font-size: 0.82rem;
        color: #64748b;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.45;
    }

    .tm-info-card .tm-card-warning i {
        color: #dc2626;
        margin-top: 2px;
    }

    /* Action Buttons */
    .tm-btn-primary {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
        background: #2563eb;
        color: #ffffff !important;
        font-weight: 600;
        font-size: 0.98rem;
        padding: 14px 24px;
        border-radius: 12px;
        text-decoration: none !important;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
        transition: all 0.2s ease-in-out;
    }

    .tm-btn-primary:hover {
        background: #1d4ed8;
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.35);
        transform: translateY(-1px);
    }

    .tm-subnote {
        text-align: center;
        color: #64748b;
        font-size: 0.82rem;
        margin-top: 14px;
        margin-bottom: 0;
    }
    /* .sp-processing-overlay {
        display: none !important;
    } */
    /* ===== End Feature Comparison Table ===== */
</style>

{{-- SweetAlert2 CDN --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

{{-- Trial Expired Popup --}}
@if(session('trial_expired') || (isset($userSubscription) && $userSubscription->tier_state === 'tier_t'))
<div class="modal fade tm-trial-modal" id="trialExpiredModal" tabindex="-1" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 1020px;">
        <div class="modal-content">

            <div class="tm-trial-layout">
                <!-- Left Sidebar: Headline & Offer -->
                <div class="tm-trial-sidebar">
                    <div>
                        <div class="tm-badge">
                            <i class="fas fa-hourglass-end"></i> Action Required
                        </div>
                        <h3>The TattooMe Free Trial Has Expired</h3>
                        <p>Your 2-month full-access trial has ended.</p>
                        <p>To continue using <strong>ALL</strong> of TattooMe's business and profile features, choose one of our Paid Subscription Plans.</p>

                        <div class="tm-popular-tag">
                            <i class="fas fa-star me-1"></i> Premium Plan is the most popular choice
                        </div>
                    </div>
                </div>

                <!-- Right Content: Limited Access Notice & Redirect CTA -->
                <div class="tm-trial-main">

                    <div class="tm-info-card">
                        <div class="tm-card-title">
                            <i class="fas fa-info-circle"></i> Not ready to subscribe yet?
                        </div>
                        <p>
                            You can continue with limited access to TattooMe. Your profile will remain searchable, and you'll still be able to receive and manage quote requests, walk-ins, appointments, and basic profile updates.
                        </p>
                        <div class="tm-card-warning">
                            <i class="fas fa-lock"></i>
                            <span>Some business tools, profile enhancements, direct contact information, and promotional features will no longer be available with limited access.</span>
                        </div>
                    </div>

                    <!-- Subscription Page Redirect Button -->
                    <a href="{{ route('admin.subscriptions', ['modal_dismissed' => 1]) }}" class="tm-btn-primary">
                        <span>Click Here to See the Full List of Features</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>

                    <p class="tm-subnote">
                        <i class="fas fa-check-circle me-1" style="color: #10b981;"></i> You can upgrade your account at any time.
                    </p>

                </div>
            </div>

        </div>
    </div>
</div>
@endif
<div class="container-fluid px-4 py-4 sp-page-container">

    {{-- Processing Overlay --}}



    {{-- Page Header --}}
    <div class="row">
        <div class="col-12">
            <div class="mb-3">
                <h4 class="fw-bold mb-1 sp-page-title">Subscription & Payment</h4>
                <p class="text-muted mb-0 sp-page-subtitle">Choose a plan and manage your ACH payment methods in one place.</p>
            </div>

            {{-- Flash Messages as styled divs --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert" id="flash-success-msg">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert" id="flash-error-msg">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                </div>
            @endif

            {{-- Inline notification div (used by JS) --}}
            <div id="page-notification" style="display:none;" class="alert alert-dismissible fade show border-0 shadow-sm" role="alert">
                <span id="page-notification-icon"></span>
                <span id="page-notification-msg"></span>
            </div>
        </div>
    </div>

    {{-- ACH Payment Retry Alert        --}}
    @if(isset($failureLog) && $failureLog)
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="fas fa-exclamation-triangle me-2 mr-2"></i>Payment Failed</strong>
                            <br>
                            <span class="text-muted">
                                Your payment for <strong>{{ $failureLog->plan_name }}</strong> plan has failed.
                                Reason: <strong>{{ $failureLog->failure_reason }}</strong>
                                &nbsp;|&nbsp;
                                @if($failureLog->attempt_number == 1)
                                    Initial charge failed. 2 retry attempts remaining.
                                @else
                                    Retry attempt {{ $failureLog->attempt_number - 1 }} of 2 failed.
                                @endif
                            </span>
                        </div>
                        <a href="{{ $failureLog->retry_payment_link }}" class="btn btn-warning btn-sm flex-shrink-0 ms-3">
                            <i class="fas fa-credit-card me-1"></i> Retry Payment
                        </a>
                    </div>
                </div>
            </div>
        </div>

    @elseif(isset($maxAttemptsLog) && $maxAttemptsLog)
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="fas fa-exclamation-triangle me-2 mr-2"></i>Maximum Retry Attempts Reached</strong>
                            <br>
                           <span class="text-muted">
                                <i class="fa fa-exclamation-circle text-danger"></i>
                                You have reached the maximum number of retry attempts (2).
                                Your services have been stopped.
                                <br>
                                Please contact support to reactivate your subscription.

                                <br>

                                <strong>You can take a new subscription or update your ACH details.</strong>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
       @elseif(isset($retriedLog) && $retriedLog)
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <div>
                        <strong><i class="fas fa-clock me-2 mr-2"></i>Payment Retry In Progress</strong>
                        <br>
                        <span class="text-muted">
                            Your payment retry is being processed by your bank. This can take 6-7 business days
                            for ACH payments. Please check back later.
                        </span>
                    </div>
                </div>
            </div>
        </div>
        @elseif(isset($processingSubscription) && $processingSubscription)
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-info mr-2">
                        <strong><i class="fas fa-clock me-2 mr-2"></i>Payment Under Processing</strong>
                        <br>
                        <span class="text-muted">
                         Your <strong>{{ $processingSubscription->plan_name }}</strong> plan payment is being processed by your bank.
                            ACH payments may take 5–6 business days. <strong>Your plan benefits remain active while the payment is processing.</strong>
                        </span>
                </div>
            </div>
        </div>
        @elseif(isset($successLog) && $successLog)
        @php
            $sub = \App\Models\Subscription::where('id', $successLog->subscription_id)->first();
            $hideActive = $sub && $sub->plan_name === 'Limited' && in_array($sub->tier_state, ['tier_l', 'tier_t']);
        @endphp

        @if(!$hideActive)
            <div class="row mb-3">
                <div class="col-12">
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <span class="text-muted">Your subscription is active.</span>
                    </div>
                </div>
            </div>
        @endif
    @endif
    {{-- ============================================= --}}
    {{-- SUBSCRIPTION PLANS --}}
    @php
        $primaryAch = null;
        if (Auth::guard('artists')->check()) {
            $primaryAch = \App\Models\AchDetail::primary(auth()->guard('artists')->id())->first();
        }
        $isAdminOrSalesSession = session()->has('admin_id') || session()->has('sales_id');
        $hasNoSubscriptions = isset($subscriptions) && $subscriptions->count() === 0;
    @endphp

    <div class="mb-5">
        <div class="row g-3">
            <div class="col-12">
                <p class="fw-semibold text-muted mb-3 sp-section-label">Subscription Plans</p>
            </div>
        </div>
        <div class="row g-3">
            @php
                $planIcons = [
                    0 => 'fas fa-gift',
                    1 => 'fas fa-star',
                    2 => 'far fa-star',
                    3 => 'fas fa-crown',
                ];
            @endphp

            @foreach ($plans as $subscription)
            @php
                $iconClass  = $planIcons[$loop->index % 4];
                $iconIdx    = $loop->index % 4;
                $isFree     = $subscription['price'] == 0;

                $isEnrolled = isset($userSubscription)
                    && $userSubscription->subscription_id == $subscription['id']
                    && $userSubscription->tier_state !== 'tier_l';

                $isOnLimited = isset($userSubscription)
                    && $subscription['name'] === 'Limited'
                    && $userSubscription->plan_name === 'Limited'
                    && $userSubscription->tier_state === 'tier_l';

                $showPlan = true;
                if ($isFree) {
                    $hasExpiredFreePlan = false;
                    $hasAnyPaidPlan = false;
                    if (isset($subscriptions)) {
                        foreach ($subscriptions as $sub) {
                            if ($sub->subscription_plan == 0 && Carbon\Carbon::parse($sub->expires_at)->isPast()) {
                                $hasExpiredFreePlan = true;
                            }
                            if ($sub->subscription_plan > 0) {
                                $hasAnyPaidPlan = true;
                            }
                        }
                    }
                    $showPlan = ($isAdminOrSalesSession && $hasNoSubscriptions) || $hasExpiredFreePlan || !($hasExpiredFreePlan || $hasAnyPaidPlan);
                }
            @endphp

            @if($showPlan)
            <div class="col-xl-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm sp-plan-card {{ $isEnrolled ? 'enrolled' : '' }}">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3 sp-plan-icon sp-plan-icon--{{ $iconIdx }}">
                            <i class="{{ $iconClass }} text-white"></i>
                        </div>

                        <h6 class="fw-bold mb-1 sp-plan-name">{{ $subscription['name'] }}</h6>
                        <div class="mb-1">
                            <span class="fw-bold sp-plan-price">${{ $subscription['price'] }}</span>
                            <span class="text-muted sp-plan-price-unit">/mo</span>
                        </div>
                        <p class="text-muted mb-2 flex-grow-1 sp-plan-desc">
                            {{ $isFree ? $subscription['description'] : '2-month free trial for new artists' }}
                        </p>

                        @if(Auth::guard('admins')->check() || Auth::guard('sales')->check())
                            <div class="d-flex gap-2">
                                <a href="{{ route('adminsubscriptions.edit', $subscription['id']) }}" class="btn btn-warning btn-sm flex-fill sp-btn-sm-rounded">
                                    <i class="fas fa-pen me-1"></i> Edit
                                </a>
                                <form action="{{ route('adminsubscriptions.destroy', $subscription['id']) }}" method="POST" class="flex-fill">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm w-100 sp-btn-sm-rounded delete-plan-btn ml-2">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </button>
                                </form>
                            </div>
                    @elseif($isOnLimited)
                        <button class="btn btn-info btn w-100 fw-semibold" disabled>
                            <i class="fas fa-check me-1"></i> Limited Access Active
                        </button>
                    @elseif($isFree)
                        @php
                        $freePlanRecord = isset($subscriptions)
                            ? $subscriptions->where('subscription_id', 4)->sortByDesc('id')->first()
                            : null;

                        $isFreePlanExpired = $freePlanRecord
                            && $freePlanRecord->tier_state !== 'tier_l'
                            && $freePlanRecord->tier_state !== 'tier_t'
                            && $freePlanRecord->expires_at
                            && \Carbon\Carbon::parse($freePlanRecord->expires_at)->isPast();

                        $isTrialExpired = $freePlanRecord
                            && $freePlanRecord->tier_state === 'tier_t'
                            && $freePlanRecord->expires_at
                            && \Carbon\Carbon::parse($freePlanRecord->expires_at)->isPast();

                        $isOnLimitedAccess = $freePlanRecord
                            && $freePlanRecord->tier_state === 'tier_l'
                            && $freePlanRecord->is_plan_active == 1
                            && !in_array($freePlanRecord->status, ['Cancelled', 'Expired']);

                        $isFreePlanActive = $freePlanRecord
                            && $freePlanRecord->expires_at
                            && \Carbon\Carbon::parse($freePlanRecord->expires_at)->isFuture();

                        $hasActivePaidPlan = isset($userSubscription)
                            && $userSubscription->subscription_plan > 0
                            && $userSubscription->is_plan_active == 1
                            && $userSubscription->expires_at
                            && \Carbon\Carbon::parse($userSubscription->expires_at)->isFuture();
                        @endphp

                        @if($isOnLimitedAccess)
                            <button class="btn btn-info btn w-100 fw-semibold" disabled>
                                <i class="fas fa-check me-1"></i> Limited Access Active
                            </button>
                        @elseif($hasActivePaidPlan)
                            <a href="javascript:;" class="btn btn-dark w-100 fw-semibold sp-btn-subscribe text-muted">
                                Expired
                            </a>
                        @elseif($isFreePlanExpired || $isTrialExpired)
                            <button type="button" class="btn btn-warning w-100 fw-semibold sp-btn-subscribe"
                                    onclick="continueLimitedAccess(this)">
                                Continue with Limited Access
                            </button>
                        @elseif($isFreePlanActive)
                            <button class="btn w-100 fw-semibold sp-btn-enrolled" disabled>
                                <i class="fas fa-check me-1"></i> Enrolled
                            </button>
                        @else
                            <a href="javascript:;" class="btn btn-dark w-100 fw-semibold sp-btn-subscribe text-muted">
                                Expired
                            </a>
                        @endif
                    @elseif($isEnrolled)
                        <button class="btn w-100 fw-semibold sp-btn-enrolled" disabled>
                            <i class="fas fa-check me-1"></i> Enrolled
                        </button>
                    @else
                        @if($primaryAch)
                            <button type="button" class="btn btn-dark w-100 fw-semibold sp-btn-subscribe subscribe-now-btn"
                                    data-plan-id="{{ $subscription['id'] }}"
                                    data-plan-price="{{ $subscription['price'] }}"
                                    data-plan-name="{{ $subscription['name'] }}">
                                Subscribe Now
                            </button>
                        @else
                            <a href="{{ route('artist.ach.details') }}" class="btn btn-dark w-100 fw-semibold sp-btn-subscribe">
                                Subscribe Now
                            </a>
                        @endif
                    @endif
                    </div>
                </div>
            </div>
            @endif
            @endforeach
        </div>

    @if(Auth::guard('artists')->check())
    <div class="mb-5 mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="fw-semibold text-muted mb-0 sp-section-label">ACH Payment Methods</p>
                        <p class="text-muted mb-0 sp-section-sublabel">Saved bank accounts used for subscription payments.</p>
                    </div>
                    <a href="{{ route('artist.ach.details') }}" class="btn btn-primary gap-4 sp-btn-add-ach">
                        <i class="fas fa-plus me-1"></i> {{ $achDetails->count() > 0 ? 'Update ACH Details' : 'Add ACH Details' }}
                    </a>
                </div>
            </div>
        </div>

        @if($achDetails->count() > 0)
        <div class="row">
            @foreach($achDetails as $ach)
            <div class="col-lg-5 col-md-7">
                <div class="text-white p-4 sp-ach-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-landmark sp-ach-icon mr-1"></i>
                            <span class="sp-ach-type">ACH · {{ $ach->account_type ?? 'Checking' }}</span>
                        </div>
                    <span class="sp-ach-primary-badge"> {{ $ach->is_primary ? 'Primary' : 'Secondary' }}</span>
                    </div>
                    <p class="fw-bold mb-4 sp-ach-account-num">•••• {{ substr($ach->account_number, -4) }}</p>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="sp-ach-field-label">Account Holder</div>
                            <div class="sp-ach-field-value">{{ $ach->account_holder_name }}</div>
                        </div>
                        <div class="col-6">
                            <div class="sp-ach-field-label">Bank</div>
                            <div class="sp-ach-field-value">{{ $ach->bank_name ?? 'N/A' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="sp-ach-field-label">Routing</div>
                            <div class="sp-ach-field-value">•••• {{ substr($ach->routing_number, -4) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="sp-ach-field-label">Holder Type</div>
                            <div class="sp-ach-field-value">{{ $ach->account_holder_type ?? 'N/A' }}</div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-muted sp-no-ach">No ACH payment methods saved yet. <a href="{{ route('artist.ach.details') }}" class="text-primary">Add one now.</a></p>
        @endif
    </div>
    @endif

    @if(isset($subscriptions) && $subscriptions->count() > 0)
    <div class="mb-4">
        <div class="row">
            <div class="col-12">
                <p class="fw-semibold text-muted mb-3 sp-section-label">Subscription History</p>
                <div class="card border-0 shadow-sm sp-history-card">
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead class="sp-history-thead">
                                <tr>
                                  @foreach(['Price / Paid Amount','Payment Status','Plan Status','Bank Account','Subscription Period'] as $col)
                                    <th class="py-3 px-4 fw-semibold text-white sp-history-th">{{ $col }}</th>
                                  @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($subscriptions as $sub)
                                @php
                                    $statusClass = [
                                        'Active' => 'sp-status-active',
                                        'Paid' => 'sp-status-paid',
                                        'Pending Verification' => 'sp-status-pending',
                                        'Processing Payment' => 'sp-status-pending',
                                        'Renew' => 'sp-status-renew',
                                        'Cancel' => 'sp-status-cancel',
                                        'Action Required' => 'sp-status-action-required',
                                        'Failed' => 'sp-status-cancel',
                                         'Limited' => 'sp-status-pending',
                                    ][$sub->status] ?? 'sp-status-default';
                                    $planDef = collect($plans)->firstWhere('id', (string)$sub->subscription_id);
                                    $displayPrice = $planDef ? $planDef['price'] : $sub->subscription_plan;
                                @endphp
                               <tr class="sp-history-tr">
                                {{-- Price + Actual Paid Amount stacked, different colors --}}
                                <td class="px-4 py-3">
                                    <div class="text-primary fw-semibold">${{ $displayPrice }}</div>
                                    <div class="text-danger fw-bold">${{ $sub->amount_paid ?? '0.00' }}</div>
                                </td>

                                <td class="px-4 py-3">
                                    <span class="sp-status-badge {{ $statusClass }}">
                                        @php
                                            if ($sub->subscription_plan > 0) {
                                                echo $sub->status;
                                            }
                                          elseif ($sub->plan_name === 'Limited' && $sub->tier_state === 'tier_l' && $sub->is_plan_active == 1) {
                                                echo 'Limited Access Plan';
                                            }
                                            elseif ($sub->plan_name === 'Limited' && $sub->tier_state === 'tier_l' && $sub->is_plan_active == 0) {
                                                echo 'Limited Access Plan (Expired)';
                                            }
                                            elseif (in_array($sub->plan_name, ['Tier T', 'Tier 0 Artists']) || $sub->tier_state === 'tier_t') {
                                                echo 'Trial';
                                            }
                                            else {
                                                echo 'Free Plan';
                                            }
                                        @endphp
                                    </span>
                                     @if($sub->status === 'Failed' && $sub->failure_reason)
                                        <br>
                                        <small class="text-danger">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            {{ $sub->failure_reason ?? 'N/A'}}
                                        </small>
                                    @endif
                                </td>
                                <td class="px-4 py-3 sp-history-td-bold">{{ $sub->is_plan_active == 1 ? 'Active' : 'Inactive'}}</td>

                                <td class="px-4 py-3">
                                    @if($sub->ach_bank_name)
                                        <div class="small">
                                            <i class="fas fa-landmark me-1 text-muted"></i>
                                            <strong>{{ $sub->ach_bank_name }}</strong>
                                        </div>
                                        @if($sub->ach_account_number)
                                            <div class="text-muted small">•••• {{ substr($sub->ach_account_number, -4) }}</div>
                                        @endif
                                    @else
                                        <span class="text-muted">Not Applicable</span>
                                    @endif
                                </td>

                                {{-- Subscription Date - Expires At, ek hi line --}}
                                <td class="px-4 py-3 sp-history-td">
                                    {{ $sub->subscription_date ? \Carbon\Carbon::parse($sub->subscription_date)->format('M d, Y') : 'N/A' }}
                                    -
                                    {{ $sub->expires_at ? \Carbon\Carbon::parse($sub->expires_at)->format('M d, Y') : 'N/A' }}
                                </td>
                            </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
   <hr class="mt-30" style="margin-bottom: 40px;">
    {{-- ============================================================ --}}
    {{-- START FULL FEATURE COMPARISON TABLE --}}
    {{-- ============================================================ --}}
    <div class="mb-5 mt-4" id="feature-comparison">
        <div class="row">
            <div class="col-12">
                <p class="fw-semibold text-muted mb-1 sp-section-label">Full Feature Comparison</p>
                <p class="text-muted mb-3 sp-section-sublabel">TattooMe Subscription Levels for Professional Tattoo Artists</p>

                <div class="card border-0 shadow-sm">
                    <div class="card-body sp-compare-wrap">
                        <table class="sp-compare-table">
                            <thead>
                                <tr>
                                    <th class="sp-compare-head-feature">FEATURES PROVIDED</th>
                                    @foreach ($plans as $plan)
                                        <th class="sp-compare-head-plan sp-compare-plan-{{ strtolower($plan->name) }}">
                                            <span class="plan-name">{{ $plan->name }}</span>
                                            <span class="plan-cycle">Monthly</span>
                                            <span class="plan-price">${{ number_format($plan->price, 2) }}</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($compareData as $category => $rows)
                                    <tr class="sp-compare-category">
                                        <td colspan="{{ 1 + $plans->count() }}">{{ $category }}</td>
                                    </tr>
                                    @foreach($rows as $row)
                                        <tr class="sp-compare-row">
                                            <td class="sp-compare-feature-name">
                                                {{ $row['label'] }}
                                                @if($row['note'])
                                                    <small>{{ $row['note'] }}</small>
                                                @endif
                                            </td>
                                            @foreach ($plans as $plan)
                                                <td class="{{ $row['values'][$plan->id] ? 'sp-compare-check' : 'sp-compare-cross' }}">
                                                    <i class="fas {{ $row['values'][$plan->id] ? 'fa-check-square' : 'fa-square' }}"></i>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>

                        <p class="sp-compare-footnote mt-3 mb-0">
                            * Elite Plan can ONLY start after your 3rd month.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- ============================================================ --}}
    {{-- END FULL FEATURE COMPARISON TABLE --}}
    {{-- ============================================================ --}}
</div>

@if(session()->has('admin_id') || session()->has('sales_id'))
<div class="modal fade" id="freePlanModal" tabindex="-1" aria-labelledby="freePlanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg sp-modal-content">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h5 class="modal-title fw-bold sp-modal-title" id="freePlanModalLabel">Assign Free Plan(Limited)</h5>
                <button type="button" class="btn-close" id="freePlanModalCloseX" aria-label="Close"><i class="fas fa-times me-1"></i></button>
            </div>
            <form id="freePlanForm" method="POST">
                @csrf
                <div class="modal-body px-4 pt-3 pb-2">
                    <input type="hidden" id="modal-artist-id" name="artist_id" value="{{ auth()->guard('artists')->id() }}">
                    <input type="hidden" id="modal-plan-id" name="subscription_plan" value="">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold sp-form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control sp-form-control" required value="{{ auth()->guard('artists')->user()->name }}">
                        </div>
                        <div class="col-12">
                            <input type="hidden" name="fc_account_id" id="fc_modal_account_id">
                            <label class="form-label fw-semibold sp-form-label">Bank Account <span class="text-danger">*</span></label>
                            <button type="button" id="freePlanLinkBankBtn" class="btn btn-outline-primary w-100 py-2">
                                <i class="fas fa-university me-2"></i> Link Artist's Bank Account (Instant)
                            </button>
                            <small class="form-text text-muted">Securely connect and verify the bank with Stripe Financial Connections — instant verification, no numbers to type.</small>
                            <div id="freePlanLinkedBankInfo" class="alert alert-success mt-2 d-none">
                                <i class="fas fa-check-circle me-1"></i> Bank linked &amp; verified instantly: <strong id="freePlanLinkedBankName"></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold sp-form-label">Reference Information <span class="text-danger">*</span></label>
                            <input type="text" name="ref_info" class="form-control sp-form-control" value="TattooMe Subscription" readonly required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold sp-form-label">Account Holder Type <span class="text-danger">*</span></label>
                            <select name="acc_hold_type" class="form-select sp-form-control" required>
                                <option value="Personal" selected>Personal</option>
                                <option value="Business">Business</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold sp-form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select sp-form-control" required>
                                <option value="Renew" selected>Renew</option>
                                <option value="Cancel">Cancel</option>
                            </select>
                        </div>
                    </div>
                    <div id="form-message-container" class="mt-3"></div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-2">
                    <button type="button" class="btn btn-custom" id="freePlanModalCancel">Cancel</button>
                    <button type="submit" class="btn btn-dark px-4 sp-btn-subscribe" id="freePlanSubmitBtn">Assign Free Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="modal fade" id="artistSubscribeModal" tabindex="-1" aria-labelledby="artistSubscribeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h5 class="modal-title fw-bold" id="artistSubscribeModalLabel">Confirm Subscription</h5>
                <button type="button" class="btn-close" id="artistSubscribeModalCloseX" aria-label="Close"><i class="fas fa-times me-1"></i></button>
            </div>
            <div class="modal-body px-4">
                <div id="artist-subscription-confirmation-content">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                        <p class="mt-2">Loading subscription details...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-outline-secondary" id="artistSubscribeModalCancel"><i class="fas fa-times me-1"></i> Cancel</button>
                <button type="button" class="btn btn-primary" id="artist-confirm-subscribe-btn" disabled><i class="fas fa-check me-1"></i> Confirm & Subscribe</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="changePlanModal" tabindex="-1" aria-labelledby="changePlanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h5 class="modal-title fw-bold" id="changePlanModalLabel">Subscription Plan</h5>
                <button type="button" class="btn-close" id="changePlanModalCloseX" aria-label="Close"><i class="fas fa-times me-1"></i></button>
            </div>
            <div class="modal-body px-4">
                <div id="change-plan-content">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                        <p class="mt-2">Loading plan details...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-outline-secondary" id="changePlanModalCancel"><i class="fas fa-times me-1"></i> Cancel</button>
                <button type="button" class="btn btn-primary" id="confirm-change-plan-btn" disabled><i class="fas fa-check me-1"></i> Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bankVerificationModal" tabindex="-1" aria-labelledby="bankVerificationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 px-4 pt-4 pb-0 bg-warning">
                <h5 class="modal-title fw-bold text-dark" id="bankVerificationModalLabel"><i class="fas fa-exclamation-triangle mb-4"></i> Bank Account Verification Required</h5>
            </div>
            <div class="modal-body px-4">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-circle me-2"></i> Your bank account verification is required to activate your subscription.
                </div>
                <p class="mb-3">Click below to securely verify your bank account with Stripe.</p>
                <div class="d-grid">
                    <a href="#" id="verificationUrlLink" class="btn btn-primary"><i class="fas fa-external-link-alt me-1"></i> Verify Bank Account</a>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">

                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal" aria-label="Close">
                      <i class="fas fa-times me-1"></i> Close
                </button>

            </div>
        </div>
    </div>
</div>

<script src="https://js.stripe.com/v3/"></script>
<script>
// Global error handler
window.addEventListener('error', function(e) {
    console.error('Global error:', e.error || e.message);
});

window.addEventListener('unhandledrejection', function(e) {
    console.error('Unhandled rejection:', e.reason);
});

document.addEventListener('DOMContentLoaded', function () {

    // Global state
    var activePollingInterval = null;
    var currentSubscriptionId = null;

    // Initialize processing overlay visibility
    console.log('DOM loaded, initializing subscription polling...');


        // Track if we just returned from verification
    var justVerified = false;

    // Handle Verify Bank Account buttons in the subscription history table
    document.querySelectorAll('.verify-subscription-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var verificationUrl = this.getAttribute('data-verification-url');
            var subscriptionId = this.getAttribute('data-subscription-id');

            // // Store the subscription ID for polling
            // sessionStorage.setItem('lastVerifiedSubscriptionId', subscriptionId);

            // Show the verification modal
            showBankVerificationModal(verificationUrl);
        });
    });
    // Page notification helper
    function showPageNotification(message, type) {
        var el = document.getElementById('page-notification');
        var icon = document.getElementById('page-notification-icon');
        var msg = document.getElementById('page-notification-msg');
        if (!el) return;
        el.className = 'alert alert-dismissible fade show border-0 shadow-sm alert-' + (type === 'success' ? 'success' : 'danger');
        icon.className = type === 'success' ? 'fas fa-check-circle me-2' : 'fas fa-exclamation-circle me-2';
        msg.textContent = message;
        el.style.display = 'block';
        clearTimeout(window._pageNotifTimer);
        window._pageNotifTimer = setTimeout(function() { el.style.display = 'none'; }, 5000);
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function showProcessingOverlay() {
        console.log('Processing overlay disabled — relying on server-rendered banner instead');
    }
    function hideProcessingOverlay() {
        }

    // Stop all polling
    function stopPolling() {
        console.log('Stopping polling');
        if (activePollingInterval) {
            clearInterval(activePollingInterval);
            activePollingInterval = null;
        }
        hideProcessingOverlay();
    }

    // Force page reload with cache bypass
    function forceReload() {
        console.log('Forcing page reload');
        stopPolling();
        window.location.href = window.location.href + '?nocache=' + Date.now();
    }

    // Subscription status polling function
    function pollSubscriptionStatus(subscriptionId, maxAttempts) {
        stopPolling();
        currentSubscriptionId = subscriptionId;
        var attempts = 0;
        var max = maxAttempts || 120; // Max 4 minutes (120 * 2 seconds)

        console.log('Starting polling for subscription ID:', subscriptionId);
        showProcessingOverlay(); // Ensure overlay is visible

        activePollingInterval = setInterval(function() {
            attempts++;
            console.log('Polling attempt #' + attempts + ' for subscription ' + subscriptionId);

            // Try the specific subscription endpoint first
            fetch('/user/subscription/' + subscriptionId + '/status')
                .then(function(r) {
                    console.log('Polling response status code:', r.status);
                    if (!r.ok) {
                        console.error('Polling endpoint returned non-200 status:', r.status);
                        throw new Error('Endpoint returned ' + r.status);
                    }
                    return r.json();
                })
                .then(function(data) {
                    console.log('Polling subscription status data:', JSON.stringify(data));

                    if (!data) {
                        console.error('No data returned from polling endpoint');
                        throw new Error('No data');
                    }

                    // Handle different response formats
                    var subData = data;
                    if (data.subscription) {
                        subData = data.subscription;
                    }

                    // Normalize status to handle case variations
                    var status = subData.status ? String(subData.status).toLowerCase() : null;
                    console.log('Extracted status:', status, 'from data:', subData);

                    // Check for verification required
                    if ((subData.verification_required || data.verification_required) && (subData.verification_url || data.verification_url)) {
                        var url = subData.verification_url || data.verification_url;
                        console.log('Verification required, showing modal with URL:', url);
                        stopPolling();
                        showBankVerificationModal(url);
                        return;
                    }

                    // Terminal states - stop polling and reload
                    var terminalStates = ['paid', 'failed', 'active', 'cancel', 'inactive'];
                    if (status && terminalStates.indexOf(status) !== -1) {
                        console.log('Terminal status reached:', subData.status, '- reloading page');
                        stopPolling();
                        // Force reload from server (not cache)
                        window.location.reload(true);
                        return;
                    }

                    // Check if there's a subscription object with status
                    if (data.status && terminalStates.indexOf(String(data.status).toLowerCase()) !== -1) {
                        console.log('Terminal status reached (data.status):', data.status, '- reloading page');
                        stopPolling();
                        window.location.reload(true);
                        return;
                    }

                    // Non-terminal state - continue polling
                    console.log('Subscription status:', subData.status || data.status, '- continuing to poll (attempt ' + attempts + ' of ' + max + ')');

                    if (attempts >= max) {
                        stopPolling();
                        showPageNotification('Subscription processing is taking longer than expected. Please refresh the page.', 'error');
                    }
                })
                .catch(function(error) {
                    console.error('Polling error:', error);

                    // If specific endpoint fails, try multiple fallback approaches
                    if (attempts <= 3) {
                        console.log('Trying fallback endpoints...');

                        // Fallback 1: Try verification-status endpoint
                        fetch('/user/verification-status')
                            .then(function(r) { return r.json(); })
                            .then(function(data) {
                                console.log('Verification status fallback:', JSON.stringify(data));
                                if (data.subscription_id) {
                                    // Try polling the subscription from verification status
                                    return fetch('/user/subscription/' + data.subscription_id + '/status')
                                        .then(function(r2) { return r2.json(); })
                                        .then(function(subData) {
                                            console.log('Subscription from verification:', JSON.stringify(subData));
                                            var status = subData.status ? String(subData.status).toLowerCase() : null;
                                            var terminalStates = ['paid', 'failed', 'active', 'cancel', 'inactive'];
                                            if (status && terminalStates.indexOf(status) !== -1) {
                                                console.log('Terminal status from verification fallback:', subData.status);
                                                stopPolling();
                                                forceReload();
                                            }
                                        });
                                }
                            })
                            .catch(function() {
                                // Fallback 2: Try current-subscription endpoint
                                return fetch('/user/current-subscription')
                                    .then(function(r) { return r.json(); })
                                    .then(function(data) {
                                        console.log('Current subscription fallback:', JSON.stringify(data));
                                        if (data.subscription) {
                                            var sub = data.subscription;
                                            var status = sub.status ? String(sub.status).toLowerCase() : null;
                                            var terminalStates = ['paid', 'failed', 'active', 'cancel', 'inactive'];

                                            if (status && terminalStates.indexOf(status) !== -1) {
                                                console.log('Terminal status from current subscription fallback:', sub.status);
                                                stopPolling();
                                                forceReload();
                                            }
                                        }
                                    });
                            })
                            .catch(function(err) {
                                console.error('All fallback endpoints failed:', err);
                            });
                    }

                    if (attempts >= max) {
                        stopPolling();
                        showPageNotification('Failed to check subscription status. Please refresh the page.', 'error');
                    }
                });
        }, 2000); // Poll every 2 seconds
    }

    // Modal instances
    var freePlanModalEl = document.getElementById('freePlanModal');
    var artistSubscribeModalEl = document.getElementById('artistSubscribeModal');
    var changePlanModalEl = document.getElementById('changePlanModal');
    var bankVerificationModalEl = document.getElementById('bankVerificationModal');

    var freePlanModal = freePlanModalEl ? new bootstrap.Modal(freePlanModalEl, { backdrop: true, keyboard: true }) : null;
    var artistSubscribeModal = artistSubscribeModalEl ? new bootstrap.Modal(artistSubscribeModalEl, { backdrop: true, keyboard: true }) : null;
    var changePlanModal = changePlanModalEl ? new bootstrap.Modal(changePlanModalEl, { backdrop: true, keyboard: true }) : null;
    var bankVerificationModal = bankVerificationModalEl ? new bootstrap.Modal(bankVerificationModalEl, { backdrop: true, keyboard: true }) : null;

    function cleanupModal(modalEl) {
        if (!modalEl) return;
        modalEl.addEventListener('hidden.bs.modal', function () {
            document.body.classList.remove('modal-open');
            document.querySelectorAll('.modal-backdrop').forEach(function(b) { b.remove(); });
        });
    }
    cleanupModal(freePlanModalEl);
    cleanupModal(artistSubscribeModalEl);
    cleanupModal(changePlanModalEl);

    // Close buttons
    document.getElementById('freePlanModalCloseX')?.addEventListener('click', function() { freePlanModal && freePlanModal.hide(); });
    document.getElementById('freePlanModalCancel')?.addEventListener('click', function() { freePlanModal && freePlanModal.hide(); });
    document.getElementById('artistSubscribeModalCloseX')?.addEventListener('click', function() { artistSubscribeModal && artistSubscribeModal.hide(); });
    document.getElementById('artistSubscribeModalCancel')?.addEventListener('click', function() { artistSubscribeModal && artistSubscribeModal.hide(); });
    document.getElementById('changePlanModalCloseX')?.addEventListener('click', function() { changePlanModal && changePlanModal.hide(); });
    document.getElementById('changePlanModalCancel')?.addEventListener('click', function() { changePlanModal && changePlanModal.hide(); });

    // Financial Connections (instant bank linking) for the free plan modal
    var stripe = null;
    if (window.Stripe) {
        stripe = window.Stripe('{{ config('services.stripe.key') }}');
    }

    function linkFreePlanBank() {
        if (!stripe) {
            Swal.fire({ icon: 'error', title: 'Stripe Error', text: 'Stripe failed to load. Please refresh and try again.' });
            return;
        }
        var btn = document.getElementById('freePlanLinkBankBtn');
        var artistIdInput = document.getElementById('modal-artist-id');
        var artistId = artistIdInput ? artistIdInput.value : null;
        fetch("{{ route('artist.fc.session') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ artist_id: artistId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.message || 'Failed to start bank linking.');

            var sessionId = data.session_id;

            function applyFreeLinkedAccount(linked) {
                var accInput = document.getElementById('fc_modal_account_id');
                if (accInput && linked && linked.id) {
                    accInput.value = linked.id;
                    console.log('✅ fc_modal_account_id set to:', accInput.value);
                } else {
                    Swal.fire({ icon: 'error', title: 'Bank Linking Failed', text: 'Bank linked, but no account could be retrieved. Please try again.' });
                    return;
                }
                var nameEl = document.getElementById('freePlanLinkedBankName');
                if (nameEl) nameEl.textContent = linked.bank_name || 'Your bank';
                document.getElementById('freePlanLinkedBankInfo').classList.remove('d-none');
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-check-circle me-2"></i> Bank Linked — Done';
                    btn.classList.remove('btn-outline-primary');
                    btn.classList.add('btn-success');
                }
                return true;
            }

            function pollFreeStatus(attempts) {
                fetch("{{ route('artist.fc.status') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ session_id: sessionId, artist_id: artistId })
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success && data.linked_account && data.linked_account.id) {
                        applyFreeLinkedAccount(data.linked_account);
                    } else if (attempts > 0) {
                        setTimeout(function() { pollFreeStatus(attempts - 1); }, 2000);
                    } else {
                        Swal.fire({ icon: 'error', title: 'Bank Linking Failed', text: 'Bank was linked, but its status could not be confirmed. Please click "Link Bank Account" again to finish.' });
                    }
                })
                .catch(function() {
                    if (attempts > 0) {
                        setTimeout(function() { pollFreeStatus(attempts - 1); }, 2000);
                    } else {
                        Swal.fire({ icon: 'error', title: 'Bank Linking Failed', text: 'Could not confirm bank link status. Please try again.' });
                    }
                });
            }

            stripe.collectFinancialConnectionsAccounts({
                clientSecret: data.client_secret,
                collectionMethod: 'instant',
                onSuccess: function(result) {
                    console.log('✅ FC onSuccess fired (free plan)');
                    pollFreeStatus(15);
                },
                onExit: function() {
                    pollFreeStatus(6);
                },
                onError: function(err) {
                    Swal.fire({ icon: 'error', title: 'Bank Linking Failed', text: (err && (err.message || err.reason)) || 'Could not link bank. Please try again.' });
                }
            });

            // Background watchdog: never depends on Stripe.js callbacks firing.
            (function watchdog(attempts) {
                setTimeout(function() {
                    if (attempts <= 0) return;
                    fetch("{{ route('artist.fc.status') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ session_id: sessionId, artist_id: artistId })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success && data.linked_account) {
                            if (applyFreeLinkedAccount(data.linked_account)) return;
                        }
                        watchdog(attempts - 1);
                    })
                    .catch(function() { watchdog(attempts - 1); });
                }, 3000);
            })(40);
        })
        .catch(function(err) {
            Swal.fire({ icon: 'error', title: 'Bank Linking Failed', text: (err && err.message) || 'Could not start bank linking.' });
        });
    }

    document.getElementById('freePlanLinkBankBtn')?.addEventListener('click', linkFreePlanBank);

    // Delete plan confirm
    document.querySelectorAll('.delete-plan-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var form = this.closest('form');
            Swal.fire({ title: 'Delete Plan?', text: 'Are you sure you want to delete this plan?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#6c757d', confirmButtonText: 'Yes, Delete', cancelButtonText: 'Cancel' }).then(function(result) {
                if (result.isConfirmed) form.submit();
            });
        });
    });

    // Modified checkVerificationStatus to avoid showing modal if we just verified
    function checkVerificationStatus() {
        @if(Auth::guard('artists')->check())
           /* // Skip if we just returned from verification
            if (sessionStorage.getItem('lastVerifiedSubscriptionId')) {
                console.log('Skipping verification modal - just returned from verification');
                return;
            }*/

            fetch('/user/verification-status')
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    console.log('Verification status check:', data);

                    // 🔥 NEW: If subscription is in progress, show processing overlay INSTEAD of modal
                    if (data.subscription_id && data.status) {
                        var nonTerminalStates = [
                            'Verification Started',
                            'Processing Payment',
                            'Action Required',
                            'Pending Verification'
                        ];
                        if (nonTerminalStates.includes(data.status)) {
                            console.log('Subscription in progress (' + data.status + '), showing processing overlay');
                            showProcessingOverlay();
                            pollSubscriptionStatus(data.subscription_id);
                            return; // Skip modal
                        }
                    }

                    // Only show verification modal if truly required
                    //if (data.requires_verification && data.verification_url) {
                    if ((data.requires_verification && data.verification_url) || (data.status === 'Action Required' && data.subscription_id)) {
                        showBankVerificationModal(data.verification_url);
                    }
                })
                .catch(function(err) { console.error('Verification check error:', err); });
        @endif
    }

    var verificationTabRef = null;
    var checkOnCloseRef = null;

    function showBankVerificationModal(verificationUrl) {
        if (!bankVerificationModal || !verificationUrl) return;
        console.log('Showing bank verification modal with URL:', verificationUrl);

        var link = document.getElementById('verificationUrlLink');
        var newLink = link.cloneNode(true);
        link.parentNode.replaceChild(newLink, link);

        newLink.addEventListener('click', function(e) {
            e.preventDefault();
            verificationTabRef = window.open(verificationUrl, '_blank');
        });

        bankVerificationModal.show();

        var modalEl = document.getElementById('bankVerificationModal');

        checkOnCloseRef = function() {
            stopBackgroundVerificationWatch();
            checkVerificationAndPoll();
            modalEl.removeEventListener('hidden.bs.modal', checkOnCloseRef);
        };
        modalEl.addEventListener('hidden.bs.modal', checkOnCloseRef);

        startBackgroundVerificationWatch(modalEl);
    }


    var backgroundVerifyInterval = null;

    function stopBackgroundVerificationWatch() {
        if (backgroundVerifyInterval) {
            clearInterval(backgroundVerifyInterval);
            backgroundVerifyInterval = null;
        }
    }

    function startBackgroundVerificationWatch(modalEl) {
        stopBackgroundVerificationWatch();
        var attempts = 0;
        var maxAttempts = 90;

        backgroundVerifyInterval = setInterval(function () {
            attempts++;
            fetch('/user/verification-status')
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.requires_verification) {
                        if (attempts >= maxAttempts) stopBackgroundVerificationWatch();
                        return;
                    }

                    stopBackgroundVerificationWatch();

                    if (verificationTabRef && !verificationTabRef.closed) {
                        verificationTabRef.close();
                    }
                    verificationTabRef = null;

                    // Modal band karo, duplicate call na ho
                    if (modalEl.classList.contains('show')) {
                        modalEl.removeEventListener('hidden.bs.modal', checkOnCloseRef);
                        bankVerificationModal.hide();
                    }

                    // Subscription page pe seedha redirect
                    console.log('Verification confirmed — closing Stripe tab & redirecting');
                    window.location.href = "{{ route('admin.subscriptions') }}?verified=1&nocache=" + Date.now();
                })
                .catch(function () {
                    if (attempts >= maxAttempts) stopBackgroundVerificationWatch();
                });
        }, 2000);
    }

    /*function handleVerificationClose() {
        fetch('/user/verification-status')
            .then(r => r.json())
            .then(data => {
                if (data.status === 'Paid' || data.status === 'Active') {
                    // Verification complete - reload
                    window.location.reload();
                } else {
                    // Still needs verification - just close modal
                    bankVerificationModal.hide();
                    showProcessingOverlay();
                }
            })
            .catch(() => {
                // Fallback: just reload
                window.location.reload();
            });
    }*/
    function checkVerificationAndPoll() {
        @if(Auth::guard('artists')->check())
            console.log('Checking verification status for post-verification polling...');

            // ALWAYS show processing overlay when verification modal closes
            showProcessingOverlay();

            // // Clear the flag to allow future verifications
            // sessionStorage.removeItem('lastVerifiedSubscriptionId');

            // // Try to get the subscription ID from sessionStorage first
            // var subscriptionId = sessionStorage.getItem('lastVerifiedSubscriptionId');

            // if (subscriptionId) {
            //     console.log('Polling subscription from sessionStorage:', subscriptionId);
            //     pollSubscriptionStatus(subscriptionId);
            //     return;
            // }

            // Fallback: Get current subscription
            fetch('/user/current-subscription')
                .then(function(r) {
                    if (!r.ok) throw new Error('Failed to get current subscription');
                    return r.json();
                })
                .then(function(data) {
                    if (data.subscription) {
                        console.log('Polling current subscription:', data.subscription.id);
                        pollSubscriptionStatus(data.subscription.id);
                    } else {
                        // Last fallback: Get verification status
                        fetch('/user/verification-status')
                            .then(function(r) { return r.json(); })
                            .then(function(data) {
                                if (data.subscription_id) {
                                    console.log('Polling subscription from verification status:', data.subscription_id);
                                    pollSubscriptionStatus(data.subscription_id);
                                } else {
                                    console.error('No subscription found, forcing reload');
                                    forceReload();
                                }
                            })
                            .catch(forceReload);
                    }
                })
                .catch(function() {
                    fetch('/user/verification-status')
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            if (data.subscription_id) {
                                pollSubscriptionStatus(data.subscription_id);
                            } else {
                                forceReload();
                            }
                        })
                        .catch(forceReload);
                });
        @endif
    }

    // Initial check and periodic checks
    checkVerificationStatus();
    setInterval(checkVerificationStatus, 30000);

    // Subscribe Now buttons
    document.querySelectorAll('.subscribe-now-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var planId = this.getAttribute('data-plan-id');
            var planPrice = this.getAttribute('data-plan-price');
            var planName = this.getAttribute('data-plan-name');
            var isFreePlan = planPrice == 0;

            if (isFreePlan && ('{{ session()->has('admin_id') || session()->has('sales_id') }}' === '1')) {
                Swal.fire({
                    title: 'Confirm Free Plan',
                    html: '<p>You are about to assign <strong>' + planName + '</strong>.</p><p class="text-muted">This artist will receive a <strong>2-month free subscription</strong> immediately.</p>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-check"></i> Yes, Assign',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#6c757d',
                    allowOutsideClick: () => !Swal.isLoading(),
                    allowEscapeKey: false,
                    preConfirm: () => {
                        Swal.showLoading();
                        return fetch("{{ route('admin.subscriptions.assign_free_plan') }}", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "Accept": "application/json",
                                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                                "X-Requested-With": "XMLHttpRequest"
                            },
                            body: JSON.stringify({
                                artist_id: "{{ Auth::guard('artists')->check()? auth()->guard('artists')->id() : '' }}",
                                subscription_plan: planPrice + "|" + planName + "|" + planId,
                                status: "Renew",
                                full_name: "{{ Auth::guard('artists')->check() ? auth()->guard('artists')->user()->name : '' }}"
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (!data.success) throw new Error(data.message);
                            return data;
                        })
                        .catch(error => { Swal.showValidationMessage(error.message); });
                    }
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    // // Show processing overlay BEFORE showing success message
                    // showProcessingOverlay();

                    Swal.fire({ icon: 'success', title: 'Assigned', text: result.value.message, confirmButtonColor: '#0d6efd' }).then(() => {
                        // Already showing overlay, just start polling
                        if (result.value.subscription_id) {
                            console.log('Polling subscription from free plan assignment:', result.value.subscription_id);
                            pollSubscriptionStatus(result.value.subscription_id);
                        } else {
                            console.log('No subscription_id from free plan, getting current subscription');
                            fetch('/user/current-subscription')
                                .then(function(r) { return r.json(); })
                                .then(function(data) {
                                    if (data.subscription) {
                                        pollSubscriptionStatus(data.subscription.id);
                                    } else {
                                        setTimeout(function() { forceReload(); }, 2000);
                                    }
                                })
                                .catch(function() {
                                    setTimeout(function() { forceReload(); }, 2000);
                                });
                        }
                    });
                });
                return;
            }
            else {
                fetch('/user/current-subscription')
                    .then(function(r) { return r.json(); })
                    .then(function(subData) {

                        var switchPopupPromise;

                        if (subData.subscription) {
                            var currentSub = subData.subscription;

                            var expiresAt = new Date(currentSub.expires_at);
                            var today = new Date();
                            today.setHours(0, 0, 0, 0);
                            expiresAt.setHours(0, 0, 0, 0);

                            var daysRemaining = Math.ceil((expiresAt - today) / (1000 * 60 * 60 * 24));
                            if (daysRemaining < 0) daysRemaining = 0;

                            var formattedExpiry = expiresAt.toLocaleDateString('en-US', {
                                month: 'short', day: 'numeric', year: 'numeric'
                            });

                            switchPopupPromise = Swal.fire({
                                title: 'Switch Subscription Plan?',
                                html: '<div style="text-align:left">' +
                                        '<p>Your current plan <strong>' + currentSub.plan_name + '</strong> has ' +
                                        '<strong>' + daysRemaining + ' day' + (daysRemaining === 1 ? '' : 's') + '</strong> remaining ' +
                                        '(expires <strong>' + formattedExpiry + '</strong>).</p>' +
                                        '<p>If you subscribe to <strong>' + planName + '</strong>, your new plan will start ' +
                                        '<strong>instantly</strong> and your current <strong>' + currentSub.plan_name + '</strong> ' +
                                        'plan will be <strong>stopped immediately</strong>.</p>' +
                                    '</div>',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, Switch to ' + planName,
                                cancelButtonText: 'Cancel',
                                confirmButtonColor: '#0d6efd',
                                cancelButtonColor: '#6c757d'
                            });
                        } else {
                            switchPopupPromise = Swal.fire({
                                title: 'Subscribe to ' + planName + '?',
                                html: '<p>You are about to subscribe to <strong>' + planName + '</strong> ' +
                                    '(<strong>$' + planPrice + '/mo</strong>).</p>',
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, Continue',
                                cancelButtonText: 'Cancel',
                                confirmButtonColor: '#0d6efd',
                                cancelButtonColor: '#6c757d'
                            });
                        }

                        switchPopupPromise.then(function(switchResult) {
                            if (!switchResult.isConfirmed) return;

                            fetch('/user/get-primary-ach')
                            .then(function(r) { return r.json(); })
                            .then(function(data) {
                                if (!data.hasAch) {
                                    Swal.fire({ title: 'No ACH Details', text: 'Please add ACH details first.', icon: 'warning', confirmButtonText: 'Add ACH Details', confirmButtonColor: '#0d6efd' }).then(function() {
                                        window.location.href = '{{ route("artist.ach.details") }}';
                                    });
                                    return;
                                }
                                fetch('/user/current-subscription')
                                    .then(function(r) { return r.text(); })
                                    .then(function(html) { showPlanChangeConfirmation(planId, planPrice, planName); })
                                    .catch(function() { showArtistSubscriptionConfirmation(planId, planPrice, planName); });
                            })
                            .catch(function() { showPageNotification('Failed to check subscription status. Please try again.', 'error'); });
                        });
                    })
                    .catch(function() {
                        showPageNotification('Failed to check subscription status. Please try again.', 'error');
                    });
            }
        });
    });

    function assignFreePlan(planId, planPrice, planName) {
        fetch("{{ route('admin.subscriptions.assign_free_plan') }}", {
            method: "POST",
            headers: { "Content-Type":"application/json", "Accept":"application/json", "X-CSRF-TOKEN":document.querySelector('meta[name="csrf-token"]').content, "X-Requested-With":"XMLHttpRequest" },
            body: JSON.stringify({ artist_id: "{{ auth()->guard('artists')->id() }}", subscription_plan: planPrice + "|" + planName + "|" + planId, full_name: "{{ Auth::guard('artists')->check() ? auth()->guard('artists')->user()->name : '' }}" })
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if(data.success) {
                Swal.fire({ icon:'success', title:'Assigned', text:data.message, confirmButtonColor:'#0d6efd' }).then(function() {
                    showProcessingOverlay();
                    if (data.subscription_id) pollSubscriptionStatus(data.subscription_id);
                    else setTimeout(function() { window.location.reload(); }, 2000);
                });
            } else { Swal.fire({ icon:'error', title:'Failed', text:data.message }); }
        })
        .catch(function() { Swal.fire({ icon:'error', title:'Error', text:'Something went wrong.' }); });
    }

    function showPlanChangeConfirmation(planId, planPrice, planName) {
        var content = document.getElementById('change-plan-content');
        var confirmBtn = document.getElementById('confirm-change-plan-btn');
        var modal = document.getElementById('changePlanModal');
        content.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading your current subscription...</p></div>';
        confirmBtn.disabled = true;
        modal.setAttribute('data-plan-id', planId);
        modal.setAttribute('data-plan-price', planPrice);
        modal.setAttribute('data-plan-name', planName);
        changePlanModal.show();

        fetch('/user/current-subscription')
            .then(function(r) { if (!r.ok) throw new Error('Failed to load subscription'); return r.json(); })
            .then(function(data) {
                if (!data.subscription) {
                    content.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i> You don\'t have an active subscription. You\'ll be creating a new one.</div>';
                    confirmBtn.disabled = false;
                    return;
                }
                var currentSub = data.subscription;
                var nextBilling = new Date(currentSub.expires_at);
                var formattedDate = nextBilling.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                // content.innerHTML = '<div class="mb-4"><div class="alert alert-info"><i class="fas fa-info-circle me-2"></i> Changing your plan will affect your next billing cycle.</div><h6>Current Plan</h6><div class="card border-0 shadow-sm mb-3"><div class="card-body"><div class="d-flex justify-content-between"><div><strong>' + currentSub.plan_name + '</strong><div class="text-muted small">$' + currentSub.subscription_plan + '/mo</div></div><div class="text-end"><div class="text-muted small">Current Cycle Ends</div><strong>' + formattedDate + '</strong></div></div></div></div><h6>New Plan</h6><div class="card border-0 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between"><div><strong>' + planName + '</strong><div class="text-muted small">$' + planPrice + '/mo</div></div><div class="text-end"><div class="text-muted small">New Cycle Starts</div><strong>' + getNextSubscriptionDate() + '</strong></div></div></div></div></div><div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i> <strong>Important:</strong> If you change your payment method, your old subscription will remain active until expiration, and the new plan will start immediately with the new payment method.</div>';
             content.innerHTML = '<div class="mb-4"><div class="alert alert-warning"><i class="fas fa-info-circle me-2"></i> Changing your plan will affect your next billing cycle.</div><h6>Current Plan</h6><div class="card border-0 shadow-sm mb-3"><div class="card-body"><div class="d-flex justify-content-between"><div><strong>' + currentSub.plan_name + '</strong><div class="text-muted small">$' + currentSub.subscription_plan + '/mo</div></div><div class="text-end"><div class="text-muted small">Current Cycle Ends</div><strong>' + formattedDate + '</strong></div></div></div></div><h6>New Plan</h6><div class="card border-0 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between"><div><strong>' + planName + '</strong><div class="text-muted small">$' + planPrice + '/mo</div></div><div class="text-end"><div class="text-muted small">New Cycle Starts</div><strong>' + getStartDate() + '</strong></div></div></div></div></div><div class="alert alert-info"><i class="fas fa-exclamation-triangle me-2"></i> <strong>Important:</strong> Changing your plan will start a new subscription immediately. Your old subscription will be cancelled and replaced with the new plan from today.</div>';
                confirmBtn.disabled = false;
            })
            .catch(function(error) {
                content.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> ' + error.message + '</div>';
                confirmBtn.disabled = true;
            });
    }

    document.getElementById('confirm-change-plan-btn')?.addEventListener('click', function() {
        var modal = document.getElementById('changePlanModal');
        var planId = modal.getAttribute('data-plan-id');
        var planPrice = modal.getAttribute('data-plan-price');
        var planName = modal.getAttribute('data-plan-name');
        changePlanModal && changePlanModal.hide();

        fetch('/user/current-subscription')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.subscription) { showArtistSubscriptionConfirmation(planId, planPrice, planName); return; }
                return fetch('/user/get-primary-ach')
                    .then(function(r) { return r.json(); })
                    .then(function(achData) {
                        if (!achData.achDetail) { showArtistSubscriptionConfirmation(planId, planPrice, planName); return; }
                        Swal.fire({
                            title: 'Payment Method',
                            html: '<p>Would you like to use your current primary ACH account?</p>',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Use Current ACH',
                            cancelButtonText: 'Cancel'
                        }).then(function(result) {
                            if (result.isConfirmed) updateSubscriptionPlan(data.subscription.id, planId, planPrice, planName, achData.achDetail.id);
                        });
                    });
            })
            .catch(function() { showPageNotification('Failed to process plan change. Please try again.', 'error'); });
    });

       function updateSubscriptionPlan(currentSubId, planId, planPrice, planName, achDetailId) {
        Swal.fire({
            title: 'Confirm Plan Change',
            html: '<p>You are changing to <strong>' + planName + '</strong> at <strong>$' + planPrice + '/mo</strong>.</p><p class="text-muted small">Using your current primary ACH account.</p>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#0d6efd',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-check me-1"></i> Confirm Change',
            cancelButtonText: '<i class="fas fa-times me-1"></i> Cancel'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            fetch('/user/update-subscription-plan', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ current_subscription_id: currentSubId, new_plan_id: planId, new_plan_price: planPrice, new_plan_name: planName, new_ach_detail_id: achDetailId })
            })
            .then(function(r) { if (!r.ok) throw new Error('Failed to update plan'); return r.json(); })
            .then(function(data) {
                if (data.success) {
                    showPageNotification(data.message, 'success');
                    setTimeout(function() { window.location.reload(true); }, 1200);
                } else throw new Error(data.message || 'Failed to update plan');
            })
            .catch(function(error) { hideProcessingOverlay(); showPageNotification(error.message, 'error'); });
        });
    }

    // freePlanForm submit
    var freePlanForm = document.getElementById('freePlanForm');
    if (freePlanForm) {
        freePlanForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var form = e.target, formData = new FormData(form), submitBtn = document.getElementById('freePlanSubmitBtn'), msgBox = document.getElementById('form-message-container');
            msgBox.innerHTML = ''; form.querySelectorAll('.is-invalid').forEach(function(el) { el.classList.remove('is-invalid'); });
            var fcId = form.querySelector('[name="fc_account_id"]');
            if (!fcId || !fcId.value) {
                msgBox.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Please link the artist\'s bank account first.</div>';
                return;
            }
            submitBtn.disabled = true; submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...'
            fetch("{{ route('admin.subscriptions.assign_free_plan_with_ach') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(function(r) { return r.ok ? r.json() : r.json().then(function(err) { throw err; }); })
            .then(function(data) {
                if (data.success) {
                    freePlanModal && freePlanModal.hide();
                    showPageNotification('Free plan assigned successfully!', 'success');
                    showProcessingOverlay();
                    if (data.subscription_id) pollSubscriptionStatus(data.subscription_id);
                    else setTimeout(function() { window.location.reload(); }, 2000);
                } else { msgBox.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' + data.message + '</div>'; submitBtn.disabled = false; submitBtn.textContent = 'Assign Free Plan'; }
            })
            .catch(function(err) {
                var msg = (err && (err.error && err.error.message || err.message)) || 'An error occurred.';
                msgBox.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' + msg + '</div>';
                submitBtn.disabled = false; submitBtn.textContent = 'Assign Free Plan';
            });
        });
    }

    // Artist subscription confirmation
    function showArtistSubscriptionConfirmation(planId, planPrice, planName) {
        var content = document.getElementById('artist-subscription-confirmation-content'), confirmBtn = document.getElementById('artist-confirm-subscribe-btn');
        content.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading your ACH details...</p></div>';
        confirmBtn.disabled = true;
        artistSubscribeModalEl.setAttribute('data-plan-id', planId); artistSubscribeModalEl.setAttribute('data-plan-price', planPrice); artistSubscribeModalEl.setAttribute('data-plan-name', planName);
        artistSubscribeModal && artistSubscribeModal.show();
        fetch('/user/get-primary-ach')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.achDetail) {
                    content.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i> No primary ACH detail found. Please add one first.</div>';
                    confirmBtn.disabled = true; return;
                }
                var ach = data.achDetail;
                // content.innerHTML = '<div class="mb-4"><h6>Plan Details</h6><div class="card border-0 shadow-sm mb-3"><div class="card-body"><div class="d-flex justify-content-between"><div><strong>' + planName + '</strong><div class="text-muted small">$' + planPrice + '/mo</div></div><div class="text-end"><div class="text-muted small">Starts On</div><strong>' + getNextSubscriptionDate() + '</strong></div></div></div></div><h6>Payment Method</h6><div class="card border-0 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-2"><span class="badge bg-primary">Primary</span><span class="text-muted small">' + ach.account_type + ' Account</span></div><div class="mb-2"><strong>' + ach.account_holder_name + '</strong></div><div class="text-muted small mb-1">' + ach.bank_name + ' - ' + ach.account_holder_type + '</div><div class="text-muted small">Routing: •••• ' + ach.routing_number.slice(-4) + '<br>Account: •••• ' + ach.account_number.slice(-4) + '</div></div></div></div><div class="mt-3"><a href="{{ route("artist.ach.details") }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-edit me-1"></i> Update ACH Details</a></div></div><div class="alert alert-info"><i class="fas fa-info-circle me-2"></i> By confirming, you agree to automatic payments from this account for your subscription. You can change your payment method later in your ACH details.</div>';
                content.innerHTML = '<div class="mb-4"><h6>Plan Details</h6><div class="card border-0 shadow-sm mb-3"><div class="card-body"><div class="d-flex justify-content-between"><div><strong>' + planName + '</strong><div class="text-muted small">$' + planPrice + '/mo</div></div><div class="text-end"><div class="text-muted small">Starts On</div><strong>' + getStartDate() + '</strong></div></div></div></div><h6>Payment Method</h6><div class="card border-0 shadow-sm"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-2"><span class="badge bg-primary">Primary</span><span class="text-muted small">' + ach.account_type + ' Account</span></div><div class="mb-2"><strong>' + ach.account_holder_name + '</strong></div><div class="text-muted small mb-1">' + ach.bank_name + ' - ' + ach.account_holder_type + '</div><div class="text-muted small">Routing: •••• ' + ach.routing_number.slice(-4) + '<br>Account: •••• ' + ach.account_number.slice(-4) + '</div></div></div></div><div class="mt-3"><a href="{{ route("artist.ach.details") }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-edit me-1"></i> Update ACH Details</a></div></div><div class="alert alert-info mt-2"><i class="fas fa-info-circle me-2"></i> By confirming, you agree to automatic payments from this account for your subscription. You can change your payment method later in your ACH details.</div>';
                confirmBtn.disabled = false;
            })
            .catch(function() {
                content.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> Failed to load ACH details. Please try again.</div>';
                confirmBtn.disabled = true;
            });
    }

    function getNextSubscriptionDate_old() {
        var today = new Date(), date;
        if (today.getDate() <= 15) date = new Date(today.getFullYear(), today.getMonth(), 15);
        else date = new Date(today.getFullYear(), today.getMonth() + 1, 1);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function getNextSubscriptionDate() {
        var today = new Date();
        var nextDate = new Date(today);
        nextDate.setMonth(today.getMonth() + 1);

        var options = { month: 'short', day: 'numeric', year: 'numeric' };
        return nextDate.toLocaleDateString('en-US', options);
    }

    function getStartDate() {
        var today = new Date();
        var options = { month: 'short', day: 'numeric', year: 'numeric' };
        return today.toLocaleDateString('en-US', options);
    }

    // Artist confirm & subscribe
    document.getElementById('artist-confirm-subscribe-btn')?.addEventListener('click', function() {
        var modal = artistSubscribeModalEl, planId = modal.getAttribute('data-plan-id'), planPrice = modal.getAttribute('data-plan-price'), planName = modal.getAttribute('data-plan-name');
        artistSubscribeModal && artistSubscribeModal.hide();
        setTimeout(function() {
            Swal.fire({
                title: 'Confirm Subscription',
                html: '<p>You are about to subscribe to <strong>' + planName + '</strong> at <strong>$' + planPrice + '/mo</strong>.</p><p class="text-muted small">Your primary ACH account will be charged automatically.</p>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check me-1"></i> OK, Subscribe',
                cancelButtonText: '<i class="fas fa-times me-1"></i> Cancel'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                fetch('/user/get-primary-ach')
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (!data.achDetail) throw new Error('No primary ACH detail found');
                        return fetch('/user/subscribe-with-ach', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ plan_id: planId, plan_price: planPrice, plan_name: planName, ach_detail_id: data.achDetail.id })
                        });
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success) {
                            console.log('Subscription success response:', JSON.stringify(data));

                            if (data.verificationUrl) {
                                console.log('Verification URL provided, showing modal');
                                showBankVerificationModal(data.verificationUrl);
                            } else if (data.requiresVerification) {
                                console.log('Verification required, checking status');
                                fetch('/user/verification-status')
                                    .then(function(r) { return r.json(); })
                                    .then(function(statusData) {
                                        console.log('Verification status:', JSON.stringify(statusData));
                                        if (statusData.verification_url) {
                                            showBankVerificationModal(statusData.verification_url);
                                        } else {
                                            // No verification URL but verification required - start polling current subscription
                                            console.log('No verification URL but verification required, polling current subscription');
                                            showProcessingOverlay();
                                            fetch('/user/current-subscription')
                                                .then(function(r) { return r.json(); })
                                                .then(function(currentData) {
                                                    if (currentData.subscription) {
                                                        console.log('Polling current subscription:', currentData.subscription.id);
                                                        pollSubscriptionStatus(currentData.subscription.id);
                                                    } else {
                                                        console.error('No current subscription found');
                                                        setTimeout(function() { window.location.reload(); }, 2000);
                                                    }
                                                })
                                                .catch(function() {
                                                    console.error('Failed to get current subscription');
                                                    setTimeout(function() { window.location.reload(); }, 2000);
                                                });
                                        }
                                    })
                                    .catch(function(err) {
                                        console.error('Failed to check verification status:', err);
                                        showProcessingOverlay();
                                        fetch('/user/current-subscription')
                                            .then(function(r) { return r.json(); })
                                            .then(function(currentData) {
                                                if (currentData.subscription) {
                                                    pollSubscriptionStatus(currentData.subscription.id);
                                                } else {
                                                    setTimeout(function() { window.location.reload(); }, 2000);
                                                }
                                            })
                                            .catch(function() {
                                                setTimeout(function() { window.location.reload(); }, 2000);
                                            });
                                    });
                            } else {
                                console.log('No verification required, starting polling');
                                showProcessingOverlay();
                                // Always get current subscription to poll - don't rely on response having subscription_id
                                fetch('/user/current-subscription')
                                    .then(function(r) { return r.json(); })
                                    .then(function(currentData) {
                                        if (currentData.subscription) {
                                            console.log('Polling current subscription:', currentData.subscription.id);
                                            pollSubscriptionStatus(currentData.subscription.id);
                                        } else if (data.subscription_id) {
                                            console.log('Using subscription_id from response:', data.subscription_id);
                                            pollSubscriptionStatus(data.subscription_id);
                                        } else {
                                            console.error('No subscription ID available, falling back to reload');
                                            setTimeout(function() { window.location.reload(); }, 2000);
                                        }
                                    })
                                    .catch(function() {
                                        console.error('Failed to get current subscription, using response ID if available');
                                        if (data.subscription_id) {
                                            pollSubscriptionStatus(data.subscription_id);
                                        } else {
                                            setTimeout(function() { window.location.reload(); }, 2000);
                                        }
                                    });
                            }
                        } else throw new Error(data.message || 'Failed to subscribe');
                    })
                    .catch(function(error) { hideProcessingOverlay(); showPageNotification(error.message || 'An error occurred. Please try again.', 'error'); });
            });
        }, 400);
    });

 // Stop polling when page unloads
    window.addEventListener('beforeunload', function() { stopPolling(); });
});

function continueLimitedAccess(btnEl) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'You are about to switch to Limited Access plan. Some features will be restricted.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, Continue',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#ffc107',
        cancelButtonColor: '#6c757d',
        preConfirm: function() {
            return fetch('{{ route("artist.trial.limited.access") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.message);
                return data;
            })
            .catch(function(error) {
                Swal.showValidationMessage(error.message);
            });
        }
    }).then(function(result) {
        if (result.isConfirmed) {
            if (btnEl) {
                btnEl.disabled = true;
                btnEl.innerHTML = '<i class="fas fa-check me-1"></i> Limited Access Plan Active';
                btnEl.classList.remove('btn-warning');
                btnEl.classList.add('btn-secondary');
            }
            Swal.fire({
                icon: 'success',
                title: 'Limited Access Plan Activated',
                text: 'You are now on Limited Access plan.',
                timer: 2000,
                showConfirmButton: false
            }).then(function() {
                window.location.reload();
            });
        }
    });
}
document.addEventListener('DOMContentLoaded', function() {
    // Don't show modal if dismissed via query param (e.g., from "See Features" link)
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('modal_dismissed')) return;

    @if(session('trial_expired') || (isset($userSubscription) && $userSubscription->tier_state === 'tier_t'))
        var trialModalEl = document.getElementById('trialExpiredModal');
        if (trialModalEl) {
            var trialModal = new bootstrap.Modal(trialModalEl, { backdrop: 'static', keyboard: false });
            trialModal.show();
        }
    @endif
});
</script>
@endsection