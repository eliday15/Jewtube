# Videos Migration - Quick Start Guide

**Command**: `MigrateVideosToMySQL`
**Status**: ✅ READY FOR TESTING
**Records**: 4,361 videos from Firebase

---

## TL;DR

```bash
# 1. Test with 10 videos (dry run)
cd JewTubePanel
php artisan migrate:videos-to-mysql --dry-run --limit=10

# 2. If successful, migrate 100 videos for real
php artisan migrate:videos-to-mysql --limit=100

# 3. Verify in MySQL
mysql -u your_user -p your_database
SELECT COUNT(*) FROM platform_videos;  -- Should be 100

# 4. When confident, migrate all
php artisan migrate:videos-to-mysql  # ~15 minutes
```

---

## Prerequisites ✅

**Required (in order)**:
1. ✅ Phase 1 complete (database schema created)
2. ✅ Users migrated (`platform_users` has records)
3. ✅ Channels migrated (`platform_channels` has records)

**Check prerequisites**:
```bash
php artisan migrate:videos-to-mysql --dry-run --limit=1
```

If channels aren't migrated, you'll see:
```
❌ No channels found in platform_channels table!
Please migrate channels first: php artisan migrate:channels-to-mysql
```

---

## Command Options

```bash
php artisan migrate:videos-to-mysql
    [--dry-run]      # Preview without making changes
    [--limit=N]      # Process only N videos (0 = all)
    [--skip=N]       # Skip first N videos (for resume)
```

---

## Common Usage Scenarios

### Testing & Development

```bash
# Quick test (5 videos, no changes)
php artisan migrate:videos-to-mysql --dry-run --limit=5

# Small batch (50 videos)
php artisan migrate:videos-to-mysql --limit=50

# Check what was migrated
mysql> SELECT firebase_id, video_title, channel_id, duration_ms
       FROM platform_videos
       LIMIT 10;
```

### Production Migration

```bash
# Strategy 1: All at once (~15 min)
php artisan migrate:videos-to-mysql

# Strategy 2: Batches (safer)
php artisan migrate:videos-to-mysql --limit=1000  # First 1000
php artisan migrate:videos-to-mysql --skip=1000 --limit=1000  # Next 1000
php artisan migrate:videos-to-mysql --skip=2000 --limit=1000  # Next 1000
php artisan migrate:videos-to-mysql --skip=3000  # Remaining 1361

# Strategy 3: By categories (requires custom filtering)
# Not implemented yet, but could be added if needed
```

---

## Expected Output

### Successful Run

```
🚀 Starting Firebase → MySQL Video Migration
Mode: DRY RUN (no changes)
Limit: 10 videos

✅ Found 1197 channels in MySQL
✅ Cached 20 categories

📥 Fetching videos from Firestore...
Found 4361 videos in Firebase

Processing 10 videos...
 10/10 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓] 100%

═══════════════════════════════════════════
📊 Migration Summary
═══════════════════════════════════════════
✅ Videos migrated: 10
⏭️  Videos skipped (already exist): 0
❌ Errors: 0
═══════════════════════════════════════════
⚠️  This was a DRY RUN. No changes were made.
Run without --dry-run to apply changes.
```

### With Errors

```
...
═══════════════════════════════════════════
📊 Migration Summary
═══════════════════════════════════════════
✅ Videos migrated: 8
⏭️  Videos skipped (already exist): 0
❌ Errors: 2
═══════════════════════════════════════════

❌ Errors encountered:
  - Video xyz123: Channel not found in MySQL: ch_abc456
  - Video abc789: Video has no channelID
```

---

## What Gets Transformed

### Key Field Mappings

| What You'll See in Firebase | What Goes to MySQL |
|----------------------------|-------------------|
| videoTitle: "Torah Lesson" | video_title: "Torah Lesson" |
| channelID: "ch_xyz123" | channel_id: 42 (MySQL FK) |
| category: "Torah Study" | category_id: 5 (MySQL FK) |
| videoduration: "5:30" | duration_ms: 330000 |
| videoduration: 300 | duration_ms: 300000 |
| likes: ["user1", "user2"] | like_count: 2 |
| likes: 42 | like_count: 42 |
| isPrivate: true | is_public: false |
| isDeleted: false | is_approved: true |

---

## Troubleshooting

### Error: "No channels found in platform_channels table"

**Problem**: You need to migrate channels first

**Solution**:
```bash
php artisan migrate:channels-to-mysql --dry-run --limit=10
php artisan migrate:channels-to-mysql
```

### Error: "Channel not found in MySQL: ch_xyz123"

**Problem**: Video references a channel that wasn't migrated (or doesn't exist)

**What Happens**: Video is skipped, error is logged, migration continues

**To Fix**:
- Check if that channel exists in Firebase
- Ensure all channels were migrated first
- Check error log for pattern (if many videos fail, might be data issue)

### Warning: "Could not cache categories"

**Problem**: Categories table doesn't exist or is empty

**Impact**: Minor - videos will still migrate but category_id will be NULL

**Solution**: Ensure categories are in your database (they should be from existing Laravel app)

### Slow Performance

**Expected**: ~300 videos/minute (~15 min for all 4,361)

**If Slower**:
- Check database connection (network latency)
- Check available memory
- Check for other processes using MySQL

**Optimization Already Implemented**:
- Category caching (1 query vs 4,361)
- Efficient EXISTS queries for duplicates

---

## Validation Queries

After migration, verify data quality:

```sql
-- 1. Count total videos
SELECT COUNT(*) FROM platform_videos;
-- Expected: 4,361 (or close, minus errors)

-- 2. Check for orphaned videos (should be 0)
SELECT COUNT(*)
FROM platform_videos v
LEFT JOIN platform_channels c ON v.channel_id = c.id
WHERE c.id IS NULL;

-- 3. Category distribution
SELECT
    COALESCE(cat.name, 'Uncategorized') as category,
    COUNT(*) as video_count
FROM platform_videos v
LEFT JOIN categories cat ON v.category_id = cat.id
GROUP BY v.category_id, cat.name
ORDER BY video_count DESC;

-- 4. Videos without titles
SELECT COUNT(*) FROM platform_videos
WHERE video_title = 'Untitled Video';

-- 5. Average video duration
SELECT
    AVG(duration_ms)/1000 as avg_seconds,
    AVG(duration_ms)/60000 as avg_minutes
FROM platform_videos;

-- 6. Like/dislike distribution
SELECT
    CASE
        WHEN like_count = 0 THEN '0 likes'
        WHEN like_count BETWEEN 1 AND 10 THEN '1-10 likes'
        WHEN like_count BETWEEN 11 AND 50 THEN '11-50 likes'
        ELSE '50+ likes'
    END as like_range,
    COUNT(*) as video_count
FROM platform_videos
GROUP BY like_range
ORDER BY MIN(like_count);

-- 7. Recent uploads
SELECT video_title, upload_time
FROM platform_videos
ORDER BY upload_time DESC
LIMIT 10;

-- 8. Check for NULL upload times
SELECT COUNT(*) FROM platform_videos
WHERE upload_time IS NULL;
```

---

## Performance

### Expected Timeline

| Records | Speed | Time |
|---------|-------|------|
| 10 (testing) | 400/min | <1 sec |
| 100 (testing) | 350/min | ~20 sec |
| 1,000 | 300/min | ~3 min |
| 4,361 (all) | 300/min | ~15 min |

### Factors Affecting Speed

**Optimized** ✅:
- Category caching (1 query total)
- Batch Firebase fetch
- Efficient duplicate checking

**Not Optimized** (but necessary):
- Channel FK lookups (1 per video)
- Individual MySQL inserts
- Timestamp parsing

---

## Data Safety

### What's Protected

✅ **Firebase data**: Read-only, never modified
✅ **Duplicate prevention**: firebase_id unique constraint
✅ **Foreign key integrity**: Validated before insert
✅ **Rollback available**: Database migrations reversible

### What to Watch

🟡 **Partial failures**: Some videos may fail, others succeed
- ✅ Error logging shows which videos failed
- ✅ Can re-run command (skips existing)

🟡 **Category mapping**: Nullable, so missing categories = NULL
- ✅ Videos still migrated
- ✅ Can update category_id later

---

## Next Steps After Videos Migration

Once videos are successfully migrated:

1. ✅ **Verify counts** (use validation queries above)
2. ✅ **Check for errors** in command output
3. ✅ **Test foreign keys** (no orphaned videos)
4. 📋 **Implement comments migration** (next command)
5. 📋 **Implement subscriptions extraction**
6. 📋 **Complete Phase 2**

---

## File Location

**Command**: `JewTubePanel/app/Console/Commands/MigrateVideosToMySQL.php`
**Documentation**:
- `PHASE_2_VIDEOS_MIGRATION_COMPLETE.md` (detailed)
- `VIDEOS_MIGRATION_QUICK_START.md` (this file)

---

## Support

### If You Encounter Issues

1. **Check prerequisites** (channels migrated?)
2. **Read error messages** (usually self-explanatory)
3. **Try dry-run first** (`--dry-run --limit=10`)
4. **Start with small batch** (`--limit=100`)
5. **Check documentation** (PHASE_2_VIDEOS_MIGRATION_COMPLETE.md)

### Common Questions

**Q: Can I run this multiple times?**
A: Yes! Already migrated videos are skipped (checks firebase_id)

**Q: What if it fails halfway?**
A: Re-run the command. It will skip already migrated videos and continue.

**Q: Can I migrate in batches?**
A: Yes! Use `--limit` and `--skip` options.

**Q: What if a channel is missing?**
A: That video is skipped, error is logged, migration continues.

**Q: Are categories required?**
A: No, category_id is nullable. Videos without categories get NULL.

**Q: How long does it take?**
A: ~15 minutes for all 4,361 videos.

---

## Quick Reference Card

```
┌─────────────────────────────────────────────────────┐
│         VIDEOS MIGRATION COMMAND REFERENCE          │
├─────────────────────────────────────────────────────┤
│ Test:                                               │
│ $ php artisan migrate:videos-to-mysql \             │
│     --dry-run --limit=10                            │
│                                                     │
│ Migrate:                                            │
│ $ php artisan migrate:videos-to-mysql               │
│                                                     │
│ Resume:                                             │
│ $ php artisan migrate:videos-to-mysql --skip=1000  │
│                                                     │
│ Verify:                                             │
│ mysql> SELECT COUNT(*) FROM platform_videos;        │
├─────────────────────────────────────────────────────┤
│ Records: 4,361 videos                               │
│ Duration: ~15 minutes                               │
│ Dependencies: Users ✅ Channels ✅                   │
│ Status: READY FOR TESTING                           │
└─────────────────────────────────────────────────────┘
```

---

**Last Updated**: 2025-10-30
**Status**: Ready for testing
**Phase**: Phase 2 (37.5% complete)
