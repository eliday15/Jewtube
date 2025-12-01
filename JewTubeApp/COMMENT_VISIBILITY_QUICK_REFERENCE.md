# Comment Visibility Issue - Quick Reference

## The Problem in One Sentence
**Comments approved in Firestore don't appear on the watch page because VideoController queries MySQL where the comments don't exist.**

---

## Key Facts

### What System Stores Comments?
- **Creation**: Firestore (CommentController::store)
- **Approval**: Firestore (CommentModerationController::approve)
- **Display**: MySQL (VideoController::watch)
- **Result**: Mismatch - comments exist in wrong database

### Status Field Mismatch
| System | Field | Values |
|--------|-------|--------|
| Firestore | `status` (string) | 'underreview', 'approved', 'rejected' |
| MySQL | `is_approved` (boolean) | true/false |

### The Broken Flow
```
1. User creates comment → Saved to FIRESTORE only
2. Admin approves → Updates FIRESTORE only  
3. User views video → VideoController queries MYSQL only
4. Result: "Not found" → No comments appear
```

---

## Code Locations

### Where Comments are Created (FIRESTORE)
**File**: `app/Http/Controllers/Platform/CommentController.php` (Line 47-49)
```php
$comment = new Comment($commentData);
$comment->save();  // ← Saves to Firestore only
```

### Where Comments are Approved (FIRESTORE)
**File**: `app/Http/Controllers/Web/CommentModerationController.php` (Line 106-107)
```php
$comment->status = 'approved';
$comment->save();  // ← Updates Firestore only
```

### Where Comments are Queried (MYSQL)
**File**: `app/Http/Controllers/Platform/VideoController.php` (Line 56-60)
```php
$approvedComments = PlatformComment::with('user')
    ->where('video_id', $videoId)
    ->where('is_approved', true)  // ← Queries MySQL
    ->orderByDesc('created_at')
    ->get();
```

### Frontend Expects Wrong Field
**File**: `resources/views/platform/watch.blade.php` (Line 207)
```blade
{{ $comment->status === 'underreview' ? 'bg-yellow-50' : '' }}
```
But PlatformComment has `is_approved` (boolean), not `status` (string)!

---

## Why Pending Comments Don't Show to Author

Line 63-77 of VideoController tries to fetch pending comments from MySQL:
```php
$userPendingComments = PlatformComment::with('user')
    ->where('video_id', $videoId)
    ->where('user_id', $currentUser->id)
    ->where('is_approved', false)  // ← Queries MySQL for is_approved=false
    ->orderByDesc('created_at')
    ->get();
```

**But the comment was saved to Firestore, not MySQL, so MySQL finds nothing.**

---

## Quick Fixes (Choose One)

### Option 1: Use Firestore for Display (RECOMMENDED)
Change VideoController to query Firestore Comment model instead of MySQL:
```php
// OLD:
$approvedComments = PlatformComment::where('video_id', $videoId)->where('is_approved', true)->get();

// NEW:
$approvedComments = Comment::where('videoId', '==', $videoId)->where('status', '==', 'approved')->get();
```

### Option 2: Sync MySQL on Approval
Update CommentModerationController to also update MySQL:
```php
$comment->status = 'approved';
$comment->save();  // Firestore

// Also update MySQL
$platformComment = PlatformComment::where('firebase_id', $id)->first();
if ($platformComment) {
    $platformComment->is_approved = true;
    $platformComment->save();
}
```

### Option 3: Create MySQL Record on Comment Creation
Update CommentController to save to both systems:
```php
$comment = new Comment($commentData);
$comment->save();  // Firestore

// Also create MySQL record
PlatformComment::create([
    'firebase_id' => $commentId,
    'video_id' => $videoId,
    'user_id' => $userId,
    'comment_text' => $content,
    'is_approved' => false,
]);
```

---

## Files That Need Changes

| File | Change | Why |
|------|--------|-----|
| `VideoController.php` | Query Firestore instead of MySQL (or sync MySQL on approval) | Comments exist in Firestore only |
| `CommentModerationController.php` | Update both systems on approval | MySQL currently never syncs |
| `CommentController.php` | Create MySQL records or stop using MySQL | Comments created in Firestore only |
| `watch.blade.php` | Use correct field name (`is_approved` vs `status`) | Frontend checks wrong field |

---

## Database Schema Issue

### MySQL Migration (Default is TRUE!)
```php
$table->boolean('is_approved')->default(true);  // ← Wrong default!
```

This means:
- New MySQL comments default to approved
- But new Firestore comments default to underreview
- Creating the mismatch

---

## Real-World Impact

- **Approved comments**: Don't display (users can't see them)
- **Pending comments**: Don't display to author (even with badge)
- **Likes/Dislikes**: Don't work (queries MySQL which is empty)
- **Comment count**: Wrong (might show 0 even if comments exist in Firestore)

---

## Testing the Issue

```bash
# Check Firestore
curl https://firestore-api.com/projects/{project}/databases/(default)/documents/comments

# Check MySQL  
SELECT COUNT(*) FROM platform_comments WHERE video_id = 7885 AND is_approved = true;
# Result: 0 (even if Firestore has approved comments)
```

---

## Status
**Confirmed**: Dual-system issue causing comment invisibility
**Severity**: HIGH - Blocks core comment feature
**Solution**: Choose one of three options above and implement
