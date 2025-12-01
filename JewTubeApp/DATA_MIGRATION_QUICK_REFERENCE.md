# Data Migration Quick Reference Guide

**Quick Links**:  
- 📘 [Full ETL Strategy](DATA_MIGRATION_ETL_STRATEGY.md)  
- 📊 [Database Structure Analysis](docs/DATABASE_STRUCTURE_ANALYSIS.md)  
- 🔥 [Firebase Migration Analysis](FIREBASE_TO_LARAVEL_MIGRATION_ANALYSIS.md)

---

## TL;DR - Critical Information

### Pre-Migration Requirements (DO NOT SKIP!)

```bash
# 1. FIX TIMESTAMPS FIRST (CRITICAL!)
php artisan firestore:migrate-timestamps --collection=all

# 2. Validate timestamps are fixed
php artisan firestore:validate-timestamps

# 3. Only proceed when validation passes
```

### Migration Command Sequence

```bash
# Phase 1: Prepare
php artisan migrate:fresh                           # Create MySQL schema
php artisan migrate:audit                           # Pre-migration audit

# Phase 2: Core Data (in order!)
php artisan migrate:firestore-to-mysql categories   # Step 1
php artisan migrate:firestore-to-mysql users        # Step 2
php artisan migrate:firestore-to-mysql channels     # Step 3

# Phase 3: Content
php artisan migrate:firestore-to-mysql videos       # Step 4 (longest)
php artisan migrate:firestore-to-mysql comments     # Step 5

# Phase 4: Relationships
php artisan migrate:extract-subscriptions           # Step 6
php artisan migrate:extract-watch-history           # Step 7
php artisan migrate:extract-rejections              # Step 8

# Phase 5: Validate
php artisan migrate:validate-all                    # Final validation
```

---

## Data Transformation Cheat Sheet

### Field Mappings

#### Users
```
Firestore              → MySQL
─────────────────────────────────────
(document_id)          → firebase_uid
email                  → email
name                   → first_name
lastname               → last_name
profileurl             → profile_url
isadmin                → is_admin
subscribedTo[]         → (subscriptions table)
recent_watch_videos[]  → (watch_history table)
```

#### Channels
```
Firestore              → MySQL
─────────────────────────────────────
(document_id)          → firebase_id
channelname            → channel_name
owner                  → owner_id (lookup)
subscriberlist[]       → (subscriptions table)
numberofcounts         → videos_count
status                 → status (enum)
```

#### Videos
```
Firestore              → MySQL
─────────────────────────────────────
(document_id)          → firebase_id
videoTitle             → title
channelID              → channel_id (lookup)
category               → category_id (lookup)
uploadTime             → uploaded_at (FIX FIRST!)
videoduration          → duration_ms
views                  → views_count
isPublic               → is_public
channelName            → (IGNORE - denormalized)
channelImage           → (IGNORE - denormalized)
```

### Timestamp Transformation

```php
// CRITICAL: Handle 3 formats
// 1. Unix timestamp: 1609459200
// 2. ISO string: "2024-01-01T12:00:00Z"
// 3. Firestore: "2024-01-01T12:00:00.123456Z"

if (is_int($value)) {
    return date('Y-m-d H:i:s', $value);
} else if (is_string($value)) {
    return Carbon::parse($value)->format('Y-m-d H:i:s');
}
```

---

## Common Issues & Quick Fixes

### Issue: "Foreign key constraint fails"
```bash
# Solution: Check lookups
php artisan migrate:validate-lookups

# If needed, disable constraints temporarily
SET FOREIGN_KEY_CHECKS=0;
# ... run migration ...
SET FOREIGN_KEY_CHECKS=1;
```

### Issue: "Duplicate entry for key 'PRIMARY'"
```bash
# Solution: Clean duplicates first
php artisan migrate:deduplicate videos --dry-run
php artisan migrate:deduplicate videos
```

### Issue: "Call to a member function on null"
```bash
# Solution: Missing lookup mapping
php artisan migrate:generate-mapping channels
php artisan migrate:generate-mapping users
```

### Issue: "Out of memory"
```bash
# Solution: Reduce batch size
php artisan migrate:firestore-to-mysql videos --batch-size=500
```

### Issue: "Timestamp out of range"
```bash
# Solution: Run timestamp fix FIRST
php artisan firestore:migrate-timestamps --collection=videos
```

---

## Validation Checklist

### Pre-Migration Validation
```
✓ Timestamps fixed in Firestore
✓ MySQL schema created
✓ Mapping files generated
✓ Data quality report reviewed
✓ Backups created
```

### Post-Migration Validation
```sql
-- 1. Count matches
SELECT 'users' as table_name, COUNT(*) FROM users
UNION ALL
SELECT 'channels', COUNT(*) FROM channels
UNION ALL
SELECT 'videos', COUNT(*) FROM videos;

-- 2. No orphans
SELECT COUNT(*) FROM videos v 
LEFT JOIN channels c ON v.channel_id = c.id 
WHERE c.id IS NULL;
-- Expected: 0

-- 3. No invalid timestamps
SELECT COUNT(*) FROM videos 
WHERE uploaded_at > NOW() OR YEAR(uploaded_at) < 2000;
-- Expected: 0

-- 4. Subscription counts match
SELECT c.channel_name, c.subscribers_count, COUNT(s.id) as actual
FROM channels c
LEFT JOIN subscriptions s ON c.id = s.channel_id
GROUP BY c.id
HAVING c.subscribers_count != COUNT(s.id);
-- Expected: empty or documented discrepancies
```

---

## Emergency Rollback

```bash
# QUICK ROLLBACK TO FIRESTORE

# 1. Enable maintenance
php artisan down

# 2. Update .env
DB_PRIMARY=firestore
FIRESTORE_MODE=primary

# 3. Clear cache
php artisan config:cache

# 4. Bring back online
php artisan up
```

---

## Monitoring Queries

```sql
-- Migration progress
SELECT COUNT(*) as migrated FROM videos;
SELECT COUNT(*) as total FROM firestore_audit WHERE collection = 'all_videos';

-- Data quality
SELECT 'Missing Thumbnails' as issue, COUNT(*) FROM videos WHERE thumbnail_url IS NULL
UNION ALL
SELECT 'Invalid Durations', COUNT(*) FROM videos WHERE duration_ms <= 0
UNION ALL
SELECT 'Missing Channels', COUNT(*) FROM videos v LEFT JOIN channels c ON v.channel_id = c.id WHERE c.id IS NULL;

-- Performance
SHOW PROCESSLIST;
EXPLAIN SELECT * FROM videos WHERE channel_id = 123 ORDER BY uploaded_at DESC LIMIT 20;
```

---

## Useful One-Liners

```bash
# Check migration progress
watch -n 5 'mysql -e "SELECT COUNT(*) FROM videos"'

# Find last migrated document
mysql -e "SELECT firebase_id FROM videos ORDER BY id DESC LIMIT 1"

# Count per phase
for table in users channels videos comments subscriptions; do
    echo "$table: $(mysql -sN -e "SELECT COUNT(*) FROM $table")"
done

# Export migration log
php artisan migrate:export-log > migration_log_$(date +%Y%m%d).txt

# Resume from checkpoint
php artisan migrate:firestore-to-mysql videos --resume
```

---

## Architecture Patterns

### Lookup Pattern
```php
// Create mapping file during migration
$mapping = [
    'firebase_id' => 'mysql_id',
    'abc123' => 1,
    'def456' => 2,
];
Storage::put('migration_mappings/channels.json', json_encode($mapping));

// Use during lookups
$channelId = $this->lookupChannelId($firestoreChannelId);
```

### Batch Processing Pattern
```php
$lastId = null;
do {
    $query = Firestore::collection('videos')
        ->orderBy(FieldPath::documentId())
        ->limit(1000);
    
    if ($lastId) {
        $query->startAfter([$lastId]);
    }
    
    $docs = $query->documents();
    foreach ($docs as $doc) {
        $this->migrateVideo($doc);
        $lastId = $doc->id();
    }
} while ($docs->size() === 1000);
```

### Validation Pattern
```php
// After each migration phase
$firestoreCount = Firestore::collection('videos')->documents()->size();
$mysqlCount = Video::count();

if ($firestoreCount !== $mysqlCount) {
    $this->warn("Count mismatch: Firestore=$firestoreCount, MySQL=$mysqlCount");
}
```

---

## Performance Tips

1. **Use Indexes**
   ```sql
   CREATE INDEX idx_channel_videos ON videos(channel_id, uploaded_at DESC);
   CREATE INDEX idx_user_subscriptions ON subscriptions(user_id, subscribed_at DESC);
   ```

2. **Batch Inserts**
   ```php
   Video::insert($batchData);  // Much faster than create()
   ```

3. **Disable Logging**
   ```php
   DB::connection()->disableQueryLog();
   ```

4. **Use Chunking**
   ```php
   Video::chunk(1000, function ($videos) {
       // Process batch
   });
   ```

---

## Data Quality Rules

### Invalid Video Detection
```php
// Skip videos that fail these checks:
- title is null, empty, or "Untitled"
- channel_id lookup returns null
- thumbnail_url is null
- duration_ms <= 0
- uploaded_at is null
- uploaded_at year < 2000
- uploaded_at is in future
- uploaded_at within 10 seconds of now (suspicious)
```

### Duplicate Detection
```sql
-- Find duplicates by title + channel + upload date
SELECT title, channel_id, uploaded_at, COUNT(*) as count
FROM videos
GROUP BY title, channel_id, DATE(uploaded_at)
HAVING count > 1;

-- Keep oldest by created_at, soft-delete rest
```

---

## Subscription Extraction Logic

```php
/**
 * Subscriptions stored in TWO places in Firestore:
 * 1. users/{userId}/subscribedTo[] array
 * 2. channels/{channelId}/subscriberlist[] array
 * 
 * Strategy: Use user.subscribedTo as primary source
 */

foreach ($users as $user) {
    $subscribedChannels = $user->get('subscribedTo') ?? [];
    
    foreach ($subscribedChannels as $channelFirebaseId) {
        Subscription::create([
            'user_id' => $this->lookupUserId($user->id()),
            'channel_id' => $this->lookupChannelId($channelFirebaseId),
            'subscribed_at' => now(),  // No timestamp available
        ]);
    }
}

// Cross-validate against channel.subscriberlist
$this->validateSubscriptionSymmetry();
```

---

## Key Decisions

### Decision 1: Subscription Timestamps
**Problem**: Firestore arrays don't have timestamps  
**Solution**: Use current timestamp, accept loss of historical data  
**Alternative**: Use channel.createdAt as proxy

### Decision 2: Denormalized Data
**Problem**: Channel names in video documents may be outdated  
**Solution**: Query channel table on-demand, accept slight performance cost  
**Alternative**: Background sync job to update

### Decision 3: Invalid Videos
**Problem**: ~5-10% of videos have corrupted data  
**Solution**: Skip during migration, log for review  
**Alternative**: Manual cleanup first (time-consuming)

### Decision 4: Dual-Write Duration
**Problem**: How long to run both systems?  
**Solution**: 2-4 weeks minimum, until confidence high  
**Metrics**: Error rate < 0.1%, mismatch rate < 0.1%

---

## Resources

### Documentation
- [Full ETL Strategy](DATA_MIGRATION_ETL_STRATEGY.md) - Complete guide
- [Database Schema](docs/DATABASE_STRUCTURE_ANALYSIS.md) - Field details
- [Firebase Analysis](FIREBASE_TO_LARAVEL_MIGRATION_ANALYSIS.md) - Current state

### Commands Location
- Migration commands: `app/Console/Commands/Migrate*.php`
- Timestamp fix: `app/Console/Commands/MigrateTimestampsToFirestore.php`
- Models: `app/Models/*.php`

### Configuration
- Database: `config/database.php`
- Firebase: `config/firebase.php`
- Services: `app/Services/Api/FirestoreRestService.php`

---

## Support

### If Something Goes Wrong

1. **Check logs**: `storage/logs/laravel.log`
2. **Check migration log**: `php artisan migrate:export-log`
3. **Validate data**: `php artisan migrate:validate-all`
4. **Rollback if needed**: See Emergency Rollback section above
5. **Contact team**: Share error logs and migration status

### Before Asking for Help

```bash
# Gather diagnostic info
php artisan migrate:status
php artisan migrate:export-log
mysql -e "SELECT table_name, COUNT(*) FROM information_schema.tables WHERE table_schema='jewtube_db' GROUP BY table_name"
tail -n 100 storage/logs/laravel.log
```

---

**Document Version**: 1.0  
**Last Updated**: 2025-10-30  
**Quick Reference for**: Data Migration ETL Strategy
