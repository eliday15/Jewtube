# Phase 2 MySQL Database Schema Analysis

**Last Updated:** 2025-11-06  
**Status:** Complete - All Phase 2 tables exist with proper relationships and indexes

---

## Executive Summary

The MySQL database is fully configured for Phase 2 API development with:
- **8 core tables** for video platform functionality
- **4 junction/relationship tables** for many-to-many relationships
- **1 category table** for content organization
- **Comprehensive indexing** for query performance
- **Proper foreign key constraints** with cascade delete/update
- **Firebase ID tracking** for migration compatibility

All necessary tables exist. No new migrations are required.

---

## Core Platform Tables

### 1. platform_users
**Purpose:** User account and profile information  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214924_create_platform_users_table.php`

**Columns:**
```
id (PK)
firebase_uid (UNIQUE) - Original Firebase UID for migration tracking
email (UNIQUE)
email_verified_at (NULLABLE)
first_name (VARCHAR 100)
last_name (VARCHAR 100)
display_name (VARCHAR 200)
photo_url (VARCHAR 512)
bio (TEXT)
language (VARCHAR 10) - Default: 'en'
theme (VARCHAR 20) - Default: 'light'
email_notifications (BOOLEAN) - Default: true
subscribe_notifications (BOOLEAN) - Default: true
comment_notifications (BOOLEAN) - Default: true
show_subscriptions (BOOLEAN) - Default: true
show_watch_history (BOOLEAN) - Default: false
is_admin (BOOLEAN) - Default: false
stripe_id (UNIQUE, NULLABLE) - For Stripe payments
coins (INTEGER) - Default: 0
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
deleted_at (TIMESTAMP, NULLABLE) - For soft deletes
```

**Indexes:**
- `email` - For authentication lookups
- `firebase_uid` - For migration tracking
- `display_name` - For user search
- `created_at` - For chronological queries

**Relationships:**
- Has Many: `platform_channels` (as owner)
- Has Many: `subscriptions` (as subscriber)
- Has Many: `platform_comments` (as commenter)
- Has Many: `watch_history` (as watcher)
- Has Many: `video_likes` (as liker)
- Has Many: `comment_likes` (as liker)

---

### 2. platform_channels
**Purpose:** Channel/Creator information and management  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214925_create_platform_channels_table.php`

**Columns:**
```
id (PK)
firebase_id (UNIQUE, VARCHAR 128) - Original Firestore document ID
owner_id (FK) -> platform_users.id (CASCADE)
channel_name (VARCHAR 200)
profile_url (VARCHAR 512, NULLABLE)
banner_url (VARCHAR 512, NULLABLE)
description (TEXT, NULLABLE)
subscriber_count (INTEGER) - Default: 0 - Cached for performance
fake_subscribers (INTEGER) - Default: 0 - For display purposes
video_count (INTEGER) - Default: 0
total_views (BIGINT) - Default: 0
status (ENUM: 'pending', 'approved', 'rejected', 'suspended') - Default: 'pending'
rejection_reasons (JSON, NULLABLE) - Array of rejection reasons
is_verified (BOOLEAN) - Default: false
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
approved_at (TIMESTAMP, NULLABLE)
recent_upload_time (TIMESTAMP, NULLABLE)
deleted_at (TIMESTAMP, NULLABLE) - For soft deletes
```

**Indexes:**
- `firebase_id` - For migration tracking
- `owner_id` - For user's channels lookup
- `channel_name` - For channel search
- `status` - For approval workflow queries
- `[status, approved_at]` - Composite for approved channels with dates
- `recent_upload_time` - For trending/new channels

**Relationships:**
- Belongs To: `platform_users` (as owner)
- Has Many: `platform_videos` (as channel)
- Has Many: `subscriptions` (as channel)

---

### 3. platform_videos
**Purpose:** Video metadata and properties  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214927_create_platform_videos_table.php`

**Columns:**
```
id (PK)
firebase_id (UNIQUE, VARCHAR 128) - Original Firestore document ID
channel_id (FK) -> platform_channels.id (CASCADE)
category_id (FK, NULLABLE) -> categories.id (SET NULL)
video_title (VARCHAR 500)
description (TEXT, NULLABLE)
video_url (VARCHAR 512, NULLABLE) - AWS S3/CloudFront URL
audio_url (VARCHAR 512, NULLABLE) - For audio-only content (TorahAnytime lectures)
thumbnail_url (VARCHAR 512, NULLABLE)
duration_ms (INTEGER, NULLABLE) - Duration in milliseconds
is_mp4 (BOOLEAN) - Default: true
is_audio_only (BOOLEAN) - Default: false - For audio-only content support
language (VARCHAR 50) - Default: 'English'
is_public (BOOLEAN) - Default: true
is_approved (BOOLEAN) - Default: false - Approval workflow
is_deleted (BOOLEAN) - Default: false - Soft delete flag
view_count (BIGINT) - Default: 0
like_count (INTEGER) - Default: 0
dislike_count (INTEGER) - Default: 0
comment_count (INTEGER) - Default: 0
random_seed (INTEGER, NULLABLE) - For shuffling (Firebase compatibility)
upload_time (TIMESTAMP) - Current timestamp
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
deleted_at (TIMESTAMP, NULLABLE) - For soft deletes
```

**Indexes:**
- `firebase_id` - For migration tracking
- `channel_id` - For channel's videos lookup
- `category_id` - For category filtering
- `is_approved` - For approval workflow
- `is_deleted` - For soft delete queries
- `upload_time` - For chronological sorting
- `view_count` - For popular videos
- `[channel_id, upload_time]` - Composite for channel's recent videos
- `[category_id, upload_time]` - Composite for category's recent videos
- `[is_approved, is_deleted, upload_time]` - Composite for feed queries
- `FULLTEXT [video_title, description]` (named 'video_search') - For full-text search

**Relationships:**
- Belongs To: `platform_channels` (as channel)
- Belongs To: `categories` (as category)
- Has Many: `platform_comments` (as video)
- Has Many: `watch_history` (as video)
- Has Many: `video_likes` (as video)

---

### 4. platform_comments
**Purpose:** Comments and discussion on videos  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214928_create_platform_comments_table.php`

**Columns:**
```
id (PK)
firebase_id (UNIQUE, VARCHAR 128) - Original Firestore document ID
video_id (FK) -> platform_videos.id (CASCADE)
user_id (FK) -> platform_users.id (CASCADE)
parent_id (FK, NULLABLE) -> platform_comments.id (CASCADE) - For nested replies
comment_text (TEXT)
like_count (INTEGER) - Default: 0
dislike_count (INTEGER) - Default: 0
is_approved (BOOLEAN) - Default: true - For moderation
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
deleted_at (TIMESTAMP, NULLABLE) - For soft deletes
```

**Indexes:**
- `firebase_id` - For migration tracking
- `video_id` - For video's comments lookup
- `user_id` - For user's comments lookup
- `parent_id` - For nested reply hierarchy
- `[video_id, created_at]` - Composite for video comments sorted by date
- `is_approved` - For moderation queries

**Relationships:**
- Belongs To: `platform_videos` (as video)
- Belongs To: `platform_users` (as user)
- Has Many: `platform_comments` (as parent - self-referential for replies)
- Belongs To: `platform_comments` (as parent - self-referential)
- Has Many: `comment_likes` (as comment)

---

### 5. categories
**Purpose:** Content category organization  
**Location:** `/JewTubePanel/database/migrations/2024_12_14_015241_create_categories_table.php`  
**Updated By:** `/JewTubePanel/database/migrations/2025_11_04_161241_add_firebase_id_to_categories_table.php`

**Columns:**
```
id (PK)
name (VARCHAR 255)
firebase_id (VARCHAR 255, NULLABLE) - Added in migration 2025_11_04_161241
enabled (BOOLEAN) - Default: true
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
```

**Indexes:**
- `firebase_id` - For migration tracking

**Relationships:**
- Has Many: `platform_videos` (as category)

---

## Junction/Relationship Tables

### 6. subscriptions
**Purpose:** User subscriptions to channels (many-to-many junction)  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214930_create_subscriptions_table.php`

**Columns:**
```
id (PK)
user_id (FK) -> platform_users.id (CASCADE)
channel_id (FK) -> platform_channels.id (CASCADE)
notifications_enabled (BOOLEAN) - Default: true
subscribed_at (TIMESTAMP) - Current timestamp
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
UNIQUE[user_id, channel_id] - Prevent duplicate subscriptions
```

**Indexes:**
- `user_id` - For user's subscriptions lookup
- `channel_id` - For channel's subscribers lookup
- `subscribed_at` - For sorting by subscription date

**Relationships:**
- Belongs To: `platform_users` (as user)
- Belongs To: `platform_channels` (as channel)

---

### 7. watch_history
**Purpose:** User's watch history tracking  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214931_create_watch_history_table.php`

**Columns:**
```
id (PK)
user_id (FK) -> platform_users.id (CASCADE)
video_id (FK) -> platform_videos.id (CASCADE)
watch_duration_ms (INTEGER, NULLABLE) - How long user watched
video_position_ms (INTEGER, NULLABLE) - Last playback position
completed (BOOLEAN) - Default: false
watched_at (TIMESTAMP) - Current timestamp
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
```

**Indexes:**
- `user_id` - For user's watch history lookup
- `video_id` - For video's watchers lookup
- `[user_id, watched_at]` - Composite for user's recent watch history
- `watched_at` - For chronological sorting

**Relationships:**
- Belongs To: `platform_users` (as user)
- Belongs To: `platform_videos` (as video)

---

### 8. video_likes
**Purpose:** User's likes/dislikes on videos (one per user per video)  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214932_create_video_likes_table.php`

**Columns:**
```
id (PK)
user_id (FK) -> platform_users.id (CASCADE)
video_id (FK) -> platform_videos.id (CASCADE)
like_type (ENUM: 'like', 'dislike')
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
UNIQUE[user_id, video_id] - One vote per user per video
```

**Indexes:**
- `user_id` - For user's likes lookup
- `video_id` - For video's likes count
- `like_type` - For like/dislike filtering

**Relationships:**
- Belongs To: `platform_users` (as user)
- Belongs To: `platform_videos` (as video)

---

### 9. comment_likes
**Purpose:** User's likes/dislikes on comments (one per user per comment)  
**Location:** `/JewTubePanel/database/migrations/2025_10_30_214934_create_comment_likes_table.php`

**Columns:**
```
id (PK)
user_id (FK) -> platform_users.id (CASCADE)
comment_id (FK) -> platform_comments.id (CASCADE)
like_type (ENUM: 'like', 'dislike')
created_at (TIMESTAMP)
updated_at (TIMESTAMP)
UNIQUE[user_id, comment_id] - One vote per user per comment
```

**Indexes:**
- `user_id` - For user's comment likes lookup
- `comment_id` - For comment's likes count
- `like_type` - For like/dislike filtering

**Relationships:**
- Belongs To: `platform_users` (as user)
- Belongs To: `platform_comments` (as comment)

---

## Entity Relationship Diagram (ERD)

```
┌─────────────────────────────┐
│      platform_users         │
├─────────────────────────────┤
│ id (PK)                     │
│ firebase_uid (UNIQUE)       │◄──────┐
│ email (UNIQUE)              │       │
│ display_name                │       │
│ is_admin                    │       │
│ stripe_id (NULLABLE)        │       │
│ ... (profile fields)        │       │
│ ...notification settings... │       │
└─────────────────────────────┘       │
        │                             │
        │ 1:N                         │
        └──────────────────────┐      │
                               ▼      │
        ┌─────────────────────────────────────────┐
        │      platform_channels                  │
        ├─────────────────────────────────────────┤
        │ id (PK)                                 │
        │ firebase_id (UNIQUE)                    │
        │ owner_id (FK) ────────────────────┘    │
        │ channel_name                            │
        │ status (pending/approved/...)           │
        │ subscriber_count (cached)               │
        │ ... (profile, banner, description)      │
        └─────────────────────────────────────────┘
                │                    │
                │ 1:N                │ N:M
                │                    │
                ▼                    ▼
    ┌──────────────────────┐  ┌──────────────────────┐
    │  platform_videos     │  │   subscriptions      │
    ├──────────────────────┤  ├──────────────────────┤
    │ id (PK)              │  │ id (PK)              │
    │ firebase_id (UNIQUE) │  │ user_id (FK)         │
    │ channel_id (FK)      │  │ channel_id (FK)      │
    │ category_id (FK)     │  │ notifications_enabled│
    │ video_title          │  │ subscribed_at        │
    │ video_url            │  └──────────────────────┘
    │ audio_url            │
    │ thumbnail_url        │
    │ is_approved          │
    │ is_deleted           │
    │ view_count           │
    │ like_count           │
    └──────────────────────┘
            │
            │ 1:M    ┌─────────────────────┐
            └───────►│     categories      │
            │        ├─────────────────────┤
            │        │ id (PK)             │
            │        │ firebase_id         │
            │        │ name                │
            │        │ enabled             │
            │        └─────────────────────┘
            │
            ├────────────────────────────────────────┐
            │                                         │
            │ 1:N                                     │
            │                                         │
            ▼                                         ▼
    ┌──────────────────────┐              ┌──────────────────┐
    │ platform_comments    │              │  watch_history   │
    ├──────────────────────┤              ├──────────────────┤
    │ id (PK)              │              │ id (PK)          │
    │ firebase_id (UNIQUE) │              │ user_id (FK)     │
    │ video_id (FK)        │              │ video_id (FK)    │
    │ user_id (FK)         │              │ watch_duration_ms│
    │ parent_id (FK)       │              │ video_position_ms│
    │ comment_text         │              │ completed        │
    │ is_approved          │              │ watched_at       │
    │ like_count           │              └──────────────────┘
    └──────────────────────┘
            │
            │ 1:M   ┌──────────────────────┐
            └──────►│   comment_likes      │
                    ├──────────────────────┤
                    │ id (PK)              │
                    │ user_id (FK)         │
                    │ comment_id (FK)      │
                    │ like_type            │
                    └──────────────────────┘

    ┌──────────────────────────┐
    │     video_likes          │
    ├──────────────────────────┤
    │ id (PK)                  │
    │ user_id (FK)             │
    │ video_id (FK)            │
    │ like_type                │
    └──────────────────────────┘
```

---

## Foreign Key Relationships Summary

| Table | Foreign Key | References | Cascade | Nullable |
|-------|-------------|------------|---------|----------|
| platform_channels | owner_id | platform_users.id | YES | NO |
| platform_videos | channel_id | platform_channels.id | YES | NO |
| platform_videos | category_id | categories.id | SET NULL | YES |
| platform_comments | video_id | platform_videos.id | YES | NO |
| platform_comments | user_id | platform_users.id | YES | NO |
| platform_comments | parent_id | platform_comments.id | YES | YES |
| subscriptions | user_id | platform_users.id | YES | NO |
| subscriptions | channel_id | platform_channels.id | YES | NO |
| watch_history | user_id | platform_users.id | YES | NO |
| watch_history | video_id | platform_videos.id | YES | NO |
| video_likes | user_id | platform_users.id | YES | NO |
| video_likes | video_id | platform_videos.id | YES | NO |
| comment_likes | user_id | platform_users.id | YES | NO |
| comment_likes | comment_id | platform_comments.id | YES | NO |

---

## Indexing Strategy

### Performance-Optimized Indexes

**Query Pattern: User's Videos Feed (Home Page)**
```sql
SELECT pv.* FROM platform_videos pv
WHERE pv.is_approved = 1 AND pv.is_deleted = 0
ORDER BY pv.upload_time DESC
LIMIT 20;
```
**Index Used:** `[is_approved, is_deleted, upload_time]`

**Query Pattern: Channel's Recent Videos**
```sql
SELECT pv.* FROM platform_videos pv
WHERE pv.channel_id = ? AND pv.is_deleted = 0
ORDER BY pv.upload_time DESC;
```
**Index Used:** `[channel_id, upload_time]`

**Query Pattern: Category Videos**
```sql
SELECT pv.* FROM platform_videos pv
WHERE pv.category_id = ? AND pv.is_deleted = 0
ORDER BY pv.upload_time DESC;
```
**Index Used:** `[category_id, upload_time]`

**Query Pattern: User's Watch History**
```sql
SELECT wh.* FROM watch_history wh
WHERE wh.user_id = ?
ORDER BY wh.watched_at DESC;
```
**Index Used:** `[user_id, watched_at]`

**Query Pattern: Full-Text Search**
```sql
SELECT pv.* FROM platform_videos pv
WHERE MATCH(pv.video_title, pv.description) AGAINST(? IN BOOLEAN MODE);
```
**Index Used:** `FULLTEXT [video_title, description]`

### Index Coverage Summary

- **Single Column Indexes:** 25+
- **Composite Indexes:** 7 (for multi-column queries)
- **Full-Text Indexes:** 1 (video_search)
- **Unique Constraints:** 7 (preventing duplicates)
- **Soft Delete Support:** All core tables have `deleted_at` column

---

## Table Statistics

| Table | Type | Purpose | Soft Delete |
|-------|------|---------|------------|
| platform_users | Core | User accounts | YES |
| platform_channels | Core | Creator channels | YES |
| platform_videos | Core | Video content | YES |
| platform_comments | Core | Discussion | YES |
| categories | Lookup | Content organization | NO |
| subscriptions | Junction | Many-to-many (user-channel) | NO |
| watch_history | Activity | User engagement | NO |
| video_likes | Activity | User preferences | NO |
| comment_likes | Activity | User preferences | NO |

---

## Migration Compatibility Features

All tables include Firebase tracking columns for smooth migration:

| Table | Firebase Column | Type | Purpose |
|-------|-----------------|------|---------|
| platform_users | firebase_uid | VARCHAR(128) UNIQUE | Track original Firebase UID |
| platform_channels | firebase_id | VARCHAR(128) UNIQUE | Track original Firestore doc ID |
| platform_videos | firebase_id | VARCHAR(128) UNIQUE | Track original Firestore doc ID |
| platform_comments | firebase_id | VARCHAR(128) UNIQUE | Track original Firestore doc ID |
| categories | firebase_id | VARCHAR(255) NULLABLE | Track original Firestore doc ID |

---

## Audio-Only Content Support

**For TorahAnytime Lectures:** Platform supports audio-only content via:
- `platform_videos.audio_url` - Separate audio file URL
- `platform_videos.is_audio_only` - Flag for audio-only content
- `platform_videos.duration_ms` - Video/audio duration in milliseconds

---

## Key Design Patterns

### 1. Soft Deletes
All core tables (users, channels, videos, comments) use soft deletes with `deleted_at` column for data retention.

### 2. Composite Indexes
Composite indexes optimize common query patterns:
- `[status, approved_at]` - For approval workflow
- `[is_approved, is_deleted, upload_time]` - For feed queries
- `[channel_id, upload_time]` - For channel videos
- `[category_id, upload_time]` - For category videos
- `[user_id, watched_at]` - For watch history

### 3. One-to-Many Relationships
```
User 1──M Channels
User 1──M Comments
User 1──M Watch History
Channel 1──M Videos
Video 1──M Comments
```

### 4. Many-to-Many Relationships (via junction tables)
```
User M──M Channels (via subscriptions)
User M──M Videos (via video_likes)
User M──M Comments (via comment_likes)
User M──M Videos (via watch_history)
```

### 5. Self-Referential Relationship
```
Comments can have parent_id pointing to another comment for nested replies
```

### 6. Cached Statistics
For performance, certain counts are stored directly:
- `platform_channels.subscriber_count`
- `platform_channels.video_count`
- `platform_channels.total_views`
- `platform_videos.view_count`
- `platform_videos.like_count`
- `platform_videos.dislike_count`
- `platform_videos.comment_count`

---

## API Development Checklist

### Required for Phase 2 APIs:

**Users API:**
- [x] platform_users table - Complete with all profile fields
- [x] Authentication fields (firebase_uid, email)
- [x] Notification preferences

**Videos API:**
- [x] platform_videos table - Complete with all metadata
- [x] Indexes for efficient queries
- [x] Full-text search support
- [x] Category relationship
- [x] Channel relationship

**Comments API:**
- [x] platform_comments table - Complete with nested reply support
- [x] Moderation support (is_approved)
- [x] Like/dislike tracking (comment_likes)

**Channels API:**
- [x] platform_channels table - Complete with approval workflow
- [x] Owner relationship
- [x] Subscriber count tracking
- [x] Subscription junction table

**Watch History API:**
- [x] watch_history table - Complete with position tracking
- [x] Completion tracking
- [x] Duration tracking

**Subscriptions API:**
- [x] subscriptions junction table - Complete
- [x] Notification preferences

**Categories API:**
- [x] categories table - Complete with Firebase tracking

---

## Naming Conventions

### Table Naming:
- Platform tables: `platform_*` (users, channels, videos, comments)
- Junction tables: Plural form (`subscriptions`, `watch_history`, `video_likes`, `comment_likes`)
- Lookup tables: Singular form (`categories`)

### Column Naming:
- Foreign keys: `{table}_id` (e.g., `user_id`, `channel_id`)
- Boolean flags: `is_*` (e.g., `is_approved`, `is_deleted`, `is_audio_only`)
- Count fields: `{noun}_count` (e.g., `subscriber_count`, `view_count`)
- Timestamps: `{action}_at` (e.g., `subscribed_at`, `uploaded_at`)
- URLs: `{type}_url` (e.g., `video_url`, `thumbnail_url`, `profile_url`)

### Enum Naming:
- Channel status: `pending`, `approved`, `rejected`, `suspended`
- Like type: `like`, `dislike`

---

## Performance Considerations

### Query Optimization Tips:

1. **Always filter by approval status and soft deletes:**
   ```sql
   WHERE is_approved = 1 AND is_deleted = 0
   ```

2. **Use composite indexes for multi-column filters:**
   ```sql
   WHERE is_approved = 1 AND is_deleted = 0 AND upload_time DESC
   -- Uses: [is_approved, is_deleted, upload_time]
   ```

3. **Pagination with offset-limit:**
   ```sql
   LIMIT 20 OFFSET 0
   -- For large result sets, use cursor-based pagination with upload_time
   ```

4. **Avoid SELECT *:**
   - Specify only needed columns
   - Reduces memory footprint
   - Faster network transfer

5. **Cache counts in application:**
   - Use cached `subscriber_count`, `view_count` fields
   - Update asynchronously with queue jobs

---

## Conclusion

The MySQL schema is **fully prepared for Phase 2 API development** with:
- All necessary tables created with proper structure
- Comprehensive indexing for performance
- Foreign key constraints for data integrity
- Firebase migration tracking for compatibility
- Support for advanced features (audio-only, nested comments, etc.)
- Soft delete support for data retention
- Notification and moderation systems built-in

**No additional migrations are required.**

All Phase 2 APIs can proceed with development:
1. Users API - ✓
2. Channels API - ✓
3. Videos API - ✓
4. Comments API - ✓
5. Watch History API - ✓
6. Subscriptions API - ✓
7. Category API - ✓
