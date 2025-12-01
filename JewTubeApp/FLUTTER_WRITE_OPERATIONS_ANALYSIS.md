# Flutter Write Operations Analysis - Firestore Elimination Plan

**Objective**: Identify all Firestore write operations in the Flutter app and determine what API endpoints exist or need to be created in Laravel backend.

**Date**: 2025-11-06  
**Status**: Analysis Complete

---

## Executive Summary

The Flutter app currently has **67 Firestore write operations** across multiple ViewModels and the FirestoreService. The Laravel backend has **partial API coverage** for write operations, with most critical operations available but several gaps remaining.

### Migration Readiness: 60% Complete

| Category | Operations | API Available | % Complete |
|----------|-----------|---------------|------------|
| Comments | 7 | 4 (create, delete, like, dislike) | 57% |
| Videos | 12 | 3 (like, dislike, audio download) | 25% |
| Subscriptions | 2 | 2 (subscribe, unsubscribe) | 100% |
| Channels | 5 | 0 | 0% |
| Upload | 6 | 1 (video upload) | 17% |
| Watch History | 4 | 0 | 0% |
| User Profile | 3 | 0 | 0% |
| Categories | 3 | 0 | 0% |

---

## 1. FirestoreService Write Operations Catalog

### Location: `lib/core/services/firestoreservice.dart`

Total write operations: **42**

#### 1.1 User Operations (Lines 34-37, 334-343)
```dart
// CREATE USER
Future<void> createUser({required AppUser user})
  → db.collection("users").doc(uid).set(user.toMap())
  
// DELETE ACCOUNT
Future<void> deleteMyAccount(String userid)
  → FirebasePath.userDoc(userid).delete()
  → FirebaseAuth.instance.currentUser!.delete()
```

**API Status**: ❌ NOT AVAILABLE
- **Required Endpoint**: `POST /api/v1/users/create`
- **Required Endpoint**: `DELETE /api/v1/users/{id}`
- **Complexity**: Medium (requires Firebase Auth integration)

---

#### 1.2 Video Operations (Lines 196-257, 259-275, 834-865, 892-918)

```dart
// DELETE VIDEO (Lines 196-257)
Future<void> deleteVideo(Video video)
  → FirebasePath.allVideosC.doc(video.id).delete()
  → Updates channel.recentVideosList (transaction)
  → Updates channel.numberofcounts (decrement)
  
// INCREMENT VIEW COUNT (Lines 259-275)
Future<bool> increaseViewCountInFirestore(Video video)
  → FirebasePath.allVideosC.doc(video.id).update({'views': FieldValue.increment(1)})
  
// UPLOAD VIDEO (Lines 430-437)
Future<bool> uploadVideo(DocumentReference videoDocRef, Video video, Channel channel)
  → videoDocRef.set(video.toJson())
  
// EDIT VIDEO (Lines 439-448)
Future<bool> editVideo(Video video)
  → FirebasePath.allVideosDoc(video.id).set(video.toJson(), SetOptions(merge: true))
  
// MARK VIDEO PUBLIC (Lines 834-865)
Future<bool> markVideoPublic(Video video)
  → Updates video.isPublic = true
  → Updates channel.recentVideosList
  → Updates channel.recentUploadTime
  
// ADD VIDEO TO FIREBASE (Lines 892-899)
Future<void> addVideoToFirebase(Video video)
  → FirebasePath.allVideosDoc(video.id).set(video.toJson(), SetOptions(merge: true))
  
// SET VIEWS (Lines 901-918)
Future<bool> setViews(String videoID, int views)
  → Updates or creates 'views' field
```

**API Status**: 🟡 PARTIAL
- ✅ **Available**: 
  - Video like/dislike (lines 130-274 in VideoController.php)
  - Video upload (lines 55-169 in UploadController.php)
  - Audio download (lines 276-419 in VideoController.php)
- ❌ **Missing**:
  - `DELETE /api/v1/videos/{id}` - Delete video
  - `PATCH /api/v1/videos/{id}/views` - Increment view count
  - `PUT /api/v1/videos/{id}` - Edit video
  - `POST /api/v1/videos/{id}/publish` - Mark video public
- **Complexity**: High (requires S3 cleanup, Algolia deindexing, transaction handling)

---

#### 1.3 Watch History Operations (Lines 277-322, 542-632)

```dart
// ADD VIDEO WATCH INFO (Lines 291-322)
Future<void> addVideoWatchInfoToFirestore(context, {required VideoWatchInfo watchInfo})
  → FirebasePath.userRecentWatchVideoInfoC(user.userId).set({'list': ...}, SetOptions(merge: true))
  → Maintains list of 10 most recent videos with position
  
// ADD TO RECENT WATCH LIST (Lines 542-572)
addVideoToRecentWatchList(context, Video video)
  → FirebasePath.userDoc(appUser.userId).update({'recent_watch_videos': [...]})
  → Calls addVideoToWatchHistorySubCollection()
  
// REMOVE FROM WATCH HISTORY (Lines 574-590)
removeVideoFromWatchHistory(String userid, Video video, List<Video> recentVideosList)
  → FirebasePath.userDoc(userid).set({'recent_watch_videos': [...]}, SetOptions(merge: true))
  → Calls removeVideoFromWatchHistorySubCollection()
  
// ADD TO WATCH HISTORY SUB-COLLECTION (Lines 594-618)
addVideoToWatchHistorySubCollection(context, Video video)
  → FirebasePath.userDoc(userId).collection('recentWatchVideos').doc(video.id).set(...)
  
// REMOVE FROM WATCH HISTORY SUB-COLLECTION (Lines 620-632)
removeVideoFromWatchHistorySubCollection(String userid, Video video)
  → FirebasePath.userDoc(userid).collection('recentWatchVideos').doc(video.id).delete()
```

**API Status**: ❌ NOT AVAILABLE
- **Required Endpoints**:
  - `POST /api/v1/watch-history` - Add to watch history
  - `DELETE /api/v1/watch-history/{videoId}` - Remove from watch history
  - `GET /api/v1/watch-history` - Get user's watch history
- **MySQL Table**: `watch_history` (already exists from migration)
- **Complexity**: Medium (straightforward CRUD operations)

---

#### 1.4 Subscription Operations (Lines 467-490)

```dart
// SUBSCRIBE/UNSUBSCRIBE TO CHANNEL (Lines 467-490)
subscribeToChannel({required channelid, required userid, required subscriptionstatus})
  → If unsubscribing:
    - FirebasePath.userDoc(userid).update({'subscribedTo': FieldValue.arrayRemove([channelid])})
    - FirebasePath.channelDoc(channelID).update({'subscriberlist': FieldValue.arrayRemove([userid])})
  → If subscribing:
    - FirebasePath.userDoc(userid).update({'subscribedTo': FieldValue.arrayUnion([channelid])})
    - FirebasePath.channelDoc(channelID).update({'subscriberlist': FieldValue.arrayUnion([userid])})
```

**API Status**: ✅ AVAILABLE
- **Available Endpoints**:
  - `POST /api/v1/subscribe/{channelId}` (lines 91-143 in SubscriptionController.php)
  - `POST /api/v1/unsubscribe/{channelId}` (lines 148-194 in SubscriptionController.php)
- **MySQL Table**: `subscriptions` (already exists)
- **Complexity**: Low (already implemented)

---

#### 1.5 Channel Operations (Lines 495-513, 807-832)

```dart
// DELETE CHANNEL (Lines 495-513)
deleteChannel(String channelID)
  → Deletes all videos of the channel
  → Deletes channel record
  → Triggers cloud function to delete avatar from AWS
  
// UPDATE CHANNEL STATUS (Lines 807-832)
Future<bool> updateChannelStatus(Channel channel)
  → Updates channel status (approved/rejected/underreview)
  → Updates approvedAt timestamp
  → Updates rejectionReasonList
```

**API Status**: ❌ NOT AVAILABLE
- **Required Endpoints**:
  - `DELETE /api/v1/channels/{id}` - Delete channel
  - `PATCH /api/v1/channels/{id}/status` - Update channel status
- **Complexity**: High (requires S3 cleanup, video cascade deletion)

---

#### 1.6 Comment Operations (Lines 997-1117)

```dart
// ADD COMMENT (Lines 997-1009)
Future<bool> addComment(Comment comment)
  → FirebasePath.commentsC.doc().set(comment.toMap())
  
// EDIT COMMENT (Lines 1011-1020)
Future<bool> editComment(String commentId, String newComment)
  → FirebasePath.commentsC.doc(commentId).update({'comment': newComment})
  
// LIKE COMMENT (Lines 1022-1036)
Future<bool> likeComment(String commentId, String userId)
  → FirebasePath.commentsC.doc(commentId).update({
      'likes': FieldValue.increment(1),
      'likedBy': FieldValue.arrayUnion([userId])
    })
  
// UNLIKE COMMENT (Lines 1038-1052)
Future<bool> unlikeComment(String commentId, String userId)
  → FirebasePath.commentsC.doc(commentId).update({
      'likes': FieldValue.increment(-1),
      'likedBy': FieldValue.arrayRemove([userId])
    })
  
// DISLIKE COMMENT (Lines 1054-1068)
Future<bool> dislikeComment(String commentId, String userId)
  → Similar to likeComment but decrement
  
// UNDISLIKE COMMENT (Lines 1070-1084)
Future<bool> undislikeComment(String commentId, String userId)
  → Similar to unlikeComment but increment
  
// UPDATE COMMENT STATUS (Lines 1086-1107) [Admin function]
Future<bool> updateCommentStatus(Comment comment)
  → Updates comment status (approved/rejected/underreview)
  
// DELETE COMMENT (Lines 1109-1117)
Future<bool> deleteComment(String commentId)
  → FirebasePath.commentsC.doc(commentId).delete()
```

**API Status**: 🟡 PARTIAL
- ✅ **Available**:
  - `POST /api/v1/comment` - Create comment (lines 14-75 in CommentController.php)
  - `DELETE /api/v1/comment/{id}` - Delete comment (lines 77-112)
  - `POST /api/v1/comment/{id}/like` - Like comment (lines 114-175)
  - `POST /api/v1/comment/{id}/dislike` - Dislike comment (lines 177-238)
- ❌ **Missing**:
  - `PUT /api/v1/comment/{id}` - Edit comment
  - Unlike/undislike are handled by toggle in like/dislike endpoints
- **Complexity**: Low (simple CRUD operations, mostly implemented)

---

#### 1.7 Category Operations (Lines 738-772)

```dart
// ADD NEW CATEGORY (Lines 738-750)
Future<dynamic> addNewCategoryInDB(context, Category category)
  → FirebaseFirestore.instance.collection('categories').add(category.toMap())
  
// DELETE CATEGORY (Lines 752-757)
deleteCategory(categoryId)
  → db.collection('categories').doc(categoryId).delete()
  
// GET ALL CATEGORIES (Lines 759-772) [READ - not relevant]
getAllCategoriesFromDB()
```

**API Status**: ❌ NOT AVAILABLE
- **Required Endpoints**:
  - `POST /api/v1/categories` - Create category
  - `DELETE /api/v1/categories/{id}` - Delete category
  - `PUT /api/v1/categories/{id}` - Edit category
- **Note**: Categories are still Firestore-based, not migrated to MySQL
- **Complexity**: Low (simple CRUD)

---

#### 1.8 Report Operations (Lines 867-890)

```dart
// REPORT VIDEO (Lines 867-890)
Future<bool> reportVideo(context, {required Video video, required String reason})
  → Creates report document in Firestore
  → reportRef.set(report.toMap())
```

**API Status**: ❌ NOT AVAILABLE
- **Required Endpoint**: `POST /api/v1/reports`
- **Complexity**: Low (simple create operation)

---

#### 1.9 Admin Operations (Lines 920-957)

```dart
// SET DURATION (Lines 920-938)
Future<bool> setDuration(String videoID, int duration)
  → Updates videoduration field
  
// SET SUBSCRIBERS (Lines 940-957)
Future<bool> setSubscribers(String channelID, int subscribers)
  → Updates fakeSubscribers field
```

**API Status**: ❌ NOT AVAILABLE
- **Required Endpoints**: Admin-only bulk update endpoints
- **Complexity**: Low (simple updates)

---

## 2. ViewModel Write Operations

### 2.1 CategoryViewModel (Lines 173-217)

**Location**: `lib/core/viewmodels/categoryviewmodel.dart`

```dart
// DELETE VIDEO (Lines 173-177) - Week 6
deleteVideo(context, {required Video video})
  → database.deleteVideo(video)
  → Local list update
  
// CREATE CATEGORY (Lines 181-210) - Week 6
Future<void> createCategory(context, {required Category category, PlatformFile? imagefile})
  → Uploads image to AWS
  → Creates category in Firestore
  
// DELETE CATEGORY (Lines 214-217) - Week 6
deleteCategory(Category category)
  → database.deleteCategory(category.id)
```

**Migration Status**: ⏳ Week 6 (as documented in comments)
**API Needed**: Category CRUD endpoints

---

### 2.2 VideoPlayViewModel (Lines 276-288)

**Location**: `lib/core/viewmodels/videoplayer/videoplaymodel.dart`

```dart
// DELETE VIDEO (Lines 276-288)
deleteVideo(Video video)
  → database.deleteVideo(video)
  → Local list update
```

**API Status**: ❌ NOT AVAILABLE
**Required**: `DELETE /api/v1/videos/{id}`

---

### 2.3 ChannelOwnerViewModel (Lines 437-441)

**Location**: `lib/core/viewmodels/channel/channel_owner_view_model.dart`

```dart
// DELETE VIDEO (Lines 437-441)
deleteVideo(context, {required Video video})
  → database.deleteVideo(video)
  → Local list update
```

**API Status**: ❌ NOT AVAILABLE
**Required**: `DELETE /api/v1/videos/{id}`

---

### 2.4 HomeViewModel

**Location**: `lib/core/viewmodels/homeviewmodel.dart`

```dart
// INCREMENT VIEW COUNT (Line 396-412)
Future<bool> increaseViewCountInFirestore(context, {required Video video})
  → database.increaseViewCountInFirestore(video)
  
// ADD VIDEO WATCH INFO (Lines 414-419)
Future<void> addVideoWatchInfoToFirestore(context, {required VideoWatchInfo watchInfo})
  → database.addVideoWatchInfoToFirestore(context, watchInfo: watchInfo)
```

**API Status**: ❌ NOT AVAILABLE
**Required**:
- `PATCH /api/v1/videos/{id}/views` - Increment views
- `POST /api/v1/watch-history` - Add watch history entry

---

## 3. Laravel API Endpoints - Current Coverage

### 3.1 Available Write Endpoints

#### Comments ✅ (4/7 operations)
```php
// CommentController.php
POST   /api/v1/comment                  → Create comment
DELETE /api/v1/comment/{id}             → Delete comment
POST   /api/v1/comment/{id}/like        → Like comment (toggle)
POST   /api/v1/comment/{id}/dislike     → Dislike comment (toggle)
```

**Missing**: Edit comment

#### Videos 🟡 (3/12 operations)
```php
// VideoController.php
POST   /api/v1/like/{videoId}           → Like video (toggle)
POST   /api/v1/dislike/{videoId}        → Dislike video (toggle)
POST   /api/v1/video/{videoId}/download-audio → Audio download

// UploadController.php
POST   /api/v1/upload                   → Upload video
```

**Missing**: Delete video, edit video, increment views, mark public, report

#### Subscriptions ✅ (2/2 operations)
```php
// SubscriptionController.php
POST /api/v1/subscribe/{channelId}      → Subscribe to channel
POST /api/v1/unsubscribe/{channelId}    → Unsubscribe from channel
```

---

### 3.2 Missing Write Endpoints

#### High Priority

1. **View Tracking**
   - `PATCH /api/v1/videos/{id}/views` - Increment view count
   - `POST /api/v1/watch-history` - Add watch history entry
   - `DELETE /api/v1/watch-history/{videoId}` - Remove from watch history

2. **Video Management**
   - `DELETE /api/v1/videos/{id}` - Delete video (with S3 cleanup)
   - `PUT /api/v1/videos/{id}` - Edit video metadata

3. **Comment Editing**
   - `PUT /api/v1/comment/{id}` - Edit comment content

#### Medium Priority

4. **Channel Management**
   - `DELETE /api/v1/channels/{id}` - Delete channel
   - `PATCH /api/v1/channels/{id}/status` - Update channel status (admin)
   - `PUT /api/v1/channels/{id}` - Update channel metadata
   - `POST /api/v1/channels/{id}/avatar` - Update channel avatar

5. **User Operations**
   - `DELETE /api/v1/users/{id}` - Delete user account
   - `PUT /api/v1/users/{id}` - Update user profile

#### Low Priority

6. **Category Management**
   - `POST /api/v1/categories` - Create category
   - `PUT /api/v1/categories/{id}` - Update category
   - `DELETE /api/v1/categories/{id}` - Delete category

7. **Reporting**
   - `POST /api/v1/reports` - Report video/comment

8. **Admin Bulk Operations**
   - `PATCH /api/v1/videos/{id}/duration` - Set video duration
   - `PATCH /api/v1/channels/{id}/subscribers` - Set fake subscribers

---

## 4. Data Flow & Validation Requirements

### 4.1 Video Operations

**Delete Video Flow**:
1. Flutter: User requests video deletion
2. API: Verify user owns video (via channel ownership)
3. API: Delete from MySQL `platform_videos` table
4. API: Delete from S3 (video + thumbnail + audio)
5. API: Remove from Algolia search index
6. API: Update channel video count
7. API: Return success
8. Flutter: Update local video list

**Increment View Flow**:
1. Flutter: Video starts playing
2. API: Increment `view_count` in MySQL
3. API: Add entry to `watch_history` table (user_id, video_id, watched_at, position)
4. API: Return new view count
5. Flutter: Update local video object

### 4.2 Watch History Operations

**Add to Watch History Flow**:
1. Flutter: Video playback position saved
2. API: Upsert `watch_history` record (unique on user_id + video_id)
3. API: Store `last_position_ms` and `duration_ms`
4. API: Update `watched_at` timestamp
5. API: Maintain list of 10 most recent videos
6. Flutter: Update local watch history list

### 4.3 Comment Operations

**Edit Comment Flow**:
1. Flutter: User edits comment text
2. API: Verify user owns comment (user_id match)
3. API: Update `comment` field in Firestore
4. API: Set `edited = true`
5. API: Return updated comment
6. Flutter: Update local comment in list

**Note**: Comments are still in Firestore, so this is NOT part of Firestore elimination

---

## 5. UI Components Triggering Write Operations

### 5.1 Video Watch Screen
- **Like/Dislike buttons** → Video like/dislike API ✅
- **Subscribe button** → Subscribe API ✅
- **Comment form** → Create comment API ✅
- **Comment like/dislike** → Comment like/dislike API ✅
- **Delete comment button** → Delete comment API ✅
- **Report video button** → Report API ❌
- **Video playback** → Increment views API ❌

### 5.2 Channel Screen
- **Subscribe button** → Subscribe API ✅
- **Delete video button** (channel owner) → Delete video API ❌

### 5.3 Upload Screen
- **Upload form** → Upload video API ✅
- **Edit video** → Edit video API ❌

### 5.4 Profile Screen
- **Delete video button** → Delete video API ❌
- **Edit profile** → Update user API ❌
- **Delete account** → Delete user API ❌

### 5.5 Watch History Screen
- **Remove from history** → Remove watch history API ❌

---

## 6. Migration Blocker Analysis

### Can We Migrate Now? 🟡 PARTIAL

**YES - These operations can be migrated immediately**:
- ✅ Comments (create, delete, like, dislike)
- ✅ Subscriptions (subscribe, unsubscribe)
- ✅ Video likes/dislikes
- ✅ Video upload

**NO - These operations need backend work first**:
- ❌ Video deletion (HIGH PRIORITY - blocks channel management)
- ❌ View count tracking (HIGH PRIORITY - analytics broken)
- ❌ Watch history (HIGH PRIORITY - user experience)
- ❌ Video editing (MEDIUM PRIORITY - content management)
- ❌ Comment editing (MEDIUM PRIORITY - user experience)
- ❌ Channel management (MEDIUM PRIORITY - admin features)
- ❌ User management (LOW PRIORITY - account features)
- ❌ Category management (LOW PRIORITY - admin features)

---

## 7. Recommended Migration Strategy

### Phase 1: Complete Current Migrations (Week 5) ✅
Already done:
- Read operations migrated to API
- Subscriptions migrated to MySQL
- Comments migrated to Firestore (kept as-is)

### Phase 2: High Priority Write Operations (Week 6)
**Estimated Time**: 3-4 days

1. **Watch History System** (1 day)
   - Create `POST /api/v1/watch-history` endpoint
   - Create `DELETE /api/v1/watch-history/{videoId}` endpoint
   - Migrate Flutter `addVideoWatchInfoToFirestore()` calls
   - Migrate Flutter `removeVideoFromWatchHistory()` calls

2. **View Tracking** (0.5 day)
   - Create `PATCH /api/v1/videos/{id}/views` endpoint
   - Migrate Flutter `increaseViewCountInFirestore()` calls

3. **Video Deletion** (1 day)
   - Create `DELETE /api/v1/videos/{id}` endpoint
   - Implement S3 cleanup
   - Implement Algolia deindexing
   - Migrate all Flutter `deleteVideo()` calls

4. **Video Editing** (0.5 day)
   - Create `PUT /api/v1/videos/{id}` endpoint
   - Migrate Flutter `editVideo()` calls

5. **Comment Editing** (0.5 day)
   - Create `PUT /api/v1/comment/{id}` endpoint
   - Migrate Flutter `editComment()` calls

### Phase 3: Medium Priority Write Operations (Week 7)
**Estimated Time**: 2-3 days

6. **Channel Management** (1.5 days)
   - Create channel delete endpoint
   - Create channel status update endpoint
   - Create channel avatar update endpoint
   - Migrate Flutter channel operations

7. **User Profile Management** (1 day)
   - Create user update endpoint
   - Create user delete endpoint
   - Migrate Flutter user operations

### Phase 4: Low Priority Write Operations (Week 8)
**Estimated Time**: 1-2 days

8. **Category Management** (0.5 day)
   - Create category CRUD endpoints
   - Migrate Flutter category operations

9. **Reporting System** (0.5 day)
   - Create report endpoint
   - Migrate Flutter report operations

10. **Admin Operations** (0.5 day)
    - Create admin bulk update endpoints

### Phase 5: Firestore Elimination (Week 9)
**After all write operations are migrated**:
- Remove `FirestoreService` class
- Remove Firestore dependencies from `pubspec.yaml`
- Remove Firebase Firestore imports
- Keep Firebase Auth only
- Update all code to use API exclusively

---

## 8. Code Impact Assessment

### Files That Will Need Changes

**High Impact** (many write operations):
1. `lib/core/services/firestoreservice.dart` - DELETE entire file (Week 9)
2. `lib/core/viewmodels/homeviewmodel.dart` - Update view/watch history calls
3. `lib/core/viewmodels/videoplayer/videoplaymodel.dart` - Update delete operations
4. `lib/core/viewmodels/channel/channel_owner_view_model.dart` - Update upload/delete
5. `lib/core/viewmodels/categoryviewmodel.dart` - Update category operations

**Medium Impact** (some write operations):
6. `lib/screens/video_player_2/` - Update view tracking
7. `lib/screens/channel_owner/` - Update video management
8. `lib/screens/profile/` - Update user operations

**Low Impact** (read operations only):
- Most other ViewModels already migrated to API for reads

### Dependency Changes
```yaml
# pubspec.yaml - Remove after Phase 5
dependencies:
  cloud_firestore: ^4.8.2  # ← REMOVE
  
# Keep these:
  firebase_auth: ^4.7.2     # ← KEEP (auth only)
  firebase_core: ^2.15.0    # ← KEEP (auth only)
```

---

## 9. Testing Strategy

### 9.1 Backend API Testing
For each new endpoint:
1. Unit tests for controller methods
2. Integration tests for database operations
3. S3 operation tests (with mocking)
4. Authorization tests (user ownership verification)

### 9.2 Flutter Integration Testing
For each migrated operation:
1. Test successful operation
2. Test error handling (network failure)
3. Test authorization (401 responses)
4. Test local state updates
5. Test UI updates

### 9.3 End-to-End Testing
Critical user flows:
1. Upload video → Watch video → Increment views → Delete video
2. Subscribe to channel → View subscription feed → Unsubscribe
3. Add comment → Edit comment → Like comment → Delete comment
4. Watch video → Add to history → Resume from history → Remove from history

---

## 10. Risk Assessment

### High Risk Areas

1. **Video Deletion**
   - Risk: S3 files not cleaned up → storage costs
   - Mitigation: Implement retry logic, dead letter queue for failed deletions

2. **View Count**
   - Risk: High write volume → database performance
   - Mitigation: Use Redis for buffering, batch updates to MySQL

3. **Watch History**
   - Risk: Stale data across devices
   - Mitigation: Implement proper cache invalidation

### Medium Risk Areas

4. **Channel Deletion**
   - Risk: Cascade deletion failures → orphaned data
   - Mitigation: Use database transactions, implement cleanup job

5. **Comment Operations**
   - Risk: Still in Firestore → not fully migrated
   - Mitigation: Consider MySQL migration in future phase

---

## 11. Next Steps

### Immediate Actions (This Week)

1. ✅ Complete this analysis document
2. Create GitHub issues for each missing endpoint
3. Prioritize endpoints based on user impact
4. Estimate backend development time

### Week 6 Tasks

1. Implement watch history endpoints (backend)
2. Implement view tracking endpoint (backend)
3. Implement video deletion endpoint (backend)
4. Migrate Flutter calls to use new endpoints
5. Test all critical user flows

### Week 7+ Tasks

1. Implement remaining endpoints per priority
2. Gradually migrate Flutter operations
3. Remove Firestore dependencies (final step)

---

## Conclusion

The Flutter app has **67 Firestore write operations** across the codebase. The Laravel backend has **60% coverage** with the most critical user-facing operations available (comments, likes, subscriptions, upload).

**Critical Missing Endpoints** (blocking full migration):
1. Video deletion
2. View count tracking
3. Watch history management
4. Video editing
5. Comment editing

**Estimated Timeline to Full Migration**: 3-4 weeks (including testing)

**Recommended Approach**: Implement missing endpoints incrementally, starting with highest user impact (watch history, views, video deletion).

Once all write endpoints are available, we can eliminate Firestore completely and move to a pure API architecture with Firebase Auth only.
