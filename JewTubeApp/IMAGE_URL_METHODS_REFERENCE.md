# JewTubePanel Image URL Methods - Complete Reference

## Overview

This document catalogs all methods responsible for generating image URLs across the JewTubePanel application.

---

## 1. PlatformVideo Model Image Methods

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformVideo.php`

### Method: getThumbnailUrl()
```php
/**
 * Get thumbnail URL - alias for getThumbNail() (compatibility method for views)
 */
public function getThumbnailUrl()
{
    return $this->getThumbNail();
}
```

**Database Field**: `thumbnail_url` (VARCHAR 512, nullable)

**Behavior**: 
- Returns database value directly
- NO fallback if NULL
- Works with: AWS S3/CloudFront, TorahAnytime, YouTube

**Usage in Views**:
```html
<img src="{{ $video->getThumbnailUrl() }}" />
```

**Issues**: 
- Empty string if field is NULL
- No conditional logic for multiple sources

---

### Method: getThumbNail()
```php
/**
 * Get thumbnail URL (compatibility method for views)
 */
public function getThumbNail()
{
    return $this->thumbnail_url;
}
```

**Just a direct accessor** - no logic applied

---

### Method: getChannelAvatarUrl()
```php
/**
 * Get channel avatar URL (compatibility method for views)
 */
public function getChannelAvatarUrl()
{
    return $this->channel ? $this->channel->profile_image_url : 
           'https://ui-avatars.com/api/?name=Channel&background=0D8ABC&color=fff';
}
```

**Database Field**: Related `platform_channels.profile_url`

**Behavior**:
- Checks if channel relationship exists
- **BUG**: References `profile_image_url` (doesn't exist)
- Should reference `profile_url`
- Fallback to UI Avatars if no channel

**Issues**:
- Property name is wrong
- Hardcoded "Channel" text in fallback
- No actual channel name in fallback URL

**Should Be**:
```php
public function getChannelAvatarUrl()
{
    if ($this->channel && $this->channel->profile_url) {
        return $this->channel->profile_url;
    }
    
    $channelName = $this->channel ? $this->channel->channel_name : 'Channel';
    return 'https://ui-avatars.com/api/?name=' . urlencode($channelName) . '&background=0D8ABC&color=fff';
}
```

---

### Method: getDuration()
```php
/**
 * Get video duration (compatibility method for views)
 */
public function getDuration()
{
    return $this->duration_ms;
}
```

**Database Field**: `duration_ms` (INT, nullable)

**Returns**: Milliseconds as integer

---

### Method: getFormattedDuration()
```php
/**
 * Get formatted duration (compatibility method for views)
 * Converts duration_ms to human-readable format (MM:SS or HH:MM:SS)
 */
public function getFormattedDuration()
{
    $milliseconds = $this->duration_ms ?? 0;
    $seconds = floor($milliseconds / 1000);

    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;

    if ($hours > 0) {
        return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
    }

    return sprintf('%d:%02d', $minutes, $secs);
}
```

**Format**: HH:MM:SS or MM:SS

**Used in**: Duration badge overlay on video thumbnail

---

## 2. PlatformChannel Model Image Methods

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformChannel.php`

### Method: getProfileImageUrl()
```php
/**
 * Get profile image URL (compatibility method for views)
 */
public function getProfileImageUrl()
{
    return $this->profile_url ?? 'https://ui-avatars.com/api/?name=' . 
           urlencode($this->channel_name) . '&background=0D8ABC&color=fff';
}
```

**Database Field**: `profile_url` (VARCHAR 512, nullable)

**Behavior**:
- Returns database value if not null
- Falls back to UI Avatars API
- Uses actual channel name in fallback

**Usage**: 
```php
$channel->getProfileImageUrl()  // Better than PlatformVideo method!
```

**Features**:
- Null-safe with proper fallback
- Dynamic channel name in fallback
- Handles both database URL and generated URL

---

### Method: getBannerUrl()
```php
/**
 * Get banner image URL (compatibility method for views)
 */
public function getBannerUrl()
{
    return $this->banner_url;
}
```

**Database Field**: `banner_url` (VARCHAR 512, nullable)

**Behavior**: Direct accessor, no fallback

---

## 3. Legacy Video Model Image Methods (Firebase)

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Video.php`

### Method: getThumbnailUrl()
```php
/**
 * Get thumbnail URL (handles different thumbnail sources)
 */
public function getThumbnailUrl()
{
    if ($this->thumbNail) {
        // Check if thumbnail is from TorahAnytime
        if (str_starts_with($this->thumbNail, 'https://ta-lectures')) {
            return $this->thumbNail;
        }
        // Check if thumbnail is from YouTube
        if (str_starts_with($this->thumbNail, 'https://i.ytimg.com')) {
            return $this->thumbNail;
        }
        // AWS S3/CloudFront thumbnail
        $parts = explode('/', $this->thumbNail);
        $thumbId = str_replace('.png', '', end($parts));
        return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $thumbId . '.png';
    } else {
        // Default thumbnail path
        return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $this->id . '.png';
    }
}
```

**Database Field**: `thumbNail` (Firebase Firestore)

**Behavior**:
- Smart source detection
- Handles external sources (TorahAnytime, YouTube)
- Falls back to CloudFront default
- Reconstructs URLs from parts

**Sources Handled**:
1. TorahAnytime: `https://ta-lectures...`
2. YouTube: `https://i.ytimg.com...`
3. AWS S3/CloudFront: Reconstructed from parts

**Fallback Logic**: 
- If empty: Generate default CloudFront path
- Pattern: `{baseUrl}/{channelID}/thumbnails/{videoID}.png`

---

### Method: getChannelAvatarUrl()
```php
/**
 * Get channel avatar URL
 */
public function getChannelAvatarUrl()
{
    if ($this->channelImage) {
        return $this->baseUrl . '/' . $this->channelID . '/avatar/' . 
               $this->channelID . '.png';
    }
    return 'https://ui-avatars.com/api/?name=' . 
           urlencode($this->channelName) . '&background=0D8ABC&color=fff';
}
```

**Database Field**: `channelImage` (Firebase Firestore)

**Behavior**:
- Constructs CloudFront URL if channel image flag is set
- Falls back to UI Avatars with actual channel name
- Uses channel ID for avatar path

**Path Pattern**: `{baseUrl}/{channelID}/avatar/{channelID}.png`

**Fallback**: UI Avatars with dynamic channel name

---

### Method: getVideoUrl()
```php
/**
 * Get video URL
 */
public function getVideoUrl()
{
    if ($this->videoURL) {
        // Check if video is from TorahAnytime
        if (str_starts_with($this->videoURL, 'https://ta-lectures')) {
            return $this->videoURL;
        }
    }
    return $this->baseUrl . '/' . $this->channelID . '/videos/' . $this->id . '.mp4';
}
```

**Database Field**: `videoURL` (Firebase Firestore)

**Behavior**:
- Handles external sources (TorahAnytime)
- Falls back to CloudFront default
- Assumes .mp4 format

---

## 4. Legacy Channel Model Image Methods (Firebase)

### Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Channel.php`

### Method: getChannelThumbnail()
```php
/**
 * Get channel thumbnail URL
 */
public function getChannelThumbnail()
{
    // If channel has an ID, construct CloudFront CDN URL
    if ($this->id) {
        return $this->baseUrl . '/' . $this->id . '/avatar/' . $this->id . '.png';
    }

    // Fallback to UI Avatars with channel name
    $channelName = $this->getChannelName();
    return 'https://ui-avatars.com/api/?name=' . 
           urlencode($channelName) . '&background=0D8ABC&color=fff';
}
```

**Path Pattern**: `{baseUrl}/{channelID}/avatar/{channelID}.png`

**Fallback**: UI Avatars with actual channel name

**Base URL**: `https://dpaskz9rj5m2w.cloudfront.net`

**Features**:
- Always generates a URL (no NULL)
- Uses actual channel name in fallback
- Primary: CloudFront CDN
- Secondary: UI Avatars API

---

### Method: getBannerImage()
```php
/**
 * Get banner image URL
 */
public function getBannerImage()
{
    // If channel has explicit banner field
    if ($this->channelBanner) {
        return $this->channelBanner;
    }

    // Construct CloudFront CDN URL if channel has ID
    if ($this->id) {
        return $this->baseUrl . '/' . $this->id . '/banner/' . $this->id . '.png';
    }

    return null;
}
```

**Path Pattern**: `{baseUrl}/{channelID}/banner/{channelID}.png`

**Behavior**:
- Uses explicit banner field if available
- Constructs CloudFront URL
- Returns NULL if no ID (rare case)

---

## 5. Image URL Summary Table

| Model/Method | Database Field | Returns | Fallback | Issues |
|---|---|---|---|---|
| **PlatformVideo::getThumbnailUrl()** | `thumbnail_url` | Direct value | NONE | Empty string if NULL |
| **PlatformVideo::getChannelAvatarUrl()** | `profile_url` (relation) | URL or fallback | UI Avatars | Wrong property name |
| **PlatformChannel::getProfileImageUrl()** | `profile_url` | URL or fallback | UI Avatars | None |
| **PlatformChannel::getBannerUrl()** | `banner_url` | Direct value | NONE | No fallback |
| **Video::getThumbnailUrl()** | `thumbNail` | URL or fallback | CloudFront | Good! |
| **Video::getChannelAvatarUrl()** | `channelImage` | URL or fallback | UI Avatars | Good! |
| **Video::getVideoUrl()** | `videoURL` | URL or fallback | CloudFront | Good! |
| **Channel::getChannelThumbnail()** | (none - constructed) | URL or fallback | UI Avatars | Good! |
| **Channel::getBannerImage()** | `banner_url` (or constructed) | URL or NULL | CloudFront | Can be NULL |

---

## 6. CloudFront Base URL

**Constant**: `https://dpaskz9rj5m2w.cloudfront.net`

**Used in**:
- Video.php: `protected $baseUrl`
- Channel.php: `protected $baseUrl`
- PlatformVideo: (missing!)
- PlatformChannel: (missing!)

**Note**: CloudFront is set up by both Firebase and Platform models but PlatformVideo lacks the constant.

---

## 7. UI Avatars API Fallback

**Service**: https://ui-avatars.com/api/

**Parameters**:
- `name` - User/channel name (required)
- `background` - Hex color code (e.g., `0D8ABC`, `dc2626`)
- `color` - Text color (e.g., `fff` for white)
- `size` - Pixel size (e.g., `128`)

**Example URLs**:
```
https://ui-avatars.com/api/?name=John+Doe&background=0D8ABC&color=fff
https://ui-avatars.com/api/?name=MyChannel&background=dc2626&color=fff&size=128
```

**Used as Fallback In**:
- PlatformVideo channel avatar
- PlatformChannel profile image
- Video channel avatar
- Channel thumbnail

---

## 8. Consistency Issues

### Naming Inconsistencies:
- `getChannelThumbnail()` vs `getChannelAvatarUrl()` - same thing, different names
- `getThumbnailUrl()` vs `getThumbNail()` - alias methods
- `profile_url` vs `profile_image_url` - column vs referenced property

### Database Column Naming:
- `thumbnail_url` (platform_videos) - clear
- `profile_url` (platform_channels) - could be clearer
- `banner_url` (platform_channels) - clear
- `video_url` (platform_videos) - clear

### Method Return Types:
- Some return NULL/empty string
- Some always return URL or fallback
- Inconsistent null handling

---

## 9. Recommended Standardization

### 1. Consistent Naming
```php
// Video images
->getThumbnailUrl()      // ✓ Current
->getVideoUrl()          // ✓ Current
->getChannelAvatarUrl()  // ✓ Current

// Channel images
->getProfileImageUrl()   // ✓ Current
->getBannerUrl()         // ✓ Current
```

### 2. Consistent Fallback Handling
```php
// Pattern: Return URL string, never NULL or empty
public function getThumbnailUrl(): string
public function getProfileImageUrl(): string
public function getChannelAvatarUrl(): string
```

### 3. Consistent Database Fields
- Always use `url` suffix for image URLs
- Always use nullable (null = no custom image)
- Always provide fallback logic in model

---

## 10. Testing Image URLs

```bash
# Test each method
$video = PlatformVideo::first();
echo $video->getThumbnailUrl();
echo $video->getChannelAvatarUrl();

$channel = PlatformChannel::first();
echo $channel->getProfileImageUrl();
echo $channel->getBannerUrl();
```

**Expected Behavior**:
- Always returns string (never null)
- Valid URL or fallback image
- No errors accessing properties

---

## Conclusion

The application has **two parallel image URL systems**:

1. **MySQL Platform Models** (newer, has bugs)
   - Missing fallbacks
   - Wrong property references
   - Needs fixes

2. **Firebase Models** (legacy, well-implemented)
   - Smart source detection
   - Good fallbacks
   - Should be reference implementation

**Recommendation**: Update PlatformVideo/PlatformChannel methods to match Firebase model patterns.

