# MySQL Database Quick Reference

## Critical Tables Summary

| Table | Purpose | Key Records | Relationships |
|-------|---------|-------------|---------------|
| `platform_users` | User accounts & profiles | Firebase UID, email, preferences | Owns channels, creates comments, likes videos |
| `platform_channels` | Channel metadata | Firebase ID, name, status | Owned by user, contains videos, has subscribers |
| `platform_videos` | Video information | Firebase ID, title, URLs | Belongs to channel, has comments/likes |
| `subscriptions` | User → Channel relationships | User ID, channel ID | Many-to-many junction |
| `platform_comments` | Comments on videos | Video ID, user ID, text | Can be nested (parent_id) |
| `video_likes` | User engagement (videos) | User ID, video ID, type | Tracks like/dislike votes |
| `watch_history` | Playback tracking | User ID, video ID, duration | Records when/how watched |
| `comment_likes` | User engagement (comments) | User ID, comment ID, type | Tracks comment votes |

## Column Types Quick Lookup

### Identifiers
- `id` (PK) - autoincrement bigint
- `firebase_id` (UNIQUE) - varchar(128)

### Timestamps
- `created_at`, `updated_at` - timestamps
- `deleted_at` - timestamp (soft delete)
- `upload_time`, `watched_at`, `subscribed_at` - specific event timestamps

### Booleans
- `is_public`, `is_approved`, `is_deleted` - tinyint(1)
- `is_admin`, `email_verified_at` - tinyint(1) or timestamp
- `notifications_enabled`, `completed` - tinyint(1)

### Counters
- `view_count` - bigint
- `like_count`, `dislike_count`, `comment_count` - int
- `subscriber_count`, `video_count`, `fake_subscribers` - int
- `coins` - int

### Text/URLs
- `*_name` - varchar(50-200)
- `*_url`, `*_photo` - varchar(512)
- `description`, `bio`, `comment_text` - text
- `rejection_reasons` - json

## Sample Queries

### User Registration with Channel
```sql
-- Insert user
INSERT INTO platform_users (firebase_uid, email, display_name, created_at, updated_at)
VALUES ('firebase_uid_123', 'user@example.com', 'John Doe', NOW(), NOW());

-- Insert channel
INSERT INTO platform_channels 
(firebase_id, owner_id, channel_name, status, created_at, updated_at)
VALUES ('firestore_channel_id', 1, 'My Channel', 'pending', NOW(), NOW());
```

### Subscribe to Channel
```sql
INSERT INTO subscriptions (user_id, channel_id, subscribed_at, created_at, updated_at)
VALUES (1, 5, NOW(), NOW(), NOW());

UPDATE platform_channels 
SET subscriber_count = (SELECT COUNT(*) FROM subscriptions WHERE channel_id = 5)
WHERE id = 5;
```

### Like Video
```sql
INSERT INTO video_likes (user_id, video_id, like_type, created_at, updated_at)
VALUES (1, 10, 'like', NOW(), NOW())
ON DUPLICATE KEY UPDATE like_type = 'like', updated_at = NOW();

UPDATE platform_videos 
SET like_count = (SELECT COUNT(*) FROM video_likes WHERE video_id = 10 AND like_type = 'like')
WHERE id = 10;
```

### Watch History
```sql
INSERT INTO watch_history 
(user_id, video_id, watch_duration_ms, video_position_ms, watched_at, created_at, updated_at)
VALUES (1, 10, 120000, 85000, NOW(), NOW(), NOW());
```

### Nested Comments
```sql
-- Root comment
INSERT INTO platform_comments 
(firebase_id, video_id, user_id, comment_text, created_at, updated_at)
VALUES ('firebase_comment_id', 10, 1, 'Great video!', NOW(), NOW());

-- Reply to comment
INSERT INTO platform_comments 
(firebase_id, video_id, user_id, parent_id, comment_text, created_at, updated_at)
VALUES ('firebase_reply_id', 10, 2, 1, 'Thanks!', NOW(), NOW());
```

## Eloquent Model Usage

### Create Records
```php
// User
$user = PlatformUser::create([
    'firebase_uid' => 'firebase_id',
    'email' => 'user@example.com',
    'display_name' => 'John'
]);

// Video
$video = PlatformVideo::create([
    'firebase_id' => 'video_firebase_id',
    'channel_id' => 1,
    'video_title' => 'My Video'
]);

// Subscribe
Subscription::create([
    'user_id' => 1,
    'channel_id' => 5
]);

// Like
VideoLike::create([
    'user_id' => 1,
    'video_id' => 10,
    'like_type' => 'like'
]);
```

### Retrieve Records
```php
// Find by ID
$user = PlatformUser::find(1);
$user = PlatformUser::findOrFail(1);

// Find by Firebase ID
$video = PlatformVideo::where('firebase_id', 'video_id')->first();

// Get relationships
$channel = $video->channel; // belongsTo
$videos = $channel->videos()->get(); // hasMany
$subscriptions = $user->subscriptions()->get(); // hasMany
$subscribedChannels = $user->subscribedChannels; // belongsToMany

// Scoped queries
$likes = VideoLike::forVideo($videoId)->likes()->get();
$userLikes = VideoLike::forUser($userId)->get();
```

### Update Records
```php
// Direct update
$video->view_count += 1;
$video->save();

// Increment/Decrement
$video->increment('view_count');
$video->decrement('like_count');

// Update relationships
$subscription->notifications_enabled = false;
$subscription->save();

// Toggle like
$videoLike->toggle(); // Switches between like/dislike
```

### Delete Records
```php
// Hard delete
$comment->delete(); // Uses soft delete by default

// Force hard delete
$comment->forceDelete();

// Restore soft deleted
$comment->restore();

// Delete related
$user->channels()->delete(); // Deletes all user's channels
```

## Index Lookup for Query Performance

| Query | Index Used |
|-------|-----------|
| `where('firebase_id', '=', ...)` | `platform_videos(firebase_id)` |
| `where('channel_id', '=', ...)` | `platform_videos(channel_id)` |
| `where('user_id', '=', ...)` | `video_likes(user_id)`, `subscriptions(user_id)` |
| `orderBy('upload_time')` | `platform_videos(upload_time)` |
| `where('is_approved', 1).where('is_deleted', 0)` | `platform_videos(is_approved, is_deleted, upload_time)` |
| `where('video_id', '=', ...).orderBy('created_at')` | `platform_comments(video_id, created_at)` |
| `where('user_id', '=', ...).orderBy('watched_at')` | `watch_history(user_id, watched_at)` |

## Common Pitfalls

### Duplicate Subscriptions
```php
// WRONG - Creates duplicate
Subscription::create(['user_id' => 1, 'channel_id' => 5]); // Can fail if exists
Subscription::create(['user_id' => 1, 'channel_id' => 5]); // Error!

// RIGHT - Use firstOrCreate
Subscription::firstOrCreate([
    'user_id' => 1,
    'channel_id' => 5
]);
```

### Stale Subscriber Count
```php
// WRONG - Cached value might be old
$count = $channel->subscriber_count;

// RIGHT - Real-time count
$count = $channel->subscriptions()->count();
```

### Firebase ID Mismatch
```php
// WRONG - Creates new record if firebase_id differs
$video = PlatformVideo::where('id', $mysqlId)->first();
$video->firebase_id = $newFirebaseId; // Might violate UNIQUE constraint
$video->save();

// RIGHT - Use updateOrCreate
$video = PlatformVideo::updateOrCreate(
    ['firebase_id' => $firebaseId],
    ['video_title' => $title, 'channel_id' => $channelId]
);
```

### Watch History with NULL Positions
```php
// WRONG - Assumes position is always set
$position = $watchHistory->video_position_ms;
$resume_at = $position / 1000; // Could be NULL!

// RIGHT - Handle nullable
$position = $watchHistory->getVideoPositionSeconds() ?? 0;
```

## Migration Commands

```bash
# Run migrations
php artisan migrate

# Rollback last migration
php artisan migrate:rollback

# Rollback all
php artisan migrate:reset

# Refresh (rollback + migrate)
php artisan migrate:refresh

# Create new migration
php artisan make:migration create_table_name
php artisan make:migration add_column_to_table --table=table_name
```

## Database Management

```bash
# Connect to database
mysql -h localhost -u root -p jewtube_db

# Show tables
SHOW TABLES;

# Show columns for table
DESCRIBE platform_videos;
SHOW FULL COLUMNS FROM platform_videos;

# Show indexes
SHOW INDEX FROM platform_videos;

# Count records
SELECT COUNT(*) FROM platform_videos;

# Check constraints
SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
WHERE TABLE_NAME = 'platform_videos';
```

## Entity Relationship Summary

```
PlatformUser (1) ──┬──→ (many) PlatformChannel (owner)
                  ├──→ (many) Subscription (user)
                  ├──→ (many) PlatformComment (author)
                  ├──→ (many) VideoLike (liker)
                  ├──→ (many) CommentLike (liker)
                  └──→ (many) WatchHistory (viewer)

PlatformChannel (1) ──┬──→ (many) PlatformVideo
                     ├──→ (many) Subscription (channel)
                     └──→ (1) PlatformUser (owner)

PlatformVideo (1) ──┬──→ (1) PlatformChannel
                   ├──→ (many) PlatformComment
                   ├──→ (many) VideoLike
                   └──→ (many) WatchHistory

PlatformComment (1) ──┬──→ (many) CommentLike
                     ├──→ (1) PlatformVideo
                     ├──→ (1) PlatformUser (author)
                     └──→ (many) PlatformComment (replies via parent_id)
```

---

*Last Updated: November 3, 2025*
