# Moderation Notification Implementation Guide

## Quick Reference

**Current State**: Only comment approval notifications implemented in Admin controller
**Target**: Add notifications to ALL moderation actions (approve, reject, suspend)

---

## Phase 1: Database Schema Update

### Migration File
Create: `database/migrations/2025_11_04_add_notification_fields.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Add missing fields for channels and rejections
            $table->string('channel_id')->nullable()->after('video_id');
            $table->string('channel_name')->nullable()->after('channel_id');
            $table->text('rejection_reason')->nullable()->after('channel_name');
            $table->string('action_type')->default('notification')->after('type');
            
            // Add indexes for performance
            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'action_type']);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'type']);
            $table->dropIndex(['user_id', 'action_type']);
            $table->dropColumn(['channel_id', 'channel_name', 'rejection_reason', 'action_type']);
        });
    }
};
```

### Run Migration
```bash
php artisan migrate
```

### Update Notification Model
File: `app/Models/Notification.php`

Add to `$fillable` array:
```php
'channel_id',
'channel_name',
'rejection_reason',
'action_type'
```

Add to `$casts`:
```php
'created_at' => 'datetime',
'updated_at' => 'datetime'
```

---

## Phase 2: Extend NotificationService

File: `app/Services/NotificationService.php`

### Add New Methods:

#### 1. Comment Rejection
```php
/**
 * Create a notification when a comment is rejected
 */
public static function commentRejected($commentId, $reason = null)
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
            'type' => 'comment_rejected',
            'action_type' => 'alert',
            'message' => 'Your comment has been rejected',
            'comment_id' => $commentId,
            'video_id' => $comment->videoId,
            'video_title' => $videoTitle,
            'rejection_reason' => $reason ?? 'Violates community guidelines',
            'read' => false
        ]);

        \Log::info("Notification created for user {$comment->userId} - comment {$commentId} rejected");

        return true;
    } catch (\Exception $e) {
        \Log::error("Failed to create comment rejection notification: " . $e->getMessage());
        return false;
    }
}
```

#### 2. Channel Approval
```php
/**
 * Create a notification when a channel is approved
 */
public static function channelApproved($channelId)
{
    try {
        $channel = \App\Models\PlatformChannel::find($channelId);

        if (!$channel || !$channel->owner) {
            \Log::warning("Cannot create notification: Channel {$channelId} or owner not found");
            return false;
        }

        // Create notification
        Notification::create([
            'user_id' => $channel->owner->firebase_uid,
            'type' => 'channel_approved',
            'action_type' => 'notification',
            'message' => 'Your channel has been approved and is now live!',
            'channel_id' => $channel->firebase_id ?? $channel->id,
            'channel_name' => $channel->channel_name,
            'read' => false
        ]);

        \Log::info("Notification created for user {$channel->owner->firebase_uid} - channel {$channelId} approved");

        return true;
    } catch (\Exception $e) {
        \Log::error("Failed to create channel approval notification: " . $e->getMessage());
        return false;
    }
}
```

#### 3. Channel Rejection
```php
/**
 * Create a notification when a channel is rejected
 */
public static function channelRejected($channelId, $reasons = [])
{
    try {
        $channel = \App\Models\PlatformChannel::find($channelId);

        if (!$channel || !$channel->owner) {
            \Log::warning("Cannot create notification: Channel {$channelId} or owner not found");
            return false;
        }

        // Format reasons as comma-separated string
        $reasonText = is_array($reasons) ? implode(', ', $reasons) : (string)$reasons;

        // Create notification
        Notification::create([
            'user_id' => $channel->owner->firebase_uid,
            'type' => 'channel_rejected',
            'action_type' => 'alert',
            'message' => 'Your channel application has been rejected',
            'channel_id' => $channel->firebase_id ?? $channel->id,
            'channel_name' => $channel->channel_name,
            'rejection_reason' => $reasonText,
            'read' => false
        ]);

        \Log::info("Notification created for user {$channel->owner->firebase_uid} - channel {$channelId} rejected");

        return true;
    } catch (\Exception $e) {
        \Log::error("Failed to create channel rejection notification: " . $e->getMessage());
        return false;
    }
}
```

#### 4. Channel Suspension
```php
/**
 * Create a notification when a channel is suspended
 */
public static function channelSuspended($channelId, $reasons = [])
{
    try {
        $channel = \App\Models\PlatformChannel::find($channelId);

        if (!$channel || !$channel->owner) {
            \Log::warning("Cannot create notification: Channel {$channelId} or owner not found");
            return false;
        }

        // Format reasons as comma-separated string
        $reasonText = is_array($reasons) ? implode(', ', $reasons) : (string)$reasons;

        // Create notification
        Notification::create([
            'user_id' => $channel->owner->firebase_uid,
            'type' => 'channel_suspended',
            'action_type' => 'warning',
            'message' => 'Your channel has been suspended',
            'channel_id' => $channel->firebase_id ?? $channel->id,
            'channel_name' => $channel->channel_name,
            'rejection_reason' => $reasonText,
            'read' => false
        ]);

        \Log::info("Notification created for user {$channel->owner->firebase_uid} - channel {$channelId} suspended");

        return true;
    } catch (\Exception $e) {
        \Log::error("Failed to create channel suspension notification: " . $e->getMessage());
        return false;
    }
}
```

#### 5. Video Approval
```php
/**
 * Create a notification when a video is approved
 */
public static function videoApproved($videoId)
{
    try {
        $video = \App\Models\PlatformVideo::with('channel.owner')->find($videoId);

        if (!$video || !$video->channel || !$video->channel->owner) {
            \Log::warning("Cannot create notification: Video {$videoId}, channel, or owner not found");
            return false;
        }

        // Create notification
        Notification::create([
            'user_id' => $video->channel->owner->firebase_uid,
            'type' => 'video_approved',
            'action_type' => 'notification',
            'message' => "Your video '{$video->video_title}' has been approved",
            'video_id' => $video->firebase_id ?? $video->id,
            'video_title' => $video->video_title,
            'channel_id' => $video->channel->firebase_id ?? $video->channel->id,
            'channel_name' => $video->channel->channel_name,
            'read' => false
        ]);

        \Log::info("Notification created for user {$video->channel->owner->firebase_uid} - video {$videoId} approved");

        return true;
    } catch (\Exception $e) {
        \Log::error("Failed to create video approval notification: " . $e->getMessage());
        return false;
    }
}
```

#### 6. Video Rejection
```php
/**
 * Create a notification when a video is rejected
 */
public static function videoRejected($videoId, $reason = null)
{
    try {
        $video = \App\Models\PlatformVideo::with('channel.owner')->find($videoId);

        if (!$video || !$video->channel || !$video->channel->owner) {
            \Log::warning("Cannot create notification: Video {$videoId}, channel, or owner not found");
            return false;
        }

        // Create notification
        Notification::create([
            'user_id' => $video->channel->owner->firebase_uid,
            'type' => 'video_rejected',
            'action_type' => 'alert',
            'message' => "Your video '{$video->video_title}' has been rejected",
            'video_id' => $video->firebase_id ?? $video->id,
            'video_title' => $video->video_title,
            'channel_id' => $video->channel->firebase_id ?? $video->channel->id,
            'channel_name' => $video->channel->channel_name,
            'rejection_reason' => $reason ?? 'Violates community guidelines',
            'read' => false
        ]);

        \Log::info("Notification created for user {$video->channel->owner->firebase_uid} - video {$videoId} rejected");

        return true;
    } catch (\Exception $e) {
        \Log::error("Failed to create video rejection notification: " . $e->getMessage());
        return false;
    }
}
```

---

## Phase 3: Update Controllers

### 1. Admin CommentModerationController
File: `app/Http/Controllers/Admin/CommentModerationController.php`

**Update `reject()` method** (around line 60):

BEFORE:
```php
public function reject($id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        // Update comment status
        $comment->status = 'rejected';
        $comment->save();

        return response()->json([
            'success' => true,
            'message' => 'Comment rejected'
        ]);
    } catch (\Exception $e) {
        \Log::error('Comment rejection error: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Failed to reject comment: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function reject(Request $request, $id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        // Get rejection reason from request or use default
        $reason = $request->input('reason', 'Violates community guidelines');

        // Update comment status
        $comment->status = 'rejected';
        $comment->save();

        // Create notification for the user
        NotificationService::commentRejected($id, $reason);

        return response()->json([
            'success' => true,
            'message' => 'Comment rejected and user notified'
        ]);
    } catch (\Exception $e) {
        \Log::error('Comment rejection error: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Failed to reject comment: ' . $e->getMessage()
        ], 500);
    }
}
```

---

### 2. Web CommentModerationController
File: `app/Http/Controllers/Web/CommentModerationController.php`

**Update `approve()` method** (around line 93):

BEFORE:
```php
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

AFTER:
```php
public function approve($id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        $comment->status = 'approved';
        $comment->save();

        // Create notification for the user
        NotificationService::commentApproved($id);

        Log::info("Comment {$id} approved by admin");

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

**Update `reject()` method** (around line 124):

BEFORE:
```php
public function reject(Request $request, $id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        $comment->status = 'rejected';
        $comment->rejectionReason = $request->input('reason', 'Violates community guidelines');
        $comment->save();

        Log::info("Comment {$id} rejected by admin");

        return response()->json([
            'success' => true,
            'message' => 'Comment rejected successfully'
        ]);
    } catch (\Exception $e) {
        Log::error('Comment reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject comment: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function reject(Request $request, $id)
{
    try {
        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        $reason = $request->input('reason', 'Violates community guidelines');
        $comment->status = 'rejected';
        $comment->rejectionReason = $reason;
        $comment->save();

        // Create notification for the user
        NotificationService::commentRejected($id, $reason);

        Log::info("Comment {$id} rejected by admin");

        return response()->json([
            'success' => true,
            'message' => 'Comment rejected successfully'
        ]);
    } catch (\Exception $e) {
        Log::error('Comment reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject comment: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `bulkApprove()` method** (around line 186):

BEFORE:
```php
public function bulkApprove(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $approved = 0;

        foreach ($ids as $id) {
            $comment = Comment::find($id);
            if ($comment) {
                $comment->status = 'approved';
                $comment->save();
                $approved++;
            }
        }

        Log::info("Bulk approved {$approved} comments");

        return response()->json([
            'success' => true,
            'message' => "{$approved} comments approved successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk approve: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function bulkApprove(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $approved = 0;

        foreach ($ids as $id) {
            $comment = Comment::find($id);
            if ($comment) {
                $comment->status = 'approved';
                $comment->save();
                
                // Create notification for each user
                NotificationService::commentApproved($id);
                $approved++;
            }
        }

        Log::info("Bulk approved {$approved} comments");

        return response()->json([
            'success' => true,
            'message' => "{$approved} comments approved successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk approve: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `bulkReject()` method** (around line 220):

BEFORE:
```php
public function bulkReject(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $reason = $request->input('reason', 'Violates community guidelines');
        $rejected = 0;

        foreach ($ids as $id) {
            $comment = Comment::find($id);
            if ($comment) {
                $comment->status = 'rejected';
                $comment->rejectionReason = $reason;
                $comment->save();
                $rejected++;
            }
        }

        Log::info("Bulk rejected {$rejected} comments");

        return response()->json([
            'success' => true,
            'message' => "{$rejected} comments rejected successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk reject: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function bulkReject(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $reason = $request->input('reason', 'Violates community guidelines');
        $rejected = 0;

        foreach ($ids as $id) {
            $comment = Comment::find($id);
            if ($comment) {
                $comment->status = 'rejected';
                $comment->rejectionReason = $reason;
                $comment->save();
                
                // Create notification for each user
                NotificationService::commentRejected($id, $reason);
                $rejected++;
            }
        }

        Log::info("Bulk rejected {$rejected} comments");

        return response()->json([
            'success' => true,
            'message' => "{$rejected} comments rejected successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk reject: ' . $e->getMessage()
        ], 500);
    }
}
```

---

### 3. ChannelApprovalController
File: `app/Http/Controllers/Web/ChannelApprovalController.php`

**Add import at top**:
```php
use App\Services\NotificationService;
```

**Update `approve()` method** (around line 64):

BEFORE:
```php
public function approve($id)
{
    try {
        $channel = PlatformChannel::findOrFail($id);

        $channel->status = 'approved';
        $channel->approved_at = now();
        $channel->rejection_reasons = null;
        $channel->save();

        Log::info("Channel {$id} ({$channel->channel_name}) approved by admin");

        return response()->json([
            'success' => true,
            'message' => 'Channel approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Channel approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve channel: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function approve($id)
{
    try {
        $channel = PlatformChannel::findOrFail($id);

        $channel->status = 'approved';
        $channel->approved_at = now();
        $channel->rejection_reasons = null;
        $channel->save();

        // Create notification for the channel owner
        NotificationService::channelApproved($id);

        Log::info("Channel {$id} ({$channel->channel_name}) approved by admin");

        return response()->json([
            'success' => true,
            'message' => 'Channel approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Channel approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve channel: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `reject()` method** (around line 93):

BEFORE:
```php
public function reject(Request $request, $id)
{
    try {
        $request->validate([
            'reasons' => 'required|array|min:1',
            'reasons.*' => 'string'
        ]);

        $channel = PlatformChannel::findOrFail($id);

        $channel->status = 'rejected';
        $channel->rejection_reasons = $request->input('reasons');
        $channel->approved_at = null;
        $channel->save();

        Log::info("Channel {$id} ({$channel->channel_name}) rejected by admin");

        return response()->json([
            'success' => true,
            'message' => 'Channel rejected successfully'
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);

    } catch (\Exception $e) {
        Log::error('Channel reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject channel: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function reject(Request $request, $id)
{
    try {
        $request->validate([
            'reasons' => 'required|array|min:1',
            'reasons.*' => 'string'
        ]);

        $channel = PlatformChannel::findOrFail($id);

        $reasons = $request->input('reasons');
        $channel->status = 'rejected';
        $channel->rejection_reasons = $reasons;
        $channel->approved_at = null;
        $channel->save();

        // Create notification for the channel owner
        NotificationService::channelRejected($id, $reasons);

        Log::info("Channel {$id} ({$channel->channel_name}) rejected by admin");

        return response()->json([
            'success' => true,
            'message' => 'Channel rejected successfully'
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);

    } catch (\Exception $e) {
        Log::error('Channel reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject channel: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `suspend()` method** (around line 134):

BEFORE:
```php
public function suspend(Request $request, $id)
{
    try {
        $request->validate([
            'reasons' => 'required|array|min:1',
            'reasons.*' => 'string'
        ]);

        $channel = PlatformChannel::findOrFail($id);

        $channel->status = 'suspended';
        $channel->rejection_reasons = $request->input('reasons');
        $channel->save();

        Log::info("Channel {$id} ({$channel->channel_name}) suspended by admin");

        return response()->json([
            'success' => true,
            'message' => 'Channel suspended successfully'
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);

    } catch (\Exception $e) {
        Log::error('Channel suspend error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to suspend channel: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function suspend(Request $request, $id)
{
    try {
        $request->validate([
            'reasons' => 'required|array|min:1',
            'reasons.*' => 'string'
        ]);

        $channel = PlatformChannel::findOrFail($id);

        $reasons = $request->input('reasons');
        $channel->status = 'suspended';
        $channel->rejection_reasons = $reasons;
        $channel->save();

        // Create notification for the channel owner
        NotificationService::channelSuspended($id, $reasons);

        Log::info("Channel {$id} ({$channel->channel_name}) suspended by admin");

        return response()->json([
            'success' => true,
            'message' => 'Channel suspended successfully'
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);

    } catch (\Exception $e) {
        Log::error('Channel suspend error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to suspend channel: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `bulkApprove()` method** (around line 201):

BEFORE:
```php
public function bulkApprove(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $approved = PlatformChannel::whereIn('id', $ids)
            ->update([
                'status' => 'approved',
                'approved_at' => now(),
                'rejection_reasons' => null
            ]);

        Log::info("Bulk approved {$approved} channels");

        return response()->json([
            'success' => true,
            'message' => "{$approved} channels approved successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk approve channels error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk approve: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function bulkApprove(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        
        // Get channels before updating for notification
        $channels = PlatformChannel::whereIn('id', $ids)->get();
        
        PlatformChannel::whereIn('id', $ids)
            ->update([
                'status' => 'approved',
                'approved_at' => now(),
                'rejection_reasons' => null
            ]);

        // Create notification for each channel owner
        foreach ($channels as $channel) {
            NotificationService::channelApproved($channel->id);
        }

        Log::info("Bulk approved {$channels->count()} channels");

        return response()->json([
            'success' => true,
            'message' => "{$channels->count()} channels approved successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk approve channels error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk approve: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `bulkReject()` method** (around line 231):

BEFORE:
```php
public function bulkReject(Request $request)
{
    try {
        $request->validate([
            'ids' => 'required|array|min:1',
            'reasons' => 'required|array|min:1',
            'reasons.*' => 'string'
        ]);

        $ids = $request->input('ids');
        $reasons = $request->input('reasons');

        $rejected = PlatformChannel::whereIn('id', $ids)
            ->update([
                'status' => 'rejected',
                'rejection_reasons' => $reasons,
                'approved_at' => null
            ]);

        Log::info("Bulk rejected {$rejected} channels");

        return response()->json([
            'success' => true,
            'message' => "{$rejected} channels rejected successfully"
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);

    } catch (\Exception $e) {
        Log::error('Bulk reject channels error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk reject: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function bulkReject(Request $request)
{
    try {
        $request->validate([
            'ids' => 'required|array|min:1',
            'reasons' => 'required|array|min:1',
            'reasons.*' => 'string'
        ]);

        $ids = $request->input('ids');
        $reasons = $request->input('reasons');

        // Get channels before updating for notification
        $channels = PlatformChannel::whereIn('id', $ids)->get();
        
        PlatformChannel::whereIn('id', $ids)
            ->update([
                'status' => 'rejected',
                'rejection_reasons' => $reasons,
                'approved_at' => null
            ]);

        // Create notification for each channel owner
        foreach ($channels as $channel) {
            NotificationService::channelRejected($channel->id, $reasons);
        }

        Log::info("Bulk rejected {$channels->count()} channels");

        return response()->json([
            'success' => true,
            'message' => "{$channels->count()} channels rejected successfully"
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);

    } catch (\Exception $e) {
        Log::error('Bulk reject channels error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk reject: ' . $e->getMessage()
        ], 500);
    }
}
```

---

### 4. VideoApprovalController
File: `app/Http/Controllers/Web/VideoApprovalController.php`

**Add import at top**:
```php
use App\Services\NotificationService;
```

**Update `approve()` method** (around line 78):

BEFORE:
```php
public function approve($id)
{
    try {
        $video = PlatformVideo::findOrFail($id);

        $video->is_approved = true;
        $video->save();

        Log::info("Video {$id} ({$video->video_title}) approved by admin");

        return response()->json([
            'success' => true,
            'message' => 'Video approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Video approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve video: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function approve($id)
{
    try {
        $video = PlatformVideo::findOrFail($id);

        $video->is_approved = true;
        $video->save();

        // Create notification for the video's channel owner
        NotificationService::videoApproved($id);

        Log::info("Video {$id} ({$video->video_title}) approved by admin");

        return response()->json([
            'success' => true,
            'message' => 'Video approved successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Video approve error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to approve video: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `reject()` method** (around line 105):

BEFORE:
```php
public function reject(Request $request, $id)
{
    try {
        $video = PlatformVideo::findOrFail($id);

        $video->is_approved = false;
        $video->save();

        Log::info("Video {$id} ({$video->video_title}) rejected by admin");

        return response()->json([
            'success' => true,
            'message' => 'Video rejected successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Video reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject video: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function reject(Request $request, $id)
{
    try {
        $video = PlatformVideo::findOrFail($id);

        $reason = $request->input('reason', 'Violates community guidelines');
        $video->is_approved = false;
        $video->save();

        // Create notification for the video's channel owner
        NotificationService::videoRejected($id, $reason);

        Log::info("Video {$id} ({$video->video_title}) rejected by admin");

        return response()->json([
            'success' => true,
            'message' => 'Video rejected successfully'
        ]);

    } catch (\Exception $e) {
        Log::error('Video reject error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to reject video: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `bulkApprove()` method** (around line 219):

BEFORE:
```php
public function bulkApprove(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $approved = PlatformVideo::whereIn('id', $ids)
            ->update(['is_approved' => true]);

        Log::info("Bulk approved {$approved} videos");

        return response()->json([
            'success' => true,
            'message' => "{$approved} videos approved successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk approve videos error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk approve: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function bulkApprove(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        
        // Get videos before updating for notification
        $videos = PlatformVideo::whereIn('id', $ids)->get();
        
        PlatformVideo::whereIn('id', $ids)
            ->update(['is_approved' => true]);

        // Create notification for each video's channel owner
        foreach ($videos as $video) {
            NotificationService::videoApproved($video->id);
        }

        Log::info("Bulk approved {$videos->count()} videos");

        return response()->json([
            'success' => true,
            'message' => "{$videos->count()} videos approved successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk approve videos error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk approve: ' . $e->getMessage()
        ], 500);
    }
}
```

**Update `bulkReject()` method** (around line 245):

BEFORE:
```php
public function bulkReject(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $rejected = PlatformVideo::whereIn('id', $ids)
            ->update(['is_approved' => false]);

        Log::info("Bulk rejected {$rejected} videos");

        return response()->json([
            'success' => true,
            'message' => "{$rejected} videos rejected successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk reject videos error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk reject: ' . $e->getMessage()
        ], 500);
    }
}
```

AFTER:
```php
public function bulkReject(Request $request)
{
    try {
        $ids = $request->input('ids', []);
        $reason = $request->input('reason', 'Violates community guidelines');
        
        // Get videos before updating for notification
        $videos = PlatformVideo::whereIn('id', $ids)->get();
        
        PlatformVideo::whereIn('id', $ids)
            ->update(['is_approved' => false]);

        // Create notification for each video's channel owner
        foreach ($videos as $video) {
            NotificationService::videoRejected($video->id, $reason);
        }

        Log::info("Bulk rejected {$videos->count()} videos");

        return response()->json([
            'success' => true,
            'message' => "{$videos->count()} videos rejected successfully"
        ]);

    } catch (\Exception $e) {
        Log::error('Bulk reject videos error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to bulk reject: ' . $e->getMessage()
        ], 500);
    }
}
```

---

## Implementation Checklist

- [ ] Create migration for new notification fields
- [ ] Run migration: `php artisan migrate`
- [ ] Update Notification model with new fields
- [ ] Add all 6 new methods to NotificationService
- [ ] Update Admin CommentModerationController::reject()
- [ ] Update Web CommentModerationController (all 4 methods)
- [ ] Update ChannelApprovalController (all 5 methods)
- [ ] Update VideoApprovalController (all 4 methods)
- [ ] Test comment approval notifications
- [ ] Test comment rejection notifications
- [ ] Test channel approval notifications
- [ ] Test channel rejection notifications
- [ ] Test channel suspension notifications
- [ ] Test video approval notifications
- [ ] Test video rejection notifications
- [ ] Test bulk operations with notifications
- [ ] Review logs for errors
- [ ] Update frontend UI to display new notification types if needed

