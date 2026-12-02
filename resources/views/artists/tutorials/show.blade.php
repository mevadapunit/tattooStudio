{{-- resources/views/artists/tutorials/show.blade.php --}}
@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Tutorial - ' . $tutorial->title)

@section('style')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --lj-gold: #a9761d;
        --lj-gold-dark: #8a6015;
        --lj-gold-bg: #f8ecd8;
        --lj-gold-border: #e2c489;
        --lj-text-dark: #2b2620;
        --lj-text-muted: #8a8580;
        --lj-bg-page: #f4f3f1;
    }

    .show-page {
        background: var(--lj-bg-page);
        min-height: 100vh;
        padding: 32px 0;
    }

    .lj-back-link {
        color: var(--lj-text-muted);
        font-weight: 500;
        text-decoration: none;
        font-size: 14px;
    }
    .lj-back-link:hover {
        color: var(--lj-gold-dark);
        text-decoration: none;
    }

    .lj-video-card {
        border: 1px solid #ece9e4;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        background: #000;
    }

    .lj-info {
        margin-top: 24px;
    }

    .lj-info-title {
        font-family: 'Playfair Display', Georgia, serif;
        font-weight: 700;
        font-size: 24px;
        color: var(--lj-text-dark);
        margin-bottom: 10px;
    }

    .lj-meta {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }

    .lj-tag {
        font-size: 12px;
        color: var(--lj-gold-dark);
        border: 1px solid var(--lj-gold-border);
        background: var(--lj-gold-bg);
        padding: 3px 12px;
        border-radius: 20px;
    }

    .lj-time {
        font-size: 13px;
        color: var(--lj-text-muted);
    }

    .lj-desc {
        margin-top: 16px;
        font-size: 15px;
        line-height: 1.7;
        color: #4a4540;
    }

    .lj-btn-complete {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: none;
        background: linear-gradient(90deg, var(--lj-gold-dark), var(--lj-gold));
        color: #fff;
        padding: 12px 32px;
        border-radius: 30px;
        font-weight: 600;
        font-size: 15px;
        width: 100%;
        max-width: 300px;
        transition: all 0.25s ease;
    }
    .lj-btn-complete:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(169, 118, 29, 0.3);
        color: #fff;
    }

    .lj-btn-completed {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid var(--lj-gold-border);
        background: var(--lj-gold-bg);
        color: var(--lj-gold-dark);
        padding: 12px 32px;
        border-radius: 30px;
        font-weight: 600;
        font-size: 15px;
        width: 100%;
        max-width: 300px;
        opacity: 0.9;
    }

    @media (max-width: 767px) {
        .show-page { padding: 20px 0; }
    }
</style>
@endsection

@section('content')
<section class="show-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-12">

                <!-- Back Button -->
                <div class="mb-3">
                    <a href="{{ route('artist.tutorials.index') }}" class="lj-back-link">
                        <i class="ti-arrow-left"></i> All tutorials
                    </a>
                </div>

                <!-- Video Card -->
                <div class="lj-video-card">
                    @if($tutorial->video)
                        <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                            <video
                                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                                controls
                                controlsList="nodownload"
                                oncontextmenu="return false;">
                                <source src="{{ asset($tutorial->video) }}" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                        </div>
                    @elseif($tutorial->link)
                        <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                            <iframe
                                src="{{ $tutorial->link }}"
                                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                                frameborder="0">
                            </iframe>
                        </div>
                    @else
                        <div class="text-center py-5" style="background: #faf6ee;">
                            <i class="ti-video-clapper" style="font-size: 48px; color: #d8cdb4;"></i>
                            <p class="mt-3" style="color: var(--lj-text-muted);">No video available</p>
                        </div>
                    @endif
                </div>

                <!-- Tutorial Info -->
                <div class="lj-info">
                    <h4 class="lj-info-title">{{ $tutorial->title }}</h4>

                    <div class="lj-meta">
                        <span class="lj-tag">{{ $tutorial->category ?? 'N/A' }}</span>
                        <span class="lj-time"><i class="ti-time"></i> {{ $tutorial->video_duration ?? '00:00' }}</span>
                    </div>

                    @if($tutorial->title_description)
                    <p class="lj-desc">{{ $tutorial->title_description }}</p>
                    @endif
                </div>
                <hr>

                <!-- ========================================== -->
                <!-- ✅ COMPLETE BUTTON                          -->
                <!-- ========================================== -->
                <div class="mt-4">
                    @if($isWatched ?? false)
                        <button class="lj-btn-completed" disabled>
                            <i class="ti-check"></i> Completed
                        </button>
                    @else
                        <form id="completeForm" method="POST" action="{{ route('artist.tutorials.complete', encrypt($tutorial->id)) }}">
                            @csrf
                            <button type="submit" class="lj-btn-complete">
                                <i class="ti-check-box"></i> Mark as Completed
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('script')
@if(session('showSuccessPopup'))
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let nextTitle = '{{ session('nextTutorial') ? session('nextTutorial')->title : 'All tutorials completed!' }}';
        let buttonText = '{{ session('nextTutorial') ? 'Start next: ' . session('nextTutorial')->title : 'Go to Tutorials' }}';

        Swal.fire({
            icon: 'success',
            title: 'Tutorial completed',
            html: `
                <p style="color:#6c757d; margin-bottom:10px;">
                    Up next: ${nextTitle}
                </p>
                <p style="font-size:14px; color:#6c757d;">
                    {{ session('watchedCount', 0) }} of {{ session('totalCount', 5) }} complete —
                    <b style="color:#a9761d;">{{ session('progressPercentage', 0) }}%</b>
                </p>
                <div style="height:6px; background:#e9ecef; border-radius:4px; overflow:hidden; max-width:200px; margin:10px auto;">
                    <div style="height:100%; width:{{ session('progressPercentage', 0) }}%; background:#a9761d;"></div>
                </div>
            `,
            confirmButtonText: buttonText,
            confirmButtonColor: '#a9761d',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = "{{ route('artist.tutorials.index') }}";
            }
        });
    });
</script>
@endif
@endsection