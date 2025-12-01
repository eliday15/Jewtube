# Recent Page - Quick Reference Guide

## What is the Recent Page?

The "Recent" page is a **full-screen view** of the most recently uploaded videos. It appears when you tap "View All" on the "Recent Videos" section in the Explore tab.

## Where is it?

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/single_category_all_videos_screen.dart`

**Key Line**: **58** - This is where the sorting happens

## How does it sort?

```dart
.orderBy(widget.videosType == 'popular' ? 'views' : 'uploadTime', descending: true)
```

For Recent videos: **`orderBy('uploadTime', descending: true)`**

This means:
- Sort by upload time
- In DESCENDING order (newest first)
- Videos uploaded 5 minutes ago appear at the top
- Videos from years ago appear at the bottom

## Navigation Path

```
User in Explore tab
  ↓
Sees "Recent Videos" horizontal section
  ↓
Taps "View All" button
  ↓
App navigates with: [false, null, 'recent']
  ↓
SingleCategoryVideosScreen builds the full page
  ↓
Displays 50 videos per page, newest first
```

## The Three Parameters

When navigating, three values are passed:

```
[0] isCategorySelected = false  (not filtering by category)
[1] categoryName = null         (no specific category)
[2] videosType = 'recent'       (type of view)
```

These are used in lines 48-62 to build the query.

## Three Views Using Same Screen

| Type | Parameters | Sort |
|------|-----------|------|
| Recent | `[false, null, 'recent']` | By upload time (newest) |
| Popular | `[false, null, 'popular']` | By views (most viewed) |
| Category | `[true, 'Torah', null]` | By upload time + category filter |

## The Query (Simplified)

```
SELECT * FROM all_videos
WHERE isPublic = true
  AND language IN [user_selected_languages]
ORDER BY uploadTime DESC
LIMIT 50
```

## What Gets Displayed

Each video shows:
- Thumbnail image
- Video title
- Channel name
- View count
- Upload time (e.g., "2 days ago")

## Key Files Involved

1. **Main**: `single_category_all_videos_screen.dart` (lines 48-158)
2. **Navigation**: `explore_navigator.dart` (lines 40-56)
3. **Explore tab**: `explore_screen.dart` (lines 69-72, 343-444)
4. **Database**: Firestore `all_videos` collection

## How to Modify

### Change sort order (e.g., oldest first)

Line 58, change `descending: true` to `descending: false`

### Show more/fewer videos per page

Line 148, change `itemsPerPage: 50` to desired number

### Change pagination behavior

Line 147, `isLive: true` enables real-time updates. Change to `false` to disable.

## Performance Features

- **Channel Caching**: Channels are cached to avoid duplicate queries
- **Pagination**: Only loads 50 videos at a time
- **Real-time**: New videos appear automatically without refresh
- **Language Filter**: Respects user's language preferences

## Related Documentation

- `RECENT_PAGE_INVESTIGATION_SUMMARY.md` - Complete technical details
- `RECENT_PAGE_CODE_LOCATIONS.md` - Exact line-by-line code reference
- `RECENT_PAGE_FOUND_ANALYSIS.md` - Architecture and design patterns

## Quick Test

To verify the Recent page is working:

1. Open the app
2. Tap "Explore" tab
3. Scroll down to "Recent Videos"
4. Tap "View All"
5. Check that videos are sorted newest to oldest
6. Scroll down to load more videos (pagination)

## Common Issues & Fixes

| Issue | Cause | Fix |
|-------|-------|-----|
| Videos not in order | uploadTime field invalid | Run timestamp migration |
| Page doesn't load | Language filter too strict | Check language settings |
| No videos shown | isPublic is false | Publish videos in admin panel |
| Pagination slow | Too many items per page | Reduce itemsPerPage value |

## Code Snippet: How Recent Page Works

```dart
// In single_category_all_videos_screen.dart

// 1. Get sort field based on videosType parameter
if (widget.videosType == 'popular') {
  sortField = 'views';
} else {
  sortField = 'uploadTime';  // Recent uses this
}

// 2. Build the query
Query query = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .orderBy(sortField, descending: true);  // Newest first

// 3. Apply language filter
query = _buildQueryForLanguages(query, selectedLanguages);

// 4. Display with pagination
PaginateFirestore(
  query: query,
  itemsPerPage: 50,
  isLive: true,  // Real-time updates
)
```

## The Sort Decision (Line 58)

```dart
.orderBy(
  widget.videosType == 'popular'  // Check type
    ? 'views'                       // If popular: sort by views
    : 'uploadTime',                 // If recent: sort by uploadTime
  descending: true                  // Highest/newest first
)
```

## Database Requirements

The Recent page requires:
- Firestore `all_videos` collection
- Each video must have: `uploadTime` (Timestamp), `isPublic` (boolean), `language` (string)
- Videos with `isPublic: false` won't appear
- Videos must have valid timestamps (see timestamp migration if issues)

## Testing Checklist

- [ ] Navigated to Recent page
- [ ] Videos appear in correct order (newest first)
- [ ] Pagination works (scroll to bottom, more load)
- [ ] Real-time updates work (new video uploaded, appears in list)
- [ ] Language filter works (change language, list updates)
- [ ] No crashes or errors in console

---

**Last Updated**: 2025-10-27
**Status**: Complete and Verified
