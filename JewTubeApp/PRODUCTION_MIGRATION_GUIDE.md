# Production Migration Guide - JewTube Platform

**Date Created**: 2025-11-03
**Purpose**: Complete guide for migrating JewTube from Firebase to MySQL in production
**Status**: Ready for Production Use

---

## Table of Contents

1. [Overview](#overview)
2. [New Commands Created](#new-commands-created)
3. [Master Migration Command](#master-migration-command)
4. [Fetch Commands (MySQL-Only)](#fetch-commands-mysql-only)
5. [Pre-Migration Checklist](#pre-migration-checklist)
6. [Step-by-Step Migration Process](#step-by-step-migration-process)
7. [Post-Migration Verification](#post-migration-verification)
8. [Rollback Plan](#rollback-plan)
9. [Troubleshooting](#troubleshooting)

---

## Overview

This guide covers the complete migration of the JewTube platform from Firebase Firestore to MySQL, including:

- **Data Migration**: Moving all existing data from Firebase to MySQL
- **Application Refactoring**: New fetch commands that write directly to MySQL
- **Zero Downtime**: Migration can run while site is live
- **Rollback Safety**: Clear rollback procedures if issues arise

### Why This Migration?

1. **Performance**: MySQL queries are faster and more efficient
2. **Cost**: Reduce Firebase Firestore costs
3. **Scalability**: Better handling of large datasets
4. **Simplicity**: Single source of truth for data
5. **Features**: Advanced SQL queries, joins, aggregations

---

## New Commands Created

Three new commands have been created specifically for production migration:

### 1. **MigrateAllToMySQL** (`migrate:all-to-mysql`)
**File**: `app/Console/Commands/MigrateAllToMySQL.php`
**Purpose**: Master orchestrator that runs all migrations in correct dependency order

### 2. **TorahAnytimeFetchLatestMySQL** (`torahanytime:fetch-latest-mysql`)
**File**: `app/Console/Commands/TorahAnytimeFetchLatestMySQL.php`
**Purpose**: Fetch TorahAnytime lectures and save directly to MySQL (no Firebase)

### 3. **YoutubeFetchLatestMySQL** (`youtube:fetch-latest-mysql`)
**File**: `app/Console/Commands/YoutubeFetchLatestMySQL.php`
**Purpose**: Fetch YouTube videos and save directly to MySQL (no Firebase)

---

## Master Migration Command

### Command Signature

```bash
php artisan migrate:all-to-mysql [options]
```

### Options

| Option | Description | Default |
|--------|-------------|---------|
| `--skip-users` | Skip user migration | false |
| `--skip-channels` | Skip channel migration | false |
| `--skip-videos` | Skip video migration | false |
| `--skip-comments` | Skip comment migration | false |
| `--skip-video-urls` | Skip video URL population | false |
| `--skip-timestamps` | Skip timestamp normalization | false |
| `--users-limit=N` | Users per batch | 500 |
| `--channels-limit=N` | Channels per batch | 100 |
| `--videos-limit=N` | Videos per batch | 500 |
| `--comments-limit=N` | Comments per batch | 1000 |
| `--video-urls-limit=N` | Video URLs per batch | 1000 |
| `--dry-run` | Show what would be migrated | false |

### Migration Order

The command runs migrations in this dependency order:

1. **Users** (no dependencies)
2. **Channels** (depends on: Users)
3. **Videos** (depends on: Channels)
4. **Comments** (depends on: Videos, Users)
5. **Video URLs** (depends on: Videos)
6. **Timestamps** (independent)

### Example Usage

#### Dry Run (Test Without Executing)
```bash
php artisan migrate:all-to-mysql --dry-run
```

#### Full Migration with Default Settings
```bash
php artisan migrate:all-to-mysql
```

#### Custom Batch Sizes for Large Dataset
```bash
php artisan migrate:all-to-mysql \
  --users-limit=1000 \
  --channels-limit=200 \
  --videos-limit=1000 \
  --comments-limit=2000 \
  --video-urls-limit=2000
```

#### Skip Already Migrated Data
```bash
php artisan migrate:all-to-mysql \
  --skip-users \
  --skip-channels \
  --videos-limit=500
```

### Output Format

```
╔════════════════════════════════════════════════════════════╗
║  JEWTUBE MASTER MIGRATION - Firebase → MySQL              ║
╠════════════════════════════════════════════════════════════╣
║  This will migrate all data in the correct order          ║
║  Users → Channels → Videos → Comments → URLs → Timestamps ║
╚════════════════════════════════════════════════════════════╝

📋 Migration Plan:

1. [✅ RUN] Migrate users from Firebase to MySQL
   Command: migrate:users-to-mysql | Batch: 500 | Depends on: None

2. [✅ RUN] Migrate channels from Firebase to MySQL
   Command: migrate:channels-to-mysql | Batch: 100 | Depends on: users

...

Do you want to proceed with the migration? (yes/no) [yes]:

🚀 Starting: Migrate users from Firebase to MySQL
✅ Completed: Migrate users from Firebase to MySQL (Duration: 245s)

...

╔════════════════════════════════════════════════════════════╗
║  MIGRATION SUMMARY                                         ║
╠════════════════════════════════════════════════════════════╣
║  Total Migrations:  6                                      ║
║  ✅ Completed:      6                                      ║
║  ⏩ Skipped:        0                                      ║
║  ❌ Failed:         0                                      ║
║  ⏱️  Duration:       15m 32s                               ║
╚════════════════════════════════════════════════════════════╝

🎉 All migrations completed successfully!

📝 Next Steps:
   1. Verify data integrity in MySQL tables
   2. Test application functionality
   3. Update fetch commands to use MySQL (if not done)
   4. Clear application cache: php artisan cache:clear
   5. Monitor for any issues in production
```

---

## Fetch Commands (MySQL-Only)

### TorahAnytime Fetch Command

#### Command Signature
```bash
php artisan torahanytime:fetch-latest-mysql [options]
```

#### Options
| Option | Description | Default |
|--------|-------------|---------|
| `--dry-run` | Test without saving | false |
| `--limit=N` | Lectures to fetch | 200 |
| `--offset=N` | Pagination offset | 0 |
| `--force` | Fetch even if recent run exists | false |

#### Features
- **No Firebase Writes**: Saves directly to MySQL `platform_videos` table
- **Speaker Matching**: Advanced Hebrew name mapping for channel matching
- **Audio-Only Support**: Handles both video and audio-only lectures
- **Duplicate Detection**: Checks MySQL for existing lectures
- **Progress Tracking**: Real-time progress bar with statistics

#### Example Usage

```bash
# Test run without saving
php artisan torahanytime:fetch-latest-mysql --dry-run

# Fetch 200 latest lectures
php artisan torahanytime:fetch-latest-mysql --limit=200

# Fetch next batch (pagination)
php artisan torahanytime:fetch-latest-mysql --limit=200 --offset=200

# Force fetch even if recent run exists
php artisan torahanytime:fetch-latest-mysql --force
```

#### Output Format
```
╔════════════════════════════════════════════════════════════╗
║  TORAHANYTIME FETCH - MySQL Only (No Firebase)            ║
╠════════════════════════════════════════════════════════════╣
║  Mode: LIVE                                                ║
║  Fetches lectures and saves directly to MySQL             ║
╚════════════════════════════════════════════════════════════╝

Fetching TorahAnytime lectures (limit: 200, offset: 0)...
Fetched 200 lectures from TorahAnytime API
Loaded 156 channels from MySQL

 186/200 [████████████████████████▓░] 93% - Processing lecture #373184

╔════════════════════════════════════════════════════════════╗
║  TORAHANYTIME FETCH SUMMARY                                ║
╠════════════════════════════════════════════════════════════╣
║  Processed:          200                                   ║
║  ✅ Created:         186                                   ║
║  ⏩ Skipped (dup):   8                                     ║
║  ⏩ Skipped (media): 2                                     ║
║  ⏩ Skipped (chan):  4                                     ║
║  ❌ Failed:          0                                     ║
╚════════════════════════════════════════════════════════════╝

✅ TorahAnytime import completed successfully!
```

---

### YouTube Fetch Command

#### Command Signature
```bash
php artisan youtube:fetch-latest-mysql [options]
```

#### Options
| Option | Description | Default |
|--------|-------------|---------|
| `--dry-run` | Test without downloading | false |
| `--channel=ID` | Fetch specific channel only | all |
| `--limit=N` | Videos per channel | 10 |
| `--force` | Fetch even if recent run exists | false |

#### Features
- **No Firebase Writes**: Saves directly to MySQL `platform_videos` table
- **Auto Channel Mapping**: Discovers MySQL channel IDs automatically
- **yt-dlp Integration**: Downloads videos using yt-dlp
- **S3 Upload**: Uploads to S3 with CloudFront URLs
- **Duration Extraction**: Uses FFmpeg to get video duration
- **Rate Limiting**: 60s sleep between channels

#### Requirements
- `yt-dlp` installed (`brew install yt-dlp` or `pip install yt-dlp`)
- YouTube API key configured in `.env` (`YOUTUBE_API_KEY`)
- S3 credentials configured in `.env`
- FFmpeg installed for duration extraction

#### Example Usage

```bash
# Test run without downloading
php artisan youtube:fetch-latest-mysql --dry-run

# Fetch 10 latest videos from all channels
php artisan youtube:fetch-latest-mysql

# Fetch from specific channel only
php artisan youtube:fetch-latest-mysql --channel=42

# Fetch more videos per channel
php artisan youtube:fetch-latest-mysql --limit=20

# Force fetch even if recent run exists
php artisan youtube:fetch-latest-mysql --force
```

#### Output Format
```
╔════════════════════════════════════════════════════════════╗
║  YOUTUBE FETCH - MySQL Only (No Firebase)                 ║
╠════════════════════════════════════════════════════════════╣
║  Mode: LIVE                                                ║
║  Downloads YouTube videos and saves to MySQL              ║
╚════════════════════════════════════════════════════════════╝

Building channel mapping from MySQL...
Mapped 23 YouTube channels to MySQL channels
Processing 23 YouTube channels...

📺 Processing channel: הרב יגאל כהן (YouTube: UCgApn8_gjpkBGfoL1IUlo4Q)
   Found 10 videos
   → Processing: חיי אברהם - שיעור 42
      ✅ Created video ID 11234
   → Processing: פרשת ויצא - נקודות מרכזיות
      ✅ Created video ID 11235
   ...

Waiting 60s before next channel...

╔════════════════════════════════════════════════════════════╗
║  YOUTUBE FETCH SUMMARY                                     ║
╠════════════════════════════════════════════════════════════╣
║  Channels Processed:  23                                   ║
║  Channels Skipped:    2                                    ║
║  ✅ Videos Created:   187                                  ║
║  ⏩ Skipped (dup):    43                                   ║
║  ⏩ Skipped (dl):     5                                    ║
║  ⏩ Skipped (upload): 2                                    ║
║  ❌ Failed:           3                                    ║
╚════════════════════════════════════════════════════════════╝

✅ YouTube import completed successfully!
```

---

## Pre-Migration Checklist

### 1. Backup Everything

```bash
# Backup MySQL database
mysqldump -u username -p jewtube_db > backup_$(date +%Y%m%d_%H%M%S).sql

# Export Firebase data (if needed as fallback)
# Use Firebase Console > Firestore > Export
```

### 2. Verify MySQL Tables Exist

```bash
php artisan tinker --execute="
echo 'platform_users: ' . (Schema::hasTable('platform_users') ? 'EXISTS' : 'MISSING') . PHP_EOL;
echo 'platform_channels: ' . (Schema::hasTable('platform_channels') ? 'EXISTS' : 'MISSING') . PHP_EOL;
echo 'platform_videos: ' . (Schema::hasTable('platform_videos') ? 'EXISTS' : 'MISSING') . PHP_EOL;
echo 'platform_comments: ' . (Schema::hasTable('platform_comments') ? 'EXISTS' : 'MISSING') . PHP_EOL;
"
```

Expected output:
```
platform_users: EXISTS
platform_channels: EXISTS
platform_videos: EXISTS
platform_comments: EXISTS
```

### 3. Check Current Data State

```bash
php artisan tinker --execute="
echo 'Users in MySQL: ' . App\\Models\\PlatformUser::count() . PHP_EOL;
echo 'Channels in MySQL: ' . App\\Models\\PlatformChannel::count() . PHP_EOL;
echo 'Videos in MySQL: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
echo 'Comments in MySQL: ' . App\\Models\\PlatformComment::count() . PHP_EOL;
"
```

### 4. Verify Firebase Connection

```bash
php artisan tinker --execute="
\$service = app(App\\Services\\Api\\FirebaseFirestoreService::class);
\$users = \$service->getDocuments('users', 1);
echo 'Firebase connection: ' . (count(\$users) > 0 ? 'OK' : 'FAILED') . PHP_EOL;
"
```

### 5. Check Disk Space

```bash
df -h /var/www  # Or wherever your app is hosted
```

Ensure you have at least **50GB free** for:
- Temporary YouTube video downloads
- MySQL data growth
- Logs and backups

### 6. Verify Dependencies

```bash
# Check yt-dlp
yt-dlp --version

# Check FFmpeg
ffmpeg -version

# Check PHP memory limit
php -i | grep memory_limit
```

---

## Step-by-Step Migration Process

### Phase 1: Dry Run (30 minutes)

Test the migration without actually executing it:

```bash
# 1. Test master migration
php artisan migrate:all-to-mysql --dry-run

# 2. Review output - should show all migrations as [DRY RUN]

# 3. Test TorahAnytime fetch
php artisan torahanytime:fetch-latest-mysql --dry-run --limit=10

# 4. Test YouTube fetch
php artisan youtube:fetch-latest-mysql --dry-run --limit=5
```

**Expected**: No errors, clear output showing what would be migrated.

---

### Phase 2: Small Batch Test (1-2 hours)

Run migration with small batches to verify functionality:

```bash
# 1. Migrate users (small batch)
php artisan migrate:users-to-mysql --limit=100

# 2. Verify users migrated
php artisan tinker --execute="
echo 'Migrated users: ' . App\\Models\\PlatformUser::whereNotNull('firebase_id')->count() . PHP_EOL;
"

# 3. Migrate channels (small batch)
php artisan migrate:channels-to-mysql --limit=20

# 4. Migrate videos (small batch)
php artisan migrate:videos-to-mysql --limit=100

# 5. Test TorahAnytime fetch (small batch)
php artisan torahanytime:fetch-latest-mysql --limit=10

# 6. Verify new videos
php artisan tinker --execute="
\$recentVideos = App\\Models\\PlatformVideo::where('created_at', '>=', now()->subHour())->count();
echo 'Videos created in last hour: ' . \$recentVideos . PHP_EOL;
"
```

**Expected**: All commands succeed, data appears in MySQL, no errors.

---

### Phase 3: Full Migration (4-6 hours)

Run the complete migration:

```bash
# 1. Start migration with screen/tmux (recommended for SSH)
screen -S jewtube-migration

# 2. Run full migration
php artisan migrate:all-to-mysql \
  --users-limit=1000 \
  --channels-limit=200 \
  --videos-limit=1000 \
  --comments-limit=2000 \
  --video-urls-limit=2000

# 3. Detach from screen (Ctrl+A, D)
# 4. Monitor progress from logs
tail -f storage/logs/laravel.log

# 5. Re-attach to see final results
screen -r jewtube-migration
```

**Duration Estimates**:
- Users: 5-10 minutes
- Channels: 3-5 minutes
- Videos: 30-60 minutes
- Comments: 60-120 minutes
- Video URLs: 20-30 minutes
- Timestamps: 5-10 minutes

**Total**: 2-4 hours depending on data volume

---

### Phase 4: Verify Migration (30 minutes)

```bash
# 1. Check counts
php artisan tinker --execute="
echo '=== MIGRATION VERIFICATION ===' . PHP_EOL;
echo 'Users: ' . App\\Models\\PlatformUser::count() . PHP_EOL;
echo 'Channels: ' . App\\Models\\PlatformChannel::count() . PHP_EOL;
echo 'Videos: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
echo 'Comments: ' . App\\Models\\PlatformComment::count() . PHP_EOL;
echo 'Videos with URLs: ' . App\\Models\\PlatformVideo::whereNotNull('video_url')->count() . PHP_EOL;
"

# 2. Test random video playback
php artisan tinker --execute="
\$video = App\\Models\\PlatformVideo::whereNotNull('video_url')->inRandomOrder()->first();
echo 'Testing video: ' . \$video->video_title . PHP_EOL;
echo 'URL: ' . \$video->video_url . PHP_EOL;
\$headers = @get_headers(\$video->video_url, 1);
echo 'Status: ' . (\$headers ? \$headers[0] : 'FAILED') . PHP_EOL;
"

# 3. Test random channel
php artisan tinker --execute="
\$channel = App\\Models\\PlatformChannel::inRandomOrder()->first();
echo 'Channel: ' . \$channel->channel_name . PHP_EOL;
echo 'Videos: ' . \$channel->videos()->count() . PHP_EOL;
echo 'Subscribers: ' . \$channel->subscriber_count . PHP_EOL;
"

# 4. Check for orphaned records
php artisan tinker --execute="
\$orphanedVideos = App\\Models\\PlatformVideo::whereNull('channel_id')->count();
\$orphanedComments = App\\Models\\PlatformComment::whereNull('video_id')->count();
echo 'Orphaned videos: ' . \$orphanedVideos . PHP_EOL;
echo 'Orphaned comments: ' . \$orphanedComments . PHP_EOL;
"
```

**Expected Results**:
- All counts match or exceed Firebase counts
- Random video URL returns 200 OK
- No orphaned records (or very few)
- All relationships intact

---

### Phase 5: Switch to MySQL-Only Fetch Commands (15 minutes)

Update scheduled tasks or cron jobs:

```bash
# OLD (Firebase) commands:
# php artisan torahanytime:fetch-latest
# php artisan youtube:fetch-latest

# NEW (MySQL) commands:
# php artisan torahanytime:fetch-latest-mysql --limit=200
# php artisan youtube:fetch-latest-mysql --limit=10
```

**Update cron** (if using):
```cron
# Old
0 */6 * * * php /path/to/artisan torahanytime:fetch-latest

# New
0 */6 * * * php /path/to/artisan torahanytime:fetch-latest-mysql --limit=200
```

**Update Scheduler** (`app/Console/Kernel.php`):
```php
// Old
$schedule->command('torahanytime:fetch-latest')->everySixHours();

// New
$schedule->command('torahanytime:fetch-latest-mysql --limit=200')->everySixHours();
```

---

### Phase 6: Clear Caches (5 minutes)

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# If using OPcache
php artisan optimize:clear
```

---

### Phase 7: Monitor (24-48 hours)

```bash
# Watch logs continuously
tail -f storage/logs/laravel.log

# Monitor database growth
watch -n 60 'mysql -u username -p -e "SELECT table_name, ROUND(((data_length + index_length) / 1024 / 1024), 2) AS \"Size (MB)\" FROM information_schema.TABLES WHERE table_schema = \"jewtube_db\" ORDER BY (data_length + index_length) DESC;"'

# Check for errors
grep -i error storage/logs/laravel.log | tail -20

# Monitor new content fetching
php artisan tinker --execute="
echo 'Videos today: ' . App\\Models\\PlatformVideo::whereDate('created_at', today())->count() . PHP_EOL;
"
```

---

## Post-Migration Verification

### User Testing Checklist

- [ ] Homepage loads correctly
- [ ] Video search works
- [ ] Channel pages display videos
- [ ] Video playback works (no 403 errors)
- [ ] Comments display correctly
- [ ] Subscription functionality works
- [ ] Like/dislike works
- [ ] Watch history tracking works
- [ ] New TorahAnytime lectures appear
- [ ] New YouTube videos appear

### Performance Checks

```sql
-- Check query performance
EXPLAIN SELECT * FROM platform_videos WHERE channel_id = 1 ORDER BY upload_time DESC LIMIT 20;

-- Verify indexes exist
SHOW INDEXES FROM platform_videos;

-- Check for slow queries
SELECT * FROM mysql.slow_log ORDER BY query_time DESC LIMIT 10;
```

### Data Integrity Checks

```bash
# Check for duplicate firebase_ids
php artisan tinker --execute="
\$duplicates = App\\Models\\PlatformVideo::select('firebase_id')
    ->whereNotNull('firebase_id')
    ->groupBy('firebase_id')
    ->havingRaw('COUNT(*) > 1')
    ->get();
echo 'Duplicate firebase_ids: ' . \$duplicates->count() . PHP_EOL;
"

# Check for missing relationships
php artisan tinker --execute="
\$videosNoChannel = App\\Models\\PlatformVideo::whereNull('channel_id')->count();
\$commentsNoVideo = App\\Models\\PlatformComment::whereNull('video_id')->count();
\$channelsNoOwner = App\\Models\\PlatformChannel::whereNull('owner_id')->count();
echo 'Videos without channel: ' . \$videosNoChannel . PHP_EOL;
echo 'Comments without video: ' . \$commentsNoVideo . PHP_EOL;
echo 'Channels without owner: ' . \$channelsNoOwner . PHP_EOL;
"
```

---

## Rollback Plan

If critical issues arise during or after migration:

### Level 1: Rollback Fetch Commands Only

```bash
# Switch back to old Firebase commands
# Update cron/scheduler to use old commands
php artisan torahanytime:fetch-latest
php artisan youtube:fetch-latest
```

**Impact**: New content goes to Firebase, existing migrated data remains in MySQL.

---

### Level 2: Restore Database Backup

```bash
# Stop application
php artisan down

# Restore MySQL backup
mysql -u username -p jewtube_db < backup_20251103_120000.sql

# Clear caches
php artisan cache:clear
php artisan config:clear

# Restart application
php artisan up
```

**Impact**: All migrated data lost, returns to pre-migration state.

---

### Level 3: Emergency Firebase Fallback

If MySQL completely fails and you need immediate Firebase fallback:

1. Keep Firebase data intact (don't delete)
2. Revert application code to use Firebase models
3. Deploy previous version from git

```bash
# Revert to previous commit
git log --oneline  # Find commit before migration
git checkout <commit-hash>

# Deploy
php artisan config:clear
php artisan route:clear
composer install
```

**Impact**: Returns to 100% Firebase operation.

---

## Troubleshooting

### Issue: Migration Stops Mid-Way

**Symptoms**: Command exits with error, partial data migrated

**Solution**:
```bash
# Check last successful migration
php artisan tinker --execute="
echo 'Users: ' . App\\Models\\PlatformUser::count() . PHP_EOL;
echo 'Channels: ' . App\\Models\\PlatformChannel::count() . PHP_EOL;
echo 'Videos: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
"

# Resume with skip options
php artisan migrate:all-to-mysql \
  --skip-users \
  --skip-channels \
  --videos-limit=500
```

---

### Issue: TorahAnytime Fetch - No Channel Match

**Symptoms**: Lectures skipped with "no channel match" message

**Solution**:
```bash
# Check Hebrew name mappings
grep -A 5 "hebrewNamesMap" app/Console/Commands/TorahAnytimeFetchLatestMySQL.php

# Check channels in MySQL
php artisan tinker --execute="
\$channels = App\\Models\\PlatformChannel::select('id', 'channel_name')->get();
foreach (\$channels as \$ch) {
    echo \$ch->id . ': ' . \$ch->channel_name . PHP_EOL;
}
"

# Add missing Hebrew name mapping or create channel
```

---

### Issue: YouTube Fetch - yt-dlp Fails

**Symptoms**: "Download failed" errors

**Solution**:
```bash
# Update yt-dlp
pip install --upgrade yt-dlp
# or
brew upgrade yt-dlp

# Check cookies file exists
ls -la app/Console/Commands/cookies.txt

# Test yt-dlp manually
yt-dlp --cookies app/Console/Commands/cookies.txt \
  "https://www.youtube.com/watch?v=VIDEO_ID"
```

---

### Issue: 403 Errors on Video URLs

**Symptoms**: Videos not playing, 403 Forbidden in browser

**Solution**:
```bash
# Check if video_url is populated
php artisan tinker --execute="
\$video = App\\Models\\PlatformVideo::find(12345);
echo 'URL: ' . (\$video->video_url ?? 'NULL') . PHP_EOL;
"

# If NULL, run video URL migration
php artisan migrate:video-urls --limit=1000

# Test URL directly
curl -I "https://ta-lectures.s3.us-east-005.backblazeb2.com/mp4/373184-sxaqzr.mp4"
```

---

### Issue: Out of Memory

**Symptoms**: "Allowed memory size exhausted" error

**Solution**:
```bash
# Increase PHP memory limit temporarily
php -d memory_limit=2048M artisan migrate:all-to-mysql \
  --users-limit=200 \
  --channels-limit=50 \
  --videos-limit=200

# Or update php.ini permanently
sudo nano /etc/php/8.2/cli/php.ini
# memory_limit = 2048M
```

---

### Issue: Slow Migration Performance

**Symptoms**: Migration taking much longer than expected

**Solution**:
```bash
# Check database indexes
php artisan tinker --execute="
\$indexes = DB::select('SHOW INDEXES FROM platform_videos');
print_r(\$indexes);
"

# Optimize tables after migration
php artisan tinker --execute="
DB::statement('OPTIMIZE TABLE platform_users');
DB::statement('OPTIMIZE TABLE platform_channels');
DB::statement('OPTIMIZE TABLE platform_videos');
DB::statement('OPTIMIZE TABLE platform_comments');
"

# Use smaller batch sizes
php artisan migrate:all-to-mysql \
  --users-limit=200 \
  --channels-limit=50 \
  --videos-limit=200 \
  --comments-limit=500
```

---

## Support & Contact

### Logs to Check

1. **Laravel Logs**: `storage/logs/laravel.log`
2. **MySQL Slow Query Log**: `/var/log/mysql/slow.log`
3. **Web Server Logs**: `/var/log/nginx/error.log` or `/var/log/apache2/error.log`
4. **Cron Logs**: `/var/log/syslog` or `/var/log/cron.log`

### Useful Debugging Commands

```bash
# Check running migrations
ps aux | grep artisan

# Check MySQL connections
mysql -u username -p -e "SHOW PROCESSLIST;"

# Check disk usage
du -sh /var/www/jewtube/storage/*

# Check PHP processes
ps aux | grep php

# Monitor in real-time
watch -n 5 'php artisan tinker --execute="echo App\\\\Models\\\\PlatformVideo::count();"'
```

---

## Summary

### Key Points

1. **Test First**: Always run `--dry-run` before real migration
2. **Backup Everything**: MySQL dump + Firebase export
3. **Monitor Continuously**: Watch logs and metrics during migration
4. **Verify Thoroughly**: Check counts, relationships, and functionality
5. **Rollback Ready**: Have rollback plan prepared before starting

### Timeline

| Phase | Duration | Can Skip? |
|-------|----------|-----------|
| Dry Run | 30min | No |
| Small Batch Test | 1-2hr | Optional |
| Full Migration | 4-6hr | No |
| Verification | 30min | No |
| Switch Commands | 15min | No |
| Clear Caches | 5min | No |
| **Total** | **7-10hr** | - |

### Success Criteria

- [ ] All migrations completed without errors
- [ ] Data counts match or exceed Firebase
- [ ] Random video URLs return 200 OK
- [ ] No orphaned records
- [ ] Fetch commands create new content successfully
- [ ] User testing passes all checkpoints
- [ ] No performance degradation
- [ ] No 403 errors on videos

---

**Last Updated**: 2025-11-03
**Version**: 1.0
**Status**: Production Ready

---

## Quick Reference Card

### Emergency Commands

```bash
# Stop everything
php artisan down

# Restore backup
mysql -u user -p db < backup.sql

# Restart
php artisan up

# Check status
php artisan tinker --execute="
echo 'Videos: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
"
```

### Daily Operations (Post-Migration)

```bash
# Run TorahAnytime fetch
php artisan torahanytime:fetch-latest-mysql --limit=200

# Run YouTube fetch
php artisan youtube:fetch-latest-mysql --limit=10

# Check recent activity
php artisan tinker --execute="
echo 'Videos today: ' . App\\Models\\PlatformVideo::whereDate('created_at', today())->count() . PHP_EOL;
"

# Clear caches
php artisan cache:clear
```

---

**END OF GUIDE**
