# Category Filtering - Quick Reference Guide

## How It Works Currently

```
User clicks category link
         ↓
URL: /?category={id}&page=1
         ↓
HomeController.index()
         ↓
Check cache: home:page:1:category:{id}
         ↓
If NOT cached:
  1. Fetch ALL visible videos (1000+ Firebase reads)
  2. Find category by ID
  3. Get category name
  4. Filter videos by name (client-side)
  5. Shuffle all videos
  6. Slice 12 videos for page 1
  7. Fetch channels for those 12
  8. Cache result (5 minutes)
         ↓
If cached: Return cached data
         ↓
Pass to home.blade.php (NO category title shown)
         ↓
Render 12 video cards
```

## Key Metrics

| Component | Current | Issue | Priority |
|-----------|---------|-------|----------|
| **Cache TTL** | 5 min | Too short | MEDIUM |
| **Video Filtering** | Client-side | Slow, loads all | HIGH |
| **Category Title** | Missing | Users don't know filter | MEDIUM |
| **Category Images** | Not shown | In DB, unused | LOW |
| **Category Match** | By name | Fragile, risky | MEDIUM |

## Quick Fix Checklist

### ⚡ Easy Wins (1-2 hours)

- [ ] Add category title to home.blade.php (lines after `<div class="p-6">`)
- [ ] Display category in browser title: `{{ $activeCategory->getName() ?? 'Home' }} - JewTube`
- [ ] Increase cache TTL: Change `300` to `900` in HomeController line 27
- [ ] Pass `$categoryFilter` to view so title can be displayed

### 🔧 Medium Fixes (2-4 hours)

- [ ] Implement server-side category filtering in HomeController (line 29-40)
- [ ] Show category images in sidebar if available (app.blade.php line 306)
- [ ] Cache category lookups separately to avoid repeated queries
- [ ] Add breadcrumb navigation: "Home > Category Name > Page X"

### 🏗️ Strategic Improvements (1-2 days)

- [ ] Refactor to use `categoryId` in Video model instead of `categoryName`
- [ ] Add Firestore indexes for category queries
- [ ] Implement background job to update `totalVideos` count
- [ ] Add category-specific sorting options (newest, popular, etc.)

## File Changes Summary

### HomeController.php
```
Lines to modify:
- 19: Keep categoryFilter logic
- 24: Keep cache key (but consider longer TTL)
- 27: CHANGE 300 to 900 (cache TTL)
- 29-40: REFACTOR to server-side filtering
- 172: ADD $activeCategory to view
```

### home.blade.php
```
After line 6 (<div class="p-6">):
ADD: Category title header section
     - Show category name
     - Show video count
     - Show category image
```

### app.blade.php (Sidebar)
```
Line 306:
CHANGE: Icon-only display
TO: Show category image if available, fallback to icon
```

## Cache Key Structure

```
Platform Categories:
  Key: platform:categories
  TTL: 3600s (1 hour)
  Data: All categories with metadata

Home/Category Videos:
  Key: home:page:{page}:category:{categoryId}
  TTL: 300s → 900s (RECOMMENDED CHANGE)
  Data: [items, total, channels]
```

## Performance Impact Estimates

### High-Priority Fix (Server-side filtering)
```
Current:  ▓▓▓▓▓▓▓▓▓▓ 3-5 sec
After:    ▓▓ 0.5-1.5 sec
Impact:   ✓ 3-5x faster
Effort:   2-3 hours
```

### Medium Priority (Cache + Title Display)
```
Current:  ▓▓▓▓▓▓▓▓▓▓ 3-5 sec
After:    ▓▓▓▓▓ 1.5-2.5 sec
Impact:   ✓ 2x faster + better UX
Effort:   1-2 hours
```

### Low Priority (Category Images)
```
Current:  No images
After:    Category images in sidebar
Impact:   ✓ Better visual design
Effort:   30 minutes
```

## Testing Checklist

After implementing changes:

- [ ] Category filter works: `/?category=torah-id`
- [ ] Category title displays correctly
- [ ] Pagination works within category
- [ ] Cache is being used (check cache keys)
- [ ] No N+1 queries for channels
- [ ] Category images load in sidebar
- [ ] Sidebar links still highlight correctly
- [ ] Mobile responsive still works
- [ ] Performance improved (use Laravel Debugbar)

## Related Commands

```bash
# Clear caches to test fresh loads
php artisan cache:clear

# Monitor cache hits
php artisan tinker
Cache::get('home:page:1:category:all')

# Check Firebase data structure
# Use Firebase Console to inspect:
# - all_videos collection
# - categories collection
```

## Common Issues & Solutions

| Issue | Cause | Solution |
|-------|-------|----------|
| Category filter doesn't work | ID doesn't exist | Check Firebase categories collection |
| Title doesn't show | $activeCategory null | Ensure categories passed to view |
| Slow filtering | All videos fetched | Implement server-side filtering |
| Category images not showing | imageUrl empty | Check CloudFront paths |
| Cache not working | Wrong key | Verify cache key format |
| Pagination breaks | Manual slice issues | Use proper Laravel pagination |

## Database Queries Analysis

### Current (Inefficient)
1. Firebase: GET all_videos WHERE isPublic == true (1000+ reads)
2. Firebase: GET categories/{id} (1 read)
3. Laravel: Filter collection in memory
4. Firebase: GET channels for 12 videos (12 reads)
5. Cache: Store result

**Total Reads**: ~1013+

### Proposed (Efficient)
1. Firebase: GET categories/{id} (1 read)
2. Firebase: GET all_videos WHERE category == name AND isPublic == true (50-100 reads)
3. Firebase: GET channels for 12 videos (12 reads)
4. Cache: Store result

**Total Reads**: ~64 (93% reduction!)

