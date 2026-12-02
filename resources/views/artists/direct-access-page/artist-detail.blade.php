@extends('artists.front-layouts.app')
@section('title', 'TattooMe | Artist Details')
@section('custom-css')
@endsection
@section('content')
<!-- Hero banner -->
<!-- <section class="product-detail-banner bg-image" style="background-image: url('assets/images/detail-banner-bg.png')">
    <div class="container">
        <div class="row">
            <div class="col-md-10 mx-auto">
                <div class="detail-banner-content ms-sm-5 d-flex align-items-center justify-content-center gap-3 gap-xl-4">
                    <img class="img-fluid" src="{{ asset('assets/images/dollor-img.png') }}" alt="img" width="179" height="119">
                    <h1>For Any 2"X2" tattoo one color</h1>
                </div>
            </div>
        </div>
    </div>
</section> -->
<!-- Hero banner with Multiple Banners -->
@if ($displayBanners && $displayBanners->count() > 0)
<section class="product-detail-banner with-slider-banner position-relative h-auto p-0">
    <div class="banner-slide owl-carousel owl-theme" id="hero-banner-carousel">
        @foreach ($displayBanners as $banner)
        <div class="slide-item-img">
            <img class="img-fluid" src="{{ asset('storage/BannerImage/' . $banner->banner_image) }}">
        </div>
        @endforeach
    </div>
</section>
@else
<!-- Default Hero banner when no valid banners exist -->
<section class="product-detail-banner bg-image h-auto p-0 default-banner">
    <img class="img-fluid w-100" src="{{ asset('assets/images/defult-banner-img.png') }}" alt="img" width="1920" height="240">
</section>
@endif

{{-- @if($hasTier2OrHigher) --}}
@if($activeTravels && $activeTravels->count() > 0)
<button class="convention-trigger-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight" aria-controls="offcanvasRight">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 11l19-9-9 19-2-8-8-2z"/>
    </svg>
    Conventions / Guest Spots
</button>
@endif
{{-- @endif --}}

<div class="offcanvas offcanvas-end convention-offcanvas" tabindex="-1" id="offcanvasRight" aria-labelledby="offcanvasRightLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasRightLabel">Travel Destinations</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        @foreach($activeTravels as $travel)
        <!-- Convention Card -->
        <div class="convention-card mt-3">
            <div class="convention-card-bg" data-bg="{{ asset('assets/images/defult-banner-img.png') }}"></div>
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
                    <!-- Location -->
                    <div class="convention-info-item">
                        <div class="convention-info-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                            </svg>
                        </div>
                        @php
                            // Build full address for Google Maps
                            $fullAddress = $travel->address .
                                ($travel->address_line_2 ? ', ' . $travel->address_line_2 : '') .
                                ', ' . $travel->city .
                                ', ' . $travel->state .
                                ' ' . $travel->zip_code .
                                ', ' . $travel->country;
                        @endphp

                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($fullAddress) }}"
                        target="_blank"
                        class="convention-map-link">
                            <div>
                                <span class="convention-info-label">Location</span>
                                <span class="convention-info-main">
                                    {{ $travel->city }}, {{ $travel->state }}
                                </span>


                                <span class="convention-info-sub">
                                    {{ $travel->address }}{{ $travel->address_line_2 ? ', ' . $travel->address_line_2 : '' }}<br>
                                    {{ $travel->zip_code }}, {{ $travel->country }}
                                </span>
                            </div>
                        </a>
                    </div>
                    <!-- Dates -->
                    <div class="convention-info-item">
                        <div class="convention-info-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                        </div>
                        <div>
                            <span class="convention-info-label">Dates</span>
                            <div class="convention-date-range">
                                <span class="convention-info-main">From : <span class="convention-info-sub">{{ $travel->start_date->format('M') }} {{ $travel->start_date->format('j, Y') }}</span></span>
                                <span class="convention-info-main">To : <span class="convention-info-sub">{{ $travel->end_date->format('M') }} {{ $travel->end_date->format('j, Y') }}</span></span>

                            </div>
                        </div>
                    </div>
                </div>
                {{-- @if(!empty($travel->description))
                <div class="convention-description">
                    <p>{{ $travel->description }}</p>
                </div>
                @endif --}}

                {{-- <div class="convention-cta-bar">
                    @if($travel->walk_in_welcome === 'yes') Walk-Ins Welcome @endif
                    &nbsp;•&nbsp; Book Your Spot!
                </div> --}}

                <div class="convention-cta-bar">
                    Walk-Ins Welcome &nbsp;•&nbsp; Book Your Spot!
                </div>
                <div class="convention-card-footer">
                    <strong>Let's Create Something Timeless.</strong>
                </div>


                @if (Auth::guard('customers')->check())
                    <a href="{{ route('tatto-quotes.create') }}?artist={{ urlencode($artist->username) }}&travel={{ $travel->id }}"
                    class="convention-book-btn">
                        Book Now ({{ $artist->name }})
                    </a>
                @else
                    <a href="{{ route('customerLogin') }}?redirect={{ urlencode(route('tatto-quotes.create') . '?artist=' . urlencode($artist->username) . '&travel=' . $travel->id) }}"
                    class="convention-book-btn">
                        Book Now ({{ $artist->name }})
                    </a>
                @endif
            </div>
        </div>
        @endforeach

        @if($activeTravels->count() === 0)
        <div class="text-center py-4">
            <p>No upcoming travel destinations</p>
        </div>
        @endif
    </div>
</div>

<!-- product information -->
<section class="product-detail bg-black py-100">
    <div class="container">
        <div class="row g-3 g-md-4">
            <div class="col-lg-6">
                <div class="product-left position-relative">
                    @if (!empty($artist->profile_image) && Storage::disk('public')->exists('ProfileImage/' . $artist->profile_image))
                    <img src="{{ asset('storage/ProfileImage/' . $artist->profile_image) }}"
                        alt="Tattoo artist {{ $artist->name }}" class="main-img" width="692"
                        height="625" loading="lazy">
                    @else
                    <img src="{{ asset('nouserimg.png') }}" alt="Tattoo artist {{ $artist->name }}"
                        class="main-img" width="692" height="625" loading="lazy">
                    @endif
                    <div class="name-with-social">
                        <h2>{{ $artist->artistData->shop_name ?? 'N/A' }}</h2>
                        @php
                            $hideFeatures = false;
                            if (isset($artist) && $artist->id) {
                                $sub = \App\Models\Subscription::where('user_id', $artist->id)
                                    ->where('is_plan_active', 1)
                                    ->latest()
                                    ->first();
                                if ($sub && in_array($sub->tier_state, ['tier_t', 'tier_l'])) {
                                    $hideFeatures = true;
                                }
                            }
                        @endphp
                        @if(!$hideFeatures)
                        <ul>
                            <li>
                                @if (!empty($artist->artistData->youtube_handle))
                                <a href="{{ $artist->artistData->youtube_handle }}" target="_blank">
                                    <img class="img-fluid" src="{{ asset('assets/images/youtube.png') }}"
                                        alt="youtube" width="26" height="26">
                                </a>
                                @endif
                                @if (!empty($artist->artistData->facebook_handle))
                                <a href="{{ $artist->artistData->facebook_handle }}" target="_blank">
                                    <img class="img-fluid" src="{{ asset('assets/images/facebook.png') }}"
                                        alt="facebook" width="26" height="26">
                                </a>
                                @endif
                                @if (!empty($artist->artistData->twitter_handle))
                                <a href="{{ $artist->artistData->twitter_handle }}" target="_blank">
                                    <img class="img-fluid" src="{{ asset('assets/images/twitter.png') }}"
                                        alt="twitter" width="26" height="26">
                                </a>
                                @endif
                                @if (!empty($artist->artistData->insta_handle))
                                <a href="{{ $artist->artistData->insta_handle }}" target="_blank">
                                    <img class="img-fluid" src="{{ asset('assets/images/instagram.png') }}"
                                        alt="instagram" width="26" height="26">
                                </a>
                                @endif
                                @if (!empty($artist->address))
                                <a
                                    href="https://www.google.com/maps/search/?api=1&query={{ urlencode($artist->address) }}" target="_blank">
                                    <img class="img-fluid" src="{{ asset('assets/images/map.png') }}"
                                        alt="map" width="26" height="26">
                                </a>
                                @endif
                                <!-- {{--@if (!empty($artist->artistData->shop_email))
                                    <a href="mailto:{{ $artist->artistData->shop_email }}">
                                        <img class="img-fluid" src="{{ asset('assets/images/gmail.png') }}"
                                            alt="gmail" width="26" height="26">
                                    </a>
                                @endif --}}-->
                                @if (!empty($artist->artistData->yelp_api))
                                <a href="{{ $artist->artistData->yelp_api }}">
                                    <img class="img-fluid" src="{{ asset('assets/images/yelp.png') }}"
                                        alt="yelp" width="26" height="26">
                                </a>
                                @endif
                                @if (!empty($artist->artistData->google_map_api))
                                <a href="{{ $artist->artistData->google_map_api }}">
                                    <img class="img-fluid"
                                        src="{{ asset('assets/images/google-search.png') }}"
                                        alt="google search" width="26" height="26">
                                </a>
                                @endif
                            </li>
                        </ul>
                        @endif
                    </div>
                </div>
                <!-- Badges Section -->
                @php

                $badges = [];
                // Tattoo Verified and Digital Consent Compliant are always displayed
                $badges[] = [
                'name' => 'Tattoo Verified',
                'icon' => asset('assets/images/badge/tattoo-verified-badge.png'),
                'description' => 'Identity & documents verified by TattooMe.'
                ];
                $badges[] = [
                'name' => 'Digital Consent Compliant',
                'icon' => asset('assets/images/badge/digital-consent-badge.png'),
                'description' => 'Uses TattooMe digital consent system.'
                ];

                // Conditionally add BBP Compliant
                if ($isBbpCompliant) {
                $badges[] = [
                'name' => 'BBP Compliant',
                'icon' => asset('assets/images/badge/bbp-compliant-badge.png'),
                'description' => 'Bloodborne Pathogen certification is current and verified.'
                ];
                }

                // Conditionally add Licensed Artist
                if ($isLicensed) {
                $badges[] = [
                'name' => 'Licensed Artist',
                'icon' => asset('assets/images/badge/licensed-artist-badge.png'),
                'description' => 'State license verified and in good standing.'
                ];
                }

                // Conditionally add Top Rated
                if ($isTopRated) {
                $badges[] = [
                'name' => 'Top Rated',
                'icon' => asset('assets/images/badge/top-rated-badge.png'),
                'description' => 'Highly rated by clients for quality and professionalism.'
                ];
                }
                @endphp

               @php
                    $hideBadges = false;
                    if (isset($artist) && $artist->id) {
                        $subscription = \App\Models\Subscription::where('user_id', $artist->id)
                            ->where('is_plan_active', 1)
                            ->latest()
                            ->first();
                        if ($subscription && in_array($subscription->tier_state, ['tier_t', 'tier_l'])) {
                            $hideBadges = true;
                        }
                    }
                @endphp

                @if(!empty($badges) && !$hideBadges)
                <div class="badges-container d-flex flex-wrap gap-2 gap-md-3 mt-2 mt-md-4">
                    @foreach($badges as $badge)
                    <div class="badge-icon">
                        <img src="{{ $badge['icon'] }}" alt="{{ $badge['name'] }}" class="img-fluid">
                    </div>
                    @endforeach
                </div>
                @endif

            </div>
            <div class="col-lg-6">
                <div class="product-information">
                    <!-- Title -->
                    <div class="product-main-title d-flex align-items-center gap-1 gap-sm-3 flex-wrap">
                        <h2>{{ $artist->name }}
                            @if ($amenities['certified_professionals'] == 'yes')
                            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26"
                                viewBox="0 0 26 26" fill="none">
                                <path
                                    d="M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.40110 4.40110C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.8780 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.40110C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.9750 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.8780 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.8780 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.40110 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.8780 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z"
                                    fill="#D9D9D9" />
                                <path d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272" fill="#D9D9D9" />
                                <path
                                    d="M8.73549 12.6105L11.3188 15.1938L16.4855 10.0272M3.56879 6.41046C3.56879 5.6568 3.86818 4.93401 4.40110 4.40110C4.93401 3.86818 5.6568 3.56879 6.41046 3.56879H7.70213C8.45245 3.56836 9.17216 3.27119 9.70421 2.74213L10.6084 1.83796C10.8725 1.57239 11.1864 1.36165 11.5322 1.21784C11.8780 1.07403 12.2489 1 12.6234 1C12.9979 1 13.3687 1.07403 13.7145 1.21784C14.0603 1.36165 14.3743 1.57239 14.6384 1.83796L15.5425 2.74213C16.0747 3.27171 16.7955 3.56879 17.5446 3.56879H18.8363C19.59 3.56879 20.3127 3.86818 20.8457 4.40110C21.3786 4.93401 21.678 5.6568 21.678 6.41046V7.70213C21.678 8.45129 21.9750 9.17204 22.5046 9.70421L23.4088 10.6084C23.6744 10.8725 23.8851 11.1864 24.0289 11.5322C24.1727 11.8780 24.2468 12.2489 24.2468 12.6234C24.2468 12.9979 24.1727 13.3687 24.0289 13.7145C23.8851 14.0603 23.6744 14.3743 23.4088 14.6384L22.5046 15.5425C21.9756 16.0746 21.6784 16.7943 21.678 17.5446V18.8363C21.678 19.59 21.3786 20.3127 20.8457 20.8457C20.3127 21.3786 19.59 21.678 18.8363 21.678H17.5446C16.7943 21.6784 16.0746 21.9756 15.5425 22.5046L14.6384 23.4088C14.3743 23.6744 14.0603 23.8851 13.7145 24.0289C13.3687 24.1727 12.9979 24.2468 12.6234 24.2468C12.2489 24.2468 11.8780 24.1727 11.5322 24.0289C11.1864 23.8851 10.8725 23.6744 10.6084 23.4088L9.70421 22.5046C9.17216 21.9756 8.45245 21.6784 7.70213 21.678H6.41046C5.6568 21.678 4.93401 21.3786 4.40110 20.8457C3.86818 20.3127 3.56879 19.59 3.56879 18.8363V17.5446C3.56836 16.7943 3.27119 16.0746 2.74213 15.5425L1.83796 14.6384C1.57239 14.3743 1.36165 14.0603 1.21784 13.7145C1.07403 13.3687 1 12.9979 1 12.6234C1 12.2489 1.07403 11.8780 1.21784 11.5322C1.36165 11.1864 1.57239 10.8725 1.83796 10.6084L2.74213 9.70421C3.27119 9.17216 3.56836 8.45245 3.56879 7.70213V6.41046Z"
                                    stroke="black" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            @endif
                        </h2>
                        <span>({{ $artist->artistData->years_in_trade ?? '0' }} Years In Trade)</span>
                    </div>
                    <!-- price -->
                    <div class="price-wrp">${{ $artist->artistData->hourly_rate ?? '0' }} <span>Per Hour</span>
                    </div>
                    <!-- Tags -->

                    <div class="tattoo-profile-container">
                        <ul class="tags-list">

                            @if (!empty($specialties))
                            <li class="tattoo-section-item theme-gold">
                                <div class="tattoo-section-header">
                                    <div class="tattoo-icon-box">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="8" r="7" />
                                            <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88" />
                                        </svg>

                                    </div>

                                    <div>
                                        <strong class="tattoo-section-title">Specialty</strong>

                                    </div>
                                </div>

                                <div class="tags">
                                    @foreach ($specialties as $specialty)
                                    <span class="tattoo-tag-pill">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#aaa" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M12 0C12 7 7 12 0 12C7 12 12 17 12 24C12 17 17 12 24 12C17 12 12 7 12 0Z"/>
                                        </svg>
                                        {{ $specialty['name'] }}
                                    </span>
                                    @endforeach
                                </div>
                            </li>
                            @endif


                            @if (!empty($languagesSpoken))
                            <li class="tattoo-section-item theme-gold">
                                <div class="tattoo-section-header">
                                    <div class="tattoo-icon-box">
                                        <svg xmlns="http://www.w3.org/2000/svg" height="18px" viewBox="0 -960 960 960" width="18px" fill="#fff">
                                            <path d="M325-111.5q-73-31.5-127.5-86t-86-127.5Q80-398 80-480.5t31.5-155q31.5-72.5 86-127t127.5-86Q398-880 480.5-880t155 31.5q72.5 31.5 127 86t86 127Q880-563 880-480.5T848.5-325q-31.5 73-86 127.5t-127 86Q563-80 480.5-80T325-111.5ZM480-162q26-36 45-75t31-83H404q12 44 31 83t45 75Zm-104-16q-18-33-31.5-68.5T322-320H204q29 50 72.5 87t99.5 55Zm208 0q56-18 99.5-55t72.5-87H638q-9 38-22.5 73.5T584-178ZM170-400h136q-3-20-4.5-39.5T300-480q0-21 1.5-40.5T306-560H170q-5 20-7.5 39.5T160-480q0 21 2.5 40.5T170-400Zm216 0h188q3-20 4.5-39.5T580-480q0-21-1.5-40.5T574-560H386q-3 20-4.5 39.5T380-480q0 21 1.5 40.5T386-400Zm268 0h136q5-20 7.5-39.5T800-480q0-21-2.5-40.5T790-560H654q3 20 4.5 39.5T660-480q0 21-1.5 40.5T654-400Zm-16-240h118q-29-50-72.5-87T584-782q18 33 31.5 68.5T638-640Zm-234 0h152q-12-44-31-83t-45-75q-26 36-45 75t-31 83Zm-200 0h118q9-38 22.5-73.5T376-782q-56 18-99.5 55T204-640Z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <strong class="tattoo-section-title">Language Spoken</strong>
                                    </div>
                                </div>

                                <div class="tags">
                                    @foreach ($languagesSpoken as $language)
                                    <span class="tattoo-tag-pill">
                                        <svg xmlns="http://www.w3.org/2000/svg" height="18px" viewBox="0 -960 960 960" width="18px" fill="#aaa">
                                            <path d="M702-334q28 0 54.5-13t48.5-37v-106q-23 3-42.5 7t-36.5 9q-45 14-67.5 35T636-390q0 26 18 41t48 15Zm-23 68q-57 0-90-32.5T556-387q0-52 33-85t106-53q23-6 50.5-11t59.5-9q-2-47-22-68.5T721-635q-26 0-51.5 9.5T604-592l-32-56q33-25 77.5-40.5T740-704q71 0 108 44t37 128v257h-67l-6-45q-28 25-61.5 39.5T679-266Zm-574 11q-11-14-19-23t-16-14q76-33 122-85t66-142H84v-47h182q4-30 6-64t2-72h50q0 38-1.5 71.5T316-566h197v47H334q26 81 75 138.5T523-297q-8 8-15.5 17T489-255q-63-28-112-85.5T298-480q-24 83-71.5 137T105-255Z" />
                                        </svg>
                                        {{ $language }}
                                    </span>
                                    @endforeach
                                </div>
                            </li>
                            @endif


                            @if (!empty($uniqueOfferings))
                            <li class="tattoo-section-item theme-gold">
                                <div class="tattoo-section-header">
                                    <div class="tattoo-icon-box">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275Z" />
                                            <path d="m5 3 1 2.5L8.5 6 6 7 5 9.5 4 7 1.5 6 4 5.5Z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <strong class="tattoo-section-title">Unique Offerings</strong>
                                    </div>
                                </div>

                                <div class="tags">
                                    @foreach ($uniqueOfferings as $offering)
                                    <span class="tattoo-tag-pill">
                                        <svg xmlns="http://www.w3.org/2000/svg" height="14px" viewBox="0 -960 960 960" width="14px" fill="#aaa"><path d="m243-145 63-266L96-590l276-24 108-251 108 252 276 23-210 179 63 266-237-141-237 141Zm430-527 22-89-71-59 94-8 36-84 37 84 93 8-71 59 21 89-80-47-81 47Z"/></svg> {{ $offering }}
                                    </span>
                                    @endforeach
                                </div>
                            </li>
                            @endif


                            @if (!empty($wontDo))
                            <li class="tattoo-section-item theme-red">
                                <div class="tattoo-section-header">
                                    <div class="tattoo-icon-box">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d9534f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                            <line x1="12" y1="9" x2="12" y2="13"></line>
                                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                                        </svg>
                                    </div>
                                    <div>
                                        <strong class="tattoo-section-title">Won't Do</strong>

                                    </div>
                                </div>

                                <div class="tags">
                                    @foreach ($wontDo as $item)
                                    <span class="tattoo-tag-pill">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#d9534f" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                                        </svg>
                                        {{ $item }}
                                    </span>
                                    @endforeach
                                </div>
                            </li>
                            @endif

                        </ul>
                    </div>
                    @php
                        $hideFeatures = false;
                        if (isset($artist) && $artist->id) {
                            $sub = \App\Models\Subscription::where('user_id', $artist->id)
                                ->where('is_plan_active', 1)
                                ->latest()
                                ->first();
                            if ($sub && in_array($sub->tier_state, ['tier_t', 'tier_l'])) {
                                $hideFeatures = true;
                            }
                        }
                    @endphp

                    @if(!$hideFeatures)
                    <div class="booking-info d-flex gap-2 gap-md-3 gap-xl-2 gap-xxl-3 flex-wrap align-items-center">
                        @if (!empty($artist->phone))
                        <a class="small-btn" href="tel:{{ $artist->phone ?? '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="29" height="29"
                                viewBox="0 0 29 29" fill="none">
                                <path
                                    d="M4.16667 1H10.5L13.6667 8.91667L9.70833 11.2917C11.404 14.7299 14.1867 17.5126 17.625 19.2083L20 15.25L27.9167 18.4167V24.75C27.9167 25.5899 27.583 26.3953 26.9892 26.9892C26.3953 27.583 25.5899 27.9167 24.75 27.9167C18.5738 27.5413 12.7486 24.9186 8.37331 20.5434C3.99805 16.1681 1.37533 10.3428 1 4.16667C1 3.32681 1.33363 2.52136 1.92749 1.92749C2.52136 1.33363 3.32681 1 4.16667 1Z"
                                    stroke="white" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </a>
                        @endif
                        @if (!empty($artist->email))
                        <a class="small-btn" href="mailto:{{ $artist->email ?? '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="29" height="29" viewBox="0 0 29 29" fill="none">
                                <path d="M3 6.5H26V22.5H3V6.5Z" stroke="white" stroke-width="2" stroke-linejoin="round" />
                                <path d="M3 6.5L14.5 15L26 6.5" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </a>
                        @endif

                        @if (!empty($artist->artistData->shop_website))
                        {{-- <a class="small-btn" href="{{ $artist->artistData->shop_website }}" target="_blank">
                        <svg xmlns="http://www.w3.org/2000/svg" width="29" height="29" viewBox="0 0 29 29" fill="none">
                            <circle cx="14.5" cy="14.5" r="11.5" stroke="white" stroke-width="2" />
                            <path d="M3 14.5H26" stroke="white" stroke-width="2" />
                            <path d="M14.5 3C17.5 6.5 17.5 22.5 14.5 26" stroke="white" stroke-width="2" />
                            <path d="M14.5 3C11.5 6.5 11.5 22.5 14.5 26" stroke="white" stroke-width="2" />
                        </svg>
                        </a> --}}
                        <a class="small-btn" href="{{ $artist->artistData->shop_website }}" target="_blank">
                            <img src="{{ asset('assets/images/shop-website-icon.png') }}" alt="Website" width="50" height="50">
                        </a>
                        @endif
                        {{-- @if($hasTier2OrHigher && !empty($artist->artistData->matterport_virtual_tour))
                        <a class="virtual-tourbtn" href="javascript:;"
                                target="_blank">
                            <div class="virtual-arrow">
                                <h2>360°</h2>
                                <p>Virtual Tour</p>
                            </div>
                        </a>
                        @endif --}}
                        @if($hasTier2OrHigher && !empty($artist->artistData->matterport_virtual_tour))

                        {{-- @php
                        preg_match('/src="([^"]+)"/', $artist->artistData->matterport_virtual_tour, $matches);
                        $virtualTourUrl = $matches[1] ?? '';
                        @endphp --}}
                        @php
                            $mtData = trim($artist->artistData->matterport_virtual_tour);
                            $virtualTourUrl = '';

                            if (empty($mtData)) {
                                $virtualTourUrl = '';
                            } elseif (str_contains($mtData, '<iframe')) {
                                preg_match('/src="([^"]+)"/', $mtData, $matches);
                                $virtualTourUrl = $matches[1] ?? '';
                            } else {
                                // Direct URL
                                $virtualTourUrl = $mtData;
                            }
                        @endphp

                        @if(!empty($virtualTourUrl))
                        <a class="virtual-tourbtn"
                            href="{{ $virtualTourUrl }}"
                            target="_blank"
                            onclick="window.open(this.href, 'virtualTourWindow', 'width=1200,height=800,resizable=yes,scrollbars=yes'); return false;">

                            <div class="virtual-arrow">
                                <h2>360°</h2>
                                <p>Virtual Tour</p>
                            </div>
                        </a>
                        @endif

                        @endif
                        @if($hasTier2OrHigher && !empty($artist->artistData->introduction_video))
                        @php
                        // Extract URL if it's an iframe
                        if ($artist->artistData->introduction_video_type === 'link') {
                        preg_match('/src="([^"]+)"/', $artist->artistData->introduction_video, $matches);
                        $introVideoUrl = $matches[1] ?? $artist->artistData->introduction_video;
                        } else {
                        $introVideoUrl = asset('storage/IntroductionVideos/' . $artist->artistData->introduction_video);
                        }
                        @endphp

                        @if($hasTier2OrHigher && !empty($artist->artistData->introduction_video))
                        @php
                        if ($artist->artistData->introduction_video_type === 'upload') {
                        $introVideoUrl = asset('storage/IntroductionVideos/' . $artist->artistData->introduction_video);
                        } else {
                        // For link/iframe - extract URL if it's iframe code
                        if (str_contains($artist->artistData->introduction_video, '<iframe')) {
                            preg_match('/src="([^" ]+)"/', $artist->artistData->introduction_video, $matches);
                            $introVideoUrl = $matches[1] ?? $artist->artistData->introduction_video;
                            } else {
                            $introVideoUrl = $artist->artistData->introduction_video;
                            }
                            }
                            @endphp

                            @if(!empty($introVideoUrl))
                            <a class="virtual-tourbtn intro-videobtn"
                                href="{{ $introVideoUrl }}"
                                target="_blank"
                                onclick="window.open(this.href, 'introVideoWindow', 'width=1200,height=800,resizable=yes,scrollbars=yes'); return false;">
                                <img src="{{ asset('assets/images/artist-intro-badge.png') }}" alt="Intro Video" style="width: 60px; height: 60px; object-fit: contain;">

                                {{-- <div class="virtual-arrow">
                                        <h2>🎥</h2>
                                        <p>Intro Video</p>
                                    </div> --}}
                            </a>
                            @endif
                            @endif
                            @endif
                    </div>
                    @endif

                    <!-- buttons -->
                    <div class="booking-info d-flex gap-2 gap-md-3 gap-xl-2 gap-xxl-3 mt-3 mt-sm-4 flex-wrap align-items-center">
                        <!-- <button class="primary-btn">Book Now</button> -->
                        <!-- <button class="primary-btn quote">Get a Quote</button> -->
                        @if (Auth::guard('customers')->check())
                        <a href="{{ route('tatto-quotes.create') }}?artist={{ urlencode($artist->username) }}" class="primary-btn quote">Book Now</a>
                        @else
                        <a href="{{ route('customerLogin') }}?redirect={{ urlencode(route('tatto-quotes.create') . '?artist=' . urlencode($artist->username)) }}"
                            class="primary-btn quote">Book Now</a>
                        @endif
                        @if (Auth::guard('customers')->check())
                        <a href="{{ route('tatto-quotes.create') }}?artist={{ urlencode($artist->username) }}" class="primary-btn quote">Get a
                            Quote</a>
                        @else
                        <a href="{{ route('customerLogin') }}?redirect={{ urlencode(route('tatto-quotes.create') . '?artist=' . urlencode($artist->username)) }}"
                            class="primary-btn quote">Get a Quote</a>
                        @endif
                    </div>
                    @if (!empty($paymentMethods))
                    <!-- Payments Accepted -->
                    <div class="payment-Accepted d-flex align-items-center gap-3 mt-4 flex-wrap">
                        <p>Payments Accepted</p>
                        <div class="pay-method d-flex align-items-center gap-2 gap-sm-3 flex-wrap">
                            @foreach ($paymentMethods as $method)
                            @if ($method == 'Cash')
                            <img class="img-fluid" src="{{ asset('assets/images/cash.png') }}"
                                alt="cash" width="38" height="38">
                            @elseif($method == 'Check')
                            <img class="img-fluid" src="{{ asset('assets/images/check.png') }}"
                                alt="check.png" width="38" height="38">
                            @elseif($method == 'CC')
                            <img class="img-fluid" src="{{ asset('assets/images/CC.png') }}"
                                alt="CC.png" width="38" height="38">
                            @elseif($method == 'Venmo' || $method == 'Venomo')
                            <img class="img-fluid" src="{{ asset('assets/images/venmo.png') }}"
                                alt="venmo" width="38" height="38">
                            @elseif($method == 'Zelle')
                            <img class="img-fluid" src="{{ asset('assets/images/zelle.png') }}"
                                alt="zelle" width="38" height="38">
                            @elseif($method == 'CashApp')
                            <img class="img-fluid" src="{{ asset('assets/images/cashApp.png') }}"
                                alt="cashApp" width="38" height="38">
                            @elseif($method == 'Paypal')
                            <img class="img-fluid" src="{{ asset('assets/images/paypal.png') }}"
                                alt="paypal" width="38" height="38">
                            @elseif($method == 'GooglePay')
                            <img class="img-fluid" src="{{ asset('assets/images/googlepay.png') }}"
                                alt="googlepay" width="38" height="38">
                            @elseif($method == 'ApplePay')
                            <img class="img-fluid" src="{{ asset('assets/images/applePay.png') }}"
                                alt="applePay" width="38" height="38">
                            @endif
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Our Tattoo Collection -->
@if ($carousels && $carousels->count() > 0)
<section class="tattoo-collection pb-100 overflow-hidden" style="background-color: #191919;">
    <h2 class="main-title text-center">My Latest Work</h2>
    <div class="tattoo-slide owl-carousel owl-theme">
        @foreach ($carousels as $carousel)
        <div class="slide-item">
            <img class="img-fluid" src="{{ asset('storage/Carousel/' . $carousel->carousel) }}"
                alt="Tattoo" width="364" height="500">
            @if (!empty($carousel->description))
            <div class="carousel-description">
                <p>{{ $carousel->description }}</p>
            </div>
            @endif
        </div>
        @endforeach

    </div>
    <!-- <div class="text-center">
            <a class="primary-btn mt-4" href="javascript:;">See all {{ $carousels->count() }} more</a>
        </div> -->
</section>
@endif
<!-- Virtual Tour-->
{{-- @if($hasTier2OrHigher && !empty($artist->artistData->matterport_virtual_tour))
<section class="virtual-tour-section pb-100" style="background-color: #191919;">
    <div class="container">
        <h2 class="main-title text-center">Virtual Tour</h2>
        <div class="text-center">
            {!! $artist->artistData->matterport_virtual_tour !!}
        </div>
    </div>
</section>
@endif --}}
<!-- Amenities -->
@php
// Keep only "yes" values
$availableAmenities = array_filter($amenities, fn($value) => $value === 'yes');
@endphp

@if (!empty($availableAmenities))
<section class="amenities text-center bg-black pb-100">
    <div class="container">
        <h2 class="main-title">Amenities</h2>
        <div class="amenities-list">
            <ul>
                @if ($amenities['air_conditioned'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M24 24V6L33.824 9.828C34.3838 10.046 34.8759 10.4085 35.2501 10.8786C35.6243 11.3486 35.8672 11.9094 35.9542 12.5039C36.0412 13.0984 35.9691 13.7053 35.7453 14.2629C35.5215 14.8204 35.1539 15.3087 34.68 15.678L24 24ZM24 24H42L38.172 33.824C37.954 34.3838 37.5915 34.8759 37.1214 35.2501C36.6514 35.6243 36.0906 35.8672 35.4961 35.9542C34.9016 36.0412 34.2947 35.9691 33.7371 35.7453C33.1796 35.5215 32.6913 35.1539 32.322 34.68L24 24ZM24 24L6 23.9998L9.828 14.1758C10.046 13.616 10.4085 13.1239 10.8786 12.7497C11.3486 12.3755 11.9094 12.1326 12.5039 12.0456C13.0984 11.9586 13.7053 12.0307 14.2629 12.2545C14.8204 12.4784 15.3087 12.8459 15.678 13.3198L24 24ZM24 24L24.0001 42L14.1761 38.172C13.6162 37.954 13.1242 37.5915 12.75 37.1214C12.3758 36.6514 12.1328 36.0906 12.0458 35.4961C11.9588 34.9016 12.0309 34.2947 12.2548 33.7371C12.4786 33.1796 12.8462 32.6913 13.3201 32.322L24 24Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Air Conditioned</p>
                </li>
                @endif
                @if ($amenities['water_available'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M15.0044 38.8461C20.2084 43.0561 27.7944 43.0561 32.9964 38.8461C38.2004 34.6361 39.5204 27.43 36.1284 21.754L26.3484 7.23405C25.5084 5.98405 23.7744 5.62805 22.4764 6.44005C22.1506 6.6445 21.8712 6.91499 21.6564 7.23405L11.8704 21.754C8.4804 27.43 9.8004 34.6361 15.0044 38.8461Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Water Available</p>
                </li>
                @endif
                @if ($amenities['coffee_available'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M6 28.0001C7.66 29.2841 10.154 30.0341 13 30.0001C15.846 30.0341 18.34 29.2841 20 28.0001C21.66 26.7161 24.154 25.9661 27 26.0001C29.846 25.9661 32.34 26.7161 34 28.0001M16.0001 6C15.3671 6.45434 14.8542 7.05594 14.5058 7.75285C14.1573 8.44975 13.9838 9.22101 14.0001 10C13.9838 10.779 14.1573 11.5502 14.5058 12.2472C14.8542 12.9441 15.3671 13.5457 16.0001 14M24.0001 6C23.3671 6.45434 22.8542 7.05594 22.5058 7.75285C22.1573 8.44975 21.9838 9.22101 22.0001 10C21.9838 10.779 22.1573 11.5502 22.5058 12.2472C22.8542 12.9441 23.3671 13.5457 24.0001 14M33.4919 33.4519C34.3851 33.8619 35.3654 34.0463 36.3465 33.9887C37.3276 33.9312 38.2796 33.6335 39.1187 33.1218C39.9579 32.6102 40.6585 31.9003 41.159 31.0544C41.6594 30.2086 41.9445 29.2527 41.989 28.2709C42.0335 27.2891 41.8362 26.3114 41.4144 25.4237C40.9925 24.536 40.3591 23.7656 39.5697 23.1801C38.7804 22.5945 37.8593 22.2119 36.8874 22.0657C35.9155 21.9196 34.9226 22.0144 33.9959 22.3419M6 20H34V30C34 33.1826 32.7357 36.2348 30.4853 38.4853C28.2348 40.7357 25.1826 42 22 42H18C14.8174 42 11.7652 40.7357 9.51472 38.4853C7.26428 36.2348 6 33.1826 6 30V20Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Coffee Available</p>
                </li>
                @endif
                @if ($amenities['mask_worn'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M29.9995 26H30.0195M35.9995 26H36.0195M29.9995 33C31.9995 34.334 33.9995 34.334 35.9995 33M17.2636 31.964C17.0096 31.9881 16.7547 32.0001 16.4996 32H13.4996C11.5043 31.9998 9.58117 31.2541 8.1074 29.9091C6.63363 28.5641 5.71566 26.7169 5.53359 24.73L4.39959 12.366C4.3487 11.8121 4.41388 11.2537 4.59097 10.7265C4.76806 10.1992 5.05317 9.71465 5.42808 9.30379C5.80299 8.89293 6.25948 8.56477 6.76837 8.34028C7.27726 8.11578 7.82738 7.99989 8.38359 8H21.6156C22.6765 8 23.6939 8.42143 24.444 9.17157C25.1942 9.92172 25.6156 10.9391 25.6156 12M11.9995 16H12.0195M17.9995 16H18.0195M11.9995 23.9999C13.5275 22.9799 15.0555 22.7399 16.5815 23.2799M26.3836 18H39.6156C40.1718 17.9999 40.7219 18.1158 41.2308 18.3403C41.7397 18.5648 42.1962 18.8929 42.5711 19.3038C42.946 19.7147 43.2311 20.1992 43.4082 20.7265C43.5853 21.2537 43.6505 21.8121 43.5996 22.366L42.4656 34.73C42.2835 36.7169 41.3656 38.5641 39.8918 39.9091C38.418 41.2541 36.4948 41.9998 34.4996 42H31.4996C29.5043 41.9998 27.5812 41.2541 26.1074 39.9091C24.6336 38.5641 23.7157 36.7169 23.5336 34.73L22.3996 22.366C22.3487 21.8121 22.4139 21.2537 22.591 20.7265C22.7681 20.1992 23.0532 19.7147 23.4281 19.3038C23.803 18.8929 24.2595 18.5648 24.7684 18.3403C25.2773 18.1158 25.8274 17.9999 26.3836 18Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Mask Worn</p>
                </li>
                @endif
                @if ($amenities['vaccinated_staff'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M34 6L42 14M38 10L29 19M23 13L35 25M33 23L20 36H12M12 36V28L25 15M12 36L6 42M15 25L18 28M21 19L24 22"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>All Staff fully vaccinated</p>
                </li>
                @endif
                @if ($amenities['wheel_chair_accessible'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M18.0001 22C16.2833 21.9703 14.5877 22.3832 13.0767 23.1989C11.5658 24.0146 10.2903 25.2056 9.37314 26.6572C8.45599 28.1088 7.92808 29.7722 7.84024 31.487C7.75241 33.2018 8.10761 34.9104 8.87164 36.4481C9.63567 37.9859 10.7828 39.301 12.2025 40.2668C13.6222 41.2326 15.2667 41.8165 16.9776 41.9624C18.6885 42.1083 20.4081 41.8111 21.9708 41.0996C23.5336 40.3881 24.8868 39.2862 25.9001 37.9M38 40L30 30H22L28 20L20 14L12 16M30 12C30 13.0609 30.4214 14.0783 31.1716 14.8284C31.9217 15.5786 32.9391 16 34 16C35.0609 16 36.0783 15.5786 36.8284 14.8284C37.5786 14.0783 38 13.0609 38 12C38 10.9391 37.5786 9.92172 36.8284 9.17157C36.0783 8.42143 35.0609 8 34 8C32.9391 8 31.9217 8.42143 31.1716 9.17157C30.4214 9.92172 30 10.9391 30 12Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Wheel Chair Accessible</p>
                </li>
                @endif
                @if ($amenities['bike_parking'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M24 38V30L18 24L28 16L32 22H38M4 36C4 37.5913 4.63214 39.1174 5.75736 40.2426C6.88258 41.3679 8.4087 42 10 42C11.5913 42 13.1174 41.3679 14.2426 40.2426C15.3679 39.1174 16 37.5913 16 36C16 34.4087 15.3679 32.8826 14.2426 31.7574C13.1174 30.6321 11.5913 30 10 30C8.4087 30 6.88258 30.6321 5.75736 31.7574C4.63214 32.8826 4 34.4087 4 36ZM32 36C32 37.5913 32.6321 39.1174 33.7574 40.2426C34.8826 41.3679 36.4087 42 38 42C39.5913 42 41.1174 41.3679 42.2426 40.2426C43.3679 39.1174 44 37.5913 44 36C44 34.4087 43.3679 32.8826 42.2426 31.7574C41.1174 30.6321 39.5913 30 38 30C36.4087 30 34.8826 30.6321 33.7574 31.7574C32.6321 32.8826 32 34.4087 32 36ZM32 10C32 10.5304 32.2107 11.0391 32.5858 11.4142C32.9609 11.7893 33.4696 12 34 12C34.5304 12 35.0391 11.7893 35.4142 11.4142C35.7893 11.0391 36 10.5304 36 10C36 9.46957 35.7893 8.96086 35.4142 8.58579C35.0391 8.21071 34.5304 8 34 8C33.4696 8 32.9609 8.21071 32.5858 8.58579C32.2107 8.96086 32 9.46957 32 10Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Bike Parking</p>
                </li>
                @endif
                @if ($amenities['wifi_available'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M24.0002 36H24.0202M18.3442 30.3442C19.8445 28.8445 21.8789 28.002 24.0002 28.002C26.1216 28.002 28.156 28.8445 29.6562 30.3442M12.6863 24.6861C14.172 23.2003 15.9359 22.0216 17.8772 21.2175C19.8184 20.4134 21.8991 19.9995 24.0003 19.9995C26.1015 19.9995 28.1821 20.4134 30.1234 21.2175C32.0647 22.0216 33.8285 23.2003 35.3143 24.6861M7.03027 19.03C16.4023 9.65601 31.5983 9.65601 41.0303 19.03"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>WiFi Available</p>
                </li>
                @endif
                @if ($amenities['artist_of_the_year'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M26 35V44L30 41L34 44V35M20 38H10C8.93913 38 7.92172 37.5786 7.17157 36.8284C6.42143 36.0783 6 35.0609 6 34V14C6 11.8 7.8 10 10 10H38C39.0609 10 40.0783 10.4214 40.8284 11.1716C41.5786 11.9217 42 12.9391 42 14V34C41.9993 34.7015 41.8141 35.3904 41.4631 35.9977C41.112 36.605 40.6075 37.1093 40 37.46M12 18H36M12 24H18M12 30H16M24 30C24 31.5913 24.6321 33.1174 25.7574 34.2426C26.8826 35.3679 28.4087 36 30 36C31.5913 36 33.1174 35.3679 34.2426 34.2426C35.3679 33.1174 36 31.5913 36 30C36 28.4087 35.3679 26.8826 34.2426 25.7574C33.1174 24.6321 31.5913 24 30 24C28.4087 24 26.8826 24.6321 25.7574 25.7574C24.6321 26.8826 24 28.4087 24 30Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Artist Of the year</p>
                </li>
                @endif
                @if ($amenities['walk_in_welcome'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M14 42L20 34M32 42L28 34L22 28L24 16M24 16L16 18L12 24M24 16L30 22L36 24M24 8C24 8.53043 24.2107 9.03914 24.5858 9.41421C24.9609 9.78929 25.4696 10 26 10C26.5304 10 27.0391 9.78929 27.4142 9.41421C27.7893 9.03914 28 8.53043 28 8C28 7.46957 27.7893 6.96086 27.4142 6.58579C27.0391 6.21071 26.5304 6 26 6C25.4696 6 24.9609 6.21071 24.5858 6.58579C24.2107 6.96086 24 7.46957 24 8Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Walk Ins Welcome</p>
                </li>
                @endif
                {{-- @if ($amenities['certified_professionals'] == 'yes')
                        <li>
                            <div class="box-icon">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    width="48" height="48" viewBox="0 0 48 48"
                                    fill="none">
                                    <path
                                        d="M18 24L22 28L30 20M9.99995 14.3999C9.99995 13.233 10.4635 12.1138 11.2887 11.2887C12.1138 10.4635 13.233 9.99995 14.3999 9.99995H16.3999C17.5617 9.99928 18.6761 9.53915 19.4999 8.71995L20.8999 7.31995C21.3088 6.90875 21.795 6.58243 22.3304 6.35976C22.8659 6.13709 23.4401 6.02246 24.0199 6.02246C24.5998 6.02246 25.174 6.13709 25.7095 6.35976C26.2449 6.58243 26.7311 6.90875 27.1399 7.31995L28.5399 8.71995C29.3639 9.53995 30.4799 9.99995 31.6399 9.99995H33.6399C34.8069 9.99995 35.9261 10.4635 36.7512 11.2887C37.5764 12.1138 38.0399 13.233 38.0399 14.3999V16.3999C38.0399 17.5599 38.4999 18.6759 39.3199 19.4999L40.7199 20.8999C41.1311 21.3088 41.4575 21.795 41.6801 22.3304C41.9028 22.8659 42.0174 23.4401 42.0174 24.0199C42.0174 24.5998 41.9028 25.174 41.6801 25.7095C41.4575 26.2449 41.1311 26.7311 40.7199 27.1399L39.3199 28.5399C38.5007 29.3638 38.0406 30.4781 38.0399 31.6399V33.6399C38.0399 34.8069 37.5764 35.9261 36.7512 36.7512C35.9261 37.5764 34.8069 38.0399 33.6399 38.0399H31.6399C30.4781 38.0406 29.3638 38.5007 28.5399 39.3199L27.1399 40.7199C26.7311 41.1311 26.2449 41.4575 25.7095 41.6801C25.174 41.9028 24.5998 42.0174 24.0199 42.0174C23.4401 42.0174 22.8659 41.9028 22.3304 41.6801C21.795 41.4575 21.3088 41.1311 20.8999 40.7199L19.4999 39.3199C18.6761 38.5007 17.5617 38.0406 16.3999 38.0399H14.3999C13.233 38.0399 12.1138 37.5764 11.2887 36.7512C10.4635 35.9261 9.99995 34.8069 9.99995 33.6399V31.6399C9.99928 30.4781 9.53915 29.3638 8.71995 28.5399L7.31995 27.1399C6.90875 26.7311 6.58243 26.2449 6.35976 25.7095C6.13709 25.174 6.02246 24.5998 6.02246 24.0199C6.02246 23.4401 6.13709 22.8659 6.35976 22.3304C6.58243 21.795 6.90875 21.3088 7.31995 20.8999L8.71995 19.4999C9.53915 18.6761 9.99928 17.5617 9.99995 16.3999V14.3999Z"
                                        stroke="white" stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                            </div>
                            <p>Certified Professionals</p>
                        </li>
                    @endif --}}
                @if ($amenities['consultation_available'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M38.9996 25.1439L23.9996 39.9999L8.99962 25.1439C8.01024 24.1811 7.23091 23.0239 6.71072 21.7451C6.19053 20.4664 5.94075 19.0938 5.9771 17.7137C6.01345 16.3337 6.33515 14.9761 6.92194 13.7265C7.50873 12.4769 8.3479 11.3624 9.3866 10.453C10.4253 9.54368 11.641 8.85924 12.9572 8.44283C14.2735 8.02641 15.6616 7.88703 17.0344 8.03347C18.4071 8.1799 19.7346 8.60898 20.9334 9.29368C22.1321 9.97838 23.1761 10.9039 23.9996 12.0119C24.8267 10.9119 25.8719 9.99451 27.0698 9.31707C28.2678 8.63964 29.5926 8.21676 30.9615 8.07491C32.3304 7.93305 33.7138 8.07526 35.0252 8.49265C36.3366 8.91004 37.5477 9.59361 38.5827 10.5006C39.6178 11.4076 40.4545 12.5184 41.0405 13.7636C41.6265 15.0089 41.9491 16.3616 41.9882 17.7373C42.0274 19.1129 41.7821 20.4819 41.2679 21.7584C40.7536 23.0349 39.9814 24.1915 38.9996 25.1559M23.9996 12L17.4136 18.586C17.0386 18.9611 16.828 19.4697 16.828 20C16.828 20.5303 17.0386 21.0389 17.4136 21.414L18.4996 22.5C19.8796 23.88 22.1196 23.88 23.4996 22.5L25.4996 20.5C26.6931 19.3065 28.3118 18.6361 29.9996 18.6361C31.6874 18.6361 33.3061 19.3065 34.4996 20.5L38.9996 25M24.9996 31L28.9996 35M29.9996 26L33.9996 30"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Consultations available</p>
                </li>
                @endif
                @if ($amenities['parking'] == 'yes')
                <li>
                    <div class="box-icon">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="48" height="48" viewBox="0 0 48 48"
                            fill="none">
                            <path
                                d="M20 32V16H26.668C28.508 16 30 17.79 30 20C30 22.21 28.508 24 26.668 24H20M6 24C6 26.3638 6.46558 28.7044 7.37017 30.8883C8.27475 33.0722 9.60062 35.0565 11.2721 36.7279C12.9435 38.3994 14.9278 39.7252 17.1117 40.6298C19.2956 41.5344 21.6362 42 24 42C26.3638 42 28.7044 41.5344 30.8883 40.6298C33.0722 39.7252 35.0565 38.3994 36.7279 36.7279C38.3994 35.0565 39.7252 33.0722 40.6298 30.8883C41.5344 28.7044 42 26.3638 42 24C42 19.2261 40.1036 14.6477 36.7279 11.2721C33.3523 7.89642 28.7739 6 24 6C19.2261 6 14.6477 7.89642 11.2721 11.2721C7.89642 14.6477 6 19.2261 6 24Z"
                                stroke="white" stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <p>Parking</p>
                </li>
                @endif
            </ul>
        </div>
    </div>
</section>
@endif
<!-- Gallery -->
@if($artworks && $artworks->count() > 0)
<section class="gallery-section text-center py-100" style="background-color: #191919;">
    <div class="container">
        <h2 class="main-title">Gallery</h2>
        <div class="grid-box" id="gallery-container">
            @foreach($artworks as $artwork)
            <div class="card">
                <div class="card-image">
                    <a href="{{ asset('storage/ArtworkImage/' . $artwork->image) }}"
                        data-fancybox="gallery"
                        data-caption="{{ $artwork->title ?? 'ArtworkImage' }}">
                        <img src="{{ asset('storage/ArtworkImage/' . $artwork->image) }}" alt="Artwork">
                    </a>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center">
            @if($artworks->hasMorePages())
            <a class="primary-btn mt-4" href="javascript:;" id="load-more">Load More</a>
            @endif
        </div>
    </div>
</section>
@endif

<!-- Static html Code -->
<!-- <section
    class="gallery-section text-center  py-100"
    style="background-color: #191919;">
    <div class="container">
        <h2 class="main-title">Gallery</h2>
        <div class="grid-box">
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery1.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 1">
                        <img
                            src="{{asset('assets/images/gallery1.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery2.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 2">
                        <img
                            src="{{asset('assets/images/gallery2.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery3.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 3">
                        <img
                            src="{{asset('assets/images/gallery3.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery4.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 4">
                        <img
                            src="{{asset('assets/images/gallery4.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery5.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 5">
                        <img
                            src="{{asset('assets/images/gallery5.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery6.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 6">
                        <img
                            src="{{asset('assets/images/gallery6.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery7.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 7">
                        <img
                            src="{{asset('assets/images/gallery7.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery8.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 8">
                        <img
                            src="{{asset('assets/images/gallery8.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery1.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 1">
                        <img
                            src="{{asset('assets/images/gallery1.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-image">
                    <a
                        href="{{asset('assets/images/gallery2.png')}}"
                        data-fancybox="gallery"
                        data-caption="Caption Images 2">
                        <img
                            src="{{asset('assets/images/gallery2.png')}}"
                            alt="Image Gallery">
                    </a>
                </div>
            </div>
        </div>
        <div class="text-center">
    <a class="primary-btn mt-4" href="javascript:;">Load More</a>
    </div>
    </div>
</section> -->

<!-- Regular Working Hours -->
<section class="regular-opening-hours py-100 bg-black" style="background-color: #191919;">
    <div class="container">
        <div class="row g-3 g-md-4">
            <div class="col-lg-6">
                <div class="map">
                    @if (!empty($artist->address))
                    <iframe src="{{ $googleMapUrl }}" width="100%" height="100%" allowfullscreen=""
                        loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    @else
                    <div class="no-map">No address available</div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hours-info">
                    <h2 class="main-title">Regular Working Hours</h2>
                    <ul>
                        <li>
                            Monday
                            @if ($openingHours['monday']['closed'])
                            <span class="text-danger">Closed</span>
                            @else
                            <span>{{ date('h:iA', strtotime($openingHours['monday']['from'])) }}-{{ date('h:iA', strtotime($openingHours['monday']['to'])) }}</span>
                            @endif
                        </li>
                        <li>
                            Tuesday
                            @if ($openingHours['tuesday']['closed'])
                            <span class="text-danger">Closed</span>
                            @else
                            <span>{{ date('h:iA', strtotime($openingHours['tuesday']['from'])) }}-{{ date('h:iA', strtotime($openingHours['tuesday']['to'])) }}</span>
                            @endif
                        </li>
                        <li>
                            Wednesday
                            @if ($openingHours['wednesday']['closed'])
                            <span class="text-danger">Closed</span>
                            @else
                            <span>{{ date('h:iA', strtotime($openingHours['wednesday']['from'])) }}-{{ date('h:iA', strtotime($openingHours['wednesday']['to'])) }}</span>
                            @endif
                        </li>
                        <li>
                            Thursday
                            @if ($openingHours['thursday']['closed'])
                            <span class="text-danger">Closed</span>
                            @else
                            <span>{{ date('h:iA', strtotime($openingHours['thursday']['from'])) }}-{{ date('h:iA', strtotime($openingHours['thursday']['to'])) }}</span>
                            @endif
                        </li>
                        <li>
                            Friday
                            @if ($openingHours['friday']['closed'])
                            <span class="text-danger">Closed</span>
                            @else
                            <span>{{ date('h:iA', strtotime($openingHours['friday']['from'])) }}-{{ date('h:iA', strtotime($openingHours['friday']['to'])) }}</span>
                            @endif
                        </li>
                        <li>
                            Saturday
                            @if ($openingHours['saturday']['closed'])
                            <span class="text-danger">Closed</span>
                            @else
                            <span>{{ date('h:iA', strtotime($openingHours['saturday']['from'])) }}-{{ date('h:iA', strtotime($openingHours['saturday']['to'])) }}</span>
                            @endif
                        </li>
                        <li>
                            Sunday
                            @if ($openingHours['sunday']['closed'])
                            <span class="text-danger">Closed</span>
                            @else
                            <span>{{ date('h:iA', strtotime($openingHours['sunday']['from'])) }}-{{ date('h:iA', strtotime($openingHours['sunday']['to'])) }}</span>
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <!-- Add this spacer right BEFORE your BBP section -->
        {{-- <!--<div style="height: 30px;"></div>

        @if(!empty($artist->artistData->blood_borne) || !empty($artist->artistData->bbp_expiration))
        <div class="card mb-4" style="background-color: #323232; border: 1px solid #444; margin-top: 20px;">
            <div class="card-header" style="background-color: #323232; border-bottom: 1px solid #444;">
                <h5 class="mb-0 text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                    Bloodborne Pathogen (BBP) Certification
                </h5>
            </div>
            <div class="card-body" style="background-color: #323232;">
                @if(!empty($artist->artistData->blood_borne))
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong style="color: #ccc;">Certification:</strong>
                    </div>
                    <div class="col-md-8">
                        <a href="{{ asset('uploads/blood_borne/' . $artist->artistData->blood_borne) }}"
        target="_blank"
        class="btn btn-sm" style="background-color: #444; color: #fff; border: 1px solid #555;">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
        </svg>
        View Certification
        </a>
    </div>
    </div>
    @endif

    @if(!empty($artist->artistData->bbp_expiration))
    <div class="row mb-3">
        <div class="col-md-4">
            <strong style="color: #ccc;">Expires On:</strong>
        </div>
        <div class="col-md-8">
            <div class="d-flex align-items-center">
                <span class="mr-2" style="color: #fff;">
                    {{ \Carbon\Carbon::parse($artist->artistData->bbp_expiration)->format('F j, Y') }}
                </span>

                @php
                $bbpExpires = \Carbon\Carbon::parse($artist->artistData->bbp_expiration); // 2026-05-01
                $now = \Carbon\Carbon::now(); // 2026-05-06
                $daysLeft = $now->diffInDays($bbpExpires, false); // Returns -5 (expired 5 days ago)
                @endphp

                @if($daysLeft > 60)
                <span class="badge" style="background-color: #28a745; color: #fff; font-size: 0.85em; margin-left:25px">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    Active
                </span>
                @elseif($daysLeft > 0)
                <span class="badge" style="background-color: #ffc107; color: #000; font-size: 0.85em; margin-left:25px">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    Expires in {{ $daysLeft }} days - Renew Soon!
                </span>
                @else
                <span class="badge" style="background-color: #dc3545; color: #fff; font-size: 0.85em; margin-left:25px">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    EXPIRED ({{ abs($daysLeft) }} days ago)
                </span>
                @endif
            </div>
        </div>
    </div>
    @endif
    </div>
    </div>
    @endif --> --}}

    <!-- Spacer between BBP card and PDF box -->
    {{-- <div style="height: 25px;"></div> --}}
    <!-- Dark theme PDF box for Bloodborne Pathogen Certification -->
    @if (!empty($artist->artistData->blood_borne))
    {{-- <div class="pdf-box d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3 gap-sm-4">
                    <div class="pdf-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="57" height="70"
                            viewBox="0 0 57 70" fill="none">
                            <g clip-path="url(#clip0_165_4638)">
                                <path
                                    d="M7.23765 -0.000240038C3.24782 -0.000240038 0 3.2462 0 7.23133V62.7677C0 66.7528 3.24782 69.9993 7.23765 69.9993H49.7531C53.7429 69.9993 56.9908 66.753 56.9908 62.7677V17.1013C56.9908 17.1013 57.1046 15.7641 56.5235 14.4629C55.9787 13.2432 55.0909 12.3942 55.0909 12.3942C55.0887 12.3912 55.0864 12.3883 55.0842 12.3853L44.536 2.05068C44.5302 2.04478 44.5243 2.03894 44.5184 2.03317C44.5184 2.03317 43.6179 1.1766 42.2829 0.604386C40.711 -0.0693692 39.0907 0.00175447 39.0907 0.00175447L39.1149 -0.000488281L7.23765 -0.000240038Z"
                                    fill="#FF2116" />
                                <path
                                    d="M7.2374 2.37524H39.1147C39.1227 2.37533 39.1308 2.37533 39.1388 2.37524C39.1388 2.37524 40.4135 2.38758 41.3459 2.78723C42.2433 3.17187 42.8796 3.75411 42.8838 3.75802C42.8838 3.75803 42.8882 3.7625 42.8882 3.7625L53.4101 14.073C53.4101 14.073 54.044 14.7415 54.3513 15.4295C54.5993 15.9847 54.6145 17.0007 54.6145 17.0007C54.6134 17.0175 54.6127 17.0342 54.6123 17.0511V62.7678C54.6123 65.4784 52.4666 67.6239 49.7528 67.6239H7.2374C4.52367 67.6239 2.37793 65.4786 2.37793 62.7678V7.23145C2.37793 4.52068 4.52367 2.37524 7.2374 2.37524Z"
                                    fill="#F5F5F5" />
                                <path
                                    d="M14.2305 41.6771C12.5942 40.0427 14.3645 37.7968 19.1689 35.4119L22.1919 33.9113L23.3696 31.3375C24.0173 29.9219 24.9841 27.6121 25.5179 26.2046L26.4885 23.6455L25.8197 21.7517C24.9972 19.423 24.704 15.9237 25.2258 14.6653C25.9326 12.9609 28.2477 13.1358 29.1643 14.9628C29.8801 16.3897 29.8069 18.9738 28.9584 22.2327L28.2627 24.9045L28.8755 25.9435C29.2125 26.5149 30.1969 27.8718 31.063 28.9588L32.6909 30.9814L34.7166 30.7173C41.1519 29.8786 43.356 31.3041 43.356 33.3481C43.356 35.9278 38.303 36.1408 34.0597 33.1639C33.1049 32.4941 32.4493 31.8287 32.4493 31.8287C32.4493 31.8287 29.791 32.3692 28.4822 32.7216C27.1313 33.0853 26.4573 33.3131 24.4783 33.9803C24.4783 33.9803 23.784 34.9875 23.3315 35.7197C21.6482 38.4438 19.6827 40.7013 18.2791 41.523C16.7075 42.4429 15.06 42.5056 14.2305 41.6771ZM16.7983 40.7607C17.7181 40.1929 19.5797 37.9936 20.8684 35.9524L21.3901 35.126L19.0145 36.3191C15.3452 38.1619 13.6666 39.8986 14.5395 40.9492C15.0298 41.5393 15.6164 41.4904 16.7983 40.7607ZM40.632 34.0784C41.5317 33.449 41.4011 32.1807 40.384 31.6693C39.5925 31.2713 38.9545 31.1895 36.8983 31.2199C35.6347 31.3059 33.6029 31.5603 33.2585 31.6376C33.2585 31.6376 34.3747 32.4082 34.8703 32.6914C35.53 33.0678 37.1332 33.7664 38.3036 34.1243C39.4582 34.4773 40.126 34.4401 40.632 34.0784ZM31.0488 30.0999C30.5044 29.5282 29.5786 28.3351 28.9915 27.4484C28.2237 26.4426 27.8387 25.733 27.8387 25.733C27.8387 25.733 27.2775 27.536 26.8171 28.621L25.3807 32.1673L24.9643 32.9717C24.9643 32.9717 27.1783 32.2466 28.3047 31.9527C29.4979 31.6414 31.9193 31.1658 31.9193 31.1658L31.0488 30.0999ZM27.9605 17.7291C28.0994 16.5651 28.1583 15.4027 27.7839 14.8166C26.7453 13.6825 25.4918 14.6282 25.7041 17.3244C25.7755 18.2315 26.0011 19.7820 26.3027 20.7376L26.8511 22.4752L27.2370 21.1665C27.4493 20.4468 27.7748 18.8999 27.9605 17.7291Z"
                                    fill="#FF2116" />
                                <path
                                    d="M17.0127 49.2456H19.6692C20.5181 49.2456 21.2071 49.3267 21.7363 49.4890C22.2655 49.6460 22.7109 49.9993 23.0724 50.5488C23.4339 51.0931 23.6147 51.7499 23.6147 52.5193C23.6147 53.2258 23.4680 53.8329 23.1746 54.3406C22.8812 54.8483 22.4856 55.2147 21.9878 55.4397C21.4953 55.6647 20.7355 55.7773 19.7085 55.7773H18.7890V59.9616H17.0127V49.2456ZM18.7890 50.6195V54.3563H19.6692C20.4552 54.3563 20.9975 54.2098 21.2961 53.9167C21.6001 53.6236 21.7520 53.1473 21.7520 52.4879C21.7520 51.9959 21.6524 51.5981 21.4533 51.2946C21.2542 50.9858 21.0342 50.7974 20.7931 50.7294C20.5574 50.6561 20.1827 50.6194 19.6692 50.6194L18.7890 50.6195ZM24.9744 49.2456H27.3873C28.5558 49.2456 29.4884 49.4523 30.1853 49.8658C30.8874 50.2792 31.4166 50.8942 31.7729 51.7107C32.1345 52.5271 32.3152 53.4326 32.3152 54.4270C32.3152 55.4737 32.1528 56.4079 31.8279 57.2296C31.5083 58.0461 31.0158 58.7055 30.3503 59.2080C29.6901 59.7104 28.7470 59.9616 27.5209 59.9616H24.9744V49.2456ZM26.7507 50.6665V58.5407H27.4895C28.5217 58.5407 29.2710 58.1848 29.7373 57.4730C30.2036 56.7560 30.4368 55.8008 30.4368 54.6075C30.4368 51.9802 29.4544 50.6665 27.4895 50.6665H26.7507ZM34.0208 49.2456H39.9783V50.6665H35.7970V53.8696H39.1452V55.2905H35.7970V59.9616H34.0208V49.2456Z"
                                    fill="#2C2C2C" />
                            </g>
                            <defs>
                                <clipPath id="clip0_165_4638">
                                    <rect width="57" height="70" fill="white" />
                                </clipPath>
                            </defs>
                        </svg>
                    </div>
                    <span>PDF view of BloodBorne Pathogen</span>
                </div>
                <a href="{{ asset('uploads/blood_borne/' . $artist->artistData->blood_borne) }}"
    class="download-pdf border-0 p-0" target="_blank" download>
    <svg xmlns="http://www.w3.org/2000/svg" width="47" height="47" viewBox="0 0 47 47"
        fill="none">
        <path
            d="M7.83301 33.2916V37.2083C7.83301 38.2470 8.24566 39.2432 8.98017 39.9778C9.71469 40.7123 10.7109 41.1249 11.7497 41.1249H35.2497C36.2884 41.1249 37.2847 40.7123 38.0192 39.9778C38.7537 39.2432 39.1663 38.2470 39.1663 37.2083V33.2916M13.708 21.5416L23.4997 31.3333M23.4997 31.3333L33.2913 21.5416M23.4997 31.3333V7.83325"
            stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    </a>
    </div> --}}
    @endif
    </div>
</section>
@endsection
@section('custom-js')
<script>
    $(document).ready(function() {
        // Apply convention card background images from data-bg attribute
        document.querySelectorAll('.convention-card-bg[data-bg]').forEach(function(el) {
            el.style.backgroundImage = 'url(' + el.getAttribute('data-bg') + ')';
        });

        // Initialize hero banner carousel if banners exist
        if ($('#hero-banner-carousel').length > 0) {
            $('#hero-banner-carousel').owlCarousel({
                loop: true,
                margin: 10,
                nav: false,
                dots: true,
                autoplayTimeout: 5000,
                autoplayHoverPause: true,
                responsive: {
                    0: {
                        items: 1
                    },
                    600: {
                        items: 1
                    },
                    1000: {
                        items: 1
                    }
                }
            });
        }
    });
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.js"></script>
<script>
    $('[data-fancybox="gallery"]').fancybox({
        buttons: [
            "slideShow",
            "thumbs",
            "zoom",
            "fullScreen",
            "share",
            "close"
        ],
        loop: false,
        protect: true
    });
    let page = 1;
    $(document).ready(function() {
        // Load more artworks
        $('#load-more').on('click', function() {
            page++;
            $.ajax({
                url: '{{ route("artist.artworks.loadMore", ["username" => $artist->username]) }}',
                type: 'GET',
                data: {
                    page: page
                },
                success: function(response) {
                    if (response.data.length > 0) {
                        response.data.forEach(function(artwork) {
                            $('#gallery-container').append(`
                                    <div class="card">
                                        <div class="card-image">
                                            <a href="{{ url('/storage/ArtworkImage') }}/${artwork.image}"
                                            data-fancybox="gallery"
                                            data-caption="${artwork.title ?? 'ArtworkImage'}">
                                                <img src="{{ url('/storage/ArtworkImage') }}/${artwork.image}" alt="Artwork">
                                            </a>
                                        </div>
                                    </div>
                                `);
                        });
                    }
                    if (!response.hasMore) {
                        $('#load-more').hide();
                    }
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                }
            });
        });


        // // Smooth scroll to Virtual Tour section when clicking the button
        // $('.virtual-tourbtn').on('click', function(e) {
        //     e.preventDefault(); // Prevent default anchor behavior
        //     $('html, body').animate({
        //         scrollTop: $('.virtual-tour-section').offset().top - 100 // Adjust offset if needed (e.g., for fixed headers)
        //     }, 800); // 800ms animation duration
        // });

    });
</script>
@endsection