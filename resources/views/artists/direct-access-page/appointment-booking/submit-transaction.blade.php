@php
    $artistVerificationCompletedStatuses = [
        'DEPOSIT_VERIFIED',
        'CONFIRMED',
        'RESCHEDULE_REQUESTED',
        'RESCHEDULED',
        'CANCELLATION_REQUESTED',
        'CANCELLED',
        'REFUND_INITIATED',
        'REFUND_COMPLETED',
    ];
    $artistConfirmationStatuses = [
        'CONFIRMED',
        'RESCHEDULE_REQUESTED',
        'RESCHEDULED',
        'CANCELLATION_REQUESTED',
        'CANCELLED',
        'REFUND_INITIATED',
        'REFUND_COMPLETED',
    ];
    $checkDepositedAmount = $appointment->deposit_required === 'Yes' && !empty($appointment->deposit_amount) && $appointment->deposit_amount > 0;

    $deposit_amount =
        $appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED' ? 0 : $appointment->deposit_amount ?? 0;

    $quote_price = 0;
    if (empty($appointment->quote->discounted_price) || $appointment->quote->discounted_price == 0) {
        $quote_price = $appointment->quote->provide_price;
    } else {
        $quote_price = $appointment->quote->discounted_price;
    }

    // Prepare payment methods
    $paymentMethods = [];
    if (!empty($appointment->artist->artistData->payment_method)) {
        $paymentMethods = explode(',', $appointment->artist->artistData->payment_method);
    }
@endphp
@extends('artists.front-layouts.app')
@section('title', 'Customer | Submit Transaction ID')
@section('custom-css')
    <style>
        .deposit-payment {
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
    </style>
@endsection
@section('content')
    <section class="hero-banner text-center" style="background-image: url('assets/images/banner-img.png')">
        <div class="container">
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <h1 class="banner-title">Submit Your Transaction ID</h1>
                    <p>Please enter the transaction ID for your deposit payment</p>
                </div>
            </div>
        </div>
    </section>
    <section class="booking-requested-info py-50">
        <div class="container">
            <div class="row g-3 g-md-4">
                <!-- Artist and Quote Details -->
                <div class="col-lg-7">
                    <div class="booking-requested-wrp">
                        <div class="requested-id d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <span class="artist-exp">Appointment ID</span>
                                <p class="fw-semibold">{{ $appointment->appointment_identifier }}</p>
                            </div>
                            <div class="session-tag">
                                @if ($appointment->quote->deposit_required === 'Yes' && $appointment->quote->deposit_amount > 0)
                                    Deposit Required
                                @else
                                    Payment Required
                                @endif
                            </div>
                        </div>
                        <hr>
                        <div class="artist-profile d-flex">
                            <a href="{{ route('public.artists.show', $appointment->artist->username) }}" target="_blank">
                                @if (
                                    !empty($appointment->artist->profile_image) &&
                                        \Storage::disk('public')->exists('ProfileImage/' . $appointment->artist->profile_image))
                                    <img class="img-fluid"
                                        src="{{ asset('storage/ProfileImage/' . $appointment->artist->profile_image) }}"
                                        alt="{{ $appointment->artist->name }}" width="179" height="119">
                                @else
                                    <img class="img-fluid" src="{{ asset('nouserimg.png') }}"
                                        alt="{{ $appointment->artist->name }}" width="179" height="119">
                                @endif
                            </a>
                            <div>
                                <h2 class="inner-title d-flex align-items-center gap-3">
                                    <a href="{{ route('public.artists.show', $appointment->artist->username) }}"
                                        target="_blank">
                                        {{ $appointment->artist->name }}
                                    </a>
                                    @if ($appointment->artist->artistData->certified_professionals == 'yes')
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26"
                                            viewBox="0 0 26 26" fill="none">
                                            <path
                                                d="M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z"
                                                fill="#D9D9D9" />
                                            <path d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272" fill="#D9D9D9" />
                                            <path
                                                d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z"
                                                stroke="black" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg>
                                    @endif
                                </h2>
                                <p class="studio-name">{{ $appointment->artist->artistData->shop_name ?? 'N/A' }}</p>
                                <div class="artist-location mb-0">
                                    <div class="loc-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                                        viewBox="0 0 21 21" fill="none" class="me-2">
                                        <path
                                            d="M7.875 9.62498C7.875 10.3212 8.15156 10.9889 8.64384 11.4811C9.13613 11.9734 9.80381 12.25 10.5 12.25C11.1962 12.25 11.8639 11.9734 12.3562 11.4811C12.8484 10.9889 13.125 10.3212 13.125 9.62498C13.125 8.92878 12.8484 8.2611 12.3562 7.76882C11.8639 7.27654 11.1962 6.99998 10.5 6.99998C9.80381 6.99998 9.13613 7.27654 8.64384 7.76882C8.15156 8.2611 7.875 8.92878 7.875 9.62498Z"
                                            stroke="white" stroke-width="1.5" stroke-linecap="round"
                                            stroke-linejoin="round"></path>
                                        <path
                                            d="M15.4499 14.5749L11.7373 18.2875C11.4091 18.6153 10.9643 18.7994 10.5004 18.7994C10.0366 18.7994 9.59177 18.6153 9.26363 18.2875L5.55013 14.5749C4.5712 13.5959 3.90455 12.3486 3.63448 10.9907C3.36441 9.63289 3.50306 8.22544 4.03288 6.94638C4.5627 5.66732 5.45991 4.57409 6.61105 3.80493C7.76219 3.03578 9.11555 2.62524 10.5 2.62524C11.8845 2.62524 13.2378 3.03578 14.389 3.80493C15.5401 4.57409 16.4373 5.66732 16.9671 6.94638C17.4969 8.22544 17.6356 9.63289 17.3655 10.9907C17.0955 12.3486 16.4288 13.5959 15.4499 14.5749Z"
                                            stroke="white" stroke-width="1.5" stroke-linecap="round"
                                            stroke-linejoin="round"></path>
                                    </svg>
                                    </div>
                                    <div>
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($appointment->artist->address ?? 'N/A') }}"
                                        target="_blank" rel="noopener noreferrer">
                                        {{ $appointment->artist->address ?? 'N/A' }}
                                    </a>
                                    <span
                                        class="artist-exp ms-3">{{ $appointment->artist->artistData->years_in_trade ?? '0' }}
                                        years</span>
                                </div>
                                </div>
                            </div>
                        </div>
                        <ul class="details-list d-flex flex-wrap mt-4">
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/design-name.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Design Name</span>
                                    {{ $appointment->design_name }}
                                </div>
                            </li>
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/size.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Size</span>
                                    {{ $appointment->size ?? ($appointment->quote->size ?? 'N/A') }}
                                </div>
                            </li>
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/time-frame.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Time Frame</span>
                                    {{ $appointment->when_get_tattooed ?? ($appointment->quote->when_get_tattooed ?? 'N/A') }}
                                </div>
                            </li>
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/placement.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Placement</span>
                                    {{ $appointment->front_back_view ?? ($appointment->quote->front_back_view ?? 'N/A') }}
                                </div>
                            </li>
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/color-style.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Color Style</span>
                                    {{ $appointment->color ?? ($appointment->quote->color ?? 'N/A') }}
                                </div>
                            </li>
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/budget.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Budget</span>
                                    {{ $appointment->budget ?? ($appointment->quote->budget ?? 'N/A') }}
                                </div>
                            </li>
                            <!-- <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/quote-created-on.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div>
                                        <span>Quote Created On</span>
                                        {{ date('d-m-Y', strtotime($appointment->created_at)) }}
                                    </div>
                                </li> -->
                            <!-- Display formatted date and time -->
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/appointment-date.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Appointment Date</span>
                                    {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}
                                </div>
                            </li>
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/appointment-time.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Appointment Time</span>
                                    {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to
                                    {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}
                                </div>
                            </li>

                            <li class="w-100 flex-column gap-1">
                                <span>Description</span>
                                {{ $appointment->description ?? ($appointment->quote->description ?? 'N/A') }}
                            </li>

                        </ul>
                        @if ($appointment->quote->deposit_required === 'Yes' && $appointment->quote->deposit_amount > 0)
                            @if ($quote_price > 0)
                                <div class="deposit-required">
                                    <h3 class="inner-title">
                                        <svg class="me-1" xmlns="http://www.w3.org/2000/svg" width="20"
                                            height="20" viewBox="0 0 20 20" fill="none">
                                            <path
                                                d="M6.56063 1.69043C5.46871 2.14242 4.47649 2.80502 3.64062 3.64043M1.69 6.55957C1.23656 7.64987 1.0021 8.81874 1 9.99957M1.6875 13.4404C2.13949 14.5323 2.80209 15.5246 3.6375 16.3604M6.5625 18.3096C7.6528 18.763 8.82167 18.9975 10.0025 18.9996M13.4375 18.3104C14.5294 17.8584 15.5216 17.1958 16.3575 16.3604M18.3125 13.44C18.7659 12.3497 19.0004 11.1808 19.0025 10M18.3094 6.55965C17.8574 5.46773 17.1948 4.47552 16.3594 3.63965M13.44 1.69C12.3497 1.23656 11.1808 1.0021 10 1M7 10L9 12L13 8"
                                                stroke="white" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg> Deposit Required
                                    </h3>
                                    <p>
                                        The Deposit Paid is deducted from Amount Due at time of Payment.
                                        <!--{{-- A deposit of
                                        <span>${{ number_format($appointment->quote->deposit_amount, 2) }}</span>
                                        ({{ round(($appointment->quote->deposit_amount / $quote_price) * 100) }}%)
                                        is required to confirm your booking. This will be deducted from your quoted amount. --}}-->
                                    </p>
                                </div>
                            @endif
                        @endif
                        <ul class="price-with-duration details-list d-flex flex-wrap mt-4">
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/total-quote-price.png') }}" alt="img"
                                        width="25" height="25">
                                </div>

                                @if (empty($appointment->quote->discounted_price) || $appointment->quote->discounted_price == 0)
                                    <div>
                                        <span>Total Quote price</span>
                                        ${{ number_format($appointment->quote->provide_price, 2) }}
                                    </div>
                                @else
                                    <div>
                                        <span>Total Requoted Discounted Price
                                        </span><strike>${{ number_format($appointment->quote->provide_price, 2) }}</strike>
                                        ${{ number_format($appointment->quote->discounted_price, 2) }}
                                    </div>
                                @endif

                            </li>
                            <li>
                                <div class="icon-circle">
                                    <img class="img-fluid" src="{{ asset('assets/images/duration.png') }}" alt="img"
                                        width="25" height="25">
                                </div>
                                <div>
                                    <span>Duration</span> {{ $appointment->quote->estimate_time }} hours
                                </div>
                            </li>
                        </ul>
                        <hr>
                        <div class="deposit-required d-flex gap-3">
                            <div class="icon">
                                <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960"
                                    width="24px" fill="#fff">
                                    <path
                                        d="M160-200v-80h80v-280q0-83 50-147.5T420-792v-28q0-25 17.5-42.5T480-880q25 0 42.5 17.5T540-820v28q80 20 130 84.5T720-560v280h80v80H160Zm320-300Zm0 420q-33 0-56.5-23.5T400-160h160q0 33-23.5 56.5T480-80ZM320-280h320v-280q0-66-47-113t-113-47q-66 0-113 47t-47 113v280Z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="inner-title">Stay Tuned!</h3>
                                <p>Once the artist confirms your deposit, you’ll receive final booking details. This usually
                                    takes 24–48 hours.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Booking Summary -->
                <div class="col-lg-5">
                    <div class="booking-summary">
                        @if (
                            $appointment->artist->artistData->zelle_email ||
                                $appointment->artist->artistData->zelle_phone ||
                                $appointment->artist->artistData->zelle_qr_code || !empty($paymentMethods))
                            <h3 class="inner-title">Zelle Details</h3>
                            <div class="total-box mt-4">
                                @if($appointment->artist->artistData->zelle_email && $appointment->artist->artistData->zelle_phone)
                                    <p class="mb-2">
                                        <span>Zelle Email</span>
                                        {{ $appointment->artist->artistData->zelle_email ?? 'N/A' }}

                                    </p>
                                    <p class="mb-2">
                                        <span>Zelle Phone</span>
                                        {{ $appointment->artist->artistData->zelle_phone ?? 'N/A' }}
                                    </p>
                                @endif
                                @if ($appointment->artist->artistData->zelle_qr_code)
                                    @if($appointment->artist->artistData->zelle_email && $appointment->artist->artistData->zelle_phone)
                                    <hr>
                                    @endif
                                    <p class="mb-2">
                                        <span>Zelle QR Code</span>
                                        {{-- <a href="{{ optional($appointment->artist->artistData)->zelle_qr_code
                                            ? asset('uploads/zelle_qr/' . $appointment->artist->artistData->zelle_qr_code)
                                            : asset('noimg.png') }}"
                                            target="_blank">
                                            <img src="{{ optional($appointment->artist->artistData)->zelle_qr_code
                                                ? asset('uploads/zelle_qr/' . $appointment->artist->artistData->zelle_qr_code)
                                                : asset('noimg.png') }}"
                                                alt="Zelle QR Code" width="100" class="bg-white">
                                        </a> --}}
                                        @php
                                            $zelleQrCode = $appointment->artist->artistData->zelle_qr_code && Storage::disk('public')->exists('zelle_qr/' . $appointment->artist->artistData->zelle_qr_code) ? asset('storage/zelle_qr/' . $appointment->artist->artistData->zelle_qr_code) : asset('noimg.png');
                                        @endphp

                                         <a href="{{ $zelleQrCode}}"
                                            target="_blank">
                                            <img src="{{ $zelleQrCode }}"
                                                alt="Zelle QR Code" width="100" class="bg-white">
                                        </a>
                                    </p>
                                @endif

                                 {{-- PayPal Link Section --}}
                                @if($appointment->artist->artistData->paypal_name)
                                    @if(($appointment->artist->artistData->zelle_email && $appointment->artist->artistData->zelle_phone) || $appointment->artist->artistData->zelle_qr_code)
                                        <div class="separator-payment-method">
                                            <span>OR</span>
                                        </div>
                                    @endif
                                    <span>PayPal Payment Link </span>
                                    @php
                                        // Remove .00 if the deposit amount is a whole number
                                        $paypalAmount = $appointment->quote->deposit_amount;
                                        //$paypalAmount = $appointment->artist->artistData->deposit_amount;
                                        $formattedAmount = (floor($paypalAmount) == $paypalAmount) ? (int)$paypalAmount : number_format($paypalAmount, 2);
                                    @endphp
                                    <a href="https://www.paypal.me/{{ $appointment->artist->artistData->paypal_name }}/{{ $formattedAmount }}"
                                    target="_blank" class="text-primary">
                                    <img class="img-fluid" src="{{ asset('assets/images/paypal.png') }}" alt="paypal" width="38" height="38">
                                    </a>
                                @endif

                                 @if (!empty($paymentMethods))
                                <!-- Payments Accepted -->
                                    @if(($appointment->artist->artistData->zelle_email && $appointment->artist->artistData->zelle_phone) || $appointment->artist->artistData->zelle_qr_code || $appointment->artist->artistData->paypal_name)
                                    <div class="separator-payment-method">
                                        <span>OR</span>
                                    </div>
                                    @endif
                                    <div class="payment-Accepted d-flex align-items-center gap-3 flex-wrap">
                                        <!-- <p>Payments Accepted</p> -->
                                        <div class="pay-method d-flex align-items-center gap-3 flex-wrap">
                                            @foreach ($paymentMethods as $method)
                                            @if ($method == 'Cash')
                                            <img class="img-fluid" src="{{ asset('assets/images/cash.png') }}"
                                                alt="cash" width="38" height="38">
                                            @elseif($method == 'Check')
                                            <img class="img-fluid" src="{{ asset('assets/images/check.png') }}"
                                                alt="check.png" width="38" height="38">
                                                @elseif($method == 'CC')
                                                <img class="img-fluid" src="{{ asset('assets/images/CC.png') }}"
                                                    alt="CC.png" width="38" height="38">
                                                @elseif($method == 'Venmo' || $method == 'Venomo')
                                                <img class="img-fluid" src="{{ asset('assets/images/venmo.png') }}"
                                                    alt="venmo" width="38" height="38">
                                                @elseif($method == 'Zelle')
                                                <img class="img-fluid" src="{{ asset('assets/images/zelle.png') }}"
                                                    alt="zelle" width="38" height="38">
                                                @elseif($method == 'CashApp')
                                                <img class="img-fluid" src="{{ asset('assets/images/cashApp.png') }}"
                                                        alt="cashApp" width="38" height="38">
                                                @elseif($method == 'Paypal' && empty($appointment->artist->artistData->paypal_name))
                                                <img class="img-fluid" src="{{ asset('assets/images/paypal.png') }}"
                                                        alt="paypal" width="38" height="38">
                                                @elseif($method == 'GooglePay')
                                                 <img class="img-fluid" src="{{ asset('assets/images/googlepay.png') }}"
                                                        alt="googlepay" width="38" height="38">
                                                @elseif($method == 'ApplePay')
                                                <img class="img-fluid" src="{{ asset('assets/images/applePay.png') }}"
                                                    alt="applePay" width="38" height="38">
                                                @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            <!-- </div> -->
                        @endif

                        <h3 class="inner-title mt-4">Payment Summary</h3>
                        <div class="total-box mt-4">
                            <p class="mb-2">
                                <span>Quoted Amount</span>
                                ${{ number_format($appointment->total_quote, 2) }}
                            </p>
                            @if ($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0)
                                <p>
                                    <span>Deposit Status</span>
                                    @if (in_array($appointment->appointment_status, [
                                            'DEPOSIT_SUBMITTED',
                                            'DEPOSIT_VERIFIED',
                                            'CONFIRMED',
                                            'RESCHEDULE_REQUESTED',
                                            'RESCHEDULED',
                                            'CANCELLATION_REQUESTED',
                                            'CANCELLED',
                                            'REFUND_INITIATED',
                                            'REFUND_COMPLETED',
                                        ]))
                                        <span class="text-success">Submitted
                                            (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                    @elseif($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                        <span class="text-danger">Failed
                                            (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                    @endif
                                </p>
                                <hr>
                                <p class="fw-bold">
                                    <span class="fw-normal">Remaining Amount</span>
                                    ${{ number_format($appointment->total_quote - $deposit_amount, 2) }}
                                </p>
                            @endif


                        </div>
                        <hr>
                        <div class="deposit-payment deposit-required">
                            @if ((in_array($appointment->appointment_status, $artistVerificationCompletedStatuses) || $appointment->appointment_status == 'DEPOSIT_SUBMITTED')  && $checkDepositedAmount)
                                <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}"
                                   class="primary-btn btn w-100">
                                   View Appointment
                                </a>
                            @else
                                <h3 class="inner-title">Deposit Payment Confirmation</h3>
                                <p>Deposit Amount: <span>${{ number_format($appointment->quote->deposit_amount, 2) }}</span>
                                    ({{ round(($appointment->quote->deposit_amount / $quote_price) * 100) }}%)</p>
                                <p>Please enter the transaction ID from your payment to confirm your deposit.</p>
                                <form id="depositForm"
                                    action="{{ route('public.customer.submit-transaction-ajax', $appointment->appointment_identifier) }}"
                                    method="POST">
                                    @csrf
                                    @if ($appointment->quote->deposit_required === 'Yes' && $appointment->quote->deposit_amount > 0)
                                        @if ($quote_price > 0)
                                            <input type="hidden" name="deposit_amount" id="deposit_amount"
                                                value="{{ $appointment->quote->deposit_amount }}">
                                        @endif
                                    @endif

                                    <div class="my-3">
                                        @php
                                            // Remove duplicates and ensure Zelle is included
                                            $paymentMethods = array_unique($paymentMethods);
                                            if (!in_array('Zelle', $paymentMethods)) {
                                                array_unshift($paymentMethods, 'Zelle');
                                            }
                                        @endphp

                                        <label for="payment_method" class="form-label">Payment Method</label>
                                        <select class="form-select" id="payment_method" name="payment_method" required>
                                            @foreach ($paymentMethods as $method)
                                                <option value="{{ $method }}" {{ $method === 'Zelle' ? 'selected' : '' }}>
                                                    {{ $method }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="my-3">
                                        <label for="transaction_id" class="form-label">Transaction ID</label>
                                        <input type="text" class="form-control" id="transaction_id" name="transaction_id"
                                            required>
                                    </div>

                                    <button type="submit" class="primary-btn btn w-100">Submit</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
@section('custom-js')
    <script>
        window.addEventListener('pageshow', function(event) {
            const depositSubmitted = sessionStorage.getItem('depositSubmitted');

            // Check if user arrived here via Back/Forward button
            const isBackNavigation = event.persisted ||
                                     (window.performance && window.performance.getEntriesByType("navigation")[0].type === 'back_forward');

            if (isBackNavigation && depositSubmitted === 'true') {
                // Clear flag and reload to update the UI (showing "View Appointment" instead of form)
                sessionStorage.removeItem('depositSubmitted');
                window.location.reload();
            }
        });

        // Use Optional Chaining (?.) to prevent the "null" error
        const depositForm = document.getElementById('depositForm');

        if (depositForm) {
            depositForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const form = e.target;
                const submitButton = form.querySelector('button[type="submit"]');

                submitButton.disabled = true;
                submitButton.textContent = 'Processing...';

                fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        sessionStorage.setItem('depositSubmitted', 'true');
                        window.location.href = data.redirect_url;
                    } else {
                        submitButton.disabled = false;
                        submitButton.textContent = 'Submit';
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Submit';
                    console.error('Error:', error);
                });
            });
        }
    </script>
@endsection

