# Laravel Web Panel Download Implementation Analysis

**Date**: November 7, 2025  
**Purpose**: Document the complete download workflow for replication in Flutter mobile app

---

## Table of Contents

1. [Overview](#overview)
2. [Download Flow Architecture](#download-flow-architecture)
3. [UI Components](#ui-components)
4. [Route Definitions](#route-definitions)
5. [Controller Implementation](#controller-implementation)
6. [Service Layer](#service-layer)
7. [Database Models](#database-models)
8. [Download Types](#download-types)
9. [File Naming & Storage](#file-naming--storage)
10. [Authentication & Permissions](#authentication--permissions)
11. [Error Handling](#error-handling)
12. [Key Implementation Details](#key-implementation-details)

---

## Overview

The Laravel JewTube panel implements two types of downloads:

1. **Video Download (MP4)**: Direct streaming download from CloudFront CDN
2. **Audio Download (MP3)**: On-demand conversion using FFmpeg, then storage on S3/CloudFront

Both downloads require user authentication and use CloudFront CDN URLs for efficient delivery.

---

## Download Flow Architecture

### High-Level Flow Diagram

```
USER CLICKS DOWNLOAD BUTTON
    ↓
SHOWS DOWNLOAD MODAL (MP4 vs MP3 option)
    ↓
USER SELECTS OPTION
    ↓
[MP4 PATH]                          [MP3 PATH]
Direct CloudFront URL               |
↓                                   ↓
Browser downloads                   Backend processes
immediately via                     /video/{id}/download-audio
Content-Disposition                 ↓
                                    Check if audio_url cached
                                    ↓
                                    IF CACHED:
                                    Return cached URL
                                    ↓
                                    IF NOT CACHED:
                                    ├─ Download video from CloudFront
                                    ├─ Convert to MP3 with FFmpeg
                                    ├─ Upload to S3
                                    └─ Save audio_url to DB
                                    ↓
                                    Return audio URL to client
                                    ↓
                                    Browser downloads MP3
                                    from CloudFront
```

---

## UI Components

### Location
**File**: `/JewTubePanel/resources/views/platform/watch.blade.php`

### Download Button (Lines 68-78)
```blade
@auth('platform')
    <button onclick="showDownloadModal()" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
        <i class="fas fa-download mr-2"></i>
        <span class="hidden sm:inline">Download</span>
    </button>
@else
    <a href="{{ route('platform.auth.login') }}" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
        <i class="fas fa-download mr-2"></i>
        <span class="hidden sm:inline">Sign In to Download</span>
    </a>
@endauth
```

**Key Points**:
- Only authenticated users see the download button
- Unauthenticated users see a "Sign In to Download" link
- Button uses Font Awesome icons

### Download Modal (Lines 360-398)

```blade
<div id="download-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full p-6 relative">
        <!-- Modal content with two download options -->
        <!-- Option 1: Video (MP4) -->
        <!-- Option 2: Audio Only (MP3) -->
    </div>
</div>
```

**Modal Features**:
- Two options: Video (MP4) and Audio Only (MP3)
- Each option shows icon, title, and description
- Clickable buttons trigger respective download handlers

### JavaScript Functions

#### `showDownloadModal()` (Line 1387)
Opens the modal by removing `hidden` class.

#### `closeDownloadModal()` (Line 1391)
Closes the modal by adding `hidden` class.

#### `downloadVideo()` (Lines 1396-1419)
```javascript
function downloadVideo() {
    const videoUrl = '{{ $video->getVideoUrl() }}';
    const videoTitle = '{{ $video->getTitle() }}';

    // Create temporary link and trigger download
    const a = document.createElement('a');
    a.href = videoUrl;
    a.download = videoTitle + '.mp4';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);

    closeDownloadModal();

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Video download started',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
}
```

**Mechanism**:
1. Gets video URL from model
2. Creates temporary `<a>` element
3. Sets href to CloudFront URL
4. Sets download attribute with filename
5. Triggers click to start download
6. Shows success toast notification

#### `downloadAudio()` (Lines 1422-1512)
```javascript
function downloadAudio() {
    const videoId = '{{ $video->id }}';
    const videoTitle = '{{ $video->getTitle() }}';

    closeDownloadModal();

    // Show loading state
    Swal.fire({
        title: 'Preparing audio download...',
        html: 'This may take a moment if it\'s the first time downloading audio from this video.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Call backend to get/create audio file
    fetch(`/video/${videoId}/download-audio`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (response.status === 401) {
            // Redirect to login
            return null;
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.audioUrl) {
            // Download audio
            const a = document.createElement('a');
            a.href = data.audioUrl;
            a.download = videoTitle + '.mp3';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);

            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Audio download started',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Download failed',
                text: data.message || 'Failed to prepare audio download'
            });
        }
    })
    .catch(error => {
        console.error('Audio download error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'An error occurred while preparing the audio download'
        });
    });
}
```

**Mechanism**:
1. Shows loading state while processing
2. POSTs to `/video/{id}/download-audio` endpoint
3. Backend returns audio URL (either cached or newly generated)
4. Creates temporary link and downloads MP3
5. Shows success/error toasts

---

## Route Definitions

### Location
**File**: `/JewTubePanel/routes/web.php` (Line 217)

```php
Route::post('/video/{videoId}/download-audio', 
    [App\Http\Controllers\Platform\VideoController::class, 'downloadAudio']
)->name('video.download-audio');
```

**Middleware**: `auth:platform` (user must be authenticated)

**Route Pattern**:
- Method: POST
- Path: `/video/{videoId}/download-audio`
- Controller: `App\Http\Controllers\Platform\VideoController@downloadAudio`
- Returns: JSON response

---

## Controller Implementation

### Location
**File**: `/JewTubePanel/app/Http/Controllers/Platform/VideoController.php`

### Method: `downloadAudio()` (Lines 276-419)

#### Function Signature
```php
public function downloadAudio($videoId)
```

#### Step-by-Step Breakdown

**Step 1: Authentication Check** (Lines 280-285)
```php
if (!Auth::guard('platform')->check()) {
    return response()->json([
        'success' => false,
        'message' => 'Please log in to download audio'
    ], 401);
}
```

**Step 2: Get Video from Database** (Line 288)
```php
$video = PlatformVideo::findOrFail($videoId);
```

**Step 3: Check Cache** (Lines 291-297)
```php
if ($video->audio_url) {
    return response()->json([
        'success' => true,
        'audioUrl' => $video->audio_url,
        'cached' => true
    ]);
}
```

If audio has already been converted and saved, return cached URL immediately.

**Step 4: Get Video URL** (Lines 300-306)
```php
$videoUrl = $video->getVideoUrl();
if (!$videoUrl) {
    return response()->json([
        'success' => false,
        'message' => 'Video file not found'
    ], 404);
}
```

**Step 5: Create Temporary Directory** (Lines 309-312)
```php
$tempDir = storage_path('app/temp');
if (!file_exists($tempDir)) {
    mkdir($tempDir, 0755, true);
}
```

**Step 6: Download Video from CloudFront** (Lines 314-344)
```php
$tempVideoPath = $tempDir . '/video_' . $videoId . '_' . time() . '.mp4';
$tempAudioPath = $tempDir . '/audio_' . $videoId . '_' . time() . '.mp3';

// Set time limit to 5 minutes for download
set_time_limit(300);

$sourceHandle = @fopen($videoUrl, 'rb');
if ($sourceHandle === false) {
    return response()->json([
        'success' => false,
        'message' => 'Failed to download video file'
    ], 500);
}

$destHandle = fopen($tempVideoPath, 'wb');
if ($destHandle === false) {
    fclose($sourceHandle);
    return response()->json([
        'success' => false,
        'message' => 'Failed to create temporary file'
    ], 500);
}

// Stream the file in chunks to avoid memory issues
while (!feof($sourceHandle)) {
    $chunk = fread($sourceHandle, 8192); // 8KB chunks
    fwrite($destHandle, $chunk);
}

fclose($sourceHandle);
fclose($destHandle);
```

**Key Points**:
- Streams file in 8KB chunks to avoid memory overload
- Supports CloudFront URLs with proper error handling
- Creates uniquely named temp files using timestamp

**Step 7: FFmpeg Conversion** (Lines 347-374)
```php
set_time_limit(600); // 10 minutes for conversion

try {
    $ffmpeg = \FFMpeg\FFMpeg::create([
        'ffmpeg.binaries'  => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),
        'ffprobe.binaries' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
        'timeout'          => 3600,
        'ffmpeg.threads'   => 12,
    ]);

    $videoObj = $ffmpeg->open($tempVideoPath);
    $format = new \FFMpeg\Format\Audio\Mp3();
    $format->setAudioCodec('libmp3lame');
    $format->setAudioKiloBitrate(192);

    $videoObj->save($format, $tempAudioPath);

} catch (\Exception $e) {
    // Cleanup temp files
    @unlink($tempVideoPath);
    @unlink($tempAudioPath);

    \Log::error('FFMpeg conversion failed: ' . $e->getMessage());
    return response()->json([
        'success' => false,
        'message' => 'Failed to convert video to audio: ' . $e->getMessage()
    ], 500);
}
```

**FFmpeg Configuration**:
- Codec: libmp3lame (MP3 encoder)
- Bitrate: 192 kbps (balanced quality/size)
- Threads: 12 (parallel processing)
- Timeout: 3600 seconds (1 hour)

**Step 8: Upload to S3** (Lines 376-410)
```php
try {
    $s3Service = new \App\Services\Api\S3Service();
    $channelId = $video->channel_id;
    $audioFileName = $video->firebase_id . '.mp3';
    $s3Path = $channelId . '/audio/' . $audioFileName;

    $audioContent = file_get_contents($tempAudioPath);
    $audioUrl = $s3Service->uploadFile($audioContent, $s3Path, 'audio/mpeg');

    // Save audio_url to database for future downloads
    $video->audio_url = $audioUrl;
    $video->save();

    // Cleanup temp files
    @unlink($tempVideoPath);
    @unlink($tempAudioPath);

    return response()->json([
        'success' => true,
        'audioUrl' => $audioUrl,
        'cached' => false
    ]);

} catch (\Exception $e) {
    // Cleanup temp files
    @unlink($tempVideoPath);
    @unlink($tempAudioPath);

    \Log::error('S3 upload failed: ' . $e->getMessage());
    return response()->json([
        'success' => false,
        'message' => 'Failed to upload audio to storage'
    ], 500);
}
```

**Key Points**:
- Uses Firebase ID for audio filename (ensures uniqueness)
- S3 path: `{channel_id}/audio/{firebase_id}.mp3`
- Content-Type: `audio/mpeg` for MP3
- Saves audio_url to database for caching
- Cleans up temporary files after upload

#### Complete Response Format

**Success Response**:
```json
{
    "success": true,
    "audioUrl": "https://dpaskz9rj5m2w.cloudfront.net/channel_123/audio/video_firebase_id.mp3",
    "cached": true|false
}
```

**Error Response**:
```json
{
    "success": false,
    "message": "Error description"
}
```

---

## Service Layer

### Location
**File**: `/JewTubePanel/app/Services/Api/S3Service.php`

### Method: `uploadFile()` (Lines 32-61)

```php
public function uploadFile($file, $path, $contentType = null)
{
    try {
        // Handle both file uploads and raw content
        if (is_string($file)) {
            // Raw content
            $content = $file;
        } else {
            // File upload (UploadedFile instance)
            $content = file_get_contents($file->getRealPath());
        }

        // Upload to S3 with optional content type
        $options = [];
        if ($contentType) {
            $options['ContentType'] = $contentType;
        }

        $result = Storage::disk('s3_videos')->put($path, $content, $options);

        if ($result) {
            return Storage::disk('s3_videos')->url($path);
        }

        throw new \Exception('Failed to upload to S3');
    } catch (\Exception $e) {
        \Log::error('S3 upload failed: ' . $e->getMessage());
        throw new \Exception('Failed to upload file to S3: ' . $e->getMessage());
    }
}
```

**Key Features**:
- Handles both raw content (strings) and file uploads
- Supports optional Content-Type header
- Uses Laravel Storage facade with `s3_videos` disk
- Returns CloudFront URL via `url()` method
- Comprehensive error logging

### Storage Disk Configuration

The `s3_videos` disk is configured to use CloudFront CDN:
- All S3 URLs are automatically converted to CloudFront URLs
- CDN provides better performance and global distribution

---

## Database Models

### Location
**File**: `/JewTubePanel/app/Models/PlatformVideo.php`

### Relevant Fields (Lines 17-39)

```php
protected $fillable = [
    'firebase_id',          // Unique ID from Firebase
    'channel_id',           // Reference to channel
    'category_id',          // Reference to category
    'video_title',          // Video title
    'description',          // Video description
    'video_url',            // CloudFront URL to MP4 file
    'audio_url',            // CloudFront URL to MP3 file (cached)
    'thumbnail_url',        // CloudFront URL to thumbnail
    'duration_ms',          // Duration in milliseconds
    'is_mp4',               // Boolean: is MP4 format
    'is_audio_only',        // Boolean: audio-only content
    'language',             // Video language
    'is_public',            // Boolean: publicly visible
    'is_approved',          // Boolean: admin approved
    'is_deleted',           // Boolean: soft delete flag
    'view_count',           // Number of views
    'like_count',           // Number of likes
    'dislike_count',        // Number of dislikes
    'comment_count',        // Number of comments
    'random_seed',          // Seed for view boosting
    'upload_time',          // Upload timestamp
];
```

### Key Methods for Downloads

#### `getVideoUrl()` (Lines 322-343)
```php
public function getVideoUrl()
{
    if ($this->video_url) {
        // Convert old S3 URLs to CloudFront URLs
        if (str_contains($this->video_url, '.s3-us-west-2.amazonaws.com') ||
            str_contains($this->video_url, '.s3.us-west-2.amazonaws.com')) {
            // Extract path after bucket name
            $path = preg_replace('#^https?://[^/]+/(.+)$#', '$1', $this->video_url);
            return $this->baseUrl . '/' . $path;
        }
        // Check if it's already a full URL
        if (str_starts_with($this->video_url, 'https://') || str_starts_with($this->video_url, 'http://')) {
            return $this->video_url;
        }
        // Construct CloudFront URL from path
        return $this->baseUrl . '/' . $this->video_url;
    }

    // If no video_url, construct default path
    $videoId = $this->firebase_id ?? $this->id;
    return $this->baseUrl . '/' . $this->channel_id . '/videos/' . $videoId . '.m3u8';
}
```

**Handles**:
- Legacy S3 URLs (converts to CloudFront)
- Full URLs (returns as-is)
- Relative paths (prepends CloudFront base URL)
- Missing URLs (constructs default path)

#### `getAudioUrl()` (Lines 349-368)
```php
public function getAudioUrl()
{
    if ($this->audio_url) {
        // Convert old S3 URLs to CloudFront URLs
        if (str_contains($this->audio_url, '.s3-us-west-2.amazonaws.com') ||
            str_contains($this->audio_url, '.s3.us-west-2.amazonaws.com')) {
            $path = preg_replace('#^https?://[^/]+/(.+)$#', '$1', $this->audio_url);
            return $this->baseUrl . '/' . $path;
        }
        // Check if it's already a full URL
        if (str_starts_with($this->audio_url, 'https://') || str_starts_with($this->audio_url, 'http://')) {
            return $this->audio_url;
        }
        // Construct CloudFront URL from path
        return $this->baseUrl . '/' . $this->audio_url;
    }

    return null;
}
```

**CloudFront Base URL**:
```php
protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
```

---

## Download Types

### Type 1: Video Download (MP4)

**Trigger**: User clicks "Video (MP4)" button in modal

**Flow**:
1. Get CloudFront URL from `$video->getVideoUrl()`
2. Create temporary `<a>` element
3. Set `href` to CloudFront URL
4. Set `download` attribute with filename
5. Trigger click to start browser download
6. Browser handles download via HTTP headers

**Filename Format**: `{video_title}.mp4`

**No Backend Processing Required**:
- Direct URL is used
- Browser handles HTTP range requests
- CDN handles streaming

### Type 2: Audio Download (MP3)

**Trigger**: User clicks "Audio Only (MP3)" button in modal

**Flow**:
1. Show loading dialog
2. POST to `/video/{id}/download-audio`
3. Backend checks if `audio_url` is cached
4. If cached: Return existing URL
5. If not cached:
   - Download video from CloudFront
   - Convert to MP3 with FFmpeg
   - Upload to S3/CloudFront
   - Save audio_url to database
6. Return audio URL to client
7. Browser downloads MP3

**Filename Format**: `{video_title}.mp3`

**Processing**: On-demand, cached after first conversion

---

## File Naming & Storage

### Video Storage Structure

**S3 Path Pattern**:
```
{channel_id}/videos/{firebase_id}.{extension}
```

**Example**:
```
123/videos/abc_def_ghi.mp4
123/videos/abc_def_ghi.m3u8
```

### Audio Storage Structure

**S3 Path Pattern**:
```
{channel_id}/audio/{firebase_id}.mp3
```

**Example**:
```
123/audio/abc_def_ghi.mp3
```

### Filename Conventions

| Type | Source | Naming |
|------|--------|--------|
| Video | Database `firebase_id` | `firebase_id` |
| Audio | Converted from video | `firebase_id` (same as video) |
| Temp Video | Processing | `video_{id}_{timestamp}.mp4` |
| Temp Audio | Processing | `audio_{id}_{timestamp}.mp3` |

**Why Firebase ID?**:
- Guaranteed globally unique
- Consistent across platforms
- Prevents naming conflicts

### Temporary File Management

**Location**: `storage/app/temp/`

**Cleanup**:
- After successful S3 upload: `@unlink($tempVideoPath)` and `@unlink($tempAudioPath)`
- On error: Also cleaned up in catch blocks

**Naming**: `{type}_{videoId}_{timestamp}.{ext}`

---

## Authentication & Permissions

### Authentication Check

**Location**: Controller method `downloadAudio()` (Lines 280-285)

```php
if (!Auth::guard('platform')->check()) {
    return response()->json([
        'success' => false,
        'message' => 'Please log in to download audio'
    ], 401);
}
```

### Guard Specification

- **Guard**: `platform`
- **Authenticated Users**: Can download
- **Unauthenticated Users**: Redirected to login or see login prompt

### Route Protection

```php
Route::post('/video/{videoId}/download-audio', 
    [VideoController::class, 'downloadAudio']
)->middleware(['auth:platform']);
```

### UI-Level Control

**Download Button**: Only shown to authenticated users via `@auth('platform')` directive (Blade template)

### Download Permission Model

**Current Model**: "Authenticated = Can Download"

**Considerations for Future**:
- Per-channel download restrictions
- Per-user download quotas
- Regional restrictions
- License/payment checks

---

## Error Handling

### Error Response Format

All errors return JSON with HTTP status codes:

```json
{
    "success": false,
    "message": "Descriptive error message"
}
```

### HTTP Status Codes

| Status | Scenario |
|--------|----------|
| 401 | Authentication required |
| 404 | Video not found |
| 500 | Server processing error |

### Specific Error Cases

#### Not Authenticated
```json
{
    "success": false,
    "message": "Please log in to download audio"
}
HTTP Status: 401
```

#### Video Not Found
```json
{
    "success": false,
    "message": "Video file not found"
}
HTTP Status: 404
```

#### CloudFront Download Failed
```json
{
    "success": false,
    "message": "Failed to download video file"
}
HTTP Status: 500
```

#### FFmpeg Conversion Failed
```json
{
    "success": false,
    "message": "Failed to convert video to audio: {error_details}"
}
HTTP Status: 500
```

#### S3 Upload Failed
```json
{
    "success": false,
    "message": "Failed to upload audio to storage"
}
HTTP Status: 500
```

### Error Logging

All errors are logged to Laravel logs:
```php
\Log::error('FFMpeg conversion failed: ' . $e->getMessage());
\Log::error('S3 upload failed: ' . $e->getMessage());
```

### Client-Side Error Handling

SweetAlert2 modals show user-friendly messages:

```javascript
Swal.fire({
    icon: 'error',
    title: 'Error title',
    text: 'User-friendly message',
    confirmButtonColor: '#3b82f6'
});
```

---

## Key Implementation Details

### Environment Variables Required

```env
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-west-2
AWS_BUCKET=your_bucket
AWS_CLOUDFRONT_URL=https://dpaskz9rj5m2w.cloudfront.net
```

### Time Limits

```php
set_time_limit(300);  // 5 minutes for video download
set_time_limit(600);  // 10 minutes for FFmpeg conversion
```

### Memory Optimization

**Streaming Approach**:
```php
$chunk = fread($sourceHandle, 8192);  // 8KB chunks
fwrite($destHandle, $chunk);
```

Prevents loading entire video into memory.

### FFmpeg Configuration

```php
$ffmpeg = \FFMpeg\FFMpeg::create([
    'ffmpeg.binaries'  => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),
    'ffprobe.binaries' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
    'timeout'          => 3600,
    'ffmpeg.threads'   => 12,
]);

$format = new \FFMpeg\Format\Audio\Mp3();
$format->setAudioCodec('libmp3lame');
$format->setAudioKiloBitrate(192);
```

**Audio Settings**:
- Codec: libmp3lame (MP3 standard)
- Bitrate: 192 kbps
- Quality: Good for speech/music
- File Size: ~1.4 MB per minute

### Caching Strategy

**Audio Caching**:
1. First download: Converts video to audio, stores `audio_url` in database
2. Subsequent downloads: Returns cached URL immediately
3. Cache key: `video.audio_url` column

**Benefits**:
- Avoids re-processing same video
- Faster subsequent downloads
- Reduced server load
- Reduced FFmpeg processing

### CloudFront Integration

**Base URL**: `https://dpaskz9rj5m2w.cloudfront.net`

**URL Conversion**:
- S3 paths automatically converted to CloudFront URLs
- Old S3 URLs detected and converted
- Supports multiple S3 URL formats

**Distribution Benefits**:
- Global edge locations
- Reduced latency
- Bandwidth cost savings
- Automatic compression

---

## Implementation Checklist for Flutter App

- [ ] Create API endpoint for audio download status check
- [ ] Implement download button in video player UI
- [ ] Add modal/dialog for download format selection
- [ ] Handle video download (MP4) - direct CloudFront URL
- [ ] Handle audio download (MP3) - API call + processing
- [ ] Show progress indicators during audio conversion
- [ ] Implement caching (check audio_url before converting)
- [ ] Store downloaded files in app documents directory
- [ ] Handle authentication errors and redirect to login
- [ ] Implement retry logic for failed conversions
- [ ] Add file naming (use video title + extension)
- [ ] Show success/error notifications
- [ ] Implement download cancellation
- [ ] Handle storage permissions
- [ ] Test with various video sizes
- [ ] Test with poor network conditions

---

## Related Documentation

- **S3 Service**: `/JewTubePanel/app/Services/Api/S3Service.php`
- **Video Model**: `/JewTubePanel/app/Models/PlatformVideo.php`
- **Video Controller**: `/JewTubePanel/app/Http/Controllers/Platform/VideoController.php`
- **Watch View**: `/JewTubePanel/resources/views/platform/watch.blade.php`
- **Routes**: `/JewTubePanel/routes/web.php`

