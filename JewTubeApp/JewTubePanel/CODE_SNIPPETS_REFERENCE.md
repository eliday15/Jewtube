# Code Snippets Reference - Recent Pages Implementation

## 1. Routes to Add (routes/web.php)

Add inside the `Route::name('platform.')->group()` block:

```php
/*
Recent Content routes
*/
Route::get('/recent-videos', [App\Http\Controllers\Platform\HomeController::class, 'recentVideos'])->name('recent.videos');
Route::get('/recent-channels', [App\Http\Controllers\Platform\HomeController::class, 'recentChannels'])->name('recent.channels');
```

---

## 2. Controller Methods to Add (HomeController.php)

Add these methods to `App\Http\Controllers\Platform\HomeController`:

### Method 1: recentVideos()

```php
public function recentVideos(Request $request)
{
    $page = $request->get('page', 1);
    $perPage = 12;
    $categoryFilter = $request->get('category');

    try {
        $cacheKey = "recent:videos:page:{$page}:category:" . ($categoryFilter ?? 'all');
        $pageData = Cache::remember($cacheKey, 300, function () use ($categoryFilter, $perPage, $page) {
            // Fetch visible videos
            $videos = Video::visible();

            // Filter by category if specified
            if ($categoryFilter) {
                $category = Category::find($categoryFilter);
                if ($category) {
                    $categoryName = $category->getName();
                    $videos = $videos->filter(function ($video) use ($categoryName) {
                        return $video->category === $categoryName;
                    });
                }
            }

            // Sort by upload time (newest first)
            $videos = $videos->sortByDesc(function ($video) {
                return $video->getUploadTimeCarbon()?->getTimestamp() ?? 0;
            });

            // Manual pagination
            $total = $videos->count();
            $items = $videos->slice(($page - 1) * $perPage, $perPage);

            // Get unique channel IDs from videos
            $channelIds = $items->map(function($video) {
                return $video->getChannelId();
            })->unique()->filter();

            // Fetch channels from Firebase (batch query)
            $channels = collect();
            if ($channelIds->isNotEmpty()) {
                $channelsList = Channel::whereIn('id', $channelIds->toArray());
                foreach ($channelsList as $channel) {
                    $channels->put($channel->id, $channel);
                }
            }

            // Create default Channel model instances for missing channels
            foreach ($channelIds as $channelId) {
                if (!$channels->has($channelId)) {
                    $fallbackChannel = new Channel([
                        'channelname' => 'Channel ' . substr($channelId, 0, 8),
                        'profileurl' => 'https://ui-avatars.com/api/?name=Channel&background=0D8ABC&color=fff',
                        'subscriberlist' => [],
                        'fakeSubscribers' => 0,
                        'isVerified' => false
                    ]);
                    $fallbackChannel->id = $channelId;
                    $channels->put($channelId, $fallbackChannel);
                }
            }

            return [
                'items' => $items,
                'total' => $total,
                'channels' => $channels
            ];
        });

        // Extract cached data
        $items = $pageData['items'];
        $total = $pageData['total'];
        $channels = $pageData['channels'];

        // Create paginator with cached data
        $videos = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => 'page'
            ]
        );

        // Append query parameters to pagination links
        $videos->appends($request->query());

        // Get categories from Firebase with caching
        try {
            $categories = Cache::remember('platform:categories', 3600, function() {
                $cats = Category::orderBy('name')->values();
                if ($cats->isEmpty()) {
                    return collect([
                        (object)['id' => '1', 'name' => 'Torah Study'],
                        (object)['id' => '2', 'name' => 'Jewish History'],
                        (object)['id' => '3', 'name' => 'Kosher Cooking'],
                        (object)['id' => '4', 'name' => 'Hebrew Language'],
                        (object)['id' => '5', 'name' => 'Jewish Music'],
                        (object)['id' => '6', 'name' => 'Philosophy'],
                        (object)['id' => '7', 'name' => 'Holidays'],
                        (object)['id' => '8', 'name' => 'Kids Content']
                    ]);
                }
                return $cats;
            });
        } catch (\Exception $e) {
            \Log::error('Categories fetch error: ' . $e->getMessage());
            $categories = collect([]);
        }

        // Check if it's an AJAX request for infinite scroll
        if ($request->ajax()) {
            return view('platform.partials.video-list', compact('videos', 'channels'))->render();
        }

        return view('platform.recent-videos', compact('videos', 'channels', 'categories'));

    } catch (\Exception $e) {
        \Log::error('Recent videos fetch error: ' . $e->getMessage());

        // Return empty page on error
        $videos = new \Illuminate\Pagination\LengthAwarePaginator(
            collect([]),
            0,
            $perPage,
            $page,
            ['path' => $request->url()]
        );
        $channels = collect();
        $categories = collect([]);

        return view('platform.recent-videos', compact('videos', 'channels', 'categories'));
    }
}
```

### Method 2: recentChannels()

```php
public function recentChannels(Request $request)
{
    $page = $request->get('page', 1);
    $perPage = 18; // For channel grid display

    try {
        $cacheKey = "recent:channels:page:{$page}";
        $pageData = Cache::remember($cacheKey, 600, function () use ($perPage, $page) {
            // Get all approved and active channels
            $allChannels = Channel::all();
            
            $channels = $allChannels->filter(function ($channel) {
                return $channel->status === 'approved' && 
                       (!isset($channel->isSuspended) || !$channel->isSuspended);
            });

            // Sort by recentUploadTime descending (most recently uploaded)
            $channels = $channels->sortByDesc(function ($channel) {
                return $channel->recentUploadTime?->getTimestamp() ?? 
                       $channel->createdAt?->getTimestamp() ?? 0;
            });

            // Manual pagination
            $total = $channels->count();
            $items = $channels->slice(($page - 1) * $perPage, $perPage);

            return [
                'items' => $items,
                'total' => $total
            ];
        });

        // Extract cached data
        $items = $pageData['items'];
        $total = $pageData['total'];

        // Create paginator with cached data
        $channels = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => 'page'
            ]
        );

        // Append query parameters to pagination links
        $channels->appends($request->query());

        // For AJAX requests
        if ($request->ajax()) {
            return view('platform.partials.channel-grid', compact('channels'))->render();
        }

        return view('platform.recent-channels', compact('channels'));

    } catch (\Exception $e) {
        \Log::error('Recent channels fetch error: ' . $e->getMessage());

        // Return empty page on error
        $channels = new \Illuminate\Pagination\LengthAwarePaginator(
            collect([]),
            0,
            $perPage,
            $page,
            ['path' => $request->url()]
        );

        return view('platform.recent-channels', compact('channels'));
    }
}
```

---

## 3. View Files

### recent-videos.blade.php

```blade
@extends('platform.layouts.app')

@section('title', 'Recent Videos - JewTube')

@section('content')
<div class="p-6">
    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Recent Videos</h1>
        <p class="text-gray-600 mt-2">
            {{ $videos->total() }} {{ $videos->total() == 1 ? 'video' : 'videos' }}
        </p>
    </div>

    @if($videos && $videos->count() > 0)
        <!-- Video Grid Container -->
        <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @include('platform.partials.video-list')
        </div>

        <!-- Loading spinner for infinite scroll -->
        <div id="loading-spinner" class="hidden text-center py-8">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
        </div>

        <!-- Pagination -->
        @if($videos->hasPages())
            <div class="mt-8 flex justify-center">
                {{ $videos->links() }}
            </div>
        @endif
    @else
        <!-- No videos message -->
        <div class="text-center py-12">
            <i class="fas fa-video-slash text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">No recent videos available</p>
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
</script>
@endpush
```

### recent-channels.blade.php

```blade
@extends('platform.layouts.app')

@section('title', 'Recent Channels - JewTube')

@section('content')
<div class="p-6">
    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Recent Channels</h1>
        <p class="text-gray-600 mt-2">
            {{ $channels->total() }} {{ $channels->total() == 1 ? 'channel' : 'channels' }}
        </p>
    </div>

    @if($channels && $channels->count() > 0)
        <!-- Channel Grid Container -->
        <div id="channel-container" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">
            @include('platform.partials.channel-grid')
        </div>

        <!-- Loading spinner for infinite scroll -->
        <div id="loading-spinner" class="hidden text-center py-8">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
        </div>

        <!-- Pagination -->
        @if($channels->hasPages())
            <div class="mt-8 flex justify-center">
                {{ $channels->links() }}
            </div>
        @endif
    @else
        <!-- No channels message -->
        <div class="text-center py-12">
            <i class="fas fa-tv text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">No channels available</p>
        </div>
    @endif
</div>
@endsection

@push('styles')
<style>
    /* Channel card styles */
    .channel-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 1rem;
        border-radius: 0.5rem;
        transition: background-color 0.2s;
    }

    .channel-card:hover {
        background-color: #f3f4f6;
    }

    .channel-avatar {
        width: 112px;
        height: 112px;
        border-radius: 9999px;
        object-fit: cover;
        border: 3px solid #e5e7eb;
        margin-bottom: 0.75rem;
        transition: border-color 0.2s;
    }

    .channel-card:hover .channel-avatar {
        border-color: #dc2626;
    }

    .channel-name {
        font-size: 0.875rem;
        font-weight: 600;
        color: #111827;
        text-align: center;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 0.25rem;
    }

    .channel-subscribers {
        font-size: 0.75rem;
        color: #6b7280;
    }
</style>
@endpush
```

---

## 4. Partial Files

### channel-grid.blade.php (New)

```blade
@foreach($channels as $channel)
    <a href="{{ route('platform.channel', $channel->id) }}"
       class="channel-card">
        <img src="{{ $channel->profileurl }}"
             alt="{{ $channel->channelname }}"
             class="channel-avatar"
             loading="lazy"
             decoding="async">
        <p class="channel-name">
            {{ $channel->channelname }}
        </p>
        <p class="channel-subscribers">
            {{ number_format(count($channel->subscriberlist ?? [])) }} subscribers
        </p>
    </a>
@endforeach
```

---

## 5. Navigation Update

Add to `platform/layouts/app.blade.php` sidebar:

```blade
<div class="pb-3">
    <a href="{{ route('platform.home') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.home') ? 'bg-gray-100' : '' }}">
        <i class="fas fa-home w-6 text-gray-700"></i>
        <span class="ml-6">Home</span>
    </a>
    <a href="{{ route('platform.trending') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.trending') ? 'bg-gray-100' : '' }}">
        <i class="fas fa-fire w-6 text-gray-700"></i>
        <span class="ml-6">Trending</span>
    </a>
    <a href="{{ route('platform.recent.videos') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.recent.videos') ? 'bg-gray-100' : '' }}">
        <i class="fas fa-clock w-6 text-gray-700"></i>
        <span class="ml-6">Recent Videos</span>
    </a>
    <a href="{{ route('platform.recent.channels') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.recent.channels') ? 'bg-gray-100' : '' }}">
        <i class="fas fa-tv w-6 text-gray-700"></i>
        <span class="ml-6">Recent Channels</span>
    </a>
    <a href="{{ route('platform.subscriptions') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.subscriptions') ? 'bg-gray-100' : '' }}">
        <i class="fas fa-folder w-6 text-gray-700"></i>
        <span class="ml-6">Subscriptions</span>
    </a>
</div>
```

---

## 6. Import Statements (if needed)

```php
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use App\Models\Video;
use App\Models\Channel;
use App\Models\Category;
```

---

