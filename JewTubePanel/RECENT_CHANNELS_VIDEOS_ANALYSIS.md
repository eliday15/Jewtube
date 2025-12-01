# Recent Channels and Recent Videos - Implementation Analysis

## Executive Summary

This document provides a comprehensive analysis of the Channel and Video data models, controllers, and Firebase query patterns to support implementing "recent channels" and "recent videos" functionality.

---

## 1. CHANNEL MODEL

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Channel.php`

### Firestore Collection
`channels`

### Key Timestamp Fields

| Field | Type | Description | Casts |
|-------|------|-------------|-------|
| `createdAt` | datetime | When channel was created | datetime |
| `approvedAt` | datetime | When channel was approved by admin | datetime |
| `recentUploadTime` | datetime | Timestamp of most recent video upload | datetime |

### Model Structure

```php
class Channel extends FirebaseModel {
    protected $collection = 'channels';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
    
    protected $fillable = [
        'channelname',
        'profileurl',
        'owner',           // User ID who created channel
        'subscriberlist',  // Array of subscriber user IDs
        'fakeSubscribers', // Fake subscriber count
        'status',          // 'approved', 'pending', 'rejected'
        'createdAt',
        'approvedAt',
        'recentUploadTime',
        // ... legacy fields for compatibility
    ];
}
```

### Key Methods

| Method | Purpose |
|--------|---------|
| `scopeApproved()` | Filter approved channels |
| `scopeActive()` | Filter non-suspended channels |
| `getSubscriberCount()` | Get total subscribers (real + fake) |
| `getChannelThumbnail()` | Get CDN channel avatar URL |
| `getBannerImage()` | Get CDN banner URL |
| `isApproved()` | Check approval status |

### Relationships

```php
public function owner()      // belongsTo NormalUser
public function videos()     // hasMany Video
public function subscribers() // hasMany Subscription
```

### Firebase Query Patterns Used

```php
// Single channel lookup
$channel = Channel::find($id);

// Batch query by IDs
$channels = Channel::whereIn('id', $channelIds);

// Filter approved channels
$channels = Channel::where('status', '==', 'approved');
```

---

## 2. VIDEO MODEL

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Video.php`

### Firestore Collection
`all_videos`

### Key Timestamp Fields

| Field | Type | Description | Casts |
|-------|------|-------------|-------|
| `uploadTime` | datetime | When video was uploaded | datetime |
| `uploadTimestamp` | datetime | Legacy field for backwards compatibility | (none) |

### Model Structure

```php
class Video extends FirebaseModel {
    protected $collection = 'all_videos';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
    
    protected $fillable = [
        'videoTitle',
        'videoURL',
        'audioURL',
        'thumbNail',
        'channelID',      // Reference to Channel ID
        'channelName',
        'channelImage',
        'category',
        'language',
        'videoduration',
        'views',
        'uploadTime',     // PRIMARY TIMESTAMP FIELD
        'isPublic',
        'isMp4',
        'random',
        // ... legacy fields
    ];
    
    protected $casts = [
        'uploadTime' => 'datetime',
        'views' => 'integer',
        'videoduration' => 'float',
        'isPublic' => 'boolean',
        'isMp4' => 'boolean',
        'random' => 'integer'
    ];
}
```

### Key Methods

| Method | Purpose |
|--------|---------|
| `getUploadTime()` | Get uploadTime field (handles legacy fields) |
| `getUploadTimeCarbon()` | Convert to Carbon instance (handles int/string/DateTime) |
| `getViewsCount()` | Get views (generates random 500-1000 if 0) |
| `getThumbnailUrl()` | Get CDN or external thumbnail URL |
| `getVideoUrl()` | Get CDN or external video URL |
| `getFormattedDuration()` | Format duration from milliseconds |
| `getFormattedViews()` | Format views (1.2M, 500K format) |
| `scopeVisible()` | Filter public non-deleted videos |

### Relationships

```php
public function channel() // belongsTo Channel
```

### Firebase Query Patterns Used

```php
// Get all visible videos
$videos = Video::visible();

// Single video
$video = Video::find($id);

// Sort by upload time (in-memory after fetch)
$videos = $videos->sortByDesc('uploadTime');

// Filter by category
$videos = $videos->filter(fn($v) => $v->category === $categoryName);

// Batch query channels for videos
$channels = Channel::whereIn('id', $channelIds);
```

### Timestamp Format Handling

The Video model handles multiple timestamp formats:

1. **Unix Integer**: `1633024800` (seconds since epoch)
2. **ISO String**: `"2021-09-30T12:00:00Z"` (RFC 3339)
3. **DateTime Object**: PHP DateTime/Carbon instance
4. **Firestore Timestamp**: `Google\Cloud\Core\Timestamp`

Method `getUploadTimeCarbon()` normalizes all formats to Carbon:

```php
// Handles all format conversions
$uploadTime = $video->getUploadTimeCarbon();
// Returns: Carbon instance

// Then can use Carbon methods
$days = $now->diffInDays($uploadTime);
$isToday = $uploadTime->isToday();
```

---

## 3. FIREBASE BASE MODEL

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Base/FirebaseModel.php`

### Available Query Methods

#### Static Query Methods

```php
// Single document
Model::find($id)              // Returns model instance or null
Model::findOrFail($id)        // Returns model or abort(404)

// Multiple documents
Model::all()                  // Returns all documents (Collection)
Model::where($field, $op, $value)    // Filter by condition
Model::whereIn($field, [$values])    // Filter by array of values

// Sorting and Pagination
Model::orderBy($field, $direction)   // Sort in-memory after fetch
Model::paginate($perPage = 15)       // Manual Laravel pagination
Model::visible()              // Pre-filters approved, public, non-deleted
Model::visibleLimited($limit, $offset)  // Optimized visible with limit
Model::allLimited($limit, $offset, $orderBy, $direction) // Optimized fetch

// Counting
Model::count($conditions = [])  // Count documents
```

#### Important Notes on Firestore Integration

1. **No native orderBy in REST API**: The `orderBy()` method fetches ALL documents and sorts in-memory in PHP
2. **Optimized methods**: `visibleLimited()` and `allLimited()` use the REST API with parameters
3. **Collection return**: Most methods return Laravel Collections, not queryable objects

---

## 4. EXISTING "RECENT" IMPLEMENTATIONS

### CommandLog Model - Reference Implementation

**Location**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/CommandLog.php`

**Key Recent Method**:

```php
public static function getRecent(int $limit = 50)
{
    return self::query()
        ->orderBy('started_at', 'desc')  // Most recent first
        ->limit($limit)
        ->get();
}

public static function getByCommand(string $commandName, int $limit = 50)
{
    return self::query()
        ->where('command_name', '=', $commandName)
        ->orderBy('started_at', 'desc')
        ->limit($limit)
        ->get();
}
```

### WebController - Recent Courses Implementation

**Location**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Web/WebController.php`

```php
// Get last 5 recently created courses
$recentCourses = $allCourses->sortByDesc('created_at')->take(5);
```

### TrendingController - Time-Based Filtering

**Location**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/TrendingController.php`

Pattern for filtering by time periods:

```php
// Filter videos by period
$filteredVideos = $allVideos->filter(function ($video) use ($period, $now) {
    $uploadTime = $video->getUploadTimeCarbon();
    
    switch ($period) {
        case 'today':
            return $uploadTime->isToday();
        case 'week':
            return $uploadTime->isAfter($now->copy()->subWeek());
        case 'month':
            return $uploadTime->isAfter($now->copy()->subMonth());
        default:
            return true;
    }
});

// Sort by trending score
$sortedVideos = $filteredVideos->sortByDesc(fn($video) => 
    $this->calculateTrendingScore($video, $period, $now)
);
```

### HomeController - Pagination Pattern

**Location**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/HomeController.php`

Caching + filtering + manual pagination pattern:

```php
$cacheKey = "home:page:{$page}:category:" . ($categoryFilter ?? 'all');

$pageData = Cache::remember($cacheKey, 900, function () use ($categoryFilter, $perPage, $page) {
    // 1. Fetch videos
    $videos = Video::visible();
    
    // 2. Filter by category if needed
    if ($categoryFilter) {
        $videos = $videos->filter(fn($v) => $v->category === $categoryName);
    }
    
    // 3. Randomize (or could sort by uploadTime for "recent")
    $videos = $videos->shuffle();
    
    // 4. Manual pagination
    $total = $videos->count();
    $items = $videos->slice(($page - 1) * $perPage, $perPage);
    
    return ['items' => $items, 'total' => $total];
});
```

---

## 5. CONTROLLERS THAT LIST CHANNELS AND VIDEOS

### Platform Controllers

#### HomeController
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/HomeController.php`

- **Method**: `index()` - Lists videos with pagination, caching, and category filtering
- **Pattern**: Fetches all visible videos, optionally filters by category, shuffles, paginates
- **Cache**: 15 minutes per page/category combination
- **Returns**: Paginated video collection + batch-fetched channels

#### VideoController
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/VideoController.php`

- **Method**: `watch($id)` - Shows single video + related videos
- **Related Videos**: Filters by same category, limits to 10, caches for 10 minutes
- **Returns**: Single video + related videos + channel info + comments

#### ChannelController
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/ChannelController.php`

- **Method**: `show($id)` - Shows channel with its videos
- **Pattern**: Filters all videos by channel ID, sorts by uploadTime DESC, paginates
- **Cache**: 5 minutes per page
- **Returns**: Channel + paginated videos

```php
// Sorts channel videos by upload time (newest first)
$channelVideos = $channelVideos->sortByDesc(function ($video) {
    $time = $video->getUploadTime();
    return ($time instanceof \DateTime) ? $time->getTimestamp() : 0;
});
```

#### TrendingController
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/TrendingController.php`

- **Method**: `index()` - Lists videos by trending algorithm
- **Pattern**: Filters by time period, calculates trending score, sorts, paginates
- **Cache**: 5 minutes per period/page
- **Returns**: Paginated videos + channels

#### SearchController
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/SearchController.php`

- Searches videos/channels (likely using Algolia)
- See separate analysis for search implementation

#### CategoryController
**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/CategoryController.php`

- Filters videos by category

---

## 6. FIREBASE REST API SERVICE

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/Api/FirestoreRestService.php`

### Key Methods for Data Retrieval

```php
// Fetch all documents from collection (auto-pagination)
public function getDocuments(string $collection): array
// Fetches in batches of 300, handles pageToken automatically

// Fetch single document
public function getDocument(string $collection, string $documentId): ?array

// Query documents with conditions
// Used by Model::where(), Model::whereIn()
public function query(string $collection, array $conditions): array

// Optimized limited query
public function queryLimited(string $collection, array $options): array
// Options: conditions, limit, offset, orderBy, direction
```

### Important Limitations

1. **No native orderBy in REST API**: ORDER BY is client-side (in-memory) when using Model::orderBy()
2. **Fetch All First**: To sort by a field, must fetch all documents first
3. **Best Approach**: Filter conditions on server, sort/paginate on client (PHP)

### Timestamp Value Format

Firestore timestamps are converted to/from ISO 8601 RFC 3339 format:

```
"2021-09-30T12:00:00.000000Z"
```

This ensures compatibility with Flutter's `Timestamp.toDate()` method.

---

## 7. IMPLEMENTATION PATTERNS FOR "RECENT CHANNELS AND VIDEOS"

### Pattern 1: Simple Recency (Recommended for MVP)

**Use Case**: Show N most recent items sorted by upload/creation time

```php
// In Controller
public function recentVideos(Request $request)
{
    $limit = $request->get('limit', 12);
    $page = $request->get('page', 1);
    $perPage = $limit;
    
    // Get all visible videos
    $allVideos = Video::visible();
    
    // Sort by uploadTime (newest first)
    $sorted = $allVideos->sortByDesc(function($video) {
        return $video->getUploadTimeCarbon()?->timestamp ?? 0;
    });
    
    // Paginate
    $total = $sorted->count();
    $items = $sorted->slice(($page - 1) * $perPage, $perPage);
    
    $videos = new LengthAwarePaginator(
        $items, $total, $perPage, $page,
        ['path' => $request->url()]
    );
    
    return view('platform.recent-videos', compact('videos'));
}
```

### Pattern 2: Cached Recency (Recommended for Production)

**Use Case**: Cache recent items to reduce Firestore fetch calls

```php
public function recentVideos(Request $request)
{
    $limit = $request->get('limit', 12);
    $page = $request->get('page', 1);
    $perPage = $limit;
    
    $cacheKey = "recent:videos:limit:{$limit}:page:{$page}";
    
    // Cache for 5 minutes
    $pageData = Cache::remember($cacheKey, 300, function() use ($limit, $perPage, $page) {
        $allVideos = Video::visible();
        
        $sorted = $allVideos->sortByDesc(fn($v) => 
            $v->getUploadTimeCarbon()?->timestamp ?? 0
        );
        
        $total = $sorted->count();
        $items = $sorted->slice(($page - 1) * $perPage, $perPage);
        
        // Batch fetch channels
        $channelIds = $items->map(fn($v) => $v->getChannelId())->unique()->filter();
        $channels = collect();
        if ($channelIds->isNotEmpty()) {
            $channelsList = Channel::whereIn('id', $channelIds->toArray());
            foreach ($channelsList as $ch) {
                $channels->put($ch->id, $ch);
            }
        }
        
        return ['items' => $items, 'total' => $total, 'channels' => $channels];
    });
    
    $videos = new LengthAwarePaginator(
        $pageData['items'], $pageData['total'], $perPage, $page,
        ['path' => $request->url()]
    );
    
    return view('platform.recent-videos', [
        'videos' => $videos,
        'channels' => $pageData['channels']
    ]);
}
```

### Pattern 3: Time Period Filtering

**Use Case**: Recent videos from last 7 days, 30 days, etc.

```php
public function recentVideos(Request $request)
{
    $period = $request->get('period', '7days'); // '1day', '7days', '30days', 'all'
    $limit = $request->get('limit', 12);
    $page = $request->get('page', 1);
    $perPage = $limit;
    
    $now = Carbon::now();
    
    // Filter by time period
    $filtered = Video::visible()->filter(function($video) use ($period, $now) {
        $uploadTime = $video->getUploadTimeCarbon();
        
        if (!$uploadTime) return false;
        
        return match($period) {
            '1day' => $uploadTime->isAfter($now->copy()->subDay()),
            '7days' => $uploadTime->isAfter($now->copy()->subDays(7)),
            '30days' => $uploadTime->isAfter($now->copy()->subMonth()),
            default => true
        };
    });
    
    // Sort by most recent
    $sorted = $filtered->sortByDesc(fn($v) => 
        $v->getUploadTimeCarbon()?->timestamp ?? 0
    );
    
    // Paginate and return...
}
```

### Pattern 4: Recent Channels

**Use Case**: Show recently approved or recently active channels

```php
public function recentChannels(Request $request)
{
    $limit = $request->get('limit', 12);
    $page = $request->get('page', 1);
    $perPage = $limit;
    
    // Get approved, active channels
    $channels = Channel::approved()->active()->all();
    
    // Sort by recentUploadTime (most recent uploads first)
    // Falls back to createdAt if no recentUploadTime
    $sorted = $channels->sortByDesc(function($channel) {
        $time = $channel->recentUploadTime ?? $channel->createdAt;
        return ($time instanceof \DateTime) ? $time->timestamp : 0;
    });
    
    // Paginate
    $total = $sorted->count();
    $items = $sorted->slice(($page - 1) * $perPage, $perPage);
    
    $channels = new LengthAwarePaginator(
        $items, $total, $perPage, $page,
        ['path' => $request->url()]
    );
    
    return view('platform.recent-channels', compact('channels'));
}
```

---

## 8. DEPENDENCIES AND IMPORTS

### Required Models

```php
use App\Models\Video;
use App\Models\Channel;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\LengthAwarePaginator;
```

### Helper Classes

```php
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
```

### Controller Base

```php
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
```

---

## 9. QUERY PERFORMANCE CONSIDERATIONS

### Current Architecture

- **Data Source**: Firestore (REST API via Google Cloud SDK)
- **Fetch Pattern**: All documents → Client-side filter → Client-side sort
- **Pagination**: Manual in-memory (slice())
- **Caching**: Laravel Cache (file, redis, etc.)

### Performance Implications

1. **First Load**: Fetches ALL videos/channels from Firestore
   - 1000 videos = ~5-10 API calls (300 docs per call)
   - Each call = ~2-5 seconds latency
   - Total: ~10-50 seconds worst case

2. **Sorting**: Happens in PHP memory
   - O(n log n) complexity
   - Fast for <5000 items

3. **Pagination**: Manual slice()
   - O(1) for slicing, no database overhead
   - Cache invalidation per page

### Optimization Recommendations

1. **Use Cache for Recent**: Cache results for 5-15 minutes
2. **Limit Initial Fetch**: Use `visibleLimited()` if implementing orderBy in Firestore
3. **Batch Channel Fetch**: Always fetch channels in batch using `whereIn()`
4. **Index on Timestamps**: Firestore should have composite index on (collection, uploadTime DESC)

---

## 10. EXISTING FIELD AVAILABILITY

### Video Fields for Recent Sorting

| Field | Availability | Reliability |
|-------|--------------|-------------|
| `uploadTime` | HIGH | EXCELLENT - Cast to datetime |
| `uploadTimestamp` | MEDIUM | LEGACY - Fallback only |
| Created timestamp | NONE | Not tracked separately |

### Channel Fields for Recent Sorting

| Field | Availability | Reliability |
|-------|--------------|-------------|
| `recentUploadTime` | MEDIUM | When updated by upload process |
| `createdAt` | HIGH | Set at channel creation |
| `approvedAt` | MEDIUM | Only if approved |

### Recommendation

**For Recent Videos**: Use `Video.uploadTime` with fallback to `uploadTimestamp`

**For Recent Channels**: Use `Channel.recentUploadTime` with fallback to `Channel.createdAt`

---

## 11. ROUTES AND ENDPOINTS

### Current Platform Routes

Located in: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/web.php`

**Existing Platform Routes** (from git status):
- `/platform/*` - Platform UI routes
- No dedicated "recent" routes yet

### Suggested New Routes

```php
// In routes/web.php or routes/api.php

// Recent videos
Route::get('/recent-videos', [HomeController::class, 'recent'])->name('recent-videos');
Route::get('/recent-videos/{period}', [HomeController::class, 'recentByPeriod'])->name('recent-videos-period');

// Recent channels
Route::get('/recent-channels', [ChannelController::class, 'recent'])->name('recent-channels');

// API endpoints
Route::get('/api/videos/recent', [VideoController::class, 'recent'])->name('api.videos.recent');
Route::get('/api/channels/recent', [ChannelController::class, 'recent'])->name('api.channels.recent');
```

---

## 12. SUMMARY OF KEY FINDINGS

### Channel Model
- **Collection**: `channels`
- **Timestamps**: `createdAt`, `approvedAt`, `recentUploadTime`
- **Query Methods**: `find()`, `whereIn()`, `where()`, `approved()`, `active()`
- **Recommended Sort Field**: `recentUploadTime` DESC (fallback to `createdAt`)

### Video Model
- **Collection**: `all_videos`
- **Timestamps**: `uploadTime`, `uploadTimestamp` (legacy)
- **Query Methods**: `find()`, `visible()`, `where()`, `whereIn()`
- **Recommended Sort Field**: `uploadTime` DESC
- **Format Handling**: `getUploadTimeCarbon()` normalizes all timestamp formats

### Controllers That List Videos
1. **HomeController**: Random videos with caching
2. **ChannelController**: Videos by channel (sorted by uploadTime DESC)
3. **VideoController**: Related videos by category
4. **TrendingController**: Videos by trending algorithm

### Firebase Service Limitations
- No native orderBy in REST API
- Must fetch all docs, then sort in PHP
- Caching is critical for performance
- Manual pagination with slice()

### Best Practices Pattern
1. Fetch documents with `Model::visible()`
2. Filter by condition if needed
3. Sort in-memory by timestamp using Carbon
4. Cache entire result for 5-15 minutes
5. Paginate manually with slice()
6. Batch fetch related data (channels) with `whereIn()`

---

## 13. NEXT STEPS FOR IMPLEMENTATION

1. **Create RecentController** or add methods to existing controllers
2. **Add Model Methods** for recent queries (see Pattern recommendations)
3. **Define Routes** for recent videos/channels endpoints
4. **Add Views/API** responses for recent content
5. **Configure Cache** strategy (duration, invalidation triggers)
6. **Test Performance** with actual Firestore data
7. **Monitor Firestore Costs** - frequent all-fetch queries are expensive

