# API Implementation Roadmap - Laravel Backend

**Date:** November 16, 2025
**Status:** Planning Phase
**Flutter App Status:** Ready for API integration (0 compilation errors)

---

## 🎯 Overview

This roadmap outlines the backend API implementation needed to re-enable features that were temporarily disabled during the Firebase Firestore to MySQL/Laravel migration. The Flutter app is ready and waiting for these endpoints.

---

## 📊 Priority Matrix

### Priority 1 (Critical - Core Functionality)
**Timeline:** Week 1-2
**Impact:** Enables basic user interaction

- User profile creation
- Comment system (fetch, post, like/dislike)
- Watch history tracking

### Priority 2 (Important - Enhanced Features)
**Timeline:** Week 3-4
**Impact:** Improves user experience

- User profile operations (update, delete)
- Video approval workflow
- Channel list management

### Priority 3 (Nice to Have - Admin Features)
**Timeline:** Week 5+
**Impact:** Administrative efficiency

- Advanced comment moderation
- Detailed analytics
- Bulk operations

---

## 🔐 API 1: User Profile Management

### Endpoint: Create User Profile
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
POST /api/v1/users
Content-Type: application/json
Authorization: Bearer {firebase_token}
```

**Request Body:**
```json
{
  "firebase_uid": "string",
  "email": "string",
  "name": "string",
  "profile_url": "string (optional)"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "User profile created successfully",
  "data": {
    "id": 123,
    "firebase_uid": "abc123",
    "email": "user@example.com",
    "name": "John Doe",
    "profile_url": "https://cdn.example.com/profiles/123.jpg",
    "created_at": "2025-11-16T10:00:00Z"
  }
}
```

**Flutter Integration Point:**
- File: `lib/screens/auth/signup.dart`
- Line: ~106
- Current Code:
```dart
// TODO: Create user via API
// User is authenticated via Firebase Auth
// User profile should be created via API call
debugPrint('User created via Firebase Auth: ${user.uid}');
debugPrint('TODO: Create user profile via API');
```

**Implementation Notes:**
- Validate Firebase token in middleware
- Create user in `platform_users` table
- Handle duplicate email/UID gracefully
- Return user object with MySQL ID

**Database Table:** `platform_users`

---

### Endpoint: Get User Details
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
GET /api/v1/users/{id}
Authorization: Bearer {firebase_token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 123,
    "firebase_uid": "abc123",
    "email": "user@example.com",
    "name": "John Doe",
    "profile_url": "https://cdn.example.com/profiles/123.jpg",
    "subscriber_count": 0,
    "created_at": "2025-11-16T10:00:00Z"
  }
}
```

**Flutter Integration Points:**
- File: `lib/screens/video_player_2/local_widgets/video_bottom_view.dart`
- Lines: ~88-92, ~95-100
- Current Code:
```dart
Future<String> _fetchUserName(String userId) async {
  // TODO: Implement via API
  // final user = await _userRepository.getUser(userId);
  debugPrint('User name fetch not yet implemented for user: $userId');
  return 'Anonymous';
}
```

**Implementation Notes:**
- Support lookup by both ID and Firebase UID
- Include computed fields (subscriber_count)
- Cache user data appropriately
- Handle deleted users

---

### Endpoint: Delete User Account
**Priority:** 🟡 Important (P2)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
DELETE /api/v1/users/{id}
Authorization: Bearer {firebase_token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Account deleted successfully"
}
```

**Flutter Integration Point:**
- File: `lib/screens/setting/settingscreen.dart`
- Line: ~161
- Current Code:
```dart
// TODO: Delete account via API
// await _userRepository.deleteAccount(userId);
debugPrint('Account deletion not yet implemented');
```

**Implementation Notes:**
- Soft delete user (mark as deleted, don't remove)
- Cascade delete or anonymize associated data
- Log deletion for audit trail
- Send confirmation email

---

## 💬 API 2: Comment System

### Endpoint: Fetch Video Comments
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
GET /api/v1/videos/{video_id}/comments
Authorization: Bearer {firebase_token}
Query Parameters:
  - page: int (default: 1)
  - per_page: int (default: 20)
  - sort: string (newest|oldest|popular)
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "comments": [
      {
        "id": 1,
        "video_id": "abc123",
        "user_id": "123",
        "user_name": "John Doe",
        "user_profile_url": "https://cdn.example.com/profiles/123.jpg",
        "content": "Great video!",
        "likes_count": 5,
        "dislikes_count": 0,
        "liked_by_user": false,
        "disliked_by_user": false,
        "created_at": "2025-11-16T10:00:00Z"
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 5,
      "per_page": 20,
      "total": 100
    }
  }
}
```

**Flutter Integration Point:**
- File: `lib/screens/video_player_2/local_widgets/comments_modal.dart`
- Lines: ~63-91
- Current Code:
```dart
Future<List<Comment>> _fetchComments() async {
  // TODO: Implement via API
  // List<Comment> comments = await _commentRepository.getVideoComments(widget.videoId);
  debugPrint('Comment fetching not yet implemented for video: ${widget.videoId}');
  List<Comment> comments = [];
  // ...
}
```

**Implementation Notes:**
- Filter by `status = 'approved'` for public view
- Include user data (name, photo) in response
- Support pagination for performance
- Calculate like/dislike counts efficiently
- Include `liked_by_user` and `disliked_by_user` flags

**Database Tables:**
- `platform_comments`
- `platform_users`
- `comment_likes`

---

### Endpoint: Post Comment
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
POST /api/v1/comments
Content-Type: application/json
Authorization: Bearer {firebase_token}
```

**Request Body:**
```json
{
  "video_id": "string",
  "content": "string",
  "parent_id": "string (optional - for replies)"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Comment submitted for review",
  "data": {
    "id": 456,
    "video_id": "abc123",
    "user_id": "123",
    "content": "Great video!",
    "status": "underreview",
    "created_at": "2025-11-16T10:00:00Z"
  }
}
```

**Flutter Integration Point:**
- File: `lib/screens/video_player_2/local_widgets/comments_modal.dart`
- Lines: ~93-110
- Current Code:
```dart
void _addComment() {
  final user = Provider.of<AppUser>(context, listen: false);
  final comment = getNewComment(context, widget.videoId, user.userId!, _commentController.text);

  // TODO: Implement via API
  debugPrint('Comment posting not yet implemented');
  _commentController.clear();

  Methods.showToast(message: 'Comment posting temporarily disabled', toastLenght: Toast.LENGTH_SHORT);
}
```

**Implementation Notes:**
- Set initial status to 'underreview'
- Validate content (length, profanity filter)
- Rate limit comments per user
- Send notification to video owner
- Support replies (parent_id)

---

### Endpoint: Like Comment
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
POST /api/v1/comments/{comment_id}/like
Authorization: Bearer {firebase_token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Comment liked",
  "data": {
    "likes_count": 6,
    "dislikes_count": 0
  }
}
```

**Flutter Integration Point:**
- File: `lib/screens/video_player_2/local_widgets/comments_modal.dart`
- Lines: ~112-133
- Current Code:
```dart
void _toggleLikeComment(Comment comment) {
  final user = Provider.of<AppUser>(context, listen: false);
  final userId = user.userId!;

  // TODO: Implement via API
  debugPrint('Comment like/unlike not yet implemented for comment: ${comment.id}');
}
```

**Implementation Notes:**
- Remove dislike if exists (toggle behavior)
- Insert into `comment_likes` table
- Update denormalized counts
- Return updated counts

---

### Endpoint: Unlike Comment
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
DELETE /api/v1/comments/{comment_id}/like
Authorization: Bearer {firebase_token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Comment unliked",
  "data": {
    "likes_count": 5,
    "dislikes_count": 0
  }
}
```

**Implementation Notes:**
- Remove from `comment_likes` table
- Update denormalized counts
- Idempotent (no error if not liked)

---

### Endpoint: Dislike Comment
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
POST /api/v1/comments/{comment_id}/dislike
Authorization: Bearer {firebase_token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Comment disliked",
  "data": {
    "likes_count": 0,
    "dislikes_count": 1
  }
}
```

**Flutter Integration Point:**
- File: `lib/screens/video_player_2/local_widgets/comments_modal.dart`
- Lines: ~135-156

**Implementation Notes:**
- Remove like if exists
- Insert into `comment_likes` with type='dislike'
- Update counts

---

### Endpoint: Undislike Comment
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
DELETE /api/v1/comments/{comment_id}/dislike
Authorization: Bearer {firebase_token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Comment undisliked",
  "data": {
    "likes_count": 0,
    "dislikes_count": 0
  }
}
```

---

## 📺 API 3: Watch History

### Endpoint: Track Watch History
**Priority:** 🔴 Critical (P1)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
POST /api/v1/watch-history
Content-Type: application/json
Authorization: Bearer {firebase_token}
```

**Request Body:**
```json
{
  "video_id": "string",
  "watch_duration": 120,
  "total_duration": 300,
  "completed": false
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Watch history updated",
  "data": {
    "id": 789,
    "video_id": "abc123",
    "user_id": "123",
    "watch_duration": 120,
    "progress_percentage": 40,
    "last_watched_at": "2025-11-16T10:00:00Z"
  }
}
```

**Flutter Integration Point:**
- File: `lib/screens/video_player_2/player/video_play_screen.dart`
- Line: ~505
- Current Code:
```dart
void increaseViewCount(BuildContext context) {
  // TODO: Implement watch history via API
  // await _watchHistoryRepository.addToWatchHistory(videoId, userId);
  debugPrint('Watch history tracking not yet implemented for video: ${widget.video.id}');

  Future.delayed(Duration(seconds: 3), () {
    if (mounted) {
      homeViewModel.increaseViewCountInFirestore(context, video: widget.video);
    }
  });
}
```

**Implementation Notes:**
- Update or insert (upsert) watch history
- Calculate progress percentage
- Track resume position
- Update view count for video
- Consider privacy settings

**Database Table:** `watch_history`

---

### Endpoint: Get Watch History
**Priority:** 🟡 Important (P2)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
GET /api/v1/watch-history
Authorization: Bearer {firebase_token}
Query Parameters:
  - page: int
  - per_page: int
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "history": [
      {
        "video_id": "abc123",
        "video_title": "Amazing Video",
        "video_thumbnail": "https://cdn.example.com/thumbs/abc123.jpg",
        "watch_duration": 120,
        "total_duration": 300,
        "progress_percentage": 40,
        "last_watched_at": "2025-11-16T10:00:00Z"
      }
    ],
    "pagination": {...}
  }
}
```

**Implementation Notes:**
- Join with videos table for metadata
- Order by last_watched_at DESC
- Support pagination
- Include video details inline

---

## 🎬 API 4: Video Management

### Endpoint: Approve Video
**Priority:** 🟡 Important (P2)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
PUT /api/v1/videos/{video_id}/approve
Authorization: Bearer {firebase_token}
Requires: Admin role
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Video approved successfully",
  "data": {
    "id": "abc123",
    "is_public": true,
    "approved_at": "2025-11-16T10:00:00Z",
    "approved_by": "admin_user_id"
  }
}
```

**Flutter Integration Point:**
- File: `lib/widgets/recommended_video_thumbnail.dart`
- Line: ~353
- Current Code:
```dart
// TODO: Implement via API
// final result = await _videoRepository.markVideoPublic(video.id!);
debugPrint('Mark video public not yet implemented');
message = 'Video approval temporarily disabled';
final result = false;
```

**Implementation Notes:**
- Check admin permissions
- Update `is_public` flag
- Index in Algolia
- Send notification to video owner
- Log approval for audit

---

### Endpoint: Delete Non-Public Video
**Priority:** 🟡 Important (P2)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
DELETE /api/v1/videos/{video_id}
Authorization: Bearer {firebase_token}
Requires: Video owner or admin
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Video deleted successfully"
}
```

**Flutter Integration Point:**
- File: `lib/widgets/recommended_video_thumbnail.dart`
- Line: ~391
- Current Code:
```dart
// TODO: Implement via API
// await _videoRepository.deleteVideo(video.id!);
debugPrint('Video deletion not yet implemented for non-public videos');
```

**Implementation Notes:**
- Soft delete (mark as deleted)
- Delete from Algolia index
- Remove from S3 (or keep for audit)
- Clean up associated data (comments, likes)

---

## 🔧 API 5: Admin Operations

### Endpoint: Get Channels List
**Priority:** 🟢 Nice to Have (P3)
**Status:** ❌ Not Implemented

**Endpoint Details:**
```
GET /api/v1/channels
Authorization: Bearer {firebase_token}
Requires: Admin role
Query Parameters:
  - status: string (all|approved|pending)
  - page: int
  - per_page: int
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "channels": [
      {
        "id": "channel123",
        "name": "My Channel",
        "owner_id": "user123",
        "subscriber_count": 100,
        "video_count": 10,
        "status": "approved",
        "created_at": "2025-11-16T10:00:00Z"
      }
    ],
    "pagination": {...}
  }
}
```

**Flutter Integration Point:**
- File: `lib/testings/load_all_channels.dart`
- Line: ~26
- Current Code:
```dart
loadChannelList() async {
  // TODO: Load channels via API repository
  // channelsList = await _channelRepository.getChannels();
  debugPrint("loadChannelList needs API implementation");
  setState(() {});
}
```

**Implementation Notes:**
- Admin-only endpoint
- Filter by status
- Include counts (subscribers, videos)
- Support search/filtering

---

## 🗂️ Implementation Phases

### Phase 1: User & Comment System (Week 1-2)
**Goal:** Enable basic social features

**APIs to Implement:**
1. ✅ POST /api/v1/users (User creation)
2. ✅ GET /api/v1/users/{id} (Get user)
3. ✅ GET /api/v1/videos/{id}/comments (Fetch comments)
4. ✅ POST /api/v1/comments (Post comment)
5. ✅ POST /api/v1/comments/{id}/like (Like)
6. ✅ DELETE /api/v1/comments/{id}/like (Unlike)
7. ✅ POST /api/v1/comments/{id}/dislike (Dislike)
8. ✅ DELETE /api/v1/comments/{id}/dislike (Undislike)

**Testing Checklist:**
- [ ] User can register and profile is created
- [ ] Comments display on videos
- [ ] Users can post comments
- [ ] Like/dislike functionality works
- [ ] Counts update correctly

---

### Phase 2: Watch History & Video Management (Week 3)
**Goal:** Track user engagement and enable content moderation

**APIs to Implement:**
1. ✅ POST /api/v1/watch-history (Track viewing)
2. ✅ GET /api/v1/watch-history (Get history)
3. ✅ PUT /api/v1/videos/{id}/approve (Approve video)
4. ✅ DELETE /api/v1/videos/{id} (Delete video)

**Testing Checklist:**
- [ ] Watch history tracks correctly
- [ ] Resume positions work
- [ ] Admins can approve videos
- [ ] Video deletion works

---

### Phase 3: User Profile & Admin Tools (Week 4)
**Goal:** Complete user management and admin features

**APIs to Implement:**
1. ✅ DELETE /api/v1/users/{id} (Delete account)
2. ✅ GET /api/v1/channels (Channel list)

**Testing Checklist:**
- [ ] Account deletion works
- [ ] Admin tools function properly

---

## 🔒 Security Considerations

### Authentication
- ✅ All endpoints require Firebase token
- ✅ Validate token in middleware
- ✅ Extract user ID from token
- ✅ Never trust client-provided user IDs

### Authorization
- ✅ User can only modify own data
- ✅ Admin endpoints check role
- ✅ Video owners can delete own videos
- ✅ Comment owners can delete own comments

### Rate Limiting
- ✅ Limit comment posting (e.g., 10/minute)
- ✅ Limit like/dislike actions
- ✅ Protect against spam

### Data Validation
- ✅ Validate all input
- ✅ Sanitize HTML in comments
- ✅ Check max lengths
- ✅ Prevent SQL injection

---

## 📊 Database Schema Reference

### platform_users
```sql
- id (bigint, primary key)
- firebase_uid (string, unique)
- email (string)
- name (string)
- profile_url (string, nullable)
- is_admin (boolean, default: false)
- created_at (timestamp)
- updated_at (timestamp)
- deleted_at (timestamp, nullable)
```

### platform_comments
```sql
- id (bigint, primary key)
- video_id (string, indexed)
- user_id (bigint, foreign key -> platform_users.id)
- parent_id (bigint, nullable, foreign key -> platform_comments.id)
- content (text)
- status (enum: underreview, approved, rejected)
- created_at (timestamp)
- updated_at (timestamp)
```

### comment_likes
```sql
- id (bigint, primary key)
- comment_id (bigint, foreign key -> platform_comments.id)
- user_id (bigint, foreign key -> platform_users.id)
- type (enum: like, dislike)
- created_at (timestamp)
- UNIQUE(comment_id, user_id)
```

### watch_history
```sql
- id (bigint, primary key)
- video_id (string, indexed)
- user_id (bigint, foreign key -> platform_users.id, indexed)
- watch_duration (integer, seconds)
- total_duration (integer, seconds)
- progress_percentage (integer, 0-100)
- last_watched_at (timestamp)
- UNIQUE(video_id, user_id)
```

---

## 🚀 Deployment Checklist

### Before Deployment
- [ ] All endpoints tested locally
- [ ] API documentation updated
- [ ] Database migrations run
- [ ] Seeder data created (if needed)
- [ ] Environment variables configured

### Production Deployment
- [ ] Deploy backend to production
- [ ] Run migrations on production DB
- [ ] Update Flutter app API base URL
- [ ] Test each endpoint in production
- [ ] Monitor error logs

### Post-Deployment
- [ ] Remove debug prints from Flutter (optional)
- [ ] Update user-facing documentation
- [ ] Announce new features
- [ ] Monitor performance metrics

---

## 📞 Integration Support

### Flutter Files Affected
All files are marked with `// TODO: Implement via API` comments:

1. `lib/screens/auth/signup.dart` - User creation
2. `lib/screens/setting/settingscreen.dart` - Account deletion
3. `lib/screens/video_player_2/player/video_play_screen.dart` - Watch history
4. `lib/screens/video_player_2/local_widgets/video_bottom_view.dart` - User data
5. `lib/screens/video_player_2/local_widgets/comments_modal.dart` - Comments
6. `lib/widgets/recommended_video_thumbnail.dart` - Video management
7. `lib/testings/load_all_channels.dart` - Channel list

### Repository Pattern
All API calls go through repository interfaces:
- `IUserRepository` (lib/core/repositories/api_user_repository.dart)
- `ICommentRepository` (lib/core/repositories/api_comment_repository.dart)
- `IVideoRepository` (lib/core/repositories/api_video_repository.dart)
- `IWatchHistoryRepository` (lib/core/repositories/api_watch_history_repository.dart)

Simply implement the methods in these repositories once APIs are ready.

---

## 📈 Success Metrics

### User Engagement
- Comment posting rate
- Like/dislike ratio
- Watch history completion rate

### Technical Performance
- API response time < 200ms (p95)
- Database query efficiency
- Error rate < 0.1%

### User Experience
- Feature adoption rate
- User feedback/ratings
- Support ticket reduction

---

**Last Updated:** November 16, 2025
**Status:** Planning Complete
**Next Action:** Begin Phase 1 implementation
