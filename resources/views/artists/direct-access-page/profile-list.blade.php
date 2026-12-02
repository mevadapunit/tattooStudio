@extends('artists.front-layouts.app')
@section('title', 'TattooMe | Artist Listing')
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

    /* Mobile: bottom nav bar with center search button + bottom drawer */
    @media (max-width: 991.98px) {
        .mobile-filter-bar {
            position: fixed;
            left: 16px;
            right: 16px;
            bottom: calc(14px + env(safe-area-inset-bottom));
            z-index: 1050;
        }
        .mobile-filter-open-btn {
            width: 100%;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1px solid #ffffff40;
            border-radius: 50px;
            background: #2b2b2b;
            color: #fff;
            font-size: 17px;
            font-weight: 600;
            letter-spacing: .3px;
            box-shadow: 0 6px 20px rgba(0,0,0,.7);
            transition: transform .12s ease, background .2s ease;
        }
        .mobile-filter-open-btn:active { transform: scale(.97); background: #3a3a3a; }
        /* Animated running border (SVG stroke = same speed along whole edge) */
        .mobile-filter-open-btn {
            position: relative;
            border-color: transparent;
        }
        .mobile-filter-open-btn .btn-border {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            overflow: visible;
            pointer-events: none;
        }
        .mobile-filter-open-btn .btn-border rect {
            x: 0.5px;
            y: 0.5px;
            width: calc(100% - 1px);
            height: calc(100% - 1px);
            rx: 25.5px;
            fill: none;
            stroke-width: 1;
        }
        .mobile-filter-open-btn .btn-border .base { stroke: #ffffff40; }
        /* Many stacked strokes (long+faint -> short+bright), same centre and lightly
           blurred, so the glow fades smoothly to nothing at both ends */
        .mobile-filter-open-btn .btn-border .glow-group {
            filter: blur(0.6px) drop-shadow(0 0 2px rgba(255,255,255,.5));
        }
        .mobile-filter-open-btn .btn-border .glow {
            stroke: #ffffff;
            stroke-opacity: 0.13;
            stroke-linecap: round;
        }
        .mobile-filter-open-btn .btn-border .g1 { stroke-dasharray: 35 65; animation: filterBtnGlow1 8s linear infinite; }
        @keyframes filterBtnGlow1 { from { stroke-dashoffset: 100; } to { stroke-dashoffset: -0; } }
        .mobile-filter-open-btn .btn-border .g2 { stroke-dasharray: 32.57 67.43; animation: filterBtnGlow2 8s linear infinite; }
        @keyframes filterBtnGlow2 { from { stroke-dashoffset: 98.79; } to { stroke-dashoffset: -1.21; } }
        .mobile-filter-open-btn .btn-border .g3 { stroke-dasharray: 30.14 69.86; animation: filterBtnGlow3 8s linear infinite; }
        @keyframes filterBtnGlow3 { from { stroke-dashoffset: 97.57; } to { stroke-dashoffset: -2.43; } }
        .mobile-filter-open-btn .btn-border .g4 { stroke-dasharray: 27.71 72.29; animation: filterBtnGlow4 8s linear infinite; }
        @keyframes filterBtnGlow4 { from { stroke-dashoffset: 96.36; } to { stroke-dashoffset: -3.64; } }
        .mobile-filter-open-btn .btn-border .g5 { stroke-dasharray: 25.29 74.71; animation: filterBtnGlow5 8s linear infinite; }
        @keyframes filterBtnGlow5 { from { stroke-dashoffset: 95.14; } to { stroke-dashoffset: -4.86; } }
        .mobile-filter-open-btn .btn-border .g6 { stroke-dasharray: 22.86 77.14; animation: filterBtnGlow6 8s linear infinite; }
        @keyframes filterBtnGlow6 { from { stroke-dashoffset: 93.93; } to { stroke-dashoffset: -6.07; } }
        .mobile-filter-open-btn .btn-border .g7 { stroke-dasharray: 20.43 79.57; animation: filterBtnGlow7 8s linear infinite; }
        @keyframes filterBtnGlow7 { from { stroke-dashoffset: 92.71; } to { stroke-dashoffset: -7.29; } }
        .mobile-filter-open-btn .btn-border .g8 { stroke-dasharray: 18 82; animation: filterBtnGlow8 8s linear infinite; }
        @keyframes filterBtnGlow8 { from { stroke-dashoffset: 91.5; } to { stroke-dashoffset: -8.5; } }
        .mobile-filter-open-btn .btn-border .g9 { stroke-dasharray: 15.57 84.43; animation: filterBtnGlow9 8s linear infinite; }
        @keyframes filterBtnGlow9 { from { stroke-dashoffset: 90.29; } to { stroke-dashoffset: -9.71; } }
        .mobile-filter-open-btn .btn-border .g10 { stroke-dasharray: 13.14 86.86; animation: filterBtnGlow10 8s linear infinite; }
        @keyframes filterBtnGlow10 { from { stroke-dashoffset: 89.07; } to { stroke-dashoffset: -10.93; } }
        .mobile-filter-open-btn .btn-border .g11 { stroke-dasharray: 10.71 89.29; animation: filterBtnGlow11 8s linear infinite; }
        @keyframes filterBtnGlow11 { from { stroke-dashoffset: 87.86; } to { stroke-dashoffset: -12.14; } }
        .mobile-filter-open-btn .btn-border .g12 { stroke-dasharray: 8.29 91.71; animation: filterBtnGlow12 8s linear infinite; }
        @keyframes filterBtnGlow12 { from { stroke-dashoffset: 86.64; } to { stroke-dashoffset: -13.36; } }
        .mobile-filter-open-btn .btn-border .g13 { stroke-dasharray: 5.86 94.14; animation: filterBtnGlow13 8s linear infinite; }
        @keyframes filterBtnGlow13 { from { stroke-dashoffset: 85.43; } to { stroke-dashoffset: -14.57; } }
        .mobile-filter-open-btn .btn-border .g14 { stroke-dasharray: 3.43 96.57; animation: filterBtnGlow14 8s linear infinite; }
        @keyframes filterBtnGlow14 { from { stroke-dashoffset: 84.21; } to { stroke-dashoffset: -15.79; } }
        .mobile-filter-open-btn i { font-size: 16px; }
        .mobile-filter-bar { transition: opacity .2s ease, transform .2s ease; }
        .mobile-filter-bar.is-hidden { opacity: 0; transform: translateY(20px); pointer-events: none; }
        .artists-list { padding-bottom: 85px; }
        .mobile-filter.offcanvas.offcanvas-bottom {
            bottom: calc(6px + env(safe-area-inset-bottom));
            left: 8px;
            right: 8px;
            height: calc(85vh - 10px);
            max-height: calc(85vh - 10px);
            background-color: #1c1c1c;
            border: 1px solid #ffffff66;
            border-radius: 24px;
            box-shadow: 0 -10px 40px rgba(255,255,255,.12);
            overflow: hidden;
        }
        .mobile-filter.offcanvas.offcanvas-bottom::before {
            content: "";
            display: block;
            width: 48px;
            height: 5px;
            margin: 10px auto 0;
            border-radius: 5px;
            background: #ffffff80;
        }
        .mobile-filter.offcanvas.offcanvas-bottom .filter-head {
            border-bottom: 1px solid #ffffff26;
        }
        /* Body = scroll area (filters) + fixed footer (Close/Apply), so the
           scrollbar runs only between the header and the buttons */
        .mobile-filter.offcanvas.offcanvas-bottom .offcanvas-body {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding: 0;
        }
        .mobile-filter.offcanvas.offcanvas-bottom .vertical-filter {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            margin-bottom: 0;
            padding: 0 1rem 15px;
            scrollbar-width: thin;
            scrollbar-color: #ffffff59 transparent;
        }
        .mobile-filter.offcanvas.offcanvas-bottom .vertical-filter::-webkit-scrollbar {
            width: 6px;
        }
        .mobile-filter.offcanvas.offcanvas-bottom .vertical-filter::-webkit-scrollbar-track {
            background: transparent;
        }
        .mobile-filter.offcanvas.offcanvas-bottom .vertical-filter::-webkit-scrollbar-thumb {
            background: #ffffff59;
            border-radius: 6px;
        }
        /* Close / Apply sit just above the bottom bar */
        .mobile-filter.offcanvas.offcanvas-bottom .sticky-filter-btn {
            position: static;
            flex-shrink: 0;
            width: 100%;
            padding: 1rem 1rem calc(1rem + env(safe-area-inset-bottom));
            background: #1c1c1c;
            border-top: 1px solid #ffffff26;
        }
    }
</style>
@endsection

@section('content')
<!-- Hero banner -->
<section class="hero-banner text-center" style="background-image: url('assets/images/banner-img.png')">
    <div class="container">
        <div class="row">
            <div class="col-md-10 mx-auto">
                <h1 class="banner-title">Find your perfect <span>Tattoo</span> Artist</h1>
                <p>Connect with America’s finest tattoo artists. Browse portfolios, compare styles, and book your next piece of art.</p>
            </div>
        </div>
    </div>
</section>

<!-- Profile listing -->
<section class="section-radius artists-list">
    <div class="container">
        <div class="filter-with-listing">
            <!-- Filter -->
            <div id="artistSearchFilters">
                @csrf
                <!-- Filter Toggle (Artist vs. Image) -->
                <!-- <div class="filter-toggle">
                    <button class="toggle-filter {{ ($filterType ?? 'artist') === 'artist' ? 'active' : '' }}" data-type="artist">Tattoo Artists</button>
                    <button class="toggle-filter {{ ($filterType ?? 'artist') === 'image' ? 'active' : '' }}" data-type="image">Tattoo Images</button>
                </div> -->

                <!-- Desktop Filter -->
                <div class="vertical-filter d-none d-lg-block">
                    <div class="filter-head">
                        <div class="d-flex align-items-center gap-3 justify-content-between flex-wrap">
                            <h2>Search Filter</h2>
                            <button type="button" id="resetFilters" class="reset-btn">Reset</button>
                        </div>
                        <ul class="select-list d-flex gap-2 flex-wrap mt-3" id="activeFiltersContainer">
                            @foreach($activeFilters as $key => $value)
                                <li>
                                    <a class="filter-select remove-filter" data-filter="{{ $key }}">
                                        @php
                                            $label = match($key) {
                                                'artist_name' => 'Artist Name',
                                                'zip_code' => 'Zip Code',
                                                'distance' => 'Distance',
                                                'style' => 'Tattoo Style',
                                                'subject' => 'Tattoo Subject',
                                                'placement' => 'Tattoo Placement',
                                                default => ucfirst(str_replace('_', ' ', $key)),
                                            };
                                        @endphp
                                        {{ $label }}: {{ $value }}
                                        <span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 11 11" fill="none">
                                                <path d="M10.25 0.75L0.75 10.25M0.75 0.75L10.25 10.25" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="filter-body">
                        <!-- select options -->
                        <div class="radio-select-options mb-4">
                            <div class="mb-3">
                                <h3 class="title">Search Type </h3>
                                <p>Choose how you want to search</p>
                            </div>
                            <div class="d-flex align-items-center w-100 gap-2 mb-3">
                            <!-- Option 1 -->
                            <label class="radio-box toggle-filter {{ ($filterType ?? 'artist') === 'artist' ? 'active' : '' }}"  data-type="artist"
                                style="background-image: url('{{ asset('assets/images/tattoo-artist2.png?123') }}')">
                                <input type="radio" name="artist_type" value="artist" checked hidden>

                                <div class="map-image">
                                    <img class="img-fluid" src="{{ asset('assets/images/map1.png?123') }}" alt="map"
                                        height="90" width="135">
                                </div>

                                <div class="radio-box-content position-relative">
                                    <div class="icon-circle">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="18"
                                            viewBox="0 0 16 18" fill="none">
                                            <path
                                                d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z"
                                                stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                            <path
                                                d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z"
                                                stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg>
                                    </div>

                                    <div >
                                        <h3 class="title">Tattoo Artist</h3>
                                        <p>Find artists by zip code, style, <br> distance, or name.</p>
                                    </div>
                                </div>
                                <div class="check-icon">
                                    <svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <circle cx="15" cy="15" r="14" stroke="#FFEDCC" stroke-width="2"/>
                                            <path d="M10 15.3333L13.3333 18.6667L20 12" stroke="#FFEDCC" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                            </label>

                            <div class="or-separator text-center">OR</div>

                            <!-- Option 2 -->
                            <label class="radio-box toggle-filter {{ ($filterType ?? 'artist') === 'image' ? 'active' : '' }}" data-type="image"
                                style="background-image: url('{{ asset('assets/images/tattoo-image2.png?123') }}')">
                                <input type="radio" name="artist_type" value="image" hidden>
                                  <div class="map-image">
                                    <img class="img-fluid" src="{{ asset('assets/images/tattoo-img.png?123') }}" alt="map"
                                        height="90" width="135">
                                </div>
                                <div class="radio-box-content position-relative">
                                    <div class="icon-circle">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            viewBox="0 0 24 24" fill="none">
                                            <path
                                                d="M15 8H15.01M6 13L8.644 10.356C8.75637 10.2435 8.88981 10.1543 9.03669 10.0934C9.18357 10.0326 9.34101 10.0012 9.5 10.0012C9.65899 10.0012 9.81643 10.0326 9.96331 10.0934C10.1102 10.1543 10.2436 10.2435 10.356 10.356L14 14M13 13L14.644 11.356C14.7564 11.2435 14.8898 11.1543 15.0367 11.0934C15.1836 11.0326 15.341 11.0012 15.5 11.0012C15.659 11.0012 15.8164 11.0326 15.9633 11.0934C16.1102 11.1543 16.2436 11.2435 16.356 11.356L18 13M4 8V6C4 5.46957 4.21071 4.96086 4.58579 4.58579C4.96086 4.21071 5.46957 4 6 4H8M4 16V18C4 18.5304 4.21071 19.0391 4.58579 19.4142C4.96086 19.7893 5.46957 20 6 20H8M16 4H18C18.5304 4 19.0391 4.21071 19.4142 4.58579C19.7893 4.96086 20 5.46957 20 6V8M16 20H18C18.5304 20 19.0391 19.7893 19.4142 19.4142C19.7893 19.0391 20 18.5304 20 18V16"
                                                stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="title">Tattoo Image</h3>
                                        <p>Find Tattoo images style,<br> placement, or subject matter.</p>
                                    </div>
                                </div>
                                <div class="check-icon">
                                     <svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
                                             <circle cx="15" cy="15" r="14" stroke="#FFEDCC" stroke-width="2"/>
                                             <path d="M10 15.3333L13.3333 18.6667L20 12" stroke="#FFEDCC" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                     </svg>
                                 </div>
                            </label>

                            </div>




                        </div>
                        <!-- Search Field -->
                        {{-- <div class="form-group">
                            <div class="search-field input-group">
                                <input type="text" name="artist_name" id="artist_name" placeholder="Find a Tattoo Artist" class="form-control" value="{{ $filters['artist_name'] ?? '' }}" />
                                <button id="searchButton" class="field-icon searchButton">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                            viewBox="0 0 16 16" fill="none">
                                            <path
                                                d="M15 15L10.25 10.25M0.75 6.29167C0.75 7.01941 0.89334 7.74003 1.17183 8.41237C1.45033 9.08472 1.85853 9.69563 2.37312 10.2102C2.88771 10.7248 3.49862 11.133 4.17096 11.4115C4.84331 11.69 5.56392 11.8333 6.29167 11.8333C7.01941 11.8333 7.74003 11.69 8.41237 11.4115C9.08472 11.133 9.69563 10.7248 10.2102 10.2102C10.7248 9.69563 11.133 9.08472 11.4115 8.41237C11.69 7.74003 11.8333 7.01941 11.8333 6.29167C11.8333 5.56392 11.69 4.84331 11.4115 4.17096C11.133 3.49862 10.7248 2.88771 10.2102 2.37312C9.69563 1.85853 9.08472 1.45033 8.41237 1.17183C7.74003 0.893339 7.01941 0.75 6.29167 0.75C5.56392 0.75 4.84331 0.893339 4.17096 1.17183C3.49862 1.45033 2.88771 1.85853 2.37312 2.37312C1.85853 2.88771 1.45033 3.49862 1.17183 4.17096C0.89334 4.84331 0.75 5.56392 0.75 6.29167Z"
                                                stroke="#0A0A0A" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg>
                                </button>
                            </div>
                        </div> --}}

                        <div class="filter-filed-row">
                            <!-- Artist Name Dropdown (Desktop) -->
                            <div class="artist-filters">
                                <div class="form-group">
                                    <label for="artist_name">Artist Name</label>
                                    <select name="artist_name" id="artist_name" class="form-select">
                                        <option value="">Select Artist</option>
                                        @foreach($fetchAllartists as $artist)
                                            <option value="{{ $artist->id }}" {{ isset($filters['artist_name']) && $filters['artist_name'] == $artist->id ? 'selected' : '' }}>
                                                {{ $artist->name }} {{-- $artist->artistData ? '(' . ($artist->artistData->shop_name ?? 'N/A') . ')' : '' --}}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Refine Section -->
                            <!-- <div class="filed-divider">Refine <span></span></div> -->

                            <!-- Artist Filters (Default) -->
                            <div class="artist-filters">
                                <div class="form-group">
                                    <label for="TattooStyle">Tattoo Style</label>
                                    <select name="style" id="Tattoo" class="form-select">
                                        <option value="">Tattoo Style</option>
                                        @foreach ($styles as $style)
                                            <option value="{{ $style->id }}" {{ isset($filters['style']) && $filters['style'] == $style->id ? 'selected' : '' }}>
                                                {{ $style->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <!-- Image Filters (Desktop Hidden by default) -->
                            <div class="image-filters">
                                <div class="form-group">
                                    <label for="ImageStyle">Tattoo Style</label>
                                    <select name="image_style" id="ImageStyle" class="form-select">
                                        <option value="">Tattoo Style</option>
                                        @foreach ($styles as $style)
                                            <option value="{{ $style->id }}" {{ isset($filters['style']) && $filters['style'] == $style->id ? 'selected' : '' }}>
                                                {{ $style->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="ImageSubject">Tattoo Subject</label>
                                    <select name="image_subject" id="ImageSubject" class="form-select">
                                        <option value="">Tattoo Subject</option>
                                        @foreach ($subjects as $subject)
                                            <option value="{{ $subject->id }}" {{ isset($filters['subject']) && $filters['subject'] == $subject->id ? 'selected' : '' }}>
                                                {{ $subject->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="ImagePlacement">Tattoo Placement</label>
                                    <select name="image_placement" id="ImagePlacement" class="form-select">
                                        <option value="">Tattoo Placement</option>
                                        @foreach ($placements as $placement)
                                            <option value="{{ $placement->id }}" {{ isset($filters['placement']) && $filters['placement'] == $placement->id ? 'selected' : '' }}>
                                                {{ $placement->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Location Section -->
                            <!-- <div class="filed-divider" style="padding-top:15px">Location <span></span></div> -->
                            <div class="form-group">
                                <label for="Distance">Distance</label>
                                <select name="distance" id="Miles" class="form-select">
                                    <option value="">Select Miles</option>
                                    @foreach($distanceOptions as $value => $label)
                                        <option value="{{ $value }}" {{ (isset($filters['distance']) && $filters['distance'] == $value) ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="Code">Zip Code</label>
                                <div class="search-field input-group">
                                    <input type="text" name="zip_code" id="zipCode" class="form-control {{ empty($filters['zip_code']) ? 'error' : '' }}" placeholder="Zip code" value="{{ $filters['zip_code'] ?? '' }}">
                                    {{-- <button class="field-icon searchButton"> --}}
                                    <button id="zip_code_searchButton" class="field-icon searchButton">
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

                <!-- Mobile Filter (Offcanvas) -->
                <div class="mobile-filter offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasExample1" aria-labelledby="offcanvasExampleLabel1">
                    <div class="filter-head">
                        <div class="d-flex align-items-center gap-3 justify-content-between flex-wrap mb-3">
                            <h2>Find an Artist or Tattoo</h2>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" id="resetFiltersMobile" class="reset-btn">Reset</button>
                            </div>
                        </div>
                        <ul class="select-list d-flex gap-2 flex-wrap" id="mobileActiveFiltersContainer">
                            @foreach($activeFilters as $key => $value)
                                <li>
                                    <a class="filter-select remove-filter" href="javascript:;" data-filter="{{ $key }}">
                                        @php
                                            $label = match($key) {
                                                'artist_name' => 'Artist Name',
                                                'zip_code' => 'Zip Code',
                                                'distance' => 'Distance',
                                                'style' => 'Tattoo Style',
                                                'subject' => 'Tattoo Subject',
                                                'placement' => 'Tattoo Placement',
                                                default => ucfirst(str_replace('_', ' ', $key)),
                                            };
                                        @endphp
                                        {{ $label }}: {{ $value }}
                                        <span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 11 11" fill="none">
                                            <path d="M10.25 0.75L0.75 10.25M0.75 0.75L10.25 10.25" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="offcanvas-body">
                        <div class="vertical-filter">
                            <div class="filter-body">
                                <!-- mobile select options -->
                                <div class="radio-select-options mb-4">
                                    <div class="mb-3">
                                        <h3 class="title">Find an Artist or Tattoo</h3>
                                        <p>Choose Artist or Image search</p>
                                    </div>
                                    <div class="d-flex align-items-center w-100 gap-2 mb-3">
                                        <!-- Option 1 -->
                                        <label class="radio-box toggle-filter {{ ($filterType ?? 'artist') === 'artist' ? 'active' : '' }}"  data-type="artist"
                                            style="background-image: url('{{ asset('assets/images/mp.png?123') }}')">
                                            <input type="radio" name="artist_type" value="artist" checked hidden>

                                            <!-- <div class="map-image">
                                                <img class="img-fluid" src="{{ asset('assets/images/map1.png?123') }}" alt="map"
                                                    height="90" width="135">
                                            </div> -->

                                            <!-- <div class="radio-box-content position-relative d-flex gap-2 gap-xxl-3">
                                                <div class="icon-circle">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="18"
                                                        viewBox="0 0 16 18" fill="none">
                                                        <path
                                                            d="M5.125 7.74973C5.125 8.44593 5.40156 9.11361 5.89384 9.60589C6.38613 10.0982 7.05381 10.3747 7.75 10.3747C8.44619 10.3747 9.11387 10.0982 9.60616 9.60589C10.0984 9.11361 10.375 8.44593 10.375 7.74973C10.375 7.05354 10.0984 6.38586 9.60616 5.89358C9.11387 5.40129 8.44619 5.12473 7.75 5.12473C7.05381 5.12473 6.38613 5.40129 5.89384 5.89358C5.40156 6.38586 5.125 7.05354 5.125 7.74973Z"
                                                            stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                        <path
                                                            d="M12.6999 12.6996L8.98725 16.4122C8.65912 16.7401 8.21426 16.9242 7.75044 16.9242C7.28662 16.9242 6.84177 16.7401 6.51363 16.4122L2.80013 12.6996C1.8212 11.7206 1.15455 10.4734 0.88448 9.1155C0.614412 7.75764 0.753057 6.35019 1.28288 5.07113C1.8127 3.79207 2.70991 2.69884 3.86105 1.92969C5.01219 1.16053 6.36555 0.75 7.75 0.75C9.13446 0.75 10.4878 1.16053 11.639 1.92969C12.7901 2.69884 13.6873 3.79207 14.2171 5.07113C14.7469 6.35019 14.8856 7.75764 14.6155 9.1155C14.3455 10.4734 13.6788 11.7206 12.6999 12.6996Z"
                                                            stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                    </svg>
                                                </div>

                                            </div> -->
                                            <div class="check-icon">
                                                <svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <circle cx="15" cy="15" r="14" stroke="#FFEDCC" stroke-width="2"/>
                                                        <path d="M10 15.3333L13.3333 18.6667L20 12" stroke="#FFEDCC" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                            </div>
                                        </label>

                                        <div class="or-separator text-center">OR
                                        </div>

                                        <!-- Option 2 -->
                                        <label class="radio-box toggle-filter {{ ($filterType ?? 'artist') === 'image' ? 'active' : '' }}" data-type="image"
                                            style="background-image: url('{{ asset('assets/images/tat.png?123') }}')">
                                            <input type="radio" name="artist_type" value="image" hidden>
                                            <!-- <div class="radio-box-content position-relative d-flex gap-2 gap-xxl-3">
                                                <div class="icon-circle">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                                        viewBox="0 0 24 24" fill="none">
                                                        <path
                                                            d="M15 8H15.01M6 13L8.644 10.356C8.75637 10.2435 8.88981 10.1543 9.03669 10.0934C9.18357 10.0326 9.34101 10.0012 9.5 10.0012C9.65899 10.0012 9.81643 10.0326 9.96331 10.0934C10.1102 10.1543 10.2436 10.2435 10.356 10.356L14 14M13 13L14.644 11.356C14.7564 11.2435 14.8898 11.1543 15.0367 11.0934C15.1836 11.0326 15.341 11.0012 15.5 11.0012C15.659 11.0012 15.8164 11.0326 15.9633 11.0934C16.1102 11.1543 16.2436 11.2435 16.356 11.356L18 13M4 8V6C4 5.46957 4.21071 4.96086 4.58579 4.58579C4.96086 4.21071 5.46957 4 6 4H8M4 16V18C4 18.5304 4.21071 19.0391 4.58579 19.4142C4.96086 19.7893 5.46957 20 6 20H8M16 4H18C18.5304 4 19.0391 4.21071 19.4142 4.58579C19.7893 4.96086 20 5.46957 20 6V8M16 20H18C18.5304 20 19.0391 19.7893 19.4142 19.4142C19.7893 19.0391 20 18.5304 20 18V16"
                                                            stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                    </svg>
                                                </div>


                                            </div> -->
                                            <div class="check-icon">
                                                <svg width="30" height="30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <circle cx="15" cy="15" r="14" stroke="#FFEDCC" stroke-width="2"/>
                                                        <path d="M10 15.3333L13.3333 18.6667L20 12" stroke="#FFEDCC" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                            </div>
                                        </label>
                                    </div>

                                    <div class="artist-filters">
                                        <h3 class="title">Tattoo Artist</h3>
                                        <p>Find artists by zip code, style, distance, or name.</p>
                                    </div>

                                    <div class="image-filters">
                                        <h3 class="title">Tattoo Image</h3>
                                        <p>Find Tattoo images style, placement, or subject matter.</p>
                                    </div>
                                </div>
                                <!-- Mobile Filter Toggle -->
                                <!-- <div class="filter-toggle mb-3">
                                    <button class="toggle-filter {{ ($filterType ?? 'artist') === 'artist' ? 'active' : '' }}" data-type="artist">Tattoo Artists</button>
                                    <button class="toggle-filter {{ ($filterType ?? 'artist') === 'image' ? 'active' : '' }}" data-type="image">Tattoo Images</button>
                                </div> -->

                                <!-- Search Field -->
                                {{-- <div class="form-group">
                                    <div class="search-field input-group">
                                        <input type="text" name="artist_name" id="artist_name_mobile" placeholder="Find a Tattoo Artist" class="form-control" value="{{ $filters['artist_name'] ?? '' }}" />

                                        <button id="searchButtonMobile" class="field-icon searchButtonMobile">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                viewBox="0 0 16 16" fill="none">
                                                <path
                                                    d="M15 15L10.25 10.25M0.75 6.29167C0.75 7.01941 0.89334 7.74003 1.17183 8.41237C1.45033 9.08472 1.85853 9.69563 2.37312 10.2102C2.88771 10.7248 3.49862 11.133 4.17096 11.4115C4.84331 11.69 5.56392 11.8333 6.29167 11.8333C7.01941 11.8333 7.74003 11.69 8.41237 11.4115C9.08472 11.133 9.69563 10.7248 10.2102 10.2102C10.7248 9.69563 11.133 9.08472 11.4115 8.41237C11.69 7.74003 11.8333 7.01941 11.8333 6.29167C11.8333 5.56392 11.69 4.84331 11.4115 4.17096C11.133 3.49862 10.7248 2.88771 10.2102 2.37312C9.69563 1.85853 9.08472 1.45033 8.41237 1.17183C7.74003 0.893339 7.01941 0.75 6.29167 0.75C5.56392 0.75 4.84331 0.893339 4.17096 1.17183C3.49862 1.45033 2.88771 1.85853 2.37312 2.37312C1.85853 2.88771 1.45033 3.49862 1.17183 4.17096C0.89334 4.84331 0.75 5.56392 0.75 6.29167Z"
                                                    stroke="#0A0A0A" stroke-width="1.5" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    </div>
                                </div> --}}
                                <!-- Desktop Artist Dropdown -->
                                <!-- Artist Name Dropdown (Desktop) -->
                                <div class="artist-filters">
                                    <div class="form-group">
                                        <label for="artist_name_mobile">Artist Name</label>
                                        <select name="artist_name" id="artist_name_mobile" class="form-select">
                                            <option value="">Select Artist</option>
                                            @foreach($fetchAllartists as $artist)
                                                <option value="{{ $artist->id }}" {{ isset($filters['artist_name']) && $filters['artist_name'] == $artist->id ? 'selected' : '' }}>
                                                    {{ $artist->name }} {{-- $artist->artistData ? '(' . ($artist->artistData->shop_name ?? 'N/A') . ')' : '' --}}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                 <!-- Refine Section -->
                                <div class="filed-divider">Refine <span></span></div>

                                <!-- Mobile Artist Filters (Default) -->
                                <div class="artist-filters">
                                    <div class="form-group">
                                        <label for="TattooStyle">Tattoo Style</label>
                                        <select name="style" id="TattooMobile" class="form-select">
                                            <option value="">Tattoo Style</option>
                                            @foreach ($styles as $style)
                                                <option value="{{ $style->id }}" {{ isset($filters['style']) && $filters['style'] == $style->id ? 'selected' : '' }}>
                                                    {{ $style->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <!-- Mobile Image Filters -->
                                <div class="image-filters">
                                    <div class="form-group">
                                        <label for="ImageStyleMobile">Tattoo Style</label>
                                        <select name="image_style" id="ImageStyleMobile" class="form-select">
                                            <option value="">Tattoo Style</option>
                                            @foreach ($styles as $style)
                                                <option value="{{ $style->id }}" {{ isset($filters['style']) && $filters['style'] == $style->id ? 'selected' : '' }}>
                                                    {{ $style->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="ImageSubjectMobile">Tattoo Subject</label>
                                        <select name="image_subject" id="ImageSubjectMobile" class="form-select">
                                            <option value="">Tattoo Subject</option>
                                            @foreach ($subjects as $subject)
                                                <option value="{{ $subject->id }}" {{ isset($filters['subject']) && $filters['subject'] == $subject->id ? 'selected' : '' }}>
                                                    {{ $subject->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="ImagePlacementMobile">Tattoo Placement</label>
                                        <select name="image_placement" id="ImagePlacementMobile" class="form-select">
                                            <option value="">Tattoo Placement</option>
                                            @foreach ($placements as $placement)
                                                <option value="{{ $placement->id }}" {{ isset($filters['placement']) && $filters['placement'] == $placement->id ? 'selected' : '' }}>
                                                    {{ $placement->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <!-- Location Section -->
                                <div class="filed-divider" style="padding-top:15px">Location <span></span></div>
                                    <div class="form-group">
                                        <label for="Distance">Distance</label>
                                        <select name="distance" id="MilesMobile" class="form-select">
                                            <option value="">Select Miles</option>
                                            @foreach($distanceOptions as $value => $label)
                                                <option value="{{ $value }}" {{ (isset($filters['distance']) && $filters['distance'] == $value) ? 'selected' : '' }}>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                    <label for="Code">Zip Code</label>
                                    <div class="search-field input-group">
                                        <input type="text" name="zip_code" id="zipCodeMobile" class="form-control {{ empty($filters['zip_code']) ? 'error' : '' }}" placeholder="Zip code" value="{{ $filters['zip_code'] ?? '' }}">
                                        {{-- <button class="field-icon searchButton"> --}}
                                        {{-- <button id="zipCodeMobile_searchButtonMobile" class="field-icon searchButtonMobile"> --}}
                                        {{-- <button id="zipCodeMobile_searchButtonMobile" class="field-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                            viewBox="0 0 16 16" fill="none">
                                            <path
                                                d="M15 15L10.25 10.25M0.75 6.29167C0.75 7.01941 0.89334 7.74003 1.17183 8.41237C1.45033 9.08472 1.85853 9.69563 2.37312 10.2102C2.88771 10.7248 3.49862 11.133 4.17096 11.4115C4.84331 11.69 5.56392 11.8333 6.29167 11.8333C7.01941 11.8333 7.74003 11.69 8.41237 11.4115C9.08472 11.133 9.69563 10.7248 10.2102 10.2102C10.7248 9.69563 11.133 9.08472 11.4115 8.41237C11.69 7.74003 11.8333 7.01941 11.8333 6.29167C11.8333 5.56392 11.69 4.84331 11.4115 4.17096C11.133 3.49862 10.7248 2.88771 10.2102 2.37312C9.69563 1.85853 9.08472 1.45033 8.41237 1.17183C7.74003 0.893339 7.01941 0.75 6.29167 0.75C5.56392 0.75 4.84331 0.893339 4.17096 1.17183C3.49862 1.45033 2.88771 1.85853 2.37312 2.37312C1.85853 2.88771 1.45033 3.49862 1.17183 4.17096C0.89334 4.84331 0.75 5.56392 0.75 6.29167Z"
                                                stroke="#0A0A0A" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg> --}}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="sticky-filter-btn">
                            <button class="primary-btn btn w-100 closeButtonMobile">Close</button>
                            <button class="primary-btn btn w-100 searchButtonMobile">Apply Filters</button>
                        </div>
                    </div>
                </div>

            </div>

            <!-- For Option1 - Listing Section For Artists -->
            <div class="artists-list-box w-100">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                    <h2 class="search-result-text">Showing <span id="artistCount">{{ $artists->count() }} Results</span></h2>
                </div>
                <div class="row g-3 g-md-4" id="artistsContainer">
                    @forelse($artists as $artist)
                        <div class="col-xl-3 col-md-6">
                            <article class="artist-card">
                                <a href="{{ route('public.artists.show', $artist->username) }}">
                                    <div class="artist-media">
                                        @if (!empty($artist->profile_image) && Storage::disk('public')->exists('ProfileImage/' . $artist->profile_image))
                                            <img src="{{ asset('storage/ProfileImage/' . $artist->profile_image) }}" alt="Tattoo artist {{ $artist->name }}" loading="lazy">
                                        @else
                                            <img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist {{ $artist->name }}" loading="lazy">
                                        @endif
                                    </div>
                                </a>
                                <div class="artist-body">
                                    <h3 class="artist-name">
                                        <a href="{{ route('public.artists.show', $artist->username) }}">{{ $artist->name }}</a>
                                        @if (isset($artist->artistData->certified_professionals) && $artist->artistData->certified_professionals == 'yes')
                                            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26"
                                                viewBox="0 0 26 26" fill="none">
                                                <path
                                                    d="M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z"
                                                    fill="#D9D9D9" />
                                                <path d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272"
                                                    fill="#D9D9D9" />
                                                <path
                                                    d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z"
                                                    stroke="black" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                        @endif
                                    </h3>
                                    <p class="studio-name">{{ $artist->artistData->shop_name ?? 'N/A' }}</p>
                                    <div class="artist-location">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                                            viewBox="0 0 21 21" fill="none" class="me-2">
                                            <path
                                                d="M7.875 9.62498C7.875 10.3212 8.15156 10.9889 8.64384 11.4811C9.13613 11.9734 9.80381 12.25 10.5 12.25C11.1962 12.25 11.8639 11.9734 12.3562 11.4811C12.8484 10.9889 13.125 10.3212 13.125 9.62498C13.125 8.92878 12.8484 8.2611 12.3562 7.76882C11.8639 7.27654 11.1962 6.99998 10.5 6.99998C9.80381 6.99998 9.13613 7.27654 8.64384 7.76882C8.15156 8.2611 7.875 8.92878 7.875 9.62498Z"
                                                stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                            <path
                                                d="M15.4499 14.5749L11.7373 18.2875C11.4091 18.6153 10.9643 18.7994 10.5004 18.7994C10.0366 18.7994 9.59177 18.6153 9.26363 18.2875L5.55013 14.5749C4.5712 13.5959 3.90455 12.3486 3.63448 10.9907C3.36441 9.63289 3.50306 8.22544 4.03288 6.94638C4.5627 5.66732 5.45991 4.57409 6.61105 3.80493C7.76219 3.03578 9.11555 2.62524 10.5 2.62524C11.8845 2.62524 13.2378 3.03578 14.389 3.80493C15.5401 4.57409 16.4373 5.66732 16.9671 6.94638C17.4969 8.22544 17.6356 9.63289 17.3655 10.9907C17.0955 12.3486 16.4288 13.5959 15.4499 14.5749Z"
                                                stroke="white" stroke-width="1.5" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </svg>
                                        {{ $artist->city && $artist->state ? $artist->city . ', ' . $artist->state : 'N/A' }}
                                    </div>
                                    <div class="artist-footer">
                                        <div class="artist-price">
                                            Starting at <strong>{{ optional($artist->artistData)->hourly_rate ? '$' . optional($artist->artistData)->hourly_rate . '/hr' : 'N/A' }}</strong>
                                        </div>
                                        <div class="artist-exp">{{ $artist->artistData->years_in_trade ?? 'N/A' }} years</div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="artists-notfound-info">
                                <div class="content">
                                    <p>No artists found.</p>
                                    <p>Increase the distance (50–100 miles)</p>
                                    <p>Remove or change tattoo style</p>
                                    <p>Try a different tattoo placement or subject</p>
                                    <p>Check nearby zip codes</p>
                                    <p>Clear all filters</p>
                                </div>
                            </div>
                        </div>
                    @endforelse
                </div>
                @if ($artists->hasMorePages())
                    <div class="text-center mt-5">
                        <button id="loadMore" class="primary-btn btn" data-page="2">Load More</button>
                    </div>
                @endif
            </div>
            <!-- For Option2 - Add here new Listing Section For Artwork (Display :same ad older provided artistdetails + additionally add stylename,subject and placement fetch from artwork tables)-->
            <!-- For Option2 - Listing Section For Artwork -->
            <div class="artworks-list-box w-100" style="display: none;">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                    <h2 class="search-result-text">Showing <span id="artworkCount">{{ $artists->count() }}</span></h2>
                </div>
                <div class="row g-3 g-md-4" id="artworksContainer">
                    <!-- Artworks will be loaded via AJAX -->
                </div>
                @if ($artists->hasMorePages())
                    <div class="text-center mt-5">
                        <button id="loadMoreArtworks" class="primary-btn btn" data-page="2">Load More</button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<!-- Mobile: fixed bottom filter button -->
<div class="mobile-filter-bar d-lg-none">
    <button type="button" class="mobile-filter-open-btn" data-bs-toggle="offcanvas" data-bs-target="#offcanvasExample1" aria-controls="offcanvasExample1">
        <svg class="btn-border" aria-hidden="true"><rect class="base" pathLength="100"></rect><g class="glow-group"><rect class="glow g1" pathLength="100"></rect><rect class="glow g2" pathLength="100"></rect><rect class="glow g3" pathLength="100"></rect><rect class="glow g4" pathLength="100"></rect><rect class="glow g5" pathLength="100"></rect><rect class="glow g6" pathLength="100"></rect><rect class="glow g7" pathLength="100"></rect><rect class="glow g8" pathLength="100"></rect><rect class="glow g9" pathLength="100"></rect><rect class="glow g10" pathLength="100"></rect><rect class="glow g11" pathLength="100"></rect><rect class="glow g12" pathLength="100"></rect><rect class="glow g13" pathLength="100"></rect><rect class="glow g14" pathLength="100"></rect></g></svg>
        <i class="fas fa-search"></i><span class="btn-label">Find Artist</span>
    </button>
</div>
@endsection

@section('custom-js')
<script>
    // Global variables
    let currentPage = 1;
    let cumulativeCount = {{ $artists->count() }};
    let isLoading = false;
    let currentFilterType = '{{ $filterType ?? "artist" }}';
    let isMobileFilterOpen = false;
    let lastAppliedFilters = null;

    // Initialize Select2 for dropdowns
    $(document).ready(function() {
        initSelect2();
        setupEventListeners();
        updateFilterVisibility();

        // Set default distance based on filter type
        if (currentFilterType === 'artist') {
            $('#Miles, #MilesMobile').val(50).trigger('change');
        } else {
            $('#Miles, #MilesMobile').val(100).trigger('change');
        }
    });

    function initSelect2() {
        // Desktop
        $('#artist_name,#Miles, #Tattoo, #TattooSubject, #Placement, #ImageStyle, #ImageSubject, #ImagePlacement').select2({
            width: '100%'
        });

        // Mobile (Offcanvas)
        $('#artist_name_mobile,#MilesMobile, #TattooMobile, #TattooSubjectMobile, #PlacementMobile, #ImageStyleMobile, #ImageSubjectMobile, #ImagePlacementMobile').select2({
            width: '100%',
            dropdownParent: $('#offcanvasExample1')
        });
    }

    function setupEventListeners() {
        // Toggle between Artist and Image filters
        $(document).on('click', '.toggle-filter', function() {
            const type = $(this).data('type');
            currentFilterType = type;
            $('.toggle-filter').removeClass('active');
            $(this).addClass('active');
            updateFilterVisibility();

            $('.artists-list-box, .artworks-list-box').hide();
            if (type === 'artist') {
                $('.artists-list-box').show();
            } else {
                $('.artworks-list-box').show();
            }
            resetFilters();
        });

        // Search button click (Desktop)
        $('.searchButton').click(function() {
            const filters = getCurrentFilters();
            fetchResults(1, filters);
        });

        // MOBILE: Apply Filters button (NEW)
        $(document).on('click', '.searchButtonMobile', function() {
            const filters = getCurrentFilters();
            lastAppliedFilters = filters; // Store applied filters
            currentPage = 1;
            cumulativeCount = 0;
            fetchResults(1, filters);
            $('#offcanvasExample1').offcanvas('hide');
        });

        // MOBILE: Close button (NEW)
        $(document).on('click', '.closeButtonMobile', function() {
            // Clear all filters except Miles
            $('#artist_name_mobile').val('').trigger('change');
            $('#zipCodeMobile').val('');
            $('#TattooMobile,#ImageStyleMobile').val('').trigger('change');
            $('#TattooSubjectMobile,#ImageSubjectMobile').val('').trigger('change');
            $('#PlacementMobile,#ImagePlacementMobile').val('').trigger('change');

            // Set Miles to default (25 for artist, 100 for image)
            const defaultMiles = currentFilterType === 'artist' ? 25 : 100;
            $('#MilesMobile').val(defaultMiles).trigger('change');

            // Clear stored state
            lastAppliedFilters = null;
            currentPage = 1;
            cumulativeCount = 0;

            // Hide offcanvas
            $('#offcanvasExample1').offcanvas('hide');

            // Fetch with default Miles filter preserved
            const filters = {
                filter_type: currentFilterType,
                distance: defaultMiles
            };
            fetchResults(1, filters);
            updateActiveFilters(filters);
        });

        // Input field changes (Desktop - Artist) - Immediate
        $(document).on('change', '#Miles, #Tattoo, #zipCode, #artist_name', function() {
            if (currentFilterType !== 'artist') return;
            currentPage = 1; // 👈 RESET PAGE NUMBER
            cumulativeCount = 0;
            const filters = getCurrentFilters();
            debouncedFetchResults(1, filters);
        });

        // Input field changes (Desktop - Image) - Immediate
        $(document).on('change', '#ImageStyle, #ImageSubject, #ImagePlacement, #Miles, #zipCode', function() {
            if (currentFilterType !== 'image') return;
            currentPage = 1; // 👈 RESET PAGE NUMBER
            cumulativeCount = 0;
            const filters = getCurrentFilters();
            debouncedFetchResults(1, filters);
        });

        // Input field changes (Mobile - Artist) - NO immediate action
        $(document).on('change', '#MilesMobile, #TattooMobile, #zipCodeMobile, #artist_name_mobile', function() {
            if (currentFilterType !== 'artist') return;
              updateMobileActiveFilters(); // Update display in real-time
        });

        // Input field changes (Mobile - Image) - NO immediate action
        $(document).on('change', '#ImageStyleMobile, #ImageSubjectMobile, #ImagePlacementMobile, #MilesMobile, #zipCodeMobile', function() {
            if (currentFilterType !== 'image') return;
            updateMobileActiveFilters(); // Update display in real-time
        });

        // Reset filters
        $('#resetFilters, #resetFiltersMobile').click(function(e) {
            e.stopPropagation();
            resetFilters();
        });

        // Remove filter tag
        $(document).on('click', '.remove-filter', function(e) {
            e.stopPropagation();
            const filterKey = $(this).data('filter');
            removeFilter(filterKey);
        });

        // Load more button
        /*$('#loadMore').click(function() {
            if (isLoading) return;
            currentPage++;
            const filters = lastAppliedFilters || getCurrentFilters(); // Use stored filters
            fetchResults(currentPage, filters);
        });*/
        $('#loadMore').click(function() {
            if (isLoading) return;
            const filters = lastAppliedFilters || getCurrentFilters();
            fetchResults(++currentPage, filters); // Increment AFTER getting current value
        });

        // Track offcanvas state
        $('#offcanvasExample1').on('show.bs.offcanvas', function() {
            isMobileFilterOpen = true;
            $('.mobile-filter-bar').addClass('is-hidden');
        }).on('hide.bs.offcanvas', function() {
            isMobileFilterOpen = false;
            $('.mobile-filter-bar').removeClass('is-hidden');
        });

        // Mobile: open filter drawer by default once location is allowed or denied
        function openMobileFilterDrawer() {
            if (window.innerWidth < 992) {
                bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('offcanvasExample1')).show();
            }
        }

        // Auto-detect location
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;
                    openMobileFilterDrawer();
                    $.get(`https://maps.googleapis.com/maps/api/geocode/json?latlng=${latitude},${longitude}&key={{ config('services.google.maps_key') }}`)
                        .done(function(data) {
                            if (data.results && data.results.length > 0) {
                                const zipCode = data.results[0].address_components.find(component =>
                                    component.types.includes('postal_code')
                                )?.long_name;
                                if (zipCode) {
                                    $('#zipCode, #zipCodeMobile').val(zipCode).trigger('change');
                                    if (!isMobileFilterOpen) {
                                        const filters = getCurrentFilters();
                                        fetchResults(1, filters);
                                    }
                                }
                            }
                        });
                },
                function(error) {
                    console.error("Error fetching location:", error);
                    openMobileFilterDrawer();
                }
            );
        } else {
            openMobileFilterDrawer();
        }
    }

    // Update filter visibility based on type
    function updateFilterVisibility() {
        if (currentFilterType === 'artist') {
            $('.image-filters').hide();
            $('.artist-filters').show();
            $('#offcanvasExample1 .image-filters').hide();
            $('#offcanvasExample1 .artist-filters').show();
        } else {
            $('.artist-filters').hide();
            $('.image-filters').show();
            $('#offcanvasExample1 .artist-filters').hide();
            $('#offcanvasExample1 .image-filters').show();
        }
    }

    // Get current filters from form
    function getCurrentFilters() {
        const isMobile = $('#offcanvasExample1').hasClass('show');
        const prefix = isMobile ? 'Mobile' : '';

        if (currentFilterType === 'artist') {
            return {
                filter_type: 'artist',
                artist_name: isMobile ? $('#artist_name_mobile').val() : $('#artist_name').val(),
                zip_code: isMobile ? $('#zipCodeMobile').val() : $('#zipCode').val(),
                distance: isMobile ? $('#MilesMobile').val() : $('#Miles').val(),
                style: isMobile ? $('#TattooMobile').val() : $('#Tattoo').val(),
                subject: isMobile ? $('#TattooSubjectMobile').val() : $('#TattooSubject').val(),
                placement: isMobile ? $('#PlacementMobile').val() : $('#Placement').val(),
            };
        } else {
            return {
                filter_type: 'image',
                zip_code: isMobile ? $('#zipCodeMobile').val() : $('#zipCode').val(),
                distance: isMobile ? $('#MilesMobile').val() : $('#Miles').val(),
                style: isMobile ? $('#ImageStyleMobile').val() : $('#ImageStyle').val(),
                subject: isMobile ? $('#ImageSubjectMobile').val() : $('#ImageSubject').val(),
                placement: isMobile ? $('#ImagePlacementMobile').val() : $('#ImagePlacement').val(),
            };
        }
    }

    // Debounced fetch function
    const debouncedFetchResults = debounce(function(page, filters) {
        fetchResults(page, filters);
    }, 300);

    // Fetch results via AJAX
    function fetchResults(page, filters) {
        if (isLoading) return;
        isLoading = true;

        $.ajax({
            url: "{{ route('public.artists.load-more') }}",
            type: "GET",
            data: { page: page, ...filters },
            success: function(response) {
                if (filters.filter_type === 'artist') {
                    if (page === 1) {
                        $('#artistsContainer').empty();
                        cumulativeCount = 0;
                    }

                    if (response.artists && response.artists.length > 0) {
                        response.artists.forEach(function(artist) {
                            $('#artistsContainer').append(renderArtistCard(artist));
                        });
                        cumulativeCount += response.artists.length;
                        $('#artistCount').text(cumulativeCount + ' Results');
                    } else if (page === 1) {
                        $('#artistsContainer').html(`
                            <div class="col-12">
                                <div class="artists-notfound-info">
                                    <div class="content">
                                        <p>No artists found.</p>
                                        <p>Increase the distance (50–100 miles)</p>
                                        <p>Remove or change tattoo style</p>
                                        <p>Try a different tattoo placement or subject</p>
                                        <p>Check nearby zip codes</p>
                                        <p>Clear all filters</p>
                                    </div>
                                </div>
                            </div>
                        `);
                        cumulativeCount = 0;
                        $('#artistCount').text(cumulativeCount + ' Results');
                    }

                    if (!response.hasMore) {
                        $('#loadMore').hide();
                    } else {
                        $('#loadMore').show();
                    }
                } else {
                    if (page === 1) {
                        $('#artworksContainer').empty();
                        cumulativeCount = 0;
                    }

                    if (response.artists && response.artists.length > 0) {
                        response.artists.forEach(function(artist) {
                            const artwork = {
                                image: artist.image,
                                style: { title: artist.style || 'N/A' },
                                subject: { title: artist.subject || 'N/A' },
                                placement: { title: artist.placement || 'N/A' }
                            };
                            $('#artworksContainer').append(renderArtworkCard(artist, artwork));
                        });
                        cumulativeCount += response.artists.length;
                        $('#artworkCount').text(cumulativeCount + ' Results');
                    } else if (page === 1) {
                        $('#artworksContainer').html(`
                            <div class="col-12">
                                <div class="artists-notfound-info">
                                    <div class="content">
                                        <p>No artworks found.</p>
                                        <p>Try adjusting your filters.</p>
                                    </div>
                                </div>
                            </div>
                        `);
                        cumulativeCount = 0;
                        $('#artworkCount').text(cumulativeCount + ' Results');
                    }

                    if (!response.hasMore) {
                        $('#loadMoreArtworks').hide();
                    } else {
                        $('#loadMoreArtworks').show();
                    }
                }

                updateActiveFilters(filters);
                isLoading = false;
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                isLoading = false;
            }
        });
    }

    // Reset all filters
    function resetFilters() {
        currentPage = 1;
        cumulativeCount = 0;
        lastAppliedFilters = null; // Clear stored filters

        if (currentFilterType === 'artist') {
            $('#artistsContainer').empty();
            $('#artist_name, #artist_name_mobile').val('').trigger('change');
            $('#zipCode, #zipCodeMobile').val('');
            $('#Miles, #MilesMobile').val(50).trigger('change');
            $('#Tattoo, #TattooMobile').val('').trigger('change');
            $('#TattooSubject, #TattooSubjectMobile').val('').trigger('change');
            $('#Placement, #PlacementMobile').val('').trigger('change');
        } else {
            $('#artworksContainer').empty();
            $('#zipCode, #zipCodeMobile').val('');
            $('#Miles, #MilesMobile').val(100).trigger('change');
            $('#ImageStyle, #ImageStyleMobile').val('').trigger('change');
            $('#ImageSubject, #ImageSubjectMobile').val('').trigger('change');
            $('#ImagePlacement, #ImagePlacementMobile').val('').trigger('change');
        }

        const filters = getCurrentFilters();
        fetchResults(1, filters);
    }

    // Remove a specific filter
    function removeFilter(filterKey) {
        currentPage = 1;
        cumulativeCount = 0;

        if (currentFilterType === 'artist') {
            $('#artistsContainer').empty();
        } else {
            $('#artworksContainer').empty();
        }

        if (currentFilterType === 'artist') {
            if (filterKey === 'distance') {
                $('#Miles, #MilesMobile').val('').trigger('change');
            } else if (filterKey === 'style') {
                $('#Tattoo, #TattooMobile').val('').trigger('change');
            } else if (filterKey === 'subject') {
                $('#TattooSubject, #TattooSubjectMobile').val('').trigger('change');
            } else if (filterKey === 'placement') {
                $('#Placement, #PlacementMobile').val('').trigger('change');
            } else if (filterKey === 'zip_code') {
                $('#zipCode, #zipCodeMobile').val('');
            } else if (filterKey === 'artist_name') {
                $('#artist_name, #artist_name_mobile').val('').trigger('change');
            }
        } else {
            if (filterKey === 'distance') {
                $('#Miles, #MilesMobile').val('').trigger('change');
            } else if (filterKey === 'zip_code') {
                $('#zipCode, #zipCodeMobile').val('');
            } else if (filterKey === 'style') {
                $('#ImageStyle, #ImageStyleMobile').val('').trigger('change');
            } else if (filterKey === 'subject') {
                $('#ImageSubject, #ImageSubjectMobile').val('').trigger('change');
            } else if (filterKey === 'placement') {
                $('#ImagePlacement, #ImagePlacementMobile').val('').trigger('change');
            }
        }

        const filters = getCurrentFilters();
        delete filters[filterKey];
        fetchResults(1, filters);
    }
    function updateMobileActiveFilters() {
        const filters = getCurrentFilters();
        const $mobileContainer = $('#mobileActiveFiltersContainer');
        $mobileContainer.empty();

        const fieldLabels = {
            'artist_name': 'Artist Name',
            'zip_code': 'Zip Code',
            'distance': 'Distance',
            'style': 'Tattoo Style',
            'subject': 'Tattoo Subject',
            'placement': 'Tattoo Placement'
        };

        const styleMap = {!! json_encode($styles->keyBy('id')) !!};
        const subjectMap = {!! json_encode($subjects->keyBy('id')) !!};
        const placementMap = {!! json_encode($placements->keyBy('id')) !!};
        const artistMap = {!! json_encode($fetchAllartists->keyBy('id')) !!};

        Object.entries(filters).forEach(([key, value]) => {
            if (value && key !== 'filter_type') {
                let displayValue = value;
                let displayKey = fieldLabels[key] || key;

                if (key === 'style' && value && styleMap[value]) {
                    displayValue = styleMap[value].title;
                } else if (key === 'subject' && value && subjectMap[value]) {
                    displayValue = subjectMap[value].title;
                } else if (key === 'placement' && value && placementMap[value]) {
                    displayValue = placementMap[value].title;
                } else if (key === 'distance' && value) {
                    displayValue = value + ' Miles';
                } else if (key === 'artist_name' && value && artistMap[value]) {
                    displayValue = artistMap[value].name;
                }

                const filterTag = `
                    <li>
                        <a class="filter-select remove-filter" data-filter="${key}">
                            ${displayKey}: ${displayValue}
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 11 11" fill="none">
                                    <path d="M10.25 0.75L0.75 10.25M0.75 0.75L10.25 10.25" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </a>
                    </li>
                `;

                $mobileContainer.append(filterTag);
            }
        });
    }
    // Update active filters display
    function updateActiveFilters(filters) {
        const $desktopContainer = $('#activeFiltersContainer');
        const $mobileContainer = $('#mobileActiveFiltersContainer');
        $desktopContainer.empty();
        $mobileContainer.empty();

        const fieldLabels = {
            'artist_name': 'Artist Name',
            'zip_code': 'Zip Code',
            'distance': 'Distance',
            'style': 'Tattoo Style',
            'subject': 'Tattoo Subject',
            'placement': 'Tattoo Placement'
        };

        const styleMap = {!! json_encode($styles->keyBy('id')) !!};
        const subjectMap = {!! json_encode($subjects->keyBy('id')) !!};
        const placementMap = {!! json_encode($placements->keyBy('id')) !!};
        const artistMap = {!! json_encode($fetchAllartists->keyBy('id')) !!};

        Object.entries(filters).forEach(([key, value]) => {
            if (value && key !== 'filter_type') {
                let displayValue = value;
                let displayKey = fieldLabels[key] || key;

                if (key === 'style' && value && styleMap[value]) {
                    displayValue = styleMap[value].title;
                } else if (key === 'subject' && value && subjectMap[value]) {
                    displayValue = subjectMap[value].title;
                } else if (key === 'placement' && value && placementMap[value]) {
                    displayValue = placementMap[value].title;
                } else if (key === 'distance' && value) {
                    displayValue = value + ' Miles';
                } else if (key === 'artist_name' && value && artistMap[value]) {
                    displayValue = artistMap[value].name;
                }

                const filterTag = `
                    <li>
                        <a class="filter-select remove-filter" data-filter="${key}">
                            ${displayKey}: ${displayValue}
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 11 11" fill="none">
                                    <path d="M10.25 0.75L0.75 10.25M0.75 0.75L10.25 10.25" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </a>
                    </li>
                `;

                $desktopContainer.append(filterTag);
                $mobileContainer.append(filterTag);
            }
        });
    }

    // Render artist card
    function renderArtistCard(artist) {
        // Your existing renderArtistCard function
        const artistData = artist.artist_data || {};
        const shopName = artistData.shop_name || 'N/A';
        const hourlyRate = artistData.hourly_rate ? '$' + artistData.hourly_rate + '/hr' : 'N/A';
        const yearsInTrade = artistData.years_in_trade || 'N/A';
        const certifiedProfessionals = artistData.certified_professionals === 'yes';
        const artistUrl = "{{ route('public.artists.show', ['username' => ':username']) }}".replace(':username', artist.username);
        const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";

        return `
            <div class="col-xl-3 col-md-6">
                <article class="artist-card">
                    <a href="${artistUrl}">
                        <div class="artist-media">
                            ${artist.profile_image ?
                                `<img src="${profileImageBaseUrl}/${artist.profile_image}" alt="Tattoo artist ${artist.name}" loading="lazy" onerror="this.src='{{ asset('nouserimg.png') }}'">` :
                                `<img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist ${artist.name}" loading="lazy">`
                            }
                        </div>
                    </a>
                    <div class="artist-body">
                        <h3 class="artist-name">
                            <a href="${artistUrl}">${artist.name}</a>
                            ${certifiedProfessionals ?
                                `<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 26 26" fill="none">
                                    <path d="M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z" fill="#D9D9D9" />
                                    <path d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272" fill="#D9D9D9" />
                                    <path d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>` : ''}
                        </h3>
                        <p class="studio-name">${shopName}</p>
                        <div class="artist-location">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none" class="me-2">
                                <path d="M7.875 9.62498C7.875 10.3212 8.15156 10.9889 8.64384 11.4811C9.13613 11.9734 9.80381 12.25 10.5 12.25C11.1962 12.25 11.8639 11.9734 12.3562 11.4811C12.8484 10.9889 13.125 10.3212 13.125 9.62498C13.125 8.92878 12.8484 8.2611 12.3562 7.76882C11.8639 7.27654 11.1962 6.99998 10.5 6.99998C9.80381 6.99998 9.13613 7.27654 8.64384 7.76882C8.15156 8.2611 7.875 8.92878 7.875 9.62498Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M15.4499 14.5749L11.7373 18.2875C11.4091 18.6153 10.9643 18.7994 10.5004 18.7994C10.0366 18.7994 9.59177 18.6153 9.26363 18.2875L5.55013 14.5749C4.5712 13.5959 3.90455 12.3486 3.63448 10.9907C3.36441 9.63289 3.50306 8.22544 4.03288 6.94638C4.5627 5.66732 5.45991 4.57409 6.61105 3.80493C7.76219 3.03578 9.11555 2.62524 10.5 2.62524C11.8845 2.62524 13.2378 3.03578 14.389 3.80493C15.5401 4.57409 16.4373 5.66732 16.9671 6.94638C17.4969 8.22544 17.6356 9.63289 17.3655 10.9907C17.0955 12.3486 16.4288 13.5959 15.4499 14.5749Z" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            ${artist.city && artist.state ? artist.city + ', ' + artist.state : 'N/A'}
                        </div>
                        <div class="artist-footer">
                            <div class="artist-price">Starting at <strong>${hourlyRate}</strong></div>
                            <div class="artist-exp">${yearsInTrade} years</div>
                        </div>
                    </div>
                </article>
            </div>
        `;
    }
    // Handle artwork loading for 'image' filter type
    /*$(document).on('click', '#loadMoreArtworks', function() {
        if (isLoading) return;
        currentPage++;
        const filters = lastAppliedFilters || getCurrentFilters(); // Use stored filters
        fetchResults(currentPage, filters);
    });*/
    // Load more button (Artwork)
    $(document).on('click', '#loadMoreArtworks', function() {
        if (isLoading) return;
        const filters = lastAppliedFilters || getCurrentFilters();
        fetchResults(++currentPage, filters); // Increment AFTER getting current value
    });






    // Fetch artwork results (for image filter type)
    function fetchArtworkResults(page, filters) {
        if (isLoading) return;
        isLoading = true;

        $.ajax({
            url: "{{ route('public.artists.load-more') }}",
            type: "GET",
            data: { page: page, ...filters, filter_type: 'image' },
            success: function(response) {
                if (page === 1) {
                    $('#artworksContainer').empty();
                    cumulativeCount = 0;
                }

                if (response.artists && response.artists.length > 0) {
                    response.artists.forEach(function(artist) {
                        artist.artworks.forEach(function(artwork) {
                            $('#artworksContainer').append(renderArtworkCard(artist, artwork));
                        });
                    });
                    cumulativeCount += response.artists.length;
                    $('#artworkCount').text(cumulativeCount + ' Results');
                } else if (page === 1) {
                    $('#artworksContainer').html(`
                        <div class="col-12">
                            <div class="artists-notfound-info">
                                <div class="content">
                                    <p>No artworks found.</p>
                                    <p>Try adjusting your filters.</p>
                                </div>
                            </div>
                        </div>
                    `);
                    cumulativeCount = 0;
                    $('#artworkCount').text(cumulativeCount + ' Results');
                }

                if (!response.hasMore) {
                    $('#loadMoreArtworks').hide();
                } else {
                    $('#loadMoreArtworks').show();
                }

                isLoading = false;
            },
            error: function(xhr) {
                console.error(xhr.responseText);
                isLoading = false;
            }
        });
    }

    // Render artwork card
    function renderArtworkCard(artist, artwork) {
        // Your existing renderArtworkCard function
        const artistData = artist.artistData || {};
        const shopName = artistData.shop_name || 'N/A';
        const hourlyRate = artistData.hourly_rate ? '$' + artistData.hourly_rate + '/hr' : 'N/A';
        const yearsInTrade = artistData.years_in_trade || 'N/A';
        const certifiedProfessionals = artistData.certified_professionals === 'yes';
        const artistUrl = "{{ route('public.artists.show', ['username' => ':username']) }}".replace(':username', artist.username);
        const artworkImageBaseUrl = "{{ url('storage/ArtworkImage') }}";
        const profileImageBaseUrl = "{{ url('storage/ProfileImage') }}";
        const fallbackImage = "{{ asset('nouserimg.png') }}";

        const styleTitle = artwork.style ? artwork.style.title : 'N/A';
        const subjectTitle = artwork.subject ? artwork.subject.title : 'N/A';
        const placementTitle = artwork.placement ? artwork.placement.title : 'N/A';

        let imageSrc = fallbackImage;
        if (artwork.image) {
            imageSrc = `${artworkImageBaseUrl}/${artwork.image}`;
        }

        return `
            <div class="col-xl-3 col-md-6">
                <article class="artist-card">
                    <a href="${artistUrl}">
                        <div class="artist-media">
                            <img 
                            src="${imageSrc}"                            
                            alt="Artwork by ${artist.name}" 
                            loading="lazy" 
                            onerror="this.src='${fallbackImage}'; this.onerror=null;">
                        </div>
                    </a>
                    <div class="artist-body">
                        <h3 class="artist-name">
                            <a href="${artistUrl}">${artist.name}</a>
                            ${certifiedProfessionals ?
                                `<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 26 26" fill="none">
                                    <path d="M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z" fill="#D9D9D9" />
                                    <path d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272" fill="#D9D9D9" />
                                    <path d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.4011 4.4011C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.878 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.4011C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.975 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.878 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.878 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.4011 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.878 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>` : ''}
                        </h3>
                        <p class="studio-name">${shopName}</p>
                        <div class="artwork-details">
                            <p><strong>Style:</strong> ${styleTitle}</p>
                            <p><strong>Subject:</strong> ${subjectTitle}</p>
                            <p><strong>Placement:</strong> ${placementTitle}</p>
                        </div>
                        <div class="artist-location">
                            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21"
                                            viewBox="0 0 21 21" fill="none" class="me-2">
                                <path
                                    d="M7.875 9.62498C7.875 10.3212 8.15156 10.9889 8.64384 11.4811C9.13613 11.9734 9.80381 12.25 10.5 12.25C11.1962 12.25 11.8639 11.9734 12.3562 11.4811C12.8484 10.9889 13.125 10.3212 13.125 9.62498C13.125 8.92878 12.8484 8.2611 12.3562 7.76882C11.8639 7.27654 11.1962 6.99998 10.5 6.99998C9.80381 6.99998 9.13613 7.27654 8.64384 7.76882C8.15156 8.2611 7.875 8.92878 7.875 9.62498Z"
                                    stroke="white" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path
                                    d="M15.4499 14.5749L11.7373 18.2875C11.4091 18.6153 10.9643 18.7994 10.5004 18.7994C10.0366 18.7994 9.59177 18.6153 9.26363 18.2875L5.55013 14.5749C4.5712 13.5959 3.90455 12.3486 3.63448 10.9907C3.36441 9.63289 3.50306 8.22544 4.03288 6.94638C4.5627 5.66732 5.45991 4.57409 6.61105 3.80493C7.76219 3.03578 9.11555 2.62524 10.5 2.62524C11.8845 2.62524 13.2378 3.03578 14.389 3.80493C15.5401 4.57409 16.4373 5.66732 16.9671 6.94638C17.4969 8.22544 17.6356 9.63289 17.3655 10.9907C17.0955 12.3486 16.4288 13.5959 15.4499 14.5749Z"
                                    stroke="white" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            ${artist.city && artist.state ? artist.city + ', ' + artist.state : 'N/A'}
                        </div>
                        <div class="artist-footer">
                            <div class="artist-price">Starting at <strong>${hourlyRate}</strong></div>
                            <div class="artist-exp">${yearsInTrade} years</div>
                        </div>
                    </div>
                </article>
            </div>
        `;
    }

    // Toggle radio box active state
    $(document).on('change', 'input[name="artist_type"]', function() {
        $('.radio-box').removeClass('active');
        $(this).closest('.radio-box').addClass('active');
    });

    // Debounce helper
    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }
</script>
@endsection