{{-- resources/views/admin/tutorial/show.blade.php --}}
@extends('artists.front-layouts.app')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | View Tutorial')

@section('content')
<section class="section-radius py-5" style="background-color: #000;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-4">
                    <h1 class="text-white">{{ $tutorial->title }}</h1>
                </div>

                <div class="card bg-dark">
                    <div class="card-body">
                        @php
                            $link = $tutorial->link ?? '';
                            $isYouTube = false;

                            if ($link) {
                                $isYouTube = strpos($link, 'youtube.com') !== false ||
                                             strpos($link, 'youtu.be') !== false;
                            }
                        @endphp

                        @if($tutorial->video)
                            <div class="embed-responsive embed-responsive-16by9">
                                <video
                                    class="embed-responsive-item"
                                    controls
                                    controlsList="nodownload"
                                    oncontextmenu="return false;">
                                    <source src="{{ asset($tutorial->video) }}" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                        @elseif($tutorial->link && $isYouTube)
                            <div class="embed-responsive embed-responsive-16by9">
                                <iframe
                                    src="{{ $tutorial->link }}"
                                    class="embed-responsive-item"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen
                                    frameborder="0">
                                </iframe>
                            </div>
                        @elseif($tutorial->link)
                            <div class="embed-responsive embed-responsive-16by9">
                                <video
                                    class="embed-responsive-item"
                                    controls
                                    controlsList="nodownload"
                                    oncontextmenu="return false;">
                                    <source src="{{ $tutorial->link }}" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                        @else
                            <div class="text-center text-white py-5">
                                <i class="ti-video-clapper" style="font-size: 48px;"></i>
                                <p class="mt-3">No video available</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- ✅ TUTORIAL DETAILS (Proper Design)        -->
                <!-- ========================================== -->
                <div class="card bg-dark mt-3" style="border: 1px solid #333; border-radius: 12px;">
                    <div class="card-body" style="padding: 18px 24px;">
                        <div class="row">
                            <!-- Category -->
                            <div class="col-md-4 mb-2 mb-md-0 mt-3">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="ti-tag" style="color: #6c757d; font-size: 14px;"></i>
                                    <div>
                                        <small style="color: #6c757d; display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Category</small>
                                        <span style="color: #fff; font-weight: 500;">{{ $tutorial->category ?? 'N/A' }}</span>
                                    </div>
                                </div>
                            </div>
                            <!-- Duration -->
                            <div class="col-md-4 mb-2 mb-md-0 mt-3">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="ti-time" style="color: #6c757d; font-size: 14px;"></i>
                                    <div>
                                        <small style="color: #6c757d; display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Duration</small>
                                        <span style="color: #fff; font-weight: 500;">{{ $tutorial->video_duration ?? '00:00' }}</span>
                                    </div>
                                </div>
                            </div>
                            <!-- Sort -->
                            <div class="col-md-4 mt-3">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="ti-sort" style="color: #6c757d; font-size: 14px;"></i>
                                    <div>
                                        <small style="color: #6c757d; display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Sort Order</small>
                                        <span style="color: #fff; font-weight: 500;">{{ $tutorial->sort ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        @if($tutorial->title_description)
                        <hr style="border-color: #333; margin: 14px 0 12px 0;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <i class="ti-file" style="color: #6c757d; font-size: 14px;"></i>
                                <small style="color: #6c757d; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Description</small>
                            </div>
                            <span style="display: block; color: #fff; font-weight: 500; margin-left: 6px; margin-bottom: 7px;">
                                {{ $tutorial->title_description ?? 'N/A' }}
                            </span>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Back Button -->
                <div class="text-center mt-3">
                    @php
                        if (Auth::guard('admins')->check()) {
                            $backRoute = route('admin.tutorials.index');
                        } elseif (Auth::guard('sales')->check()) {
                            $backRoute = url('/tutorials');
                        } else {
                            $backRoute = route('artist.tutorials.index');
                        }
                    @endphp
                    <a href="{{ $backRoute }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Tutorials
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('custom-css')
<style>
    .embed-responsive {
        position: relative;
        display: block;
        width: 100%;
        padding: 0;
        overflow: hidden;
        background-color: #000;
        border-radius: 8px;
    }

    .embed-responsive::before {
        display: block;
        content: "";
        padding-top: 56.25%;
    }

    .embed-responsive .embed-responsive-item,
    .embed-responsive iframe,
    .embed-responsive video {
        position: absolute;
        top: 0;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border: 0;
        border-radius: 8px;
    }

    .card {
        border: 1px solid #333;
        background-color: #1a1a1a !important;
        border-radius: 12px;
        overflow: hidden;
    }

    .card-body {
        padding: 0 !important;
    }

    video {
        background-color: #000;
    }

    iframe {
        background-color: #000;
    }
</style>
@endsection