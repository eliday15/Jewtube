# Phase 2: Backend API Architecture Analysis

**Date:** November 6, 2025  
**Project:** JewTube Laravel API  
**Status:** Phase 1 Complete (Dynamic Links Migration) → Phase 2 Ready (Backend API Development)

---

## Executive Summary

The JewTube Laravel backend has a **well-established V1 API architecture** with standardized patterns for read operations. The foundation is solid and ready for Phase 2 write operations. This document provides the complete architectural blueprint for implementing the missing endpoints.

**Key Findings:**
- 3 V1 controllers established with 19 endpoints (mostly read operations)
- Standardized base controller with response formatting
- Firebase token authentication via middleware
- MySQL database schema complete for all entities
- Models with full relationship mappings
- Ready for comment, video management, channel, and watch history write operations

---

## 1. Existing V1 API Controllers & Endpoints

### Directory Structure
```
JewTubePanel/app/Http/Controllers/Api/V1/
├── BaseApiController.php        (Base class - response formatting)
├── VideoController.php           (7 endpoints)
├── ChannelController.php         (8 endpoints)
└── CategoryController.php        (3 endpoints)
```

### 1.1 VideoController (7 endpoints)

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/VideoController.php`

| Endpoint | Method | Auth | Purpose |
|----------|--------|------|---------|
| `GET /v1/videos` | GET | ✓ Optional | Get home feed videos (paginated) |
| `GET /v1/videos/trending` | GET | ✓ Optional | Get trending videos |
| `GET /v1/videos/{id}` | GET | ✓ Optional | Get video by ID |
| `GET /v1/videos/category/{categoryId}` | GET | ✓ Optional | Get videos by category |
| `GET /v1/videos/search` | GET | ✓ Optional | Search videos (Algolia + fallback) |
| `POST /v1/videos/{id}/view` | POST | ✓ Required | Increment view count, record watch history |
| `POST /v1/videos/{id}/like` | POST | ✓ Required | Toggle like/unlike video |
| `GET /v1/videos/liked/me` | GET | ✓ Required | Get user's liked videos |
| `GET /v1/videos/history/me` | GET | ✓ Required | Get user's watch history |

**Key Features:**
- Pagination (max 50 per page)
- Video filtering (public, approved, not deleted)
- Algolia search with database fallback
- Like/unlike toggle with count management
- Watch history auto-record on view

**Response Format:**
```json
{
  "success": true,
  "message": "Videos retrieved successfully",
  "data": [
    {
      "id": "...",
      "firebase_id": "...",
      "title": "...",
      "description": "...",
      "thumbnail_url": "...",
      "video_url": "...",
      "audio_url": "...",
      "duration_ms": 3600000,
      "formatted_duration": "1:00:00",
      "view_count": 1250,
      "formatted_views": "1.2K",
      "like_count": 42,
      "comment_count": 8,
      "is_audio_only": false,
      "is_liked": true,
      "upload_time": "2025-10-15T14:30:00Z",
      "channel": {
        "id": "...",
        "firebase_id": "...",
        "name": "...",
        "avatar_url": "..."
      }
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 20,
    "total": 245,
    "last_page": 13,
    "from": 1,
    "to": 20,
    "has_more": true
  }
}
```

---

### 1.2 ChannelController (8 endpoints)

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php`

| Endpoint | Method | Auth | Purpose |
|----------|--------|------|---------|
| `GET /v1/channels` | GET | ✓ Optional | Get all approved channels |
| `GET /v1/channels/{id}` | GET | ✓ Optional | Get channel by ID |
| `GET /v1/channels/{id}/videos` | GET | ✓ Optional | Get channel videos (paginated) |
| `POST /v1/channels/{id}/subscribe` | POST | ✓ Required | Toggle subscribe/unsubscribe |
| `GET /v1/channels/subscriptions/me` | GET | ✓ Required | Get user's subscribed channels |
| `GET /v1/channels/feed/subscriptions` | GET | ✓ Required | Get subscription feed |
| `GET /v1/channels/search` | GET | ✓ Optional | Search channels |
| `GET /v1/channels/index` | GET | ✓ Optional | Alternative list endpoint |

**Key Features:**
- Status filtering (only 'approved' channels)
- Subscription toggle with count management
- Subscription feed (videos from subscribed channels)
- Algolia search with database fallback
- User subscription status returned in responses

**Response Format:**
```json
{
  "success": true,
  "message": "Channel retrieved successfully",
  "data": {
    "id": "...",
    "firebase_id": "...",
    "name": "Channel Name",
    "description": "...",
    "avatar_url": "...",
    "subscriber_count": 15000,
    "fake_subscribers": 500,
    "video_count": 47,
    "status": "approved",
    "is_subscribed": true,
    "created_at": "2025-08-20T10:15:00Z"
  }
}
```

---

### 1.3 CategoryController (3 endpoints)

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/CategoryController.php`

| Endpoint | Method | Auth | Purpose |
|----------|--------|------|---------|
| `GET /v1/categories` | GET | ✓ Optional | Get all categories |
| `GET /v1/categories/{id}` | GET | ✓ Optional | Get category by ID |
| `GET /v1/categories/{id}/videos` | GET | ✓ Optional | Get videos by category |

**Key Features:**
- No pagination needed (all categories returned)
- Video count calculated per category
- Category lookup by ID or firebase_id

**Response Format:**
```json
{
  "success": true,
  "message": "Categories retrieved successfully",
  "data": [
    {
      "id": "...",
      "firebase_id": "...",
      "name": "Torah",
      "video_count": 124
    }
  ]
}
```

---

## 2. API Architecture Patterns

### 2.1 Base API Controller Pattern

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/BaseApiController.php`

All V1 controllers extend `BaseApiController` which provides standardized response methods:

```php
// Success Response
protected function successResponse(
    $data = null,
    string $message = 'Success',
    int $statusCode = 200
): JsonResponse

// Paginated Response
protected function paginatedResponse(
    $paginator,
    string $message = 'Success'
): JsonResponse

// Error Response
protected function errorResponse(
    string $message,
    string $errorCode = 'ERROR',
    int $statusCode = 400,
    array $errors = []
): JsonResponse

// Validation Error Response
protected function validationErrorResponse(
    array $errors,
    string $message = 'Validation failed'
): JsonResponse

// Specific Error Responses
protected function notFoundResponse(string $message = 'Resource not found'): JsonResponse
protected function unauthorizedResponse(string $message = 'Unauthorized'): JsonResponse
protected function forbiddenResponse(string $message = 'Forbidden'): JsonResponse
protected function serverErrorResponse(string $message = 'Internal server error'): JsonResponse

// Get Auth User
protected function getAuthUser()
```

**All responses follow this structure:**
```json
{
  "success": true/false,
  "message": "Message text",
  "data": { ... },
  "error": "ERROR_CODE",    // Only on errors
  "errors": { ... }         // Only for validation errors
}
```

**HTTP Status Codes Used:**
- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

---

### 2.2 Authentication Pattern

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Middleware/AuthenticateFirebaseToken.php`

**Mechanism:** Firebase ID Token Authentication

1. **Required Header:** `Authorization: Bearer <firebase-id-token>`
2. **Verification:** Firebase Admin SDK verifies token signature and expiry
3. **User Resolution:**
   - Look up by `firebase_uid`
   - Fallback to email lookup
   - Auto-create if new user from Firebase
4. **Available in Controller:** `$this->getAuthUser()` or `request()->user()`

**Key Points:**
- Stateless (no sessions for API)
- Token verification handles expiry
- Automatic user sync between Firebase and MySQL
- Optional authentication supported (some endpoints don't require it)

**Error Responses:**
```json
// Missing token
{
  "success": false,
  "message": "Missing or invalid Authorization header",
  "error": "UNAUTHORIZED"
}

// Invalid/expired token
{
  "success": false,
  "message": "Invalid or expired Firebase token",
  "error": "INVALID_TOKEN"
}
```

---

### 2.3 Routing Pattern

**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/api.php`

```php
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['api', 'App\Http\Middleware\AuthenticateFirebaseToken'])
    ->group(function () {
        // Routes here
    });
```

**Route Naming Convention:**
- Prefix: `api.v1.{resource}.{action}`
- Example: `api.v1.videos.index`, `api.v1.channels.show`

**Resource-Based Structure:**
```
v1/videos/          [index, trending, search, show, byCategory, incrementView, toggleLike, likedVideos, watchHistory]
v1/channels/        [index, show, videos, toggleSubscription, subscriptions, search, subscriptionFeed]
v1/categories/      [index, show, videos]
```

---

## 3. Database Models & Relationships

### 3.1 PlatformUser Model

**Database Table:** `platform_users`

**Key Fields:**
- `id` (int, primary key)
- `firebase_uid` (string, unique) - Firebase authentication ID
- `email` (string, unique)
- `display_name` (string)
- `photo_url` (string, nullable)
- `bio` (text, nullable)
- `is_admin` (boolean)
- Preference flags: `email_notifications`, `subscribe_notifications`, `comment_notifications`
- Privacy flags: `show_subscriptions`, `show_watch_history`

**Relationships:**
```php
channels()              // hasMany(PlatformChannel)
subscriptions()         // hasMany(Subscription)
subscribedChannels()    // belongsToMany(PlatformChannel) via subscriptions
watchHistory()          // hasMany(WatchHistory)
videoLikes()            // hasMany(VideoLike)
comments()              // hasMany(PlatformComment)
commentLikes()          // hasMany(CommentLike)
```

**Implements:** `Authenticatable` interface for API authentication

---

### 3.2 PlatformVideo Model

**Database Table:** `platform_videos`

**Key Fields:**
- `id` (int, primary key)
- `firebase_id` (string, unique)
- `channel_id` (int, foreign key)
- `category_id` (string) - Firebase category ID
- `video_title` (string)
- `description` (text)
- `video_url` (string) - CloudFront URL
- `audio_url` (string, nullable) - Audio-only version
- `thumbnail_url` (string)
- `duration_ms` (int)
- `is_mp4` (boolean)
- `is_audio_only` (boolean)
- `language` (string)
- Approval: `is_public`, `is_approved`, `is_deleted`
- Stats: `view_count`, `like_count`, `comment_count`
- `upload_time` (datetime)

**Relationships:**
```php
channel()               // belongsTo(PlatformChannel)
comments()              // hasMany(PlatformComment)
likes()                 // hasMany(VideoLike)
watchHistory()          // hasMany(WatchHistory)
```

**Special Features:**
- **Searchable:** Uses Laravel Scout with Algolia
- **CloudFront URL Handling:** Converts S3 URLs to CloudFront on-the-fly
- **View Boosting:** Returns random 500-1000 views for videos with <100 actual views
- **Helper Methods:**
  - `getVideoUrl()` - Returns CloudFront video URL
  - `getAudioUrl()` - Returns CloudFront audio URL
  - `getThumbNail()` - Returns CloudFront thumbnail URL
  - `getViews()` - Returns boosted view count
  - `getFormattedViews()` - Returns "1.2K" format
  - `getFormattedDuration()` - Returns "HH:MM:SS" format

---

### 3.3 PlatformChannel Model

**Database Table:** `platform_channels`

**Key Fields:**
- `id` (int, primary key)
- `firebase_id` (string, unique)
- `owner_id` (int, foreign key to PlatformUser)
- `channel_name` (string)
- `profile_url` (string, nullable)
- `banner_url` (string, nullable)
- `description` (text)
- Stats: `subscriber_count`, `fake_subscribers`, `video_count`, `total_views`
- Status: `status` (pending, approved, rejected)
- `rejection_reasons` (array, nullable)
- `is_verified` (boolean)
- `approved_at` (datetime, nullable)
- `recent_upload_time` (datetime, nullable)

**Relationships:**
```php
owner()                 // belongsTo(PlatformUser)
videos()                // hasMany(PlatformVideo)
subscriptions()         // hasMany(Subscription)
subscribers()           // belongsToMany(PlatformUser) via subscriptions
```

**Special Features:**
- **Searchable:** Uses Laravel Scout with Algolia
- **Subscriber Boosting:** Adds random 500-1000 to channels with <100 total subscribers
- **Helper Methods:**
  - `getProfileImageUrl()` - Returns CloudFront avatar URL
  - `getSubscriberCount()` - Returns boosted count
  - `isSubscribedBy(userId)` - Check subscription status

---

### 3.4 PlatformComment Model

**Database Table:** `platform_comments`

**Key Fields:**
- `id` (int, primary key)
- `firebase_id` (string, unique)
- `video_id` (int, foreign key)
- `user_id` (int, foreign key)
- `parent_id` (int, nullable, foreign key) - For nested replies
- `comment_text` (text)
- Stats: `like_count`, `dislike_count`
- `is_approved` (boolean)
- Timestamps with soft deletes

**Relationships:**
```php
video()                 // belongsTo(PlatformVideo)
user()                  // belongsTo(PlatformUser)
parent()                // belongsTo(PlatformComment) - Parent comment
replies()               // hasMany(PlatformComment) - Nested replies
likes()                 // hasMany(CommentLike)
```

**Helper Methods:**
```php
isTopLevel(): bool      // Check if parent_id is null
isReply(): bool         // Check if parent_id is not null
allReplies()            // Get all nested comments recursively
```

---

### 3.5 WatchHistory Model

**Database Table:** `watch_history`

**Key Fields:**
- `id` (int, primary key)
- `user_id` (int, foreign key)
- `video_id` (int, foreign key)
- `watch_duration_ms` (int, nullable)
- `video_position_ms` (int, nullable) - Last playback position
- `completed` (boolean)
- `watched_at` (datetime)
- Timestamps

**Relationships:**
```php
user()                  // belongsTo(PlatformUser)
video()                 // belongsTo(PlatformVideo)
```

**Helper Methods:**
```php
getWatchDurationSeconds(): ?int
getVideoPositionSeconds(): ?int
getWatchPercentage(): ?float
isSubstantiallyWatched(): bool      // >80% watched
getWatchedAtFormatted(): string      // Relative time
```

**Query Scopes:**
```php
forUser($userId)
forVideo($videoId)
completed()
recent($days = 30)
```

---

### 3.6 VideoLike Model

**Database Table:** `video_likes`

**Key Fields:**
- `id` (int, primary key)
- `user_id` (int, foreign key)
- `video_id` (int, foreign key)
- `like_type` (enum: 'like', 'dislike')
- Timestamps

**Constraints:** `UNIQUE(user_id, video_id)` - User can only like/dislike once per video

**Relationships:**
```php
user()                  // belongsTo(PlatformUser)
video()                 // belongsTo(PlatformVideo)
```

**Helper Methods:**
```php
isLike(): bool
isDislike(): bool
toggle(): void          // Switch between like and dislike
```

**Query Scopes:**
```php
likes()
dislikes()
forUser($userId)
forVideo($videoId)
```

---

### 3.7 CommentLike Model

**Database Table:** `comment_likes`

**Key Fields:**
- `id` (int, primary key)
- `user_id` (int, foreign key)
- `comment_id` (int, foreign key)
- `like_type` (enum: 'like', 'dislike')
- Timestamps

**Constraints:** `UNIQUE(user_id, comment_id)` - User can only like/dislike once per comment

**Relationships:**
```php
user()                  // belongsTo(PlatformUser)
comment()               // belongsTo(PlatformComment)
```

**Helper Methods:** Same as VideoLike

---

### 3.8 Subscription Model

**Database Table:** `subscriptions`

**Key Fields:**
- `id` (int, primary key)
- `user_id` (int, foreign key)
- `channel_id` (int, foreign key)
- `notifications_enabled` (boolean)
- `subscribed_at` (datetime)
- Timestamps

**Constraints:** `UNIQUE(user_id, channel_id)` - User can only subscribe once per channel

**Relationships:**
```php
user()                  // belongsTo(PlatformUser)
channel()               // belongsTo(PlatformChannel)
```

**Helper Methods:**
```php
hasNotificationsEnabled(): bool
enableNotifications(): void
disableNotifications(): void
```

---

## 4. Missing Endpoints for Phase 2

### 4.1 Comments System

**Missing Endpoints to Implement:**

```
// Create comment
POST /v1/videos/{videoId}/comments

// Get comments for video
GET /v1/videos/{videoId}/comments

// Get comment by ID
GET /v1/comments/{id}

// Update comment (owner or admin)
PUT /v1/comments/{id}

// Delete comment (owner or admin)
DELETE /v1/comments/{id}

// Toggle like/dislike on comment
POST /v1/comments/{id}/like

// Get replies to comment
GET /v1/comments/{id}/replies

// Create reply
POST /v1/comments/{id}/replies
```

**Database Ready:** ✓ PlatformComment, CommentLike models exist
**Relationships Ready:** ✓ All relationships defined

---

### 4.2 Watch History (Enhanced)

**Missing Endpoints to Implement:**

```
// Record/update watch position
POST /v1/videos/{videoId}/watch-history

// Get user's watch history
GET /v1/videos/history/me
(EXISTS - but could be enhanced)

// Clear watch history
DELETE /v1/videos/history

// Get watch history for specific video
GET /v1/videos/{videoId}/my-history

// Continue watching endpoint (resume point)
GET /v1/videos/continue-watching
```

**Database Ready:** ✓ WatchHistory model exists with all needed fields
**Fields Available:**
- `watch_duration_ms` - How long watched
- `video_position_ms` - Resume position
- `completed` - Whether fully watched

---

### 4.3 Video Management (Owner Operations)

**Missing Endpoints to Implement:**

```
// Create video (owner)
POST /v1/videos

// Update video (owner)
PUT /v1/videos/{id}

// Delete video (owner)
DELETE /v1/videos/{id}

// Get user's videos (owner)
GET /v1/my-videos

// Change video visibility
POST /v1/videos/{id}/visibility

// Change video category
POST /v1/videos/{id}/category
```

**Database Ready:** ✓ PlatformVideo model exists
**Missing:** Authorization check (owner only)

---

### 4.4 Channel Management (Owner Operations)

**Missing Endpoints to Implement:**

```
// Update channel (owner)
PUT /v1/channels/{id}

// Upload channel avatar
POST /v1/channels/{id}/avatar

// Upload channel banner
POST /v1/channels/{id}/banner

// Get channel notifications (owner)
GET /v1/channels/{id}/notifications

// Update notification settings
PUT /v1/channels/{id}/notification-settings
```

**Database Ready:** ✓ PlatformChannel model exists
**Fields Available for Update:**
- `channel_name`, `description`, `profile_url`, `banner_url`

---

### 4.5 Category System

**Current State:** ✓ Basic read operations exist
**Consider for Phase 2:**
- Category creation/management (likely admin-only)
- Batch category assignment to videos

---

## 5. Implementation Guidelines for Phase 2

### 5.1 Code Standards & Patterns

#### 1. **Always Extend BaseApiController**
```php
class CommentController extends BaseApiController
{
    // Automatically get response formatting methods
}
```

#### 2. **Use Consistent Error Handling**
```php
// For validation
$validator = Validator::make($request->all(), [
    'comment_text' => 'required|string|max:2000',
]);

if ($validator->fails()) {
    return $this->validationErrorResponse($validator->errors()->toArray());
}

// For not found
$comment = PlatformComment::find($id);
if (!$comment) {
    return $this->notFoundResponse('Comment not found');
}

// For authorization
if ($comment->user_id !== $this->getAuthUser()?->id && !$user->is_admin) {
    return $this->forbiddenResponse('You cannot modify this comment');
}
```

#### 3. **Always Paginate Large Collections**
```php
$perPage = $request->get('per_page', 20);
$perPage = min($perPage, 50); // Max limit

$comments = PlatformComment::where('video_id', $videoId)
    ->paginate($perPage);

return $this->paginatedResponse($comments, 'Comments retrieved');
```

#### 4. **Format Responses Consistently**
Create private methods for formatting:
```php
private function formatCommentResponse(PlatformComment $comment): array
{
    return [
        'id' => $comment->id,
        'text' => $comment->comment_text,
        'user' => [
            'id' => $comment->user->id,
            'name' => $comment->user->display_name,
            'avatar' => $comment->user->photo_url,
        ],
        'like_count' => $comment->like_count,
        'dislike_count' => $comment->dislike_count,
        'is_liked' => $user ? $comment->likes()->where('user_id', $user->id)->exists() : false,
        'created_at' => $comment->created_at->toIso8601String(),
        'is_own' => $user && $comment->user_id === $user->id,
    ];
}
```

#### 5. **Use Transactions for Multi-Step Operations**
```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () {
    // Create comment
    $comment = PlatformComment::create([...]);
    
    // Increment video comment count
    $video->increment('comment_count');
    
    // Send notification if needed
    // ...
});
```

#### 6. **Input Validation Rules**
```php
// Comments
'comment_text' => 'required|string|min:1|max:5000'

// Watch history
'watch_duration_ms' => 'integer|min:0',
'video_position_ms' => 'integer|min:0',
'completed' => 'boolean'

// Video updates
'video_title' => 'string|min:1|max:200',
'description' => 'string|max:5000',
'category_id' => 'string',
'is_public' => 'boolean'

// Channel updates
'channel_name' => 'string|min:1|max:100',
'description' => 'string|max:2000'
```

---

### 5.2 Authorization Patterns

#### Check Ownership
```php
$user = $this->getAuthUser();
if (!$user) {
    return $this->unauthorizedResponse();
}

$video = PlatformVideo::find($id);
if ($video->channel->owner_id !== $user->id) {
    return $this->forbiddenResponse('You cannot modify this video');
}
```

#### Check Admin
```php
$user = $this->getAuthUser();
if (!$user || !$user->is_admin) {
    return $this->forbiddenResponse('Admin access required');
}
```

#### Check Resource Ownership or Admin
```php
$user = $this->getAuthUser();
$comment = PlatformComment::find($id);

if ($comment->user_id !== $user?->id && !$user?->is_admin) {
    return $this->forbiddenResponse('You cannot delete this comment');
}
```

---

### 5.3 Database Query Optimization

#### Use Eager Loading
```php
// ✗ Bad - N+1 query problem
$comments = PlatformComment::where('video_id', $videoId)->get();
foreach ($comments as $comment) {
    echo $comment->user->name; // Query for each comment
}

// ✓ Good - Single query with relationships
$comments = PlatformComment::where('video_id', $videoId)
    ->with(['user', 'likes'])
    ->get();
```

#### Use Select When Possible
```php
// Only get needed columns
$videos = PlatformVideo::select('id', 'title', 'view_count')
    ->where('is_public', true)
    ->get();
```

#### Use Indexes
All key fields already indexed:
- Foreign keys (user_id, video_id, channel_id, parent_id)
- Filtering fields (is_approved, is_public, is_deleted)
- Composite indexes for common queries

---

## 6. Testing Checklist for Phase 2

### Comments Endpoints
- [ ] Create comment (valid text)
- [ ] Create comment (empty text - should fail)
- [ ] Create comment (too long text - should fail)
- [ ] Get comments for video (with pagination)
- [ ] Get comment by ID
- [ ] Update own comment
- [ ] Try to update someone else's comment (should fail)
- [ ] Delete own comment
- [ ] Try to delete someone else's comment (should fail)
- [ ] Like comment
- [ ] Dislike comment
- [ ] Toggle like/dislike
- [ ] Get comment replies (nested)
- [ ] Create nested reply
- [ ] Increment like count on update

### Watch History Endpoints
- [ ] Record watch history
- [ ] Update watch position
- [ ] Mark as completed
- [ ] Get user's watch history (pagination)
- [ ] Continue watching endpoint
- [ ] Clear watch history
- [ ] Calculate watch percentage
- [ ] Prevent duplicate records (updateOrCreate)

### Video Management Endpoints
- [ ] Create video (owner only)
- [ ] Update video metadata (owner only)
- [ ] Delete video (owner only)
- [ ] Change visibility (owner only)
- [ ] Change category (owner only)
- [ ] Get owner's videos
- [ ] Unauthorized access attempts should fail

### Channel Management Endpoints
- [ ] Update channel info (owner only)
- [ ] Upload avatar
- [ ] Upload banner
- [ ] Update notification settings
- [ ] Get channel statistics
- [ ] Unauthorized access attempts should fail

---

## 7. Response Format Examples

### Successful Comment Creation
```json
{
  "success": true,
  "message": "Comment created successfully",
  "data": {
    "id": 42,
    "text": "Great video!",
    "user": {
      "id": 5,
      "name": "John Doe",
      "avatar": "https://example.com/avatar.jpg"
    },
    "video_id": 12,
    "like_count": 0,
    "dislike_count": 0,
    "is_liked": false,
    "is_own": true,
    "reply_count": 0,
    "created_at": "2025-11-06T15:30:00Z"
  }
}
```

### Successful Watch History Update
```json
{
  "success": true,
  "message": "Watch history recorded",
  "data": {
    "id": 123,
    "video_id": 12,
    "watch_duration_ms": 45000,
    "video_position_ms": 45000,
    "completed": false,
    "watch_percentage": 42.5,
    "watched_at": "2025-11-06T15:30:00Z"
  }
}
```

### Validation Error
```json
{
  "success": false,
  "message": "Validation failed",
  "error": "VALIDATION_ERROR",
  "errors": {
    "comment_text": ["The comment text field is required."],
    "video_id": ["The video id must be a valid video."]
  }
}
```

### Authorization Error
```json
{
  "success": false,
  "message": "You cannot modify this comment",
  "error": "FORBIDDEN"
}
```

---

## 8. File Locations Summary

### Core Architecture Files
```
JewTubePanel/app/Http/Controllers/Api/V1/
├── BaseApiController.php        - Base response formatting
├── VideoController.php          - Read operations (19 endpoints)
├── ChannelController.php        - Channel operations (8 endpoints)
└── CategoryController.php       - Category operations (3 endpoints)

JewTubePanel/app/Http/Middleware/
└── AuthenticateFirebaseToken.php - Firebase token verification

JewTubePanel/routes/
└── api.php                      - API route definitions

JewTubePanel/app/Models/
├── PlatformUser.php            - User model
├── PlatformVideo.php           - Video model (Searchable)
├── PlatformChannel.php         - Channel model (Searchable)
├── PlatformComment.php         - Comment model
├── WatchHistory.php            - Watch tracking
├── VideoLike.php               - Video likes/dislikes
├── CommentLike.php             - Comment likes/dislikes
└── Subscription.php            - Channel subscriptions

JewTubePanel/database/migrations/
├── 2025_10_30_214924_create_platform_users_table.php
├── 2025_10_30_214925_create_platform_channels_table.php
├── 2025_10_30_214927_create_platform_videos_table.php
├── 2025_10_30_214928_create_platform_comments_table.php
├── 2025_10_30_214930_create_subscriptions_table.php
├── 2025_10_30_214931_create_watch_history_table.php
├── 2025_10_30_214932_create_video_likes_table.php
└── 2025_10_30_214934_create_comment_likes_table.php
```

---

## 9. Next Steps for Phase 2 Implementation

### Priority 1: Comments System
1. Create `CommentController.php` in `Api/V1/`
2. Implement all 8 comment endpoints
3. Add comment notification system
4. Test nested replies

### Priority 2: Watch History Enhancement
1. Enhance existing watch history endpoints
2. Add continue-watching functionality
3. Add watch duration tracking
4. Test resume functionality

### Priority 3: Video Management
1. Create video owner endpoints (update, delete)
2. Implement visibility controls
3. Add category management
4. Test authorization

### Priority 4: Channel Management
1. Create channel update endpoints
2. Add avatar/banner upload
3. Implement notification settings
4. Test ownership verification

---

## 10. Key Metrics & Limits

| Item | Value | Notes |
|------|-------|-------|
| Max per_page | 50 | Comments, videos, channels |
| Default per_page | 20 | Standard pagination size |
| Comment max length | 5000 | Reasonable limit |
| Comment min length | 1 | At least one character |
| Video title max | 200 | Metadata field |
| Channel name max | 100 | Account field |
| Description max | 5000 | Full description |
| Request timeout | Standard Laravel | 60 seconds typically |

---

## 11. Algolia Integration Notes

**Current Implementation:**
- `VideoController::search()` - Uses Algolia with database fallback
- `ChannelController::search()` - Uses Algolia with database fallback
- Both models implement `Searchable` trait
- Fallback: If Algolia empty, queries database with LIKE

**For Phase 2:**
- Comment search might not need Algolia (comments are short)
- Video management should trigger re-indexing
- Consider batch operations for indexing

---

## 12. Caching Opportunities (Future Enhancement)

While not required for Phase 2, consider for Phase 3:
- Cache category lists (rarely change)
- Cache trending videos (refresh hourly)
- Cache channel subscriber counts (expensive query)
- Use Redis for session data

---

**Document Version:** 1.0  
**Last Updated:** November 6, 2025  
**Status:** Ready for Phase 2 Implementation
