# Data Migration & Transformation ETL Strategy

**Project**: JewTube - Firebase Firestore to MySQL Database Migration  
**Date**: 2025-10-30  
**Status**: Planning Phase  
**Complexity**: HIGH (8-12 weeks estimated)

---

## Executive Summary

This document outlines a comprehensive Extract, Transform, Load (ETL) strategy to migrate JewTube's data from Firebase Firestore to a normalized MySQL database structure. The migration addresses data inconsistencies, denormalization issues, and establishes a solid foundation for scalability.

**Critical Insight**: The current system uses Firebase Firestore with **heavy denormalization** (embedded documents, array fields) and **no relational structure**. Migration requires careful transformation to maintain data integrity while establishing proper relationships.

---

## Table of Contents

1. [Current State Analysis](#1-current-state-analysis)
2. [Target Database Schema](#2-target-database-schema)
3. [Data Transformation Rules](#3-data-transformation-rules)
4. [ETL Pipeline Architecture](#4-etl-pipeline-architecture)
5. [Migration Phases](#5-migration-phases)
6. [Data Validation & Quality Assurance](#6-data-validation--quality-assurance)
7. [Rollback & Recovery Strategy](#7-rollback--recovery-strategy)
8. [Risk Mitigation](#8-risk-mitigation)
9. [Implementation Plan](#9-implementation-plan)

---

## 1. Current State Analysis

### 1.1 Firebase Firestore Collections

| Collection | Documents | Key Issues | Data Quality |
|-----------|-----------|------------|--------------|
| `all_videos` | ~5,000+ | Mixed timestamp formats, denormalized channel data | 🟡 Medium |
| `channels` | ~500+ | Embedded video arrays, subscriber arrays | 🟡 Medium |
| `users` | ~2,000+ | Embedded watch history, mixed field naming | 🟠 Low |
| `categories` | ~20 | Clean structure | 🟢 High |
| `comments` | ~1,000+ | No parent-child structure, inconsistent timestamps | 🟡 Medium |
| `Subscriptions` | 0 | **DOES NOT EXIST** - data stored in arrays | 🔴 Critical |

### 1.2 Data Quality Issues Identified

#### Timestamp Inconsistencies (CRITICAL)
```
Problem: Three different timestamp formats in production:
1. Unix timestamps (integers): 1609459200
2. ISO 8601 without microseconds: "2024-01-01T12:00:00Z"
3. Firestore Timestamps (proper): "2024-01-01T12:00:00.123456Z"

Impact: 
- Video sorting broken (shows "0 seconds ago")
- Date filtering unreliable
- Flutter app parsing errors

Solution: MigrateTimestampsToFirestore command (already exists)
Status: Needs to be run before migration
```

#### Denormalized Data
```
Problem: Channel names/images duplicated in every video document

Videos Collection:
{
  "videoTitle": "Torah Lecture",
  "channelID": "abc123",
  "channelName": "Rabbi Cohen",      // Denormalized
  "channelImage": "avatar.png"       // Denormalized
}

Impact: Channel profile updates don't cascade to videos
Solution: Extract to foreign keys, query on-demand
```

#### Missing Subscription Collection
```
Problem: Subscriptions stored in TWO places:
1. users/{userId}/subscribedTo[] array
2. channels/{channelId}/subscriberlist[] array

Issues:
- No subscription timestamp
- No notification preferences
- Limited to ~20k subscribers per channel (1MB Firestore limit)
- Query inefficiency (must load entire document)

Solution: Create junction table with proper relationships
```

#### Inconsistent Field Naming
```
Firebase: channelname, profileurl, owner
Laravel: channelName, channelThumbnail, ownerId

Solution: Field mapping layer during transformation
```

---

## 2. Target Database Schema

### 2.1 Normalized Schema Design

```sql
-- =============================================
-- USERS TABLE
-- =============================================
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firebase_uid VARCHAR(255) UNIQUE NOT NULL,  -- Original Firebase UID
    email VARCHAR(255) UNIQUE NOT NULL,
    first_name VARCHAR(255),
    last_name VARCHAR(255),
    profile_url VARCHAR(500),
    is_admin BOOLEAN DEFAULT FALSE,
    email_verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    INDEX idx_firebase_uid (firebase_uid),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- CHANNELS TABLE
-- =============================================
CREATE TABLE channels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firebase_id VARCHAR(255) UNIQUE NOT NULL,  -- Original Firestore doc ID
    owner_id BIGINT UNSIGNED NOT NULL,
    channel_name VARCHAR(255) NOT NULL,
    channel_description TEXT,
    profile_url VARCHAR(500),
    banner_url VARCHAR(500),
    
    -- Metrics (cached/computed)
    subscribers_count INT UNSIGNED DEFAULT 0,
    videos_count INT UNSIGNED DEFAULT 0,
    total_views BIGINT UNSIGNED DEFAULT 0,
    fake_subscribers INT UNSIGNED DEFAULT 0,  -- Manual boost
    
    -- Status
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    is_verified BOOLEAN DEFAULT FALSE,
    is_suspended BOOLEAN DEFAULT FALSE,
    
    -- Timestamps
    recent_upload_time TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_firebase_id (firebase_id),
    INDEX idx_owner_id (owner_id),
    INDEX idx_status (status),
    INDEX idx_approved (status, is_suspended)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- CATEGORIES TABLE
-- =============================================
CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firebase_id VARCHAR(255) UNIQUE,
    name VARCHAR(255) NOT NULL UNIQUE,
    slug VARCHAR(255) NOT NULL UNIQUE,
    image_url VARCHAR(500),
    icon VARCHAR(100),
    videos_count INT UNSIGNED DEFAULT 0,
    display_order INT UNSIGNED DEFAULT 0,
    is_enabled BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_slug (slug),
    INDEX idx_enabled (is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- VIDEOS TABLE
-- =============================================
CREATE TABLE videos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firebase_id VARCHAR(255) UNIQUE NOT NULL,  -- Original Firestore doc ID
    channel_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    
    -- Content
    title VARCHAR(500) NOT NULL,
    description TEXT,
    video_url VARCHAR(1000),
    audio_url VARCHAR(1000),
    thumbnail_url VARCHAR(1000),
    
    -- Metadata
    duration_ms BIGINT UNSIGNED DEFAULT 0,  -- Duration in milliseconds
    language VARCHAR(50) DEFAULT 'English',
    is_mp4 BOOLEAN DEFAULT TRUE,
    
    -- Metrics
    views_count BIGINT UNSIGNED DEFAULT 0,
    likes_count INT UNSIGNED DEFAULT 0,
    dislikes_count INT UNSIGNED DEFAULT 0,
    comments_count INT UNSIGNED DEFAULT 0,
    
    -- Status
    is_public BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT TRUE,
    is_deleted BOOLEAN DEFAULT FALSE,
    
    -- For shuffle/recommendation
    random_seed INT UNSIGNED,
    
    -- Timestamps
    uploaded_at TIMESTAMP NOT NULL,
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_firebase_id (firebase_id),
    INDEX idx_channel_id (channel_id),
    INDEX idx_category_id (category_id),
    INDEX idx_uploaded_at (uploaded_at),
    INDEX idx_public_approved (is_public, is_approved, is_deleted),
    INDEX idx_random (random_seed),
    FULLTEXT idx_title_search (title, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SUBSCRIPTIONS TABLE (NEW - replaces arrays)
-- =============================================
CREATE TABLE subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    channel_id BIGINT UNSIGNED NOT NULL,
    notifications_enabled BOOLEAN DEFAULT TRUE,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP NULL,
    
    UNIQUE KEY unique_subscription (user_id, channel_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_channel_id (channel_id),
    INDEX idx_subscribed_at (subscribed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- COMMENTS TABLE
-- =============================================
CREATE TABLE comments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firebase_id VARCHAR(255) UNIQUE,
    video_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    parent_comment_id BIGINT UNSIGNED NULL,  -- For threaded replies
    
    content TEXT NOT NULL,
    
    -- Metrics
    likes_count INT UNSIGNED DEFAULT 0,
    dislikes_count INT UNSIGNED DEFAULT 0,
    
    -- Status
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    is_edited BOOLEAN DEFAULT FALSE,
    is_deleted BOOLEAN DEFAULT FALSE,
    
    -- Timestamps
    commented_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    edited_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    INDEX idx_video_id (video_id),
    INDEX idx_user_id (user_id),
    INDEX idx_parent_id (parent_comment_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- WATCH HISTORY TABLE
-- =============================================
CREATE TABLE watch_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    video_id BIGINT UNSIGNED NOT NULL,
    
    watch_duration_seconds INT UNSIGNED DEFAULT 0,
    watch_percentage DECIMAL(5,2) DEFAULT 0.00,
    completed BOOLEAN DEFAULT FALSE,
    
    watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_position_seconds INT UNSIGNED DEFAULT 0,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_video_id (video_id),
    INDEX idx_watched_at (watched_at),
    INDEX idx_user_watched (user_id, watched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- COMMENT REACTIONS TABLE (for likes/dislikes)
-- =============================================
CREATE TABLE comment_reactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comment_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    reaction_type ENUM('like', 'dislike') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_reaction (comment_id, user_id),
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_comment_id (comment_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- REPORTS TABLE
-- =============================================
CREATE TABLE reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firebase_id VARCHAR(255) UNIQUE,
    reporter_user_id BIGINT UNSIGNED NOT NULL,
    video_id BIGINT UNSIGNED NULL,
    comment_id BIGINT UNSIGNED NULL,
    channel_id BIGINT UNSIGNED NULL,
    
    report_type ENUM('video', 'comment', 'channel') NOT NULL,
    reason VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('pending', 'reviewing', 'resolved', 'dismissed') DEFAULT 'pending',
    
    reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_type (report_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- CHANNEL REJECTIONS TABLE (normalized from array)
-- =============================================
CREATE TABLE channel_rejections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel_id BIGINT UNSIGNED NOT NULL,
    reason TEXT NOT NULL,
    rejected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
    INDEX idx_channel_id (channel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2.2 Schema Benefits

✅ **Proper Relationships**: Foreign keys enforce referential integrity  
✅ **Scalable Subscriptions**: No array size limits  
✅ **Efficient Queries**: Indexed for common access patterns  
✅ **Data Integrity**: UNIQUE constraints prevent duplicates  
✅ **Audit Trail**: Timestamps track all changes  
✅ **Soft Deletes**: deleted_at allows recovery  

---

## 3. Data Transformation Rules

### 3.1 Field Mappings

#### Users Collection → users Table
```php
Firestore Field          →  MySQL Column           Transform Rule
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
(document_id)            →  firebase_uid           Direct copy
email                    →  email                  Lowercase, trim
name / firstname         →  first_name             Trim, ucwords
lastname                 →  last_name              Trim, ucwords
profileurl               →  profile_url            Validate URL
isadmin                  →  is_admin               Boolean cast
(timestamp)              →  created_at             Parse to MySQL datetime
subscribedTo[]           →  (subscriptions table)  Extract to junction table
recent_watch_videos[]    →  (watch_history table)  Extract to separate rows
channelsCount            →  (computed)             Count from channels.owner_id
```

#### Channels Collection → channels Table
```php
Firestore Field          →  MySQL Column           Transform Rule
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
(document_id)            →  firebase_id            Direct copy
channelname              →  channel_name           Trim, HTML entities
owner                    →  owner_id               Lookup users.firebase_uid → id
profileurl               →  profile_url            Validate URL
subscriberlist[]         →  (subscriptions table)  Extract to junction table
fakeSubscribers          →  fake_subscribers       Integer, default 0
numberofcounts           →  videos_count           Integer, default 0
status                   →  status                 Map: approved/underreview/rejected
createdAt                →  created_at             Parse timestamp
approvedAt               →  approved_at            Parse timestamp
recentUploadTime         →  recent_upload_time     Parse timestamp
recentvideoslist[]       →  (ignored)              Computed from videos table
rejectionReasonList[]    →  (rejections table)     Extract to separate rows
```

#### Videos Collection → videos Table
```php
Firestore Field          →  MySQL Column           Transform Rule
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
(document_id)            →  firebase_id            Direct copy
videoTitle               →  title                  Trim, HTML entities, max 500 chars
channelID                →  channel_id             Lookup channels.firebase_id → id
category                 →  category_id            Lookup/create categories.name → id
videoURL                 →  video_url              Validate URL
audioURL                 →  audio_url              Validate URL
thumbNail                →  thumbnail_url          Validate URL
videoduration            →  duration_ms            Ensure positive integer
language                 →  language               Default 'English'
views                    →  views_count            Integer, default 0
uploadTime               →  uploaded_at            **CRITICAL: Fix timestamp format**
isPublic                 →  is_public              Boolean cast
isMp4                    →  is_mp4                 Boolean cast
random                   →  random_seed            Integer for shuffle
channelName              →  (ignored)              Denormalized data
channelImage             →  (ignored)              Denormalized data
```

### 3.2 Timestamp Transformation (CRITICAL)

```php
/**
 * Transform mixed timestamp formats to MySQL datetime
 * 
 * Handles 3 formats:
 * 1. Unix timestamp (integer): 1609459200
 * 2. ISO 8601 string: "2024-01-01T12:00:00Z"
 * 3. Firestore Timestamp: "2024-01-01T12:00:00.123456Z"
 */
function transformTimestamp($value): ?string
{
    if (empty($value)) {
        return null;
    }
    
    // Handle Unix timestamp (integer)
    if (is_int($value) || is_numeric($value)) {
        return date('Y-m-d H:i:s', (int)$value);
    }
    
    // Handle string timestamp
    if (is_string($value)) {
        try {
            $carbon = \Carbon\Carbon::parse($value);
            
            // Validate timestamp is reasonable
            if ($carbon->year < 2000 || $carbon->isFuture()) {
                return null;  // Invalid timestamp
            }
            
            return $carbon->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            Log::error('Failed to parse timestamp', [
                'value' => $value,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
    
    return null;
}
```

### 3.3 Array Field Extraction

#### Extract Subscriptions from Arrays
```php
/**
 * Extract subscriptions from denormalized arrays
 * 
 * Sources:
 * - users/{userId}/subscribedTo[] array
 * - channels/{channelId}/subscriberlist[] array
 * 
 * Create: subscriptions table rows
 */
function extractSubscriptions(): void
{
    $users = Firestore::collection('users')->documents();
    
    foreach ($users as $userDoc) {
        $userId = $userDoc->id();
        $subscribedTo = $userDoc->get('subscribedTo') ?? [];
        
        foreach ($subscribedTo as $channelFirebaseId) {
            DB::table('subscriptions')->insertOrIgnore([
                'user_id' => lookupUserId($userId),
                'channel_id' => lookupChannelId($channelFirebaseId),
                'notifications_enabled' => true,
                'subscribed_at' => now(),  // No timestamp available
            ]);
        }
    }
}
```

#### Extract Watch History from Embedded Arrays
```php
function extractWatchHistory(): void
{
    $users = Firestore::collection('users')->documents();
    
    foreach ($users as $userDoc) {
        $userId = $userDoc->id();
        $recentVideos = $userDoc->get('recent_watch_videos') ?? [];
        
        foreach ($recentVideos as $videoData) {
            if (isset($videoData['id'])) {
                DB::table('watch_history')->insertOrIgnore([
                    'user_id' => lookupUserId($userId),
                    'video_id' => lookupVideoId($videoData['id']),
                    'watched_at' => transformTimestamp($videoData['recentWatchTime'] ?? null),
                    'completed' => false,
                ]);
            }
        }
    }
}
```

#### Extract Channel Rejections from Array
```php
function extractRejections(): void
{
    $channels = Firestore::collection('channels')->documents();
    
    foreach ($channels as $channelDoc) {
        $channelId = lookupChannelId($channelDoc->id());
        $reasons = $channelDoc->get('rejectionReasonList') ?? [];
        
        foreach ($reasons as $reason) {
            DB::table('channel_rejections')->insert([
                'channel_id' => $channelId,
                'reason' => $reason,
                'rejected_at' => $channelDoc->get('approvedAt') ?? now(),
            ]);
        }
    }
}
```

### 3.4 Data Cleaning Rules

#### Duplicate Detection
```php
// Videos with identical titles, channels, and upload dates
SELECT title, channel_id, uploaded_at, COUNT(*) as count
FROM videos
GROUP BY title, channel_id, uploaded_at
HAVING count > 1;

// Action: Keep oldest by created_at, soft-delete duplicates
```

#### Invalid Data Filtering
```php
// Videos missing required fields
WHERE title IS NULL 
   OR title = '' 
   OR title = 'Untitled'
   OR channel_id IS NULL
   OR thumbnail_url IS NULL
   OR duration_ms <= 0
   OR uploaded_at IS NULL
   OR YEAR(uploaded_at) < 2000

// Action: Log to error table, exclude from migration
```

#### Orphaned Records
```php
// Videos referencing non-existent channels
SELECT v.* FROM videos v
LEFT JOIN channels c ON v.channel_id = c.id
WHERE c.id IS NULL;

// Action: Create placeholder "Deleted Channel" or skip
```

---

## 4. ETL Pipeline Architecture

### 4.1 Pipeline Overview

```
┌─────────────────────────────────────────────────────────────┐
│                     ETL PIPELINE                            │
│                                                             │
│  ┌─────────┐      ┌───────────┐      ┌────────┐           │
│  │ Extract │ ───► │ Transform │ ───► │  Load  │           │
│  └─────────┘      └───────────┘      └────────┘           │
│       │                 │                  │               │
│       ▼                 ▼                  ▼               │
│  Firestore         Validation          MySQL              │
│  Documents         Cleaning            Tables             │
│                    Mapping                                 │
└─────────────────────────────────────────────────────────────┘

              │
              ▼
    ┌──────────────────┐
    │  Dual-Write Mode │  ← Safety Period
    │  (Both Systems)  │
    └──────────────────┘
              │
              ▼
    ┌──────────────────┐
    │  Validation      │
    │  & Comparison    │
    └──────────────────┘
              │
              ▼
    ┌──────────────────┐
    │  Switch to MySQL │
    │  (Production)    │
    └──────────────────┘
```

### 4.2 Command Structure

```php
php artisan migrate:firestore-to-mysql {phase}

Phases:
  prepare    - Pre-migration validation and setup
  users      - Migrate users collection
  categories - Migrate categories collection
  channels   - Migrate channels collection
  videos     - Migrate videos collection
  subscriptions - Extract subscriptions from arrays
  comments   - Migrate comments collection
  watch-history - Extract watch history
  reports    - Migrate reports collection
  validate   - Post-migration validation
  all        - Run all phases sequentially

Options:
  --dry-run          - Show what would be migrated without changes
  --batch-size=1000  - Number of records per batch
  --resume           - Resume from last checkpoint
  --parallel         - Run in parallel (use with caution)
```

### 4.3 Batch Processing Strategy

```php
/**
 * Process large collections in batches to avoid memory issues
 */
class BatchProcessor
{
    protected int $batchSize = 1000;
    protected string $checkpoint;
    
    public function process(string $collection, callable $transformer): void
    {
        $lastDocId = $this->getCheckpoint($collection);
        $processed = 0;
        $errors = 0;
        
        do {
            $query = Firestore::collection($collection)
                ->orderBy(FieldPath::documentId())
                ->limit($this->batchSize);
                
            if ($lastDocId) {
                $query->startAfter([$lastDocId]);
            }
            
            $documents = $query->documents();
            $count = 0;
            
            DB::beginTransaction();
            try {
                foreach ($documents as $doc) {
                    $transformer($doc);
                    $lastDocId = $doc->id();
                    $count++;
                    $processed++;
                }
                
                $this->saveCheckpoint($collection, $lastDocId);
                DB::commit();
                
                $this->info("Processed batch: $count documents");
            } catch (\Exception $e) {
                DB::rollBack();
                $errors++;
                $this->error("Batch failed: " . $e->getMessage());
                
                if ($errors > 3) {
                    throw new \Exception("Too many errors, aborting");
                }
            }
            
        } while ($count === $this->batchSize);
        
        $this->info("Completed: $processed documents processed");
    }
}
```

---

## 5. Migration Phases

### Phase 1: Preparation & Validation (Week 1)

**Goal**: Ensure data quality before migration

#### Tasks:
1. **Fix Timestamp Issues** (CRITICAL)
   ```bash
   # Run existing command to fix timestamps in Firestore
   php artisan firestore:migrate-timestamps --collection=all
   
   # Validate all timestamps are in proper format
   php artisan firestore:validate-timestamps
   ```

2. **Create MySQL Database**
   ```bash
   php artisan migrate:fresh  # Create all tables
   ```

3. **Generate Field Mappings**
   ```bash
   php artisan migrate:generate-mappings
   ```

4. **Pre-Migration Audit**
   ```bash
   php artisan migrate:audit
   
   Outputs:
   - Total documents per collection
   - Data quality issues found
   - Missing required fields
   - Duplicate records
   - Orphaned references
   ```

**Deliverables**:
- ✅ All timestamps fixed in Firestore
- ✅ MySQL schema created
- ✅ Field mapping JSON files generated
- ✅ Data quality report

**Validation Checkpoint**:
```php
// Must pass before proceeding:
✓ All videos have valid uploadTime
✓ All channels have valid createdAt
✓ No NULL values in required fields
✓ MySQL tables created successfully
```

---

### Phase 2: Core Data Migration (Week 2-3)

**Goal**: Migrate base tables (users, categories, channels)

#### 2.1 Migrate Categories (Day 1)
```bash
php artisan migrate:firestore-to-mysql categories --batch-size=50

Steps:
1. Fetch all category documents from Firestore
2. Create slug from name
3. Insert into MySQL categories table
4. Log firebase_id → MySQL id mapping
```

**Validation**:
```sql
-- Count match
SELECT COUNT(*) FROM categories;
-- Should match Firestore count

-- No duplicates
SELECT name, COUNT(*) FROM categories GROUP BY name HAVING COUNT(*) > 1;
```

#### 2.2 Migrate Users (Day 2-3)
```bash
php artisan migrate:firestore-to-mysql users --batch-size=1000

Steps:
1. Fetch users from Firestore
2. Transform fields (name → first_name, etc.)
3. Validate email format
4. Insert into MySQL users table
5. Create firebase_uid → MySQL id mapping file
```

**Validation**:
```sql
-- Count match
SELECT COUNT(*) FROM users;

-- All have emails
SELECT * FROM users WHERE email IS NULL OR email = '';

-- No duplicate emails
SELECT email, COUNT(*) FROM users GROUP BY email HAVING COUNT(*) > 1;
```

#### 2.3 Migrate Channels (Day 4-5)
```bash
php artisan migrate:firestore-to-mysql channels --batch-size=500

Steps:
1. Fetch channels from Firestore
2. Look up owner_id from users mapping
3. Transform status field
4. Calculate subscribers_count from subscriberlist array
5. Insert into MySQL channels table
6. Create firebase_id → MySQL id mapping file
```

**Validation**:
```sql
-- Count match
SELECT COUNT(*) FROM channels;

-- All have owners
SELECT * FROM channels WHERE owner_id NOT IN (SELECT id FROM users);

-- Subscriber counts reasonable
SELECT channel_name, subscribers_count FROM channels 
WHERE subscribers_count > 100000;  -- Flag suspicious
```

---

### Phase 3: Content Migration (Week 3-4)

**Goal**: Migrate videos and comments

#### 3.1 Migrate Videos (Day 6-10)
```bash
php artisan migrate:firestore-to-mysql videos --batch-size=1000

Steps:
1. Fetch videos from Firestore
2. Transform timestamps (CRITICAL)
3. Look up channel_id and category_id
4. Validate video URLs
5. Filter out invalid videos (use isComplete() logic)
6. Insert into MySQL videos table
7. Create firebase_id → MySQL id mapping file
```

**Data Quality Filters**:
```php
// Skip videos that fail validation:
- title is null or 'Untitled'
- channel_id lookup fails
- thumbnail_url is null
- duration_ms <= 0
- uploaded_at is null or year < 2000
- uploaded_at is in future
```

**Validation**:
```sql
-- Count match (minus invalid)
SELECT COUNT(*) FROM videos;

-- No orphaned videos
SELECT * FROM videos v 
LEFT JOIN channels c ON v.channel_id = c.id 
WHERE c.id IS NULL;

-- All have valid timestamps
SELECT * FROM videos WHERE uploaded_at IS NULL 
OR YEAR(uploaded_at) < 2000 
OR uploaded_at > NOW();
```

#### 3.2 Migrate Comments (Day 11-12)
```bash
php artisan migrate:firestore-to-mysql comments --batch-size=1000

Steps:
1. Fetch comments from Firestore
2. Look up video_id and user_id
3. Transform timestamps
4. Insert into MySQL comments table
```

**Validation**:
```sql
-- Count match
SELECT COUNT(*) FROM comments;

-- No orphaned comments
SELECT * FROM comments c 
LEFT JOIN videos v ON c.video_id = v.id 
WHERE v.id IS NULL;
```

---

### Phase 4: Relationship Extraction (Week 4)

**Goal**: Extract denormalized arrays into junction tables

#### 4.1 Extract Subscriptions (Day 13-14)
```bash
php artisan migrate:extract-subscriptions --batch-size=500

Process:
1. Iterate through users collection
2. For each user, read subscribedTo[] array
3. Look up user_id and channel_id
4. Insert into subscriptions table
5. Cross-validate with channels.subscriberlist

Algorithm:
- Use user.subscribedTo as primary source
- Validate against channel.subscriberlist for consistency
- Log mismatches for manual review
```

**Validation**:
```sql
-- Subscription counts match
SELECT 
    c.id,
    c.channel_name,
    c.subscribers_count as cached_count,
    COUNT(s.id) as actual_count
FROM channels c
LEFT JOIN subscriptions s ON c.id = s.channel_id
GROUP BY c.id
HAVING cached_count != actual_count;

-- No duplicate subscriptions
SELECT user_id, channel_id, COUNT(*) 
FROM subscriptions 
GROUP BY user_id, channel_id 
HAVING COUNT(*) > 1;
```

#### 4.2 Extract Watch History (Day 15)
```bash
php artisan migrate:extract-watch-history --batch-size=500

Process:
1. Iterate through users collection
2. For each user, read recent_watch_videos[] array
3. Extract video IDs and timestamps
4. Look up video_id
5. Insert into watch_history table
```

**Validation**:
```sql
-- Count reasonable
SELECT COUNT(*) FROM watch_history;

-- No orphaned entries
SELECT * FROM watch_history wh
LEFT JOIN videos v ON wh.video_id = v.id
WHERE v.id IS NULL;
```

---

### Phase 5: Data Validation (Week 5)

**Goal**: Comprehensive validation and integrity checks

#### 5.1 Automated Validation Suite
```bash
php artisan migrate:validate-all

Checks:
✓ Record counts match between Firestore and MySQL
✓ All foreign keys valid
✓ No duplicate records
✓ All timestamps in valid range
✓ Required fields not NULL
✓ Data consistency (e.g., video counts match)
✓ Sample data spot-checks
```

#### 5.2 Data Integrity Tests

```sql
-- Test 1: Referential Integrity
-- All videos have valid channels
SELECT COUNT(*) FROM videos v
LEFT JOIN channels c ON v.channel_id = c.id
WHERE c.id IS NULL;
-- Expected: 0

-- Test 2: Computed Fields Match
-- Channel video counts match actual videos
SELECT c.id, c.videos_count, COUNT(v.id) as actual
FROM channels c
LEFT JOIN videos v ON c.id = v.channel_id
GROUP BY c.id
HAVING c.videos_count != COUNT(v.id);
-- Expected: 0 (or document discrepancies)

-- Test 3: Subscription Symmetry
-- User subscriptions match channel subscribers
SELECT 
    COUNT(DISTINCT s.user_id) as subscribing_users,
    COUNT(DISTINCT s.channel_id) as channels_with_subs,
    SUM(c.subscribers_count) as total_subscriptions,
    COUNT(s.id) as actual_subscriptions
FROM subscriptions s
JOIN channels c ON s.channel_id = c.id;
-- Should be reasonable ratios

-- Test 4: Timestamp Sanity
-- No future dates, no dates before 2000
SELECT 'videos' as table_name, COUNT(*) as invalid_count
FROM videos 
WHERE uploaded_at > NOW() OR YEAR(uploaded_at) < 2000
UNION ALL
SELECT 'channels', COUNT(*)
FROM channels
WHERE created_at > NOW() OR YEAR(created_at) < 2000
UNION ALL
SELECT 'comments', COUNT(*)
FROM comments
WHERE commented_at > NOW() OR YEAR(commented_at) < 2000;
-- Expected: All 0
```

#### 5.3 Sample Data Verification

```php
/**
 * Randomly select 100 records and compare Firestore vs MySQL
 */
php artisan migrate:spot-check --sample-size=100

For each record:
1. Fetch from Firestore by firebase_id
2. Fetch from MySQL by id
3. Compare all fields
4. Log discrepancies

Report:
- Match rate (should be 99%+)
- Common discrepancies
- Fields with issues
```

**Validation Checkpoint**:
```
✓ All automated tests pass
✓ Spot-check match rate > 99%
✓ Manual review of discrepancies complete
✓ Stakeholder sign-off on data quality
```

---

### Phase 6: Dual-Write Implementation (Week 6-8)

**Goal**: Run both systems in parallel for safety

#### 6.1 Dual-Write Architecture

```php
/**
 * Write to both Firestore and MySQL during transition period
 */
class DualWriteService
{
    public function createVideo(array $data): Video
    {
        DB::beginTransaction();
        try {
            // 1. Write to MySQL (primary)
            $mysqlVideo = Video::create($data);
            
            // 2. Write to Firestore (backup)
            $firestoreData = $this->transformForFirestore($data);
            Firestore::collection('all_videos')
                ->document($mysqlVideo->firebase_id)
                ->set($firestoreData);
            
            DB::commit();
            
            // 3. Log for comparison
            $this->logDualWrite('video', $mysqlVideo->id);
            
            return $mysqlVideo;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    public function updateVideo(Video $video, array $data): Video
    {
        // Similar dual-write pattern for updates
    }
}
```

#### 6.2 Read Verification

```php
/**
 * Randomly verify reads match between systems
 */
class ReadVerificationService
{
    protected int $sampleRate = 10;  // 10% of reads verified
    
    public function getVideo(string $id): Video
    {
        // Read from MySQL (primary)
        $mysqlVideo = Video::find($id);
        
        // Randomly verify against Firestore
        if (rand(1, 100) <= $this->sampleRate) {
            $this->verifyMatch($mysqlVideo);
        }
        
        return $mysqlVideo;
    }
    
    protected function verifyMatch(Video $mysqlVideo): void
    {
        $firestoreVideo = Firestore::collection('all_videos')
            ->document($mysqlVideo->firebase_id)
            ->snapshot();
        
        $matches = $this->compareData(
            $mysqlVideo->toArray(),
            $firestoreVideo->data()
        );
        
        if (!$matches) {
            Log::warning('Data mismatch detected', [
                'video_id' => $mysqlVideo->id,
                'firebase_id' => $mysqlVideo->firebase_id
            ]);
        }
    }
}
```

**Duration**: 2-4 weeks of dual-write mode

**Monitoring**:
- Track write failures
- Monitor data mismatches
- Performance comparison
- Error rates

---

### Phase 7: Cutover to MySQL (Week 9)

**Goal**: Switch production to MySQL primary

#### 7.1 Pre-Cutover Checklist

```
✓ Dual-write running smoothly for 2+ weeks
✓ Data mismatch rate < 0.1%
✓ MySQL performance acceptable
✓ Backup systems in place
✓ Rollback procedure tested
✓ Team trained on new system
✓ Monitoring dashboards ready
✓ Stakeholder approval
```

#### 7.2 Cutover Steps

```bash
# 1. Enable maintenance mode
php artisan down --message="Database migration in progress"

# 2. Final data sync
php artisan migrate:final-sync

# 3. Switch application to MySQL-only mode
# Update .env:
DB_PRIMARY=mysql
FIRESTORE_MODE=backup_only

# 4. Clear caches
php artisan config:cache
php artisan cache:clear

# 5. Bring application online
php artisan up

# 6. Monitor for 24 hours
php artisan migrate:monitor --duration=24h
```

#### 7.3 Post-Cutover Monitoring (Week 9-10)

**Monitor**:
- Response times (should be similar or better)
- Error rates (should be < 0.5%)
- User complaints (should be minimal)
- Database performance
- Query slow log

**If issues detected**:
- Rollback to Firestore (see Rollback section)
- Fix issues
- Retry cutover

---

## 6. Data Validation & Quality Assurance

### 6.1 Automated Validation Tests

```php
class MigrationValidationTest extends TestCase
{
    /** @test */
    public function user_count_matches_firestore()
    {
        $firestoreCount = Firestore::collection('users')->documents()->size();
        $mysqlCount = User::count();
        
        $this->assertEquals($firestoreCount, $mysqlCount);
    }
    
    /** @test */
    public function all_videos_have_valid_channels()
    {
        $orphanedVideos = Video::whereDoesntHave('channel')->count();
        
        $this->assertEquals(0, $orphanedVideos);
    }
    
    /** @test */
    public function subscription_counts_are_accurate()
    {
        $channels = Channel::withCount('subscriptions')->get();
        
        foreach ($channels as $channel) {
            $expected = $channel->subscriptions_count;
            $actual = $channel->subscribers()->count();
            
            $this->assertEquals($expected, $actual, 
                "Channel {$channel->id} subscription mismatch");
        }
    }
    
    /** @test */
    public function no_invalid_timestamps()
    {
        $invalidVideos = Video::where('uploaded_at', '>', now())
            ->orWhere(DB::raw('YEAR(uploaded_at)'), '<', 2000)
            ->count();
        
        $this->assertEquals(0, $invalidVideos);
    }
}
```

### 6.2 Manual QA Checklist

```
Feature Testing:
✓ User login works
✓ Channel page displays correctly
✓ Video playback functions
✓ Subscription works (subscribe/unsubscribe)
✓ Comments display and post
✓ Search returns correct results
✓ Watch history saves
✓ Notifications work
✓ Admin panel functions

Data Verification:
✓ Sample 50 users: profile data correct
✓ Sample 50 channels: subscriber counts accurate
✓ Sample 100 videos: metadata correct
✓ Sample 20 comments: properly threaded
✓ Test subscriptions: match Firebase data
```

### 6.3 Performance Testing

```bash
# Load test API endpoints
php artisan migrate:load-test

Scenarios:
1. Video list (100 concurrent users)
2. Channel page (50 concurrent users)
3. Search (30 concurrent users)
4. Video playback (200 concurrent users)

Metrics:
- Response time (95th percentile)
- Throughput (requests/second)
- Error rate
- Database query time
```

**Acceptance Criteria**:
- 95th percentile response time < 500ms
- Error rate < 0.5%
- Can handle 500 concurrent users

---

## 7. Rollback & Recovery Strategy

### 7.1 Rollback Triggers

Initiate rollback if:
- Data loss detected
- Error rate > 5%
- Critical feature broken
- Performance degradation > 50%
- Stakeholder decision

### 7.2 Rollback Procedure

```bash
# EMERGENCY ROLLBACK TO FIRESTORE

# 1. Enable maintenance mode
php artisan down --message="Reverting database changes"

# 2. Switch back to Firestore
# Update .env:
DB_PRIMARY=firestore
FIRESTORE_MODE=primary

# 3. Sync any new data from MySQL to Firestore
php artisan migrate:rollback-sync

# 4. Clear caches
php artisan config:cache
php artisan cache:clear

# 5. Bring application online
php artisan up

# 6. Notify team
php artisan migrate:notify-rollback
```

### 7.3 Data Recovery

```php
/**
 * Recover any data created during MySQL period
 */
class RollbackSyncCommand extends Command
{
    public function handle()
    {
        // Find records created in MySQL after cutover
        $cutoverTime = $this->getCutoverTimestamp();
        
        // Videos created after cutover
        $newVideos = Video::where('created_at', '>', $cutoverTime)->get();
        foreach ($newVideos as $video) {
            $this->syncVideoToFirestore($video);
        }
        
        // Subscriptions created after cutover
        $newSubs = Subscription::where('subscribed_at', '>', $cutoverTime)->get();
        foreach ($newSubs as $sub) {
            $this->syncSubscriptionToFirestore($sub);
        }
        
        // ... repeat for all entities
    }
}
```

### 7.4 Backup Strategy

**Before Migration**:
```bash
# 1. Export Firestore backup
gcloud firestore export gs://jewtube-backups/pre-migration-$(date +%Y%m%d)

# 2. Create MySQL snapshot (once migration started)
mysqldump -u root jewtube_db > backup_pre_cutover.sql

# 3. Store mapping files
cp storage/migration_mappings/*.json backups/
```

**Daily Backups During Dual-Write**:
```bash
# Automated backup script
0 2 * * * /usr/bin/mysqldump -u root jewtube_db | gzip > /backups/mysql/jewtube_$(date +\%Y\%m\%d).sql.gz
```

---

## 8. Risk Mitigation

### 8.1 Risk Matrix

| Risk | Probability | Impact | Mitigation |
|------|------------|--------|------------|
| **Data Loss** | Low | Critical | Dual-write period, backups, validation |
| **Timestamp Corruption** | Medium | High | Pre-fix with existing command, validate |
| **Performance Degradation** | Medium | High | Load testing, query optimization, caching |
| **Downtime During Cutover** | Low | Medium | Maintenance window, fast rollback |
| **Subscription Count Mismatch** | High | Medium | Cross-validation, manual review |
| **Orphaned Records** | Medium | Medium | Referential integrity checks, cleanup scripts |
| **Invalid Foreign Keys** | Low | High | Pre-migration validation, lookup tables |
| **Duplicate Records** | Medium | Low | UNIQUE constraints, deduplication scripts |

### 8.2 Mitigation Strategies

#### For Timestamp Issues:
```bash
# Run BEFORE migration
php artisan firestore:migrate-timestamps --collection=all

# Validate
php artisan firestore:validate-timestamps

# Only proceed when all timestamps fixed
```

#### For Data Loss:
- Dual-write for 2-4 weeks minimum
- Daily backups of both systems
- Validation tests every 6 hours
- Immediate rollback capability

#### For Performance:
- Add database indexes
- Implement Redis caching
- Use read replicas
- Monitor query performance

#### For Subscription Mismatches:
```php
// Cross-validation script
php artisan migrate:validate-subscriptions

// Manual review of discrepancies
php artisan migrate:review-subscription-mismatches

// Reconciliation
php artisan migrate:reconcile-subscriptions
```

---

## 9. Implementation Plan

### 9.1 Timeline

```
Week 1:   Preparation & Validation
          - Fix timestamps
          - Create schema
          - Audit data quality

Week 2-3: Core Data Migration
          - Migrate users, categories, channels
          - Validate each step

Week 3-4: Content Migration
          - Migrate videos, comments
          - Extract relationships

Week 4:   Relationship Extraction
          - Extract subscriptions
          - Extract watch history

Week 5:   Validation
          - Automated tests
          - Manual QA
          - Performance testing

Week 6-8: Dual-Write Period
          - Both systems active
          - Monitor for issues
          - Build confidence

Week 9:   Cutover
          - Switch to MySQL
          - Monitor closely

Week 10+: Optimization
          - Performance tuning
          - Firestore deprecation
```

### 9.2 Team Requirements

**Roles Needed**:
- 1 Senior Backend Developer (Laravel/MySQL expert)
- 1 Senior Backend Developer (Firebase/Firestore expert)
- 1 Database Administrator (MySQL optimization)
- 1 QA Engineer (testing and validation)
- 1 DevOps Engineer (infrastructure and monitoring)

**Estimated Effort**: 8-12 weeks

### 9.3 Success Metrics

**Migration Complete When**:
✓ All Firestore data migrated to MySQL  
✓ Data validation tests pass (99%+ match rate)  
✓ Application runs on MySQL in production  
✓ Performance equal or better than Firestore  
✓ Error rate < 0.5%  
✓ Zero data loss  
✓ Stakeholder approval  

---

## 10. Appendix

### 10.1 Useful Commands

```bash
# Check migration status
php artisan migrate:status

# Resume interrupted migration
php artisan migrate:firestore-to-mysql videos --resume

# Validate specific table
php artisan migrate:validate videos

# Generate mapping file
php artisan migrate:generate-mapping users

# Sync specific record
php artisan migrate:sync-record video abc123

# Compare counts
php artisan migrate:compare-counts

# Export migration log
php artisan migrate:export-log
```

### 10.2 Monitoring Queries

```sql
-- Migration progress
SELECT 
    'users' as table_name,
    COUNT(*) as migrated_count,
    (SELECT COUNT(*) FROM firestore_audit WHERE collection = 'users') as total_count
FROM users
UNION ALL
SELECT 'videos', COUNT(*), (SELECT COUNT(*) FROM firestore_audit WHERE collection = 'all_videos')
FROM videos
-- ... repeat for all tables

-- Data quality issues
SELECT 
    'Missing Channels' as issue,
    COUNT(*) as count
FROM videos v
LEFT JOIN channels c ON v.channel_id = c.id
WHERE c.id IS NULL
UNION ALL
SELECT 'Invalid Timestamps', COUNT(*)
FROM videos
WHERE uploaded_at IS NULL OR YEAR(uploaded_at) < 2000
-- ... more checks

-- Performance monitoring
SHOW PROCESSLIST;
SELECT * FROM INFORMATION_SCHEMA.INNODB_TRX;
EXPLAIN SELECT * FROM videos WHERE channel_id = 123 ORDER BY uploaded_at DESC;
```

### 10.3 Troubleshooting

**Problem**: Migration stuck on large collection  
**Solution**: Use smaller batch size, enable `--resume` flag

**Problem**: Foreign key constraint errors  
**Solution**: Check mapping files, validate lookups, disable constraints temporarily

**Problem**: Out of memory  
**Solution**: Reduce batch size, increase PHP memory_limit, use chunking

**Problem**: Duplicate records  
**Solution**: Add UNIQUE constraints, use insertOrIgnore, run deduplication script

**Problem**: Timestamp parsing errors  
**Solution**: Run timestamp fix command first, validate formats

---

## Conclusion

This ETL strategy provides a comprehensive, phased approach to migrating from Firebase Firestore to MySQL while maintaining data integrity and minimizing risk. The key to success is:

1. **Thorough preparation** (fix data issues FIRST)
2. **Incremental migration** (one phase at a time)
3. **Continuous validation** (test everything)
4. **Dual-write safety period** (run both systems)
5. **Easy rollback capability** (quick recovery)

**Estimated Timeline**: 8-12 weeks  
**Risk Level**: Medium (with proper execution)  
**Recommended Approach**: Follow phases exactly, don't skip validation

**Document Version**: 1.0  
**Last Updated**: 2025-10-30  
**Author**: Claude Code Analysis
