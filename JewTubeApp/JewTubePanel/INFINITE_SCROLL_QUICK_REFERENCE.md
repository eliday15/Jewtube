# Infinite Scroll Implementation - Quick Reference

## Complete Copy-Paste Code for recent-videos

### 1. Template Structure (recent-videos.blade.php)

Replace the current Videos Grid section with:

```blade
<!-- Videos Grid -->
@if($videos && $videos->count() > 0)
    <!-- Video Container for infinite scroll -->
    <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
        @include('platform.partials.video-list')
    </div>

    <!-- Loading spinner for infinite scroll -->
    <div id="loading-spinner" class="hidden text-center py-8">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
    </div>
@else
    <!-- Empty State -->
    <div class="bg-white rounded-lg shadow-md border border-gray-200 py-16">
        <div class="text-center">
            <i class="fas fa-film text-6xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-500 mb-2">No videos found</p>
            <p class="text-sm text-gray-400">No recent videos available at this time</p>
        </div>
    </div>
@endif
```

REMOVE the old Pagination section:
```blade
<!-- DELETE THIS SECTION -->
<!-- Pagination -->
@if($videos->hasPages())
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
        ...
    </div>
@endif
```

### 2. JavaScript Section (in @push('scripts'))

Replace the entire script section with:

```javascript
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

    // Get current URL parameters to preserve them
    const currentSearchParams = new URLSearchParams(window.location.search);
    const searchParam = currentSearchParams.get('search');
    const perPageParam = currentSearchParams.get('perPage');

    function loadMoreVideos() {
        if (isLoading || currentPage >= lastPage) return;

        isLoading = true;
        document.getElementById('loading-spinner').classList.remove('hidden');

        const nextPage = currentPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', nextPage);
        
        // Preserve existing search and perPage parameters
        if (searchParam) url.searchParams.set('search', searchParam);
        if (perPageParam) url.searchParams.set('perPage', perPageParam);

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
</script>
@endpush
```

### 3. Controller Changes (HomeController.php - recentVideos method)

NO CHANGES NEEDED! The controller already supports AJAX:

```php
public function recentVideos(Request $request)
{
    // ... existing code ...
    
    // This is already there - handles AJAX requests
    if ($request->ajax()) {
        return view('platform.partials.video-list', compact('videos', 'channels'))->render();
    }
    
    return view('platform.recent-videos', compact('videos', 'channels', 'search', 'perPage', 'categories'));
}
```

---

## Complete Copy-Paste Code for recent-channels

### 1. Template Structure (recent-channels.blade.php)

Replace the Channels Grid section with:

```blade
<!-- Channels Grid -->
@if($channels && $channels->count() > 0)
    <!-- Channels Container for infinite scroll -->
    <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-6">
        @foreach ($channels as $channel)
            <div class="channel-card bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden hover:shadow-xl transition-shadow duration-300">
                <div class="p-6">
                    <!-- Channel Avatar -->
                    <div class="flex justify-center mb-4 relative">
                        <img src="{{ $channel->getChannelThumbnail() }}"
                             alt="{{ $channel->getChannelName() }}"
                             class="w-20 h-20 rounded-full border-4 border-red-600 object-cover"
                             onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($channel->getChannelName()) }}&background=dc2626&color=fff&size=128'">
                        @if($channel->isVerified())
                            <span class="absolute bottom-0 right-1/2 translate-x-10 bg-white rounded-full p-1" title="Verified Channel">
                                <i class="fas fa-check-circle text-blue-500 text-lg"></i>
                            </span>
                        @endif
                    </div>

                    <!-- Channel Info -->
                    <div class="text-center mb-4">
                        <h3 class="font-bold text-gray-900 text-lg mb-1 truncate">
                            {{ $channel->getChannelName() }}
                        </h3>
                    </div>

                    <!-- Stats -->
                    <div class="flex justify-center gap-4 mb-4 text-sm">
                        <div class="text-center">
                            <i class="fas fa-users text-gray-400"></i>
                            <span class="ml-1 text-gray-700 font-medium">{{ number_format($channel->getSubscriberCount()) }}</span>
                        </div>
                        <div class="text-center">
                            <i class="fas fa-film text-gray-400"></i>
                            <span class="ml-1 text-gray-700 font-medium">{{ number_format($channel->getVideoCount()) }}</span>
                        </div>
                    </div>

                    <!-- Dates -->
                    <div class="border-t border-gray-200 pt-3 space-y-1 text-xs text-gray-500">
                        @if($channel->recentUploadTime)
                            @php
                                $uploadTime = $channel->recentUploadTime;
                                if ($uploadTime instanceof \Google\Cloud\Firestore\Timestamp) {
                                    $uploadCarbon = \Carbon\Carbon::createFromTimestamp($uploadTime->get()->getTimestamp());
                                } elseif ($uploadTime instanceof \DateTime) {
                                    $uploadCarbon = \Carbon\Carbon::instance($uploadTime);
                                } elseif ($uploadTime instanceof \Carbon\Carbon) {
                                    $uploadCarbon = $uploadTime;
                                } elseif (is_numeric($uploadTime)) {
                                    $uploadCarbon = \Carbon\Carbon::createFromTimestamp($uploadTime);
                                } elseif (is_string($uploadTime)) {
                                    $uploadCarbon = \Carbon\Carbon::parse($uploadTime);
                                } else {
                                    $uploadCarbon = null;
                                }
                            @endphp
                            <div class="flex items-center">
                                <i class="fas fa-upload mr-2 w-4"></i>
                                <span>{{ $uploadCarbon ? $uploadCarbon->diffForHumans() : 'Unknown' }}</span>
                            </div>
                        @endif
                        @if($channel->createdAt)
                            @php
                                $createdAt = $channel->createdAt;
                                if ($createdAt instanceof \Google\Cloud\Firestore\Timestamp) {
                                    $createdCarbon = \Carbon\Carbon::createFromTimestamp($createdAt->get()->getTimestamp());
                                } elseif ($createdAt instanceof \DateTime) {
                                    $createdCarbon = \Carbon\Carbon::instance($createdAt);
                                } elseif ($createdAt instanceof \Carbon\Carbon) {
                                    $createdCarbon = $createdAt;
                                } elseif (is_numeric($createdAt)) {
                                    $createdCarbon = \Carbon\Carbon::createFromTimestamp($createdAt);
                                } elseif (is_string($createdAt)) {
                                    $createdCarbon = \Carbon\Carbon::parse($createdAt);
                                } else {
                                    $createdCarbon = null;
                                }
                            @endphp
                            <div class="flex items-center">
                                <i class="fas fa-calendar-plus mr-2 w-4"></i>
                                <span>Created {{ $createdCarbon ? $createdCarbon->diffForHumans() : 'unknown time' }}</span>
                            </div>
                        @endif
                    </div>

                    <!-- Actions -->
                    <div class="flex gap-2 mt-4">
                        <a href="{{ route('platform.channel', $channel->id) }}"
                           class="flex-1 bg-red-600 text-white text-center py-2 rounded-lg hover:bg-red-700 transition text-sm font-medium">
                            <i class="fas fa-eye mr-1"></i>View Channel
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Loading spinner for infinite scroll -->
    <div id="loading-spinner" class="hidden text-center py-8">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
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
```

DELETE the old pagination section.

### 2. JavaScript Section (in @push('scripts'))

```javascript
@push('scripts')
<script>
    // Infinite scroll implementation for channels
    let currentPage = {{ $channels->currentPage() }};
    let lastPage = {{ $channels->lastPage() }};
    let isLoading = false;

    // Get current URL parameters to preserve them
    const currentSearchParams = new URLSearchParams(window.location.search);
    const searchParam = currentSearchParams.get('search');
    const perPageParam = currentSearchParams.get('perPage');

    function loadMoreChannels() {
        if (isLoading || currentPage >= lastPage) return;

        isLoading = true;
        document.getElementById('loading-spinner').classList.remove('hidden');

        const nextPage = currentPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', nextPage);
        
        // Preserve existing search and perPage parameters
        if (searchParam) url.searchParams.set('search', searchParam);
        if (perPageParam) url.searchParams.set('perPage', perPageParam);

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
            const channelContainer = document.getElementById('video-container');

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

    // Custom pagination styles (keep existing)
    // ... (style section remains the same)
</script>
@endpush
```

### 3. Controller Changes

NO CHANGES NEEDED! Just add AJAX response handling to recentChannels method:

```php
public function recentChannels(Request $request)
{
    $page = (int) $request->input('page', 1);
    $perPage = (int) $request->input('perPage', 20);
    $search = $request->input('search');

    // ... existing code ...

    // ADD THIS before returning view
    if ($request->ajax()) {
        return view('platform.partials.channels-list', compact('channels'))->render();
    }

    return view('platform.recent-channels', compact('channels', 'search', 'perPage', 'categories'));
}
```

### 4. Create New Partial for Channels (platform/partials/channels-list.blade.php)

Create a new file with the channel loop code:

```blade
@foreach ($channels as $channel)
    <div class="channel-card bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden hover:shadow-xl transition-shadow duration-300">
        <div class="p-6">
            <!-- Channel Avatar -->
            <div class="flex justify-center mb-4 relative">
                <img src="{{ $channel->getChannelThumbnail() }}"
                     alt="{{ $channel->getChannelName() }}"
                     class="w-20 h-20 rounded-full border-4 border-red-600 object-cover"
                     onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($channel->getChannelName()) }}&background=dc2626&color=fff&size=128'">
                @if($channel->isVerified())
                    <span class="absolute bottom-0 right-1/2 translate-x-10 bg-white rounded-full p-1" title="Verified Channel">
                        <i class="fas fa-check-circle text-blue-500 text-lg"></i>
                    </span>
                @endif
            </div>

            <!-- Channel Info -->
            <div class="text-center mb-4">
                <h3 class="font-bold text-gray-900 text-lg mb-1 truncate">
                    {{ $channel->getChannelName() }}
                </h3>
            </div>

            <!-- Stats -->
            <div class="flex justify-center gap-4 mb-4 text-sm">
                <div class="text-center">
                    <i class="fas fa-users text-gray-400"></i>
                    <span class="ml-1 text-gray-700 font-medium">{{ number_format($channel->getSubscriberCount()) }}</span>
                </div>
                <div class="text-center">
                    <i class="fas fa-film text-gray-400"></i>
                    <span class="ml-1 text-gray-700 font-medium">{{ number_format($channel->getVideoCount()) }}</span>
                </div>
            </div>

            <!-- Dates -->
            <div class="border-t border-gray-200 pt-3 space-y-1 text-xs text-gray-500">
                @if($channel->recentUploadTime)
                    @php
                        $uploadTime = $channel->recentUploadTime;
                        if ($uploadTime instanceof \Google\Cloud\Firestore\Timestamp) {
                            $uploadCarbon = \Carbon\Carbon::createFromTimestamp($uploadTime->get()->getTimestamp());
                        } elseif ($uploadTime instanceof \DateTime) {
                            $uploadCarbon = \Carbon\Carbon::instance($uploadTime);
                        } elseif ($uploadTime instanceof \Carbon\Carbon) {
                            $uploadCarbon = $uploadTime;
                        } elseif (is_numeric($uploadTime)) {
                            $uploadCarbon = \Carbon\Carbon::createFromTimestamp($uploadTime);
                        } elseif (is_string($uploadTime)) {
                            $uploadCarbon = \Carbon\Carbon::parse($uploadTime);
                        } else {
                            $uploadCarbon = null;
                        }
                    @endphp
                    <div class="flex items-center">
                        <i class="fas fa-upload mr-2 w-4"></i>
                        <span>{{ $uploadCarbon ? $uploadCarbon->diffForHumans() : 'Unknown' }}</span>
                    </div>
                @endif
                @if($channel->createdAt)
                    @php
                        $createdAt = $channel->createdAt;
                        if ($createdAt instanceof \Google\Cloud\Firestore\Timestamp) {
                            $createdCarbon = \Carbon\Carbon::createFromTimestamp($createdAt->get()->getTimestamp());
                        } elseif ($createdAt instanceof \DateTime) {
                            $createdCarbon = \Carbon\Carbon::instance($createdAt);
                        } elseif ($createdAt instanceof \Carbon\Carbon) {
                            $createdCarbon = $createdAt;
                        } elseif (is_numeric($createdAt)) {
                            $createdCarbon = \Carbon\Carbon::createFromTimestamp($createdAt);
                        } elseif (is_string($createdAt)) {
                            $createdCarbon = \Carbon\Carbon::parse($createdAt);
                        } else {
                            $createdCarbon = null;
                        }
                    @endphp
                    <div class="flex items-center">
                        <i class="fas fa-calendar-plus mr-2 w-4"></i>
                        <span>Created {{ $createdCarbon ? $createdCarbon->diffForHumans() : 'unknown time' }}</span>
                    </div>
                @endif
            </div>

            <!-- Actions -->
            <div class="flex gap-2 mt-4">
                <a href="{{ route('platform.channel', $channel->id) }}"
                   class="flex-1 bg-red-600 text-white text-center py-2 rounded-lg hover:bg-red-700 transition text-sm font-medium">
                    <i class="fas fa-eye mr-1"></i>View Channel
                </a>
            </div>
        </div>
    </div>
@endforeach
```

---

## Key HTML Elements Summary

### Both Pages Require:
- `id="video-container"` - Main grid container
- `id="loading-spinner"` - Loading indicator (hidden by default)

### recent-videos Requires:
- `.video-card` class on each video item
- `data-views` attribute on view count elements
- `data-duration` attribute on duration elements

### recent-channels Requires:
- `.channel-card` class on each channel item
- No special data attributes needed

---

## Testing Steps

1. Open recent-videos or recent-channels page
2. Scroll to bottom of page
3. Verify loading spinner appears
4. Wait for new content to load
5. Check that items are properly appended
6. Verify pagination stops at last page
7. Check browser console for errors

