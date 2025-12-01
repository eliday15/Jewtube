# Migration Commands Quick Reference

## Command Summary Table

| # | Command | Purpose | Collections | Table |
|---|---------|---------|-------------|-------|
| 1 | `migrate:users-to-mysql` | User accounts & preferences | `users` | `platform_users` |
| 2 | `migrate:channels-to-mysql` | Channel metadata | `channels` | `platform_channels` |
| 3 | `migrate:videos-to-mysql` | Video content & metrics | `all_videos` | `platform_videos` |
| 4 | `migrate:comments-to-mysql` | Comments & replies | `comments` | `platform_comments` |
| 5 | `migrate:video-urls` | Fill missing video URLs | `all_videos` | `platform_videos` |
| 6 | `firestore:migrate-timestamps` | Normalize timestamps | `videos`, `channels` | In-place |

---

## Quick Commands

### Preview Everything (Dry Run)
```bash
php artisan migrate:users-to-mysql --dry-run
php artisan migrate:channels-to-mysql --dry-run
php artisan migrate:videos-to-mysql --dry-run
php artisan migrate:comments-to-mysql --dry-run
```

### Run Full Migration
```bash
# Step 1: Users (no dependencies)
php artisan migrate:users-to-mysql

# Step 2: Channels (needs users)
php artisan migrate:channels-to-mysql

# Step 3: Videos (needs channels)
php artisan migrate:videos-to-mysql

# Step 4: Comments (needs videos + users)
php artisan migrate:comments-to-mysql

# Step 5: Fill gaps
php artisan migrate:video-urls --verify

# Step 6: Fix timestamps (optional)
php artisan firestore:migrate-timestamps
```

### Run with Batch Processing
```bash
# Migrate first 100 users
php artisan migrate:users-to-mysql --limit=100

# Skip 100, take next 100
php artisan migrate:users-to-mysql --skip=100 --limit=100

# Migrate channels in batches
php artisan migrate:channels-to-mysql --limit=500
php artisan migrate:channels-to-mysql --skip=500 --limit=500
```

---

## Dependency Order

```
USERS → CHANNELS → VIDEOS → COMMENTS
                  ↓
            VIDEO URLS (gap filler)

FIRESTORE TIMESTAMPS (independent)
```

**Critical Rule**: Never run step N before step N-1.

---

## Field Mappings at a Glance

### Users (users → platform_users)
- `_firestore_id` → `firebase_uid`
- `name` → `first_name`, `last_name`, `display_name`
- `createdAt` → `created_at`
- Default language: 'en', theme: 'light'

### Channels (channels → platform_channels)
- `_firestore_id` → `firebase_id`
- `owner` (UID) → `owner_id` (FK)
- `subscriberlist` array → `subscriber_count`
- `status` mapped to enum: pending/approved/rejected/suspended

### Videos (all_videos → platform_videos)
- `_firestore_id` → `firebase_id`
- `channelID` → `channel_id` (FK)
- `videourl` → `video_url` (may be NULL initially)
- `videoduration` → `duration_ms` (converts to milliseconds)
- `views` → `view_count`
- `likes`/`dislikes` arrays → counts

### Comments (comments → platform_comments)
- `_firestore_id` → `firebase_id`
- `videoId` → `video_id` (FK)
- `userId` → `user_id` (FK)
- `parentId` → `parent_id` (FK, nullable)
- `text` or `comment` → `comment_text`

---

## Success Metrics

Each command reports:
- ✅ Records migrated
- ⏭️ Records skipped (already exist)
- ❌ Errors
- 📊 Final count in MySQL

Example output:
```
═══════════════════════════════════════════
📊 Migration Summary
═══════════════════════════════════════════
✅ Users migrated: 1,234
⏭️  Users skipped (already exist): 45
❌ Errors: 2
═══════════════════════════════════════════
✅ Migration completed!
MySQL platform_users table now has 1234 records
```

---

## Common Options

| Option | Usage | Example |
|--------|-------|---------|
| `--dry-run` | Preview without saving | `--dry-run` |
| `--limit=N` | Process first N records | `--limit=500` |
| `--skip=N` | Skip first N records | `--skip=100` |
| `--verify` | Check URLs (video-urls) | `--verify` |
| `--collection=` | Which collection (timestamps) | `--collection=videos` |
| `--batch-size=` | Display batch size | `--batch-size=100` |

---

## Special Cases

### Incomplete User Emails
If user missing email:
- Default: `user_{firebase_uid}@jewtube.app`

### Missing Channel Names
- Default: `Unnamed Channel`

### Missing Video Titles
- Default: `Untitled Video`

### Subscriber Count
Firebase has `subscriberlist` array → MySQL stores as integer count

### Duration Conversion
- `"01:30"` → 90000 ms
- `"1:30:45"` → 5445000 ms
- `90` (numeric) → 90000 ms if less than 10000
- `90000` (numeric) → 90000 ms as-is (already milliseconds)

### Comment Parent IDs
Two-pass approach:
1. First: Migrate all top-level (no parent)
2. Second: Migrate nested (with parent references)

### Nested Timestamp Fix
`MigrateTimestampsToFirestore` fixes:
- Individual video `uploadTime`
- Channel `createdAt`, `approvedAt`, `recentUploadTime`
- Timestamps in `recentvideoslist` array

---

## Troubleshooting

### "No users found in platform_users table"
- Must run `migrate:users-to-mysql` first
- Check: `SELECT COUNT(*) FROM platform_users;`

### "Owner not found in MySQL"
- User doesn't exist in MySQL yet
- Ensure users migration completed
- Check Firebase `owner` field exists

### "Channel not found in MySQL"
- Channel doesn't exist in MySQL yet
- Ensure channels migration completed
- Check Firebase `channelID` field

### "Video not found in MySQL"
- Video doesn't exist in MySQL yet
- Ensure videos migration completed

### No videos with NULL video_url
- `migrate:video-urls` skips — all have URLs
- Check: `SELECT COUNT(*) FROM platform_videos WHERE video_url IS NULL;`

### Timestamps showing "CURRENT_TIMESTAMP"
- Run `firestore:migrate-timestamps` to normalize
- Check if timestamp parsing failed (defaults to now)

---

## Performance Notes

### Typical Timings (per 1000 records)
- Users: ~5 seconds
- Channels: ~10 seconds (owner lookup)
- Videos: ~15 seconds (category cache + conversion)
- Comments: ~20 seconds (double pass + parent lookup)
- URLs: ~30 seconds (with verification)
- Timestamps: ~10 seconds (Firestore writes)

### Optimize with Batching
```bash
# For 100,000 users: process 5,000 at a time
for i in {0..19}; do
  skip=$((i * 5000))
  php artisan migrate:users-to-mysql --skip=$skip --limit=5000
done
```

---

## Verification Checklist

After each migration:

```bash
# 1. Check counts match
SELECT COUNT(*) FROM platform_users;      # Should match Firebase users
SELECT COUNT(*) FROM platform_channels;   # Should match Firebase channels
SELECT COUNT(*) FROM platform_videos;     # Should match Firebase all_videos
SELECT COUNT(*) FROM platform_comments;   # Should match Firebase comments

# 2. Check for orphaned records
SELECT COUNT(*) FROM platform_channels WHERE owner_id IS NULL;  # Should be 0
SELECT COUNT(*) FROM platform_videos WHERE channel_id IS NULL;   # Should be 0

# 3. Check for missing required URLs
SELECT COUNT(*) FROM platform_videos WHERE video_url IS NULL;
SELECT COUNT(*) FROM platform_videos WHERE thumbnail_url IS NULL;

# 4. Sample validation
SELECT * FROM platform_users LIMIT 5;
SELECT * FROM platform_channels LIMIT 5;
SELECT * FROM platform_videos LIMIT 5;
```

---

## Migration Status Document

After completing migrations, document:

1. **Date/Time**: When migrations ran
2. **User Count**: `platform_users` total
3. **Channel Count**: `platform_channels` total
4. **Video Count**: `platform_videos` total
5. **Comment Count**: `platform_comments` total
6. **Errors**: Any failures encountered
7. **Post-Migration Gaps**: Missing URLs, timestamps

Example:
```
MIGRATION COMPLETED: 2025-11-03
- Users: 1,234 (2 errors)
- Channels: 456 (0 errors)
- Videos: 12,345 (5 errors - owner not found)
- Comments: 45,678 (12 errors - parent not found)
- Video URLs: 234 updated, 8 skipped (unverifiable), 3 failed
- Timestamps: 123 videos fixed, 45 channels fixed
```

