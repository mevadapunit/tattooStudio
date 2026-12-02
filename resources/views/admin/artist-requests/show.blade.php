@extends('admin.layout.main')
@section('title', 'Admin | Artist Account Request Detail')

@section('content')
<div class="container-fluid py-4">

    <style>
        .request-header-card {
            background: #2f7cff;
            border-radius: 12px;
            color: #fff;
            padding: 30px;
        }

        .request-avatar {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            color: #fff;
        }

        .request-header-card h4 {
            margin-bottom: 2px;
        }

        .request-header-card .sub {
            opacity: 0.85;
            font-size: 14px;
        }

        .info-section-card {
            background: #fff;
            border: 1px solid #eef0f3;
            border-radius: 12px;
            padding: 24px;
            height: 100%;
        }

        .info-section-title {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-row {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f2f4;
        }

        .info-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .info-row .icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: #eef4ff;
            color: #2f7cff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 14px;
        }

        .info-row .label {
            font-size: 12px;
            color: #9aa1ab;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .info-row .value {
            font-size: 15px;
            color: #1a1a1a;
            font-weight: 500;
            word-break: break-word;
        }

        .info-row .value a {
            color: #2f7cff;
            text-decoration: none;
        }

        .info-row .value a:hover {
            text-decoration: underline;
        }

        .value-muted {
            color: #adb5bd !important;
            font-weight: 400 !important;
            font-style: italic;
        }
    </style>

    <!-- Header -->
    <div class="card shadow-sm mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Artist Account Request Details</h4>
            <a href="{{ route('admin.artist-requests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Detail Cards -->
    <div class="row g-4">
        <div class="col-md-6">
            <div class="info-section-card">
                <div class="info-section-title"><i class="fas fa-id-card"></i> Contact Information</div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-user"></i></div>
                    <div>
                        <div class="label">Full Name</div>
                        <div class="value">{{ $request->first_name ?? 'Not provided' }} {{ $request->last_name ?? 'Not provided' }}</div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-at"></i></div>
                    <div>
                        <div class="label">Username</div>
                        <div class="value">{{ $request->username ?? 'Not provided' }}</div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-envelope"></i></div>
                    <div>
                        <div class="label">Email</div>
                        <div class="value"><a href="mailto:{{ $request->email ?? '' }}">{{ $request->email ?? 'Not provided' }}</a></div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-phone"></i></div>
                    <div>
                        <div class="label">Phone</div>
                        <div class="value">{{ $request->phone ?? 'Not provided' }}</div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="icon"><i class="fab fa-instagram"></i></div>
                    <div>
                        <div class="label">Instagram</div>
                        <div class="value {{ $request->instagram ? '' : 'value-muted' }}">
                                @if($request->instagram)
                                    <a href="https://instagram.com/{{ ltrim($request->instagram, '@') }}"
                                    target="_blank"
                                    rel="noopener noreferrer">
                                        https://instagram.com/{{ ltrim($request->instagram, '@') }}
                                    </a>
                                @else
                                    Not provided
                                @endif
                            </div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-store"></i></div>
                    <div>
                        <div class="label">Shop Address</div>
                        <div class="value {{ $request->shop_address ? '' : 'value-muted' }}">{{ $request->shop_address ?? 'Not provided' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="info-section-card">
                <div class="info-section-title"><i class="fas fa-user-friends"></i> Referral Information</div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-hand-point-right"></i></div>
                    <div>
                        <div class="label">Referred By</div>
                        <div class="value {{ $request->referred_by ? '' : 'value-muted' }}">{{ $request->referred_by ?? 'Not provided' }}</div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-envelope-open-text"></i></div>
                    <div>
                        <div class="label">Referrer Email</div>
                        <div class="value"><a href="mailto:{{ $request->referred_email ?? '' }}">{{ $request->referred_email ?? 'Not provided' }}</a></div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="icon"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="label">Submitted On</div>
                        <div class="value">{{ $request->created_at->format('F d, Y h:i A') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endsection