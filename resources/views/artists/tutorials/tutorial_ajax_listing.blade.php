@php $unlockNext = true; @endphp
@forelse($tutorials as $index => $tutorial)
    @php
        // ✅ Use lockStatuses if available, otherwise calculate
        if(isset($lockStatuses[$tutorial->id])) {
            $isWatched = $lockStatuses[$tutorial->id]['is_watched'];
            $isCurrent = $lockStatuses[$tutorial->id]['is_current'];
            $isLocked = $lockStatuses[$tutorial->id]['is_locked'];
        } else {
            $isWatched = isset($watchedStatuses[$tutorial->id]) && $watchedStatuses[$tutorial->id];
            $isCurrent = !$isWatched && $unlockNext;
            $isLocked = !$isWatched && !$unlockNext;
            if (!$isWatched) {
                $unlockNext = false;
            }
        }
    @endphp

    <div class="lj-card {{ $isLocked ? 'lj-card-locked' : '' }}">
        <div class="lj-card-left">
            <div class="lj-number {{ $isWatched ? 'lj-number-done' : ($isLocked ? 'lj-number-locked' : 'lj-number-active') }}">
                @if($isWatched)
                    <i class="ti-check"></i>
                @elseif($isLocked)
                    <i class="ti-lock"></i>
                @else
                    {{ $index + 1 }}
                @endif
            </div>
            <div class="lj-card-text">
                <h5 class="lj-card-title">{{ $tutorial->title }}</h5>
                <p class="lj-card-desc">{{ $tutorial->title_description ?? 'Complete this tutorial to learn more.' }}</p>
                <div class="lj-meta">
                    <span class="lj-tag">{{ $tutorial->category ?? 'N/A' }}</span>
                    <span class="lj-time"><i class="ti-time"></i> {{ $tutorial->video_duration ?? '00:00' }}</span>
                </div>
            </div>
        </div>

        <div class="lj-card-right">
            @if($isWatched)
                <a href="{{ route('artist.tutorials.show', encrypt($tutorial->id)) }}" class="lj-link-rewatch">
                    <i class="ti-reload"></i> Rewatch
                </a>
            @elseif($isCurrent)
                <a href="{{ route('artist.tutorials.show', encrypt($tutorial->id)) }}" class="lj-btn-watch">
                    <i class="ti-control-play"></i> Watch tutorial
                </a>
            @else
                <span class="lj-locked-text">Complete previous first</span>
            @endif
        </div>
    </div>
@empty
    <div class="text-center py-5">
        <i class="ti-video-clapper" style="font-size: 48px; color: #dee2e6;"></i>
        <h5 class="mt-3 text-muted">No Tutorials Available</h5>
        <p class="text-muted">Check back later for new tutorials.</p>
    </div>
@endforelse