@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp
@section('title', $role . ' | Quote')
@section('content')
<style>
    .modal {
        z-index: 9999 !important;
    }

    .modal-backdrop {
        z-index: 9998 !important;
    }

    .myClass {
        width: 500px;
        height: 500px;
        border: solid;
    }

   .ajax-loader {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.85);
        z-index: 99999 !important;
        text-align: center;
    }

    .ajax-loader .loader-content {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }

    .ajax-loader .spinner-border {
        width: 3.5rem;
        height: 3.5rem;
        border: 0.4em solid #e9ecef;
        border-top: 0.4em solid #007bff;
        border-radius: 50%;
        animation: spinner-border 0.75s linear infinite;
    }

    @keyframes spinner-border {
        to { transform: rotate(360deg); }
    }

    .ajax-loader .loader-text {
        margin-top: 15px;
        font-weight: 600;
        color: #333;
        font-size: 16px;
    }

    .ajax-loader img {
        position: relative;
        top: 50%;
        left: 50%;
    }
</style>
<!-- Flatpickr CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<div class="row justify-content-center">
    <div class="col-lg-11">
        <div class="card">
            <div class="card-title pr ">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 id="quoteTotalCount">All Quote Archives ({{ $quotes->total() }})</h4>
                    </div>
                    <div class="d-flex align-items-center">
                        <a href="{{route('admin.getQuote')}}" class="btn btn-primary m-1"><i class="fas fa-arrow-left ml-0"></i> Back</a>
                    </div>
                </div>

                @if (Session::has('msg'))
                <p class="alert alert-info">{{ Session::get('msg') }}</p>
                @endif
            </div>

            <div class="ajax-loader">
                <div class="loader-content">
                    <div class="spinner-border" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="loader-text">Loading...</p>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table student-data-table m-t-20">
                        <thead style="text-align: center;">
                            <tr>
                                <th>SN.</th>
                                <th class="text-center">Actions</th>
                                <th class="text-center">Customer Name</th>
                                <th class="text-center">Customer Email</th>
                                <!-- <th class="text-center">Customer Phone</th> -->
                                @if (!Auth::guard('artists')->check())
                                <th class="text-center">Artist Name</th>
                                @endif
                                <th class="text-center">Design Name</th>
                                <th class="text-center">Date</th>
                                <th class="text-center">Status</th>

                            </tr>
                        </thead>
                        <tbody style="text-align: center;" id="quoteTableBody">
                            @if (count($quotes) > 0)
                            @foreach ($quotes as $index => $quote)
                            {{-- @if ($quote->quote_type == 1 && $quote->isarchive == 1) --}}
                            @php
                            $availability = $quote->availability ? \Carbon\Carbon::parse($quote->availability)->format('m/d/Y'): 'N/A';
                            $quote_created_at = $quote->created_at ? \Carbon\Carbon::parse($quote->created_at)->format('m/d/Y'): 'N/A';
                            $quote_discounted_date = $quote->discounted_date ? \Carbon\Carbon::parse($quote->discounted_date)->format('m/d/Y'): 'N/A';

                            $escapedDescription = htmlspecialchars(
                            $quote->description,
                            ENT_QUOTES,
                            'UTF-8',
                            );
                            $formattedPhoneNumber = sprintf(
                            '(%s) %s-%s',
                            substr(@$quote->user->phone, 0, 3),
                            substr(@$quote->user->phone, 3, 3),
                            substr(@$quote->user->phone, 6, 4),
                            );
                            @endphp

                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <button class="btn btn-sm btn-info toggle-actions mb-1">Show
                                        Actions</button>
                                    <div class="quote-actions" style="display: none;">
                                        <!-- @if ($quote->link_send_status == 0)
                                        <button class="btn btn-sm btn-primary"
                                                        onclick="Sendlink({{ $quote->user_id }},{{ $quote->artist_id }},{{ $quote->id }})">Send
                                                        Link</button>
                                        @elseif($quote->link_send_status == 1)
                                        <button class="btn btn-sm btn-warning"
                                                        onclick="AgainSendlink({{ $quote->user_id }},{{ $quote->artist_id }},{{ $quote->id }})">Again
                                                        Send Link</button>
                                        @else
                                        <a href="{{ $quote->pdf_path }}" class="btn btn-sm btn-success"
                                                        target="_blank">View Link</a>
                                        @endif -->
                                        @if ($quote->link_send_status == 2)
                                            <a href="{{ $quote->pdf_path }}" class="btn btn-sm btn-success"
                                            target="_blank">View Link</a>
                                        @endif

                                 @if(!empty($quote->reference_image) && file_exists(public_path('storage/quoteImage/' . $quote->reference_image)))
                                            <a href="{{ asset('storage/quoteImage/' . $quote->reference_image) }}"
                                                class="btn btn-sm btn-success" target="_blank">
                                                <i class="fa fa-eye"></i> View Image
                                            </a>
                                        @else
                                            <button class="btn btn-sm btn-secondary" disabled>
                                                <i class="fa fa-eye-slash"></i> No Image
                                            </button>
                                        @endif
                                        <button class="btn btn-sm btn-primary viewQuoteDetails"
                                            data-id="{{ $quote->id }}"
                                            data-size="{{ $quote->size }}"
                                            data-color="{{ $quote->color }}"
                                            data-whtogttato="{{ $quote->when_get_tattooed }}"
                                            data-budget="{{ $quote->budget }}"
                                            data-designname="{{ $quote->design_name }}"
                                            data-fbv="{{ $quote->front_back_view }}"
                                            data-created="{{ $quote_created_at }}"
                                            data-desc="{{ $escapedDescription }}"
                                            data-price="{{ $quote->provide_price ?? '' }}"
                                            data-discountedprice="{{ $quote->discounted_price ?? '' }}"
                                            data-discounteddate="{{ $quote_discounted_date ?? '' }}"
                                            data-depositamount="{{ $quote->deposit_amount ?? '' }}"
                                            data-depositrequired="{{ $quote->deposit_required ?? '' }}"
                                            data-estimatetime="{{ $quote->estimate_time ?? '' }}"
                                            data-bookingidentifier="{{ $quote->booking_identifier ?? '' }}"
                                            data-status="{{ $quote->status ?? 'Requested' }}"
                                            data-artistdepositamount="{{ $quote->artistData->deposit_amount ?? 0 }}"
                                            data-agegroup="{{ $quote->age_group ?? '' }}"
                                            data-difficultylevel="{{ $quote->difficulty_level ?? '' }}"
                                            data-placement="{{ $quote->placement ?? $quote->front_back_view }}"
                                            data-aigeneratedprice="{{ $quote->ai_generated_price ?? '' }}">
                                            View Quote Details
                                        </button>

                                        <form method="POST"
                                            action="{{ route('quote.delete', encrypt($quote->id)) }}"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="btn btn-sm btn-danger delete-icon show_confirm"
                                                data-toggle="tooltip" title="Delete">
                                                <i class="ti-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <td>{{ @$quote->user->name ?? 'N/A' }}</td>
                                <td>{{ @$quote->user->email ?? 'N/A'}}</td>
                                <!-- <td>{{-- @$formattedPhoneNumber --}}</td> -->
                                @if (!Auth::guard('artists')->check())
                                <td>{{ @$quote->artist->name ?? 'N/A' }}</td>
                                @endif
                                <td>{{ @$quote->design_name ?? 'N/A' }}</td>
                                <td>{{ \Carbon\Carbon::parse($quote->created_at)->format('m/d/Y') }}</td>
                                <td>@php
                                        $statusClass = '';
                                        $quoteStatus = 'N/A';
                                        switch ($quote->status) {
                                            case 'Requested':
                                                $statusClass = 'q-requested';
                                                $quoteStatus = 'Requested';
                                                break;
                                            case 'PriceProposed':
                                                $statusClass = 'q-proposed';
                                                $quoteStatus = 'Price Proposed';
                                                break;
                                            case 'DiscountOffered':
                                                $statusClass = 'q-discount';
                                                $quoteStatus = 'Discount Offered';
                                                break;
                                            case 'AppointmentBooked':
                                                $statusClass = 'q-booked';
                                                $quoteStatus = 'Appointment Booked';
                                                break;
                                            case 'CancelledAppointment':
                                                $statusClass = 'ap-cancelled';
                                                $quoteStatus = 'Cancelled Appointment';
                                                break;
                                            default:
                                                $statusClass = '';
                                                $quotestatus = 'N/A';
                                        }
                                    @endphp
                                    <div class="badge {{ $statusClass }}">{{ $quoteStatus ?? 'N/A' }}</div>
                                </td>


                            </tr>
                            {{-- @endif --}}
                            @endforeach
                            @else
                            <tr>
                                <td colspan="6" style="text-align: center;">
                                    <b>No record is found at this moment!</b>
                                </td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                    <div id="paginationContainer">
                        {{ $quotes->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- Quote view modal -->
<!-- View Quote Details Modal -->
<div class="modal fade" id="viewQuoteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content animated flipInY">
        <form id="quoteForm" action="" method="POST" enctype="multipart/form-data" class="modal-content animated flipInY">
            @csrf
            <div class="modal-header">
                <h4 class="modal-title">Quote Details</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-12">
                        <h6 class="text-dark mb-0"><i class="fa fa-clone"></i> Quote Information</h6>
                        <div class="quote-model my-4">
                            {{-- <div class="d-flex">
                                <div  class="text-dark quote-lable">Design Name</div>
                                <div id="quo_design_name" class="quote-value">: Not Provided</div>
                            </div> --}}
                            <div class="d-lg-flex  mt-2 col-quote">
                                <div class="d-flex col-box" >
                                    <div  class="text-dark quote-lable">Design Name</div>
                                    <div id="quo_design_name" class="quote-value">Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class="text-dark quote-lable">Color</div>
                                    <div id="quo_color" class="quote-value">Not Provided</div>
                                </div>
                            </div>

                            <div class="d-lg-flex  mt-2 col-quote">
                                <div class="d-flex col-box" >
                                    <div  class="text-dark quote-lable">Size</div>
                                    <div id="quo_size" class="quote-value">Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div style="width: 30%;" class="text-dark quote-lable">Budget</div>
                                    <div id="quo_budget" class="quote-value">Not Provided</div>
                                </div>
                            </div>
                            <div class="d-lg-flex  mt-2 col-quote">
                                <div class="d-flex col-box">
                                    <div  class="text-dark quote-lable">Time Frame</div>
                                    <div id="quo_whtogttato" class="quote-value" >Not Provided</div>
                                </div>
                                <div class="d-flex col-box">
                                    <div class="text-dark quote-lable">Age Group</div>
                                    <div id="quo_age_group" class="quote-value">Not Provided</div>
                                </div>
                            </div>
                             <div class="d-flex  mt-2 ">
                                <div class="text-dark quote-lable">Front and Back Data</div>
                                <div id="quo_front_back_view" class="quote-value">: Not Provided</div>
                            </div>
                            <div class="d-flex  mt-2">
                                    <div class="text-dark quote-lable">Quote Created On</div>
                                    <div id="quo_created" class="quote-value">Not Provided</div>

                            </div>
                        </div>
                        <div class="table-responsive pt-2 d-none">
                            <table class="table table-bordered">
                                <tr>
                                    <th>Design Name</th>
                                    <td id="quo_design_name">Not Provided</td>
                                </tr>
                                <tr>
                                    <th>Size</th>
                                    <td id="quo_size">Not Provided</td>
                                </tr>
                                <tr>
                                    <th>Color</th>
                                    <td id="quo_color">Not Provided</td>
                                </tr>
                                <tr>
                                    <th>Time Frame</th>
                                    <td id="quo_whtogttato">Not Provided</td>
                                </tr>
                                <tr>
                                    <th>Budget</th>
                                    <td id="quo_budget">Not Provided</td>
                                </tr>
                                <!-- <tr>
                                    <th>Availability</th>
                                    <td id="quo_availability">Not Provided</td>
                                </tr> -->
                                <tr>
                                    <th>Front/Back View</th>
                                    <td id="quo_front_back_view">Not Provided</td>
                                </tr>
                                <tr>
                                    <th>Quote Created On</th>
                                    <td id="quo_created">Not Provided</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <!-- Estimated Time + Description Section -->
                <div class="row g-3">
                    <div class="col-lg-6 col-md-6 col-sm-6">
                        <h6 class="text-dark mb-2"><i class="fa fa-clone pr-1"></i>Description</h6>
                        <div class="quote-desc" id="quote_description"></div>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-6">
                        <h6 class="text-dark mb-2"><i class="fa fa-clone pr-1"></i>Estimated First Appointment Time<span class="text-danger">*</span></h6>
                        <div class="input-group" style="width:250px">
                            <input type="number" class="form-control" id="estimate_time" name="estimate_time" placeholder="Estimate Time" value="{{ $quote->estimate_time ?? '' }}" required>
                            <div class="input-group-addon input-group-append">
                                <div class="input-group-text">Hours</div>
                            </div>
                        </div>
                        <span id="estimateTimeError" class="text-danger"></span>  <!-- ADD THIS LINE -->

                    </div>

                </div>
                <!--Difficulty + AI Price Section -->
                {{-- <div class="row g-3" id="difficultyLevelAISection">
                    <div class="col-lg-8 col-md-8 col-sm-8">
                        <h6 class="text-dark mb-2"><i class="fa fa-clone pr-1"></i>Difficulty Level<span class="text-danger">*</span></h6>
                        <div class="d-flex">
                            <div class="form-check mr-3">
                                <input class="form-check-input" type="radio" name="difficulty_level" id="difficulty_low" value="Low">
                                <label class="form-check-label" for="difficulty_low">Low</label>
                            </div>
                            <div class="form-check mr-3">
                                <input class="form-check-input" type="radio" name="difficulty_level" id="difficulty_med" value="Med">
                                <label class="form-check-label" for="difficulty_med">Medium</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="difficulty_level" id="difficulty_high" value="High">
                                <label class="form-check-label" for="difficulty_high">High</label>
                            </div>
                        </div>
                        <span id="difficultyError" class="text-danger"></span>
                    </div>
                    <div class="col-lg-4 col-md-4 col-sm-12 d-flex align-items-end">
                        <button type="button" class="btn btn-primary w-100" id="calculateAiPrice">
                            <i class="fa fa-calculator"></i> Generate AI Price
                        </button>
                    </div>
                </div> --}}


                <!-- AI Generated Price Display (HIDDEN BY DEFAULT) -->
                {{-- <div class="row g-3 mt-2" id="aiPriceSection" style="display: none;">
                    <div class="col-lg-12">
                        <div class="card border-info">

                            <div class="card-body text-center p-2">
                                <h6 class="mb-1 text-info"><i class="fa fa-calculator"></i> AI Generated Price</h6>
                                <h4 id="ai_generated_price_display" class="mb-0">$0.00</h4>
                            </div>

                        </div>
                    </div>
                </div> --}}

                <div class="row g-3">
                     <div class="col-lg-6 col-md-6 col-sm-12">
                        <h6 class="text-dark mb-2"><i class="fa fa-clone pr-1"></i>Provide Price<span class="text-danger">*</span></h6>
                        <input type="number" class="form-control" id="provide_price" name="provide_price" placeholder="Provide your price" value="{{ $quote->provide_price ?? '' }}" required>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <h6 class="text-dark mb-2"><i class="fa fa-clone pr-1"></i>Deposit Amount <span class="text-info">If (0) No Deposit Required<span></h6>
                        <input type="number" class="form-control" id="deposit_amount" name="deposit_amount" placeholder="Provide Deposit Amount" value="{{ $quote->deposit_amount ?? '' }}">
                    </div>

                </div>
                <div class="row g-3">
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <h6 class="text-dark mb-2"><i class="fa fa-clone pr-1"></i>Discounted Price <span class="text-info">If(0)No Discount Applied<span></h6>
                        <input type="number" class="form-control" id="discounted_price" name="discounted_price" placeholder="Discounted Price" value="{{ $quote->discounted_price ?? '' }}">
                        <span id="discountedPriceError" class="text-danger" style="display: none;">
                            Discounted Price is required when Discounted Date is provided.
                        </span>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <h6 class="text-dark mb-2"><i class="fa fa-clone pr-1"></i>Discounted Date Submitted</h6>
                        <div class="input-group" style="width:250px">
                            <input type="text" id="discounted_date" name="discounted_date" value="{{ date('m/d/Y') }}" class="form-control flatpickr">

                            <div class="input-group-addon input-group-append">
                                <div class="input-group-text">
                                    <i class="fa fa-calendar"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Hidden inputs for customer-selected values -->
                <input type="hidden" id="age_group" name="age_group">
                <input type="hidden" id="difficulty_level" name="difficulty_level">
                <input type="hidden" id="color" name="color">
                <input type="hidden" id="ai_generated_price" name="ai_generated_price" value="0">
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success" id="price-submit">Provide Price</button>
                <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
            </div>
        </form>
    </div>
    </div>
</div>


@section('script')
<script>
    // ======================
    // AI PRICE CALCULATION
    // ======================

    // Define calculation factors
    const AI_CALCULATION = {
        hourlyRate: 100,
        difficultyFactors: { 'Low': 1.2, 'Med': 1.5, 'High': 1.8 },
        colorValues: { 'Black & Grey': 15, 'Color': 35, 'Full Color': 75, 'Realism': 150 },
        ageFactors: { '18-30': 1.1, '31-40': 1.3, '41+': 1.5 }
    };

    /**
     * Calculate AI price based on the formula
     */
    function calculateAiPriceWithBreakdown() {
        const hourlyRate = AI_CALCULATION.hourlyRate;
        const estimateTime = parseFloat($('#estimate_time').val()) || 0;
        const difficultyLevel = $('input[name="difficulty_level"]:checked').val() || $('#difficulty_level').val();
        const colorVal = $('#color').val();
        const ageGroup = $('#age_group').val();

        const diffFactor = AI_CALCULATION.difficultyFactors[difficultyLevel] || 1.0;
        const colorValue = AI_CALCULATION.colorValues[colorVal] || 0;
        const ageFactor = AI_CALCULATION.ageFactors[ageGroup] || 1.0;

        const basePrice = hourlyRate * estimateTime;
        const withDifficulty = basePrice * diffFactor;
        const withColor = withDifficulty + colorValue;
        const finalPrice = withColor * ageFactor;

        const breakdown = `
            <div><strong>Base:</strong> $${basePrice.toFixed(2)} (100 × ${estimateTime} hours)</div>
            <div><strong>× Difficulty:</strong> $${withDifficulty.toFixed(2)} (× ${diffFactor})</div>
            <div><strong>+ Color:</strong> $${withColor.toFixed(2)} (+ $${colorValue})</div>
            <div><strong>× Age:</strong> $${finalPrice.toFixed(2)} (× ${ageFactor})</div>
        `;

        return {
            price: Math.round(finalPrice * 100) / 100,
            breakdown: breakdown
        };
    }

    /**
     * Validate and calculate AI price
     */
    function validateAndCalculateAiPrice() {

        // Clear previous errors
        $('#difficultyError').text('');
        $('#estimateTimeError').text('');

        const estimateTime = $('#estimate_time').val();
        // const difficultyLevel = $('input[name="difficulty_level"]:checked').val();
        // ✅ FIX: Add fallback to hidden field
        const difficultyLevel = $('input[name="difficulty_level"]:checked').val() || $('#difficulty_level').val();
        alert("difficultyLevel:"+difficultyLevel)
        let isValid = true;
        // Validate Estimated Time
        if (!estimateTime || parseFloat(estimateTime) <= 0) {
            $('#estimateTimeError').text('Estimated time must be greater than 0').show(); // <-- ADD .show()
            isValid = false;
        }

        // Validate Difficulty Level

        if (!difficultyLevel) {

            $('#difficultyError').text('Please select a difficulty level').show(); // <-- ADD .show()
            isValid = false;
        }
        /*// Validate Estimated Time
        if (!estimateTime || parseFloat(estimateTime) <= 0) {
            $('#estimateTimeError').text('Estimated time must be greater than 0');
            isValid = false;
        }

        // Validate Difficulty Level
        if (!difficultyLevel) {
            $('#difficultyError').text('Please select a difficulty level');
            isValid = false;
        }*/

        if (!isValid) {
            return false;
        }

        // If valid, calculate and display
        const result = calculateAiPriceWithBreakdown();
        $('#ai_generated_price_display').text('$' + result.price.toFixed(2));
        $('#ai_calculation_breakdown').html(result.breakdown);
        $('#ai_generated_price').val(result.price);

        // Show AI price section
        $('#aiPriceSection').show();

        // Update hidden difficulty field
        $('#difficulty_level').val(difficultyLevel);

        return true;
    }

    // ======================
    // MODAL INITIALIZATION
    // ======================

    const actionURL = "{{ route('admin.providePrice', ':id') }}";
    $(document).ready(function() {
       // Reset modal form when it's closed
        $('#viewQuoteModal').on('hidden.bs.modal', function () {
            $(this).find('form')[0].reset();
              $('#aiPriceSection').hide();
            $('#ai_calculation_breakdown').html('');
            $(this).find('input, select').val('').removeAttr('readonly');
            $(this).find('input:not([type="radio"]), select').val('').removeAttr('readonly');
            $(this).find('input[type="radio"]').prop('checked', false); // ✅ Reset radio buttons
            $(this).find('button[type="submit"]').show();
            $(this).find('#priceProvidedMessage').hide();
            //$(this).find('#discountedPriceError').hide();
            $(this).find('#discountedPriceError, #difficultyError, #estimateTimeError').text('').hide(); // Clear & hide
            flatpickr("#discounted_date", {
                dateFormat: "m/d/Y",
                allowInput: true,
                // minDate: "today", // Disables future dates
                defaultDate: "today" // Sets the default date to today
            });
        });
        $(document).on("click", ".viewQuoteDetails_bk", function() {
            // Update the CSRF token
            let token = $('meta[name="csrf-token"]').attr('content');
            $("#quoteForm input[name='_token']").val(token);
            let id = $(this).data('id');
            let size = $(this).data('size');
            let color = $(this).data('color');
            let when_to_get_tatto = $(this).data('whtogttato');
            let budget = $(this).data('budget');
            let design_name = $(this).data('designname');
            //let availability = $(this).data('availability');
            let front_back_view = $(this).data('fbv');
            let created = $(this).data('created');
            let quote_description = $(this).data('desc');
            let price = $(this).data('price');
            let discounted_price = $(this).data('discountedprice');
            let discounted_date = $(this).data('discounteddate');
            let deposit_amount = $(this).data('depositamount');
            let deposit_required = $(this).data('depositrequired');
            let estimate_time = $(this).data('estimatetime');
            let booking_identifier = $(this).data('bookingidentifier');
            let artist_deposit_amount = $(this).data('artistdepositamount');
            let status = $(this).data('status');

            // 🔹 Convert created & availability to mm/dd/yyyy format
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
            function discountedformatDate(dateStr) {
                // If dateStr is null, undefined, or empty, return today's date
                if (!dateStr || dateStr === "Not Provided" || dateStr === "0000-00-00") {
                    let today = new Date();
                    let mm = String(today.getMonth() + 1).padStart(2, "0");
                    let dd = String(today.getDate()).padStart(2, "0");
                    let yyyy = today.getFullYear();
                    return `${mm}/${dd}/${yyyy}`;
                }

                // Handle YYYY-MM-DD format (e.g., "2026-03-31")
                let parts = dateStr.split("-");
                let yyyy = parts[0];
                let mm = parts[1];
                let dd = parts[2];
                return `${mm}/${dd}/${yyyy}`;
            }

            $("#quoteForm").attr("action", actionURL.replace(':id', id));

            $("#quo_size").text(size || "Not Provided");
            $("#quo_color").text(color || "Not Provided");
            $("#quo_whtogttato").text(when_to_get_tatto || "Not Provided");
            $("#quo_budget").text(budget ? `${budget}` : "Not Provided");
            $("#quo_design_name").text(design_name ? `${design_name}` : "Not Provided");
            //$("#quo_availability").text(formatDate(availability));
            $("#quo_front_back_view").text(front_back_view || "Not Provided");
            $("#quo_created").text(formatDate(created));
            $("#quote_description").html(quote_description || "Not Provided");
            $("#provide_price").val(price || "");

            $("#discounted_price").val(discounted_price || "");
            //$("#discounted_date").text(formatDate(discounted_date));
            if (price && discounted_price && parseFloat(price) > 0 && parseFloat(discounted_price) > 0) {
                $("#price-submit").hide();
            } else {
                $("#price-submit").show();
            }
            let formattedDiscountedDate = discounted_price ? discountedformatDate(discounted_date) : "";
            $("#discounted_date").val(formattedDiscountedDate);


            // Set deposit amount based on artist's default deposit amount
            if (deposit_amount > 0 || deposit_required !== null) {
                $("#deposit_amount").val(deposit_amount || "");
            } else {
                $("#deposit_amount").val(artist_deposit_amount);
            }

            $("#deposit_required").val(deposit_required || "No");
            $("#estimate_time").val(estimate_time || "");
            $("#booking_identifier").text(booking_identifier || "Not Provided");


            // Logic to hide/disable fields based on status
            if (status === 'DiscountOffered' || status === 'AppointmentBooked' || status === 'CancelledAppointment') {
                // Make all fields read-only
                $("#provide_price").prop('readonly', true);
                $("#discounted_price").prop('readonly', true);
                $("#discounted_date").prop('readonly', true);
                $("#deposit_amount").prop('readonly', true);
                $("#estimate_time").prop('readonly', true);
                // Hide the "Provide Price" button
                $("#price-submit").hide();
            } else {
                // Existing logic to handle other cases
                if (!price) {
                    // Case 1: Initial Price Submission
                    $("#discounted_price").closest('.col-lg-6').hide();
                    $("#discounted_date").closest('.col-lg-6').hide();
                } else if (price && !discounted_price) {
                    // Case 2: Discounted Price Submission
                    $("#provide_price").prop('readonly', true);
                    $("#discounted_price").closest('.col-lg-6').show();
                    $("#discounted_date").closest('.col-lg-6').show();
                    // Add form submission validation ONLY for this case
                    $("#quoteForm").off("submit").on("submit", function(e) {
                        let discountedDate = $("#discounted_date").val();
                        let discountedPrice = $("#discounted_price").val();

                        if (discountedDate && !discountedPrice) {
                            e.preventDefault(); // Prevent form submission
                            $("#discountedPriceError").show(); // Show error message
                            return false;
                        } else {
                            $("#discountedPriceError").hide(); // Hide error message if validation passes
                        }
                    });
                } else {
                    // Case 3: All fields are read-only
                    $("#provide_price").prop('readonly', true);
                    $("#discounted_price").prop('readonly', true);
                    $("#discounted_date").prop('readonly', true);
                }
            }
            // Add this block:
            if (formattedDiscountedDate && formattedDiscountedDate !== "Not Provided" && formattedDiscountedDate !== "") {
                $("#discounted_date").prop('readonly', true);
                flatpickr("#discounted_date", {
                    dateFormat: "m/d/Y",
                    allowInput: false,
                    defaultDate: formattedDiscountedDate,
                    clickOpens: false
                });
            } else {
                $("#discounted_date").prop('readonly', false);
                flatpickr("#discounted_date", {
                    dateFormat: "m/d/Y",
                    //allowInput: true,
                    allowInput: false,
                    defaultDate: formattedDiscountedDate || "today",
                    //clickOpens: true
                    clickOpens: false
                });
            }

            $("#viewQuoteModal").modal('show');
        });





    // ======================
        // VIEW QUOTE DETAILS
        // ======================

        $(document).on("click", ".viewQuoteDetails", function() {
            let token = $('meta[name="csrf-token"]').attr('content');
            $("#quoteForm input[name='_token']").val(token);
            let id = $(this).data('id');
            let size = $(this).data('size');
            let color = $(this).data('color');
            let when_to_get_tatto = $(this).data('whtogttato');
            let budget = $(this).data('budget');
            let design_name = $(this).data('designname');
            let front_back_view = $(this).data('fbv');
            let created = $(this).data('created');
            let quote_description = $(this).data('desc');
            let price = $(this).data('price');
            let discounted_price = $(this).data('discountedprice');
            let discounted_date = $(this).data('discounteddate');
            let deposit_amount = $(this).data('depositamount');
            let deposit_required = $(this).data('depositrequired');
            let estimate_time = $(this).data('estimatetime');
            $("#estimate_time").val(estimate_time || "");
            let booking_identifier = $(this).data('bookingidentifier');
            let artist_deposit_amount = $(this).data('artistdepositamount');
            let status = $(this).data('status');

            // Customer-selected fields (read-only)
            let age_group = $(this).data('agegroup');
            let difficulty_level = $(this).data('difficultylevel');
            let placement = $(this).data('placement') || front_back_view;
            let ai_generated_price = $(this).data('aigeneratedprice');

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

            function discountedformatDate(dateStr) {
                if (!dateStr || dateStr === "Not Provided" || dateStr === "0000-00-00") {
                    let today = new Date();
                    let mm = String(today.getMonth() + 1).padStart(2, "0");
                    let dd = String(today.getDate()).padStart(2, "0");
                    let yyyy = today.getFullYear();
                    return `${mm}/${dd}/${yyyy}`;
                }
                let parts = dateStr.split("-");
                return `${parts[1]}/${parts[2]}/${parts[0]}`;
            }

            $("#quoteForm").attr("action", actionURL.replace(':id', id));

            // Populate quote information
            $("#quo_size").text(size || "Not Provided");
            $("#quo_color").text(color || "Not Provided");
            $("#quo_age_group").text(age_group || "Not Provided");
            $("#quo_difficulty_level").text(difficulty_level || "Not Provided");
            $("#quo_whtogttato").text(when_to_get_tatto || "Not Provided");
            $("#quo_budget").text(budget ? `${budget}` : "Not Provided");
            $("#quo_design_name").text(design_name ? `${design_name}` : "Not Provided");
            $("#quo_front_back_view").text(placement || front_back_view || "Not Provided");
            $("#quo_created").text(formatDate(created));
            $("#quote_description").html(quote_description || "Not Provided");

            // Populate form fields
            $("#provide_price").val(price || "");
            $("#discounted_price").val(discounted_price || "");
            $("#deposit_amount").val(deposit_amount > 0 ? deposit_amount : artist_deposit_amount || "");
            $("#deposit_required").val(deposit_required || "No");
            $("#estimate_time").val(estimate_time || "");

            // Populate hidden fields
            $("#age_group").val(age_group || "");
            $("#difficulty_level").val(difficulty_level || "");
            $("#color").val(color || "");

            // ✅ FIX: Ensure radio button is checked
            if (difficulty_level) {
                $(`input[name="difficulty_level"][value="${difficulty_level}"]`).prop('checked', true);
            }

            let formattedDiscountedDate = discounted_price ? discountedformatDate(discounted_date) : "";
            $("#discounted_date").val(formattedDiscountedDate);

            // Set difficulty radio button
            if (difficulty_level) {
                $(`input[name="difficulty_level"][value="${difficulty_level}"]`).prop('checked', true);
            }

            // Hide AI price section initially
            $('#aiPriceSection').hide();

            // Logic to hide/disable fields based on status
            if (status === 'DiscountOffered' || status === 'AppointmentBooked' || status === 'CancelledAppointment') {
                $("#provide_price, #discounted_price, #discounted_date, #deposit_amount, #estimate_time").prop('readonly', true);
                // $("input[name='difficulty_level']").prop('disabled', true);
                $("#price-submit, #calculateAiPrice,#difficultyLevelAISection").hide();
            } else {
                $("#calculateAiPrice,#difficultyLevelAISection").show();
                if (!price) {
                    $("#discounted_price").closest('.col-lg-6').hide();
                    $("#discounted_date").closest('.col-lg-6').hide();
                } else if (price && !discounted_price) {
                    $("#provide_price").prop('readonly', true);
                    $("#discounted_price").closest('.col-lg-6').show();
                    $("#discounted_date").closest('.col-lg-6').show();
                    $("#quoteForm").off("submit").on("submit", function(e) {
                        let discountedDate = $("#discounted_date").val();
                        let discountedPrice = $("#discounted_price").val();
                        if (discountedDate && !discountedPrice) {
                            e.preventDefault();
                            $("#discountedPriceError").show();
                            return false;
                        } else {
                            $("#discountedPriceError").hide();
                        }
                    });
                } else {
                    $("#provide_price, #discounted_price, #discounted_date").prop('readonly', true);
                }
            }

            // Date picker logic
            if (formattedDiscountedDate && formattedDiscountedDate !== "Not Provided" && formattedDiscountedDate !== "") {
                $("#discounted_date").prop('readonly', true);
                flatpickr("#discounted_date", {
                    dateFormat: "m/d/Y",
                    allowInput: false,
                    defaultDate: formattedDiscountedDate,
                    clickOpens: false
                });
            } else {
                $("#discounted_date").prop('readonly', false);
                flatpickr("#discounted_date", {
                    dateFormat: "m/d/Y",
                    allowInput: false,
                    defaultDate: formattedDiscountedDate || "today",
                    clickOpens: false
                });
            }

            $("#viewQuoteModal").modal('show');
        });

        // ======================
        // EVENT HANDLERS
        // ======================


        // Calculate AI price when button is clicked
        $(document).on("click", "#calculateAiPrice", function() {
            validateAndCalculateAiPrice();
        });

        // Hide error message when Discounted Price is filled
        $("#discounted_price").on("input", function() {
            if ($(this).val()) {
                $("#discountedPriceError").hide();
            }
        });

        // Hide error when user selects difficulty
        $(document).on("change", "input[name='difficulty_level']", function() {
            $('#difficultyError').text('');
        });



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

    $(document).on("click", ".toggle-actions", function() {
        let actionsDiv = $(this).siblings(".quote-actions");
        actionsDiv.toggle();
        if (actionsDiv.is(':visible')) {
            $(this).text('Hide Actions');
        } else {
            $(this).text('Show Actions');
        }
    });


    // Hide error message when Discounted Price is filled
    $("#discounted_price").on("input", function() {
        if ($(this).val()) {
            $("#discountedPriceError").hide();
        }
    });

</script>
<script>
$(document).ready(function() {
    $(document).on('click', '.pagination a', function(e) {
        e.preventDefault();
        let href = $(this).attr('href');
        if (href) {
            let page = href.split('page=')[1];
            if (page) {

                $.ajax({
                    url: "{{ route('admin.quoteArchive') }}",
                    data: { page: page, _ajax: 1 },
                    success: function(response) {
                        $('.ajax-loader').fadeOut(200);  //Loader hide
                        if (response.success) {
                            let temp = $('<div>').html(response.html);
                            $('#quoteTableBody').html(temp.find('#quoteTableBody').html());
                            $('#paginationContainer').html(temp.find('#paginationContainer').html());
                            $('#quoteTotalCount').html(temp.find('#quoteTotalCount').html());
                        }
                    },
                    error: function() {
                        $('.ajax-loader').fadeOut(200);  // Loader hide on error
                    }
                });
            }
        }
    });
});
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

@endsection



@endsection