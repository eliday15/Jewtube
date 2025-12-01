@foreach($videos as $video)
    <div class="video-card group cursor-pointer" onclick="window.location.href='{{ route('platform.watch', $video->id) }}'">
        <!-- Thumbnail Container -->
        <div class="video-thumbnail-container rounded-lg overflow-hidden bg-gray-200 relative">
            <!-- Thumbnail Image -->
            <img src="{{ $video->getThumbnailUrl() }}"
                 alt="{{ $video->getTitle() }}"
                 class="video-thumbnail transition-opacity duration-200"
                 loading="lazy"
                 decoding="async">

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
            <!-- Channel Avatar - Clickable -->
            <div class="flex-shrink-0 mr-3">
                <a href="{{ route('platform.channel', $video->getChannelId()) }}"
                   onclick="event.stopPropagation();"
                   class="block">
                    <img src="{{ $video->getChannelAvatarUrl() }}"
                         alt="{{ $video->getChannelName() }}"
                         class="channel-avatar hover:opacity-80 transition-opacity"
                         loading="lazy"
                         decoding="async">
                </a>
            </div>

            <!-- Video Details -->
            <div class="flex-1 pr-2">
                <!-- Video Title -->
                <h3 class="video-title mb-1">
                    {{ $video->getTitle() }}
                </h3>

                <!-- Channel Name & Verification - Clickable -->
                <div class="video-metadata mb-0.5">
                    <a href="{{ route('platform.channel', $video->getChannelId()) }}"
                       onclick="event.stopPropagation();"
                       class="hover:text-gray-900">
                        {{ $video->getChannelName() }}
                    </a>
                    @if(isset($channels[$video->getChannelId()]) && $channels[$video->getChannelId()]->is_verified)
                        <svg class="inline-block w-3 h-3 ml-1 text-gray-600" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                        </svg>
                    @endif
                </div>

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
