{{-- resources/views/admin/artist/edit.blade.php --}}
@extends('admin.layout.main')
 @php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
    @endphp

    @section('title', $role . ' | Artists - Edit')
@section('style')
<style>
#submitProfileUpdate:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}
.btn-loading .fa-spinner {
    margin-right: 6px;
}

.scroll-arrow {
    position: fixed;
    right: 30px;
    bottom: 30px;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #6c757d, #495057);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: white;
    font-size: 20px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    z-index: 999;
    opacity: 0.2;
}

.scroll-arrow:hover {
    background: linear-gradient(135deg, #495057, #343a40);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
    opacity: 1;
}
</style>
@endsection

@section('content')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<div class="row justify-content-center">
    <div class="col-lg-11">
        <div class="card">
            <div class="card-title text-center">
                @php
                    $role = Auth::guard('admins')->check()
                        ? 'Admin'
                        : (Auth::guard('artists')->check()
                            ? 'Artist'
                            : (Auth::guard('sales')->check()
                                ? 'Sales'
                                : 'Guest'));
                @endphp
                <h4>
                    {{ $role == 'Artist' ? 'Edit Profile' : 'Edit Artist Details' }}
                </h4>
                @if (Session::has('msg'))
                <p class="alert alert-info">{{ Session::get('msg') }}</p>
                @endif
            </div>

            <div class="card-body">
                <div class="basic-form">

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @if (Auth::guard('artists')->check())
                    <form action="{{ route('artists.profileUpdate', encrypt($artist->id)) }}" id="artistProfileUpdate"
                        method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @else
                        <form action="{{ route('artists.update', encrypt($artist->id)) }}" id="artistProfileUpdate"
                            method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            @endif

                            <!-- ==================== ARTIST INFORMATION SECTION ==================== -->
                            <div class="section-card">
                             <div class="section-header d-flex align-items-center justify-content-between flex-wrap">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-user-edit"></i>
                                    <h5 class="mb-0 ml-2">Artist Information</h5>
                                    @if(Auth::guard('artists')->check() && Auth::guard('artists')->user()->id == $artist->id)
                                        <a href="{{ route('public.artists.show', ['username' => $artist->username]) }}"
                                            class="badge badge-primary ml-2"
                                            target="_blank"
                                            title="View your Public Profile"
                                            style="text-decoration: none; color: #fff; padding: 5px 12px; border-radius: 4px; font-size: 12px; transition: all 0.2s;"
                                            onmouseover="this.style.opacity='0.8'"
                                            onmouseout="this.style.opacity='1'">
                                            <i class="fas fa-external-link-alt mr-1" style="color: #fff;"></i> View Your Public Profile
                                        </a>
                                    @endif
                                </div>
                                <div>
                                    @if(Auth::guard('artists')->check() && Auth::guard('artists')->user()->id == $artist->id)
                                    <span class="badge badge-{{ $planColor }} ml-1" title="Current Plan : {{ $planName }}" style="color: #fff;">
                                        <i class="fas fa-crown" style="color: #fff;"></i> {{ $planName ?? 'N/A' }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                                <div class="section-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Artist Name<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" placeholder="Enter artist name" name="name" value="{{ $artist->name }}" readonly>
                                                @error('name')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                             <div class="form-group">
                                                <label>Email <span class="text-danger">*</span></label>
                                                <input type="email" class="form-control" id="email" placeholder="Enter email" name="email" value="{{ $artist->email }}" readonly>
                                                @error('email')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>

                                            <div class="form-group">
                                                <label>Years In Trade</label><span class="text-danger">*</span>
                                                <input type="number" class="form-control" id="years_in_trade" placeholder="Enter years in trade" name="years_in_trade" value="{{ @$artistData->years_in_trade }}">
                                                @error('years_in_trade')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Sign Up Date</label>
                                                <input type="text" name="sign_up_date" class="form-control flatpickr" value="{{ optional($artistData)?->created_at?->format('m-d-Y') ?? '' }}" readonly>
                                                @error('sign_up_date')
                                                <span class="text-danger" role="alert"><strong>{{ $message }}</strong></span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Username<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="username"  placeholder="Enter username" name="username" value="{{ $artist->username }}" readonly>
                                                @error('username')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Phone <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="phone" placeholder="Enter phone number" name="phone" value="{{ $artist->phone }}" minlength="10">
                                                @error('phone')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Profile Image</label>
                                                <input type="file" accept=".png, .jpg, .jpeg" class="form-control" name="profile_image">
                                                @php
                                                    $profileImage = $artist->profile_image && Storage::disk('public')->exists('ProfileImage/' . $artist->profile_image)
                                                        ? asset('storage/ProfileImage/' . $artist->profile_image)
                                                        : asset('noimg.png');
                                                @endphp
                                                <img style="height: 82px; width: 82px; margin-top: 10px;" src="{{ $profileImage }}" alt="Profile Image">
                                                @error('profile_image')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>{{ @$artist->created_by == 0 ? 'Admin' : 'Sales Person' }} Email</label><span class="text-danger">*</span>
                                                <input type="email" class="form-control"
                                                    value="{{ @$artist->created_by == 0 ? 'info@tattoome.net' : @$artist->createdBy->email }}" readonly>
                                                @error('shop_email')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Referred By Email</label><span class="text-danger">*</span>
                                                <input type="email" class="form-control" id="referred_by_email" name="referred_by_email" value="{{ old('referred_by_email', $referredByEmail) }}" readonly>
                                                @error('referred_by_email')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== SHOP INFORMATION SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-store"></i>
                                    <h5>Shop Information</h5>
                                </div>
                                <div class="section-body">
                                    <div class="form-group">
                                        <label>Main Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" placeholder="Enter address" name="address" value="{{ $artist->address }}" id="autocomplete">
                                        <input type="hidden" name="latitude" id="latitude" value="{{ @$artist->latitude }}">
                                        <input type="hidden" name="longitude" id="longitude" value="{{ @$artist->longitude }}">
                                        @error('address')
                                        <span class="text-danger" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                        @enderror
                                    </div>
                                    <div class="form-group">
                                        <label>Address Line 2</label>
                                        <input type="text" class="form-control" placeholder="Enter additional address details like premises, apartment no etc." name="address2" value="{{ $artist->address2 }}">
                                        @error('address2')
                                        <span class="text-danger" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                        @enderror
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Country</label><span class="text-danger">*</span>
                                                <input type="text" class="form-control" id="country" placeholder="Enter country" name="country" value="{{ $artist->country }}" readonly>
                                                @error('country')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>State</label><span class="text-danger">*</span>
                                                <input type="text" class="form-control" id="state" placeholder="Enter state" name="state" value="{{ $artist->state }}">
                                                @error('state')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>City</label><span class="text-danger">*</span>
                                                <input type="text" class="form-control" id="city" placeholder="Enter city" name="city" value="{{ $artist->city }}">
                                                @error('city')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Zip Code</label><span class="text-danger">*</span>
                                                <input type="text" class="form-control" id="zipcode" placeholder="Enter zipcode" name="zipcode" value="{{ $artist->zipcode }}">
                                                @error('zipcode')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Hourly Rate</label><span class="text-danger">*</span>
                                                <input type="number" class="form-control" id="hourly_rate" placeholder="enter hourly rate" name="hourly_rate" value="{{ @$artistData->hourly_rate }}">
                                                @error('hourly_rate')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <label>CC Fees<span class="text-danger">*</span></label>
                                            <div class="form-group">
                                                <input type="radio" name="cc_fees" value="1" id="ccOption1" {{ @$artistData->cc_fees == '1' ? 'checked' : '' }}>
                                                <label> 1) Credit Card Fees Paid By Shop</label><br>
                                                <input type="radio" name="cc_fees" value="2" id="ccOption2" {{ @$artistData->cc_fees == '2' ? 'checked' : '' }}>
                                                <label> 2) Credit Card Fees Shared Using Current Shop Percentage</label><br>
                                                <input type="radio" name="cc_fees" value="3" id="ccOption3" {{ @$artistData->cc_fees == '3' ? 'checked' : '' }}>
                                                <label> 3) Credit Card Fees Charged to Artist</label>
                                                @error('cc_fees')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Shop Percentage</label><span class="text-danger">*</span>
                                                <input type="number" class="form-control" id="shop_percentage" placeholder="Enter shop percentage" name="shop_percentage" value="{{ @$artistData->shop_percentage }}">
                                                @error('shop_percentage')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Current CC Fees Percent Charged(%)<span class="text-danger">*</span></label>
                                                <div class="form-group">
                                                    <input type="number" step="0.01" class="form-control" id="cc_fees_percentage" placeholder="Enter current cc fees percent charged" name="cc_fees_percentage" value="{{ @$artistData->cc_fees_percentage }}">
                                                    @error('cc_fees_percentage')
                                                    <span class="text-danger" role="alert">
                                                        <strong>{{ $message }}</strong>
                                                    </span>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                         <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Shop Name</label>
                                                <input type="text" class="form-control" id="shop_name" placeholder="Enter shop name" name="shop_name" value="{{ @$artistData->shop_name }}"  id="shop_name">
                                                <input type="hidden" name="shop_latitude" id="shop_latitude" value="{{ old('shop_latitude') }}">
                                                <input type="hidden" name="shop_longitude" id="shop_longitude" value="{{ old('shop_longitude') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Shop/Studio Email</label>
                                                <input type="email" class="form-control" id="shop_email" placeholder="Enter shop/studio email" name="shop_email" value="{{ @$artistData->shop_email }}">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Studio Admin Password</label>
                                                <div style="position: relative;">
                                                    <input type="password" class="form-control" id="shop_password" name="shop_password"
                                                        autocomplete="new-password" style="padding-right: 40px;"
                                                        placeholder="{{ !empty(@$artistData->shop_password) ? 'Password is set - leave blank to keep it' : 'Set a password for your Studio Admin' }}">
                                                    <i class="fa fa-eye" id="toggleShopPassword" title="Show / hide"
                                                        style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #999;"></i>
                                                </div>
                                                <small class="form-text text-muted">
                                                    Your studio admin / receptionist signs in with the Shop/Studio Email and this password
                                                    (Login &rarr; Studio Admin Login). They can only see Dashboard, Walk In and Appointments.
                                                    @if (!empty(@$artistData->shop_password))
                                                        <span class="text-success"><i class="fa fa-check"></i> Studio Admin access is active.</span>
                                                    @endif
                                                </small>
                                                @error('shop_password')
                                                    <span class="text-danger" role="alert"><strong>{{ $message }}</strong></span>
                                                @enderror
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Shop Website</label>
                                                <input type="text" class="form-control" id="shop_website" placeholder="https://yourshopwebsite.com" name="shop_website" value="{{ @$artistData->shop_website }}" required>
                                                @error('shop_website')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== PAYMENT INFORMATION SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-credit-card"></i>
                                    <h5>Payment Information</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="deposit_amount">Deposit Amount<span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="deposit_amount" placeholder="Enter deposit amount" name="deposit_amount" value="{{ @$artistData->deposit_amount }}" required>
                                                @error('deposit_amount')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>

                                            <div class="form-group">
                                                <label>Zelle Email</label>
                                                <input type="email" class="form-control" id="zelle_email" placeholder="Enter zelle email" name="zelle_email" value="{{ @$artistData->zelle_email }}">
                                                @error('zelle_email')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Zelle Phone</label>
                                                <input type="text" class="form-control" id="zelle_phone" placeholder="Enter zelle phone" name="zelle_phone" value="{{ @$artistData->zelle_phone }}">
                                                @error('zelle_phone')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Zelle QR Code</label>
                                                <input type="file" accept=".png, .jpg, .jpeg" class="form-control" id="zelle_qr_code" name="zelle_qr_code" value="{{ old('zelle_qr_code', optional($artist->artistData)->zelle_qr_code) }}">
                                                @php
                                                    $zelleQrCode = $artist->artistData?->zelle_qr_code && Storage::disk('public')->exists('zelle_qr/' . $artist->artistData->zelle_qr_code)
                                                        ? asset('storage/zelle_qr/' . $artist->artistData->zelle_qr_code)
                                                        : asset('noimg.png');
                                                @endphp
                                                <img src="{{ $zelleQrCode }}" alt="Zelle QR Code" width="150"> <br>
                                                @error('zelle_qr_code')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>PayPal Name</label>
                                                <input type="text" class="form-control" id="paypal_name" placeholder="Enter paypal name" name="paypal_name" value="{{ @$artistData->paypal_name }}">
                                                @error('paypal_name')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Payment Option</label><span class="text-danger">*</span>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Cash" id="Cash" {{ in_array('Cash', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Cash">Cash</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Check" id="Check" {{ in_array('Check', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Check">Check</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="CC" id="CC" {{ in_array('CC', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="CC">CC</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Venmo" id="Venmo" {{ in_array('Venmo', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Venmo">Venmo</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Zelle" id="Zelle" {{ in_array('Zelle', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Zelle">Zelle</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="CashApp" id="CashApp" {{ in_array('CashApp', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="CashApp">CashApp</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Paypal" id="Paypal" {{ in_array('Paypal', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Paypal">Paypal</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="ApplePay" id="ApplePay" {{ in_array('ApplePay', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="ApplePay">ApplePay</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="GooglePay" id="GooglePay" {{ in_array('GooglePay', @$PaymentMethod) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="GooglePay">GooglePay</label>
                                                </div>
                                                @error('payment_method')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                          <!-- ==================== SPECIALTIES SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-paint-brush"></i>
                                    <h5>Specialties</h5>
                                </div>
                                <div class="section-body">
                                    <!-- Error container for duplicate validation -->
                                    <div id="specialty-error-container"></div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Speciality 1<span class="text-danger">*</span></label>
                                                <select name="specialty" class="form-control specialty-select" value="{{ old('specialty') }}">
                                                    <option value="">select style</option>
                                                    @foreach ($styles as $style)
                                                    <option value="{{ $style->id }}" {{ @$artistData->specialty == $style->id ? 'selected' : '' }}>
                                                        {{ $style->title }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                @error('specialty')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Specialty 2</label>
                                                <select name="specialty2" class="form-control specialty-select">
                                                    <option value="">Select style</option>
                                                    @foreach ($styles as $style)
                                                    <option value="{{ $style->id }}" {{ @$artistData->specialty2 == $style->id ? 'selected' : '' }}>
                                                        {{ $style->title }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                @error('specialty2')
                                                <span class="text-danger" role="alert"><strong>{{ $message }}</strong></span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Specialty 3</label>
                                                <select name="specialty3" class="form-control specialty-select">
                                                    <option value="">Select style</option>
                                                    @foreach ($styles as $style)
                                                    <option value="{{ $style->id }}" {{ @$artistData->specialty3 == $style->id ? 'selected' : '' }}>
                                                        {{ $style->title }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                @error('specialty3')
                                                <span class="text-danger" role="alert"><strong>{{ $message }}</strong></span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Specialty 4</label>
                                                <select name="specialty4" class="form-control specialty-select">
                                                    <option value="">Select style</option>
                                                    @foreach ($styles as $style)
                                                    <option value="{{ $style->id }}" {{ @$artistData->specialty4 == $style->id ? 'selected' : '' }}>
                                                        {{ $style->title }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                @error('specialty4')
                                                <span class="text-danger" role="alert"><strong>{{ $message }}</strong></span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Specialty 5</label>
                                                <select name="specialty5" class="form-control specialty-select">
                                                    <option value="">Select style</option>
                                                    @foreach ($styles as $style)
                                                    <option value="{{ $style->id }}" {{ @$artistData->specialty5 == $style->id ? 'selected' : '' }}>
                                                        {{ $style->title }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                @error('specialty5')
                                                <span class="text-danger" role="alert"><strong>{{ $message }}</strong></span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-muted small mt-2">
                                        <i class="fas fa-info-circle"></i> Once a specialty is selected, it will be disabled in other dropdowns to prevent duplicates.
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== AMENITIES/SERVICES SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-concierge-bell"></i>
                                    <h5>Amenities/Services</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Walk in Welcome<span class="text-danger">*</span></label>
                                                <select name="walk_in_welcome" class="form-control">
                                                    <option disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->walk_in_welcome == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->walk_in_welcome == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('walk_in_welcome')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>



                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Certified Professionals<span class="text-danger">*</span></label>
                                                <select name="certified_professionals" class="form-control" value="{{ old('certified_professionals') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->certified_professionals == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->certified_professionals == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('certified_professionals')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Consultations Available<span class="text-danger">*</span></label>
                                                <select name="consultation_available" class="form-control" value="{{ old('consultation_available') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->consultation_available == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->consultation_available == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('consultation_available')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>



                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Parking Available</label><span class="text-danger">*</span>
                                                <select name="parking" class="form-control" value="{{ old('parking') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->parking == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->parking == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('parking')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Air Conditioned</label><span class="text-danger">*</span>
                                                <select name="air_conditioned" class="form-control" value="{{ old('air_conditioned') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->air_conditioned == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->air_conditioned == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('air_conditioned')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Water Available</label><span class="text-danger">*</span>
                                                <select name="water_available" class="form-control" value="{{ old('certified_professionals') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->water_available == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->water_available == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('water_available')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Coffee Available</label><span class="text-danger">*</span>
                                                <select name="coffee_available" class="form-control" value="{{ old('coffee_available') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->coffee_available == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->coffee_available == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('coffee_available')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>



                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Masks Worn</label><span class="text-danger">*</span>
                                                <select name="mask_worn" class="form-control" value="{{ old('mask_worn') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->mask_worn == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->mask_worn == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('mask_worn')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Vaccinated Staff</label><span class="text-danger">*</span>
                                                <select name="vaccinated_staff" class="form-control" value="{{ old('vaccinated_staff') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->vaccinated_staff == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->vaccinated_staff == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('vaccinated_staff')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Wheel Chair Accessible</label><span class="text-danger">*</span>
                                                <select name="wheel_chair_accessible" class="form-control" value="{{ old('mask_worn') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->wheel_chair_accessible == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->wheel_chair_accessible == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('wheel_chair_accessible')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Bike Parking</label><span class="text-danger">*</span>
                                                <select name="bike_parking" class="form-control" value="{{ old('bike_parking') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->bike_parking == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->bike_parking == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('bike_parking')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>



                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Wifi Available</label><span class="text-danger">*</span>
                                                <select name="wifi_available" class="form-control" value="{{ old('wifi_available') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->wifi_available == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->wifi_available == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('wifi_available')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Artist of The Year</label><span class="text-danger">*</span>
                                                <select name="artist_of_the_year" class="form-control" value="{{ old('artist_of_the_year') }}">
                                                    <option selected disabled>Select option</option>
                                                    <option value="yes" {{ @$artistData->artist_of_the_year == 'yes' ? 'selected' : '' }}>Yes</option>
                                                    <option value="no" {{ @$artistData->artist_of_the_year == 'no' ? 'selected' : '' }}>No</option>
                                                </select>
                                                @error('artist_of_the_year')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Language Spoken</label><span class="text-danger">*</span>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="English" id="English" {{ in_array('English', @$languageSpoken) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="English">English</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Spanish" id="Spanish" {{ in_array('Spanish', @$languageSpoken) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Spanish">Spanish</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="French" id="French" {{ in_array('French', @$languageSpoken) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="French">French</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Italian" id="Italian" {{ in_array('Italian', @$languageSpoken) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Italian">Italian</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Chinese" id="Chinese" {{ in_array('Chinese', @$languageSpoken) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Chinese">Chinese</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Farsi" id="Farsi" {{ in_array('Farsi', @$languageSpoken) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Farsi">Farsi</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Other" id="Other" {{ in_array('Other', @$languageSpoken) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Other">Other</label>
                                                </div>
                                                @error('language_spoken')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Won't Do</label>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Offensive or Hate Symbols" id="OffensiveHateSymbols" {{ in_array('Offensive or Hate Symbols', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="OffensiveHateSymbols">Offensive or Hate Symbols</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Copyrighted Material" id="CopyrightedMaterial" {{ in_array('Copyrighted Material', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="CopyrightedMaterial">Copyrighted Material</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Inappropriate Imagery" id="InappropriateImagery" {{ in_array('Inappropriate Imagery', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="InappropriateImagery">Inappropriate Imagery</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Eyes" id="Eyes" {{ in_array('Eyes', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Eyes">Eyes</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Genitals" id="Genitals" {{ in_array('Genitals', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Genitals">Genitals</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Inner Lips" id="InnerLips" {{ in_array('Inner Lips', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="InnerLips">Inner Lips</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Armpits" id="Armpits" {{ in_array('Armpits', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Armpits">Armpits</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Bottom Of Foot" id="BottomOfFoot" {{ in_array('Bottom Of Foot', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="BottomOfFoot">Bottom Of Foot</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Palms" id="Palms" {{ in_array('Palms', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Palms">Palms</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Toes" id="Toes" {{ in_array('Toes', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Toes">Toes</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Breasts" id="Breasts" {{ in_array('Breasts', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Breasts">Breasts</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Gang Symbols" id="GangSymbols" {{ in_array('Gang Symbols', @$wontDo) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="GangSymbols">Gang Symbols</label>
                                                </div>
                                                @error('wont_do')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== UNIQUE OFFERINGS SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-star"></i>
                                    <h5>Unique Offerings</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Burns" id="Burns"
                                                        {{ in_array('Burns', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Burns">
                                                        Burns
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Cover Ups" id="Cover Ups"
                                                        {{ in_array('Cover Ups', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Cover Ups">
                                                        Cover Ups
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Free Hand" id="Free Hand"
                                                        {{ in_array('Free Hand', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Free Hand">
                                                        Free Hand
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Hand Poke" id="Hand Poke"
                                                        {{ in_array('Hand Poke', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Hand Poke">
                                                        Hand Poke
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Mastectomy" id="Mastectomy"
                                                        {{ in_array('Mastectomy', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Mastectomy">
                                                        Mastectomy
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Melanated Skin" id="Melanated Skin"
                                                        {{ in_array('Melanated Skin', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Melanated Skin">
                                                        Melanated Skin
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Phalloplasty" id="Phalloplasty"
                                                        {{ in_array('Phalloplasty', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Phalloplasty">
                                                        Phalloplasty
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Scars" id="Scars"
                                                        {{ in_array('Scars', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Scars">
                                                        Scars
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Tebori" id="Tebori"
                                                        {{ in_array('Tebori', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Tebori">
                                                        Tebori (Hand Poked)
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Top Surgery" id="Top Surgery"
                                                        {{ in_array('Top Surgery', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Top Surgery">
                                                        Top Surgery
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Vegan Ink" id="Vegan Ink"
                                                        {{ in_array('Vegan Ink', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Vegan Ink">
                                                        Vegan Ink
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Vitiligo" id="Vitiligo"
                                                        {{ in_array('Vitiligo', @$uniqueOfferings) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="Vitiligo">
                                                        Vitiligo (skin condiition)
                                                    </label>
                                                </div>
                                                @error('unique_offerings')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== SOCIAL MEDIA SECTION ==================== -->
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
                                                <input type="url" class="form-control" id="insta_handle" placeholder="https://instagram.com/yourusername" name="insta_handle" value="{{ @$artistData->insta_handle }}">
                                                @error('insta_handle')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Facebook Account</label>
                                                <input type="url" class="form-control" id="facebook_handle" placeholder="https://facebook.com/yourusername" name="facebook_handle" value="{{ @$artistData->facebook_handle }}">
                                                @error('facebook_handle')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>YouTube Account</label>
                                                <input type="url" class="form-control" id="youtube_handle" placeholder="https://youtube.com/@yourchannel" name="youtube_handle" value="{{ @$artistData->youtube_handle }}">
                                                @error('youtube_handle')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>X - Twitter</label>
                                                <input type="url" class="form-control" id="twitter_handle" placeholder="https://x.com/yourusername" name="twitter_handle" value="{{ @$artistData->twitter_handle }}">
                                                @error('twitter_handle')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Google Map API</label>
                                                <input type="text" class="form-control" id="google_map_api" placeholder="https://maps.google.com/?cid=1234567890123456789" name="google_map_api" value="{{ @$artistData->google_map_api }}">
                                                @error('google_map_api')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Yelp API</label>
                                                <input type="text" class="form-control" id="yelp_api" placeholder="https://www.yelp.com/biz/your-yelp-id" name="yelp_api" value="{{ @$artistData->yelp_api }}">
                                                @error('yelp_api')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>
                                                    Introduction Video
                                                    <span style="color: #02024b; font-weight: 500;">(Premium or Higher)</span>
                                                </label>
                                                <div class="form-group">
                                                    <input type="radio" name="introduction_video_type" value="upload" id="introOption1" {{ @$artistData->introduction_video_type == 'upload' ? 'checked' : '' }}>
                                                    <label for="introOption1"><strong>UPLOAD FILE</strong> (videos)</label><br>
                                                    <input type="radio" name="introduction_video_type" value="link" id="introOption2" {{ @$artistData->introduction_video_type == 'link' ? 'checked' : '' }}>
                                                    <label for="introOption2"><strong>ANY LINK/IFRAME</strong> (YouTube video, etc.)</label>
                                                    @error('introduction_video_type')
                                                    <span class="text-danger" role="alert">
                                                        <strong>{{ $message }}</strong>
                                                    </span>
                                                    @enderror
                                                </div>

                                                   <div class="form-group" id="introVideoUploadGroup" style="{{ old('introduction_video_type', @$artistData->introduction_video_type) == 'upload' ? '' : 'display:none' }}">
                                                        <label>Upload Video File (MP4, MOV, AVI, WMV, Max 50MB)</label>
                                                        <input type="file" accept=".mp4,.mov,.avi,.wmv,.mpeg,.webm" class="form-control" name="introduction_video_file" id="introduction_video_file" onchange="previewVideo(this)">
                                                        @error('introduction_video_file')<span class="text-danger">{{ $message }}</span>@enderror

                                                        <input type="hidden" name="remove_introduction_video" id="remove_introduction_video" value="0">

                                                        @php
                                                            $existingVideo = !empty(@$artistData->introduction_video) && @$artistData->introduction_video_type == 'upload'
                                                                ? asset('storage/IntroductionVideos/'.$artistData->introduction_video)
                                                                : null;
                                                        @endphp

                                                        <div id="videoPreviewContainer" style="margin-top: 15px; display: {{ $existingVideo ? 'block' : 'none' }};">
                                                            <video id="videoPreview" controls style="max-width: 100%; max-height: 300px; border-radius: 8px; border: 1px solid #ddd; background: #000;">
                                                                <source id="videoSource" src="{{ $existingVideo }}">
                                                                Your browser does not support the video tag.
                                                            </video>
                                                            @if($existingVideo)
                                                                <small class="form-text text-muted d-block mt-1">Current: {{ basename($artistData->introduction_video) }}</small>
                                                            @endif
                                                            <button type="button" onclick="removeVideo()" class="btn btn-danger btn-sm mt-2">Remove Video</button>
                                                        </div>
                                                    </div>

                                                <div class="form-group" id="introVideoLinkGroup" style="{{ @$artistData->introduction_video_type == 'link' ? '' : 'display:none' }}">
                                                    <label>Video Link / Embed Code</label>
                                                    @if(!empty(@$artistData->introduction_video) && @$artistData->introduction_video_type == 'link')
                                                        <textarea class="form-control" name="introduction_video" rows="3" placeholder="Paste any video URL or iframe embed code...">{{ @$artistData->introduction_video }}</textarea>
                                                    @else
                                                        <textarea class="form-control" name="introduction_video" rows="3" placeholder="Paste any video URL or iframe embed code..."></textarea>
                                                    @endif

                                                    <small class="form-text text-muted">For YouTube: Paste the full embed iframe code or just the URL</small>
                                                    @error('introduction_video')
                                                    <span class="text-danger">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Matterport/Virtual Tour <span style="color: #02024b; font-weight: 500;">(Premium or Higher)</span></label>
                                                <textarea class="form-control" name="matterport_virtual_tour" rows="3" placeholder="https://my.matterport.com/show/?m=YOUR_MODEL_ID">{{ @$artistData->matterport_virtual_tour }}</textarea>
                                                @error('matterport_virtual_tour')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== LICENSES SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-certificate"></i>
                                    <h5>Licenses</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bloodborne Pathogen Certification</label>
                                               <input type="file" class="form-control" accept=".png, .jpg, .jpeg, .pdf" id="blood_borne" name="blood_borne">
                                               @php
                                                    $blood_borne = $artist->artistData?->blood_borne && Storage::disk('public')->exists('blood_borne/' . $artist->artistData->blood_borne)
                                                        ? asset('storage/blood_borne/' . $artist->artistData->blood_borne)
                                                        : asset('noimg.png');
                                                @endphp
                                                <img src="{{ $blood_borne }}" alt="Bloodborne Certification" width="150"> <br>
                                                @error('blood_borne')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>BBP Expires On (MM-DD-YYYY)</label>
                                                <input type="text" class="form-control flatpickr" name="bbp_expiration_display" id="bbp_expiration" placeholder="Select expiration date" value="{{ !empty($artistData->bbp_expiration) ? \Carbon\Carbon::parse($artistData->bbp_expiration)->format('m-d-Y') : '' }}">
                                                <input type="hidden" name="bbp_expiration" id="bbp_expiration_hidden" value="{{ !empty($artistData->bbp_expiration) ? \Carbon\Carbon::parse($artistData->bbp_expiration)->format('m-d-Y') : '' }}">
                                                <small class="form-text text-muted">Required if Bloodborne Pathogen Certification is uploaded. Auto-filled from image if possible.</small>
                                                @error('bbp_expiration')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Tattoo License</label>
                                                <input type="file" class="form-control" accept=".png, .jpg, .jpeg, .pdf" name="banner_image" value="{{ old('banner_image') }}">
                                                @php
                                                    $shopImage = $artist->banner_image && Storage::disk('public')->exists('BannerImage/' . $artist->banner_image)
                                                        ? asset('storage/BannerImage/' . $artist->banner_image)
                                                        : asset('noimg.png');
                                                @endphp
                                                <img style="height: 82px; width: 82px; margin-top: 10px;" src="{{ $shopImage }}" alt="Tattoo License">
                                                @error('banner_image')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>License Expiration Date</label>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <select name="license_expiration_month_display" class="form-control" id="license_expiration_month">
                                                            <option value="">Month</option>
                                                            <option value="01" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '01' ? 'selected' : '' }}>January</option>
                                                            <option value="02" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '02' ? 'selected' : '' }}>February</option>
                                                            <option value="03" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '03' ? 'selected' : '' }}>March</option>
                                                            <option value="04" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '04' ? 'selected' : '' }}>April</option>
                                                            <option value="05" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '05' ? 'selected' : '' }}>May</option>
                                                            <option value="06" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '06' ? 'selected' : '' }}>June</option>
                                                            <option value="07" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '07' ? 'selected' : '' }}>July</option>
                                                            <option value="08" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '08' ? 'selected' : '' }}>August</option>
                                                            <option value="09" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '09' ? 'selected' : '' }}>September</option>
                                                            <option value="10" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '10' ? 'selected' : '' }}>October</option>
                                                            <option value="11" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '11' ? 'selected' : '' }}>November</option>
                                                            <option value="12" {{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') == '12' ? 'selected' : '' }}>December</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <select name="license_expiration_year_display" class="form-control" id="license_expiration_year">
                                                            <option value="">Year</option>
                                                            @for($y = date('Y'); $y <= date('Y') + 10; $y++)
                                                                <option value="{{ $y }}" {{ (isset($artistData) && $artistData->license_expiration ? date('Y', strtotime($artistData->license_expiration)) : '') == $y ? 'selected' : '' }}>{{ $y }}</option>
                                                            @endfor
                                                        </select>
                                                    </div>
                                                </div>
                                                <input type="hidden" name="license_expiration_month" id="license_expiration_month_hidden" value="{{ (isset($artistData) && $artistData->license_expiration ? date('m', strtotime($artistData->license_expiration)) : '') }}">
                                                <input type="hidden" name="license_expiration_year" id="license_expiration_year_hidden" value="{{ (isset($artistData) && $artistData->license_expiration ? date('Y', strtotime($artistData->license_expiration)) : '') }}">
                                                <input type="hidden" name="license_expiration" id="license_expiration_hidden" value="{{ @$artistData->license_expiration ? \Carbon\Carbon::parse(@$artistData->license_expiration)->format('Y-m-d') : old('license_expiration') }}">
                                                <small class="form-text text-muted">Auto-filled from image if possible.</small>
                                                @error('license_expiration')
                                                <span class="text-danger" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== BUSINESS HOURS SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-clock"></i>
                                    <h5>Business Hours</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row" id="profileHours">
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2"><label>Sunday Time</label></div>
                                                <div class="col-md-3">
                                                    <input type="time" name="sunday_from" value="{{ date('H:i', strtotime(@$artist->timeData?->sunday_from)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="sunday_to" value="{{ date('H:i', strtotime(@$artist->timeData?->sunday_to)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="sunday_close" id="check1" {{ @$artist->timeData?->sunday_from == '00:00' && @$artist->timeData?->sunday_to == '00:00' ? 'checked' : '' }}>
                                                    <label class="form-check-label">Close</label>
                                                </div>
                                             </div>
                                         </div>
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2"><label>Monday Time</label></div>
                                                <div class="col-md-3">
                                                    <input type="time" name="monday_from" value="{{ date('H:i', strtotime(@$artist->timeData?->monday_from)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="monday_to" value="{{ date('H:i', strtotime(@$artist->timeData->monday_to)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="monday_close" id="check2" {{ @$artist->timeData?->monday_from == '00:00' && @$artist->timeData->monday_to == '00:00' ? 'checked' : '' }}>
                                                    <label class="form-check-label">Close</label>
                                                </div>
                                            </div>
                                         </div>
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2"><label>Tuesday Time</label></div>
                                                <div class="col-md-3">
                                                    <input type="time" name="tuesday_from" value="{{ date('H:i', strtotime($artist->timeData?->tuesday_from)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="tuesday_to" value="{{ date('H:i', strtotime($artist->timeData?->tuesday_to)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="tuesday_close" id="check3" {{ $artist->timeData?->tuesday_from == '00:00' && $artist->timeData?->tuesday_to == '00:00' ? 'checked' : '' }}>
                                                    <label class="form-check-label">Close</label>
                                                </div>
                                            </div>
                                         </div>
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2"><label>Wednesday Time</label></div>
                                                <div class="col-md-3">
                                                    <input type="time" name="wednesday_from" value="{{ date('H:i', strtotime($artist->timeData?->wednesday_from)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="wednesday_to" value="{{ date('H:i', strtotime($artist->timeData?->wednesday_to)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="wednesday_close" id="check5" {{ $artist->timeData?->wednesday_from == '00:00' && $artist->timeData?->wednesday_to == '00:00' ? 'checked' : '' }}>
                                                    <label class="form-check-label">Close</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2"><label>Thursday Time</label></div>
                                                <div class="col-md-3">
                                                    <input type="time" name="thrusday_from" value="{{ date('H:i', strtotime($artist->timeData?->thrusday_from)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="thrusday_to" value="{{ date('H:i', strtotime($artist->timeData?->thrusday_to)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="thrusday_close" id="check6" {{ $artist->timeData?->thrusday_from == '00:00' && $artist->timeData?->thrusday_to == '00:00' ? 'checked' : '' }}>
                                                    <label class="form-check-label">Close</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2"><label>Friday Time</label></div>
                                                <div class="col-md-3">
                                                    <input type="time" name="friday_from" value="{{ date('H:i', strtotime($artist->timeData?->friday_from)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="friday_to" value="{{ date('H:i', strtotime($artist->timeData?->friday_to)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="friday_close" id="check7" {{ $artist->timeData?->friday_from == '00:00' && $artist->timeData?->friday_to == '00:00' ? 'checked' : '' }}>
                                                    <label class="form-check-label">Close</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2"><label>Saturday Time</label></div>
                                                <div class="col-md-3">
                                                    <input type="time" name="saturday_from" value="{{ date('H:i', strtotime($artist->timeData?->saturday_from)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="saturday_to" value="{{ date('H:i', strtotime($artist->timeData?->saturday_to)) }}" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="saturday_close" id="check8" {{ $artist->timeData?->saturday_from == '00:00' && $artist->timeData?->saturday_to == '00:00' ? 'checked' : '' }}>
                                                    <label class="form-check-label">Close</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" id="submitProfileUpdate" class="btn btn-success">
                                <span class="btn-text">Update</span>
                                <span class="btn-loading" style="display:none;">
                                    <i class="fa fa-spinner fa-spin"></i> Updating...
                                </span>
                            </button>
                            <button type="button" class="btn btn-default" onclick="window.history.back();">Cancel</button>
                             <div class="scroll-arrow">
                                <i class="fa fa-chevron-down"></i>
                            </div>
                        </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>
<script
src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&callback=initAutocomplete"
async
defer>
</script>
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
        background: #fff;
        padding: 15px 20px;
        border-bottom: 1px solid #e0e0e0;
        border-radius: 8px 8px 0 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .section-header i {
        color: #6c757d;
        font-size: 18px;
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

    /* Existing form styles */
    .form-group {
        margin-bottom: 1.25rem;
    }

    .row {
        margin-bottom: 0;
    }

    .is-invalid {
        border-color: #dc3545 !important;
        background-color: #fff8f8;
    }
    .field-error {
        font-size: 0.875rem;
        margin-top: 0.25rem;
        display: block;
        color: #dc3545;
        font-weight: normal;
    }
    .required-field {
        position: relative;
    }
    .required-highlight {
        border-left: 3px solid #ffc107 !important;
    }
    .form-check-input.is-invalid {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
    }
    .form-check-input.required-highlight {
        border-color: #ffc107 !important;
    }
    select.is-invalid {
        border-color: #dc3545 !important;
        background-color: #fff8f8 !important;
    }
    select.required-highlight {
        border-color: #ffc107 !important;
        background-color: #fffef0 !important;
    }
    input.required-highlight {
        background-color: #fffef0 !important;
    }
    .form-group {
        margin-bottom: 1.5rem;
        position: relative;
    }
    .form-group .text-danger.field-error {
        margin-top: 5px;
        padding-left: 5px;
        font-style: italic;
    }
    .form-check-input.is-invalid ~ .form-check-label {
        color: #dc3545;
    }
    label:has(.text-danger) {
        font-weight: 600;
        color: #495057;
    }
     /* OCR Status Messages */
    .ocr-loading, .ocr-success, .ocr-error {
        margin-top: 5px;
        padding: 5px 10px;
        border-radius: 4px;
        font-style: italic;
        display: inline-block;
        font-size: 0.85em;
    }
    .ocr-loading {
        color: #17a2b8;
        background: rgba(23, 162, 184, 0.1);
    }
    .ocr-success {
        color: #28a745;
        background: rgba(40, 167, 69, 0.1);
    }
    .ocr-error {
        color: #dc3545;
        background: rgba(220, 53, 69, 0.1);
    }

    /* Extraction Status Messages */
    .extract-loading, .extract-success, .extract-error, .file-size-error {
        margin-top: 5px;
        padding: 5px 10px;
        border-radius: 4px;
        font-style: italic;
        display: inline-block;
        font-size: 0.85em;
    }
    .extract-loading {
        color: #17a2b8;
        background: rgba(23, 162, 184, 0.1);
    }
    .extract-success {
        color: #28a745;
        background: rgba(40, 167, 69, 0.1);
    }
    .extract-error {
        color: #dc3545;
        background: rgba(220, 53, 69, 0.1);
    }
    /* .file-size-error {
        color: #dc3545;
        background: rgba(220, 53, 69, 0.1);
        border-left: 3px solid #dc3545;
    } */

    /* Disabled field style */
    .disabled-field {
        opacity: 0.6;
        cursor: not-allowed;
        background-color: #e9ecef !important;
    }

    /* Disabled select style */
    select:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        background-color: #e9ecef !important;
    }
</style>

<script>
    $(document).ready(function() {
        // ===== DEBOUNCE FUNCTION =====
        function debounce(func, wait) {
            let timeout;
            return function() {
                const context = this, args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(context, args), wait);
            };
        }

        $('#country, #state, #city, #zipcode').on('keyup change input', function() {
            syncMainAddress();
        });

        function syncMainAddress() {
            const country = $('#country').val() || '';
            const state = $('#state').val() || '';
            const city = $('#city').val() || '';
            const zipcode = $('#zipcode').val() || '';
            let currentAddress = $('#autocomplete').val() || '';
            let parts = currentAddress.split(',').map(item => item.trim()).filter(Boolean);
            let streetAddress = parts.length ? parts[0] : '';
            let newAddress = [];
            if (streetAddress) newAddress.push(streetAddress);
            if (city) newAddress.push(city);
            if (state) newAddress.push(state);
            if (zipcode) newAddress.push(zipcode);
            if (country) newAddress.push(country);
            $('#autocomplete').val(newAddress.join(', '));
        }

        // ===== FUNCTION TO SET BBP FIELD READONLY STATE PROPERLY WITH FLATPICKR =====
        function setBbpFieldReadonly(isReadonly) {
            const $field = $('input[name="bbp_expiration_display"]');
            if (!$field.length) return;

            const fpInstance = $field[0]._flatpickr || $field.data('flatpickr');

            if (fpInstance) {
                fpInstance.input.readOnly = isReadonly;
                if (fpInstance.altInput) {
                    fpInstance.altInput.readOnly = isReadonly;
                }
                if (isReadonly) {
                    fpInstance.input.classList.add('disabled-field');
                    if (fpInstance.altInput) {
                        fpInstance.altInput.classList.add('disabled-field');
                    }
                    fpInstance.input.disabled = true;
                    if (fpInstance.altInput) {
                        fpInstance.altInput.disabled = true;
                    }
                } else {
                    fpInstance.input.classList.remove('disabled-field');
                    if (fpInstance.altInput) {
                        fpInstance.altInput.classList.remove('disabled-field');
                    }
                    fpInstance.input.disabled = false;
                    if (fpInstance.altInput) {
                        fpInstance.altInput.disabled = false;
                    }
                }
                fpInstance.config.allowInput = !isReadonly;
            } else {
                $field.prop('readonly', isReadonly);
                $field.prop('disabled', isReadonly);
                if (isReadonly) {
                    $field.addClass('disabled-field');
                } else {
                    $field.removeClass('disabled-field');
                }
            }
        }

        // ===== FUNCTION TO SET LICENSE DROPDOWNS DISABLED STATE =====
        function setLicenseFieldsReadonly(isReadonly) {
            const $monthField = $('select[name="license_expiration_month_display"]');
            const $yearField = $('select[name="license_expiration_year_display"]');

            if (isReadonly) {
                $monthField.prop('disabled', true).addClass('disabled-field');
                $yearField.prop('disabled', true).addClass('disabled-field');
            } else {
                $monthField.prop('disabled', false).removeClass('disabled-field');
                $yearField.prop('disabled', false).removeClass('disabled-field');
            }
        }

        // ===== CHECK IF FIELDS SHOULD BE DISABLED BY DEFAULT =====
        // Check for Bloodborne file and BBP expiration value
        var hasExistingBloodborne = false;
        var bloodborneValue = '';

        @if(isset($artist) && !empty($artist->artistData->blood_borne))
            hasExistingBloodborne = true;
        @endif

        @if(isset($artistData) && !empty($artistData->bbp_expiration))
            bloodborneValue = '{{ \Carbon\Carbon::parse($artistData->bbp_expiration)->format('m-d-Y') }}';
        @endif

        var hasBloodborneValue = bloodborneValue !== '';

        // Check for License file and license expiration values
        var hasExistingLicense = false;
        var licenseMonth = '';
        var licenseYear = '';

        @if(isset($artist) && !empty($artist->banner_image))
            hasExistingLicense = true;
        @endif

        @if(isset($artistData) && !empty($artistData->license_expiration))
            licenseMonth = '{{ date('m', strtotime($artistData->license_expiration)) }}';
            licenseYear = '{{ date('Y', strtotime($artistData->license_expiration)) }}';
        @endif

        var hasLicenseMonth = licenseMonth !== '';
        var hasLicenseYear = licenseYear !== '';

        // Set BBP field state
        if (hasExistingBloodborne && hasBloodborneValue) {
            setBbpFieldReadonly(true);
        } else {
            setBbpFieldReadonly(false);
        }

        // Set License fields state
        if (hasExistingLicense && hasLicenseMonth && hasLicenseYear) {
            setLicenseFieldsReadonly(true);
        } else {
            setLicenseFieldsReadonly(false);
        }

        // ===== FLATPICKR INITIALIZATION =====
        function initializeFlatpickr() {
            const bbpField = document.querySelector('input[name="bbp_expiration_display"]');
            if (!bbpField) {
                console.log('BBP field not found');
                return;
            }

            if (bbpField._flatpickr) {
                console.log('Flatpickr already initialized');
                return;
            }

            // Get existing value from PHP
            var existingValue = '';
            @if(isset($artistData) && !empty($artistData->bbp_expiration))
                existingValue = '{{ \Carbon\Carbon::parse($artistData->bbp_expiration)->format('m-d-Y') }}';
            @endif

            console.log('Existing BBP value from PHP:', existingValue);

            let initialDate = null;
            let displayValue = existingValue;

            if (existingValue) {
                const mdYParts = existingValue.split('-');
                if (mdYParts.length === 3) {
                    const month = parseInt(mdYParts[0]);
                    const day = parseInt(mdYParts[1]);
                    const year = parseInt(mdYParts[2]);

                    if (!isNaN(month) && !isNaN(day) && !isNaN(year) &&
                        month >= 1 && month <= 12 && day >= 1 && day <= 31) {
                        initialDate = new Date(year, month - 1, day);
                        displayValue = existingValue;
                        console.log('Parsed m-d-Y to Date:', initialDate);
                    }
                }
            }

            // Determine if field should be disabled
            var shouldBeDisabled = false;
            @if(isset($artist) && !empty($artist->artistData->blood_borne) && isset($artistData) && !empty($artistData->bbp_expiration))
                shouldBeDisabled = true;
            @endif

            const fp = flatpickr(bbpField, {
                dateFormat: 'm-d-Y',
                altInput: true,
                altFormat: 'm-d-Y',
                minDate: 'today',
                allowInput: !shouldBeDisabled,
                defaultDate: initialDate,
                onChange: function(selectedDates, dateStr, instance) {
                    console.log('Flatpickr changed - m-d-Y:', dateStr);
                    if (!instance.input.readOnly && !instance.input.disabled) {
                        instance.input.value = dateStr;
                        if (instance.altInput) {
                            instance.altInput.value = dateStr;
                        }
                        $('#bbp_expiration_hidden').val(dateStr);
                    }
                    validateBbpExpiration();
                },
                onReady: function(selectedDates, dateStr, instance) {
                    console.log('Flatpickr ready - selectedDates:', selectedDates);
                    console.log('Flatpickr ready - dateStr:', dateStr);

                    if (shouldBeDisabled) {
                        instance.input.readOnly = true;
                        instance.input.disabled = true;
                        if (instance.altInput) {
                            instance.altInput.readOnly = true;
                            instance.altInput.disabled = true;
                        }
                        instance.input.classList.add('disabled-field');
                        if (instance.altInput) {
                            instance.altInput.classList.add('disabled-field');
                        }
                        instance.config.allowInput = false;
                    }

                    if (initialDate && selectedDates.length === 0) {
                        instance.setDate(initialDate, true);
                        console.log('Set initial date via onReady:', initialDate);
                    }

                    if (selectedDates.length > 0) {
                        const date = selectedDates[0];
                        const month = String(date.getMonth() + 1).padStart(2, '0');
                        const day = String(date.getDate()).padStart(2, '0');
                        const year = date.getFullYear();
                        const mdYFormat = `${month}-${day}-${year}`;
                        instance.input.value = mdYFormat;
                        if (instance.altInput) {
                            instance.altInput.value = mdYFormat;
                        }
                        $('#bbp_expiration_hidden').val(mdYFormat);
                        console.log('Set input value to:', mdYFormat);
                    } else if (displayValue) {
                        instance.input.value = displayValue;
                        if (instance.altInput) {
                            instance.altInput.value = displayValue;
                        }
                        $('#bbp_expiration_hidden').val(displayValue);
                        console.log('Set input value from displayValue:', displayValue);
                    }
                }
            });

            bbpField._flatpickr = fp;
            console.log('Flatpickr initialized for bbp_expiration with m-d-Y format');
        }

        // Initialize Flatpickr after a short delay
        setTimeout(function() {
            initializeFlatpickr();
        }, 300);

        // ===== INPUT MASKS =====
        $('#phone, #zelle_phone').inputmask('(999) 999-9999');

        // ===== INPUT RESTRICTIONS =====
        $("#hourly_rate").on("input", function() {
            if ($(this).val().length > 3) $(this).val($(this).val().slice(0, 3));
        });
        $("#years_in_trade").on("input", function() {
            if ($(this).val().length > 2) $(this).val($(this).val().slice(0, 2));
        });

        // ===== FILE SIZE VALIDATION =====
        // function validateFileSize(file) {
        //     const minSize = 100 * 1024;
        //     if (file.size < minSize) {
        //         return {
        //             valid: false,
        //             message: 'File size must be greater than 100KB. Current size: ' + (file.size / 1024).toFixed(2) + 'KB'
        //         };
        //     }
        //     return {
        //         valid: true,
        //         message: ''
        //     };
        // }

        // ===== EMAIL VALIDATION =====
        function validateEmail(email) {
            var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(String(email).toLowerCase());
        }

        function checkEmailExists(email, currentArtistId, callback) {
            if (!email) {
                callback(false, '');
                return;
            }
            $.ajax({
                url: "{{ route('check.email.edit') }}",
                method: "POST",
                data: {
                    email: email,
                    current_artist_id: currentArtistId,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    callback(response.exists, response.message || 'This email is already registered.');
                },
                error: function(xhr) {
                    console.error("Error checking email:", xhr.responseText);
                    callback(true, 'Error checking email.');
                }
            });
        }

        function checkUsernameExists(username, currentArtistId, callback) {
            if (!username) {
                callback(false);
                return;
            }
            $.ajax({
                url: "{{ route('check.username.edit') }}",
                method: "POST",
                data: {
                    username: username,
                    current_artist_id: currentArtistId,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    callback(response.exists);
                },
                error: function(xhr) {
                    console.error("Error checking username:", xhr.responseText);
                    callback(true);
                }
            });
        }

        // ===== VALIDATION FUNCTIONS =====
        function validateInputField($field) {
            $field.removeClass('is-invalid');
            $field.next('.field-error').remove();

            var value = $field.val();
            var fieldName = $field.attr('name');

            if (fieldName === 'bbp_expiration_display' || fieldName === 'bbp_expiration') {
                return true;
            }

            var $label = $field.closest('.form-group').find('label');
            if (!$label.find('.text-danger').length && !$label.hasClass('text-danger')) {
                return true;
            }

            if (!value || !value.toString().trim()) {
                $field.addClass('is-invalid');
                $field.after('<span class="text-danger field-error">' + $label.text().replace('*', '').trim() + ' is required</span>');
                return false;
            }

            var fieldType = $field.attr('type');
            if (fieldType === 'email' && value) {
                if (!validateEmail(value)) {
                    $field.after('<span class="text-danger field-error" style="font-size:12px;">Please enter a valid email address</span>');
                    return false;
                }
            }

            if (fieldName === 'phone') {
                var phone = value.replace(/\D/g, '');
                if (phone.length < 10) {
                    $field.addClass('is-invalid');
                    $field.after('<span class="text-danger field-error">Please enter a valid 10-digit phone number</span>');
                    return false;
                }
            }

            if ((fieldName === 'hourly_rate' || fieldName === 'shop_percentage' ||
                fieldName === 'cc_fees_percentage' || fieldName === 'deposit_amount' ||
                fieldName === 'years_in_trade') && (isNaN(value) || value.trim() === '')) {
                $field.addClass('is-invalid');
                $field.after('<span class="text-danger field-error">Please enter a valid number</span>');
                return false;
            }

            if (fieldName === 'shop_percentage') {
                var percentage = parseFloat(value);
                if (percentage < 0 || percentage > 100) {
                    $field.addClass('is-invalid');
                    $field.after('<span class="text-danger field-error">Percentage must be between 0 and 100</span>');
                    return false;
                }
            }

            return true;
        }

        function validateSelectField($select) {
            $select.removeClass('is-invalid');
            $select.next('.field-error').remove();

            var value = $select.val();
            var selectedText = $select.find('option:selected').text().toLowerCase();
            if (!value || value === '' || value === null ||
                selectedText.includes('select option') ||
                selectedText.includes('select an option')) {
                $select.addClass('is-invalid');
                var fieldName = $select.closest('.form-group').find('label').text().replace('*', '').trim();
                $select.after('<span class="text-danger field-error">' + fieldName + ' is required</span>');
                return false;
            }
            return true;
        }

        function validateRadioGroup(groupName) {
            var $radios = $('input[name="' + groupName + '"]');
            var $formGroup = $radios.closest('.form-group');
            var isChecked = $radios.is(':checked');
            $radios.removeClass('is-invalid');
            $formGroup.find('.field-error').remove();
            if (!isChecked) {
                $radios.addClass('is-invalid');
                $formGroup.append('<span class="text-danger field-error">This field is required</span>');
                return false;
            }
            return true;
        }

        function validateCheckboxGroup(groupName, containerClass) {
            var $checkboxes = $('input[name="' + groupName + '"]');
            var $container = $checkboxes.closest('.' + containerClass);
            var isChecked = $checkboxes.is(':checked');
            $checkboxes.removeClass('is-invalid');
            $container.find('.checkbox-error').remove();
            if (!isChecked) {
                $checkboxes.addClass('is-invalid');
                $container.append('<span class="text-danger field-error">This field is required</span>');
                return false;
            }
            return true;
        }

        function validateMatterportField() {
            const $matterportField = $('textarea[name="matterport_virtual_tour"]');
            $matterportField.removeClass('is-invalid');
            $matterportField.next('.field-error').remove();
            return true;
        }

        function validateBbpExpiration() {
            const $bbpExpirationField = $('input[name="bbp_expiration_display"]');
            const $bbpHiddenField = $('#bbp_expiration_hidden');
            const $bloodBorneField = $('input[name="blood_borne"]');

            // Check if there's an existing file from PHP
            var hasExistingFile = false;
            @if(isset($artist) && !empty($artist->artistData->blood_borne))
                hasExistingFile = true;
            @endif

            const hasNewFile = $bloodBorneField.val() !== '';
            const hasBloodBorneFile = hasExistingFile || hasNewFile;

            $bbpExpirationField.removeClass('is-invalid');
            $bbpExpirationField.next('.field-error').remove();
            $bbpExpirationField.siblings('.text-danger').remove();

            const isDisabled = $bbpExpirationField.prop('disabled') || $bbpExpirationField.prop('readonly');

            if (isDisabled && hasBloodBorneFile) {
                const hiddenValue = $bbpHiddenField.val();
                if (!hiddenValue || !hiddenValue.toString().trim()) {
                    $bbpExpirationField.addClass('is-invalid');
                    $bbpExpirationField.after('<span class="text-danger field-error">BBP Expiration date is required</span>');
                    return false;
                }
                return true;
            }

            if (hasBloodBorneFile && !isDisabled) {
                const value = $bbpExpirationField.val();
                if (!value || !value.toString().trim()) {
                    $bbpExpirationField.addClass('is-invalid');
                    $bbpExpirationField.after('<span class="text-danger field-error">BBP Expiration date is required when Bloodborne Pathogen Certification is uploaded</span>');
                    return false;
                }
                $bbpHiddenField.val(value);
            }
            return true;
        }

        // ===== SYNC VISIBLE FIELDS WITH HIDDEN FIELDS =====

        $(document).on('change blur', 'input[name="bbp_expiration_display"]', function() {
            if (!$(this).prop('disabled') && !$(this).prop('readonly')) {
                const value = $(this).val();
                $('#bbp_expiration_hidden').val(value);
                validateBbpExpiration();
            }
        });

        $(document).on('change', 'select[name="license_expiration_month_display"]', function() {
            if (!$(this).prop('disabled')) {
                $('#license_expiration_month_hidden').val($(this).val());
                updateLicenseHiddenDate();
            }
        });

        $(document).on('change', 'select[name="license_expiration_year_display"]', function() {
            if (!$(this).prop('disabled')) {
                $('#license_expiration_year_hidden').val($(this).val());
                updateLicenseHiddenDate();
            }
        });

        function updateLicenseHiddenDate() {
            const month = $('#license_expiration_month_hidden').val();
            const year = $('#license_expiration_year_hidden').val();
            if (month && year) {
                const lastDay = new Date(year, month, 0).getDate();
                const lastDayDate = new Date(year, month - 1, lastDay);
                $('#license_expiration_hidden').val(lastDayDate.toISOString().split('T')[0]);
            } else {
                $('#license_expiration_hidden').val('');
            }
        }

        // ===== REAL-TIME VALIDATION =====
        $('input[name="blood_borne"]').on('change', function() {
            if ($(this).val() !== '') {
                const $bbpField = $('input[name="bbp_expiration_display"]');
                if ($bbpField.prop('disabled') && !$('#bbp_expiration_hidden').val()) {
                    setBbpFieldReadonly(false);
                }
            } else {
                var hasExistingFile = false;
                @if(isset($artist) && !empty($artist->artistData->blood_borne))
                    hasExistingFile = true;
                @endif
                if (!hasExistingFile) {
                    setBbpFieldReadonly(true);
                    $('#bbp_expiration_hidden').val('');
                    const fpInstance = $('input[name="bbp_expiration_display"]')[0]?._flatpickr;
                    if (fpInstance) {
                        fpInstance.clear();
                    }
                }
            }
            validateBbpExpiration();
        });

        $('input[name="bbp_expiration_display"]').on('blur', function() {
            validateBbpExpiration();
        });

        $('input[name="bbp_expiration_display"]').on('input', function() {
            $(this).removeClass('is-invalid');
            $(this).next('.field-error').remove();
        });

        $('input[name="email"]').on('blur', debounce(function() {
            const email = $(this).val().trim();
            const currentArtistId = "{{ $artist->id }}";
            const $emailField = $('input[name="email"]');

            $emailField.removeClass('is-invalid');
            $emailField.next('.field-error').remove();

            if (!email) return;

            if (!validateEmail(email)) {
                $emailField.after('<span class="text-danger field-error" style="font-size:12px;">Please enter a valid email address</span>');
                return;
            }

            checkEmailExists(email, currentArtistId, function(exists, message) {
                if (exists) {
                    $emailField.after('<span class="text-danger field-error" style="font-size:12px;">' + message + '</span>');
                }
            });
        }, 500));

        $('input[name="username"]').on('blur', debounce(function() {
            const username = $(this).val();
            const currentArtistId = "{{ $artist->id }}";

            if (username && username.trim().length > 0) {
                checkUsernameExists(username, currentArtistId, function(exists) {
                    const $usernameField = $('input[name="username"]');
                    const $usernameError = $usernameField.next('.field-error');
                    if (exists) {
                        $usernameField.addClass('is-invalid');
                        if (!$usernameError.length) {
                            $usernameField.after('<span class="text-danger field-error">This username is already taken by another artist.</span>');
                        }
                    } else {
                        $usernameField.removeClass('is-invalid');
                        $usernameError.remove();
                    }
                });
            }
        }, 500));

        $('input[type="text"], input[type="email"], input[type="username"], input[type="number"]').on('blur', function() {
            var name = $(this).attr('name');
            if (name === 'address2' || name === 'zelle_email' || name === 'zelle_phone' || name === 'referred_by_email' || name === 'youtube_handle' || name === 'twitter_handle'  || name === 'paypal_name' || name === 'shop_website'|| name === 'license_expiration' || name === 'bbp_expiration' || name === 'bbp_expiration_display') return;
            validateInputField($(this));
        });

        $('select').on('change', function() {
            var name = $(this).attr('name');
            if (name === 'specialty2' || name === 'specialty3' || name === 'specialty4' || name === 'specialty5' ||
                name === 'license_expiration_month_display' || name === 'license_expiration_year_display') return;
            validateSelectField($(this));
        });

        $('input[name="language_spoken[]"], input[name="payment_method[]"]').on('change', function() {
            var name = $(this).attr('name');
            setTimeout(function() {
                if (name === 'language_spoken[]') validateCheckboxGroup('language_spoken[]', 'form-group');
                else if (name === 'payment_method[]') validateCheckboxGroup('payment_method[]', 'form-group');
            }, 10);
        });

        $('input[name="cc_fees"]').on('change', function() {
            setTimeout(function() { validateRadioGroup('cc_fees'); }, 10);
        });

        $('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            $(this).next('.field-error').remove();
        });

        // ===== TOGGLE VIDEO FIELDS =====
        $('input[name="introduction_video_type"]').on('change', function() {
            if ($(this).val() === 'upload') {
                $('#introVideoUploadGroup').show();
                $('#introVideoLinkGroup').hide();
            } else if ($(this).val() === 'link') {
                $('#introVideoUploadGroup').hide();
                $('#introVideoLinkGroup').show();
            }
        });

        $('input[name="introduction_video_type"]:checked').trigger('change');

        // ===== DATE EXTRACTION FROM CERTIFICATE WITH FILE SIZE VALIDATION =====
        function extractDateFromFile(fileInput, dateFieldName) {
            const file = fileInput.files[0];
            const $fileInput = $(fileInput);
            const $formGroup = $fileInput.closest('.form-group');
            const fieldKey = fileInput.name;

            $formGroup.find('.extract-loading, .extract-success, .extract-error, .file-size-error').remove();

            if (!file) {
                if (fieldKey === 'banner_image') {
                    var hasExistingFile = false;
                    @if(isset($artist) && !empty($artist->banner_image))
                        hasExistingFile = true;
                    @endif
                    if (!hasExistingFile) {
                        setLicenseFieldsReadonly(true);
                        $('select[name="license_expiration_month_display"]').val('');
                        $('select[name="license_expiration_year_display"]').val('');
                        $('#license_expiration_month_hidden').val('');
                        $('#license_expiration_year_hidden').val('');
                        $('#license_expiration_hidden').val('');
                    }
                } else {
                    var hasExistingFile = false;
                    @if(isset($artist) && !empty($artist->artistData->blood_borne))
                        hasExistingFile = true;
                    @endif
                    if (!hasExistingFile) {
                        setBbpFieldReadonly(true);
                        $(`#${dateFieldName}_hidden`).val('');
                        const fpInstance = $(`input[name="${dateFieldName}_display"]`)[0]?._flatpickr;
                        if (fpInstance) {
                            fpInstance.clear();
                        }
                    }
                }
                return;
            }

            // const sizeValidation = validateFileSize(file);
            // if (!sizeValidation.valid) {
            //     $formGroup.append(`<div class="file-size-error text-danger small"><i class="fa fa-exclamation-circle"></i> ${sizeValidation.message}</div>`);
            //     $fileInput.val('');
            //     return;
            // }

            const formData = new FormData();
            formData.append('file', file);
            formData.append('field_name', fileInput.name);
            formData.append('_token', '{{ csrf_token() }}');

            $formGroup.append('<div class="extract-loading text-info small"><i class="fa fa-spinner fa-spin"></i> Analyzing document with AI...</div>');

            $.ajax({
                url: "{{ route('artists.extract.certificate.date') }}",
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    console.log('AI Response:', response);

                    if (fieldKey === 'banner_image') {
                        if (response.success && response.month && response.year) {
                            $('select[name="license_expiration_month_display"]').val(response.month).trigger('change');
                            $('select[name="license_expiration_year_display"]').val(response.year).trigger('change');

                            setLicenseFieldsReadonly(true);

                            $('#license_expiration_month_hidden').val(response.month);
                            $('#license_expiration_year_hidden').val(response.year);

                            const year = parseInt(response.year);
                            const month = parseInt(response.month);
                            const lastDay = new Date(year, month, 0).getDate();
                            const lastDayDate = new Date(year, month - 1, lastDay);
                            const expirationDate = lastDayDate.toISOString().split('T')[0];
                            $('#license_expiration_hidden').val(expirationDate);

                            const displayDate = response.expiry_date_display ||
                                new Date(lastDayDate).toLocaleDateString('en-US', {
                                    year: 'numeric',
                                    month: 'long'
                                });
                            $formGroup.append(`<div class="extract-success text-success small"><i class="fa fa-check-circle"></i> ✓ Date extracted: ${displayDate}</div>`);

                        } else {
                            setLicenseFieldsReadonly(false);
                            $('#license_expiration_month_hidden').val('');
                            $('#license_expiration_year_hidden').val('');
                            $('#license_expiration_hidden').val('');
                            $formGroup.append('<div class="extract-error text-warning small"><i class="fa fa-exclamation-triangle"></i> ⚠ Could not extract date. Please enter manually.</div>');
                        }
                    } else {
                        const $dateField = $(`input[name="${dateFieldName}_display"]`);

                        if (response.success && response.expiry_date) {
                            const dateParts = response.expiry_date.split('-');

                            if (dateParts.length === 3) {
                                const month = parseInt(dateParts[0]) - 1;
                                const day = parseInt(dateParts[1]);
                                const year = parseInt(dateParts[2]);
                                const dateObj = new Date(year, month, day);

                                if (!isNaN(dateObj.getTime())) {
                                    const fpInstance = $dateField[0]._flatpickr || $dateField.data('flatpickr');

                                    if (fpInstance) {
                                        fpInstance.setDate(dateObj, true);
                                        const formattedDate = `${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}-${year}`;
                                        fpInstance.input.value = formattedDate;
                                        if (fpInstance.altInput) {
                                            fpInstance.altInput.value = formattedDate;
                                        }
                                    } else {
                                        $dateField.val(response.expiry_date);
                                    }

                                    setBbpFieldReadonly(true);
                                    $(`#${dateFieldName}_hidden`).val(response.expiry_date);

                                    $dateField.trigger('change');
                                    $dateField.trigger('input');

                                    $formGroup.append(`<div class="extract-success text-success small"><i class="fa fa-check-circle"></i> ✓ Date extracted: ${response.expiry_date}</div>`);
                                    validateBbpExpiration();

                                } else {
                                    console.error('Invalid date from response:', response.expiry_date);
                                    setBbpFieldReadonly(false);
                                    $(`#${dateFieldName}_hidden`).val('');
                                    $formGroup.append('<div class="extract-error text-warning small"><i class="fa fa-exclamation-triangle"></i> ⚠ Invalid date format received. Please enter manually.</div>');
                                }
                            } else {
                                console.error('Unexpected date format:', response.expiry_date);
                                setBbpFieldReadonly(false);
                                $(`#${dateFieldName}_hidden`).val('');
                                $formGroup.append('<div class="extract-error text-warning small"><i class="fa fa-exclamation-triangle"></i> ⚠ Unexpected date format. Please enter manually.</div>');
                            }
                        } else {
                            setBbpFieldReadonly(false);
                            $(`#${dateFieldName}_hidden`).val('');
                            $formGroup.append('<div class="extract-error text-warning small"><i class="fa fa-exclamation-triangle"></i> ⚠ Could not extract date. Please enter manually.</div>');
                        }
                    }
                },
                error: function(xhr) {
                    console.error('Extraction error:', xhr);

                    if (fieldKey === 'banner_image') {
                        setLicenseFieldsReadonly(false);
                        $('#license_expiration_month_hidden').val('');
                        $('#license_expiration_year_hidden').val('');
                        $('#license_expiration_hidden').val('');
                    } else {
                        setBbpFieldReadonly(false);
                        $(`#${dateFieldName}_hidden`).val('');
                    }

                    const errorMsg = xhr.responseJSON?.message || 'Error processing document';
                    $formGroup.append(`<div class="extract-error text-danger small"><i class="fa fa-times-circle"></i> ✗ ${errorMsg}</div>`);
                },
                complete: function() {
                    $formGroup.find('.extract-loading').remove();
                    setTimeout(() => {
                        $formGroup.find('.extract-success, .extract-error, .file-size-error').fadeOut(500, function() {
                            $(this).remove();
                        });
                    }, 5000);
                }
            });
        }

        // ===== INITIALIZE DATE EXTRACTION LISTENERS =====
        $('input[name="blood_borne"]').on('change', function() {
            console.log('Bloodborne file selected');
            if ($(this).val() !== '') {
                extractDateFromFile(this, 'bbp_expiration');
            } else {
                var hasExistingFile = false;
                @if(isset($artist) && !empty($artist->artistData->blood_borne))
                    hasExistingFile = true;
                @endif
                if (!hasExistingFile) {
                    setBbpFieldReadonly(true);
                    $('#bbp_expiration_hidden').val('');
                }
            }
        });

        $('input[name="banner_image"]').on('change', function() {
            console.log('License file selected');
            if ($(this).val() !== '') {
                extractDateFromFile(this, 'license_expiration');
            } else {
                var hasExistingFile = false;
                @if(isset($artist) && !empty($artist->banner_image))
                    hasExistingFile = true;
                @endif
                if (!hasExistingFile) {
                    setLicenseFieldsReadonly(true);
                    $('#license_expiration_month_hidden').val('');
                    $('#license_expiration_year_hidden').val('');
                    $('#license_expiration_hidden').val('');
                }
            }
        });

        // ===== VISUAL INDICATORS =====
        $('label:has(.text-danger)').each(function() {
            var $label = $(this);
            var $formGroup = $label.closest('.form-group');
            var $input = $formGroup.find('input[type="text"], input[type="email"], input[type="number"], input[type="password"]');
            if ($input.length) $input.addClass('required-field');
            var $select = $formGroup.find('select');
            if ($select.length) $select.addClass('required-field');
            var $radios = $formGroup.find('input[type="radio"]');
            var $checkboxes = $formGroup.find('input[type="checkbox"]');
            if ($radios.length) $radios.addClass('required-field');
            if ($checkboxes.length) $checkboxes.addClass('required-field');
        });

        setTimeout(function() {
            $('.required-field').each(function() {
                $(this).addClass('required-highlight');
            });
        }, 500);

        // ===== FORM SUBMISSION =====
        $("#submitProfileUpdate").on("click", function(e) {
            e.preventDefault();

            const $btn = $(this);
            $btn.prop('disabled', true);
            $btn.find('.btn-text').hide();
            $btn.find('.btn-loading').show();

            function resetSubmitButton() {
                $btn.prop('disabled', false);
                $btn.find('.btn-loading').hide();
                $btn.find('.btn-text').show();
            }

            var isValid = true;
            const currentArtistId = "{{ $artist->id }}";

            $('.is-invalid').removeClass('is-invalid');
            $('.field-error').remove();

            const email = $('input[name="email"]').val();
            const username = $('input[name="username"]').val();

            Promise.all([
                new Promise((resolve) => {
                    if (!email || !validateEmail(email)) {
                        $('input[name="email"]').addClass('is-invalid');
                        $('input[name="email"]').after('<span class="text-danger field-error">Please enter a valid email address</span>');
                        isValid = false;
                        resolve(false);
                    } else {
                        checkEmailExists(email, currentArtistId, function(exists) {
                            if (exists) {
                                $('input[name="email"]').addClass('is-invalid');
                                $('input[name="email"]').after('<span class="text-danger field-error">This email is already taken by another artist.</span>');
                                isValid = false;
                            }
                            resolve(!exists);
                        });
                    }
                }),
                new Promise((resolve) => {
                    if (!username || username.trim().length === 0) {
                        $('input[name="username"]').addClass('is-invalid');
                        $('input[name="username"]').after('<span class="text-danger field-error">Please enter a username</span>');
                        isValid = false;
                        resolve(false);
                    } else {
                        checkUsernameExists(username, currentArtistId, function(exists) {
                            if (exists) {
                                $('input[name="username"]').addClass('is-invalid');
                                $('input[name="username"]').after('<span class="text-danger field-error">This username is already taken by another artist.</span>');
                                isValid = false;
                            }
                            resolve(!exists);
                        });
                    }
                })
            ]).then(() => {
                function validateAllFields() {
                    if (!isValid) {
                        var $firstError = $('.is-invalid').first();
                        if ($firstError.length) {
                            $('html, body').animate({
                                scrollTop: $firstError.offset().top - 100
                            }, 1000);
                        }
                        resetSubmitButton();
                        return;
                    }

                    var requiredFields = [
                        'email', 'phone', 'address', 'country', 'state', 'city', 'zipcode',
                        'hourly_rate', 'shop_percentage', 'cc_fees_percentage', 'deposit_amount',
                        'shop_email', 'shop_name','specialty',
                        'certified_professionals', 'walk_in_welcome', 'parking', 'air_conditioned',
                        'water_available', 'coffee_available', 'mask_worn', 'vaccinated_staff',
                        'wheel_chair_accessible', 'bike_parking', 'wifi_available', 'artist_of_the_year'
                    ];

                    requiredFields.forEach(function(field) {
                        var $field = $('input[name="' + field + '"], select[name="' + field + '"]');
                        if ($field.length) {
                            if ($field.is('input')) {
                                if (!validateInputField($field)) isValid = false;
                            } else if ($field.is('select')) {
                                if (!validateSelectField($field)) isValid = false;
                            }
                        }
                    });

                    if (!validateRadioGroup('cc_fees')) isValid = false;
                    if (!validateCheckboxGroup('language_spoken[]', 'form-group')) isValid = false;
                    if (!validateCheckboxGroup('payment_method[]', 'form-group')) isValid = false;
                    if (!validateMatterportField()) isValid = false;
                    if (!validateBbpExpiration()) isValid = false;

                    if (!isValid) {
                        var $firstError = $('.is-invalid').first();
                        if ($firstError.length) {
                            $('html, body').animate({
                                scrollTop: $firstError.offset().top - 100
                            }, 1000);
                        }
                        resetSubmitButton();
                        return;
                    }

                    $("#artistProfileUpdate").submit();
                }
                validateAllFields();
            });
        });

    });
</script>
<script>
    (function() {
        function showImagePreview(input, previewId) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var preview = document.getElementById(previewId);
                    if (preview) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function createPreviewElement(input, previewId) {
            var preview = document.getElementById(previewId);
            if (!preview) {
                preview = document.createElement('img');
                preview.id = previewId;
                preview.style.maxWidth = '150px';
                preview.style.maxHeight = '150px';
                preview.style.marginTop = '10px';
                preview.style.display = 'none';
                preview.style.border = '1px solid #ddd';
                preview.style.padding = '5px';
                preview.style.borderRadius = '4px';
                input.parentNode.appendChild(preview);
            }
            return preview;
        }

        // Profile Image
        var profileInput = document.querySelector('input[name="profile_image"]');
        if (profileInput) {
            var existingProfileImg = profileInput.parentNode.querySelector('img');
            createPreviewElement(profileInput, 'profileImagePreview');
            profileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    if (existingProfileImg) existingProfileImg.style.display = 'none';
                    showImagePreview(this, 'profileImagePreview');
                }
            });
        }

        // Banner Image
        var bannerInput = document.querySelector('input[name="banner_image"]');
        if (bannerInput) {
            var existingBannerImg = bannerInput.parentNode.querySelector('img');
            createPreviewElement(bannerInput, 'bannerImagePreview');
            bannerInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    if (existingBannerImg) existingBannerImg.style.display = 'none';
                    showImagePreview(this, 'bannerImagePreview');
                }
            });
        }

        // Blood Borne
        var bloodInput = document.querySelector('input[name="blood_borne"]');
        if (bloodInput) {
            var existingBloodImg = bloodInput.parentNode.querySelector('img');
            createPreviewElement(bloodInput, 'bloodBornePreview');
            bloodInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    if (existingBloodImg) existingBloodImg.style.display = 'none';
                    showImagePreview(this, 'bloodBornePreview');
                }
            });
        }

        // Zelle QR Code
        var zelleInput = document.querySelector('input[name="zelle_qr_code"]');
        if (zelleInput) {
            var existingZelleImg = zelleInput.parentNode.querySelector('img');
            createPreviewElement(zelleInput, 'zelleQrPreview');
            zelleInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    if (existingZelleImg) existingZelleImg.style.display = 'none';
                    showImagePreview(this, 'zelleQrPreview');
                }
            });
        }
    })();

    // ===== SPECIALTY DROPDOWN MANAGEMENT - PREVENT DUPLICATES =====
    $(document).ready(function() {
        function updateSpecialtyOptions() {
            // Get all selected values
            let selectedValues = [];
            $('.specialty-select').each(function() {
                const val = $(this).val();
                if (val) {
                    selectedValues.push(val);
                }
            });

            // Enable all options first
            $('.specialty-select option').prop('disabled', false);
            $('.specialty-select option').show();

            // Disable selected options in other dropdowns
            if (selectedValues.length > 0) {
                $('.specialty-select').each(function() {
                    const currentVal = $(this).val();
                    const $select = $(this);

                    $select.find('option').each(function() {
                        const optionVal = $(this).val();
                        if (optionVal && selectedValues.includes(optionVal) && optionVal !== currentVal) {
                            $(this).prop('disabled', true);
                            // $(this).hide();
                        } else {
                            $(this).prop('disabled', false);
                            $(this).show();
                        }
                    });
                });
            }

            // Clear errors
            $('.specialty-select').removeClass('is-invalid');
            $('#specialty-error-container').empty();

            // Check for duplicates (backup validation)
            let hasDuplicate = false;
            let selected = [];
            $('.specialty-select').each(function() {
                const val = $(this).val();
                if (val) {
                    if (selected.includes(val)) {
                        hasDuplicate = true;
                        $(this).addClass('is-invalid');
                    } else {
                        selected.push(val);
                    }
                }
            });

            if (hasDuplicate) {
                $('#specialty-error-container').html(
                    '<div id="specialty-error" class="text-danger mt-2">' +
                        '<i class="fas fa-exclamation-triangle"></i> Please select unique specialties' +
                    '</div>'
                );
            }
        }

        // Apply on change
        $(document).on('change', '.specialty-select', function() {
            updateSpecialtyOptions();
        });

        // Initialize on page load
        updateSpecialtyOptions();
    });
</script>
<script>
    function previewVideo(input) {
        const container = document.getElementById('videoPreviewContainer');
        const video = document.getElementById('videoPreview');
        const source = document.getElementById('videoSource');
        const removeFlag = document.getElementById('remove_introduction_video');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            const fileSize = file.size / 1024 / 1024; // MB

            // Validate file size (max 50MB)
            if (fileSize > 50) {
                alert('File size must be less than 50MB');
                input.value = '';
                container.style.display = 'none';
                return;
            }

            // Validate file type
            const validTypes = ['.mp4', '.mov', '.avi', '.wmv', '.mpeg', '.webm'];
            const fileName = file.name.toLowerCase();
            const isValid = validTypes.some(type => fileName.endsWith(type));

            if (!isValid) {
                alert('Please upload a valid video file (MP4, MOV, AVI, WMV, MPEG, WEBM)');
                input.value = '';
                container.style.display = 'none';
                return;
            }

            // New file select hua, to remove flag reset kar do
            removeFlag.value = '0';

            // Show preview
            const url = URL.createObjectURL(file);
            source.src = url;
            video.load();
            container.style.display = 'block';
        }
    }

    function removeVideo() {
        const input = document.getElementById('introduction_video_file');
        const container = document.getElementById('videoPreviewContainer');
        const removeFlag = document.getElementById('remove_introduction_video');

        input.value = '';
        container.style.display = 'none';

        removeFlag.value = '1';

        // Clear video source
        const source = document.getElementById('videoSource');
        source.src = '';
        const video = document.getElementById('videoPreview');
        video.load();
    }

    // ============================================================
    // ===== GOOGLE AUTOCOMPLETE  =====
    // ============================================================

    window.initAutocomplete = function() {
        console.log('initAutocomplete called on edit page');

        const addressInput = document.getElementById('autocomplete');
        if (!addressInput) {
            console.log('Address input not found');
            return;
        }

        if (addressInput._autocomplete) {
            console.log('Autocomplete already initialized');
            return;
        }

        try {
            if (typeof google === 'undefined' || !google.maps) {
                console.log('Google Maps not loaded yet, retrying...');
                setTimeout(initAutocomplete, 1000);
                return;
            }

            const autocomplete = new google.maps.places.Autocomplete(addressInput, {
                types: ['geocode'],
            });

            addressInput._autocomplete = autocomplete;

            autocomplete.addListener('place_changed', function() {
                const place = autocomplete.getPlace();
                console.log('Place Selected:', place);

                if (!place.geometry) {
                    addressInput.value = '';
                    $('#country').val('');
                    $('#state').val('');
                    $('#city').val('');
                    $('#zipcode').val('');
                    $('#latitude').val('');
                    $('#longitude').val('');
                    return;
                }

                let country = '', state = '', city = '', zipcode = '', streetNumber = '', route = '';

                (place.address_components || []).forEach(function(component) {
                    if (component.types.includes('country')) country = component.long_name;
                    if (component.types.includes('administrative_area_level_1')) state = component.short_name;
                    if (component.types.includes('locality')) city = component.long_name;
                    if (component.types.includes('postal_code')) zipcode = component.long_name;
                    if (component.types.includes('street_number')) streetNumber = component.long_name;
                    if (component.types.includes('route')) route = component.long_name;
                });

                let addressParts = [];
                if (streetNumber && route) {
                    addressParts.push(streetNumber + ' ' + route);
                } else if (route) {
                    addressParts.push(route);
                } else {
                    addressParts.push(place.name || '');
                }
                if (city) addressParts.push(city);
                if (state) addressParts.push(state);
                if (zipcode) addressParts.push(zipcode);
                if (country) addressParts.push(country);

                $('#autocomplete').val(addressParts.filter(Boolean).join(', '));
                $('#country').val(country);
                $('#state').val(state);
                $('#city').val(city);
                $('#zipcode').val(zipcode);
                $('#latitude').val(place.geometry.location.lat());
                $('#longitude').val(place.geometry.location.lng());
                syncMainAddress();
            });

            console.log('Autocomplete initialized successfully on edit page');
        } catch (error) {
            console.error('Autocomplete initialization error:', error);
        }
    };

    $(document).ready(function() {
        setTimeout(function() {
            if (typeof google !== 'undefined' && google.maps) {
                initAutocomplete();
            } else {
                console.log('Google Maps not loaded yet, waiting...');
                var checkGoogle = setInterval(function() {
                    if (typeof google !== 'undefined' && google.maps) {
                        clearInterval(checkGoogle);
                        initAutocomplete();
                    }
                }, 500);

                // Timeout after 10 seconds
                setTimeout(function() {
                    clearInterval(checkGoogle);
                    console.log('Google Maps load timeout, trying again...');
                    initAutocomplete();
                }, 10000);
            }
        }, 300);
    });

    $(document).ready(function() {
        $('.scroll-arrow').on('click', function() {
            $('html, body').animate({
                scrollTop: $(document).height()
            }, 1000);
        });

        // Hide arrow when at bottom
        $(window).on('scroll', function() {
            if (($(window).scrollTop() + $(window).height()) >= $(document).height() - 100) {
                $('.scroll-arrow').fadeOut();
            } else {
                $('.scroll-arrow').fadeIn();
            }
        });
    });

    // Studio Admin password show / hide
    document.addEventListener('click', function (e) {
        if (e.target && e.target.id === 'toggleShopPassword') {
            var f = document.getElementById('shop_password');
            if (!f) return;
            f.type = f.type === 'password' ? 'text' : 'password';
            e.target.classList.toggle('fa-eye');
            e.target.classList.toggle('fa-eye-slash');
        }
    });
</script>
@endsection