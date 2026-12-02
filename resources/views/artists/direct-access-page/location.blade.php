@extends('artists.front-layouts.app')
@section('title', 'TattooMe | Artist Locator')
@section('custom-css')
@endsection
@section('content')
<!-- Hero Section -->
<section class="hero-banner text-center">
    <div class="container">
        <h1 class="banner-title">Find Your Perfect <span>Tattoo</span> Artist</h1>
        <p>Connect with America's finest tattoo artists. Browse portfolios, compare styles, and book your next piece of art.</p>
    </div>
</section>

<!-- Main Content -->
<section class="location-info section-radius pb-4 pb-sm-5" style="background: #191919;">
    <div class="container">
        <div class="filter-controls">
            <div id="locationError" class="location-error" style="display: none;">
            Unable to detect your location. Showing artists across the USA.
        </div>
        <div class="row g-3 g-md-4">
            <div class="col-sm-6">
                <div class="form-group">
                <select name="distance" id="distance" class="form-select">
                    <!-- <option value="">Select Miles</option> -->
                    @foreach($distanceOptions as $value => $label)
                    <option value="{{ $value }}"
                        {{ (isset($filters['distance']) && $filters['distance'] == $value) ? 'selected' : '' }}>
                        {{ $label }}</option>
                    @endforeach
                </select>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="form-group">
                    <div class="search-field input-group">
                        <input type="text" name="zip_code" id="zipCode"
                            class="form-control {{ empty($filters['zip_code']) ? 'error' : '' }}"
                            placeholder="Zip code" value="{{ $filters['zip_code'] ?? '' }}">
                            <!-- <button id="detectLocation" class="field-icon"> -->
                            <button class="field-icon searchButton">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                viewBox="0 0 16 16" fill="none">
                                <path
                                    d="M15 15L10.25 10.25M0.75 6.29167C0.75 7.01941 0.89334 7.74003 1.17183 8.41237C1.45033 9.08472 1.85853 9.69563 2.37312 10.2102C2.88771 10.7248 3.49862 11.133 4.17096 11.4115C4.84331 11.69 5.56392 11.8333 6.29167 11.8333C7.01941 11.8333 7.74003 11.69 8.41237 11.4115C9.08472 11.133 9.69563 10.7248 10.2102 10.2102C10.7248 9.69563 11.133 9.08472 11.4115 8.41237C11.69 7.74003 11.8333 7.01941 11.8333 6.29167C11.8333 5.56392 11.69 4.84331 11.4115 4.17096C11.133 3.49862 10.7248 2.88771 10.2102 2.37312C9.69563 1.85853 9.08472 1.45033 8.41237 1.17183C7.74003 0.893339 7.01941 0.75 6.29167 0.75C5.56392 0.75 4.84331 0.893339 4.17096 1.17183C3.49862 1.45033 2.88771 1.85853 2.37312 2.37312C1.85853 2.88771 1.45033 3.49862 1.17183 4.17096C0.89334 4.84331 0.75 5.56392 0.75 6.29167Z"
                                    stroke="#0A0A0A" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="map"></div>
</section>
@endsection
@section('custom-js')
<script>
    const isCustomerLoggedIn = @json(Auth::guard('customers')->check());
    const quoteUrl = "{{ route('tatto-quotes.create') }}";
    const loginUrl = "{{ route('customerLogin') }}";

</script>
<script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&callback=initMap" async defer></script>

    <script>
    let map;
    let markers = [];
    let infoWindows = [];
    let currentInfoWindow = null;
    let currentArtistData = [];

    // Default USA center coordinates
    const USA_CENTER = { lat: 39.8283, lng: -98.5795 };
    const DEFAULT_ZOOM_USA = 4;

    // Initialize the map
    function initMap() {
        const darkStyle = [
            { elementType: "geometry", stylers: [{ color: "#1d1d1d" }] },
            { elementType: "labels.text.fill", stylers: [{ color: "#ffffff" }] },
            { elementType: "labels.text.stroke", stylers: [{ color: "#000000" }] },
            { featureType: "road", elementType: "geometry", stylers: [{ color: "#2c2c2c" }] },
            { featureType: "water", elementType: "geometry", stylers: [{ color: "#0e1621" }] },
            { featureType: "poi", elementType: "labels.text.fill", stylers: [{ color: "#d59563" }] },
            { featureType: "poi.park", elementType: "geometry", stylers: [{ color: "#263c3f" }] },

            // Hide all POIs(business,school,medical etc...)
            { featureType: "poi", elementType: "all", stylers: [{ visibility: "off" }] },
            // Hide highway shields and numbers
            { featureType: "road.highway", elementType: "labels.icon", stylers: [{ visibility: "off" }] },
            // Hide highway shields and numbers
            { featureType: "road.highway", elementType: "labels.icon", stylers: [{ visibility: "off" }] },

            // Hide airplanes (transit.airport and transit.line)
            { featureType: "transit.station.airport", elementType: "all", stylers: [{ visibility: "off" }] },
            { featureType: "transit.line", elementType: "all", stylers: [{ visibility: "off" }] },

            // Hide green mountains/terrain by setting their color to match the base map
            { featureType: "landscape.natural.terrain", elementType: "all", stylers: [{ visibility: "off" }] },
            { featureType: "landscape.natural.landcover", elementType: "all", stylers: [{ visibility: "off" }] },
            // Add these to hide POIs (shopping, schools, restaurants, etc.)
            // { featureType: "poi.business", stylers: [{ visibility: "off" }] },
            // { featureType: "poi.school", stylers: [{ visibility: "off" }] },
            // { featureType: "poi.medical", stylers: [{ visibility: "off" }] },
            // { featureType: "poi.place_of_worship", stylers: [{ visibility: "off" }] },
            // { featureType: "poi.government", stylers: [{ visibility: "off" }] },
            // { featureType: "poi.attraction", stylers: [{ visibility: "off" }] },
            // { featureType: "poi.park", elementType: "labels", stylers: [{ visibility: "off" }] },
            // { featureType: "poi.sports_complex", stylers: [{ visibility: "off" }] },
            // { featureType: "transit.station", stylers: [{ visibility: "off" }] },
            // { featureType: "poi", elementType: "labels.icon", stylers: [{ visibility: "off" }] },
            // { featureType: "poi", elementType: "geometry", stylers: [{ visibility: "off" }] },

        ];

        map = new google.maps.Map(document.getElementById("map"), {
            center: USA_CENTER,
            zoom: DEFAULT_ZOOM_USA,
            styles: darkStyle,
            zoomControl: true,
            streetViewControl: false,
            mapTypeControl: false,
            fullscreenControl: false
        });

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const userLocation = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };
                    const geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ location: userLocation }, (results, status) => {
                        if (status === "OK" && results[0]) {
                            let zipCode = "";
                            results[0].address_components.forEach(component => {
                                if (component.types.includes("postal_code")) {
                                    zipCode = component.long_name;
                                    $('#zipCode').val(zipCode);
                                }
                            });
                            $('#distance').val('25').trigger('change');
                            map.setCenter(userLocation);
                            map.setZoom(12);
                            fetchAndDisplayArtists();
                        } else {
                            console.error("Geocode was not successful: " + status);
                            showUSAMap();
                        }
                    });
                },
                (error) => {
                    console.error("Error detecting location:", error);
                    $('#locationError').show();
                    showUSAMap();
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        } else {
            $('#locationError').show();
            showUSAMap();
        }
    }

    function showUSAMap() {
        map.setCenter(USA_CENTER);
        map.setZoom(DEFAULT_ZOOM_USA);
        fetchAndDisplayArtists();
    }

    // Set default miles to 25 on page load
    //$('#distance').val(25).trigger('change');


    // Fetch and display artists based on filters
    function fetchAndDisplayArtists() {
        const zipCode = $('#zipCode').val().trim();
        const distance = $('#distance').val();

        if (currentInfoWindow) {
            currentInfoWindow.close();
            currentInfoWindow = null;
        }

        $.ajax({
            url: "{{ route('public.artist.locator.ajax') }}",
            type: "GET",
            data: {
                zip_code: zipCode,
                distance: distance,
                _token: "{{ csrf_token() }}"
            },
            beforeSend: function() {
                clearMarkers();
            },
            success: function(response) {
                currentArtistData = response.artists || [];
                if (currentArtistData.length > 0) {
                    const bounds = new google.maps.LatLngBounds();
                    const artistsByLocation = {};

                    // Group artists by location
                    currentArtistData.forEach(artist => {
                        if (artist.latitude && artist.longitude) {
                            const locationKey = `${artist.latitude},${artist.longitude}`;
                            if (!artistsByLocation[locationKey]) {
                                artistsByLocation[locationKey] = [];
                            }
                            artistsByLocation[locationKey].push(artist);
                        }
                    });

                    // Create markers for each unique location
                    Object.keys(artistsByLocation).forEach(locationKey => {
                        const [lat, lng] = locationKey.split(',');
                        const position = { lat: parseFloat(lat), lng: parseFloat(lng) };
                        bounds.extend(position);

                        const marker = new google.maps.Marker({
                            position: position,
                            map: map,
                            icon: {
                                url: "data:image/svg+xml;charset=UTF-8," +
                                    encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#FFFFFF"/>
                                        <circle cx="12" cy="9" r="3" fill="#333"/>
                                    </svg>`),
                                scaledSize: new google.maps.Size(30, 30),
                                anchor: new google.maps.Point(15, 30)
                            },
                        });

                        // Create info window content based on number of artists
                        const artists = artistsByLocation[locationKey];
                        const infoWindowContent = createInfoWindowContent(artists);

                        // Add click event to marker
                        marker.addListener("click", () => {
                            if (currentInfoWindow) {
                                currentInfoWindow.close();
                            }

                            const infoWindow = new google.maps.InfoWindow({
                                content: infoWindowContent,
                                maxWidth: 307
                            });

                            infoWindow.open(map, marker);
                            currentInfoWindow = infoWindow;

                            // If multiple artists, add click listeners to each list item
                            if (artists.length > 1) {
                                setTimeout(() => {
                                    $('.artist-item').off('hover').on('click', function() {
                                        const artistIndex = $(this).data('index');
                                        const artist = artists[artistIndex];
                                        showArtistDetails(artist, marker);
                                    });
                                }, 100);
                            }
                        });

                        // Change marker color on hover
                        marker.addListener("mouseover", function() {
                            this.setIcon({
                                url: "data:image/svg+xml;charset=UTF-8," +
                                    encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#FFD700"/>
                                        <circle cx="12" cy="9" r="3" fill="#333"/>
                                    </svg>`),
                                scaledSize: new google.maps.Size(30, 30),
                                anchor: new google.maps.Point(15, 30)
                            });
                        });

                        marker.addListener("mouseout", function() {
                            this.setIcon({
                                url: "data:image/svg+xml;charset=UTF-8," +
                                    encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#FFFFFF"/>
                                        <circle cx="12" cy="9" r="3" fill="#333"/>
                                    </svg>`),
                                scaledSize: new google.maps.Size(30, 30),
                                anchor: new google.maps.Point(15, 30)
                            });
                        });

                        markers.push(marker);
                    });

                    if (!bounds.isEmpty()) {
                        map.fitBounds(bounds);
                    }
                } else {
                    if (!$('#zipCode').val().trim() && !$('#distance').val()) {
                        showUSAMap();
                    } else {
                        alert("No artists found for the selected filters.");
                    }
                }
            },
            error: function(xhr) {
                console.error("Error fetching artists:", xhr.responseText);
                alert("Error fetching artists. Please try again.");
            }
        });
    }


    // Helper: Format years_in_trade (e.g., 5.2 → "5+", 5 → "5")
    function formatYearsInTrade(years) {
        const num = parseFloat(years);
        if (isNaN(num)) return "0";
        if (num % 1 !== 0) return `${Math.floor(num)}+`;
        return `${num}`;
    }

    // Helper: Format specialties count (e.g., 5 → "3+")
    function formatSpecialtiesCount(specialties) {
        if (!specialties || specialties.length === 0) return "None";
        if (specialties.length > 2) return `2+`;
        return specialties.length;
    }

    // Helper: Get certified icon SVG
    function getCertifiedIcon() {
        return `
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                <path d="M2.98874 5.18874C2.98874 4.60527 3.22053 4.04569 3.63311 3.63311C4.04569 3.22053 4.60527 2.98874 5.18874 2.98874H6.18874C6.76964 2.98841 7.32683 2.75834 7.73874 2.34874L8.43874 1.64874C8.64319 1.44314 8.88626 1.27998 9.15398 1.16865C9.42171 1.05731 9.70879 1 9.99874 1C10.2887 1 10.5758 1.05731 10.8435 1.16865C11.1112 1.27998 11.3543 1.44314 11.5587 1.64874L12.2587 2.34874C12.6707 2.75874 13.2287 2.98874 13.8087 2.98874H14.8087C15.3922 2.98874 15.9518 3.22053 16.3644 3.63311C16.777 4.04569 17.0087 4.60527 17.0087 5.18874V6.18874C17.0087 6.76874 17.2387 7.32674 17.6487 7.73874L18.3487 8.43874C18.5543 8.64319 18.7175 8.88626 18.8288 9.15398C18.9402 9.42171 18.9975 9.70879 18.9975 9.99874C18.9975 10.2887 18.9402 10.5758 18.8288 10.8435C18.7175 11.1112 18.5543 11.3543 18.3487 11.5587L17.6487 12.2587C17.2391 12.6707 17.0091 13.2278 17.0087 13.8087V14.8087C17.0087 15.3922 16.777 15.9518 16.3644 16.3644C15.9518 16.777 15.3922 17.0087 14.8087 17.0087H13.8087C13.2278 17.0091 12.6707 17.2391 12.2587 17.6487L11.5587 18.3487C11.3543 18.5543 11.1112 18.7175 10.8435 18.8288C10.5758 18.9402 10.2887 18.9975 9.99874 18.9975C9.70879 18.9975 9.42171 18.9402 9.15398 18.8288C8.88626 18.7175 8.64319 18.5543 8.43874 18.3487L7.73874 17.6487C7.32683 17.2391 6.76964 17.0091 6.18874 17.0087H5.18874C4.60527 17.0087 4.04569 16.777 3.63311 16.3644C3.22053 15.9518 2.98874 15.3922 2.98874 14.8087V13.8087C2.98841 13.2278 2.75834 12.6707 2.34874 12.2587L1.64874 11.5587C1.44314 11.3543 1.27998 11.1112 1.16865 10.8435C1.05731 10.5758 1 10.2887 1 9.99874C1 9.70879 1.05731 9.42171 1.16865 9.15398C1.27998 8.88626 1.44314 8.64319 1.64874 8.43874L2.34874 7.73874C2.75834 7.32683 2.98841 6.76964 2.98874 6.18874V5.18874Z" fill="#D9D9D9"/>
                <path d="M6.98877 9.98877L8.98877 11.9888L12.9888 7.98877" fill="#D9D9D9"/>
                <path d="M6.98877 9.98877L8.98877 11.9888L12.9888 7.98877M2.98874 5.18874C2.98874 4.60527 3.22053 4.04569 3.63311 3.63311C4.04569 3.22053 4.60527 2.98874 5.18874 2.98874H6.18874C6.76964 2.98841 7.32683 2.75834 7.73874 2.34874L8.43874 1.64874C8.64319 1.44314 8.88626 1.27998 9.15398 1.16865C9.42171 1.05731 9.70879 1 9.99874 1C10.2887 1 10.5758 1.05731 10.8435 1.16865C11.1112 1.27998 11.3543 1.44314 11.5587 1.64874L12.2587 2.34874C12.6707 2.75874 13.2287 2.98874 13.8087 2.98874H14.8087C15.3922 2.98874 15.9518 3.22053 16.3644 3.63311C16.777 4.04569 17.0087 4.60527 17.0087 5.18874V6.18874C17.0087 6.76874 17.2387 7.32674 17.6487 7.73874L18.3487 8.43874C18.5543 8.64319 18.7175 8.88626 18.8288 9.15398C18.9402 9.42171 18.9975 9.70879 18.9975 9.99874C18.9975 10.2887 18.9402 10.5758 18.8288 10.8435C18.7175 11.1112 18.5543 11.3543 18.3487 11.5587L17.6487 12.2587C17.2391 12.6707 17.0091 13.2278 17.0087 13.8087V14.8087C17.0087 15.3922 16.777 15.9518 16.3644 16.3644C15.9518 16.777 15.3922 17.0087 14.8087 17.0087H13.8087C13.2278 17.0091 12.6707 17.2391 12.2587 17.6487L11.5587 18.3487C11.3543 18.5543 11.1112 18.7175 10.8435 18.8288C10.5758 18.9402 10.2887 18.9975 9.99874 18.9975C9.70879 18.9975 9.42171 18.9402 9.15398 18.8288C8.88626 18.7175 8.64319 18.5543 8.43874 18.3487L7.73874 17.6487C7.32683 17.2391 6.76964 17.0091 6.18874 17.0087H5.18874C4.60527 17.0087 4.04569 16.777 3.63311 16.3644C3.22053 15.9518 2.98874 15.3922 2.98874 14.8087V13.8087C2.98841 13.2278 2.75834 12.6707 2.34874 12.2587L1.64874 11.5587C1.44314 11.3543 1.27998 11.1112 1.16865 10.8435C1.05731 10.5758 1 10.2887 1 9.99874C1 9.70879 1.05731 9.42171 1.16865 9.15398C1.27998 8.88626 1.44314 8.64319 1.64874 8.43874L2.34874 7.73874C2.75834 7.32683 2.98841 6.76964 2.98874 6.18874V5.18874Z" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        `;
    }


    // Create info window content
    function createInfoWindowContent(artists) {
        if (artists.length === 1) {
            const artist = artists[0];
            const yearsInTrade = formatYearsInTrade(artist.years_in_trade);
            const specialtiesCount = formatSpecialtiesCount(artist.specialties);
            const tags = artist.specialties ? artist.specialties.slice(0, 2).map(tag => `<span>${tag}</span>`).join('') : '<span>None</span>';
            const certifiedIcon = artist.certified_professionals === 'yes' ? getCertifiedIcon() : '';
            const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";
            const artistUrlTemplate = "{{ route('public.artists.show', ':username') }}";
            const artistUrl = artistUrlTemplate.replace(':username', artist.username);
            return `
                <div class="artist-info-window">
                    <div class="profile-wrp d-flex align-items-center gap-2">
                        ${artist.profile_image ?
                            `<img src="${profileImageBaseUrl}/${artist.profile_image}" alt="Tattoo artist ${artist.name}" loading="lazy" onerror="this.src='{{ asset('nouserimg.png') }}'">` :
                            `<img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist ${artist.name}" loading="lazy">`
                        }
                        <div class="artist-content">
                            <h4 class="artistname d-flex align-items-center gap-1">
                                ${artist.name}
                                ${certifiedIcon}
                            </h4>
                            <p>${artist.shop_name}</p>
                        </div>
                    </div>
                    <p class="location-text"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="18" viewBox="0 0 16 18" fill="none">
                        <path d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>${artist.address}
                    </p>
                    <div class="artist-tag">
                        ${tags}
                        ${artist.specialties && artist.specialties.length > 2 ? `<span>+${artist.specialties.length - 2}</span>` : ''}
                    </div>
                    <div class="starting-hours d-flex align-items-center justify-content-between mt-2">
                        <div class="hours">
                            <span>Starting at</span> $${artist.hourly_rate}/hr
                        </div>
                        <p>${yearsInTrade} years</p>
                    </div>
                     <a href="${artistUrl}"
                    class="btn btn-sm btn-light quote" target='_blank'>View Artist</a>
                   
                </div>
            `;
        } else {
            let listItems = artists.map((artist, index) => {
                const tags = artist.specialties ? artist.specialties.slice(0, 2).map(tag => `<span>${tag}</span>`).join('') : '<span>None</span>';
                const certifiedIcon = artist.certified_professionals === 'yes' ? getCertifiedIcon() : '';
                const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";

                return `
                    <li class="artist-item" data-index="${index}">
                        ${artist.profile_image ?
                            `<img src="${profileImageBaseUrl}/${artist.profile_image}" alt="Tattoo artist ${artist.name}" loading="lazy" onerror="this.src='{{ asset('nouserimg.png') }}'">` :
                            `<img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist ${artist.name}" loading="lazy">`
                        }
                        <div class="artist-content">
                            <h5 class="artistname d-flex align-items-center gap-1">
                                ${artist.name}
                                ${certifiedIcon}
                            </h5>
                            <p class="d-none"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="18" viewBox="0 0 16 18" fill="none">
                                <path d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>${artist.address}
                            </p>
                            <div class="artist-tag d-none">
                                ${tags}
                                ${artist.specialties && artist.specialties.length > 2 ? `<span>+${artist.specialties.length - 2}</span>` : ''}
                            </div>
                        </div>
                        <div class="arrow-right ms-auto">
                            <svg xmlns="http://www.w3.org/2000/svg" width="8" height="14" viewBox="0 0 8 14" fill="none">
                                <path d="M1 1L7 7L1 13" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </li>
                `;
            }).join('');

            return `
                <div class="artist-info-window">
                    <h4 class="heading">Artists at this location (${artists.length})</h4>
                    <ul class="artist-list">${listItems}</ul>
                    <p style="font-size: 0.9em; color: #ccc;">Click an artist to see details</p>
                </div>
            `;
        }
    }



    // Show individual artist details on click
    function showArtistDetails(artist, marker) {
        if (currentInfoWindow) {
            currentInfoWindow.close();
        }

        const yearsInTrade = formatYearsInTrade(artist.years_in_trade);
        const tags = artist.specialties ? artist.specialties.slice(0, 2).map(tag => `<span>${tag}</span>`).join('') : '<span>None</span>';
        const certifiedIcon = artist.certified_professionals === 'yes' ? getCertifiedIcon() : '';
        const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";
        const artistUrlTemplate = "{{ route('public.artists.show', ':username') }}";
        const artistUrl = artistUrlTemplate.replace(':username', artist.username);
        const content = `
            <div class="artist-info-window">
                <div class="profile-wrp d-flex align-items-center gap-2">
                    ${artist.profile_image ?
                        `<img src="${profileImageBaseUrl}/${artist.profile_image}" alt="Tattoo artist ${artist.name}" loading="lazy" onerror="this.src='{{ asset('nouserimg.png') }}'">` :
                        `<img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist ${artist.name}" loading="lazy">`
                    }
                    <div class="artist-content">
                        <h4 class="artistname d-flex align-items-center gap-1">
                            ${artist.name}
                            ${certifiedIcon}
                        </h4>
                        <p>${artist.shop_name}</p>
                    </div>
                </div>
                <p class="location-text">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="18" viewBox="0 0 16 18" fill="none">
                        <path d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg> 
                        ${artist.address}
                    </p>
                <div class="artist-tag">
                    ${tags}
                    ${artist.specialties && artist.specialties.length > 2 ? `<span>+${artist.specialties.length - 2}</span>` : ''}
                </div>
                <div class="starting-hours d-flex align-items-center justify-content-between mt-2">
                    <div class="hours">
                        <span>Starting at</span> $${artist.hourly_rate}/hr
                    </div>
                    <p>${yearsInTrade} years</p>
                </div>
                <a href="${artistUrl}"
                class="btn btn-sm btn-light quote" target='_blank'>View Artist</a>
              
            </div>
        `;

        const infoWindow = new google.maps.InfoWindow({
            content: content,
            maxWidth: 307
        });

        infoWindow.open(map, marker);
        currentInfoWindow = infoWindow;
    }

     // Create info window content
    function createInfoWindowContent_OLD(artists) {
        if (artists.length === 1) {
            const artist = artists[0];
            const yearsInTrade = formatYearsInTrade(artist.years_in_trade);
            const specialtiesCount = formatSpecialtiesCount(artist.specialties);
            const tags = artist.specialties ? artist.specialties.slice(0, 2).map(tag => `<span>${tag}</span>`).join('') : '<span>None</span>';
            const certifiedIcon = artist.certified_professionals === 'yes' ? getCertifiedIcon() : '';
            const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";

            return `
                <div class="artist-info-window">
                    <div class="profile-wrp d-flex align-items-center gap-2">
                        ${artist.profile_image ?
                            `<img src="${profileImageBaseUrl}/${artist.profile_image}" alt="Tattoo artist ${artist.name}" loading="lazy" onerror="this.src='{{ asset('nouserimg.png') }}'">` :
                            `<img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist ${artist.name}" loading="lazy">`
                        }
                        <div class="artist-content">
                            <h4 class="artistname d-flex align-items-center gap-1">
                                ${artist.name}
                                ${certifiedIcon}
                            </h4>
                            <p>${artist.shop_name}</p>
                        </div>
                    </div>
                    <p class="location-text"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="18" viewBox="0 0 16 18" fill="none">
                        <path d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>${artist.address}
                    </p>
                    <div class="artist-tag">
                        ${tags}
                        ${artist.specialties && artist.specialties.length > 2 ? `<span>+${artist.specialties.length - 2}</span>` : ''}
                    </div>
                    <div class="starting-hours d-flex align-items-center justify-content-between mt-2">
                        <div class="hours">
                            <span>Starting at</span> $${artist.hourly_rate}/hr
                        </div>
                        <p>${yearsInTrade} years</p>
                    </div>
                    ${isCustomerLoggedIn
                        ? `<a href="${quoteUrl}?artist=${encodeURIComponent(artist.username)}"
                            class="btn btn-sm btn-light quote">Get a Quote</a>`
                        : `<a href="${loginUrl}?redirect=${encodeURIComponent(
                                quoteUrl + '?artist=' + artist.username
                            )}"
                            class="btn btn-sm btn-light quote">Get a Quote</a>`
                    }
                   
                </div>
            `;
        } else {
            let listItems = artists.map((artist, index) => {
                const tags = artist.specialties ? artist.specialties.slice(0, 2).map(tag => `<span>${tag}</span>`).join('') : '<span>None</span>';
                const certifiedIcon = artist.certified_professionals === 'yes' ? getCertifiedIcon() : '';
                const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";

                return `
                    <li class="artist-item" data-index="${index}">
                        ${artist.profile_image ?
                            `<img src="${profileImageBaseUrl}/${artist.profile_image}" alt="Tattoo artist ${artist.name}" loading="lazy" onerror="this.src='{{ asset('nouserimg.png') }}'">` :
                            `<img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist ${artist.name}" loading="lazy">`
                        }
                        <div class="artist-content">
                            <h5 class="artistname d-flex align-items-center gap-1">
                                ${artist.name}
                                ${certifiedIcon}
                            </h5>
                            <p class="d-none"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="18" viewBox="0 0 16 18" fill="none">
                                <path d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>${artist.address}
                            </p>
                            <div class="artist-tag d-none">
                                ${tags}
                                ${artist.specialties && artist.specialties.length > 2 ? `<span>+${artist.specialties.length - 2}</span>` : ''}
                            </div>
                        </div>
                        <div class="arrow-right ms-auto">
                            <svg xmlns="http://www.w3.org/2000/svg" width="8" height="14" viewBox="0 0 8 14" fill="none">
                                <path d="M1 1L7 7L1 13" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </li>
                `;
            }).join('');

            return `
                <div class="artist-info-window">
                    <h4 class="heading">Artists at this location (${artists.length})</h4>
                    <ul class="artist-list">${listItems}</ul>
                    <p style="font-size: 0.9em; color: #ccc;">Click an artist to see details</p>
                </div>
            `;
        }
    }



    // Show individual artist details on click
    function showArtistDetails_OLD(artist, marker) {
        if (currentInfoWindow) {
            currentInfoWindow.close();
        }

        const yearsInTrade = formatYearsInTrade(artist.years_in_trade);
        const tags = artist.specialties ? artist.specialties.slice(0, 2).map(tag => `<span>${tag}</span>`).join('') : '<span>None</span>';
        const certifiedIcon = artist.certified_professionals === 'yes' ? getCertifiedIcon() : '';
        const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";
        const content = `
            <div class="artist-info-window">
                <div class="profile-wrp d-flex align-items-center gap-2">
                    ${artist.profile_image ?
                        `<img src="${profileImageBaseUrl}/${artist.profile_image}" alt="Tattoo artist ${artist.name}" loading="lazy" onerror="this.src='{{ asset('nouserimg.png') }}'">` :
                        `<img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist ${artist.name}" loading="lazy">`
                    }
                    <div class="artist-content">
                        <h4 class="artistname d-flex align-items-center gap-1">
                            ${artist.name}
                            ${certifiedIcon}
                        </h4>
                        <p>${artist.shop_name}</p>
                    </div>
                </div>
                <p class="location-text">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="18" viewBox="0 0 16 18" fill="none">
                        <path d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg> 
                        ${artist.address}
                    </p>
                <div class="artist-tag">
                    ${tags}
                    ${artist.specialties && artist.specialties.length > 2 ? `<span>+${artist.specialties.length - 2}</span>` : ''}
                </div>
                <div class="starting-hours d-flex align-items-center justify-content-between mt-2">
                    <div class="hours">
                        <span>Starting at</span> $${artist.hourly_rate}/hr
                    </div>
                    <p>${yearsInTrade} years</p>
                </div>
                ${isCustomerLoggedIn
                    ? `<a href="${quoteUrl}?artist=${encodeURIComponent(artist.username)}"
                        class="btn btn-sm btn-light quote">Get a Quote</a>`
                    : `<a href="${loginUrl}?redirect=${encodeURIComponent(
                            quoteUrl + '?artist=' + artist.username
                        )}"
                        class="btn btn-sm btn-light quote">Get a Quote</a>`
                }
            </div>
        `;

        const infoWindow = new google.maps.InfoWindow({
            content: content,
            maxWidth: 307
        });

        infoWindow.open(map, marker);
        currentInfoWindow = infoWindow;
    }

    function clearMarkers() {
        markers.forEach(marker => marker.setMap(null));
        markers = [];
    }

    $(document).ready(function() {
        // Hide location error when user types in ZIP code
        $('#zipCode').on('input', function() {
            $('#locationError').hide();
        });

        $('#distance, #offcanvasExample1 #distance').on('change', fetchAndDisplayArtists);
         //  Bind search button click to both desktop and mobile
        $('.searchButton, #offcanvasExample1 .searchButton').on('click', fetchAndDisplayArtists);

    });
</script>
@endsection