# Video Count Discrepancy - Quick Reference Guide

## Problem
User reports seeing different video counts between mobile app and web panel for a channel.

## Quick Diagnosis

Run the debug script:
```bash
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel
php debug_channel_videos.php [CHANNEL_ID]
```

## What to Check

### 1. Are counts actually different in the code?
✅ **If debug script shows "CONSISTENT"**: No code issue, it's a client-side problem
❌ **If debug script shows "DISCREPANCY"**: There's a real code/data issue

### 2. Common Causes (No Code Issue)

#### Mobile App Cache
**Symptoms:** User sees old/deleted videos
**Solution:**
```
1. Clear app cache: Settings → Apps → JewTube → Clear Cache
2. Force close and reopen app
3. Pull to refresh on channel page
4. Reinstall app if needed
```

#### Downloaded Videos
**Symptoms:** User confuses downloads with channel videos
**Solution:** Verify they're on channel page, not downloads/library section

#### Wrong Channel
**Symptoms:** User looking at similar channel name
**Solution:** Verify exact channel ID user is viewing

#### Different Firebase Environment
**Symptoms:** Dev vs production data mismatch
**Solution:** Check Firebase config files match production

### 3. Actual Code Issues (Rare)

#### Field Name Inconsistency
**Check:** Do videos use `channelID` vs `channelId`?
**Fix:** The `getChannelId()` method handles both

#### Wrong Collection
**Check:** Are app and panel querying different collections?
**Current:** Both use `all_videos` (verified in code)

#### Filter Logic Mismatch
**Mobile app filter:**
```dart
.where('isPublic', isEqualTo: true)
.where('channelID', isEqualTo: channelID)
```

**Web panel filter:**
```php
Video::visible()->filter(channelId == id)
// visible() checks: !isApproved || isApproved==true
//                   !isPrivate || isPrivate==false
//                   !isDeleted || isDeleted==false
```

## File Locations

### Mobile App
- Query logic: `/jewtubefiestore-abdullah_work/lib/core/viewmodels/channelpagemodel.dart`
- Collection ref: `/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart`

### Web Panel
- Controller: `/JewTubePanel/app/Http/Controllers/Platform/ChannelController.php`
- Video model: `/JewTubePanel/app/Models/Video.php`
- Visible scope: `/JewTubePanel/app/Models/Base/FirebaseModel.php` (line 115)

### Debug Tools
- Main debugger: `/JewTubePanel/debug_channel_videos.php`
- Analysis doc: `/JewTubePanel/CHANNEL_VIDEO_COUNT_ANALYSIS.md`

## Key Code Sections

### Mobile App Query (Flutter)
```dart
// lib/core/viewmodels/channelpagemodel.dart:37-40
Query baseQuery = FirebasePath.allVideosC
    .where('isPublic', isEqualTo: true)
    .where('channelID', isEqualTo: channelID)
    .orderBy('uploadTime', descending: true);
```

### Web Panel Query (Laravel)
```php
// app/Http/Controllers/Platform/ChannelController.php:37-39
$allVideos = Video::visible();
$channelVideos = $allVideos->filter(function ($video) use ($id) {
    return $video->getChannelId() === $id;
});
```

### Video Model Field Compatibility
```php
// app/Models/Video.php:151-154
public function getChannelId()
{
    return $this->channelID ?? $this->channelId ?? '';
}
```

## User Support Response Template

```
Hi [User],

I've checked the database for channel [CHANNEL_NAME] (ID: [CHANNEL_ID]).

Our system shows exactly [X] video(s) for this channel, which matches
what you should see in both the mobile app and web panel.

If you're seeing different numbers in the app, this is likely due to
cached data. Please try:

1. Close the app completely and reopen it
2. Pull down to refresh on the channel page
3. If that doesn't work, go to your phone Settings → Apps → JewTube
   → Clear Cache
4. As a last resort, reinstall the app

This will force the app to fetch fresh data from the server.

If the issue persists after these steps, please send us:
- A screenshot of what you're seeing in the app
- The exact channel name you're looking at
- Your app version number (found in Settings → About)

Thanks!
```

## Prevention Tips

1. **Add cache indicators** to show when data was last synced
2. **Add "Last Updated" timestamp** on channel pages
3. **Implement cache invalidation** when admin deletes videos
4. **Force server fetch** on critical pages:
```dart
querySnapshot = await baseQuery
    .get(GetOptions(source: Source.server));
```

## Last Verified
- Date: 2025-10-05
- Channel: PYbXsfCOVKE5vaDGAABE (Rabbi Eytan Feiner)
- Result: ✅ CONSISTENT - Both show 1 video
- Database count: 1 video
- Field naming: All videos use `channelID` (uppercase D)
