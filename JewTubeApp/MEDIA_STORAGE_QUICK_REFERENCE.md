# Media Storage Architecture - Quick Reference

## CloudFront URL
```
https://dpaskz9rj5m2w.cloudfront.net
```
Hardcoded in: `Video.php`, `Channel.php`, `PlatformVideo.php`, `PlatformChannel.php`

---

## S3 File Structure
```
bucket/
├── {channel_id}/videos/{video_id}.mp4
├── {channel_id}/thumbnails/{video_id}.png
├── {channel_id}/avatar/{channel_id}.png
└── {channel_id}/banner/{channel_id}.png
```

---

## Three Content Sources

### 1. Manual Uploads (User Uploads)
- **Where stored:** `{channel_id}/videos/{uuid}.mp4` on S3
- **Thumbnail:** `{channel_id}/thumbnails/{uuid}.png` on S3
- **URL storage:** Full CloudFront URLs
- **Code:** `UploadController.php` lines 84-109

### 2. YouTube Videos
- **Where stored:** Downloaded, then re-hosted on S3 at `{channel_id}/videos/{firestore_id}.mp4`
- **Thumbnail:** Direct YouTube link (NOT on S3)
- **URL storage:** Video = Full S3/CloudFront URL, Thumbnail = YouTube direct link
- **Code:** `YoutubeFetchLatest.php` lines 206-233
- **Channels:** 24 mapped YouTube channels (see line 36-63)
- **Identifiers:** `youtube_video_id` field, `ta: false`

### 3. TorahAnytime Lectures
- **Where stored:** NOT on S3, kept as external links
- **Video/Audio/Thumbnail:** All direct TorahAnytime URLs
- **URL storage:** Full TorahAnytime URLs
- **Code:** `TorahAnytimeFetchLatest.php` lines 291-334
- **Identifiers:** `ta_lecture_id` field, `ta: true`

---

## How to Identify Content Source

```php
// Check Firestore document
if ($video->ta === true) {
    // TorahAnytime - URLs start with https://ta-lectures.cloud.storage.google.com/
} elseif (!empty($video->youtube_video_id)) {
    // YouTube - video URL on S3, thumbnail from YouTube API
} else {
    // Manual upload - all files on S3
}
```

---

## URL Construction Logic

### YouTube Thumbnails
```
Database stores: https://i.ytimg.com/vi/{VIDEO_ID}/maxresdefault.jpg
Displayed as: (same URL, no modification)
```

### TorahAnytime Content
```
Database stores: https://ta-lectures.cloud.storage.google.com/{path}
Displayed as: (same URL, no modification)
```

### S3-Hosted Content (Fallback)
```
If stored in DB:
  https://dpaskz9rj5m2w.cloudfront.net/{channel_id}/videos/{video_id}.mp4

If NOT stored in DB (fallback):
  Video model:
    return baseUrl . '/' . channelID . '/videos/' . id . '.mp4'
  
  PlatformVideo model:
    return baseUrl . '/' . channel_id . '/videos/' . (firebase_id ?? id) . '.m3u8'
```

---

## Video Model Methods

**File:** `app/Models/Video.php`

```php
// Get thumbnail URL (handles all 3 sources)
$video->getThumbnailUrl()

// Get video URL (handles all 3 sources)
$video->getVideoUrl()

// Get channel avatar
$video->getChannelAvatarUrl()  // Returns: {baseUrl}/{channelID}/avatar/{channelID}.png

// Check if video is complete (not corrupted)
$video->isComplete()  // Does NOT check if files exist on S3
```

---

## PlatformVideo Model Methods

**File:** `app/Models/PlatformVideo.php`

```php
// Get thumbnail URL
$video->getThumbnailUrl()  // or getThumbNail()

// Get video URL
$video->getVideoUrl()

// Get audio URL (TorahAnytime audio-only content)
$video->getAudioUrl()

// Channel methods
$video->getChannelName()
$video->getChannelAvatarUrl()
```

---

## Potential Issues

### 1. S3Service Uses Wrong Disk Config
**File:** `app/Services/Api/S3Service.php` line 50
```php
// Uses 's3' disk instead of 's3_videos'
Storage::disk('s3')->put($path, $content, $options);
// Should possibly use 's3_videos' for consistency
```

### 2. No File Existence Validation
- Models construct URLs without checking if files actually exist
- Only verified on playback attempt
- Could return 404 errors

### 3. URL Storage Inconsistency
- Some fields store full URLs
- Others store relative paths
- Models have fallback logic but it's complex

### 4. CloudFront URL Hardcoded
If CloudFront distribution changes, must update:
- `Video.php` (line 10)
- `Channel.php` (line 10)
- `PlatformVideo.php` (line 14)
- `PlatformChannel.php` (line 14)

---

## Database Fields for URL Storage

### Firebase Firestore (`all_videos` collection)

For manual uploads / YouTube:
```
videoURL: "https://dpaskz9rj5m2w.cloudfront.net/{channel_id}/videos/{id}.mp4"
thumbNail: "https://i.ytimg.com/vi/{id}/maxresdefault.jpg" OR "https://dpaskz9rj5m2w.cloudfront.net/..."
```

For TorahAnytime:
```
videoURL: "https://ta-lectures.cloud.storage.google.com/..."
audioURL: "https://ta-lectures.cloud.storage.google.com/..."
thumbNail: "https://ta-lectures.cloud.storage.google.com/..."
ta: true
ta_lecture_id: "12345"
```

### MySQL (`platform_videos` table)

```
video_url: Full URL or relative path
thumbnail_url: Full URL or relative path
audio_url: Full URL (TorahAnytime only)
firebase_id: Maps to Firestore ID
```

---

## YouTube Channel ID to Firestore ID Mapping

**File:** `app/Console/Commands/YoutubeFetchLatest.php` (lines 36-63)

```
'UCgApn8_gjpkBGfoL1IUlo4Q' => '6CnTy00NyELhySLv8NMc'    // Hidabroot (English)
'UCWST0XCpm732TKZbAp8vE2Q' => 'vpiJmYrtC0OncgIPKZKE'    // הלויין של מרן
'UCca-blTOzoIcD3ZsI1hNubQ' => 'XbRd1gYSqIRBBVj5tr5N'    // Rab Yonatan Galed
'UCO8P03TN2v5cUsfUN0sK-xQ' => 'g9zX84hAluZf2gx7EgNK'    // Simcha Leiner
... (20 more)
```

---

## Upload Validation

**File:** `UploadController.php` (lines 59-68)

```php
'video' => 'required|file|mimes:mp4,mov,avi,wmv,flv|max:2097152',  // 2GB
'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png|max:10240'       // 10MB
```

---

## Environment Variables (Needed)

```
AWS_VIDEOS_ACCESS_KEY_ID
AWS_VIDEOS_SECRET_ACCESS_KEY
AWS_VIDEOS_DEFAULT_REGION
AWS_VIDEOS_BUCKET
AWS_VIDEOS_CUSTOM_URL          // Should be https://dpaskz9rj5m2w.cloudfront.net
AWS_VIDEOS_ENDPOINT
AWS_VIDEOS_USE_PATH_STYLE_ENDPOINT

AWS_ACCESS_KEY_ID              // For S3Service (manual uploads)
AWS_SECRET_ACCESS_KEY
AWS_DEFAULT_REGION
AWS_BUCKET
AWS_URL
```

---

## For Channel 69 Investigation

1. Check Firestore `all_videos` collection for videos with `channelID: "69"`
2. Look at the `ta`, `youtube_video_id`, and `ta_lecture_id` fields to identify source
3. If missing video files on S3: Check `69/videos/` and `69/thumbnails/` directories
4. If URLs are broken: Verify CloudFront distribution settings and S3 origin configuration
5. If thumbnails missing: Some sources use external URLs, not S3

---

## File References

| File | Purpose |
|------|---------|
| `config/filesystems.php` | S3 configuration |
| `app/Models/Video.php` | Firebase video model with URL getters |
| `app/Models/Channel.php` | Firebase channel model |
| `app/Models/PlatformVideo.php` | MySQL video model |
| `app/Models/PlatformChannel.php` | MySQL channel model |
| `app/Http/Controllers/Platform/UploadController.php` | Manual upload logic |
| `app/Services/Api/S3Service.php` | S3 upload/delete utilities |
| `app/Console/Commands/YoutubeFetchLatest.php` | YouTube video fetching |
| `app/Console/Commands/TorahAnytimeFetchLatest.php` | TorahAnytime lecture fetching |
