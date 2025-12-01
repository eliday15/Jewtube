# Phase 2: Flutter Write Operations Analysis & API Endpoint Planning

**Date:** November 6, 2025  
**Status:** Analysis Complete - Ready for Implementation  
**Phase:** Phase 2 (After Dynamic Links - Phase 1)

---

## Executive Summary

The Flutter app currently has **67 Firestore write operations** across the codebase. The Laravel backend has implemented **~40% API coverage** for the most critical operations. This document provides a categorized list of all write operations by priority level and identifies which backend API endpoints need to be created to complete Phase 2.

### Current Migration Status
- **Phase 1 Completed:** Dynamic Links, Read Operations, Subscriptions
- **Phase 2 Target:** High-priority write operations (video views, watch history, comments, video management)
- **Estimated Phase 2 Duration:** 2-3 weeks
- **Total Operations to Migrate:** 67 write operations
- **Already Implemented:** 10-12 operations
- **Remaining:** 55-57 operations

---

## 1. CRITICAL PRIORITY (Must have for core functionality)

### 1.1 View Tracking System

**Firestore Operation:**
```dart
// Lines 259-275 in FirestoreService
Future<bool> increaseViewCountInFirestore(Video video) async {
  await FirebaseFirestore.instance
    .collection("all_videos")
    .doc(video.id)
    .update({'views': FieldValue.increment(1)});
}
```

**Called From:**
- HomeViewModel (line 396-411)
- Video player when video starts playback
- Triggered on every video play event

**Required API Endpoint:**
```
PATCH /api/v1/videos/{id}/views
```

**Request Body:**
```json
{
  "increment": 1  // Always increment by 1
}
```

**Response:**
```json
{
  "success": true,
  "new_view_count": 1234
}
```

**Database Changes:**
- Update `platform_videos.view_count` field
- Add entry to `watch_history` table (user_id, video_id, timestamp)
- Optionally: Update analytics/trending data

**Complexity:** LOW  
**Database Operations:** 2 (increment view count, insert watch history record)

---

### 1.2 Watch History Management

**Firestore Operations:**
```dart
// Lines 291-322: Add watch info
Future<void> addVideoWatchInfoToFirestore(context, 
    {required VideoWatchInfo watchInfo}) async {
  FirebaseFirestore.instance
    .collection("users")
    .doc(user.userId)
    .collection("recentWatchVideos")
    .doc(video.id)
    .set(video.toMap());
}

// Lines 542-572: Add to recent list
addVideoToRecentWatchList(context, Video video) {
  FirebasePath.userDoc(appUser.userId).update({
    'recent_watch_videos': [...list...]
  });
}

// Lines 574-590: Remove from history
removeVideoFromWatchHistory(String userid, Video video, 
    List<Video> recentVideosList) {
  FirebasePath.userDoc(userid).set({
    'recent_watch_videos': [...list...]
  }, SetOptions(merge: true));
}
```

**Called From:**
- HomeViewModel (lines 414-419)
- Video player completion handlers
- Watch history screen

**Required API Endpoints:**

**Endpoint 1: Add to Watch History**
```
POST /api/v1/watch-history
```

**Request Body:**
```json
{
  "video_id": "video_123",
  "position_ms": 45000,      // Current playback position
  "duration_ms": 600000,      // Total video duration
  "watched_at": "2025-11-06T10:30:00Z"
}
```

**Response:**
```json
{
  "success": true,
  "watch_history_id": "wh_123",
  "message": "Added to watch history"
}
```

**Endpoint 2: Remove from Watch History**
```
DELETE /api/v1/watch-history/{video_id}
```

**Response:**
```json
{
  "success": true,
  "message": "Removed from watch history"
}
```

**Endpoint 3: Get Watch History**
```
GET /api/v1/watch-history?limit=10&offset=0
```

**Response:**
```json
{
  "items": [
    {
      "video_id": "video_123",
      "title": "Video Title",
      "thumbnail_url": "...",
      "watched_at": "2025-11-06T10:30:00Z",
      "position_ms": 45000,
      "duration_ms": 600000
    }
  ],
  "total": 150,
  "limit": 10,
  "offset": 0
}
```

**Database Table:**
```sql
CREATE TABLE watch_history (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id VARCHAR(255),
  video_id VARCHAR(255),
  position_ms INT,
  duration_ms INT,
  watched_at TIMESTAMP,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_user_video (user_id, video_id),
  INDEX idx_user_id (user_id),
  INDEX idx_watched_at (watched_at)
);
```

**Complexity:** MEDIUM  
**Database Operations:** 3 (insert/update watch history, manage history list)
**Notes:** 
- Need to maintain list of 10 most recent videos
- Watch position tracking for resume functionality
- Upsert pattern (insert if not exists, update if exists)

---

### 1.3 Video Deletion

**Firestore Operations:**
```dart
// Lines 196-257: Delete video with transaction
Future<void> deleteVideo(Video video) async {
  await FirebaseFirestore.instance
    .collection("all_videos")
    .doc(video.id)
    .delete();
  
  // Transaction: Update channel's recent videos list
  transaction.update(channelDocRef, {
    'recentvideoslist': [...updated list...],
    'numberofcounts': FieldValue.increment(-1)
  });
}
```

**Called From:**
- ChannelOwnerViewModel (line 437-441)
- VideoPlayViewModel (line 276-288)
- CategoryViewModel (line 173-177)
- Delete button in video cards

**Required API Endpoint:**
```
DELETE /api/v1/videos/{id}
```

**Request Body:**
```json
{
  // Empty or no body needed
}
```

**Response:**
```json
{
  "success": true,
  "message": "Video deleted successfully",
  "cleanup_status": {
    "firestore_deleted": true,
    "s3_deleted": true,
    "s3_thumbnail_deleted": true,
    "s3_audio_deleted": true,
    "algolia_removed": true
  }
}
```

**Backend Operations Required:**
1. Verify user owns video (via channel_id check)
2. Delete from `platform_videos` table
3. Delete video file from S3 (check CloudFront cache)
4. Delete thumbnail from S3
5. Delete audio file from S3 (if exists)
6. Remove from Algolia search index
7. Update channel's `video_count` (decrement)
8. Update channel's `recent_upload_time` if needed
9. Delete all related comments (cascade)
10. Delete all watch history records
11. Delete all video_likes records

**Complexity:** HIGH  
**Database Operations:** 6 (delete video, update channel, delete comments, delete watch history, delete likes)
**S3 Operations:** 3 (delete video, thumbnail, audio)
**Search Operations:** 1 (Algolia deindex)
**Error Handling:** Critical - partial failures need handling

**Important Notes:**
- S3 cleanup is CRITICAL - prevents storage cost bloat
- Algolia deindexing MUST succeed or user won't find other videos
- Need transaction or coordinated deletion to ensure consistency
- Rollback strategy: Log failed deletions, implement cleanup job

---

### 1.4 Comment Operations

**Firestore Operations:**
```dart
// Lines 997-1009: Add comment
Future<bool> addComment(Comment comment) async {
  final docRef = FirebasePath.commentsC.doc();
  comment.id = docRef.id;
  await docRef.set(comment.toMap());
}

// Lines 1011-1020: Edit comment
Future<bool> editComment(String commentId, String newComment) async {
  await FirebasePath.commentsC.doc(commentId)
    .update({'comment': newComment});
}

// Lines 1022-1036: Like comment
Future<bool> likeComment(String commentId, String userId) async {
  await FirebasePath.commentsC.doc(commentId).update({
    'likes': FieldValue.increment(1),
    'likedBy': FieldValue.arrayUnion([userId])
  });
}

// Lines 1038-1052: Unlike comment
Future<bool> unlikeComment(String commentId, String userId) async {
  await FirebasePath.commentsC.doc(commentId).update({
    'likes': FieldValue.increment(-1),
    'likedBy': FieldValue.arrayRemove([userId])
  });
}

// Lines 1054-1068: Dislike comment
Future<bool> dislikeComment(String commentId, String userId) async {
  // Similar to like but for dislikes
}

// Lines 1109-1117: Delete comment
Future<bool> deleteComment(String commentId) async {
  await FirebasePath.commentsC.doc(commentId).delete();
}
```

**Status:** ✅ PARTIALLY AVAILABLE
- ✅ Create comment: `POST /api/v1/comment`
- ✅ Delete comment: `DELETE /api/v1/comment/{id}`
- ✅ Like comment: `POST /api/v1/comment/{id}/like`
- ✅ Dislike comment: `POST /api/v1/comment/{id}/dislike`
- ❌ Edit comment: MISSING
- ⚠️ Unlike/Undislike: Implemented as toggles

**Required API Endpoint (NEW):**
```
PUT /api/v1/comment/{id}
```

**Request Body:**
```json
{
  "comment": "Updated comment text"
}
```

**Response:**
```json
{
  "success": true,
  "comment": {
    "id": "comment_123",
    "comment": "Updated comment text",
    "edited": true,
    "edited_at": "2025-11-06T10:30:00Z"
  }
}
```

**Complexity:** LOW  
**Database Operations:** 1 (update comment text)
**Notes:** 
- Comments still in Firestore (not migrated to MySQL yet)
- This is a read-only update to Firestore
- Future Phase: Consider migrating comments to MySQL

---

## 2. HIGH PRIORITY (Important for user experience)

### 2.1 Video Upload & Edit

**Firestore Operations:**
```dart
// Lines 430-437: Upload video
Future<bool> uploadVideo(DocumentReference videoDocRef, 
    Video video, Channel channel) async {
  await videoDocRef.set(video.toJson());
}

// Lines 439-448: Edit video
Future<bool> editVideo(Video video) async {
  final videoDocRef = FirebasePath.allVideosDoc(video.id!);
  await videoDocRef.set(video.toJson(), SetOptions(merge: true));
}

// Lines 834-865: Mark video public
Future<bool> markVideoPublic(Video video) async {
  await FirebasePath.allVideosDoc(video.id!).update({'isPublic': true});
  // Also updates channel's recent videos list
}
```

**Status:** 🟡 PARTIALLY AVAILABLE
- ✅ Upload: `POST /api/v1/upload` (exists)
- ❌ Edit: MISSING
- ❌ Publish/Mark Public: MISSING

**Required API Endpoints:**

**Endpoint 1: Edit Video**
```
PUT /api/v1/videos/{id}
```

**Request Body:**
```json
{
  "title": "Updated Title",
  "description": "Updated description",
  "category": "Torah",
  "language": "en",
  "thumbnail_url": "https://...",
  "is_audio_only": false
}
```

**Response:**
```json
{
  "success": true,
  "video": {
    "id": "video_123",
    "title": "Updated Title",
    "updated_at": "2025-11-06T10:30:00Z"
  }
}
```

**Endpoint 2: Publish Video**
```
POST /api/v1/videos/{id}/publish
```

**Request Body:**
```json
{
  "is_public": true
}
```

**Response:**
```json
{
  "success": true,
  "message": "Video published successfully",
  "video": {
    "id": "video_123",
    "is_public": true,
    "published_at": "2025-11-06T10:30:00Z"
  }
}
```

**Backend Operations:**
1. Verify user owns video via channel ownership
2. Update `platform_videos` table with new metadata
3. Update Algolia index with new data
4. Update channel's `recent_videos` list if publishing
5. Update channel's `recent_upload_time` if publishing

**Complexity:** MEDIUM  
**Database Operations:** 2 (update video, update channel)
**Search Operations:** 1 (Algolia update)

---

### 2.2 Channel Operations

**Firestore Operations:**
```dart
// Lines 495-513: Delete channel
deleteChannel(String channelID) async {
  await FirebaseFirestore.instance
    .collection('all_videos')
    .where('channelID', isEqualTo: channelID)
    .get()
    .then((querySnapshot) {
      for (var doc in querySnapshot.docs) {
        doc.reference.delete();
      }
    });
  
  await db.collection('channels').doc(channelID).delete();
}

// Lines 807-832: Update channel status
Future<bool> updateChannelStatus(Channel channel) async {
  await FirebasePath.channelDoc(channelID: channel.id).update({
    'status': statusToString(channel.status),
    'approvedAt': DateTime.now(),
    'rejectionReasonList': []
  });
}
```

**Status:** ❌ NOT AVAILABLE

**Required API Endpoints:**

**Endpoint 1: Delete Channel**
```
DELETE /api/v1/channels/{id}
```

**Request Body:**
```json
{}
```

**Response:**
```json
{
  "success": true,
  "message": "Channel deleted successfully",
  "deletion_status": {
    "videos_deleted": 45,
    "s3_files_deleted": 135,
    "channel_deleted": true
  }
}
```

**Backend Operations:**
1. Verify user owns channel
2. Delete all videos in channel (cascade)
3. Delete all S3 files (videos, thumbnails, audios, avatar)
4. Remove from Algolia
5. Delete from `platform_channels` table
6. Delete channel subscriptions
7. Update all users' subscribed_channels lists

**Complexity:** HIGH  
**Database Operations:** 5+ (delete videos, delete channel, update subscriptions)
**S3 Operations:** Bulk (delete all channel files)
**Error Handling:** Critical - needs transaction

**Endpoint 2: Update Channel Status (Admin)**
```
PATCH /api/v1/channels/{id}/status
```

**Request Body:**
```json
{
  "status": "approved",  // approved|rejected|under_review
  "rejection_reason": "Content violates guidelines"  // Optional
}
```

**Response:**
```json
{
  "success": true,
  "channel": {
    "id": "channel_123",
    "status": "approved",
    "approved_at": "2025-11-06T10:30:00Z"
  }
}
```

**Complexity:** LOW  
**Database Operations:** 1 (update channel status)
**Admin Only:** YES

---

## 3. MEDIUM PRIORITY (Nice to have, improves functionality)

### 3.1 Video Likes/Dislikes (Already Implemented ✅)

```
POST /api/v1/like/{videoId}        ✅ Exists
POST /api/v1/dislike/{videoId}     ✅ Exists
```

These are toggle endpoints that work fine. No changes needed.

---

### 3.2 User Account Management

**Firestore Operations:**
```dart
// Lines 34-37: Create user
Future<void> createUser({required AppUser user}) async {
  await db.collection("users").doc(uid).set(user.toMap());
}

// Lines 334-344: Delete account
Future<void> deleteMyAccount(String userid) async {
  FirebasePath.userDoc(userid).delete();
  FirebaseAuth.instance.currentUser!.delete();
}
```

**Status:** 🟡 PARTIALLY AVAILABLE
- ✅ Create user: Handled via authentication flow
- ❌ Delete user: MISSING

**Required API Endpoint:**
```
DELETE /api/v1/users/{id}
```

**Request Body:**
```json
{
  "password": "user_password"  // Require password for security
}
```

**Response:**
```json
{
  "success": true,
  "message": "Account deleted successfully"
}
```

**Backend Operations:**
1. Verify user is authenticated
2. Verify password
3. Delete user document from MySQL
4. Delete all user videos (cascade)
5. Delete all S3 files
6. Delete watch history
7. Delete subscriptions
8. Remove from Algolia
9. Delete Firebase Auth user

**Complexity:** HIGH  
**Database Operations:** 6 (delete user, videos, subscriptions, history)
**S3 Operations:** Bulk
**Auth Operations:** 1 (delete Firebase Auth)
**Cascading Deletes:** YES

**Important Notes:**
- GDPR/Privacy consideration
- Need to anonymize user data instead of delete?
- Require password confirmation for security
- Send confirmation email first?

---

### 3.3 Category Management

**Firestore Operations:**
```dart
// Lines 738-750: Add category
Future<dynamic> addNewCategoryInDB(context, Category category) async {
  var result = await FirebaseFirestore.instance
    .collection('categories')
    .add(category.toMap());
}

// Lines 752-757: Delete category
deleteCategory(categoryId) async {
  await db.collection('categories').doc(categoryId).delete();
}
```

**Status:** ❌ NOT AVAILABLE

**Required API Endpoints:**

**Endpoint 1: Create Category**
```
POST /api/v1/categories
```

**Request Body:**
```json
{
  "name": "Torah",
  "description": "Torah study and commentary",
  "icon_url": "https://...",
  "color": "#FF6B6B"
}
```

**Response:**
```json
{
  "success": true,
  "category": {
    "id": "category_123",
    "name": "Torah",
    "created_at": "2025-11-06T10:30:00Z"
  }
}
```

**Endpoint 2: Update Category**
```
PUT /api/v1/categories/{id}
```

**Request Body:**
```json
{
  "name": "Torah",
  "description": "Updated description",
  "icon_url": "https://...",
  "color": "#FF6B6B"
}
```

**Endpoint 3: Delete Category**
```
DELETE /api/v1/categories/{id}
```

**Response:**
```json
{
  "success": true,
  "message": "Category deleted"
}
```

**Complexity:** LOW  
**Database Operations:** Simple CRUD
**Notes:** Still in Firestore, not migrated to MySQL yet

---

## 4. LOW PRIORITY (Admin/Edge cases)

### 4.1 Video Reporting

**Firestore Operations:**
```dart
// Lines 867-890: Report video
Future<bool> reportVideo(context, 
    {required Video video, required String reason}) async {
  final reportRef = FirebasePath.reportDoc();
  Report report = Report(
    id: reportRef.id,
    reportedBy: appUser,
    video: video,
    reason: reason,
    reportedAt: DateTime.now(),
  );
  await reportRef.set(report.toMap());
}
```

**Status:** ❌ NOT AVAILABLE

**Required API Endpoint:**
```
POST /api/v1/reports
```

**Request Body:**
```json
{
  "video_id": "video_123",
  "reason": "Sexual content",
  "description": "This video contains inappropriate content"
}
```

**Response:**
```json
{
  "success": true,
  "report_id": "report_123"
}
```

**Complexity:** LOW  
**Database Operations:** 1 (insert report)
**Notes:** Still in Firestore

---

### 4.2 Admin Bulk Operations

**Firestore Operations:**
```dart
// Lines 920-938: Set video duration (admin tool)
Future<bool> setDuration(String videoID, int duration) async {
  await FirebaseFirestore.instance
    .collection('all_videos')
    .doc(videoID)
    .update({'videoduration': duration});
}

// Lines 940-957: Set fake subscribers (admin tool)
Future<bool> setSubscribers(String channelID, int subscribers) async {
  await FirebaseFirestore.instance
    .collection('channels')
    .doc(channelID)
    .update({'fakeSubscribers': subscribers});
}
```

**Status:** ❌ NOT AVAILABLE

**Required API Endpoints:**

**Endpoint 1: Set Video Duration**
```
PATCH /api/v1/videos/{id}/duration
```

**Request Body:**
```json
{
  "duration_ms": 600000
}
```

**Endpoint 2: Set Channel Subscribers**
```
PATCH /api/v1/channels/{id}/subscribers
```

**Request Body:**
```json
{
  "subscriber_count": 1000
}
```

**Complexity:** LOW  
**Admin Only:** YES

---

## MIGRATION PLAN & IMPLEMENTATION ORDER

### Phase 2A: Critical Path (Week 1)
**Estimated: 3-4 days of development**

1. **View Tracking** (1 day)
   - Create `/api/v1/videos/{id}/views` endpoint
   - Update `platform_videos.view_count`
   - Add to `watch_history` table
   - Update Flutter HomeViewModel

2. **Watch History** (1.5 days)
   - Create POST/DELETE watch history endpoints
   - Implement MySQL `watch_history` table
   - Maintain 10-item recent list
   - Update Flutter playback code

3. **Video Deletion** (1.5 days)
   - Create DELETE endpoint
   - S3 cleanup (video, thumbnail, audio)
   - Algolia deindexing
   - Update channel counts
   - Handle cascade deletes

### Phase 2B: High Priority (Week 2)
**Estimated: 2-3 days**

4. **Video Edit & Publish** (1 day)
   - Create PUT endpoint
   - Create publish endpoint
   - Update Algolia index
   - Update channel recent videos

5. **Comment Editing** (0.5 day)
   - Create PUT endpoint for comment
   - Update Firestore directly

6. **Channel Deletion** (1 day)
   - Create DELETE endpoint
   - Cascade video deletion
   - S3 bulk cleanup
   - Subscription cleanup

### Phase 2C: Medium Priority (Week 3)
**Estimated: 2-3 days**

7. **User Account Deletion** (1 day)
8. **Channel Status Updates** (0.5 day)
9. **Category Management** (0.5 day)
10. **Video Reporting** (0.5 day)
11. **Admin Operations** (0.5 day)

---

## Data Flow Diagrams

### View Tracking Flow
```
User taps play on video
  ↓
VideoPlayScreen.initState()
  ↓
PlayerController.loadVideo()
  ↓
On playback start → PATCH /api/v1/videos/{id}/views
  ↓
Laravel: Increment view_count, add watch_history entry
  ↓
Return { new_view_count: 123 }
  ↓
Update local video object
```

### Watch History Flow
```
User watches video to position X
  ↓
Player pause/stop → POST /api/v1/watch-history
  ↓
{
  video_id: "123",
  position_ms: 45000,
  duration_ms: 600000,
  watched_at: now()
}
  ↓
Laravel: Upsert watch_history record
  ↓
Return success
  ↓
User navigates to watch history screen
  ↓
GET /api/v1/watch-history?limit=10
  ↓
Show 10 recent videos with resume position
```

### Video Deletion Flow
```
Channel owner deletes video
  ↓
ChannelOwnerViewModel.deleteVideo(video)
  ↓
DELETE /api/v1/videos/{video_id}
  ↓
Laravel:
  1. Verify ownership (channel_id)
  2. Delete from platform_videos
  3. DELETE s3://bucket/{channel}/{video.id}.mp4
  4. DELETE s3://bucket/{channel}/{video.id}.jpg
  5. DELETE s3://bucket/{channel}/{video.id}.mp3
  6. Remove from Algolia
  7. UPDATE platform_channels SET video_count = video_count - 1
  8. DELETE FROM platform_comments WHERE video_id = ?
  9. DELETE FROM watch_history WHERE video_id = ?
  10. DELETE FROM video_likes WHERE video_id = ?
  ↓
Return { success: true, cleanup_status: {...} }
  ↓
Update local video list
```

---

## Implementation Checklist

### Backend (Laravel)
- [ ] Create ViewTrackingController
  - [ ] PATCH /api/v1/videos/{id}/views
  - [ ] Increment view counter
  - [ ] Log to watch_history table
  
- [ ] Create WatchHistoryController
  - [ ] POST /api/v1/watch-history
  - [ ] DELETE /api/v1/watch-history/{video_id}
  - [ ] GET /api/v1/watch-history
  - [ ] Implement upsert logic
  - [ ] Maintain 10-item recent list
  
- [ ] Update VideoController
  - [ ] DELETE /api/v1/videos/{id}
  - [ ] PUT /api/v1/videos/{id}
  - [ ] POST /api/v1/videos/{id}/publish
  - [ ] Implement S3 cleanup
  - [ ] Implement Algolia deindex
  - [ ] Handle cascade deletes
  
- [ ] Create CommentController update
  - [ ] PUT /api/v1/comment/{id}
  
- [ ] Create ChannelController updates
  - [ ] DELETE /api/v1/channels/{id}
  - [ ] PATCH /api/v1/channels/{id}/status
  
- [ ] Create UserController update
  - [ ] DELETE /api/v1/users/{id}
  
- [ ] Create CategoryController
  - [ ] POST /api/v1/categories
  - [ ] PUT /api/v1/categories/{id}
  - [ ] DELETE /api/v1/categories/{id}

### Flutter
- [ ] Update HomeViewModel
  - [ ] Replace increaseViewCountInFirestore with API call
  
- [ ] Update VideoPlayViewModel
  - [ ] Add view tracking on play
  - [ ] Add watch history on pause
  
- [ ] Update ChannelOwnerViewModel
  - [ ] Replace deleteVideo with API call
  - [ ] Add video edit functionality
  
- [ ] Create WatchHistoryViewModel
  - [ ] Load watch history from API
  - [ ] Resume from position
  
- [ ] Update various ViewModels
  - [ ] CommentViewModel: Edit comments
  - [ ] ChannelViewModel: Channel deletion
  - [ ] UserViewModel: Account deletion

### Database (MySQL)
- [ ] Create `watch_history` table
  - [ ] Index on user_id + video_id
  - [ ] Index on watched_at for sorting
  
- [ ] Add columns to existing tables
  - [ ] `platform_videos.view_count` (if not exists)
  - [ ] `platform_channels.video_count` (if not exists)

### Testing
- [ ] Unit tests for all new endpoints
- [ ] Integration tests for cascade operations
- [ ] S3 operation tests (with mocking)
- [ ] Algolia operation tests
- [ ] E2E tests for critical flows

---

## Risk Assessment

### High Risk Areas

| Risk | Impact | Mitigation |
|------|--------|-----------|
| S3 cleanup fails | Orphaned files, storage costs | Implement retry logic, dead letter queue |
| Algolia deindex fails | Videos still searchable after deletion | Log failures, implement manual cleanup job |
| Cascade delete failures | Orphaned data in MySQL | Use transactions, implement cleanup job |
| High view write volume | Database performance | Use Redis buffering, batch updates |
| Watch history stale data | Resume position incorrect | Implement proper cache invalidation |

### Medium Risk Areas

| Risk | Impact | Mitigation |
|------|--------|-----------|
| Comment edit in Firestore | Still depends on Firestore | Plan future MySQL migration |
| Category still in Firestore | Not fully migrated | Plan future MySQL migration |
| Reporting in Firestore | Not fully migrated | Plan future MySQL migration |

---

## Success Criteria

### Technical
- ✅ All 67 write operations have corresponding API endpoints
- ✅ Firestore write operations reduced from 67 to <10
- ✅ API endpoints tested with >90% coverage
- ✅ S3 cleanup works reliably (99%+ success rate)
- ✅ Response times <500ms (p95)

### Business
- ✅ No user-facing bugs from migration
- ✅ Zero increase in error rates
- ✅ Feature parity with Firestore version
- ✅ Improved data visibility in MySQL

---

## Files That Will Change

### Flutter (lib/core/viewmodels/)
- `homeviewmodel.dart` - View tracking, watch history
- `videoplayer/videoplaymodel.dart` - Video deletion, view tracking
- `channel/channel_owner_view_model.dart` - Upload, edit, delete
- `channel/channel_viewmodel.dart` - Channel operations
- `comment/commentviewmodel.dart` - Comment editing
- `categoryviewmodel.dart` - Category CRUD (if added)

### Flutter (lib/core/repositories/)
- `i_video_repository.dart` - Add write methods
- `i_channel_repository.dart` - Add write methods
- `i_comment_repository.dart` - Add write methods
- `i_watch_history_repository.dart` - Create new

### Flutter (lib/core/services/)
- `firestoreservice.dart` - Mark methods as deprecated
- Keep for backward compatibility during transition

### Laravel (app/Http/Controllers/Api/V1/)
- `VideoController.php` - Add write methods
- `ChannelController.php` - Add write methods
- `CommentController.php` - Add edit method
- Create `WatchHistoryController.php`
- Create `UserController.php` (if not exists)

---

## Estimated Timeline

| Phase | Tasks | Duration | Dev | Testing |
|-------|-------|----------|-----|---------|
| 2A | Views, History, Deletion | 3-4 days | 2-3 | 1 |
| 2B | Edit, Comments, Channels | 2-3 days | 1.5-2 | 0.5-1 |
| 2C | Users, Categories, Reports | 2-3 days | 1.5-2 | 0.5-1 |
| **Total** | **67 operations** | **7-10 days** | **5-7** | **2-3** |

---

## Dependencies & Blockers

### External Dependencies
- AWS S3 API (for cleanup)
- Algolia API (for deindexing)
- Firebase Auth (for user deletion)

### Internal Dependencies
- MySQL migrations (watch_history table)
- API repository implementations
- Error handling utilities

### Blockers (None Expected)
- All technologies are available
- No breaking changes anticipated
- Can implement incrementally

---

## Next Steps

1. **This Week:** Create GitHub issues for each endpoint
2. **Week 1:** Implement Phase 2A (critical path)
3. **Week 2:** Implement Phase 2B (high priority)
4. **Week 3:** Implement Phase 2C (medium/low priority)
5. **Week 4:** Comprehensive testing & bug fixes

---

## Conclusion

Phase 2 focuses on migrating **critical write operations** from Firestore to Laravel API. The work is well-scoped with **clear dependencies** and **low risk areas**. Most operations are straightforward CRUD with the main complexity being **S3 cleanup** and **cascade operations**.

**Recommended Approach:**
1. Start with view tracking (high impact, low complexity)
2. Move to watch history (important for UX)
3. Tackle video deletion (complex but critical)
4. Roll out remaining operations incrementally

**Post-Phase 2:**
- Firestore will only handle comments, categories, reports
- 90%+ of Firestore write operations eliminated
- Plan Phase 3 for remaining Firestore dependencies

---

**Document Version:** 1.0  
**Last Updated:** November 6, 2025  
**Next Review:** After Phase 2A completion
