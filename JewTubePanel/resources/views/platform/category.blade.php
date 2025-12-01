@extends('platform.layouts.app')

@section('title', $category->getName() . ' - JewTube')

@section('content')
<div class="p-6">
    <!-- Category Header -->
    <div class="mb-6">
        <div class="flex items-center mb-4">
            <i class="{{ $category->getIcon() }} text-3xl text-gray-700 mr-4"></i>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $category->getName() }}</h1>
                <p class="text-gray-600 mt-1">
                    {{ number_format($paginatedVideos->total()) }} {{ $paginatedVideos->total() == 1 ? 'video' : 'videos' }}
                </p>
            </div>
        </div>

        @if($category->description ?? false)
            <p class="text-gray-700 max-w-4xl">{{ $category->description }}</p>
        @endif
    </div>

    <!-- Filter and Sort Options -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-4">
            <div class="flex items-center space-x-2">
                <i class="fas fa-filter text-gray-500"></i>
                <span class="text-sm text-gray-600">Sort by:</span>
                <select id="sort-filter" class="border border-gray-300 rounded px-3 py-1 text-sm focus:outline-none focus:border-blue-500">
                    <option value="newest">Upload date (newest)</option>
                    <option value="oldest">Upload date (oldest)</option>
                    <option value="popular">View count</option>
                    <option value="title">Title (A-Z)</option>
                </select>
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <button id="grid-view" class="p-2 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded">
                <i class="fas fa-th-large"></i>
            </button>
            <button id="list-view" class="p-2 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded">
                <i class="fas fa-list"></i>
            </button>
        </div>
    </div>

    <!-- Videos Content -->
    @if($paginatedVideos && $paginatedVideos->count() > 0)
        <!-- Video Grid Container -->
        <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach($paginatedVideos as $video)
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
                        <!-- Channel Avatar -->
                        <div class="flex-shrink-0 mr-3">
                            <img src="{{ $video->getChannelAvatarUrl() }}"
                                 alt="{{ $video->getChannelName() }}"
                                 class="channel-avatar">
                        </div>

                        <!-- Video Details -->
                        <div class="flex-1 pr-2">
                            <!-- Video Title -->
                            <h3 class="video-title mb-1">
                                {{ $video->getTitle() }}
                            </h3>

                            <!-- Channel Name & Verification -->
                            <div class="video-metadata mb-0.5">
                                <span class="hover:text-gray-900">
                                    {{ $video->getChannelName() }}
                                </span>
                                @if($video->channel && $video->channel->isVerified())
                                    <svg class="inline-block w-3 h-3 ml-1 text-gray-600" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                    </svg>
                                @endif
                            </div>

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
        </div>

        <!-- Pagination -->
        @if($paginatedVideos->hasPages())
            <div class="mt-8 flex justify-center">
                {{ $paginatedVideos->links() }}
            </div>
        @endif

        <!-- Loading spinner for infinite scroll -->
        <div id="loading-spinner" class="hidden text-center py-8">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
        </div>
    @else
        <!-- No videos message -->
        <div class="text-center py-12">
            <i class="fas fa-video-slash text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-medium text-gray-600 mb-2">No videos found</h3>
            <p class="text-gray-500">No videos have been uploaded to this category yet.</p>
        </div>
    @endif
</div>
@endsection

@push('styles')
<style>
    /* Video thumbnail hover effects */
    .video-thumbnail-container {
        position: relative;
        padding-bottom: 56.25%; /* 16:9 aspect ratio */
        background: #f0f0f0;
    }

    .video-thumbnail {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Video duration badge */
    .video-duration {
        position: absolute;
        bottom: 4px;
        right: 4px;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 2px 4px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 2px;
    }

    /* Video progress bar */
    .video-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 4px;
        background: #ff0000;
        transition: height 0.2s;
    }

    .video-card:hover .video-progress {
        height: 6px;
    }

    /* Channel avatar */
    .channel-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        object-fit: cover;
    }

    /* Video title */
    .video-title {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.25rem;
        max-height: 2.5rem;
        font-weight: 500;
        color: #030303;
    }

    /* Video metadata */
    .video-metadata {
        color: #606060;
        font-size: 14px;
        line-height: 1.2rem;
    }

    .video-card:hover .video-title {
        color: #030303;
    }

    /* Three-dot menu */
    .video-menu {
        opacity: 0;
        transition: opacity 0.2s;
    }

    .video-card:hover .video-menu {
        opacity: 1;
    }

    .video-card:hover {
        cursor: pointer;
    }

    .video-card:hover .video-thumbnail {
        opacity: 0.85;
    }

    /* List view styles */
    .list-view .video-container {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .list-view .video-card {
        display: flex;
        align-items: start;
        padding: 1rem;
        border: 1px solid #e5e7eb;
        rounded: 0.5rem;
    }

    .list-view .video-thumbnail-container {
        width: 240px;
        padding-bottom: 135px;
        margin-right: 1rem;
        flex-shrink: 0;
    }
</style>
@endpush

@push('scripts')
<script>
    // Sort functionality
    document.getElementById('sort-filter').addEventListener('change', function() {
        const sortBy = this.value;
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('sort', sortBy);
        window.location.href = currentUrl.toString();
    });

    // View toggle functionality
    document.getElementById('grid-view').addEventListener('click', function() {
        document.getElementById('video-container').classList.remove('list-view');
        this.classList.add('bg-gray-200');
        document.getElementById('list-view').classList.remove('bg-gray-200');
    });

    document.getElementById('list-view').addEventListener('click', function() {
        document.getElementById('video-container').classList.add('list-view');
        this.classList.add('bg-gray-200');
        document.getElementById('grid-view').classList.remove('bg-gray-200');
    });

    // Format view count
    function formatViews(views) {
        if (views >= 1000000) {
            return (views / 1000000).toFixed(1) + 'M views';
        } else if (views >= 1000) {
            return (views / 1000).toFixed(1) + 'K views';
        } else {
            return views + ' views';
        }
    }

    // Format duration
    function formatDuration(milliseconds) {
        const seconds = Math.floor(milliseconds / 1000);
        const minutes = Math.floor(seconds / 60);
        const hours = Math.floor(minutes / 60);

        if (hours > 0) {
            const mins = minutes % 60;
            const secs = seconds % 60;
            return `${hours}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        } else {
            const secs = seconds % 60;
            return `${minutes}:${secs.toString().padStart(2, '0')}`;
        }
    }

    // Initialize view count formatting
    document.querySelectorAll('[data-views]').forEach(el => {
        const views = parseInt(el.dataset.views);
        el.textContent = formatViews(views);
    });

    // Initialize duration formatting
    document.querySelectorAll('[data-duration]').forEach(el => {
        const duration = parseInt(el.dataset.duration);
        el.textContent = formatDuration(duration);
    });
</script>
@endpush