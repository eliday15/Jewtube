# Image URL Management - Quick Reference

## Critical Bug to Fix First

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformVideo.php`
**Line:** 126
**Issue:** Property name mismatch

**Current (BROKEN):**
```php
public function getChannelAvatarUrl()
{
    return $this->channel ? $this->channel->profile_image_url : 
           'https://ui-avatars.com/api/?name=Channel&background=0D8ABC&color=fff';
}
```

**Should be:**
```php
public function getChannelAvatarUrl()
{
    return $this->channel ? $this->channel->profile_url : 
           'https://ui-avatars.com/api/?name=' . urlencode($this->getChannelName()) . '&background=0D8ABC&color=fff';
}
```

---

## How Image URLs Flow Through the System

### Path 1: PlatformVideo (MySQL) → View
```
UploadController stores: "channelId/thumbnails/videoId.png" (relative path)
    ↓
getThumbnailUrl() returns: Same relative path
    ↓
<img src="channelId/thumbnails/videoId.png"> BROKEN!
```

### Path 2: Video (Firebase) → View
```
Stored: "https://i.ytimg.com/..." or FireStore path
    ↓
getThumbnailUrl() constructs: "https://dpaskz9rj5m2w.cloudfront.net/channelID/thumbnails/videoID.png"
    ↓
<img src="https://dpaskz9rj5m2w.cloudfront.net/..."> WORKS!
```

### Path 3: PlatformChannel (MySQL) → View
```
Stored: Full S3 URL or NULL
    ↓
getProfileImageUrl() returns: URL or ui-avatars.com fallback
    ↓
<img src="https://..."> Works if URL exists, falls back otherwise
```

### Path 4: Channel (Firebase) → View
```
Ignores stored profileurl field
    ↓
getChannelThumbnail() constructs: "https://dpaskz9rj5m2w.cloudfront.net/channelID/avatar/channelID.png"
    ↓
<img src="https://..."> ALWAYS works, has ui-avatars fallback
```

---

## Model Methods Reference

### PlatformVideo (MySQL)
| Method | Returns | Issues |
|--------|---------|--------|
| `getThumbnailUrl()` | `thumbnail_url` field | Relative path (BROKEN) |
| `getChannelAvatarUrl()` | $channel->profile_image_url | Property doesn't exist! |
| `getTitle()` | video_title field | OK |
| `getFormattedDuration()` | Human format HH:MM:SS | OK |

### Video (Firebase)
| Method | Returns | Notes |
|--------|---------|-------|
| `getThumbnailUrl()` | CloudFront URL | Handles YT, TA, S3 sources |
| `getChannelAvatarUrl()` | CloudFront URL | Constructs from channelID |
| `getFormattedDuration()` | Human format | OK |

### PlatformChannel (MySQL)
| Method | Returns | Issues |
|--------|---------|--------|
| `getProfileImageUrl()` | profile_url OR ui-avatars | OK (but not called) |
| `getChannelName()` | channel_name field | OK |
| `getSubscriberCount()` | subscriber_count + fake_subscribers | OK |

### Channel (Firebase)
| Method | Returns | Notes |
|--------|---------|-------|
| `getChannelThumbnail()` | CloudFront URL | Ignores stored profileurl |
| `getChannelName()` | channelname field | OK |
| `getSubscriberCount()` | Calculated from arrays + fake | OK |

---

## View Usage Patterns

### Video List (video-list.blade.php)
```blade
<!-- Works with Firebase Video, BROKEN with PlatformVideo -->
<img src="{{ $video->getThumbnailUrl() }}">

<!-- BROKEN due to property name bug -->
<img src="{{ $video->getChannelAvatarUrl() }}">
```

### Channel Page (channel.blade.php)
```blade
<!-- Works - returns valid CloudFront URL -->
<img src="{{ $channel->getChannelThumbnail() }}">
```

### Channel List (channel-list.blade.php)
```blade
<!-- Works but has onerror fallback -->
<img src="{{ $channel->getChannelThumbnail() }}"
     onerror="this.src='https://ui-avatars.com/api/?name=...'">
```

---

## Database Storage Comparison

| Model | Field | Stored Format |
|-------|-------|----------------|
| PlatformVideo | thumbnail_url | Relative path (BAD) |
| Video | thumbNail | Raw URL or path |
| PlatformChannel | profile_url | Full S3 URL or NULL |
| Channel | profileurl | Full URL or NULL |

---

## Hard-coded CloudFront URL

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Video.php` (line 10)
**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Channel.php` (line 10)

```php
protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
```

Constructed URLs:
```
https://dpaskz9rj5m2w.cloudfront.net/{channelID}/thumbnails/{videoID}.png
https://dpaskz9rj5m2w.cloudfront.net/{channelID}/avatar/{channelID}.png
```

---

## Placeholder URLs

### Firebase Models (Video & Channel)
```
https://ui-avatars.com/api/?name={name}&background=0D8ABC&color=fff
```
- Background: 0D8ABC (blue)
- No size specified

### MySQL Models (PlatformVideo)
```
https://ui-avatars.com/api/?name=Channel&background=0D8ABC&color=fff
```
- Generic "Channel" name (BUG!)
- Same blue background

### Views (channel-list.blade.php)
```
https://ui-avatars.com/api/?name={name}&background=dc2626&color=fff&size=128
```
- Background: dc2626 (red)
- Size: 128px

**Issue:** Inconsistent styling across views!

---

## S3 Configuration

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/config/filesystems.php`

Two S3 disks configured:
- `s3` → `AWS_URL` config
- `s3_videos` → `AWS_VIDEOS_CUSTOM_URL` config

But `S3Service` and `UploadController` only use primary `s3` disk.

---

## Upload Process Issue

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/UploadController.php`

```php
$thumbnailUrl = $this->s3Service->uploadFile($thumbnailFile, $thumbnailPath, 'image/png');
// Returns: "https://s3.amazonaws.com/bucket/channelId/thumbnails/videoId.png"

// Then strips the URL:
'thumbnail_url' => $thumbnailUrl ? 
    str_replace(config('filesystems.disks.s3.url'), '', $thumbnailUrl) : null
// Result: "channelId/thumbnails/videoId.png" (relative path stored)

// View tries to use it:
<img src="channelId/thumbnails/videoId.png"> <!-- BROKEN! -->
```

**Fix:** Either:
1. Store full URL (remove str_replace), OR
2. Store path and prepend CloudFront URL in model method

---

## Fallback Chain Comparison

### Firebase (Robust)
1. If YT URL → use as-is
2. If TA URL → use as-is
3. If S3 path → construct CloudFront URL
4. If empty → construct default CloudFront URL
5. **Result:** Always has valid URL

### MySQL (Fragile)
1. If thumbnail_url exists → use as-is
2. Otherwise → NULL
3. **Result:** Can be broken relative path or NULL

---

## What Works / What's Broken

### Works
- Firebase Video.getThumbnailUrl() ✅
- Firebase Channel.getChannelThumbnail() ✅
- PlatformChannel.getProfileImageUrl() (if URL stored) ✅
- All video duration/view/title methods ✅

### Broken / Unreliable
- PlatformVideo.getThumbnailUrl() ❌ (relative paths)
- PlatformVideo.getChannelAvatarUrl() ❌ (property bug)
- Channel avatar display in PlatformVideo ❌ (shows generic placeholder)
- Video thumbnails in PlatformVideo ❌ (404 errors)

---

## Action Items for Developer

1. **Immediate (Today)**
   - Fix property name in PlatformVideo line 126
   - Test channel avatars in video cards

2. **This Sprint**
   - Change PlatformVideo upload to store full URLs or prepend CloudFront base URL in getter
   - Add CloudFront fallback to PlatformVideo.getThumbnailUrl()
   - Standardize placeholder URLs (use ui-avatars.com everywhere with consistent params)

3. **Future Refactor**
   - Create ImageUrlService to consolidate all URL logic
   - Add thumbnail validation/generation on upload
   - Migrate to consistent URL storage pattern

