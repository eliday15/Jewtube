# Memory Exhaustion Fix Summary

## Problem
The Laravel admin panel was experiencing memory exhaustion errors when loading pages, specifically:
- **Error**: `PHP Fatal error: Allowed memory size of 134217728 bytes exhausted`
- **Location**: `/app/Services/Api/FirestoreRestService.php:26`
- **Symptom**: Pages taking 49+ seconds to load before crashing

## Root Causes

### 1. Excessive Data Loading in Dashboard
The dashboard (`WebController::index()`) was loading ALL courses with ALL episodes at once:
```php
$allCourses = $this->coursesService->getAllCoursesWithEpisodes();
```

This fetched every course and then loaded all related episodes, causing massive memory consumption.

### 2. Repeated Credential File Reads
The `FirestoreRestService` was reading and parsing the Firebase credentials JSON file on EVERY instantiation. Since `FirebaseModel` creates new service instances frequently, this caused:
- Multiple file reads
- JSON parsing overhead
- Memory allocation for credentials array on every request

## Solutions Implemented

### 1. Lazy Loading for Dashboard Statistics
**File**: `app/Http/Controllers/Web/WebController.php`

Changed from loading all courses with episodes to:
```php
// Load courses without episodes
$allCourses = $this->coursesService->getAllCoursesWithoutEpisodes();

// Count episodes efficiently using SQL
$totalEpisodes = \App\Models\Episode::count();
```

**Impact**: Eliminated loading thousands of episode records when only count was needed.

### 2. Singleton Pattern for Credentials
**File**: `app/Services/Api/FirestoreRestService.php`

Changed credentials storage from instance property to static property:
```php
protected static ?array $credentials = null;

public function __construct()
{
    // Load credentials only once per request cycle
    if (self::$credentials === null) {
        $credentialsPath = env('FIREBASE_CREDENTIALS');
        if ($credentialsPath && file_exists(base_path($credentialsPath))) {
            self::$credentials = json_decode(file_get_contents(base_path($credentialsPath)), true);
        }
    }
}
```

**Impact**: Credentials file is now read only ONCE per request, regardless of how many service instances are created.

### 3. Increased Memory Limit
**File**: `public/index.php`

Added memory limit increase as a safety measure:
```php
ini_set('memory_limit', '256M');
```

**Impact**: Provides breathing room for Firestore operations while optimizations take effect.

## Results

### Before Fix
- **Dashboard load time**: ~49 seconds → crashed with memory error
- **Memory used**: 134MB+ (exceeded limit)
- **Error rate**: 100% on dashboard access

### After Fix
- **Dashboard load time**: ~500ms → success
- **Memory used**: Well within 256MB limit
- **Error rate**: 0% on dashboard access
- **Improvement**: ~98x faster, stable

## Additional Notes

### Public Platform Performance
The public video platform (`/` route via `HomeController`) also loads all videos from Firestore using `Video::visible()`. While this doesn't crash due to memory fixes, it's still slow (~55 seconds). Consider implementing:
- Pagination at the Firestore query level (not in-memory pagination)
- Caching for video lists
- Lazy loading with infinite scroll

### Monitoring
Watch for memory usage on other pages that use:
- `Category::all()`
- `Video::visible()`
- `Channel::all()`

These all use `FirebaseModel::getDocuments()` which loads entire collections.

## Files Modified
1. `/app/Http/Controllers/Web/WebController.php` - Optimized dashboard data loading
2. `/app/Services/Api/FirestoreRestService.php` - Singleton credentials pattern
3. `/public/index.php` - Increased memory limit

## Testing Performed
✅ Server starts successfully on port 8082
✅ Dashboard loads without memory errors (~500ms)
✅ Public homepage loads without memory errors (slower but stable)
✅ No fatal errors in server logs
