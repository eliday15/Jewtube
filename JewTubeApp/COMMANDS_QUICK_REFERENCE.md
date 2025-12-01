# Production Commands - Quick Reference

**Date**: 2025-11-03
**Status**: Ready for Production

---

## New Commands Summary

Three new production-ready commands have been created:

### 1. Master Migration Command ✅

```bash
php artisan migrate:all-to-mysql
```

**Purpose**: Orchestrates complete Firebase → MySQL migration
**File**: `app/Console/Commands/MigrateAllToMySQL.php`
**Status**: ✅ Tested and working

**Quick Options**:
```bash
# Test without executing
php artisan migrate:all-to-mysql --dry-run

# Full migration with custom batch sizes
php artisan migrate:all-to-mysql \
  --users-limit=1000 \
  --channels-limit=200 \
  --videos-limit=1000 \
  --comments-limit=2000

# Skip already migrated data
php artisan migrate:all-to-mysql \
  --skip-users \
  --skip-channels
```

---

### 2. TorahAnytime Fetch (MySQL) ✅

```bash
php artisan torahanytime:fetch-latest-mysql
```

**Purpose**: Fetch TorahAnytime lectures → save to MySQL (NO Firebase)
**File**: `app/Console/Commands/TorahAnytimeFetchLatestMySQL.php`
**Status**: ✅ Tested and working

**Quick Options**:
```bash
# Test without saving
php artisan torahanytime:fetch-latest-mysql --dry-run

# Fetch 200 lectures
php artisan torahanytime:fetch-latest-mysql --limit=200

# Fetch with pagination
php artisan torahanytime:fetch-latest-mysql --limit=200 --offset=200

# Force fetch (ignore recent run check)
php artisan torahanytime:fetch-latest-mysql --force
```

---

### 3. YouTube Fetch (MySQL) ✅

```bash
php artisan youtube:fetch-latest-mysql
```

**Purpose**: Fetch YouTube videos → save to MySQL (NO Firebase)
**File**: `app/Console/Commands/YoutubeFetchLatestMySQL.php`
**Status**: ✅ Tested and working

**Quick Options**:
```bash
# Test without downloading
php artisan youtube:fetch-latest-mysql --dry-run

# Fetch 10 videos per channel
php artisan youtube:fetch-latest-mysql --limit=10

# Fetch specific channel only
php artisan youtube:fetch-latest-mysql --channel=42

# Force fetch (ignore recent run check)
php artisan youtube:fetch-latest-mysql --force
```

**Requirements**:
- yt-dlp installed
- YouTube API key in .env (YOUTUBE_API_KEY)
- S3 credentials configured
- FFmpeg installed

---

## Production Migration - Quick Steps

### Step 1: Pre-Flight Checks (5 minutes)

```bash
# Verify commands are available
php artisan list | grep -E "(migrate:all|torahanytime.*mysql|youtube.*mysql)"

# Test dry-run
php artisan migrate:all-to-mysql --dry-run

# Backup database
mysqldump -u username -p jewtube_db > backup_$(date +%Y%m%d_%H%M%S).sql
```

---

### Step 2: Run Migration (4-6 hours)

```bash
# Start in screen/tmux
screen -S migration

# Run full migration
php artisan migrate:all-to-mysql \
  --users-limit=1000 \
  --channels-limit=200 \
  --videos-limit=1000 \
  --comments-limit=2000 \
  --video-urls-limit=2000

# Detach: Ctrl+A, D
# Reattach: screen -r migration
```

---

### Step 3: Verify Migration (15 minutes)

```bash
# Check counts
php artisan tinker --execute="
echo 'Users: ' . App\\Models\\PlatformUser::count() . PHP_EOL;
echo 'Channels: ' . App\\Models\\PlatformChannel::count() . PHP_EOL;
echo 'Videos: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
echo 'Comments: ' . App\\Models\\PlatformComment::count() . PHP_EOL;
"

# Test random video
php artisan tinker --execute="
\$video = App\\Models\\PlatformVideo::whereNotNull('video_url')->inRandomOrder()->first();
echo 'Video: ' . \$video->video_title . PHP_EOL;
echo 'URL: ' . \$video->video_url . PHP_EOL;
\$headers = @get_headers(\$video->video_url, 1);
echo 'Status: ' . \$headers[0] . PHP_EOL;
"
```

---

### Step 4: Switch to MySQL Fetch Commands (5 minutes)

**Update cron jobs**:
```cron
# Old (remove these)
# 0 */6 * * * php artisan torahanytime:fetch-latest
# 0 */12 * * * php artisan youtube:fetch-latest

# New (add these)
0 */6 * * * php artisan torahanytime:fetch-latest-mysql --limit=200
0 */12 * * * php artisan youtube:fetch-latest-mysql --limit=10
```

**Update Laravel Scheduler** (`app/Console/Kernel.php`):
```php
// Old (remove)
// $schedule->command('torahanytime:fetch-latest')->everySixHours();
// $schedule->command('youtube:fetch-latest')->twiceDaily();

// New (add)
$schedule->command('torahanytime:fetch-latest-mysql --limit=200')->everySixHours();
$schedule->command('youtube:fetch-latest-mysql --limit=10')->twiceDaily();
```

---

### Step 5: Clear Caches (2 minutes)

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear
```

---

### Step 6: Monitor (24-48 hours)

```bash
# Watch logs
tail -f storage/logs/laravel.log

# Check new videos
php artisan tinker --execute="
echo 'Videos today: ' . App\\Models\\PlatformVideo::whereDate('created_at', today())->count() . PHP_EOL;
"

# Monitor errors
grep -i error storage/logs/laravel.log | tail -20
```

---

## Common Scenarios

### Scenario 1: First Time Migration

```bash
# 1. Dry run test
php artisan migrate:all-to-mysql --dry-run

# 2. Small batch test
php artisan migrate:all-to-mysql \
  --users-limit=100 \
  --channels-limit=20 \
  --videos-limit=100 \
  --comments-limit=200

# 3. Verify test results
php artisan tinker --execute="echo App\\Models\\PlatformVideo::count();"

# 4. Full migration
php artisan migrate:all-to-mysql
```

---

### Scenario 2: Resume Failed Migration

```bash
# Check what was completed
php artisan tinker --execute="
echo 'Users: ' . App\\Models\\PlatformUser::count() . PHP_EOL;
echo 'Channels: ' . App\\Models\\PlatformChannel::count() . PHP_EOL;
echo 'Videos: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
"

# Resume from where it failed
php artisan migrate:all-to-mysql \
  --skip-users \
  --skip-channels \
  --videos-limit=500
```

---

### Scenario 3: Daily Operations (Post-Migration)

```bash
# Morning: Fetch TorahAnytime lectures
php artisan torahanytime:fetch-latest-mysql --limit=200

# Evening: Fetch YouTube videos
php artisan youtube:fetch-latest-mysql --limit=10

# Check activity
php artisan tinker --execute="
echo 'Videos today: ' . App\\Models\\PlatformVideo::whereDate('created_at', today())->count() . PHP_EOL;
"
```

---

### Scenario 4: Fetch Specific Content

```bash
# Fetch more TorahAnytime lectures
php artisan torahanytime:fetch-latest-mysql --limit=500

# Fetch from specific YouTube channel
php artisan youtube:fetch-latest-mysql --channel=42 --limit=20

# Force fetch even if recent run exists
php artisan torahanytime:fetch-latest-mysql --force --limit=100
```

---

## Troubleshooting Quick Fixes

### Issue: Commands Not Found

```bash
# Clear and rebuild autoload
composer dump-autoload
php artisan clear-compiled
php artisan config:clear
```

---

### Issue: Migration Fails Mid-Way

```bash
# Check progress
php artisan tinker --execute="
echo 'Users: ' . App\\Models\\PlatformUser::count() . PHP_EOL;
echo 'Channels: ' . App\\Models\\PlatformChannel::count() . PHP_EOL;
echo 'Videos: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
"

# Resume with skip options
php artisan migrate:all-to-mysql --skip-users --skip-channels
```

---

### Issue: Videos Showing 403 Errors

```bash
# Check if video_url is NULL
php artisan tinker --execute="
\$nullUrls = App\\Models\\PlatformVideo::whereNull('video_url')->count();
echo 'Videos without URL: ' . \$nullUrls . PHP_EOL;
"

# Run video URL migration
php artisan migrate:video-urls --limit=1000
```

---

### Issue: Out of Memory

```bash
# Increase memory limit
php -d memory_limit=2048M artisan migrate:all-to-mysql \
  --users-limit=200 \
  --channels-limit=50 \
  --videos-limit=200
```

---

### Issue: TorahAnytime - No Channel Match

```bash
# List channels
php artisan tinker --execute="
\$channels = App\\Models\\PlatformChannel::select('id', 'channel_name')->get();
foreach (\$channels as \$ch) {
    echo \$ch->id . ': ' . \$ch->channel_name . PHP_EOL;
}
"

# Check Hebrew name mappings in:
# app/Console/Commands/TorahAnytimeFetchLatestMySQL.php
# Update hebrewNamesMap array
```

---

### Issue: YouTube - yt-dlp Fails

```bash
# Update yt-dlp
pip install --upgrade yt-dlp

# Test manually
yt-dlp "https://www.youtube.com/watch?v=VIDEO_ID"

# Check cookies file
ls -la app/Console/Commands/cookies.txt
```

---

## Emergency Rollback

### Rollback Level 1: Switch Back to Firebase Commands

```bash
# Update cron to use old commands
# OLD: php artisan torahanytime:fetch-latest
# OLD: php artisan youtube:fetch-latest
```

---

### Rollback Level 2: Restore Database

```bash
# Stop app
php artisan down

# Restore backup
mysql -u username -p jewtube_db < backup_20251103_120000.sql

# Clear caches
php artisan cache:clear
php artisan config:clear

# Restart app
php artisan up
```

---

## Verification Checklist

After migration, verify:

- [ ] `php artisan list` shows all 3 new commands
- [ ] Dry-run works: `php artisan migrate:all-to-mysql --dry-run`
- [ ] User count > 0: `App\Models\PlatformUser::count()`
- [ ] Channel count > 0: `App\Models\PlatformChannel::count()`
- [ ] Video count > 0: `App\Models\PlatformVideo::count()`
- [ ] Random video URL returns 200 OK
- [ ] TorahAnytime fetch works
- [ ] YouTube fetch works
- [ ] No 403 errors on video playback
- [ ] Homepage loads correctly
- [ ] Search works
- [ ] Video playback works

---

## Key Files

### Commands
- `app/Console/Commands/MigrateAllToMySQL.php`
- `app/Console/Commands/TorahAnytimeFetchLatestMySQL.php`
- `app/Console/Commands/YoutubeFetchLatestMySQL.php`

### Documentation
- `PRODUCTION_MIGRATION_GUIDE.md` - Complete guide (this file's big brother)
- `COMMANDS_QUICK_REFERENCE.md` - This file
- `MIGRATION_COMMANDS_ANALYSIS.md` - Technical analysis
- `MIGRATION_QUICK_REFERENCE.md` - Migration command reference

### Models
- `app/Models/PlatformVideo.php`
- `app/Models/PlatformChannel.php`
- `app/Models/PlatformUser.php`
- `app/Models/PlatformComment.php`

---

## Support

### Logs
```bash
# Laravel
tail -f storage/logs/laravel.log

# MySQL slow queries
tail -f /var/log/mysql/slow.log

# Web server
tail -f /var/log/nginx/error.log
```

### Monitoring
```bash
# Watch video count in real-time
watch -n 5 'php artisan tinker --execute="echo App\\\\Models\\\\PlatformVideo::count();"'

# Check disk usage
df -h

# Check MySQL processes
mysql -u username -p -e "SHOW PROCESSLIST;"
```

---

## Success Metrics

After migration completion:

| Metric | Target | Check Command |
|--------|--------|---------------|
| Users Migrated | 100% | `App\Models\PlatformUser::count()` |
| Channels Migrated | 100% | `App\Models\PlatformChannel::count()` |
| Videos Migrated | 100% | `App\Models\PlatformVideo::count()` |
| Videos with URLs | >95% | `App\Models\PlatformVideo::whereNotNull('video_url')->count()` |
| No 403 Errors | 0 | Test random video playback |
| TorahAnytime Fetch | Working | `php artisan torahanytime:fetch-latest-mysql --dry-run` |
| YouTube Fetch | Working | `php artisan youtube:fetch-latest-mysql --dry-run` |

---

**Last Updated**: 2025-11-03
**Version**: 1.0
**Status**: Production Ready ✅

---

## Quick Copy-Paste Commands

### Pre-Migration
```bash
# Backup
mysqldump -u username -p jewtube_db > backup_$(date +%Y%m%d_%H%M%S).sql

# Test
php artisan migrate:all-to-mysql --dry-run
```

### Migration
```bash
# Full migration
screen -S migration
php artisan migrate:all-to-mysql
```

### Verification
```bash
php artisan tinker --execute="
echo 'Users: ' . App\\Models\\PlatformUser::count() . PHP_EOL;
echo 'Channels: ' . App\\Models\\PlatformChannel::count() . PHP_EOL;
echo 'Videos: ' . App\\Models\\PlatformVideo::count() . PHP_EOL;
"
```

### Daily Operations
```bash
# Fetch content
php artisan torahanytime:fetch-latest-mysql --limit=200
php artisan youtube:fetch-latest-mysql --limit=10

# Clear caches
php artisan cache:clear && php artisan config:clear
```

---

**END OF QUICK REFERENCE**
