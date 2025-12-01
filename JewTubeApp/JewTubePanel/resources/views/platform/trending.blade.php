@extends('platform.layouts.app')

@section('title', 'Trending - JewTube')

@section('content')
    <div class="p-6">
        <!-- Trending Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-semibold mb-4">
                <i class="fas fa-fire text-red-600"></i> Trending
            </h1>

            <!-- Filter Tabs -->
            <div class="flex space-x-1 border-b border-gray-200">
                <a href="{{ route('platform.trending', ['period' => 'today']) }}"
                   class="px-4 py-2 {{ (request('period') == 'today') ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-600 hover:text-gray-900' }}">
                    Today
                </a>
                <a href="{{ route('platform.trending', ['period' => 'week']) }}"
                   class="px-4 py-2 {{ (request('period') == 'week') ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-600 hover:text-gray-900' }}">
                    This Week
                </a>
                <a href="{{ route('platform.trending', ['period' => 'month']) }}"
                   class="px-4 py-2 {{ (request('period') == 'month') ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-600 hover:text-gray-900' }}">
                    This Month
                </a>
                <a href="{{ route('platform.trending', ['period' => 'all']) }}"
                   class="px-4 py-2 {{ (request('period', 'all') == 'all') ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-600 hover:text-gray-900' }}">
                    All Time
                </a>
            </div>
        </div>

        @if($videos && $videos->count() > 0)
            <!-- Video Grid Container -->
            <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @include('platform.partials.video-list')
            </div>

            <!-- Pagination -->
            @if($videos instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div class="mt-8">
                    {{ $videos->links() }}
                </div>
            @endif
        @else
            <!-- No videos message -->
            <div class="text-center py-12">
                <i class="fas fa-fire-extinguisher text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500 text-lg">No trending videos yet</p>
                <p class="text-gray-400 text-sm mt-2">Check back later for the hottest content!</p>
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

    .channel-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        object-fit: cover;
    }
</style>
@endpush
