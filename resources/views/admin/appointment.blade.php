@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp
@section('title', $role . ' | Appointments')
@section('content')
    <style>
        .myClass {
            width: 500px;
            height: 500px;
            border: solid;
        }

        .ajax-loader {
            visibility: hidden;
            background-color: rgba(255, 255, 255, 0.7);
            position: absolute;
            z-index: +100 !important;
            width: 100%;
            height: 100%;
        }

        .ajax-loader img {
            position: relative;
            top: 50%;
            left: 50%;
        }

        .d-flex.flex-wrap.gap-2 {
            gap: 8px;
        }

        .appointment-status-btn.flex-grow-1 {
            flex: 1 1 auto;
            min-width: 120px;
        }

        .btn-group-toggle .btn {
            margin: 2px;
            border-radius: 4px;
            white-space: nowrap;
        }

        .btn-group-toggle .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            color: white;
        }

        .btn-group-toggle .btn-outline-secondary {
            background-color: #f8f9fa;
            border-color: #ced4da;
            color: #495057;
        }

        .btn-group-toggle .btn:hover {
            background-color: #e2e6ea;
            border-color: #dae0e5;
        }

        #submitRejectionLoader {
            display: none;
            margin-right: 5px;
        }

        #submitRejectionProcessing {
            display: none;
            margin-left: 5px;
        }
        #refundTransactionIdInputSection {
            margin-top: 10px !important;
        }

        #refund_transaction_id_input {
            margin-top: 5px;
        }

        .spinner-custom {
            display: inline-block;
            width: 16px;
            height: 16px;
            vertical-align: middle;
            border: 2px solid #ffffff;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner-rotate 0.75s linear infinite;
            margin-right: 5px;
        }

        .spinner-custom-sm {
            width: 14px;
            height: 14px;
            border-width: 2px;
        }

        @keyframes spinner-rotate {
            100% {
                transform: rotate(360deg);
            }
        }

    </style>
    <style>
        .select2-container--default .select2-selection--single {
            height: 38px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .select2-container--default .select2-selection--single .select2-selection__clear {
            cursor: pointer;
            float: right;
            font-weight: bold;
            height: 26px;
            margin-right: 20px;
            padding-right: 0px;
            position: relative;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="card">
               <div class="card-title pr">
                 <h4>Search Data based on date</h4><br>
                    <h4 id="dateRangeError" class="text-danger" style="display:none;">
                        <small>End Date cannot be earlier than Start Date.</small>
                    </h4>
                </div>
                <div class="card-body">
                    <form id="searchForm">
                        @csrf
                        <div class="row d-flex justify-content-between">
                            <div class="col-lg-5 col-md-5 col-sm-12">
                                <label for="start_date"><b>Start Date:</b></label>
                                <div class="input-group">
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

                            <div class="col-lg-5 col-md-5 col-sm-12">
                                <label for="end_date"><b>End Date:</b></label>
                                <div class="input-group">
                                    <input type="text" id="end_date" name="end_date" class="form-control flatpickr"
                                        value="{{ request()->input('end_date') }}" placeholder="Select End Date">
                                    <div class="input-group-addon input-group-append">
                                        <div class="input-group-text">
                                            <i class="fa fa-calendar"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-2 col-md-2 col-sm-12 d-flex align-items-end justify-content-center">
                                <button type="submit" class="btn btn-primary w-100 m-1">Search</button>
                                <button type="button" class="btn btn-secondary w-100 m-1" id="resetBtn">Reset</button>
                            </div>
                        </div>
                        <input type="hidden" id="hiddenDesignName" name="design_name" value="{{ request()->input('design_name') }}">
                    </form>

                    <div class="row">
                        <div class="col-lg-5 col-md-5 col-sm-12">
                            <div class="form-group customer-filter">
                                <label><b>Filter by Design Name:</b></label>
                                <select id="designFilter" class="form-control"></select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title pr">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4>All Appointments (<span id="totalCount">0</span>)</h4>
                        </div>
                        <div class="d-flex align-items-center">
                            <a href="{{ route('appoinment.getArchives') }}" class="btn btn-primary m-1">View Archives</a>
                            <a href="{{ route('appointment.export.ics') }}" class="btn btn-success m-1">Export to ICS</a>
                            <button class="btn btn-primary m-1 d-none" id="moveToArchives">Move to Archives</button>
                        </div>
                    </div>
                    <div id="alert-container"></div>
                    @if (Session::has('msg'))
                        <p class="alert alert-info">{{ Session::get('msg') }}</p>
                    @endif
                </div>
                <div class="ajax-loader">
                    <img src="https://i.stack.imgur.com/MnyxU.gif" class="img-responsive" />
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table student-data-table m-t-20">
                            <thead style="text-align: center;">
                                <tr>
                                    <th><input type="checkbox" id="selectAll"></th>
                                    <th>SN.</th>
                                    <th>Action</th>
                                    <th>Appointment Details</th>
                                    <th>Medical History</th>
                                    <th>Appointment Status</th>
                                    <th>User Name</th>
                                    <th>User Email</th>
                                    @if (!Auth::guard('artists')->check())
                                    <th>Artist Name</th>
                                    @endif
                                    <th>Design Name</th>
                                    <th>Quoted Amount</th>
                                    <th>Appointment Date</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody" style="text-align: center;">
                                <!-- AJAX se load hoga -->
                            </tbody>
                        </table>
                        <div id="paginationContainer">
                            <!-- AJAX se pagination load hoga -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal window div -->
    <div class="modal fade show" id="viewAppointmentModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content animated flipInY">
                <div class="modal-header">
                    <h4 class="modal-title" id="AppointmentDetailsModalLabel">Appointment Details</h4>
                </div>
                <div class="modal-body">
                    <!-- Modal content (same as before) -->
                    <div class="row mt-3" id="appointmentStatusContainer">
                        <div class="col-lg-12 col-md-12 col-sm-12">
                            <div class="d-flex align-items-center gap-3">
                                <h6 class="text-dark" style="padding-right:30px"><i class="fa fa-money"></i> Deposit Status:</h6>
                                <div class="col-md-4">
                                    <label class="radio-container">
                                        <input type="radio" name="appointmentStatus" id="depositVerified" value="DEPOSIT_VERIFIED" checked/> Deposit Verified
                                        <span class="checkmark"></span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="radio-container">
                                        <input type="radio" name="appointmentStatus" id="depositVerificationFailed" value="DEPOSIT_VERIFICATION_FAILED"/> Deposit Verification Failed
                                        <span class="checkmark2"></span>
                                    </label>
                                </div>
                                <input type="hidden" id="appointment_id" value="">
                            </div>
                            <span id="statusError" class="text-danger" style="display: none;"></span>
                        </div>
                    </div>

                    <div class="row mt-3" id="rejectionReasonContainer" style="display: none;">
                        <div class="col-lg-12 col-md-12 col-sm-12">
                            <div class="form-group">
                                <label for="rejection_reason"><strong>Reason for Deposit Rejection:</strong></label>
                                <textarea class="form-control" id="rejection_reason" rows="3"
                                    placeholder="Enter the reason for rejecting the deposit..."></textarea>
                                <span id="rejectionReasonError" class="text-danger" style="display: none;">
                                    Please provide a reason for rejection.
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-12">
                            <h6 class="text-dark"><i class="fa fa-clone"></i> Quote Information</h6>
                            <div class="quote-model my-2">
                                <!-- Quote information fields -->
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="appointmentIdentifierSection">
                                        <div class="text-dark quote-lable">Appointment ID</div>
                                        <div id="appo_identifier" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box">
                                        <div class="text-dark quote-lable">Customer Name</div>
                                        <div id="appo_username" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box">
                                        <div class="text-dark quote-lable">Phone Number</div>
                                        <div id="appo_phone" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-flex mt-2">
                                    <div class="text-dark quote-lable">Email</div>
                                    <div id="appo_email" class="quote-value">Not Provided</div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="designNameSection">
                                        <div class="text-dark quote-lable">Design Name</div>
                                        <div id="appo_design_name" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box" id="colorSection">
                                        <div class="text-dark quote-lable">Color</div>
                                        <div id="appo_quote_color" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="sizeSection">
                                        <div class="text-dark quote-lable">Size</div>
                                        <div id="appo_quote_size" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box" id="budgetSection">
                                        <div class="text-dark quote-lable">Budget</div>
                                        <div id="appo_quote_budget" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="timeFrameSection">
                                        <div class="text-dark quote-lable">Time Frame</div>
                                        <div id="appo_quote_whtogttato" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box" id="ageGroupSection">
                                        <div class="text-dark quote-lable">Age Group</div>
                                        <div id="appo_quote_age_group" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="FrontAndBackSection">
                                        <div class="text-dark quote-lable">Front and Back Data</div>
                                        <div id="appo_quote_front_back_view" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box" id="QuoteCreatedSection">
                                        <div class="text-dark quote-lable">Quote Created On</div>
                                        <div id="appo_quote_created" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="quotedAmountSection">
                                        <div class="text-dark quote-lable">Quoted Amount</div>
                                        <div id="appo_total_quote" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="appointmentDateSection">
                                        <div class="text-dark quote-lable">Appointment Date</div>
                                        <div id="appo_date" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box" id="appointmentTimeSection">
                                        <div class="text-dark quote-lable">Appointment Time</div>
                                        <div id="appo_time" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="transactionIdSection" style="display: none;">
                                        <div class="text-dark quote-lable">Deposit Tran ID</div>
                                        <div id="appo_transaction_id" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box" id="refundTransactionIdSection" style="display: none;">
                                        <div class="text-dark quote-lable">Refund Tran ID</div>
                                        <div id="appo_refund_transaction_id" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="paymentMethodSection" style="display: none;">
                                        <div class="text-dark quote-lable">Payment Method</div>
                                        <div id="appo_payment_method" class="quote-value">Not Provided</div>
                                    </div>
                                    <div class="d-flex col-box" id="appointmentStatusSection">
                                        <div class="text-dark quote-lable">Appointment Status</div>
                                        <div id="appo_appointment_status" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                                <div class="d-lg-flex mt-2 col-quote">
                                    <div class="d-flex col-box" id="rejectionReasonSection" style="display:none;">
                                        <div class="text-dark quote-lable">Rejection Reason</div>
                                        <div id="appo_rejection_reason" class="quote-value">Not Provided</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="check_appointment_message" style="display: none;">
                        <div class="col-lg-12 col-md-12 col-sm-12">
                            <h6><i class="fa fa-clone pr-1"></i>Message</h6>
                            <div class="appo-desc" id="appointment_message"></div>
                        </div>
                    </div>

                    <div class="row mt-3" id="refundTransactionIdInputSection" style="display: none;">
                         <div class="col-lg-12 col-md-12 col-sm-12">
                            <div class="form-group">
                                <label for="refund_transaction_id_input"><strong>Refund Transaction Id:</strong></label>
                                <input type="text" class="form-control" id="refund_transaction_id_input" placeholder="Enter refund transaction ID">
                                <span id="refundTransactionIdError" class="text-danger" style="display: none;">
                                    Refund transaction ID is required
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" id="submit" class="btn btn-success">
                        <span id="submitLoader" class="spinner-custom spinner-custom-sm d-none"></span>
                        <span id="submitText">Submit</span>
                    </button>
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            flatpickr(".flatpickr", {
                dateFormat: "m/d/Y",
                allowInput: true,
            });
        });
    </script>
    <script>
        function parseUSDate(dateStr) {
            const parts = dateStr.split('/');
            if (parts.length !== 3) return null;
            return new Date(parts[2], parts[0] - 1, parts[1]);
        }

        document.addEventListener("DOMContentLoaded", function() {
            const dateSearchForm = document.querySelector('#searchForm');
            const dateRangeError = document.getElementById('dateRangeError');

            if (dateSearchForm) {
                dateSearchForm.addEventListener('submit', function(e) {
                    const startDateVal = document.getElementById('start_date').value;
                    const endDateVal = document.getElementById('end_date').value;

                    dateRangeError.style.display = 'none';

                    if (startDateVal && endDateVal) {
                        const startDate = parseUSDate(startDateVal);
                        const endDate = parseUSDate(endDateVal);

                        if (startDate && endDate && endDate < startDate) {
                            e.preventDefault();
                            dateRangeError.style.display = 'inline-block';
                            dateRangeError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            return false;
                        }
                    }
                });
            }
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

    $(document).ready(function() {
        // Use event delegation for dynamically loaded checkboxes
        $(document).on('change', '.quoteCheckbox', function() {
            toggleMoveToArchives();
        });

        // Select All checkbox - also use event delegation
        $(document).on('change', '#selectAll', function() {
            $('.quoteCheckbox').prop('checked', $(this).prop('checked'));
            toggleMoveToArchives();
        });

        // Move to Archives button click
        $(document).on('click', '#moveToArchives', function() {
            const selectedIds = JSON.parse($(this).attr('data-selected') || '[]');

            if (selectedIds.length === 0) {
                return;
            }

            Swal.fire({
                title: 'Are you sure?',
                text: "You are about to move selected appointments to archive.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, move it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch("{{ route('appoinment.moveToArchives') }}", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "X-CSRF-TOKEN": "{{ csrf_token() }}"
                        },
                        body: JSON.stringify({ ids: selectedIds })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Moved!',
                                text: data.success,
                                timer: 2000,
                                showConfirmButton: false
                            });

                            setTimeout(() => {
                                loadAppointments();
                            }, 2000);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: data.error || 'Something went wrong!'
                            });
                        }
                    })
                    .catch(error => {
                        console.error("Error:", error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Failed to move appointments to archive.'
                        });
                    });
                }
            });
        });
    });

    function toggleMoveToArchives() {
        const checkedCheckboxes = document.querySelectorAll('.quoteCheckbox:checked');
        const moveToArchivesBtn = document.getElementById('moveToArchives');

        if (checkedCheckboxes.length > 0) {
            const selectedIds = Array.from(checkedCheckboxes).map(cb => cb.value);
            moveToArchivesBtn.classList.remove('d-none');
            moveToArchivesBtn.setAttribute('data-selected', JSON.stringify(selectedIds));
        } else {
            moveToArchivesBtn.classList.add('d-none');
            moveToArchivesBtn.setAttribute('data-selected', JSON.stringify([]));
        }
    }
    </script>

    <script>
        // ============================================
        // AJAX - LOAD APPOINTMENTS
        // ============================================
        $(document).ready(function() {
            // Load initial data
            loadAppointments();

            // Search form submit
            $('#searchForm').on('submit', function(e) {
                e.preventDefault();

                const dateRangeError = document.getElementById('dateRangeError');
                const startDateVal = document.getElementById('start_date').value;
                const endDateVal = document.getElementById('end_date').value;

                dateRangeError.style.display = 'none';

                if (startDateVal && endDateVal) {
                    const startDate = parseUSDate(startDateVal);
                    const endDate = parseUSDate(endDateVal);

                    if (startDate && endDate && endDate < startDate) {
                        dateRangeError.style.display = 'inline-block';
                        dateRangeError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        return false;
                    }
                }

                loadAppointments();
            });

            // Reset button
            $('#resetBtn').on('click', function() {
                $('#start_date').val('');
                $('#end_date').val('');
                $('#designFilter').val('').trigger('change');
                $('#hiddenDesignName').val('');
                loadAppointments();
            });

            // Design filter change
            $('#designFilter').on('change', function() {
                var selectedDesign = $(this).val();
                $('#hiddenDesignName').val(selectedDesign);
                loadAppointments();
            });

            // Pagination click
            $(document).on('click', '#paginationContainer .pagination a', function(e) {
                e.preventDefault();
                var page = $(this).attr('href').split('page=')[1];
                loadAppointments(page);
            });

            // Initialize Select2
            $('#designFilter').select2({
                placeholder: "All Designs",
                allowClear: true
            });

            // Fetch design names
            $.ajax({
                url: "{{ route('admin.getDesignNames') }}",
                method: "GET",
                success: function(data) {
                    var designFilter = $("#designFilter");
                    designFilter.empty();
                    designFilter.append('<option value="">All Designs</option>');
                    data.forEach(function(design) {
                        designFilter.append('<option value="' + design + '">' + design + '</option>');
                    });
                    var selectedDesign = "{{ request()->input('design_name') }}";
                    if (selectedDesign) {
                        designFilter.val(selectedDesign);
                    }
                },
                error: function(xhr) {
                    console.error("Error fetching design names:", xhr.responseText);
                }
            });
        });

        function loadAppointments(page = 1) {
            $('#tableBody').html('<tr><td colspan="12" style="text-align: center;">Loading...</td></tr>');
            $('#paginationContainer').html('');

            $.ajax({
                url: "{{ route('admin.getAppointment') }}",
                type: 'GET',
                data: {
                    page: page,
                    start_date: $('#start_date').val(),
                    end_date: $('#end_date').val(),
                    design_name: $('#designFilter').val()
                },
                success: function(response) {
                    $('#tableBody').html(response.data);
                    $('#paginationContainer').html(response.pagination);
                    $('#totalCount').text(response.total);
                },
                error: function() {
                    $('#tableBody').html('<tr><td colspan="12" style="text-align: center;"><b>Error loading data</b></td></tr>');
                }
            });
        }

        function resetFilters() {
            window.location.href = "{{ route('admin.getAppointment') }}";
        }
    </script>

    <script>
        $(document).ready(function() {
            // Initialize Select2 for the multi-select dropdown
            $('#designFilter').select2({
                placeholder: "All Designs",
                allowClear: true
            });
        });

        // Helper function to toggle field visibility by ID
        function toggleFieldVisibility(selector, value) {
            const element = $(selector);
            const valueStr = value !== null && value !== undefined ? String(value) : "";
            if (valueStr.trim() !== "") {
                element.show();
            } else {
                element.remove();
            }
        }

        // Map backend status to artist side status
        const artistSideStatusMap = {
            "BOOKED_DEPOSIT_REQUIRED": { text: "New Booking (Deposit)", class: "ap-pending" },
            "DEPOSIT_SUBMITTED": { text: "Verify Deposit", class: "ap-verify" },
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

        // Statuses where the modal title should be "Verify Deposit"
        const VerifyDepositStatuses = [
            'BOOKED_DEPOSIT_REQUIRED',
            'DEPOSIT_SUBMITTED',
            'DEPOSIT_VERIFICATION_FAILED',
        ];

        // Statuses where the modal title should be "Deposit Verified"
        const DepositVerifiedStatuses = [
            'DEPOSIT_VERIFIED',
            'CONFIRMED',
            'RESCHEDULED',
            'CANCELLATION_REQUESTED',
            'CANCELLED',
            'REFUND_INITIATED',
            'REFUND_COMPLETED'
        ];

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
            let deposit_required = $(this).data('deposit-required') || '';

            // Format date and time
            const startDateObj = new Date(startDatetime);
            const endDateObj = new Date(endDatetime);

            const formattedDate = `${String(startDateObj.getMonth() + 1).padStart(2, '0')}/${String(startDateObj.getDate()).padStart(2, '0')}/${startDateObj.getFullYear()}`;

            const formatTime = (date) => {
                let hours = date.getHours();
                let minutes = date.getMinutes();
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? hours : 12;
                minutes = minutes < 10 ? '0' + minutes : minutes;
                return `${hours}:${minutes} ${ampm}`;
            };

            const startTime = formatTime(startDateObj);
            const endTime = formatTime(endDateObj);
            const formattedTime = `${startTime} - ${endTime}`;

            // Set the modal title based on status and deposit_required
            if (deposit_required === 'Yes') {
                if (VerifyDepositStatuses.includes(appointment_status)) {
                    $("#AppointmentDetailsModalLabel").text("Verify Deposit");
                } else if (DepositVerifiedStatuses.includes(appointment_status)) {
                    $("#AppointmentDetailsModalLabel").text("Deposit Verified");
                } else {
                    $("#AppointmentDetailsModalLabel").text("Appointment Details");
                }
            } else {
                $("#AppointmentDetailsModalLabel").text("Appointment Details");
            }

            // List of statuses where the dropdown should be hidden
            const hideDropdownStatuses = [
                'BOOKED_DEPOSIT_REQUIRED',
                'DEPOSIT_VERIFIED',
                'CONFIRMED',
                'RESCHEDULED',
                'CANCELLATION_REQUESTED',
                'CANCELLED',
                'REFUND_INITIATED',
                'REFUND_COMPLETED'
            ];

            // Show or hide the dropdown
            if (hideDropdownStatuses.includes(appointment_status)) {
                $("#appointmentStatusContainer").hide();
                $("#submit").hide();
            } else {
                $("#appointmentStatusContainer").show();
                $("#submit").show();
            }

            // Toggle visibility for each field
            toggleFieldVisibility("#appointmentIdentifierSection", appointmentIdentifier);
            toggleFieldVisibility("#designNameSection", design_name);
            toggleFieldVisibility("#quotedAmountSection", total_quote);
            toggleFieldVisibility("#appointmentDateSection", formattedDate);
            toggleFieldVisibility("#appointmentTimeSection", formattedTime);
            toggleFieldVisibility("#transactionIdSection", transaction_id);
            toggleFieldVisibility("#rejectionReasonSection", reason);
            toggleFieldVisibility("#refundTransactionIdSection", refund_transaction_id);
            toggleFieldVisibility("#paymentMethodSection", payment_method);
            toggleFieldVisibility("#colorSection", color);
            toggleFieldVisibility("#sizeSection", size);
            toggleFieldVisibility("#budgetSection", budget);
            toggleFieldVisibility("#timeFrameSection", when_to_get_tatto);
            toggleFieldVisibility("#ageGroupSection", age_group);
            toggleFieldVisibility("#FrontAndBackSection", front_back_view);
            toggleFieldVisibility("#QuoteCreatedSection", quote_created);

            // Set values if visible
            $("#appo_identifier").text(`#${appointmentIdentifier}` || "Not Provided");
            $("#appo_username").text(username || "Not Provided");
            $("#appo_phone").text(phone || "Not Provided");
            $("#appo_email").text(email || "Not Provided");
            $("#appo_artist").text(artist || "Not Provided");
            $("#appo_availability").text(availability || "Not Provided");
            $("#appo_created").text(created || "Not Provided");
            $("#appointment_message").html(appointment_message);
            $("#appointment_id").val(appointment_id);

            $("#appo_design_name").text(design_name || "Not Provided");
            $("#appo_quote_age_group").text(age_group || "Not Provided");
            $("#appo_quote_size").text(size || "Not Provided");
            $("#appo_quote_color").text(color || "Not Provided");
            $("#appo_quote_whtogttato").text(when_to_get_tatto || "Not Provided");
            $("#appo_quote_budget").text(budget || "Not Provided");
            $("#appo_quote_front_back_view").text(front_back_view || "Not Provided");
            $("#appo_quote_created").text(formatDate(quote_created) || "Not Provided");

            $("#appo_total_quote").text(`$${total_quote}` || "Not Provided");
            $("#appo_date").text(formattedDate || "Not Provided");
            $("#appo_time").text(formattedTime || "Not Provided");
            $("#appo_transaction_id").text(transaction_id || "Not Provided");
            $("#appo_rejection_reason").text(reason || "Not Provided");
            $("#appo_refund_transaction_id").text(refund_transaction_id || "Not Provided");
            $("#appo_payment_method").text(payment_method || "Not Provided");

            function formatDate(dateStr) {
                if (!dateStr) return "Not Provided";
                dateStr = dateStr.replace(/(\d+)(st|nd|rd|th)/, "$1");
                let dateObj = new Date(dateStr);
                if (isNaN(dateObj)) return dateStr;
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

            // Show message section if there is a message
            if (appointment_message) {
                $("#check_appointment_message").show();
                $("#appointment_message").html(appointment_message);
            } else {
                $("#check_appointment_message").hide();
            }

            $("#appointment_id").val(appointment_id);
            $("#viewAppointmentModal").modal('show');
        });

        // Handle dropdown change
        $('input[name="appointmentStatus"]').on('change', function() {
            let status = $(this).val();
            if (status === "DEPOSIT_VERIFICATION_FAILED") {
                $("#rejectionReasonContainer").show();
            } else {
                $("#rejectionReasonContainer").hide();
            }

            if (status === "REFUND_INITIATED" || status === "REFUND_COMPLETED") {
                $("#refundTransactionIdInputSection").show();
            } else {
                $("#refundTransactionIdInputSection").hide();
            }
        });

        // Handle Submit button click
        $(document).on("click", "#submit", function() {
            let status = $("input[name='appointmentStatus']:checked").val();
            let appointment_id = $("#appointment_id").val();
            let rejection_reason = $("#rejection_reason").val();
            let refund_transaction_id = $("#refund_transaction_id_input").val();

            $("#submitLoader").removeClass("d-none");
            $("#submitText").text("Processing...");
            $("#submit").prop("disabled", true);

            if (status === "REFUND_INITIATED" && !refund_transaction_id) {
                $("#refundTransactionIdError").show();
                $("#submitLoader").addClass("d-none");
                $("#submitText").text("Submit");
                $("#submit").prop("disabled", false);
                return;
            } else {
                $("#refundTransactionIdError").hide();
            }

            if (status === "DEPOSIT_VERIFICATION_FAILED") {
                if (!rejection_reason) {
                    $("#rejectionReasonError").show();
                    $("#submitLoader").addClass("d-none");
                    $("#submitText").text("Submit");
                    $("#submit").prop("disabled", false);
                    return;
                } else {
                    $("#rejectionReasonError").hide();
                }
            }

            $.ajax({
                url: "{{ route('admin.updateAppointmentStatus') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    appointment_id: appointment_id,
                    status: status,
                    rejection_reason: rejection_reason,
                    refunded_transaction_id: refund_transaction_id
                },
                success: function(response) {
                    if (response.success) {
                        const updatedStatusInfo = artistSideStatusMap[status] || { text: "Not Provided", class: "" };
                        $("#appo_appointment_status").html(
                            `<div class="badge ${updatedStatusInfo.class}">${updatedStatusInfo.text}</div>`
                        );

                        const row = $(`button.viewAppointmentDetails[data-appointmentid="${appointment_id}"]`).closest('tr');
                        const statusCell = row.find('td:eq(4)');
                        statusCell.html(
                            `<div class="badge ${updatedStatusInfo.class}">${updatedStatusInfo.text}</div>`
                        );

                        const alertDiv = document.createElement("div");
                        alertDiv.className = "alert alert-info";
                        alertDiv.innerHTML = response.success;
                        document.getElementById("alert-container").appendChild(alertDiv);

                        $("#viewAppointmentModal").modal('hide');
                        setTimeout(() => {
                            alertDiv.remove();
                            loadAppointments();
                        }, 3000);
                    } else {
                        alert(response.error || "Failed to update status.");
                    }
                },
                error: function(xhr, status, error) {
                    let response = xhr.responseJSON;
                    if (response && response.errors) {
                        if (response.errors.status) {
                            $("#statusError").show().text(response.errors.status[0]);
                        }
                        if (response.errors.rejection_reason) {
                            $("#rejectionReasonError").show().text(response.errors.rejection_reason[0]);
                        }
                        if (response.errors.refunded_transaction_id) {
                            $("#refundTransactionIdError").show().text(response.errors.refunded_transaction_id[0]);
                        }
                    } else {
                        const errorAlert = document.createElement("div");
                        errorAlert.className = "alert alert-danger";
                        errorAlert.innerHTML = "An unexpected error occurred. Please try again.";
                        document.getElementById("alert-container").appendChild(errorAlert);
                        setTimeout(() => {
                            errorAlert.remove();
                        }, 5000);
                    }
                },
                complete: function() {
                    $("#submitLoader").addClass("d-none");
                    $("#submitText").text("Submit");
                    $("#submit").prop("disabled", false);
                }
            });
        });

        // Hide the error message when the user starts typing
        $("#rejection_reason").on("input", function() {
            $("#rejectionReasonError").hide();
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
                loadAppointments();
            });
        });
    </script>
    <script>
        function resetFilters() {
            window.location.href = "{{ route('admin.getAppointment') }}";
        }
    </script>
    <script>
    $(document).on('click', '.delete-appointment', function(e) {
        e.preventDefault();

        var id = $(this).data('id');
        var name = $(this).data('name');

        Swal.fire({
            title: 'Are you sure?',
            text: "You are about to delete appointment: " + name,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loader
                Swal.fire({
                    title: 'Deleting...',
                    text: 'Please wait',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: "{{ route('appointment.delete', '') }}/" + id,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: response.message || 'Appointment deleted successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        });

                        // Reload appointments without page refresh
                        loadAppointments();
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON?.message || 'Something went wrong!'
                        });
                    }
                });
            }
        });
    });
    
    // ===== Medical History (consent form) for an appointment =====
    // Same popup / consent email as the Payments "Medical" column, but by appointment (no payment needed).
    // The row already knows this appointment's own form (tatto_form for the appointment's quote),
    // so use it directly: the generic payment check can fall back to another quote of the customer.
    function openAppointmentMedicalPopup(appointmentId, customerId, artistId, quoteId, medicalFormId) {
        showAppointmentMedicalPopup(!!medicalFormId, appointmentId, customerId, artistId, quoteId, medicalFormId || null);
    }

    function showAppointmentMedicalPopup(isSubmitted, appointmentId, customerId, artistId, quoteId, medicalFormId) {
        var canViewPdf = {{ \App\Http\Middleware\RestrictStudioAdmin::isStudioAdmin() ? 'false' : 'true' }};
        var statusHtml = isSubmitted
            ? '<i class="fas fa-check-circle" style="color: #28a745; font-size: 48px;"></i>' +
              '<p style="margin-top: 15px; font-size: 16px; color: #28a745;">Medical consent form has been submitted for this appointment.</p>'
            : '<i class="fas fa-hourglass-half" style="color: #ffc107; font-size: 48px;"></i>' +
              '<p style="margin-top: 15px; font-size: 16px; color: #856404;">Medical consent form not submitted yet for this appointment.</p>';

        var actionHtml = '';
        if (isSubmitted && canViewPdf && medicalFormId) {
            actionHtml = '<button class="btn btn-success" onclick="viewAppointmentConsentPdf(\'' + medicalFormId + '\')" style="padding: 10px 25px; min-width: 140px;">View Consent PDF</button>';
        } else if (!isSubmitted) {
            actionHtml = '<button class="btn btn-primary" id="sendApptConsentBtn" onclick="sendAppointmentConsentEmail(\'' + appointmentId + '\', \'' + customerId + '\', \'' + artistId + '\', \'' + (quoteId || '') + '\')" style="padding: 10px 25px; min-width: 140px;">Send Consent Email</button>';
        }

        var popupHtml =
            '<div class="modal fade show" id="appointmentMedicalPopup" tabindex="-1" role="dialog">' +
              '<div class="modal-dialog modal-md" role="document"><div class="modal-content">' +
                '<div class="modal-header" style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">' +
                  '<h5 class="modal-title" style="font-weight: 700;"><i class="fas fa-file-medical-alt" style="color: #007bff;"></i> Medical History / Consent Form</h5>' +
                  '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>' +
                '</div>' +
                '<div class="modal-body text-center" style="padding: 30px 20px;">' + statusHtml +
                  '<div style="margin-top: 25px; display: flex; justify-content: center; gap: 10px;">' + actionHtml + '</div>' +
                  (!isSubmitted ? '<p style="margin-top: 15px; font-size: 12px; color: #6c757d;"><i class="fas fa-info-circle"></i> Sending consent email will notify the customer to fill the form.</p>' : '') +
                '</div>' +
              '</div></div>' +
            '</div>';

        $('#appointmentMedicalPopup').remove();
        $('body').append(popupHtml);
        $('#appointmentMedicalPopup').modal('show').on('hidden.bs.modal', function () { $(this).remove(); });
    }

    function sendAppointmentConsentEmail(appointmentId, customerId, artistId, quoteId) {
        var $btn = $('#sendApptConsentBtn');
        var originalText = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sending Consent Email...');

        $.ajax({
            url: "{{ route('admin.sendConsentEmail') }}",
            type: "POST",
            data: { user_id: customerId, artist_id: artistId, quote_id: quoteId, appointment_id: appointmentId, _token: "{{ csrf_token() }}" },
            success: function (response) {
                if (response.success) {
                    Swal.fire({ icon: 'success', title: 'Success!', text: 'Consent email sent successfully.', timer: 2000, showConfirmButton: false });
                    $('#appointmentMedicalPopup').modal('hide');
                } else {
                    Swal.fire({ icon: 'error', title: 'Failed', text: response.message });
                    $btn.prop('disabled', false).html(originalText);
                }
            },
            error: function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Something went wrong.' });
                $btn.prop('disabled', false).html(originalText);
            }
        });
    }

    function viewAppointmentConsentPdf(medicalFormId) {
        window.open("{{ url('/user/medical') }}/" + medicalFormId, '_blank');
    }
</script>
@endsection