# YoutubeFetchLatest - Quick Reference

## What It Does (In One Sentence)
Fetches 10 latest videos from 23 hardcoded YouTube channels, downloads them via yt-dlp, uploads to S3, and writes metadata to both MySQL and Firestore with dual-write pattern.

---

## File Location
`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Console/Commands/YoutubeFetchLatest.php`

---

## Collections & Tables Modified

### Firestore Collections
1. **all_videos** - Main video documents (20+ fields each)
2. **channels** - Updates recent upload time and video list
3. **command_logs** - Execution history tracking

### MySQL Tables
1. **youtube_videos** - Duplicate detection and metadata tracking

---

## Critical Issues Found

| Line | Issue | Severity | Fix |
|------|-------|----------|-----|
| 161 | `uploadTime = new \DateTime()` (should be YouTube publish time) | HIGH | Use `$yt['snippet']['publishedAt']` |
| 173 | Array overwrite on `recentvideoslist` (doesn't append) | HIGH | Remove or implement proper arrayUnion |
| 165 | `views = rand(1000, 10000)` (fake metrics) | MEDIUM | Use real YouTube view count or remove |
| 36-63 | Hardcoded 23 channel IDs (requires code change to add) | MEDIUM | Store in database |
| 152-168 | No validation before Firestore write | MEDIUM | Add Video::isValid() check |
| 120-128 | No retry logic (silent failures) | MEDIUM | Implement job queue |
| 159 | `language = 'Hebrew'` hardcoded | LOW | Store per channel |

---

## Data Flow Diagram

```
YouTube API (23 channels × 10 videos)
        ↓
Download via yt-dlp
        ↓
Upload to S3 (CloudFront CDN)
        ↓
    ┌───┴────┐
    ↓        ↓
MySQL      Firestore
    ↓        ↓
youtube_   all_videos
videos     channels
table      command_logs
```

---

## Write Operations Summary

### All Videos Collection (Firestore)
```
setDocument('all_videos', $id, {
    videoTitle, videoURL, videoURL, thumbNail,
    channelID, channelName, channelImage,
    category, language, videoduration,
    views, uploadTime, isPublic, isMp4,
    youtube_video_id, ta, id
})
```

### YouTube Videos Table (MySQL)
```
INSERT INTO youtube_videos (
    youtube_video_id, title, thumbnail_url,
    video_url, channel_id, channel_name,
    slug, published_at
)
```

### Channels Collection (Firestore)
```
updateDocument('channels', $channelId, [
    'recentUploadTime' => now(),
    'recentvideoslist' => [$videoData]  // OVERWRITES!
])
```

---

## Field Mapping: YouTube API → Storage

| YouTube API | Firestore | MySQL | Notes |
|------------|-----------|-------|-------|
| `id.videoId` | `youtube_video_id` | `youtube_video_id` | Consistent |
| `snippet.title` | `videoTitle` | `title` | HTML decoded |
| `snippet.publishedAt` | ❌ WRONG (uses now()) | `published_at` | BUG! |
| `snippet.thumbnails.high.url` | `thumbNail` | `thumbnail_url` | YouTube URL |
| N/A | `videoURL` | `video_url` | S3 CloudFront URL |
| N/A | `videoduration` | ❌ Not stored | FFmpeg extracted |
| N/A | `views` | ❌ Not stored | Random 1000-10000 |

---

## Service Classes Used

### FirebaseFirestoreService
- `setDocument(collection, id, data)` - Create/update document
- `updateDocument(collection, id, updates)` - Partial update
- `query(collection, conditions)` - Search by field
- `getDocument(collection, id)` - Fetch single doc
- `generateId(collection)` - Generate 20-char ID

### FirestoreRestService (Base)
- Uses REST API (no gRPC)
- Pagination: 300 docs per page
- Converts PHP ↔ Firestore value formats

---

## Duplicate Detection

```php
// Check 1: MySQL (Line 98-103)
YoutubeVideo::where('youtube_video_id', $videoId)->exists()

// Check 2: Firestore (Line 106-115)
$this->firestoreService->query('all_videos', [
    ['field' => 'youtube_video_id', 'op' => 'EQUAL', 'value' => $videoId]
])

// Both must pass for video to be processed
```

---

## Performance Bottlenecks

1. **yt-dlp Download** - Slowest, blocks until file downloaded
2. **Firestore Query** - Duplicates detection queries entire collection
3. **Sequential Processing** - No parallel/batch operations
4. **No Caching** - Channel data fetched per video
5. **Rate Limiting** - 60 second sleep between 23 channels

---

## Error Handling

- ❌ No retry logic
- Download failures → Log and skip
- Channel fetch failures → Log and skip
- S3 upload failures → Log and skip (return null)
- FFmpeg failures → Exception thrown
- Global exception → Mark command failed

---

## Models Used

| Model | Location | Type | Collection |
|-------|----------|------|-----------|
| `YoutubeVideo` | `app/Models/YoutubeVideo.php` | Eloquent | `youtube_videos` (MySQL) |
| `CommandLog` | `app/Models/CommandLog.php` | Firebase | `command_logs` (Firestore) |
| `Video` | `app/Models/Video.php` | Firebase | `all_videos` (Firestore) |
| `Channel` | `app/Models/Channel.php` | Firebase | `channels` (Firestore) |

---

## Channel Mappings (Hardcoded)

23 YouTube channels mapped to Firestore IDs:
```
'UCgApn8_gjpkBGfoL1IUlo4Q' => '6CnTy00NyELhySLv8NMc',    // Hidabroot (English)
'UCWST0XCpm732TKZbAp8vE2Q' => 'vpiJmYrtC0OncgIPKZKE',    // הלויין של מרן
... 21 more mappings ...
```

Each maps to Firestore channel document ID (required to update channels collection).

---

## Command Logging

Tracked in `command_logs` collection (Firestore):
- `command_name` - 'youtube:fetch-latest'
- `status` - 'running' | 'completed' | 'failed'
- `statistics` - videos_fetched, videos_added, videos_skipped, videos_failed
- `videos_added[]` - Array of {id, title, added_at}
- `videos_skipped[]` - Array of {id, reason}
- `errors[]` - Array of error messages
- `started_at`, `completed_at`, `duration_seconds`

---

## Next Steps to Fix

### Critical (Do First)
1. Change line 161: Use `$yt['snippet']['publishedAt']` not `new \DateTime()`
2. Remove or fix lines 171-174: Channel update array overwrite

### High Priority
3. Add data validation before line 170
4. Store channel mappings in database
5. Implement job queue for downloads

### Medium Priority
6. Add retry logic
7. Cache channel data
8. Remove hardcoded language
9. Add real view counts

### Low Priority
10. Implement parallel processing
11. Add Firestore indexes

---

## Testing Points

- [ ] Verify upload time matches YouTube publish time (not current time)
- [ ] Verify channel gets multiple videos (check recentvideoslist not overwritten)
- [ ] Verify MySQL and Firestore stay in sync
- [ ] Verify duplicate detection works in both systems
- [ ] Verify download retry on failures
- [ ] Verify S3 URL format and CloudFront access

