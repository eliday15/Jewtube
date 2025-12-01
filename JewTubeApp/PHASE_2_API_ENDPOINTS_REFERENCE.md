# Phase 2 API Endpoints Complete Reference

**Comprehensive Endpoint Map for Backend Development**

---

## Currently Implemented Endpoints (Phase 1 Complete)

### Video Endpoints (7 implemented)

```
GET     /v1/videos
        - Get home feed (paginated)
        - Response: 20 videos by default, max 50
        - Auth: Optional
        - Filters: public, approved, not deleted
        - Sort: By upload_time DESC

GET     /v1/videos/trending
        - Get trending videos
        - Response: Sorted by view_count DESC
        - Auth: Optional
        - Filters: public, approved, not deleted

GET     /v1/videos/{id}
        - Get single video details
        - Response: Full video with channel info
        - Auth: Optional (checks public/ownership)
        - Includes: is_liked status if authenticated

GET     /v1/videos/category/{categoryId}
        - Get videos by category
        - Response: Paginated videos
        - Auth: Optional
        - Filters: category_id, public, approved

GET     /v1/videos/search?q={query}
        - Search videos (Algolia + fallback)
        - Params: q (required), per_page, category_id, audio_only
        - Response: Paginated results
        - Auth: Optional

POST    /v1/videos/{id}/view
        - Increment view count
        - Auto-records watch history if authenticated
        - Response: Updated view count
        - Auth: Required

POST    /v1/videos/{id}/like
        - Toggle like/unlike
        - Updates video like_count
        - Response: is_liked status, count
        - Auth: Required

GET     /v1/videos/liked/me
        - Get user's liked videos
        - Response: Paginated list of liked videos
        - Auth: Required

GET     /v1/videos/history/me
        - Get user's watch history
        - Response: Paginated list with metadata
        - Auth: Required
```

---

### Channel Endpoints (8 implemented)

```
GET     /v1/channels
        - Get all approved channels
        - Response: Paginated, sorted by subscriber_count DESC
        - Auth: Optional (checks subscription status)
        - Filters: status = 'approved'

GET     /v1/channels/{id}
        - Get channel details
        - Response: Full channel info with is_subscribed
        - Auth: Optional
        - Includes: subscriber count, video count, status

GET     /v1/channels/{id}/videos
        - Get channel's videos
        - Response: Paginated videos
        - Auth: Optional
        - Filters: channel_id, public, approved, not deleted

POST    /v1/channels/{id}/subscribe
        - Toggle subscription
        - Updates channel subscriber_count
        - Response: is_subscribed, new count
        - Auth: Required

GET     /v1/channels/subscriptions/me
        - Get user's subscribed channels
        - Response: Paginated list of channels
        - Auth: Required
        - Sort: By subscription date DESC

GET     /v1/channels/search?q={query}
        - Search channels (Algolia + fallback)
        - Params: q (required), per_page
        - Response: Paginated results with subscription status
        - Auth: Optional

GET     /v1/channels/feed/subscriptions
        - Get subscription feed (videos from subscribed channels)
        - Response: Paginated videos
        - Auth: Required
        - Sort: By upload_time DESC
        - Filter: Only from subscribed channels

GET     /v1/channels/index
        - Alternative list endpoint
        - Same as GET /v1/channels
```

---

### Category Endpoints (3 implemented)

```
GET     /v1/categories
        - Get all categories
        - Response: Array of all categories
        - Auth: Optional
        - No pagination (typically few categories)
        - Each includes: id, name, video_count

GET     /v1/categories/{id}
        - Get single category
        - Response: Category with video count
        - Auth: Optional

GET     /v1/categories/{id}/videos
        - Get videos in category
        - Response: Paginated videos
        - Auth: Optional
        - Filters: category_id, public, approved, not deleted
```

---

## Phase 2: Endpoints to Implement

### Priority 1: Comments System (8 endpoints)

```
POST    /v1/videos/{videoId}/comments          ⚠️ NEW
        Purpose: Create a comment on video
        Auth: Required
        Request Body:
        {
            "comment_text": "string (1-5000 chars)",
            "parent_id": "integer (optional, for nested replies)"
        }
        Response:
        {
            "success": true,
            "data": {
                "id": 42,
                "text": "Great video!",
                "user": { "id": 5, "name": "...", "avatar": "..." },
                "video_id": 12,
                "like_count": 0,
                "is_liked": false,
                "is_own": true,
                "reply_count": 0,
                "created_at": "2025-11-06T15:30:00Z"
            }
        }
        Status: 201 Created
        Validation:
        - comment_text: required, string, 1-5000 chars
        - parent_id: optional, must exist if provided

GET     /v1/videos/{videoId}/comments          ⚠️ NEW
        Purpose: Get all comments for a video
        Auth: Optional
        Params: per_page (default 20, max 50), page
        Response: Paginated array of comments
        Status: 200 OK
        Filters:
        - Only top-level comments (parent_id = null)
        - Ordered by created_at DESC
        - Include author info and like counts

GET     /v1/comments/{id}                       ⚠️ NEW
        Purpose: Get single comment with details
        Auth: Optional
        Response: Full comment with nested replies
        Status: 200 OK
        Includes: user info, like counts, reply count

PUT     /v1/comments/{id}                       ⚠️ NEW
        Purpose: Update comment (owner or admin)
        Auth: Required
        Request Body:
        {
            "comment_text": "string (1-5000 chars)"
        }
        Response: Updated comment object
        Status: 200 OK
        Validation:
        - User must be comment owner or admin
        - comment_text: required, 1-5000 chars

DELETE  /v1/comments/{id}                       ⚠️ NEW
        Purpose: Delete comment (owner or admin)
        Auth: Required
        Response: Success message
        Status: 200 OK
        Effects:
        - Decrements video comment_count
        - Deletes comment and all nested replies

POST    /v1/comments/{id}/like                  ⚠️ NEW
        Purpose: Like/unlike comment
        Auth: Required
        Request Body:
        {
            "like_type": "like" or "dislike"
        }
        Response:
        {
            "is_liked": boolean,
            "like_count": integer,
            "dislike_count": integer
        }
        Status: 200 OK
        Effect: Creates/toggles CommentLike record

GET     /v1/comments/{id}/replies               ⚠️ NEW
        Purpose: Get nested replies to a comment
        Auth: Optional
        Params: per_page (default 20, max 50), page
        Response: Paginated array of replies
        Status: 200 OK

POST    /v1/comments/{id}/replies               ⚠️ NEW
        Purpose: Create nested reply to comment
        Auth: Required
        Request Body:
        {
            "comment_text": "string (1-5000 chars)"
        }
        Response: New reply comment object
        Status: 201 Created
        Effect: Sets parent_id to {id}
```

---

### Priority 2: Watch History (5 endpoints)

```
POST    /v1/videos/{videoId}/watch-history     ⚠️ NEW
        Purpose: Record/update watch progress
        Auth: Required
        Request Body:
        {
            "watch_duration_ms": integer (milliseconds watched),
            "video_position_ms": integer (current playback position),
            "completed": boolean (whether fully watched)
        }
        Response:
        {
            "id": 123,
            "watch_percentage": 42.5,
            "watch_duration_seconds": 45,
            "watched_at": "2025-11-06T15:30:00Z"
        }
        Status: 200 OK or 201 Created
        Effect: updateOrCreate by (user_id, video_id)

GET     /v1/videos/continue-watching            ⚠️ NEW (NEW ROUTE)
        Purpose: Get videos user started but not finished
        Auth: Required
        Params: per_page (default 20, max 50)
        Response: Paginated videos with resume position
        Status: 200 OK
        Filter: completed = false, ordered by watched_at DESC

DELETE  /v1/videos/history                      ⚠️ NEW
        Purpose: Clear all watch history for user
        Auth: Required
        Response: Success message with deleted count
        Status: 200 OK
        Effect: Deletes all WatchHistory records for user

PUT     /v1/watch-history/{id}                  ⚠️ NEW
        Purpose: Update specific watch history entry
        Auth: Required
        Request Body:
        {
            "watch_duration_ms": integer,
            "video_position_ms": integer,
            "completed": boolean
        }
        Response: Updated watch history
        Status: 200 OK
        Validation: User must own the record

GET     /v1/videos/{videoId}/my-history        ⚠️ NEW
        Purpose: Get watch history for specific video
        Auth: Required
        Response: Single watch history entry
        Status: 200 OK
```

---

### Priority 3: Video Management (5 endpoints)

```
POST    /v1/videos                              ⚠️ NEW
        Purpose: Create new video (owner)
        Auth: Required
        Request Body:
        {
            "video_title": "string (1-200 chars)",
            "description": "string (max 5000)",
            "category_id": "string",
            "video_url": "string (CloudFront URL)",
            "audio_url": "string (optional)",
            "thumbnail_url": "string",
            "duration_ms": integer,
            "is_audio_only": boolean,
            "is_public": boolean (default false),
            "language": "string (optional)"
        }
        Response: Created video object
        Status: 201 Created
        Authorization: User must be channel owner
        Validation:
        - video_title: required, 1-200 chars
        - category_id: required, must exist
        - All URLs must be valid CloudFront URLs

PUT     /v1/videos/{id}                         ⚠️ NEW
        Purpose: Update video metadata (owner)
        Auth: Required
        Request Body: (all optional)
        {
            "video_title": "string",
            "description": "string",
            "category_id": "string",
            "is_audio_only": boolean
        }
        Response: Updated video object
        Status: 200 OK
        Authorization: User must be owner
        Validation: Standard field validation

DELETE  /v1/videos/{id}                         ⚠️ NEW
        Purpose: Delete video (owner)
        Auth: Required
        Response: Success message
        Status: 200 OK
        Authorization: User must be owner
        Effect: Soft delete (is_deleted = true)

GET     /v1/my-videos                           ⚠️ NEW
        Purpose: Get videos user owns
        Auth: Required
        Params: per_page, page, category_id (optional)
        Response: Paginated videos
        Status: 200 OK
        Filter: channel.owner_id = current user
        Includes: all videos regardless of status

POST    /v1/videos/{id}/visibility              ⚠️ NEW
        Purpose: Toggle video public/private
        Auth: Required
        Request Body:
        {
            "is_public": boolean
        }
        Response: Updated visibility status
        Status: 200 OK
        Authorization: User must be owner
```

---

### Priority 4: Channel Management (5 endpoints)

```
PUT     /v1/channels/{id}                       ⚠️ NEW
        Purpose: Update channel info (owner)
        Auth: Required
        Request Body: (all optional)
        {
            "channel_name": "string (1-100 chars)",
            "description": "string (max 2000)",
            "is_verified": boolean
        }
        Response: Updated channel object
        Status: 200 OK
        Authorization: User must be channel owner
        Validation:
        - channel_name: 1-100 chars if provided
        - description: max 2000 chars if provided

POST    /v1/channels/{id}/avatar                ⚠️ NEW
        Purpose: Upload channel avatar
        Auth: Required
        Request: multipart/form-data
        Form Field: "avatar" (file, PNG/JPG max 5MB)
        Response:
        {
            "url": "https://dpaskz9rj5m2w.cloudfront.net/...",
            "message": "Avatar uploaded"
        }
        Status: 200 OK
        Authorization: User must be channel owner
        Effect: Uploads to S3 via CloudFront path

POST    /v1/channels/{id}/banner                ⚠️ NEW
        Purpose: Upload channel banner
        Auth: Required
        Request: multipart/form-data
        Form Field: "banner" (file, PNG/JPG max 10MB)
        Response: URL to uploaded banner
        Status: 200 OK
        Authorization: User must be channel owner

GET     /v1/channels/{id}/notifications        ⚠️ NEW
        Purpose: Get channel notifications settings
        Auth: Required
        Response:
        {
            "notifications_enabled": boolean,
            "subscribed_at": "datetime"
        }
        Status: 200 OK
        Filter: For current user's subscription

PUT     /v1/channels/{id}/notification-settings ⚠️ NEW
        Purpose: Update notification preferences
        Auth: Required
        Request Body:
        {
            "notifications_enabled": boolean
        }
        Response: Updated settings
        Status: 200 OK
        Effect: Updates Subscription.notifications_enabled
```

---

## Response Status Code Reference

| Code | Meaning | Use Case |
|------|---------|----------|
| 200 | OK | Successful GET, PUT, DELETE |
| 201 | Created | Successful POST creating resource |
| 400 | Bad Request | Invalid input data |
| 401 | Unauthorized | Missing/invalid auth token |
| 403 | Forbidden | Auth ok but no permission |
| 404 | Not Found | Resource doesn't exist |
| 422 | Validation | Field validation failed |
| 500 | Server Error | Internal error |

---

## Common Query Parameters

### Pagination
```
per_page: integer (default 20, max 50)
page: integer (default 1)

Response includes pagination object:
{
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

### Search
```
q: string (search query, required)
per_page: integer (default 20)
page: integer (default 1)
category_id: string (optional filter)
audio_only: boolean (optional filter)
```

### Sorting
```
Implemented by controller:
- Videos: uploaded_at DESC (home), view_count DESC (trending)
- Channels: subscriber_count DESC
- Comments: created_at DESC
```

---

## Authentication Header

All endpoints marked with ⚠️ require:

```
Authorization: Bearer <firebase-id-token>
```

Exceptions:
- `GET /v1/videos/*` - Optional
- `GET /v1/channels/*` (list) - Optional
- `GET /v1/categories/*` - Optional
- `GET /v1/videos/{id}` - Optional (respects privacy)

Endpoints marked "Required" will return:
```json
{
    "success": false,
    "message": "Authentication required",
    "error": "UNAUTHORIZED"
}
```

---

## Error Response Examples

### Validation Error
```json
{
    "success": false,
    "message": "Validation failed",
    "error": "VALIDATION_ERROR",
    "errors": {
        "comment_text": ["The comment text field is required."],
        "parent_id": ["The parent id must be a valid comment."]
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

### Not Found Error
```json
{
    "success": false,
    "message": "Comment not found",
    "error": "NOT_FOUND"
}
```

### Server Error
```json
{
    "success": false,
    "message": "Failed to create comment",
    "error": "SERVER_ERROR"
}
```

---

## URL Patterns Summary

### Videos
```
GET     /v1/videos
GET     /v1/videos/trending
GET     /v1/videos/search
GET     /v1/videos/{id}
GET     /v1/videos/category/{categoryId}
POST    /v1/videos/{id}/view
POST    /v1/videos/{id}/like
GET     /v1/videos/liked/me
GET     /v1/videos/history/me

POST    /v1/videos
PUT     /v1/videos/{id}
DELETE  /v1/videos/{id}
GET     /v1/my-videos
POST    /v1/videos/{id}/visibility
POST    /v1/videos/{id}/watch-history
GET     /v1/videos/continue-watching
DELETE  /v1/videos/history
```

### Channels
```
GET     /v1/channels
GET     /v1/channels/{id}
GET     /v1/channels/{id}/videos
GET     /v1/channels/search
POST    /v1/channels/{id}/subscribe
GET     /v1/channels/subscriptions/me
GET     /v1/channels/feed/subscriptions

PUT     /v1/channels/{id}
POST    /v1/channels/{id}/avatar
POST    /v1/channels/{id}/banner
GET     /v1/channels/{id}/notifications
PUT     /v1/channels/{id}/notification-settings
```

### Comments
```
POST    /v1/videos/{videoId}/comments
GET     /v1/videos/{videoId}/comments
GET     /v1/comments/{id}
PUT     /v1/comments/{id}
DELETE  /v1/comments/{id}
POST    /v1/comments/{id}/like
GET     /v1/comments/{id}/replies
POST    /v1/comments/{id}/replies
```

### Watch History
```
POST    /v1/videos/{videoId}/watch-history
GET     /v1/videos/continue-watching
DELETE  /v1/videos/history
PUT     /v1/watch-history/{id}
GET     /v1/videos/{videoId}/my-history
```

### Categories
```
GET     /v1/categories
GET     /v1/categories/{id}
GET     /v1/categories/{id}/videos
```

---

## Implementation Checklist

For each ⚠️ NEW endpoint:

- [ ] Create or enhance controller method
- [ ] Define route in `routes/api.php`
- [ ] Add input validation
- [ ] Add authentication check
- [ ] Add authorization check
- [ ] Implement response formatting
- [ ] Add error handling with logging
- [ ] Test with valid inputs
- [ ] Test with invalid inputs
- [ ] Test authorization scenarios
- [ ] Add docstring comments
- [ ] Update this reference if needed

---

**Total Endpoints:**
- Currently Implemented: 18
- Phase 2 Planned: 23
- Total After Phase 2: 41

**Ready to begin Phase 2 implementation!**

Generated: November 6, 2025
