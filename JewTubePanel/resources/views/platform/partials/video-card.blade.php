<div class="video-card group cursor-pointer" onclick="window.location.href='{{ route('platform.watch', $video->id) }}'">
    <!-- Thumbnail Container -->
    <div class="video-thumbnail-container rounded-lg overflow-hidden bg-gray-200 relative">
        <!-- Thumbnail Image -->
        <img src="{{ $video->getThumbnailUrl() }}"
             alt="{{ $video->getTitle() }}"
             class="video-thumbnail transition-opacity duration-200"
             loading="lazy">

        <!-- Video Duration -->
        @if($video->getDuration())
            <span class="video-duration" data-duration="{{ $video->getDuration() }}">
                {{ $video->getFormattedDuration() }}
            </span>
        @endif

        <!-- Hover Preview -->
        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all duration-200"></div>
    </div>

    <!-- Video Info Container -->
    <div class="mt-3">
        <!-- Video Title -->
        <h3 class="video-title mb-2">
            {{ $video->getTitle() }}
        </h3>

        <!-- View Count & Upload Time -->
        <div class="video-metadata">
            <span data-views="{{ $video->getViewsCount() }}">{{ $video->getFormattedViews() }} views</span>
            <span class="mx-1">•</span>
            @php
                // Use getUploadTimeCarbon() which already handles all timestamp types
                $timeAgo = $video->getUploadTimeCarbon()?->diffForHumans() ?? 'Unknown';
            @endphp
            <span>{{ $timeAgo }}</span>
        </div>
    </div>
</div>
