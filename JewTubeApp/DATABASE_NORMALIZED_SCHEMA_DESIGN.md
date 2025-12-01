# Normalized Relational Database Schema Design
## JewTube Platform - Firebase to MySQL Migration

---

## Executive Summary

This document provides a comprehensive normalized relational database schema (3NF/BCNF) designed to replace the current Firebase Firestore document-based structure. The schema eliminates denormalization, establishes proper foreign key relationships, and creates efficient indexes for a scalable video-sharing platform.

**Current State**: Firebase Firestore with denormalized data (arrays, embedded objects, duplicated fields)
**Target State**: MySQL/PostgreSQL with normalized tables, proper relationships, and referential integrity

---

## Table of Contents

1. [Core Entity Tables](#core-entity-tables)
2. [Junction Tables (Many-to-Many)](#junction-tables-many-to-many)
3. [Indexes and Performance](#indexes-and-performance)
4. [Migration Path](#migration-path-from-firebase)
5. [SQL Implementation](#sql-implementation-examples)

---

## Core Entity Tables

### 1. USERS TABLE

**Purpose**: Stores user account information and preferences

```sql
CREATE TABLE users (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(128) UNIQUE NOT NULL,  -- Firebase UID
    
    -- Authentication
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    
    -- Profile Information
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    display_name VARCHAR(200),
    photo_url VARCHAR(512),
    bio TEXT,
    
    -- Preferences
    language VARCHAR(10) DEFAULT 'en',
    theme VARCHAR(20) DEFAULT 'light',
    
    -- Notification Settings
    email_notifications BOOLEAN DEFAULT TRUE,
    subscribe_notifications BOOLEAN DEFAULT TRUE,
    comment_notifications BOOLEAN DEFAULT TRUE,
    
    -- Privacy Settings
    show_subscriptions BOOLEAN DEFAULT TRUE,
    show_watch_history BOOLEAN DEFAULT FALSE,
    
    -- Admin & Roles
    is_admin BOOLEAN DEFAULT FALSE,
    
    -- Payments (Stripe)
    stripe_id VARCHAR(255) UNIQUE,
    coins INT DEFAULT 0,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,  -- Soft deletes
    
    -- Indexes
    INDEX idx_email (email),
    INDEX idx_user_id (user_id),
    INDEX idx_display_name (display_name),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Firebase field `name` → `first_name`
- Firebase field `profileurl` → `photo_url`
- Firebase field `isadmin` → `is_admin`
- Array fields (`subscribedTo`, `recentWatchVideos`) → Separate junction tables

---

### 2. CHANNELS TABLE

**Purpose**: Stores channel information and metadata

```sql
CREATE TABLE channels (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel_id VARCHAR(128) UNIQUE NOT NULL,  -- Firebase document ID
    
    -- Foreign Keys
    owner_id BIGINT UNSIGNED NOT NULL,
    
    -- Channel Information
    channel_name VARCHAR(200) NOT NULL,
    profile_url VARCHAR(512),
    banner_url VARCHAR(512),
    description TEXT,
    
    -- Statistics (Cached for performance)
    subscriber_count INT DEFAULT 0,
    fake_subscribers INT DEFAULT 0,  -- For display purposes
    video_count INT DEFAULT 0,
    total_views BIGINT DEFAULT 0,
    
    -- Approval System
    status ENUM('pending', 'approved', 'rejected', 'suspended') DEFAULT 'pending',
    rejection_reasons JSON,  -- Array of rejection reasons
    
    -- Verification
    is_verified BOOLEAN DEFAULT FALSE,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL,
    recent_upload_time TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_channels_owner FOREIGN KEY (owner_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_channel_id (channel_id),
    INDEX idx_owner_id (owner_id),
    INDEX idx_channel_name (channel_name),
    INDEX idx_status (status),
    INDEX idx_approved (status, approved_at),
    INDEX idx_recent_upload (recent_upload_time DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Firebase field `channelname` → `channel_name`
- Firebase field `profileurl` → `profile_url`
- Firebase field `owner` → `owner_id` (now proper FK)
- Firebase field `subscriberlist` (array) → `subscriptions` junction table
- Firebase field `recentvideoslist` (embedded array) → Query `videos` table
- Firebase field `numberofcounts` → `video_count`

---

### 3. VIDEOS TABLE

**Purpose**: Stores video content and metadata

```sql
CREATE TABLE videos (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    video_id VARCHAR(128) UNIQUE NOT NULL,  -- Firebase document ID
    
    -- Foreign Keys
    channel_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED,
    
    -- Video Information
    video_title VARCHAR(500) NOT NULL,
    description TEXT,
    
    -- Media URLs
    video_url VARCHAR(512),  -- AWS S3/CloudFront URL
    audio_url VARCHAR(512),  -- For audio-only content
    thumbnail_url VARCHAR(512),
    
    -- Video Properties
    duration_ms INT,  -- Duration in milliseconds
    is_mp4 BOOLEAN DEFAULT TRUE,
    is_audio_only BOOLEAN DEFAULT FALSE,
    
    -- Language & Category
    language VARCHAR(50) NOT NULL DEFAULT 'English',
    
    -- Visibility & Status
    is_public BOOLEAN DEFAULT TRUE,
    is_approved BOOLEAN DEFAULT FALSE,
    is_deleted BOOLEAN DEFAULT FALSE,
    
    -- Statistics
    view_count BIGINT DEFAULT 0,
    like_count INT DEFAULT 0,
    dislike_count INT DEFAULT 0,
    comment_count INT DEFAULT 0,
    
    -- Random field for shuffling (Firebase compatibility)
    random_seed INT,
    
    -- Timestamps
    upload_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_videos_channel FOREIGN KEY (channel_id) 
        REFERENCES channels(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_videos_category FOREIGN KEY (category_id) 
        REFERENCES categories(id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_video_id (video_id),
    INDEX idx_channel_id (channel_id),
    INDEX idx_category_id (category_id),
    INDEX idx_language (language),
    INDEX idx_public (is_public, is_deleted),
    INDEX idx_views (view_count DESC),
    INDEX idx_upload_time (upload_time DESC),
    INDEX idx_published (is_public, published_at DESC),
    INDEX idx_random (random_seed),
    
    -- Composite Indexes for Common Queries
    INDEX idx_channel_public (channel_id, is_public, upload_time DESC),
    INDEX idx_category_public (category_id, is_public, upload_time DESC),
    INDEX idx_explore_popular (is_public, view_count DESC),
    INDEX idx_explore_recent (is_public, upload_time DESC),
    
    -- Full-text Search
    FULLTEXT INDEX idx_fulltext_title (video_title, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Firebase field `videoTitle` → `video_title`
- Firebase field `videoURL` → `video_url`
- Firebase field `audioURL` → `audio_url`
- Firebase field `thumbNail` → `thumbnail_url`
- Firebase field `channelID` → `channel_id` (now proper FK)
- Firebase field `channelName` → Retrieve via JOIN with `channels` table
- Firebase field `channelImage` → Retrieve via JOIN with `channels` table
- Firebase field `videoduration` → `duration_ms`
- Firebase field `views` → `view_count`
- Firebase field `uploadTime` → `upload_time`
- Firebase field `category` (string) → `category_id` (FK to categories table)

---

### 4. CATEGORIES TABLE

**Purpose**: Stores video categories

```sql
CREATE TABLE categories (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id VARCHAR(128) UNIQUE,  -- Firebase document ID
    
    -- Category Information
    category_name VARCHAR(200) UNIQUE NOT NULL,
    slug VARCHAR(200) UNIQUE NOT NULL,
    description TEXT,
    image_url VARCHAR(512),
    icon VARCHAR(100),  -- Font Awesome icon class
    
    -- Display Order
    display_order INT DEFAULT 0,
    
    -- Status
    is_enabled BOOLEAN DEFAULT TRUE,
    
    -- Statistics (Cached)
    video_count INT DEFAULT 0,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_category_id (category_id),
    INDEX idx_category_name (category_name),
    INDEX idx_slug (slug),
    INDEX idx_enabled (is_enabled),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Firebase field `categoryName` → `category_name`
- Firebase field `imageUrl` → `image_url`
- Firebase field `totalVideos` → `video_count`
- Create `slug` from `category_name` during migration

---

### 5. COMMENTS TABLE

**Purpose**: Stores video comments with approval system

```sql
CREATE TABLE comments (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comment_id VARCHAR(128) UNIQUE,  -- Firebase document ID
    
    -- Foreign Keys
    video_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    parent_comment_id BIGINT UNSIGNED NULL,  -- For nested replies
    
    -- Comment Content
    comment_text TEXT NOT NULL,
    
    -- Status
    status ENUM('underreview', 'approved', 'rejected') DEFAULT 'underreview',
    is_edited BOOLEAN DEFAULT FALSE,
    
    -- Statistics (Cached)
    like_count INT DEFAULT 0,
    dislike_count INT DEFAULT 0,
    reply_count INT DEFAULT 0,
    
    -- Timestamps
    comment_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    edited_at TIMESTAMP NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_comments_video FOREIGN KEY (video_id) 
        REFERENCES videos(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_comments_parent FOREIGN KEY (parent_comment_id) 
        REFERENCES comments(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_comment_id (comment_id),
    INDEX idx_video_id (video_id),
    INDEX idx_user_id (user_id),
    INDEX idx_parent_comment (parent_comment_id),
    INDEX idx_status (status),
    INDEX idx_approved (status, video_id, comment_time DESC),
    INDEX idx_recent (video_id, status, comment_time DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Firebase field `videoId` → `video_id` (now proper FK)
- Firebase field `userId` → `user_id` (now proper FK)
- Firebase field `comment` → `comment_text`
- Firebase field `likedBy` (array) → `comment_likes` junction table
- Firebase field `dislikedBy` (array) → `comment_dislikes` junction table
- Firebase field `commentTime` → `comment_time`
- Firebase field `edited` → `is_edited`

---

## Junction Tables (Many-to-Many)

### 6. SUBSCRIPTIONS TABLE

**Purpose**: Many-to-many relationship between users and channels

```sql
CREATE TABLE subscriptions (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Foreign Keys
    user_id BIGINT UNSIGNED NOT NULL,
    channel_id BIGINT UNSIGNED NOT NULL,
    
    -- Subscription Settings
    notifications_enabled BOOLEAN DEFAULT TRUE,
    
    -- Timestamps
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_subscriptions_channel FOREIGN KEY (channel_id) 
        REFERENCES channels(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Unique Constraint (User can only subscribe once to a channel)
    UNIQUE KEY unique_subscription (user_id, channel_id),
    
    -- Indexes
    INDEX idx_user_subscriptions (user_id, subscribed_at DESC),
    INDEX idx_channel_subscribers (channel_id, subscribed_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Replaces Firebase `users.subscribedTo` array field
- Replaces Firebase `channels.subscriberlist` array field
- Each array element becomes a row in this table

---

### 7. WATCH_HISTORY TABLE

**Purpose**: Tracks user video watch history with timestamps

```sql
CREATE TABLE watch_history (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Foreign Keys
    user_id BIGINT UNSIGNED NOT NULL,
    video_id BIGINT UNSIGNED NOT NULL,
    
    -- Watch Information
    watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    watch_duration_seconds INT,  -- How long they watched
    completed BOOLEAN DEFAULT FALSE,  -- Did they finish the video?
    
    -- Timestamps
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_watch_history_user FOREIGN KEY (user_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_watch_history_video FOREIGN KEY (video_id) 
        REFERENCES videos(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_user_history (user_id, watched_at DESC),
    INDEX idx_video_views (video_id, watched_at DESC),
    INDEX idx_recent_watch (watched_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Replaces Firebase `users.recent_watch_videos` array field
- Replaces Firebase `channels.recentVideosList` array field
- Each array element becomes a row in this table
- `recentWatchTime` → `watched_at`

---

### 8. VIDEO_LIKES TABLE

**Purpose**: Tracks user likes/dislikes on videos

```sql
CREATE TABLE video_likes (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Foreign Keys
    user_id BIGINT UNSIGNED NOT NULL,
    video_id BIGINT UNSIGNED NOT NULL,
    
    -- Like Type
    like_type ENUM('like', 'dislike') NOT NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_video_likes_user FOREIGN KEY (user_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_video_likes_video FOREIGN KEY (video_id) 
        REFERENCES videos(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Unique Constraint (User can only like/dislike once per video)
    UNIQUE KEY unique_video_like (user_id, video_id),
    
    -- Indexes
    INDEX idx_user_likes (user_id, created_at DESC),
    INDEX idx_video_likes (video_id, like_type),
    INDEX idx_video_like_count (video_id, like_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Replaces Firebase `users.likedVideos` array field
- Replaces Firebase `users.dislikedVideos` array field

---

### 9. COMMENT_LIKES TABLE

**Purpose**: Tracks user likes/dislikes on comments

```sql
CREATE TABLE comment_likes (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Foreign Keys
    user_id BIGINT UNSIGNED NOT NULL,
    comment_id BIGINT UNSIGNED NOT NULL,
    
    -- Like Type
    like_type ENUM('like', 'dislike') NOT NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_comment_likes_user FOREIGN KEY (user_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_comment_likes_comment FOREIGN KEY (comment_id) 
        REFERENCES comments(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Unique Constraint
    UNIQUE KEY unique_comment_like (user_id, comment_id),
    
    -- Indexes
    INDEX idx_user_comment_likes (user_id, created_at DESC),
    INDEX idx_comment_likes (comment_id, like_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Replaces Firebase `comments.likedBy` array field
- Replaces Firebase `comments.dislikedBy` array field

---

### 10. NOTIFICATIONS TABLE

**Purpose**: Stores user notifications

```sql
CREATE TABLE notifications (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Foreign Keys
    user_id BIGINT UNSIGNED NOT NULL,
    video_id BIGINT UNSIGNED NULL,
    comment_id BIGINT UNSIGNED NULL,
    channel_id BIGINT UNSIGNED NULL,
    
    -- Notification Content
    type ENUM('new_video', 'new_comment', 'comment_reply', 'like', 'subscription', 'approval', 'other') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    
    -- Status
    is_read BOOLEAN DEFAULT FALSE,
    
    -- Deep Linking
    action_url VARCHAR(512),  -- Deep link for mobile app
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_notifications_video FOREIGN KEY (video_id) 
        REFERENCES videos(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_notifications_comment FOREIGN KEY (comment_id) 
        REFERENCES comments(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_notifications_channel FOREIGN KEY (channel_id) 
        REFERENCES channels(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_user_unread (user_id, is_read, created_at DESC),
    INDEX idx_user_notifications (user_id, created_at DESC),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 11. REPORTS TABLE

**Purpose**: Stores user reports for content moderation

```sql
CREATE TABLE reports (
    -- Primary Key
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(128) UNIQUE,  -- Firebase document ID
    
    -- Foreign Keys
    reported_by_user_id BIGINT UNSIGNED NOT NULL,
    video_id BIGINT UNSIGNED NULL,
    comment_id BIGINT UNSIGNED NULL,
    channel_id BIGINT UNSIGNED NULL,
    
    -- Report Content
    reason VARCHAR(500) NOT NULL,
    detailed_description TEXT,
    
    -- Status
    status ENUM('active', 'resolved', 'dismissed') DEFAULT 'active',
    resolved_by_user_id BIGINT UNSIGNED NULL,
    resolution_notes TEXT,
    
    -- Timestamps
    reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_reports_user FOREIGN KEY (reported_by_user_id) 
        REFERENCES users(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_reports_video FOREIGN KEY (video_id) 
        REFERENCES videos(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_reports_comment FOREIGN KEY (comment_id) 
        REFERENCES comments(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_reports_channel FOREIGN KEY (channel_id) 
        REFERENCES channels(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT fk_reports_resolver FOREIGN KEY (resolved_by_user_id) 
        REFERENCES users(id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    
    -- Indexes
    INDEX idx_report_id (report_id),
    INDEX idx_status (status, reported_at DESC),
    INDEX idx_video_reports (video_id, status),
    INDEX idx_user_reports (reported_by_user_id, reported_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Firebase Migration Notes**:
- Transforms Firebase nested report objects into proper normalized rows

---

## Indexes and Performance

### Primary Indexes (Already Included Above)

All tables have:
- **Primary Key**: Auto-incrementing `id` for internal references
- **Unique Index**: On Firebase document IDs for compatibility
- **Foreign Key Indexes**: Automatically indexed for join performance

### Composite Indexes for Common Queries

```sql
-- EXPLORE SCREEN: Popular Videos
-- Query: SELECT * FROM videos WHERE is_public = 1 AND is_deleted = 0 ORDER BY view_count DESC;
ALTER TABLE videos ADD INDEX idx_explore_popular (is_public, is_deleted, view_count DESC);

-- EXPLORE SCREEN: Recent Videos
-- Query: SELECT * FROM videos WHERE is_public = 1 AND is_deleted = 0 ORDER BY upload_time DESC;
ALTER TABLE videos ADD INDEX idx_explore_recent (is_public, is_deleted, upload_time DESC);

-- CHANNEL PAGE: Channel Videos
-- Query: SELECT * FROM videos WHERE channel_id = ? AND is_public = 1 ORDER BY upload_time DESC;
ALTER TABLE videos ADD INDEX idx_channel_videos (channel_id, is_public, upload_time DESC);

-- CATEGORY PAGE: Category Videos
-- Query: SELECT * FROM videos WHERE category_id = ? AND is_public = 1 ORDER BY upload_time DESC;
ALTER TABLE videos ADD INDEX idx_category_videos (category_id, is_public, upload_time DESC);

-- HOME FEED: User Subscriptions Feed
-- Query: SELECT v.* FROM videos v 
--        JOIN channels c ON v.channel_id = c.id 
--        JOIN subscriptions s ON c.id = s.channel_id 
--        WHERE s.user_id = ? ORDER BY v.upload_time DESC;
ALTER TABLE subscriptions ADD INDEX idx_user_feed (user_id, channel_id);
ALTER TABLE videos ADD INDEX idx_channel_recent (channel_id, upload_time DESC);

-- SEARCH: Full-text search on title and description
ALTER TABLE videos ADD FULLTEXT INDEX idx_search (video_title, description);

-- USER PROFILE: User's watch history
-- Query: SELECT * FROM watch_history WHERE user_id = ? ORDER BY watched_at DESC;
ALTER TABLE watch_history ADD INDEX idx_user_history (user_id, watched_at DESC);
```

---

## Migration Path from Firebase

### Phase 1: Schema Creation

```sql
-- 1. Create all tables in correct order (respecting FK dependencies)
-- Order: users → channels → categories → videos → comments → junction tables

-- 2. Disable foreign key checks during migration
SET FOREIGN_KEY_CHECKS = 0;

-- 3. Create tables (use SQL from above)

-- 4. Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;
```

### Phase 2: Data Migration Strategy

**Step 1: Migrate Core Entities**

```php
// Laravel Migration Script Example

// 1. USERS Migration
$firestoreUsers = Firestore::collection('users')->documents();
foreach ($firestoreUsers as $doc) {
    $data = $doc->data();
    DB::table('users')->insert([
        'user_id' => $doc->id(),
        'email' => $data['email'] ?? '',
        'first_name' => $data['name'] ?? '',
        'last_name' => $data['lastname'] ?? '',
        'display_name' => $data['name'] . ' ' . ($data['lastname'] ?? ''),
        'photo_url' => $data['profileurl'] ?? '',
        'language' => 'en',
        'is_admin' => $data['isadmin'] ?? false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

// 2. CHANNELS Migration
$firestoreChannels = Firestore::collection('channels')->documents();
foreach ($firestoreChannels as $doc) {
    $data = $doc->data();
    
    // Get owner user ID from users table
    $owner = DB::table('users')->where('user_id', $data['owner'])->first();
    
    DB::table('channels')->insert([
        'channel_id' => $doc->id(),
        'owner_id' => $owner->id,
        'channel_name' => $data['channelname'] ?? '',
        'profile_url' => $data['profileurl'] ?? '',
        'status' => $data['status'] ?? 'pending',
        'fake_subscribers' => $data['fakeSubscribers'] ?? 0,
        'video_count' => $data['numberofcounts'] ?? 0,
        'created_at' => isset($data['createdAt']) ? $data['createdAt']->toDateTime() : now(),
        'approved_at' => isset($data['approvedAt']) ? $data['approvedAt']->toDateTime() : null,
        'updated_at' => now(),
    ]);
}

// 3. CATEGORIES Migration
$firestoreCategories = Firestore::collection('categories')->documents();
foreach ($firestoreCategories as $doc) {
    $data = $doc->data();
    DB::table('categories')->insert([
        'category_id' => $doc->id(),
        'category_name' => $data['categoryName'] ?? '',
        'slug' => Str::slug($data['categoryName'] ?? ''),
        'image_url' => $data['imageUrl'] ?? '',
        'video_count' => $data['totalVideos'] ?? 0,
        'is_enabled' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

// 4. VIDEOS Migration
$firestoreVideos = Firestore::collection('all_videos')->documents();
foreach ($firestoreVideos as $doc) {
    $data = $doc->data();
    
    // Get channel ID from channels table
    $channel = DB::table('channels')->where('channel_id', $data['channelID'])->first();
    
    // Get category ID from categories table
    $category = DB::table('categories')->where('category_name', $data['category'])->first();
    
    DB::table('videos')->insert([
        'video_id' => $doc->id(),
        'channel_id' => $channel->id,
        'category_id' => $category->id ?? null,
        'video_title' => $data['videoTitle'] ?? '',
        'video_url' => $data['videoURL'] ?? '',
        'audio_url' => $data['audioURL'] ?? '',
        'thumbnail_url' => $data['thumbNail'] ?? '',
        'duration_ms' => $data['videoduration'] ?? 0,
        'is_mp4' => $data['isMp4'] ?? true,
        'is_audio_only' => empty($data['videoURL']) && !empty($data['audioURL']),
        'language' => $data['language'] ?? 'English',
        'is_public' => $data['isPublic'] ?? true,
        'view_count' => $data['views'] ?? 0,
        'random_seed' => $data['random'] ?? rand(1, 1000000),
        'upload_time' => isset($data['uploadTime']) ? $data['uploadTime']->toDateTime() : now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
```

**Step 2: Migrate Relationships (Arrays → Junction Tables)**

```php
// 5. SUBSCRIPTIONS Migration (from users.subscribedTo array)
$users = DB::table('users')->get();
foreach ($users as $user) {
    $firestoreUser = Firestore::collection('users')->document($user->user_id)->snapshot();
    $data = $firestoreUser->data();
    
    if (isset($data['subscribedTo']) && is_array($data['subscribedTo'])) {
        foreach ($data['subscribedTo'] as $channelId) {
            $channel = DB::table('channels')->where('channel_id', $channelId)->first();
            if ($channel) {
                DB::table('subscriptions')->insert([
                    'user_id' => $user->id,
                    'channel_id' => $channel->id,
                    'notifications_enabled' => true,
                    'subscribed_at' => now(),
                ]);
            }
        }
    }
}

// 6. WATCH_HISTORY Migration (from users.recent_watch_videos array)
$users = DB::table('users')->get();
foreach ($users as $user) {
    $firestoreUser = Firestore::collection('users')->document($user->user_id)->snapshot();
    $data = $firestoreUser->data();
    
    if (isset($data['recent_watch_videos']) && is_array($data['recent_watch_videos'])) {
        foreach ($data['recent_watch_videos'] as $videoData) {
            $video = DB::table('videos')->where('video_id', $videoData['id'])->first();
            if ($video) {
                DB::table('watch_history')->insert([
                    'user_id' => $user->id,
                    'video_id' => $video->id,
                    'watched_at' => isset($videoData['recentWatchTime']) 
                        ? $videoData['recentWatchTime']->toDateTime() 
                        : now(),
                ]);
            }
        }
    }
}

// 7. COMMENTS Migration
$firestoreComments = Firestore::collection('comments')->documents();
foreach ($firestoreComments as $doc) {
    $data = $doc->data();
    
    $video = DB::table('videos')->where('video_id', $data['videoId'])->first();
    $user = DB::table('users')->where('user_id', $data['userId'])->first();
    
    if ($video && $user) {
        $commentId = DB::table('comments')->insertGetId([
            'comment_id' => $doc->id(),
            'video_id' => $video->id,
            'user_id' => $user->id,
            'comment_text' => $data['comment'] ?? '',
            'status' => $data['status'] ?? 'underreview',
            'is_edited' => $data['edited'] ?? false,
            'like_count' => count($data['likedBy'] ?? []),
            'dislike_count' => count($data['dislikedBy'] ?? []),
            'comment_time' => isset($data['commentTime']) 
                ? $data['commentTime']->toDateTime() 
                : now(),
            'created_at' => now(),
        ]);
        
        // 8. COMMENT_LIKES Migration (from comments.likedBy array)
        if (isset($data['likedBy']) && is_array($data['likedBy'])) {
            foreach ($data['likedBy'] as $userId) {
                $likeUser = DB::table('users')->where('user_id', $userId)->first();
                if ($likeUser) {
                    DB::table('comment_likes')->insert([
                        'user_id' => $likeUser->id,
                        'comment_id' => $commentId,
                        'like_type' => 'like',
                        'created_at' => now(),
                    ]);
                }
            }
        }
        
        // 9. COMMENT_DISLIKES Migration
        if (isset($data['dislikedBy']) && is_array($data['dislikedBy'])) {
            foreach ($data['dislikedBy'] as $userId) {
                $dislikeUser = DB::table('users')->where('user_id', $userId)->first();
                if ($dislikeUser) {
                    DB::table('comment_likes')->insert([
                        'user_id' => $dislikeUser->id,
                        'comment_id' => $commentId,
                        'like_type' => 'dislike',
                        'created_at' => now(),
                    ]);
                }
            }
        }
    }
}
```

### Phase 3: Update Cached Counts

```php
// Update channel subscriber counts
DB::statement("
    UPDATE channels c
    SET subscriber_count = (
        SELECT COUNT(*) 
        FROM subscriptions s 
        WHERE s.channel_id = c.id
    )
");

// Update channel video counts
DB::statement("
    UPDATE channels c
    SET video_count = (
        SELECT COUNT(*) 
        FROM videos v 
        WHERE v.channel_id = c.id
    )
");

// Update video comment counts
DB::statement("
    UPDATE videos v
    SET comment_count = (
        SELECT COUNT(*) 
        FROM comments c 
        WHERE c.video_id = v.id AND c.status = 'approved'
    )
");

// Update comment like/dislike counts
DB::statement("
    UPDATE comments c
    SET like_count = (
        SELECT COUNT(*) 
        FROM comment_likes cl 
        WHERE cl.comment_id = c.id AND cl.like_type = 'like'
    ),
    dislike_count = (
        SELECT COUNT(*) 
        FROM comment_likes cl 
        WHERE cl.comment_id = c.id AND cl.like_type = 'dislike'
    )
");
```

---

## SQL Implementation Examples

### Common Query Patterns

**1. Get User's Subscription Feed (Home Screen)**

```sql
-- Get latest videos from subscribed channels
SELECT 
    v.*,
    c.channel_name,
    c.profile_url as channel_image,
    u.display_name as uploader_name
FROM videos v
INNER JOIN channels c ON v.channel_id = c.id
INNER JOIN subscriptions s ON c.id = s.channel_id
INNER JOIN users u ON c.owner_id = u.id
WHERE s.user_id = ? 
  AND v.is_public = 1 
  AND v.is_deleted = 0
ORDER BY v.upload_time DESC
LIMIT 50;
```

**2. Get Popular Videos (Explore Screen)**

```sql
-- Get most viewed public videos
SELECT 
    v.*,
    c.channel_name,
    c.profile_url as channel_image
FROM videos v
INNER JOIN channels c ON v.channel_id = c.id
WHERE v.is_public = 1 
  AND v.is_deleted = 0
ORDER BY v.view_count DESC
LIMIT 50;
```

**3. Get Channel Videos**

```sql
-- Get all public videos for a channel
SELECT 
    v.*
FROM videos v
INNER JOIN channels c ON v.channel_id = c.id
WHERE c.channel_id = ? 
  AND v.is_public = 1 
  AND v.is_deleted = 0
ORDER BY v.upload_time DESC;
```

**4. Get Video with Channel Info**

```sql
-- Get single video with full channel details
SELECT 
    v.*,
    c.channel_name,
    c.channel_id,
    c.profile_url as channel_image,
    c.subscriber_count,
    c.is_verified,
    cat.category_name
FROM videos v
INNER JOIN channels c ON v.channel_id = c.id
LEFT JOIN categories cat ON v.category_id = cat.id
WHERE v.video_id = ?;
```

**5. Check if User is Subscribed**

```sql
-- Check subscription status
SELECT EXISTS(
    SELECT 1 
    FROM subscriptions s
    INNER JOIN users u ON s.user_id = u.id
    INNER JOIN channels c ON s.channel_id = c.id
    WHERE u.user_id = ? AND c.channel_id = ?
) as is_subscribed;
```

**6. Get Video Comments with User Info**

```sql
-- Get approved comments for a video
SELECT 
    c.*,
    u.display_name as user_name,
    u.photo_url as user_avatar
FROM comments c
INNER JOIN users u ON c.user_id = u.id
INNER JOIN videos v ON c.video_id = v.id
WHERE v.video_id = ? 
  AND c.status = 'approved'
  AND c.deleted_at IS NULL
ORDER BY c.comment_time DESC;
```

**7. Get User's Watch History**

```sql
-- Get recent watch history with video details
SELECT 
    wh.*,
    v.video_title,
    v.thumbnail_url,
    v.duration_ms,
    c.channel_name
FROM watch_history wh
INNER JOIN videos v ON wh.video_id = v.id
INNER JOIN channels c ON v.channel_id = c.id
INNER JOIN users u ON wh.user_id = u.id
WHERE u.user_id = ?
ORDER BY wh.watched_at DESC
LIMIT 50;
```

**8. Search Videos (Full-Text Search)**

```sql
-- Full-text search with relevance scoring
SELECT 
    v.*,
    c.channel_name,
    MATCH(v.video_title, v.description) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance
FROM videos v
INNER JOIN channels c ON v.channel_id = c.id
WHERE MATCH(v.video_title, v.description) AGAINST(? IN NATURAL LANGUAGE MODE)
  AND v.is_public = 1
  AND v.is_deleted = 0
ORDER BY relevance DESC, v.view_count DESC
LIMIT 50;
```

---

## Database Triggers for Auto-Updates

### Trigger 1: Update Channel Subscriber Count

```sql
DELIMITER $$

CREATE TRIGGER after_subscription_insert
AFTER INSERT ON subscriptions
FOR EACH ROW
BEGIN
    UPDATE channels 
    SET subscriber_count = subscriber_count + 1 
    WHERE id = NEW.channel_id;
END$$

CREATE TRIGGER after_subscription_delete
AFTER DELETE ON subscriptions
FOR EACH ROW
BEGIN
    UPDATE channels 
    SET subscriber_count = GREATEST(0, subscriber_count - 1) 
    WHERE id = OLD.channel_id;
END$$

DELIMITER ;
```

### Trigger 2: Update Video View Count

```sql
DELIMITER $$

CREATE TRIGGER after_watch_history_insert
AFTER INSERT ON watch_history
FOR EACH ROW
BEGIN
    -- Only count as view if not already watched in last 24 hours
    IF NOT EXISTS (
        SELECT 1 FROM watch_history 
        WHERE user_id = NEW.user_id 
          AND video_id = NEW.video_id 
          AND watched_at > DATE_SUB(NEW.watched_at, INTERVAL 24 HOUR)
          AND id != NEW.id
    ) THEN
        UPDATE videos 
        SET view_count = view_count + 1 
        WHERE id = NEW.video_id;
    END IF;
END$$

DELIMITER ;
```

### Trigger 3: Update Video Comment Count

```sql
DELIMITER $$

CREATE TRIGGER after_comment_approved
AFTER UPDATE ON comments
FOR EACH ROW
BEGIN
    IF NEW.status = 'approved' AND OLD.status != 'approved' THEN
        UPDATE videos 
        SET comment_count = comment_count + 1 
        WHERE id = NEW.video_id;
    ELSEIF NEW.status != 'approved' AND OLD.status = 'approved' THEN
        UPDATE videos 
        SET comment_count = GREATEST(0, comment_count - 1) 
        WHERE id = NEW.video_id;
    END IF;
END$$

DELIMITER ;
```

### Trigger 4: Update Recent Upload Time

```sql
DELIMITER $$

CREATE TRIGGER after_video_insert
AFTER INSERT ON videos
FOR EACH ROW
BEGIN
    UPDATE channels 
    SET recent_upload_time = NEW.upload_time,
        video_count = video_count + 1
    WHERE id = NEW.channel_id;
END$$

DELIMITER ;
```

---

## Performance Optimization Tips

### 1. Partitioning Strategy

```sql
-- Partition watch_history by month for better query performance
ALTER TABLE watch_history
PARTITION BY RANGE (YEAR(watched_at) * 100 + MONTH(watched_at)) (
    PARTITION p202501 VALUES LESS THAN (202502),
    PARTITION p202502 VALUES LESS THAN (202503),
    PARTITION p202503 VALUES LESS THAN (202504),
    -- Add more partitions as needed
    PARTITION pmax VALUES LESS THAN MAXVALUE
);
```

### 2. Query Optimization

```sql
-- Use EXPLAIN to analyze query performance
EXPLAIN SELECT * FROM videos 
WHERE is_public = 1 AND is_deleted = 0 
ORDER BY view_count DESC 
LIMIT 50;

-- Add covering indexes for frequently accessed columns
ALTER TABLE videos 
ADD INDEX idx_public_videos_covering (is_public, is_deleted, view_count, upload_time, video_title, thumbnail_url);
```

### 3. Read Replicas

- Use MySQL read replicas for high-traffic read queries
- Direct writes to master, reads to replicas
- Implement in Laravel with database configuration

---

## Cascade Rules Summary

| Parent Table | Child Table | ON DELETE | ON UPDATE | Reason |
|--------------|-------------|-----------|-----------|---------|
| users | channels | CASCADE | CASCADE | Channel belongs to user |
| users | subscriptions | CASCADE | CASCADE | Remove subs when user deleted |
| users | comments | CASCADE | CASCADE | Remove comments when user deleted |
| users | watch_history | CASCADE | CASCADE | Remove history when user deleted |
| channels | videos | CASCADE | CASCADE | Remove videos when channel deleted |
| channels | subscriptions | CASCADE | CASCADE | Remove subs when channel deleted |
| videos | comments | CASCADE | CASCADE | Remove comments when video deleted |
| videos | watch_history | CASCADE | CASCADE | Remove history when video deleted |
| videos | video_likes | CASCADE | CASCADE | Remove likes when video deleted |
| comments | comment_likes | CASCADE | CASCADE | Remove likes when comment deleted |
| categories | videos | SET NULL | CASCADE | Keep videos, remove category ref |

---

## Data Type Conversion Reference

| Firebase Type | MySQL Type | Notes |
|---------------|------------|-------|
| String | VARCHAR(n) | Use appropriate length |
| Number | INT / BIGINT | Use BIGINT for IDs |
| Boolean | BOOLEAN | MySQL stores as TINYINT(1) |
| Timestamp | TIMESTAMP | Auto-converts timezone |
| Array (simple) | Junction Table | Create many-to-many table |
| Array (objects) | Related Table | Create one-to-many table |
| Map/Object | JSON | Or normalize to separate table |
| GeoPoint | POINT | MySQL spatial data type |
| Reference | BIGINT | Store as foreign key ID |

---

## Migration Validation Checklist

- [ ] All Firebase collections mapped to tables
- [ ] All array fields converted to junction tables
- [ ] All document references converted to foreign keys
- [ ] All indexes created for common queries
- [ ] All foreign key constraints defined
- [ ] All cascade rules appropriate
- [ ] All triggers created for auto-updates
- [ ] Row counts match between Firebase and MySQL
- [ ] Sample queries return same results
- [ ] Performance tested with production data volume
- [ ] Backup strategy defined
- [ ] Rollback plan documented

---

## Conclusion

This normalized schema design provides:

✅ **Data Integrity**: Foreign keys enforce referential integrity
✅ **Performance**: Proper indexes for all common query patterns
✅ **Scalability**: Normalized structure reduces redundancy
✅ **Maintainability**: Clear relationships and constraints
✅ **Consistency**: Single source of truth for all data
✅ **Migration Path**: Clear steps from Firebase to relational DB

The schema follows **Third Normal Form (3NF)** principles while maintaining practical performance through strategic denormalization of cached counts.

---

**Document Version**: 1.0
**Created**: 2025-10-30
**Author**: Claude (Anthropic)
**Target Database**: MySQL 8.0+ / PostgreSQL 13+
