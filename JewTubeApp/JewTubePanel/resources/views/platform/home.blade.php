@extends('platform.layouts.app')

@section('title', 'JewTube - Home')

@section('content')
    <div class="p-6">
        {{-- Category Title Header --}}
        @if(isset($selectedCategory) && $selectedCategory)
            <div class="mb-6">
                <div class="flex items-center space-x-3">
                    @if($selectedCategory->icon)
                        <i class="{{ $selectedCategory->icon }} text-3xl text-red-600"></i>
                    @endif
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $selectedCategory->getName() }}</h1>
                        <p class="text-gray-600 mt-1">
                            {{ $videos->total() }} {{ $videos->total() == 1 ? 'video' : 'videos' }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Debug: Videos count = {{ $videos->count() }} --}}
        @if($videos && $videos->count() > 0)
            <!-- Video Grid Container -->
            <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @include('platform.partials.video-list')
            </div>

            <!-- Loading spinner for infinite scroll -->
            <div id="loading-spinner" class="hidden text-center py-8">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
            </div>
        @else
            <!-- No videos message -->
            <div class="text-center py-12">
                <i class="fas fa-video-slash text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">No videos available</p>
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

    // Infinite scroll implementation
    let currentPage = {{ $videos->currentPage() }};
    let lastPage = {{ $videos->lastPage() }};
    let isLoading = false;
    let seed = new URLSearchParams(window.location.search).get('seed') || Date.now();

    function loadMoreVideos() {
        if (isLoading || currentPage >= lastPage) return;

        isLoading = true;
        document.getElementById('loading-spinner').classList.remove('hidden');

        const nextPage = currentPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', nextPage);
        url.searchParams.set('seed', seed);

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

    // Update URL with seed parameter if not present
    if (!new URLSearchParams(window.location.search).get('seed')) {
        const url = new URL(window.location.href);
        url.searchParams.set('seed', seed);
        window.history.replaceState(null, null, url);
    }
</script>
@endpush