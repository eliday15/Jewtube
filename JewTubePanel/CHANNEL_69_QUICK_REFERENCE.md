# Channel 69 Missing Media - Quick Reference

## TL;DR

**Issue**: Videos from channel 69 have missing thumbnails and videos
**Root Cause**: S3Service uses wrong S3 disk configuration
**Impact**: Videos uploaded to wrong bucket, CloudFront URLs point to non-existent files
**Fix Time**: 5 minutes

---

## The Bug

**File**: `app/Services/Api/S3Service.php` (Lines 50-51)

```php
// WRONG - Uses 's3' disk (jewtube-courses bucket, no CloudFront)
$result = Storage::disk('s3')->put($path, $content, $options);
return Storage::disk('s3')->url($path);

// CORRECT - Should use 's3_videos' disk (video-origin-cdn bucket, CloudFront)
$result = Storage::disk('s3_videos')->put($path, $content, $options);
return Storage::disk('s3_videos')->url($path);
```

---

## Upload Flow (BROKEN)

```
User Uploads Video to Channel 69
    ↓
UploadController->store()
    ↓
S3Service->uploadFile()
    ↓
Storage::disk('s3')     ❌ WRONG DISK
    ↓
S3 Bucket: jewtube-courses (not video-origin-cdn)
    ↓
Returned URL: https://jewtube-courses.s3.amazonaws.com/69/videos/xyz.mp4
    ↓
Stored in Database
    ↓
Model constructs CloudFront URL from stored path
    ↓
CloudFront requests file from bucket (doesn't exist)
    ↓
404 - File Not Found - Thumbnail/Video Broken
```

---

## Upload Flow (AFTER FIX)

```
User Uploads Video to Channel 69
    ↓
UploadController->store()
    ↓
S3Service->uploadFile()
    ↓
Storage::disk('s3_videos')     ✅ CORRECT DISK
    ↓
S3 Bucket: video-origin-cdn (with CloudFront distribution)
    ↓
Returned URL: https://dpaskz9rj5m2w.cloudfront.net/69/videos/xyz.mp4
    ↓
Stored in Database
    ↓
Model returns URL as-is (already CloudFront)
    ↓
Browser requests from CloudFront
    ↓
✅ File Found and Served via CDN
```

---

## URL Patterns

### Expected (After Fix)
```
Thumbnail: https://dpaskz9rj5m2w.cloudfront.net/69/thumbnails/{videoId}.png
Video: https://dpaskz9rj5m2w.cloudfront.net/69/videos/{videoId}.m3u8
```

### Actual (With Bug)
```
Likely: https://jewtube-courses.s3.amazonaws.com/69/videos/{videoId}.mp4
Model converts to: https://dpaskz9rj5m2w.cloudfront.net/69/videos/{videoId}.mp4
But file doesn't exist on CloudFront (originally uploaded to jewtube-courses)
```

---

## Configuration Status

| Item | Status | Details |
|------|--------|---------|
| AWS_VIDEOS_BUCKET | ✅ | video-origin-cdn |
| AWS_VIDEOS_CUSTOM_URL | ✅ | dpaskz9rj5m2w.cloudfront.net |
| s3_videos disk config | ✅ | Correctly configured for CloudFront |
| S3Service disk usage | ❌ | Uses 's3' instead of 's3_videos' |

---

## Why Only Channel 69?

Not necessarily. The bug affects ALL new uploads, but:

- **Old videos** (Firebase migration) may have correct stored URLs
- **Channel 69** videos may have been uploaded after the S3 disk switch
- **Different channels** may have been affected at different times

---

## How to Verify

### Check Database

```sql
-- See what's stored for channel 69
SELECT id, video_url, thumbnail_url 
FROM platform_videos 
WHERE channel_id = 69 
LIMIT 5;
```

**Look for**:
- URLs with `jewtube-courses.s3` → Uploaded to wrong bucket
- URLs with `dpaskz9rj5m2w.cloudfront.net` → Correct bucket
- NULL/empty → Missing URLs

### Check S3 Buckets

1. **jewtube-courses bucket**:
   - Navigate to `69/videos/` and `69/thumbnails/`
   - If files exist here, they're in the wrong place

2. **video-origin-cdn bucket**:
   - Navigate to `69/videos/` and `69/thumbnails/`
   - If empty, files never made it to CloudFront

---

## The Fix (Minimal Change)

**File**: `app/Services/Api/S3Service.php`

**Lines 50-51** - Change from:
```php
$result = Storage::disk('s3')->put($path, $content, $options);

if ($result) {
    return Storage::disk('s3')->url($path);
}
```

**To**:
```php
$result = Storage::disk('s3_videos')->put($path, $content, $options);

if ($result) {
    return Storage::disk('s3_videos')->url($path);
}
```

**That's it!** Just change `'s3'` to `'s3_videos'` in two places.

---

## After The Fix

### Immediate
- New uploads will go to correct S3 bucket
- New uploads will get CloudFront URLs
- New uploads will work properly

### For Existing Channel 69 Videos
- Can access via CloudFront if files are in `video-origin-cdn` bucket
- If files are in `jewtube-courses` bucket, need to move them OR update URLs in database

### Database Cleanup (Optional)

If you need to fix existing URLs:

```sql
-- Update channel 69 videos with wrong bucket path
UPDATE platform_videos
SET video_url = REPLACE(video_url, 
    'https://jewtube-courses.s3',
    'https://video-origin-cdn.s3')
WHERE channel_id = 69 AND video_url LIKE '%jewtube-courses%';

UPDATE platform_videos
SET thumbnail_url = REPLACE(thumbnail_url,
    'https://jewtube-courses.s3',
    'https://video-origin-cdn.s3')
WHERE channel_id = 69 AND thumbnail_url LIKE '%jewtube-courses%';
```

---

## Testing After Fix

1. Upload new video to channel 69
2. Check database for CloudFront URL
3. Verify file in S3 bucket: `video-origin-cdn/69/videos/`
4. Test playback on watch page
5. Verify thumbnail loads

---

## Files to Review

1. **The Bug**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/Api/S3Service.php`
2. **Working Models**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformVideo.php`
3. **Correct Config**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/config/filesystems.php`
4. **Full Analysis**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/CHANNEL_69_MISSING_MEDIA_DEBUG.md`

---

## Impact

**Severity**: HIGH - Affects all video uploads

**Affected Users**: Anyone uploading to any channel after S3 disk misconfiguration

**Data Loss**: NO - Files are in S3, just in wrong bucket

**Fix Complexity**: TRIVIAL - 2 line change

**Test Time**: ~10 minutes

