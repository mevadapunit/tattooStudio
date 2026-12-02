@extends('admin.layout.main')
 @php
$role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Create Subscription')

<style>
    /* Chrome, Edge, Safari */
    #ach_routing_number::-webkit-inner-spin-button,
    #ach_routing_number::-webkit-outer-spin-button {
        -webkit-appearance: none !important;
        margin: 0;
    }

    /* Firefox */
    #ach_routing_number {
        -moz-appearance: textfield !important;
    }
</style>
<!-- Add flatpickr CSS in your <head> -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<!-- Add flatpickr JS before closing </body> -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@section('content')
<div class="row justify-content-center">

    <div class="col-lg-11">
        <div class="card">
            <div class="card-title text-center">
                <h4>Create Subscription</h4>
            </div>
            <div class="card-body">
                <form action="{{ route('subscriptions.store') }}" method="POST">
                    @csrf

                    <input type="hidden" id="user_id" name="user_id" class="form-control" placeholder="Enter User ID" value="{{ $userId}}" required>


                    <div class="form-group mb-3">
                        <label for="subscription_plan">Subscription Plan<span class="text-danger">*</span></label>
                        <select id="subscription_plan" name="subscription_plan" class="form-control" required>
                            <option value="">Select Status</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->price }}|{{ $plan->name }}" @selected((string) $subscriptionPlan==(string) $plan->price)>
                                    {{ $plan->name }} - ${{ number_format($plan->price, 2) }}
                                </option>
                            @endforeach
                        </select>
                        @error('subscription_plan')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="form-group mb-3">
                        <div id="password-section">
                            <label for="password">Enter Password (use for sales person)<span class="text-danger">*</span></label>

                            <div class="d-flex gap-2">
                                <div class="" style="width: 90%;">
                                    <input type="password" id="password" class="form-control" placeholder="Password">
                                </div>
                                <div onclick="unlockDateField()" class="btn-primary" style="width: 10%; text-align: center; padding: 10px; border-radius: 5px; margin-left: 10px;">
                                    Unlock
                                </div>

                            </div>
                            <p id="error-message" style="color: red; display: none;">Incorrect password!</p>

                        </div>
                    </div>
                    <div id="form-container"></div>
                    <div id="form-container"></div>

                    <!-- <script>
                        function unlockDateField() {
                            const passwordInput = document.getElementById('password').value;
                            const correctPassword = '12345'; // Set your desired password here
                            const errorMessage = document.getElementById('error-message');
                            const formContainer = document.getElementById('form-container');

                            if (passwordInput === correctPassword) {
                                errorMessage.style.display = 'none';
                                // Add date field dynamically
                                formContainer.innerHTML = `
    <div class="datepicker">
        <label for="date">Select Subscription Date</label>
        <input type="text" name="subscription_date" class="form-control" id="date" placeholder="mm-dd-yyyy">
    </div>
`;

                                // Add event listeners after inserting the input
                                const dateInput = document.getElementById('date');

                                dateInput.addEventListener('focus', function() {
                                    this.type = 'date';
                                });

                                dateInput.addEventListener('blur', function() {
                                    if (this.value) {
                                        const date = new Date(this.value);
                                        const mm = String(date.getMonth() + 1).padStart(2, '0');
                                        const dd = String(date.getDate()).padStart(2, '0');
                                        const yyyy = date.getFullYear();
                                        this.type = 'text';
                                        this.value = `${mm}-${dd}-${yyyy}`;
                                    } else {
                                        this.type = 'text';
                                    }
                                });

                                // Optionally, clear the password input and hide the password section
                                document.getElementById('password-section').style.display = 'none';
                            } else {
                                errorMessage.style.display = 'block';
                            }
                        }
                    </script>

                    <script>
                        $(function() {
                            $('#datetimepicker1').datetimepicker();
                        });

                        $('.datepicker').datetimepicker({
                            "allowInputToggle": true,
                            "showClose": true,
                            "showClear": true,
                            "showTodayButton": true,
                            "format": "DD/MM/YYYY",
                        });
                    </script> -->

                    <div class="form-group mb-3">
                        <label for="status">Status<span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="">Select Status</option>
                            <option value="Renew">Renew</option>
                            <option value="Cancel">Cancel</option>
                        </select>
                        @error('status')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group mb-3">
                        <label for="full_name">Full Name<span class="text-danger">*</span></label>
                        <input type="text" id="full_name" name="full_name" class="form-control" value="{{auth()->guard('artists')->user()->name}}" placeholder="Enter Full Name">
                        @error('full_name')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group mb-3">
                        <label for="acc_hold_type">Account Holder Type<span class="text-danger">*</span></label>
                        <select name="acc_hold_type" id="acc_hold_type" class="form-control">
                            <option value="Personal" selected>Personal</option>
                            <option value="Business">Business</option>
                        </select>
                        @error('acc_hold_type')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group mb-3" style="display: none;">
                        <label for="payment_option">Payment Option</label>
                        <select id="payment_option" name="payment_option" class="form-control" required>
                            <option value="">Select Payment Option</option>
                            <option value="zelle">Zelle</option>
                            <option value="ach" selected>ACH</option>
                        </select>
                        @error('payment_option')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Zelle Fields -->
                    <div id="zelle_fields" class="d-none">
                        <div class="form-group mb-3">
                            <label for="zell_email">Zelle Email</label>
                            <input type="email" id="zell_email" name="zell_email" class="form-control" placeholder="Enter Zelle Email">
                            @error('zell_email')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="zell_phone">Zelle Phone</label>
                            <input type="text" id="zell_phone" name="zell_phone" class="form-control" placeholder="Enter Zelle Phone">
                            @error('zell_phone')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <!-- ACH Fields -->
                    <div id="ach_fields" class="d-none">
                        <input type="hidden" name="fc_account_id" id="fc_account_id">
                        <div class="form-group mb-3">
                            <label for="achLinkBankBtn">Bank Account<span class="text-danger">*</span></label>
                            <button type="button" id="achLinkBankBtn" class="btn btn-outline-primary w-100 py-2">
                                <i class="fas fa-university me-2"></i> Link Artist's Bank Account (Instant)
                            </button>
                            <small class="form-text text-muted">Securely connect and verify the bank with Stripe Financial Connections — instant verification, no numbers to type.</small>
                            <div id="linkedBankInfo" class="alert alert-success mt-2 d-none">
                                <i class="fas fa-check-circle me-1"></i> Bank linked & verified instantly: <strong id="linkedBankName"></strong>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="ref_info">Reference Information<span class="text-danger">*</span></label>
                            <input type="text" id="ref_info" name="ref_info" class="form-control" value="TattooMe Subscription" placeholder="Enter Reference Information" readonly>
                            @error('ref_info')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group text-end">
                        <button type="submit" class="btn btn-primary">Create Subscription</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    function unlockDateField() {
        const passwordInput = document.getElementById('password').value;
        const correctPassword = '12345'; // Set your desired password here
        const errorMessage = document.getElementById('error-message');
        const formContainer = document.getElementById('form-container');

        if (passwordInput === correctPassword) {
            errorMessage.style.display = 'none';
            // Add date field dynamically
            formContainer.innerHTML = `
                <div class="datepicker">
                    <label for="date">Select Subscription Date</label>
                    <div class="input-group">
                        <input type="text" name="subscription_date" class="form-control" id="date" placeholder="mm-dd-yyyy">
                        <div class="input-group-append">
                            <span class="input-group-text">
                                <i class="fa fa-calendar"></i>
                            </span>
                        </div>
                    </div>
                </div>
            `;

            // Initialize flatpickr
            flatpickr("#date", {
                dateFormat: "m-d-Y",
                //minDate: "today",
                minDate: "today",
                disable: [
                    function(date) {
                        // Disable all dates except 1st and 15th of the month
                        return !(date.getDate() === 1 || date.getDate() === 15);
                    }
                ],
                defaultDate: getNextValidDate(),
                onChange: function(selectedDates, dateStr, instance) {
                    // Set the value in the input field
                    instance.element.value = dateStr;
                }
            });

            // Optionally, clear the password input and hide the password section
            document.getElementById('password-section').style.display = 'none';
        } else {
            errorMessage.style.display = 'block';
        }
    }

    // Helper function to get the next valid date (1st or 15th)
    function getNextValidDate() {
        const today = new Date();
        const currentDay = today.getDate();
        const currentMonth = today.getMonth();
        const currentYear = today.getFullYear();

        // If today is 1st or 15th, return today
        if (currentDay === 1 || currentDay === 15) {
            return today;
        }

        // If today is before the 1st, set to 1st of current month
        if (currentDay < 1) {
            return new Date(currentYear, currentMonth, 1);
        }
        // If today is between 1st and 15th, set to 15th of current month
        else if (currentDay < 15) {
            return new Date(currentYear, currentMonth, 15);
        }
        // If today is after 15th, set to 1st of next month
        else {
            const nextMonth = currentMonth + 1;
            const nextYear = currentYear + (nextMonth > 11 ? 1 : 0);
            const nextMonthAdjusted = nextMonth % 12;
            return new Date(nextYear, nextMonthAdjusted, 1);
        }
    }
</script>
<script>
        $(function() {
            $('#datetimepicker1').datetimepicker();
        });

        $('.datepicker').datetimepicker({
            "allowInputToggle": true,
            "showClose": true,
            "showClear": true,
            "showTodayButton": true,
            "format": "DD/MM/YYYY",
        });
</script>

<script>
    // Dynamically show/hide payment fields
    document.addEventListener('DOMContentLoaded', function() {
        const paymentOption = document.getElementById('payment_option');
        const zelleFields = document.getElementById('zelle_fields');
        const achFields = document.getElementById('ach_fields');

        function togglePaymentFields() {
            const value = paymentOption.value;
            if (value === 'zelle') {
                zelleFields.classList.remove('d-none');
                achFields.classList.add('d-none');
            } else if (value === 'ach') {
                achFields.classList.remove('d-none');
                zelleFields.classList.add('d-none');
            } else {
                zelleFields.classList.add('d-none');
                achFields.classList.add('d-none');
            }
        }

        paymentOption.addEventListener('change', togglePaymentFields);
        togglePaymentFields(); // Initialize on load
    });
    document.addEventListener('DOMContentLoaded', () => {
        // Select the input by class or ID
        const phoneInput = document.querySelector('#zell_phone');

        if (phoneInput) {
            phoneInput.addEventListener('input', function() {
                formatPhone(this);
            });
        }
    });

    function formatPhone(input) {
        // Remove all non-digit characters
        let value = input.value.replace(/\D/g, "");

        // Limit the input to 10 digits
        value = value.substring(0, 10);

        // Format the value as (999) 999-9999
        if (value.length > 6) {
            value = `(${value.substring(0, 3)}) ${value.substring(3, 6)}-${value.substring(6)}`;
        } else if (value.length > 3) {
            value = `(${value.substring(0, 3)}) ${value.substring(3)}`;
        } else if (value.length > 0) {
            value = `(${value}`;
        }

        // Update the input value
        input.value = value;
    }
</script>

<script>
    function validateLengthforacount(input) {
        const value = input.value;
        if (value.length < 8 || value.length > 18) {
            input.setCustomValidity("Account number must be between 8 and 18 digits.");
        } else {
            input.setCustomValidity("");
        }
    }

    function validateLengthRouting(input) {
        const value = input.value;
        if (value.length !== 9) {
            input.setCustomValidity("Routing number must be exactly 9 digits.");
        } else {
            input.setCustomValidity(""); // Clears any previous error message
        }

    }
</script>

<script>
    function validateLengthRouting(input) {
        // Remove non-numeric characters
        input.value = input.value.replace(/[^0-9]/g, '');

        // Limit to 9 digits
        if (input.value.length > 9) {
            input.value = input.value.slice(0, 9);
        }
    }
</script>

<script src="https://js.stripe.com/v3/"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var stripe = null;
        if (window.Stripe) {
            stripe = window.Stripe('{{ config('services.stripe.key') }}');
        }

        var linkBtn = document.getElementById('achLinkBankBtn');
        if (linkBtn) {
            linkBtn.addEventListener('click', function() {
                if (!stripe) {
                    alert('Stripe failed to load. Please refresh the page and try again.');
                    return;
                }
                var artistId = document.getElementById('user_id') ? document.getElementById('user_id').value : null;
                fetch("{{ route('artist.fc.session') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ artist_id: artistId })
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.success) throw new Error(data.message || 'Failed to start bank linking.');

                    var sessionId = data.session_id;

                    function applyLinked(linked) {
                        var accInput = document.getElementById('fc_account_id');
                        if (accInput && linked && linked.id) {
                            accInput.value = linked.id;
                            console.log('✅ fc_account_id set to:', accInput.value);
                        } else {
                            alert('Bank linked, but no account could be retrieved. Please try again.');
                            return;
                        }
                        var nameEl = document.getElementById('linkedBankName');
                        if (nameEl) nameEl.textContent = linked.bank_name || 'Your bank';
                        document.getElementById('linkedBankInfo').classList.remove('d-none');
                        linkBtn.innerHTML = '<i class="fas fa-check-circle me-2"></i> Bank Linked — Done';
                        linkBtn.classList.remove('btn-outline-primary');
                        linkBtn.classList.add('btn-success');
                        return true;
                    }

                    function pollStatus(attempts) {
                        fetch("{{ route('artist.fc.status') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ session_id: sessionId, artist_id: artistId })
                        })
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            if (data.success && data.linked_account && data.linked_account.id) {
                                applyLinked(data.linked_account);
                            } else if (attempts > 0) {
                                setTimeout(function() { pollStatus(attempts - 1); }, 2000);
                            } else {
                                alert('Bank was linked, but its status could not be confirmed. Please click "Link Bank Account" again to finish.');
                            }
                        })
                        .catch(function() {
                            if (attempts > 0) {
                                setTimeout(function() { pollStatus(attempts - 1); }, 2000);
                            } else {
                                alert('Could not confirm bank link status. Please try again.');
                            }
                        });
                    }

                    stripe.collectFinancialConnectionsAccounts({
                        clientSecret: data.client_secret,
                        collectionMethod: 'instant',
                        onSuccess: function(result) {
                            console.log('✅ FC onSuccess fired (create)');
                            pollStatus(15);
                        },
                        onExit: function() {
                            pollStatus(6);
                        },
                        onError: function(err) {
                            alert((err && (err.message || err.reason)) || 'Could not link bank. Please try again.');
                        }
                    });

                    // Background watchdog: never depends on Stripe.js callbacks firing.
                    (function watchdog(attempts) {
                        setTimeout(function() {
                            if (attempts <= 0) return;
                            fetch("{{ route('artist.fc.status') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                body: JSON.stringify({ session_id: sessionId, artist_id: artistId })
                            })
                            .then(function(r) { return r.json(); })
                            .then(function(data) {
                                if (data.success && data.linked_account) {
                                    if (applyLinked(data.linked_account)) return;
                                }
                                watchdog(attempts - 1);
                            })
                            .catch(function() { watchdog(attempts - 1); });
                        }, 3000);
                    })(40);
                })
                .catch(function(err) {
                    alert((err && err.message) || 'Could not start bank linking.');
                });
            });
        }
    });
</script>

@endsection