@extends('platform.layouts.app')

@section('title', 'Recent Channels - JewTube')

@section('content')
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Recent Channels</h1>
            <p class="text-gray-600 mt-1">
                Monitor recently created and active channels sorted by latest upload time
            </p>
        </div>

        <!-- Channels Grid -->
        @if($channels && $channels->count() > 0)
            <div id="channel-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-6">
                @include('platform.partials.channel-list')
            </div>

            <!-- Loading Spinner -->
            <div id="loading-spinner" class="hidden text-center py-8">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
                <p class="text-gray-600 mt-2">Loading more channels...</p>
            </div>
        @else
            <!-- Empty State -->
            <div class="bg-white rounded-lg shadow-md border border-gray-200 py-16">
                <div class="text-center">
                    <i class="fas fa-play-circle text-6xl text-gray-300 mb-4"></i>
                    <p class="text-xl text-gray-500 mb-2">No channels found</p>
                    <p class="text-sm text-gray-400">Try adjusting your search or filters</p>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    // Infinite scroll implementation for channels
    let currentPage = {{ $channels->currentPage() }};
    let lastPage = {{ $channels->lastPage() }};
    let isLoading = false;

    function loadMoreChannels() {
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

            const newChannels = tempDiv.querySelectorAll('.channel-card');
            const channelContainer = document.getElementById('channel-container');

            newChannels.forEach(channel => {
                channelContainer.appendChild(channel);
            });

            currentPage = nextPage;
            isLoading = false;
            document.getElementById('loading-spinner').classList.add('hidden');
        })
        .catch(error => {
            console.error('Error loading more channels:', error);
            isLoading = false;
            document.getElementById('loading-spinner').classList.add('hidden');
        });
    }

    // Scroll event listener
    window.addEventListener('scroll', () => {
        if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 1000) {
            loadMoreChannels();
        }
    });
</script>
@endpush
