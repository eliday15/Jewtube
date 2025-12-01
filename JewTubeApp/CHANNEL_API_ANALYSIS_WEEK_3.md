# Channel API Analysis - Week 3 Status Report

**Date:** November 6, 2025  
**Phase:** Phase 2 - Mobile API Implementation  
**Focus:** Channel API Endpoints for Flutter Mobile App

---

## Executive Summary

The Channel API in Laravel backend has **foundational endpoints implemented** for viewing and subscribing to channels. However, **channel creation, editing, and deletion operations are completely missing** from the mobile API. The Platform-level UI controllers exist but lack API equivalents.

**Current Status:** ~50% Complete
- ✅ 7 Read/View endpoints operational
- ❌ 0 Create/Update/Delete endpoints
- ⚠️ File upload patterns exist but not integrated for channel media

---

## Part 1: Existing Channel API Endpoints

### File Location
**Controller:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php`

**Route Prefix:** `/api/v1/channels`

### Implemented Endpoints (7 Total)

#### 1. **Get All Channels (Browse)**
```
GET /api/v1/channels/
Method: ChannelController::index()
Authentication: Required (Firebase token)
Status Code: 200 OK

Response:
{
  "success": true,
  "message": "Channels retrieved successfully",
  "data": [
    {
      "id": "channel-uuid",
      "firebase_id": "firestore-id",
      "name": "Channel Name",
      "description": "...",
      "avatar_url": "https://cloudfront.../avatar.png",
      "subscriber_count": 150,
      "video_count": 42,
      "is_subscribed": false
    }
  ],
  "pagination": {...}
}
```
**Behavior:** 
- Returns all approved channels sorted by subscriber count (descending)
- Paginated (default 20, max 50 per page)
- Includes subscription status for authenticated user

---

#### 2. **Search Channels**
```
GET /api/v1/channels/search?q=query&per_page=20
Method: ChannelController::search()
Authentication: Required
Status Code: 200 OK
```
**Behavior:**
- Primary: Algolia search with Scout (if available)
- Fallback: Database LIKE search on channel_name, ordered by subscriber_count
- Returns approved channels only
- Includes subscription status

---

#### 3. **Get Channel Details (Show)**
```
GET /api/v1/channels/{id}
Method: ChannelController::show($id)
Authentication: Required
Status Code: 200/404

Success Response:
{
  "success": true,
  "message": "Channel retrieved successfully",
  "data": {
    "id": "channel-uuid",
    "firebase_id": "firestore-id",
    "name": "Channel Name",
    "description": "...",
    "avatar_url": "https://cloudfront.../avatar.png",
    "subscriber_count": 150,
    "fake_subscribers": 0,
    "video_count": 42,
    "status": "approved",
    "is_subscribed": false,
    "created_at": "2025-01-01T12:00:00Z"
  }
}
```
**Behavior:**
- Only shows approved channels
- Includes detailed metadata not in list view
- Checks if user is subscribed to this channel

---

#### 4. **Get Channel Videos (Paginated)**
```
GET /api/v1/channels/{id}/videos?per_page=20
Method: ChannelController::videos($request, $id)
Authentication: Required
Status Code: 200/404

Response:
{
  "success": true,
  "message": "Channel videos retrieved successfully",
  "data": [
    {
      "id": "video-uuid",
      "firebase_id": "firestore-id",
      "title": "Video Title",
      "description": "...",
      "thumbnail_url": "...",
      "duration_ms": 120000,
      "formatted_duration": "2:00",
      "view_count": 1500,
      "formatted_views": "1.5K",
      "like_count": 42,
      "comment_count": 12,
      "is_audio_only": false,
      "upload_time": "2025-01-01T12:00:00Z",
      "channel": {
        "id": "...",
        "firebase_id": "...",
        "name": "...",
        "avatar_url": "..."
      }
    }
  ],
  "pagination": {...}
}
```
**Behavior:**
- Returns only public, approved, non-deleted videos
- Ordered by upload_time (descending)
- Includes full video details with channel info

---

#### 5. **Subscribe/Unsubscribe Channel**
```
POST /api/v1/channels/{id}/subscribe
Method: ChannelController::toggleSubscription($request, $id)
Authentication: REQUIRED
Status Code: 200/401/404

Request Body: {} (empty)

Success Response (Subscribed):
{
  "success": true,
  "message": "Subscribed to channel",
  "data": {
    "is_subscribed": true,
    "subscriber_count": 151
  }
}

Success Response (Unsubscribed):
{
  "success": true,
  "message": "Unsubscribed from channel",
  "data": {
    "is_subscribed": false,
    "subscriber_count": 150
  }
}
```
**Behavior:**
- Toggles subscription state (subscribe if not subscribed, unsubscribe if subscribed)
- Automatically increments/decrements subscriber_count on the channel
- Creates/deletes Subscription model entries
- Returns updated subscription status and subscriber count

---

#### 6. **Get User's Subscriptions**
```
GET /api/v1/channels/subscriptions/me
Method: ChannelController::subscriptions($request)
Authentication: REQUIRED
Status Code: 200/401

Response:
{
  "success": true,
  "message": "Subscriptions retrieved successfully",
  "data": [
    {
      "id": "channel-uuid",
      "firebase_id": "firestore-id",
      "name": "Subscribed Channel",
      "description": "...",
      "avatar_url": "...",
      "subscriber_count": 200,
      "video_count": 85,
      "is_subscribed": true
    }
  ],
  "pagination": {...}
}
```
**Behavior:**
- Returns only channels the authenticated user is subscribed to
- Ordered by subscription date (descending)
- Always has is_subscribed=true in response
- Paginated

---

#### 7. **Get Subscription Feed (Videos from Subscribed Channels)**
```
GET /api/v1/channels/feed/subscriptions
Method: ChannelController::subscriptionFeed($request)
Authentication: REQUIRED
Status Code: 200/401

Response:
{
  "success": true,
  "message": "Subscription feed retrieved successfully",
  "data": [
    {
      "id": "video-uuid",
      "firebase_id": "firestore-id",
      "title": "New Video",
      "description": "...",
      "thumbnail_url": "...",
      "duration_ms": 120000,
      "formatted_duration": "2:00",
      "view_count": 500,
      "formatted_views": "500",
      "like_count": 20,
      "comment_count": 5,
      "is_audio_only": false,
      "upload_time": "2025-01-01T12:00:00Z",
      "channel": {...}
    }
  ],
  "pagination": {...}
}
```
**Behavior:**
- Returns videos from ALL channels the user is subscribed to
- Ordered by upload_time (descending)
- Acts like a "home feed" for subscribed content
- Returns empty paginator if user has no subscriptions

---

## Part 2: Missing Channel API Endpoints

### Critical Missing CRUD Operations

#### 1. **Create Channel** ❌
```
POST /api/v1/channels/
Method: MISSING
Authentication: REQUIRED
Request Body:
{
  "channel_name": "My New Channel",
  "description": "Channel description",
  "avatar": File (multipart/form-data),
  "banner": File (multipart/form-data)
}

Expected Response:
{
  "success": true,
  "message": "Channel created successfully",
  "data": {
    "id": "channel-uuid",
    "firebase_id": "firestore-id",
    "name": "My New Channel",
    "description": "...",
    "avatar_url": "https://cloudfront.../avatar.png",
    "banner_url": "https://cloudfront.../banner.png",
    "subscriber_count": 0,
    "video_count": 0,
    "status": "pending",
    "is_subscribed": false
  }
}
```

**What Needs to Happen:**
1. Validate channel_name (required, unique per user?, length limits)
2. Validate description (optional, length limits)
3. Upload avatar file to S3 if provided → `/channels/{channel_id}/avatar.png`
4. Upload banner file to S3 if provided → `/channels/{channel_id}/banner.png`
5. Create PlatformChannel record in database with:
   - owner_id = authenticated user
   - status = "pending" (awaits admin approval)
   - firebase_id = generated UUID
   - profile_url = S3 avatar URL
   - banner_url = S3 banner URL
6. Return channel with subscription status

---

#### 2. **Update Channel** ❌
```
PUT /api/v1/channels/{id}
Method: MISSING
Authentication: REQUIRED (Owner only)
Request Body:
{
  "channel_name": "Updated Name",
  "description": "Updated description",
  "avatar": File (optional),
  "banner": File (optional)
}

Expected Status: 200 OK / 403 Forbidden / 404 Not Found
```

**What Needs to Happen:**
1. Verify authenticated user owns the channel
2. Validate input data (same as create)
3. If avatar provided: upload new avatar, optionally delete old avatar
4. If banner provided: upload new banner, optionally delete old banner
5. Update PlatformChannel record with new data
6. Return updated channel details

---

#### 3. **Delete Channel** ❌
```
DELETE /api/v1/channels/{id}
Method: MISSING
Authentication: REQUIRED (Owner only)
Status Code: 204 No Content / 403 Forbidden / 404 Not Found
```

**What Needs to Happen:**
1. Verify authenticated user owns the channel
2. Soft delete the channel (uses SoftDeletes trait already in model)
3. Optionally delete associated S3 files (avatar, banner)
4. Update any foreign key references (videos, subscriptions)
5. Return 204 No Content on success

---

#### 4. **Get My Channels** ❌
```
GET /api/v1/channels/me
Method: MISSING
Authentication: REQUIRED
Status Code: 200 OK

Response:
{
  "success": true,
  "message": "Your channels retrieved successfully",
  "data": [
    {
      "id": "channel-uuid",
      "firebase_id": "firestore-id",
      "name": "My Channel",
      "description": "...",
      "avatar_url": "...",
      "subscriber_count": 150,
      "video_count": 42,
      "status": "pending|approved|rejected|suspended",
      "rejection_reasons": ["Reason 1", "Reason 2"],
      "is_verified": false,
      "is_subscribed": true,
      "created_at": "2025-01-01T12:00:00Z",
      "approved_at": "2025-01-05T12:00:00Z" (if approved)
    }
  ],
  "pagination": {...}
}
```

**Behavior:**
- Returns ALL channels owned by authenticated user (including pending/rejected)
- Important for channel owner to see approval status
- Unlike index() which only shows approved channels
- Includes rejection_reasons if status is "rejected"

---

#### 5. **Get My Channel Details (With Edit Data)** ❌
```
GET /api/v1/channels/{id}/edit
OR
GET /api/v1/channels/{id}?expand=full
Method: MISSING
Authentication: REQUIRED (Owner only)
Status Code: 200 OK / 403 Forbidden / 404 Not Found

Response:
{
  "success": true,
  "message": "Channel retrieved successfully",
  "data": {
    "id": "channel-uuid",
    "firebase_id": "firestore-id",
    "name": "My Channel",
    "description": "Full description...",
    "avatar_url": "...",
    "banner_url": "...",
    "subscriber_count": 150,
    "fake_subscribers": 0,
    "video_count": 42,
    "total_views": 5000,
    "status": "pending|approved|rejected|suspended",
    "rejection_reasons": [...],
    "is_verified": false,
    "created_at": "...",
    "approved_at": "..."
  }
}
```

**Difference from show():**
- Owner can view pending/rejected channels
- Includes all metadata needed for editing (banner_url, fake_subscribers, total_views, etc.)
- Non-owners only see approved channels in show()

---

## Part 3: Data Structure Reference

### PlatformChannel Model
**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformChannel.php`

**Database Table:** `platform_channels`

**Fillable Fields:**
```php
protected $fillable = [
    'firebase_id',           // Original Firestore document ID (string, unique)
    'owner_id',             // Foreign key to platform_users
    'channel_name',         // String, max 200
    'profile_url',          // String, max 512 (S3 URL)
    'banner_url',           // String, max 512 (S3 URL)
    'description',          // Text
    'subscriber_count',     // Integer, default 0
    'fake_subscribers',     // Integer, default 0 (for display boost)
    'video_count',          // Integer, default 0
    'total_views',          // BigInteger, default 0
    'status',              // Enum: pending|approved|rejected|suspended
    'rejection_reasons',    // JSON array
    'is_verified',          // Boolean, default false
    'approved_at',          // Timestamp
    'recent_upload_time',   // Timestamp
];
```

**Key Methods:**
- `getProfileImageUrl()` - Returns CloudFront URL (converts old S3 URLs automatically)
- `getBannerUrl()` - Returns banner URL
- `getSubscriberCount()` - Returns real + fake subscribers (with boost for small channels)
- `getVideoCount()` - Returns video count
- `videos()` - HasMany relationship to PlatformVideo
- `subscribers()` - BelongsToMany relationship to PlatformUser through Subscription

**Relationships:**
```php
owner()              → PlatformUser (belongs to)
videos()             → PlatformVideo (has many)
subscriptions()      → Subscription (has many)
subscribers()        → PlatformUser (many to many through subscriptions)
```

**Soft Deletes:** ✅ Enabled (soft_deletes column exists)

---

## Part 4: S3 Integration Patterns

### Existing S3Service Implementation
**File:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/Api/S3Service.php`

**Key Methods:**

#### uploadFile($file, $path, $contentType = null)
```php
// Usage from UploadController:
$videoUrl = $this->s3Service->uploadFile(
    $request->file('video'),
    "channel-uuid/videos/video-uuid.mp4",
    'video/mp4'
);
```
**Returns:** Full CloudFront URL (e.g., `https://dpaskz9rj5m2w.cloudfront.net/...`)

#### deleteFile($filePath)
```php
$deleted = $this->s3Service->deleteFile('channel-uuid/avatar.png');
```
**Returns:** Boolean (success/failure)

#### generateTemporaryUrl(string $key, string $expiration = '5 minutes')
```php
// For presigned URLs if needed in future
$url = $this->s3Service->generateTemporaryUrl('channel-uuid/avatar.png', '24 hours');
```

### Current S3 Path Structure (From UploadController)
```
{channel_id}/videos/{video_id}.mp4              → Videos
{channel_id}/thumbnails/{video_id}.png          → Thumbnails
```

### Recommended Channel Path Structure
```
{channel_id}/avatar/{channel_id}.png            → Channel avatar
{channel_id}/banner/{channel_id}.png            → Channel banner
```

**Base URL:** `https://dpaskz9rj5m2w.cloudfront.net` (configured in PlatformChannel model)

---

## Part 5: Base Response Format

All V1 API endpoints extend `BaseApiController` and use standardized response formats:

### Success Response
```php
{
  "success": true,
  "message": "Human-readable message",
  "data": {...}
}
```

### Paginated Response
```php
{
  "success": true,
  "message": "...",
  "data": [...],
  "pagination": {
    "current_page": 1,
    "per_page": 20,
    "total": 150,
    "last_page": 8,
    "from": 1,
    "to": 20,
    "has_more": true
  }
}
```

### Error Response
```php
{
  "success": false,
  "message": "Human-readable error",
  "error": "ERROR_CODE",
  "errors": {...}  // Optional for validation errors
}
```

### HTTP Status Codes Used
- `200` - Success
- `201` - Created
- `204` - No Content (delete)
- `400` - Bad Request / Validation Error
- `401` - Unauthorized (auth required)
- `403` - Forbidden (owner verification failed)
- `404` - Not Found
- `422` - Validation Failed
- `500` - Server Error

---

## Part 6: Authentication & Authorization

### Authentication Method
- **Middleware:** `AuthenticateFirebaseToken` (verified in routes)
- **Location:** `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Middleware/`
- **How to Get User:** `$this->getAuthUser()` (inherited from BaseApiController)
- **User Model:** `PlatformUser`

### Authorization Patterns (From Existing Code)

#### Check Channel Ownership
```php
$channel = PlatformChannel::find($id);
if ($channel->owner_id !== $user->id) {
    return $this->forbiddenResponse('You do not have permission');
}
```

#### Check User Authentication
```php
$user = $this->getAuthUser();
if (!$user) {
    return $this->unauthorizedResponse('Authentication required');
}
```

#### Verify User Owns Video (From VideoController Pattern)
```php
if (!$video->is_public && (!$user || $video->channel->user_id !== $user->id)) {
    return $this->forbiddenResponse('This video is not public');
}
```

---

## Part 7: Implementation Checklist for Week 3

### Priority 1: Core CRUD (Must Have)

- [ ] **Create Channel Endpoint**
  - [ ] POST `/api/v1/channels/` implementation
  - [ ] Avatar upload to S3
  - [ ] Banner upload to S3
  - [ ] Validation for channel_name, description
  - [ ] Status set to "pending"
  - [ ] Tests

- [ ] **Get My Channels Endpoint**
  - [ ] GET `/api/v1/channels/me` implementation
  - [ ] Returns all owned channels (including pending/rejected)
  - [ ] Includes status and rejection_reasons
  - [ ] Pagination support
  - [ ] Tests

- [ ] **Update Channel Endpoint**
  - [ ] PUT `/api/v1/channels/{id}` implementation
  - [ ] Ownership verification
  - [ ] Avatar/banner upload (optional)
  - [ ] Old file cleanup (delete old avatar/banner)
  - [ ] Tests

- [ ] **Delete Channel Endpoint**
  - [ ] DELETE `/api/v1/channels/{id}` implementation
  - [ ] Soft delete using SoftDeletes
  - [ ] Ownership verification
  - [ ] Optional: Delete S3 files
  - [ ] Tests

### Priority 2: Enhancement (Should Have)

- [ ] **Get Channel Edit Data**
  - [ ] GET `/api/v1/channels/{id}/edit` or expanded show()
  - [ ] Ownership verification
  - [ ] Full metadata (banner_url, fake_subscribers, total_views)
  - [ ] Rejection reasons if rejected

- [ ] **File Upload Validation**
  - [ ] Image size limits (avatar: max 5MB, banner: max 10MB)
  - [ ] File type validation (JPG, PNG only)
  - [ ] Image dimension requirements (optional)

- [ ] **Channel Approval Workflow (View Only)**
  - [ ] Query channels by status
  - [ ] Show rejection reasons to user

### Priority 3: Testing

- [ ] Unit tests for CRUD operations
- [ ] Integration tests with S3 uploads
- [ ] Authorization tests (ownership verification)
- [ ] Validation error tests
- [ ] File upload tests
- [ ] Database constraint tests

---

## Part 8: Potential Issues & Considerations

### 1. **File Upload Handling**
- S3Service expects Laravel's UploadedFile instance
- Need proper error handling for failed uploads
- Should delete from S3 if database create fails (transaction management)
- Consider image resizing/optimization for avatars

### 2. **Channel Name Uniqueness**
- Current schema doesn't enforce uniqueness
- Decide: Should channel names be unique globally or per-user?
- May need to add unique constraint or validation logic

### 3. **Soft Deletes & Relationships**
- Using SoftDeletes on channels
- When channel is deleted, what happens to videos? (cascade? soft delete?)
- Check foreign key constraints in videos table

### 4. **Algolia Indexing**
- `toSearchableArray()` and `shouldBeSearchable()` already defined
- New channels should be indexed automatically when created
- Ensure approved channels stay in index

### 5. **Subscriber Count Accuracy**
- Currently counts real subscriptions + fake_subscribers
- Adds random boost (500-1000) for channels < 100 subscribers
- Consider if this is desired for new channels

### 6. **Video Ownership Checks**
- When deleting a channel, verify user owns all associated videos
- Or use cascade delete in foreign key constraints

### 7. **FirebaseID Generation**
- Currently uses UUID::toString()
- Ensure consistency with existing data
- Consider if firebase_id is truly needed for new records

---

## Part 9: Code Reference Guide

### Key Classes & Methods

#### BaseApiController
- `successResponse($data, $message, $statusCode)`
- `paginatedResponse($paginator, $message)`
- `errorResponse($message, $errorCode, $statusCode, $errors)`
- `validationErrorResponse($errors, $message)`
- `notFoundResponse($message)`
- `unauthorizedResponse($message)`
- `forbiddenResponse($message)`
- `serverErrorResponse($message)`
- `getAuthUser()` → PlatformUser or null

#### ChannelController (Existing Methods)
- `show($id)` → Show single approved channel
- `videos($request, $id)` → Get channel videos (paginated)
- `toggleSubscription($request, $id)` → Subscribe/unsubscribe
- `subscriptions($request)` → Get user's subscriptions
- `search($request)` → Search channels
- `index($request)` → Get all approved channels
- `subscriptionFeed($request)` → Videos from subscribed channels

#### PlatformChannel (Model)
- Relationships: `owner()`, `videos()`, `subscriptions()`, `subscribers()`
- Methods: `getProfileImageUrl()`, `getBannerUrl()`, `getSubscriberCount()`, `getVideoCount()`, `isSubscribedBy($userId)`
- Traits: `HasFactory`, `SoftDeletes`, `Searchable`

#### S3Service
- `uploadFile($file, $path, $contentType)` → Returns CloudFront URL
- `deleteFile($filePath)` → Returns boolean
- `generateTemporaryUrl($key, $expiration)` → Returns presigned URL

---

## Part 10: Files to Modify/Create

### Files to Modify
1. `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/ChannelController.php`
   - Add: `store()`, `update()`, `destroy()`, `myChannels()`, `editData()` methods

2. `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/api.php`
   - Add channel creation/update/delete routes to V1 channels group

### Files to Create (Optional)
1. Test file: `tests/Feature/Api/V1/ChannelApiTest.php`
2. Request validation: `app/Http/Requests/Api/V1/StoreChannelRequest.php`
3. Request validation: `app/Http/Requests/Api/V1/UpdateChannelRequest.php`

### Files Already in Place (No Changes Needed)
- PlatformChannel model - already has all necessary fields
- S3Service - already handles file uploads
- BaseApiController - provides response methods
- Database migrations - schema is ready

---

## Summary Table

| Endpoint | Method | Auth | Implemented | Priority | Effort |
|----------|--------|------|-------------|----------|--------|
| List all channels | GET `/channels/` | Yes | ✅ | - | - |
| Search channels | GET `/channels/search` | Yes | ✅ | - | - |
| Get channel details | GET `/channels/{id}` | Yes | ✅ | - | - |
| Get channel videos | GET `/channels/{id}/videos` | Yes | ✅ | - | - |
| Subscribe/unsubscribe | POST `/channels/{id}/subscribe` | Yes | ✅ | - | - |
| My subscriptions | GET `/channels/subscriptions/me` | Yes | ✅ | - | - |
| Subscription feed | GET `/channels/feed/subscriptions` | Yes | ✅ | - | - |
| **Create channel** | POST `/channels/` | Yes | ❌ | P1 | M |
| **Get my channels** | GET `/channels/me` | Yes | ❌ | P1 | M |
| **Update channel** | PUT `/channels/{id}` | Yes | ❌ | P1 | M |
| **Delete channel** | DELETE `/channels/{id}` | Yes | ❌ | P1 | S |
| **Get edit data** | GET `/channels/{id}/edit` | Yes | ❌ | P2 | S |

**Effort Scale:** S=Small (1-2 hours) | M=Medium (2-4 hours) | L=Large (4+ hours)

---

## Next Steps

1. **Implement Priority 1 endpoints** (Create, Read MyChannels, Update, Delete)
2. **Add validation** for channel data (name, description)
3. **Integrate S3 file uploads** for avatar/banner
4. **Add ownership verification** to all owner-only operations
5. **Write comprehensive tests** for all new endpoints
6. **Test with Flutter app** to ensure proper integration
7. **Document any changes** in API documentation

---

## Related Files for Reference

- Channel Model: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformChannel.php`
- Video Controller (example): `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/VideoController.php`
- Base Controller: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/BaseApiController.php`
- S3 Service: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/Api/S3Service.php`
- Platform UploadController (patterns): `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/UploadController.php`
- Database Migration: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/database/migrations/2025_10_30_214925_create_platform_channels_table.php`
- API Routes: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/api.php` (lines 167-180)
