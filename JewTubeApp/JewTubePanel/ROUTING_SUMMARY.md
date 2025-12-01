# JewTube Panel - Quick Reference: Routing & View Patterns

## Key Findings

### Route Naming Convention
- Use dotted notation: `platform.recent.channels`, `platform.recent.videos`
- Use `Route::prefix()` for URL grouping: `/recent-channels`, `/recent-videos`
- Always nest under `platform.` group for public pages

### Controller Pattern (3-Step Process)
```php
1. Authentication Check → 2. Fetch Data → 3. Paginate → 4. Pass to View
```

### View Hierarchy
```
layouts/admin.blade.php (Admin uses Bootstrap 5)
    ↓
web/categories.blade.php (etc.)

platform/layouts/app.blade.php (Platform uses Tailwind CSS)
    ↓
platform/home.blade.php (etc.)
    ↓
@include('platform.partials.video-list') ← Reusable Component
```

---

## Existing List View Examples

### 1. Admin Panel List (WebController)
- Location: `/categories`, `/courses`
- Pattern: Search + Manual Pagination + Filter
- Per Page: 10 items
- Cache: No caching (admin data)

### 2. Platform Videos List (HomeController)
- Location: `/`, `/trending`, `/subscriptions`
- Pattern: Filtering + Sorting + Caching + AJAX Pagination
- Per Page: 12 items
- Cache: 5-15 minutes TTL
- Features: Category filter, infinite scroll

### 3. Channel Page (ChannelController)
- Location: `/channel/{id}`
- Pattern: Single resource + paginated related items
- Per Page: 20 videos
- Cache: 5 minutes per channel/page combo
- Features: Video grid with pagination

---

## For "Recent Videos" Page

### Route
```php
Route::get('/recent-videos', [HomeController::class, 'recentVideos'])
    ->name('recent.videos');
```

### Controller Stub
```php
public function recentVideos(Request $request)
{
    $page = $request->get('page', 1);
    $perPage = 12;
    $cacheKey = "recent:videos:page:{$page}";
    
    $pageData = Cache::remember($cacheKey, 300, function() use ($perPage, $page) {
        $videos = Video::visible()
            ->sortByDesc(fn($v) => $v->getUploadTimeCarbon()?->getTimestamp() ?? 0);
        
        $total = $videos->count();
        $items = $videos->slice(($page - 1) * $perPage, $perPage);
        
        return ['items' => $items, 'total' => $total];
    });
    
    $videos = new LengthAwarePaginator(
        $pageData['items'], $pageData['total'], $perPage, $page,
        ['path' => $request->url()]
    );
    $videos->appends($request->query());
    
    if ($request->ajax()) {
        return view('platform.partials.video-list', compact('videos', 'channels'))->render();
    }
    
    return view('platform.recent-videos', compact('videos'));
}
```

### View Template (`platform/recent-videos.blade.php`)
```blade
@extends('platform.layouts.app')
@section('title', 'Recent Videos - JewTube')
@section('content')
<div class="p-6">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Recent Videos</h1>
    
    @if($videos->count() > 0)
        <div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @include('platform.partials.video-list')
        </div>
        
        <div id="loading-spinner" class="hidden text-center py-8">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
        </div>
    @else
        <div class="text-center py-12">
            <i class="fas fa-video-slash text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">No recent videos</p>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Infinite scroll (see HomeController::index for pattern)
</script>
@endpush
```

---

## For "Recent Channels" Page

### Route
```php
Route::get('/recent-channels', [HomeController::class, 'recentChannels'])
    ->name('recent.channels');
```

### Controller Stub
```php
public function recentChannels(Request $request)
{
    $page = $request->get('page', 1);
    $perPage = 18; // Grid display
    $cacheKey = "recent:channels:page:{$page}";
    
    $pageData = Cache::remember($cacheKey, 600, function() use ($perPage, $page) {
        $channels = Channel::where('status', 'approved')
            ->sortByDesc(fn($c) => $c->recentUploadTime?->getTimestamp() ?? 0);
        
        $total = $channels->count();
        $items = $channels->slice(($page - 1) * $perPage, $perPage);
        
        return ['items' => $items, 'total' => $total];
    });
    
    $channels = new LengthAwarePaginator(
        $pageData['items'], $pageData['total'], $perPage, $page,
        ['path' => $request->url()]
    );
    
    if ($request->ajax()) {
        return view('platform.partials.channel-grid', compact('channels'))->render();
    }
    
    return view('platform.recent-channels', compact('channels'));
}
```

### New Partial (`platform/partials/channel-grid.blade.php`)
```blade
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-6">
    @foreach($channels as $channel)
        <a href="{{ route('platform.channel', $channel->id) }}"
           class="flex flex-col items-center p-4 rounded-lg hover:bg-gray-50">
            <img src="{{ $channel->profileurl }}"
                 alt="{{ $channel->channelname }}"
                 class="w-28 h-28 rounded-full object-cover mb-3 border-3 border-gray-200 group-hover:border-red-500">
            <p class="text-sm font-semibold text-gray-900 text-center line-clamp-2">
                {{ $channel->channelname }}
            </p>
            <p class="text-xs text-gray-500">{{ count($channel->subscriberlist) }} subscribers</p>
        </a>
    @endforeach
</div>
```

---

## Important Implementation Details

### 1. Data Fetching
- Use `Video::visible()` to get only public videos
- Use `Channel::where('status', 'approved')` for approved channels
- Handle missing channels gracefully with fallback objects

### 2. Pagination
- Manual pagination for Firebase (no native support)
- Always use `LengthAwarePaginator` class
- Preserve query strings with `appends($request->query())`
- Support AJAX requests separately

### 3. Sorting
- For recent videos: `sortByDesc('uploadTime')`
- For recent channels: `sortByDesc('recentUploadTime')` or `sortByDesc('createdAt')`
- Use Carbon timestamps for date comparisons

### 4. Caching
- Recent Videos: 5 minutes (more frequent changes)
- Recent Channels: 10 minutes
- Cache by page number to handle pagination

### 5. AJAX Support
```php
if ($request->ajax()) {
    return view('platform.partials.[component]')->render();
}
```

### 6. Error Handling
```php
try {
    // Code
} catch (\Exception $e) {
    \Log::error('Error message: ' . $e->getMessage());
    // Return empty paginator or safe default
}
```

---

## Integration Checklist

- [ ] Add routes to `routes/web.php`
- [ ] Add controller methods to `HomeController.php`
- [ ] Create view files: `recent-videos.blade.php`, `recent-channels.blade.php`
- [ ] Create new partial: `partials/channel-grid.blade.php` (if needed)
- [ ] Add navigation links to sidebar in `platform/layouts/app.blade.php`
- [ ] Add infinite scroll JavaScript (copy from `home.blade.php`)
- [ ] Test pagination with various page numbers
- [ ] Test AJAX requests for infinite scroll
- [ ] Test cache invalidation
- [ ] Test error handling

---

## File Locations
- Routes: `/routes/web.php` (lines 125-187)
- Controller: `/app/Http/Controllers/Platform/HomeController.php`
- Views: `/resources/views/platform/`
- Partials: `/resources/views/platform/partials/`
- Layout: `/resources/views/platform/layouts/app.blade.php`

---

## Reusable Components
- `@include('platform.partials.video-list')` - Use for videos
- `@include('platform.partials.channel-grid')` - New, for channels
- CSS classes in `/resources/views/platform/layouts/app.blade.php`
- Infinite scroll JS in page `@push('scripts')`

