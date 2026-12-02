<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <!-- Include the timezone script component -->

    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $currentUrl = url()->current();
        $pageTitle = 'TattooMe'; // Default

        if (str_contains($currentUrl, 'customer/forget-password')) {
            $pageTitle = 'TattooMe | Customer Forgot Password';
        } elseif (str_contains($currentUrl, 'customer/login')) {
            $pageTitle = 'TattooMe | Customer Login';
        } elseif (str_contains($currentUrl, 'customers/create')) {
            $pageTitle = 'TattooMe | Customer Registration';
        } elseif (str_contains($currentUrl, 'customer')) {
            $pageTitle = 'TattooMe | Customer Dashboard';
        }
    @endphp

    <title>@yield('title', $pageTitle)</title>

    <title>{{ $pageTitle }}</title>
    <!-- ================= Favicon ================== -->
    <!-- Standard -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    {{-- <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}"> --}}

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    {{-- <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}"> --}}

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" />
    <link href="{{ asset('assets/bootstrep/bootstrap.min.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/css/owl.carousel.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/owl.theme.default.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('assets/css/responsive.css') }}?v={{ time() }}">
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <link rel="stylesheet" href="{{ asset('admin-asset/css/lib/select2/select2.min.css') }}?v={{ time() }}" />
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>

    @yield('custom-css')
    <style></style>
</head>

<body>
    @include('artists.front-layouts.top-navbar')
    @yield('content')
    @include('artists.front-layouts.footer')
	@yield('custom-js')
	<script></script>
</body>
</html>
