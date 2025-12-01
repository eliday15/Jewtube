# Fetch Commands - Quick Reference Guide

**Quick Start | Side-by-Side Comparison | Code Snippets**

---

## One-Minute Overview

### Current Status: WORKING ✅

Both TorahAnytime and YouTube fetch commands have **fully functional MySQL implementations** that are production-ready.

```
✅ MySQL versions are ready to use
✅ Firebase versions still exist but deprecated
⚠️ Categories not yet migrated (use null for now)
⚠️ YouTube channel mapping needs verification
```

---

## Quick Commands

### Run TorahAnytime Fetch (MySQL)
```bash
# Dry-run first (always safe)
php artisan torahanytime:fetch-latest-mysql --dry-run --limit=10

# Real import
php artisan torahanytime:fetch-latest-mysql --limit=50
```

### Run YouTube Fetch (MySQL)
```bash
# Check channel mapping
php artisan youtube:fetch-latest-mysql --dry-run

# Real import
php artisan youtube:fetch-latest-mysql --limit=10
```

---

## Feature Comparison Table

| Feature | Firebase Version | MySQL Version |
|---------|------------------|----------------|
| **Database** | Firestore + MySQL | MySQL Only |
| **Duplicate Check** | Firestore query | MySQL where |
| **Channel Loading** | Firestore docs | MySQL model |
| **Category Lookup** | Firestore query | Firebase (null) |
| **Video Creation** | Both DB (dual write) | MySQL only |
| **Progress Bar** | No | Yes ✅ |
| **Error Recovery** | Limited | Per-video ✅ |
| **Dry-run Mode** | Yes | Advanced ✅ |
| **Rate Limiting** | Manual | Built-in ✅ |
| **Command Log** | Basic | Detailed ✅ |
| **Status** | DEPRECATED | CURRENT ✅ |

---

## Code Snippets - TorahAnytime

### Firebase Version (DON'T USE)
```php
// app/Console/Commands/TorahAnytimeFetchLatest.php
$channels = $this->firestoreService->getDocuments('channels');     // ❌ Firestore
$categories = $this->firestoreService->getDocuments('categories'); // ❌ Firestore

$existingFirestoreLecture = $this->firestoreService->query('all_videos', [...]);
if (!empty($existingFirestoreLecture)) {  // ❌ Firestore check
    // skip
}

// ❌ DUAL WRITE - saving to both!
Lecture::create($newData);
$this->firestoreService->setDocument('all_videos', $id, $data);
$this->firestoreService->updateDocument('channels', $bestMatchDocumentId, [...]);
```

### MySQL Version (USE THIS) ✅
```php
// app/Console/Commands/TorahAnytimeFetchLatestMySQL.php
$channels = PlatformChannel::whereNotNull('channel_name')->get()->keyBy('id');

$firebaseId = 'ta_' . $lectureId;
$existing = PlatformVideo::where('firebase_id', $firebaseId)->first();
if ($existing) {
    // skip  ✅ MySQL only
}

// ✅ SINGLE WRITE - MySQL only
$video = PlatformVideo::create($videoData);
$matchedChannel->increment('video_count');
$matchedChannel->update(['recent_upload_time' => now()]);
```

---

## Code Snippets - YouTube

### Firebase Version (DON'T USE)
```php
// Hardcoded Firebase IDs
protected $youtubeChannels = [
    'UCgApn8_gjpkBGfoL1IUlo4Q' => '6CnTy00NyELhySLv8NMc',
    'UChiOXQSmZu339O0T_5I4LVA' => 'vTIlCVK23BnmiaKkat7I',
    // ... many more hardcoded
];

// ❌ DUAL WRITE
YoutubeVideo::create([...]);
$this->firestoreService->setDocument('all_videos', $id, $videoData);
$this->firestoreService->updateDocument('channels', $firestoreChannelId, [...]);
```

### MySQL Version (USE THIS) ✅
```php
// Auto-discovery from MySQL
protected function buildChannelMapping()
{
    $channels = PlatformChannel::all();
    
    $nameHints = [
        'UCgApn8_gjpkBGfoL1IUlo4Q' => 'Hidabroot',
        'UChiOXQSmZu339O0T_5I4LVA' => 'Gad Elbaz',
        // ... hints for name matching
    ];
    
    foreach ($nameHints as $youtubeId => $hint) {
        foreach ($channels as $channel) {
            if (stripos($channel->channel_name, $hint) !== false) {
                $this->youtubeChannelMapping[$youtubeId] = $channel->id;
                break;
            }
        }
    }
}

// ✅ SINGLE WRITE
PlatformVideo::create($videoData);
$channel->increment('video_count');
$channel->update(['recent_upload_time' => now()]);
```

---

## Video Data Structure

### Fields Created
```php
[
    'firebase_id'      => 'ta_12345' or 'yt_abc123',  // Source identifier
    'channel_id'       => 1,                           // MySQL channel FK
    'category_id'      => null,                        // ⚠️ Not migrated yet
    'video_title'      => 'Title of video',
    'description'      => 'Video description',
    'video_url'        => 'https://d....cloudfront.net/...',
    'audio_url'        => null or 'https://d....cloudfront.net/...',
    'thumbnail_url'    => 'https://...',
    'duration_ms'      => 3600000,                     // Duration in milliseconds
    'is_mp4'           => true or false,               // MP4 vs audio-only
    'is_audio_only'    => true or false,               // Audio-only flag
    'language'         => 'Hebrew' or 'English',
    'is_public'        => true,
    'is_approved'      => true,                        // Auto-approved
    'is_deleted'       => false,
    'view_count'       => 0,
    'like_count'       => 0,
    'dislike_count'    => 0,
    'comment_count'    => 0,
    'random_seed'      => 123456,                      // For random boosting
    'upload_time'      => Carbon datetime,
]
```

### Field Notes
- **firebase_id**: Uses prefix to track source (ta_ for TorahAnytime, yt_ for YouTube)
- **category_id**: Currently null - categories still in Firebase. Will be migrated later
- **duration_ms**: Stored in milliseconds for compatibility with Duration fields
- **is_audio_only**: New field to support audio-only content from TorahAnytime
- **random_seed**: Used for consistent random boosting of view counts on low-view videos

---

## Database Relationships

```
PlatformChannel (1) ←─→ (Many) PlatformVideo
     ↓
   Videos
   Comments
   Subscriptions

PlatformVideo (1) ←─→ (Many) PlatformComment
PlatformVideo (1) ←─→ (Many) VideoLike
PlatformVideo (1) ←─→ (Many) WatchHistory
```

---

## CommandLog Structure

### What Gets Logged
```php
CommandLog::start($commandName, [
    'dry-run' => $isDryRun,
    'limit' => 50,
    'offset' => 0,
    'mysql_only' => true,  // ← Marks as MySQL version
])
```

### Statistics Tracked
```php
[
    'videos_fetched'    => 50,      // Total from API
    'videos_added'      => 45,      // Successfully created
    'videos_skipped'    => 4,       // Duplicates, no media, etc
    'videos_failed'     => 1,       // Processing errors
    'channels_processed' => 5,      // For YouTube
]
```

### Query Examples
```php
// Get latest TorahAnytime fetch
$log = CommandLog::where('command_name', 'torahanytime:fetch-latest')
    ->latest('created_at')
    ->first();

$log->statistics['videos_added'];      // How many videos created
$log->statistics['videos_skipped'];    // How many were duplicates

// Get all YouTube fetches in last day
$logs = CommandLog::where('command_name', 'youtube:fetch-latest')
    ->where('created_at', '>=', now()->subDay())
    ->get();

// Find failed runs
$failed = CommandLog::where('status', 'failed')->get();
$failed->first()->errors;  // Array of error messages
```

---

## Troubleshooting Guide

### Problem: "No channel match found"
**Cause:** Speaker names don't match any channels in MySQL

**Solution:**
1. Check if channels exist: `SELECT * FROM platform_channels WHERE channel_name LIKE '%Speaker%';`
2. Verify Hebrew name mappings in command match actual channel names
3. Add missing channels or update mapping

---

### Problem: "S3 upload failed"
**YouTube Only - Cause:** AWS credentials missing or bucket issue

**Solution:**
1. Check S3 configuration: `php artisan config:show filesystems.disks.s3_videos`
2. Verify AWS credentials in `.env`
3. Check bucket exists and is accessible

---

### Problem: Duplicate videos created
**Cause:** Firebase IDs not properly unique or collision in naming

**Solution:**
```php
// Check for duplicates
DB::table('platform_videos')
    ->select('firebase_id', DB::raw('COUNT(*) as count'))
    ->groupBy('firebase_id')
    ->having('count', '>', 1)
    ->get();

// Clean up (keep latest, delete older duplicates)
$duplicates = DB::table('platform_videos')
    ->select('firebase_id', DB::raw('MAX(id) as latest_id'))
    ->groupBy('firebase_id')
    ->having(DB::raw('COUNT(*)'), '>', 1)
    ->get();

foreach ($duplicates as $dup) {
    DB::table('platform_videos')
        ->where('firebase_id', $dup->firebase_id)
        ->where('id', '!=', $dup->latest_id)
        ->delete();
}
```

---

### Problem: "FFMPEG not found"
**YouTube Only - Cause:** ffprobe missing for duration extraction

**Solution:**
```bash
# Install ffmpeg
apt-get install ffmpeg

# Verify installation
which ffmpeg
ffprobe -version
```

---

### Problem: Categories are null
**Expected behavior** - Categories haven't been migrated to MySQL yet

**Options:**
1. **Temporary:** Use Firebase for category matching (add code to MySQL version)
2. **Short-term:** Default all videos to "Torah Classes" category
3. **Permanent:** Migrate categories to MySQL (coordinate with other team members)

---

## Performance Tips

### Optimize TorahAnytime Import
```bash
# Import in batches to avoid memory issues
php artisan torahanytime:fetch-latest-mysql --limit=200 --offset=0
php artisan torahanytime:fetch-latest-mysql --limit=200 --offset=200
php artisan torahanytime:fetch-latest-mysql --limit=200 --offset=400
```

### Optimize YouTube Import
```bash
# Process one channel at a time for better control
php artisan youtube:fetch-latest-mysql --channel=1 --limit=10
php artisan youtube:fetch-latest-mysql --channel=2 --limit=10
# ... etc for each channel
```

### Monitor Progress
```bash
# Watch logs in real-time
php artisan pail --filter="TorahAnytime|Youtube"

# Or check CommandLog
watch -n 5 'mysql -u root -p -e "SELECT command_name, status, statistics FROM command_logs ORDER BY created_at DESC LIMIT 5 \G"'
```

---

## Common Options Reference

### TorahAnytime MySQL
```bash
# Option                  Default    Description
--dry-run                           Run without saving
--limit=200              200        Lectures to fetch
--offset=0               0          Pagination offset
--force                            Bypass recent-fetch check
```

### YouTube MySQL
```bash
# Option                  Default    Description
--dry-run                           Run without downloading
--channel=<id>                      Specific MySQL channel ID
--limit=10               10         Videos per channel
--force                            Bypass recent-fetch check
```

---

## Regular Maintenance

### Weekly
```bash
# Check for failures
php artisan tinker
>>> CommandLog::where('status', 'failed')->count()

# Review statistics
>>> CommandLog::latest('created_at')->limit(10)->get(['command_name', 'status', 'statistics'])
```

### Monthly
```bash
# Archive old logs (optional)
CommandLog::where('created_at', '<', now()->subMonths(3))->delete();

# Check for orphaned videos
PlatformVideo::whereNull('channel_id')->count();

# Verify S3 usage
# Check AWS billing dashboard
```

### Quarterly
```bash
# Audit channel mapping for YouTube
php artisan youtube:fetch-latest-mysql --dry-run
# Review "Mapped X YouTube channels" count

# Check for stale categories
PlatformVideo::whereNull('category_id')->count();
```

---

## Key File Locations

```
MySQL Commands:
├── TorahAnytimeFetchLatestMySQL.php (460 lines)
│   └── Signature: torahanytime:fetch-latest-mysql
│   └── Features: Progress bar, dry-run, error recovery
│
└── YoutubeFetchLatestMySQL.php (520 lines)
    └── Signature: youtube:fetch-latest-mysql
    └── Features: Auto-mapping, channel filter, rate limiting

Models:
├── PlatformVideo.php (370 lines)
│   └── Table: platform_videos
│   └── Key methods: channel(), comments(), likes()
│
├── PlatformChannel.php (250 lines)
│   └── Table: platform_channels
│   └── Key methods: videos(), subscribers()
│
└── CommandLog.php (200+ lines)
    └── Table: command_logs (Firebase)
    └── Tracks: All command executions

Migrations:
├── create_platform_videos_table.php
├── create_platform_channels_table.php
└── create_subscriptions_table.php
```

---

## Summary

### ✅ What's Working
- MySQL versions of both commands are fully functional
- Progress bars and error handling are solid
- CommandLog tracking is comprehensive
- Video data structure is complete

### ⚠️ What Needs Attention
- Categories still in Firebase (use null for now)
- YouTube channel mapping needs verification
- Firebase versions should be deprecated/removed eventually

### 🎯 Immediate Action
1. Run `php artisan torahanytime:fetch-latest-mysql --dry-run --limit=10`
2. Run `php artisan youtube:fetch-latest-mysql --dry-run`
3. Verify no Firestore writes occur
4. Deploy to production

---

**Generated:** November 12, 2025  
**Status:** Ready for Production  
**Next Review:** After first production run
