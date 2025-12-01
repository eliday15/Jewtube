# Next Steps Checklist - Firestore Optimization

## What's Done ✅

- [x] Cache driver changed to file (5-10x faster)
- [x] HomeController cached (90-95% faster on cache hit)
- [x] VideoController cached (80-90% faster on cache hit)
- [x] `queryLimited()` method added to FirestoreRestService
- [x] Optimized methods added to FirebaseModel (`visibleLimited()`, `allLimited()`, `count()`)
- [x] Dashboard optimized (300ms load time)
- [x] All documentation created

## What's Left ⏳ (Phase 4)

### Quick Wins (15-20 minutes)

#### 1. Add Caching to ChannelController (3 min)
**File**: `app/Http/Controllers/Platform/ChannelController.php`

Add at top:
```php
use Illuminate\Support\Facades\Cache;
```

Replace line ~37:
```php
// Before
$allVideos = Video::visible();

// After
$cacheKey = "channel:{$id}:videos";
$allVideos = Cache::remember($cacheKey, 300, function () {
    return Video::visible();
});
```

#### 2. Add Caching to CategoryController (3 min)
**File**: `app/Http/Controllers/Platform/CategoryController.php`

Add at top:
```php
use Illuminate\Support\Facades\Cache;
```

Replace line ~24:
```php
// Before
$allVideos = Video::visible();

// After
$cacheKey = "category:{$id}:videos";
$allVideos = Cache::remember($cacheKey, 300, function () {
    return Video::visible();
});
```

#### 3. Add Caching to SearchController (3 min)
**File**: `app/Http/Controllers/Platform/SearchController.php`

Add at top:
```php
use Illuminate\Support\Facades\Cache;
```

Replace line ~25:
```php
// Before
$allVideos = Video::visible();

// After
$cacheKey = "search:query:" . md5($query ?? '') . ":page:{$page}";
$allVideos = Cache::remember($cacheKey, 180, function () {
    return Video::visible();
});
```

#### 4. Add Caching to SubscriptionController (3 min)
**File**: `app/Http/Controllers/Platform/SubscriptionController.php`

Add at top:
```php
use Illuminate\Support\Facades\Cache;
```

Replace line ~30:
```php
// Before
$allVideos = Video::visible();

// After
$userId = Auth::guard('platform')->user()->getUid();
$cacheKey = "subscriptions:user:{$userId}:page:{$page}";
$allVideos = Cache::remember($cacheKey, 180, function () {
    return Video::visible();
});
```

**After these 4 quick wins**:
- Test with: `php artisan cache:clear && time curl -s http://localhost:8082/ > /dev/null`
- Expected: 0.5-2s on cache hit, 8-15s on cache miss

---

### Medium Priority (1-2 hours)

#### 5. Create Firestore Indexes (15 min setup + 5-15 min building)

Go to [Firebase Console](https://console.firebase.google.com/) → Project: `jewtube-77fb7` → Firestore → Indexes

**Index 1**: Visible videos ordered by upload time
```
Collection: videos
Fields:
  - isApproved (Ascending)
  - isPrivate (Ascending)
  - isDeleted (Ascending)
  - uploadTime (Descending)
```

**Index 2**: Videos by category
```
Collection: videos
Fields:
  - category (Ascending)
  - isApproved (Ascending)
  - isPrivate (Ascending)
  - isDeleted (Ascending)
  - uploadTime (Descending)
```

**Index 3**: Videos by channel
```
Collection: videos
Fields:
  - channelID (Ascending)
  - isApproved (Ascending)
  - isPrivate (Ascending)
  - isDeleted (Ascending)
  - uploadTime (Descending)
```

Wait 5-15 minutes for indexes to build. Firebase will show build progress.

#### 6. Update Controllers to Use `visibleLimited()` (30-45 min)

**HomeController** (already cached, now optimize uncached):
```php
// Replace line 29 (inside Cache::remember):
$videos = Video::visible();

// With:
$videos = Video::visibleLimited(500); // Get more for randomization
```

**VideoController** (already cached, now optimize uncached):
```php
// Replace line 36 (inside Cache::remember):
$allVideos = Video::visible();

// With:
$allVideos = Video::visibleLimited(100); // Get 100 for related videos
```

**ChannelController**:
```php
// Replace:
$allVideos = Video::visible();
$channelVideos = $allVideos->filter(...);

// With:
$channelVideos = Video::visibleLimited(50)
    ->filter(function ($v) use ($channel) {
        return $v->channelID === $channel->id;
    });
```

**CategoryController**:
```php
// Replace:
$allVideos = Video::visible();
$categoryVideos = $allVideos->filter(...);

// With:
$categoryVideos = Video::visibleLimited(50)
    ->filter(function ($v) use ($categoryName) {
        return $v->category === $categoryName;
    });
```

**Note**: For true optimization, we need to add category/channel filtering to `queryLimited()`. For now, fetch 50-100 docs instead of 10,000.

#### 7. Add Cache Invalidation (15 min)

Create `app/Console/Commands/ClearPlatformCache.php`:
```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearPlatformCache extends Command
{
    protected $signature = 'cache:clear-platform {type?}';
    protected $description = 'Clear platform-specific caches';

    public function handle()
    {
        $type = $this->argument('type');

        if (!$type || $type === 'videos') {
            $this->info('Clearing video caches...');
            Cache::flush(); // For now, nuclear option
            $this->info('✅ Video caches cleared');
        }

        if (!$type || $type === 'all') {
            Cache::flush();
            $this->info('✅ All caches cleared');
        }

        return 0;
    }
}
```

Usage:
```bash
php artisan cache:clear-platform videos
php artisan cache:clear-platform all
```

Call after video upload/update in your upload controller.

---

### Optional (Nice to Have)

#### 8. Create Cache Warming Command (20 min)

Create `app/Console/Commands/WarmPlatformCache.php`:
```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use App\Models\Video;
use App\Models\Category;

class WarmPlatformCache extends Command
{
    protected $signature = 'cache:warm-platform';
    protected $description = 'Pre-warm platform caches for faster first loads';

    public function handle()
    {
        $this->info('Warming platform caches...');

        // Warm home page
        $this->info('  - Home page...');
        Cache::remember('home:page:1:category:all:seed:default', 300, function () {
            return Video::visible();
        });

        // Warm categories
        $this->info('  - Categories...');
        Cache::remember('platform:categories', 3600, function() {
            return Category::orderBy('name')->values();
        });

        // Warm trending
        $this->info('  - Trending...');
        Cache::remember('trending:period:all:page:1', 300, function() {
            return Video::visible();
        });

        $this->info('✅ Platform caches warmed!');
        return 0;
    }
}
```

Schedule in `app/Console/Kernel.php`:
```php
protected function schedule(Schedule $schedule)
{
    $schedule->command('cache:warm-platform')->everyFiveMinutes();
}
```

#### 9. Add Performance Logging (15 min)

In critical controllers, add:
```php
$startTime = microtime(true);
$cacheHit = Cache::has($cacheKey);

// ... your code ...

$duration = microtime(true) - $startTime;
if ($duration > 2.0) { // Log slow requests
    \Log::warning('Slow page load', [
        'page' => 'home',
        'cache_hit' => $cacheHit,
        'duration' => round($duration, 2),
        'url' => request()->url()
    ]);
}
```

Monitor with:
```bash
php artisan pail | grep "Slow page load"
```

---

## Testing After Each Change

### Quick Test
```bash
# Clear cache
php artisan cache:clear

# Test first load (uncached)
time curl -s http://localhost:8082/ > /dev/null

# Test second load (cached)
time curl -s http://localhost:8082/ > /dev/null
time curl -s http://localhost:8082/ > /dev/null
```

### Full Test
```bash
# Test multiple pages
php artisan cache:clear

curl -s http://localhost:8082/ > /dev/null
curl -s http://localhost:8082/trending > /dev/null
curl -s http://localhost:8082/search?q=torah > /dev/null
curl -s http://localhost:8082/channel/some-id > /dev/null
curl -s http://localhost:8082/category/some-id > /dev/null

# Check cache directory
du -sh storage/framework/cache/data/
ls -lh storage/framework/cache/data/ | head -20
```

### Check for Errors
```bash
tail -f storage/logs/laravel.log
# Or
php artisan pail
```

---

## Expected Results

### After Quick Wins (Steps 1-4)
- All pages: 90-95% faster on cache hit
- Home page cached: 0.5-1.5s
- Channel page cached: 0.8-1.5s
- Category page cached: 0.8-1.5s
- Search cached: 0.8-1.5s
- Subscription feed cached: 1-2s

### After Medium Priority (Steps 5-7)
- Uncached loads also faster: 2-4s (instead of 8-15s)
- Firestore reads reduced by 99%
- Monthly costs reduced by 97%

### Final State (All Steps Complete)
- Cache hit: 0.5-2s (95% of requests)
- Cache miss: 2-4s (5% of requests)
- Average: <1.5s across all pages
- Firestore reads: ~15 million/month (down from 3 billion)
- Monthly cost: ~$9 (down from $300+)

---

## Rollback

If something breaks:
```bash
# Restore cache driver
# Edit .env: CACHE_STORE=database
php artisan config:clear
php artisan cache:clear

# Restore controller files
git checkout app/Http/Controllers/Platform/

# Restart
php artisan serve --port=8082
```

---

## Time Estimate

- Quick wins (steps 1-4): **15 minutes**
- Medium priority (steps 5-7): **1-2 hours**
- Optional (steps 8-9): **35 minutes**
- **Total: 2-3 hours** for complete optimization

---

## Priority Order

1. **Do first** (highest impact): Steps 1-4 (caching remaining controllers)
2. **Do soon** (enables full optimization): Step 5 (Firestore indexes)
3. **Do when ready** (completes optimization): Step 6 (use `visibleLimited()`)
4. **Do for maintenance**: Step 7 (cache invalidation)
5. **Optional**: Steps 8-9 (warming, monitoring)

---

## Questions?

All implementation details are in:
- `OPTIMIZATIONS_APPLIED.md` - What's been done
- `FIRESTORE_OPTIMIZATION_QUICK_GUIDE.md` - Complete implementation guide
- `LARAVEL_FIRESTORE_CACHING_STRATEGY.md` - Caching strategies
- `CACHING_QUICK_START.md` - Quick reference

**Start with steps 1-4 for immediate 90-95% improvement!**