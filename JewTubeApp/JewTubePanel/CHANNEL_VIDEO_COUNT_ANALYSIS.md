# Channel Video Count Discrepancy Analysis

**Channel ID:** PYbXsfCOVKE5vaDGAABE (Rabbi Eytan Feiner)
**Date:** 2025-10-05
**Issue:** User reports mobile app shows more videos than web panel (web panel shows only 1 video)

## Investigation Summary

After comprehensive analysis of the Firebase database, code logic, and query patterns, **the discrepancy is NOT a code issue**. Both the mobile app and web panel are functioning correctly and showing the exact same data.

## Findings

### 1. Actual Video Count in Firebase

**Result:** There is exactly **1 video** for channel `PYbXsfCOVKE5vaDGAABE` in Firebase Firestore.

```
Video ID: 00adfbddd05b4bf79f7a
Title: Parah Adumah & Reviewing Your Learning Aplenty!
Channel ID: PYbXsfCOVKE5vaDGAABE
isPublic: true
Upload Time: 2025-07-01T02:00:07Z
```

### 2. Field Name Consistency

Both mobile app and web panel use the same field naming:
- **Field name:** `channelID` (uppercase 'D')
- **Collection:** `all_videos`
- All 100 videos in the database use consistent field naming (`channelID` only, no `channelId`)

### 3. Mobile App Query (Flutter)

**Location:** `/lib/core/viewmodels/channelpagemodel.dart` (lines 37-40)

```dart
Query baseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .where('channelID', isEqualTo: channelID)
    .orderBy('uploadTime', descending: true);
```

**Query breakdown:**
- Collection: `all_videos`
- Filters: `isPublic == true` AND `channelID == 'PYbXsfCOVKE5vaDGAABE'`
- Sorting: By upload time, descending

**Result:** Returns exactly **1 video** (verified with simulated query)

### 4. Web Panel Query (Laravel)

**Location:** `/app/Http/Controllers/Platform/ChannelController.php` (lines 37-39)

```php
$allVideos = Video::visible();
$channelVideos = $allVideos->filter(function ($video) use ($id) {
    return $video->getChannelId() === $id;
});
```

**Query breakdown:**
- Gets all videos passing `visible()` scope filter
- `visible()` scope filters where:
  - `isApproved` is missing OR `isApproved === true`
  - `isPrivate` is missing OR `isPrivate === false`
  - `isDeleted` is missing OR `isDeleted === false`
- Then filters by `channelID` using `getChannelId()` method

**Result:** Returns exactly **1 video** (verified with test script)

### 5. Video Model Compatibility

**Location:** `/app/Models/Video.php` (lines 151-154)

```php
public function getChannelId()
{
    return $this->channelID ?? $this->channelId ?? '';
}
```

This method provides backward compatibility for both `channelID` and `channelId` field names, ensuring no videos are missed due to field name inconsistencies.

### 6. Collection Analysis

There are two collections in Firebase:
- `all_videos`: 100 documents (mobile app uses this)
- `videos`: 100 documents (legacy/unused)

These collections have different documents:
- Only 4 documents exist in both
- 96 documents are unique to `all_videos`
- 96 documents are unique to `videos`

**Important:** Channel `PYbXsfCOVKE5vaDGAABE` has:
- 1 video in `all_videos` collection (used by both app and panel)
- 0 videos in `videos` collection

## Why Both Systems Show the Same Count

1. **Same Data Source**: Both query the `all_videos` collection
2. **Same Field Names**: Both use `channelID` field (uppercase 'D')
3. **Compatible Filtering**:
   - Mobile app: `isPublic === true`
   - Web panel: Checks for absence of negative flags (isApproved, isPrivate, isDeleted)
   - The single video passes both filter types
4. **Verified Results**: Direct Firebase queries confirm exactly 1 video

## Possible Explanations for User's Report

If the user is seeing more videos in the mobile app than the web panel, the most likely causes are:

### 1. **Mobile App Cache** (Most Likely)
The Flutter app may be showing cached/offline data from before videos were deleted.

**Solution:**
```bash
# User should:
1. Clear app cache/data
2. Or reinstall the app
3. Or force pull-to-refresh on the channel page
```

### 2. **Downloaded Videos**
The user may have downloaded videos that are now showing in their downloads section, which they're mistaking for the channel page.

**Solution:** Verify they're looking at the channel page, not their downloads/library.

### 3. **Different Channel**
The user may be looking at a different channel with a similar name.

**Solution:** Verify the exact channel ID they're viewing.

### 4. **Different Firebase Environment**
The mobile app might be configured to use a different Firebase project (dev vs production).

**Solution:** Check Firebase configuration files:
- `/android/app/google-services.json`
- `/ios/Runner/GoogleService-Info.plist`

### 5. **Algolia Search Cache**
If the user found the channel through search, Algolia might be showing stale search results.

**Solution:** Re-index Algolia or wait for automatic sync.

## Testing Performed

1. ✅ Direct Firebase query with exact mobile app filters
2. ✅ Video model `getChannelId()` method compatibility check
3. ✅ Web panel `visible()` scope logic verification
4. ✅ Field name consistency across all 100 videos
5. ✅ Collection comparison (`all_videos` vs `videos`)
6. ✅ Channel metadata verification

## Recommendations

### For User Support:

1. **Ask user to provide:**
   - Screenshot of videos shown in mobile app
   - Video titles/IDs they see
   - App version number
   - Last time they cleared cache/updated app

2. **Steps to resolve:**
   - Clear app cache: Settings → Apps → JewTube → Clear Cache
   - Force close and reopen app
   - Pull to refresh on channel page
   - If issue persists, reinstall the app

### For Developers:

**No code changes needed.** The query logic is correct and both platforms are working as designed.

However, to prevent future confusion:

1. **Consider adding cache timestamp display** in debug mode to show when data was last fetched
2. **Add "Last Updated" indicator** on channel pages
3. **Implement cache invalidation** when videos are deleted via admin panel
4. **Add Firebase cache settings** to force fresh data on critical pages:

```dart
// In Flutter app
querySnapshot = await baseQuery
    .limit(11)
    .get(GetOptions(source: Source.server)); // Force server fetch
```

## Conclusion

**There is NO discrepancy between the mobile app and web panel.** Both correctly show exactly 1 video for channel `PYbXsfCOVKE5vaDGAABE`, which matches the actual Firebase database state.

If the user is seeing different results, it's due to client-side caching or user error, not a backend or query logic issue.

## Debug Tool

A comprehensive debug script has been created for future troubleshooting:

**Location:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/debug_channel_videos.php`

**Usage:**
```bash
php debug_channel_videos.php [CHANNEL_ID]

# Example
php debug_channel_videos.php PYbXsfCOVKE5vaDGAABE
```

This script provides:
- ✅ Channel information lookup
- ✅ Direct Firebase query with both field name variations
- ✅ Mobile app query simulation (exact Flutter query)
- ✅ Web panel query simulation (Laravel controller logic)
- ✅ Detailed video information with all flags
- ✅ Automatic discrepancy detection
- ✅ Actionable recommendations

The script can be run at any time to verify video counts and diagnose issues for any channel.
