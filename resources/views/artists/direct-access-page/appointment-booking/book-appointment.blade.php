@php
    $quote_price = 0;
    if (empty($quote->discounted_price) || $quote->discounted_price == 0) {
        $quote_price = $quote->provide_price;
    } else {
        $quote_price = $quote->discounted_price;
    }
@endphp
@extends('artists.front-layouts.app')
@section('title', 'Customer | Book Appointment')
@section('custom-css')
    <style>
        .time-slot {
            display: inline-block;
            padding: 8px 12px;
            background-color: #2d2d2d;
            border: 1px solid #444;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            color: #E0E0E0;
            margin-right: 10px;
            margin-bottom: 10px;
        }

        .time-slot:hover {
            background-color: #FFD700;
            color: #000;
        }

        .time-slot.selected {
            background-color: #FFD700;
            color: #000;
            font-weight: bold;
        }
    </style>
@endsection
@section('content')
    <!-- Hero banner -->
    <section class="hero-banner text-center" style="background-image: url('assets/images/banner-img.png')">
        <div class="container">
            <div class="row">
                <div class="col-md-10 mx-auto">
                    <h1 class="banner-title">
                        Book Your Appointment
                    </h1>
                    <p>
                        Review Your quote and select a convenient time.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="appointment-info py-50">
        <div class="container">
            <div class="row g-3 g-md-4">
                <!-- Artist and Quote Details -->
                <div class="col-lg-7 order-lg-1 order-2">
                    <div class="artist-appointment-box">
                        <div class="artist-profile d-flex">
                            <a href="{{ route('public.artists.show', $quote->artist->username) }}" target="_blank">
                                @if (
                                    !empty($quote->artist->profile_image) &&
                                        Storage::disk('public')->exists('ProfileImage/' . $quote->artist->profile_image))
                                    <img class="img-fluid"
                                        src="{{ asset('storage/ProfileImage/' . $quote->artist->profile_image) }}"
                                        alt="{{ $quote->artist->name }}" width="108" height="108">
                                @else
                                    <img class="img-fluid" src="{{ asset('nouserimg.png') }}"
                                        alt="{{ $quote->artist->name }}" width="108" height="108">
                                @endif
                            </a>
                            <div>
                                <div class="d-flex justify-content-between align-items-center w-100">
                                    <h2 class="inner-title d-flex align-items-center gap-3 mb-0">
                                        <a href="{{ route('public.artists.show', $quote->artist->username) }}" target="_blank">
                                            {{ $quote->artist->name }}
                                        </a>

                                        @if (isset($quote->artist->artistData) && $quote->artist->artistData->certified_professionals == 'yes')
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

                                    @if (isset($existingAppointment) && $existingAppointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                        <div class="session-tag" style="margin-left:auto;">
                                            Payment Submitted
                                        </div>
                                    @endif
                                </div>
                                <p class="studio-name">{{ $quote->artist->artistData->shop_name ?? 'N/A' }}</p>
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
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($quote->artist->address ?? 'N/A') }}"
                                        target="_blank" rel="noopener noreferrer">
                                        {{ $quote->artist->address ?? 'N/A' }}
                                    </a>
                                    <!-- {{-- <a href="javascript:void(0);" class="artist-address-link" data-address="{{ $quote->artist->address ?? 'N/A' }}">
                                    {{ $quote->artist->address ?? 'N/A' }}
                                </a> --}}-->
                                    <!-- {{ $quote->artist->address ?? 'N/A' }} -->
                                    <span class="artist-exp ms-3">{{ $quote->artist->artistData->years_in_trade ?? '0' }}
                                        Years</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="quote-details">
                            <div
                                class="quote-details-head d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <p class="studio-name mb-1">Quote Details</p>
                                    <!-- <p class="fw-semibold">{{ $quote->design_name }}</p> -->
                                </div>
                                <!-- <div class="session-tag">1 Session</div> -->
                            </div>
                            <ul class="details-list d-flex flex-wrap mt-4">
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/design-name.png') }}" alt="img"
                                            width="25" height="25">
                                    </div>
                                    <div><span>Design Name</span> {{ $quote->design_name }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/size.png') }}" alt="img"
                                            width="25" height="25">
                                    </div>
                                    <div><span>Size</span> {{ $quote->size ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/time-frame.png') }}" alt="img"
                                            width="25" height="25">
                                    </div>
                                    <div><span>Time Frame</span> {{ $quote->when_get_tattooed ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/placement.png') }}" alt="img"
                                            width="25" height="25">
                                    </div>
                                    <div><span>Placement</span> {{ $quote->front_back_view ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/color-style.png') }}" alt="img"
                                            width="25" height="25">
                                    </div>
                                    <div><span>Color Style</span> {{ $quote->color ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/budget.png') }}" alt="img"
                                            width="25" height="25">
                                    </div>
                                    <div><span>Budget</span>{{ $quote->budget ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/quote-created-on.png') }}"
                                            alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Quote Created On</span> {{ \Carbon\Carbon::parse($quote->created_at)->format('m/d/Y') }}</div>
                                </li>
                                <li class="w-100 flex-column gap-1">
                                    <span>Description</span>
                                    {{ $quote->description ?? 'N/A' }}
                                </li>
                            </ul>
                            <ul class="price-with-duration details-list d-flex flex-wrap mt-4">
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/total-quote-price.png') }}"
                                            alt="img" width="25" height="25">
                                    </div>

                                    @if (empty($quote->discounted_price) || $quote->discounted_price == 0)
                                        <div>
                                            <span>Total Quote price</span> ${{ number_format($quote->provide_price, 2) }}
                                        </div>
                                    @else
                                        <div>
                                            <span>Total Requoted Discounted Price </span>
                                            <strike>${{ number_format($quote->provide_price, 2) }}</strike>
                                            ${{ number_format($quote->discounted_price, 2) }}
                                        </div>
                                    @endif

                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/duration.png') }}"
                                            alt="img" width="25" height="25">
                                    </div>
                                    <div>
                                        <span>Duration</span> {{ $quote->estimate_time }} hours
                                    </div>
                                </li>
                            </ul>
                            @if ($quote->deposit_required === 'Yes' && $quote->deposit_amount > 0)
                                @if ($quote_price > 0)
                                    <div class="deposit-required">
                                        <h3 class="inner-title">
                                            <svg class="me-1" xmlns="http://www.w3.org/2000/svg" width="20"
                                                height="20" viewBox="0 0 20 20" fill="none">
                                                <path
                                                    d="M6.56063 1.69043C5.46871 2.14242 4.47649 2.80502 3.64062 3.64043M1.69 6.55957C1.23656 7.64987 1.0021 8.81874 1 9.99957M1.6875 13.4404C2.13949 14.5323 2.80209 15.5246 3.6375 16.3604M6.5625 18.3096C7.6528 18.763 8.82167 18.9975 10.0025 18.9996M13.4375 18.3104C14.5294 17.8584 15.5216 17.1958 16.3575 16.3604M18.3125 13.44C18.7659 12.3497 19.0004 11.1808 19.0025 10M18.3094 6.55965C17.8574 5.46773 17.1948 4.47552 16.3594 3.63965M13.44 1.69C12.3497 1.23656 11.1808 1.0021 10 1M7 10L9 12L13 8"
                                                    stroke="white" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                            @if (isset($existingAppointment) && $existingAppointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                                Deposit Already Submitted
                                            @else
                                                Deposit Required
                                            @endif
                                        </h3>
                                        <p>The Deposit Paid is deducted from Amount Due at time of Payment.
                                            <!--{{-- @if (isset($existingAppointment) && $existingAppointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                                A deposit of <span>${{ number_format($existingAppointment->deposit_amount, 2) }}</span>
                                                ({{ round(($existingAppointment->deposit_amount / $quote_price) * 100) }}%)
                                                was already submitted. This will be deducted from your Quoted Amount.
                                            @else
                                                A deposit of <span>${{ number_format($quote->deposit_amount, 2) }}</span>
                                                ({{ round(($quote->deposit_amount / $quote_price) * 100) }}%)
                                                is required to confirm your booking. This will be deducted from your Quoted Amount.
                                            @endif --}}-->
                                        </p>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
                <!-- Booking Summary -->
                <div class="col-lg-5 order-lg-2 order-1">
                    <div class="booking-summary">
                        <div class="appointment-slot">
                            @if (!isset($existingAppointment) || $existingAppointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                <h3 class="inner-title mb-3">Select Date & Time
                                    <span id="select-time-slot" class="text-danger" style="display: none;">
                                        Please select a time slot.
                                    </span>
                                </h3>
                                <form id="appointment-form" action="{{ route('public.customer.appointment-booking-process') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="artist_id" value="{{ $quote->artist_id }}">
                                    <input type="hidden" name="quote_id" value="{{ $quote->id }}">
                                    <input type="hidden" id="selected_date" name="availability" value="{{ $selectedDate ?? '' }}" required>
                                    <input type="hidden" id="selected_time" name="start_time" required>
                                    <div class="row g-3 g-md-4">
                                        <div class="col-xxl-12">
                                            <input type="text" id="date-picker" class="form-control" placeholder="MM/DD/YYYY" required>
                                        </div>
                                        <div class="col-xxl-12">
                                            <p>Select a time to see available slots</p>
                                            <div class="loading-spinner" id="loading-spinner">
                                                <div class="spinner"></div>
                                            </div>
                                            <div id="time-slots" class="time-select d-flex gap-2 flex-wrap mt-3">
                                                <p>Select a date to see available slots.</p>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            @else
                                <h3 class="inner-title mb-3">Appointment Already Booked</h3>
                                <p style="color: #fff;">You already have an appointment booked. Click "View Appointment" to see details.</p>
                            @endif
                        </div>
                        <hr style="border-color:#fff">
                        <div class="mt-3">
                            <h3 class="inner-title mb-3">Booking Summary</h3>
                            <ul>
                                <li><span>Service</span> {{ $quote->design_name }}</li>
                                <li><span>Artist</span> {{ $quote->artist->name }}</li>
                                <li>
                                    <span>Date</span>
                                    <span id="summary-date">
                                        {{ $selectedDate
                                            ? \Carbon\Carbon::parse($selectedDate)->timezone('America/Los_Angeles')->format('m/d/Y')
                                            : \Carbon\Carbon::now('America/Los_Angeles')->format('m/d/Y') }}
                                    </span>
                                </li>
                                <li><span>Time</span> <span id="summary-time">Not selected</span></li>
                                <li><span>Duration</span> {{ $quote->estimate_time }} hours</li>
                            </ul>
                            <div class="total-box mt-4">

                                <p class="mb-2"><span>Quoted Amount</span> ${{ number_format($quote_price, 2) }}</p>
                                @if ($quote->deposit_required === 'Yes' && $quote->deposit_amount > 0)
                                    @if (isset($existingAppointment) && $existingAppointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                        <p><span>Deposit Already Submitted</span> ${{ number_format($existingAppointment->deposit_amount, 2) }}</p>
                                        <hr>
                                        <p class="fw-bold">
                                            <span class="fw-normal">Remaining Amount</span>
                                            ${{ number_format($quote_price - $existingAppointment->deposit_amount, 2) }}
                                        </p>
                                    @else
                                        <p><span>Deposit Due Now</span> ${{ number_format($quote->deposit_amount, 2) }}</p>
                                    @endif
                                @endif
                            </div>
                            @if (isset($existingAppointment))
                                @if ($existingAppointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                    <button type="submit" class="primary-btn btn w-100 mt-4" id="book-now-btn">
                                        Reschedule Now
                                    </button>
                                @else
                                    <a href="{{ route('public.customer.appointment-booking-success', $existingAppointment->appointment_identifier) }}"
                                        class="primary-btn btn w-100 mt-4">
                                        View Appointment
                                    </a>
                                @endif
                            @else
                                <button type="submit" class="primary-btn btn w-100 mt-4" id="book-now-btn">
                                    Book Now
                                </button>
                            @endif
                            <p class="artist-exp mt-2">
                                By booking you agree to our
                                <a href="https://tattoome.net/deposit-policy/" style="color: #28a745; text-decoration: underline;" target="_blank">cancellation policy</a>.
                                {{-- and
                                <a href="https://tattoome.net/privacy-policy-3/" style="color: #28a745; text-decoration: underline;" target="_blank">terms of service</a>. --}}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Travel confirmation modal -->
    @include('artists.direct-access-page.appointment-booking.partials.travel-confirmation-modal')
@endsection

@section('custom-js')

    <script>

        window.addEventListener('pageshow', function(event) {
            const appointmentBooked = sessionStorage.getItem('appointmentBooked');
            const isBackNavigation = event.persisted ||
                (window.performance && window.performance.getEntriesByType("navigation")[0]?.type === 'back_forward');

            if (isBackNavigation && appointmentBooked === 'true') {
                sessionStorage.removeItem('appointmentBooked');
                window.location.reload();
            }
        });

        const timeslotmsg = document.getElementById('select-time-slot');
        timeslotmsg.style.display = 'none';

        // Function to fetch available time slots
        function fetchTimeSlots(date, artistId, durationHours, quoteId) {
            const loadingSpinner = document.getElementById('loading-spinner');
            const timeSlotsContainer = document.getElementById('time-slots');

            loadingSpinner.style.display = 'block';
            timeSlotsContainer.innerHTML = '<p>Loading available slots...</p>';

            fetch(`{{ route('public.customer.get-available-slots') }}?date=${date}&artist_id=${artistId}&duration_hours=${durationHours}&quote_id=${quoteId}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                }
            })
            .then(response => response.json())
            .then(data => {
                loadingSpinner.style.display = 'none';
                if (data.success && data.slots.length > 0) {
                    timeSlotsContainer.innerHTML = '';
                    data.slots.forEach(slot => {
                        const slotElement = document.createElement('label');
                        slotElement.className = 'time-slot';
                        const [startTime] = slot.split(' - ');
                        slotElement.dataset.time = startTime;
                        slotElement.innerHTML = `
                            <input type="radio" name="time_slot" value="${startTime}" style="display: none;">
                            ${slot}
                        `;
                        slotElement.addEventListener('click', function() {
                            document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
                            this.classList.add('selected');
                            const timeString = this.dataset.time;
                            const [time, modifier] = timeString.split(' ');
                            let [hours, minutes] = time.split(':');
                            if (modifier === 'PM' && hours !== '12') {
                                hours = parseInt(hours, 10) + 12;
                            } else if (modifier === 'AM' && hours === '12') {
                                hours = '00';
                            }
                            const time24 = `${hours}:${minutes}`;
                            document.getElementById('selected_time').value = time24;
                            document.getElementById('summary-time').textContent = this.dataset.time;
                        });
                        timeSlotsContainer.appendChild(slotElement);
                    });
                } else {
                    timeSlotsContainer.innerHTML = '<p>No available slots for this date and duration.</p>';
                }
            })
            .catch(error => {
                loadingSpinner.style.display = 'none';
                timeSlotsContainer.innerHTML = '<p>Error loading available slots. Please try again.</p>';
                console.error('Error:', error);
            });
        }

        // Set today's date as default and fetch slots
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Flatpickr
            // const today = new Date();
            // const month = String(today.getMonth() + 1).padStart(2, '0');
            // const day = String(today.getDate()).padStart(2, '0');
            // const year = today.getFullYear();
            // const todayFormatted = `${month}/${day}/${year}`;
            // Initialize Flatpickr
            flatpickr("#date-picker", {
                dateFormat: "m/d/Y", // Set the date format to MM/DD/YYYY
                defaultDate: "today", // Set the default date to today
                minDate: "today", // Minimum selectable date is today
                onChange: function(selectedDates, dateStr, instance) {
                    const date = dateStr;
                    document.getElementById('selected_date').value = date;

                    // Format the selected date as MM/DD/YYYY for display
                    const dateObj = new Date(dateStr);
                    const month = String(dateObj.getMonth() + 1).padStart(2, '0');
                    const day = String(dateObj.getDate()).padStart(2, '0');
                    const year = dateObj.getFullYear();
                    document.getElementById('summary-date').textContent = `${month}/${day}/${year}`;

                    fetchTimeSlots(date, {{ $quote->artist_id }}, {{ $quote->estimate_time }}, {{ $quote->id }});
                }
            });

            // Set today's date as default for display
            const today = new Date();
            const month = String(today.getMonth() + 1).padStart(2, '0');
            const day = String(today.getDate()).padStart(2, '0');
            const year = today.getFullYear();
            const todayFormatted = `${month}/${day}/${year}`;
            // document.getElementById('summary-date').textContent = `${month}/${day}/${year}`;

            // Set today's date as default for display
            document.getElementById('summary-date').textContent = todayFormatted;

            // Fetch time slots for today on page load
            fetchTimeSlots(todayFormatted, {{ $quote->artist_id }}, {{ $quote->estimate_time }}, {{ $quote->id }});

            // Check if the "Book Now" button exists before adding the event listener
            const bookNowBtn = document.getElementById('book-now-btn');
            if (bookNowBtn) {
                bookNowBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const form = document.getElementById('appointment-form');
                    const loadingSpinner = document.getElementById('loading-spinner');

                    // Validate if a time slot is selected
                    const selectedTime = document.getElementById('selected_time').value;
                    const timeslotmsg = document.getElementById('select-time-slot');
                    timeslotmsg.style.display = 'none';
                    if (!selectedTime) {
                        timeslotmsg.style.display = 'block';
                        return;
                    }

                    bookNowBtn.disabled = true;
                    bookNowBtn.textContent = 'Processing...';
                    loadingSpinner.style.display = 'block';

                    submitBooking(form, null);
                });
            }
        });

        // Posts the booking form. When the artist is travelling on the selected date the
        // server asks for confirmation, so show the travel modal and re-submit on confirm.
        function submitBooking(form, travelConfirmed) {
            const loadingSpinner = document.getElementById('loading-spinner');
            const bookNowBtn = document.getElementById('book-now-btn');
            const buttonLabel = '@if (isset($existingAppointment) && $existingAppointment->appointment_status === "RESCHEDULE_REQUESTED") Reschedule Now @else Book Now @endif';

            const formData = new FormData(form);
            if (travelConfirmed) {
                formData.append('travel_confirmed', '1');
            }

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                }
            })
            .then(response => response.json())
            .then(data => {
                bookNowBtn.disabled = false;
                bookNowBtn.textContent = buttonLabel;
                loadingSpinner.style.display = 'none';

                if (data.success) {
                    sessionStorage.setItem('appointmentBooked', 'true');
                    window.location.href = data.redirect_url;
                } else if (data.requires_travel_confirmation) {
                    window.showTravelConfirmation(
                        data.travel,
                        data.message,
                        function () {
                            bookNowBtn.disabled = true;
                            bookNowBtn.textContent = 'Processing...';
                            loadingSpinner.style.display = 'block';
                            submitBooking(form, true);
                        },
                        function () {
                            document.getElementById('selected_time').value = '';
                            document.getElementById('summary-time').textContent = '';
                        }
                    );
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                bookNowBtn.disabled = false;
                bookNowBtn.textContent = buttonLabel;
                loadingSpinner.style.display = 'none';
                alert('An error occurred. Please try again.');
                console.error('Error:', error);
            });
        }

        // Date picker change event
        document.getElementById('date-picker').addEventListener('change', function() {
            const date = this.value;
            document.getElementById('selected_date').value = date;

            // Format the selected date as MM/DD/YYYY for display
            const dateObj = new Date(date);
            const month = String(dateObj.getMonth() + 1).padStart(2, '0');
            const day = String(dateObj.getDate()).padStart(2, '0');
            const year = dateObj.getFullYear();
            document.getElementById('summary-date').textContent = `${month}/${day}/${year}`;

            fetchTimeSlots(date, {{ $quote->artist_id }}, {{ $quote->estimate_time }}, {{ $quote->id }});
        });
    </script>
@endsection
