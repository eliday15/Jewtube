# Review Workflow - Quick Reference

## Current Status at a Glance

```
FIREBASE COMMENTS                PLATFORM COMMENTS
(Firestore)                      (MySQL)
✓ FULLY WORKING                  ✗ NOT WORKING
✓ Admin review UI exists         ✗ No admin interface
✓ Approval notifications         ✗ No notifications
status: 'underreview'            is_approved: true (WRONG DEFAULT!)
       'approved'
       'rejected'

PLATFORM CHANNELS                PLATFORM VIDEOS
(MySQL)                          (MySQL)
⚠ PARTIALLY WORKING              ✗ NOT WORKING
✓ Good database schema           ✗ No admin interface
✗ No admin interface             ✗ No approval workflow
✓ Rejection reasons saved        ✗ Boolean field (not enum)
status: 'pending'                is_approved: false (good default)
       'approved'
       'rejected'
       'suspended'
```

---

## The THREE Big Issues

### Issue 1: Platform Comments Default is WRONG

**Current**: `is_approved = true` (comments visible immediately)
**Should be**: `is_approved = false` (requires admin approval)

**Impact**: All comments bypass moderation!

```php
// Migration line 32 - WRONG!
$table->boolean('is_approved')->default(true);

// Should be:
$table->boolean('is_approved')->default(false);
```

### Issue 2: Platform Comments & Videos Have NO Admin Interface

**What exists**: Database fields for approval
**What's missing**: 
- No controllers to list pending items
- No routes for approve/reject
- No views for admin UI
- No API endpoints

### Issue 3: Inconsistent Field Names

**Firebase Comments**: Uses `status` enum ('underreview', 'approved', 'rejected')
**Platform Comments**: Uses `is_approved` boolean
**Platform Channels**: Uses `status` enum ('pending', 'approved', 'rejected', 'suspended')
**Platform Videos**: Uses `is_approved` boolean

**Problem**: Can't use same code pattern for all!

---

## What Needs to Be Built

### Priority 1: Fix Platform Comments Review

**Files to change**:
```
Database: 2025_10_30_214928_create_platform_comments_table.php
  - Change default(true) → default(false)
  
Model: app/Models/PlatformComment.php
  - Add 'is_approved' to fillable array
  - Add 'dislike_count' to fillable array (already in schema!)
  - Add isApproved() method
  
Controller: Create app/Http/Controllers/Admin/PlatformCommentModerationController.php
  - List pending comments (is_approved = false)
  - Approve single/bulk
  - Reject single/bulk
  
Routes: routes/web.php or routes/api.php
  - GET /admin/comments → list
  - POST /admin/comments/{id}/approve
  - POST /admin/comments/{id}/reject
  - POST /admin/comments/bulk-approve
```

### Priority 2: Build Platform Channels Review

**Files to create**:
```
Controller: Create app/Http/Controllers/Admin/ChannelApprovalController.php
  - List pending channels (status = 'pending')
  - Approve (set status → 'approved', set approved_at)
  - Reject (set status → 'rejected', save rejection_reasons)
  - Suspend (set status → 'suspended')
  
Routes: routes/web.php or routes/api.php
  - GET /admin/channels → list pending
  - POST /admin/channels/{id}/approve
  - POST /admin/channels/{id}/reject
  - POST /admin/channels/{id}/suspend
  
View: resources/views/admin/channels/pending.blade.php
  - Display pending channels
  - Channel preview (profile pic, banner, description, owner)
  - Approve/Reject/Suspend buttons
  - Rejection reason input (textarea)
```

### Priority 3: Build Platform Videos Review

**Files to create**:
```
Controller: Create app/Http/Controllers/Admin/VideoApprovalController.php
  - List pending videos (is_approved = false AND is_deleted = false)
  - Approve (set is_approved → true)
  - Reject (set is_approved → false)
  - Note: Consider adding approval_status enum migration first
  
Routes: routes/web.php or routes/api.php
  - GET /admin/videos → list pending
  - POST /admin/videos/{id}/approve
  - POST /admin/videos/{id}/reject
  - POST /admin/videos/bulk-approve
  
View: resources/views/admin/videos/pending.blade.php
  - Display pending videos
  - Video thumbnail + preview
  - Title, description, channel name
  - Uploader (channel owner)
  - Approve/Reject buttons
```

---

## Code Examples

### Listing Pending Platform Comments

```php
// Controller
$pendingComments = PlatformComment::where('is_approved', false)
    ->with('video', 'user')
    ->orderBy('created_at', 'desc')
    ->paginate(15);

return view('admin.comments.pending', compact('pendingComments'));
```

### Listing Pending Channels

```php
// Controller
$pendingChannels = PlatformChannel::where('status', 'pending')
    ->with('owner')
    ->orderBy('created_at', 'desc')
    ->paginate(10);

return view('admin.channels.pending', compact('pendingChannels'));
```

### Approving a Channel

```php
// Controller
$channel = PlatformChannel::findOrFail($id);

$channel->update([
    'status' => 'approved',
    'approved_at' => now()
]);

// Notify user
notifyUser($channel->owner_id, "Your channel '$channel->channel_name' has been approved!");

return response()->json(['success' => true]);
```

### Rejecting with Reasons

```php
// Controller
$channel = PlatformChannel::findOrFail($id);

$channel->update([
    'status' => 'rejected',
    'rejection_reasons' => request('reasons') // Array of strings
]);

// Notify user
notifyUser($channel->owner_id, [
    'title' => "Your channel was not approved",
    'reasons' => request('reasons')
]);

return response()->json(['success' => true]);
```

---

## Database Query References

### Get All Pending Comments (Platform)
```php
PlatformComment::where('is_approved', false)
    ->with(['video', 'user'])
    ->orderBy('created_at', 'desc')
    ->get();
```

### Get All Pending Channels
```php
PlatformChannel::where('status', 'pending')
    ->with('owner')
    ->orderBy('created_at', 'desc')
    ->get();
```

### Get All Pending Videos
```php
PlatformVideo::where('is_approved', false)
    ->where('is_deleted', false)
    ->with(['channel', 'channel.owner'])
    ->orderBy('upload_time', 'desc')
    ->get();
```

### Get All Rejected Items with Reasons
```php
// Channels
PlatformChannel::where('status', 'rejected')
    ->where('rejection_reasons', '!=', null)
    ->get();

// Videos (if we add rejection_reasons)
PlatformVideo::where('status', 'rejected')
    ->where('rejection_reasons', '!=', null)
    ->get();
```

---

## API Endpoint Design

### Admin Comment Review Endpoints

```
GET    /api/admin/comments
       - List pending comments
       - Query params: page, per_page, sort

POST   /api/admin/comments/{id}/approve
       - Approve single comment
       - Body: none (or notes field)
       - Response: { success: true, message: "..." }

POST   /api/admin/comments/{id}/reject
       - Reject single comment
       - Body: { reason: "Inappropriate content" }
       - Response: { success: true }

POST   /api/admin/comments/bulk-approve
       - Approve multiple comments
       - Body: { comment_ids: [1, 2, 3] }
       - Response: { success: true, approved_count: 3 }

POST   /api/admin/comments/bulk-reject
       - Reject multiple comments
       - Body: { comment_ids: [1, 2, 3], reason: "Spam" }
       - Response: { success: true, rejected_count: 3 }
```

### Admin Channel Approval Endpoints

```
GET    /api/admin/channels
       - List pending channels
       - Query params: page, per_page, status, sort

GET    /api/admin/channels/{id}
       - Get channel details (preview for approval)
       - Response includes: profile_url, banner_url, description, owner info

POST   /api/admin/channels/{id}/approve
       - Approve channel
       - Response: { success: true, channel: {...} }

POST   /api/admin/channels/{id}/reject
       - Reject channel with reasons
       - Body: { reasons: ["Too short description", "Inappropriate banner"] }
       - Response: { success: true }

POST   /api/admin/channels/{id}/suspend
       - Suspend channel (for violations)
       - Body: { reason: "Multiple policy violations" }
       - Response: { success: true }
```

### Admin Video Approval Endpoints

```
GET    /api/admin/videos
       - List pending videos
       - Query params: page, per_page, sort, channel_id

GET    /api/admin/videos/{id}
       - Get video details with preview info
       - Response includes: thumbnail, title, description, channel, duration

POST   /api/admin/videos/{id}/approve
       - Approve video
       - Response: { success: true }

POST   /api/admin/videos/{id}/reject
       - Reject video
       - Body: { reason: "Copyright violation" }
       - Response: { success: true }

POST   /api/admin/videos/bulk-approve
       - Approve multiple videos
       - Body: { video_ids: [1, 2, 3] }
       - Response: { success: true, approved_count: 3 }
```

---

## Notification Events

After approval/rejection, notify users:

### Comment Approved
```
Title: "Your comment was approved!"
Body: "Your comment on '[Video Title]' has been approved and is now visible."
```

### Comment Rejected
```
Title: "Your comment wasn't approved"
Body: "Your comment didn't meet our community guidelines."
```

### Channel Approved
```
Title: "Your channel is approved!"
Body: "Your channel '[Channel Name]' has been reviewed and approved. You can now upload videos!"
```

### Channel Rejected
```
Title: "Your channel needs changes"
Body: "Your channel wasn't approved yet. Reasons:
- Description is too short
- Banner image is inappropriate
Please update and resubmit."
```

### Video Approved
```
Title: "Your video is live!"
Body: "Your video '[Video Title]' has been approved and is now available for viewers."
```

### Video Rejected
```
Title: "Your video wasn't approved"
Body: "Your video '[Video Title]' couldn't be approved. Reason: Copyright content"
```

---

## Migration: Fix Platform Comments Default

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_comments', function (Blueprint $table) {
            // Change default from true to false
            $table->boolean('is_approved')->default(false)->change();
        });
        
        // Add dislike_count to fillable if missing
        // (Already in schema, just need to add to model fillable)
    }

    public function down(): void
    {
        Schema::table('platform_comments', function (Blueprint $table) {
            $table->boolean('is_approved')->default(true)->change();
        });
    }
};
```

---

## Model Updates Required

### PlatformComment - Add Missing Fields

```php
class PlatformComment extends Model
{
    // ... existing code ...

    protected $fillable = [
        'firebase_id',
        'video_id',
        'user_id',
        'parent_id',
        'comment_text',
        'like_count',
        'dislike_count',      // ← ADD THIS
        'is_approved',         // ← ADD THIS
    ];

    // ← ADD NEW METHOD
    public function isApproved(): bool
    {
        return $this->is_approved;
    }

    public function isPending(): bool
    {
        return !$this->is_approved;
    }
}
```

### PlatformChannel - Add Methods

```php
class PlatformChannel extends Model
{
    // ... existing code ...

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function getRejectionReasonsArray(): array
    {
        return $this->rejection_reasons ?? [];
    }
}
```

### PlatformVideo - Add Methods

```php
class PlatformVideo extends Model
{
    // ... existing code ...

    public function isApproved(): bool
    {
        return $this->is_approved;
    }

    public function isPending(): bool
    {
        return !$this->is_approved && !$this->is_deleted;
    }

    public function isVisible(): bool
    {
        return $this->is_approved && !$this->is_deleted;
    }
}
```

---

## Testing Checklist

### Platform Comments
- [ ] Create comment → default is_approved = false
- [ ] List pending comments → shows all with is_approved = false
- [ ] Approve comment → is_approved = true + notification sent
- [ ] Reject comment → stays is_approved = false + notification sent
- [ ] Bulk approve → multiple approved + notifications sent
- [ ] Bulk reject → multiple rejected + notifications sent

### Platform Channels
- [ ] Create channel → status = 'pending'
- [ ] List pending channels → shows all with status = 'pending'
- [ ] Approve channel → status = 'approved' + approved_at set + notification
- [ ] Reject channel → status = 'rejected' + rejection_reasons saved
- [ ] Suspend channel → status = 'suspended'
- [ ] Notification email contains rejection reasons if rejected

### Platform Videos
- [ ] Upload video → is_approved = false
- [ ] List pending videos → shows all with is_approved = false and is_deleted = false
- [ ] Approve video → is_approved = true + notification sent
- [ ] Reject video → stays is_approved = false + notification sent
- [ ] Bulk approve → multiple approved + notifications sent
- [ ] Rejected videos don't appear in user's channel video list

---

## File Structure When Done

```
JewTubePanel/
├── app/Http/Controllers/Admin/
│   ├── CommentModerationController.php (exists - Firebase comments)
│   ├── PlatformCommentModerationController.php (NEW)
│   ├── ChannelApprovalController.php (NEW)
│   └── VideoApprovalController.php (NEW)
├── app/Models/
│   ├── Comment.php (exists - Firebase)
│   ├── PlatformComment.php (UPDATE)
│   ├── PlatformChannel.php (UPDATE)
│   └── PlatformVideo.php (UPDATE)
├── database/migrations/
│   ├── 2025_10_30_214928_create_platform_comments_table.php (UPDATE)
│   ├── XXXX_XX_XX_XXXXXX_fix_platform_comments_approval.php (NEW)
│   └── (optional) XXXX_XX_XX_XXXXXX_standardize_video_approval.php (NEW)
├── resources/views/admin/
│   ├── comments/
│   │   └── moderate.blade.php (NEW for Platform)
│   ├── channels/
│   │   └── pending.blade.php (NEW)
│   └── videos/
│       └── pending.blade.php (NEW)
└── routes/
    └── web.php (UPDATE with new routes)
```

---

## Implementation Order

1. **Phase 1: Fix & Build Platform Comments**
   - Update migration (change default)
   - Update PlatformComment model
   - Create PlatformCommentModerationController
   - Add routes
   - Create views
   - Test thoroughly

2. **Phase 2: Build Platform Channels**
   - Create ChannelApprovalController
   - Add routes
   - Create views
   - Test thoroughly

3. **Phase 3: Build Platform Videos**
   - Create VideoApprovalController
   - (Optional) Add approval_status enum migration
   - Add routes
   - Create views
   - Test thoroughly

4. **Phase 4: Notifications & Polish**
   - Add notification events for all three
   - Email templates for rejections
   - Admin dashboard with pending counts
   - User notification preferences

---

## Key Differences from Firebase Comments

| Aspect | Firebase | Platform |
|--------|----------|----------|
| **Database** | Firestore | MySQL |
| **Default Status** | 'underreview' | false (needs fixing!) |
| **Controller** | CommentModerationController | PlatformCommentModerationController (new) |
| **Field Type** | `status` enum | `is_approved` boolean |
| **Rejection Reasons** | Not stored | Could add JSON field |
| **Queries** | Firebase SDK | Eloquent ORM |

