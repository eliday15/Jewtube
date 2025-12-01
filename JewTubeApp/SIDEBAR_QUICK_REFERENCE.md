# Sidebar Implementation - Quick Reference

## Current State

| Component | Current Behavior |
|-----------|------------------|
| **Data Source** | Firebase Firestore (Category model) |
| **Cache Key** | `'platform:categories'` |
| **Cache TTL** | 3600 seconds (1 hour) |
| **Icon Display** | Hardcoded map in Category::getIcon() |
| **Sidebar File** | `resources/views/platform/layouts/app.blade.php` |
| **Controller** | Platform\HomeController (all methods) |

## Sidebar Location in Layout

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/layouts/app.blade.php`

**Lines**: 314-328

**Structure**:
```
Sidebar (left side, 240px width)
├── Navigation (Home, Trending, Subscriptions)
├── Recent (Recent Channels, Recent Videos)
└── Categories ← THIS IS WHERE FIREBASE CATEGORIES ARE DISPLAYED
```

## Key Methods Being Called

From `app/Models/Category.php` (Firebase model):

1. **`$category->getId()`** → Returns Firestore document ID
2. **`$category->getName()`** → Returns `categoryName ?? name ?? 'Unknown'`
3. **`$category->getIcon()`** → Returns hardcoded icon from map

## Data Flow

```
1. User visits any platform page
   ↓
2. Controller inherits platform.layouts.app
   ↓
3. HomeController populates $categories from Firebase
   ↓
4. Sidebar template @foreach($categories)
   ↓
5. Display: Name + Icon
   ↓
6. Click → Home page with ?category=FIREBASE_ID
   ↓
7. HomeController filters videos by MySQL category_id (DIFFERENT!)
```

## ID Format Problem

**Problem**: Sidebar passes Firebase ID, but filtering expects MySQL ID

**Current Solution**: CategoryController handles both (lines 17-24)
```php
$mysqlCategory = PlatformCategory::find($id);
if (!$mysqlCategory) {
    $mysqlCategory = PlatformCategory::where('firebase_id', $id)->first();
}
```

## Controllers Using Sidebar Categories

| Controller | Method | Passes To | Cache? |
|-----------|--------|-----------|--------|
| HomeController | index() | platform.home | Yes |
| HomeController | trending() | platform.trending | No |
| HomeController | recentChannels() | platform.recent-channels | Yes |
| HomeController | recentVideos() | platform.recent-videos | Yes |

All fetch same way:
```php
$categories = Cache::remember('platform:categories', 3600, function() {
    return Category::orderBy('name')->values();
});
```

## Database Fields Available

```
MySQL categories table:
- id (primary key) ← Used by videos.category_id
- firebase_id (optional link to Firestore)
- name (string)
- enabled (boolean)
- created_at, updated_at
```

**Missing fields for sidebar display**:
- icon (currently hardcoded)
- image_url (for category thumbnails)

## Cache Invalidation

**Current**: NONE - relies on 1-hour TTL

**Problem**: Admin creates category → sidebar doesn't show until cache expires

**Solution Needed**:
- Listen to category creation events
- Clear: `Cache::forget('platform:categories')`

## To Show MySQL Categories in Sidebar

### Option 1: Simple (No icon customization)
```php
// In HomeController methods
$categories = Cache::remember('platform:categories', 3600, function() {
    return PlatformCategory::enabled()->orderBy('name')->get();
});
```

### Option 2: Full (With custom icons)
1. Add migration: `icon` column to categories table
2. Update PlatformCategory model with methods
3. Update sidebar view
4. Add icon picker to admin form

## Views Showing Sidebar

1. `platform.home` - Main feed
2. `platform.trending` - Trending videos
3. `platform.watch` - Video player
4. `platform.search` - Search results
5. `platform.subscriptions` - Subscriptions
6. `platform.recent.channels` - Recent channels
7. `platform.recent.videos` - Recent videos
8. `platform.categories` - Browse categories
9. `platform.category.show` - Category detail
10. `platform.upload` - Upload form (authenticated)
11. `platform.profile` - User profile (authenticated)

All extend `platform.layouts.app`

## Categories Admin Page

**File**: `resources/views/web/categories.blade.php`
**Controller**: `Web\WebController::categories()`
**Source**: Firebase via `CategoryService`
**Different from sidebar!**

## Summary of Issues

1. **Inconsistent data source**: Firebase (display) + MySQL (relationships)
2. **ID mismatch**: Firebase ID passed, MySQL ID expected
3. **No cache invalidation**: Stale sidebar for up to 1 hour
4. **Hardcoded icons**: Can't customize per category
5. **Admin uses different path**: Web\WebController uses CategoryService

## Files to Change for Migration

| Priority | File | Change |
|----------|------|--------|
| 1 | HomeController | Change category fetch |
| 2 | platform/layouts/app.blade.php | Update sidebar markup |
| 3 | PlatformCategory model | Add display methods |
| 4 | Event listeners | Add cache invalidation |
| 5 | Admin category form | Add icon picker |

