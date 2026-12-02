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

    $checkDepositedAmount = $appointment->deposit_required === 'Yes' && !empty($appointment->deposit_amount) && $appointment->deposit_amount > 0;

    $deposit_amount = $appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED' ? 0 : ($appointment->deposit_amount ?? 0);
    $readOnly = in_array($appointment->appointment_status, ['RESCHEDULED', 'CANCELLATION_REQUESTED', 'CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED']);
    $readOnlyAndAttempts = in_array($appointment->appointment_status, ['CANCELLATION_REQUESTED', 'CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED']) || ($appointment->reschedule_count >= 3);
    $previousSlot = \Carbon\Carbon::parse($appointment->start_datetime)->format('h:00 A');
    $previousDate = \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y'); // Changed to MM/DD/YYYY
@endphp

@extends('artists.front-layouts.app')
@section('title', 'Customer | Reschedule Appointment')
@section('custom-css')
    <style>
        .status-icon { font-size: 24px; }
        .status-pending { color: #FFD700; }
        .status-submitted { color: #28a745; }
        .status-verified { color: #28a745; }
        .status-failed { color: #dc3545; }
        .time-slot.selected { background-color: #FFD700; color: #000; font-weight: bold; }
        .time-slot.disabled {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
            opacity: 0.7;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endsection
@section('content')
    <!-- Hero Banner -->
    <section class="hero-banner text-center" style="background-image: url('{{ asset('assets/images/banner-img.png') }}')">
        <div class="container">
            <div class="row">
                <div class="col-md-10 mx-auto">
                    <h1 class="banner-title">Reschedule Appointment</h1>
                    <p>Select a new date and time for your appointment.</p>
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
                            <h2 class="inner-title mb-4">What Happens Next?</h2>
                            <ul>
                                @if ($appointment->deposit_required === 'Yes')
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
                                            @if ($appointment->appointment_status === 'RESCHEDULE_REQUESTED' || $appointment->appointment_status === 'CONFIRMED')
                                                <p class="artist-exp">Your deposit of ${{ number_format($appointment->quote->deposit_amount, 2) }} has been carried forward for this rescheduled appointment.</p>
                                            @elseif($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                                <p class="artist-exp">Please pay the ${{ number_format($appointment->quote->deposit_amount, 2) }} deposit to proceed with your booking. You will receive an email with instructions to submit the Deposit Transaction ID if applicable.</p>
                                            @else
                                                <p class="artist-exp">Please pay the ${{ number_format($appointment->quote->deposit_amount, 2) }} deposit to proceed with your booking. You will receive an email with instructions to submit the Deposit Transaction ID if applicable.</p>
                                            @endif
                                        </div>
                                    </li>
                                    <li>
                                        <div class="icon-circle">
                                            @if(in_array($appointment->appointment_status, $artistVerificationCompletedStatuses) && $checkDepositedAmount)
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
                                            @elseif ($appointment->appointment_status === 'RESCHEDULE_REQUESTED' || $appointment->appointment_status === 'CONFIRMED')
                                             <p class="artist-exp">The artist verified your deposit of ${{ number_format($appointment->quote->deposit_amount, 2) }} and has applied it to your next appointment.</p>
                                            @else
                                                <p class="artist-exp">Once the deposit is submitted, the artist will review and verify the payment.</p>
                                            @endif
                                        </div>
                                    </li>
                                @endif
                                <li>
                                    <div class="icon-circle">
                                        @if(in_array($appointment->appointment_status, $artistConfirmationStatuses) && $checkDepositedAmount)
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
                            </ul>
                        </div>
                        <hr>

                        <!-- Artist Profile -->
                        <div class="artist-profile d-flex">
                            <a href="{{ route('public.artists.show', $appointment->artist->username) }}" target="_blank">
                                @if (!empty($appointment->artist->profile_image) && Storage::disk('public')->exists('ProfileImage/' . $appointment->artist->profile_image))
                                    <img class="img-fluid" src="{{ asset('storage/ProfileImage/' . $appointment->artist->profile_image) }}" alt="{{ $appointment->artist->name }}" width="108" height="108">
                                @else
                                    <img class="img-fluid" src="{{ asset('nouserimg.png') }}" alt="{{ $appointment->artist->name }}" width="108" height="108">
                                @endif
                            </a>
                            <div>
                                <h2 class="inner-title d-flex align-items-center gap-3">
                                    <a href="{{ route('public.artists.show', $appointment->artist->username) }}" target="_blank">
                                        {{ $appointment->artist->name }}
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
                                <!-- Old booked Appointment Slot -->
                                @if ($readOnly)
                                    <li>
                                        <div class="icon-circle">
                                            <img class="img-fluid" src="{{ asset('assets/images/old-booked-appointment-slot.png') }}" alt="img" width="25" height="25">
                                        </div>
                                        <div>
                                            <span>Old booked Appointment Slot</span>
                                            <div class="previous-slot">
                                                <p>
                                                    <strong>Date:</strong> {{ \Carbon\Carbon::parse($appointment->old_start_datetime)->format('m/d/Y') }}<br>
                                                    <strong>Time:</strong> {{ \Carbon\Carbon::parse($appointment->old_start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->old_end_datetime)->format('h:i A') }}
                                                </p>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="icon-circle">
                                            <img class="img-fluid" src="{{ asset('assets/images/old-booked-appointment-slot.png') }}" alt="img" width="25" height="25">
                                        </div>
                                        <div>
                                            <span>New booked Appointment Slot</span>
                                            <div class="previous-slot">
                                                <p>
                                                    <strong>Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}<br>
                                                    <strong>Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}
                                                </p>
                                            </div>
                                        </div>
                                    </li>
                                @else
                                    <li>
                                        <div class="icon-circle">
                                            <img class="img-fluid" src="{{ asset('assets/images/old-booked-appointment-slot.png') }}" alt="img" width="25" height="25">
                                        </div>
                                        <div>
                                            <span>Old booked Appointment Slot</span>
                                            <div class="previous-slot">
                                                <p>
                                                    <strong>Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}<br>
                                                    <strong>Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}
                                                </p>
                                            </div>
                                        </div>
                                    </li>
                                @endif
                                <li>
                                    <div class="icon-circle">
                                        <img class="img-fluid" src="{{ asset('assets/images/quote-created-on.png') }}" alt="img" width="25" height="25">
                                    </div>
                                    <div><span>Quote Created On</span> {{ date('m/d/Y', strtotime($appointment->quote->created_at)) }}</div>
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
                            <h3 class="inner-title mb-3">Select Date & Time</h3>
                            <form id="appointment-form" action="{{ route('public.customer.appointment-booking-process') }}" method="POST">
                                @csrf
                                <input type="hidden" name="artist_id" value="{{ $appointment->artist_id }}">
                                <input type="hidden" name="quote_id" value="{{ $appointment->quote_id }}">
                                <input type="hidden" id="selected_date" name="availability" value="{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}" required>
                                <input type="hidden" id="selected_time" name="start_time" value="{{ $appointment->start_time }}" required>
                                <div class="row g-3 g-md-4">
                                    <div class="col-xxl-12">
                                        <input type="text" id="date-picker" class="form-control" placeholder="MM/DD/YYYY" value="{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}" {{ $readOnly ? 'readonly' : '' }}>
                                    </div>
                                    <div class="col-xxl-12">
                                        @if ($readOnly)
                                            <p>New booked Appointment Slot</p>
                                            <div class="previous-slot">
                                                <p>
                                                    <strong>Date:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}<br>
                                                    <strong>Time:</strong> {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:i A') }} to {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:i A') }}
                                                </p>
                                            </div>
                                        @else
                                            <p id="time-slots-label">Select a time to see available slots</p>
                                        @endif
                                        <p id="time-slot-message" style="color: red; display: none;">Please select a time slot.</p>
                                        <div class="loading-spinner" id="loading-spinner">
                                            <div class="spinner"></div>
                                        </div>
                                        <div id="time-slots" class="time-select d-flex gap-2 flex-wrap mt-3">
                                            @if($readOnly)
                                                @php
                                                    $startTime = \Carbon\Carbon::parse($appointment->start_datetime);
                                                    $endTime = \Carbon\Carbon::parse($appointment->end_datetime);
                                                    $currentSlot = $startTime->copy();
                                                @endphp
                                                @while($currentSlot <= $endTime)
                                                    <label class="time-slot disabled" data-time="{{ $currentSlot->format('h:00 A') }}">
                                                        <input type="radio" name="time_slot" value="{{ $currentSlot->format('h:00 A') }}" style="display: none;" disabled>
                                                        {{ $currentSlot->format('h:00 A') }}
                                                    </label>
                                                    @php
                                                        $currentSlot->addHour();
                                                    @endphp
                                                @endwhile
                                            @else
                                                @if(!empty($availableSlots))
                                                    @foreach($availableSlots as $slot)
                                                        <label class="time-slot {{ $slot === $previousSlot && $appointment->availability === $previousDate ? 'selected' : '' }}" data-time="{{ $slot }}">
                                                            <input type="radio" name="time_slot" value="{{ $slot }}" style="display: none;" {{ $slot === $previousSlot && $appointment->availability === $previousDate ? 'checked' : '' }}>
                                                            {{ $slot }}
                                                        </label>
                                                    @endforeach
                                                @else
                                                    <p>No available slots for this date and duration.</p>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <hr style="border-color:#fff">
                        <div class="mt-3">
                            <h3 class="inner-title mb-3">Booking Summary</h3>
                            <ul>
                                <li><span>Service</span> {{ $appointment->quote->design_name }}</li>
                                <li><span>Artist</span> {{ $appointment->artist->name }}</li>
                                <li><span>Date</span> <span id="summary-date">{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</span></li>
                                <li><span>Time</span> <span id="summary-time">{{ date('h:i A', strtotime($appointment->start_datetime)) }} to {{ date('h:i A', strtotime($appointment->end_datetime)) }}</span></li>
                                <li><span>Duration</span> {{ $appointment->quote->estimate_time }} hours</li>
                            </ul>
                            <div class="total-box mt-4">
                                <p class="mb-2"><span>Quoted Amount</span> ${{ number_format($appointment->total_quote, 2) }}</p>
                                @if ($appointment->deposit_required === 'Yes' && $appointment->deposit_amount > 0)
                                    <p>
                                        <span>Deposit Status</span>
                                        @if ($appointment->appointment_status === 'RESCHEDULE_REQUESTED')
                                            <span class="text-warning">Deposit Carried Forward (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                        @elseif($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                            <span class="text-danger">Failed
                                            (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                        @else
                                            <span class="text-success">Submitted (${{ number_format($appointment->deposit_amount, 2) }})</span>
                                        @endif
                                    </p>
                                    <hr>
                                    @if($appointment->appointment_status === 'DEPOSIT_VERIFICATION_FAILED')
                                        <p class="fw-bold">
                                            <span class="fw-normal">Remaining Amount</span>
                                            ${{ number_format($appointment->total_quote, 2) }}
                                        </p>
                                    @else
                                        <p class="fw-bold">
                                            <span class="fw-normal">Remaining Amount</span>
                                            ${{ number_format($appointment->total_quote - $appointment->deposit_amount, 2) }}
                                        </p>
                                    @endif
                                @endif
                            </div>
                            @if ($readOnlyAndAttempts)
                                <a href="{{ route('public.customer.appointment-booking-success', $appointment->appointment_identifier) }}" class="primary-btn btn w-100 mt-4">
                                    View Appointment
                                </a>
                            @else
                                <button type="submit" class="primary-btn btn w-100 mt-4" id="book-now-btn">
                                    Reschedule Now
                                </button>
                            @endif
                            <p class="artist-exp mt-2">
                                By rescheduling, you agree to our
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
@endsection

@section('custom-js')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .swal2-popup.travel-swal-popup {
            background-color: #000000;
            border: 1px solid #505050;
            border-radius: 20px;
        }
        .swal2-title.travel-swal-title {
            color: #ffffff;
            font-size: 20px;
            font-weight: 600;
        }
        .swal2-html-container.travel-swal-body {
            color: #ffffff;
        }
        .swal2-popup.travel-swal-popup .swal2-confirm {
            font-weight: 600;
            border-radius: 10px;
            color: #020202 !important;
        }
    </style>
    <script>

        window.addEventListener('pageshow', function(event) {
            const appointmentRescheduled = sessionStorage.getItem('appointmentRescheduled');
            const isBackNavigation = event.persisted ||
                                    (window.performance && window.performance.getEntriesByType("navigation")[0]?.type === 'back_forward');

            if (isBackNavigation && appointmentRescheduled === 'true') {
                sessionStorage.removeItem('appointmentRescheduled');
                window.location.reload();
            }
        });

        function fetchTimeSlots(date, artistId, durationHours, quoteId) {
            const loadingSpinner = document.getElementById('loading-spinner');
            const timeSlotsContainer = document.getElementById('time-slots');
            const timeSlotsLabel = document.querySelector('#time-slots-label');
            const bookNowBtn = document.getElementById('book-now-btn');
            const timeSlotMessage = document.getElementById('time-slot-message');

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
                        slotElement.dataset.time = slot;
                        slotElement.innerHTML = `<input type="radio" name="time_slot" value="${slot}" style="display: none;">${slot}`;

                        if (date === '{{ $previousDate }}') {
                            const slotTime = new Date(`1970-01-01 ${slot}`);
                            const startTime = new Date(`1970-01-01 {{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:00 A') }}`);
                            const endTime = new Date(`1970-01-01 {{ \Carbon\Carbon::parse($appointment->end_datetime)->format('h:00 A') }}`);
                            if (slotTime >= startTime && slotTime <= endTime) {
                                slotElement.classList.add('disabled');
                                slotElement.style.pointerEvents = 'none';
                            }
                        }

                        slotElement.addEventListener('click', function() {
                            if (!this.classList.contains('disabled')) {
                                document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
                                this.classList.add('selected');
                                document.getElementById('selected_time').value = this.dataset.time;
                                document.getElementById('summary-time').textContent = this.dataset.time;
                                if (bookNowBtn) bookNowBtn.disabled = false;
                                if (timeSlotMessage) timeSlotMessage.style.display = 'none';
                            }
                        });
                        timeSlotsContainer.appendChild(slotElement);
                    });

                    if (date === '{{ $previousDate }}') {
                        document.getElementById('summary-time').textContent = '{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('h:00 A') }}';
                    }
                } else {
                    timeSlotsContainer.innerHTML = '<p>No available slots for this date and duration.</p>';
                    if (bookNowBtn) bookNowBtn.disabled = true;
                    if (timeSlotMessage) timeSlotMessage.style.display = 'block';
                }
            })
            .catch(error => {
                loadingSpinner.style.display = 'none';
                timeSlotsContainer.innerHTML = '<p>Error loading available slots. Please try again.</p>';
                console.error('Error:', error);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const datePickerInput = document.getElementById('date-picker');
            const previousDate = '{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}';
            const today = new Date();
            const bookNowBtn = document.getElementById('book-now-btn');
            const readOnly = {{ $readOnly ? 'true' : 'false' }};

            // ============================================
            // RESCHEDULE COUNT
            // ============================================
            const rescheduleCount = {{ $appointment->reschedule_count ?? 0 }};
            const appointmentIdentifier = '{{ $appointment->appointment_identifier ?? "N/A" }}';

            // Initialize Flatpickr
            const fp = flatpickr(datePickerInput, {
                dateFormat: "m/d/Y",
                minDate: today,
                defaultDate: previousDate,
                allowInput: true,
                onChange: function(selectedDates, dateStr) {
                    const date = dateStr;
                    document.getElementById('selected_date').value = date;
                    document.getElementById('summary-date').textContent = date;
                    fetchTimeSlots(date, {{ $appointment->artist_id }}, {{ $appointment->quote->estimate_time ?? 1}}, {{ $appointment->quote->id }});
                }
            });

            if (readOnly) {
                fp.setDate(previousDate, true);
                datePickerInput.readOnly = true;
            }

            document.getElementById('selected_date').value = previousDate;
            document.getElementById('summary-date').textContent = previousDate;

            if (!readOnly) {
                fetchTimeSlots(previousDate, {{ $appointment->artist_id }}, {{ $appointment->quote->estimate_time ?? 1 }}, {{ $appointment->quote->id }});
            }

            // ============================================
            // RESCHEDULE NOW BUTTON - SAME LOGIC AS INDEX PAGE
            // ============================================
            if (bookNowBtn) {
                bookNowBtn.addEventListener('click', function(e) {
                    e.preventDefault();

                    const form = document.getElementById('appointment-form');
                    const loadingSpinner = document.getElementById('loading-spinner');
                    const selectedTime = document.getElementById('selected_time').value;
                    const timeSlotMessage = document.getElementById('time-slot-message');

                    // STEP 1: Check if time is selected
                    if (!selectedTime) {
                        timeSlotMessage.style.display = 'block';
                        return;
                    }
                    timeSlotMessage.style.display = 'none';

                    // STEP 2: SAME LOGIC AS INDEX PAGE - Count based popup
                    if (rescheduleCount >= 1) {
                        Swal.fire({
                            title: "Reschedule Limit Reached",
                            html: `
                                <p style="font-size: 16px; color:#333 !important;">
                                    You have already rescheduled this appointment.
                                </p>
                                <p style="color:#333 !important;">
                                    Only one reschedule is allowed. Further rescheduling is not permitted.
                                </p>
                                <p style="color:#333 !important; font-size: 14px; margin-top: 10px;">
                                    Appointment ID: #${appointmentIdentifier}
                                </p>
                            `,
                            icon: "warning",
                            showConfirmButton: false,
                            showCancelButton: true,
                            cancelButtonColor: "#dc3545",
                            cancelButtonText: "Close",
                        });
                        return;
                    }

                    // First reschedule attempt (rescheduleCount === 0)
                    if (rescheduleCount === 0) {
                        Swal.fire({
                            title: "Important Reschedule Notice",
                            html: `
                                <p style="text-align:left; color:#333 !important; font-size: 15px;">
                                    Appointments can only be rescheduled <strong>One (1)</strong> time.
                                </p>
                                <p style="text-align:left; color:#333 !important; margin-top: 10px;">
                                    This is the <strong>Last</strong> time you will be able to request a different appointment date.
                                </p>
                                <p style="text-align:left; color:#333 !important; margin-top: 10px;">
                                    After this may result in the loss of your deposit, depending on the artist's policy and discretion.
                                </p>
                                <p style="text-align:left; color:#333 !important; font-weight:600; margin-top: 15px;">
                                    By continuing, you confirm that you understand and agree to this reschedule policy.
                                </p>
                            `,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonColor: "#856404",
                            cancelButtonColor: "#6c757d",
                            confirmButtonText: "Agree & Reschedule",
                            cancelButtonText: "Go Back",
                            reverseButtons: true,
                        }).then((result) => {
                            if (result.isConfirmed) {
                                proceedWithReschedule(form, selectedTime, bookNowBtn, loadingSpinner);
                            }
                        });
                        return;
                    }
                });
            }

            // ============================================
            // FUNCTION: Proceed with Reschedule
            // ============================================
            function proceedWithReschedule(form, selectedTime, bookNowBtn, loadingSpinner, travelConfirmed) {
                const timeParts = selectedTime.match(/(\d+):(\d+) (\w+)/);
                let hours = parseInt(timeParts[1], 10);
                const minutes = parseInt(timeParts[2], 10);
                const period = timeParts[3];

                if (period === 'PM' && hours !== 12) {
                    hours += 12;
                } else if (period === 'AM' && hours === 12) {
                    hours = 0;
                }

                const formattedTime = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;

                const formData = new FormData(form);
                formData.set('start_time', formattedTime);
                if (travelConfirmed) {
                    formData.append('travel_confirmed', '1');
                }

                bookNowBtn.disabled = true;
                bookNowBtn.textContent = 'Processing...';
                loadingSpinner.style.display = 'block';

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
                    bookNowBtn.textContent = 'Reschedule Now';
                    loadingSpinner.style.display = 'none';

                    if (data.success) {
                        sessionStorage.setItem('appointmentRescheduled', 'true');
                        window.location.href = data.redirect_url;
                    } else if (data.requires_travel_confirmation) {
                        const travel = data.travel;
                        const travelMessage = data.message;
                        bookNowBtn.disabled = true;
                        bookNowBtn.textContent = 'Processing...';
                        loadingSpinner.style.display = 'block';

                        Swal.fire({
                            title: 'Artist is travelling',
                            customClass: { popup: 'travel-swal-popup', title: 'travel-swal-title', htmlContainer: 'travel-swal-body' },
                            html: `
                                <p style="text-align:left; color:#fff !important; font-size: 15px; margin-bottom:14px;">${travelMessage}</p>
                                <div style="text-align:left; background:#0d0d0d; border:1px solid #505050; border-radius:10px; padding:14px;">
                                    <strong style="color:#fff; font-size:16px;">${travel.destination_name || ''}</strong><br>
                                    <span style="color:#FFD700; display:block; margin:6px 0;">${travel.start_date ? 'From ' + travel.start_date : ''}${travel.end_date ? ' to ' + travel.end_date : ''}</span>
                                    <span style="color:#cfcfcf; font-size:14px; word-break:break-word;">${[travel.address, travel.address_line_2, [travel.city, travel.state, travel.zip_code].filter(Boolean).join(', '), travel.country].filter(Boolean).join(' — ')}</span>
                                </div>
                            `,
                            showCancelButton: true,
                            confirmButtonText: 'Yes, Book at This Location',
                            cancelButtonText: 'Choose Another Date',
                            confirmButtonColor: '#FFD700',
                            cancelButtonColor: '#6c757d',
                            reverseButtons: true
                        }).then((result) => {
                            if (result.value) {
                                proceedWithReschedule(form, selectedTime, bookNowBtn, loadingSpinner, true);
                            } else {
                                bookNowBtn.disabled = false;
                                bookNowBtn.textContent = 'Reschedule Now';
                                loadingSpinner.style.display = 'none';
                                document.getElementById('selected_time').value = '';
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Something went wrong.',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                })
                .catch(error => {
                    bookNowBtn.disabled = false;
                    bookNowBtn.textContent = 'Reschedule Now';
                    loadingSpinner.style.display = 'none';
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred. Please try again.',
                        confirmButtonColor: '#dc3545'
                    });
                    console.error('Error:', error);
                });
            }
        });
    </script>
@endsection