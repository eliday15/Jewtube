# Firestore Timestamp Migration Guide

## Problem

You're getting errors on phones that already have the app installed because they're reading **old data** from Firestore that was created with the wrong timestamp format:

- **Videos**: Have integer Unix timestamps (e.g., `1761145223`) instead of Firestore Timestamps
- **Channels**: Have string timestamps without microseconds (e.g., `"2025-07-25T21:00:09Z"`)

The Laravel fixes we made only affect **new data** being written. Existing data in Firestore needs to be migrated.

## Solution

I've created an automated migration script that will:
1. Find all videos with integer `uploadTime` values
2. Convert them to proper Firestore Timestamp format
3. Find all channels with string timestamps
4. Update them to proper Firestore Timestamp format with microseconds

## Migration Script

**Location**: `/JewTubePanel/app/Console/Commands/MigrateTimestampsToFirestore.php`

### Features

- ✅ Migrates videos and channels collections
- ✅ Converts integer Unix timestamps to DateTime
- ✅ Adds microseconds to string timestamps
- ✅ Dry-run mode to preview changes
- ✅ Batch processing with limits
- ✅ Progress bars and detailed logging
- ✅ Error reporting

## How to Run

### Step 1: Dry Run (Preview Changes)

First, run in dry-run mode to see what will be changed **without actually modifying data**:

```bash
cd JewTubePanel

# Preview all changes
php artisan firestore:migrate-timestamps --dry-run

# Preview only videos
php artisan firestore:migrate-timestamps --collection=videos --dry-run

# Preview only channels
php artisan firestore:migrate-timestamps --collection=channels --dry-run
```

This will show you:
- How many documents need updating
- Which fields will be changed
- Estimated time

### Step 2: Run Migration (Apply Changes)

Once you've verified the dry-run output, run the actual migration:

```bash
# Migrate everything
php artisan firestore:migrate-timestamps

# Migrate only videos
php artisan firestore:migrate-timestamps --collection=videos

# Migrate only channels
php artisan firestore:migrate-timestamps --collection=channels
```

### Step 3: Run in Batches (For Large Datasets)

If you have many documents, process them in batches:

```bash
# Process 50 videos at a time
php artisan firestore:migrate-timestamps --collection=videos --limit=50

# Process 100 channels at a time
php artisan firestore:migrate-timestamps --collection=channels --limit=100

# Keep running until no more documents need updating
```

## Command Options

| Option | Description | Example |
|--------|-------------|---------|
| `--collection` | Specify which collection to migrate (`videos`, `channels`, or `all`) | `--collection=videos` |
| `--dry-run` | Preview changes without applying them | `--dry-run` |
| `--limit` | Process only N documents (default: 100) | `--limit=50` |

## What Gets Fixed

### Videos Collection

**Before** (breaks Flutter app):
```json
{
  "uploadTime": 1761145223
}
```

**After** (works correctly):
```json
{
  "uploadTime": {
    "timestampValue": "2025-10-23T15:30:45.123456Z"
  }
}
```

### Channels Collection

**Before** (breaks Flutter app):
```json
{
  "createdAt": "2025-07-25T21:00:09Z",
  "approvedAt": "2025-07-26T10:15:30Z"
}
```

**After** (works correctly):
```json
{
  "createdAt": {
    "timestampValue": "2025-07-25T21:00:09.110700Z"
  },
  "approvedAt": {
    "timestampValue": "2025-07-26T10:15:30.523100Z"
  }
}
```

## Expected Output

```
🔄 Starting Firestore Timestamp Migration
Collection: all
Mode: LIVE
Batch size: 100

📹 Migrating Videos Collection...
Found 150 total videos
 150/150 [============================] 100%

🔧 Video abc123: uploadTime is integer (1761145223)
🔧 Video def456: uploadTime is integer (1761145224)
...

📺 Migrating Channels Collection...
Found 25 total channels
 25/25 [============================] 100%

🔧 Channel xyz789: createdAt is string without microseconds
...

═══════════════════════════════════════════
📊 Migration Summary
═══════════════════════════════════════════
Videos fixed: 150
Channels fixed: 25
Total documents updated: 175

✅ Migration completed successfully!
```

## Verification

After running the migration:

1. **Test on your phone**:
   - Close the app completely
   - Clear app cache (optional but recommended)
   - Reopen the app
   - Navigate to explore screen
   - Videos should load without errors

2. **Check Firestore Console**:
   - Go to Firebase Console → Firestore
   - Open a video document
   - Verify `uploadTime` is now a Timestamp type (not integer)
   - Open a channel document
   - Verify timestamps have microseconds

## Troubleshooting

### "Failed to update video/channel"

**Cause**: Firestore write permissions or network issue

**Solution**:
- Check Firebase credentials in `.env`
- Verify `FIREBASE_CREDENTIALS` path is correct
- Check Firestore security rules allow updates

### "Found 0 documents"

**Cause**: Connection issue or empty collection

**Solution**:
- Verify Firebase project ID in `.env`
- Check internet connection
- Ensure `FIREBASE_PROJECT_ID` is correct

### Migration runs but app still crashes

**Possible causes**:
1. **App cache**: Clear app data/cache on phone
2. **Partial migration**: Run migration again without `--limit`
3. **New bad data**: Check that Laravel fixes are deployed (commits 8b52d11 and 0dae08b)

**Solution**:
```bash
# Run full migration without limits
php artisan firestore:migrate-timestamps

# Force restart app
# On Android: Settings → Apps → JewTube → Force Stop → Clear Cache
# On iOS: Double-tap home → swipe up → reinstall app
```

### Want to revert changes

**Note**: This migration is **safe** and **non-destructive**. It only updates timestamp format, not the actual time values.

If you really need to revert:
1. Restore from Firestore backup (if you made one)
2. Or manually fix specific documents via Firestore Console

## Best Practices

### Before Running

1. **Backup Firestore** (recommended):
   - Go to Firebase Console → Firestore → Export
   - Save export to Cloud Storage

2. **Run dry-run first**:
   ```bash
   php artisan firestore:migrate-timestamps --dry-run
   ```

3. **Test on staging** (if you have one)

### During Migration

1. **Start with small batches**:
   ```bash
   php artisan firestore:migrate-timestamps --limit=10
   ```

2. **Monitor progress**:
   - Watch console output for errors
   - Check Firestore Console for updated documents

3. **Run in off-peak hours** (if you have many users)

### After Migration

1. **Verify app works** on test device
2. **Monitor crash reports** (Firebase Crashlytics)
3. **Deploy Laravel fixes** to prevent new bad data

## Timeline

For a typical JewTube database:

| Documents | Time | Memory |
|-----------|------|--------|
| 100 videos | ~30 seconds | Low |
| 500 videos | ~2 minutes | Low |
| 1000 videos | ~5 minutes | Low |
| 50 channels | ~15 seconds | Low |

## Success Criteria

Migration is successful when:

- ✅ Command completes without errors
- ✅ "Migration completed successfully!" message shown
- ✅ App loads videos without crashes
- ✅ Explore screen displays correctly
- ✅ Channel pages work
- ✅ No `.toDate()` errors in logs

## Need Help?

If the migration fails or you need assistance:

1. **Check logs**: `storage/logs/laravel.log`
2. **Run with verbose output**: `-vvv` flag
3. **Share error message** from console output

---

**Created**: October 23, 2025
**Script Location**: `JewTubePanel/app/Console/Commands/MigrateTimestampsToFirestore.php`
**Purpose**: Fix existing Firestore data to match Flutter app expectations
