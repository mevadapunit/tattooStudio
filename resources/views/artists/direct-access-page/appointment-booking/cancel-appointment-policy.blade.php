@extends('artists.front-layouts.app')
@section('title', 'Customer | Cancellation Policy')
@section('custom-css')
    <style>
        .policy-content {
            font-size: 16px;
            line-height: 1.8;
            color: #333;
        }
        .policy-title {
            color: #a0a0a0;
            font-size: 1.2rem;
            font-weight: 500;
            margin-bottom: 15px;
            margin-top: 25px;
        }
        .highlight-box {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            border-left: 4px solid #28a745;
            margin: 20px 0;
        }
        .highlight-box ul {
            margin: 0;
            padding-left: 20px;
        }
        .highlight-box li {
            margin-bottom: 10px;
            color: #333;
            list-style-type: disc !important;
            list-style-position: inside;
        }

        .policy-content {
            color: #ccc;
        }

    </style>
@endsection
@section('content')
    <!-- Hero Banner -->
    <section class="hero-banner text-center" style="background-image: url('{{ asset('assets/images/banner-img.png') }}')">
        <div class="container">
            <div class="row">
                <div class="col-md-10 mx-auto">
                    <h1 class="banner-title">Cancellation Policy</h1>
                    <p>Please review our cancellation policy before booking your appointment</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Cancellation Policy -->
    <section class="appointment-info py-50">
        <div class="container">
            <div class="row g-3 g-md-4">
                <div class="col-lg-12">
                    <div class="artist-appointment-box">
                        <div class="policy-content">
                            <div class="policy-title">Deposit Policy:</div>
                            <div class="highlight-box">
                                <ul>
                                    <li>Booked appointments may require a deposit to reserve the appointment time and allow the artists to complete drawings.</li>
                                    <li>Deposits may be non-refundable for no shows or multiple cancellations. They may be transferred where applicable, at the artist and the shop's discretion.</li>
                                    <li>Your deposit comes off the cost of your tattoo session.</li>
                                </ul>
                            </div>

                            <div class="policy-title">Deposit Amounts:</div>
                            <div class="highlight-box">
                                <ul>
                                    <li>For multiple hour pieces, the price of the deposit is typically between $50-$200, depending on the length of appointment. For pieces 1 hour or less, the deposit is around $50.00.</li>
                                </ul>
                            </div>

                            <div class="policy-title">Rescheduling and Cancellation:</div>
                            <div class="highlight-box">
                                <ul>
                                    <li>Rescheduling and cancellation must be made at least 48 hours prior to the appointment. If this threshold is not met, you may lose your deposit.</li>
                                    <li>If your artist must reschedule your appointment, your deposit will be retained for the rescheduled appointment.</li>
                                    <li>Only one (1) rescheduled appointment by you is permitted before the deposit is in jeopardy of being forfeited.</li>
                                </ul>
                            </div>

                            <div class="policy-title">Design Policy:</div>
                            <div class="highlight-box">
                                <ul>
                                    <li>All drawings will be prepared for and shown on the day of the appointment.</li>
                                    <li>Your first drawing is included with the appointment and may be revised with small changes.</li>
                                    <li>Re-designs, new drawings, and substantial changes to the design may cost extra and are subject to rescheduling the appointment. This fee will not count toward the total cost of your tattoo.</li>
                                </ul>
                            </div>

                            <div class="policy-title">Age Policy:</div>
                            <div class="highlight-box">
                                <ul>
                                    <li>Individuals under the age of 18 will need to have the Under 18 Tattoo Consent and Release Waiver form signed by both parents/guardians before or on the day of the tattoo.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection