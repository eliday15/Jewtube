# Database Schema Visual Guide
## Entity Relationship Diagrams and Data Flow

---

## Complete Entity Relationship Diagram

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                          JEWTUBE DATABASE SCHEMA                            │
└─────────────────────────────────────────────────────────────────────────────┘

┌──────────────────┐
│     USERS        │
├──────────────────┤
│ • id (PK)        │─────────────┐
│ • user_id        │             │
│ • email          │             │
│ • first_name     │             │
│ • display_name   │             │
│ • is_admin       │             │
│ • stripe_id      │             │
└──────────────────┘             │
         │                       │
         │ (1:M)                 │ (1:M)
         │                       │
         ▼                       ▼
┌──────────────────┐    ┌──────────────────┐
│    CHANNELS      │    │  SUBSCRIPTIONS   │
├──────────────────┤    ├──────────────────┤
│ • id (PK)        │◄───┤ • id (PK)        │
│ • channel_id     │    │ • user_id (FK)   │
│ • owner_id (FK) ─┼────┤ • channel_id (FK)│
│ • channel_name   │    │ • subscribed_at  │
│ • profile_url    │    └──────────────────┘
│ • status         │             ▲
│ • subscriber_ct  │             │
│ • video_count    │             │ (M:M relationship)
└──────────────────┘             │
         │                       │
         │ (1:M)          ┌──────┘
         │                │
         ▼                │
┌──────────────────┐      │
│     VIDEOS       │      │
├──────────────────┤      │
│ • id (PK)        │      │
│ • video_id       │      │
│ • channel_id (FK)┼──────┘
│ • category_id(FK)│
│ • video_title    │
│ • video_url      │
│ • audio_url      │
│ • thumbnail_url  │
│ • duration_ms    │
│ • is_public      │
│ • view_count     │
│ • upload_time    │
└──────────────────┘
         │
         │ (1:M)
         │
    ┌────┴────┬──────────┬────────────┐
    │         │          │            │
    ▼         ▼          ▼            ▼
┌─────────┐ ┌──────┐ ┌──────────┐ ┌──────────┐
│COMMENTS │ │WATCH │ │VIDEO     │ │NOTIFICA- │
│         │ │HISTORY│ │LIKES     │ │TIONS     │
└─────────┘ └──────┘ └──────────┘ └──────────┘

┌──────────────────┐
│   CATEGORIES     │
├──────────────────┤
│ • id (PK)        │
│ • category_name  │
│ • slug           │
│ • is_enabled     │
└──────────────────┘
         │
         │ (1:M)
         │
         └──────────► videos.category_id
```

---

## Core Tables Detailed View

### 1. USERS TABLE

```
┌────────────────────────────────────────┐
│              USERS                     │
├────────────────────────────────────────┤
│ Primary Key:                           │
│   id (BIGINT AUTO_INCREMENT)           │
│                                        │
│ Unique Fields:                         │
│   • user_id (VARCHAR 128)              │
│   • email (VARCHAR 255)                │
│   • stripe_id (VARCHAR 255)            │
│                                        │
│ Profile:                               │
│   • first_name                         │
│   • last_name                          │
│   • display_name                       │
│   • photo_url                          │
│   • bio                                │
│                                        │
│ Preferences:                           │
│   • language (DEFAULT 'en')            │
│   • theme (DEFAULT 'light')            │
│   • email_notifications (BOOL)         │
│   • subscribe_notifications (BOOL)     │
│   • comment_notifications (BOOL)       │
│   • show_subscriptions (BOOL)          │
│   • show_watch_history (BOOL)          │
│                                        │
│ Admin & Payments:                      │
│   • is_admin (BOOL DEFAULT FALSE)      │
│   • stripe_id                          │
│   • coins (INT DEFAULT 0)              │
│                                        │
│ Timestamps:                            │
│   • created_at                         │
│   • updated_at                         │
│   • deleted_at (soft delete)           │
└────────────────────────────────────────┘
         │
         │ Relationships:
         │
         ├─► (1:M) channels
         ├─► (1:M) comments
         ├─► (1:M) subscriptions
         ├─► (1:M) watch_history
         ├─► (1:M) video_likes
         ├─► (1:M) comment_likes
         └─► (1:M) notifications
```

### 2. CHANNELS TABLE

```
┌────────────────────────────────────────┐
│            CHANNELS                    │
├────────────────────────────────────────┤
│ Primary Key:                           │
│   id (BIGINT AUTO_INCREMENT)           │
│                                        │
│ Unique Fields:                         │
│   • channel_id (VARCHAR 128)           │
│                                        │
│ Foreign Keys:                          │
│   • owner_id → users.id                │
│                                        │
│ Channel Info:                          │
│   • channel_name                       │
│   • profile_url                        │
│   • banner_url                         │
│   • description                        │
│                                        │
│ Statistics (Cached):                   │
│   • subscriber_count                   │
│   • fake_subscribers                   │
│   • video_count                        │
│   • total_views                        │
│                                        │
│ Approval System:                       │
│   • status (pending/approved/rejected) │
│   • rejection_reasons (JSON)           │
│   • is_verified (BOOL)                 │
│                                        │
│ Timestamps:                            │
│   • created_at                         │
│   • approved_at                        │
│   • recent_upload_time                 │
│   • updated_at                         │
│   • deleted_at                         │
└────────────────────────────────────────┘
         │
         │ Relationships:
         │
         ├─► (1:M) videos
         ├─► (1:M) subscriptions
         └─◄ (M:1) users (owner)
```

### 3. VIDEOS TABLE

```
┌────────────────────────────────────────┐
│              VIDEOS                    │
├────────────────────────────────────────┤
│ Primary Key:                           │
│   id (BIGINT AUTO_INCREMENT)           │
│                                        │
│ Unique Fields:                         │
│   • video_id (VARCHAR 128)             │
│                                        │
│ Foreign Keys:                          │
│   • channel_id → channels.id           │
│   • category_id → categories.id        │
│                                        │
│ Video Info:                            │
│   • video_title                        │
│   • description                        │
│                                        │
│ Media URLs:                            │
│   • video_url (S3/CloudFront)          │
│   • audio_url (for audio-only)         │
│   • thumbnail_url                      │
│                                        │
│ Properties:                            │
│   • duration_ms                        │
│   • is_mp4 (BOOL)                      │
│   • is_audio_only (BOOL)               │
│   • language                           │
│                                        │
│ Visibility:                            │
│   • is_public (BOOL)                   │
│   • is_approved (BOOL)                 │
│   • is_deleted (BOOL)                  │
│                                        │
│ Statistics:                            │
│   • view_count                         │
│   • like_count                         │
│   • dislike_count                      │
│   • comment_count                      │
│   • random_seed (for shuffling)        │
│                                        │
│ Timestamps:                            │
│   • upload_time                        │
│   • published_at                       │
│   • created_at                         │
│   • updated_at                         │
│   • deleted_at                         │
└────────────────────────────────────────┘
         │
         │ Relationships:
         │
         ├─► (1:M) comments
         ├─► (1:M) watch_history
         ├─► (1:M) video_likes
         ├─◄ (M:1) channels
         └─◄ (M:1) categories
```

---

## Junction Tables Visual

### SUBSCRIPTIONS (Many-to-Many: Users ↔ Channels)

```
┌──────────┐         ┌─────────────────┐         ┌──────────┐
│  USERS   │         │  SUBSCRIPTIONS  │         │ CHANNELS │
├──────────┤         ├─────────────────┤         ├──────────┤
│ id (PK)  │◄────────┤ user_id (FK)    │         │ id (PK)  │
│          │         ├─────────────────┤         │          │
│          │         │ channel_id (FK) │────────►│          │
│          │         ├─────────────────┤         │          │
│          │         │ subscribed_at   │         │          │
│          │         │ notif_enabled   │         │          │
└──────────┘         └─────────────────┘         └──────────┘

Example Data:
┌─────────┬────────────┬─────────────────┬───────────────┐
│ user_id │ channel_id │ subscribed_at   │ notif_enabled │
├─────────┼────────────┼─────────────────┼───────────────┤
│ 1       │ 10         │ 2025-01-15 ...  │ TRUE          │
│ 1       │ 25         │ 2025-02-20 ...  │ TRUE          │
│ 2       │ 10         │ 2025-03-10 ...  │ FALSE         │
└─────────┴────────────┴─────────────────┴───────────────┘

Constraint: UNIQUE(user_id, channel_id) - User can only subscribe once
```

### WATCH_HISTORY (Many-to-Many: Users ↔ Videos)

```
┌──────────┐         ┌─────────────────┐         ┌──────────┐
│  USERS   │         │  WATCH_HISTORY  │         │  VIDEOS  │
├──────────┤         ├─────────────────┤         ├──────────┤
│ id (PK)  │◄────────┤ user_id (FK)    │         │ id (PK)  │
│          │         ├─────────────────┤         │          │
│          │         │ video_id (FK)   │────────►│          │
│          │         ├─────────────────┤         │          │
│          │         │ watched_at      │         │          │
│          │         │ watch_duration  │         │          │
│          │         │ completed       │         │          │
└──────────┘         └─────────────────┘         └──────────┘

Example Data:
┌─────────┬──────────┬─────────────────┬───────────────┬───────────┐
│ user_id │ video_id │ watched_at      │ watch_dur_sec │ completed │
├─────────┼──────────┼─────────────────┼───────────────┼───────────┤
│ 1       │ 100      │ 2025-10-30 10:00│ 120           │ FALSE     │
│ 1       │ 101      │ 2025-10-30 11:30│ 300           │ TRUE      │
│ 2       │ 100      │ 2025-10-30 14:00│ 50            │ FALSE     │
└─────────┴──────────┴─────────────────┴───────────────┴───────────┘

No unique constraint - User can watch same video multiple times
```

### VIDEO_LIKES (Many-to-Many: Users ↔ Videos with Like Type)

```
┌──────────┐         ┌─────────────────┐         ┌──────────┐
│  USERS   │         │   VIDEO_LIKES   │         │  VIDEOS  │
├──────────┤         ├─────────────────┤         ├──────────┤
│ id (PK)  │◄────────┤ user_id (FK)    │         │ id (PK)  │
│          │         ├─────────────────┤         │          │
│          │         │ video_id (FK)   │────────►│          │
│          │         ├─────────────────┤         │          │
│          │         │ like_type       │         │          │
│          │         │   (like/dislike)│         │          │
└──────────┘         └─────────────────┘         └──────────┘

Example Data:
┌─────────┬──────────┬───────────┬─────────────────┐
│ user_id │ video_id │ like_type │ created_at      │
├─────────┼──────────┼───────────┼─────────────────┤
│ 1       │ 100      │ like      │ 2025-10-30 ...  │
│ 2       │ 100      │ like      │ 2025-10-30 ...  │
│ 3       │ 100      │ dislike   │ 2025-10-30 ...  │
└─────────┴──────────┴───────────┴─────────────────┘

Constraint: UNIQUE(user_id, video_id) - User can only like OR dislike (not both)
```

---

## Data Flow Diagrams

### 1. Video Upload Flow

```
┌────────┐
│ User   │
│ Uploads│
│ Video  │
└───┬────┘
    │
    ▼
┌─────────────────────────────────────┐
│ 1. INSERT INTO videos               │
│    - channel_id = user's channel    │
│    - is_public = false (default)    │
│    - is_approved = false            │
│    - upload_time = NOW()            │
└────────────┬────────────────────────┘
             │
             ▼
    ┌────────────────────┐
    │ TRIGGER FIRES:     │
    │ after_video_insert │
    └────────┬───────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 2. UPDATE channels                  │
│    SET video_count = video_count + 1│
│        recent_upload_time = NOW()   │
│    WHERE id = video.channel_id      │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 3. Admin Approval Process           │
│    - Video appears in admin panel   │
│    - Admin reviews and approves     │
│    - UPDATE videos                  │
│      SET is_public = true,          │
│          is_approved = true         │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 4. Notify Subscribers               │
│    INSERT INTO notifications        │
│    (for each subscriber)            │
└─────────────────────────────────────┘
```

### 2. User Subscription Flow

```
┌────────┐
│ User   │
│ Clicks │
│Subscribe│
└───┬────┘
    │
    ▼
┌─────────────────────────────────────┐
│ 1. INSERT INTO subscriptions        │
│    - user_id = current_user.id      │
│    - channel_id = target_channel.id │
│    - subscribed_at = NOW()          │
│    - notifications_enabled = true   │
└────────────┬────────────────────────┘
             │
             ▼
    ┌────────────────────────────┐
    │ TRIGGER FIRES:             │
    │ after_subscription_insert  │
    └────────┬───────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 2. UPDATE channels                  │
│    SET subscriber_count =           │
│        subscriber_count + 1         │
│    WHERE id = subscription.channel_id│
└─────────────────────────────────────┘
```

### 3. Video View Tracking Flow

```
┌────────┐
│ User   │
│ Watches│
│ Video  │
└───┬────┘
    │
    ▼
┌─────────────────────────────────────┐
│ 1. INSERT INTO watch_history        │
│    - user_id = current_user.id      │
│    - video_id = watched_video.id    │
│    - watched_at = NOW()             │
│    - watch_duration_seconds = X     │
└────────────┬────────────────────────┘
             │
             ▼
    ┌────────────────────────────────┐
    │ TRIGGER FIRES:                 │
    │ after_watch_history_insert     │
    └────────┬───────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 2. CHECK: Not watched in last 24h?  │
│    If TRUE:                         │
│      UPDATE videos                  │
│      SET view_count = view_count + 1│
│      WHERE id = video_id            │
│    If FALSE:                        │
│      Skip (prevent duplicate views) │
└─────────────────────────────────────┘
```

### 4. Comment Approval Flow

```
┌────────┐
│ User   │
│ Posts  │
│Comment │
└───┬────┘
    │
    ▼
┌─────────────────────────────────────┐
│ 1. INSERT INTO comments             │
│    - video_id                       │
│    - user_id                        │
│    - comment_text                   │
│    - status = 'underreview'         │
│    - comment_time = NOW()           │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 2. Admin Reviews Comment            │
│    UPDATE comments                  │
│    SET status = 'approved'          │
│    WHERE id = comment.id            │
└────────────┬────────────────────────┘
             │
             ▼
    ┌────────────────────────┐
    │ TRIGGER FIRES:         │
    │ after_comment_approved │
    └────────┬───────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 3. UPDATE videos                    │
│    SET comment_count =              │
│        comment_count + 1            │
│    WHERE id = comment.video_id      │
└────────────┬────────────────────────┘
             │
             ▼
┌─────────────────────────────────────┐
│ 4. Notify Video Owner               │
│    INSERT INTO notifications        │
│    - type = 'new_comment'           │
│    - user_id = video.owner_id       │
└─────────────────────────────────────┘
```

---

## Query Performance Visual

### Without Proper Indexes (SLOW)

```
Query: SELECT * FROM videos WHERE is_public = 1 ORDER BY view_count DESC LIMIT 50;

Without Index:
┌──────────────────────────────────────────────────────────┐
│ MySQL scans EVERY row (Full Table Scan)                 │
│ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼ ▼              │
│ Row 1   Row 2   Row 3  ... Row 100000                   │
│ ☑ Check is_public                                        │
│ ☑ Sort by view_count                                     │
│ ☑ Return top 50                                          │
│                                                          │
│ Performance: 500ms+ (VERY SLOW)                          │
└──────────────────────────────────────────────────────────┘
```

### With Proper Indexes (FAST)

```
Query: SELECT * FROM videos WHERE is_public = 1 ORDER BY view_count DESC LIMIT 50;

With Index: idx_explore_popular (is_public, view_count DESC)
┌──────────────────────────────────────────────────────────┐
│ MySQL uses Index (Direct lookup)                         │
│ ▼ Seek to is_public=1 section                            │
│ ▼ Already sorted by view_count DESC                      │
│ ▼ Read first 50 rows                                     │
│                                                          │
│ [Index] → [Row 1] [Row 2] ... [Row 50]                  │
│                                                          │
│ Performance: 5ms (VERY FAST - 100x improvement!)         │
└──────────────────────────────────────────────────────────┘
```

---

## Normalization Visual Comparison

### Before (Firebase - Denormalized)

```
Firebase Document: all_videos/{videoId}
{
  "id": "abc123",
  "videoTitle": "Learn Torah",
  "channelID": "ch456",
  "channelName": "Rabbi Cohen",      ← DUPLICATED in every video
  "channelImage": "https://...",     ← DUPLICATED in every video
  "category": "Torah Study",         ← String (no FK)
  "views": 1000,
  "uploadTime": "2025-10-30"
}

Problems:
❌ channelName duplicated in every video
❌ If channel name changes, must update ALL videos
❌ No referential integrity
❌ Category is just a string
❌ Hard to get total subscribers for channel
```

### After (MySQL - Normalized)

```
Table: videos
┌─────┬────────────┬────────────┬─────────────┬──────────────┬──────┐
│ id  │ video_id   │ channel_id │ category_id │ video_title  │ views│
├─────┼────────────┼────────────┼─────────────┼──────────────┼──────┤
│ 1   │ abc123     │ 10         │ 5           │ Learn Torah  │ 1000 │
└─────┴────────────┴────────────┴─────────────┴──────────────┴──────┘
                         │              │
                         │              │
                    FK   │              │   FK
                         ▼              ▼
        ┌────────────────────┐    ┌────────────────┐
        │ channels           │    │ categories     │
        ├────────────────────┤    ├────────────────┤
        │ id: 10             │    │ id: 5          │
        │ channel_name:      │    │ category_name: │
        │   "Rabbi Cohen"    │    │   "Torah Study"│
        │ profile_url: ...   │    └────────────────┘
        └────────────────────┘

Benefits:
✅ Channel name stored ONCE
✅ Update channel name in ONE place
✅ Foreign keys enforce integrity
✅ Category is proper FK
✅ Easy to count channel subscribers via JOIN
```

---

## Index Strategy Visual

### Composite Index Example

```
Index: idx_channel_videos (channel_id, is_public, upload_time DESC)

Query: SELECT * FROM videos 
       WHERE channel_id = 10 AND is_public = 1 
       ORDER BY upload_time DESC;

How the Index Works:
┌─────────────────────────────────────────────────────────────┐
│ Index Structure (B-Tree):                                   │
│                                                             │
│ Level 1: Partition by channel_id                            │
│   ├── channel_id=10                                         │
│   │   ├── is_public=0                                       │
│   │   │   └── [private videos, sorted by upload_time DESC] │
│   │   └── is_public=1 ◄── Start here!                      │
│   │       └── [public videos, sorted by upload_time DESC]  │
│   │           ├── 2025-10-30 ...                            │
│   │           ├── 2025-10-29 ...                            │
│   │           ├── 2025-10-28 ...                            │
│   │           └── ...                                       │
│   └── channel_id=11                                         │
│       └── ...                                               │
│                                                             │
│ MySQL can:                                                  │
│ 1. Jump directly to channel_id=10 (no scan)                │
│ 2. Jump to is_public=1 section (no scan)                   │
│ 3. Read rows in order (already sorted!)                    │
│                                                             │
│ Result: Lightning fast! ⚡                                  │
└─────────────────────────────────────────────────────────────┘
```

---

## Migration Validation Visual

### Before Migration (Firebase)

```
Firestore Collections:
┌──────────────────────────────────────┐
│ users (collection)                   │
│  ├── user1                           │
│  ├── user2                           │
│  └── user3                           │
└──────────────────────────────────────┘
                                Count: 3

┌──────────────────────────────────────┐
│ channels (collection)                │
│  ├── channel1                        │
│  ├── channel2                        │
│  └── channel3                        │
└──────────────────────────────────────┘
                                Count: 3

┌──────────────────────────────────────┐
│ all_videos (collection)              │
│  ├── video1                          │
│  ├── video2                          │
│  ├── video3                          │
│  ├── video4                          │
│  └── video5                          │
└──────────────────────────────────────┘
                                Count: 5
```

### After Migration (MySQL)

```
MySQL Tables:
┌──────────────────────────────────────┐
│ users                                │
│  Row count: 3 ✓                      │
└──────────────────────────────────────┘

┌──────────────────────────────────────┐
│ channels                             │
│  Row count: 3 ✓                      │
└──────────────────────────────────────┘

┌──────────────────────────────────────┐
│ videos                               │
│  Row count: 5 ✓                      │
└──────────────────────────────────────┘

┌──────────────────────────────────────┐
│ subscriptions (NEW!)                 │
│  Extracted from users.subscribedTo   │
│  Row count: 8 ✓                      │
└──────────────────────────────────────┘

┌──────────────────────────────────────┐
│ watch_history (NEW!)                 │
│  Extracted from recent_watch_videos  │
│  Row count: 15 ✓                     │
└──────────────────────────────────────┘

Validation Checklist:
✅ All users migrated
✅ All channels migrated
✅ All videos migrated
✅ Array fields converted to junction tables
✅ Foreign keys valid
✅ No orphaned records
```

---

## Cascade Delete Visual

### Example: Delete User

```
DELETE FROM users WHERE id = 1;

Cascade Effect:
┌──────────────────────────────────────────────────────────┐
│ Step 1: MySQL checks foreign key constraints            │
└──────────────────────────────────────────────────────────┘
                     │
    ┌────────────────┼────────────────┬──────────────────┐
    │                │                │                  │
    ▼                ▼                ▼                  ▼
┌─────────┐   ┌──────────────┐  ┌────────────┐  ┌───────────────┐
│CHANNELS │   │SUBSCRIPTIONS │  │  COMMENTS  │  │ WATCH_HISTORY │
│         │   │              │  │            │  │               │
│ CASCADE │   │   CASCADE    │  │  CASCADE   │  │   CASCADE     │
│ DELETE  │   │   DELETE     │  │  DELETE    │  │   DELETE      │
└────┬────┘   └──────────────┘  └────────────┘  └───────────────┘
     │
     │ Step 2: Deleting channels triggers more cascades
     │
     ▼
┌─────────┐
│ VIDEOS  │
│         │
│ CASCADE │
│ DELETE  │
└────┬────┘
     │
     │ Step 3: Deleting videos triggers final cascades
     │
     ├──────────────┬───────────────┬─────────────────┐
     │              │               │                 │
     ▼              ▼               ▼                 ▼
┌─────────┐  ┌─────────────┐  ┌───────────┐  ┌─────────────┐
│COMMENTS │  │WATCH_HISTORY│  │VIDEO_LIKES│  │NOTIFICATIONS│
│CASCADE  │  │  CASCADE    │  │  CASCADE  │  │  CASCADE    │
│DELETE   │  │  DELETE     │  │  DELETE   │  │  DELETE     │
└─────────┘  └─────────────┘  └───────────┘  └─────────────┘

Final Result:
✅ User deleted
✅ All user's channels deleted
✅ All videos from those channels deleted
✅ All comments on those videos deleted
✅ All subscriptions deleted
✅ All watch history deleted
✅ All notifications deleted
✅ Complete cleanup, no orphaned records!
```

---

**This visual guide complements the detailed schema in DATABASE_NORMALIZED_SCHEMA_DESIGN.md**
