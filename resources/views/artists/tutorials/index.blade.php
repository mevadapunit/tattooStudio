{{-- resources/views/artists/tutorials/index.blade.php --}}
@extends('admin.layout.main')
@php
    $role = Auth::guard('admins')->check() ? 'Admin' : (Auth::guard('artists')->check() ? 'Artist' : (Auth::guard('sales')->check() ? 'Sales' : 'Guest'));
@endphp

@section('title', $role . ' | Your Learning Journey')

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
        --lj-locked-bg: #eceae7;
    }

    .learning-page {
        background: var(--lj-bg-page);
        padding: 28px 32px;
        border-radius: 12px;
    }

    .lj-progress-panel {
        background: #faf6ee;
        border: 1px solid #ece4d4;
        border-radius: 12px;
        padding: 28px 32px;
        margin-bottom: 24px;
    }

    .lj-progress-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .lj-badge {
        display: inline-block;
        background: var(--lj-gold-bg);
        color: var(--lj-gold-dark);
        font-size: 12px;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 20px;
        margin-bottom: 10px;
    }

    .lj-heading {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 26px;
        font-weight: 600;
        color: var(--lj-text-dark);
        margin: 0;
    }

    .lj-percent {
        text-align: right;
    }

    .lj-percent-value {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 32px;
        font-weight: 700;
        color: var(--lj-gold);
        line-height: 1;
    }

    .lj-percent-label {
        font-size: 13px;
        color: var(--lj-text-muted);
        margin-top: 4px;
    }

    .lj-progress-track {
        height: 8px;
        background: #e6e2da;
        border-radius: 6px;
        overflow: hidden;
    }

    .lj-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--lj-gold-dark), var(--lj-gold));
        border-radius: 6px;
        transition: width 0.8s ease;
    }

    .lj-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .lj-card {
        background: #ffffff;
        border: 1px solid #ece9e4;
        border-radius: 12px;
        padding: 22px 26px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        transition: box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .lj-card:hover {
        box-shadow: 0 4px 16px rgba(0,0,0,0.05);
    }

    .lj-card-locked {
        background: #fafafa;
    }

    .lj-card-locked .lj-card-title,
    .lj-card-locked .lj-card-desc {
        color: #b8b4ae;
    }

    .lj-card-left {
        display: flex;
        align-items: flex-start;
        gap: 18px;
    }

    .lj-number {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 14px;
    }

    .lj-number-done,
    .lj-number-active {
        background: var(--lj-gold-bg);
        color: var(--lj-gold-dark);
        border: 1px solid var(--lj-gold-border);
    }

    .lj-number-locked {
        background: var(--lj-locked-bg);
        color: #b0aca6;
    }

    .lj-card-title {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: 17px;
        font-weight: 600;
        color: var(--lj-text-dark);
        margin: 0 0 4px 0;
    }

    .lj-card-desc {
        font-size: 14px;
        color: var(--lj-text-muted);
        margin: 0 0 10px 0;
        line-height: 1.5;
        max-width: 520px;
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
        padding: 3px 10px;
        border-radius: 20px;
    }

    .lj-time {
        font-size: 13px;
        color: var(--lj-text-muted);
    }

    .lj-btn-watch {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid var(--lj-gold);
        color: var(--lj-gold-dark);
        background: transparent;
        padding: 8px 20px;
        border-radius: 30px;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .lj-btn-watch:hover {
        background: var(--lj-gold);
        color: #fff;
        text-decoration: none;
    }

    .lj-link-rewatch {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--lj-gold-dark);
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
    }

    .lj-link-rewatch:hover {
        text-decoration: underline;
        color: var(--lj-gold-dark);
    }

    .lj-locked-text {
        font-size: 13px;
        color: #b0aca6;
        white-space: nowrap;
    }

    .lj-search-filter {
        background: #faf6ee;
        border: 1px solid #ece9e4;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
    }

    .lj-search-filter .btn-primary {
        background: #a9761d;
        border-color: #a9761d;
        color: #fff;
    }

    .lj-search-filter .btn-primary:hover {
        background: #8a6015;
        border-color: #8a6015;
        color: #fff;
    }

    .lj-search-filter .btn-secondary {
        background: #6c757d;
        border-color: #6c757d;
        color: #fff;
    }

    .lj-search-filter .btn-secondary:hover {
        background: #5a6268;
        border-color: #5a6268;
        color: #fff;
    }

    .lj-search-filter .form-control {
        border: 1px solid #ece9e4;
        border-radius: 8px;
        background: #ffffff;
        color: #2b2620;
        height: 40px;
        font-size: 14px;
        padding: 8px 12px;
    }

    .lj-search-filter .form-control:focus {
        border-color: #a9761d;
        box-shadow: 0 0 0 2px rgba(169, 118, 29, 0.15);
        outline: none;
    }

    .lj-search-filter .form-control::placeholder {
        color: #b0aca6;
        font-size: 13px;
    }

    .lj-search-filter select.form-control {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%238a6015' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        padding-right: 35px;
    }

    .lj-search-filter select.form-control option {
        padding: 8px 12px;
        background: #ffffff;
        color: #2b2620;
    }

    .lj-search-filter select.form-control option:hover {
        background: #f8ecd8;
    }

    @media (max-width: 767px) {
        .learning-page { padding: 20px; }
        .lj-progress-panel { padding: 20px; }
        .lj-progress-top { flex-direction: column; }
        .lj-percent { text-align: left; }
        .lj-card { flex-direction: column; align-items: flex-start; }
    }
</style>
@endsection

@section('content')
<div class="learning-page">

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <!-- PROGRESS PANEL -->
    <div class="lj-progress-panel" id="progressPanel">
        <div class="lj-progress-top">
            <div>
                <span class="lj-badge">Your Learning Journey</span>
                <h2 class="lj-heading" id="progressTitle">
                    @if(($watchedCount ?? 0) == 0)
                        Let's begin your learning journey
                    @elseif(($watchedCount ?? 0) >= ($allTutorials ?? 0) && ($allTutorials ?? 0) > 0)
                        You're all done — great work!
                    @else
                        You're doing great — {{ ($allTutorials ?? 0) - ($watchedCount ?? 0) }} tutorials to go
                    @endif
                </h2>
            </div>
            <div class="lj-percent">
                <div class="lj-percent-value" id="progressPercent">{{ $progressPercentage ?? 0 }}%</div>
                <div class="lj-percent-label" id="progressCount">{{ $watchedCount ?? 0 }} of {{ $allTutorials ?? 0 }} tutorials watched</div>
            </div>
        </div>
        <div class="lj-progress-track">
            <div class="lj-progress-fill" id="progressFill" style="width: {{ $progressPercentage ?? 0 }}%;"></div>
        </div>
    </div>

    <!-- SEARCH FILTERS -->
    <div class="lj-search-filter">
        <div class="row">
            <div class="col-md-5">
                <input type="text" id="tutorialSearch" class="form-control" placeholder="Search by title, category...">
            </div>
            <div class="col-md-4">
                <select id="tutorialCategory" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($categories ?? [] as $category)
                        <option value="{{ $category }}">{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <div class="d-flex gap-2">
                    <button class="btn btn-primary w-100" id="tutorialSearchBtn">Search</button>
                    <button class="btn btn-secondary w-100 ml-2" id="tutorialResetBtn">Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- TUTORIAL LIST -->
    <div class="lj-list" id="tutorialList">
        @include('artists.tutorials.tutorial_ajax_listing', [
            'tutorials' => $tutorials,
            'watchedStatuses' => $watchedStatuses
        ])
    </div>

    <!-- PAGINATION -->
    <div id="tutorialPagination" class="mt-3">
        {{ $tutorials->links() }}
    </div>

</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {

    function loadTutorialData(page = 1) {
        var search = document.getElementById('tutorialSearch').value;
        var category = document.getElementById('tutorialCategory').value;

        document.getElementById('tutorialList').innerHTML = `
            <div style="text-align: center; padding: 40px;">
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
                <div style="font-size: 13px; color: #6c757d; margin-top: 5px;">Loading tutorials...</div>
            </div>
        `;

        var url = "{{ route('artist.tutorials.index') }}?search=" + encodeURIComponent(search) +
            "&category=" + encodeURIComponent(category) +
            "&page=" + page +
            "&_ajax=1";

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(response => {
            if (response.success) {
                document.getElementById('tutorialList').innerHTML = response.html;
                document.getElementById('tutorialPagination').innerHTML = response.pagination;
                document.getElementById('progressPercent').textContent = response.progress_percentage + '%';
                document.getElementById('progressFill').style.width = response.progress_percentage + '%';
                document.getElementById('progressCount').textContent = response.watched_count + ' of ' + response.all_tutorials + ' tutorials watched';

                // Update title
                var title = document.getElementById('progressTitle');
                var remaining = response.all_tutorials - response.watched_count;
                if (response.watched_count == 0) {
                    title.textContent = "Let's begin your learning journey";
                } else if (remaining == 0) {
                    title.textContent = "You're all done — great work!";
                } else {
                    title.textContent = "You're doing great — " + remaining + " tutorials to go";
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('tutorialList').innerHTML = `
                <div style="text-align: center; padding: 30px; color: red;">
                    Error loading tutorials. Please try again.
                </div>
            `;
        });
    }

    // Search Button
    document.getElementById('tutorialSearchBtn').addEventListener('click', function() {
        loadTutorialData(1);
    });

    // Reset Button
    document.getElementById('tutorialResetBtn').addEventListener('click', function() {
        document.getElementById('tutorialSearch').value = '';
        document.getElementById('tutorialCategory').value = '';
        loadTutorialData(1);
    });

    // Enter Key
    document.getElementById('tutorialSearch').addEventListener('keypress', function(e) {
        if (e.which === 13) loadTutorialData(1);
    });

    // Pagination
    document.addEventListener('click', function(e) {
        if (e.target.closest('#tutorialPagination a')) {
            e.preventDefault();
            var page = e.target.closest('#tutorialPagination a').href.split('page=')[1];
            if (page) {
                loadTutorialData(page);
            }
        }
    });
});

@if(session('showSuccessPopup'))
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
@endif
</script>
@endsection