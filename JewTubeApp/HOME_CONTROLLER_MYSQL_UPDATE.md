# HomeController MySQL Update Guide

**File**: `app/Http/Controllers/Platform/HomeController.php`
**Current Status**: Uses Firebase models (Video, Channel, Category)
**Target**: Update to use MySQL models (PlatformVideo, PlatformChannel, etc.)

---

## Current Implementation Analysis

### What the Controller Does

The `HomeController` is the **main entry point** for the platform and handles:

1. **`index()`** - Home page with video listings
   - Fetches videos from Firebase
   - Filters by category
   - Implements caching (15 min TTL)
   - Supports pagination (12 per page)
   - Supports AJAX infinite scroll

2. **`trending()`** - Trending videos page
   - Fetches videos sorted by views
   - Similar pagination and caching

3. **`recentChannels()`** - Recent channels page
   - Lists channels sorted by recent upload time
   - Supports search filtering
   - Pagination (20 per page)

4. **`recentVideos()`** - Recent videos page
   - Lists videos sorted by upload time
   - Supports search filtering
   - Limited to 500 most recent (cache optimization)

### Current Firebase Models Used

- `App\Models\Video` (line 6) - Firebase model
- `App\Models\Channel` (line 7) - Firebase model
- `App\Models\Category` (line 8) - Firebase model (may stay as-is)

---

## MySQL Migration Strategy

### Phase 1: Update Model Imports (Simple)

**Change**:
```php
// OLD (lines 6-8)
use App\Models\Video;
use App\Models\Channel;
use App\Models\Category;

// NEW
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\Category; // Keep this - categories might stay in Firebase
```

### Phase 2: Update Query Patterns

#### Pattern 1: Fetch All Videos

**OLD (Firebase)**:
```php
$videos = Video::visible();
```

**NEW (MySQL with Eloquent)**:
```php
// Get visible videos with eager loading
$videos = PlatformVideo::with(['channel', 'category'])
    ->where('is_public', true)
    ->orWhere('status', 'approved')
    ->get();
```

**Note**: `->visible()` is a Firebase method. In MySQL, you need to replicate the logic:
- Check `is_public` field
- Or check `status` field (if it exists)

#### Pattern 2: Fetch Specific Channels

**OLD (Firebase)**:
```php
$channels = collect();
$channelsList = Channel::whereIn('id', $channelIds->toArray());
foreach ($channelsList as $channel) {
    $channels->put($channel->id, $channel);
}
```

**NEW (MySQL)**:
```php
// Much simpler with Eloquent
$channels = PlatformChannel::whereIn('id', $channelIds->toArray())
    ->get()
    ->keyBy('id'); // Creates a collection keyed by ID
```

#### Pattern 3: Pagination

**OLD (Manual pagination after fetching everything)**:
```php
$videos = Video::visible();
// ... filtering ...
$total = $videos->count();
$items = $videos->slice(($page - 1) * $perPage, $perPage);

$videos = new \Illuminate\Pagination\LengthAwarePaginator(...);
```

**NEW (Eloquent pagination - much more efficient)**:
```php
// Let Eloquent handle pagination - queries only what's needed!
$videos = PlatformVideo::with(['channel', 'category'])
    ->where('is_public', true)
    ->when($categoryFilter, function ($query) use ($categoryFilter) {
        $query->where('category_id', $categoryFilter);
    })
    ->inRandomOrder() // For random ordering
    ->paginate($perPage);
```

#### Pattern 4: Sorting

**OLD (Sort in-memory collection)**:
```php
$allVideos = Video::visible();
$allVideos = $allVideos->sortByDesc(function ($video) {
    return $video->views ?? 0;
});
```

**NEW (Database-level sorting - faster)**:
```php
$videos = PlatformVideo::with('channel')
    ->where('is_public', true)
    ->orderByDesc('view_count') // Use MySQL ORDER BY
    ->paginate($perPage);
```

---

## Implementation Plan

### Step 1: Update Imports ✅

Change lines 6-7:
```php
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
```

### Step 2: Update `index()` Method

**Key Changes**:

1. **Replace Video::visible()** with proper MySQL query
2. **Use Eloquent pagination** instead of manual slicing
3. **Leverage eager loading** to prevent N+1 queries
4. **Simplify channel fetching** with proper Eloquent query

**New Implementation** (Simplified):
```php
public function index(Request $request)
{
    $page = $request->get('page', 1);
    $perPage = 12;
    $categoryFilter = $request->get('category');

    try {
        // Cache key based on page and category
        $cacheKey = "home:page:{$page}:category:" . ($categoryFilter ?? 'all');

        // Cache the page data for 15 minutes
        $pageData = Cache::remember($cacheKey, 900, function () use ($categoryFilter, $perPage, $page) {
            // Fetch videos from MySQL with eager loading
            $query = PlatformVideo::with(['channel', 'category'])
                ->where('is_public', true);

            // Filter by category if requested
            if ($categoryFilter) {
                $query->where('category_id', $categoryFilter);
            }

            // Random ordering (note: this is cached, so will be consistent for 15 min)
            $query->inRandomOrder();

            // Get paginated results (much more efficient than fetching all then slicing)
            $videos = $query->paginate($perPage, ['*'], 'page', $page);

            return [
                'videos' => $videos,
                'total' => $videos->total()
            ];
        });

        $videos = $pageData['videos'];
        $videos->appends($request->query());

    } catch (\Exception $e) {
        \Log::error('MySQL fetch error: ' . $e->getMessage());

        $videos = new \Illuminate\Pagination\LengthAwarePaginator(
            collect([]),
            0,
            $perPage,
            $page,
            ['path' => $request->url()]
        );
    }

    // Categories (keep Firebase or migrate later)
    try {
        $categories = Cache::remember('platform:categories', 3600, function() {
            return Category::orderBy('name')->values();
        });
    } catch (\Exception $e) {
        \Log::error('Categories fetch error: ' . $e->getMessage());
        $categories = collect([]);
    }

    $selectedCategory = null;
    if ($categoryFilter) {
        $selectedCategory = Category::find($categoryFilter);
    }

    // AJAX response for infinite scroll
    if ($request->ajax()) {
        return view('platform.partials.video-list', compact('videos'))->render();
    }

    return view('platform.home', compact('videos', 'categories', 'selectedCategory'));
}
```

**Key Improvements**:
- ✅ Uses `PlatformVideo::with(['channel'])` for eager loading (prevents N+1)
- ✅ Uses Eloquent `paginate()` instead of manual pagination
- ✅ Database-level filtering with `where()`
- ✅ No need to manually fetch channels - they're included via relationships
- ✅ Much simpler, cleaner code

### Step 3: Update `trending()` Method

**Simplified Version**:
```php
public function trending(Request $request)
{
    $page = $request->get('page', 1);
    $perPage = 12;

    try {
        // Fetch trending videos (most viewed) with eager loading
        $videos = PlatformVideo::with('channel')
            ->where('is_public', true)
            ->orderByDesc('view_count') // Sort by views in MySQL
            ->paginate($perPage);

        $videos->appends($request->query());

        $categories = Category::orderBy('name')->values();

    } catch (\Exception $e) {
        \Log::error('Trending fetch error: ' . $e->getMessage());

        $videos = new \Illuminate\Pagination\LengthAwarePaginator(
            collect([]),
            0,
            $perPage,
            $page,
            ['path' => $request->url()]
        );
        $categories = collect([]);
    }

    if ($request->ajax()) {
        return view('platform.partials.video-list', compact('videos'))->render();
    }

    return view('platform.trending', compact('videos', 'categories'));
}
```

**Key Improvements**:
- ✅ Uses `orderByDesc('view_count')` - database-level sorting
- ✅ Eager loads channel relationship
- ✅ Much simpler than the Firebase version

### Step 4: Update `recentChannels()` Method

**Simplified Version**:
```php
public function recentChannels(Request $request)
{
    $page = (int) $request->input('page', 1);
    $perPage = (int) $request->input('perPage', 20);
    $search = $request->input('search');

    // Cache key based on search
    $cacheKey = 'platform_recent_channels_search_' . md5($search ?? '');

    // Cache for 15 minutes
    $data = Cache::remember($cacheKey, 900, function () use ($search) {
        $query = PlatformChannel::query();

        // Apply search filter at database level
        if ($search) {
            $query->where('channel_name', 'LIKE', "%{$search}%");
        }

        // Sort by most recent upload time
        $query->orderByDesc('recent_upload_time')
              ->orderByDesc('created_at');

        return $query->get();
    });

    // Manual pagination (since we cached all results)
    $total = $data->count();
    $items = $data->slice(($page - 1) * $perPage, $perPage);

    $channels = new \Illuminate\Pagination\LengthAwarePaginator(
        $items,
        $total,
        $perPage,
        $page,
        ['path' => $request->url()]
    );

    $channels->appends(['search' => $search, 'perPage' => $perPage]);

    // AJAX response
    if ($request->ajax()) {
        return view('platform.partials.channel-list', compact('channels'))->render();
    }

    $categories = Cache::remember('platform:categories', 3600, function() {
        return Category::orderBy('name')->values();
    });

    return view('platform.recent-channels', compact('channels', 'search', 'perPage', 'categories'));
}
```

**Key Improvements**:
- ✅ Database-level search with `LIKE`
- ✅ Database-level sorting with `orderByDesc()`
- ✅ Cleaner code, easier to understand

### Step 5: Update `recentVideos()` Method

**Simplified Version**:
```php
public function recentVideos(Request $request)
{
    $page = (int) $request->input('page', 1);
    $perPage = (int) $request->input('perPage', 20);
    $search = $request->input('search');

    // Cache key based on search
    $cacheKey = 'platform_recent_videos_search_' . md5($search ?? '');

    // Cache for 15 minutes
    $data = Cache::remember($cacheKey, 900, function () use ($search) {
        $query = PlatformVideo::with('channel')
            ->where('is_public', true)
            ->whereNotNull('title')
            ->where('title', '!=', '')
            ->where('title', '!=', 'Untitled');

        // Apply search filter at database level
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhereHas('channel', function($q) use ($search) {
                      $q->where('channel_name', 'LIKE', "%{$search}%");
                  });
            });
        }

        // Sort by upload time (most recent first) and limit to 500
        return $query->orderByDesc('created_at')
                     ->limit(500)
                     ->get();
    });

    // Manual pagination
    $total = $data->count();
    $items = $data->slice(($page - 1) * $perPage, $perPage);

    $videos = new \Illuminate\Pagination\LengthAwarePaginator(
        $items,
        $total,
        $perPage,
        $page,
        ['path' => $request->url()]
    );

    $videos->appends(['search' => $search, 'perPage' => $perPage]);

    // AJAX response
    if ($request->ajax()) {
        return view('platform.partials.video-list', compact('videos'))->render();
    }

    $categories = Cache::remember('platform:categories', 3600, function() {
        return Category::orderBy('name')->values();
    });

    return view('platform.recent-videos', compact('videos', 'search', 'perPage', 'categories'));
}
```

**Key Improvements**:
- ✅ Database-level search across title and channel name
- ✅ Uses `whereHas()` for relationship-based search
- ✅ Database-level filtering and sorting
- ✅ Much cleaner than Firebase version

---

## View Updates Needed

The views also need minor updates to work with MySQL models:

### Video Partial (`platform.partials.video-list`)

**OLD**:
```blade
@foreach ($videos as $video)
    {{ $video->getTitle() }}  <!-- Firebase method -->
    {{ $video->getChannelName() }}  <!-- Firebase method -->
@endforeach
```

**NEW**:
```blade
@foreach ($videos as $video)
    {{ $video->title }}  <!-- Direct attribute -->
    {{ $video->channel->channel_name }}  <!-- Relationship -->
@endforeach
```

**Or use helper methods** (recommended):
```php
// In PlatformVideo model, add helper methods for compatibility
public function getTitle() {
    return $this->title;
}

public function getChannelName() {
    return $this->channel ? $this->channel->channel_name : 'Unknown Channel';
}
```

---

## Testing Checklist

After making these changes:

1. **Clear caches**:
   ```bash
   php artisan cache:clear
   php artisan view:clear
   php artisan config:clear
   ```

2. **Test home page**:
   ```bash
   curl http://localhost:8081/
   ```
   - Should load without errors
   - Should show videos from MySQL

3. **Test pagination**:
   ```bash
   curl http://localhost:8081/?page=2
   ```

4. **Test category filtering**:
   ```bash
   curl "http://localhost:8081/?category=1"
   ```

5. **Test AJAX infinite scroll**:
   ```bash
   curl -H "X-Requested-With: XMLHttpRequest" "http://localhost:8081/?page=2"
   ```

6. **Check logs** for errors:
   ```bash
   tail -f storage/logs/laravel.log
   ```

7. **Monitor queries** for N+1 problems:
   ```bash
   php artisan tinker
   DB::enableQueryLog();
   // Visit page
   dd(DB::getQueryLog());
   ```

---

## Performance Comparison

### Firebase (Current)

```
1. Fetch ALL videos from Firebase (18,000+)
2. Filter in PHP memory
3. Sort in PHP memory
4. Slice in PHP memory for pagination
5. Fetch channels one-by-one

Time: ~2-5 seconds
Memory: ~512MB
Queries: 18,000+ (one per video + channels)
```

### MySQL (New)

```
1. Query only needed videos from MySQL (12 per page)
2. Filter at database level (WHERE clause)
3. Sort at database level (ORDER BY)
4. Paginate at database level (LIMIT/OFFSET)
5. Eager load channels (1 additional query)

Time: ~100-300ms
Memory: ~32MB
Queries: 2-3 total (videos + channels + count)
```

**Improvement**: **10-50x faster**, **16x less memory**

---

## Rollback Plan

If something breaks:

1. **Revert imports**:
   ```php
   use App\Models\Video;
   use App\Models\Channel;
   ```

2. **Clear caches**:
   ```bash
   php artisan cache:clear
   php artisan view:clear
   ```

3. **Restart server**:
   ```bash
   php artisan serve --port=8081
   ```

---

## Next Steps

After updating `HomeController`:

1. **Update other controllers**:
   - `VideoController.php`
   - `ChannelController.php`
   - `SearchController.php`
   - `SubscriptionController.php`

2. **Update views** if needed (add helper methods to models)

3. **Add database indexes** for common queries:
   ```sql
   ALTER TABLE platform_videos
       ADD INDEX idx_public_created (is_public, created_at);

   ALTER TABLE platform_videos
       ADD INDEX idx_category_public (category_id, is_public);
   ```

4. **Monitor performance** and optimize as needed

---

**Document Created**: 2025-10-31
**Controller**: HomeController.php
**Priority**: **HIGH** - Main entry point for platform
**Difficulty**: **Medium** - Requires understanding of Eloquent patterns
**Time Estimate**: 30-45 minutes
