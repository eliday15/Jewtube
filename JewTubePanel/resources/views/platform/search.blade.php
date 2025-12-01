@extends('platform.layouts.app')

@section('title', 'Search' . ($query ? ' - ' . $query : '') . ' - JewTube')

@section('content')
    <div class="p-6">
        <!-- Search Header -->
        <div class="mb-6">
            @if($query)
                <h1 class="text-3xl font-bold text-gray-900">Search results for "{{ $query }}"</h1>
                <p class="text-gray-600 mt-1">
                    {{ number_format($results->total()) }} {{ $results->total() == 1 ? 'result' : 'results' }}
                </p>
            @else
                <h1 class="text-3xl font-bold text-gray-900">Search</h1>
                <p class="text-gray-600 mt-1">Enter a search term to find videos</p>
            @endif
        </div>

        @if($query && $results->count() > 0)
            <!-- Search Results Video Grid -->
            <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @include('platform.partials.video-list', ['videos' => $results])
            </div>

            <!-- Pagination -->
            @if($results->hasPages())
                <div class="mt-8 flex justify-center">
                    {{ $results->links() }}
                </div>
            @endif
        @elseif($query)
            <!-- No Results -->
            <div class="text-center py-12">
                <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-medium text-gray-600 mb-2">No results found</h3>
                <p class="text-gray-500">Try different keywords or check your spelling</p>
            </div>
        @else
            <!-- No Search Query -->
            <div class="text-center py-12">
                <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-medium text-gray-600 mb-2">Start searching</h3>
                <p class="text-gray-500">Use the search bar above to find videos, channels, and more</p>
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
</script>
@endpush