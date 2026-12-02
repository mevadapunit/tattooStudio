@extends('admin.layout.main')

@section('title', 'Admin | Edit Convention')

@section('custom-css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    .error-message {
        color: #dc3545;
        font-size: 0.875em;
        margin-top: 0.25rem;
    }
    .pac-container {
        z-index: 10000 !important;
    }
    .input-group-prepend .input-group-social-text {
        background-color: #343a40;
        color: #fff;
        border: 1px solid #495057;
        border-radius: 5px 0 0 5px;
        display: flex;
        align-items: center;
        justify-content: center;
        height: calc(3.5rem + 2px);
        padding: 0 0.75rem;
    }
    .input-group .form-control {
        border-radius: 0 5px 5px 0;
        border-left: none;
    }
    .input-group .form-control:focus {
        border-left: none;
        box-shadow: none;
    }

    .banner-preview-wrapper {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 8px;
    }
    .current-banner {
        width: 150px !important;
        height: 90px !important;
        max-width: 150px !important;
        max-height: 90px !important;
        object-fit: cover !important;
        border-radius: 5px;
        border: 1px solid #ddd;
        display: block;
    }

    .status-reason-wrapper {
        display: none;
    }

</style>
@endsection

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 ml-0">
                        Edit Convention
                    </h5>
                    <a href="{{ route('admin.conventions.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to List
                    </a>
                </div>
                <div class="card-body">

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('admin.conventions.update', $convention->iConventionSubmissionId) }}"
                          method="POST"
                          enctype="multipart/form-data"
                          id="conventionForm">
                        @csrf
                        @method('PUT')

                        {{-- ==================== CONTACT INFORMATION ==================== --}}
                        <div class="card mb-4 mt-2">
                            <div class="card-header bg-white d-flex align-items-center gap-2">
                                <i class="fas fa-user" style="color:#6c757d;"></i>
                                <h5 class="mb-0 ml-2 mb-1">Contact Information</h5>
                            </div>
                            <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="vContactPerson">Contact Person <span class="text-danger">*</span></label>
                                        <input type="text" name="vContactPerson" id="vContactPerson"
                                               class="form-control"
                                               placeholder="Enter contact person"
                                               value="{{ old('vContactPerson', $convention->vContactPerson) }}" required>
                                        @error('vContactPerson')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="vContactEmail">Contact Email <span class="text-danger">*</span></label>
                                        <input type="email" name="vContactEmail" id="vContactEmail"
                                               class="form-control"
                                               placeholder="Enter contact email"
                                               value="{{ old('vContactEmail', $convention->vContactEmail) }}" required>
                                        @error('vContactEmail')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="vPhoneNumber">Phone Number</label>
                                        <input type="text" name="vPhoneNumber" id="vPhoneNumber"
                                               class="form-control"
                                               placeholder="Enter phone number"
                                               inputmode="numeric"
                                               value="{{ old('vPhoneNumber', $convention->vPhoneNumber) }}">
                                        @error('vPhoneNumber')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="vEmail">Event Email</label>
                                        <input type="email" name="vEmail" id="vEmail"
                                               class="form-control"
                                               placeholder="Enter event email"
                                               value="{{ old('vEmail', $convention->vEmail) }}">
                                        @error('vEmail')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            </div>
                        </div>

                        {{-- ==================== EVENT DETAILS ==================== --}}
                        <div class="card mb-4 mt-2">
                            <div class="card-header bg-white d-flex align-items-center gap-2">
                                <i class="fas fa-calendar-alt" style="color:#6c757d;"></i>
                                <h5 class="mb-0 ml-2 mb-1">Event Details</h5>
                            </div>
                            <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="vEventName">Event Name <span class="text-danger">*</span></label>
                                        <input type="text" name="vEventName" id="vEventName"
                                               class="form-control"
                                               placeholder="Enter event name"
                                               value="{{ old('vEventName', $convention->vEventName) }}" required>
                                        @error('vEventName')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="vEventId">Event ID#</label>
                                        <input type="text" name="vEventId" id="vEventId"
                                               class="form-control"
                                               placeholder="Enter event ID"
                                               value="{{ old('vEventId', $convention->vEventId) }}">
                                        @error('vEventId')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="dEventStartDate">Event Start Date <span class="text-danger">*</span></label>
                                        <div class="input-group date-input-group">
                                            <input type="date" name="dEventStartDate" id="dEventStartDate"
                                                   class="form-control"
                                                   placeholder="Select start date"
                                                   autocomplete="off"
                                                   value="{{ old('dEventStartDate', \Carbon\Carbon::parse($convention->dEventStartDate)->format('Y-m-d')) }}" required>
                                        </div>
                                        @error('dEventStartDate')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="dEventEndDate">Event End Date <span class="text-danger">*</span></label>
                                        <div class="input-group date-input-group">
                                            <input type="date" name="dEventEndDate" id="dEventEndDate"
                                                   class="form-control"
                                                   placeholder="Select end date"
                                                   autocomplete="off"
                                                   value="{{ old('dEventEndDate', \Carbon\Carbon::parse($convention->dEventEndDate)->format('Y-m-d')) }}" required>
                                        </div>
                                        @error('dEventEndDate')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <label for="tEventDescription">Event Description <span class="text-danger">*</span> (2000 characters max)</label>
                                <textarea name="tEventDescription" id="tEventDescription"
                                          rows="4" class="form-control"
                                          placeholder="Enter event description"
                                          required>{{ old('tEventDescription', $convention->tEventDescription) }}</textarea>
                                @error('tEventDescription')
                                    <span class="error-message"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            </div>
                        </div>

                        {{-- ==================== LOCATION ==================== --}}
                        <div class="card mb-4 mt-2">
                            <div class="card-header bg-white d-flex align-items-center gap-2">
                                <i class="fas fa-map-marker-alt" style="color:#6c757d;"></i>
                                <h5 class="mb-0 ml-2 mb-1">Location</h5>
                            </div>
                            <div class="card-body mt-2">
                            <div class="form-group">
                                <label for="vEventLocationName">Event Location Name</label>
                                <input type="text" name="vEventLocationName" id="vEventLocationName"
                                       class="form-control"
                                       placeholder="Enter event location name"
                                       value="{{ old('vEventLocationName', $convention->vEventLocationName) }}">
                                @error('vEventLocationName')
                                    <span class="error-message"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="autocomplete">Street Address <span class="text-danger">*</span></label>
                                <input type="text" name="vStreetAddress" id="autocomplete"
                                       class="form-control"
                                       placeholder="Enter street address"
                                       value="{{ old('vStreetAddress', $convention->vStreetAddress) }}" required>
                                <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $convention->latitude) }}">
                                <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $convention->longitude) }}">
                                @error('vStreetAddress')
                                    <span class="error-message"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-0">
                                        <label for="vCity">City <span class="text-danger">*</span></label>
                                        <input type="text" name="vCity" id="vCity"
                                               class="form-control"
                                               placeholder="Enter city"
                                               value="{{ old('vCity', $convention->vCity) }}" required>
                                        @error('vCity')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-0">
                                        <label for="vState">State <span class="text-danger">*</span></label>
                                        <input type="text" name="vState" id="vState"
                                               class="form-control"
                                               placeholder="Enter state"
                                               value="{{ old('vState', $convention->vState) }}" required>
                                        @error('vState')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-0">
                                        <label for="vZip">Zip Code <span class="text-danger">*</span></label>
                                        <input type="text" name="vZip" id="vZip"
                                               class="form-control"
                                               placeholder="Enter zip code"
                                               value="{{ old('vZip', $convention->vZip) }}" required>
                                        @error('vZip')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            </div>
                        </div>

                        {{-- ==================== EVENT BANNER ==================== --}}
                        <div class="card mb-4 mt-2">
                            <div class="card-header bg-white d-flex align-items-center gap-2">
                                <i class="fas fa-image" style="color:#6c757d;"></i>
                                <h5 class="mb-0 ml-2 mb-1">Event Banner</h5>
                            </div>
                            <div class="card-body">
                            <div class="form-group mb-0">
                                <input type="file" name="vEventBanner" id="vEventBanner"
                                       class="form-control" accept="image/jpeg,image/png,image/jpg">
                                <input type="hidden" name="remove_banner" id="remove_banner" value="0">

                                <div class="banner-preview-wrapper" id="bannerPreviewWrapper">
                                    @php
                                        $bannerPath = public_path('storage/' . $convention->vEventBanner);
                                    @endphp

                                    @if (!empty($convention->vEventBanner) && file_exists($bannerPath))
                                        <img src="{{ asset('storage/' . $convention->vEventBanner) }}"
                                            class="current-banner"
                                            id="bannerPreviewImg"
                                            alt="Event Banner"
                                            style="width:150px;height:150px;max-width:150px;max-height:150px;margin-top:10px;margin-bottom:5px;object-fit:contain;">
                                    @else
                                        <img src="{{ asset('noimg.png') }}"
                                            class="current-banner"
                                            id="bannerPreviewImg"
                                            alt="No Image"
                                            style="width:150px;height:150px;max-width:150px;max-height:150px;margin-top:10px;margin-bottom:5px;object-fit:contain;">
                                    @endif
                                </div>

                                <small class="text-muted">Leave empty to keep current banner. Max 2MB.</small>
                                @error('vEventBanner')
                                    <span class="error-message"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            </div>
                        </div>

                        {{-- ==================== SOCIAL & LINKS ==================== --}}
                        <div class="card mb-4 mt-2">
                            <div class="card-header bg-white d-flex align-items-center gap-2">
                                <i class="fas fa-share-alt" style="color:#6c757d;"></i>
                                <h5 class="mb-0 ml-2 mb-1">Social &amp; Links</h5>
                            </div>
                            <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="vFacebook">Facebook</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-social-text mr-2">https://www.facebook.com/</span>
                                            </div>
                                            <input type="text" name="vFacebook" id="vFacebook"
                                                   class="form-control"
                                                   placeholder="Enter username (e.g., xyz)"
                                                   value="{{ old('vFacebook', $convention->vFacebook ? str_replace('https://www.facebook.com/', '', $convention->vFacebook) : '') }}">
                                        </div>
                                        @error('vFacebook')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="vInstagram">Instagram</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-social-text mr-2">https://www.instagram.com/</span>
                                            </div>
                                            <input type="text" name="vInstagram" id="vInstagram"
                                                   class="form-control"
                                                   placeholder="Enter username (e.g., xyz)"
                                                   value="{{ old('vInstagram', $convention->vInstagram ? str_replace('https://www.instagram.com/', '', $convention->vInstagram) : '') }}">
                                        </div>
                                        @error('vInstagram')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="vWebsite">Website</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-social-text mr-2">https://</span>
                                            </div>
                                            <input type="text" name="vWebsite" id="vWebsite"
                                                   class="form-control"
                                                   placeholder="Enter website (e.g., mywebsite.com)"
                                                   value="{{ old('vWebsite', $convention->vWebsite ? str_replace('https://', '', $convention->vWebsite) : '') }}">
                                        </div>
                                        @error('vWebsite')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="vTickets">Tickets</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-social-text mr-2">https://</span>
                                            </div>
                                            <input type="text" name="vTickets" id="vTickets"
                                                   class="form-control"
                                                   placeholder="Enter ticket URL (e.g., tickets.com/event)"
                                                   value="{{ old('vTickets', $convention->vTickets ? str_replace('https://', '', $convention->vTickets) : '') }}">
                                        </div>
                                        @error('vTickets')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            </div>
                        </div>

                        {{-- ==================== ADDITIONAL INFORMATION ==================== --}}
                        <div class="card mb-4 mt-2">
                            <div class="card-header bg-white d-flex align-items-center gap-2">
                                <i class="fas fa-info-circle" style="color:#6c757d;"></i>
                                <h5 class="mb-0 ml-2 mb-1">Additional Information</h5>
                            </div>
                            <div class="card-body">
                            <div class="form-group mt-2">
                                <label for="tBoothInformation">Booth Information</label>
                                <textarea name="tBoothInformation" id="tBoothInformation"
                                          rows="4" class="form-control"
                                          placeholder="Enter booth information">{{ old('tBoothInformation', $convention->tBoothInformation) }}</textarea>
                                @error('tBoothInformation')
                                    <span class="error-message"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="iNumberOfTattooArtists">Number Of Tattoo Artists</label>
                                        <input type="number" name="iNumberOfTattooArtists" id="iNumberOfTattooArtists"
                                               class="form-control"
                                               placeholder="Enter number of tattoo artists"
                                               min="0"
                                               value="{{ old('iNumberOfTattooArtists', $convention->iNumberOfTattooArtists) }}">
                                        @error('iNumberOfTattooArtists')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="iNumberOfVendors">Number Of Vendors</label>
                                        <input type="number" name="iNumberOfVendors" id="iNumberOfVendors"
                                               class="form-control"
                                               placeholder="Enter number of vendors"
                                               min="0"
                                               value="{{ old('iNumberOfVendors', $convention->iNumberOfVendors) }}">
                                        @error('iNumberOfVendors')
                                            <span class="error-message"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            </div>
                        </div>

                        {{-- ==================== STATUS ==================== --}}
                        <div class="row">
                            <div class="col-md-6 d-none">
                                <div class="form-group">
                                    <label for="eStatus">Status <span class="text-danger">*</span></label>
                                    <select name="eStatus" id="eStatus" class="form-control" required>
                                        <option value="Pending" {{ old('eStatus', $convention->eStatus) == 'Pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="Approved" {{ old('eStatus', $convention->eStatus) == 'Approved' ? 'selected' : '' }}>Approved</option>
                                        <option value="Rejected" {{ old('eStatus', $convention->eStatus) == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                                    </select>
                                    <input type="hidden" name="eStatus" value="{{ old('eStatus', $convention->eStatus) }}">
                                    @error('eStatus')
                                        <span class="error-message"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6 status-reason-wrapper" id="rejectionReasonWrapper"
                                style="{{ old('eStatus', $convention->eStatus) == 'Rejected' ? 'display:block;' : 'display:none;' }}">
                                <div class="form-group">
                                    <label for="vRejectReason">Rejection Reason</label>
                                    <textarea name="vRejectReason" id="vRejectReason"
                                            rows="3" class="form-control"
                                            placeholder="Enter rejection reason...">{{ old('vRejectReason', $convention->vRejectReason) }}</textarea>
                                    @error('vRejectReason')
                                        <span class="error-message"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary" id="submitButton">
                                <span id="buttonText"> Update</span>
                                <span id="loadingSpinner" style="display: none;">
                                    <i class="fas fa-spinner fa-spin"></i> Updating...
                                </span>
                            </button>
                            <a href="{{ route('admin.conventions.index') }}" class="btn btn-secondary">
                                Cancel
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>

<script>
function initAutocomplete() {
    var input = document.getElementById('autocomplete');
    if (!input) {
        console.warn('[Google] autocomplete element not found');
        setTimeout(initAutocomplete, 500);
        return;
    }

    if (typeof google === 'undefined' || !google.maps || !google.maps.places) {
        console.warn('[Google] Google Maps not loaded, retrying...');
        setTimeout(initAutocomplete, 500);
        return;
    }

    console.log('[Google] Initializing Autocomplete');
    var autocomplete = new google.maps.places.Autocomplete(input, {
        types: ['address'],
        componentRestrictions: { country: 'us' }
    });

    autocomplete.addListener('place_changed', function() {
        var place = autocomplete.getPlace();
        if (!place.geometry) {
            console.warn('[Google] No geometry data');
            return;
        }

        var city = '', state = '', zipCode = '', streetNumber = '', route = '';
        if (place.address_components) {
            place.address_components.forEach(function(component) {
                var type = component.types[0];
                if (type === 'locality') city = component.long_name;
                else if (type === 'administrative_area_level_1') state = component.long_name;
                else if (type === 'postal_code') zipCode = component.long_name;
                else if (type === 'street_number') streetNumber = component.long_name;
                else if (type === 'route') route = component.long_name;
            });
        }

        if (streetNumber && route) {
            document.getElementById('autocomplete').value = streetNumber + ' ' + route;
        } else if (route) {
            document.getElementById('autocomplete').value = route;
        }

        if (city) document.getElementById('vCity').value = city;
        if (state) document.getElementById('vState').value = state;
        if (zipCode) document.getElementById('vZip').value = zipCode;
        document.getElementById('latitude').value = place.geometry.location.lat();
        document.getElementById('longitude').value = place.geometry.location.lng();

        console.log('[Google] Place selected:', { city, state, zipCode });
    });
}

$(document).ready(function() {

    $('#tEventDescription, #tBoothInformation').css({
        'height': '120px',
        'min-height': '120px'
    });
    console.log('[Textarea] Height set to 120px');

    if (typeof $.fn.inputmask !== 'undefined' && $.fn.inputmask) {
        $('#vPhoneNumber').inputmask('(999) 999-9999');
        console.log('[Phone Mask] Inputmask loaded');
    } else {
        console.warn('[Phone Mask] Inputmask not loaded, using fallback');
        $('#vPhoneNumber').on('input', function() {
            var val = this.value.replace(/\D/g, '');
            if (val.length <= 3) {
                this.value = val;
            } else if (val.length <= 6) {
                this.value = '(' + val.substr(0, 3) + ') ' + val.substr(3);
            } else {
                this.value = '(' + val.substr(0, 3) + ') ' + val.substr(3, 3) + '-' + val.substr(6, 4);
            }
        });
    }

    if (typeof flatpickr !== 'undefined') {
        flatpickr(".flatpickr", {
            dateFormat: "m/d/Y",
            allowInput: true,
        });
        console.log('[Flatpickr] Loaded');
    } else {
        console.warn('[Flatpickr] Not loaded');
    }

    $('.date-icon-btn').on('click', function() {
        var targetId = $(this).data('target');
        var el = document.getElementById(targetId);
        if (el && el._flatpickr) {
            el._flatpickr.open();
        }
    });

    function toggleRejectionReason() {
        if ($('#eStatus').val() === 'Rejected') {
            $('#rejectionReasonWrapper').show();
        } else {
            $('#rejectionReasonWrapper').hide();
        }
    }

    toggleRejectionReason();

    $(document).on('change', '#eStatus', function() {
        toggleRejectionReason();
    });

    $('#vEventBanner').on('change', function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#bannerPreviewImg').attr('src', e.target.result);
                $('#bannerCaption').text('New banner (preview)');
                $('#bannerPreviewWrapper').show();
            };
            reader.readAsDataURL(file);
        }
    });

    $('#conventionForm').on('submit', function() {
        $('#loadingSpinner').show();
        $('#buttonText').hide();
        $('#submitButton').prop('disabled', true);
    });

    function loadGoogleMapsAPI() {
        if (typeof google !== 'undefined' && google.maps && google.maps.places) {
            console.log('[Google] Already loaded');
            initAutocomplete();
            return;
        }

        if (document.getElementById('google-maps-script')) {
            console.log('[Google] Script already added, waiting...');
            return;
        }

        console.log('[Google] Loading script...');
        var script = document.createElement('script');
        script.id = 'google-maps-script';
        script.src = 'https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&callback=initAutocomplete';
        script.async = true;
        script.defer = true;
        script.onerror = function() {
            console.error('[Google] Failed to load script');
        };
        document.head.appendChild(script);
    }

    loadGoogleMapsAPI();

    console.log('[Edit Convention] All scripts initialized');

});
</script>
@endsection