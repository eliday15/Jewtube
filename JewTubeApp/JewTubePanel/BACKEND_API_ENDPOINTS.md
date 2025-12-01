# Backend API Endpoints - Interactive Operations

This document provides a comprehensive mapping of all interactive backend endpoints that can be used for optimistic UI updates in the JewTube platform.

## Overview

The platform uses Laravel routes with JSON responses for interactive operations. All authenticated routes require the `auth:platform` middleware and CSRF token protection.

---

## 1. SUBSCRIPTION OPERATIONS

### Subscribe to Channel
- **Route:** `POST /subscribe/{channelId}`
- **Controller:** `Platform\SubscriptionController@subscribe`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /subscribe/{channelId}
Headers: {
    'X-CSRF-TOKEN': token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
}
```

**Response (Success):**
```json
{
    "success": true,
    "message": "Subscribed successfully",
    "subscriberCount": 1234
}
```

**Response (Error - Already Subscribed):**
```json
{
    "success": false,
    "message": "Already subscribed"
}
```

**Response (Error - Not Authenticated):**
```json
{
    "success": false,
    "message": "Please login"
}
// Status: 401
```

**Backend Operations:**
1. Adds `channelId` to user's `subscribedTo` array in NormalUser document
2. Adds `userId` to channel's `subscriberlist` array
3. Updates channel's `subscribersCount` = count(subscriberlist) + fakeSubscribers
4. Updates both Firestore documents

**Optimistic UI Suitability:** ✅ **EXCELLENT**
- Predictable outcome
- Clear success/failure states
- Returns updated subscriber count
- Safe to revert on failure

---

### Unsubscribe from Channel
- **Route:** `POST /unsubscribe/{channelId}`
- **Controller:** `Platform\SubscriptionController@unsubscribe`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /unsubscribe/{channelId}
Headers: {
    'X-CSRF-TOKEN': token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
}
```

**Response (Success):**
```json
{
    "success": true,
    "message": "Unsubscribed successfully",
    "subscriberCount": 1233
}
```

**Response (Error - Not Subscribed):**
```json
{
    "success": false,
    "message": "Not subscribed"
}
```

**Backend Operations:**
1. Removes `channelId` from user's `subscribedTo` array
2. Removes `userId` from channel's `subscriberlist` array
3. Updates channel's `subscribersCount`
4. Updates both Firestore documents

**Optimistic UI Suitability:** ✅ **EXCELLENT**
- Predictable outcome
- Returns updated subscriber count
- Safe to revert on failure

---

## 2. VIDEO LIKE/DISLIKE OPERATIONS

### Like Video
- **Route:** `POST /like/{videoId}`
- **Controller:** `Platform\VideoController@like`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /like/{videoId}
Headers: {
    'X-CSRF-TOKEN': token
}
```

**Response:**
```json
{
    "success": true,
    "liked": true
}
```

**Backend Operations:**
⚠️ **PLACEHOLDER IMPLEMENTATION** - Currently returns success without database operations

**Optimistic UI Suitability:** ⚠️ **NEEDS IMPLEMENTATION**
- Backend logic not implemented
- Should update video's `likedBy` array
- Should remove from `dislikedBy` if present
- Should return updated counts

---

### Dislike Video
- **Route:** `POST /dislike/{videoId}`
- **Controller:** `Platform\VideoController@dislike`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /dislike/{videoId}
Headers: {
    'X-CSRF-TOKEN': token
}
```

**Response:**
```json
{
    "success": true,
    "disliked": true
}
```

**Backend Operations:**
⚠️ **PLACEHOLDER IMPLEMENTATION** - Currently returns success without database operations

**Optimistic UI Suitability:** ⚠️ **NEEDS IMPLEMENTATION**
- Backend logic not implemented
- Should update video's `dislikedBy` array
- Should remove from `likedBy` if present
- Should return updated counts

---

## 3. COMMENT OPERATIONS

### Create Comment
- **Route:** `POST /comment`
- **Controller:** `Platform\CommentController@store`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /comment
Headers: {
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': token
}
Body: {
    "videoId": "video123",
    "content": "Great video!"
}
```

**Response (Success):**
```json
{
    "success": true,
    "message": "Comment submitted successfully and is pending approval",
    "comment": {
        "id": "uuid-string",
        "status": "underreview"
    }
}
```

**Response (Validation Error):**
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "content": ["The content field is required."]
    }
}
// Status: 422
```

**Backend Operations:**
1. Validates: `videoId` (required), `content` (required, max:500)
2. Generates UUID for comment ID
3. Creates comment document with status='underreview'
4. Saves to Firestore `comments` collection

**Comment Structure:**
```javascript
{
    id: "uuid",
    videoId: "videoId",      // camelCase
    userId: "userId",        // camelCase
    comment: "content",      // field name is 'comment' not 'content'
    likedBy: [],
    dislikedBy: [],
    commentTime: "2024-01-01T00:00:00Z",
    edited: false,
    status: "underreview"    // or "approved" or "rejected"
}
```

**Optimistic UI Suitability:** ⚠️ **PARTIAL**
- Comment requires admin approval (status: 'underreview')
- Won't appear immediately for other users
- Can show pending state for current user
- Good for showing "pending approval" UI

---

### Delete Comment
- **Route:** `DELETE /comment/{id}`
- **Controller:** `Platform\CommentController@destroy`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
DELETE /comment/{id}
Headers: {
    'X-CSRF-TOKEN': token,
    'Accept': 'application/json'
}
```

**Response (Success):**
```json
{
    "success": true,
    "message": "Comment deleted successfully"
}
```

**Response (Error - Not Found):**
```json
{
    "success": false,
    "message": "Comment not found"
}
// Status: 404
```

**Response (Error - Unauthorized):**
```json
{
    "success": false,
    "message": "Unauthorized"
}
// Status: 403
```

**Backend Operations:**
1. Verifies user owns the comment (`comment.userId === user.getUid()`)
2. Deletes comment from Firestore

**Optimistic UI Suitability:** ✅ **EXCELLENT**
- Immediate visual feedback
- Can animate removal
- Easy to rollback on error
- Current implementation in watch.blade.php has optimistic delete with rollback

---

### Like Comment
- **Route:** `POST /comment/{id}/like`
- **Controller:** `Platform\CommentController@like`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /comment/{id}/like
Headers: {
    'X-CSRF-TOKEN': token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
}
```

**Response (Success - Liked):**
```json
{
    "success": true,
    "liked": true,
    "likesCount": 15,
    "dislikesCount": 2
}
```

**Response (Success - Unliked):**
```json
{
    "success": true,
    "liked": false,
    "likesCount": 14,
    "dislikesCount": 2
}
```

**Response (Error - Pending Comment):**
```json
{
    "success": false,
    "message": "Cannot like pending comment"
}
// Status: 403
```

**Backend Operations:**
1. Checks comment status is 'approved' (pending comments cannot be liked)
2. Removes userId from `dislikedBy` array if present
3. Toggles userId in `likedBy` array
4. Updates Firestore
5. Returns updated counts

**Optimistic UI Suitability:** ✅ **EXCELLENT**
- Toggle behavior (like/unlike)
- Automatically removes dislike when liking
- Returns both counts for accurate UI update
- Only works on approved comments

---

### Dislike Comment
- **Route:** `POST /comment/{id}/dislike`
- **Controller:** `Platform\CommentController@dislike`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /comment/{id}/dislike
Headers: {
    'X-CSRF-TOKEN': token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
}
```

**Response (Success - Disliked):**
```json
{
    "success": true,
    "disliked": true,
    "likesCount": 14,
    "dislikesCount": 3
}
```

**Response (Success - Un-disliked):**
```json
{
    "success": true,
    "disliked": false,
    "likesCount": 14,
    "dislikesCount": 2
}
```

**Backend Operations:**
1. Checks comment status is 'approved'
2. Removes userId from `likedBy` array if present
3. Toggles userId in `dislikedBy` array
4. Updates Firestore
5. Returns updated counts

**Optimistic UI Suitability:** ✅ **EXCELLENT**
- Toggle behavior (dislike/remove-dislike)
- Automatically removes like when disliking
- Returns both counts

---

## 4. NOTIFICATION OPERATIONS

### Get Notifications
- **Route:** `GET /api/notifications`
- **Controller:** `Platform\NotificationController@index`
- **Auth Required:** Yes

**Response:**
```json
{
    "success": true,
    "notifications": [
        {
            "id": "notif123",
            "type": "new_video",
            "message": "New video uploaded",
            "video_id": "vid123",
            "video_title": "Title",
            "comment_id": null,
            "read": false,
            "time_ago": "2 hours ago",
            "created_at": "2024-01-01T00:00:00Z"
        }
    ]
}
```

---

### Get Unread Count
- **Route:** `GET /api/notifications/unread-count`
- **Controller:** `Platform\NotificationController@unreadCount`
- **Auth Required:** Yes

**Response:**
```json
{
    "success": true,
    "count": 5
}
```

---

### Mark Notification as Read
- **Route:** `POST /api/notifications/{id}/read`
- **Controller:** `Platform\NotificationController@markAsRead`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Response (Success):**
```json
{
    "success": true,
    "message": "Notification marked as read"
}
```

**Optimistic UI Suitability:** ✅ **EXCELLENT**
- Can mark as read immediately in UI
- Update counter optimistically
- Safe to revert if fails

---

### Mark All Notifications as Read
- **Route:** `POST /api/notifications/mark-all-read`
- **Controller:** `Platform\NotificationController@markAllAsRead`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Response:**
```json
{
    "success": true,
    "message": "All notifications marked as read"
}
```

**Optimistic UI Suitability:** ✅ **EXCELLENT**
- Can update all notifications UI immediately
- Set counter to 0 optimistically

---

## 5. PROFILE & CHANNEL OPERATIONS

### Update Profile
- **Route:** `PUT /profile`
- **Controller:** `Platform\ProfileController@update`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
PUT /profile
Headers: {
    'X-CSRF-TOKEN': token
}
FormData: {
    displayName: "John Doe",
    firstName: "John",
    lastName: "Doe",
    bio: "Bio text",
    language: "en",
    email_notifications: true,
    subscribe_notifications: true,
    comment_notifications: true,
    show_subscriptions: true,
    show_watch_history: true,
    profile_picture: File
}
```

**Response (Success):**
Redirect to profile edit page with success message

**Optimistic UI Suitability:** ⚠️ **LIMITED**
- Server-side redirect, not JSON response
- File upload requires server processing
- Better to show loading state than optimistic update

---

### Delete Profile
- **Route:** `DELETE /profile`
- **Controller:** `Platform\ProfileController@delete`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Response:**
Redirect to home with success message

**Backend Operations:**
1. Deletes all user's channels
2. Deletes all videos from those channels
3. Deletes user document
4. Logs out user

**Optimistic UI Suitability:** ❌ **NOT SUITABLE**
- Destructive operation
- Multiple cascading deletes
- Should show confirmation dialog and loading state

---

### Delete Video
- **Route:** `DELETE /videos/{id}`
- **Controller:** `Platform\ProfileController@deleteVideo`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Response:**
Redirect back with success/error message

**Optimistic UI Suitability:** ⚠️ **LIMITED**
- Server-side redirect, not JSON
- Could be improved to return JSON for AJAX deletion

---

### Create Channel
- **Route:** `POST /profile/channel`
- **Controller:** `Platform\ProfileController@createChannel`
- **Auth Required:** Yes
- **CSRF Required:** Yes

**Request:**
```javascript
POST /profile/channel
FormData: {
    channelName: "My Channel",
    description: "Channel description",
    agree_terms: true
}
```

**Response:**
Redirect with success message

**Channel Data Created:**
```javascript
{
    id: "uuid",
    channelName: "My Channel",
    channelDescription: "Description",
    channelThumbnail: "generated-avatar-url",
    ownerId: "userId",
    ownerName: "User Name",
    subscribersCount: 0,
    fakeSubscribers: 0,
    subscriberlist: [],
    videosCount: 0,
    totalViews: 0,
    createdAt: "timestamp",
    isApproved: false,        // ← Requires admin approval
    isVerified: false,
    isSuspended: false,
    status: "underreview",    // ← Pending approval
    allowComments: true,
    showSubscriberCount: true,
    notifySubscribers: true
}
```

**Optimistic UI Suitability:** ⚠️ **LIMITED**
- Requires admin approval (status: 'underreview')
- Better to show pending state than optimistic success

---

## 6. RATE LIMITING & VALIDATION

### CSRF Protection
- All POST/PUT/DELETE routes require CSRF token
- Token sent via `X-CSRF-TOKEN` header
- Available in Blade templates via `{{ csrf_token() }}`

### Authentication
- Uses `auth:platform` guard
- 401 responses redirect to login page
- Check: `Auth::guard('platform')->check()`

### Rate Limiting
⚠️ **NOT CURRENTLY IMPLEMENTED**
- No throttle middleware found in routes
- No rate limiting in bootstrap/app.php
- Consider adding for:
  - Comment creation (prevent spam)
  - Like/dislike operations (prevent abuse)
  - Subscription operations

### Validation Rules

**Comment Creation:**
- `videoId`: required, string
- `content`: required, string, max:500

**Profile Update:**
- `displayName`: required, string, max:100
- `firstName`: nullable, string, max:50
- `lastName`: nullable, string, max:50
- `bio`: nullable, string, max:500
- `language`: nullable, in:en,es,he
- `profile_picture`: nullable, image, mimes:jpg,jpeg,png, max:2048

**Channel Creation:**
- `channelName`: required, string, max:100, unique in Channels collection
- `description`: nullable, string, max:1000
- `agree_terms`: required, accepted

---

## 7. FIRESTORE DATA MODELS

### Video Model
```javascript
{
    id: "videoId",
    videoTitle: "Title",
    videoURL: "url",
    thumbNail: "thumbnail-url",
    channelID: "channelId",
    channelName: "Channel Name",
    channelImage: "avatar-url",
    category: "categoryId",
    language: "en",
    videoduration: 120000,  // milliseconds
    views: 1234,
    uploadTime: "timestamp",
    isPublic: true,
    isMp4: true,
    likedBy: [],           // ← Array of user IDs (needs implementation)
    dislikedBy: []         // ← Array of user IDs (needs implementation)
}
```

### Channel Model
```javascript
{
    id: "channelId",
    channelname: "Channel Name",        // lowercase in Firestore
    profileurl: "url",
    owner: "ownerId",
    subscriberlist: ["userId1", "userId2"],  // Array of subscriber IDs
    fakeSubscribers: 500,
    subscribersCount: 502,  // calculated: count(subscriberlist) + fakeSubscribers
    status: "approved|underreview|rejected",
    isVerified: true,
    createdAt: "timestamp"
}
```

### Comment Model
```javascript
{
    id: "commentId",
    videoId: "videoId",
    userId: "userId",
    comment: "Comment text",
    likedBy: ["userId1", "userId2"],
    dislikedBy: ["userId3"],
    commentTime: "timestamp",
    edited: false,
    status: "underreview|approved|rejected"
}
```

### NormalUser Model
```javascript
{
    userId: "userId",
    displayName: "John Doe",
    photoURL: "url",
    subscribedTo: ["channelId1", "channelId2"]  // Array of subscribed channel IDs
}
```

---

## 8. OPTIMISTIC UI IMPLEMENTATION RECOMMENDATIONS

### ✅ Ready for Optimistic UI

1. **Subscribe/Unsubscribe** - EXCELLENT
   - Clear toggle behavior
   - Returns updated counts
   - Easy rollback on failure
   - Example in watch.blade.php lines 863-953

2. **Comment Like/Dislike** - EXCELLENT
   - Toggle behavior
   - Mutual exclusion (like removes dislike)
   - Returns both counts
   - Only for approved comments
   - Example in watch.blade.php lines 485-703

3. **Comment Delete** - EXCELLENT
   - Immediate removal with animation
   - Full rollback on failure
   - Example in watch.blade.php lines 705-829

4. **Notification Read/Unread** - EXCELLENT
   - Simple state toggle
   - Update counter immediately

### ⚠️ Needs Backend Implementation

1. **Video Like/Dislike**
   - Currently placeholder
   - Should implement likedBy/dislikedBy arrays
   - Return updated counts
   - Follow same pattern as comment like/dislike

### ❌ Not Suitable for Optimistic UI

1. **Profile Update** - File uploads need server processing
2. **Channel Creation** - Requires admin approval
3. **Profile Deletion** - Destructive, needs confirmation
4. **Comment Creation** - Requires approval (show pending state instead)

---

## 9. FRONTEND IMPLEMENTATION PATTERNS

### Standard Fetch Pattern
```javascript
// Optimistic update
updateUIOptimistically();

// API call
fetch(url, {
    method: 'POST',
    headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'Content-Type': 'application/json'
    }
})
.then(response => {
    if (response.status === 401) {
        window.location.href = '/auth/login';
        return null;
    }
    return response.json();
})
.then(data => {
    if (!data) return;

    if (data.success) {
        // Update confirmed
        updateUIWithServerData(data);
    } else {
        // Rollback
        revertOptimisticUpdate();
        showError(data.message);
    }
})
.catch(error => {
    // Rollback on network error
    revertOptimisticUpdate();
    showError('Network error');
});
```

### Delete Pattern with Rollback
```javascript
// Store element for rollback
const elementClone = element.cloneNode(true);
const parent = element.parentNode;
const nextSibling = element.nextSibling;

// Optimistic delete with animation
element.style.opacity = '0';
setTimeout(() => element.remove(), 300);

// API call
fetch(deleteUrl, {
    method: 'DELETE',
    headers: { 'X-CSRF-TOKEN': token }
})
.then(response => response.json())
.then(data => {
    if (!data.success) {
        // Rollback
        if (nextSibling) {
            parent.insertBefore(elementClone, nextSibling);
        } else {
            parent.appendChild(elementClone);
        }
        // Animate back in
        elementClone.style.opacity = '0';
        setTimeout(() => elementClone.style.opacity = '1', 10);
    }
});
```

---

## 10. ERROR HANDLING

### HTTP Status Codes
- `200` - Success
- `401` - Unauthorized (not logged in)
- `403` - Forbidden (not allowed)
- `404` - Not found
- `422` - Validation error
- `500` - Server error

### Standard Error Response
```json
{
    "success": false,
    "message": "Error description"
}
```

### Validation Error Response
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "field_name": ["Error message 1", "Error message 2"]
    }
}
```

---

## 11. SECURITY CONSIDERATIONS

1. **CSRF Protection**: All mutation endpoints require CSRF token
2. **Authentication**: User must be logged in for interactive operations
3. **Authorization**: Users can only delete/edit their own content
4. **Validation**: Input validated before processing
5. **Firestore Rules**: Should be configured to enforce server-side validation

### Missing Security Features
- ❌ Rate limiting not implemented
- ❌ Request throttling not configured
- ⚠️ Consider adding for production

---

## SUMMARY

### Total Interactive Endpoints: 15

**Fully Implemented & Optimistic-Ready:** 7
- Subscribe/Unsubscribe (2)
- Comment like/dislike/delete (3)
- Notification read/mark-all (2)

**Partially Implemented:** 2
- Video like/dislike (placeholders only)

**Not Suitable for Optimistic UI:** 6
- Profile operations (3)
- Channel operations (2)
- Video delete (1)

### Next Steps for Full Optimistic UI Support

1. **Implement video like/dislike backend logic**
   - Add likedBy/dislikedBy arrays to Video model
   - Return updated counts in response
   - Follow comment like/dislike pattern

2. **Add rate limiting**
   - Throttle comment creation
   - Throttle like/dislike operations
   - Prevent spam and abuse

3. **Convert redirects to JSON responses**
   - Video delete endpoint
   - Consider AJAX-friendly responses for better UX

4. **Add WebSocket/Pusher for real-time updates**
   - Broadcast new comments to other viewers
   - Real-time subscriber count updates
   - Live notification system
