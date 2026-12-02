@php
    $artistVerificationCompletedStatuses = [
        'DEPOSIT_VERIFIED',
        'CONFIRMED',
        'RESCHEDULED',
        'CANCELLATION_REQUESTED',
        'CANCELLED',
        'REFUND_INITIATED',
        'REFUND_COMPLETED',
    ];
    $artistConfirmationStatuses = [
        'CONFIRMED',
        'RESCHEDULED',
        'CANCELLATION_REQUESTED',
        'CANCELLED',
        'REFUND_INITIATED',
        'REFUND_COMPLETED',
    ];
    $deposit_amount = $appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED' ? 0 : ($appointment->deposit_amount ?? 0);
    $readOnly = in_array($appointment->appointment_status, ['CANCELLATION_REQUESTED', 'CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED']);
    $previousSlot = \Carbon\Carbon::parse($appointment->start_datetime)->format('h:00 A');
    $previousDate = \Carbon\Carbon::parse($appointment->start_datetime)->format('Y-m-d');
@endphp

@extends('artists.front-layouts.app')
@section('title', 'Customer | Cancel Appointment')
@section('custom-css')
    <style>
        .status-icon { font-size: 24px; }
        .status-pending { color: #FFD700; }
        .status-submitted { color: #28a745; }
        .status-verified { color: #28a745; }
        .status-failed { color: #dc3545; }
        .time-slot.selected { background-color: #FFD700; color: #000; font-weight: bold; }
        .cancellation-form { background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-top: 20px; }
        .cancellation-form h3 { color: #dc3545; }
        .cancellation-btn { background-color: #dc3545; color: white; }
        .cancellation-btn:hover { background-color: #c82333; }
        .success-message { background-color: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
    </style>
@endsection
@section('content')
    <!-- Hero Banner -->
    <section class="hero-banner text-center" style="background-image: url('{{ asset('assets/images/banner-img.png') }}')">
        <div class="container">
            <div class="row">
                <div class="col-md-10 mx-auto">
                    <h1 class="banner-title">Cancel Appointment</h1>
                    <p>Cancel your appointment if you no longer need it.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Appointment Info -->
    <section class="appointment-info py-50">
        <div class="container">
            <div class="row g-3 g-md-4">
                <!-- Left Column: Artist and Quote Details -->
                <div class="col-lg-7 order-lg-1 order-2">
                    <div class="artist-appointment-box">
                        <!-- Appointment ID and Status -->
                        <div class="requested-id d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <span class="artist-exp">Appointment ID</span>
                                <p class="fw-semibold">{{ $appointment->appointment_identifier }}</p>
                            </div>
                            <div class="session-tag">
                                @if ($appointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                    Reschedule Requested
                                @elseif ($appointment->appointment_status === 'RESCHEDULED')
                                    Rescheduled
                                @elseif ($appointment->appointment_status === 'CONFIRMED')
                                    Confirmed
                                @elseif ($appointment->appointment_status === 'CANCELLATION_REQUESTED')
                                    Cancellation Requested
                                @elseif ($appointment->appointment_status === 'CANCELLED')
                                    Cancelled
                                @elseif ($appointment->appointment_status === 'REFUND_INITIATED')
                                    Refund Initiated
                                @elseif ($appointment->appointment_status === 'REFUND_COMPLETED')
                                    Refunded
                                @endif
                            </div>
                        </div>
                        <hr>

                        <!-- What Happens Next? -->
                        <div class="what-next">
                            <h2 class="inner-title mb-4">What Happens Next?ss</h2>
                            <ul>
                                @if (empty($appointment->deposit_amount) && $appointment->deposit_required === 'Yes')
                                <li>
                                    <div class="icon-circle">
                                        @if(in_array($appointment->appointment_status, $artistConfirmationStatuses))
                                            <i class="fas fa-check-circle status-icon status-verified"></i>
                                        @else
                                            <i class="fas fa-envelope status-icon status-pending"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="artist-exp">Majority of Artists Require a Deposit, Please check your email and/or go to the Appointments Section to Pay.</p>
                                        {{-- <p class="fw-medium">Confirmation</p>
                                        <p class="artist-exp">After verification, you'll receive confirmation via email and in-app notification.</p> --}}
                                    </div>
                                </li>
                                @elseif ($appointment->deposit_required === 'Yes')
                                    <li>
                                        <div class="icon-circle">
                                            @if (!empty($appointment->deposit_amount) && $appointment->deposit_amount > 0)
                                                <i class="fas fa-check-circle status-icon status-submitted"></i>
                                            @else
                                                <i class="fas fa-hourglass-half status-icon status-pending"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="fw-medium">Deposit Required</p>
                                            @if ($appointment->appointment_status === 'CANCELLATION_REQUESTED')
                                                <p class="artist-exp">Your deposit of ${{ number_format($appointment->quote->deposit_amount, 2) }} will be refunded.</p>
                                            @elseif($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                                <p class="artist-exp">Please pay the ${{ number_format($appointment->quote->deposit_amount, 2) }} deposit to proceed with your booking. You will receive an email with instructions to submit the Deposit Transaction ID if applicable.</p>
                                            @else
                                                <p class="artist-exp">Please pay the ${{ number_format($appointment->quote->deposit_amount, 2) }} deposit to proceed with your booking. You will receive an email with instructions to submit the Deposit Transaction ID if applicable.</p>
                                            @endif
                                        </div>
                                    </li>
                                    <li>
                                        <div class="icon-circle">
                                            @if(in_array($appointment->appointment_status, $artistVerificationCompletedStatuses))
                                                <i class="fas fa-check-circle status-icon status-verified"></i>
                                            @elseif($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                                <i class="fas fa-times-circle status-icon status-failed"></i>
                                            @else
                                                <i class="fas fa-hourglass-half status-icon status-pending"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="fw-medium">Artist Verification</p>
                                            @if($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                                <p class="artist-exp text-danger">Deposit verification failed. Please try again or contact support.</p>
                                            @else
                                                <p class="artist-exp">Once the deposit is submitted, the artist will review and verify the payment.</p>
                                            @endif
                                        </div>
                                    </li>
                                    <li>
                                        <div class="icon-circle">
                                            @if(in_array($appointment->appointment_status, $artistConfirmationStatuses))
                                                <i class="fas fa-check-circle status-icon status-verified"></i>
                                            @else
                                                <i class="fas fa-envelope status-icon status-pending"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="fw-medium">Confirmation</p>
                                            <p class="artist-exp">After verification, you’ll receive confirmation via email and in-app notification.</p>
                                        </div>
                                    </li>
                                @else

                                <li>
                                    <div class="icon-circle">
                                        @if(in_array($appointment->appointment_status, $artistConfirmationStatuses))
                                            <i class="fas fa-check-circle status-icon status-verified"></i>
                                        @else
                                            <i class="fas fa-envelope status-icon status-pending"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="fw-medium">Confirmation</p>
                                        <p class="artist-exp">After verification, you'll receive confirmation via email and in-app notification.</p>
                                    </div>
                                </li>
                                @endif
                            </ul>
                        </div>
                        <hr>

                        <!-- Artist Profile -->
                        <div class="artist-profile d-flex">
                            <a href="{{ route('public.artists.show', $appointment->artist->username ?? '') }}" target="_blank">
                                @if (!empty($appointment->artist->profile_image) && Storage::disk('public')->exists('ProfileImage/' . $appointment->artist->profile_image))
                                    <img class="img-fluid" src="{{ asset('storage/ProfileImage/' . $appointment->artist->profile_image) }}" alt="{{ $appointment->artist->name ?? '' }}" width="108" height="108">
                                @else
                                    <img class="img-fluid" src="{{ asset('nouserimg.png') }}" alt="{{ $appointment->artist->name ?? '' }}" width="108" height="108">
                                @endif
                            </a>
                            <div>
                                <h2 class="inner-title d-flex align-items-center gap-3">
                                    <a href="{{ route('public.artists.show', $appointment->artist->username ?? '') }}" target="_blank">
                                        {{ $appointment->artist->name ?? '' }}
                                    </a>
                                    @if (isset($appointment->artist->artistData) && $appointment->artist->artistData->certified_professionals == 'yes')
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
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($appointment->artist->address ?? 'N/A') }}" target="_blank">
                                        {{ $appointment->artist->address ?? 'N/A' }}
                                    </a>
                                    <span class="artist-exp ms-3">{{ $appointment->artist->artistData->years_in_trade ?? '0' }} Years</span>
                                </div>
                                </div>
                            </div>
                        </div>
                        <hr>

                        <!-- Quote Details -->
                        <div class="quote-details">
                            <div class="quote-details-head d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <p class="studio-name mb-1">Quote Details</p>
                                </div>
                            </div>

                            <ul class="details-list d-flex flex-wrap mt-4">
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/design-name.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Design Name</span> {{ $appointment->quote->design_name ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/size.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Size</span> {{ $appointment->quote->size ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/time-frame.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Time Frame</span> {{ $appointment->quote->when_get_tattooed ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/placement.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Placement</span> {{ $appointment->quote->front_back_view ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/color-style.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Color Style</span> {{ $appointment->quote->color ?? 'N/A' }}</div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/budget.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Budget</span> {{ $appointment->quote->budget ?? 'N/A' }}</div>
                                </li>
                                <!-- Previous Appointment Slot -->
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/appointment-date-Time.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div>
                                        <span>Appointment Date & Time</span>
                                        <div class="previous-slot">
                                            <p>
                                                <strong>Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}<br>
                                                <strong>Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}
                                            </p>
                                        </div>
                                    </div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/quote-created-on.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Quote Created On</span> {{ date('d-m-Y', strtotime($appointment->quote->created_at)) }}</div>
                                </li>
                                <li class="w-100 flex-column gap-1">
                                    <span>Description</span>
                                    {{ $appointment->quote->description ?? 'N/A' }}
                                </li>
                            </ul>
                            <ul class="price-with-duration details-list d-flex flex-wrap mt-4">
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/total-quote-price.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div>
                                        <span>Total Quote Price</span>
                                        ${{ number_format($appointment->total_quote, 2) }}
                                    </div>
                                </li>
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/duration.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Duration</span> {{ $appointment->quote->estimate_time }} hours</div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Booking Summary -->
                <div class="col-lg-5 order-lg-2 order-1">
                    <div class="booking-summary">
                        <div class="appointment-slot">
                            <h3 class="inner-title mb-3">Appointment Details</h3>
                            <ul>
                                <li><span>Service</span> {{ $appointment->quote->design_name }}</li>
                                <li><span>Artist</span> {{ $appointment->artist->name ?? '' }}</li>
                                <li><span>Date</span> <span id="summary-date">{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</span></li>
                                <li><span>Time</span> <span id="summary-time">{{ date('h:i A', strtotime($appointment->start_datetime)) }} to {{ date('h:i A', strtotime($appointment->end_datetime)) }}</span></li>
                                <li><span>Duration</span> {{ $appointment->quote->estimate_time }} hours</li>
                            </ul>
                            <div class="total-box mt-4">
                                <p class="mb-2"><span>Quoted Amount</span> ${{ number_format($appointment->total_quote, 2) }}</p>
                                @if ($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0)
                                    <p id="deposit-status-section">
                                        <span>Deposit Status</span>
                                        @if ($appointment->appointment_status === 'CANCELLATION_REQUESTED' || $appointment->appointment_status === 'CANCELLED' || $appointment->appointment_status === 'REFUND_INITIATED')
                                            <!-- {{--<span class="text-warning">Refund will be initiated (${{ number_format($appointment->deposit_amount, 2) }})</span> --}}-->
                                            <span class="text-success">Submitted (${{ number_format($appointment->deposit_amount, 2) }})</span>

                                        @elseif($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                            <span class="text-danger">Failed (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                        @else
                                            <span class="text-success">Submitted (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                        @endif
                                    </p>
                                @endif
                            </div>

                            @if ($readOnly)
                                <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="primary-btn btn w-100 mt-4">
                                    View Appointment
                                </a>
                            @else
                                <!-- Cancellation Form -->
                                <hr>
                                <div class="deposit-payment deposit-required">
                                    <h3 class="inner-title">Appointment Cancellation</h3>
                                    <p>You are about to cancel your appointment scheduled for:</p>

                                    <div class="appointment-details mb-3">
                                        <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</p>
                                        <p><strong>Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}</p>
                                        @if($appointment->deposit_amount > 0)
                                            <p><strong>Deposited Amount:</strong> ${{ number_format($appointment->deposit_amount, 2) }}</p>
                                            <p><strong>Payment Method:</strong> {{ $appointment->payment_method ?? 'N/A' }}</p>
                                            <!-- <p><small>Your deposit will be refunded after cancellation. It may take 5–7 working business days after cancellation. Once the artist initiates the deposit refund, you will be notified via email.</small></p> -->
                                        @endif
                                    </div>

                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="confirmCancellation" required>
                                        <label class="form-check-label" for="confirmCancellation">
                                            I confirm that I wish to cancel this appointment and possibly forfeit my deposit as written in the
                                            <a href="https://tattoome.net/deposit-policy/" style="color: #28a745; text-decoration: underline;" target="_blank">cancellation policy</a>.
                                        </label>
                                    </div>

                                    <button type="button" class="primary-btn btn w-100" id="cancelAppointmentBtn">
                                        Confirm Cancellation
                                    </button>
                                </div>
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
        document.addEventListener('DOMContentLoaded', function() {
            @if(!$readOnly)
                // Handle the cancellation button click
                document.getElementById('cancelAppointmentBtn').addEventListener('click', function() {
                    const isConfirmed = document.getElementById('confirmCancellation').checked;

                    if (!isConfirmed) {
                        // Show error message in the UI instead of alert
                        const errorElement = document.createElement('div');
                        errorElement.className = 'alert alert-danger mt-3';
                        errorElement.textContent = 'Please confirm that you want to cancel this appointment.';
                        document.querySelector('.deposit-payment').prepend(errorElement);

                        // Remove the error after 5 seconds
                        setTimeout(() => errorElement.remove(), 5000);
                        return;
                    }

                    const cancelBtn = document.getElementById('cancelAppointmentBtn');
                    const originalText = cancelBtn.textContent;

                    cancelBtn.disabled = true;
                    cancelBtn.textContent = 'Processing...';

                    fetch("{{ route('public.customer.cancel-appointment-request', $appointment->appointment_identifier) }}", {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        }
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Update deposit status immediately
                            const depositStatusSection = document.getElementById('deposit-status-section');
                           const appointmentStatus = @json($appointment->appointment_status ?? '');

                            /*if (depositStatusSection) {
                                depositStatusSection.innerHTML = `
                                    <span>Deposit Status</span>
                                    <span class="text-warning">Refund will be initiated (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                `;
                            }*/

                            if (depositStatusSection && appointmentStatus !== 'DEPOSIT_VERIFICATION_FAILED') {
                                depositStatusSection.innerHTML = `
                                    <span>Deposit Status</span>
                                    <span class="text-success">Submitted  (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                `;
                            }

                            // Update the status tag
                            const statusTag = document.querySelector('.session-tag');
                            if (statusTag) {
                                //statusTag.textContent = 'Cancellation Requested';
                                statusTag.textContent = 'Cancelled';
                            }

                            // Show success message in the UI (keeping the exact same format as before)
                            const depositPaymentDiv = document.querySelector('.deposit-payment');
                            depositPaymentDiv.innerHTML = `
                                <div class="text-center py-3">
                                    <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                                    <h5>Appointment Cancelled</h5>
                                    <p>${data.message || 'Your Appointment Is Cancelled Successfully.'}</p>
                                    <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="primary-btn btn w-100 mt-3">
                                        View Appointment
                                    </a>
                                </div>
                            `;
                        } else {
                            // Show error message in the UI
                            const errorElement = document.createElement('div');
                            errorElement.className = 'alert alert-danger mt-3';
                            errorElement.textContent = data.message || 'An error occurred while processing your request.';
                            document.querySelector('.deposit-payment').prepend(errorElement);

                            // Reset button state
                            cancelBtn.disabled = false;
                            cancelBtn.textContent = originalText;
                        }
                    })
                    .catch(error => {
                        // Reset button state
                        cancelBtn.disabled = false;
                        cancelBtn.textContent = originalText;

                        // Show error message in the UI
                        const errorElement = document.createElement('div');
                        errorElement.className = 'alert alert-danger mt-3';
                        errorElement.textContent = 'An error occurred while processing your request.';

                        document.querySelector('.deposit-payment').prepend(errorElement);
                        console.error('Error:', error);
                    });
                });
            @endif
        });
    </script>
@endsection
