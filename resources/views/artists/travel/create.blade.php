@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp
@section('title', $role . ' | Create Travel Destination')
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
                <h4 class="card-title">Create Travel Destination</h4>
            </div>
            <div class="card-body">
                <div class="basic-form">
                    <form action="{{ route('travel.store') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Artist Name<span class="text-danger">*</span></label>
                                    @if (Auth::guard('artists')->check())
                                        <select name="artist_id" id="artist_id" class="form-control" value="{{ old('artist_id') }}">
                                            <option selected value="{{ auth()->guard('artists')->id() }}">{{ auth()->guard('artists')->user()->name }}</option>
                                        </select>
                                    @else
                                    <select name="artist_id" class="form-control" required>
                                        <option value="">Select Artist</option>
                                        @foreach($artists as $artist)
                                        <option value="{{ $artist->id }}">{{ $artist->name }}</option>
                                        @endforeach
                                    </select>
                                    @endif
                                    @error('artist_id')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Destination Name<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="destination_name" value="{{ old('destination_name') }}" placeholder="Enter destination name" required>
                                    @error('destination_name')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Address<span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="address" id="autocomplete" value="{{ old('address') }}" required>
                            <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                            <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                            @error('address')<span class="text-danger">{{ $message }}</span>@enderror
                        </div>

                        <div class="form-group">
                            <label>Address Line 2</label>
                            <input type="text" class="form-control" name="address_line_2" value="{{ old('address_line_2') }}" placeholder="Enter additional address details like premises, apartment no etc.">
                            @error('address_line_2')<span class="text-danger">{{ $message }}</span>@enderror
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Country<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="country" name="country" value="{{ old('country', 'United States') }}" readonly>
                                    @error('country')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>State<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="state" name="state" value="{{ old('state') }}" placeholder="Enter state" required>
                                    @error('state')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>City<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="city" name="city" value="{{ old('city') }}" placeholder="Enter city" required>
                                    @error('city')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Zip Code<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="zipcode" name="zip_code" value="{{ old('zip_code') }}" placeholder="Enter zip code" required>
                                    @error('zip_code')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea class="form-control" name="description" rows="3" placeholder="Enter description">{{ old('description') }}</textarea>
                                    @error('description')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>From Date</label><span class="text-danger">*</span>
                                    <input type="text" name="start_date" class="form-control flatpickr-date" value="{{ old('start_date') }}" placeholder="mm-dd-yyyy" required>
                                    @error('start_date')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>To Date</label><span class="text-danger">*</span>
                                    <input type="text" name="end_date" class="form-control flatpickr-date" value="{{ old('end_date') }}" placeholder="mm-dd-yyyy" required>
                                    @error('end_date')<span class="text-danger">{{ $message }}</span>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="show_on_profile" id="showOnProfile"  value="1">
                                <label class="form-check-label" for="showOnProfile">
                                    Add Travel Banner To Profile Page
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="send_email" id="sendEmail" value="1">
                                <label class="form-check-label" for="sendEmail">
                                    Send Email To All My Customers
                                </label>
                            </div>
                        </div>

                        <div class="form-group" id="showOnDateGroup" style="{{ isset($travel) && $travel->show_on_profile ? '' : 'display: none;' }}">
                            <div class="row">
                                <div class="col-md-4">
                                    <label>Show On Artist Page/Email Broadcast</label>
                                    <input type="text" name="show_on_date" class="form-control flatpickr-date"
                                        value="{{ old('show_on_date', isset($travel) ? ($travel->show_on_date ? $travel->show_on_date->format('Y-m-d') : '') : '') }}"
                                        placeholder="mm-dd-yyyy">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success" id="submitBtn">
                            <span class="btn-text">Submit</span>
                            <span class="btn-loading">
                                <span class="spinner-custom spinner-custom-sm" role="status" aria-hidden="true"></span> Submitting...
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
         // Toggle show_on_date field
        $('#showOnProfile').change(function() {
            $('#showOnDateGroup').toggle(this.checked);
        });

        flatpickr('.flatpickr-date', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'm-d-Y',
            minDate: 'today'
        });

        $('form').on('submit', function() {
        var $btn = $('#submitBtn');
        if ($btn.length) {
            $btn.prop('disabled', true);
            $btn.find('.btn-text').addClass('hide');
            $btn.find('.btn-loading').addClass('show');
        }
    });
    });
</script>

@endsection