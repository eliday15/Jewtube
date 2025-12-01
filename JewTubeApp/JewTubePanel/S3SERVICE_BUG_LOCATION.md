# S3Service Bug Location - Exact Code to Fix

## Problem Summary
S3Service uses the wrong S3 disk configuration, causing videos to upload to the wrong bucket.

---

## Bug Location

**File**: `app/Services/Api/S3Service.php`
**Lines**: 50-51
**Severity**: CRITICAL

---

## Current Code (BROKEN)

```php
<?php

namespace App\Services\Api;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use FFMpeg\FFMpeg;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class S3Service
{
    private $s3Client;
    private $bucket;

    public function __construct()
    {
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => env('AWS_DEFAULT_REGION'),
            'credentials' => [
                'key' => env('AWS_ACCESS_KEY_ID'),
                'secret' => env('AWS_SECRET_ACCESS_KEY'),
            ],
        ]);

        // Leer el bucket desde la configuración
        $this->bucket = env('AWS_BUCKET');
    }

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

            // ❌ LINE 50 - WRONG DISK
            $result = Storage::disk('s3')->put($path, $content, $options);

            if ($result) {
                // ❌ LINE 51 - WRONG DISK
                return Storage::disk('s3')->url($path);
            }

            throw new \Exception('Failed to upload to S3');
        } catch (\Exception $e) {
            \Log::error('S3 upload failed: ' . $e->getMessage());
            throw new \Exception('Failed to upload file to S3: ' . $e->getMessage());
        }
    }
    
    // ... rest of class
}
```

---

## Fixed Code (CORRECT)

```php
<?php

namespace App\Services\Api;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use FFMpeg\FFMpeg;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class S3Service
{
    private $s3Client;
    private $bucket;

    public function __construct()
    {
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => env('AWS_DEFAULT_REGION'),
            'credentials' => [
                'key' => env('AWS_ACCESS_KEY_ID'),
                'secret' => env('AWS_SECRET_ACCESS_KEY'),
            ],
        ]);

        // Leer el bucket desde la configuración
        $this->bucket = env('AWS_BUCKET');
    }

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

            // ✅ LINE 50 - CORRECT DISK
            $result = Storage::disk('s3_videos')->put($path, $content, $options);

            if ($result) {
                // ✅ LINE 51 - CORRECT DISK
                return Storage::disk('s3_videos')->url($path);
            }

            throw new \Exception('Failed to upload to S3');
        } catch (\Exception $e) {
            \Log::error('S3 upload failed: ' . $e->getMessage());
            throw new \Exception('Failed to upload file to S3: ' . $e->getMessage());
        }
    }
    
    // ... rest of class
}
```

---

## What Changed

### Line 50
**Before**: `$result = Storage::disk('s3')->put($path, $content, $options);`
**After**: `$result = Storage::disk('s3_videos')->put($path, $content, $options);`

### Line 51
**Before**: `return Storage::disk('s3')->url($path);`
**After**: `return Storage::disk('s3_videos')->url($path);`

---

## Why This Matters

### Disk Configuration Comparison

**`s3` disk** (current - WRONG):
```php
'key' => env('AWS_ACCESS_KEY_ID'),           // Regular AWS account
'secret' => env('AWS_SECRET_ACCESS_KEY'),    // Regular AWS account
'region' => env('AWS_DEFAULT_REGION'),       // us-east-2
'bucket' => env('AWS_BUCKET'),               // jewtube-courses
'url' => NOT SET                             // Defaults to S3 domain
```

Result: https://jewtube-courses.s3.amazonaws.com/...

**`s3_videos` disk** (configured - CORRECT):
```php
'key' => env('AWS_VIDEOS_ACCESS_KEY_ID'),           // Video account
'secret' => env('AWS_VIDEOS_SECRET_ACCESS_KEY'),    // Video account
'region' => env('AWS_VIDEOS_DEFAULT_REGION'),       // us-west-2
'bucket' => env('AWS_VIDEOS_BUCKET'),               // video-origin-cdn
'url' => env('AWS_VIDEOS_CUSTOM_URL'),              // CloudFront URL
```

Result: https://dpaskz9rj5m2w.cloudfront.net/...

---

## Impact

### Before Fix (Current)
```
Upload Video to Channel 69
  ↓
S3Service uses Storage::disk('s3')
  ↓
File uploaded to: s3://jewtube-courses/69/videos/xyz.mp4
  ↓
URL stored in DB: https://jewtube-courses.s3.amazonaws.com/69/videos/xyz.mp4
  ↓
Model converts to: https://dpaskz9rj5m2w.cloudfront.net/69/videos/xyz.mp4
  ↓
Browser requests CloudFront URL
  ↓
CloudFront tries to fetch from video-origin-cdn bucket (origin)
  ↓
❌ File not found (it's in jewtube-courses bucket)
  ↓
404 Error - Broken Video/Thumbnail
```

### After Fix
```
Upload Video to Channel 69
  ↓
S3Service uses Storage::disk('s3_videos')
  ↓
File uploaded to: s3://video-origin-cdn/69/videos/xyz.mp4
  ↓
URL stored in DB: https://dpaskz9rj5m2w.cloudfront.net/69/videos/xyz.mp4
  ↓
Model returns as-is
  ↓
Browser requests CloudFront URL
  ↓
CloudFront fetches from video-origin-cdn bucket (origin)
  ↓
✅ File found and served via CDN
```

---

## Test After Applying Fix

### Quick Test
1. Upload a new video to channel 69
2. Check database:
   ```sql
   SELECT video_url, thumbnail_url FROM platform_videos WHERE channel_id = 69 ORDER BY id DESC LIMIT 1;
   ```
3. Verify URL starts with: `https://dpaskz9rj5m2w.cloudfront.net/`
4. Verify file exists in AWS bucket: `video-origin-cdn/69/videos/`
5. Test playback on watch page

### Verification Commands

Check database for CloudFront URLs:
```sql
SELECT id, channel_id, video_url, thumbnail_url 
FROM platform_videos 
WHERE channel_id = 69 
AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
LIMIT 5;
```

Should show URLs like:
- `https://dpaskz9rj5m2w.cloudfront.net/69/videos/...`
- `https://dpaskz9rj5m2w.cloudfront.net/69/thumbnails/...`

NOT like:
- `https://jewtube-courses.s3.amazonaws.com/...`
- `https://video-origin-cdn.s3.amazonaws.com/...`

---

## Files to Review

1. **Bug Location**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/Api/S3Service.php`
2. **Configuration**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/config/filesystems.php`
3. **Environment**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/.env`
4. **Full Analysis**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/CHANNEL_69_MISSING_MEDIA_DEBUG.md`

---

## Checklist

- [ ] Open `app/Services/Api/S3Service.php`
- [ ] Find line 50 and change `'s3'` to `'s3_videos'`
- [ ] Find line 51 and change `'s3'` to `'s3_videos'`
- [ ] Save the file
- [ ] Clear Laravel cache: `php artisan cache:clear`
- [ ] Test by uploading new video to channel 69
- [ ] Verify CloudFront URLs in database
- [ ] Verify video plays and thumbnail loads

---

**Status**: READY TO FIX
**Complexity**: TRIVIAL (2 lines)
**Risk**: LOW
**Test Time**: ~10 minutes
