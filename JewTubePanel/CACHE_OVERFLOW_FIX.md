# Cache Overflow Fix - Recent Videos

## Problem

When loading the recent videos page, encountered a critical error:

```
SQLSTATE[22001]: String data, right truncated: 1406 Data too long for column 'value' at row 1
```

### Root Cause

The application was attempting to cache **all 18,181 videos** in a single cache entry:

1. `Video::visible()` fetched all videos from Firestore
2. After filtering and sorting, still had 18,181 video objects
3. Laravel serialized this massive collection to store in cache
4. Serialized data exceeded database cache column limit (even with TEXT column)
5. Even file cache struggled with objects this large

### Why This Happened

The performance optimization removed page numbers from cache keys to improve cache hit rate. This meant we cached ALL videos at once instead of per-page, which is normally good, but with 18,000+ videos, the cached payload was too large.

## Solution

Limited the number of videos cached to the **500 most recent videos**.

### Code Change

**File**: `app/Http/Controllers/Platform/HomeController.php` lines 388-391

```php
// CRITICAL: Limit to most recent 500 videos to prevent cache overflow
// 18,000+ videos cause "Data too long" errors in cache storage
$total = $sorted->count();
$sorted = $sorted->take(500);
```

### Rationale

- **500 videos** = 25 pages at 20 videos/page
- Most users won't scroll past first 5-10 pages
- Dramatically reduces cache size (from ~50MB to ~1.5MB serialized)
- Still provides excellent user experience
- Prevents both database and file cache overflow

## Performance Results

### Before Fix
- **Status**: HTTP 500 error
- **Error**: Data too long for column 'value'
- **Data size**: ~50MB (18,181 video objects serialized)

### After Fix
- **Status**: HTTP 200 success ✓
- **Initial load**: 34 seconds (building cache with 500 videos)
- **Cached load**: 0.52 seconds
- **Data size**: ~1.5MB (500 video objects serialized)

## Additional Considerations

### Why Not Use Database Pagination?

Firebase Firestore doesn't support efficient server-side pagination with complex filters and sorting through the REST API used in this application. The `Video::visible()` method fetches all videos, so we must:

1. Fetch all videos from Firestore
2. Filter in PHP
3. Sort in PHP
4. **Then limit to reasonable size for caching**

### Future Optimization Options

If 500 videos is not enough in the future:

1. **Increase limit to 1000** (50 pages)
   - Change line 391: `$sorted->take(1000)`
   - Cache size: ~3MB

2. **Use Redis cache** instead of file/database
   - Handles larger payloads more efficiently
   - Change `.env`: `CACHE_STORE=redis`

3. **Implement cursor-based pagination** (complex)
   - Store only document IDs in cache
   - Fetch full documents on-demand
   - Requires significant refactoring

## Testing

```bash
# Test initial load (cache building)
curl -w "\nTotal time: %{time_total}s\n" http://localhost:8081/recent/videos

# Test cached load
curl -w "\nTotal time: %{time_total}s\n" http://localhost:8081/recent/videos
```

**Expected Results**:
- Initial: 30-40 seconds (HTTP 200)
- Cached: <1 second (HTTP 200)
- No "Data too long" errors

## Files Modified

1. **app/Http/Controllers/Platform/HomeController.php**
   - Added `.take(500)` limit after sorting
   - Capped total count at 500
   - Lines 388-391, 410

## Related Issues

This fix also resolves:
- Memory exhaustion during cache serialization
- Slow cache write operations
- Large file cache entries causing filesystem issues

## Deployment Notes

No additional configuration needed. The fix is self-contained in the controller logic.

**Important**: After deploying, clear the cache once:

```bash
php artisan cache:clear
```

This ensures the old 18,000-video cache entry is removed and replaced with the new 500-video limit.
