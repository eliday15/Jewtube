@extends('platform.layouts.app')

@section('title', 'Subscriptions - JewTube')

@section('content')
<div class="p-6">
    @auth('platform')
        @if(isset($subscribedChannels))
            @if($subscribedChannels->count() > 0)
                <!-- Subscribed Channels Section -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Your Subscribed Channels</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">
                        @foreach($subscribedChannels as $channel)
                            <a href="{{ route('platform.channel', $channel->id) }}"
                               class="flex flex-col items-center p-4 rounded-lg hover:bg-gray-50 transition-all group">
                                <img src="{{ $channel->channelThumbnail }}"
                                     alt="{{ $channel->channelName }}"
                                     class="w-28 h-28 rounded-full object-cover mb-3 border-3 border-gray-200 group-hover:border-red-500 transition-all shadow-md">
                                <p class="text-sm font-semibold text-gray-900 text-center line-clamp-2 mb-1">
                                    {{ $channel->channelName }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ $channel->videoCount }} videos
                                </p>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Divider -->
                <hr class="my-8 border-gray-300">
            @endif
        @endif

        @if(isset($videos) && $videos->count() > 0)
            <!-- Latest Videos Section -->
            <div class="mb-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">Latest Videos</h2>
            </div>

            <!-- Video Grid Container -->
            <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @include('platform.partials.video-list')
            </div>

            <!-- Loading spinner for infinite scroll -->
            <div id="loading-spinner" class="hidden text-center py-8">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
            </div>
        @else
            <!-- No Subscriptions Message -->
            <div class="text-center py-12">
                <i class="fas fa-heart text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-medium text-gray-600 mb-2">No subscriptions yet</h3>
                <p class="text-gray-500 mb-6">Subscribe to channels to see their latest videos here</p>
                <a href="{{ route('platform.home') }}" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-full hover:bg-red-700">
                    <i class="fas fa-search mr-2"></i>
                    Discover Channels
                </a>
            </div>
        @endif
    @else
        <!-- Not Logged In Message -->
        <div class="text-center py-12">
            <i class="fas fa-user-circle text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-medium text-gray-600 mb-2">Sign in to see your subscriptions</h3>
            <p class="text-gray-500 mb-6">Subscribe to channels and never miss new videos</p>
            <a href="{{ route('platform.auth.login') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700">
                <i class="fas fa-sign-in-alt mr-2"></i>
                Sign In
            </a>
        </div>
    @endauth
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

    /* Channel card styles */
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    /* Hide scrollbar for channel list */
    .scrollbar-hide::-webkit-scrollbar {
        display: none;
    }

    .scrollbar-hide {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>
@endpush

@push('scripts')
<script>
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

    @if(isset($videos) && $videos->count() > 0)
    // Infinite scroll implementation
    let currentPage = {{ $videos->currentPage() }};
    let lastPage = {{ $videos->lastPage() }};
    let isLoading = false;

    function loadMoreVideos() {
        if (isLoading || currentPage >= lastPage) return;

        isLoading = true;
        document.getElementById('loading-spinner').classList.remove('hidden');

        const nextPage = currentPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', nextPage);

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(html => {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html;

            const newVideos = tempDiv.querySelectorAll('.video-card');
            const videoContainer = document.getElementById('video-container');

            newVideos.forEach(video => {
                videoContainer.appendChild(video);
            });

            // Format new video data
            document.querySelectorAll('[data-views]').forEach(el => {
                if (!el.textContent.includes('views')) {
                    const views = parseInt(el.dataset.views);
                    el.textContent = formatViews(views);
                }
            });

            document.querySelectorAll('[data-duration]').forEach(el => {
                if (!el.textContent.includes(':')) {
                    const duration = parseInt(el.dataset.duration);
                    el.textContent = formatDuration(duration);
                }
            });

            currentPage = nextPage;
            isLoading = false;
            document.getElementById('loading-spinner').classList.add('hidden');
        })
        .catch(error => {
            console.error('Error loading more videos:', error);
            isLoading = false;
            document.getElementById('loading-spinner').classList.add('hidden');
        });
    }

    // Scroll event listener
    window.addEventListener('scroll', () => {
        if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000) {
            loadMoreVideos();
        }
    });
    @endif
</script>
@endpush
