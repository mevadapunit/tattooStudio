@extends('artists.front-layouts.app')
@section('title', 'TattooMe | Artist Travelling')
@section('custom-css')
<style>
    #load-more {
        padding: 10px 20px;
        background: #000;
        color: #fff;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        transition: background 0.3s;
    }
    #load-more:hover { background: #333; }

    /* Toggle buttons styling */.artwork-info{
margin-bottom: 16px;
}
    .artwork-details strong{
        margin-right: 3px;
        font-weight: 700;

    color: #fff;
    }

    .artwork-details {
        margin-bottom: 5px;
        font-size: 14px;
        color: #fff9;
    }


    /*.image-filters { display: none; }*/
</style>
@endsection


@section('content')
<section class="hero-banner text-center">
    <div class="container">
        <h1 class="banner-title">Conventions / Guest Spots</h1>
    </div>
</section>

<section class="section-radius artists-list" style="background-color: #000;border-radius: 0;">
    <div class="container">
        <!-- Active Filters Display -->
        @if(!empty($activeFilters))
        <div class="active-filters mb-4">
            @foreach($activeFilters as $key => $value)
            <span class="filter-tag">
                @php
                    $label = match($key) {
                        'year' => 'Year',
                        'month' => 'Month',
                        'state' => 'State',
                        default => ucfirst(str_replace('_', ' ', $key)),
                    };
                    $displayValue = $value;
                    if ($key === 'month' && is_numeric($value)) {
                        $displayValue = date('F', mktime(0, 0, 0, (int)$value, 1));
                    }
                @endphp
                {{ $label }}: {{ $displayValue }}
                <span class="remove-filter" data-filter="{{ $key }}">×</span>
            </span>
            @endforeach
        </div>
        @endif

        <!-- Filters -->
        <div class="travelling-filters">
            <div class="row g-2 g-md-3">
                <div class="col-12 col-lg-4">
                    <div class="filter-item form-group">
                        <label>Select Month</label>
                        <select name="month" id="monthFilter" class="form-select">
                            <option value="">All Months</option>
                            @foreach($months as $name => $num)
                                <option value="{{ $num }}" {{ request('month') == $num ? 'selected' : '' }}>
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="filter-item form-group">
                        <label>Select Year</label>
                        <select name="year" id="yearFilter" class="form-select">
                            <option value="">All Years</option>
                            @foreach($years as $year)
                                <option value="{{ $year }}" {{ request('year') == $year ? 'selected' : '' }}>
                                    {{ $year }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="filter-item form-group">
                        <label>Select State</label>
                        <select name="state" id="stateFilter" class="form-select">
                            <option value="">All States</option>
                            @foreach($states as $state)
                                <option value="{{ $state }}" {{ request('state') == $state ? 'selected' : '' }}>
                                    {{ $state }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Travel Cards Grid -->
        <div class="row g-3 g-md-4" id="travelsContainer">
            @forelse($travels as $travel)
            <div class="col-xl-4 col-md-6">
                <div class="convention-card">
                    <div class="convention-card-bg" style="background-image: url('{{ asset('assets/images/defult-banner-img.png?123') }}');"></div>
                    <div class="convention-card-inner">
                        <div class="convention-card-header">
                            <span class="convention-attending-text">I'll Be Attending</span>
                        </div>
                        <div class="convention-card-name">
                            <h3 class="convention-event-title">{{ $travel->destination_name }}</h3>
                            <span class="convention-event-subtitle">
                                @if(str_contains(strtolower($travel->destination_name), 'convention'))
                                    Tattoo Convention
                                @elseif(str_contains(strtolower($travel->destination_name), 'expo'))
                                    Tattoo Expo
                                @else
                                    Guest Spot
                                @endif
                            </span>
                        </div>
                        <div class="convention-info-grid">
                            <div class="convention-info-item">
                                <div class="convention-info-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                </div>
                                <a href="https://www.google.com/maps?q={{ urlencode($travel->address . ', ' . $travel->city . ', ' . $travel->state) }}" target="_blank" class="convention-map-link">
                                    <div>
                                        <span class="convention-info-label">Location</span>
                                        <span class="convention-info-main">{{ $travel->city }}, {{ $travel->state }}</span>
                                        <span class="convention-info-sub">
                                            {{ $travel->address }}<br>
                                            {{ $travel->zip_code }}, {{ $travel->country }}
                                        </span>
                                    </div>
                                </a>
                            </div>
                            <div class="convention-info-item">
                                <div class="convention-info-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="16" y1="2" x2="16" y2="6"></line>
                                        <line x1="8" y1="2" x2="8" y2="6"></line>
                                        <line x1="3" y1="10" x2="21" y2="10"></line>
                                    </svg>
                                </div>
                                <div>
                                    <span class="convention-info-label">Dates</span>
                                    <div class="convention-date-range">
                                        <span class="convention-info-main">From: <span class="convention-info-sub">{{ $travel->start_date->format('M d, Y') }}</span></span>
                                        <span class="convention-info-main">To: <span class="convention-info-sub">{{ $travel->end_date->format('M d, Y') }}</span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="convention-cta-bar">
                            Walk-Ins Welcome &nbsp;•&nbsp; Book Your Spot!
                        </div>
                        <div class="convention-card-footer">
                            <strong>Let's Create Something Timeless.</strong>
                        </div>
                        @if(Auth::guard('customers')->check())
                            <a href="{{ route('tatto-quotes.create') }}?artist={{ $travel->artist->username }}&travel={{ $travel->id }}" class="convention-book-btn">
                                Book Now ({{ $travel->artist->name }})
                            </a>
                        @else
                            <a href="{{ route('customerLogin') }}?redirect={{ urlencode(route('tatto-quotes.create') . '?artist=' . urlencode($travel->artist->username) . '&travel=' . $travel->id) }}" class="convention-book-btn">
                                Book Now ({{ $travel->artist->name }})
                            </a>
                        @endif

                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="text-center py-5" style="color: #fff;">
                    <h4>No traveling artists found</h4>
                    <p>Try adjusting your filters</p>
                </div>
            </div>
            @endforelse
        </div>

        <!-- Load More Button -->
        @if($travels->hasMorePages())
        <div class="text-center mt-5">
            <button id="loadMoreTravels" class="primary-btn btn" data-page="2">Load More</button>
        </div>
        @endif
    </div>
</section>
@endsection

@section('custom-js')
<script>
$(document).ready(function() {
    // Initialize Select2
     $('#monthFilter, #yearFilter, #stateFilter').select2({
         width: '100%'
     });

    // Filter change handlers
    $('#monthFilter, #yearFilter, #stateFilter').change(function() {
        loadTravels(1);
    });

    // Remove filter tag
    $(document).on('click', '.remove-filter', function() {
        const filterKey = $(this).data('filter');
        if (filterKey === 'month') {
            $('#monthFilter').val('').trigger('change');
        } else if (filterKey === 'year') {
            $('#yearFilter').val('').trigger('change');
        } else if (filterKey === 'state') {
            $('#stateFilter').val('').trigger('change');
        }
        loadTravels(1);
    });

    // Load More button
    $('#loadMoreTravels').click(function() {
        const page = parseInt($(this).data('page'));
        $(this).data('page', page + 1);
        loadTravels(page);
    });

    // Load travels via AJAX
    function loadTravels(page) {
        const month = $('#monthFilter').val();
        const year = $('#yearFilter').val();
        const state = $('#stateFilter').val();

        $.ajax({
            url: "{{ route('public.artist.travelling.load-more') }}",
            type: 'GET',
            data: {
                page: page,
                month: month,
                year: year,
                state: state
            },
            beforeSend: function() {
                $('#loadMoreTravels').prop('disabled', true).text('Loading...');
            },
            success: function(response) {
                if (page === 1) {
                    $('#travelsContainer').empty();
                }

                if (response.travels.length > 0) {
                    // Pre-generate URLs from PHP
                    const isAuthenticated = {{ Auth::guard('customers')->check() ? 'true' : 'false' }};
                    const baseQuoteUrl = '{{ route("tatto-quotes.create") }}';
                    const loginUrl = '{{ route("customerLogin") }}';

                    response.travels.forEach(function(travel) {
                        // Determine subtitle
                        let subtitle = 'Guest Spot';
                        const destName = travel.destination_name.toLowerCase();
                        if (destName.includes('convention')) subtitle = 'Tattoo Convention';
                        else if (destName.includes('expo')) subtitle = 'Tattoo Expo';

                        // Generate correct book URL
                        let bookUrl;
                        if (isAuthenticated) {
                            bookUrl = baseQuoteUrl + '?artist=' + encodeURIComponent(travel.artist.username) + '&travel=' + travel.id;
                        } else {
                            const redirectUrl = baseQuoteUrl + '?artist=' + encodeURIComponent(travel.artist.username) + '&travel=' + travel.id;
                            bookUrl = loginUrl + '?redirect=' + encodeURIComponent(redirectUrl);
                        }

                        const cardHtml = `
                            <div class="col-xl-4 col-md-6">
                                <div class="convention-card">
                                    <div class="convention-card-bg" style="background-image: url('{{ asset('assets/images/defult-banner-img.png') }}');"></div>
                                    <div class="convention-card-inner">
                                        <div class="convention-card-header">
                                            <span class="convention-attending-text">I'll Be Attending</span>
                                        </div>
                                        <div class="convention-card-name">
                                            <h3 class="convention-event-title">${travel.destination_name}</h3>
                                            <span class="convention-event-subtitle">${subtitle}</span>
                                        </div>
                                        <div class="convention-info-grid">
                                            <div class="convention-info-item">
                                                <div class="convention-info-icon">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                                        <circle cx="12" cy="10" r="3"></circle>
                                                    </svg>
                                                </div>
                                                <a href="https://www.google.com/maps?q=${encodeURIComponent(travel.address + ', ' + travel.city + ', ' + travel.state)}" target="_blank" class="convention-map-link">
                                                    <div>
                                                        <span class="convention-info-label">Location</span>
                                                        <span class="convention-info-main">${travel.city}, ${travel.state}</span>
                                                        <span class="convention-info-sub">
                                                            ${travel.address}<br>
                                                            ${travel.zip_code}, ${travel.country}
                                                        </span>
                                                    </div>
                                                </a>
                                            </div>
                                            <div class="convention-info-item">
                                                <div class="convention-info-icon">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                                        <line x1="16" y1="2" x2="16" y2="6"></line>
                                                        <line x1="8" y1="2" x2="8" y2="6"></line>
                                                        <line x1="3" y1="10" x2="21" y2="10"></line>
                                                    </svg>
                                                </div>
                                                <div>
                                                    <span class="convention-info-label">Dates</span>
                                                    <div class="convention-date-range">
                                                        <span class="convention-info-main">From: <span class="convention-info-sub">${new Date(travel.start_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'})}</span></span>
                                                        <span class="convention-info-main">To: <span class="convention-info-sub">${new Date(travel.end_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'})}</span></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="convention-cta-bar">
                                            Walk-Ins Welcome &nbsp;•&nbsp; Book Your Spot!
                                        </div>
                                        <div class="convention-card-footer">
                                            <strong>Let's Create Something Timeless.</strong>
                                        </div>
                                        <a href="${bookUrl}" class="convention-book-btn">
                                            Book Now (${travel.artist.name})
                                        </a>
                                    </div>
                                </div>
                            </div>
                        `;
                        $('#travelsContainer').append(cardHtml);
                    });
                } else if (page === 1) {
                    $('#travelsContainer').html(`
                        <div class="col-12">
                            <div class="text-center py-5" style="color: #fff;">
                                <h4>No traveling artists found</h4>
                                <p>Try adjusting your filters</p>
                            </div>
                        </div>
                    `);
                }

                updateActiveFilters();

                if (!response.hasMore) {
                    $('#loadMoreTravels').hide();
                } else {
                    $('#loadMoreTravels').prop('disabled', false).text('Load More');
                }
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                $('#loadMoreTravels').prop('disabled', false).text('Load More');
            }
        });
    }

    // Update active filters display
    function updateActiveFilters() {
        const month = $('#monthFilter').val();
        const year = $('#yearFilter').val();
        const state = $('#stateFilter').val();

        let html = '';
        if (month) {
            const monthName = $('#monthFilter option:selected').text();
            html += `<span class="filter-tag">${monthName} <span class="remove-filter" data-filter="month" style="cursor: pointer;">×</span></span>`;
        }
        if (year) {
            html += `<span class="filter-tag">${year} <span class="remove-filter" data-filter="year" style="cursor: pointer;">×</span></span>`;
        }
        if (state) {
            html += `<span class="filter-tag">${state} <span class="remove-filter" data-filter="state" style="cursor: pointer;">×</span></span>`;
        }

        $('.active-filters').html(html);
    }
});
</script>
@endsection