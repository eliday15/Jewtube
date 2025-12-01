# Testing Checklist - 50% Milestone

**Phase 2 Progress**: 50% Complete (4/8 Commands)
**Status**: All Core Entities Ready for Testing
**Date**: 2025-10-30

---

## Quick Test Commands

```bash
# Navigate to project
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel

# Test all 4 commands in order
php artisan migrate:users-to-mysql --dry-run --limit=10
php artisan migrate:channels-to-mysql --dry-run --limit=10
php artisan migrate:videos-to-mysql --dry-run --limit=10
php artisan migrate:comments-to-mysql --dry-run --limit=10
```

---

## Testing Order (Critical!)

**MUST follow this exact order** due to foreign key dependencies:

### 1. Users Migration ✅

```bash
# Test
php artisan migrate:users-to-mysql --dry-run --limit=10

# If successful, migrate small batch
php artisan migrate:users-to-mysql --limit=100

# Verify
mysql> SELECT COUNT(*) FROM platform_users;  -- Should be 100
```

**Expected Output**:
- ✅ 10 users migrated
- ⏭️ 0 skipped
- ❌ 0 errors

### 2. Channels Migration ✅

```bash
# Test (AFTER users migrated)
php artisan migrate:channels-to-mysql --dry-run --limit=10

# If successful, migrate
php artisan migrate:channels-to-mysql --limit=50

# Verify
mysql> SELECT COUNT(*) FROM platform_channels;  -- Should be ≤50
```

**Expected Output**:
- ✅ Found X users in MySQL (confirmation of dependency)
- ✅ ~10 channels migrated
- ⏭️ 0 skipped
- ❌ 0 errors

**Dependency Check**:
```bash
# Test WITHOUT users migrated (should fail)
mysql> TRUNCATE platform_users;
php artisan migrate:channels-to-mysql --dry-run --limit=1

# Expected: ❌ No users found! Please migrate users first
```

### 3. Videos Migration ✅

```bash
# Test (AFTER channels migrated)
php artisan migrate:videos-to-mysql --dry-run --limit=10

# If successful, migrate
php artisan migrate:videos-to-mysql --limit=100

# Verify
mysql> SELECT COUNT(*) FROM platform_videos;  -- Should be ≤100
```

**Expected Output**:
- ✅ Found X channels in MySQL
- ✅ Cached Y categories
- ✅ ~10 videos migrated
- ⏭️ 0 skipped
- ❌ 0 errors (or minimal)

### 4. Comments Migration ✅ NEW!

```bash
# Test (AFTER videos AND users migrated)
php artisan migrate:comments-to-mysql --dry-run --limit=20

# If successful, migrate
php artisan migrate:comments-to-mysql --limit=100

# Verify
mysql> SELECT COUNT(*) FROM platform_comments;  -- Should be ≤100
```

**Expected Output**:
- ✅ Found X videos in MySQL
- ✅ Found Y users in MySQL
- Top-level comments: ~15
- Nested comments: ~5
- 📝 Pass 1: Migrating top-level comments... (progress bar)
- 📝 Pass 2: Migrating nested comments... (progress bar)
- ✅ ~20 comments migrated
- ⏭️ 0 skipped
- ❌ 0 errors (or minimal)

---

## Validation Queries

After each migration, run these SQL queries to verify data quality:

### Users Validation

```sql
-- Count users
SELECT COUNT(*) FROM platform_users;

-- Check for required fields
SELECT COUNT(*) FROM platform_users WHERE email IS NULL;  -- Should be 0

-- Sample data
SELECT id, firebase_uid, email, display_name FROM platform_users LIMIT 5;
```

### Channels Validation

```sql
-- Count channels
SELECT COUNT(*) FROM platform_channels;

-- Check foreign key integrity (no orphaned channels)
SELECT COUNT(*)
FROM platform_channels c
LEFT JOIN platform_users u ON c.owner_id = u.id
WHERE u.id IS NULL;  -- Should be 0

-- Sample data
SELECT id, firebase_id, channel_name, owner_id FROM platform_channels LIMIT 5;
```

### Videos Validation

```sql
-- Count videos
SELECT COUNT(*) FROM platform_videos;

-- Check foreign key integrity (no orphaned videos)
SELECT COUNT(*)
FROM platform_videos v
LEFT JOIN platform_channels c ON v.channel_id = c.id
WHERE c.id IS NULL;  -- Should be 0

-- Check duration parsing
SELECT video_title, duration_ms FROM platform_videos WHERE duration_ms > 0 LIMIT 10;

-- Category distribution
SELECT category_id, COUNT(*) as count
FROM platform_videos
GROUP BY category_id;
```

### Comments Validation

```sql
-- Count comments
SELECT COUNT(*) FROM platform_comments;

-- Top-level vs nested
SELECT
    CASE WHEN parent_id IS NULL THEN 'Top-level' ELSE 'Nested' END as type,
    COUNT(*) as count
FROM platform_comments
GROUP BY type;

-- Check foreign key integrity (videos)
SELECT COUNT(*)
FROM platform_comments c
LEFT JOIN platform_videos v ON c.video_id = v.id
WHERE v.id IS NULL;  -- Should be 0

-- Check foreign key integrity (users)
SELECT COUNT(*)
FROM platform_comments c
LEFT JOIN platform_users u ON c.user_id = u.id
WHERE u.id IS NULL;  -- Should be 0

-- Check parent-child relationships
SELECT COUNT(*)
FROM platform_comments c1
LEFT JOIN platform_comments c2 ON c1.parent_id = c2.id
WHERE c1.parent_id IS NOT NULL AND c2.id IS NULL;  -- Should be 0

-- Sample nested comments
SELECT
    c1.id,
    c1.comment_text,
    c1.parent_id,
    c2.comment_text as parent_comment
FROM platform_comments c1
LEFT JOIN platform_comments c2 ON c1.parent_id = c2.id
WHERE c1.parent_id IS NOT NULL
LIMIT 10;
```

---

## Test Scenarios

### Scenario 1: Fresh Migration (Clean Database)

```bash
# 1. Ensure clean state
mysql> TRUNCATE platform_comments;
mysql> TRUNCATE platform_videos;
mysql> TRUNCATE platform_channels;
mysql> TRUNCATE platform_users;

# 2. Migrate in order
php artisan migrate:users-to-mysql --limit=100
php artisan migrate:channels-to-mysql --limit=50
php artisan migrate:videos-to-mysql --limit=100
php artisan migrate:comments-to-mysql --limit=50

# 3. Verify all FK relationships
# (Use validation queries above)
```

### Scenario 2: Resuming Migration

```bash
# If migration was interrupted, resume:
php artisan migrate:users-to-mysql --skip=100 --limit=100
php artisan migrate:channels-to-mysql --skip=50 --limit=50
# etc.
```

### Scenario 3: Re-running (Idempotency Check)

```bash
# Run same command twice
php artisan migrate:users-to-mysql --limit=10
php artisan migrate:users-to-mysql --limit=10

# Second run should skip all (already migrated)
# Expected: ✅ 0 migrated, ⏭️ 10 skipped
```

---

## Common Issues & Solutions

### Issue 1: "No users found in platform_users table"

**Cause**: Trying to migrate channels before users

**Solution**:
```bash
php artisan migrate:users-to-mysql --limit=100
# Then retry channels
```

### Issue 2: "No channels found in platform_channels table"

**Cause**: Trying to migrate videos before channels

**Solution**:
```bash
php artisan migrate:channels-to-mysql --limit=50
# Then retry videos
```

### Issue 3: "No videos found in platform_videos table"

**Cause**: Trying to migrate comments before videos

**Solution**:
```bash
php artisan migrate:videos-to-mysql --limit=100
# Then retry comments
```

### Issue 4: "Channel not found in MySQL: ch_xyz"

**Cause**: Video references a channel that wasn't migrated

**Solution**: This is expected for some videos. They'll be skipped.

**To fix**:
```bash
# Migrate more channels
php artisan migrate:channels-to-mysql
# Then re-run videos migration (will skip already migrated)
```

### Issue 5: "Parent comment not found"

**Cause**: Nested comment's parent doesn't exist

**Impact**: Comment is migrated as top-level (parent_id = NULL)

**This is okay**: Some parent comments may not exist in Firebase

---

## Performance Benchmarks

Expected migration times for small batches:

| Command | Records | Expected Time |
|---------|---------|---------------|
| Users | 100 | ~15 seconds |
| Channels | 50 | ~10 seconds |
| Videos | 100 | ~20 seconds |
| Comments | 50 | ~8 seconds |

If significantly slower:
- Check database connection
- Check available memory
- Check for other processes

---

## Success Criteria

### Users ✅
- [ ] Command runs without errors
- [ ] Count matches expected
- [ ] All users have emails
- [ ] Timestamps parsed correctly

### Channels ✅
- [ ] Command runs without errors
- [ ] All channels have valid owner_id
- [ ] No orphaned channels (FK check passes)
- [ ] Subscriber counts calculated

### Videos ✅
- [ ] Command runs without errors
- [ ] All videos have valid channel_id
- [ ] Durations parsed correctly (not 0)
- [ ] Categories mapped (or NULL)
- [ ] No orphaned videos (FK check passes)

### Comments ✅
- [ ] Command runs without errors
- [ ] Two-pass migration completes
- [ ] Nested comments have valid parent_id
- [ ] No orphaned comments (FK checks pass)
- [ ] Parent-child relationships intact

---

## Full Migration Test (When Ready)

```bash
# Complete migration sequence
php artisan migrate:users-to-mysql           # ~5 min for 2,176
php artisan migrate:channels-to-mysql        # ~3 min for 1,197
php artisan migrate:videos-to-mysql          # ~15 min for 4,361
php artisan migrate:comments-to-mysql        # ~2.5 min for ~1,000

# Total: ~25 minutes
```

**Then verify**:
```sql
SELECT
    'users' as table_name,
    COUNT(*) as count
FROM platform_users
UNION ALL
SELECT 'channels', COUNT(*) FROM platform_channels
UNION ALL
SELECT 'videos', COUNT(*) FROM platform_videos
UNION ALL
SELECT 'comments', COUNT(*) FROM platform_comments;

-- Expected:
-- users: 2,176
-- channels: 1,197
-- videos: 4,361
-- comments: ~1,000
```

---

## Rollback Procedure

If migration fails and needs rollback:

```bash
# Option 1: Truncate tables
mysql> TRUNCATE platform_comments;
mysql> TRUNCATE platform_videos;
mysql> TRUNCATE platform_channels;
mysql> TRUNCATE platform_users;

# Option 2: Rollback migrations (more drastic)
php artisan migrate:rollback --step=8

# Then re-run migrations
php artisan migrate

# Then retry data migration
php artisan migrate:users-to-mysql --limit=100
```

---

## Next Steps After Testing

Once all 4 commands are tested and working:

1. ✅ **Verify data integrity** (FK checks pass)
2. ✅ **Document any issues** encountered
3. 📋 **Proceed to subscriptions extraction**
4. 📋 **Implement remaining extractors**
5. 📋 **Complete Phase 2**

---

## Quick Reference Card

```
┌─────────────────────────────────────────────────────┐
│              TESTING QUICK REFERENCE                │
├─────────────────────────────────────────────────────┤
│ 1. Users:                                           │
│    $ php artisan migrate:users-to-mysql \           │
│        --dry-run --limit=10                         │
│                                                     │
│ 2. Channels:                                        │
│    $ php artisan migrate:channels-to-mysql \        │
│        --dry-run --limit=10                         │
│                                                     │
│ 3. Videos:                                          │
│    $ php artisan migrate:videos-to-mysql \          │
│        --dry-run --limit=10                         │
│                                                     │
│ 4. Comments:                                        │
│    $ php artisan migrate:comments-to-mysql \        │
│        --dry-run --limit=20                         │
├─────────────────────────────────────────────────────┤
│ CRITICAL: Test in this exact order!                │
│ Each command depends on the previous one.           │
└─────────────────────────────────────────────────────┘
```

---

**Checklist Version**: 1.0
**Last Updated**: 2025-10-30
**Phase 2 Progress**: 50% Complete
**Status**: Ready for comprehensive testing
