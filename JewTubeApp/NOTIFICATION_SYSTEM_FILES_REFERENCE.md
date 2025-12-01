# Notification System - Complete File Reference

## Absolute File Paths

### Analysis Documents Created

- `/Users/ech/Documents/Programacion/Jewtube/NOTIFICATION_SYSTEM_INVESTIGATION.md`
- `/Users/ech/Documents/Programacion/Jewtube/NOTIFICATION_SYSTEM_FINDINGS.md`
- `/Users/ech/Documents/Programacion/Jewtube/NOTIFICATION_SYSTEM_QUICK_SUMMARY.md`
- `/Users/ech/Documents/Programacion/Jewtube/NOTIFICATION_SYSTEM_FILES_REFERENCE.md`

### Database & Migrations

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/database/migrations/2025_10_06_021844_create_notifications_table.php`
  - Contains: notifications table schema
  - Status: WORKING ✓

### Models

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Notification.php`
  - Contains: Notification model with scopes and methods
  - Status: WORKING ✓

### Services

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/NotificationService.php`
  - Contains: commentApproved() method - creates web notifications
  - Status: WORKING but NOT USED ✗

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/FcmNotificationService.php`
  - Contains: FCM notification methods for mobile push
  - Status: WORKING ✓

### Controllers (BROKEN - Need Fixes)

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Web/CommentModerationController.php`
  - Lines 96-138: approve() - MISSING notification creation
  - Lines 143-187: reject() - MISSING notification creation
  - Lines 222-251: bulkApprove() - MISSING notifications
  - Lines 256-287: bulkReject() - MISSING notifications
  - Status: BROKEN ✗

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Web/VideoApprovalController.php`
  - Lines 81-117: approve() - MISSING notification creation
  - Lines 122-150+: reject() - MISSING notification creation
  - Status: BROKEN ✗

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Web/ChannelApprovalController.php`
  - Lines 67-103: approve() - MISSING notification creation
  - Lines 108-150+: reject() - MISSING notification creation
  - Status: BROKEN ✗

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Web/NotificationController.php`
  - Contains: All notification retrieval and management methods
  - Status: WORKING ✓

### Views & Frontend

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/web/includes/topbar.blade.php`
  - Contains: Notification bell UI and notification dropdown
  - Status: WORKING ✓

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/layouts/admin.blade.php`
  - Lines 80-341: JavaScript for notification system
  - Contains: Polling, loading, rendering functions
  - Status: WORKING ✓

### Routes

- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/web.php`
  - Lines 80-88: Notification routes configuration
  - Status: WORKING ✓

---

## Component Status Summary

### Complete & Working Components

1. **Database Schema** ✓
   - File: `database/migrations/2025_10_06_021844_create_notifications_table.php`
   - Status: Properly designed with indexes

2. **Notification Model** ✓
   - File: `app/Models/Notification.php`
   - Status: All methods implemented

3. **NotificationService** ✓
   - File: `app/Services/NotificationService.php`
   - Status: Fully implemented but not being called

4. **NotificationController** ✓
   - File: `app/Http/Controllers/Web/NotificationController.php`
   - Status: All endpoints working correctly

5. **Frontend UI** ✓
   - Files: `resources/views/web/includes/topbar.blade.php`
   - Status: Bell icon, dropdown, badge display working

6. **JavaScript/Polling** ✓
   - File: `resources/views/layouts/admin.blade.php` (lines 80-341)
   - Status: Polls every 30 seconds, renders notifications

7. **Routes** ✓
   - File: `routes/web.php` (lines 80-88)
   - Status: All endpoints properly configured

8. **FCM Service** ✓
   - File: `app/Services/FcmNotificationService.php`
   - Status: Sending push notifications to mobile

### Broken Components

1. **CommentModerationController** ✗
   - File: `app/Http/Controllers/Web/CommentModerationController.php`
   - Issue: Missing NotificationService calls in:
     - approve() method
     - reject() method
     - bulkApprove() method
     - bulkReject() method

2. **VideoApprovalController** ✗
   - File: `app/Http/Controllers/Web/VideoApprovalController.php`
   - Issue: Missing NotificationService calls in:
     - approve() method
     - reject() method

3. **ChannelApprovalController** ✗
   - File: `app/Http/Controllers/Web/ChannelApprovalController.php`
   - Issue: Missing NotificationService calls in:
     - approve() method
     - reject() method

---

## Code Snippets for Reference

### Current Broken Code (CommentModerationController)

```php
// Location: app/Http/Controllers/Web/CommentModerationController.php
// Lines: 96-138

public function approve($id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        $comment->status = 'approved';
        $comment->save();

        Log::info("Comment {$id} approved by admin");

        // Get video title for notification
        $video = \App\Models\PlatformVideo::where('firebase_id', $comment->videoId)->first();
        $videoTitle = $video ? $video->title : 'a video';

        // Send FCM notification to user
        try {
            $this->fcmNotificationService->sendCommentApprovedNotification(
                $comment->userId,
                $id,
                $videoTitle
            );
        } catch (\Exception $e) {
            Log::warning("Failed to send approval notification for comment {$id}: " . $e->getMessage());
            // Don't fail the approval if notification fails
        }

        // MISSING: NotificationService::commentApproved($id);

        return response()->json([
            'success' => true,
            'message' => 'Comment approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Comment approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve comment: ' . $e->getMessage()
        ], 500);
    }
}
```

### NotificationService (Working - Needs to be Called)

```php
// Location: app/Services/NotificationService.php
// Lines: 14-46

public static function commentApproved($commentId)
{
    try {
        $comment = Comment::find($commentId);

        if (!$comment) {
            \Log::warning("Cannot create notification: Comment {$commentId} not found");
            return false;
        }

        // Get video details
        $video = Video::find($comment->videoId);
        $videoTitle = $video ? $video->getTitle() : 'a video';

        // Create notification
        Notification::create([
            'user_id' => $comment->userId,
            'type' => 'comment_approved',
            'message' => 'Your comment has been approved',
            'comment_id' => $commentId,
            'video_id' => $comment->videoId,
            'video_title' => $videoTitle,
            'read' => false
        ]);

        \Log::info("Notification created for user {$comment->userId} - comment {$commentId} approved");

        return true;
    } catch (\Exception $e) {
        \Log::error("Failed to create comment approval notification: " . $e->getMessage());
        return false;
    }
}
```

### NotificationController (Working)

```php
// Location: app/Http/Controllers/Web/NotificationController.php
// Lines: 15-44

public function index()
{
    if (!Auth::check()) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    $userId = Auth::user()->id; // Admin uses regular ID not UID

    $notifications = Notification::forUser($userId)
        ->orderBy('created_at', 'desc')
        ->limit(20)
        ->get();

    return response()->json([
        'success' => true,
        'notifications' => $notifications->map(function($notification) {
            return [
                'id' => $notification->id,
                'type' => $notification->type,
                'message' => $notification->message,
                'video_id' => $notification->video_id,
                'video_title' => $notification->video_title,
                'comment_id' => $notification->comment_id,
                'read' => $notification->read,
                'time_ago' => $notification->time_ago,
                'created_at' => $notification->created_at->toIso8601String()
            ];
        })
    ]);
}
```

### Frontend Polling (Working)

```javascript
// Location: resources/views/layouts/admin.blade.php
// Lines: 316-325

function startNotificationPolling() {
    updateUnreadCount(); // Initial load

    notificationPolling = setInterval(() => {
        if (document.visibilityState === 'visible') {
            updateUnreadCount();
        }
    }, 30000); // 30 seconds
}
```

---

## Database Schema

```sql
-- Location: database/migrations/2025_10_06_021844_create_notifications_table.php

CREATE TABLE notifications (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id VARCHAR(255),          -- Firebase UID for comment author
    type VARCHAR(255),              -- 'comment_approved', etc.
    message TEXT,
    comment_id VARCHAR(255) NULL,
    video_id VARCHAR(255) NULL,
    video_title VARCHAR(255) NULL,
    read BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX user_id (user_id),
    INDEX user_read_index (user_id, read)
);
```

---

## API Endpoints

### Notification Endpoints

| Method | Route | Handler | Status |
|--------|-------|---------|--------|
| GET | /notifications/ | NotificationController.viewAll() | WORKING ✓ |
| GET | /notifications/api | NotificationController.index() | WORKING ✓ |
| GET | /notifications/api/unread-count | NotificationController.unreadCount() | WORKING ✓ |
| POST | /notifications/api/{id}/read | NotificationController.markAsRead() | WORKING ✓ |
| POST | /notifications/api/mark-all-read | NotificationController.markAllAsRead() | WORKING ✓ |

### Approval Endpoints (Missing Notification Creation)

| Method | Route | Handler | Status |
|--------|-------|---------|--------|
| POST | /reviews/comments/{id}/approve | CommentModerationController.approve() | BROKEN ✗ |
| POST | /reviews/comments/{id}/reject | CommentModerationController.reject() | BROKEN ✗ |
| POST | /reviews/videos/{id}/approve | VideoApprovalController.approve() | BROKEN ✗ |
| POST | /reviews/videos/{id}/reject | VideoApprovalController.reject() | BROKEN ✗ |
| POST | /reviews/channels/{id}/approve | ChannelApprovalController.approve() | BROKEN ✗ |
| POST | /reviews/channels/{id}/reject | ChannelApprovalController.reject() | BROKEN ✗ |

---

## Key Classes & Their Methods

### Notification Model

```php
File: app/Models/Notification.php

Methods:
- markAsRead()              // Mark single notification as read
- scopeUnread($query)       // Get unread notifications only
- scopeForUser($query, $id) // Filter by user ID
- getTimeAgoAttribute()     // Get human-readable time
```

### NotificationService

```php
File: app/Services/NotificationService.php

Methods:
- commentApproved($commentId)           // Create notification for approved comment
- createTestNotification($userId, ...)  // Create test notification for development
```

### NotificationController

```php
File: app/Http/Controllers/Web/NotificationController.php

Methods:
- index()              // Get all notifications (JSON)
- unreadCount()        // Get unread count (JSON)
- markAsRead($id)      // Mark one as read (JSON)
- markAllAsRead()      // Mark all as read (JSON)
- viewAll()            // View all notifications (HTML page)
```

### FcmNotificationService

```php
File: app/Services/FcmNotificationService.php

Methods:
- sendCommentApprovedNotification($userId, $commentId, $videoTitle)
- sendCommentRejectedNotification($userId, $commentId, $videoTitle, $reason)
- sendChannelApprovedNotification($userId, $channelId, $channelName)
- sendChannelRejectedNotification($userId, $channelId, $channelName, $reasons)
- sendChannelSuspendedNotification($userId, $channelId, $channelName, $reason)
- sendVideoApprovedNotification($userId, $videoId, $videoTitle)
- sendVideoRejectedNotification($userId, $videoId, $videoTitle, $reasons)
- sendToUser($userId, $title, $body, $data)        // Protected: send to all user devices
- getUserFcmTokens($userId)                        // Protected: get FCM tokens
```

---

## Data Flow Sequences

### Correct Flow (When Fixed)

```
1. Admin clicks "Approve Comment" button
   └─ URL: POST /reviews/comments/{id}/approve

2. CommentModerationController.approve($id) is called
   ├─ Comment::find($id)
   ├─ $comment->status = 'approved'
   ├─ $comment->save()  [Firestore update]
   ├─ FcmNotificationService.sendCommentApprovedNotification()  [Mobile push]
   └─ NotificationService::commentApproved($id)  [Web notification]

3. NotificationService::commentApproved($id) creates database entry
   ├─ Comment::find($id)
   ├─ Video::find($comment->videoId)
   └─ Notification::create([...])

4. Notification row inserted into database
   ├─ user_id: comment author's Firebase UID
   ├─ type: 'comment_approved'
   ├─ message: 'Your comment has been approved'
   ├─ comment_id: {id}
   ├─ video_id: {videoId}
   ├─ video_title: {title}
   └─ read: false

5. Admin page polls /notifications/api/unread-count (every 30 seconds)
   └─ Returns: { success: true, count: 1 }

6. Notification bell badge shows "1"

7. Admin clicks bell to see notifications
   └─ Fetches /notifications/api

8. NotificationController.index() retrieves from database
   ├─ Notification::forUser($userId)->orderBy('created_at')->limit(20)
   └─ Returns JSON list

9. JavaScript renders notification in dropdown
   ├─ Green checkmark icon
   ├─ "Your comment has been approved"
   ├─ Video title
   └─ Time ago

10. Admin clicks notification
    ├─ Navigates to /watch/{videoId}
    └─ Marks as read: POST /notifications/api/{id}/read
```

---

## Testing Notes

### How to Test Notifications

1. **Create test notification in database**:
   ```bash
   php artisan tinker
   > NotificationService::createTestNotification(Auth::user()->id, 'video123', 'Test Video')
   ```

2. **Approve a real comment and check**:
   - Go to /reviews/comments
   - Click Approve on a pending comment
   - Check notification bell immediately
   - Wait up to 30 seconds for auto-poll

3. **Verify database entry**:
   ```bash
   # From tinker
   > Notification::where('type', 'comment_approved')->get()
   ```

4. **Check API response**:
   ```bash
   curl http://localhost:8081/notifications/api
   ```

5. **Monitor browser network**:
   - Open DevTools
   - Watch for requests to `/notifications/api/unread-count`
   - Should appear every 30 seconds

---

## Summary

**Total Files to Fix**: 3 controllers
**Total Methods to Update**: 8 methods
**Average Lines per Update**: 10-15 lines
**Estimated Time**: 2-3 hours including testing
**Risk Level**: Low (adding calls to existing methods)
**Testing Effort**: Medium (need to verify all scenarios)

