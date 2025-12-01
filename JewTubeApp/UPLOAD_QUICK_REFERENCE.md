# Video Upload System - Quick Reference Guide

## Status at a Glance
- **Overall**: 70% Complete
- **Core Flow**: WORKING (File → S3 → Firestore)
- **Frontend**: WORKING (Form + Upload)
- **Critical Missing**: Algolia search indexing
- **Main Issue**: No video conversion/processing

---

## Core Upload Path

```
User Form
   ↓
POST /upload (UploadController@store)
   ↓
[Validate] ✅
   ↓
[Upload Video to S3] ✅
   ↓
[Upload Thumbnail to S3] ✅
   ↓
[Extract Duration with FFmpeg] ⚠️ (fragile)
   ↓
[Create Firestore Document] ✅
   ↓
[Increment Channel Counter] ✅
   ↓
[Index in Algolia] ❌ TODO
   ↓
[Send Notifications] ❌ TODO
   ↓
Redirect to Watch Page ✅
```

---

## Key Files

| File | Purpose | Status |
|------|---------|--------|
| `UploadController.php` | Main upload logic | ✅ Working |
| `upload.blade.php` | Frontend form | ✅ Working |
| `S3Service.php` | File upload to S3 | ✅ Working |
| `VideoService.php` | Duration extraction | ⚠️ Fragile |
| `FirestoreRestService.php` | Firestore API | ✅ Working |
| `Video.php` | Video model | ✅ Working |

---

## What's Working

### ✅ File Validation
- MP4, MOV, AVI, WMV, FLV accepted
- Max 2GB file size
- Proper MIME type checking

### ✅ S3 Upload
- Both video and thumbnail upload
- CloudFront CDN integration
- URL generation with proper paths

### ✅ Firestore Document
- UUID-based IDs
- All metadata stored
- Timestamp format correct (RFC 3339)
- Channel reference maintained

### ✅ Authentication
- Platform auth guard applied
- Channel ownership verified
- User isolation enforced

### ✅ Frontend UX
- Drag-and-drop support
- Progress bar
- Character counters
- File preview
- Validation feedback

---

## What's Broken/Missing

### ❌ CRITICAL: Algolia Search
**File**: UploadController.php line 149
**Issue**: Videos uploaded but can't be found in search
**Fix Needed**: Call Algolia indexing service

### ❌ CRITICAL: Video Processing
**Issue**: No conversion of non-MP4 files
**Impact**: Only MP4 files work reliably
**Fix Needed**: Implement video conversion pipeline

### ⚠️ HIGH: FFmpeg Duration
**File**: VideoService.php
**Issue**: Shell parsing fragile, FFmpeg dependency
**Impact**: Videos may have duration = 0
**Fix Needed**: Use proper FFmpeg library or external service

### ❌ MEDIUM: Notifications
**File**: UploadController.php line 150
**Issue**: Subscribers not notified of new uploads
**Impact**: Low engagement with new content
**Fix Needed**: Send Firebase Cloud Messages to subscribers

### ❌ MEDIUM: Large File Support
**Issue**: No chunked upload, big files timeout
**Impact**: Upload limited to ~100MB reliably
**Fix Needed**: Implement resumable uploads

### ❌ MEDIUM: Error Messages
**Issue**: Frontend doesn't show validation errors
**Impact**: User confusion on failed upload
**Fix Needed**: Show validation error details on form

---

## How to Test Upload

### Manual Testing
1. Navigate to `/upload` when logged in
2. Select a channel
3. Upload small MP4 file (5MB)
4. Check that:
   - ✅ File uploaded to S3
   - ✅ Firestore document created
   - ✅ Video appears in /watch/{id}
   - ❌ Video appears in /search (won't work - Algolia missing)

### Debug Command
```bash
# Check upload limits
curl http://localhost:8081/api/test-upload/limits

# Test file upload
curl -F 'file=@video.mp4' http://localhost:8081/api/test-upload
```

### Check Logs
```bash
php artisan pail  # Real-time logs

# Or check file
tail -100 storage/logs/laravel.log | grep -i upload
```

---

## Configuration Needed

### .env Variables
```env
# AWS/S3
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=jewtubeapp

# Firebase
FIREBASE_PROJECT_ID=your_project
FIREBASE_CREDENTIALS=path/to/service-account.json
FIREBASE_API_KEY=your_api_key

# Algolia (for search indexing)
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_secret
ALGOLIA_INDEX_NAME=videos
```

---

## Most Critical Fix

**Implement Algolia Search Indexing** in UploadController:

```php
// After line 149, add:
// TODO code
$video->index();  // or similar Algolia call
```

This single fix would make newly uploaded videos searchable immediately.

---

## Performance Notes

### Recent Optimizations
- ✅ Firestore credentials now singleton (cached per process)
- ✅ Pagination support for 300+ documents
- ✅ queryLimited() method for efficient queries
- ✅ CloudFront CDN for video delivery

### Known Issues
- ⚠️ FFmpeg may fail on server without ffmpeg installed
- ⚠️ Large uploads (1GB+) may timeout without chunking
- ⚠️ Firestore API calls per-request (not batched)

---

## Related Features

### Channels
- Users can create/manage multiple channels
- Only approved channels can upload
- Video count tracked per channel

### Videos
- Firestore collection: `all_videos`
- Fields: title, description, duration, views, etc.
- Supports public/unlisted/private visibility

### Timestamps
- Stored as Firestore Timestamp (RFC 3339)
- Compatible with Flutter app
- Supports ordering and filtering

---

## Debugging Checklist

If upload fails:
1. ✅ Check user is logged in and has approved channel
2. ✅ Check .env has AWS credentials
3. ✅ Check .env has Firebase credentials
4. ✅ Check S3 bucket exists and is accessible
5. ✅ Check file is valid MP4 (or supported format)
6. ✅ Check disk space on server
7. ⚠️ Check FFmpeg installed if getting duration errors
8. ❌ Note: Search won't work (Algolia not implemented)

---

## Next Steps Priority

1. **Immediate** (to make uploads appear in search)
   - Implement Algolia indexing

2. **Important** (to make uploads more reliable)
   - Robust FFmpeg duration extraction
   - Subscriber notifications
   - Better error messages

3. **Soon** (to handle more content)
   - Chunked upload for large files
   - Video format conversion

4. **Eventually** (for polish)
   - Automatic thumbnail generation
   - Multiple quality versions
   - Admin approval workflow

