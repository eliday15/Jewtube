# Migration Commands - Data Flow Diagrams

## Complete Migration Pipeline

```
FIREBASE FIRESTORE                    MYSQL
─────────────────────────────────────────────────────────────

┌──────────────┐
│ users        │
│              │──(1)──→ ┌──────────────────────┐
│ - _id        │         │ platform_users       │
│ - email      │         │ - id                 │
│ - name       │         │ - firebase_uid (idx) │
│ - createdAt  │         │ - email              │
└──────────────┘         │ - first_name         │
                         │ - last_name          │
                         │ - created_at         │
                         └──────────┬───────────┘
                                    │
                 ┌──────────────────┴──────────────┐
                 │                                 │
┌──────────────┐ │          ┌──────────────────────────┐
│ channels     │ │──(2)──→  │ platform_channels        │
│              │ │          │ - id                     │
│ - _id        │ │          │ - firebase_id (idx)      │
│ - owner (UID)│─┤          │ - owner_id (FK→users)    │
│ - subscriber │ │          │ - channel_name           │
│   list       │ │          │ - status (enum)          │
│ - createdAt  │ │          │ - approved_at            │
└──────────────┘ │          └──────────┬───────────────┘
                 │                     │
                 │          ┌──────────────────────────────┐
                 │          │ platform_videos              │
│ - _id                 │ - id                        │
│ - channelID ──(3)─────→ │ - firebase_id (idx)       │
│ - videoTitle          │ - channel_id (FK→channels) │
│ - videourl (may null) │ - video_url (may null)     │
│ - likes/dislikes      │ - like_count               │
│ - uploadTime          │ - dislike_count            │
│                       │ - upload_time              │
└───────────────────────┴───────────────────────────┘
                         (5)
                         ↓
              ┌─────────────────────────┐
              │ Backfill video_url (5)  │
              │ WHERE video_url IS NULL │
              └─────────────────────────┘

┌──────────────┐
│ comments     │
│              │──(4)──→ ┌──────────────────────────┐
│ - _id        │         │ platform_comments        │
│ - videoId ──────────→  │ - id                     │
│ - userId ──────┐       │ - firebase_id (idx)      │
│ - parentId  ───┐       │ - video_id (FK→videos)   │
│ - text      ───┼──────→ │ - user_id (FK→users)     │
│ - likes     ───┘       │ - parent_id (FK→self)    │
│ - createdAt    │       │ - comment_text           │
└──────────────┘ │       │ - like_count             │
                 │       │ - created_at             │
                 │       └──────────────────────────┘
                 │
                 │ (6) FIRESTORE DATA QUALITY
                 │
                 ↓
        ┌──────────────────────┐
        │ Timestamp Fixing (6) │
        │ Convert various      │
        │ timestamp formats to │
        │ ISO 8601 with µs     │
        └──────────────────────┘
```

---

## Step-by-Step Migration Execution Flow

```
START
  │
  ├─→ [1] migrate:users-to-mysql
  │   │
  │   ├─ Fetch: users collection
  │   ├─ Transform: name split, email default, timestamps
  │   ├─ Check: Duplicates by firebase_uid
  │   ├─ Insert: platform_users
  │   └─ Report: migrated/skipped/errors count
  │
  ├─→ [2] migrate:channels-to-mysql
  │   │
  │   ├─ Validate: platform_users populated
  │   ├─ Fetch: channels collection
  │   ├─ Transform:
  │   │  ├─ Map owner (Firebase UID → MySQL user_id) ← CRITICAL
  │   │  ├─ Count subscribers array
  │   │  ├─ Map status (normalize case)
  │   │  └─ Convert rejection_reasons to JSON
  │   ├─ Check: Duplicates by firebase_id
  │   ├─ Insert: platform_channels
  │   └─ Report: migrated/skipped/errors count
  │
  ├─→ [3] migrate:videos-to-mysql
  │   │
  │   ├─ Validate: platform_channels populated
  │   ├─ Cache: Categories from MySQL (or Firebase fallback)
  │   ├─ Fetch: all_videos collection
  │   ├─ Transform:
  │   │  ├─ Map channel (Firebase ID → MySQL channel_id) ← CRITICAL
  │   │  ├─ Map category by name
  │   │  ├─ Parse duration (string/int → milliseconds)
  │   │  ├─ Count likes/dislikes (array → int)
  │   │  ├─ Invert privacy (isPrivate → is_public)
  │   │  └─ Parse uploadTime (multiple formats)
  │   ├─ Check: Duplicates by firebase_id
  │   ├─ Insert: platform_videos
  │   └─ Report: migrated/skipped/errors count
  │
  ├─→ [4] migrate:comments-to-mysql (Two-Pass)
  │   │
  │   ├─ Validate: platform_videos & platform_users populated
  │   │
  │   ├─ PASS 1: Top-level comments (no parent)
  │   │  ├─ Fetch: comments collection
  │   │  ├─ Filter: where parentId is NULL
  │   │  ├─ Transform:
  │   │  │  ├─ Map video (Firebase ID → MySQL video_id) ← CRITICAL
  │   │  │  ├─ Map user (Firebase UID → MySQL user_id) ← CRITICAL
  │   │  │  ├─ Count likes (array → int)
  │   │  │  └─ Parse createdAt
  │   │  ├─ Check: Duplicates by firebase_id
  │   │  ├─ Insert: platform_comments
  │   │  ├─ Cache: Firebase ID → MySQL comment_id mapping
  │   │  └─ Report: migrated/skipped
  │   │
  │   └─ PASS 2: Nested comments (with parent)
  │      ├─ Filter: where parentId IS NOT NULL
  │      ├─ Transform (same as Pass 1, plus):
  │      │  └─ Resolve parent_id using cache or DB lookup
  │      ├─ Insert: platform_comments
  │      ├─ Warn: if parent not found (becomes top-level)
  │      └─ Report: migrated/skipped/errors count
  │
  ├─→ [5] migrate:video-urls (Gap Filler)
  │   │
  │   ├─ Query: platform_videos WHERE video_url IS NULL
  │   ├─ For each video:
  │   │  ├─ Fetch: all_videos/{firebase_id} from Firestore
  │   │  ├─ Get: videoURL field
  │   │  ├─ Optional verify: GET request to check status (200/302)
  │   │  └─ Update: platform_videos.video_url
  │   ├─ Skip: URLs that fail verification
  │   └─ Report: updated/skipped/failed count
  │
  ├─→ [6] firestore:migrate-timestamps (Optional)
  │   │
  │   ├─ Fetch: videos & channels collections
  │   ├─ Check timestamps:
  │   │  ├─ Integer Unix → DateTime with microseconds
  │   │  ├─ String ISO8601 without µs → Add random µs
  │   │  └─ Nested: recentvideoslist[].uploadTime
  │   ├─ Update: In-place Firestore documents
  │   └─ Report: videos/channels fixed count
  │
  └─→ END
     Report: Overall success/failures
```

---

## Data Transformation Examples

### User Name Splitting
```
Firebase: name = "John Doe"
         name = "Jane"
         name = ""

MySQL:   first_name    last_name    display_name
         "John"        "Doe"        "John Doe"
         "Jane"        NULL         "Jane"
         NULL          NULL         NULL
```

### Subscriber Count Conversion
```
Firebase: subscriberlist = ["uid1", "uid2", "uid3", ...]
                           [array of N elements]

MySQL:   subscriber_count = N (integer)
```

### Duration Parsing
```
Firebase formats:              MySQL duration_ms:
"1:30"                    →    90000 ms (90 seconds)
"1:30:45"                 →    5445000 ms (1h 30m 45s)
90                        →    90000 ms (assumed seconds)
90000                     →    90000 ms (assumed already ms)
```

### Timestamp Formats
```
Firebase:                          Parsed to:
1699000000 (Unix timestamp)    →   2023-11-03 12:00:00
"2023-11-03T12:00:00Z"         →   2023-11-03 12:00:00
"2023-11-03T12:00:00"          →   2023-11-03 12:00:00
{_seconds: 1699000000}         →   2023-11-03 12:00:00
NULL                           →   CURRENT_TIMESTAMP
```

### Status Mapping
```
Firebase:          MySQL enum:
"Pending"      →   "pending"
"pending"      →   "pending"
"Approved"     →   "approved"
"approved"     →   "approved"
"Rejected"     →   "rejected"
"Suspended"    →   "suspended"
unknown        →   "pending" (default)
```

---

## Foreign Key Resolution Chain

### Channel Owner Mapping
```
Firebase channels.owner = "uid_12345" (Firebase UID)
              ↓
         Lookup: platform_users.firebase_uid = "uid_12345"
              ↓
         Get: platform_users.id = 789 (MySQL auto-increment)
              ↓
         Insert: platform_channels.owner_id = 789
```

### Video Channel Mapping
```
Firebase all_videos.channelID = "ch_abc123" (Firestore doc ID)
                     ↓
         Lookup: platform_channels.firebase_id = "ch_abc123"
                     ↓
         Get: platform_channels.id = 42
                     ↓
         Insert: platform_videos.channel_id = 42
```

### Comment Video & User Mapping
```
Firebase comments.videoId = "vid_xyz789"
               ↓
    Lookup: platform_videos.firebase_id = "vid_xyz789"
               ↓
    Get: platform_videos.id = 555

Firebase comments.userId = "user_uid_456"
               ↓
    Lookup: platform_users.firebase_uid = "user_uid_456"
               ↓
    Get: platform_users.id = 234

Insert: platform_comments
        video_id = 555
        user_id = 234
```

### Nested Comment Parent Mapping
```
First Pass:
  Firebase comments (no parentId)
  →  Create platform_comments records
  →  Build cache: {firebase_id → mysql_id}
       {"fc1" → 10, "fc2" → 11, "fc3" → 12}

Second Pass:
  Firebase comments.parentId = "fc1"
       ↓
  Lookup cache: "fc1" → 10
       ↓
  Insert: platform_comments.parent_id = 10

  (If not in cache, query DB or warn orphaned)
```

---

## Error Recovery Paths

### Missing User (Channel Owner)
```
Firebase: channels.owner = "unknown_uid_999"
              ↓
         Lookup platform_users where firebase_uid = "unknown_uid_999"
              ↓
         NOT FOUND
              ↓
         FAIL: Channel: Channel has no owner
         Add to errorLog
         Skip this channel
         Increment error counter
```

### Missing Channel (Video)
```
Firebase: all_videos.channelID = "missing_ch_999"
              ↓
         Lookup platform_channels where firebase_id = "missing_ch_999"
              ↓
         NOT FOUND
              ↓
         FAIL: Video: Channel not found in MySQL
         Add to errorLog
         Skip this video
         Increment error counter
```

### Invalid Duration Format
```
Firebase: videoduration = "invalid_duration_xyz"
              ↓
         Parse as string with colons: NO COLONS
              ↓
         Parse as numeric: NAN
              ↓
         Return 0 (default)
         Duration: 0 ms
```

### Missing Parent Comment
```
Firebase: comments.parentId = "orphan_parent_123"
              ↓
         Check cache: NOT IN CACHE
              ↓
         Query DB: platform_comments where firebase_id = "orphan_parent_123"
              ↓
         NOT FOUND
              ↓
         WARN: Parent comment not found
         parent_id = NULL (becomes top-level)
         Insert comment as standalone
```

---

## Success Metrics Collection

```
BEFORE MIGRATION
├─ Firebase users count
├─ Firebase channels count
├─ Firebase all_videos count
└─ Firebase comments count

DURING MIGRATION (per command)
├─ Processed count (from collection)
├─ Migrated count (successfully inserted)
├─ Skipped count (already exist)
├─ Errors count (failures)
└─ Error details (first N with messages)

AFTER MIGRATION
├─ platform_users final count
├─ platform_channels final count
├─ platform_videos final count
├─ platform_comments final count
├─ Videos with NULL video_url
├─ Orphaned records (FK validation)
└─ Timestamp quality (fixed count)
```

---

## Dependency Validation Chain

```
Start: migrate:users-to-mysql
  │
  └─→ Check: platform_users.count() > 0
      ├─ YES → Proceed to Step 2
      └─ NO  → STOP with error

  migrate:channels-to-mysql
  │
  ├─→ Check: platform_users.count() > 0
  │   ├─ YES → Continue
  │   └─ NO  → STOP with error
  │
  └─→ Check: Users can resolve all channel owners
      ├─ YES → Proceed to Step 3
      └─ NO  → ERROR count reported

  migrate:videos-to-mysql
  │
  ├─→ Check: platform_channels.count() > 0
  │   ├─ YES → Continue
  │   └─ NO  → STOP with error
  │
  └─→ Check: Channels can resolve all video owners
      ├─ YES → Proceed to Step 4
      └─ NO  → ERROR count reported

  migrate:comments-to-mysql
  │
  ├─→ Check: platform_videos.count() > 0
  │   ├─ YES → Continue
  │   └─ NO  → STOP with error
  │
  ├─→ Check: platform_users.count() > 0
  │   ├─ YES → Continue
  │   └─ NO  → STOP with error
  │
  └─→ Pass 1: Top-level comments
      Pass 2: Nested comments with parent resolution

  migrate:video-urls
  │
  └─→ No validation (runs independently)

  firestore:migrate-timestamps
  │
  └─→ No validation (runs independently)
```

