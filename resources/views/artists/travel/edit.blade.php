@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp
@section('title', $role . ' | Edit Travel Destination')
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
</style>
@endsection
@section('content')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Edit Travel Destination</h4>
            </div>
            <div class="card-body">
                <!-- Success/Error Messages -->
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                {{-- @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> Please fix the following issues:
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif --}}

                <div class="basic-form">
                    <form action="{{ route('travel.update', encrypt($travel->id)) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Artist and Destination Name -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Artist Name<span class="text-danger">*</span></label>
                                    @if (Auth::guard('artists')->check())
                                        <select name="artist_id" id="artist_id" class="form-control">
                                            <option selected value="{{ auth()->guard('artists')->id() }}">{{ auth()->guard('artists')->user()->name }}</option>
                                        </select>
                                        <input type="hidden" name="artist_id" value="{{ Auth::guard('artists')->user()->id }}">
                                    @else
                                        <select name="artist_id" class="form-control {{ $errors->has('artist_id') ? 'is-invalid' : '' }}" required>
                                            <option value="">Select Artist</option>
                                            @foreach($artists as $artist)
                                                <option value="{{ $artist->id }}" {{ old('artist_id', $travel->artist_id) == $artist->id ? 'selected' : '' }}>{{ $artist->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('artist_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Destination Name<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('destination_name') ? 'is-invalid' : '' }}" name="destination_name" value="{{ old('destination_name', $travel->destination_name) }}" placeholder="Enter destination name" required>
                                    @error('destination_name')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <!-- Address Fields -->
                        <div class="form-group">
                            <label>Address<span class="text-danger">*</span></label>
                            <input type="text" class="form-control {{ $errors->has('address') ? 'is-invalid' : '' }}" name="address" id="autocomplete" value="{{ old('address', $travel->address) }}" required>
                            @error('address')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                            <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $travel->latitude) }}">
                            <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $travel->longitude) }}">
                        </div>

                        <div class="form-group">
                            <label>Address Line 2</label>
                            <input type="text" class="form-control" name="address_line_2" value="{{ old('address_line_2', $travel->address_line_2) }}" placeholder="Enter additional address details like premises, apartment no etc.">
                            @error('address_line_2')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>

                        <!-- Location Fields -->
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Country<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="country" name="country" value="{{ old('country', $travel->country) }}" placeholder="Enter country" readonly>
                                    @error('country')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>State<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('state') ? 'is-invalid' : '' }}" id="state" name="state" value="{{ old('state', $travel->state) }}" placeholder="Enter state" required>
                                    @error('state')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>City<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('city') ? 'is-invalid' : '' }}" id="city" name="city" value="{{ old('city', $travel->city) }}" placeholder="Enter city" required>
                                    @error('city')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <!-- Zip Code and Description -->
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Zip Code<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('zip_code') ? 'is-invalid' : '' }}" id="zipcode" name="zip_code" value="{{ old('zip_code', $travel->zip_code) }}" placeholder="Enter zip code" required>
                                    @error('zip_code')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea class="form-control" name="description" rows="3" placeholder="Enter description">{{ old('description', $travel->description) }}</textarea>
                                    @error('description')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <!-- Date Fields -->
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>From Date</label><span class="text-danger">*</span>
                                    <input type="text" name="start_date" class="form-control flatpickr-date {{ $errors->has('start_date') ? 'is-invalid' : '' }}" value="{{ old('start_date', $travel->start_date) }}" placeholder="mm-dd-yyyy" required>
                                    @error('start_date')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>To Date</label><span class="text-danger">*</span>
                                    <input type="text" name="end_date" class="form-control flatpickr-date {{ $errors->has('end_date') ? 'is-invalid' : '' }}" value="{{ old('end_date', $travel->end_date) }}" placeholder="mm-dd-yyyy" required>
                                    @error('end_date')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <!-- Checkboxes (FIXED: Use old() to retain state on validation error) -->
                        <div class="form-group">
                            <div class="form-check">
                                <input class="form-check-input {{ $errors->has('show_on_profile') ? 'is-invalid' : '' }}" type="checkbox" name="show_on_profile" id="showOnProfile" value="1" {{ old('show_on_profile', $travel->show_on_profile) ? 'checked' : '' }}>
                                <label class="form-check-label" for="showOnProfile">
                                    Add Travel Banner To Profile Page
                                </label>
                                @error('show_on_profile')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="send_email" id="sendEmail" value="1" {{ old('send_email', $travel->send_email) ? 'checked' : '' }}>
                                <label class="form-check-label" for="sendEmail">
                                    Send Email To All My Customers
                                </label>
                            </div>
                        </div>

                        <!-- Show On Artist Page/Email Broadcast (Conditional) -->
                        <div class="form-group" id="showOnDateGroup" style="{{ old('show_on_profile', $travel->show_on_profile) ? '' : 'display: none;' }}">
                            <div class="row">
                                <div class="col-md-4">
                                    <label>Show On Artist Page/Email Broadcast</label>
                                    <input type="text"
                                        name="show_on_date"
                                        class="form-control flatpickr-date {{ $errors->has('show_on_date') ? 'is-invalid' : '' }}"
                                        value="{{ old('show_on_date', $travel->show_on_date) }}"
                                        placeholder="mm-dd-yyyy">
                                    @error('show_on_date')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                       <button type="submit" class="btn btn-success" id="submitBtn">
                            <span class="btn-text">Update</span>
                            <span class="btn-loading">
                                <span class="spinner-custom spinner-custom-sm" role="status" aria-hidden="true"></span> Updating...
                            </span>
                        </button>
                     <button type="button" class="btn btn-default" onclick="window.history.back();">Cancel</button>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&callback=initAutocomplete" async defer></script>
<script>
    function initAutocomplete() {
        var input = document.getElementById('autocomplete');
        if (input) {
            var autocomplete = new google.maps.places.Autocomplete(input, {
                types: ['address'],
                componentRestrictions: { country: 'us' }
            });
            autocomplete.addListener('place_changed', function() {
                var place = autocomplete.getPlace();
                if (!place.geometry) return;

                var addressComponents = place.address_components;
                var country = '', state = '', city = '', zipCode = '', streetNumber = '', route = '';

                addressComponents.forEach(function(component) {
                    var componentType = component.types[0];
                    if (componentType === 'country') country = component.long_name;
                    else if (componentType === 'administrative_area_level_1') state = component.long_name;
                    else if (componentType === 'locality') city = component.long_name;
                    else if (componentType === 'postal_code') zipCode = component.long_name;
                    else if (componentType === 'street_number') streetNumber = component.long_name;
                    else if (componentType === 'route') route = component.long_name;
                });

                if (streetNumber && route) route = streetNumber + ' ' + route;

                if (country) $("#country").val(country);
                if (state) $("#state").val(state);
                if (city) $("#city").val(city);
                if (zipCode) $("#zipcode").val(zipCode);

                $("#latitude").val(place.geometry.location.lat());
                $("#longitude").val(place.geometry.location.lng());
            });
        }
    }

    $(document).ready(function() {
        // Initialize Flatpickr WITHOUT minDate restriction for editing
        flatpickr('.flatpickr-date', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'm-d-Y',
            allowInput: true
        });

        // Toggle show_on_date field and retain state on validation error
        $('#showOnProfile').change(function() {
            $('#showOnDateGroup').toggle(this.checked);
            if (!this.checked) {
                // Clear the field when unchecked to avoid validation
                $('#showOnDateGroup input[name="show_on_date"]').val('');
            } else {
                flatpickr('#showOnDateGroup .flatpickr-date:not([data-flatpickr-initialized])', {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'm-d-Y',
                    allowInput: true
                });
            }
        });

        $('form').on('submit', function() {
            var $btn = $('#submitBtn');
            if ($btn.length) {
                $btn.prop('disabled', true);
                $btn.find('.btn-text').addClass('hide');
                $btn.find('.btn-loading').addClass('show');
            }
        });

        // Initialize visibility based on old input or original value
        var showOnProfileChecked = {{ old('show_on_profile', $travel->show_on_profile) ? 'true' : 'false' }};
        $('#showOnProfile').prop('checked', showOnProfileChecked).trigger('change');
    });
</script>
@endsection