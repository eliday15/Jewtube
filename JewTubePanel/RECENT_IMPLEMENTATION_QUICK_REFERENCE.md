# Recent Channels & Videos - Quick Reference

## File Locations

| Component | Location |
|-----------|----------|
| Channel Model | `app/Models/Channel.php` |
| Video Model | `app/Models/Video.php` |
| Firebase Base Model | `app/Models/Base/FirebaseModel.php` |
| HomeController | `app/Http/Controllers/Platform/HomeController.php` |
| ChannelController | `app/Http/Controllers/Platform/ChannelController.php` |
| VideoController | `app/Http/Controllers/Platform/VideoController.php` |
| TrendingController | `app/Http/Controllers/Platform/TrendingController.php` |
| Firebase Service | `app/Services/Api/FirestoreRestService.php` |

## Model Key Fields

### Video Model
```php
$video->uploadTime           // PRIMARY - When video uploaded
$video->getUploadTimeCarbon() // Normalized to Carbon instance
$video->views               // View count
$video->category            // Category name
$video->channelID           // Foreign key to Channel
```

### Channel Model
```php
$channel->createdAt         // When channel created
$channel->approvedAt        // When approved by admin
$channel->recentUploadTime  // Most recent video upload time
$channel->status            // 'approved', 'pending', 'rejected'
$channel->fakeSubscribers   // Fake subscriber count
```

## Core Query Patterns

### Fetch All Videos
```php
$videos = Video::visible(); // Returns Collection (not query builder!)
```

### Sort by Upload Time (Most Recent First)
```php
$sorted = $videos->sortByDesc(function($video) {
    return $video->getUploadTimeCarbon()?->timestamp ?? 0;
});
```

### Paginate
```php
$items = $sorted->slice(($page - 1) * $perPage, $perPage);
```

### Batch Fetch Channels
```php
$channelIds = $videos->map(fn($v) => $v->getChannelId())->unique()->filter();
$channels = Channel::whereIn('id', $channelIds->toArray());
```

### Time Period Filtering
```php
$filtered = $videos->filter(function($video) use ($now) {
    $uploadTime = $video->getUploadTimeCarbon();
    return $uploadTime->isAfter($now->subDays(7)); // Last 7 days
});
```

## Caching Strategy

### Cache Key Pattern
```php
$cacheKey = "recent:videos:period:{$period}:page:{$page}";
```

### Recommended TTL
- 5 minutes (300 seconds) for frequently accessed
- 15 minutes (900 seconds) for less frequently accessed

### Example
```php
$data = Cache::remember($cacheKey, 300, function() {
    // Expensive operation here
    return [
        'items' => $items,
        'total' => $total,
        'channels' => $channels
    ];
});
```

## Performance Notes

- **CRITICAL**: Firebase REST API has no native orderBy
- **All fetches**: Fetch ALL documents, then sort in PHP
- **Caching essential**: Cache results for 5-15 minutes
- **Batch queries**: Always use `whereIn()` for related data

## Time Period Patterns

```php
// Last 24 hours
$uploadTime->isAfter($now->copy()->subDay())

// Last 7 days
$uploadTime->isAfter($now->copy()->subDays(7))

// This month
$uploadTime->isAfter($now->copy()->subMonth())

// Today only
$uploadTime->isToday()

// Last N hours
$now->diffInHours($uploadTime) <= 24
```

## Recent Videos Implementation Template

```php
public function recent(Request $request)
{
    $limit = $request->get('limit', 12);
    $page = $request->get('page', 1);
    $perPage = $limit;
    
    $cacheKey = "recent:videos:limit:{$limit}:page:{$page}";
    
    $pageData = Cache::remember($cacheKey, 300, function() use ($perPage, $page) {
        // 1. Fetch visible videos
        $videos = Video::visible();
        
        // 2. Sort by newest first
        $sorted = $videos->sortByDesc(function($video) {
            return $video->getUploadTimeCarbon()?->timestamp ?? 0;
        });
        
        // 3. Paginate
        $total = $sorted->count();
        $items = $sorted->slice(($page - 1) * $perPage, $perPage);
        
        // 4. Batch fetch channels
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

## Recent Channels Implementation Template

```php
public function recent(Request $request)
{
    $limit = $request->get('limit', 12);
    $page = $request->get('page', 1);
    $perPage = $limit;
    
    $cacheKey = "recent:channels:limit:{$limit}:page:{$page}";
    
    $pageData = Cache::remember($cacheKey, 300, function() use ($perPage, $page) {
        // 1. Get approved active channels
        $allChannels = Channel::approved()->active()->all();
        
        // 2. Sort by most recent activity
        $sorted = $allChannels->sortByDesc(function($channel) {
            // Use recentUploadTime if available, fall back to createdAt
            $time = $channel->recentUploadTime ?? $channel->createdAt;
            return ($time instanceof \DateTime) ? $time->timestamp : 0;
        });
        
        // 3. Paginate
        $total = $sorted->count();
        $items = $sorted->slice(($page - 1) * $perPage, $perPage);
        
        return ['items' => $items, 'total' => $total];
    });
    
    $channels = new LengthAwarePaginator(
        $pageData['items'], $pageData['total'], $perPage, $page,
        ['path' => $request->url()]
    );
    
    return view('platform.recent-channels', compact('channels'));
}
```

## Critical Timestamp Conversions

### Always Use `getUploadTimeCarbon()` for Videos
```php
// CORRECT - Handles all timestamp formats
$uploadTime = $video->getUploadTimeCarbon();
$daysOld = $now->diffInDays($uploadTime);

// WRONG - May fail with some formats
$uploadTime = $video->uploadTime;
$daysOld = $now->diffInDays($uploadTime); // Could crash!
```

### Sorting by Timestamp
```php
// CORRECT
$sorted = $videos->sortByDesc(fn($v) => 
    $v->getUploadTimeCarbon()?->timestamp ?? 0
);

// Also correct, simpler for Carbon instances
$sorted = $videos->sortByDesc('uploadTime');
```

## Routes to Add

```php
// In routes/api.php or routes/web.php

Route::get('/api/videos/recent', [VideoController::class, 'recent'])->name('api.videos.recent');
Route::get('/api/channels/recent', [ChannelController::class, 'recent'])->name('api.channels.recent');
```

## Debugging Commands

```bash
# Check Firebase connectivity
php artisan tinker
>>> $videos = \App\Models\Video::visible();
>>> $videos->count();

# Check timestamp conversion
>>> $video = \App\Models\Video::find('video_id');
>>> $video->getUploadTimeCarbon();

# Check channel relationships
>>> $channel = \App\Models\Channel::find('channel_id');
>>> $channel->videos()->count();
```

## Common Gotchas

1. **N+1 Problem**: Always batch fetch channels with `whereIn()`, not in loops
2. **Timestamp Formats**: Always use `getUploadTimeCarbon()` for consistent behavior
3. **Collection vs Query**: Most methods return Collections, not Query builders
4. **Cache Keys**: Include all parameters (page, period, filter) in cache key
5. **Pagination**: Use `LengthAwarePaginator` for proper pagination links
6. **Empty Results**: Handle empty collections gracefully (return empty view)

## Performance Checklist

- [ ] Use Cache for all "recent" queries
- [ ] Batch fetch related data (channels)
- [ ] Set appropriate cache TTL (5-15 minutes)
- [ ] Handle timestamp format variations
- [ ] Test with actual Firestore data
- [ ] Monitor cache hit rates
- [ ] Check Firestore usage/costs

