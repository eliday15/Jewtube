# Phase 3 Development Roadmap

**Status**: Ready to Start  
**Estimated Duration**: 3-4 weeks  
**Priority**: CRITICAL for Production Readiness

---

## Overview

Phase 3 focuses on completing the API layer for admin operations, user management, and creator dashboards. This bridges the gap between the Phase 2 mobile app functionality and production-ready system.

---

## Week 1: Admin Authorization & Dashboard API

### Task 1.1: Implement Admin Authorization Middleware

**Files to Create**:
- `app/Http/Middleware/AdminAuthorization.php`
- `app/Http/Middleware/CreatorRole.php`

**Tasks**:
```php
// AdminAuthorization.php - Check user is admin
- Verify user has admin role
- Check against database admin_users table (need to create)
- Return 403 if not admin

// CreatorRole.php - Check user is content creator
- Verify user owns channel
- Verify channel is approved
```

**Files to Modify**:
- `routes/api.php` - Add middleware to admin endpoints

---

### Task 1.2: Create Video Approval API Endpoints

**File**: `app/Http/Controllers/Api/V1/AdminVideoApprovalController.php`

**Endpoints to Implement**:
```php
// Create new controller extending BaseApiController

POST   /v1/admin/videos/{id}/approve
  - Approve single video
  - Return updated video with status
  - Send FCM notification to creator

POST   /v1/admin/videos/{id}/reject
  - Reject with reasons array
  - Save rejection reasons to video
  - Send FCM notification to creator

POST   /v1/admin/videos/bulk/approve
  - Approve multiple videos
  - Array of video IDs
  - Return count

POST   /v1/admin/videos/bulk/reject
  - Reject multiple videos with same reason
  - Array of video IDs + reason
  - Return count

GET    /v1/admin/videos/pending
  - List pending videos for approval
  - Paginate with filters (category, date range)
  - Include creator info

GET    /v1/admin/videos/rejected
  - List rejected videos
  - Show rejection reasons
  - Allow creator to resubmit
```

---

### Task 1.3: Create Channel Approval API Endpoints

**File**: `app/Http/Controllers/Api/V1/AdminChannelApprovalController.php`

**Endpoints to Implement**:
```php
POST   /v1/admin/channels/{id}/approve
POST   /v1/admin/channels/{id}/reject
POST   /v1/admin/channels/{id}/suspend
POST   /v1/admin/channels/bulk/approve
POST   /v1/admin/channels/bulk/reject
GET    /v1/admin/channels/pending
GET    /v1/admin/channels/rejected
GET    /v1/admin/channels/suspended
```

---

### Task 1.4: Create Comment Moderation API Endpoints

**File**: `app/Http/Controllers/Api/V1/AdminCommentModerationController.php`

**Key Challenge**: Comments still partially in Firestore
- Need to fetch from both MySQL and Firestore
- Implement unified comment approval

**Endpoints**:
```php
GET    /v1/admin/comments/pending
GET    /v1/admin/comments/{id}
POST   /v1/admin/comments/{id}/approve
POST   /v1/admin/comments/{id}/reject
DELETE /v1/admin/comments/{id}
```

---

## Week 2: User Management & Creator Dashboard

### Task 2.1: Implement User Profile API

**File**: `app/Http/Controllers/Api/V1/UserProfileController.php`

**Endpoints**:
```php
GET    /v1/users/me
  - Current user profile
  - Include subscription count, video count
  - Include account status

PUT    /v1/users/me
  - Update display name, bio, etc.
  - Validate input
  - Return updated profile

POST   /v1/users/me/avatar
  - Upload profile picture
  - Store on S3 with CloudFront
  - Return new avatar URL

DELETE /v1/users/me
  - Soft delete user account
  - Mark all content as deleted
  - Preserve data for 30 days

GET    /v1/users/{id}
  - Public user profile (channel owner)
  - Show public info only
  - Include verification badge if channel

POST   /v1/users/me/change-password
  - Change password (auth required)
  - Verify old password
  - Update in Firebase Auth
```

**Database Changes**:
```sql
-- Add to users table if missing:
ALTER TABLE users ADD COLUMN display_name VARCHAR(255);
ALTER TABLE users ADD COLUMN bio TEXT;
ALTER TABLE users ADD COLUMN avatar_url VARCHAR(500);
ALTER TABLE users ADD COLUMN is_deleted BOOLEAN DEFAULT 0;
ALTER TABLE users ADD COLUMN deleted_at TIMESTAMP NULL;
```

---

### Task 2.2: Implement Creator Dashboard API

**File**: `app/Http/Controllers/Api/V1/CreatorDashboardController.php`

**Endpoints**:
```php
GET    /v1/creator/dashboard
  - Overview stats (videos, views, subscribers, engagement)
  - Recent activity

GET    /v1/creator/videos/pending
  - List creator's pending videos
  - Show rejection reasons if applicable
  - Include submission date

GET    /v1/creator/videos/{id}/approval-status
  - Current status of video
  - If rejected: reasons + resubmit button
  - Timeline of status changes

POST   /v1/creator/videos/{id}/resubmit
  - Resubmit rejected video
  - With optional changes
  - Reset approval status to pending

GET    /v1/creator/channels/pending
  - List creator's pending channels
  - Show approval status

GET    /v1/creator/analytics
  - View count over time (7/30/90 days)
  - Engagement metrics
  - Subscriber growth
  - Top performing videos

GET    /v1/creator/earnings
  - (Future) Payment history
  - (Future) Earnings summary
```

---

### Task 2.3: Implement Admin User Management API

**File**: `app/Http/Controllers/Api/V1/AdminUserManagementController.php`

**Endpoints**:
```php
GET    /v1/admin/users
  - List all users with search/filter
  - Show user stats (videos, channels, status)
  - Paginate

GET    /v1/admin/users/{id}
  - User details
  - Content stats
  - Moderation history

POST   /v1/admin/users/{id}/suspend
  - Suspend user account
  - They can't upload, only view

POST   /v1/admin/users/{id}/ban
  - Ban user permanently
  - Remove all content (optional)

POST   /v1/admin/users/{id}/restore
  - Restore banned/suspended user

DELETE /v1/admin/users/{id}
  - Permanently delete user + all content
```

---

## Week 3: Notifications, Reporting & Features

### Task 3.1: Implement Notifications API

**File**: `app/Http/Controllers/Api/V1/NotificationController.php`

**Endpoints**:
```php
GET    /v1/notifications
  - List user's notifications (paginated)
  - Types: video_approved, comment_reply, new_subscriber, etc.
  - Include unread count

PUT    /v1/notifications/{id}/read
  - Mark single notification as read

PUT    /v1/notifications/read-all
  - Mark all notifications as read

DELETE /v1/notifications/{id}
  - Delete notification

GET    /v1/notifications/unread-count
  - Quick endpoint for notification badge
```

**Database**:
```sql
CREATE TABLE notifications (
  id UUID PRIMARY KEY,
  user_id BIGINT NOT NULL,
  type VARCHAR(50), -- 'video_approved', 'comment_reply', etc.
  title VARCHAR(255),
  message TEXT,
  related_id VARCHAR(255), -- video_id, comment_id, etc.
  is_read BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP,
  read_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);
```

---

### Task 3.2: Implement Content Reporting API

**File**: `app/Http/Controllers/Api/V1/ContentReportController.php`

**Endpoints**:
```php
POST   /v1/reports/videos/{id}
  - Report a video
  - Reasons: copyright, harassment, hate_speech, spam, etc.
  - Optional description

POST   /v1/reports/comments/{id}
  - Report a comment

POST   /v1/reports/channels/{id}
  - Report a channel

GET    /v1/admin/reports
  - List pending reports (admin only)
  - Filter by type, date, status

POST   /v1/admin/reports/{id}/resolve
  - Mark report as resolved
  - Action taken (removed, warning, etc.)
```

**Database**:
```sql
CREATE TABLE content_reports (
  id UUID PRIMARY KEY,
  reporter_id BIGINT,
  report_type VARCHAR(50), -- 'video', 'comment', 'channel'
  content_id VARCHAR(255),
  reason VARCHAR(100),
  description TEXT,
  status VARCHAR(50) DEFAULT 'pending', -- 'pending', 'resolved', 'dismissed'
  admin_notes TEXT,
  created_at TIMESTAMP,
  resolved_at TIMESTAMP NULL,
  FOREIGN KEY (reporter_id) REFERENCES users(id)
);
```

---

### Task 3.3: Implement Search Autocomplete API

**File**: `app/Http/Controllers/Api/V1/SearchController.php`

**Endpoint**:
```php
GET    /v1/search/suggestions
  - Query parameter: q (search query)
  - Return up to 10 suggestions
  - Types: videos, channels, users
  - Use Algolia for fast search
  - Include thumbnail for visual results
```

---

## Week 4: Security, Testing & Polish

### Task 4.1: Add Rate Limiting

**File**: `app/Http/Middleware/RateLimitApi.php`

**Implementation**:
```php
// Use Laravel's built-in rate limiting
- Per user: 100 requests/minute
- Per IP: 1000 requests/minute  
- Per endpoint: custom limits
  - Upload: 5/hour
  - Comment: 50/hour
  - View: unlimited

// Apply in routes/api.php
Route::middleware('throttle:api')->group(...)
```

---

### Task 4.2: Add Request/Response Logging

**File**: `app/Http/Middleware/LogApiRequests.php`

**Log**:
- All requests to admin endpoints
- User ID making request
- Action performed
- Timestamp

**Database**:
```sql
CREATE TABLE api_logs (
  id UUID PRIMARY KEY,
  user_id BIGINT,
  endpoint VARCHAR(255),
  method VARCHAR(10),
  status_code INT,
  response_time_ms INT,
  created_at TIMESTAMP
);
```

---

### Task 4.3: Implement Comprehensive Testing

**Files to Create**:
```
tests/Feature/Api/V1/
  - AdminVideoApprovalTest.php
  - AdminChannelApprovalTest.php
  - AdminCommentModerationTest.php
  - UserProfileTest.php
  - CreatorDashboardTest.php
  - NotificationTest.php
  - ContentReportTest.php
```

**Each test should cover**:
- Successful operation
- Missing authentication
- Insufficient permissions
- Invalid input
- Edge cases

---

### Task 4.4: Add API Documentation

**Tool**: Swagger/OpenAPI with `darkaonline/l5-swagger`

**Files to Create**:
- `routes/api-docs.php` - API documentation
- Controller documentation comments with Swagger annotations

**Generate**: `php artisan l5-swagger:generate`

---

## Database Migrations Needed

```bash
# Create migration files:
php artisan make:migration create_admin_users_table
php artisan make:migration create_notifications_table
php artisan make:migration create_content_reports_table
php artisan make:migration add_fields_to_users_table
php artisan make:migration add_approval_fields_to_platform_videos_table
php artisan make:migration create_api_logs_table
```

---

## Configuration Changes

### `.env` updates needed
```env
# Admin settings
ADMIN_REQUIRE_2FA=false  # Set to true later
REPORT_NOTIFICATION_EMAIL=admin@jewtube.com

# API rate limiting
RATE_LIMIT_PER_USER=100
RATE_LIMIT_PER_IP=1000
```

### `config/api.php` (new file)
```php
return [
    'per_page_limit' => 50,
    'default_per_page' => 20,
    'max_upload_size_mb' => 2048,
    'video_min_duration_seconds' => 10,
    'rate_limiting' => [
        'upload' => '5,60', // 5 per 60 minutes
        'comment' => '50,60',
        'default' => '100,60',
    ],
];
```

---

## Implementation Order

### Priority 1 (Week 1)
1. ✓ Admin middleware
2. ✓ Video approval endpoints
3. ✓ Channel approval endpoints

### Priority 2 (Week 2)  
4. ✓ User profile API
5. ✓ Creator dashboard
6. ✓ Admin user management

### Priority 3 (Week 3)
7. ✓ Notifications API
8. ✓ Content reporting
9. ✓ Search autocomplete

### Priority 4 (Week 4)
10. ✓ Rate limiting
11. ✓ API logging
12. ✓ Tests
13. ✓ Documentation

---

## Code Examples

### Admin Middleware Example
```php
// app/Http/Middleware/AdminAuthorization.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAuthorization
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        
        if (!$user || !$user->is_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Admin access required',
                'error' => 'FORBIDDEN'
            ], 403);
        }
        
        return $next($request);
    }
}
```

### Admin Controller Example
```php
// app/Http/Controllers/Api/V1/AdminVideoApprovalController.php
namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformVideo;

class AdminVideoApprovalController extends BaseApiController
{
    public function approve(string $id)
    {
        $user = $this->getAuthUser();
        
        $video = PlatformVideo::findOrFail($id);
        $video->is_approved = true;
        $video->approved_at = now();
        $video->save();
        
        // Send notification to creator
        // Index in Algolia
        
        return $this->successResponse(
            ['video_id' => $id, 'status' => 'approved'],
            'Video approved successfully'
        );
    }
}
```

---

## Testing Checklist

- [ ] All new endpoints return proper error codes
- [ ] Admin middleware blocks non-admins
- [ ] Creator role blocks non-creators
- [ ] Input validation works
- [ ] Notifications send properly
- [ ] Rate limiting works
- [ ] Logging captures all actions
- [ ] Database transactions prevent race conditions
- [ ] S3 uploads handle failures gracefully
- [ ] Algolia indexing happens asynchronously

---

## Deployment Checklist

- [ ] Run migrations in production
- [ ] Configure admin users
- [ ] Set up FCM credentials
- [ ] Test email notifications
- [ ] Monitor API logs
- [ ] Load test endpoints
- [ ] Security audit
- [ ] Backup database before deployment

---

## Success Criteria

Phase 3 will be considered complete when:

1. ✓ All admin endpoints implemented with proper authorization
2. ✓ User management API fully functional
3. ✓ Creator dashboard provides useful metrics
4. ✓ Notifications API working
5. ✓ Content reporting system in place
6. ✓ 80%+ test coverage
7. ✓ API documentation complete
8. ✓ Rate limiting active
9. ✓ All action logging working
10. ✓ Zero security vulnerabilities in security audit

---

**Next Step**: Begin Week 1 implementation with admin authorization middleware

---

*Generated: November 6, 2025*
