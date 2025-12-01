# Download Audio - Visual Flow Diagrams

## 1. Request Flow - Unauthenticated User

```
┌──────────────────────────────────────────────────────────────────┐
│ UNAUTHENTICATED USER ATTEMPTS DOWNLOAD                           │
└──────────────────────────────┬───────────────────────────────────┘
                               │
                               ▼
                    ┌──────────────────────┐
                    │ POST Request         │
                    │ /video/123/          │
                    │ download-audio       │
                    └──────────────────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ Route Middleware:                │
                    │ auth:platform                    │
                    └──────────┬───────────────────────┘
                               │
                    ┌──────────▼──────────┐
                    │ Check Session?      │
                    │ User logged in?     │
                    └──────────┬──────────┘
                               │
                    ┌──────────▼──────────┐
                    │ NO SESSION FOUND    │
                    │ NOT AUTHENTICATED   │
                    └──────────┬──────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ RETURN 401 UNAUTHORIZED          │
                    │                                  │
                    │ {                                │
                    │   "success": false,              │
                    │   "message": "Please log in..."  │
                    │ }                                │
                    │                                  │
                    │ (Never reaches controller!)      │
                    └──────────────────────────────────┘
```

---

## 2. Request Flow - Authenticated User (New Download)

```
┌──────────────────────────────────────────────────────────────────┐
│ AUTHENTICATED USER REQUESTS AUDIO DOWNLOAD (FIRST TIME)          │
└──────────────────────────────┬───────────────────────────────────┘
                               │
                               ▼
                    ┌──────────────────────┐
                    │ POST Request         │
                    │ /video/123/          │
                    │ download-audio       │
                    │ + Session Cookie     │
                    └──────────────────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ Route Middleware:                │
                    │ auth:platform                    │
                    └──────────┬───────────────────────┘
                               │
                    ┌──────────▼──────────┐
                    │ Session found?      │
                    │ Firebase user?      │
                    └──────────┬──────────┘
                               │
                    ┌──────────▼──────────┐
                    │ YES - AUTHENTICATED │
                    └──────────┬──────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ VideoController::downloadAudio() │
                    └──────────┬───────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Line 256-262:                   │
                    │ Check Auth::guard('platform')   │
                    │ User authenticated? YES         │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Get video from database         │
                    │ findOrFail($videoId)            │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Check cached audio_url exists?  │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────┐
                    │ NO - Not cached     │
                    └──────────┬──────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Download MP4 from S3/CloudFront │
                    │ file_get_contents($videoUrl)    │
                    │ Save to: storage/app/temp/      │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Convert to MP3 with FFMpeg      │
                    │ • Codec: libmp3lame             │
                    │ • Bitrate: 192 kbps             │
                    │ • Output: storage/app/temp/     │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Upload MP3 to S3                │
                    │ Path: {channelId}/audio/        │
                    │ {videoId}.mp3                   │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Save audio_url to database      │
                    │ video->audio_url = $url         │
                    │ video->save()                   │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Cleanup temp files              │
                    │ unlink($tempVideoPath)          │
                    │ unlink($tempAudioPath)          │
                    └──────────┬──────────────────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ RETURN 200 OK                    │
                    │                                  │
                    │ {                                │
                    │   "success": true,               │
                    │   "audioUrl": "https://cdn...",  │
                    │   "cached": false                │
                    │ }                                │
                    └──────────────────────────────────┘
```

---

## 3. Request Flow - Authenticated User (Cached Download)

```
┌──────────────────────────────────────────────────────────────────┐
│ AUTHENTICATED USER REQUESTS AUDIO DOWNLOAD (ALREADY CONVERTED)   │
└──────────────────────────────┬───────────────────────────────────┘
                               │
                               ▼
                    ┌──────────────────────┐
                    │ POST Request         │
                    │ /video/123/          │
                    │ download-audio       │
                    │ + Session Cookie     │
                    └──────────────────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ Route Middleware:                │
                    │ auth:platform                    │
                    │ (PASS - Session exists)          │
                    └──────────┬───────────────────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ VideoController::downloadAudio() │
                    └──────────┬───────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Check Auth - PASS               │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Get video from database         │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────────────────┐
                    │ Check audio_url?                │
                    │ if ($video->audio_url)          │
                    └──────────┬──────────────────────┘
                               │
                    ┌──────────▼──────────┐
                    │ YES - CACHED!       │
                    │ audio_url exists    │
                    └──────────┬──────────┘
                               │
                               ▼
                    ┌──────────────────────────────────┐
                    │ RETURN IMMEDIATELY 200 OK        │
                    │                                  │
                    │ {                                │
                    │   "success": true,               │
                    │   "audioUrl": "https://cdn...",  │
                    │   "cached": true                 │
                    │ }                                │
                    │                                  │
                    │ ✓ No conversion needed           │
                    │ ✓ No S3 upload needed            │
                    │ ✓ Much faster response           │
                    └──────────────────────────────────┘
```

---

## 4. Authentication Decision Tree

```
                          ┌─────────────────────────────┐
                          │ Audio Download Request      │
                          └──────────────┬──────────────┘
                                         │
                            ┌────────────▼─────────────┐
                            │ Is request authenticated? │
                            │ Check auth:platform       │
                            │ middleware               │
                            └────────┬──────────┬───────┘
                                     │          │
                        ┌────────────▼─┐    ┌──▼──────────────────┐
                        │ YES           │    │ NO                  │
                        │ Middleware    │    │ Middleware returns  │
                        │ passes        │    │ 401 Unauthorized    │
                        └────────┬──────┘    │                     │
                                 │          │ (Request ends here) │
                                 │          └─────────────────────┘
                        ┌────────▼───────────────┐
                        │ Controller method      │
                        │ downloadAudio()        │
                        └────────┬───────────────┘
                                 │
                     ┌───────────▼────────────┐
                     │ Line 256-262:          │
                     │ Explicit auth check    │
                     │ (Double layer)         │
                     └──┬────────────────────┬┘
                        │                    │
                 ┌──────▼──┐          ┌──────▼──────────┐
                 │ YES      │          │ NO              │
                 │ Continue │          │ Return 401      │
                 │ process  │          │ "Please log in" │
                 └──────┬───┘          └────────┬────────┘
                        │                       │
                 ┌──────▼──────────┐     ┌─────▼─────────┐
                 │ Video exists?    │     │ User sees:    │
                 │ findOrFail()     │     │               │
                 └──────┬───────┬───┘     │ HTTP 401      │
                        │       │         │ JSON response │
                        │   ┌───▼────┐    │               │
                        │   │ Not     │    │ Download      │
                        │   │ found?  │    │ prevented     │
                        │   └────┬────┘    └───────────────┘
                        │        │
                 ┌──────▼─┐  ┌──▼─────┐
                 │ Found  │  │ 404    │
                 │ Video  │  │ Error  │
                 │        │  │        │
                 └──┬─────┘  └────────┘
                    │
            ┌───────▼─────────┐
            │ Cached audio?   │
            │ $video->audio_  │
            │ url exists?     │
            └──┬──────────┬───┘
               │          │
          ┌────▼─┐  ┌────▼──────────────┐
          │ YES  │  │ NO               │
          │      │  │ Convert:         │
          │      │  │ • Download MP4   │
          │      │  │ • Convert to MP3 │
          │      │  │ • Upload to S3   │
          │      │  │ • Save URL       │
          └──┬───┘  └────┬─────────────┘
             │           │
       ┌─────▼───┐  ┌────▼──────┐
       │ Return  │  │ Return 200 │
       │ cached  │  │ with new   │
       │ URL     │  │ URL        │
       │ 200 OK  │  │ 200 OK     │
       │ cached: │  │ cached:    │
       │ true    │  │ false      │
       └─────────┘  └────────────┘
```

---

## 5. Security Layers Visualization

```
┌──────────────────────────────────────────────────────────────┐
│                   SECURITY LAYERS                            │
└──────────────────────────────────────────────────────────────┘

LAYER 1: Route Definition
┌──────────────────────────────────────────────────────────────┐
│ Route::middleware(['auth:platform'])->group(function () {   │
│     Route::post('/video/{id}/download-audio', ...)          │
│ });                                                          │
│                                                              │
│ Effect: Route is INSIDE authenticated group                │
│ Protection: Middleware intercepts before controller is hit  │
└──────────────────────────────────────────────────────────────┘
                           ▼

LAYER 2: Middleware Execution
┌──────────────────────────────────────────────────────────────┐
│ auth:platform middleware runs                               │
│ • Checks Laravel session                                    │
│ • Verifies user_id in session                              │
│ • Validates with Firebase provider                         │
│                                                              │
│ Effect: Blocks unauthenticated requests                    │
│ Response: 401 Unauthorized (never reaches controller)      │
└──────────────────────────────────────────────────────────────┘
                           ▼

LAYER 3: Explicit Controller Check
┌──────────────────────────────────────────────────────────────┐
│ if (!Auth::guard('platform')->check()) {                    │
│     return response()->json([                               │
│         'success' => false,                                 │
│         'message' => 'Please log in to download audio'     │
│     ], 401);                                                │
│ }                                                            │
│                                                              │
│ Effect: Second authentication verification                 │
│ Protection: Safety net if middleware is bypassed           │
│ Response: 401 Unauthorized with custom message             │
└──────────────────────────────────────────────────────────────┘
                           ▼

LAYER 4: Session-Based Validation
┌──────────────────────────────────────────────────────────────┐
│ Laravel Sessions + Firebase Provider                        │
│ • Session created by AuthController                        │
│ • Validated on each request                               │
│ • Requires active login                                   │
│ • Tied to user's device/browser                           │
│                                                              │
│ Effect: Continuous authentication verification            │
│ Protection: Session expiration, logout invalidates        │
└──────────────────────────────────────────────────────────────┘
```

---

## 6. Data Flow for Successful Download

```
User (Authenticated)
       │
       ├─ Has valid session
       ├─ Firebase auth token valid
       └─ Passes auth checks
           │
           ▼
   Request reaches VideoController::downloadAudio()
           │
           ├─ Step 1: Verify video exists (findOrFail)
           │          Database Query
           │          │
           │          ▼
           │          PlatformVideo Table
           │          └─ id, firebase_id, channel_id, audio_url
           │
           ├─ Step 2: Check cached audio_url
           │          If exists → Return 200 with URL
           │          If not → Continue to conversion
           │
           ├─ Step 3: Download video from S3
           │          Get: $video->getVideoUrl()
           │          Download to: storage/app/temp/video_{id}_{time}.mp4
           │          Source: CloudFront/S3
           │
           ├─ Step 4: Convert with FFMpeg
           │          Input: storage/app/temp/video_{id}_{time}.mp4
           │          Process: MP4 → MP3 conversion
           │          Settings:
           │          ├─ Codec: libmp3lame
           │          ├─ Bitrate: 192 kbps
           │          └─ Timeout: 3600 seconds
           │          Output: storage/app/temp/audio_{id}_{time}.mp3
           │
           ├─ Step 5: Upload to S3
           │          File: storage/app/temp/audio_{id}_{time}.mp3
           │          Service: S3Service (uploadFile)
           │          Destination: {channelId}/audio/{firebase_id}.mp3
           │          MIME Type: audio/mpeg
           │          │
           │          ▼
           │          AWS S3 Bucket
           │          └─ Returns signed URL via CloudFront
           │
           ├─ Step 6: Cache URL to database
           │          Update: video->audio_url = $url
           │          Execute: video->save()
           │          │
           │          ▼
           │          PlatformVideo Table (audio_url updated)
           │
           ├─ Step 7: Cleanup temp files
           │          Delete: storage/app/temp/video_{id}_{time}.mp4
           │          Delete: storage/app/temp/audio_{id}_{time}.mp3
           │
           └─ Step 8: Return response
              │
              ▼
              HTTP 200 OK
              {
                  "success": true,
                  "audioUrl": "https://d123abc.cloudfront.net/...",
                  "cached": false
              }
              │
              ▼
              Client downloads MP3 from CloudFront
```

---

## 7. Authentication Guard Lifecycle

```
┌─────────────────────────────────────────────────────────────┐
│ PLATFORM GUARD LIFECYCLE                                    │
└─────────────────────────────────────────────────────────────┘

INITIALIZATION
│
├─ Guard Name: 'platform'
├─ Driver: 'session'
├─ Provider: 'platform_users'
├─ User Model: App\Models\PlatformUser
└─ Auth Driver: 'firebase'

LOGIN PROCESS
│
├─ User visits /auth/login
├─ Submits Firebase ID token
│
├─ AuthController::login() called
│   ├─ Validates idToken parameter
│   ├─ Calls Auth::guard('platform')->attempt($credentials)
│   ├─ Firebase provider validates token
│   │  └─ Calls Firebase SDK
│   │     └─ Verifies token signature
│   │        └─ Returns user data if valid
│   │
│   ├─ Session created on successful auth
│   │  └─ session()->regenerate()
│   │     └─ Stores user_id in session
│   │
│   └─ Return 200 with redirect URL
│
└─ User now has active session

AUTHENTICATION CHECK (Each Request)
│
├─ Request arrives with session cookie
├─ Laravel retrieves session data
├─ auth:platform middleware runs
│  ├─ Checks if session exists
│  ├─ Checks if user_id in session
│  ├─ Uses firebase provider to load user
│  │
│  ├─ If valid → Auth::check() returns true
│  │            Auth::id() returns user ID
│  │            Auth::user() returns user object
│  │
│  └─ If invalid → Auth::check() returns false
│                  Returns 401 Unauthorized

LOGOUT PROCESS
│
├─ User visits /auth/logout
├─ AuthController::logout() called
│  ├─ Auth::guard('platform')->logout()
│  ├─ session()->invalidate()
│  ├─ session()->regenerateToken()
│  └─ Session destroyed
│
└─ User no longer authenticated
   Future requests return 401

CHECKING AUTHENTICATION IN CODE
│
├─ Auth::guard('platform')->check()
│  └─ Returns true/false
│
├─ Auth::guard('platform')->id()
│  └─ Returns user ID (or null)
│
├─ Auth::guard('platform')->user()
│  └─ Returns user object (or null)
│
└─ Current example in downloadAudio():
   if (!Auth::guard('platform')->check()) {
       return response()->json([...], 401);
   }
```

---

## 8. File Organization Map

```
JewTubePanel/
│
├─ routes/
│  └─ web.php
│     ├─ Line 174-191: Protected route group (auth:platform)
│     └─ Line 179: download-audio route definition
│
├─ app/
│  ├─ Http/
│  │  ├─ Controllers/
│  │  │  └─ Platform/
│  │  │     ├─ VideoController.php
│  │  │     │  ├─ Line 253-376: downloadAudio() method
│  │  │     │  ├─ Line 256-262: Auth check (returns 401)
│  │  │     │  ├─ Line 265-374: Processing logic
│  │  │     │  └─ Line 109-251: like() & dislike() (similar pattern)
│  │  │     │
│  │  │     └─ AuthController.php
│  │  │        ├─ Line 22-53: login() method
│  │  │        ├─ Line 32-33: Session creation
│  │  │        └─ Line 55-69: logout() method
│  │  │
│  │  └─ Middleware/
│  │     └─ (auth:platform handled by Laravel)
│  │
│  ├─ Models/
│  │  ├─ PlatformUser.php
│  │  │  └─ Firebase-based user model for platform guard
│  │  │
│  │  └─ PlatformVideo.php
│  │     └─ Database model with audio_url field
│  │
│  └─ Services/
│     └─ Api/
│        └─ S3Service.php
│           └─ uploadFile() method for S3 storage
│
├─ config/
│  └─ auth.php
│     ├─ Line 47-50: platform guard definition
│     ├─ Line 79-82: platform_users provider (firebase driver)
│     └─ Database session storage config
│
└─ storage/
   └─ app/
      └─ temp/
         └─ (Temporary MP4/MP3 files during conversion)
```

---

## Summary

**The system prevents unauthorized audio downloads through:**

1. Route-level middleware blocking unauthenticated access
2. Explicit controller-level authentication verification
3. Firebase token validation
4. Session-based protection
5. Consistent 401 responses

**This is secure, intentional, and working correctly.**

