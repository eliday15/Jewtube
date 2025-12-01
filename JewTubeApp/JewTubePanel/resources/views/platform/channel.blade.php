@extends('platform.layouts.app')

@section('title', $channel->getChannelName() . ' - JewTube')

@section('content')
<div class="min-h-screen">
    <!-- Channel Banner - Generic for all channels -->
    <div class="relative h-32 md:h-48 bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500">
        <!-- Generic pattern overlay -->
        <div class="absolute inset-0 opacity-20" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'0.4\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v6h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E'); background-size: 60px 60px;"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-transparent to-black opacity-40"></div>
    </div>

    <!-- Channel Info -->
    <div class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-6 py-6">
            <div class="flex flex-col md:flex-row items-start md:items-center space-y-4 md:space-y-0 md:space-x-6">
                <!-- Channel Avatar -->
                <div class="flex-shrink-0">
                    <img src="{{ $channel->getChannelThumbnail() }}"
                         alt="{{ $channel->getChannelName() }}"
                         class="w-24 h-24 md:w-32 md:h-32 rounded-full">
                </div>

                <!-- Channel Details -->
                <div class="flex-1">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                        <div>
                            <div class="flex items-center space-x-2">
                                <h1 class="text-2xl md:text-3xl font-bold text-gray-900">
                                    {{ $channel->getChannelName() }}
                                </h1>
                                @if($channel->isVerified())
                                    <svg class="w-6 h-6 text-gray-600" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                    </svg>
                                @endif
                            </div>

                            <div class="flex items-center space-x-4 mt-2 text-gray-600">
                                <span id="subscriber-count" data-count="{{ $channel->getSubscriberCount() }}">{{ number_format($channel->getSubscriberCount()) }} subscribers</span>
                                <span>{{ number_format($paginatedVideos->total()) }} videos</span>
                            </div>

                            @if($channel->getDescription())
                                <p class="mt-3 text-gray-700 max-w-2xl">{{ $channel->getDescription() }}</p>
                            @endif
                        </div>

                        <!-- Subscribe Button -->
                        <div class="mt-4 md:mt-0">
                            @php
                                $isSubscribed = false;
                                if (Auth::guard('platform')->check()) {
                                    $user = Auth::guard('platform')->user();
                                    $userId = $user->id;
                                    $isSubscribed = App\Models\Subscription::where('user_id', $userId)
                                        ->where('channel_id', $channel->id)
                                        ->exists();
                                }
                            @endphp

                            <button id="subscribe-btn"
                                    onclick="toggleSubscription('{{ $channel->id }}')"
                                    class="px-6 py-2 font-medium rounded-full hover:opacity-80 transition-all duration-300 min-h-[44px] focus:outline-none focus:ring-2 focus:ring-red-500 {{ $isSubscribed ? 'bg-gray-200 text-gray-700' : 'bg-red-600 text-white hover:bg-red-700' }}">
                                <span id="subscribe-text">{{ $isSubscribed ? 'SUBSCRIBED' : 'SUBSCRIBE' }}</span>
                                <i id="subscribe-spinner" class="fas fa-spinner fa-spin hidden ml-2"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Channel Navigation -->
    <div class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-6">
            <nav class="flex space-x-8">
                <a href="#videos" class="py-4 border-b-2 border-red-600 text-red-600 font-medium">
                    Videos
                </a>
                <a href="#playlists" class="py-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                    Playlists
                </a>
                <a href="#community" class="py-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                    Community
                </a>
                <a href="#about" class="py-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                    About
                </a>
            </nav>
        </div>
    </div>

    <!-- Channel Content -->
    <div class="max-w-7xl mx-auto px-6 py-6">
        <!-- Videos Section -->
        <div id="videos-section">
            @if($paginatedVideos && $paginatedVideos->count() > 0)
                <!-- Video Grid -->
                <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach($paginatedVideos as $video)
                        @include('platform.partials.video-card', ['video' => $video])
                    @endforeach
                </div>

                <!-- Infinite Scroll Loading Indicator -->
                @if($paginatedVideos->hasMorePages())
                    <div id="loading-indicator" class="mt-8 flex justify-center items-center py-8">
                        <div class="flex items-center space-x-3 text-gray-600">
                            <i class="fas fa-spinner fa-spin text-2xl"></i>
                            <span class="text-lg">Loading more videos...</span>
                        </div>
                    </div>
                @endif

                <!-- End of videos indicator -->
                <div id="end-of-videos" class="mt-8 text-center py-8 hidden">
                    <div class="text-gray-500">
                        <i class="fas fa-check-circle text-2xl mb-2"></i>
                        <p class="text-lg">You've reached the end of the channel</p>
                    </div>
                </div>
            @else
                <!-- No Videos Message -->
                <div class="text-center py-12">
                    <i class="fas fa-video-slash text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-medium text-gray-600 mb-2">No videos uploaded yet</h3>
                    <p class="text-gray-500">This channel hasn't uploaded any videos.</p>
                </div>
            @endif
        </div>
    </div>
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

    .video-card:hover {
        cursor: pointer;
    }

    .video-card:hover .video-thumbnail {
        opacity: 0.85;
    }
</style>
@endpush

@push('scripts')
<script>
    // Toggle subscription - Optimistic UI with auth check
    function toggleSubscription(channelId) {
        const btn = document.getElementById('subscribe-btn');
        const btnText = document.getElementById('subscribe-text');
        const spinner = document.getElementById('subscribe-spinner');
        const isSubscribed = btnText.textContent.trim() === 'SUBSCRIBED';

        // Store original state for rollback
        const originalText = btnText.textContent;
        const originalClasses = {
            bg: isSubscribed ? ['bg-gray-200'] : ['bg-red-600'],
            text: isSubscribed ? ['text-gray-700'] : ['text-white'],
            hover: isSubscribed ? [] : ['hover:bg-red-700']
        };

        // OPTIMISTIC UPDATE - Update UI immediately
        btn.disabled = true;
        spinner.classList.remove('hidden'); // Show loading spinner

        if (isSubscribed) {
            // Show unsubscribe state immediately
            btnText.textContent = 'SUBSCRIBE';
            btn.classList.remove('bg-gray-200', 'text-gray-700');
            btn.classList.add('bg-red-600', 'text-white', 'hover:bg-red-700');
        } else {
            // Show subscribe state immediately
            btnText.textContent = 'SUBSCRIBED';
            btn.classList.remove('bg-red-600', 'text-white', 'hover:bg-red-700');
            btn.classList.add('bg-gray-200', 'text-gray-700');
        }

        // Brief animation
        btn.classList.add('scale-105');
        setTimeout(() => btn.classList.remove('scale-105'), 200);

        // Re-enable button immediately (optimistic)
        setTimeout(() => {
            btn.disabled = false;
            spinner.classList.add('hidden'); // Hide spinner after animation
        }, 300);

        // Process request in BACKGROUND
        const subscribeUrl = `/subscribe/${channelId}`;
        const unsubscribeUrl = `/unsubscribe/${channelId}`;
        const url = isSubscribed ? unsubscribeUrl : subscribeUrl;

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            // Check for 401 - redirect to login and rollback
            if (response.status === 401) {
                // ROLLBACK UI
                btnText.textContent = originalText;
                btn.classList.remove('bg-gray-200', 'text-gray-700', 'bg-red-600', 'text-white', 'hover:bg-red-700');
                originalClasses.bg.forEach(cls => btn.classList.add(cls));
                originalClasses.text.forEach(cls => btn.classList.add(cls));
                originalClasses.hover.forEach(cls => btn.classList.add(cls));

                // Redirect to login
                window.location.href = '{{ route("platform.auth.login") }}';
                return null;
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;

            if (!data.success) {
                // ROLLBACK on API error
                btnText.textContent = originalText;
                btn.classList.remove('bg-gray-200', 'text-gray-700', 'bg-red-600', 'text-white', 'hover:bg-red-700');
                originalClasses.bg.forEach(cls => btn.classList.add(cls));
                originalClasses.text.forEach(cls => btn.classList.add(cls));
                originalClasses.hover.forEach(cls => btn.classList.add(cls));
                btn.disabled = false;

                // Show error notification
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: data.message || 'Failed to update subscription',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                }
            } else {
                // SUCCESS - Update subscriber count from API response
                if (data.subscriberCount !== undefined) {
                    const subscriberCountEl = document.getElementById('subscriber-count');
                    if (subscriberCountEl) {
                        const formattedCount = new Intl.NumberFormat().format(data.subscriberCount);
                        subscriberCountEl.textContent = formattedCount + ' subscribers';
                        subscriberCountEl.setAttribute('data-count', data.subscriberCount);
                    }
                }
            }
        })
        .catch(error => {
            console.error('Subscription error:', error);

            // ROLLBACK on network error
            btnText.textContent = originalText;
            btn.classList.remove('bg-gray-200', 'text-gray-700', 'bg-red-600', 'text-white', 'hover:bg-red-700');
            originalClasses.bg.forEach(cls => btn.classList.add(cls));
            originalClasses.text.forEach(cls => btn.classList.add(cls));
            originalClasses.hover.forEach(cls => btn.classList.add(cls));
            btn.disabled = false;

            // Show error notification
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Network error',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        });
    }

    // Infinite Scroll Implementation
    let currentPage = 1;
    let isLoading = false;
    let hasMorePages = {{ $paginatedVideos->hasMorePages() ? 'true' : 'false' }};
    const channelId = {{ $channel->id }};

    function loadMoreVideos() {
        if (isLoading || !hasMorePages) return;

        isLoading = true;
        currentPage++;

        const loadingIndicator = document.getElementById('loading-indicator');
        if (loadingIndicator) loadingIndicator.classList.remove('hidden');

        fetch(`/channel/{{ $channel->id }}?page=${currentPage}`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            // Validate response structure
            if (!data || typeof data !== 'object') {
                throw new Error('Invalid response format');
            }

            if (data.html && data.html.trim() !== '') {
                // Append new videos to the grid
                const videoContainer = document.getElementById('video-container');
                if (!videoContainer) {
                    console.error('Video container not found');
                    return;
                }

                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = data.html;

                // Extract video cards and append them
                const newVideos = tempDiv.querySelectorAll('.video-card');
                if (newVideos.length > 0) {
                    newVideos.forEach(video => {
                        videoContainer.appendChild(video);
                    });
                } else {
                    console.warn('No video cards found in response');
                }

                // Update hasMorePages flag
                hasMorePages = data.hasMorePages || false;

                // Hide loading indicator
                if (loadingIndicator) loadingIndicator.classList.add('hidden');

                // Show end message if no more pages
                if (!hasMorePages) {
                    const endIndicator = document.getElementById('end-of-videos');
                    if (endIndicator) endIndicator.classList.remove('hidden');
                    if (loadingIndicator) loadingIndicator.remove();
                }
            } else {
                // No more videos
                hasMorePages = false;
                if (loadingIndicator) loadingIndicator.classList.add('hidden');
                const endIndicator = document.getElementById('end-of-videos');
                if (endIndicator) endIndicator.classList.remove('hidden');
            }

            isLoading = false;
        })
        .catch(error => {
            console.error('Error loading more videos:', error);
            isLoading = false;
            if (loadingIndicator) loadingIndicator.classList.add('hidden');

            // Mark as no more pages to prevent repeated failed requests
            hasMorePages = false;

            // Show error message
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to load more videos',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        });
    }

    // Intersection Observer for infinite scroll
    document.addEventListener('DOMContentLoaded', function() {
        const loadingIndicator = document.getElementById('loading-indicator');

        if (loadingIndicator && hasMorePages) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && hasMorePages && !isLoading) {
                        loadMoreVideos();
                    }
                });
            }, {
                root: null,
                rootMargin: '100px', // Start loading 100px before reaching the indicator
                threshold: 0.1
            });

            observer.observe(loadingIndicator);
        }
    });

    // Channel tabs navigation
    document.addEventListener('DOMContentLoaded', function() {
        const tabs = document.querySelectorAll('nav a[href^="#"]');

        tabs.forEach(tab => {
            tab.addEventListener('click', function(e) {
                e.preventDefault();

                // Remove active class from all tabs
                tabs.forEach(t => {
                    t.classList.remove('border-red-600', 'text-red-600');
                    t.classList.add('border-transparent', 'text-gray-500');
                });

                // Add active class to clicked tab
                this.classList.remove('border-transparent', 'text-gray-500');
                this.classList.add('border-red-600', 'text-red-600');

                // Show corresponding content
                const targetId = this.getAttribute('href').substring(1);

                // Hide all sections
                document.querySelectorAll('[id$="-section"]').forEach(section => {
                    section.classList.add('hidden');
                });

                // Show target section
                const targetSection = document.getElementById(targetId + '-section');
                if (targetSection) {
                    targetSection.classList.remove('hidden');
                }
            });
        });
    });
</script>
@endpush