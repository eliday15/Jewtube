# YouTube & TorahAnytime Commands - Quick Fix Guide

## Current Status Visual

```
┌─────────────────────────────────────────────────────────────────┐
│                    COMMAND ARCHITECTURE                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  Active Commands (PROBLEMATIC - Firebase-based)                │
│  ├── youtube:fetch-latest         [🔴 STILL USES FIREBASE]    │
│  │   └── YoutubeFetchLatest.php                                │
│  │       ├── Imports: FirebaseFirestoreService                 │
│  │       ├── Queries: Firestore all_videos collection          │
│  │       ├── Writes: Firestore documents                       │
│  │       └── Channel IDs: Firestore document IDs               │
│  │                                                              │
│  └── torahanytime:fetch-latest    [🔴 DUAL-WRITES (MySQL + FB)]
│      └── TorahAnytimeFetchLatest.php                           │
│          ├── Imports: FirebaseFirestoreService                 │
│          ├── Queries: Firestore channels + categories          │
│          ├── Writes: Firestore all_videos + MySQL Lecture      │
│          └── Problem: Data duplication                         │
│                                                                 │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  New Commands (MYSQL-BASED - Better)                          │
│  ├── youtube:fetch-latest-mysql         [🟡 INCOMPLETE]       │
│  │   └── YoutubeFetchLatestMySQL.php                           │
│  │       ├── Imports: PlatformVideo, PlatformChannel          │
│  │       ├── Queries: MySQL channels only                      │
│  │       ├── Writes: MySQL PlatformVideo table                 │
│  │       ├── Channel Mapping: EMPTY (all null)                 │
│  │       └── Auto-discovery: buildChannelMapping() exists      │
│  │                                                              │
│  └── torahanytime:fetch-latest-mysql   [🟢 PRODUCTION READY]  │
│      └── TorahAnytimeFetchLatestMySQL.php                      │
│          ├── Imports: PlatformVideo, PlatformChannel          │
│          ├── Queries: MySQL channels only                      │
│          ├── Writes: MySQL PlatformVideo table only            │
│          ├── Channel Matching: 3-phase intelligent matching    │
│          └── Status: Ready to use                              │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## Problem 1: Old Firebase Commands Still Active

### Data Flow (CURRENT - WRONG)
```
YouTube API
    ↓
YoutubeFetchLatest.php
    ├─→ Download video
    ├─→ Check Firestore for duplicates  ❌
    ├─→ Upload to S3
    ├─→ Save to MySQL (YoutubeVideo) - BARELY USED
    └─→ Save to Firestore (all_videos) - PRIMARY
        └─→ Update Firestore channels collection
```

### Data Flow (SHOULD BE)
```
YouTube API
    ↓
YoutubeFetchLatestMySQL.php
    ├─→ Download video
    ├─→ Check MySQL for duplicates ✅
    ├─→ Upload to S3
    └─→ Save to MySQL (PlatformVideo)
        └─→ Update MySQL channel stats
```

---

## Problem 2: YouTube MySQL Command Has Empty Mappings

### Current Code (BROKEN)
```php
protected $youtubeChannelMapping = [
    'UCgApn8_gjpkBGfoL1IUlo4Q' => null, // ❌ NULL - WILL SKIP
    'UCWST0XCpm732TKZbAp8vE2Q' => null, // ❌ NULL - WILL SKIP
    'UCca-blTOzoIcD3ZsI1hNubQ' => null, // ❌ NULL - WILL SKIP
    // ... 20+ more with null values
];
```

### Flow When Executed
```
1. Load YouTube channel mapping
2. For each YouTube channel:
   ├─→ Get MySQL channel ID from mapping
   ├─→ if (mysqlChannelId === null) { SKIP } ❌
   └─→ Result: ALL CHANNELS SKIPPED
```

### Solution Flow
```
Option A: Populate mappings manually
────────────────────────────────────
protected $youtubeChannelMapping = [
    'UCgApn8_gjpkBGfoL1IUlo4Q' => 1,  // ✅ MySQL channel ID
    'UCWST0XCpm732TKZbAp8vE2Q' => 5,  // ✅ MySQL channel ID
    // ...
];

Option B: Auto-discovery (BETTER)
────────────────────────────────────
// This method already exists!
protected function buildChannelMapping()
{
    $channels = PlatformChannel::all();
    $nameHints = [
        'UCgApn8_gjpkBGfoL1IUlo4Q' => 'Hidabroot',
        'UCWST0XCpm732TKZbAp8vE2Q' => 'הלויין',
        // ... match by channel names
    ];
    
    foreach ($nameHints as $youtubeId => $hint) {
        foreach ($channels as $channel) {
            if (stripos($channel->channel_name, $hint) !== false) {
                $this->youtubeChannelMapping[$youtubeId] = $channel->id;
            }
        }
    }
}
```

---

## Problem 3: TorahAnytime Old Command Dual-Writes

### Current Data Flow (WRONG)
```
TorahAnytime API
    ↓
TorahAnytimeFetchLatest.php
    ├─→ Match speaker to channel (Firestore lookup)
    ├─→ Save to MySQL: Lecture::create(...) ✅
    │   └─→ One database write
    └─→ Save to Firestore: setDocument('all_videos', ...) ❌
        └─→ SECOND database write (DUPLICATION!)
```

### Problems with Dual-Write
```
Inconsistency Examples:
─────────────────────

If Lecture table gets updated:
  ├─→ MySQL has new data ✅
  └─→ Firestore is stale ❌

If user queries all_videos from Firestore:
  ├─→ Gets old data ❌
  ├─→ MySQL has new version ✅
  └─→ Mismatch! User sees different data

Disk Space:
  ├─→ Same video stored in 2 databases
  ├─→ Firebase costs money
  └─→ MySQL space also wasted

Search Inconsistency:
  ├─→ Algolia indexed from MySQL
  ├─→ Firestore video might be different
  └─→ Search results don't match data
```

---

## Solution Summary

### Step 1: DISABLE Firebase Versions
```bash
# Option A: Delete them
rm JewTubePanel/app/Console/Commands/YoutubeFetchLatest.php
rm JewTubePanel/app/Console/Commands/TorahAnytimeFetchLatest.php

# Option B: Rename them (keep for reference)
mv YoutubeFetchLatest.php YoutubeFetchLatest.php.firebase-old
mv TorahAnytimeFetchLatest.php TorahAnytimeFetchLatest.php.firebase-old
```

### Step 2: FIX YouTube MySQL Command

**Populate the channel mappings:**

```php
protected $youtubeChannelMapping = [
    'UCgApn8_gjpkBGfoL1IUlo4Q' => <MYSQL_CHANNEL_ID>, // Hidabroot
    'UCWST0XCpm732TKZbAp8vE2Q' => <MYSQL_CHANNEL_ID>, // הלויין של מרן
    'UCca-blTOzoIcD3ZsI1hNubQ' => <MYSQL_CHANNEL_ID>, // Rab Yonatan Galed
    // ... etc
];
```

**To find the MySQL channel IDs:**
```sql
SELECT id, channel_name FROM platform_channels 
WHERE channel_name LIKE '%Hidabroot%' 
   OR channel_name LIKE '%הלויין%';
```

### Step 3: USE TorahAnytime MySQL Command
This command is already complete. No changes needed!

```bash
php artisan torahanytime:fetch-latest-mysql --dry-run
```

### Step 4: TEST Everything

```bash
# Test YouTube with dry-run
php artisan youtube:fetch-latest-mysql --dry-run --limit=2 --force

# Test TorahAnytime with dry-run
php artisan torahanytime:fetch-latest-mysql --dry-run --limit=10 --force

# Verify no Firebase writes occurred
# Check PlatformVideo table for new entries
SELECT COUNT(*) FROM platform_videos WHERE created_at > NOW() - INTERVAL 1 HOUR;

# Verify channel stats were updated
SELECT id, channel_name, video_count FROM platform_channels;
```

---

## Complete Data Structure Reference

### YouTube Videos (YoutubeFetchLatestMySQL)

**What gets stored in MySQL:**
```php
PlatformVideo::create([
    'firebase_id' => 'yt_' . $youtubeVideoId,
    'channel_id' => $channel->id,                           // MySQL int ID
    'category_id' => null,                                  // Categories still in Firebase
    'video_title' => $videoTitle,
    'description' => $videoDescription,
    'video_url' => 'https://dpaskz9rj5m2w.cloudfront.net/...', // CloudFront URL
    'audio_url' => null,
    'thumbnail_url' => 'https://i.ytimg.com/...',          // YouTube thumbnail
    'duration_ms' => $durationMs,
    'is_mp4' => true,                                       // YouTube always MP4
    'is_audio_only' => false,
    'language' => 'Hebrew',
    'is_public' => true,
    'is_approved' => true,                                  // Auto-approved
    'is_deleted' => false,
    'view_count' => 0,
    'like_count' => 0,
    'dislike_count' => 0,
    'comment_count' => 0,
    'random_seed' => rand(1, 1000000),
    'upload_time' => $publishedAt,
])
```

**Channel update:**
```php
$channel->increment('video_count');
$channel->update(['recent_upload_time' => now()]);
```

---

### TorahAnytime Videos (TorahAnytimeFetchLatestMySQL)

**What gets stored in MySQL:**
```php
PlatformVideo::create([
    'firebase_id' => 'ta_' . $lectureId,
    'channel_id' => $matchedChannel->id,                    // MySQL int ID
    'category_id' => null,                                  // Categories still in Firebase
    'video_title' => $lecture['title'],
    'description' => null,                                  // TA API has no description
    'video_url' => $lecture['video_url'] ?? null,          // May be null for audio-only
    'audio_url' => $lecture['audio_url'] ?? null,          // May be null for video
    'thumbnail_url' => $lecture['thumbnail_url'],
    'duration_ms' => $durationMs,
    'is_mp4' => !empty($lecture['video_url']),             // True if video exists
    'is_audio_only' => empty($lecture['video_url']) && !empty($lecture['audio_url']),
    'language' => $lecture['language_name'],
    'is_public' => true,
    'is_approved' => true,                                  // Auto-approved
    'is_deleted' => false,
    'view_count' => 0,
    'like_count' => 0,
    'dislike_count' => 0,
    'comment_count' => 0,
    'random_seed' => rand(1, 1000000),
    'upload_time' => $uploadTime,
])
```

**Channel update:**
```php
$matchedChannel->increment('video_count');
$matchedChannel->update(['recent_upload_time' => now()]);
```

---

## Troubleshooting

### Issue: "Skipping YouTube channels - no MySQL mapping"
**Cause**: `$youtubeChannelMapping` values are null

**Fix**:
```sql
-- Find your channels
SELECT id, channel_name FROM platform_channels WHERE channel_name LIKE '%Hidabroot%';
-- Update the mapping array with these IDs
```

### Issue: "No suitable channel match found for speaker"
**Cause**: Speaker name in TorahAnytime API doesn't match channel name in database

**Fix**: Check your channel names:
```sql
SELECT channel_name FROM platform_channels ORDER BY channel_name;
```

### Issue: Videos created but not showing in app
**Cause**: Category still needs to be set (currently null)

**Fix**: This is expected - categories migration is pending
```php
// For now, videos are created with category_id = null
// Categories can be assigned via admin panel or separate command
```

---

## Command Comparison

### YouTube: Firebase vs MySQL

```
FIREBASE VERSION (❌ Don't use)
─────────────────────────────
php artisan youtube:fetch-latest

Issues:
- Queries Firestore
- Writes to Firestore
- Uses Firestore channel IDs
- Won't work with MySQL setup

MYSQL VERSION (✅ Use this)
──────────────────────────
php artisan youtube:fetch-latest-mysql \
  --dry-run \
  --limit=10 \
  --force

Features:
- Queries MySQL channels
- Writes to MySQL only
- Uses MySQL channel IDs
- Supports dry-run testing
- Has channel auto-discovery
```

### TorahAnytime: Firebase vs MySQL

```
FIREBASE VERSION (❌ Don't use)
────────────────────────────────
php artisan torahanytime:fetch-latest

Issues:
- Queries Firestore
- Writes BOTH Firestore AND MySQL (dual-write)
- Data duplication
- Channel matching from Firestore

MYSQL VERSION (✅ Use this)
──────────────────────────
php artisan torahanytime:fetch-latest-mysql \
  --dry-run \
  --limit=50 \
  --force

Features:
- Queries MySQL channels only
- Writes to MySQL only
- Intelligent 3-phase matching
- No Firebase writes
- Progress bar
- Excellent error handling
```

---

## Production Checklist

Before using in production:

- [ ] Delete or rename Firebase command files
- [ ] Update YouTube MySQL command with correct channel IDs
- [ ] Test YouTube command with `--dry-run`
- [ ] Test TorahAnytime command with `--dry-run`
- [ ] Verify PlatformVideo table has new entries
- [ ] Verify channel video_count incremented
- [ ] Verify recent_upload_time updated
- [ ] Check no Firebase documents were created
- [ ] Update internal documentation
- [ ] Add commands to scheduled tasks if needed

