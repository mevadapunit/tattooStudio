@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Artist View')

@section('content')
<style>
    /* Section Styling */
    .section-card {
        background: #f8f9fa;
        border-radius: 8px;
        margin-bottom: 25px;
        border: 1px solid #e0e0e0;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .section-header {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #fff;
        padding: 15px 20px;
        border-bottom: 1px solid #e0e0e0;
        border-radius: 8px 8px 0 0;
    }

    .section-header i {
        font-size: 18px;
        color: #6c757d;
    }

    .section-header h5 {
        margin: 0;
        color: #495057;
        font-weight: 600;
    }

    .section-body {
        padding: 20px;
        background: #fff;
        border-radius: 0 0 8px 8px;
    }

    .form-group {
        margin-bottom: 1.25rem;
    }

    .form-group label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 5px;
        display: block;
    }

    .form-control:disabled {
        background-color: #e9ecef;
        opacity: 0.8;
        cursor: not-allowed;
    }

    .card-header {
        background: #f8f9fa;
        border-bottom: 2px solid #e0e0e0;
        padding: 15px 20px;
    }

    .card-header .d-flex {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-header h4 {
        margin: 0;
    }

    /* ===== FIX: checkbox/radio + label ek line me (inline) ===== */
    .form-check {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }

    .form-check input[type="checkbox"],
    .form-check input[type="radio"] {
        margin: 0;
        flex-shrink: 0;
        position: static; /* bootstrap ka absolute positioning hata diya */
    }

    .form-check label,
    .form-check .form-check-label {
        margin: 0;
        font-weight: 400;
        color: #495057;
        cursor: default;
    }

    /* ===== FIX: sabhi links matterport wale navy blue color me, hover pe clickable feel ===== */
    .section-body a {
        color: #02024b;
        text-decoration: none;
        word-break: break-all;
    }

    .section-body a:hover {
        color: #02024b;
        text-decoration: underline;
        cursor: pointer;
    }
</style>

<div class="row justify-content-center">
    <div class="col-lg-11">
        <div class="card">
            {{-- ===== CARD HEADER ===== --}}
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-user-circle" style="font-size: 22px; color: #007bff;"></i>
                        <h4 class="mb-0">View Artist Detail</h4>
                        <a href="{{ route('public.artists.show', ['username' => $artist->username]) }}"
                            class="badge badge-info ml-2"
                            target="_blank"
                            style="text-decoration: none; color: #fff; transition: all 0.2s;"
                            onmouseover="this.style.opacity='0.8'"
                            onmouseout="this.style.opacity='1'">
                                <i class="fas fa-external-link-alt mr-1"></i> View {{ $artist->name }}'s Public Profile
                            </a>
                    </div>
                    <div>
                      <span class="badge badge-{{ $planColor }} ml-1" title="Current Plan : {{ $planName }}">
                            <i class="fas fa-crown"></i>  {{ $planName ?? 'N/A' }}
                      </span>
                    </div>
                </div>
                @if (Session::has('msg'))
                    <p class="alert alert-info mt-2 mb-0">{{ Session::get('msg') }}</p>
                @endif
            </div>

            <div class="card-body">
                {{-- ==================== ARTIST INFORMATION ==================== --}}
                <div class="section-card mt-2">
                    <div class="section-header">
                        <i class="fas fa-user-edit"></i>
                        <h5>Artist Information</h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Artist Name</label>
                                    <input disabled type="text" class="form-control" value="{{ $artist->name ?? 'N/A' }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Username</label>
                                    <input disabled type="text" class="form-control" value="{{ $artist->username ?? 'N/A'}}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input disabled type="email" class="form-control" value="{{ $artist->email ?? 'N/A'}}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Phone</label>
                                    <input disabled type="text" class="form-control" value="{{ $artist->phone ?? 'N/A' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Years In Trade</label>
                                    <input disabled type="number" class="form-control" value="{{ @$artistData->years_in_trade ?? 'N/A' }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Sign Up Date</label>
                                    <input disabled type="text" class="form-control" value="{{ optional($artistData)?->created_at?->format('m-d-Y') ?? '' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Created By Email</label>
                                    <input disabled type="email" class="form-control" value="{{ @$artist->created_by == 0 ? 'info@tattoome.net' : (@$artist->createdBy->email ?? 'N/A') }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Referred By Email</label>
                                    <input disabled type="email" class="form-control" value="{{ @$artistData->referred_by_email ?? 'N/A' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== SHOP INFORMATION ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-store"></i>
                        <h5>Shop Information</h5>
                    </div>
                    <div class="section-body">
                        <div class="form-group">
                            <label>Main Address</label>
                            <input disabled type="text" class="form-control" value="{{ $artist->address ?? 'N/A' }}">
                        </div>
                        <div class="form-group">
                            <label>Address Line 2</label>
                            <input disabled type="text" class="form-control" value="{{ $artist->address2 ?? 'N/A'}}">
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Country</label>
                                    <input disabled type="text" class="form-control" value="{{ $artist->country ?? 'N/A' }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>State</label>
                                    <input disabled type="text" class="form-control" value="{{ $artist->state ?? 'N/A' }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>City</label>
                                    <input disabled type="text" class="form-control" value="{{ $artist->city ?? 'N/A' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Zip Code</label>
                                    <input disabled type="text" class="form-control" value="{{ $artist->zipcode ?? 'N/A' }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Hourly Rate</label>
                                    <input disabled type="number" class="form-control" value="{{ @$artistData->hourly_rate ?? 'N/A' }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Shop Percentage</label>
                                    <input disabled type="number" class="form-control" value="{{ @$artistData->shop_percentage ?? 'N/A' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>CC Fees</label>
                                    <div>
                                        <div class="form-check">
                                            <input disabled type="radio" name="cc_fees" value="1" {{ @$artistData->cc_fees == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label">1) Credit Card Fees Paid By Shop</label>
                                        </div>
                                        <div class="form-check">
                                            <input disabled type="radio" name="cc_fees" value="2" {{ @$artistData->cc_fees == '2' ? 'checked' : '' }}>
                                            <label class="form-check-label">2) Credit Card Fees Shared Using Current Shop Percentage</label>
                                        </div>
                                        <div class="form-check">
                                            <input disabled type="radio" name="cc_fees" value="3" {{ @$artistData->cc_fees == '3' ? 'checked' : '' }}>
                                            <label class="form-check-label">3) Credit Card Fees Charged to Artist</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Current CC Fees Percent Charged(%)</label>
                                    <input disabled type="number" class="form-control" value="{{ @$artistData->cc_fees_percentage ?? 'N/A'}}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Shop Name</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->shop_name ?? 'N/A' }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Shop Email</label>
                                    <input disabled type="email" class="form-control" value="{{ @$artistData->shop_email ?? 'N/A' }}">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Shop Website URL</label>
                            @if(!empty($artistData->shop_website))
                                <a href="{{ $artistData->shop_website }}" target="_blank" style="display: block; margin-top: 5px;">
                                    {{ $artistData->shop_website ?? 'N/A'}}
                                </a>
                            @else
                                <span>N/A</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ==================== PAYMENT INFORMATION ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-credit-card"></i>
                        <h5>Payment Information</h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Deposit Amount</label>
                                    <input disabled type="number" class="form-control" value="{{ @$artistData->deposit_amount ?? 'N/A' }}">
                                </div>
                                <div class="form-group">
                                    <label>Zelle Email</label>
                                    <input disabled type="email" class="form-control" value="{{ @$artistData->zelle_email ?? 'N/A'}}">
                                </div>
                                <div class="form-group">
                                    <label>Zelle Phone</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->zelle_phone ?? 'N/A'}}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>PayPal Name</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->paypal_name ?: 'N/A' }}">
                                </div>
                                <div class="form-group">
                                    <label>Payment Option</label>
                                    @php
                                        $paymentMethods = @$PaymentMethod ?: [];
                                    @endphp
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('Cash', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">Cash</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('Check', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">Check</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('CC', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">CC</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('Venmo', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">Venmo</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('Zelle', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">Zelle</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('CashApp', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">CashApp</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('Paypal', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">Paypal</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('ApplePay', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">ApplePay</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled class="form-check-input" type="checkbox" {{ in_array('GooglePay', $paymentMethods) ? 'checked' : '' }}>
                                        <label class="form-check-label">GooglePay</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== SPECIALTIES ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-paint-brush"></i>
                        <h5>Specialties</h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Specialty 1</label>
                                    <select disabled name="specialty" class="form-control">
                                        <option value="">Select style</option>
                                        @foreach ($styles as $style)
                                            <option value="{{ $style->id }}" {{ @$artistData->specialty == $style->id ? 'selected' : '' }}>
                                                {{ $style->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Specialty 2</label>
                                    <select disabled name="specialty2" class="form-control">
                                        <option value="">Select style</option>
                                        @foreach ($styles as $style)
                                            <option value="{{ $style->id }}" {{ @$artistData->specialty2 == $style->id ? 'selected' : '' }}>
                                                {{ $style->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Specialty 3</label>
                                    <select disabled name="specialty3" class="form-control">
                                        <option value="">Select style</option>
                                        @foreach ($styles as $style)
                                            <option value="{{ $style->id }}" {{ @$artistData->specialty3 == $style->id ? 'selected' : '' }}>
                                                {{ $style->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Specialty 4</label>
                                    <select disabled name="specialty4" class="form-control">
                                        <option value="">Select style</option>
                                        @foreach ($styles as $style)
                                            <option value="{{ $style->id }}" {{ @$artistData->specialty4 == $style->id ? 'selected' : '' }}>
                                                {{ $style->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Specialty 5</label>
                                    <select disabled name="specialty5" class="form-control">
                                        <option value="">Select style</option>
                                        @foreach ($styles as $style)
                                            <option value="{{ $style->id }}" {{ @$artistData->specialty5 == $style->id ? 'selected' : '' }}>
                                                {{ $style->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== AMENITIES/SERVICES ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-concierge-bell"></i>
                        <h5>Amenities/Services</h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Walk In Welcome</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->walk_in_welcome == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Certified Professionals</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->certified_professionals == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Consultations Available</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->consultation_available == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Parking Available</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->parking == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Air Conditioned</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->air_conditioned == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Water Available</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->water_available == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Coffee Available</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->coffee_available == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Masks Worn</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->mask_worn == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Vaccinated Staff</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->vaccinated_staff == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Wheel Chair Accessible</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->wheel_chair_accessible == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Bike Parking</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->bike_parking == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Wifi Available</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->wifi_available == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Artist of The Year</label>
                                    <input disabled type="text" class="form-control" value="{{ @$artistData->artist_of_the_year == 'yes' ? 'Yes' : 'No' }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Language Spoken</label>
                                    @php
                                        $languageSpoken = @$languageSpoken ?: [];
                                    @endphp
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('English', $languageSpoken) ? 'checked' : '' }}>
                                        <label>English</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Spanish', $languageSpoken) ? 'checked' : '' }}>
                                        <label>Spanish</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('French', $languageSpoken) ? 'checked' : '' }}>
                                        <label>French</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Italian', $languageSpoken) ? 'checked' : '' }}>
                                        <label>Italian</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Chinese', $languageSpoken) ? 'checked' : '' }}>
                                        <label>Chinese</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Farsi', $languageSpoken) ? 'checked' : '' }}>
                                        <label>Farsi</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Other', $languageSpoken) ? 'checked' : '' }}>
                                        <label>Other</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Won't Do</label>
                                    @php
                                        $wontDo = @$wontDo ?: [];
                                    @endphp
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Offensive or Hate Symbols', $wontDo) ? 'checked' : '' }}>
                                        <label>Offensive or Hate Symbols</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Copyrighted Material', $wontDo) ? 'checked' : '' }}>
                                        <label>Copyrighted Material</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Inappropriate Imagery', $wontDo) ? 'checked' : '' }}>
                                        <label>Inappropriate Imagery</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Eyes', $wontDo) ? 'checked' : '' }}>
                                        <label>Eyes</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Genitals', $wontDo) ? 'checked' : '' }}>
                                        <label>Genitals</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Inner Lips', $wontDo) ? 'checked' : '' }}>
                                        <label>Inner Lips</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Armpits', $wontDo) ? 'checked' : '' }}>
                                        <label>Armpits</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Bottom Of Foot', $wontDo) ? 'checked' : '' }}>
                                        <label>Bottom Of Foot</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Palms', $wontDo) ? 'checked' : '' }}>
                                        <label>Palms</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Toes', $wontDo) ? 'checked' : '' }}>
                                        <label>Toes</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Breasts', $wontDo) ? 'checked' : '' }}>
                                        <label>Breasts</label>
                                    </div>
                                    <div class="form-check">
                                        <input disabled type="checkbox" {{ in_array('Gang Symbols', $wontDo) ? 'checked' : '' }}>
                                        <label>Gang Symbols</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== UNIQUE OFFERINGS ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-star"></i>
                        <h5>Unique Offerings</h5>
                    </div>
                    <div class="section-body">
                        @php
                            $uniqueOfferings = @$uniqueOfferings ?: [];
                        @endphp
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Burns', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Burns</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Cover Ups', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Cover Ups</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Free Hand', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Free Hand</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Hand Poke', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Hand Poke</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Mastectomy', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Mastectomy</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Melanated Skin', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Melanated Skin</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Phalloplasty', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Phalloplasty</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Scars', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Scars</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Tebori', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Tebori</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Top Surgery', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Top Surgery</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Vegan Ink', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Vegan Ink</label>
                                </div>
                                <div class="form-check">
                                    <input disabled type="checkbox" {{ in_array('Vitiligo', $uniqueOfferings) ? 'checked' : '' }}>
                                    <label>Vitiligo</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== SOCIAL MEDIA ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-share-alt"></i>
                        <h5>Social Media</h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Instagram Account</label>
                                    @if(!empty($artistData->insta_handle))
                                        <a href="{{ $artistData->insta_handle }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->insta_handle }}
                                        </a>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Facebook Account</label>
                                    @if(!empty($artistData->facebook_handle))
                                        <a href="{{ $artistData->facebook_handle }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->facebook_handle }}
                                        </a>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Twitter Handle</label>
                                    @if(!empty($artistData->twitter_handle))
                                        <a href="{{ $artistData->twitter_handle }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->twitter_handle }}
                                        </a>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>YouTube Handle</label>
                                    @if(!empty($artistData->youtube_handle))
                                        <a href="{{ $artistData->youtube_handle }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->youtube_handle }}
                                        </a>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                       <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Google Map API</label>
                                    @if(!empty($artistData->google_map_api))
                                        <a href="{{ $artistData->google_map_api }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->google_map_api }}
                                        </a>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Yelp API</label>
                                    @if(!empty($artistData->yelp_api))
                                        <a href="{{ $artistData->yelp_api }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->yelp_api }}
                                        </a>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== LICENSES & IMAGES ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-certificate"></i>
                        <h5>Licenses & Images</h5>
                    </div>
                    <div class="section-body">
                        {{-- Bloodborne --}}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bloodborne Pathogen Certification</label>
                                    @php
                                        $blood_borne = $artist->artistData?->blood_borne && Storage::disk('public')->exists('blood_borne/' . $artist->artistData->blood_borne)
                                            ? asset('storage/blood_borne/' . $artist->artistData->blood_borne)
                                            : asset('noimg.png');
                                    @endphp
                                    <img style="height: 82px; width: 82px; display: block; margin-top: 5px;" src="{{ $blood_borne }}" alt="Bloodborne">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>BBP Expiration</label>
                                    <input disabled type="text" class="form-control" value="{{ !empty($artistData->bbp_expiration) ? \Carbon\Carbon::parse($artistData->bbp_expiration)->format('m-d-Y') : 'N/A' }}">
                                </div>
                            </div>
                        </div>

                        {{-- License --}}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tattoo License</label>
                                    @if (!empty($artist->banner_image) && Storage::disk('public')->exists('BannerImage/' . $artist->banner_image))
                                        <img style="height: 82px; width: 82px; display: block; margin-top: 5px;" src="{{ asset('storage/BannerImage/' . $artist->banner_image) }}" alt="License">
                                    @else
                                        <img style="height: 82px; width: 82px; display: block; margin-top: 5px;" src="{{ asset('noimg.png') }}" alt="No Image">
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>License Expiration</label>
                                    <input disabled type="text" class="form-control" value="{{ !empty($artistData->license_expiration) ? \Carbon\Carbon::parse($artistData->license_expiration)->format('m-d-Y') : 'N/A' }}">
                                </div>
                            </div>
                        </div>

                        {{-- Zelle QR & Profile Image --}}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Zelle QR Code</label>
                                    @php
                                        $zelleQrCode = $artist->artistData?->zelle_qr_code && Storage::disk('public')->exists('zelle_qr/' . $artist->artistData->zelle_qr_code)
                                            ? asset('storage/zelle_qr/' . $artist->artistData->zelle_qr_code)
                                            : asset('noimg.png');
                                    @endphp
                                    <img style="height: 82px; width: 82px; display: block; margin-top: 5px;" src="{{ $zelleQrCode }}" alt="Zelle QR">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Profile Image</label>
                                    @if (!empty($artist->profile_image) && Storage::disk('public')->exists('ProfileImage/' . $artist->profile_image))
                                        <img style="height: 82px; width: 82px; display: block; margin-top: 5px;" src="{{ asset('storage/ProfileImage/' . $artist->profile_image) }}" alt="Profile">
                                    @else
                                        <img style="height: 82px; width: 82px; display: block; margin-top: 5px;" src="{{ asset('noimg.png') }}" alt="No Image">
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== VIDEO & VIRTUAL TOUR ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-video"></i>
                        <h5>Video & Virtual Tour</h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Introduction Video</label>
                                    @if(@$artistData->introduction_video_type == 'upload' && !empty(@$artistData->introduction_video))
                                        <video controls style="width: 100%; max-height: 300px; border-radius: 8px; border: 1px solid #ddd; background: #000; margin-top: 5px;">
                                            <source src="{{ asset('storage/IntroductionVideos/'.$artistData->introduction_video) }}">
                                        </video>
                                    @elseif(@$artistData->introduction_video_type == 'link' && !empty(@$artistData->introduction_video))
                                        <a href="{{ $artistData->introduction_video }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->introduction_video }}
                                        </a>
                                    @else
                                        <p class="text-muted" style="margin-top: 5px;">N/A</p>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Matterport/Virtual Tour</label>
                                   @if(!empty($artistData->matterport_virtual_tour))
                                        <a href="{{ $artistData->matterport_virtual_tour }}" target="_blank" style="display: block; margin-top: 5px;">
                                            {{ $artistData->matterport_virtual_tour }}
                                        </a>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== BUSINESS HOURS ==================== --}}
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-clock"></i>
                        <h5>Business Hours</h5>
                    </div>
                    <div class="section-body">
                        @php
                            $days = [
                                'sunday' => 'Sunday',
                                'monday' => 'Monday',
                                'tuesday' => 'Tuesday',
                                'wednesday' => 'Wednesday',
                                'thrusday' => 'Thursday',
                                'friday' => 'Friday',
                                'saterday' => 'Saturday'
                            ];
                        @endphp
                        @foreach($days as $key => $label)
                            <div class="row mb-2">
                                <div class="col-md-2">
                                    <label>{{ $label }}</label>
                                </div>
                                <div class="col-md-3">
                                    <input disabled type="time" class="form-control" value="{{ date('H:i', strtotime(@$artist->timeData?->{$key.'_from'})) }}">
                                </div>
                                <div class="col-md-3">
                                    <input disabled type="time" class="form-control" value="{{ date('H:i', strtotime(@$artist->timeData?->{$key.'_to'})) }}">
                                </div>
                                <div class="col-md-2">
                                    <input disabled type="checkbox" {{ @$artist->timeData?->{$key.'_from'} == '00:00' && @$artist->timeData?->{$key.'_to'} == '00:00' ? 'checked' : '' }}>
                                    <label class="ml-1">Close</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
               <div style="text-align: right;">
                    <p class="text-muted" style="font-size: 13px; margin-top: 0;">
                        <i class="ri-calendar-2-line me-1"></i>
                        Created On : {{ \Carbon\Carbon::parse($artist->created_at)->format('d M Y') }}
                    </p>
                </div>
                {{-- ===== BACK BUTTON ===== --}}
                <button type="button" class="btn btn-primary" onclick="window.history.back();">
                    <i class="fas fa-arrow-left"></i> Back
                </button>

            </div>
        </div>
    </div>
</div>
@endsection