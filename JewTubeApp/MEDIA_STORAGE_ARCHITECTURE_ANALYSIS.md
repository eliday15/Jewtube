# JewTube Media Storage Architecture Analysis

## Executive Summary

JewTube uses a sophisticated hybrid media storage architecture with three distinct sources:
1. **AWS S3 + CloudFront CDN** - Primary storage for platform-uploaded videos and thumbnails
2. **YouTube API** - Direct links to YouTube thumbnails and metadata
3. **TorahAnytime API** - Direct links to external lecture videos, audio, and thumbnails

All media is served through a single CloudFront distribution (`https://dpaskz9rj5m2w.cloudfront.net`) for S3-hosted content, while external sources (YouTube, TorahAnytime) are referenced directly via their original URLs.

---

## Part 1: Storage Infrastructure

### AWS Configuration

**File:** `/JewTubePanel/config/filesystems.php`

```php
's3_videos' => [
    'driver' => 's3',
    'key' => env('AWS_VIDEOS_ACCESS_KEY_ID'),
    'secret' => env('AWS_VIDEOS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_VIDEOS_DEFAULT_REGION'),
    'bucket' => env('AWS_VIDEOS_BUCKET'),
    'url' => env('AWS_VIDEOS_CUSTOM_URL'), // CloudFront CDN URL
    'endpoint' => env('AWS_VIDEOS_ENDPOINT'),
    'use_path_style_endpoint' => env('AWS_VIDEOS_USE_PATH_STYLE_ENDPOINT', false),
    'throw' => true,
],
```

**CloudFront Base URL (hardcoded in models):**
```
https://dpaskz9rj5m2w.cloudfront.net
```

### S3 Bucket Structure

All files follow this pattern on S3:

```
s3-bucket/
├── {channel_id}/
│   ├── videos/
│   │   └── {video_id}.mp4 (or {video_id}.m3u8 for HLS)
│   ├── thumbnails/
│   │   └── {video_id}.png
│   ├── avatar/
│   │   └── {channel_id}.png
│   └── banner/
│       └── {channel_id}.png
```

**CloudFront URL Construction Example:**
- Video: `https://dpaskz9rj5m2w.cloudfront.net/{channel_id}/videos/{video_id}.mp4`
- Thumbnail: `https://dpaskz9rj5m2w.cloudfront.net/{channel_id}/thumbnails/{video_id}.png`
- Avatar: `https://dpaskz9rj5m2w.cloudfront.net/{channel_id}/avatar/{channel_id}.png`

---

## Part 2: Video Sources & URL Patterns

### Source 1: Manual Uploads (User-Generated Content)

**Upload Controller:** `/JewTubePanel/app/Http/Controllers/Platform/UploadController.php`

#### How URLs are Stored
```php
// Video uploaded to S3 with S3Service
$videoUrl = $this->s3Service->uploadFile($videoFile, $videoPath, 'video/mp4');
// S3Service returns full CloudFront URL
return $this->baseUrl . '/' . $destination; // e.g., full URL with domain

// Stored in database with full URL
PlatformVideo::create([
    'video_url' => $videoUrl,  // Full URL like: https://dpaskz9rj5m2w.cloudfront.net/channel_id/videos/video_id.mp4
    'thumbnail_url' => $thumbnailUrl, // Full URL
]);
```

**Storage Path Format:**
```
{channel_id}/videos/{uuid}.mp4
{channel_id}/thumbnails/{uuid}.png
```

---

### Source 2: YouTube Videos

**Fetch Command:** `/JewTubePanel/app/Console/Commands/YoutubeFetchLatest.php`

#### How URLs are Stored

**Thumbnails:** Stored as **direct YouTube links** (not on S3)
```php
'thumbNail' => $yt['snippet']['thumbnails']['high']['url'] ?? '',
// Example: https://i.ytimg.com/vi/VIDEO_ID/maxresdefault.jpg
```

**Videos:** Videos are **downloaded and re-uploaded to S3** via `uploadToS3()` method
```php
protected function uploadToS3(string $filePath, string $docID, string $channelID, string $fileType): ?string
{
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);
    $filename = $docID . '.' . strtolower($extension);
    $destination = $channelID . '/' . $this->fileTypeToString($fileType) . '/' . $filename;
    // $destination example: "6CnTy00NyELhySLv8NMc/videos/firestore-video-id.mp4"
    
    $disk = Storage::disk('s3_videos');
    $result = $disk->put($destination, $stream);
    
    $baseUrl = config('filesystems.disks.s3_videos.custom_url');
    return $result ? "$baseUrl/$destination" : null;
    // Returns: https://dpaskz9rj5m2w.cloudfront.net/6CnTy00NyELhySLv8NMc/videos/firestore-video-id.mp4
}

private function fileTypeToString(string $fileType): string
{
    return match ($fileType) {
        'mp4' => 'videos',
        default => 'files',
    };
}
```

**Firestore Storage:**
```php
$videoData = [
    'videoURL' => $s3Url,  // CloudFront URL: https://dpaskz9rj5m2w.cloudfront.net/...
    'thumbNail' => $yt['snippet']['thumbnails']['high']['url'],  // YouTube direct link
    'youtube_video_id' => $videoId,
];
$this->firestoreService->setDocument('all_videos', $id, $videoData);
```

**YouTube Channel Mappings in Code:**
```php
$youtubeChannels = [
    'UCgApn8_gjpkBGfoL1IUlo4Q' => '6CnTy00NyELhySLv8NMc', // Hidabroot (English)
    'UCWST0XCpm732TKZbAp8vE2Q' => 'vpiJmYrtC0OncgIPKZKE', // הלויין של מרן
    'UCca-blTOzoIcD3ZsI1hNubQ' => 'XbRd1gYSqIRBBVj5tr5N', // Rab Yonatan Galed
    // ... 22 more YouTube channels
];
```

---

### Source 3: TorahAnytime Lectures

**Fetch Command:** `/JewTubePanel/app/Console/Commands/TorahAnytimeFetchLatest.php`

#### How URLs are Stored

**Videos/Audio:** Stored as **direct TorahAnytime links** (NOT downloaded or re-uploaded to S3)
```php
$data = [
    'videoURL' => !empty($lecture['video_url']) ? $lecture['video_url'] : null,
    // Example: https://ta-lectures.cloud.storage.google.com/...
    'audioURL' => !empty($lecture['audio_url']) ? $lecture['audio_url'] : null,
    'thumbNail' => !empty($lecture['thumbnail_url']) ? $lecture['thumbnail_url'] : null,
    // Example: https://ta-lectures.cloud.storage.google.com/...
    'ta' => true,  // Flagged as TorahAnytime content
    'ta_lecture_id' => (string)$lectureId,
];
```

**Key Difference:** Unlike YouTube videos which are downloaded and re-hosted on S3, TorahAnytime content is kept as external links. This is a **significant architectural difference**.

**Why This Matters:**
- TorahAnytime URLs are stored in Firestore as-is
- No S3 storage overhead for TorahAnytime content
- Direct streaming from TorahAnytime servers
- Possible single point of failure if TorahAnytime removes content

---

## Part 3: URL Construction in Models

### Firebase Video Model

**File:** `/JewTubePanel/app/Models/Video.php`

```php
class Video extends FirebaseModel
{
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
    
    public function getThumbnailUrl()
    {
        if ($this->thumbNail) {
            // TorahAnytime thumbnail
            if (str_starts_with($this->thumbNail, 'https://ta-lectures')) {
                return $this->thumbNail; // Direct link, no modification
            }
            // YouTube thumbnail
            if (str_starts_with($this->thumbNail, 'https://i.ytimg.com')) {
                return $this->thumbNail; // Direct link, no modification
            }
            // AWS S3/CloudFront thumbnail (reconstructed)
            $parts = explode('/', $this->thumbNail);
            $thumbId = str_replace('.png', '', end($parts));
            return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $thumbId . '.png';
        } else {
            // Fallback: construct default path
            return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $this->id . '.png';
        }
    }
    
    public function getVideoUrl()
    {
        if ($this->videoURL) {
            // TorahAnytime video/audio
            if (str_starts_with($this->videoURL, 'https://ta-lectures')) {
                return $this->videoURL; // Direct link, no modification
            }
        }
        // Fallback: construct default S3 path
        return $this->baseUrl . '/' . $this->channelID . '/videos/' . $this->id . '.mp4';
    }
}
```

### MySQL Video Model

**File:** `/JewTubePanel/app/Models/PlatformVideo.php`

```php
class PlatformVideo extends Model
{
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
    
    public function getThumbNail()
    {
        if ($this->thumbnail_url) {
            // TorahAnytime thumbnail
            if (str_starts_with($this->thumbnail_url, 'https://ta-lectures')) {
                return $this->thumbnail_url;
            }
            // YouTube thumbnail
            if (str_starts_with($this->thumbnail_url, 'https://i.ytimg.com')) {
                return $this->thumbnail_url;
            }
            // Convert old S3 URLs to CloudFront
            if (str_contains($this->thumbnail_url, '.s3-us-west-2.amazonaws.com') ||
                str_contains($this->thumbnail_url, '.s3.us-west-2.amazonaws.com')) {
                $path = preg_replace('#^https?://[^/]+/(.+)$#', '$1', $this->thumbnail_url);
                return $this->baseUrl . '/' . $path;
            }
            // Already full CloudFront URL
            if (str_starts_with($this->thumbnail_url, 'https://')) {
                return $this->thumbnail_url;
            }
            // Construct from path
            $parts = explode('/', $this->thumbnail_url);
            $thumbId = str_replace('.png', '', end($parts));
            return $this->baseUrl . '/' . $this->channel_id . '/thumbnails/' . $thumbId . '.png';
        } else {
            // Default path from video ID
            $videoId = $this->firebase_id ?? $this->id;
            return $this->baseUrl . '/' . $this->channel_id . '/thumbnails/' . $videoId . '.png';
        }
    }
}
```

---

## Part 4: Channel Avatar URL Construction

### Firebase Channel Model

**File:** `/JewTubePanel/app/Models/Channel.php`

```php
public function getChannelThumbnail()
{
    if ($this->id) {
        return $this->baseUrl . '/' . $this->id . '/avatar/' . $this->id . '.png';
    }
    return 'https://ui-avatars.com/api/?name=' . urlencode($this->getChannelName()) . '&background=0D8ABC&color=fff';
}
```

**Expected Path on S3:**
```
{channel_id}/avatar/{channel_id}.png
```

### MySQL Channel Model

**File:** `/JewTubePanel/app/Models/PlatformChannel.php`

```php
public function getProfileImageUrl()
{
    if (!empty($this->profile_url) && str_starts_with($this->profile_url, 'http')) {
        // Convert old S3 URLs to CloudFront
        if (str_contains($this->profile_url, '.s3-us-west-2.amazonaws.com')) {
            $path = preg_replace('#^https?://[^/]+/(.+)$#', '$1', $this->profile_url);
            return $this->baseUrl . '/' . $path;
        }
        return $this->profile_url;
    }
    
    // Construct CloudFront URL
    if ($this->id || $this->firebase_id) {
        $channelId = $this->firebase_id ?? $this->id;
        return $this->baseUrl . '/' . $channelId . '/avatar/' . $channelId . '.png';
    }
    
    return 'https://ui-avatars.com/api/?name=' . urlencode($this->channel_name ?? 'Channel');
}
```

---

## Part 5: URL Storage Patterns

### Pattern 1: Full URLs Stored in Database (YouTube/TorahAnytime)

**Example for YouTube Video:**
```
thumbnailUrl: https://i.ytimg.com/vi/dQw4w9WgXcQ/maxresdefault.jpg
videoUrl: https://dpaskz9rj5m2w.cloudfront.net/6CnTy00NyELhySLv8NMc/videos/firestore-id-abc123.mp4
```

**Example for TorahAnytime Lecture:**
```
thumbnailUrl: https://ta-lectures.cloud.storage.google.com/thumbs/abc123.jpg
videoUrl: https://ta-lectures.cloud.storage.google.com/videos/abc123.mp4
audioUrl: https://ta-lectures.cloud.storage.google.com/audio/abc123.m4a
```

### Pattern 2: Full URLs Constructed at Runtime (S3 Fallbacks)

When `video_url` is `null` or incomplete path:
```php
// Fallback in Video model
return $this->baseUrl . '/' . $this->channelID . '/videos/' . $this->id . '.mp4';
// Result: https://dpaskz9rj5m2w.cloudfront.net/channel_id/videos/video_id.mp4

// Fallback in PlatformVideo model
$videoId = $this->firebase_id ?? $this->id;
return $this->baseUrl . '/' . $this->channel_id . '/videos/' . $videoId . '.m3u8';
// Result: https://dpaskz9rj5m2w.cloudfront.net/channel_id/videos/video_id.m3u8
```

---

## Part 6: Channel 69 Source Analysis

### How to Identify Channel Source

**Check Firestore field `ta` (TorahAnytime flag):**
```javascript
all_videos collection {
  channelID: "69",
  ta: true  // = TorahAnytime
  ta: false // = YouTube or manual upload
}
```

**Check for specific identifiers:**
```
// YouTube videos have:
youtube_video_id: "dQw4w9WgXcQ"

// TorahAnytime lectures have:
ta_lecture_id: "12345"

// Manual uploads have neither
```

**Check URL patterns:**
- `https://ta-lectures.cloud.storage.google.com/*` = TorahAnytime
- `https://i.ytimg.com/*` = YouTube thumbnail
- `https://dpaskz9rj5m2w.cloudfront.net/69/videos/*` = Manual upload OR YouTube video re-hosted

---

## Part 7: Validation Issues & Missing Checks

### Current Validation Gaps

1. **No File Existence Validation on S3**
   - Model fallbacks construct URLs without checking if file actually exists
   - If `channel_id/videos/video_id.mp4` doesn't exist, 404 error only on playback

2. **No URL Validation on Database Insert**
   - YouTube fetch stores `thumbnail_url` directly from API without validation
   - TorahAnytime stores external links without verification

3. **Incomplete Path Handling**
   - Some fields store only filenames (e.g., `"video123.mp4"`)
   - Others store full CloudFront URLs
   - Models have fallback logic but inconsistent

4. **No Content-Type Validation**
   - Video format validation is minimal
   - Accepts any file during upload: `mimes:mp4,mov,avi,wmv,flv`

### Video Model Validation

**File:** `/JewTubePanel/app/Models/Video.php`

```php
public function isComplete()
{
    // Checks title, channel ID, thumbnail, duration, upload time
    // But does NOT check if actual files exist on S3
    // Does NOT check if URLs are reachable
}
```

---

## Part 8: Upload Process Details

### Manual Upload Flow

**Controller:** `/JewTubePanel/app/Http/Controllers/Platform/UploadController.php`

1. **Validate Request**
   ```php
   'video' => 'required|file|mimes:mp4,mov,avi,wmv,flv|max:2097152', // 2GB
   'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png|max:10240' // 10MB
   ```

2. **Upload Video to S3**
   ```php
   $videoPath = "{$validated['channelId']}/videos/{$videoId}.mp4";
   $videoUrl = $this->s3Service->uploadFile($videoFile, $videoPath, 'video/mp4');
   // S3Service uses Storage::disk('s3')->url() which applies s3_videos config
   ```

3. **Upload Thumbnail to S3** (optional)
   ```php
   $thumbnailPath = "{$validated['channelId']}/thumbnails/{$videoId}.png";
   $thumbnailUrl = $this->s3Service->uploadFile($thumbnailFile, $thumbnailPath, 'image/png');
   ```

4. **Store Full URLs in Database**
   ```php
   PlatformVideo::create([
       'video_url' => $videoUrl,  // Full URL from S3Service
       'thumbnail_url' => $thumbnailUrl,
   ]);
   ```

### S3Service Implementation

**File:** `/JewTubePanel/app/Services/Api/S3Service.php`

```php
public function uploadFile($file, $path, $contentType = null)
{
    $content = file_get_contents($file->getRealPath());
    $options = [];
    if ($contentType) {
        $options['ContentType'] = $contentType;
    }
    
    // Uses 's3' disk (not 's3_videos') - CHECK THIS POTENTIAL BUG
    $result = Storage::disk('s3')->put($path, $content, $options);
    
    if ($result) {
        return Storage::disk('s3')->url($path); // Returns URL based on s3 config
    }
}
```

**CRITICAL NOTE:** S3Service uses `Storage::disk('s3')` while YouTube/TorahAnytime fetch use `Storage::disk('s3_videos')`. This could cause URL mismatches if different buckets or custom URLs are configured.

---

## Part 9: Key Findings Summary

| Aspect | Details |
|--------|---------|
| **CloudFront URL** | `https://dpaskz9rj5m2w.cloudfront.net` (hardcoded in all models) |
| **S3 Bucket Structure** | `{channel_id}/{type}/{file_id}.{ext}` where type = videos/thumbnails/avatar/banner |
| **YouTube Videos** | Videos re-hosted on S3, thumbnails from YouTube API |
| **TorahAnytime Content** | Direct external links, NOT re-hosted on S3 |
| **Manual Uploads** | Stored on S3 with full CloudFront URLs |
| **URL Storage** | Mix of full URLs and relative paths, reconstructed at runtime |
| **Validation** | No file existence checks, no URL reachability validation |
| **Fallbacks** | Both models construct URLs from channel_id + video_id if not stored |

---

## Part 10: Potential Issues for Channel 69

1. **If Channel 69 is YouTube-sourced:**
   - Videos should be at `https://dpaskz9rj5m2w.cloudfront.net/69/videos/{video_id}.mp4`
   - Thumbnails from YouTube: `https://i.ytimg.com/vi/{yt_id}/maxresdefault.jpg`
   - Check if video file actually exists on S3

2. **If Channel 69 is TorahAnytime-sourced:**
   - URLs stored directly: `https://ta-lectures.cloud.storage.google.com/...`
   - No S3 storage needed
   - Depends on TorahAnytime's infrastructure

3. **If Channel 69 is manual uploads:**
   - All files should be on S3
   - Check if `69/thumbnails/` and `69/videos/` directories exist
   - Verify CloudFront distribution has correct origin settings

---

## Configuration Files References

- **Filesystems:** `/JewTubePanel/config/filesystems.php`
- **Firebase:** `/JewTubePanel/config/firebase.php`
- **YouTube Channels Map:** Line 36-63 in `/JewTubePanel/app/Console/Commands/YoutubeFetchLatest.php`
- **TorahAnytime Mapping:** Line 76-120 in `/JewTubePanel/app/Console/Commands/TorahAnytimeFetchLatest.php`
