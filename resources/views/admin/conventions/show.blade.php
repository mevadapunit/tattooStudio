@extends('admin.layout.main')

@section('title', 'Admin | Convention Details')

@section('content')
<style>
    :root {
        --page-bg: #f7f8fc;
        --card-border: #e9edf3;
        --muted-text: #6b7280;
        --heading-text: #172033;
        --primary-color: #2563eb;
    }

    .convention-page {
        background: var(--page-bg);
        min-height: 100vh;
    }

    .page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 24px;
    }

    .breadcrumb {
        font-size: 13px;
    }

    .breadcrumb-item + .breadcrumb-item::before {
        color: #a0a8b8;
    }

    .page-title {
        color: var(--heading-text);
        font-size: 24px;
        font-weight: 700;
        line-height: 1.25;
        margin: 6px 0 0;
    }

    .back-btn {
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        white-space: nowrap;
    }

    .detail-card {
        border: 1px solid var(--card-border);
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(16, 24, 40, 0.04);
        overflow: hidden;
        background: #fff;
    }

    .detail-card + .detail-card {
        margin-top: 20px;
    }

    .detail-card-header {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 18px 20px 14px;
        border-bottom: 1px solid #f0f2f5;
    }

    .detail-card-header h6 {
        margin: 0;
        color: #344054;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .section-heading-icon {
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 7px;
        background: #eff6ff;
        color: var(--primary-color);
        font-size: 13px;
    }

    .detail-card-body {
        padding: 20px;
    }

    .event-top-card {
        padding: 24px;
    }

    .event-meta {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
    }

    .event-id {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 9px;
        border: 1px solid #e4e7ec;
        border-radius: 6px;
        background: #f9fafb;
        color: #667085;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 12px;
    }

    .event-name {
        color: var(--heading-text);
        font-size: 26px;
        font-weight: 700;
        line-height: 1.3;
        margin: 0 0 12px;
    }

    .event-location {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--muted-text);
        font-size: 14px;
    }

    .event-location i {
        color: #dc3545;
        font-size: 14px;
    }

    .status-badge {
        flex-shrink: 0;
        padding: 7px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }

    .status-pending {
        background: #fff4d6;
        color: #9a6700;
    }

    .status-approved {
        background: #dcfae6;
        color: #067647;
    }

    .status-rejected {
        background: #fee4e2;
        color: #b42318;
    }

    .status-default {
        background: #eaecf0;
        color: #475467;
    }

    .rejection-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-top: 20px;
        padding: 14px;
        border: 1px solid #fecdca;
        border-radius: 8px;
        background: #fff5f4;
        color: #b42318;
    }

    .rejection-alert i {
        margin-top: 2px;
    }

    .rejection-alert strong {
        font-size: 13px;
    }

    .rejection-alert p {
        margin: 4px 0 0;
        color: #7a271a;
        font-size: 13px;
        line-height: 1.55;
    }

    .description-text {
        color: #667085;
        font-size: 14px;
        line-height: 1.75;
        margin: 0;
        white-space: pre-line;
    }

    .field-label {
        display: block;
        margin-bottom: 8px;
        color: #344054;
        font-size: 14px;
        font-weight: 700;
    }

    .banner-wrapper {
        overflow: hidden;
        border: 1px solid #eaecf0;
        border-radius: 10px;
        background: #f9fafb;
    }

    .banner-wrapper {
        display: inline-block;
        max-width: 100%;
        overflow: hidden;
        border: 1px solid #eaecf0;
        border-radius: 10px;
        background: #f9fafb;
    }

    .banner-wrapper img {
        display: block;
        max-width: 100%;
        width: auto;
        height: auto;
        max-height: 330px;
        object-fit: contain;
    }

    .link-item {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
        padding: 12px;
        border: 1px solid #eaecf0;
        border-radius: 9px;
        background: #fff;
        color: inherit;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .link-item:hover {
        border-color: #b2ccff;
        background: #f8fbff;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.08);
        transform: translateY(-1px);
    }

    .link-icon {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 15px;
    }

    .link-icon.website {
        background: #eff6ff;
        color: #2563eb;
    }

    .link-icon.ticket {
        background: #ecfdf3;
        color: #039855;
    }

    .link-icon.facebook {
        background: #eff6ff;
        color: #1877f2;
    }

    .link-icon.instagram {
        background: #fff1f3;
        color: #e31b54;
    }

    .link-content {
        min-width: 0;
        flex: 1;
    }

    .link-title {
        display: block;
        color: #344054;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 2px;
    }

    .link-url {
        display: block;
        overflow: hidden;
        color: #98a2b3;
        font-size: 12px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .link-arrow {
        color: #98a2b3;
        font-size: 12px;
    }

    .info-list {
        display: flex;
        flex-direction: column;
    }

    .info-row {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 14px 0;
    }

    .info-row:first-child {
        padding-top: 0;
    }

    .info-row:last-child {
        padding-bottom: 0;
    }

    .info-row + .info-row {
        border-top: 1px solid #f0f2f5;
    }

    .info-icon {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: #f2f4f7;
        color: #667085;
        font-size: 14px;
    }

    .info-icon.primary {
        background: #eff6ff;
        color: #2563eb;
    }

    .info-content {
        min-width: 0;
        flex: 1;
    }

    .info-label {
        display: block;
        margin-bottom: 2px;
        color: #98a2b3;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    .info-value {
        display: block;
        overflow: hidden;
        color: #344054;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.45;
        text-overflow: ellipsis;
    }

    .info-value a {
        color: #475467;
        text-decoration: none;
    }

    .info-value a:hover {
        color: #2563eb;
    }

    .address-text {
        color: #667085;
        font-size: 13px;
        font-style: normal;
        line-height: 1.65;
        margin: 0;
    }

    @media (max-width: 991.98px) {
        .sidebar-column {
            margin-top: 20px;
        }
    }

    @media (max-width: 575.98px) {
        .convention-page {
            padding-left: 16px !important;
            padding-right: 16px !important;
        }

        .page-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .back-btn {
            width: 100%;
        }

        .event-top-card,
        .detail-card-body {
            padding: 16px;
        }

        .detail-card-header {
            padding: 16px 16px 12px;
        }

        .event-meta {
            flex-direction: column;
        }

        .event-name {
            font-size: 22px;
        }

        .status-badge {
            align-self: flex-start;
        }
    }
</style>

@php
    $statusClasses = [
        'Pending' => 'status-pending',
        'Approved' => 'status-approved',
        'Rejected' => 'status-rejected',
    ];

    $badgeClass = $statusClasses[$convention->eStatus] ?? 'status-default';

    $startDate = $convention->dEventStartDate
        ? \Carbon\Carbon::parse($convention->dEventStartDate)->format('d M Y')
        : 'N/A';

    $endDate = $convention->dEventEndDate
        ? \Carbon\Carbon::parse($convention->dEventEndDate)->format('d M Y')
        : 'N/A';
@endphp

<div class="container-fluid convention-page px-4 py-4">

    <div class="page-header">
        <div>
            <h1 class="page-title">Convention Details</h1>
        </div>

        <a href="{{ route('admin.conventions.index') }}" class="btn btn-outline-secondary back-btn px-3 py-2">
            <i class="fas fa-arrow-left me-2"></i>
            Back to List
        </a>
    </div>

    <div class="row g-4">

        <div class="col-lg-8">

            <div class="detail-card">
                <div class="event-top-card">
                    <div class="event-meta">
                        <div>
                            <span class="event-id">
                                <i class="fas fa-hashtag"></i>
                                Event ID : {{ $convention->vEventId ?? 'N/A' }}
                            </span>

                            <h2 class="event-name">{{ $convention->vEventName }}</h2>

                            <div class="event-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <span>{{ $convention->vEventLocationName ?? 'Location not specified' }}</span>
                            </div>
                        </div>

                        <span class="status-badge {{ $badgeClass }}">
                            {{ $convention->eStatus ?? 'Unknown' }}
                        </span>
                    </div>

                    @if($convention->vRejectReason)
                        <div class="rejection-alert" role="alert">
                            <i class="fas fa-circle-exclamation"></i>
                            <div>
                                <strong>Rejection reason</strong>
                                <p>{{ $convention->vRejectReason }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-card-header">
                    <span class="section-heading-icon">
                        <i class="fas fa-align-left"></i>
                    </span>
                    <h6>Overview</h6>
                </div>

                <div class="detail-card-body">
                    <span class="field-label">Description</span>

                    <p class="description-text">
                        {{ $convention->tEventDescription ?? 'No description has been provided for this convention.' }}
                    </p>

                    @if($convention->vEventBanner)
                        <div class="mt-4">
                            <span class="field-label">Event Banner</span>
                            <div class="banner-wrapper">
                                @php
                                    $bannerPath = public_path('storage/' . $convention->vEventBanner);
                                @endphp

                                @if (!empty($convention->vEventBanner) && file_exists($bannerPath))
                                    <img
                                        src="{{ asset('storage/' . $convention->vEventBanner) }}"
                                        alt="{{ $convention->vEventName }} banner"
                                        loading="lazy"
                                    >
                                @else
                                    <img
                                        src="{{ asset('noimg.png') }}"
                                        alt="No Image"
                                        loading="lazy"
                                    >
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if($convention->vFacebook || $convention->vInstagram || $convention->vWebsite || $convention->vTickets)
                <div class="detail-card">
                    <div class="detail-card-header">
                        <span class="section-heading-icon">
                            <i class="fas fa-link"></i>
                        </span>
                        <h6>Associated Links</h6>
                    </div>

                    <div class="detail-card-body">
                        <div class="row g-3">

                            @if($convention->vWebsite)
                                <div class="col-md-6">
                                    <a
                                        href="{{ $convention->vWebsite }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="link-item"
                                    >
                                        <span class="link-icon website">
                                            <i class="fas fa-globe"></i>
                                        </span>

                                        <span class="link-content">
                                            <span class="link-title">Official Website</span>
                                            <span class="link-url">{{ $convention->vWebsite }}</span>
                                        </span>

                                        <i class="fas fa-arrow-up-right-from-square link-arrow"></i>
                                    </a>
                                </div>
                            @endif

                            @if($convention->vTickets)
                                <div class="col-md-6">
                                    <a
                                        href="{{ $convention->vTickets }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="link-item"
                                    >
                                        <span class="link-icon ticket">
                                            <i class="fas fa-ticket-alt"></i>
                                        </span>

                                        <span class="link-content">
                                            <span class="link-title">Tickets</span>
                                            <span class="link-url">{{ $convention->vTickets }}</span>
                                        </span>

                                        <i class="fas fa-arrow-up-right-from-square link-arrow"></i>
                                    </a>
                                </div>
                            @endif

                            @if($convention->vFacebook)
                                <div class="col-md-6">
                                    <a
                                        href="{{ $convention->vFacebook }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="link-item"
                                    >
                                        <span class="link-icon facebook">
                                            <i class="fab fa-facebook-f"></i>
                                        </span>

                                        <span class="link-content">
                                            <span class="link-title">Facebook</span>
                                            <span class="link-url">{{ $convention->vFacebook }}</span>
                                        </span>

                                        <i class="fas fa-arrow-up-right-from-square link-arrow"></i>
                                    </a>
                                </div>
                            @endif

                            @if($convention->vInstagram)
                                <div class="col-md-6">
                                    <a
                                        href="{{ $convention->vInstagram }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="link-item"
                                    >
                                        <span class="link-icon instagram">
                                            <i class="fab fa-instagram"></i>
                                        </span>

                                        <span class="link-content">
                                            <span class="link-title">Instagram</span>
                                            <span class="link-url">{{ $convention->vInstagram }}</span>
                                        </span>

                                        <i class="fas fa-arrow-up-right-from-square link-arrow"></i>
                                    </a>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            @endif
        </div>

       <div class="col-lg-4 sidebar-column">
            <div class="detail-card">
                <div class="detail-card-header">
                    <span class="section-heading-icon">
                        <i class="far fa-calendar-alt"></i>
                    </span>
                    <h6>Event Schedule</h6>
                </div>

                <div class="detail-card-body">
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-icon primary">
                                <i class="far fa-calendar"></i>
                            </span>
                            <div class="info-content">
                                <span class="info-label">Start date</span>
                                <span class="info-value">{{ $startDate }}</span>
                            </div>
                        </div>
                        <div class="info-row">
                            <span class="info-icon primary">
                                <i class="far fa-calendar-check"></i>
                            </span>
                            <div class="info-content">
                                <span class="info-label">End date</span>
                                <span class="info-value">{{ $endDate }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-card-header">
                    <span class="section-heading-icon">
                        <i class="fas fa-user"></i>
                    </span>
                    <h6>Contact Person</h6>
                </div>

                <div class="detail-card-body">
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-icon">
                                <i class="fas fa-user"></i>
                            </span>
                            <div class="info-content">
                                <span class="info-label">Contact name</span>
                                <span class="info-value">
                                    {{ $convention->vContactPerson ?? 'N/A' }}
                                </span>
                            </div>
                        </div>
                        <div class="info-row">
                            <span class="info-icon">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <div class="info-content">
                                <span class="info-label">Email address</span>
                                <span class="info-value">
                                    @if($convention->vContactEmail)
                                        <a href="mailto:{{ $convention->vContactEmail }}">
                                            {{ $convention->vContactEmail }}
                                        </a>
                                    @else
                                        N/A
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="info-row">
                            <span class="info-icon">
                                <i class="fas fa-phone"></i>
                            </span>
                            <div class="info-content">
                                <span class="info-label">Phone number</span>
                                <span class="info-value">
                                    {{ $convention->vPhoneNumber ?? 'N/A' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-card-header">
                    <span class="section-heading-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </span>
                    <h6>Venue Location</h6>
                </div>

                <div class="detail-card-body">
                    <div class="info-row">
                        <span class="info-icon">
                            <i class="fas fa-map-marked-alt"></i>
                        </span>
                        <div class="info-content">
                            <span class="info-label">Venue</span>
                            <span class="info-value mb-1">
                                {{ $convention->vEventLocationName ?? 'Location not specified' }}
                            </span>
                            <address class="address-text">
                                {{ $convention->vStreetAddress ?? '' }}<br>
                                @if($convention->vCity || $convention->vState || $convention->vZip)
                                    {{ $convention->vCity ?? '' }}{{ $convention->vCity && $convention->vState ? ',' : '' }}
                                    {{ $convention->vState ?? '' }} {{ $convention->vZip ?? '' }}
                                @else
                                    Address not available
                                @endif
                            </address>
                        </div>
                    </div>
                </div>
            </div>

            @if($convention->tBoothInformation)
                <div class="detail-card">
                    <div class="detail-card-header">
                        <span class="section-heading-icon">
                            <i class="fas fa-store"></i>
                        </span>
                        <h6>Booth Information</h6>
                    </div>
                    <div class="detail-card-body">
                        <p class="description-text">
                            {{ $convention->tBoothInformation }}
                        </p>
                    </div>
                </div>
            @endif

            @if($convention->iNumberOfTattooArtists || $convention->iNumberOfVendors)
                <div class="detail-card">
                    <div class="detail-card-header">
                        <span class="section-heading-icon">
                            <i class="fas fa-chart-bar"></i>
                        </span>
                        <h6>Event Stats</h6>
                    </div>
                    <div class="detail-card-body">
                        <div class="row g-3">
                            @if($convention->iNumberOfTattooArtists)
                                <div class="col-6">
                                    <div class="info-row" style="border-top: none; padding: 0;">
                                        <span class="info-icon primary" style="width: 40px; height: 40px;">
                                            <i class="fas fa-user"></i>
                                        </span>
                                        <div class="info-content">
                                            <span class="info-label">Tattoo Artists</span>
                                            <span class="info-value" style="font-size: 20px;">
                                                {{ $convention->iNumberOfTattooArtists }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if($convention->iNumberOfVendors)
                                <div class="col-6">
                                    <div class="info-row" style="border-top: none; padding: 0;">
                                        <span class="info-icon primary" style="width: 40px; height: 40px;">
                                            <i class="fas fa-store"></i>
                                        </span>
                                        <div class="info-content">
                                            <span class="info-label">Vendors</span>
                                            <span class="info-value" style="font-size: 20px;">
                                                {{ $convention->iNumberOfVendors }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if($convention->vEmail)
                <div class="detail-card">
                    <div class="detail-card-header">
                        <span class="section-heading-icon">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <h6>Event Email</h6>
                    </div>
                    <div class="detail-card-body">
                        <div class="info-row" style="border-top: none; padding: 0;">
                            <span class="info-icon">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <div class="info-content">
                                <span class="info-label">Event Email Address</span>
                                <span class="info-value">
                                    <a href="mailto:{{ $convention->vEmail }}">
                                        {{ $convention->vEmail }}
                                    </a>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>
@endsection