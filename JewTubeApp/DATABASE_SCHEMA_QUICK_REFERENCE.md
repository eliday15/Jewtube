# Database Schema Quick Reference

## Tables Overview

### Core Entity Tables (7)
1. **users** - User accounts and preferences
2. **channels** - Channel information and metadata
3. **videos** - Video content and properties
4. **categories** - Video categories
5. **comments** - Video comments with approval
6. **notifications** - User notifications
7. **reports** - Content moderation reports

### Junction Tables (4)
8. **subscriptions** - User-to-Channel subscriptions
9. **watch_history** - User video watch tracking
10. **video_likes** - User likes/dislikes on videos
11. **comment_likes** - User likes/dislikes on comments

---

## Key Relationships

```
users (1) ─────< (M) channels
users (1) ─────< (M) comments
users (1) ─────< (M) subscriptions
users (1) ─────< (M) watch_history
users (1) ─────< (M) video_likes
users (1) ─────< (M) comment_likes
users (1) ─────< (M) notifications
users (1) ─────< (M) reports

channels (1) ───< (M) videos
channels (1) ───< (M) subscriptions

categories (1) ─< (M) videos

videos (1) ─────< (M) comments
videos (1) ─────< (M) watch_history
videos (1) ─────< (M) video_likes

comments (1) ───< (M) comment_likes
comments (1) ───< (M) comments (self-referencing for replies)
```

---

## Firebase → MySQL Field Mapping

### Users Collection → users Table
```
name              → first_name
lastname          → last_name
profileurl        → photo_url
isadmin           → is_admin
subscribedTo[]    → subscriptions table
recent_watch[]    → watch_history table
```

### Channels Collection → channels Table
```
channelname       → channel_name
profileurl        → profile_url
owner             → owner_id (FK)
subscriberlist[]  → subscriptions table
fakeSubscribers   → fake_subscribers
numberofcounts    → video_count
recentvideoslist[]→ Query videos table
createdAt         → created_at
approvedAt        → approved_at
```

### Videos Collection → videos Table
```
videoTitle        → video_title
videoURL          → video_url
audioURL          → audio_url
thumbNail         → thumbnail_url
channelID         → channel_id (FK)
channelName       → JOIN channels table
channelImage      → JOIN channels table
videoduration     → duration_ms
views             → view_count
uploadTime        → upload_time
category (string) → category_id (FK)
isPublic          → is_public
isMp4             → is_mp4
random            → random_seed
```

### Comments Collection → comments Table
```
videoId           → video_id (FK)
userId            → user_id (FK)
comment           → comment_text
likedBy[]         → comment_likes table
dislikedBy[]      → comment_likes table
commentTime       → comment_time
edited            → is_edited
status            → status (enum)
```

---

## Critical Indexes

### Videos Table (Most Important)
```sql
-- Explore screen queries
INDEX idx_explore_popular (is_public, is_deleted, view_count DESC)
INDEX idx_explore_recent (is_public, is_deleted, upload_time DESC)

-- Channel page queries
INDEX idx_channel_videos (channel_id, is_public, upload_time DESC)

-- Category page queries
INDEX idx_category_videos (category_id, is_public, upload_time DESC)

-- Search queries
FULLTEXT INDEX idx_search (video_title, description)
```

### Subscriptions Table
```sql
-- User's subscription feed
INDEX idx_user_subscriptions (user_id, subscribed_at DESC)
INDEX idx_channel_subscribers (channel_id, subscribed_at DESC)
```

### Watch History Table
```sql
-- User's watch history
INDEX idx_user_history (user_id, watched_at DESC)
```

---

## Common Query Patterns

### 1. Home Feed (Subscribed Channels)
```sql
SELECT v.*, c.channel_name
FROM videos v
JOIN channels c ON v.channel_id = c.id
JOIN subscriptions s ON c.id = s.channel_id
WHERE s.user_id = ?
  AND v.is_public = 1
ORDER BY v.upload_time DESC
LIMIT 50;
```

### 2. Explore Popular
```sql
SELECT v.*, c.channel_name
FROM videos v
JOIN channels c ON v.channel_id = c.id
WHERE v.is_public = 1 
  AND v.is_deleted = 0
ORDER BY v.view_count DESC
LIMIT 50;
```

### 3. Channel Videos
```sql
SELECT v.*
FROM videos v
JOIN channels c ON v.channel_id = c.id
WHERE c.channel_id = ?
  AND v.is_public = 1
ORDER BY v.upload_time DESC;
```

### 4. Check Subscription Status
```sql
SELECT EXISTS(
    SELECT 1 FROM subscriptions s
    JOIN users u ON s.user_id = u.id
    JOIN channels c ON s.channel_id = c.id
    WHERE u.user_id = ? AND c.channel_id = ?
);
```

### 5. Video Comments
```sql
SELECT c.*, u.display_name, u.photo_url
FROM comments c
JOIN users u ON c.user_id = u.id
JOIN videos v ON c.video_id = v.id
WHERE v.video_id = ?
  AND c.status = 'approved'
ORDER BY c.comment_time DESC;
```

---

## Migration Steps Summary

### Phase 1: Schema Creation
1. Create all tables in dependency order
2. Create all indexes
3. Create triggers for auto-updates

### Phase 2: Data Migration
1. Migrate users
2. Migrate channels
3. Migrate categories
4. Migrate videos
5. Migrate comments
6. Migrate subscriptions (from arrays)
7. Migrate watch_history (from arrays)
8. Migrate likes (from arrays)

### Phase 3: Validation
1. Update cached counts
2. Verify row counts
3. Test sample queries
4. Performance testing

---

## Cascade Rules Quick Reference

| Action | Behavior |
|--------|----------|
| Delete User | CASCADE delete channels, comments, subscriptions, watch history |
| Delete Channel | CASCADE delete videos, subscriptions |
| Delete Video | CASCADE delete comments, watch history, likes |
| Delete Comment | CASCADE delete comment likes |
| Delete Category | SET NULL on videos (keep videos) |

---

## Performance Tips

1. **Use Composite Indexes**: For multi-column WHERE/ORDER BY
2. **Avoid SELECT ***: Only select needed columns
3. **Use LIMIT**: Paginate large result sets
4. **Cache Counts**: Store subscriber_count, view_count in tables
5. **Use Read Replicas**: For high-traffic read queries
6. **Partition Large Tables**: watch_history by date
7. **Analyze Queries**: Use EXPLAIN regularly

---

## Data Types Summary

| MySQL Type | Use For | Example |
|------------|---------|---------|
| BIGINT UNSIGNED | Primary/Foreign Keys | id, user_id, channel_id |
| VARCHAR(255) | Short text | email, names, URLs |
| TEXT | Long text | descriptions, comments |
| BOOLEAN | True/false flags | is_public, is_verified |
| TIMESTAMP | Date/time | created_at, updated_at |
| INT | Counts, durations | view_count, duration_ms |
| ENUM | Fixed options | status, like_type |
| JSON | Complex data | rejection_reasons |

---

## Critical Foreign Keys

```sql
-- Users to Channels (Channel Owner)
channels.owner_id → users.id

-- Channels to Videos
videos.channel_id → channels.id

-- Categories to Videos
videos.category_id → categories.id

-- Users/Channels to Subscriptions
subscriptions.user_id → users.id
subscriptions.channel_id → channels.id

-- Videos to Comments
comments.video_id → videos.id
comments.user_id → users.id

-- Comments to Likes
comment_likes.comment_id → comments.id
comment_likes.user_id → users.id
```

---

## Normalization Benefits

✅ **Eliminates Redundancy**: No duplicate channel names in videos
✅ **Data Integrity**: Foreign keys prevent orphaned records
✅ **Easy Updates**: Change channel name once, reflects everywhere
✅ **Consistent Relationships**: Clear parent-child relationships
✅ **Better Queries**: JOINs are optimized with proper indexes
✅ **Scalability**: Normalized structure scales better

---

## Array Field Conversions

| Firebase Array Field | MySQL Solution |
|---------------------|----------------|
| `users.subscribedTo[]` | `subscriptions` junction table |
| `users.likedVideos[]` | `video_likes` junction table |
| `users.recent_watch_videos[]` | `watch_history` table |
| `channels.subscriberlist[]` | `subscriptions` junction table |
| `comments.likedBy[]` | `comment_likes` junction table |
| `comments.dislikedBy[]` | `comment_likes` junction table |

Each array element becomes a separate row in a junction table with proper foreign keys.

---

## Testing Checklist

- [ ] Row counts match Firebase
- [ ] All foreign keys valid
- [ ] Sample queries return correct results
- [ ] Query performance acceptable
- [ ] Triggers fire correctly
- [ ] Cascade deletes work properly
- [ ] Indexes being used (check EXPLAIN)
- [ ] No orphaned records
- [ ] Cached counts accurate

---

**See DATABASE_NORMALIZED_SCHEMA_DESIGN.md for complete details**
