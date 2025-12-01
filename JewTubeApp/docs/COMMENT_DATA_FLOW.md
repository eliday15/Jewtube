# Comment System Data Flow

## Visual Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                     COMMENT CREATION FLOW                        │
└─────────────────────────────────────────────────────────────────┘

User writes comment in Flutter app
           ↓
    getNewComment() creates Comment object
           ↓
    Comment {
        videoId: "xyz"
        userId: "abc"
        comment: "Great video!"
        likedBy: []
        dislikedBy: []
        commentTime: DateTime.now()
        edited: false
        status: ReviewStatus.underreview  ← DEFAULT
    }
           ↓
    comment.toMap() converts to Firestore format
           ↓
    {
        "id": null,
        "videoId": "xyz",
        "userId": "abc",
        "comment": "Great video!",
        "likedBy": [],
        "dislikedBy": [],
        "commentTime": Timestamp,
        "edited": false,
        "status": "underreview"  ← Converted from enum
    }
           ↓
    FirestoreService.addComment()
           ↓
    - Creates new document with auto-generated ID
    - Sets comment.id = docRef.id
    - Saves to Firestore collection "comments"
           ↓
    ┌─────────────────────────────────────┐
    │   FIRESTORE COLLECTION: comments    │
    │                                     │
    │   Document ID: auto-generated       │
    │   ├── id: "auto123"                 │
    │   ├── videoId: "xyz"                │
    │   ├── userId: "abc"                 │
    │   ├── comment: "Great video!"       │
    │   ├── likedBy: []                   │
    │   ├── dislikedBy: []                │
    │   ├── commentTime: Timestamp        │
    │   ├── edited: false                 │
    │   └── status: "underreview"         │
    └─────────────────────────────────────┘
           ↓
    User sees toast: "Your comment was submitted for review"
           ↓
    Comment NOT visible in app (status != "approved")
```

## Admin Approval Flow

```
┌──────────────────────────────────────────────────────────────────┐
│                    ADMIN REVIEW PROCESS                          │
└──────────────────────────────────────────────────────────────────┘

Admin opens Review Comments screen
           ↓
    Queries Firestore:
    collection("comments")
        .where("status", "==", "underreview")
           ↓
    Shows list of pending comments
           ↓
    Admin clicks comment → Bottom sheet appears
           ↓
    Admin chooses action:
           ↓
    ┌──────────┼──────────────┬────────────┐
    │          │              │            │
  APPROVE   REJECT        DELETE      OPEN
    │          │              │            │
    ↓          ↓              ↓            ↓
Update to  Update to     Delete       Navigate
"approved" "rejected"   document     to video
    │          │
    ↓          ↓
  VISIBLE   HIDDEN
  IN APP    IN APP
```

## Comment Display Flow

```
┌──────────────────────────────────────────────────────────────────┐
│                  VIEWING COMMENTS IN APP                         │
└──────────────────────────────────────────────────────────────────┘

User opens video → Clicks comments icon
           ↓
    getVideoComments(videoId)
           ↓
    Query Firestore:
    collection("comments")
        .where("videoId", "==", videoId)
        .where("status", "==", "approved")  ← ONLY APPROVED
        .orderBy("commentTime", descending)
           ↓
    Returns list of Comment objects
           ↓
    For each comment:
        - Fetch user data (name, photo)
        - Display comment with like/dislike counts
        - Show "(edited)" label if edited=true
           ↓
    Display in modal with:
        - User avatar
        - User name
        - Time ago
        - Comment text
        - Like/dislike buttons
```

## Like/Dislike Flow

```
┌──────────────────────────────────────────────────────────────────┐
│                    LIKE/DISLIKE SYSTEM                           │
└──────────────────────────────────────────────────────────────────┘

User clicks like button
           ↓
    Check if user already liked:
           ↓
    ┌──────────┴──────────┐
    │                     │
  YES                   NO
    │                     │
    ↓                     ↓
UNLIKE:              LIKE:
- Remove userId      - Add userId to likedBy[]
  from likedBy[]     - If in dislikedBy[], remove it
- Decrement likes    - Increment likes counter
    │                     │
    └──────────┬──────────┘
               ↓
    Update Firestore document:
    {
        "likes": FieldValue.increment(±1),
        "likedBy": FieldValue.arrayUnion/arrayRemove([userId])
    }
               ↓
    UI updates immediately (optimistic update)
```

## Data Structure Comparison

```
┌─────────────────────────────────────────────────────────────────┐
│              FLUTTER (Dart) vs FIRESTORE vs LARAVEL             │
└─────────────────────────────────────────────────────────────────┘

DART MODEL          FIRESTORE            LARAVEL/PHP
────────────────────────────────────────────────────────────────────
String? id          string id            string $id
String videoId      string videoId       string $video_id
String userId       string userId        string $user_id
String comment      string comment       string $comment
List<String>        array likedBy        array $liked_by
List<String>        array dislikedBy     array $disliked_by
DateTime            Timestamp            Timestamp object
bool edited         boolean edited       bool $edited
ReviewStatus enum   string status        string $status

IMPORTANT: When creating from Laravel, use Firestore field names!
           (camelCase, not snake_case)
```

## Status State Machine

```
┌─────────────────────────────────────────────────────────────────┐
│                      STATUS LIFECYCLE                           │
└─────────────────────────────────────────────────────────────────┘

    ┌─────────────────┐
    │  "underreview"  │ ← Initial state (default)
    │                 │   Comment NOT visible in app
    └────────┬────────┘
             │
     Admin reviews
             │
        ┌────┴────┐
        │         │
        ↓         ↓
  ┌──────────┐  ┌──────────┐
  │"approved"│  │"rejected"│
  │          │  │          │
  │ VISIBLE  │  │  HIDDEN  │
  │ in app   │  │  in app  │
  └──────────┘  └──────────┘

  Can change status at any time:
  approved → rejected
  rejected → approved
  any → deleted (permanent)
```

## Field Dependencies

```
┌─────────────────────────────────────────────────────────────────┐
│                     FIELD RELATIONSHIPS                         │
└─────────────────────────────────────────────────────────────────┘

id ─────────────┐
               │ Must match
Document ID ────┘

likedBy[] ──────┐
               │ Used to calculate
likes (counter)─┘ (but optional field)

edited ─────────┐
               │ Determines UI
comment ────────┘ Shows "(edited)" label

status ─────────┐
               │ Controls visibility
videoId ────────┘ Only "approved" shown

commentTime ────┐
               │ For sorting
orderBy ────────┘ Descending order
```

## Security & Validation

```
┌─────────────────────────────────────────────────────────────────┐
│                    VALIDATION CHECKLIST                         │
└─────────────────────────────────────────────────────────────────┘

Before Creating Comment:
✓ User is authenticated (userId valid)
✓ Video exists (videoId valid)
✓ Comment text not empty
✓ Comment length < 5000 characters
✓ Rate limit check (prevent spam)

After Creating Comment:
✓ Document created successfully
✓ All 9 required fields present
✓ Field names are camelCase
✓ Status is "underreview"
✓ Arrays are initialized as empty
✓ Timestamp is valid Firestore object

Before Displaying Comment:
✓ Status is "approved"
✓ User data exists (for name/photo)
✓ Video still exists
✓ Comment not deleted
```

## Performance Considerations

```
┌─────────────────────────────────────────────────────────────────┐
│                   FIRESTORE OPTIMIZATION                        │
└─────────────────────────────────────────────────────────────────┘

Indexes Required:
1. videoId + status + commentTime (composite)
2. status + commentTime (composite)

Query Limits:
- Fetch 20 comments at a time (pagination)
- Order by commentTime descending
- Filter by status="approved"

Caching:
- User data cached per comment
- Avatar images cached
- Comment list cached locally

Real-time Updates:
- Use isLive: true for admin panel
- Regular queries for user-facing comments
```

## Error Handling

```
┌─────────────────────────────────────────────────────────────────┐
│                     ERROR SCENARIOS                             │
└─────────────────────────────────────────────────────────────────┘

addComment() fails
    ↓
Return false
    ↓
Show toast: "Failed to add comment"

getVideoComments() fails
    ↓
Return empty array []
    ↓
Show: "No comments yet"

updateCommentStatus() fails
    ↓
Show snackbar: "Failed to update comment status"
    ↓
Don't change UI

deleteComment() fails
    ↓
Show snackbar: "Failed to delete comment"
    ↓
Keep document in Firestore
```

## Complete Field Reference

```
┌─────────────────────────────────────────────────────────────────┐
│             ALL COMMENT FIELDS (Complete List)                  │
└─────────────────────────────────────────────────────────────────┘

REQUIRED FIELDS (9):
├── id: string (auto-generated, must match doc ID)
├── videoId: string (which video)
├── userId: string (who commented)
├── comment: string (comment text)
├── likedBy: array<string> (empty initially)
├── dislikedBy: array<string> (empty initially)
├── commentTime: Timestamp (when created)
├── edited: boolean (false initially)
└── status: string ("underreview" initially)

OPTIONAL FIELDS (1):
└── likes: number (added by like/dislike operations)

TOTAL: 9 required + 1 optional = 10 possible fields
```

## Integration Points

```
┌─────────────────────────────────────────────────────────────────┐
│                 SYSTEM INTEGRATION POINTS                       │
└─────────────────────────────────────────────────────────────────┘

Comment System connects to:

1. User System
   - Fetch user name
   - Fetch user avatar
   - Validate user authentication

2. Video System
   - Validate videoId exists
   - Display comment count on video
   - Navigate to video from comment

3. Channel System
   - Channel owners can review comments
   - Filter comments by channel videos
   - Channel-specific moderation

4. Notification System (Future)
   - Notify on comment approval
   - Notify video owner of new comments
   - Notify on replies (if implemented)

5. Admin Panel
   - Review pending comments
   - Approve/reject/delete
   - Bulk moderation tools
```

---

## Quick Reference Table

| Aspect | Value |
|--------|-------|
| Collection Name | `comments` (lowercase) |
| Required Fields | 9 |
| Optional Fields | 1 (likes) |
| Default Status | `"underreview"` |
| Visible Status | `"approved"` |
| Field Naming | camelCase |
| Timestamp Type | Firestore Timestamp |
| Auto-Generated | Document ID + id field |
| User Facing | Only approved comments |
| Admin Panel | All statuses visible |

---

For detailed implementation, see:
- `/Users/ech/Documents/Programacion/Jewtube/docs/COMMENT_SYSTEM_STRUCTURE.md` (Complete documentation)
- `/Users/ech/Documents/Programacion/Jewtube/docs/LARAVEL_COMMENT_QUICKSTART.md` (Laravel quick start)
