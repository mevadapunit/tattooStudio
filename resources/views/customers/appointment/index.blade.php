@extends('customers.layouts.app')
@section('title', 'Customer | Appointments')
@section('custom-css')
<style>
    /* Dropdown Styling */
    .dropdown {
        position: relative;
        display: inline-block;
    }

    .dropdown-toggle {
        cursor: pointer;
        border-radius: 4px;
        font-weight: 500;
        padding: 6px 12px;
        font-size: 14px;
    }

    .dropdown-toggle::after {
        margin-left: 5px;
    }

    .dropdown-menu {
        min-width: 180px;
        border-radius: 4px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        border: 1px solid #e0e0e0;
        padding: 6px 0;
        font-size: 14px;
        z-index: 1000;
    }

    .dropdown-item {
        padding: 8px 16px;
        cursor: pointer;
        transition: background-color 0.2s, color 0.2s;
        display: flex;
        align-items: center;
    }

    .dropdown-item:hover {
        background-color: #f8f9fa;
        color: #2c3e50;
    }

    .dropdown-item i {
        margin-right: 8px;
        font-size: 14px;
        width: 16px;
        text-align: center;
    }

    /* SweetAlert2 Custom Styling */
    .swal2-container {
        z-index: 2000 !important;
    }

    .swal2-popup {
        font-family: 'Arial', sans-serif;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    }

    .swal2-title {
        font-size: 18px;
        font-weight: 600;
        color: #2c3e50;
    }

    .swal2-content {
        font-size: 14px;
        color: #555;
    }

    .swal2-confirm {
        background-color: #28a745 !important;
        border: none;
        border-radius: 4px;
        padding: 8px 16px;
        font-weight: 500;
    }

    .swal2-confirm:hover {
        background-color: #218838 !important;
    }

    .swal2-cancel {
        background-color: #dc3545 !important;
        border: none;
        border-radius: 4px;
        padding: 8px 16px;
        font-weight: 500;
    }

    .swal2-cancel:hover {
        background-color: #c82333 !important;
    }

    /* Reschedule Button Styling */
    .reschedule-appointment {
        color: #856404 !important;
    }

    .reschedule-appointment:hover {
        background-color: #fff3cd !important;
        color: #856404 !important;
    }

    /* Cancel Button Styling */
    .cancel-appointment {
        color: #721c24 !important;
    }

    .cancel-appointment:hover {
        background-color: #f8d7da !important;
        color: #721c24 !important;
    }

    /* View Appointment Button Styling */
    .view-appointment {
        color: #007bff !important;
    }

    .view-appointment:hover {
        background-color: #d4edff !important;
        color: #0056b3 !important;
    }

    .reschedule-notice-content p {
        color: #333 !important;
        margin-bottom: 10px;
    }
</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@endsection
@section('content')
<div class="dashcontent-layout appointments-page">
            {{-- <h1 class="dash-maintitle">Appointments</h1> --}}
            <div class="card">
                <div class="row">
                    <div class="col-12">
                        <div class="card-title pr">
                    <h4>Search Data based on date</h4>
                </div>
                    </div>
                </div>
                 <div id="dateAlertContainer" class="px-3"></div>
                <div class="card-body">
                    <form action="{{ route('customer.appointments') }}" method="GET" enctype="multipart/form-data"
                        name="paymentform">
                        @csrf
                        <div class="row d-flex justify-content-between">
                            <!-- Start Date -->
                            <div class="col-lg-5 col-md-5 col-sm-12">
                                <label for="start_date"><b>Start Date:</b></label>
                                <div class="input-group">
                                    {{-- <input type="text" id="start_date" name="start_date"
                                        value="{{ request()->input('start_date') ?? date('m/d/Y') }}"
                                        class="form-control flatpickr" required> --}}
                                    <input type="text" id="start_date" name="start_date"
                                    value="{{ request()->input('start_date') }}"
                                    class="form-control flatpickr" placeholder="Select Start Date">
                                    <div class="input-group-addon input-group-append">
                                        <div class="input-group-text">
                                            <i class="fa fa-calendar"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- End Date -->
                            <div class="col-lg-5 col-md-5 col-sm-12">
                                <label for="end_date"><b>End Date:</b></label>
                                <div class="input-group">
                                    {{-- <input type="text" id="end_date" name="end_date" class="form-control flatpickr"
                                        value="{{ request()->input('end_date') ?? date('m/d/Y') }}" required> --}}
                                    <input type="text" id="end_date" name="end_date" class="form-control flatpickr"
                                    value="{{ request()->input('end_date') }}" placeholder="Select End Date">
                                    <div class="input-group-addon input-group-append">
                                        <div class="input-group-text">
                                            <i class="fa fa-calendar"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                           <!-- Filter and Reset Buttons -->
                            <div class="col-lg-2 col-md-2 col-sm-12 d-flex align-items-end justify-content-center">
                                <div class="d-flex w-100" style="gap: 5px;">
                                    <button type="submit" class="btn btn-primary w-100">Search</button>
                                    <button type="button" class="btn btn-secondary w-100" onclick="resetFilters()">Reset</button>
                                </div>
                            </div>
                        </div>
                        <!-- Hidden input for design_name -->
                            <input type="hidden" id="hiddenDesignName" name="design_name" value="{{ request()->input('design_name') }}">
                        </form>

                        <!-- Design Filter Dropdown -->
                        <div class="row">
                            <div class="col-lg-5 col-md-5 col-sm-12">
                                <div class="form-group customer-filter mb-0">
                                    <label><b>Filter by Design Name:</b></label>
                                    <select id="designFilter" class="form-control">
                                        <!-- Options will be populated by AJAX -->
                                    </select>
                                </div>
                            </div>
                        </div>

                </div>
            </div>
                <div class="card-title mt-5 mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">All Appointments ({{ $appointments->total() }})</h4>
                        <div class="d-flex align-items-center">
                            {{-- <a href="{{ route('appoinment.getArchives') }}" class="btn btn-primary m-1">Archives</a> --}}
                            <a href="{{ route('customer.appointment.export.ics') }}" class="btn btn-primary">Export to ICS</a>
                            <button class="btn btn-primary m-1 d-none" id="moveToArchives">Move to Archives</button>
                        </div>
                    </div>
                    <div id="alert-container"></div>
                    @if (Session::has('msg'))
                        <p class="alert alert-info" id="sessionAlert">{{ Session::get('msg') }}</p>
                    @endif
                </div>
            <div class="card px-0 pt-0">
                <div class="ajax-loader">
                    <img src="https://i.stack.imgur.com/MnyxU.gif" class="img-responsive" />
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table student-data-table m-t-20">
                            <thead>
                                <tr>
                                    {{-- <th><input type="checkbox" id="selectAll"></th> --}}
                                    <th>SN.</th>
                                    <th>Appointment Details</th>
                                    <th class="text-center">Appointment Status</th>
                                    <th>Appointment ID</th>
                                    <th>Design Name</th>
                                    <th>Artist Name</th>
                                    <th>Quoted Amount</th>
                                    <th>Appointment Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                  if(count($appointments)>0):
                                    foreach ($appointments as $index => $appointment):

                                        $checkNotPaidDepositAmount = $appointment->deposit_required === 'Yes' && (empty($appointment->deposit_amount) || $appointment->deposit_amount <= 0);

                                        $availability = $appointment->availability ? \Carbon\Carbon::parse($appointment->availability)->format('m/d/Y') : 'N/A';
                                        $appo_created_at = $appointment->created_at ? \Carbon\Carbon::parse($appointment->created_at)->format('m/d/Y') : 'N/A';
                                        $quote_created_at = $appointment->quote && $appointment->quote->created_at ? \Carbon\Carbon::parse($appointment->quote->created_at)->format('m/d/Y') : 'N/A';

                                        // Format appointment reason
                                        $escapedReason = !empty($appointment->reason) ? htmlspecialchars($appointment->reason, ENT_QUOTES, 'UTF-8') : '';


                                        // Format quote description
                                        $escapedMessage = htmlspecialchars($appointment->message, ENT_QUOTES, 'UTF-8');

                                        $formattedPhoneNumber = sprintf("(%s) %s-%s",
                                                                    substr(@$appointment->user->phone, 0, 3),
                                                                    substr(@$appointment->user->phone, 3, 3),
                                                                    substr(@$appointment->user->phone, 6, 4)
                                                                );

                                ?>

                                <tr>
                                    {{-- <td><input type="checkbox" class="quoteCheckbox" value="{{ $appointment->id }}"></td> --}}
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <div class="dropdown">
                                            <!-- Manage Appointment Dropdown Button -->
                                            <button class="btn btn-sm btn-primary dropdown-toggle"
                                                    type="button"
                                                    id="manageAppointmentDropdown{{ $appointment->id }}"
                                                    data-toggle="dropdown"
                                                    aria-haspopup="true"
                                                    aria-expanded="false">
                                                Manage Appointment
                                            </button>
                                             @php
                                                // Lock if: CANCELLED OR (RESCHEDULED + 2+ reschedules)
                                                $isLocked = $appointment->appointment_status == 'CANCELLED';
                                                    //||($appointment->reschedule_count >= 2);
                                            @endphp
                                            <!-- Dropdown Menu -->
                                            <div class="dropdown-menu" aria-labelledby="manageAppointmentDropdown{{ $appointment->id }}">
                                                <!-- View Appointment (Opens Modal) -->
                                                <button class="dropdown-item viewAppointmentDetails"
                                                        data-appointment-identifier="{{ $appointment->appointment_identifier ? $appointment->appointment_identifier : 'N/A' }}"
                                                        data-availability="{{ $availability }}"
                                                        data-created="{{ $appo_created_at }}"
                                                        data-msg="{{ $escapedMessage }}"
                                                        data-username="{{ $appointment->user ? $appointment->user->name : 'N/A' }}"
                                                        data-email="{{ $appointment->user ? $appointment->user->email : 'N/A' }}"
                                                        data-phone="{{ $formattedPhoneNumber }}"
                                                        data-artist="{{ $appointment->artist ? $appointment->artist->name : 'N/A' }}"
                                                        data-designname="{{ $appointment->design_name }}"
                                                        data-totalquote="{{ $appointment->total_quote ?? '' }}"
                                                        data-start-datetime="{{ $appointment->start_datetime }}"
                                                        data-end-datetime="{{ $appointment->end_datetime }}"
                                                        data-appointment-status="{{ $appointment->appointment_status }}"
                                                        data-transactionid="{{ $appointment->transaction_id }}"
                                                        data-refund-transaction-id="{{ $appointment->refunded_transaction_id }}"
                                                        data-paymentmethod="{{ $appointment->payment_method }}"
                                                        data-reason="{{ $escapedReason }}"
                                                        data-appointmentid="{{ $appointment->id }}"
                                                        data-size="{{ $appointment->quote ? $appointment->quote->size : 'N/A' }}"
                                                        data-color="{{ $appointment->quote ? $appointment->quote->color : 'N/A' }}"
                                                        data-whtogttato="{{ $appointment->quote ? $appointment->quote->when_get_tattooed : 'N/A' }}"
                                                        data-budget="{{ $appointment->quote ? $appointment->quote->budget : 'N/A' }}"
                                                        data-fbv="{{ $appointment->quote ? $appointment->quote->front_back_view : 'N/A' }}"
                                                        data-quote-created="{{ $quote_created_at }}"
                                                        data-agegroup="{{ $appointment->quote ? $appointment->quote->age_group : 'N/A' }}">
                                                    <i class="fa fa-eye"></i> View Appointment
                                                </button>

                                                @if (!$isLocked)
                                                <!-- Reschedule Appointment (Redirects with Confirmation) -->
                                                <button class="dropdown-item reschedule-appointment"
                                                        data-redirect-url="{{ route('public.customer.reschedule-appointment', $appointment->appointment_identifier) }}"
                                                        data-appointment-identifier="{{ $appointment->appointment_identifier ? $appointment->appointment_identifier : 'N/A' }}"
                                                        data-reschedule-count="{{ $appointment->reschedule_count ?? 0 }}">
                                                        <i class="fa fa-calendar"></i> Reschedule
                                                </button>

                                                <!-- Cancel Appointment (Redirects with Confirmation) -->
                                                <button class="dropdown-item cancel-appointment"
                                                        data-redirect-url="{{ route('public.customer.cancel-appointment', $appointment->appointment_identifier) }}"
                                                        data-appointment-identifier="{{ $appointment->appointment_identifier ? $appointment->appointment_identifier : 'N/A' }}">
                                                    <i class="fa fa-times"></i> Cancel
                                                </button>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $artistSideStatusMap = [
                                                'BOOKED_DEPOSIT_REQUIRED' => ['text' => 'New Booking (Deposit)', 'class' => 'ap-pending'],
                                                //'DEPOSIT_SUBMITTED' => ['text' => 'Deposit Submitted (Verify Required)', 'class' => 'ap-verify'],
                                                'DEPOSIT_SUBMITTED' => ['text' => 'Deposit Submitted (Verification Pending)', 'class' => 'ap-verify'],
                                                'DEPOSIT_VERIFICATION_FAILED' => ['text' => 'Deposit Verification Failed', 'class' => 'ap-fail'],
                                                'DEPOSIT_VERIFIED' => ['text' => 'Deposit Verified', 'class' => 'ap-verified'],
                                                'BOOKED_NO_DEPOSIT' => ['text' => 'New Booking (No Deposit)', 'class' => 'ap-no-deposit'],
                                                'CONFIRMED' => ['text' => 'Confirmed Booking', 'class' => 'ap-confirmed'],
                                                'RESCHEDULE_REQUESTED' => ['text' => 'Reschedule Requested by Customer', 'class' => 'ap-resched-req'],
                                                'RESCHEDULED' => ['text' => 'Rescheduled Booking', 'class' => 'ap-resched'],
                                                'CANCELLATION_REQUESTED' => ['text' => 'Cancellation Requested', 'class' => 'ap-cancel-req'],
                                                'CANCELLED' => ['text' => 'Booking Cancelled', 'class' => 'ap-cancelled'],
                                                'REFUND_INITIATED' => ['text' => 'Refund Initiated', 'class' => 'ap-refund-ini'],
                                                'REFUND_COMPLETED' => ['text' => 'Refund Completed', 'class' => 'ap-refund-comp'],
                                            ];
                                            $statusInfo = $artistSideStatusMap[$appointment->appointment_status] ?? ['text' => $appointment->appointment_status, 'class' => ''];
                                        @endphp
                                        <div class="mr-2 badge {{ $statusInfo['class'] }}">
                                            {{ $statusInfo['text'] }}
                                        </div>
                                       @if(
                                            (in_array($appointment->appointment_status, ['BOOKED_DEPOSIT_REQUIRED', 'DEPOSIT_VERIFICATION_FAILED']) || $checkNotPaidDepositAmount)
                                            && $appointment->appointment_status != 'CANCELLED'
                                        )
                                        <div>
                                            <a href="{{ route('public.customer.submit-transaction', $appointment->appointment_identifier) }}"
                                                class="btn btn-sm btn-success pay-button mt-2" target="_blank">
                                                Pay Now
                                            </a>
                                        </div>
                                        @endif
                                    </td>

                                    <td> {{-- $appointment->user->name ?? 'No name available' --}}
                                        <p>
                                            {{ !empty($appointment->appointment_identifier) ? '#' . $appointment->appointment_identifier : 'N/A' }}
                                        </p>
                                    </td>
                                    <td>{{ $appointment->design_name ?? 'No name available' }} </td>
                                    <td>{{ @$appointment->artist->name ?? 'No name available' }}</td>
                                    <td>{{ '$'.$appointment->total_quote ?? 0 }} </td>

                                    <td>{{ \Carbon\Carbon::parse($appointment->start_datetime)->format('m/d/Y') }}</td>

                                    {{-- <td>
                                        <button class="btn btn-sm btn-primary viewAppointmentDetails"
                                            data-availability="{{ $availability }}" data-created="{{ $appo_created_at }}"
                                            data-msg="{{ $escapedMessage }}"
                                            data-username="{{ $appointment->user ? $appointment->user->name : 'N/A' }}"
                                            data-email="{{ $appointment->user ? $appointment->user->email : 'N/A' }}"
                                            data-phone="{{ $formattedPhoneNumber }}"
                                            data-artist="{{ $appointment->artist ? $appointment->artist->name : 'N/A' }}"
                                            data-designname="{{ $appointment->design_name }}"
                                            data-totalquote="{{ $appointment->total_quote ?? '' }}"
                                            data-start-datetime="{{ $appointment->start_datetime }}"
                                            data-end-datetime="{{ $appointment->end_datetime }}"
                                            data-availability="{{ $availability }}" data-created="{{ $appo_created_at }}"
                                            data-msg="{{ $escapedMessage }}"
                                            data-appointment-status="{{ $appointment->appointment_status }}"
                                            data-transactionid="{{ $appointment->transaction_id }}"
                                            data-refund-transaction-id="{{ $appointment->refunded_transaction_id }}"
                                            data-paymentmethod="{{ $appointment->payment_method }}"
                                            data-reason="{{ $escapedReason }}"
                                            data-appointmentid="{{ $appointment->id }}">Manage Appointment</button>

                                    </td> --}}
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center;">
                                        <b>No record is found at this moment!</b>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        {{ $appointments->links() }}
                    </div>
                </div>
            </div>
        </div>
<!-- Modal window div -->
<div class="modal fade show" id="viewAppointmentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content animated flipInY">
            <div class="modal-header">
                <h4 class="modal-title" id="exampleModalLabel">Appointment Details</h4>
            </div>
            <div class="modal-body">
                <!-- Deposit Status (Non-editable) -->
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <h6 class="text-white"><i class="fa fa-money"></i> Deposit Status</h6>
                        <div id="appo_appointment_status" class="quote-value">Not Provided</div>
                    </div>
                </div>

                <!-- Rejection Reason (Non-editable) -->
                <div class="row" id="rejectionReasonSection">
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <h6 class="text-white"><i class="fa fa-exclamation-triangle"></i> Reason for Deposit Rejection</h6>
                        <div id="appo_rejection_reason" class="quote-value">Not Provided</div>
                    </div>
                </div>

                <!-- Quote Information (Non-editable) -->
                <div class="row mt-2">
                    <div class="col-lg-12">
                        <h6 class="text-white mb-0"><i class="fa fa-clone"></i> Quote Information</h6>
                        <div class="quote-model my-3">
                            <div class="d-lg-flex  mt-2 col-quote">
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Appointment ID</div>
                                    <div id="appo_identifier" class="quote-value">Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Customer Name</div>
                                    <div id="appo_username" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex mt-2 col-quote">
                                <div class="d-flex col-box">
                                    <div class="quote-lable">Email</div>
                                    <div id="appo_email" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Phone Number</div>
                                    <div id="appo_phone" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex mt-2 col-quote">

                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Design Name</div>
                                    <div id="appo_design_name" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Color</div>
                                    <div id="appo_quote_color" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex mt-2 col-quote">

                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Size</div>
                                    <div id="appo_quote_size" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Budget</div>
                                    <div id="appo_quote_budget" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex mt-2 col-quote">

                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Time Frame</div>
                                    <div id="appo_quote_whtogttato" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Age Group</div>
                                    <div id="appo_quote_age_group" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                             <div class="d-lg-flex mt-2 col-quote">

                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Front and Back Data</div>
                                    <div id="appo_quote_front_back_view" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Quote Created On</div>
                                    <div id="appo_quote_created" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex mt-2 col-quote">

                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Quoted Amount</div>
                                    <div id="appo_total_quote" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Appointment Date</div>
                                    <div id="appo_date" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex mt-2 col-quote">
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Appointment Time</div>
                                    <div id="appo_time" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Deposit Txn ID</div>
                                    <div id="appo_transaction_id" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex mt-2 col-quote">
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Refund Tran ID</div>
                                    <div id="appo_refund_transaction_id" class="quote-value">: Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class=" quote-lable">Payment Method</div>
                                    <div id="appo_payment_method" class="quote-value">: Not Provided</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Message Section -->
                <div class="row" id="check_appointment_message">
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <h6 class=""><i class="fa fa-comment"></i> Message</h6>
                        <div class="appo-desc" id="appointment_message"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection
@section('custom-js')
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            flatpickr(".flatpickr", {
                dateFormat: "m/d/Y",
                allowInput: true,
            });

            var form = document.querySelector('form[name="paymentform"]');

            if (form) {
                form.addEventListener('submit', function(e) {
                    var startDate = document.getElementById('start_date').value;
                    var endDate = document.getElementById('end_date').value;

                    var oldAlert = document.getElementById('dateAlert');
                    if (oldAlert) {
                        oldAlert.remove();
                    }

                    if (startDate && endDate) {
                        var startParts = startDate.split('/');
                        var endParts = endDate.split('/');

                        var start = new Date(startParts[2], startParts[0] - 1, startParts[1]);
                        var end = new Date(endParts[2], endParts[0] - 1, endParts[1]);

                        if (end < start) {
                            e.preventDefault();

                            var alertContainer = document.getElementById('dateAlertContainer');
                            var alertDiv = document.createElement('div');
                            alertDiv.id = 'dateAlert';
                            alertDiv.style.cssText = 'color: #dc3545 !important; font-size: 14px; padding: 8px 0;';
                            alertDiv.innerHTML = `
                                <i class="fa fa-exclamation-circle"></i> 
                                <strong>Error:</strong> End date cannot be before Start date.
                            `;
                            alertContainer.appendChild(alertDiv);

                            return false;
                        }
                    }
                });
            }

            document.addEventListener('change', function(e) {
                if (e.target.id === 'start_date' || e.target.id === 'end_date') {
                    var alert = document.getElementById('dateAlert');
                    if (alert) {
                        alert.remove();
                    }
                }
            });
        });
    </script>
    <script>
        $(document).ready(function() {
            // Handle Export to ICS button click
            $(document).on('click', 'a[href="{{ route("appointment.export.ics") }}"]', function(e) {
                e.preventDefault();
                let startDate = $('input[name="start_date"]').val();
                let endDate = $('input[name="end_date"]').val();
                let designName = $('#designFilter').val();

                let url = $(this).attr('href') + '?start_date=' + startDate + '&end_date=' + endDate + '&design_name=' + designName;
                window.location.href = url;
            });
        });
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const selectAll = document.getElementById("selectAll");
            const checkboxes = document.querySelectorAll(".quoteCheckbox");
            const moveToArchives = document.getElementById("moveToArchives");

            function toggleMoveToArchives() {
                const selectedIds = Array.from(checkboxes)
                    .filter(checkbox => checkbox.checked)
                    .map(checkbox => checkbox.value);

                moveToArchives.classList.toggle("d-none", selectedIds.length === 0);

                // Store selected IDs in a data attribute
                moveToArchives.setAttribute("data-selected", JSON.stringify(selectedIds));
            }

            selectAll.addEventListener("change", function() {
                checkboxes.forEach(checkbox => {
                    checkbox.checked = selectAll.checked;
                });
                toggleMoveToArchives();
            });

            checkboxes.forEach(checkbox => {
                checkbox.addEventListener("change", toggleMoveToArchives);
            });

            moveToArchives.addEventListener("click", function() {
                const selectedIds = JSON.parse(moveToArchives.getAttribute("data-selected") || "[]");

                if (selectedIds.length > 0) {
                    console.log("Selected IDs: ", selectedIds);
                    // Send these IDs to the server via AJAX or form submission
                    fetch("{{ route('appoinment.moveToArchives') }}", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "X-CSRF-TOKEN": "{{ csrf_token() }}"
                            },
                            body: JSON.stringify({
                                ids: selectedIds
                            })
                        }).then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Show Bootstrap alert
                                const alertDiv = document.createElement("div");
                                alertDiv.className = "alert alert-info";
                                alertDiv.innerHTML = data.success;
                                document.getElementById("alert-container").appendChild(alertDiv);

                                // Remove alert after 3 seconds
                                setTimeout(() => {
                                    alertDiv.remove();
                                    location.reload();
                                }, 3000);
                            } else {
                                alert("Something went wrong!");
                            }
                        })
                        .catch(error => console.error("Error:", error));
                }
            });
        });
    </script>
    <script>
         // Include SweetAlert2
        const script = document.createElement('script');
        script.src = "https://cdn.jsdelivr.net/npm/sweetalert2@11";
        document.head.appendChild(script);
        $(document).ready(function() {
            // Initialize Select2 for the multi-select dropdown
            $('#designFilter').select2({
                placeholder: "  All Designs",
                allowClear: true
            });
        });


        // Helper function to toggle field visibility
        /*function toggleFieldVisibility(selector, value) {
            const container = $(selector).closest('.d-lg-flex.mt-2.col-quote');
            // Convert value to string if it's not already
            const valueStr = value !== null && value !== undefined ? String(value) : "";
            if (valueStr.trim() !== "") {
                container.show();
            } else {
                container.remove(); // or container.hide() if you prefer hiding
            }
        }*/
       // Helper function to toggle field visibility by ID
        function toggleFieldVisibility(selector, value) {
            const element = $(selector);
            const valueStr = value !== null && value !== undefined ? String(value) : "";
            if (valueStr.trim() !== "") {
                element.show();
            } else {
                //element.hide();
                element.remove();
            }
        }



        // Map backend status to artist side status
        const artistSideStatusMap = {
            "BOOKED_DEPOSIT_REQUIRED": { text: "New Booking (Deposit)", class: "ap-pending" },
            //"DEPOSIT_SUBMITTED": { text: "Deposit Submitted (Verify Required)", class: "ap-verify" },
            "DEPOSIT_SUBMITTED": { text: "Deposit Submitted (Verification Pending)", class: "ap-verify" },
            "DEPOSIT_VERIFICATION_FAILED": { text: "Deposit Verification Failed", class: "ap-fail" },
            "DEPOSIT_VERIFIED": { text: "Deposit Verified", class: "ap-verified" },
            "BOOKED_NO_DEPOSIT": { text: "New Booking (No Deposit)", class: "ap-no-deposit" },
            "CONFIRMED": { text: "Confirmed Booking", class: "ap-confirmed" },
            "RESCHEDULE_REQUESTED": { text: "Reschedule Requested by Customer", class: "ap-resched-req" },
            "RESCHEDULED": { text: "Rescheduled Booking", class: "ap-resched" },
            "CANCELLATION_REQUESTED": { text: "Cancellation Requested", class: "ap-cancel-req" },
            "CANCELLED": { text: "Booking Cancelled", class: "ap-cancelled" },
            "REFUND_INITIATED": { text: "Refund Initiated", class: "ap-refund-ini" },
            "REFUND_COMPLETED": { text: "Refund Completed", class: "ap-refund-comp" }
        };

        $(document).on("click", ".viewAppointmentDetails", function() {
            // Fetch data from the button
            const appointmentIdentifier = $(this).data("appointment-identifier");
            let username = $(this).data('username');
            let phone = $(this).data('phone');
            let email = $(this).data('email');
            let artist = $(this).data('artist');
            let availability = $(this).data('availability');
            let created = $(this).data('created');
            let appointment_message = $(this).data('msg');
            let appointment_status = $(this).data('appointment-status');
            let reason = $(this).data('reason');
            let appointment_id = $(this).data('appointmentid');
            let startDatetime = $(this).data('start-datetime');
            let endDatetime = $(this).data('end-datetime');
            let design_name = $(this).data('designname');
            let size = $(this).data('size');
            let color = $(this).data('color');
            let when_to_get_tatto = $(this).data('whtogttato');
            let budget = $(this).data('budget') || '';
            let front_back_view = $(this).data('fbv') || '';
            let quote_created = $(this).data('quote-created');
            let age_group = $(this).data('agegroup');


            let total_quote = $(this).data('totalquote');
            let transaction_id = $(this).data('transactionid');
            let refund_transaction_id = $(this).data('refund-transaction-id') || '';
            let payment_method = $(this).data('paymentmethod') || '';

            // Set modal title with appointment ID
            $("#exampleModalLabel").text(`Appointment Details (Appointment ID: #${appointmentIdentifier})`);
            // Format date and time
            const startDateObj = new Date(startDatetime);
            const endDateObj = new Date(endDatetime);

            // Format date as MM/DD/YYYY
            const formattedDate = `${String(startDateObj.getMonth() + 1).padStart(2, '0')}/${String(startDateObj.getDate()).padStart(2, '0')}/${startDateObj.getFullYear()}`;

            // Format time as HH:MM AM/PM
            const formatTime = (date) => {
                let hours = date.getHours();
                let minutes = date.getMinutes();
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? hours : 12; // Convert 0 to 12
                minutes = minutes < 10 ? '0' + minutes : minutes;
                return `${hours}:${minutes} ${ampm}`;
            };

            const startTime = formatTime(startDateObj);
            const endTime = formatTime(endDateObj);
            const formattedTime = `${startTime} - ${endTime}`;

            // Map backend status to artist side status
            const artistSideStatusMap = {
                "BOOKED_DEPOSIT_REQUIRED": { text: "New Booking (Deposit)", class: "ap-pending" },
                //"DEPOSIT_SUBMITTED": { text: "Deposit Submitted (Verify Required)", class: "ap-verify" },
                "DEPOSIT_SUBMITTED": { text: "Deposit Submitted (Verification Pending)", class: "ap-verify" },
                "DEPOSIT_VERIFICATION_FAILED": { text: "Deposit Verification Failed", class: "ap-fail" },
                "DEPOSIT_VERIFIED": { text: "Deposit Verified", class: "ap-verified" },
                "BOOKED_NO_DEPOSIT": { text: "New Booking (No Deposit)", class: "ap-no-deposit" },
                "CONFIRMED": { text: "Confirmed Booking", class: "ap-confirmed" },
                "RESCHEDULE_REQUESTED": { text: "Reschedule Requested by Customer", class: "ap-resched-req" },
                "RESCHEDULED": { text: "Rescheduled Booking", class: "ap-resched" },
                "CANCELLATION_REQUESTED": { text: "Cancellation Requested", class: "ap-cancel-req" },
                "CANCELLED": { text: "Booking Cancelled", class: "ap-cancelled" },
                "REFUND_INITIATED": { text: "Refund Initiated", class: "ap-refund-ini" },
                "REFUND_COMPLETED": { text: "Refund Completed", class: "ap-refund-comp" }
            };

            // Set values

            $("#appo_identifier").text(appointmentIdentifier ? `: #${appointmentIdentifier}` : ": Not Provided");
            $("#appo_username").text(username ? `: ${username}` : ": Not Provided");
            $("#appo_phone").text(phone ? `: ${phone}` : ": Not Provided");
            $("#appo_email").text(email ? `: ${email}` : ": Not Provided");
            $("#appo_design_name").text(design_name ? `: ${design_name}` : ": Not Provided");
            $("#appo_quote_age_group").text(age_group ? `: ${age_group}` : ": Not Provided");
            $("#appo_quote_size").text(size ? `: ${size}` : ": Not Provided");
            $("#appo_quote_color").text(color ? `: ${color}` : ": Not Provided");
            $("#appo_quote_whtogttato").text(when_to_get_tatto ? `: ${when_to_get_tatto}` : ": Not Provided");
            $("#appo_quote_budget").text(budget ? `: ${budget}` : ": Not Provided");
            $("#appo_quote_front_back_view").text(front_back_view ? `: ${front_back_view}` : ": Not Provided");
            $("#appo_quote_created").text(quote_created ? `: ${formatDate(quote_created)}` : ": Not Provided");

            $("#appo_total_quote").text(total_quote ? `: $${total_quote}` : ": Not Provided");
            $("#appo_date").text(formattedDate ? `: ${formattedDate}` : ": Not Provided");
            $("#appo_time").text(formattedTime ? `: ${formattedTime}` : ": Not Provided");
            $("#appo_transaction_id").text(transaction_id ? `: ${transaction_id}` : ": Not Provided");
            $("#appo_refund_transaction_id").text(refund_transaction_id ? `: ${refund_transaction_id}` : ": Not Provided");
            $("#appo_payment_method").text(payment_method ? `: ${payment_method}` : ": Not Provided");
            $("#appointment_message").html(appointment_message ? appointment_message : "Not Provided");

            function formatDate(dateStr) {
                if (!dateStr) return "Not Provided";
                // Remove ordinal suffix (st, nd, rd, th)
                dateStr = dateStr.replace(/(\d+)(st|nd|rd|th)/, "$1");
                let dateObj = new Date(dateStr);
                if (isNaN(dateObj)) return dateStr; // fallback if parse fails
                let mm = String(dateObj.getMonth() + 1).padStart(2, "0");
                let dd = String(dateObj.getDate()).padStart(2, "0");
                let yyyy = dateObj.getFullYear();
                return `${mm}/${dd}/${yyyy}`;
            }


            // Handle appointment status
            const statusInfo = artistSideStatusMap[appointment_status] || { text: "Not Provided", class: "" };
            $("#appo_appointment_status").html(
                `<div class="badge ${statusInfo.class}">${statusInfo.text}</div>`
            );

            // Show rejection reason if available
            if (reason) {
                $("#rejectionReasonSection").show();
                $("#appo_rejection_reason").text(`: ${reason}`);
            } else {
                $("#rejectionReasonSection").hide();
            }

            // Show message section if there is a message
            if (appointment_message) {
                $("#check_appointment_message").show();
                $("#appointment_message").html(appointment_message);
            } else {
                $("#check_appointment_message").hide();
            }

            // Show the modal
            $("#viewAppointmentModal").modal('show');
        });



        // Handle dropdown change: Only show/hide rejection reason input
        $(document).on("change", "#appointmentStatusDropdown", function() {
            let status = $(this).val();
            if (status === "DEPOSIT_VERIFICATION_FAILED") {
                $("#rejectionReasonContainer").show();
            } else {
                $("#rejectionReasonContainer").hide();
            }

            // Show/hide refund transaction ID input
            if (status === "REFUND_INITIATED" || status === "REFUND_COMPLETED") {
                $("#refundTransactionIdInputSection").show();
            } else {
                $("#refundTransactionIdInputSection").hide();
            }
        });

        $(document).on("click", ".reschedule-appointment", function(e) {
            e.preventDefault();
            const redirectUrl = $(this).data("redirect-url");
            // DIRECT REDIRECT - Same tab, No popup, No checks
            window.location.href = redirectUrl;
        });

        // Handle Cancel Appointment (with Confirmation)
        $(document).on("click", ".cancel-appointment", function(e) {
            e.preventDefault();
            const redirectUrl = $(this).data("redirect-url");
            const appointmentIdentifier = $(this).data("appointment-identifier");
            Swal.fire({
                title: `Cancel Appointment (Appointment ID: #${appointmentIdentifier})?`,
                text: "Are you sure you want to cancel this appointment? This action cannot be undone.",
                icon: "error",
                showCancelButton: true,
                confirmButtonColor: "#dc3545",
                cancelButtonColor: "#6c757d",
                confirmButtonText: "Yes, Cancel!",
                cancelButtonText: "No, Keep It",
            }).then((result) => {
                if (result.isConfirmed) {
                    window.open(redirectUrl, "_blank");
                }
            });
        });


        $(document).ready(function() {
            // Fetch and populate design names
            $.ajax({
                url: "{{ route('admin.getDesignNames') }}",
                method: "GET",
                success: function(data) {
                    let designFilter = $("#designFilter");
                    designFilter.empty();
                    designFilter.append('<option value="">All Designs</option>');
                    data.forEach(function(design) {
                        designFilter.append(`<option value="${design}">${design}</option>`);
                    });

                    // Set the selected design in the dropdown after populating it
                    let selectedDesign = "{{ request()->input('design_name') }}";
                    if (selectedDesign) {
                        designFilter.val(selectedDesign);
                    }
                },
                error: function(xhr) {
                    console.error("Error fetching design names:", xhr.responseText);
                }
            });

            // When a design is selected, set the hidden input and submit the form with only the design filter
            $("#designFilter").on("change", function() {
                let selectedDesign = $(this).val();
                $("#hiddenDesignName").val(selectedDesign);

                // // Clear date filters
                // $("input[name='start_date']").val("");
                // $("input[name='end_date']").val("");

                // Submit the form with only the design filter
                $("form[name='paymentform']").submit();
            });
        });

    </script>

<script>
    function resetFilters() {
        window.location.href = "{{ route('customer.appointments') }}";
    }
</script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var alert = document.getElementById('sessionAlert');
        if (alert) {
            setTimeout(function() {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            }, 3000);
        }
    });
</script>
@endsection
