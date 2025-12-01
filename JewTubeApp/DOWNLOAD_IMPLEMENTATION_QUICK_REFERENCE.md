# Download Implementation - Quick Reference Guide

## Quick Overview

| Aspect | Details |
|--------|---------|
| **Video Download** | Direct CloudFront URL → Browser download |
| **Audio Download** | Backend conversion (FFmpeg) → S3 upload → Browser download |
| **Authentication** | Required (404 if not logged in) |
| **Caching** | Audio cached in DB after first conversion |
| **File Format** | MP4 video, MP3 audio (192 kbps) |
| **CDN** | CloudFront (dpaskz9rj5m2w.cloudfront.net) |

---

## Key API Endpoint

```
POST /video/{videoId}/download-audio
Headers:
  - X-CSRF-TOKEN: required
  - Content-Type: application/json
  - Auth: Required (platform guard)

Response:
{
  "success": true,
  "audioUrl": "https://dpaskz9rj5m2w.cloudfront.net/...",
  "cached": true|false
}
```

---

## File Paths in Laravel

| Purpose | Path |
|---------|------|
| Video Controller | `app/Http/Controllers/Platform/VideoController.php` |
| S3 Service | `app/Services/Api/S3Service.php` |
| Video Model | `app/Models/PlatformVideo.php` |
| Watch View | `resources/views/platform/watch.blade.php` |
| Routes | `routes/web.php` (line 217) |

---

## Download Button Location

File: `resources/views/platform/watch.blade.php`

**Line 69**: Download button (authenticated users only)
**Line 361-398**: Download modal with MP4/MP3 options
**Lines 1387-1512**: JavaScript download functions

---

## Download Methods Comparison

### Video (MP4) Download

```javascript
// Get URL
const videoUrl = $video->getVideoUrl();

// Create link
const a = document.createElement('a');
a.href = videoUrl;
a.download = 'video_title.mp4';

// Trigger download
a.click();
```

**Advantages**:
- Direct streaming
- No backend processing
- Instant download start
- Works with large files

**Flow**: User clicks → Browser downloads directly

### Audio (MP3) Download

```javascript
// Make backend request
fetch(`/video/${videoId}/download-audio`, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrf_token }
})
.then(response => response.json())
.then(data => {
    // Download audio URL from response
    const a = document.createElement('a');
    a.href = data.audioUrl;
    a.download = 'video_title.mp3';
    a.click();
});
```

**Advantages**:
- Audio-only (smaller file)
- Reusable (cached after first conversion)
- Consistent filename
- Central processing

**Flow**: User clicks → Backend processes → Cached → Browser downloads

---

## S3 Storage Paths

```
Videos:    {channel_id}/videos/{firebase_id}.mp4
Audios:    {channel_id}/audio/{firebase_id}.mp3
Thumbnails: {channel_id}/thumbnails/{firebase_id}.png
```

---

## CloudFront URL Conversion

**S3 URL**:
```
https://bucket.s3-us-west-2.amazonaws.com/123/videos/abc.mp4
```

**CloudFront URL**:
```
https://dpaskz9rj5m2w.cloudfront.net/123/videos/abc.mp4
```

**Automatic in Code**:
```php
// Old S3 URL detected and converted
$video->getVideoUrl()  // Returns CloudFront URL
$video->getAudioUrl()  // Returns CloudFront URL
```

---

## FFmpeg Configuration

```php
Codec:       libmp3lame
Bitrate:     192 kbps
Threads:     12 (parallel)
Timeout:     3600 seconds (1 hour)
Temp Files:  storage/app/temp/
```

**Cleanup**: Automatic after S3 upload or on error

---

## Database Fields

### PlatformVideo Table

```
firebase_id  → Unique video ID
video_url    → CloudFront URL to MP4
audio_url    → CloudFront URL to MP3 (NULL until first download)
channel_id   → Reference to channel (for S3 path)
```

### Update on First Audio Download

```php
$video->audio_url = $audioUrl;  // Save S3 URL
$video->save();                  // Persist to DB
```

---

## Error Responses

| Error | Status | Message |
|-------|--------|---------|
| Not logged in | 401 | "Please log in to download audio" |
| Video not found | 404 | "Video file not found" |
| CloudFront error | 500 | "Failed to download video file" |
| FFmpeg error | 500 | "Failed to convert video to audio: ..." |
| S3 upload error | 500 | "Failed to upload audio to storage" |

---

## Authentication Flow

```
1. User clicks download button
2. Check @auth('platform') in Blade
   ├─ If NOT auth → Show "Sign In to Download" link
   └─ If auth → Show download button
3. On backend:
   ├─ Check Auth::guard('platform')->check()
   ├─ Return 401 if not authenticated
   └─ Proceed if authenticated
```

---

## Processing Timeline (Audio Download)

| Step | Duration | Action |
|------|----------|--------|
| Request | Instant | User clicks button |
| Download | Variable | Download video from CloudFront (5 min limit) |
| Convert | Variable | FFmpeg converts to MP3 (10 min limit) |
| Upload | Variable | Upload MP3 to S3 |
| Download | Variable | Browser downloads MP3 |

**Total Time**: Depends on video length (usually 2-5 minutes for first download, cached after)

---

## Implementation in Flutter

### Pseudo Code

```dart
// 1. Show modal with format options
showDownloadModal() {
  // MP4 option
  // MP3 option
}

// 2. MP4 Download
downloadVideo() {
  url = video.getVideoUrl();
  downloadFromUrl(url, filename: '${title}.mp4');
}

// 3. MP3 Download
downloadAudio() {
  // Show loading
  response = await postRequest('/video/${id}/download-audio');
  
  if (response.success) {
    url = response.audioUrl;
    downloadFromUrl(url, filename: '${title}.mp3');
  }
}

// 4. Download Helper
downloadFromUrl(url, filename) {
  // Use dio, http, or flutter_downloader
  // Save to: getApplicationDocumentsDirectory()
  // Show progress/success
}
```

---

## Key Variables & Values

```javascript
// From Blade Template
const videoId = '{{ $video->id }}';              // MySQL ID
const firebaseId = '{{ $video->firebase_id }}';  // Firebase ID
const videoTitle = '{{ $video->getTitle() }}';   // Display name
const videoUrl = '{{ $video->getVideoUrl() }}';  // CloudFront URL

// After conversion
const audioUrl = response.audioUrl;  // CloudFront MP3 URL
const isCached = response.cached;    // Boolean
```

---

## CSRF Token Handling

**Required for**:
- POST requests (all)
- DELETE requests

**In Blade**:
```blade
{{ csrf_token() }}
```

**In JavaScript**:
```javascript
'X-CSRF-TOKEN': '{{ csrf_token() }}'
```

---

## Success Notifications

```javascript
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: 'success',
    title: 'Video download started',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
```

---

## Environment Variables Needed

```env
# FFmpeg paths
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe

# AWS S3
AWS_ACCESS_KEY_ID=xxx
AWS_SECRET_ACCESS_KEY=xxx
AWS_DEFAULT_REGION=us-west-2
AWS_BUCKET=xxx
AWS_CLOUDFRONT_URL=https://dpaskz9rj5m2w.cloudfront.net
```

---

## Testing Checklist

- [ ] Video download works (MP4 via CloudFront)
- [ ] Audio download works (FFmpeg conversion)
- [ ] Cached audio uses database URL
- [ ] Filenames are correct (title + extension)
- [ ] 401 error shown when not authenticated
- [ ] Success notifications appear
- [ ] Error notifications appear on failure
- [ ] Temp files are cleaned up
- [ ] Large videos download without memory issues
- [ ] Slow network doesn't timeout

---

## Common Issues & Solutions

| Issue | Solution |
|-------|----------|
| FFmpeg not found | Set `FFMPEG_BINARIES` env var |
| Audio not converting | Check FFmpeg installation |
| S3 upload fails | Verify AWS credentials |
| Timeout on large video | Increase `set_time_limit()` |
| Out of memory | Already handled with streaming |
| Duplicate downloads | Check for tempfile cleanup |

