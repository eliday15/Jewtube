# Laravel Comment Creation - Quick Start Guide

## TL;DR - Create a Comment in 3 Steps

```php
use Google\Cloud\Firestore\FirestoreClient;
use Google\Cloud\Firestore\Timestamp;

// 1. Get Firestore collection
$firestore = new FirestoreClient(['projectId' => 'your-project-id']);
$commentsCollection = $firestore->collection('comments');
$newCommentRef = $commentsCollection->newDocument();

// 2. Prepare comment data (EXACT field names - case-sensitive!)
$commentData = [
    'id' => $newCommentRef->id(),
    'videoId' => $videoId,              // String
    'userId' => $userId,                // String
    'comment' => $commentText,          // String
    'likedBy' => [],                    // Empty array
    'dislikedBy' => [],                 // Empty array
    'commentTime' => new Timestamp(new \DateTime()),
    'edited' => false,                  // Boolean
    'status' => 'underreview'           // String (lowercase)
];

// 3. Save to Firestore
$newCommentRef->set($commentData);
```

## Critical Rules

### 1. Field Names are CamelCase (NOT snake_case)
```php
✅ 'videoId'      ❌ 'video_id'
✅ 'userId'       ❌ 'user_id'
✅ 'commentTime'  ❌ 'comment_time'
✅ 'likedBy'      ❌ 'liked_by'
✅ 'dislikedBy'   ❌ 'disliked_by'
```

### 2. Status Must Be Lowercase
```php
✅ 'underreview'   ❌ 'underReview' ❌ 'UnderReview' ❌ 'UNDERREVIEW'
✅ 'approved'      ❌ 'Approved'    ❌ 'APPROVED'
✅ 'rejected'      ❌ 'Rejected'    ❌ 'REJECTED'
```

### 3. Arrays Must Be Empty Initially
```php
✅ 'likedBy' => []
✅ 'dislikedBy' => []
```

### 4. Use Firestore Timestamp (Not String)
```php
✅ new Timestamp(new \DateTime())
❌ date('Y-m-d H:i:s')
❌ Carbon::now()->toDateTimeString()
```

### 5. Don't Include 'likes' Field
```php
✅ Only include the 9 required fields
❌ Don't add 'likes' field - it's added dynamically by the app
```

## All 9 Required Fields

| # | Field | Type | Value |
|---|-------|------|-------|
| 1 | `id` | string | Auto-generated document ID |
| 2 | `videoId` | string | Video being commented on |
| 3 | `userId` | string | User creating comment |
| 4 | `comment` | string | Comment text |
| 5 | `likedBy` | array | Empty array `[]` |
| 6 | `dislikedBy` | array | Empty array `[]` |
| 7 | `commentTime` | Timestamp | Current timestamp |
| 8 | `edited` | boolean | `false` |
| 9 | `status` | string | `'underreview'` |

## Status Workflow

```
New Comment
    ↓
status: 'underreview' (default)
    ↓
Admin Reviews
    ↓
    ├─→ Approve: status = 'approved' → Visible in app
    ├─→ Reject:  status = 'rejected' → Hidden
    └─→ Delete:  Remove document      → Gone forever
```

**Important**: Only comments with `status: 'approved'` are shown to users in the mobile app.

## Complete Laravel Example

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Google\Cloud\Firestore\FirestoreClient;
use Google\Cloud\Firestore\Timestamp;

class CommentController extends Controller
{
    public function store(Request $request)
    {
        // Validate input
        $validated = $request->validate([
            'video_id' => 'required|string',
            'user_id' => 'required|string',
            'comment_text' => 'required|string|max:5000',
        ]);

        // Initialize Firestore
        $firestore = new FirestoreClient([
            'projectId' => env('FIREBASE_PROJECT_ID'),
        ]);

        // Get comments collection and create new document reference
        $commentsCollection = $firestore->collection('comments');
        $newCommentRef = $commentsCollection->newDocument();

        // Prepare comment data with EXACT field names
        $commentData = [
            'id' => $newCommentRef->id(),
            'videoId' => $validated['video_id'],
            'userId' => $validated['user_id'],
            'comment' => $validated['comment_text'],
            'likedBy' => [],
            'dislikedBy' => [],
            'commentTime' => new Timestamp(new \DateTime()),
            'edited' => false,
            'status' => 'underreview'
        ];

        // Save to Firestore
        $newCommentRef->set($commentData);

        return response()->json([
            'success' => true,
            'message' => 'Comment submitted for review',
            'comment_id' => $newCommentRef->id()
        ]);
    }
}
```

## Validation Rules

```php
$rules = [
    'video_id' => 'required|string',
    'user_id' => 'required|string',
    'comment_text' => 'required|string|max:5000',
];
```

## Error Handling

```php
try {
    $newCommentRef->set($commentData);
    return response()->json(['success' => true]);
} catch (\Exception $e) {
    \Log::error('Comment creation failed: ' . $e->getMessage());
    return response()->json([
        'success' => false,
        'error' => 'Failed to create comment'
    ], 500);
}
```

## Testing Your Implementation

### Test Data
```php
$testComment = [
    'id' => 'test123',
    'videoId' => 'video_abc',
    'userId' => 'user_xyz',
    'comment' => 'This is a test comment',
    'likedBy' => [],
    'dislikedBy' => [],
    'commentTime' => new Timestamp(new \DateTime()),
    'edited' => false,
    'status' => 'underreview'
];
```

### Verify in Firebase Console
1. Go to Firebase Console → Firestore Database
2. Navigate to `comments` collection
3. Check your created document has:
   - ✅ All 9 required fields
   - ✅ Correct field names (camelCase)
   - ✅ Correct data types
   - ✅ `status: 'underreview'`

### Verify in Mobile App
1. Comment will NOT appear in video comments (status is 'underreview')
2. Admin must approve it in the admin panel
3. After approval, comment appears in the app

## Common Errors

### Error: "Field names don't match"
**Problem**: Using snake_case instead of camelCase
```php
❌ 'video_id' => $id
✅ 'videoId' => $id
```

### Error: "Comment not visible in app"
**Problem**: Status not set to approved
```php
// For testing only - don't use in production!
'status' => 'approved'  // Skip moderation

// Production - requires admin approval
'status' => 'underreview'  // Correct
```

### Error: "Invalid timestamp"
**Problem**: Using string instead of Timestamp object
```php
❌ 'commentTime' => '2024-01-15 10:30:00'
✅ 'commentTime' => new Timestamp(new \DateTime())
```

### Error: "Arrays not initialized"
**Problem**: Missing empty arrays
```php
❌ // Missing likedBy and dislikedBy
✅ 'likedBy' => []
✅ 'dislikedBy' => []
```

## Security Considerations

1. **Always validate user input** - prevent XSS/injection
2. **Verify user authentication** - ensure userId is authenticated
3. **Check video exists** - verify videoId is valid
4. **Rate limiting** - prevent comment spam
5. **Content moderation** - use status='underreview' by default

## Firestore Setup

Ensure you have the Firestore PHP library installed:

```bash
composer require google/cloud-firestore
```

And your `.env` configured:

```env
FIREBASE_PROJECT_ID=your-project-id
FIREBASE_CREDENTIALS=/path/to/service-account.json
```

## Next Steps

After creating comments, you may want to implement:
- Approve/Reject comments (update `status` field)
- Delete comments (delete document)
- Edit comments (update `comment` field, set `edited: true`)
- Like/Dislike comments (update `likedBy`/`dislikedBy` arrays)

See the full documentation at `COMMENT_SYSTEM_STRUCTURE.md` for detailed implementation of these features.

## Support

If comments aren't appearing in the mobile app:
1. Check field names are exactly correct (case-sensitive)
2. Verify status is 'approved' (or approve via admin panel)
3. Check Firestore console for the document
4. Verify all 9 required fields are present
5. Ensure data types match the specifications

For detailed implementation information, see `/Users/ech/Documents/Programacion/Jewtube/docs/COMMENT_SYSTEM_STRUCTURE.md`.
