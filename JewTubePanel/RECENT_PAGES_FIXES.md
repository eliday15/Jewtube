# Recent Pages Fixes - Summary

## Overview
Fixed two critical issues on the recent videos and recent channels pages:
1. Videos with corrupted/suspicious timestamps appearing on recent videos page
2. Channel video counts always showing 0 on recent channels page

## Changes Made

### 1. Enhanced Video Validation (`app/Models/Video.php`)

**Location**: `app/Models/Video.php` lines 221-278

**Method**: `isComplete()`

**Added Timestamp Validation**:
```php
// Validate upload time is reasonable
try {
    $uploadCarbon = $this->getUploadTimeCarbon();

    if ($uploadCarbon) {
        // Check if upload time is in the future
        if ($uploadCarbon->isFuture()) {
            return false;
        }

        // Check if upload time is before year 2000 (likely corrupted timestamp)
        if ($uploadCarbon->year < 2000) {
            return false;
        }

        // Check if upload time is less than 10 seconds ago (suspicious "0 seconds ago" videos)
        // This filters out videos with corrupted/invalid timestamps showing as "just now"
        if ($uploadCarbon->diffInSeconds(now()) < 10) {
            return false;
        }
    } else {
        return false;
    }
} catch (\Exception $e) {
    // If any error parsing the timestamp, consider it invalid
    return false;
}
```

**Filters Out**:
- Videos uploaded in the future
- Videos with timestamps before year 2000
- Videos showing "0 seconds ago" (less than 10 seconds old)
- Videos with unparseable timestamps

### 2. Fixed Channel Video Count (`app/Models/Channel.php`)

**Location**: `app/Models/Channel.php` lines 145-158

**Method**: `getVideoCount()`

**Previous Behavior**:
- Always returned cached `videosCount` field which was 0/null

**New Behavior**:
```php
public function getVideoCount()
{
    // Try to get from cached field first
    if (isset($this->videosCount) && $this->videosCount > 0) {
        return $this->videosCount;
    }

    // Count actual visible and complete videos for this channel
    $videos = Video::visible()->filter(function ($video) {
        return $video->getChannelId() === $this->id && $video->isComplete();
    });

    return $videos->count();
}
```

**Now**:
- Falls back to cached field if available and > 0
- Otherwise, counts actual visible and complete videos for the channel
- Uses the enhanced `isComplete()` validation

## Testing Results

### Before Fixes:
- 3 videos from "Merry Christmas" channel showing "0 seconds ago" were appearing
- All channel cards showed "0 videos"

### After Fixes:
- Videos with suspicious timestamps are now filtered out
- Channels show actual video counts: 45, 13, 67, etc.

## Files Modified

1. **app/Models/Video.php**
   - Enhanced `isComplete()` method with timestamp validation

2. **app/Models/Channel.php**
   - Fixed `getVideoCount()` to actually count videos

## Cache Cleared

Ran `php artisan cache:clear` to ensure new validation logic is applied immediately.

## Additional Notes

The 10-second threshold for filtering "just uploaded" videos was chosen to catch corrupted timestamps that appear as "0 seconds ago" while still allowing genuinely new videos (which would show actual second counts like "15 seconds ago", "30 seconds ago", etc.).

If legitimate videos uploaded within the last 10 seconds need to appear immediately, this threshold can be adjusted or removed, but it effectively filters out the corrupted timestamp issue observed in the "Merry Christmas" channel videos.
