# Fetch Commands - MySQL Adaptation Action Plan

**Date:** November 12, 2025  
**Status:** Ready for Implementation  
**Priority:** HIGH

---

## Overview

The TorahAnytime and YouTube fetch commands have **dual implementations**:
- **Legacy versions** using Firestore (currently still registered and available)
- **MySQL versions** using pure MySQL database (available but not primary)

**Goal:** Ensure the MySQL versions work correctly and are properly integrated.

---

## Current Command Status

### Available Commands (verified with `php artisan list`)

```
✅ torahanytime:fetch-latest           [Firebase - DEPRECATED]
✅ torahanytime:fetch-latest-mysql     [MySQL - RECOMMENDED]
✅ youtube:fetch-latest                [Firebase - DEPRECATED]
✅ youtube:fetch-latest-mysql          [MySQL - RECOMMENDED]
```

All four commands are registered and available. Laravel auto-discovers commands in `app/Console/Commands/`.

---

## Critical Findings

### Finding 1: Both Versions Are Registered
**Impact:** Users might accidentally run Firebase versions, causing:
- Dual writes to MySQL and Firestore
- Inconsistent data across systems
- Wasted Firestore quota

**Current Status:** No explicit registration needed - Laravel's command discovery auto-registers both.

---

### Finding 2: Categories Not Yet Migrated
**Location:** Both MySQL fetch commands
**Issue:** Category IDs are hardcoded to `null` in video creation

**TorahAnytime MySQL (Line 348):**
```php
'category_id' => null, // Categories still in Firebase - will be set during full migration
```

**YouTube MySQL (Line 293):**
```php
'category_id' => null, // Categories still in Firebase
```

**Blocking:** ⚠️ Categories must be migrated to MySQL before full deployment

---

### Finding 3: YouTube Channel Mapping Incomplete
**YouTube MySQL (Lines 30-56):**
```php
protected $youtubeChannelMapping = [
    'UCgApn8_gjpkBGfoL1IUlo4Q' => null, // Hidabroot (English) - needs mapping
    'UCWST0XCpm732TKZbAp8vE2Q' => null, // הלויין של מרן - needs mapping
    // ... all 22 channels have null values!
];
```

**Current:** The `buildChannelMapping()` method (Lines 420-468) uses name hints to auto-discover:
```php
$nameHints = [
    'UCgApn8_gjpkBGfoL1IUlo4Q' => 'Hidabroot',
    'UCWST0XCpm732TKZbAp8vE2Q' => 'הלויין',
    // ... etc
];
```

**Action Needed:** Verify the channels exist in MySQL with these name hints.

---

## Test Plan

### Pre-Deployment Tests

#### Test 1: TorahAnytime Dry-Run (NO DATABASE CHANGES)
```bash
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel

# Test MySQL version with dry-run
php artisan torahanytime:fetch-latest-mysql --dry-run --limit=5

# Expected output:
# ✅ Banner shown
# ✅ Fetches 5 lectures from API
# ✅ Loads channels from MySQL
# ✅ Displays processing progress
# ✅ Summary shows 0 created (dry-run mode)
# ✅ No database changes
```

**Success Criteria:**
- Command completes without errors
- Output shows 5 lectures fetched
- Channels loaded from MySQL (not Firestore)
- Summary displays correctly

---

#### Test 2: TorahAnytime Actual Import (SMALL BATCH)
```bash
# Import just 5 lectures
php artisan torahanytime:fetch-latest-mysql --limit=5

# Expected:
# ✅ Creates PlatformVideo records
# ✅ Updates PlatformChannel video_count
# ✅ Records in CommandLog
# ✅ No Firestore writes
```

**Verification:**
```sql
-- Check MySQL data created
SELECT COUNT(*) FROM platform_videos WHERE firebase_id LIKE 'ta_%';

-- Check channel updates
SELECT id, channel_name, video_count FROM platform_channels 
WHERE video_count > 0 LIMIT 5;

-- Check CommandLog
SELECT * FROM command_logs WHERE command_name = 'torahanytime:fetch-latest' 
ORDER BY created_at DESC LIMIT 1;
```

---

#### Test 3: YouTube Dry-Run (Channel Mapping)
```bash
# First, see what channels get mapped
php artisan youtube:fetch-latest-mysql --dry-run

# Expected output:
# ✅ "Building channel mapping from MySQL..."
# ✅ "Mapped X YouTube channels to MySQL channels"
# ✅ Shows which YouTube channels matched
# ✅ Processing shown for found matches
```

**Success Criteria:**
- At least some channels should map successfully
- Output shows count of mapped channels
- No errors during mapping

---

#### Test 4: YouTube Actual Import (SINGLE CHANNEL TEST)
```bash
# List available mapped channels first
php artisan youtube:fetch-latest-mysql --dry-run

# Then test one specific channel (use ID from mapping output)
php artisan youtube:fetch-latest-mysql --channel=<mysql_channel_id> --limit=3

# Expected:
# ✅ Downloads 3 videos from YouTube
# ✅ Uploads to S3/CloudFront
# ✅ Creates PlatformVideo records
# ✅ Updates channel video_count
# ✅ Records in CommandLog
```

---

#### Test 5: Verify No Firestore Writes
```bash
# Run fetch commands and verify ONLY MySQL is written to

# Check Firebase usage:
# 1. Open Firebase Console
# 2. Check "all_videos" collection - should NOT have new documents
# 3. Check "channels" collection - should NOT be updated

# OR check application logs for Firestore calls
php artisan pail --filter=Firestore
```

---

### Data Validation Tests

#### Test 6: Video Data Completeness
```php
// Verify all required fields are populated

$video = \App\Models\PlatformVideo::latest('id')->first();

assert($video->firebase_id !== null, 'firebase_id missing');
assert($video->channel_id !== null, 'channel_id missing');
assert($video->video_title !== null, 'title missing');
assert($video->upload_time !== null, 'upload_time missing');
assert($video->is_approved === true, 'Should be pre-approved');
assert($video->is_public === true, 'Should be public');

// For YouTube videos
if (str_starts_with($video->firebase_id, 'yt_')) {
    assert($video->video_url !== null, 'YouTube video_url missing');
    assert($video->is_mp4 === true, 'YouTube should be MP4');
}

// For TorahAnytime videos
if (str_starts_with($video->firebase_id, 'ta_')) {
    assert(
        $video->video_url !== null || $video->audio_url !== null,
        'Must have video_url or audio_url'
    );
}
```

---

#### Test 7: Channel Statistics Update
```php
$channel = \App\Models\PlatformChannel::latest('recent_upload_time')
    ->first();

// Verify timestamps updated
assert($channel->recent_upload_time !== null, 'recent_upload_time not updated');
assert($channel->video_count > 0, 'video_count not incremented');

// Verify relationship works
$videos = $channel->videos()->count();
assert($videos > 0, 'Channel videos relationship broken');
```

---

#### Test 8: CommandLog Recording
```php
$log = \App\Models\CommandLog::where('command_name', 'torahanytime:fetch-latest')
    ->latest()
    ->first();

assert($log !== null, 'CommandLog not created');
assert($log->status === 'completed', 'Status should be completed');
assert($log->statistics['videos_fetched'] > 0, 'videos_fetched not recorded');
assert($log->options['mysql_only'] === true, 'Should mark as MySQL-only');
```

---

## Implementation Steps

### Step 1: Verify MySQL Data (TODAY)

```bash
# Check if channels exist in MySQL
mysql -u root -p -e "
  SELECT id, channel_name, video_count FROM jewtube_production.platform_channels 
  WHERE channel_name LIKE '%Hidabroot%' 
     OR channel_name LIKE '%Galed%'
     OR channel_name LIKE '%רב%' 
  LIMIT 10;
"

# Check PlatformVideo structure
mysql -u root -p -e "
  DESCRIBE jewtube_production.platform_videos;
"
```

---

### Step 2: Run TorahAnytime Dry-Run

```bash
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel

# Run with dry-run to verify logic
php artisan torahanytime:fetch-latest-mysql --dry-run --limit=10

# Capture output for review
php artisan torahanytime:fetch-latest-mysql --dry-run --limit=10 > /tmp/ta_dryrun.txt 2>&1

# Check for errors
grep -i error /tmp/ta_dryrun.txt || echo "No errors found"
grep -i "skipped" /tmp/ta_dryrun.txt || echo "No skipped videos"
```

---

### Step 3: Run YouTube Channel Mapping

```bash
# Test the auto-discovery mechanism
php artisan youtube:fetch-latest-mysql --dry-run

# This will show:
# 1. How many channels are in MySQL
# 2. How many YouTube channels could be mapped
# 3. Which channels couldn't be mapped
```

---

### Step 4: Run Real Import (Controlled)

```bash
# TorahAnytime - small batch
php artisan torahanytime:fetch-latest-mysql --limit=5

# Check results
mysql -u root -p -e "
  SELECT COUNT(*) as new_videos FROM jewtube_production.platform_videos 
  WHERE firebase_id LIKE 'ta_%' AND created_at > NOW() - INTERVAL 5 MINUTE;
"

# YouTube - single channel
php artisan youtube:fetch-latest-mysql --channel=<id> --limit=3

# Check results
mysql -u root -p -e "
  SELECT COUNT(*) as new_videos FROM jewtube_production.platform_videos 
  WHERE firebase_id LIKE 'yt_%' AND created_at > NOW() - INTERVAL 5 MINUTE;
"
```

---

### Step 5: Verify No Firestore Writes

```bash
# Check Firestore console or use Firebase CLI
firebase firestore:export --project=<project-id> /tmp/firestore_backup

# Or check that all_videos collection doesn't have new TA/YouTube videos
# by comparing timestamps before/after fetch
```

---

## Issue Resolution Checklist

### Issue: Categories Are Null
**Status:** ⚠️ BLOCKING

**Options:**
1. **Migrate categories to MySQL first** (PREFERRED)
   - Create `platform_categories` table
   - Migrate data from Firestore
   - Update fetch commands to use MySQL categories
   - Update `PlatformVideo->category()` relationship

2. **Use Firebase temporarily** (QUICK FIX)
   - Keep `category_id` null in MySQL
   - Query categories from Firebase when needed
   - Migrate later in Phase 2

3. **Default to category** (SIMPLE FIX)
   - Assign all TA videos to "Torah Classes" category
   - Assign all YouTube videos to "Torah Classes" category
   - Manual categorization later

**Recommended:** Option 2 (temporary Firebase) until full category migration is done.

---

### Issue: YouTube Channel Mapping
**Status:** ⚠️ NEEDS VERIFICATION

**Resolution Steps:**
```bash
# 1. Check what channels exist in MySQL
mysql -u root -p -e "
  SELECT id, channel_name FROM jewtube_production.platform_channels 
  ORDER BY channel_name;
" > /tmp/channels.txt

# 2. Verify hints in YouTube command match actual names
# Edit app/Console/Commands/YoutubeFetchLatestMySQL.php
# Update nameHints array with actual MySQL channel names

# 3. Test mapping
php artisan youtube:fetch-latest-mysql --dry-run
# Should show "Mapped X YouTube channels to MySQL channels"

# 4. If mapping fails:
# - Verify YouTube channels are created in MySQL
# - Adjust name hints to match actual names
# - Consider adding more robust matching logic
```

---

### Issue: Both Firebase and MySQL Versions Exist
**Status:** ✅ ACCEPTABLE (for now)

**Plan:**
1. **Phase 1 (NOW):** Keep both, use MySQL versions
2. **Phase 2 (AFTER TESTING):** Disable Firebase versions with clear deprecation notice
3. **Phase 3 (PRODUCTION):** Remove Firebase versions entirely

**Deprecation Notice Template:**
```php
class TorahAnytimeFetchLatest extends Command
{
    // ... existing code ...
    
    public function handle()
    {
        $this->warn('⚠️  DEPRECATED: This command uses Firebase.');
        $this->warn('Please use: php artisan torahanytime:fetch-latest-mysql');
        $this->confirm('Continue anyway?', false) or exit(1);
        
        // ... rest of code ...
    }
}
```

---

## Success Criteria

### All tests pass:
- [ ] TorahAnytime dry-run completes without errors
- [ ] TorahAnytime import creates videos in MySQL only
- [ ] YouTube dry-run shows channel mapping success
- [ ] YouTube import creates videos in MySQL only
- [ ] No Firestore write operations during MySQL fetch commands
- [ ] CommandLog records are created correctly
- [ ] Video relationships work (channel->videos)
- [ ] All video fields properly populated
- [ ] Channel statistics updated (video_count, recent_upload_time)

---

## Deployment Checklist

### Pre-Deployment
- [ ] Run all test cases from "Test Plan" section
- [ ] Verify no Firestore writes occur
- [ ] Check S3 uploads work for YouTube videos
- [ ] Verify CommandLog recording
- [ ] Document any missing channels in YouTube mapping

### Production Deployment
- [ ] Run with `--limit=10` first to test
- [ ] Monitor S3 bandwidth usage
- [ ] Check command execution time
- [ ] Verify no duplicate videos created
- [ ] Monitor error logs for any issues

### Post-Deployment
- [ ] Schedule regular fetch runs via cron
- [ ] Monitor CommandLog for failures
- [ ] Check for orphaned local video files
- [ ] Verify video playback works
- [ ] Monitor S3 cost/usage

---

## Command Reference

### TorahAnytime MySQL Command

```bash
# Dry-run (no changes)
php artisan torahanytime:fetch-latest-mysql --dry-run

# Import all available
php artisan torahanytime:fetch-latest-mysql

# Import with limit
php artisan torahanytime:fetch-latest-mysql --limit=50

# Force re-fetch (ignore recent check)
php artisan torahanytime:fetch-latest-mysql --force

# With pagination
php artisan torahanytime:fetch-latest-mysql --limit=100 --offset=100
```

---

### YouTube MySQL Command

```bash
# Dry-run (shows channel mapping)
php artisan youtube:fetch-latest-mysql --dry-run

# Fetch from all mapped channels
php artisan youtube:fetch-latest-mysql

# Fetch from specific channel
php artisan youtube:fetch-latest-mysql --channel=5 --limit=10

# Force re-fetch
php artisan youtube:fetch-latest-mysql --force

# Custom limit per channel
php artisan youtube:fetch-latest-mysql --limit=25
```

---

## File Locations Reference

```
JewTubePanel/
├── app/Console/Commands/
│   ├── TorahAnytimeFetchLatest.php           ← Firebase (DEPRECATED)
│   ├── TorahAnytimeFetchLatestMySQL.php      ← MySQL (USE THIS)
│   ├── YoutubeFetchLatest.php                ← Firebase (DEPRECATED)
│   └── YoutubeFetchLatestMySQL.php           ← MySQL (USE THIS)
├── app/Models/
│   ├── PlatformVideo.php                    ← Main video model
│   ├── PlatformChannel.php                  ← Main channel model
│   └── CommandLog.php                       ← Command tracking
└── database/migrations/
    ├── 2025_10_30_214927_create_platform_videos_table.php
    └── 2025_10_30_214925_create_platform_channels_table.php
```

---

## Next Steps

1. **Run Test Plan** - Execute all tests listed above
2. **Document Findings** - Note any failures or unexpected behavior
3. **Resolve Categories** - Decide on temporary vs permanent solution
4. **Verify YouTube Mapping** - Check that channels auto-map correctly
5. **Schedule Regular Runs** - Set up cron jobs for automatic fetching
6. **Monitor Production** - Watch logs and CommandLog for issues

---

## Contact & Escalation

If tests fail:
1. Check error messages in output
2. Review CommandLog for detailed errors
3. Check application logs: `php artisan pail`
4. Verify MySQL connectivity
5. Verify API keys (YouTube, TorahAnytime)
6. Check S3 credentials for YouTube imports

---

## Document History

- **v1.0** (Nov 12, 2025) - Initial analysis and action plan
