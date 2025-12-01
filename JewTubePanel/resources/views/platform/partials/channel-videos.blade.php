@foreach($videos as $video)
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

            <!-- Watch Progress Bar -->
            @if(isset($video->watchProgress) && $video->watchProgress > 0)
                <div class="video-progress" style="width: {{ $video->watchProgress }}%"></div>
            @endif

            <!-- Hover Preview (optional) -->
            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all duration-200"></div>
        </div>

        <!-- Video Info Container -->
        <div class="flex mt-3 px-1">
            <!-- Video Details (no channel avatar for channel page) -->
            <div class="flex-1 pr-2">
                <!-- Video Title -->
                <h3 class="video-title mb-1">
                    {{ $video->getTitle() }}
                </h3>

                <!-- View Count & Upload Time -->
                <div class="video-metadata">
                    <span data-views="{{ $video->getViewsCount() }}">{{ $video->getFormattedViews() }} views</span>
                    <span class="mx-1">•</span>
                    <span>{{ $video->getUploadTimeCarbon()?->diffForHumans() ?? 'Unknown' }}</span>
                </div>
            </div>

            <!-- Three-dot Menu -->
            <div class="video-menu flex-shrink-0">
                <button class="p-1 hover:bg-gray-100 rounded-full" onclick="event.stopPropagation();">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
@endforeach
