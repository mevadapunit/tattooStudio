{{-- resources/views/admin/subscriptions/ach_details.blade.php --}}
@extends('admin.layout.main')
@section('title', 'TattooMe | ACH Payment Details')
@section('content')

{{-- SweetAlert2 CDN --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

{{-- Stripe.js v3 (Financial Connections linking) --}}
<script src="https://js.stripe.com/v3/"></script>

{{-- Trial Expired Popup --}}
@if(session('trial_expired') || (isset($userSubscription) && $userSubscription->tier_state === 'tier_t'))
<style>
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
</style>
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
                    <a href="{{ route('admin.subscriptions') }}" class="tm-btn-primary">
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
    <div class="row">
        <div class="col-12">
            <div class="mb-3">
                <h4 class="fw-bold mb-1 sp-page-title">ACH Payment Details</h4>
                <p class="text-muted mb-0 sp-page-subtitle">Manage your bank account information for subscription payments.</p>
            </div>

            {{-- Flash Messages as styled divs --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                </div>
            @endif

            {{-- Inline notification div --}}
            <div id="page-notification" style="display:none;" class="alert alert-dismissible fade show border-0 shadow-sm" role="alert">
                <span id="page-notification-icon"></span>
                <span id="page-notification-msg"></span>
            </div>
        </div>
    </div>

    {{-- Current Plan Info --}}
    @if(isset($currentPlan))
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Current Plan</h6>
                            <p class="text-muted mb-0">
                                <strong>{{ $currentPlan['name'] }}</strong> - ${{ $currentPlan['price'] }}@if($currentPlan['price'] > 0)/mo @endif
                                @if(isset($currentPlan['expires_at']))
                                    | <span class="text-{{ Carbon\Carbon::parse($currentPlan['expires_at'])->isPast() ? 'danger' : 'success' }}">
                                        Expires: {{ Carbon\Carbon::parse($currentPlan['expires_at'])->format('M d, Y') }}
                                    </span>
                                @endif
                            </p>
                        </div>
                        <a href="{{ route('admin.subscriptions') }}" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-list me-1"></i> View Subscriptions
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
     <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            @php
                                $user = Auth::guard('artists')->user();
                                $subscription = $user ? \App\Models\Subscription::where('user_id', $user->id)
                                    ->where('is_plan_active', 1)
                                    ->latest()
                                    ->first() : null;

                                $planDisplay = 'No Plan';
                                $planPrice = '$0';

                                if ($subscription && ($subscription->plan_name === 'Limited' || $subscription->tier_state === 'tier_l')) {
                                    $planDisplay = 'Limited Access Plan';
                                    $planPrice = '$0';
                                }
                            @endphp

                            <h6 class="mb-1">{{ $planDisplay }}-{{ $planPrice }}</h6>
                        </div>
                        <a href="{{ route('admin.subscriptions') }}" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-list me-1"></i> Subscribe Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ACH Payment Retry Alert        --}}
    @if(isset($failureLog) && $failureLog)
    <div class="alert alert-danger mr-2 d-flex justify-content-between align-items-center">
        <div>
            <strong>Payment Failed</strong>
            @if($failureLog->attempt_number == 1)
                — Your initial charge was unsuccessful. You have 2 retry attempts remaining.
            @else
                — Retry attempt {{ $failureLog->attempt_number - 1 }} of 2 failed.
            @endif
        </div>

        <a href="{{ $failureLog->retry_payment_link }}" class="btn btn-warning ml-2">
            Retry Payment
        </a>
    </div>

    @elseif($maxAttemptsLog)
        <div class="alert alert-danger mr-2">
            <strong>Maximum Retry Attempts Reached</strong>
            <br>
            You have reached the maximum number of retry attempts (2).
            Your services have been stopped.
            <br>
            Please contact support to reactivate your subscription.

            <br>

            <strong>You can take a new subscription or update your ACH details.</strong>
        </div>

        @elseif($retriedLog)
            <div class="alert alert-info mr-2">
                <strong>Payment Retry In Progress</strong>
                <br>
                Your payment retry is being processed by your bank. This can take 6-7 business days for ACH payments. Please check back later.
            </div>

        @elseif(isset($processingSubscription) && $processingSubscription)
            <div class="alert alert-info mr-2">
                <strong><i class="fas fa-clock me-2 mr-2"></i>Payment Under Processing</strong>
                <br>
                Your <strong>{{ $processingSubscription->plan_name }}</strong> plan payment is being processed by your bank.
                ACH payments may take 5–6 business days. <strong>Your plan benefits remain active while the payment is processing.</strong>
            </div>

        @elseif($successLog)
        @php
            $sub = \App\Models\Subscription::where('id', $successLog->subscription_id)->first();
            $hideActive = $sub && $sub->plan_name === 'Limited' && in_array($sub->tier_state, ['tier_l', 'tier_t']);
        @endphp

        @if(!$hideActive)
           {{-- <span class="text-success ml-2 mb-2">Your subscription is active.</span> --}}
        @endif
    @endif
    {{-- ============================================= --}}

    {{-- ACH Details List --}}
    @if(isset($achDetails) && $achDetails->count() > 0)
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Your ACH Payment Methods
                        {{-- <span class="badge bg-info ms-2">{{ $achDetails->count() }}/3</span> --}}
                    </h6>
                    {{-- <p class="text-muted mb-0 small">Saved bank accounts for subscription payments (Max 3 allowed)</p> --}}
                    <p class="text-muted mb-0 small">Saved bank accounts for subscription payments</p>
                </div>
            </div>

            <div class="row g-3">
                @foreach($achDetails as $ach)
                <div class="col-lg-5 col-md-7">
                     <div class="text-white p-4 sp-ach-card">
                        <!-- Header with icon, type, badge, and dropdown -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-landmark sp-ach-icon mr-1"></i>
                                <span class="sp-ach-type">ACH · {{ $ach->account_type ?? 'Checking' }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="sp-ach-primary-badge">{{ $ach->is_primary ? 'Primary' : 'Secondary' }}</span>

                                <div class="dropdown">
                                   <button class="ach-dropdown-toggle ml-2 btn btn-sm btn-light" type="button"
                                            data-ach-dropdown="{{ $ach->id }}">
                                        <i class="fas fa-cog me-1"></i>
                                        Manage
                                        <i class="fas fa-chevron-down ms-1"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow" id="achDropdownMenu{{ $ach->id }}">
                                        @if(!$ach->is_primary)
                                        <li>
                                            <button class="dropdown-item set-primary-ach"
                                                    data-ach-id="{{ $ach->id }}">
                                                <i class="fas fa-star me-2"></i>Set as Primary
                                            </button>
                                        </li>
                                        @endif
                                        <li>
                                            <button class="dropdown-item edit-ach"
                                                    data-ach-id="{{ $ach->id }}">
                                                <i class="fas fa-edit me-2"></i> Edit Ach Details
                                            </button>
                                        </li>
                                        <li>
                                            <button class="dropdown-item stop-future-payments text-warning"
                                                    data-ach-id="{{ $ach->id }}">
                                                <i class="fas fa-pause-circle me-2"></i> Stop Future Payments
                                            </button>
                                        </li>

                                        {{-- <li>
                                            <button class="dropdown-item delete-ach text-danger"
                                                    data-ach-id="{{ $ach->id }}">
                                                <i class="fas fa-trash me-2"></i>Delete
                                            </button>
                                        </li> --}}
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Masked account number -->
                        <p class="fw-bold mb-4 sp-ach-account-num">
                            •••• &nbsp;•••• &nbsp;•••• &nbsp;{{ substr($ach->account_number, -4) }}
                        </p>

                        <!-- 2x2 Grid for details -->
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
        </div>
    </div>
    @endif

    {{-- Add/Edit ACH Form --}}
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        {{-- @if(isset($achDetails) && $achDetails->count() >= 1)
                            Maximum ACH Details Reached (3/3)
                         --}}
                        @if(isset($achDetails) && $achDetails->count() >= 1)
                           Already ACH Details Added
                        @elseif(isset($primaryAch) && $primaryAch->exists)
                            Add New ACH Detail
                        @else
                            Add Your First ACH Detail
                        @endif
                    </h6>
                </div>
                <div class="card-body">
                    @if(isset($achDetails) && $achDetails->count() >= 1)
                        <div class="alert alert-info border-0 shadow-sm">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            You have reached the maximum of 1 ACH payment methods.
                            {{-- Please delete one existing entry before adding a new one. --}}
                            Please delete/update existing entry before adding a new one.
                        </div>
                    @else
                    @if(empty($selectedPlan))
                        <form method="POST" action="{{ route('artist.ach.store') }}" id="achForm">
                    @else
                        <form method="POST" action="{{ route('artist.subscribeWithAch') }}" id="achForm">
                    @endif
                     {{-- <form method="POST" action="{{ route('artist.subscribeWithAch') }}" id="achForm"> --}}
                    @csrf
                        @if(isset($selectedPlan))
                            <input type="hidden" name="plan_id" value="{{ $selectedPlan['id'] }}">
                            <input type="hidden" name="plan_price" value="{{ $selectedPlan['price'] }}">
                            <input type="hidden" name="plan_name" value="{{ $selectedPlan['name'] }}">
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('full_name') is-invalid @enderror"
                                       id="full_name" name="full_name" placeholder="Enter full name"
                                       value="{{ old('full_name', $user->name) }}" required>
                                @error('full_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="acc_hold_type" class="form-label fw-semibold">Account Holder Type <span class="text-danger">*</span></label>
                                <select class="form-control @error('acc_hold_type') is-invalid @enderror"
                                        id="acc_hold_type" name="acc_hold_type" required>
                                    <option value="Personal" {{ old('acc_hold_type') == 'Personal' ? 'selected' : '' }}>Personal</option>
                                    <option value="Business" {{ old('acc_hold_type') == 'Business' ? 'selected' : '' }}>Business</option>
                                </select>
                                @error('acc_hold_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <input type="hidden" name="fc_account_id" id="fc_account_id">
                                <label class="form-label fw-semibold">Bank Account <span class="text-danger">*</span></label>
                                <button type="button" id="linkBankBtn" class="btn btn-outline-primary btn-lg w-100 py-3">
                                    <span id="linkBankBtnText">
                                        <i class="fas fa-university me-2"></i> Link Bank Account
                                    </span>
                                    <span id="linkBankBtnLoader" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-2" role="status"></span> Connecting...
                                    </span>
                                </button>
                                <small class="form-text text-muted mt-1 mb-2">Connect your bank securely with Stripe Financial Connections — verified instantly. No account or routing numbers to type.</small>
                                <div id="linkedBankInfo" class="alert alert-success mt-2 d-none">
                                    <i class="fas fa-check-circle me-1"></i> Bank linked &amp; verified instantly: <strong id="linkedBankName"></strong>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="ref_info" class="form-label fw-semibold">Reference Information <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('ref_info') is-invalid @enderror"
                                       id="ref_info" name="ref_info" placeholder="Enter reference information"
                                       value="{{ old('ref_info', 'TattooMe Subscription') }}" required>
                                @error('ref_info')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4" style="column-gap: 10px;">
                            <a href="{{ route('admin.subscriptions') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i>  Back to Subscriptions
                            </a>
                            @if(isset($selectedPlan))
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Save ACH & Subscribe to {{ $selectedPlan['name'] }}
                                </button>
                            @else
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Save ACH Details
                                </button>
                            @endif
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- No ACH Details Message --}}
    @if(!isset($achDetails) || $achDetails->count() === 0)
    <div class="row mt-4">
        <div class="col-12">
            <div class="alert alert-info border-0 shadow-sm">
                <i class="fas fa-info-circle me-2"></i>
                You need to add at least one ACH detail before you can subscribe to a plan.
                <a href="{{ route('admin.subscriptions') }}" class="text-primary">Go to Subscriptions</a>
            </div>
        </div>
    </div>
    @endif
</div>

{{-- Edit ACH Modal --}}
<div class="modal fade" id="editAchModal" tabindex="-1" aria-labelledby="editAchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h5 class="modal-title fw-bold" id="editAchModalLabel">Edit ACH Details</h5>
            </div>
            <form id="editAchForm" method="POST">
                @csrf
                @method('POST')
                <input type="hidden" id="edit_ach_id" name="ach_id">
                <div class="modal-body px-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_full_name" placeholder="Enter full name" name="full_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_acc_hold_type" class="form-label fw-semibold">Account Holder Type <span class="text-danger">*</span></label>
                            <select class="form-control" id="edit_acc_hold_type" name="acc_hold_type" required>
                                <option value="Personal">Personal</option>
                                <option value="Business">Business</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <input type="hidden" id="edit_fc_account_id" name="fc_account_id">
                            <label class="form-label fw-semibold">Bank Account</label>
                            <button type="button" id="editLinkBankBtn" class="btn btn-outline-primary w-100 py-2">
                                <span id="editLinkBankBtnText">
                                    <i class="fas fa-university me-2"></i> Link a New Bank Account
                                </span>
                                <span id="editLinkBankBtnLoader" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-2" role="status"></span> Connecting...
                                </span>
                            </button>
                            <small class="form-text text-muted mb-1">Leave unchanged to keep your current linked bank account.</small>
                            <div id="editLinkedBankInfo" class="alert alert-success mt-2 d-none">
                                <i class="fas fa-check-circle me-1"></i> New bank linked &amp; verified instantly: <strong id="editLinkedBankName"></strong>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="edit_ref_info" class="form-label fw-semibold">Reference Information <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_ref_info" placeholder="Enter reference information" name="ref_info" required>
                        </div>
                    </div>
                    <div id="edit-ach-message" class="mt-3"></div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-outline-secondary" id="editAchModalCancel">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="editAchSubmitBtn">
                        <i class="fas fa-save me-1"></i> Update ACH Details
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('[ACH-SCRIPT] v3 loaded'); // ← marker to confirm fresh code
    // Count of existing ACH details
    var existingAchCount = {{ isset($achDetails) ? $achDetails->count() : 0 }};

    // ── Page notification helper ─────────────────────────────────────────
    function showPageNotification(message, type) {
        var el   = document.getElementById('page-notification');
        var icon = document.getElementById('page-notification-icon');
        var msg  = document.getElementById('page-notification-msg');
        if (!el) return;

        el.className = 'alert alert-dismissible fade show border-0 shadow-sm alert-' + (type === 'success' ? 'success' : 'danger');
        icon.className = type === 'success' ? 'fas fa-check-circle me-2' : 'fas fa-exclamation-circle me-2';
        msg.textContent = message;
        el.style.display = 'block';

        clearTimeout(window._pageNotifTimer);
        window._pageNotifTimer = setTimeout(function() {
            el.style.display = 'none';
        }, 5000);

        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // ── Modal instance ────────────────────────────────────────────────────
    var editAchModalEl = document.getElementById('editAchModal');
    var editAchModal   = new bootstrap.Modal(editAchModalEl, { backdrop: true, keyboard: true });

    document.getElementById('editAchModalCancel').addEventListener('click', function() {
        editAchModal.hide();
    });

    editAchModalEl.addEventListener('hidden.bs.modal', function () {
        var editBtn = document.getElementById('editLinkBankBtn');
        if (editBtn) {
            var btnText = document.getElementById('editLinkBankBtnText');
            var btnLoader = document.getElementById('editLinkBankBtnLoader');
            if (btnText) btnText.style.display = 'inline';
            if (btnLoader) btnLoader.style.display = 'none';
            editBtn.disabled = false;
            editBtn.innerHTML = '<i class="fas fa-university me-2"></i> Link a New Bank Account';
            editBtn.classList.remove('btn-success');
            editBtn.classList.add('btn-outline-primary');
        }
        document.body.classList.remove('modal-open');
        document.querySelectorAll('.modal-backdrop').forEach(function(b) { b.remove(); });
    });

    // ── Custom dropdown ───────────────────────────────────────────────────
    document.querySelectorAll('.ach-dropdown-toggle').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var id   = this.getAttribute('data-ach-dropdown');
            var menu = document.getElementById('achDropdownMenu' + id);
            document.querySelectorAll('.dropdown-menu.show').forEach(function(m) {
                if (m !== menu) m.classList.remove('show');
            });
            menu.classList.toggle('show');
        });
    });

    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-menu.show').forEach(function(m) {
            m.classList.remove('show');
        });
    });

    // ── Format inputs ─────────────────────────────────────────────────────



    // ── Stop Future Payments ─────────────────────────────────────────────────
    document.querySelectorAll('.stop-future-payments').forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            var achId = this.getAttribute('data-ach-id');

            Swal.fire({
                title: 'Stop Future Payments?',
                html: '<p>This will stop all future payments from this ACH account.</p>' +
                    '<p class="text-muted small">Your current subscription will remain active until its expiration date.</p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#fd7e14',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-pause me-1"></i> Yes, Stop Future Payments',
                cancelButtonText: '<i class="fas fa-times me-1"></i> Cancel'
            }).then(function(result) {
                if (!result.isConfirmed) return;

                fetch('/user/ach-details/' + achId + '/detach', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        showPageNotification(data.message, 'success');
                        setTimeout(function() { window.location.reload(); }, 2000);
                    } else {
                        showPageNotification(data.message || 'Failed to stop future payments.', 'error');
                    }
                })
                .catch(function() {
                    showPageNotification('Error stopping future payments.', 'error');
                });
            });
        });
    });

    // ── Financial Connections (instant bank linking) ────────────────────────
    var stripe = null;
    if (window.Stripe) {
        stripe = window.Stripe('{{ config('services.stripe.key') }}');
    }

    function linkBankAccount(opts) {
        console.log('STEP 1: linkBankAccount() called');

        var btn = document.getElementById(opts.btn);
        if (btn) {
            var isEditButton = (opts.btn === 'editLinkBankBtn');

            var btnTextId = isEditButton ? 'editLinkBankBtnText' : 'linkBankBtnText';
            var btnLoaderId = isEditButton ? 'editLinkBankBtnLoader' : 'linkBankBtnLoader';

            var btnText = document.getElementById(btnTextId);
            var btnLoader = document.getElementById(btnLoaderId);

            if (btnText) btnText.style.display = 'none';
            if (btnLoader) btnLoader.style.display = 'inline';

            btn.disabled = true;
        }

        if (!stripe) {
            console.log('STEP 1 FAILED: stripe object null');
            if (btn) {
                var isEditButton = (opts.btn === 'editLinkBankBtn');
                var btnTextId = isEditButton ? 'editLinkBankBtnText' : 'linkBankBtnText';
                var btnLoaderId = isEditButton ? 'editLinkBankBtnLoader' : 'linkBankBtnLoader';
                var btnText = document.getElementById(btnTextId);
                var btnLoader = document.getElementById(btnLoaderId);
                if (btnText) btnText.style.display = 'inline';
                if (btnLoader) btnLoader.style.display = 'none';
                btn.disabled = false;
            }
            (opts.onError || function() {})(new Error('Stripe failed to load. Please refresh the page.'));
            return;
        }
        console.log('STEP 2: stripe object exists, fetching session...');
        fetch("{{ route('artist.fc.session') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({})
        })
        .then(function(r) {
            console.log('STEP 3: fc/session response status:', r.status);
            return r.json();
        })
        .then(function(data) {
            console.log('STEP 4: fc/session data:', data);
            if (!data.success) throw new Error(data.message || 'Failed to start bank linking.');

            var sessionId = data.session_id;
            console.log('STEP 5: sessionId =', sessionId);

           function applyLinkedAccount(linked) {
                console.log('applyLinkedAccount called with:', linked);
                var btn = document.getElementById(opts.btn);
                if (btn) {
                    var isEditButton = (opts.btn === 'editLinkBankBtn');
                    var btnTextId = isEditButton ? 'editLinkBankBtnText' : 'linkBankBtnText';
                    var btnLoaderId = isEditButton ? 'editLinkBankBtnLoader' : 'linkBankBtnLoader';
                    var btnText = document.getElementById(btnTextId);
                    var btnLoader = document.getElementById(btnLoaderId);

                    if (btnText) btnText.style.display = 'none';
                    if (btnLoader) btnLoader.style.display = 'none';
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check-circle me-2"></i> Bank Linked Successfully';
                    btn.classList.remove('btn-outline-primary');
                    btn.classList.add('btn-success');
                }

                var input = document.getElementById(opts.fcInput);
                if (input && input.value) return true;
                if (input && linked && linked.id) {
                    input.value = linked.id;
                    console.log('fc_account_id set to:', input.value);

                    // Direct trigger: the bank is already verified (Financial Connections),
                    // so auto-submit the form instead of asking the user to click Save manually.
                    var form = document.getElementById(opts.formId);
                    if (form && form.requestSubmit) {
                        form.requestSubmit();
                    } else if (form) {
                        form.submit();
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'Bank Connected Successfully!',
                            text: 'You can now save your ACH details.',
                            confirmButtonText: 'OK!',
                            confirmButtonColor: '#0d6efd'
                        });
                    }

                } else {
                    console.error('fc_account_id NOT set. linked =', JSON.stringify(linked));
                    Swal.fire({
                        icon: 'error',
                        title: 'Bank Linking Failed',
                        text: 'Bank linked, but no account could be retrieved. Please try again.',
                        confirmButtonText: 'Try Again',
                        confirmButtonColor: '#d33'
                    });
                    (opts.onError || function() {})(new Error('Bank linked, but no account could be retrieved. Please try again.'));
                    return false;
                }

                if (opts.nameEl) {
                    var nameEl = document.getElementById(opts.nameEl);
                    if (nameEl) nameEl.textContent = linked.bank_name || 'Your bank';
                }
                if (opts.infoEl) {
                    var infoEl = document.getElementById(opts.infoEl);
                    if (infoEl) {
                        infoEl.classList.remove('d-none');
                        infoEl.innerHTML = `
                            <i class="fas fa-check-circle me-1"></i> 
                            Bank connected: <strong>${linked.bank_name || 'Your bank'}</strong>
                            <br>
                            <span style="font-size: 0.9rem; color: #6c757d;">
                                Please click <strong>"Save ACH Details"</strong> below to complete the setup.
                            </span>
                        `;
                    }
                }
                (opts.onSuccess || function() {})();
                return true;
            }

            function handleError(err) {
                console.error('Error:', err);
                var btn = document.getElementById(opts.btn);
                if (btn) {
                    document.getElementById('linkBankBtnText').style.display = 'inline';
                    document.getElementById('linkBankBtnLoader').style.display = 'none';
                    btn.disabled = false;
                }
                (opts.onError || function() {})(err);
            }

            function pollStatus(attempts) {
                console.log('pollStatus called, attempts left:', attempts);
                fetch("{{ route('artist.fc.status') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ session_id: sessionId })
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    console.log('pollStatus response:', data);
                    if (data.success && data.linked_account && data.linked_account.id) {
                        applyLinkedAccount(data.linked_account);
                    } else if (attempts > 0) {
                        console.log('⏳ No linked account yet, retrying...', attempts);
                        setTimeout(function() { pollStatus(attempts - 1); }, 2000);
                    } else {
                        (opts.onError || function() {})(new Error('Bank was linked, but its status could not be confirmed. Please click "Link Bank Account" again to finish.'));
                    }
                })
                .catch(function(err) {
                    console.error('pollStatus fetch ERROR:', err);
                    if (attempts > 0) {
                        setTimeout(function() { pollStatus(attempts - 1); }, 2000);
                    } else {
                        (opts.onError || function() {})(new Error('Could not confirm bank link status. Please try again.'));
                    }
                });
            }

            console.log('STEP 6: About to call collectFinancialConnectionsAccounts');
            try {
                stripe.collectFinancialConnectionsAccounts({
                    clientSecret: data.client_secret,
                    collectionMethod: 'instant',
                    onSuccess: function(result) {
                        console.log('FC onSuccess fired', result); // MODIFIED
                        pollStatus(15);
                    },
                    onExit: function() {
                        console.log('FC onExit fired');
                        pollStatus(6);
                    },
                    onError: function(err) {
                        console.error('FC onError fired:', err);
                        (opts.onError || function() {})(err || new Error('Bank linking failed.'));
                    }
                });
                console.log('STEP 7: collectFinancialConnectionsAccounts() call completed (returned)');
            } catch (syncErr) {
                console.error('STEP 6 THREW SYNC ERROR:', syncErr);
            }

            console.log('STEP 8: About to start watchdog');
            // Background watchdog
            (function watchdog(attempts) {
                console.log('watchdog scheduled, attempts:', attempts);
                setTimeout(function() {
                    if (attempts <= 0) return;
                    console.log('watchdog firing, attempts left:', attempts);
                    fetch("{{ route('artist.fc.status') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ session_id: sessionId })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        console.log('watchdog response:', data);
                        if (data.success && data.linked_account) {
                            if (applyLinkedAccount(data.linked_account)) return;
                        }
                        watchdog(attempts - 1);
                    })
                    .catch(function(err) {
                        console.error('watchdog fetch ERROR:', err);
                        watchdog(attempts - 1);
                    });
                }, 3000);
            })(40);
            console.log('STEP 9: watchdog IIFE call completed');
        })
        .catch(function(err) {
            console.error('OUTER CATCH - error in linkBankAccount:', err);
            (opts.onError || function() {})(err);
        });
    }

    var linkBankBtn = document.getElementById('linkBankBtn');
    if (linkBankBtn) {
        console.log('[ACH-SCRIPT] linkBankBtn found'); // ← marker: button exists
        linkBankBtn.addEventListener('click', function() {
            console.log('[ACH-SCRIPT] linkBankBtn CLICKED'); // ← marker: handler fired
            linkBankAccount({
                fcInput: 'fc_account_id',
                nameEl: 'linkedBankName',
                infoEl: 'linkedBankInfo',
                btn: 'linkBankBtn',
                formId: 'achForm',
                onError: function(err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Bank Linking Failed',
                        text: (err && (err.message || err.reason)) || 'Could not link your bank. Please try again.'
                    });
                }
            });
        });
    }

    var editLinkBankBtn = document.getElementById('editLinkBankBtn');
    if (editLinkBankBtn) {
        editLinkBankBtn.addEventListener('click', function() {
            linkBankAccount({
                fcInput: 'edit_fc_account_id',
                nameEl: 'editLinkedBankName',
                infoEl: 'editLinkedBankInfo',
                btn: 'editLinkBankBtn',
                formId: 'editAchForm',
                onError: function(err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Bank Linking Failed',
                        text: (err && (err.message || err.reason)) || 'Could not link your bank. Please try again.'
                    });
                }
            });
        });
    }

    // ── ACH Form Submit - Check maximum 3 limit ────────────────────────────

    var achForm = document.getElementById('achForm');
    if (achForm) {
        achForm.addEventListener('submit', function(e) {
            /*if (existingAchCount >= 3) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Maximum ACH Details Reached',
                    text: 'You can have a maximum of 3 ACH payment methods. Please delete one existing entry before adding a new one.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6',
                    allowOutsideClick: false
                });
                return;
            }*/

            var fcInput = this.querySelector('[name="fc_account_id"]');
            if (!fcInput || !fcInput.value) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Bank Account Required',
                    text: 'Please link your bank account first.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
                return;
            }

            // If we have a selected plan, show confirmation
            var planId = this.querySelector('[name="plan_id"]');
            if (planId) {
                e.preventDefault();
                var planPrice = this.querySelector('[name="plan_price"]').value;
                var planName = this.querySelector('[name="plan_name"]').value;

                Swal.fire({
                    title: 'Confirm Subscription',
                    html: `<p>You are about to subscribe to <strong>${planName}</strong> at <strong>$${planPrice}/mo</strong>.</p>` +
                        `<p class="text-muted small">Using the ACH details you're about to save.</p>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-check me-1"></i> Yes, Subscribe',
                    cancelButtonText: '<i class="fas fa-times me-1"></i> Cancel'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        achForm.submit();
                    }
                });
            }
        });
    }

    // ── Edit ACH button ───────────────────────────────────────────────────
    document.querySelectorAll('.edit-ach').forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            var achId = this.getAttribute('data-ach-id');

            document.getElementById('edit-ach-message').innerHTML = '';

            fetch('/user/ach-details/' + achId + '/edit')
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        document.getElementById('edit_ach_id').value               = achId;
                        document.getElementById('edit_full_name').value            = data.achDetail.account_holder_name;
                        document.getElementById('edit_acc_hold_type').value        = data.achDetail.account_holder_type;
                        document.getElementById('edit_ref_info').value             = data.achDetail.reference_info || 'TattooMe Subscription';
                        document.getElementById('edit_fc_account_id').value         = '';
                        document.getElementById('editLinkedBankInfo').classList.add('d-none');
                        var editBtn2 = document.getElementById('editLinkBankBtn');
                        if (editBtn2) {
                            editBtn2.innerHTML = '<i class="fas fa-university me-2"></i> Link a New Bank Account';
                            editBtn2.classList.remove('btn-success');
                            editBtn2.classList.add('btn-outline-primary');
                        }

                        var btn = document.getElementById('editAchSubmitBtn');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-save me-1"></i> Update ACH Details';

                        editAchModal.show();
                    } else {
                        showPageNotification(data.message || 'Failed to load ACH details.', 'error');
                    }
                })
                .catch(function() {
                    showPageNotification('Failed to load ACH details. Please try again.', 'error');
                });
        });
    });

    // ── Set Primary ACH ───────────────────────────────────────────────────
    document.querySelectorAll('.set-primary-ach').forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            var achId = this.getAttribute('data-ach-id');

            Swal.fire({
                title: 'Set as Primary?',
                text: 'Set this as your primary ACH payment method?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Set Primary',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (!result.isConfirmed) return;

                fetch('/user/ach-details/' + achId + '/set-primary', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        showPageNotification('Primary ACH updated successfully!', 'success');
                        setTimeout(function() { window.location.reload(); }, 1500);
                    } else {
                        showPageNotification(data.message || 'Failed to update.', 'error');
                    }
                })
                .catch(function() {
                    showPageNotification('Error updating primary ACH.', 'error');
                });
            });
        });
    });

    // ── Delete ACH ────────────────────────────────────────────────────────
    document.querySelectorAll('.delete-ach').forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            var achId = this.getAttribute('data-ach-id');

            Swal.fire({
                title: 'Delete ACH Detail?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (!result.isConfirmed) return;

                fetch('/user/ach-details/' + achId, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        showPageNotification('ACH detail deleted successfully!', 'success');
                        setTimeout(function() { window.location.reload(); }, 1500);
                    } else {
                        showPageNotification(data.message || 'Failed to delete.', 'error');
                    }
                })
                .catch(function() {
                    showPageNotification('Error deleting ACH detail.', 'error');
                });
            });
        });
    });

    /*// ── Edit ACH form submit ──────────────────────────────────────────────
    document.getElementById('editAchForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        var achId    = document.getElementById('edit_ach_id').value;
        var formData = new FormData(this);
        var btn      = document.getElementById('editAchSubmitBtn');
        var msgBox   = document.getElementById('edit-ach-message');

        msgBox.innerHTML = '';
        btn.disabled     = true;
        btn.innerHTML    = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        fetch('/user/ach-details/' + achId, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                editAchModal.hide();
                showPageNotification('ACH details updated successfully!', 'success');
                setTimeout(function() { window.location.reload(); }, 1500);
            } else {
                msgBox.innerHTML = '<div class="alert alert-danger mt-2"><i class="fas fa-exclamation-circle me-2"></i>' + (data.message || 'Failed to update.') + '</div>';
                btn.disabled  = false;
                btn.innerHTML = '<i class="fas fa-save me-1"></i> Update ACH Details';
            }
        })
        .catch(function() {
            msgBox.innerHTML = '<div class="alert alert-danger mt-2"><i class="fas fa-exclamation-circle me-2"></i>Error updating ACH. Please try again.</div>';
            btn.disabled  = false;
            btn.innerHTML = '<i class="fas fa-save me-1"></i> Update ACH Details';
        });
    });*/
    // ── Edit ACH form submit ──────────────────────────────────────────────
    document.getElementById('editAchForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        var achId    = document.getElementById('edit_ach_id').value;
        var formData = new FormData(this);
        var btn      = document.getElementById('editAchSubmitBtn');
        var msgBox   = document.getElementById('edit-ach-message');

        // 🔥 Show confirmation SweetAlert
        Swal.fire({
            title: 'Update ACH Details?',
            html: '<p>Your old ACH account will be <strong>detached</strong> and replaced with the new details.</p>' +
               // '<p class="text-muted small">All future payments will be processed using the updated ACH information.</p>',
              '<p class="text-muted small">This will stop all future payments from your current ACH account. After your current plan expires, you will need to select a plan again to use the new ACH account.</p>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#fd7e14',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-check me-1"></i> Yes, Update',
            cancelButtonText: '<i class="fas fa-times me-1"></i> Cancel'
        }).then(function(result) {
            if (!result.isConfirmed) {
                // User cancelled - do nothing
                return;
            }

            // User confirmed - proceed with update
            msgBox.innerHTML = '';
            btn.disabled     = true;
            btn.innerHTML    = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

            fetch('/user/ach-details/' + achId, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    editAchModal.hide();
                    showPageNotification(data.message || 'ACH details updated successfully!', 'success');
                    setTimeout(function() { window.location.reload(); }, 1500);
                } else {
                    msgBox.innerHTML = '<div class="alert alert-danger mt-2"><i class="fas fa-exclamation-circle me-1"></i>' + (data.message || 'Failed to update.') + '</div>';
                    btn.disabled  = false;
                    btn.innerHTML = '<i class="fas fa-save me-1"></i> Update ACH Details';
                }
            })
            .catch(function() {
                msgBox.innerHTML = '<div class="alert alert-danger mt-2"><i class="fas fa-exclamation-circle me-1"></i>Error updating ACH. Please try again.</div>';
                btn.disabled  = false;
                btn.innerHTML = '<i class="fas fa-save me-1"></i> Update ACH Details';
            });
        });
    });
});
</script>
<script>
function continueLimitedAccess() {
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
            Swal.fire({
                icon: 'success',
                title: 'Limited Access Plan Activated',
                text: 'You are now on Limited Access plan.',
                timer: 2000
            }).then(function() {
                window.location.reload();
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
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