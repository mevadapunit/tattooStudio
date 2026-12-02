    @extends('admin.layout.main')
    @php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
    @endphp

    @section('title', $role . ' | Artist-create')


    @section('style')
    <style>
        /* Custom spinner for Bootstrap 3 */
    .spinner-custom {
        display: inline-block !important;
        width: 16px;
        height: 16px;
        vertical-align: middle;
        border: 2px solid #ffffff;
        border-right-color: transparent;
        border-radius: 50%;
        animation: spinner-rotate 0.75s linear infinite;
        margin-right: 8px;
    }

    .spinner-custom-sm {
        width: 14px;
        height: 14px;
        border-width: 2px;
    }

    @keyframes spinner-rotate {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    #submitBtn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .btn-text {
        display: inline;
    }

    .btn-loading {
        display: none;
    }

    .btn-loading.show {
        display: inline-block !important;
    }

    .btn-text.hide {
        display: none !important;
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
                    <h4>Create Artist</h4>
                    @if (Session::has('msg'))
                    <p class="alert alert-info">{{ Session::get('msg') }}</p>
                    @endif
                </div>
                <div class="card-body">
                    <div class="basic-form">


                        <form action="{{ route('artists.store') }}" id="artistCreateForm" method="POST" enctype="multipart/form-data">
                            @csrf
                        <input type="hidden" name="referral_id" id="referral_id" value="">
                            <!-- ==================== ARTIST INFORMATION SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-user-edit"></i>
                                    <h5>Artist Information</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Artist Name<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" placeholder="Enter artist name" name="name" value="{{ old('name') }}">
                                                @error('name')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Username<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="username" placeholder="Enter username" name="username" value="{{ old('username') }}">
                                                @error('username')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Email<span class="text-danger">*</span></label>
                                                <input type="email" class="form-control" id="email" placeholder="Enter email" name="email" value="{{ old('email') }}">
                                                 <div id="referralMessage" style="display: none; margin-top: 8px; padding: 10px; border-radius: 4px;"></div>
                                                @error('email')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Password <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control" placeholder="*************" name="password" id="password">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" id="togglePassword" style="cursor: pointer;">
                                                            <i class="fa fa-eye"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                                @error('password')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Phone<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="phone" placeholder="Enter phone number" name="phone" value="{{ old('phone') }}" minlength="10">
                                                @error('phone')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Profile Image</label>
                                                <input type="file" class="form-control" accept=".png, .jpg, .jpeg" name="profile_image">
                                                @error('profile_image')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Years In Trade<span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="years_in_trade" placeholder="Enter years in trade" name="years_in_trade" value="{{ old('years_in_trade',1) }}">
                                                @error('years_in_trade')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Sign Up Date</label>
                                                <input type="text" name="sign_up_date" class="form-control flatpickr" value="{{ now('America/Los_Angeles')->format('m-d-Y') }}" readonly>
                                                @error('sign_up_date')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Created By Email</label>
                                                <input type="email" class="form-control"
                                                    value="
                                                        @if(Auth::guard('admins')->check())
                                                            {{ Auth::guard('admins')->user()->email }}
                                                        @elseif(Auth::guard('sales')->check())
                                                            {{ Auth::guard('sales')->user()->email }}
                                                        @endif
                                                    " readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Referred By Email</label>
                                                <input type="email" class="form-control" id="referred_by_email" name="referred_by_email" placeholder="Enter referred by email" value="{{ old('referred_by_email') }}">
                                                @error('referred_by_email')<span class="text-danger">{{ $message }}</span>@enderror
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
                                        <label>Main Address<span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" placeholder="Enter address" name="address" value="{{ old('address') }}" id="autocomplete">
                                        <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                                        <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                                        @error('address')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>

                                    <div class="form-group">
                                        <label>Address Line 2</label>
                                        <input type="text" class="form-control" placeholder="Enter additional address details like premises, apartment no etc." name="address2" value="{{ old('address2') }}">
                                        @error('address2')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Country<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="country" placeholder="Enter country" name="country" value="{{ old('country') }}" readonly>
                                                @error('country')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>State<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="state" placeholder="Enter state" name="state" value="{{ old('state') }}">
                                                @error('state')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>City<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="city" placeholder="Enter city" name="city" value="{{ old('city') }}">
                                                @error('city')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Zip Code<span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="zipcode" placeholder="Enter zipcode" name="zipcode" value="{{ old('zipcode') }}">
                                                @error('zipcode')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Hourly Rate<span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="hourly_rate" placeholder="Enter hourly rate" name="hourly_rate" value="{{ old('hourly_rate',200) }}">
                                                @error('hourly_rate')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Shop Percentage<span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="shop_percentage" placeholder="Enter shop percentage" name="shop_percentage" value="{{ old('shop_percentage', 50) }}">
                                                @error('shop_percentage')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>CC Fees<span class="text-danger">*</span></label>
                                                <div>
                                                    <input type="radio" name="cc_fees" value="1" id="ccOption1" {{ old('cc_fees') == '1' ? 'checked' : '' }}>
                                                    <label> Credit Card Fees Paid By Shop</label><br>
                                                    <input type="radio" name="cc_fees" value="2" id="ccOption2" checked>
                                                    <label> Credit Card Fees Shared Using Current Shop Percentage</label><br>
                                                    <input type="radio" name="cc_fees" value="3" id="ccOption3" {{ old('cc_fees') == '3' ? 'checked' : '' }}>
                                                    <label> Credit Card Fees Charged to Artist</label>
                                                    @error('cc_fees')<span class="text-danger">{{ $message }}</span>@enderror
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Current CC Fees Percent Charged(%)<span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" class="form-control" id="cc_fees_percentage" placeholder="Enter current cc fees percent charged" name="cc_fees_percentage" value="{{ old('cc_fees_percentage', 3) }}">
                                                @error('cc_fees_percentage')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Shop Name</label>
                                                <input type="text" class="form-control" id="shop_name" placeholder="Enter shop name" name="shop_name" value="{{ old('shop_name') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Shop Email</label>
                                                <input type="email" class="form-control" id="shop_email" placeholder="Enter shop email" name="shop_email" value="{{ old('shop_email') }}">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Shop Website URL</label>
                                        <input type="text" class="form-control" id="shop_website" placeholder="https://yourshopwebsite.com" name="shop_website" value="{{ old('shop_website') }}">
                                        @error('shop_website')<span class="text-danger">{{ $message }}</span>@enderror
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
                                                <label>Deposit Amount<span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="deposit_amount" placeholder="Enter deposit amount" name="deposit_amount" value="{{ old('deposit_amount', 50) }}">
                                                @error('deposit_amount')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>

                                            <div class="form-group">
                                                <label>Zelle Email</label>
                                                <input type="email" class="form-control" id="zelle_email" placeholder="Enter zelle email" name="zelle_email" value="{{ old('zelle_email') }}">
                                                @error('zelle_email')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>

                                            <div class="form-group">
                                                <label>Zelle Phone</label>
                                                <input type="text" class="form-control" id="zelle_phone" placeholder="Enter zelle phone" name="zelle_phone" value="{{ old('zelle_phone') }}">
                                                @error('zelle_phone')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>

                                            <div class="form-group">
                                                <label>Zelle QR Code</label>
                                                <input type="file" accept=".png, .jpg, .jpeg" class="form-control" id="zelle_qr_code" name="zelle_qr_code">
                                                @error('zelle_qr_code')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>PayPal Name</label>
                                                <input type="text" class="form-control" placeholder="Enter paypal name" name="paypal_name" value="{{ old('paypal_name') }}">
                                                @error('paypal_name')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                            <div class="form-group">
                                                <label>Payment Option<span class="text-danger">*</span></label>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Cash" id="Cash" checked>
                                                    <label class="form-check-label" for="Cash">Cash</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Check" id="Check">
                                                    <label class="form-check-label" for="Check">Check</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="CC" id="CC">
                                                    <label class="form-check-label" for="CC">CC</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Venmo" id="Venmo">
                                                    <label class="form-check-label" for="Venmo">Venmo</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Zelle" id="Zelle">
                                                    <label class="form-check-label" for="Zelle">Zelle</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="CashApp" id="CashApp">
                                                    <label class="form-check-label" for="CashApp">CashApp</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="Paypal" id="Paypal">
                                                    <label class="form-check-label" for="Paypal">Paypal</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="ApplePay" id="ApplePay">
                                                    <label class="form-check-label" for="ApplePay">ApplePay</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="payment_method[]" value="GooglePay" id="GooglePay">
                                                    <label class="form-check-label" for="GooglePay">GooglePay</label>
                                                </div>
                                                @error('payment_method')<span class="text-danger">{{ $message }}</span>@enderror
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
                                    <!-- Error container -->
                                    <div id="specialty-error-container"></div>

                                    <div class="row">
                                        @for($i = 1; $i <= 5; $i++)
                                            <div class="col-md-6 {{ $i > 2 ? 'col-md-6' : '' }}">
                                                <div class="form-group">
                                                    <label>Specialty {{ $i }}@if($i == 1)<span class="text-danger">*</span>@endif</label>
                                                    <select name="specialty{{ $i == 1 ? '' : $i }}" class="form-control specialty-select">
                                                        <option value="">Select style</option>
                                                        @foreach ($styles as $style)
                                                            <option value="{{ $style->id }}"
                                                                {{ ($i == 1 && (old('specialty') == $style->id || (isset($defaultSpecialtyId) && $defaultSpecialtyId == $style->id)))
                                                                || ($i > 1 && old('specialty' . $i) == $style->id) ? 'selected' : '' }}>
                                                                {{ $style->title }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @error('specialty' . ($i == 1 ? '' : $i))
                                                        <span class="text-danger field-error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                        @endfor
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
                                                <label>Walk In Welcome<span class="text-danger">*</span></label>
                                                <select name="walk_in_welcome" class="form-control">
                                                    <option value="">Select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('walk_in_welcome')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Certified Professionals<span class="text-danger">*</span></label>
                                                <select name="certified_professionals" class="form-control">
                                                    <option value="">Select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('certified_professionals')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Consultations Available<span class="text-danger">*</span></label>
                                                <select name="consultation_available" class="form-control">
                                                    <option value="">Select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('consultation_available')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Parking Available<span class="text-danger">*</span></label>
                                                <select name="parking" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('parking')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Air Conditioned<span class="text-danger">*</span></label>
                                                <select name="air_conditioned" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('air_conditioned')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Water Available<span class="text-danger">*</span></label>
                                                <select name="water_available" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('water_available')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Coffee Available<span class="text-danger">*</span></label>
                                                <select name="coffee_available" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('coffee_available')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Masks Worn<span class="text-danger">*</span></label>
                                                <select name="mask_worn" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('mask_worn')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Vaccinated Staff<span class="text-danger">*</span></label>
                                                <select name="vaccinated_staff" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('vaccinated_staff')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Wheel Chair Accessible<span class="text-danger">*</span></label>
                                                <select name="wheel_chair_accessible" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('wheel_chair_accessible')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Bike Parking<span class="text-danger">*</span></label>
                                                <select name="bike_parking" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('bike_parking')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Wifi Available<span class="text-danger">*</span></label>
                                                <select name="wifi_available" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes" selected>Yes</option>
                                                    <option value="no">No</option>
                                                </select>
                                                @error('wifi_available')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Artist of The Year<span class="text-danger">*</span></label>
                                                <select name="artist_of_the_year" class="form-control">
                                                    <option selected disabled>select option</option>
                                                    <option value="yes">Yes</option>
                                                    <option value="no" selected>No</option>
                                                </select>
                                                @error('artist_of_the_year')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Language Spoken<span class="text-danger">*</span></label>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="English" id="English" checked>
                                                    <label class="form-check-label" for="English">English</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Spanish" id="Spanish">
                                                    <label class="form-check-label" for="Spanish">Spanish</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="French" id="French">
                                                    <label class="form-check-label" for="French">French</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Italian" id="Italian">
                                                    <label class="form-check-label" for="Italian">Italian</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Chinese" id="Chinese">
                                                    <label class="form-check-label" for="Chinese">Chinese</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Farsi" id="Farsi">
                                                    <label class="form-check-label" for="Farsi">Farsi</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="language_spoken[]" value="Other" id="Other">
                                                    <label class="form-check-label" for="Other">Other</label>
                                                </div>
                                                @error('language_spoken')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Won't Do</label>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Offensive or Hate Symbols" id="OffensiveHateSymbols">
                                                    <label class="form-check-label" for="OffensiveHateSymbols">
                                                        Offensive or Hate Symbols
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Copyrighted Material" id="CopyrightedMaterial">
                                                    <label class="form-check-label" for="CopyrightedMaterial">
                                                        Copyrighted Material
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Inappropriate Imagery" id="InappropriateImagery">
                                                    <label class="form-check-label" for="InappropriateImagery">
                                                        Inappropriate Imagery
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Eyes" id="Eyes">
                                                    <label class="form-check-label" for="Eyes">
                                                        Eyes
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Genitals" id="Genitals">
                                                    <label class="form-check-label" for="Genitals">
                                                        Genitals
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Inner Lips" id="InnerLips">
                                                    <label class="form-check-label" for="InnerLips">
                                                        Inner Lips
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Armpits" id="Armpits">
                                                    <label class="form-check-label" for="Armpits">
                                                        Armpits
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Bottom Of Foot" id="BottomOfFoot">
                                                    <label class="form-check-label" for="BottomOfFoot">
                                                        Bottom Of Foot
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Palms" id="Palms">
                                                    <label class="form-check-label" for="Palms">
                                                        Palms
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Toes" id="Toes">
                                                    <label class="form-check-label" for="Toes">
                                                        Toes
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Breasts" id="Breasts">
                                                    <label class="form-check-label" for="Breasts">
                                                        Breasts
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wont_do[]" value="Gang Symbols" id="GangSymbols">
                                                    <label class="form-check-label" for="GangSymbols">
                                                        Gang Symbols
                                                    </label>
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
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Burns" id="Burns">
                                                    <label class="form-check-label" for="Burns">
                                                        Burns
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Cover Ups" id="Cover Ups">
                                                    <label class="form-check-label" for="Cover Ups">
                                                        Cover Ups
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Free Hand" id="Free Hand">
                                                    <label class="form-check-label" for="Free Hand">
                                                        Free Hand
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Hand Poke" id="Hand Poke">
                                                    <label class="form-check-label" for="Hand Poke">
                                                        Hand Poke
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Mastectomy" id="Mastectomy">
                                                    <label class="form-check-label" for="Mastectomy">
                                                        Mastectomy
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Melanated Skin" id="Melanated Skin">
                                                    <label class="form-check-label" for="Melanated Skin">
                                                        Melanated Skin
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Phalloplasty" id="Phalloplasty">
                                                    <label class="form-check-label" for="Phalloplasty">
                                                        Phalloplasty
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Scars" id="Scars">
                                                    <label class="form-check-label" for="Scars">
                                                        Scars
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Tebori" id="Tebori">
                                                    <label class="form-check-label" for="Tebori">
                                                        Tebori (Hand Poked)
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Top Surgery" id="Top Surgery">
                                                    <label class="form-check-label" for="Top Surgery">
                                                        Top Surgery
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Vegan Ink" id="Vegan Ink">
                                                    <label class="form-check-label" for="Vegan Ink">
                                                        Vegan Ink
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="unique_offerings[]" value="Vitiligo" id="Vitiligo">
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
                                                <input type="url" class="form-control" id="insta_handle" placeholder="https://instagram.com/yourusername" name="insta_handle" value="{{ old('insta_handle') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Facebook Account</label>
                                                <input type="url" class="form-control" id="facebook_handle" placeholder="https://facebook.com/yourusername" name="facebook_handle" value="{{ old('facebook_handle') }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Twitter Handle</label>
                                                <input type="url" class="form-control" id="twitter_handle" placeholder="https://x.com/yourusername" name="twitter_handle" value="{{ old('twitter_handle') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>YouTube Handle</label>
                                                <input type="url" class="form-control" id="youtube_handle" placeholder="https://youtube.com/@yourchannel" name="youtube_handle" value="{{ old('youtube_handle') }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Google Map API</label>
                                                <input type="text" class="form-control" id="google_map_api"  placeholder="https://maps.google.com/?cid=1234567890123456789" name="google_map_api" value="{{ old('google_map_api') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Yelp API</label>
                                                <input type="text" class="form-control" id="yelp_api" placeholder="https://www.yelp.com/biz/your-yelp-id" name="yelp_api" value="{{ old('yelp_api') }}">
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
                                                <div>
                                                    <input type="radio" name="introduction_video_type" value="upload" id="introOption1" {{ old('introduction_video_type') == 'upload' ? 'checked' : '' }}>
                                                    <label for="introOption1"><strong>UPLOAD FILE</strong> (videos)</label><br>
                                                    <input type="radio" name="introduction_video_type" value="link" id="introOption2" {{ old('introduction_video_type') == 'link' ? 'checked' : '' }}>
                                                    <label for="introOption2"><strong>ANY LINK/IFRAME</strong> (YouTube video, etc.)</label>
                                                    @error('introduction_video_type')<span class="text-danger">{{ $message }}</span>@enderror
                                                </div>
                                            </div>

                                            <div class="form-group" id="introVideoUploadGroup" style="{{ old('introduction_video_type') == 'upload' ? '' : 'display:none' }}">
                                                <label>Upload Video File (MP4, MOV, AVI, WMV, Max 50MB)</label>
                                                <input type="file" accept=".mp4,.mov,.avi,.wmv,.mpeg,.webm" class="form-control" name="introduction_video_file" id="introduction_video_file" onchange="previewVideo(this)">
                                                @error('introduction_video_file')<span class="text-danger">{{ $message }}</span>@enderror

                                                <div id="videoPreviewContainer" style="margin-top: 15px; display: none;">
                                                    <video id="videoPreview" controls style="max-width: 100%; max-height: 300px; border-radius: 8px; border: 1px solid #ddd; background: #000;">
                                                        <source id="videoSource" src="">
                                                        Your browser does not support the video tag.
                                                    </video>
                                                    <button type="button" onclick="removeVideo()" class="btn btn-danger btn-sm" style="margin-top: 10px;">Remove Video</button>
                                                </div>
                                            </div>

                                            <div class="form-group" id="introVideoLinkGroup" style="{{ old('introduction_video_type') == 'link' ? '' : 'display:none' }}">
                                                <label>Video Link / Embed Code</label>
                                                <textarea class="form-control" name="introduction_video" rows="3" placeholder="Paste any video URL or iframe embed code...">{{ old('introduction_video') }}</textarea>
                                                <small class="form-text text-muted">For YouTube: Paste the full embed iframe code or just the URL</small>
                                                @error('introduction_video')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                         <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Matterport/Virtual Tour <span style="color: #02024b; font-weight: 500;">(Premium or Higher)</span></label>
                                                <textarea class="form-control" name="matterport_virtual_tour" rows="3" placeholder="https://my.matterport.com/show/?m=YOUR_MODEL_ID">{{ old('matterport_virtual_tour') }}</textarea>
                                                @error('matterport_virtual_tour')<span class="text-danger">{{ $message }}</span>@enderror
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
                                                @error('blood_borne')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>BBP Expires On (MM-DD-YYYY)</label>
                                                <input type="text" class="form-control flatpickr" name="bbp_expiration_display" id="bbp_expiration" placeholder="Select expiration date" value="{{ old('bbp_expiration') }}">
                                                <input type="hidden" name="bbp_expiration" id="bbp_expiration_hidden" value="{{ old('bbp_expiration') }}">
                                                <small class="form-text text-muted">Required if Bloodborne Pathogen Certification is uploaded. Auto-filled from image if possible.</small>
                                                @error('bbp_expiration')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Tattoo License</label>
                                                <input type="file" class="form-control" accept=".png, .jpg, .jpeg, .pdf" name="banner_image">
                                                @error('banner_image')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                        {{-- <div class="col-md-6">
                                            <div class="form-group">
                                                <label>License Expiration Date (MM-DD-YYYY)</label>
                                                <input type="text" class="form-control flatpickr" name="license_expiration" placeholder="Select expiration date" value="{{ old('license_expiration') }}">
                                                <small class="form-text text-muted">Auto-filled from image if possible.</small>
                                                @error('license_expiration')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div> --}}
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>License Expiration Date</label>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <select name="license_expiration_month_display" class="form-control" id="license_expiration_month">
                                                            <option value="">Month</option>
                                                            <option value="01" {{ old('license_expiration_month') == '01' ? 'selected' : '' }}>January</option>
                                                            <option value="02" {{ old('license_expiration_month') == '02' ? 'selected' : '' }}>February</option>
                                                            <option value="03" {{ old('license_expiration_month') == '03' ? 'selected' : '' }}>March</option>
                                                            <option value="04" {{ old('license_expiration_month') == '04' ? 'selected' : '' }}>April</option>
                                                            <option value="05" {{ old('license_expiration_month') == '05' ? 'selected' : '' }}>May</option>
                                                            <option value="06" {{ old('license_expiration_month') == '06' ? 'selected' : '' }}>June</option>
                                                            <option value="07" {{ old('license_expiration_month') == '07' ? 'selected' : '' }}>July</option>
                                                            <option value="08" {{ old('license_expiration_month') == '08' ? 'selected' : '' }}>August</option>
                                                            <option value="09" {{ old('license_expiration_month') == '09' ? 'selected' : '' }}>September</option>
                                                            <option value="10" {{ old('license_expiration_month') == '10' ? 'selected' : '' }}>October</option>
                                                            <option value="11" {{ old('license_expiration_month') == '11' ? 'selected' : '' }}>November</option>
                                                            <option value="12" {{ old('license_expiration_month') == '12' ? 'selected' : '' }}>December</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <select name="license_expiration_year_display" class="form-control" id="license_expiration_year">
                                                            <option value="">Year</option>
                                                            @for($y = date('Y'); $y <= date('Y') + 10; $y++)
                                                                <option value="{{ $y }}" {{ old('license_expiration_year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                                                            @endfor
                                                        </select>
                                                    </div>
                                                </div>
                                                <input type="hidden" name="license_expiration_month" id="license_expiration_month_hidden" value="{{ old('license_expiration_month') }}">
                                                <input type="hidden" name="license_expiration_year" id="license_expiration_year_hidden" value="{{ old('license_expiration_year') }}">
                                                <input type="hidden" name="license_expiration" id="license_expiration_hidden" value="{{ old('license_expiration') }}">
                                                <small class="form-text text-muted">Auto-filled from image if possible.</small>
                                                @error('license_expiration')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== VIRTUAL TOUR & INTRO VIDEO SECTION ==================== -->
                            {{-- <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-vr-cardboard"></i>
                                    <h5>Virtual Tour & Introduction Video (Premium or Higher)</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label>Matterport/Virtual Tour</label>
                                                <textarea class="form-control" name="matterport_virtual_tour" rows="3" placeholder="Enter Matterport embed code or URL...">{{ old('matterport_virtual_tour') }}</textarea>
                                                @error('matterport_virtual_tour')<span class="text-danger">{{ $message }}</span>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Introduction Video</label>
                                        <div>
                                            <input type="radio" name="introduction_video_type" value="upload" id="introOption1" {{ old('introduction_video_type') == 'upload' ? 'checked' : '' }}>
                                            <label for="introOption1"><strong>UPLOAD FILE</strong> (videos)</label><br>
                                            <input type="radio" name="introduction_video_type" value="link" id="introOption2" {{ old('introduction_video_type') == 'link' ? 'checked' : '' }}>
                                            <label for="introOption2"><strong>ANY LINK/IFRAME</strong> (YouTube video, etc.)</label>
                                            @error('introduction_video_type')<span class="text-danger">{{ $message }}</span>@enderror
                                        </div>
                                    </div>

                                    <div class="form-group" id="introVideoUploadGroup" style="{{ old('introduction_video_type') == 'upload' ? '' : 'display:none' }}">
                                        <label>Upload Video File (MP4, MOV, AVI, WMV, Max 50MB)</label>
                                        <input type="file" accept=".mp4,.mov,.avi,.wmv,.mpeg,.webm" class="form-control" name="introduction_video_file">
                                        @error('introduction_video_file')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>

                                    <div class="form-group" id="introVideoLinkGroup" style="{{ old('introduction_video_type') == 'link' ? '' : 'display:none' }}">
                                        <label>Video Link / Embed Code</label>
                                        <textarea class="form-control" name="introduction_video" rows="3" placeholder="Paste YouTube embed code or video URL...">{{ old('introduction_video') }}</textarea>
                                        <small class="form-text text-muted">For YouTube: Paste the full embed iframe code or just the URL</small>
                                        @error('introduction_video')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div> --}}

                            <!-- ==================== BUSINESS HOURS SECTION ==================== -->
                            <div class="section-card">
                                <div class="section-header">
                                    <i class="fas fa-clock"></i>
                                    <h5>Business Hours</h5>
                                </div>
                                <div class="section-body">
                                    <div class="row" id="profileHours">
                                        {{-- @foreach(['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) --}}
                                        @foreach(['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saterday'] as $day)
                                        <div class="col-md-12 mb-2">
                                            <div class="row">
                                                <div class="col-md-2">
                                                    <label>{{ ucfirst($day) }} Time</label>
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="{{ $day }}_from" value="09:00" class="form-control">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="time" name="{{ $day }}_to" value="17:00" class="form-control">
                                                </div>
                                                <div class="col-md-2">
                                                    <input type="checkbox" name="{{ $day }}_close" {{ $day == 'sunday' ? 'checked' : '' }}>
                                                    <label>Close</label>
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <span class="btn-text">Create Artist</span>
                                <span class="btn-loading">
                                    <span class="spinner-custom spinner-custom-sm" role="status" aria-hidden="true"></span> Creating...
                                </span>
                            </button>
                            <button type="button" class="btn btn-default" onclick="window.history.back();">Cancel</button>
                            <!-- Arrow at bottom right -->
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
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

        /* Section divider */
        .section-divider {
            height: 1px;
            background: #e0e0e0;
            margin: 20px 0;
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
        /* Highlight checkbox/radio labels when invalid */
        .form-check-input.is-invalid ~ .form-check-label {
            color: #dc3545;
        }
        /* Highlight required field labels */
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>
    <script
    src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&callback=initAutocomplete"
    async
    defer>
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>
    <script
    src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&callback=initAutocomplete"
    async
    defer>
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>
    <script
    src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&callback=initAutocomplete"
    async
    defer>
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script>
        // ===== GOOGLE AUTOCOMPLETE =====
        function initAutocomplete() {
            const addressInput = document.getElementById('autocomplete');
            if (!addressInput) {
                console.log('Address input not found');
                return;
            }

            const autocomplete = new google.maps.places.Autocomplete(addressInput, {
                types: ['geocode'],
            });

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
        }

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

        $(document).ready(function() {
            $('#country, #state, #city, #zipcode').on('keyup change input', function() {
                syncMainAddress();
            });

            // ===== FUNCTION TO SET BBP FIELD READONLY STATE PROPERLY WITH FLATPICKR =====
            function setBbpFieldReadonly(isReadonly) {
                const $field = $('input[name="bbp_expiration_display"]');
                if (!$field.length) return;

                const fpInstance = $field[0]._flatpickr || $field.data('flatpickr');

                if (fpInstance) {
                    // Set readonly on both the original and alt input
                    fpInstance.input.readOnly = isReadonly;
                    if (fpInstance.altInput) {
                        fpInstance.altInput.readOnly = isReadonly;
                    }
                    if (isReadonly) {
                        fpInstance.input.classList.add('disabled-field');
                        if (fpInstance.altInput) {
                            fpInstance.altInput.classList.add('disabled-field');
                        }
                        // Also disable the input element itself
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
                    // Update the configuration
                    fpInstance.config.allowInput = !isReadonly;
                } else {
                    // Fallback if Flatpickr not initialized
                    $field.prop('readonly', isReadonly);
                    $field.prop('disabled', isReadonly);
                    if (isReadonly) {
                        $field.addClass('disabled-field');
                    } else {
                        $field.removeClass('disabled-field');
                    }
                }
            }

            // ===== SET DEFAULT DISABLED STATE =====
            // Disable BBP expiration field by default
            setBbpFieldReadonly(true);
            // Disable license dropdowns by default
            $('select[name="license_expiration_month_display"]').prop('disabled', true);
            $('select[name="license_expiration_year_display"]').prop('disabled', true);

            // Debounce function
            function debounce(func, wait) {
                let timeout;
                return function() {
                    const context = this, args = arguments;
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(context, args), wait);
                };
            }

            // ===== FLATPICKR INITIALIZATION =====
            function initializeFlatpickr() {
                const bbpField = document.querySelector('input[name="bbp_expiration_display"]');
                if (bbpField) {
                    if (bbpField._flatpickr) {
                        return;
                    }

                    const fp = flatpickr(bbpField, {
                        dateFormat: 'm-d-Y',
                        altInput: true,
                        altFormat: 'm-d-Y',
                        minDate: 'today',
                        allowInput: false, // Default to disabled
                        onChange: function(selectedDates, dateStr, instance) {
                            console.log('Flatpickr changed:', dateStr);
                            // Update hidden field when manually changed
                            if (!instance.input.readOnly && !instance.input.disabled) {
                                $('#bbp_expiration_hidden').val(dateStr);
                            }
                            validateBbpExpiration();
                        },
                        onReady: function(selectedDates, dateStr, instance) {
                            console.log('Flatpickr ready, existing value:', instance.input.value);

                            // Apply readonly state to the actual Flatpickr input
                            if (instance.input.readOnly || instance.input.disabled) {
                                if (instance.altInput) {
                                    instance.altInput.readOnly = true;
                                    instance.altInput.disabled = true;
                                    instance.altInput.classList.add('disabled-field');
                                }
                                instance.input.readOnly = true;
                                instance.input.disabled = true;
                                instance.input.classList.add('disabled-field');
                                instance.config.allowInput = false;
                            }

                            if (instance.input.value) {
                                const val = instance.input.value;
                                const parts = val.split('-');
                                if (parts.length === 3) {
                                    const dateObj = new Date(parts[2], parts[0] - 1, parts[1]);
                                    if (!isNaN(dateObj.getTime())) {
                                        instance.setDate(dateObj, true);
                                    }
                                }
                            }
                        }
                    });

                    bbpField._flatpickr = fp;
                    console.log('Flatpickr initialized for bbp_expiration');
                }
            }

            initializeFlatpickr();

            // ===== TOGGLE PASSWORD =====
            document.getElementById("togglePassword").addEventListener("click", function() {
                const password = document.getElementById("password");
                const icon = this.querySelector("i");
                if (password.type === "password") {
                    password.type = "text";
                    icon.classList.remove("fa-eye");
                    icon.classList.add("fa-eye-slash");
                } else {
                    password.type = "password";
                    icon.classList.remove("fa-eye-slash");
                    icon.classList.add("fa-eye");
                }
            });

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
            //     const minSize = 100 * 1024; // 100KB in bytes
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

            function checkEmailExists(email, callback) {
                if (!email) {
                    callback(false, '');
                    return;
                }
                $.ajax({
                    url: "{{ route('check.email') }}",
                    method: "POST",
                    data: {
                        email: email,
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

            function checkUsernameExists(username, callback) {
                if (!username) {
                    callback(false);
                    return;
                }
                $.ajax({
                    url: "{{ route('check.username') }}",
                    method: "POST",
                    data: {
                        username: username,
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
                const hasBloodBorneFile = $bloodBorneField.val() !== '';

                $bbpExpirationField.removeClass('is-invalid');
                $bbpExpirationField.next('.field-error').remove();
                $bbpExpirationField.siblings('.text-danger').remove();

                // Check if field is readonly or disabled
                const isDisabled = $bbpExpirationField.prop('disabled') || $bbpExpirationField.prop('readonly');

                // If date was extracted or default disabled, check hidden field
                if (isDisabled && hasBloodBorneFile) {
                    const hiddenValue = $bbpHiddenField.val();
                    if (!hiddenValue || !hiddenValue.toString().trim()) {
                        $bbpExpirationField.addClass('is-invalid');
                        $bbpExpirationField.after('<span class="text-danger field-error">BBP Expiration date is required</span>');
                        return false;
                    }
                    return true;
                }

                // If field is not disabled (enabled for manual entry)
                if (hasBloodBorneFile && !isDisabled) {
                    const value = $bbpExpirationField.val();
                    if (!value || !value.toString().trim()) {
                        $bbpExpirationField.addClass('is-invalid');
                        $bbpExpirationField.after('<span class="text-danger field-error">BBP Expiration date is required when Bloodborne Pathogen Certification is uploaded</span>');
                        return false;
                    }
                    // Sync to hidden field
                    $bbpHiddenField.val(value);
                }
                return true;
            }

            // ===== SYNC VISIBLE FIELDS WITH HIDDEN FIELDS =====

            // Sync BBP expiration when manually entered
            $(document).on('change blur', 'input[name="bbp_expiration_display"]', function() {
                if (!$(this).prop('disabled') && !$(this).prop('readonly')) {
                    const value = $(this).val();
                    $('#bbp_expiration_hidden').val(value);
                    validateBbpExpiration();
                }
            });

            // Sync license dropdowns with hidden fields when manually selected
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
                    // File uploaded - check if we need to enable the field
                    const $bbpField = $('input[name="bbp_expiration_display"]');
                    // Only enable if it's currently disabled AND we don't have a value in hidden field
                    if ($bbpField.prop('disabled') && !$('#bbp_expiration_hidden').val()) {
                        setBbpFieldReadonly(false);
                    }
                } else {
                    // File removed - disable the field and clear values
                    setBbpFieldReadonly(true);
                    $('#bbp_expiration_hidden').val('');
                    const fpInstance = $('input[name="bbp_expiration_display"]')[0]?._flatpickr;
                    if (fpInstance) {
                        fpInstance.clear();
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
                const $emailField = $('input[name="email"]');
                $emailField.removeClass('is-invalid');
                $emailField.next('.field-error').remove();

                if (!email) return;

                if (!validateEmail(email)) {
                    $emailField.after('<span class="text-danger field-error" style="font-size:12px;">Please enter a valid email address</span>');
                    return;
                }

                checkEmailExists(email, function(exists, message) {
                    if (exists) {
                        $emailField.after('<span class="text-danger field-error" style="font-size:12px;">' + message + '</span>');
                    }
                });
            }, 500));

            $('input[name="username"]').on('blur', debounce(function() {
                const username = $(this).val();
                if (username && username.trim().length > 0) {
                    checkUsernameExists(username, function(exists) {
                        const $usernameField = $('input[name="username"]');
                        const $usernameError = $usernameField.next('.field-error');
                        if (exists) {
                            $usernameField.addClass('is-invalid');
                            if (!$usernameError.length) {
                                $usernameField.after('<span class="text-danger field-error">This username is already taken.</span>');
                            }
                        } else {
                            $usernameField.removeClass('is-invalid');
                            $usernameError.remove();
                        }
                    });
                }
            }, 500));

            $('input[type="text"], input[type="email"], input[type="username"], input[type="number"], input[type="password"]').on('blur', function() {
                var name = $(this).attr('name');
                if (name === 'address2' || name === 'zelle_email' || name === 'zelle_phone' || name === 'referred_by_email' || name === 'paypal_name' || name === 'shop_website' || name === 'bbp_expiration_display' || name === 'bbp_expiration') {
                    return;
                }
                validateInputField($(this));
            });

            $('select').on('change', function() {
                var name = $(this).attr('name');
                if (name === 'specialty2' || name === 'specialty3' || name === 'specialty4' || name === 'specialty5' ||
                    name === 'license_expiration_month_display' || name === 'license_expiration_year_display') {
                    return;
                }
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

                // Remove existing messages
                $formGroup.find('.extract-loading, .extract-success, .extract-error, .file-size-error').remove();

                if (!file) {
                    // Clear fields when file is removed
                    if (fieldKey === 'banner_image') {
                        $('select[name="license_expiration_month_display"]').prop('disabled', true);
                        $('select[name="license_expiration_year_display"]').prop('disabled', true);
                        $('select[name="license_expiration_month_display"]').val('');
                        $('select[name="license_expiration_year_display"]').val('');
                        $('#license_expiration_month_hidden').val('');
                        $('#license_expiration_year_hidden').val('');
                        $('#license_expiration_hidden').val('');
                    } else {
                        const $dateField = $(`input[name="${dateFieldName}_display"]`);
                        if ($dateField.length) {
                            const fpInstance = $dateField[0]._flatpickr || $dateField.data('flatpickr');
                            if (fpInstance) {
                                fpInstance.clear();
                            }
                            setBbpFieldReadonly(true);
                            $(`#${dateFieldName}_hidden`).val('');
                            $dateField.trigger('change');
                        }
                    }
                    return;
                }

                // ===== FILE SIZE VALIDATION =====
                // const sizeValidation = validateFileSize(file);
                // if (!sizeValidation.valid) {
                //     $formGroup.append(`<div class="file-size-error text-danger small"><i class="fa fa-exclamation-circle"></i> ${sizeValidation.message}</div>`);
                //     $fileInput.val('');

                //     if (fieldKey === 'banner_image') {
                //         $('select[name="license_expiration_month_display"]').prop('disabled', true);
                //         $('select[name="license_expiration_year_display"]').prop('disabled', true);
                //         $('select[name="license_expiration_month_display"]').val('');
                //         $('select[name="license_expiration_year_display"]').val('');
                //         $('#license_expiration_month_hidden').val('');
                //         $('#license_expiration_year_hidden').val('');
                //         $('#license_expiration_hidden').val('');
                //     } else {
                //         setBbpFieldReadonly(true);
                //         $(`#${dateFieldName}_hidden`).val('');
                //     }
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

                        if (fieldKey === 'banner_image') {
                            if (response.success && response.month && response.year) {
                                $('select[name="license_expiration_month_display"]').val(response.month).trigger('change');
                                $('select[name="license_expiration_year_display"]').val(response.year).trigger('change');

                                $('select[name="license_expiration_month_display"]').prop('disabled', true);
                                $('select[name="license_expiration_year_display"]').prop('disabled', true);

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
                                $('select[name="license_expiration_month_display"]').prop('disabled', false);
                                $('select[name="license_expiration_year_display"]').prop('disabled', false);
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

                                        // MAKE THE FIELD READONLY AND DISABLED
                                        setBbpFieldReadonly(true);
                                        // SET THE HIDDEN FIELD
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
                            $('select[name="license_expiration_month_display"]').prop('disabled', false);
                            $('select[name="license_expiration_year_display"]').prop('disabled', false);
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
                    setBbpFieldReadonly(true);
                    $('#bbp_expiration_hidden').val('');
                }
            });

            $('input[name="banner_image"]').on('change', function() {
                console.log('License file selected');
                if ($(this).val() !== '') {
                    extractDateFromFile(this, 'license_expiration');
                } else {
                    $('select[name="license_expiration_month_display"]').prop('disabled', true);
                    $('select[name="license_expiration_year_display"]').prop('disabled', true);
                    $('#license_expiration_month_hidden').val('');
                    $('#license_expiration_year_hidden').val('');
                    $('#license_expiration_hidden').val('');
                }
            });

            $('select[name="license_expiration_month_display"], select[name="license_expiration_year_display"]').on('change', function() {
                if (!$(this).prop('disabled')) {
                    const month = $('select[name="license_expiration_month_display"]').val();
                    const year = $('select[name="license_expiration_year_display"]').val();
                    if (month && year) {
                        const lastDay = new Date(year, month, 0).getDate();
                        const lastDayDate = new Date(year, month - 1, lastDay);
                        $('#license_expiration_hidden').val(lastDayDate.toISOString().split('T')[0]);
                    } else {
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
            let validationResults = {
                emailExists: false,
                emailValid: false,
                usernameValid: false,
                usernameExists: false,
                allFieldsValid: true
            };

            $("#artistCreateForm").on("submit", function(e) {
                e.preventDefault();

                const submitBtn = document.getElementById('submitBtn');
                const btnText = submitBtn.querySelector('.btn-text');
                const btnLoading = submitBtn.querySelector('.btn-loading');
                submitBtn.disabled = true;
                btnText.classList.add('hide');
                btnLoading.classList.add('show');

                validationResults.allFieldsValid = true;
                $('.is-invalid').removeClass('is-invalid');
                $('.field-error').remove();

                const email = $('input[name="email"]').val();
                const username = $('input[name="username"]').val();

                Promise.all([
                    new Promise((resolve) => {
                        if (!email || !validateEmail(email)) {
                            $('input[name="email"]').addClass('is-invalid');
                            $('input[name="email"]').after('<span class="text-danger field-error">Please enter a valid email address</span>');
                            validationResults.allFieldsValid = false;
                            resolve(false);
                        } else {
                            checkEmailExists(email, function(exists) {
                                if (exists) {
                                    $('input[name="email"]').addClass('is-invalid');
                                    $('input[name="email"]').after('<span class="text-danger field-error">This email is already taken.</span>');
                                    validationResults.emailExists = true;
                                    validationResults.allFieldsValid = false;
                                } else {
                                    validationResults.emailExists = false;
                                }
                                resolve(!exists);
                            });
                        }
                    }),
                    new Promise((resolve) => {
                        if (!username || username.trim().length === 0) {
                            $('input[name="username"]').addClass('is-invalid');
                            $('input[name="username"]').after('<span class="text-danger field-error">Please enter a username</span>');
                            validationResults.allFieldsValid = false;
                            resolve(false);
                        } else {
                            checkUsernameExists(username, function(exists) {
                                if (exists) {
                                    $('input[name="username"]').addClass('is-invalid');
                                    $('input[name="username"]').after('<span class="text-danger field-error">This username is already taken.</span>');
                                    validationResults.usernameExists = true;
                                    validationResults.allFieldsValid = false;
                                } else {
                                    validationResults.usernameExists = false;
                                }
                                resolve(!exists);
                            });
                        }
                    })
                ]).then(() => {
                    function validateAllFields() {
                        var requiredFields = [
                            'name', 'password', 'phone', 'address', 'country', 'state', 'city', 'zipcode',
                            'hourly_rate', 'shop_percentage', 'cc_fees_percentage', 'deposit_amount', 'years_in_trade',
                            'shop_email', 'shop_name', 'specialty', 'certified_professionals',
                            'walk_in_welcome', 'consultation_available', 'parking', 'air_conditioned',
                            'water_available', 'coffee_available', 'mask_worn', 'vaccinated_staff',
                            'wheel_chair_accessible', 'bike_parking', 'wifi_available', 'artist_of_the_year'
                        ];

                        requiredFields.forEach(function(field) {
                            var $field = $('input[name="' + field + '"], select[name="' + field + '"]');
                            if ($field.length) {
                                if ($field.is('input')) {
                                    if (!validateInputField($field)) validationResults.allFieldsValid = false;
                                } else if ($field.is('select')) {
                                    if (!validateSelectField($field)) validationResults.allFieldsValid = false;
                                }
                            }
                        });

                        if (!validateRadioGroup('cc_fees')) validationResults.allFieldsValid = false;
                        if (!validateCheckboxGroup('language_spoken[]', 'form-group')) validationResults.allFieldsValid = false;
                        if (!validateCheckboxGroup('payment_method[]', 'form-group')) validationResults.allFieldsValid = false;
                        if (!validateMatterportField()) validationResults.allFieldsValid = false;
                        if (!validateBbpExpiration()) validationResults.allFieldsValid = false;

                        if (!validationResults.allFieldsValid) {

                            submitBtn.disabled = false;
                            btnText.classList.remove('hide');
                            btnLoading.classList.remove('show');

                            var $firstError = $('.is-invalid').first();
                            if ($firstError.length) {
                                $('html, body').animate({
                                    scrollTop: $firstError.offset().top - 100
                                }, 1000);
                            }
                            return;
                        }

                        $("#artistCreateForm")[0].submit();
                    }
                    validateAllFields();
                });
            });

        });
    </script>

    <script>
        // ============================================================
        // ===== IMAGE PREVIEW ON FILE SELECT =====
        // ============================================================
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
                var profilePreview = createPreviewElement(profileInput, 'profileImagePreview');
                profileInput.addEventListener('change', function() {
                    showImagePreview(this, 'profileImagePreview');
                });
            }

            // Banner Image
            var bannerInput = document.querySelector('input[name="banner_image"]');
            if (bannerInput) {
                var bannerPreview = createPreviewElement(bannerInput, 'bannerImagePreview');
                bannerInput.addEventListener('change', function() {
                    showImagePreview(this, 'bannerImagePreview');
                });
            }

            // Blood Borne
            var bloodInput = document.querySelector('input[name="blood_borne"]');
            if (bloodInput) {
                var bloodPreview = createPreviewElement(bloodInput, 'bloodBornePreview');
                bloodInput.addEventListener('change', function() {
                    showImagePreview(this, 'bloodBornePreview');
                });
            }

            // Zelle QR Code
            var zelleInput = document.querySelector('input[name="zelle_qr_code"]');
            if (zelleInput) {
                var zellePreview = createPreviewElement(zelleInput, 'zelleQrPreview');
                zelleInput.addEventListener('change', function() {
                    showImagePreview(this, 'zelleQrPreview');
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

            input.value = '';
            container.style.display = 'none';

            // Clear video source
            const source = document.getElementById('videoSource');
            source.src = '';
            const video = document.getElementById('videoPreview');
            video.load();
        }

       // ============================================================
        // ===== REFERRAL AUTO-FILL BY EMAIL =====
        // ============================================================
        $(document).ready(function() {
            $('#email').on('blur', function() {
                const email = $(this).val().trim();
                const messageDiv = $('#referralMessage');

                if (!email) {
                    messageDiv.hide();
                    $('#referral_id').val('');
                    $('#referred_by_email').val('');
                    $('#referred_by_email').prop('disabled', false);
                    return;
                }

                messageDiv.show()
                    .removeClass('alert-success alert-danger alert-warning')
                    .addClass('alert alert-info')
                    .html('<i class="fas fa-spinner fa-spin"></i> Checking referral...');

                $.ajax({
                    url: "{{ route('admin.check.referral.by.email') }}",
                    method: 'POST',
                    data: {
                        email: email,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            const data = response.data;

                            // Auto-fill fields
                            if (data.name) {
                                $('input[name="name"]').val(data.name);
                            }
                            if (data.phone) {
                                $('input[name="phone"]').val(data.phone);
                            }
                            if (data.instagram) {
                                $('input[name="insta_handle"]').val(data.instagram);
                            }

                            // Referred By Email - Auto-fill and Disable
                            if (data.referred_by_email) {
                                $('#referred_by_email').val(data.referred_by_email);
                                $('#referred_by_email').prop('disabled', false);
                            }

                            // Store referral ID
                            if (data.referral_id) {
                                $('#referral_id').val(data.referral_id);
                            }

                            messageDiv.show()
                                .removeClass('alert-info')
                                .addClass('alert alert-success')
                                .html(`
                                    <i class="fas fa-check-circle"></i>
                                    Referral found!
                                    <small>Referred by: <strong>${data.referred_by || 'N/A'}</strong></small>
                                `);
                        } else {
                            $('#referral_id').val('');
                            $('#referred_by_email').val('');
                            $('#referred_by_email').prop('disabled', false);
                            messageDiv.hide();
                        }
                    },
                    error: function(xhr) {
                        $('#referral_id').val('');
                        $('#referred_by_email').val('');
                        $('#referred_by_email').prop('disabled', false);
                        messageDiv.hide();
                    }
                });
            });

            $('#email').on('input', function() {
                $('#referralMessage').hide();
                $('#referral_id').val('');
                $('#referred_by_email').val('');
                $('#referred_by_email').prop('disabled', false);
            });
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
        </script>
    @endsection