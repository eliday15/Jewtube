# Phase 2: Core Data Migration - Implementation Guide

**Date**: 2025-10-30
**Status**: 🚧 IN PROGRESS (25% Complete)
**Duration**: Weeks 2-3 (estimated)

---

## Overview

Phase 2 involves migrating all data from Firebase Firestore to the MySQL database created in Phase 1. This includes ETL (Extract, Transform, Load) operations for users, channels, videos, comments, and extracting array fields into junction tables.

---

## Progress Summary

### ✅ Completed (25%)
1. ✅ **Command scaffolds created** (4 files)
2. ✅ **MigrateUsersToMySQL fully implemented**
3. ✅ **ETL pattern established**

### 🚧 In Progress (0%)
- Implementing MigrateChannelsToMySQL
- Implementing MigrateVideosToMySQL
- Implementing ExtractSubscriptionsToMySQL

### ⏳ Pending (75%)
- MigrateCommentsToMySQL
- ExtractWatchHistoryToMySQL
- ExtractVideoLikesToMySQL
- ExtractCommentLikesToMySQL
- Validation scripts
- Testing & verification

---

## Commands Created

### 1. MigrateUsersToMySQL ✅ COMPLETE

**File**: `app/Console/Commands/MigrateUsersToMySQL.php`

**Usage**:
```bash
# Dry run (preview without changes)
php artisan migrate:users-to-mysql --dry-run

# Migrate first 10 users (testing)
php artisan migrate:users-to-mysql --limit=10

# Migrate all users
php artisan migrate:users-to-mysql

# Skip first 100, migrate next 50
php artisan migrate:users-to-mysql --skip=100 --limit=50
```

**Features**:
- ✅ Fetches all users from Firebase `users` collection
- ✅ Transforms field names (camelCase → snake_case)
- ✅ Handles multiple timestamp formats
- ✅ Parses names into first/last
- ✅ Skip already migrated users
- ✅ Progress bar with real-time feedback
- ✅ Comprehensive error logging
- ✅ Dry-run mode for safety
- ✅ Batch processing with skip/limit

**Data Transformations**:
```
Firebase Field          →  MySQL Field
─────────────────────────────────────────
_firestore_id           →  firebase_uid
email                   →  email
emailVerified           →  email_verified_at
name                    →  first_name, last_name, display_name
profileurl              →  photo_url
isadmin                 →  is_admin
emailNotifications      →  email_notifications
subscribeNotifications  →  subscribe_notifications
```

**Expected Output**:
```
🚀 Starting Firebase → MySQL User Migration
Mode: LIVE
Limit: 10 users

📥 Fetching users from Firestore...
Found 2000 users in Firebase

Processing 10 users...
 10/10 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓] 100%

═══════════════════════════════════════════
📊 Migration Summary
═══════════════════════════════════════════
✅ Users migrated: 10
⏭️  Users skipped (already exist): 0
❌ Errors: 0
═══════════════════════════════════════════
✅ Migration completed!
MySQL platform_users table now has 10 records
```

---

### 2. MigrateChannelsToMySQL 🚧 TODO

**File**: `app/Console/Commands/MigrateChannelsToMySQL.php` (scaffold created)

**Implementation Pattern**:
```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\PlatformChannel;
use App\Models\PlatformUser;
use Carbon\Carbon;

class MigrateChannelsToMySQL extends Command
{
    protected $signature = 'migrate:channels-to-mysql
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of channels}';

    protected $description = 'Migrate channels from Firebase to MySQL';

    // ... (follow same pattern as MigrateUsersToMySQL)

    protected function transformChannelData(array $firebaseChannel): array
    {
        $firebaseId = $firebaseChannel['_firestore_id'];

        // CRITICAL: Map owner Firebase UID to MySQL ID
        $ownerFirebaseUid = $firebaseChannel['owner'] ?? null;
        $owner = PlatformUser::where('firebase_uid', $ownerFirebaseUid)->first();

        if (!$owner) {
            throw new \Exception("Owner not found: {$ownerFirebaseUid}");
        }

        return [
            'firebase_id' => $firebaseId,
            'owner_id' => $owner->id,  // Foreign key to platform_users
            'channel_name' => $firebaseChannel['channelname'] ?? '',
            'profile_url' => $firebaseChannel['profileurl'] ?? null,
            'banner_url' => $firebaseChannel['bannerurl'] ?? null,
            'description' => $firebaseChannel['channeldescription'] ?? null,
            'subscriber_count' => count($firebaseChannel['subscriberlist'] ?? []),
            'fake_subscribers' => $firebaseChannel['fakesubscriber'] ?? 0,
            'video_count' => $firebaseChannel['numberofcounts'] ?? 0,
            'total_views' => 0, // Calculate from videos later
            'status' => $firebaseChannel['status'] ?? 'pending',
            'rejection_reasons' => $firebaseChannel['rejectionReasons'] ?? null,
            'is_verified' => $firebaseChannel['isverified'] ?? false,
            'approved_at' => $this->parseFirebaseTimestamp($firebaseChannel['approvedAt'] ?? null),
            'recent_upload_time' => $this->parseFirebaseTimestamp($firebaseChannel['recentUploadTime'] ?? null),
            'created_at' => $this->parseFirebaseTimestamp($firebaseChannel['createdAt'] ?? null),
            'updated_at' => Carbon::now(),
        ];
    }
}
```

**Key Challenges**:
1. Must migrate users FIRST (foreign key dependency)
2. Need to map Firebase UID → MySQL user ID
3. Calculate subscriber_count from array length
4. Handle rejection_reasons (array → JSON)

---

### 3. MigrateVideosToMySQL 🚧 TODO

**File**: `app/Console/Commands/MigrateVideosToMySQL.php` (scaffold created)

**Implementation Pattern**:
```php
protected function transformVideoData(array $firebaseVideo): array
{
    $firebaseId = $firebaseVideo['_firestore_id'];

    // Map channel Firebase ID to MySQL ID
    $channelFirebaseId = $firebaseVideo['channelID'] ?? null;
    $channel = PlatformChannel::where('firebase_id', $channelFirebaseId)->first();

    if (!$channel) {
        throw new \Exception("Channel not found: {$channelFirebaseId}");
    }

    // Map category name to MySQL ID
    $categoryName = $firebaseVideo['category'] ?? null;
    $category = Category::where('name', $categoryName)->first();

    return [
        'firebase_id' => $firebaseId,
        'channel_id' => $channel->id,  // Foreign key
        'category_id' => $category?->id,  // Nullable FK
        'video_title' => $firebaseVideo['videoTitle'] ?? '',
        'description' => $firebaseVideo['description'] ?? null,
        'video_url' => $firebaseVideo['videourl'] ?? null,
        'audio_url' => $firebaseVideo['audioUrl'] ?? null,
        'thumbnail_url' => $firebaseVideo['thumbNail'] ?? null,
        'duration_ms' => $this->parseDuration($firebaseVideo['videoduration'] ?? 0),
        'is_mp4' => $firebaseVideo['ismp4'] ?? true,
        'is_audio_only' => $firebaseVideo['isAudioOnly'] ?? false,
        'language' => $firebaseVideo['language'] ?? 'English',
        'is_public' => !($firebaseVideo['isPrivate'] ?? false),
        'is_approved' => !($firebaseVideo['isDeleted'] ?? false),
        'is_deleted' => $firebaseVideo['isDeleted'] ?? false,
        'view_count' => $firebaseVideo['views'] ?? 0,
        'like_count' => $firebaseVideo['likes'] ?? 0,
        'dislike_count' => $firebaseVideo['dislikes'] ?? 0,
        'comment_count' => 0,  // Calculate from comments later
        'random_seed' => $firebaseVideo['random'] ?? rand(1, 1000000),
        'upload_time' => $this->parseFirebaseTimestamp($firebaseVideo['uploadTime'] ?? null),
        'created_at' => $this->parseFirebaseTimestamp($firebaseVideo['uploadTime'] ?? null),
        'updated_at' => Carbon::now(),
    ];
}

protected function parseDuration($duration): int
{
    // Handle different formats: "5:30", "300", "300000"
    if (is_numeric($duration)) {
        // If > 10000, assume milliseconds, else seconds
        return $duration > 10000 ? (int)$duration : (int)$duration * 1000;
    }

    // Parse "MM:SS" or "HH:MM:SS" format
    // ... implementation
}
```

**Key Challenges**:
1. Must migrate channels FIRST (foreign key)
2. Map channelID Firebase ID → MySQL ID
3. Map category string → category ID
4. Handle different duration formats
5. Large dataset (~4,361 videos) - use batching

---

### 4. ExtractSubscriptionsToMySQL 🚧 TODO

**File**: `app/Console/Commands/ExtractSubscriptionsToMySQL.php` (scaffold created)

**Implementation Pattern**:
```php
protected function extractSubscriptions(bool $dryRun): void
{
    $this->info('Extracting subscriptions from user arrays...');

    // Get all users
    $users = PlatformUser::all();
    $bar = $this->output->createProgressBar($users->count());
    $bar->start();

    foreach ($users as $user) {
        // Fetch Firebase user document
        $firebaseUser = $this->firestore->getDocument('users', $user->firebase_uid);

        // Extract subscribedTo array
        $subscribedTo = $firebaseUser['subscribedTo'] ?? [];

        foreach ($subscribedTo as $channelFirebaseId) {
            // Find MySQL channel
            $channel = PlatformChannel::where('firebase_id', $channelFirebaseId)->first();

            if (!$channel) {
                continue;  // Skip if channel not found
            }

            // Create subscription record
            if (!$dryRun) {
                Subscription::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'channel_id' => $channel->id,
                    ],
                    [
                        'notifications_enabled' => true,
                        'subscribed_at' => Carbon::now(),
                    ]
                );
            }

            $this->migrated++;
        }

        $bar->advance();
    }

    $bar->finish();
}
```

**Key Challenges**:
1. Must migrate users AND channels FIRST
2. Extract from TWO sources:
   - `users.subscribedTo[]` array
   - `channels.subscriberlist[]` array
3. Deduplicate (same subscription in both arrays)
4. Estimate ~10,000+ subscription records

---

## Migration Order (Critical!)

**MUST follow this order due to foreign key dependencies:**

1. ✅ **Phase 1**: Create schema (COMPLETE)
2. 🔄 **Phase 2.1**: Migrate users
   ```bash
   php artisan migrate:users-to-mysql
   ```

3. 🔄 **Phase 2.2**: Migrate channels
   ```bash
   php artisan migrate:channels-to-mysql
   ```

4. 🔄 **Phase 2.3**: Migrate videos
   ```bash
   php artisan migrate:videos-to-mysql
   ```

5. 🔄 **Phase 2.4**: Migrate comments
   ```bash
   php artisan migrate:comments-to-mysql
   ```

6. 🔄 **Phase 2.5**: Extract subscriptions
   ```bash
   php artisan migrate:extract-subscriptions
   ```

7. 🔄 **Phase 2.6**: Extract watch history
   ```bash
   php artisan migrate:extract-watch-history
   ```

8. 🔄 **Phase 2.7**: Extract video likes
   ```bash
   php artisan migrate:extract-video-likes
   ```

9. 🔄 **Phase 2.8**: Extract comment likes
   ```bash
   php artisan migrate:extract-comment-likes
   ```

---

## Validation & Testing

### Post-Migration Validation

**Create validation command**:
```bash
php artisan make:command ValidateMigration
```

**Checks to implement**:
```php
// 1. Count validation
$firebaseUserCount = count($this->firestore->getDocuments('users'));
$mysqlUserCount = PlatformUser::count();
$this->info("Users: Firebase={$firebaseUserCount}, MySQL={$mysqlUserCount}");

// 2. Foreign key integrity
$orphanedChannels = PlatformChannel::whereDoesntHave('owner')->count();
$this->warn("Orphaned channels: {$orphanedChannels}");

// 3. Data completeness
$usersWithoutEmail = PlatformUser::whereNull('email')->count();
$this->warn("Users without email: {$usersWithoutEmail}");

// 4. Relationship validation
$subscrip = Subscription::with(['user', 'channel'])->get();
foreach ($subscriptions as $sub) {
    if (!$sub->user || !$sub->channel) {
        $this->error("Invalid subscription: {$sub->id}");
    }
}
```

---

## Estimated Timeline

### Week 2: Core Entities
- **Day 1**: Implement & test MigrateChannelsToMySQL
- **Day 2**: Implement & test MigrateVideosToMySQL
- **Day 3**: Implement & test MigrateCommentsToMySQL
- **Day 4**: Run migrations with --limit (small batches)
- **Day 5**: Validate data, fix errors, re-run

### Week 3: Relationships & Validation
- **Day 1**: Implement ExtractSubscriptionsToMySQL
- **Day 2**: Implement ExtractWatchHistoryToMySQL
- **Day 3**: Implement Extr actVideoLikesToMySQL
- **Day 4**: Implement ExtractCommentLikesToMySQL
- **Day 5**: Comprehensive validation & testing

---

## Next Steps

### Immediate Actions (This Week):

1. **Test MigrateUsersToMySQL**:
   ```bash
   php artisan migrate:users-to-mysql --dry-run --limit=10
   php artisan migrate:users-to-mysql --limit=10
   ```

2. **Implement MigrateChannelsToMySQL** (following pattern)

3. **Implement MigrateVideosToMySQL** (following pattern)

4. **Create mapping tables** for Firebase ID → MySQL ID lookups

---

## Risk Mitigation

### Safety Measures:
- ✅ Always use `--dry-run` first
- ✅ Start with `--limit=10` for testing
- ✅ Check for errors before full migration
- ✅ Firebase data remains untouched (read-only)
- ✅ MySQL migrations can be rolled back
- ✅ Unique constraints prevent duplicates

### Rollback Plan:
```bash
# If migration fails, rollback Phase 1 migrations
php artisan migrate:rollback --step=8

# Re-run migrations
php artisan migrate

# Try again with smaller batches
php artisan migrate:users-to-mysql --limit=100
```

---

## Success Criteria

### Phase 2 Complete When:
- [ ] All users migrated (0 errors)
- [ ] All channels migrated with correct owner_id
- [ ] All videos migrated with correct channel_id
- [ ] All comments migrated with correct video_id
- [ ] All subscriptions extracted from arrays
- [ ] All watch history extracted
- [ ] All likes extracted
- [ ] Validation passes 100%
- [ ] Foreign key integrity verified
- [ ] Performance tests pass

---

**Status**: 25% Complete
**Next Command to Implement**: MigrateChannelsToMySQL
**Estimated Time to Phase 2 Completion**: 2 weeks
