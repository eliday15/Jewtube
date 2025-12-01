# Download Audio - Complete Code Snippets & Implementation

---

## 1. ROUTE CONFIGURATION

### routes/web.php (Lines 174-191)

```php
// User actions (require auth)
Route::middleware(['auth:platform'])->group(function () {
    Route::post('/subscribe/{channelId}', [App\Http\Controllers\Platform\SubscriptionController::class, 'subscribe'])->name('subscribe');
    Route::post('/unsubscribe/{channelId}', [App\Http\Controllers\Platform\SubscriptionController::class, 'unsubscribe'])->name('unsubscribe');
    Route::post('/like/{videoId}', [App\Http\Controllers\Platform\VideoController::class, 'like'])->name('like');
    Route::post('/dislike/{videoId}', [App\Http\Controllers\Platform\VideoController::class, 'dislike'])->name('dislike');
    
    // *** THIS IS THE DOWNLOAD-AUDIO ROUTE ***
    Route::post('/video/{videoId}/download-audio', [App\Http\Controllers\Platform\VideoController::class, 'downloadAudio'])->name('video.download-audio');
    
    Route::post('/comment', [App\Http\Controllers\Platform\CommentController::class, 'store'])->name('comment.store');
    // ... more protected routes
});
```

**Key Points**:
- Route is **inside** the `middleware(['auth:platform'])` group
- HTTP method is **POST**
- Route pattern includes video ID parameter: `/video/{videoId}/download-audio`
- Calls `VideoController::downloadAudio()` method

---

## 2. CONTROLLER IMPLEMENTATION

### app/Http/Controllers/Platform/VideoController.php (Lines 253-376)

```php
public function downloadAudio($videoId)
{
    try {
        // ============================================
        // LAYER 1: EXPLICIT AUTHENTICATION CHECK
        // ============================================
        // Check if user is authenticated
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to download audio'
            ], 401);  // ← 401 Unauthorized response
        }

        // ============================================
        // LAYER 2: RETRIEVE VIDEO
        // ============================================
        // Get video
        $video = PlatformVideo::findOrFail($videoId);

        // ============================================
        // LAYER 3: CHECK FOR CACHED AUDIO
        // ============================================
        // Check if audio_url already exists (cached conversion)
        if ($video->audio_url) {
            return response()->json([
                'success' => true,
                'audioUrl' => $video->audio_url,
                'cached' => true
            ]);
        }

        // ============================================
        // LAYER 4: DOWNLOAD VIDEO FROM S3
        // ============================================
        // Get video URL
        $videoUrl = $video->getVideoUrl();
        if (!$videoUrl) {
            return response()->json([
                'success' => false,
                'message' => 'Video file not found'
            ], 404);
        }

        // Create temporary directory for processing
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $tempVideoPath = $tempDir . '/video_' . $videoId . '_' . time() . '.mp4';
        $tempAudioPath = $tempDir . '/audio_' . $videoId . '_' . time() . '.mp3';

        // Download video from S3/CloudFront
        $videoContent = @file_get_contents($videoUrl);
        if ($videoContent === false) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to download video file'
            ], 500);
        }

        file_put_contents($tempVideoPath, $videoContent);

        // ============================================
        // LAYER 5: CONVERT VIDEO TO AUDIO WITH FFMPEG
        // ============================================
        // Convert video to audio using FFMpeg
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
            // Cleanup temp files on error
            @unlink($tempVideoPath);
            @unlink($tempAudioPath);

            \Log::error('FFMpeg conversion failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to convert video to audio: ' . $e->getMessage()
            ], 500);
        }

        // ============================================
        // LAYER 6: UPLOAD AUDIO TO S3
        // ============================================
        // Upload audio to S3
        try {
            $s3Service = new \App\Services\Api\S3Service();
            $channelId = $video->channel_id;
            $audioFileName = $video->firebase_id . '.mp3';
            $s3Path = $channelId . '/audio/' . $audioFileName;

            $audioContent = file_get_contents($tempAudioPath);
            $audioUrl = $s3Service->uploadFile($audioContent, $s3Path, 'audio/mpeg');

            // Save audio_url to database for future downloads (CACHING)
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
            // Cleanup temp files on error
            @unlink($tempVideoPath);
            @unlink($tempAudioPath);

            \Log::error('S3 upload failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload audio to storage'
            ], 500);
        }

    } catch (\Exception $e) {
        \Log::error('Audio download error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to process audio download'
        ], 500);
    }
}
```

---

## 3. AUTHENTICATION CONFIGURATION

### config/auth.php (Lines 38-88)

```php
'guards' => [
    'web' => [
        'driver' => 'session',
        'provider' => 'users',
    ],
    'admin' => [
        'driver' => 'session',
        'provider' => 'admins',
    ],
    // *** PLATFORM GUARD ***
    'platform' => [
        'driver' => 'session',
        'provider' => 'platform_users',
    ],
],

'providers' => [
    'users' => [
        'driver' => 'eloquent',
        'model' => App\Models\User::class,
    ],
    'admins' => [
        'driver' => 'eloquent',
        'model' => App\Models\User::class,
    ],
    // *** PLATFORM USERS PROVIDER ***
    'platform_users' => [
        'driver' => 'firebase',
        'model' => App\Models\PlatformUser::class,
    ],
],
```

---

## 4. AUTHENTICATION CONTROLLER

### app/Http/Controllers/Platform/AuthController.php

```php
public function login(Request $request)
{
    $request->validate([
        'idToken' => 'required|string',
    ]);

    try {
        // Attempt to authenticate with Firebase ID token
        $credentials = ['idToken' => $request->idToken];

        if (Auth::guard('platform')->attempt($credentials)) {
            // Session created and regenerated for security
            $request->session()->regenerate();

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'redirect' => route('platform.home')
            ]);
        }

        // Authentication failed - 401 response
        return response()->json([
            'success' => false,
            'message' => 'Authentication failed'
        ], 401);

    } catch (AuthException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid Firebase token'
        ], 401);
    }
}
```

---

## 5. COMPARISON: LIKE VS DISLIKE VS DOWNLOAD-AUDIO

All follow the same authentication pattern:

### like() Method (Lines 109-179)
```php
public function like($videoId)
{
    try {
        // *** AUTHENTICATION CHECK ***
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to like videos'
            ], 401);
        }
        // ... implementation
    } catch (\Exception $e) {
        // error handling
    }
}
```

### dislike() Method (Lines 181-251)
```php
public function dislike($videoId)
{
    try {
        // *** AUTHENTICATION CHECK ***
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to dislike videos'
            ], 401);
        }
        // ... implementation
    } catch (\Exception $e) {
        // error handling
    }
}
```

### downloadAudio() Method (Lines 253-376)
```php
public function downloadAudio($videoId)
{
    try {
        // *** AUTHENTICATION CHECK ***
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to download audio'
            ], 401);
        }
        // ... implementation
    } catch (\Exception $e) {
        // error handling
    }
}
```

**Pattern**: All three methods:
1. Check `Auth::guard('platform')->check()`
2. Return 401 with custom JSON message if not authenticated
3. Proceed with logic only if authenticated

---

## 6. AUTHENTICATION FLOW SEQUENCE

```
┌─────────────────────────────────────────────────────┐
│ User Makes POST Request                             │
│ POST /video/123/download-audio                      │
└─────────────────────┬───────────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────────┐
│ MIDDLEWARE LAYER: auth:platform                     │
│ • Check if session exists                          │
│ • Verify user_id in session                        │
│ • Check with Firebase provider                     │
└─────────────────────┬───────────────────────────────┘
                      │
                      ├─── AUTHENTICATED? ──▶ Continue to Controller
                      │
                      └─── NOT AUTHENTICATED? ──▶ Return 401
                           (never reaches controller)
                      │
                      ▼
┌─────────────────────────────────────────────────────┐
│ CONTROLLER: VideoController::downloadAudio()        │
│ • Line 256-262: Check Auth::guard('platform')     │
└─────────────────────┬───────────────────────────────┘
                      │
                      ├─── AUTHENTICATED? ──▶ Proceed to processing
                      │
                      └─── NOT AUTHENTICATED? ──▶ Return 401
                           (double-layer protection)
                      │
                      ▼
┌─────────────────────────────────────────────────────┐
│ PROCESSING (if authenticated):                      │
│ 1. Get video from database                         │
│ 2. Check for cached audio                          │
│ 3. Download video from S3                          │
│ 4. Convert to MP3 with FFMpeg                      │
│ 5. Upload to S3 and save URL                       │
│ 6. Return 200 with audioUrl                        │
└─────────────────────────────────────────────────────┘
```

---

## 7. KEY IMPLEMENTATION DETAILS

### Database Operations
```php
// Retrieve video with eager loading
$video = PlatformVideo::findOrFail($videoId);

// Check if audio already processed and cached
if ($video->audio_url) {
    // Return cached URL immediately
    return response()->json([...], 200);
}

// Save audio URL to database after conversion
$video->audio_url = $audioUrl;
$video->save();  // ← Caching for future requests
```

### S3 Storage Path
```
Storage Path: {channelId}/audio/{videoId}.mp3

Example: 12345/audio/abc123xyz789.mp3
         └─────┘ └──┘ └──────────────┘
         Channel  Folder  Firebase ID
```

### FFMpeg Conversion Settings
```php
// Audio format
$format = new \FFMpeg\Format\Audio\Mp3();

// Codec: MP3 (libmp3lame)
$format->setAudioCodec('libmp3lame');

// Bitrate: 192 kbps (good quality, reasonable file size)
$format->setAudioKiloBitrate(192);

// Timeout: 3600 seconds (1 hour for long videos)
'timeout' => 3600,

// Threads: 12 for parallel processing
'ffmpeg.threads' => 12,
```

### Error Handling & Cleanup
```php
try {
    // Do something
} catch (\Exception $e) {
    // Always cleanup temp files
    @unlink($tempVideoPath);
    @unlink($tempAudioPath);
    
    // Log error
    \Log::error('Error details: ' . $e->getMessage());
    
    // Return error response
    return response()->json([
        'success' => false,
        'message' => 'User-friendly message'
    ], 500);
}
```

---

## 8. RESPONSE STRUCTURE

### Success - First Time (New Conversion)
```json
HTTP/1.1 200 OK
Content-Type: application/json

{
    "success": true,
    "audioUrl": "https://d1234abc.cloudfront.net/12345/audio/abc123xyz789.mp3",
    "cached": false
}
```

### Success - Cached
```json
HTTP/1.1 200 OK
Content-Type: application/json

{
    "success": true,
    "audioUrl": "https://d1234abc.cloudfront.net/12345/audio/abc123xyz789.mp3",
    "cached": true
}
```

### Unauthorized (Not Logged In)
```json
HTTP/1.1 401 Unauthorized
Content-Type: application/json

{
    "success": false,
    "message": "Please log in to download audio"
}
```

### Video Not Found
```json
HTTP/1.1 404 Not Found
Content-Type: application/json

{
    "success": false,
    "message": "Video file not found"
}
```

### Server Error
```json
HTTP/1.1 500 Internal Server Error
Content-Type: application/json

{
    "success": false,
    "message": "Failed to convert video to audio: <error details>"
}
```

---

## Summary Table

| Aspect | Details |
|--------|---------|
| **Route** | `POST /video/{videoId}/download-audio` |
| **Middleware** | `auth:platform` (required) |
| **Guard** | `platform` (session driver) |
| **Provider** | `platform_users` (Firebase driver) |
| **Model** | `App\Models\PlatformUser` |
| **Auth Layers** | 2 (middleware + explicit controller check) |
| **Unauthenticated Response** | 401 Unauthorized |
| **Conversion Tool** | FFMpeg (libmp3lame codec, 192 kbps) |
| **Storage** | AWS S3 via CloudFront |
| **Caching** | Database field `audio_url` |
| **Temp Files** | `storage/app/temp/` (cleaned after processing) |

---

