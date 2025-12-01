# Firebase URL Handling Solution Pattern

## Overview

The Firebase models (`Video` and `Channel`) use a sophisticated URL construction pattern that intelligently handles multiple image sources and gracefully falls back when data is missing. This document shows the exact pattern that makes them work.

---

## Pattern 1: Video Thumbnail URL Construction

### The Working Firebase Pattern

```php
public function getThumbnailUrl()
{
    // LEVEL 1: Check if thumbnail data exists
    if ($this->thumbNail) {
        
        // LEVEL 2A: Check if it's from TorahAnytime (external source)
        if (str_starts_with($this->thumbNail, 'https://ta-lectures')) {
            return $this->thumbNail;  // Return external URL as-is
        }
        
        // LEVEL 2B: Check if it's from YouTube (external source)
        if (str_starts_with($this->thumbNail, 'https://i.ytimg.com')) {
            return $this->thumbNail;  // Return external URL as-is
        }
        
        // LEVEL 2C: It's a CloudFront URL - extract and reconstruct
        $parts = explode('/', $this->thumbNail);                        // Split path
        $thumbId = str_replace('.png', '', end($parts));                // Get filename
        return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $thumbId . '.png';
        
    } else {
        // LEVEL 3: No thumbnail data, construct from video ID
        return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $this->id . '.png';
    }
}
```

### Why This Works

| Level | Condition | Action | Reason |
|-------|-----------|--------|--------|
| 1 | `$this->thumbNail` exists | Proceed to Level 2 | Check if we have any thumbnail data |
| 2A | Starts with `https://ta-lectures` | Return as-is | TorahAnytime videos have their own CDN |
| 2B | Starts with `https://i.ytimg.com` | Return as-is | YouTube videos have their own CDN |
| 2C | CloudFront path | Extract ID and reconstruct | Intelligently rebuild CloudFront URL |
| 3 | No thumbnail field | Construct from video ID | Fallback using video's unique ID |

### Key Features

1. **Source Aware**: Detects where image really comes from
2. **Intelligent Fallback**: Can construct URL with minimal data
3. **ID-Based Reconstruction**: Uses video ID as last resort
4. **Never Returns Placeholder**: Always attempts to construct a valid URL

---

## Pattern 2: Channel Avatar URL Construction

### The Working Firebase Pattern

```php
public function getChannelThumbnail()
{
    // LEVEL 1: Check if channel has an ID
    if ($this->id) {
        // LEVEL 2: Construct CloudFront URL directly from channel ID
        return $this->baseUrl . '/' . $this->id . '/avatar/' . $this->id . '.png';
    }
    
    // LEVEL 3: No ID, fallback to generated avatar
    $channelName = $this->getChannelName();
    return 'https://ui-avatars.com/api/?name=' . urlencode($channelName) . '&background=0D8ABC&color=fff';
}
```

### Why This Works

| Level | Condition | Action | Reason |
|-------|-----------|--------|--------|
| 1 | Channel ID exists | Proceed to Level 2 | Verify channel has an identifier |
| 2 | ID-based construction | Build CloudFront URL | Assume avatar is stored at standard path |
| 3 | No ID | Generate via API | Last resort uses channel name |

### Key Features

1. **ID-First**: Assumes CloudFront URL path from channel ID
2. **Standard Structure**: Knows the exact CloudFront path pattern
3. **Graceful Degradation**: Falls back to generated avatar

---

## Pattern 3: The Centralized Domain Property

### Critical Element

```php
class Video extends FirebaseModel
{
    protected $collection = 'all_videos';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';  // <-- CRITICAL
    
    // ... methods use $this->baseUrl instead of hardcoding
}

class Channel extends FirebaseModel
{
    protected $collection = 'channels';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';  // <-- SAME DOMAIN
    
    // ... methods use $this->baseUrl instead of hardcoding
}
```

### Why This Matters

1. **Single Source of Truth**: Change domain in one place
2. **DRY Principle**: Avoid duplication across methods
3. **Configuration Friendly**: Easy to switch domains in production/testing
4. **Consistency**: All models use same domain

---

## Pattern 4: Video URL Construction (Video Playback)

### The Working Firebase Pattern

```php
public function getVideoUrl()
{
    if ($this->videoURL) {
        // Check if video is from TorahAnytime
        if (str_starts_with($this->videoURL, 'https://ta-lectures')) {
            return $this->videoURL;  // Return TorahAnytime URL as-is
        }
    }
    // Default to CloudFront
    return $this->baseUrl . '/' . $this->channelID . '/videos/' . $this->id . '.mp4';
}
```

### Key Insight

**Applies same pattern as thumbnail**:
- Check for external source
- Fall back to CloudFront path construction

---

## Pattern 5: Channel Avatar URL via Video (Related Video Card)

### The Working Firebase Pattern

```php
public function getChannelAvatarUrl()
{
    if ($this->channelImage) {
        // Channel has an image field
        return $this->baseUrl . '/' . $this->channelID . '/avatar/' . $this->channelID . '.png';
    }
    
    // Fallback to UI Avatars
    return 'https://ui-avatars.com/api/?name=' . urlencode($this->channelName) . '&background=0D8ABC&color=fff';
}
```

### Key Insight

Checks for existence of field, then constructs from channel ID rather than trusting the stored value.

---

## The Complete CloudFront URL Structure

### Video Files
```
{baseUrl}/{channelID}/videos/{videoID}.mp4
Example: https://dpaskz9rj5m2w.cloudfront.net/ch123abc/videos/vid456xyz.mp4
```

### Thumbnails
```
{baseUrl}/{channelID}/thumbnails/{videoID}.png
Example: https://dpaskz9rj5m2w.cloudfront.net/ch123abc/thumbnails/vid456xyz.png
```

### Channel Avatar
```
{baseUrl}/{channelID}/avatar/{channelID}.png
Example: https://dpaskz9rj5m2w.cloudfront.net/ch123abc/avatar/ch123abc.png
```

### Channel Banner
```
{baseUrl}/{channelID}/banner/{channelID}.png
Example: https://dpaskz9rj5m2w.cloudfront.net/ch123abc/banner/ch123abc.png
```

---

## Critical Success Factors

### 1. Source Detection
```php
// Before constructing, check if it's from external source
if (str_starts_with($url, 'https://ta-lectures')) { return $url; }
if (str_starts_with($url, 'https://i.ytimg.com')) { return $url; }
// Otherwise construct
```

### 2. Intelligent Fallback
```php
// Don't immediately return placeholder
// Try to construct from available IDs first
if ($this->videoID) {
    return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $this->videoID . '.png';
}
```

### 3. Centralized Domain
```php
// Use property, not hardcoded strings
protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
return $this->baseUrl . '/...';  // Not hardcoded URL
```

### 4. Standard Path Structure
```php
// Assume known structure
// {baseUrl}/{channelID}/{folder}/{fileID}.{ext}
// Video folder: /videos/
// Thumbnail folder: /thumbnails/
// Avatar folder: /avatar/
// Banner folder: /banner/
```

---

## Summary: Why Firebase Works

1. **Multi-Level Approach**: Multiple fallback levels instead of one
2. **Intelligent Detection**: Recognizes source and routes accordingly
3. **ID-Based Construction**: Can build URLs from minimal data
4. **Centralized Configuration**: Single `$baseUrl` property
5. **Never Quick to Fail**: Exhausts ID-based construction before placeholder
6. **Assumption-Driven**: Assumes CloudFront is the default storage
7. **Aggressive Fallback**: Tries to construct at every level

## To Apply This Pattern

Use these exact methods from Firebase models as templates:
- `Video::getThumbnailUrl()` (lines 57-76)
- `Video::getChannelAvatarUrl()` (lines 95-101)
- `Video::getVideoUrl()` (lines 81-90)
- `Channel::getChannelThumbnail()` (lines 107-117)
- `Channel::getBannerImage()` (lines 179-192)

Adapt these patterns to MySQL models by:
1. Adding `protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net'`
2. Implementing multi-level source detection
3. Using intelligent ID-based fallback before placeholders
4. Following the exact CloudFront path structure
