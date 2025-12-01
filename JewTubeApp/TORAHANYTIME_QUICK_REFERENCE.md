# TorahAnytimeFetchLatest - Quick Reference Guide

## Command Usage

```bash
# Basic fetch (200 lectures)
php artisan torahanytime:fetch-latest

# Custom limit
php artisan torahanytime:fetch-latest --limit=50

# Pagination
php artisan torahanytime:fetch-latest --limit=200 --offset=200

# Dry run (no saves)
php artisan torahanytime:fetch-latest --dry-run
```

## Data Flow at a Glance

```
API → MySQL (lectures) + Firestore (all_videos + channels update)
       ↓
    CommandLog tracking
```

## Key Write Operations

### 1. MySQL: lectures table
```php
Lecture::create([
    'external_id'       => int,
    'title'             => string,
    'speaker_name_first' => string|null,
    'speaker_name_last' => string|null,
    'speaker_title'     => string|null,
    'video_url'         => string|null,
    'audio_url'         => string|null,
    'video_duration'    => int (seconds!),
    'thumbnail_url'     => string|null,
    'slug'              => string|null,
    'date_recorded'     => date string (Y-m-d),
    'date_to_show'      => datetime string (Y-m-d H:i:s),
    'female'            => bool,
    'language_name'     => string|null,
]);
```

### 2. Firestore: all_videos
```php
[
    'id'            => '20-char-random-id',
    'category'      => 'matched-category-name',
    'channelID'     => 'firestore-channel-id',
    'channelName'   => 'hebrew-or-english-name',
    'channelImage'  => 'profile-url',
    'videoTitle'    => 'lecture-title',
    'videoURL'      => 'https://...' or null,
    'audioURL'      => 'https://...' or null,
    'thumbNail'     => 'https://ta-lectures...',
    'videoduration' => int (milliseconds!),
    'views'         => rand(1000, 10000),
    'language'      => 'Hebrew' (default),
    'uploadTime'    => DateTime,
    'isMp4'         => bool,
    'isPublic'      => true,
    'ta'            => true,
    'ta_lecture_id' => 'original-api-id-as-string',
    'speaker_name'  => 'full-speaker-name',
    'date_recorded' => 'ISO-string',
]
```

### 3. Firestore: channels update
```php
updateDocument('channels', $channelId, [
    ['path' => 'recentUploadTime', 'value' => DateTime()],
    ['path' => 'recentvideoslist', 'value' => [$data]], // OVERWRITES!
]);
```

## Important Data Conversions

| Field | Source | MySQL | Firestore |
|-------|--------|-------|-----------|
| duration | API (seconds) | seconds | milliseconds × 1000 |
| uploadTime | generated | - | DateTime object |
| views | generated | - | random 1000-10000 |
| thumbnail_url | API | string or null | string or null |

## Duplicate Prevention

```
1. Check MySQL: external_id UNIQUE constraint
2. Check Firestore: query ta_lecture_id field
3. Check API: no video_url AND no audio_url → skip
```

## Speaker Matching (3 Phases)

```
Phase 1: Exact Hebrew name map → channel with Hebrew name
Phase 2: Exact English match → case-insensitive exact
Phase 3: Similarity match → 80% for map, 85% for channels
         (or 75% if last name matches)

Min score: 75% or SKIP
```

## Category Matching

```
Get API category → similar_text() all Firestore categories
Default: "Torah Classes" if < 80% match
```

## Critical Fields (Unique Keys)

**MySQL lectures:**
- `external_id` - UNIQUE constraint on TorahAnytime ID

**Firestore all_videos:**
- `ta_lecture_id` - String version of external_id (for duplicate check)
- `id` - Generated 20-char ID (primary document ID)

## Error Scenarios

| Error | Result | CommandLog |
|-------|--------|-----------|
| API fails | Exit, mark failed | markFailed() |
| Duplicate (either system) | Skip lecture | skipVideo('reason') |
| No video/audio URL | Skip lecture | skipVideo('no_media_url') |
| Channel match < 75% | Skip lecture | skipVideo('no_channel_match') |
| Firestore write fails | Continue, silent | Log info |

## Logging

All progress tracked in Firestore `command_logs` collection:
- Started time
- Status (running/completed/failed)
- Statistics (fetched, added, skipped, failed)
- Videos added list (with ID and title)
- Videos skipped list (with reason)
- Errors list
- Command options used

## Performance Notes

1. Fetches ALL channels on startup (not paginated)
2. Fetches ALL categories on startup
3. For each lecture, queries all videos for duplicate check (in-memory filtering)
4. Duration conversion: 1000x multiplier
5. String similarity: O(n²) algorithm

## Field Name Case Sensitivity

**API returns:** `speaker_name_first`, `speaker_name_last`, `speaker_title`
**Stored in MySQL as:** `speaker_name_first`, `speaker_name_last`, `speaker_title` (exact match)
**Stored in Firestore as:** Combined into `speaker_name` (full name)

## Firestore REST API Limitations

- ❌ arrayUnion not supported
- ❌ No transactional writes
- ✅ PATCH to update fields
- ✅ POST with documentId to create

When updating `recentvideoslist`, the entire array is REPLACED, not appended.

## Hardcoded Values

```php
Project ID: 1 (TorahAnytime API)
Memory limit: 512M
Random views: 1000-10000 range
Duration conversion: × 1000
Video domain: https://ta-lectures...
Thumbnail domain: https://ta-lectures...
Default language: 'Hebrew'
Default category: 'Torah Classes'
```

## Services Used

```
FirebaseFirestoreService
├─ FirestoreRestService (base)
│  ├─ getDocuments($collection)
│  ├─ query($collection, $conditions)
│  ├─ setDocument($collection, $id, $data)
│  ├─ updateDocument($collection, $id, $updates)
│  └─ generateId($collection)

Models
├─ Lecture (Eloquent) → MySQL
├─ Video (Firebase) → Read only
├─ Channel (Firebase) → Read + Update
└─ CommandLog (Firebase) → Create + Save
```

## Files to Modify for Changes

1. **API endpoint**: Line 54 in TorahAnytimeFetchLatest
2. **Hebrew names map**: Lines 76-120
3. **Duplicate field names**: Lines 126, 136 (ta_lecture_id)
4. **Channel matching logic**: Lines 157-273
5. **Category matching**: Lines 275-288
6. **Firestore data structure**: Lines 291-330
7. **MySQL data structure**: Lines 306
8. **Channel update**: Lines 331-334

## Database Structure for Reference

**lectures table:**
```sql
id (BIGINT PK)
external_id (BIGINT UNIQUE)
title (VARCHAR 255)
speaker_name_first (VARCHAR 255, NULL)
speaker_name_last (VARCHAR 255, NULL)
speaker_title (VARCHAR 255, NULL)
video_url (VARCHAR 255, NULL)
audio_url (VARCHAR 255, NULL)
video_duration (INT, NULL) ← SECONDS
thumbnail_url (VARCHAR 255, NULL)
slug (VARCHAR 255, NULL)
date_recorded (TIMESTAMP, NULL)
date_to_show (TIMESTAMP, NULL)
female (BOOLEAN, default false)
language_name (VARCHAR 255, NULL)
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
```

