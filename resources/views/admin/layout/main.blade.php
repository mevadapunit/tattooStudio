{{-- resources/views/admin/layout/main.blade.php --}}
@php
    $currentRoute = Route::currentRouteName();
    $isReferral = str_contains($currentRoute, 'Referral');
    $isProfile = str_contains($currentRoute, 'profile') || str_contains($currentRoute, 'ach');
    $expanses = str_contains($currentRoute, 'expanses');
    $isTravel = str_contains($currentRoute, 'travel');
    $report = str_contains($currentRoute, 'admin.report.index'); // 1099
    $artistReport = str_contains($currentRoute, 'admin.artist.report'); // Artist Report
    $tutorial = str_contains($currentRoute, 'tutorial');

    // Check if artist has Premium or higher subscription
    $hasTier2OrHigher = true; // Default to true for non-artists (admins/sales)
    if (Auth::guard('artists')->check()) {
        $artist = Auth::guard('artists')->user();
        $highestSubscription = \App\Models\Subscription::where('user_id', $artist->id)
            ->where('is_plan_active', 1)
            ->where('status', 'Paid')
            ->orderBy('subscription_plan', 'DESC')
            ->first();

        if (!$highestSubscription) {
            $hasTier2OrHigher = false;
        } else {
            $tier2Plan = \App\Models\SubscriptionPlan::where('id', 2)->first();
            $tier2Price = $tier2Plan ? $tier2Plan->price : 50;
            $hasTier2OrHigher = $highestSubscription->subscription_plan >= $tier2Price;
        }
    }

@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Include the timezone script component -->

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- theme meta -->
    <meta name="theme-name" content="focus" />

    <title>@yield('title')</title>
    <!-- ================= Favicon ================== -->
    <!-- Standard -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    {{--
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}"> --}}

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    {{--
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}"> --}}

    {{--
    <link rel="shortcut icon" href="http://placehold.it/64.png/000/fff"> --}}
    <!-- Retina iPad Touch Icon-->
    <link rel="apple-touch-icon" sizes="144x144" href="http://placehold.it/144.png/000/fff">
    <!-- Retina iPhone Touch Icon-->
    <link rel="apple-touch-icon" sizes="114x114" href="http://placehold.it/114.png/000/fff">
    <!-- Standard iPad Touch Icon-->
    <link rel="apple-touch-icon" sizes="72x72" href="http://placehold.it/72.png/000/fff">
    <!-- Standard iPhone Touch Icon-->
    <link rel="apple-touch-icon" sizes="57x57" href="http://placehold.it/57.png/000/fff">
    <!-- Styles -->

    <link href="{{ asset('admin-asset/css/lib/font-awesome.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="{{ asset('admin-asset/css/lib/themify-icons.css') }}" rel="stylesheet">

    <link href="{{ asset('admin-asset/css/lib/menubar/sidebar.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-asset/css/lib/bootstrap.min.css') }}" rel="stylesheet">
    <!-- Select2 CSS -->
    <link href="{{ asset('admin-asset/css/lib/select2/select2.min.css') }}" rel="stylesheet">
    <!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" /> -->

    <!-- <link href="{{ asset('admin-asset/css/style.css') }}" rel="stylesheet"> -->
    <link href="{{ asset('admin-asset/css/style.css') }}?v={{ time() }}" rel="stylesheet">

    @yield('style')
    <style>
        .notifications-navbar .ntf-list .active {
            background-color: #f3f3f3;
        }

        /* Custom switch styling */
        .custom-switch {
            padding-left: 0;
            display: flex;
            align-items: center;
            gap: 0px;
        }

        .custom-switch .custom-control-input~.custom-control-label {
            margin-left: 0.5rem;
        }

        .custom-switch .custom-control-label {
            cursor: pointer;
            font-size: 0.9rem;
            color: #495057;
            order: 2;
        }

        .custom-switch .custom-control-input~.custom-control-label::before {
            width: 2rem;
            height: 1rem;
            pointer-events: all;
            border-radius: 1rem;
            background-color: #adb5bd;
            border: 1px solid #ced4da;
            transition: background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out, transform 0.15s ease-in-out;
            outline: 0;
            box-shadow: unset
        }

        .custom-switch .custom-control-input:checked~.custom-control-label::before {
            background-color: #007bff;
            border-color: #007bf;
        }

        .custom-switch .custom-control-input~.custom-control-label::after {
            width: 0.85rem;
            height: 0.85rem;
            border-radius: 50%;
            background-color: #fff;
            transition: transform 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
            outline: 0;
            box-shadow: unset
        }

        .custom-switch .custom-control-input:checked~.custom-control-label::after {
            transform: translateX(1rem);
        }

        .custom-control-label,
        .custom-control-input {
            position: unset;
        }

        .custom-control-label::after {
            position: absolute;
            top: .32rem;
            left: -1.4rem;
            display: block;
            width: 1rem;
            height: 1rem;
            content: "";
            background-repeat: no-repeat;
            background-position: center center;
            background-size: 50% 50%;
        }

        .ntf-list li {
            cursor: pointer;
        }
    </style>
    <style>
        .sidebar li.report-disabled>a {
            color: #999 !important;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .sidebar li.report-disabled>a:hover {
            color: #999 !important;
            background: transparent !important;
        }
    </style>

</head>

<body>

    <div class="sidebar sidebar-hide-to-small sidebar-shrink sidebar-gestures">
        <div class="nano">
            <div class="nano-content">
                <ul>
                    <div class="logo">
                        <a href="#"><span>TattooMe -
                                {{ \App\Http\Middleware\RestrictStudioAdmin::isStudioAdmin() ? 'Artist Studio' : (Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : 'Sales')) }}</span></a>
                    </div>

                    @if (\App\Http\Middleware\RestrictStudioAdmin::isStudioAdmin())
                        {{-- Studio Admin (artist receptionist): Dashboard, Walk In, Appointments only --}}
                        <li class="{{ request()->routeIs('artists.dashboard') || request()->routeIs('admin.notifications') ? 'active' : '' }}">
                            <a href="{{ route('artists.dashboard') }}" style="display: flex; align-items: center; gap: 8px">
                                <img src="{{ asset('./admin-asset/icons/dashboard.png') }}" width="20" alt="" style="filter: invert(1);">
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('artists.getWalkIn') || request()->routeIs('artists.getWalkInArchive') ? 'active' : '' }}">
                            <a href="{{ route('artists.getWalkIn') }}" style="display: flex; align-items: center; gap: 8px">
                                <img src="{{ asset('./admin-asset/icons/walkin.png') }}" width="15" alt="" style="filter: invert(1);">
                                <span>Walk In</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('admin.getAppointment') || request()->routeIs('appoinment.getArchives') ? 'active' : '' }}">
                            <a href="{{ route('admin.getAppointment') }}" style="display: flex; align-items: center; gap: 1px">
                                <i class="ti-calendar"></i> Appointments
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('studioAdmin.logout') }}"><i class="ti-close"></i> Logout</a>
                        </li>
                    @else

                    @if (Auth::guard('admins')->check() || Auth::guard('sales')->check())
                        <li
                            class="{{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.notifications') ? 'active' : '' }}">
                            <a href="{{ route('admin.dashboard') }}"
                                style="display: flex; align-items: center; gap: 8px">
                                <img src="{{ asset('./admin-asset/icons/dashboard.png') }}" width="20"
                                    alt="" style="filter: invert(1);">
                                <span>Dashboard</span>
                            </a>
                        </li>
                    @elseif (Auth::guard('artists')->check())
                        <li
                            class="{{ request()->routeIs('artists.dashboard') || request()->routeIs('admin.notifications') ? 'active' : '' }}">
                            <a href="{{ route('artists.dashboard') }}"
                                style="display: flex; align-items: center; gap: 8px">
                                <img src="{{ asset('./admin-asset/icons/dashboard.png') }}" width="20"
                                    alt="" style="filter: invert(1);">
                                <span>Dashboard</span>
                            </a>
                        </li>
                    @else
                        <li><a href="{{ route('admin.dashboard') }}"
                                style="display: flex; align-items: center; gap: 8px"><img
                                    src="{{ asset('./admin-asset/icons/dashboard.png') }}" width="20"
                                    alt="" style=" filter: invert(1);">
                                <span>Dashboard</span> </a></li>
                    @endif

                    <!-- {{-- @if (Auth::guard('artists')->check() || Auth::guard('admins')->check() || Auth::guard('sales')->check()) --}} -->
                    @if (Auth::guard('artists')->check())
                        <li
                            class="{{ request()->routeIs('artists.getWalkIn') || request()->routeIs('artists.getWalkInArchive') ? 'active' : '' }}">
                            <a href="{{ route('artists.getWalkIn') }}"
                                style="display: flex; align-items: center; gap: 8px">
                                <img src="{{ asset('./admin-asset/icons/walkin.png') }}" width="15" alt=""
                                    style="filter: invert(1);">
                                <span>Walk In</span>
                            </a>
                        </li>
                    @endif
                    <li
                        class="{{ request()->routeIs('admin.getQuote') || request()->routeIs('admin.quoteArchive') ? 'active' : '' }}">
                        <a href="{{ route('admin.getQuote') }}" style="display: flex; align-items: center; gap: 8px">
                            <img src="{{ asset('./admin-asset/icons/quote.png') }}" width="20" alt=""
                                style="filter: invert(1);">
                            <span>Quote</span>
                        </a>
                    </li>

                    <li
                        class="{{ request()->routeIs('admin.getAppointment') || request()->routeIs('appoinment.getArchives') || request()->routeIs('admin.makePaymentForm') ? 'active' : '' }}">
                        <a href="{{ route('admin.getAppointment') }}"
                            style="display: flex; align-items: center; gap: 1px">
                            <i class="ti-calendar"></i> Appointments
                        </a>
                    </li>
                    <li
                        class="{{ request()->routeIs('admin.deposit-slips') || request()->routeIs('admin.AddpaymentForm') || request()->routeIs('admin.showInstallments') || request()->routeIs('admin.addInstallment') || request()->routeIs('admin.paymentview') || request()->routeIs('deposit.getArchives') ? 'active' : '' }}">
                        <a href="{{ route('admin.deposit-slips') }}"
                            style="display: flex; align-items: center; gap: 8px">
                            <img src="{{ asset('./admin-asset/icons/deposit.png') }}" width="23" alt="">
                            <span>Payments</span>
                        </a>
                    </li>

                    {{-- <li><a href="{{ route('admin.getAcceptPayment') }}"><i class="ti-credit-card"></i>Accept
                            Payment</a></li> --}}

                    <li
                        class="{{ request()->routeIs('admin.customers') || request()->routeIs('admin.addCustomer') || request()->routeIs('admin.editCustomer') || request()->routeIs('artists.view-user-details') ? 'active' : '' }}">
                        <a href="{{ route('admin.customers') }}" style="display: flex; align-items: center; gap: 8px">
                            <img src="{{ asset('./admin-asset/icons/customers.png') }}" width="20" alt=""
                                style="filter: invert(1);">
                            <span>Customers</span>
                        </a>
                    </li>


                    @if (Auth::guard('artists')->check())
                        <!-- <li><a href="{{ route('artists.profile') }}"><i class="ti-user"></i>Profile </a></li> -->
                        {{-- <li><a href="{{ url('/user/artist-profile#profileHours') }}"><i class="ti-time"></i>Hours </a>
                    </li> --}}
                    @else
<li
                             class="{{ request()->routeIs('artists.create') || request()->routeIs('artists.index') || request()->routeIs('artists.show') || request()->routeIs('artists.edit') || request()->routeIs('admin.impersonateartist') || request()->routeIs('admin.artist-requests.index') || request()->routeIs('admin.artist-requests.show') || request()->routeIs('admin.artist-subscriptions*') ? 'active' : '' }}">
                             <a class="sidebar-sub-toggle">
                                 <i class="ti-user"></i> Artist Management
                                 <span class="sidebar-collapse-icon ti-angle-down"></span>
                             </a>
                             <ul
                                 class="{{ request()->routeIs('artists.create') || request()->routeIs('artists.index') || request()->routeIs('artists.show') || request()->routeIs('artists.edit') || request()->routeIs('admin.impersonateartist') || request()->routeIs('admin.artist-requests.index') || request()->routeIs('admin.artist-requests.show') || request()->routeIs('admin.artist-subscriptions*') ? 'd-block' : '' }}">
                                <li class="{{ request()->routeIs('artists.create') ? 'active' : '' }}">
                                    <a href="{{ route('artists.create') }}">
                                        <i class="fas fa-user-plus"></i>Add Artist
                                    </a>
                                </li>
                                <li class="{{ request()->routeIs('artists.index') || request()->routeIs('artists.show') || request()->routeIs('artists.edit') || request()->routeIs('admin.impersonateartist') ? 'active' : '' }}">
                                    <a href="{{ route('artists.index') }}">
                                        <i class="fas fa-users"></i>All Artists
                                    </a>
                                </li>
                                @if (Auth::guard('admins')->check())
                                <li class="{{ request()->routeIs('admin.artist-requests.index') || request()->routeIs('admin.artist-requests.show') ? 'active' : '' }}">
                                    <a href="{{ route('admin.artist-requests.index') }}">
                                        <i class="fas fa-user-clock"></i> Artist Acc. Request

                                    </a>
                                </li>
                                @endif
                                @if (Auth::guard('admins')->check())
                                <li class="{{ request()->routeIs('admin.artist-subscriptions*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.artist-subscriptions.index') }}">
                                        <i class="fas fa-credit-card"></i> Artist Subscription
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </li>

                        @if (Auth::guard('admins')->check())
                            <li
                                class="{{ request()->routeIs('sales.create') || request()->routeIs('sales.index') || request()->routeIs('sales.edit') || request()->routeIs('sales.show') ? 'active' : '' }}">
                                <a class="sidebar-sub-toggle">
                                    <i class="ti-user"></i> Sales Management
                                    <span class="sidebar-collapse-icon ti-angle-down"></span>
                                </a>
                                <ul
                                    class="{{ request()->routeIs('sales.create') || request()->routeIs('sales.index') || request()->routeIs('sales.edit') || request()->routeIs('sales.show') ? 'd-block' : '' }}">
                                    <li class="{{ request()->routeIs('sales.create') ? 'active' : '' }}">
                                        <a href="{{ route('sales.create') }}"><i class="fas fa-user-plus"></i>Add Sales Person</a>
                                    </li>
                                    <li
                                        class="{{ request()->routeIs('sales.index') || request()->routeIs('sales.edit') || request()->routeIs('sales.show') ? 'active' : '' }}">
                                        <a href="{{ route('sales.index') }}"><i class="fas fa-users"></i>All Sales Person</a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                    @endif

                    @if (Auth::guard('artists')->check())
                        {{-- <li><a href="{{ route('artists.getForm') }}"><i class="ti-upload"></i> Artwork</a></li> --}}
                        <li
                            class="{{ request()->routeIs('artists.getArtistWiseArtwork') || request()->routeIs('artist.editArtwork') || request()->routeIs('artists.getForm') ? 'active' : '' }}">
                            <a href="{{ route('artists.getArtistWiseArtwork') }}"
                                style="display: flex; align-items: center; gap: 2px">
                                <i class="ti-image"></i> Artwork
                            </a>
                        @else
                        <li
                            class="{{ request()->routeIs('artworks.create') || request()->routeIs('artworks.index') || request()->routeIs('artworks.edit') || request()->routeIs('artworks.show') ? 'active' : '' }}">
                            <a class="sidebar-sub-toggle">
                                <i class="ti-bar-chart-alt"></i> Artwork Management
                                <span class="sidebar-collapse-icon ti-angle-down"></span>
                            </a>
                            <ul
                                class="{{ request()->routeIs('artworks.create') || request()->routeIs('artworks.index') || request()->routeIs('artworks.edit') || request()->routeIs('artworks.show') ? 'd-block' : '' }}">
                                <li class="{{ request()->routeIs('artworks.create') ? 'active' : '' }}">
                                    <a href="{{ route('artworks.create') }}"> <i class="fas fa-plus-circle"></i>Add Artwork</a>
                                </li>
                                <li
                                    class="{{ request()->routeIs('artworks.index') || request()->routeIs('artworks.edit') || request()->routeIs('artworks.show') ? 'active' : '' }}">
                                    <a href="{{ route('artworks.index') }}"><i class="fas fa-images"></i>All Artworks</a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.allComment') }}"><i class="fas fa-comments"></i>All Comments</a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if (Auth::guard('artists')->check())
                        @php
                            $currentRoute = Route::currentRouteName();
                            $isReferral = str_contains($currentRoute, 'Referral');
                            $isProfile = str_contains($currentRoute, 'profile');
                            $isAch = str_contains($currentRoute, 'ach');
                            $isTravel = str_contains($currentRoute, 'travel');
                            $isBanner =
                                str_contains($currentRoute, 'Banner') ||
                                str_contains($currentRoute, 'banner') ||
                                str_contains($currentRoute, 'bgetForm');
                            $isCarousel =
                                str_contains($currentRoute, 'Carousel') ||
                                str_contains($currentRoute, 'carousel') ||
                                str_contains($currentRoute, 'cgetForm');

                            $tutorial = str_contains($currentRoute, 'tutorial');
                        @endphp

                        <li
                            class="sidebar-sub-toggle {{ $isReferral || $isProfile || $isAch || $isTravel || $isBanner || $isCarousel || $tutorial ? 'active' : '' }}">
                            <a class="sidebar-sub-toggle">
                                <i class="ti-user"></i> Profile
                                <span class="sidebar-collapse-icon ti-angle-down"></span>
                            </a>

                            <ul
                                class="{{ $isReferral || $isProfile || $isAch || $isBanner || $isTravel || $isCarousel || $tutorial ? 'd-block' : '' }}">

                                <li class="{{ $isProfile ? 'active' : '' }}">
                                    <a href="{{ route('artists.profile') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-user"></i> My Profile
                                    </a>
                                </li>

                                <!-- REFERRAL MENU -->
                                <li class="{{ $isReferral ? 'active' : '' }}">
                                    <a href="{{ route('admin.Referrals') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-share"></i> Referrals
                                    </a>
                                </li>

                                <li
                                    class="{{ request()->routeIs('artists.getArtistWiseBanner') || request()->routeIs('artists.bgetForm') || request()->routeIs('artists.getArtistWiseBanneredit') ? 'active' : '' }}">
                                    <a href="{{ route('artists.getArtistWiseBanner') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-layers"></i> Banner
                                    </a>
                                </li>

                                <li
                                    class="{{ request()->routeIs('artists.getArtistWiseCarousel') || request()->routeIs('artists.cgetForm') || request()->routeIs('artists.getArtistWiseCarouseledit') ? 'active' : '' }}">
                                    <a href="{{ route('artists.getArtistWiseCarousel') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-layout-slider"></i> Carousel
                                    </a>
                                </li>

                                <li
                                    class="{{ request()->routeIs('travel.index') || request()->routeIs('travel.create') || request()->routeIs('travel.edit') || request()->routeIs('travel.show') ? 'active' : '' }}">
                                    <a href="{{ route('travel.index') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-truck"></i> Traveling
                                    </a>
                                </li>
                                {{-- <li class="{{ !$hasTier2OrHigher ? 'report-disabled' : '' }}">
                                <a href="{{ !$hasTier2OrHigher ? '#' : route('travel.index') }}"
                                    style="display: flex; align-items: center; gap: 8px" {{ !$hasTier2OrHigher
                                    ? 'onclick="return false;"' : '' }}>
                                    <i class="ti-truck"></i>Traveling
                                </a>
                            </li> --}}


                               <li>
                                    <a href="{{ route('artists.social_media_post') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <img src="{{ asset('./admin-asset/icons/meta.png') }}"
                                            height="30" width="30" alt=""
                                            style="margin-left: -5px;">
                                        <span style="margin-left: 5px;">Meta</span>
                                    </a>
                                </li>


                               <li>
                                    <a href="{{ route('admin.allComment') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-comment" style="margin-left: 2px;"></i>
                                        <span style="margin-left: 1px;">Comments</span>
                                    </a>
                                </li>


                                <li class="{{ $tutorial ? 'active' : '' }}">
                                    <a href="{{ route('artist.tutorials.index') }}"
                                        style="display: flex; align-items: center; gap: 8px"><img
                                            src="{{ asset('./admin-asset/icons/tutorial.png') }}" width="23"
                                            alt="">
                                        <span style="margin-left: 6px;">Tutorials</span>
                                    </a>
                                </li>
                                {{-- <li class="{{ $tutorial ? 'active' : '' }}">
                                <a href="{{ route('artist.tutorials.index') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-share"></i> Tutorials
                                </a>
                            </li> --}}

                                <li
                                    class="{{ request()->routeIs('admin.subscriptions') || request()->routeIs('artist.ach.details') || request()->routeIs('admin.subscriptions.create') || request()->routeIs('admin.subscriptions.edit') || request()->routeIs('admin.subscriptions.show') ? 'active' : '' }}">
                                    <a href="{{ route('admin.subscriptions') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <img src="{{ asset('./admin-asset/icons/subsc.png') }}" width="20"
                                            alt="" style="filter: invert(1);">
                                        <span style="margin-left: 7px;">Subscription</span>
                                    </a>
                                </li>


                            </ul>
                        </li>
                        {{-- <li>
                        <a class="sidebar-sub-toggle">
                            <i class="ti-user"></i> Profile
                            <span class="sidebar-collapse-icon ti-angle-down"></span>
                        </a>
                        <ul>
                            <li>
                                <a href="{{ route('artists.profile') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-user"></i> My Profile
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('artists.social_media_post') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-instagram"></i> Instagram
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('artists.getArtistWiseBanner') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-layers"></i> Banner
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('artists.getArtistWiseCarousel') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-layout-slider"></i> Carousel
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.allComment') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-comment"></i> Comments
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('admin.Referrals') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-share"></i> Referrals
                                </a>
                            </li>

                            <li>
                                <a href="{{route('admin.subscriptions')}}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <img src="{{asset('./admin-asset/icons/subsc.png')}}" width="20" alt=""
                                        style=" filter: invert(1);">
                                    <span>&nbsp;&nbsp;Subscription</span>
                                </a>
                            </li>
                        </ul>
                    </li> --}}
                    @endif

                    @if (Auth::guard('artists')->check())
                        <!-- <li><a href="{{ route('artists.getArtistWiseBanner') }}"><i class="ti-layout-slider"></i> Banner </a></li> -->
                        <!-- <li><a href="{{ route('admin.allComment') }}"><i class="ti-comment"></i> Comments</a></li> -->
                        {{-- <li><a href="{{ route('artists.bgetForm') }}"><i class="ti-upload"></i> Banner</a></li> --}}
                    @else
                        <li
                            class="{{ request()->routeIs('banners.create') || request()->routeIs('banners.index') || request()->routeIs('banners.edit') || request()->routeIs('banners.show') ? 'active' : '' }}">
                            <a class="sidebar-sub-toggle">
                                <i class="fas fa-th-large"></i> Banner Management
                                <span class="sidebar-collapse-icon ti-angle-down"></span>
                            </a>
                            <ul
                                class="{{ request()->routeIs('banners.create') || request()->routeIs('banners.index') || request()->routeIs('banners.edit') || request()->routeIs('banners.show') ? 'd-block' : '' }}">
                                <li class="{{ request()->routeIs('banners.create') ? 'active' : '' }}">
                                    <a href="{{ route('banners.create') }}"><i class="fas fa-image"></i>Add Banner</a>
                                </li>
                                <li
                                    class="{{ request()->routeIs('banners.index') || request()->routeIs('banners.edit') || request()->routeIs('banners.show') ? 'active' : '' }}">
                                    <a href="{{ route('banners.index') }}"><i class="fas fa-th-large"></i>All Banners</a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if (Auth::guard('artists')->check())
                        <!-- <li><a href="{{ route('artists.getArtistWiseCarousel') }}"><i class="ti-layout-slider"></i> Carousel </a></li> -->
                        <!-- <li><a href="{{ route('admin.allComment') }}"><i class="ti-comment"></i> Comments</a></li> -->
                        {{-- <li><a href="{{ route('artists.cgetForm') }}"><i class="ti-upload"></i> Carousel</a></li> --}}
                    @else
                        <li
                            class="{{ request()->routeIs('carousels.create') || request()->routeIs('carousels.index') || request()->routeIs('carousels.edit') || request()->routeIs('carousels.show') ? 'active' : '' }}">
                            <a class="sidebar-sub-toggle">
                                <i class="fas fa-sliders-h"></i> Carousel Management
                                <span class="sidebar-collapse-icon ti-angle-down"></span>
                            </a>
                            <ul
                                class="{{ request()->routeIs('carousels.create') || request()->routeIs('carousels.index') || request()->routeIs('carousels.edit') || request()->routeIs('carousels.show') ? 'd-block' : '' }}">
                                <li class="{{ request()->routeIs('carousels.create') ? 'active' : '' }}">
                                    <a href="{{ route('carousels.create') }}"><i class="fas fa-images"></i>Add Carousel</a>
                                </li>
                                <li
                                    class="{{ request()->routeIs('carousels.index') || request()->routeIs('carousels.edit') || request()->routeIs('carousels.show') ? 'active' : '' }}">
                                    <a href="{{ route('carousels.index') }}"><i class="fas fa-sliders-h"></i>All Carousel</a>
                                </li>
                            </ul>
                        </li>
                    @endif



                    @if (Auth::guard('admins')->check() || Auth::guard('sales')->check())
                        <li class="{{ $tutorial ? 'active' : '' }}" style="margin-left: -5px;">
                            <a href="{{ Auth::guard('admins')->check() ? route('admin.tutorials.index') : route('artist.tutorials.index') }}"
                                style="display: flex; align-items: center; gap: 8px;">
                                <img src="{{ asset('./admin-asset/icons/tutorial.png') }}" width="28" alt="">
                                <span>Tutorials</span>
                            </a>
                        </li>
                    @endif
                    {{-- @if (Auth::guard('sales')->check())
                    <li class="{{ $tutorial ? 'active' : '' }}">
                        <a href="{{ route('artist.tutorials.index') }}"
                            style="display: flex; align-items: center; gap: 8px">
                            <i class="ti-share"></i> Tutorials
                        </a>
                    </li>
                    @endif --}}


                    @if (Auth::guard('admins')->check())
                        {{-- <li
                            class="{{ request()->routeIs('admin.subscriptions') || request()->routeIs('adminsubscriptions.create') || request()->routeIs('adminsubscriptions.edit') || request()->routeIs('adminsubscriptions.show') ? 'active' : '' }}">
                            <a href="{{ route('admin.subscriptions') }}"
                                style="display: flex; align-items: center; gap: 8px">
                                <img src="{{ asset('./admin-asset/icons/subsc.png') }}" width="20"
                                    alt="" style="filter: invert(1);">
                                <span>Subscription</span>
                            </a>
                        </li> --}}

                         <li>
                            <li class="{{ request()->routeIs('admin.conventions.index') || request()->routeIs('admin.conventions.edit') || request()->routeIs('admin.conventions.show') || request()->routeIs('admin.conventions.create') ? 'active' : '' }}">
                                <a href="{{ route('admin.conventions.index') }}" style="display: flex; align-items: center; gap: 9px">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4 5C4 3.89543 4.89543 3 6 3H18C19.1046 3 20 3.89543 20 5V19C20 20.1046 19.1046 21 18 21H6C4.89543 21 4 20.1046 4 19V5Z" stroke="currentColor" stroke-width="2"/>
                                        <path d="M8 7H16M8 11H16M8 15H13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                    <span>Conventions</span>
                                </a>
                            </li>
                        </li>

                       <li
                            class="{{ request()->routeIs('admin.subscription-plans*') ? 'active' : '' }}">

                            <a class="sidebar-sub-toggle">
                                <img src="{{ asset('./admin-asset/icons/subsc.png') }}"
                                    width="20"
                                    alt=""
                                    style="filter: invert(1);">

                                <span style="margin-left: 7px;">Plan Management</span>

                                <span class="sidebar-collapse-icon ti-angle-down"></span>
                            </a>

                            <ul
                                class="{{ request()->routeIs('admin.subscription-plans*') ? 'd-block' : '' }}">

                                <li
                                    class="{{ request()->routeIs('admin.subscription-plans.index') ? 'active' : '' }}">
                                    <a href="{{ route('admin.subscription-plans.index') }}">
                                        <i class="fas fa-list"></i>
                                        Plans
                                    </a>
                                </li>

                                <li
                                    class="{{ request()->routeIs('admin.subscription-plans.features*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.subscription-plans.features.index') }}">
                                        <i class="fas fa-cogs"></i>
                                        Plan Features
                                    </a>
                                </li>

                            </ul>
                        </li>



                    @endif
                    <li
                        class="sidebar-sub-toggle {{ request()->routeIs('admin.getExpenses') || request()->routeIs('admin.AddexpensesForm') || request()->routeIs('expenses.getExpensesArchive') || request()->routeIs('admin.editexpensesForm') || $report ? 'active' : '' }}">
                        <a class="sidebar-sub-toggle">
                            <i class="fas fa-wallet"></i> Manage Expenses
                            <span class="sidebar-collapse-icon ti-angle-down"></span>
                        </a>

                        <ul
                            class="{{ request()->routeIs('admin.getExpenses') || request()->routeIs('admin.AddexpensesForm') || request()->routeIs('expenses.getExpensesArchive') || request()->routeIs('admin.editexpensesForm') || $report ? 'd-block' : '' }}">

                            {{-- @if (Auth::guard('admins')->check())
                            <li class="{{ $artistReport ? 'active' : '' }}">
                                <a href="{{ route('admin.artist.report') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-user"></i> Artist Report
                                </a>
                            </li>
                            @endif --}}

                            <li
                                class="{{ request()->routeIs('admin.getExpenses') || request()->routeIs('admin.AddexpensesForm') || request()->routeIs('expenses.getExpensesArchive') || request()->routeIs('admin.editexpensesForm') ? 'active' : '' }}">
                                <a href="{{ route('admin.getExpenses') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-money"></i> Expenses
                                </a>
                            </li>

                            <li class="{{ $report ? 'active' : '' }}">
                                <a href="{{ route('admin.report.index') }}"
                                    style="display: flex; align-items: center; gap: 8px">
                                    <i class="ti-share"></i> 1099 Report
                                </a>
                            </li>

                            {{-- <li
                                class="{{ $report ? 'active' : '' }} {{ Auth::guard('artists')->check() && !$hasTier2OrHigher ? 'report-disabled' : '' }}">
                                <a href="{{ Auth::guard('artists')->check() && !$hasTier2OrHigher ? '#' : route('admin.report.index') }}"
                                    {{ Auth::guard('artists')->check() && !$hasTier2OrHigher ? 'onclick="return false;"'
                                    : '' }}>
                                    <i class="ti-share"></i>1099 Report
                                </a>
                            </li> --}}

                        </ul>
                    </li>

                    <!-- {{-- @endif --}} -->
                    {{-- @if (Auth::guard('artists')->check())
                    <li><a href="{{ url('/user/artist-profile#companyLogo') }}"><i class="ti-image"></i> Comapany Logo
                        </a></li>

                    @endif --}}
                    {{-- <li><a class="sidebar-sub-toggle"><i class="ti-bar-chart-alt"></i> Order Management <span
                                class="sidebar-collapse-icon ti-angle-down"></span></a>
                        <ul>
                            <li><a href="#">All Orders</a></li>
                            <li><a href="#">New Orders</a></li>
                            <li><a href="#">Completed Orders</a></li>


                        </ul>
                    </li> --}}

                    @if (Auth::guard('admins')->check())
                        <li
                            class="sidebar-sub-toggle {{ request()->routeIs('admin.success-logs.index') || request()->routeIs('admin.failure-logs.index') ? 'active' : '' }}">
                            <a class="sidebar-sub-toggle">
                                <i class="ti-book"></i> Subscription Log
                                <span class="sidebar-collapse-icon ti-angle-down"></span>
                            </a>
                            <ul
                                class="{{ request()->routeIs('admin.success-logs.index') || request()->routeIs('admin.failure-logs.index') ? 'd-block' : '' }}">
                                <li class="{{ request()->routeIs('admin.success-logs.index') ? 'active' : '' }}">
                                    <a href="{{ route('admin.success-logs.index') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-check-box"></i> Success
                                    </a>
                                </li>
                                <li class="{{ request()->routeIs('admin.failure-logs.index') ? 'active' : '' }}">
                                    <a href="{{ route('admin.failure-logs.index') }}"
                                        style="display: flex; align-items: center; gap: 8px">
                                        <i class="ti-alert"></i> Failure
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    <li>
                        @if (session()->has('sales_id'))
                            <a href="{{ route('admin.revert.revertImpersonateforsales') }}">
                                <i class="ti-close"></i> Back To Sales Panel
                            </a>
                        @elseif(session()->has('admin_id'))
                            <a href="{{ route('admin.revert.impersonate') }}">
                                <i class="ti-close"></i> Back To Admin Panel
                            </a>
                        @else
                            <a
                                href="
                            @if (Auth::guard('admins')->check()) {{ route('admin.logout') }}
                            @elseif(Auth::guard('sales')->check())
                                {{ route('sales.logout') }}
                            @else
                                {{ route('artist.logout') }} @endif
                        ">
                                <i class="ti-close"></i> Logout
                            </a>
                        @endif

                    </li>
                    @endif

                </ul>
            </div>
        </div>
    </div>
    <!-- /# sidebar -->

    <div class="header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between py-4">
                <div class="float-left d-flex">
                    <div class="hamburger sidebar-toggle position-static">
                        <span class="line"></span>
                        <span class="line"></span>
                        <span class="line"></span>
                    </div>
                </div>
                <div class="float-right d-flex align-items-center">
                    <div class="dropdown position-relative ntf-popup">
                        <button class="ntf-icon d-flex" type="button" id="dropdownMenuButton"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="23"
                                viewBox="0 0 20 23" fill="none">
                                <path
                                    d="M6.625 17.3333V18.5C6.625 19.4283 6.98058 20.3185 7.61351 20.9749C8.24645 21.6313 9.10489 22 10 22C10.8951 22 11.7536 21.6313 12.3865 20.9749C13.0194 20.3185 13.375 19.4283 13.375 18.5V17.3333M7.75 3.33333C7.75 2.71449 7.98705 2.121 8.40901 1.68342C8.83097 1.24583 9.40326 1 10 1C10.5967 1 11.169 1.24583 11.591 1.68342C12.0129 2.121 12.25 2.71449 12.25 3.33333C13.542 3.96687 14.6433 4.95305 15.4361 6.18618C16.2288 7.41932 16.683 8.85292 16.75 10.3333V13.8333C16.8347 14.5587 17.0824 15.2532 17.4732 15.8611C17.864 16.4691 18.3869 16.9733 19 17.3333H1C1.61306 16.9733 2.13604 16.4691 2.52684 15.8611C2.91764 15.2532 3.16534 14.5587 3.25 13.8333V10.3333C3.31701 8.85292 3.77121 7.41932 4.56394 6.18618C5.35667 4.95305 6.45804 3.96687 7.75 3.33333Z"
                                    stroke="#637381" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <div class="ntf-count" id="notificationCount">0</div>
                        </button>
                        <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                            <div class="ntf-head d-flex align-items-center justify-content-between">
                                <div class="ntf-heading">Notification <span id="notificationCountText">(0)</span>
                                </div>
                                <div class="custom-control custom-switch ml-3">
                                    <input type="checkbox" class="custom-control-input" id="showUnreadToggle">
                                    <label class="custom-control-label ms-2" for="showUnreadToggle">Only show
                                        unread</label>
                                </div>
                            </div>
                            <div class="notifications-navbar">
                                <ul class="ntf-list" id="notificationList">
                                    <!-- Notifications will be loaded here via AJAX -->
                                </ul>
                            </div>
                            <div class="popop-footer d-flex">
                                <button class="btn btn-default cancel w-100">Cancel</button>
                                <a href="{{ route('admin.notifications') }}" class="btn btn-primary w-100">View
                                    All</a>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown dib ml-4 pl-1">

                        <div class="header-icon dropdown">

                            {{-- <span class="user-avatar" data-toggle="dropdown" aria-expanded="false">{{
                                Auth::guard('admins')->check() ? Auth::guard('admins')->user()->name : (
                                Auth::guard('sales')->check() ? Auth::guard('sales')->user()->name :
                                Auth::guard('artists')->user()->name) }}
                                <i class="ti-angle-down f-s-10"></i>
                            </span> --}}
                            <span class="user-avatar" data-toggle="dropdown" aria-expanded="false" title="{{ Auth::guard('admins')->check() ? Auth::guard('admins')->user()?->email ?? '' : (Auth::guard('sales')->check() ? Auth::guard('sales')->user()?->email ?? '' : Auth::guard('artists')->user()?->email ?? '') }}">
                                {{ Auth::guard('admins')->check()
                                    ? Auth::guard('admins')->user()?->name ?? ''
                                    : (Auth::guard('sales')->check()
                                        ? Auth::guard('sales')->user()?->name ?? ''
                                        : Auth::guard('artists')->user()?->name ?? '') }}
                                <i class="ti-angle-down f-s-10"></i>
                            </span>
                            <div class="dropdown-menu dropdown-content-body">
                                <div class="">
                                    <ul>

                                        <li>
                                            @if (session()->has('admin_id'))
                                                <a href="{{ route('admin.revert.impersonate') }}">
                                                    <i class="ti-close"></i> Back To Admin
                                                </a>
                                            @else
                                                <a
                                                    href="{{ \App\Http\Middleware\RestrictStudioAdmin::isStudioAdmin() ? route('studioAdmin.logout') : (Auth::guard('admins')->check() ? route('admin.logout') : (Auth::guard('sales')->check() ? route('sales.logout') : route('artist.logout'))) }}">
                                                    <i class="ti-power-off"></i>
                                                    <span>Logout</span>
                                                </a>
                                            @endif
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="content-wrap">
        <div class="main">
            @if (session('plan_restricted') || session('plan_notice') || session('studio_restricted'))
                <div class="container-fluid" style="padding-top: 15px;">
                    @foreach (['plan_restricted' => 'alert-warning', 'plan_notice' => 'alert-info', 'studio_restricted' => 'alert-warning'] as $planAlertKey => $planAlertClass)
                        @if (session($planAlertKey))
                            <div class="alert {{ $planAlertClass }} d-flex align-items-center flex-wrap mb-2" role="alert" style="gap: 10px;">
                                <i class="fas {{ in_array($planAlertKey, ['plan_restricted', 'studio_restricted']) ? 'fa-lock' : 'fa-info-circle' }}"></i>
                                <span style="flex: 1 1 200px;">{{ session($planAlertKey) }}</span>
                                @if ($planAlertKey !== 'studio_restricted' && !request()->routeIs('admin.subscriptions') && !\App\Http\Middleware\RestrictStudioAdmin::isStudioAdmin())
                                    <a href="{{ route('admin.subscriptions') }}" class="btn btn-sm btn-dark">Upgrade Plan</a>
                                @endif
                                <button type="button" class="close" aria-label="Close" onclick="this.closest('.alert').remove()" style="margin-left: 5px;">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
            @yield('content')
        </div>
    </div>

    <!-- jquery vendor -->
    <script src="{{ asset('admin-asset/js/lib/jquery.min.js') }}"></script>
    <script src="{{ asset('admin-asset/js/lib/jquery.nanoscroller.min.js') }}"></script>
    <!-- nano scroller -->
    <script src="{{ asset('admin-asset/js/lib/menubar/sidebar.js') }}"></script>
    <script src="{{ asset('admin-asset/js/lib/preloader/pace.min.js') }}"></script>
    <!-- sidebar -->

    <script src="{{ asset('admin-asset/js/lib/bootstrap.min.js') }}"></script>
    <script src="{{ asset('admin-asset/js/scripts.js') }}"></script>
    <!-- bootstrap -->
    <script src="{{ asset('admin-asset/js/lib/data-table/datatables.min.js') }}"></script>
    <script src="{{ asset('admin-asset/js/lib/data-table/datatables-init.js') }}"></script>
    <script src="{{ asset('admin-asset/js/lib//table-filter/filter-table.min.js') }}"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <!-- scripit init-->
    {{-- <script src="{{ asset('admin-asset/js/dashboard2.js') }}"></script> --}}
    <!-- Select2 JS -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->
    <script src="{{ asset('admin-asset/js/lib/select2/select2.full.min.js') }}"></script>
    @include('admin.layout.partials.custom-select')

    @yield('script')

    <script>
        $('.show_confirm').click(function(event) {

            var form = $(this).closest("form");

            var name = $(this).data("name");

            //  alert(form);

            event.preventDefault();

            swal({

                    title: `Are you sure you want to delete this data?`,

                    text: "If you delete this, it will be gone forever.",

                    icon: "warning",

                    buttons: true,
                    dangerMode: true,

                })

                .then((willDelete) => {

                    if (willDelete) {

                        form.submit();

                    } else {

                        swal("Your data file is safe!");

                    }

                });

        });
    </script>

    <script>
        $(document).ready(function() {
            // Load notifications on page load
            loadNotifications();

            // Prevent dropdown from closing when clicking inside it
            $('.ntf-popup .dropdown-menu').on('click', function(e) {
                e.stopPropagation();
            });

            // Toggle unread notifications
            $('#showUnreadToggle').off('change').on('change', function() {
                loadNotifications();
            });

            // Load notifications via AJAX
            function loadNotifications() {
                let adminId = {{ Auth::guard('admins')->check() ? Auth::guard('admins')->user()->id : 'null' }};
                let userId =
                    {{ Auth::guard('customers')->check() ? Auth::guard('customers')->user()->id : 'null' }};
                let artistId =
                {{ Auth::guard('artists')->check() ? Auth::guard('artists')->user()->id : 'null' }};
                let salesId = {{ Auth::guard('sales')->check() ? Auth::guard('sales')->user()->id : 'null' }};
                let showUnreadOnly = $('#showUnreadToggle').is(':checked');

                $.ajax({
                    url: "{{ route('admin.notifications.get') }}",
                    method: 'GET',
                    data: {
                        adminId: adminId,
                        userId: userId,
                        artistId: artistId,
                        salesId: salesId,
                        showUnreadOnly: showUnreadOnly
                    },
                    success: function(response) {
                        let notifications = Object.values(response);
                        let notificationList = $('#notificationList');
                        notificationList.empty();
                        if (notifications.length === 0) {
                            notificationList.append(
                                '<li class="no-notifications" style="display: block !important; width: 100% !important; text-align: center !important;">No notifications found</li>'
                                );
                        } else {
                            notifications.forEach(function(notification) {
                                // Format Date to 05/02/2026
                                let dateObj = new Date(notification.created_at);
                                let day = String(dateObj.getDate()).padStart(2, '0');
                                let month = String(dateObj.getMonth() + 1).padStart(2, '0');
                                let year = dateObj.getFullYear();
                                //let formattedDate = `${day}/${month}/${year}`;
                                let formattedDate = `${month}/${day}/${year}`;

                                // Calculate "Time Ago"
                                let timeAgo = formatTimeAgo(notification.created_at);

                                let activeClass = notification.eRead == 0 ? 'active' : '';
                                let notificationItem = `
                            <li class="notification-item ${activeClass}" data-id="${notification.id}">
                                <div class="ntf-profile d-flex">
                                    <div>
                                        <h3 class="inner-title fw-normal mb-1">${notification.title}</h3>
                                        <p>${notification.message}</p>
                                    </div>
                                </div>
                                <div class="ntf-time d-flex align-items-center">
                                    <p>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <path d="M13.334 2.5V5.83333M6.66732 2.5V5.83333M3.33398 9.16667H16.6673M3.33398 5.83333C3.33398 5.39131 3.50958 4.96738 3.82214 4.65482C4.1347 4.34226 4.55862 4.16667 5.00065 4.16667H15.0007C15.4427 4.16667 15.8666 4.34226 16.1792 4.65482C16.4917 4.96738 16.6673 5.39131 16.6673 5.83333V15.8333C16.6673 16.2754 16.4917 16.6993 16.1792 17.0118C15.8666 17.3244 15.4427 17.5 15.0007 17.5H5.00065C4.55862 17.5 4.1347 17.3244 3.82214 17.0118C3.50958 16.6993 3.33398 16.2754 3.33398 15.8333V5.83333Z" stroke="#878787" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                            <path d="M9.16602 12H9.99935V14.5" stroke="#03a9f4" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                        </svg>
                                        <span>${formattedDate}</span>
                                    </p>
                                    <p>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <path d="M2.5 10C2.5 10.9849 2.69399 11.9602 3.0709 12.8701C3.44781 13.7801 4.00026 14.6069 4.6967 15.3033C5.39314 15.9997 6.21993 16.5522 7.12987 16.9291C8.03982 17.306 9.01509 17.5 10 17.5C10.9849 17.5 11.9602 17.306 12.8701 16.9291C13.7801 16.5522 14.6069 15.9997 15.3033 15.3033C15.9997 14.6069 16.5522 13.7801 16.9291 12.8701C17.306 11.9602 17.5 10.9849 17.5 10C17.5 8.01088 16.7098 6.10322 15.3033 4.6967C13.8968 3.29018 11.9891 2.5 10 2.5C8.01088 2.5 6.10322 3.29018 4.6967 4.6967C3.29018 6.10322 2.5 8.01088 2.5 10Z" stroke="#878787" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                            <path d="M10 5.83337V10L12.5 12.5" stroke="#03a9f4" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                        </svg>
                                        <span>${timeAgo}</span>
                                    </p>
                                </div>
                            </li>
                        `;
                                notificationList.append(notificationItem);
                            });
                        }
                        // Update UI Counters
                        let unreadCount = notifications.filter(n => n.eRead == 0).length;
                        $('#notificationCount').text(unreadCount);
                        $('#notificationCountText').text(`(${notifications.length})`);
                    }
                });
            }

            // Mark as Read on click
            // 4. Mark as Read on click - Using delegation on the parent container
            // We target #notificationList specifically to ensure the click reaches the LI
            $('#notificationList').on('click', 'li', function(e) {
                e.preventDefault();
                let $li = $(this);
                let notificationId = $li.data('id');

                if (!notificationId) return;

                $.ajax({
                    url: "{{ route('admin.notifications.markAsRead', ['id' => '__ID__']) }}"
                        .replace('__ID__', notificationId),
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            //alert('Notification marked as read!');
                            // Instead of full reload, just remove active class or reload
                            loadNotifications();
                        }
                    },
                    error: function() {
                        alert('Error updating notification.');
                    }
                });
            });

            // Cancel Button
            $('.cancel').on('click', function(e) {
                e.preventDefault();
                $('.ntf-popup').removeClass('show');
                $('.ntf-popup .dropdown-menu').removeClass('show');
            });

            // Helper function to calculate time ago
            function formatTimeAgo(dateString) {
                const now = new Date();
                const past = new Date(dateString);
                const diffInSeconds = Math.floor((now - past) / 1000);

                if (diffInSeconds < 60) return 'Just now';
                if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + ' min ago';
                if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + ' hours ago';
                return Math.floor(diffInSeconds / 86400) + ' days ago';
            }
        });
    </script>




    <!-- <script>
        $(document).ready(function() {
            $('#showUnreadToggle').on('change', function(e) {
                e.stopPropagation(); // Prevent the event from bubbling up to the dropdown
                if ($(this).is(':checked')) {
                    $('.ntf-list li:not(.active)').hide();
                } else {
                    $('.ntf-list li').show();
                }
            });

            // Prevent dropdown from closing when clicking inside it
            $('.dropdown-menu').on('click', function(e) {
                e.stopPropagation();
            });
            // Close dropdown when Cancel button is clicked
            $('.cancel').on('click', function(e) {
                e.preventDefault();
                $(this).closest('.dropdown').removeClass('show');
                $(this).closest('.dropdown').find('.dropdown-menu').removeClass('show');
            });
        });
    </script> -->

</body>

</html>
