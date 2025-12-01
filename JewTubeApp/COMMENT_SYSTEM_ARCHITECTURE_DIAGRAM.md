# Comment System Architecture & Data Flow Diagram

## Current Architecture (BROKEN)

```
┌─────────────────────────────────────────────────────────────────────┐
│                      WEB PLATFORM - COMMENT SYSTEM                   │
└─────────────────────────────────────────────────────────────────────┘

┌──────────────────────────────┐      ┌──────────────────────────────┐
│   USER SUBMITS COMMENT       │      │   ADMIN APPROVES COMMENT     │
│   (watch.blade.php)          │      │   (web admin panel)          │
└─────────────┬────────────────┘      └─────────────┬────────────────┘
              │                                     │
              │ POST /comment                       │
              │ CommentController::store()          │
              │                                     │
              ▼                                     │
        ┌─────────────┐                            │
        │  FIRESTORE  │ ◄────────────────────────┐ │
        │  comments   │  CommentModerationController::approve()
        │  collection │  Sets: status = 'approved'
        │             │                              │
        │ Fields:     │                              │
        │ - id        │                              │
        │ - videoId   │                              │
        │ - userId    │                              │
        │ - status    │                              │
        │   (string)  │                              │
        │ - comment   │                              │
        │ - likedBy   │                              │
        │ - dislikedBy│                              │
        └─────────────┘                              │
              │                                      │
              │ (NO SYNC!)                          │
              │                                      │
              ▼                                      │
        ┌─────────────┐                            │
        │   MYSQL     │ ◄──────────────────────────┘
        │ platform_   │  (NEVER UPDATED!)
        │ comments    │
        │             │
        │ Fields:     │
        │ - id        │
        │ - video_id  │
        │ - user_id   │
        │ - is_approved│
        │   (boolean) │
        │             │
        │ Default:    │
        │ is_approved │
        │ = true      │
        └─────────────┘
              │
              │ VideoController::watch()
              │ WHERE is_approved = true
              │
              ▼
        ┌─────────────┐
        │   ZERO      │
        │  RESULTS!   │
        │             │
        │  (Comment   │
        │   doesn't   │
        │   exist in  │
        │   MySQL)    │
        └─────────────┘
              │
              ▼
        ┌──────────────┐
        │ watch.blade  │
        │              │
        │ @foreach()   │
        │ Comment NOT  │
        │ displayed    │
        └──────────────┘
```

---

## The Synchronization Gap

```
Timeline:
┌────────────────────────────────────────────────────────────────────┐
│ T0: System starts                                                   │
├────────────────────────────────────────────────────────────────────┤
│ Firestore:  empty                                                   │
│ MySQL:      empty                                                   │
├────────────────────────────────────────────────────────────────────┤
│ T1: User creates comment "Great video!"                             │
├────────────────────────────────────────────────────────────────────┤
│ Firestore:  {id: '123', comment: 'Great video!', status: 'under...'│
│ MySQL:      (NOTHING CREATED)  ◄── BUG!                           │
├────────────────────────────────────────────────────────────────────┤
│ T2: Admin approves comment in web panel                             │
├────────────────────────────────────────────────────────────────────┤
│ Firestore:  {id: '123', comment: 'Great video!', status: 'approved'}
│ MySQL:      (STILL NOTHING)  ◄── BUG!                              │
├────────────────────────────────────────────────────────────────────┤
│ T3: User visits video page                                          │
├────────────────────────────────────────────────────────────────────┤
│ VideoController queries:                                            │
│   SELECT * FROM platform_comments                                  │
│   WHERE video_id = 7885 AND is_approved = true                     │
│                                                                     │
│ Result: 0 rows                                                      │
│                                                                     │
│ Comment NOT DISPLAYED!  ◄── FINAL BUG!                            │
└────────────────────────────────────────────────────────────────────┘
```

---

## Query Flow vs. Data Location

```
WHERE COMMENTS LIVE:
┌─────────────────┐
│    FIRESTORE    │
│    approved     │
│    comments: 15 │
└─────────────────┘
        │
        │ (CommentController saves here)
        │ (CommentModerationController updates here)
        │
        X─── NOT SYNCED TO MYSQL ───X
                                     │
                                     ▼
                            ┌─────────────────┐
                            │     MYSQL       │
                            │  approved       │
                            │  comments: 0    │ ◄── EMPTY!
                            └─────────────────┘
                                     │
                                     │ (VideoController queries here)
                                     │ WHERE is_approved = true
                                     │
                                     ▼
                            ┌─────────────────┐
                            │   WATCH PAGE    │
                            │   No comments   │ ◄── BUG!
                            └─────────────────┘
```

---

## Model & Field Mismatch

```
FIRESTORE MODEL (Comment.php)
┌─────────────────────────────────┐
│ protected $fillable = [          │
│     'id',                        │
│     'videoId',                  │
│     'userId',                   │
│     'comment',                  │
│     'likedBy',                  │
│     'dislikedBy',               │
│     'commentTime',              │
│     'edited',                   │
│     'status'  ◄── STRING         │
│ ]                               │
│                                 │
│ Values:                         │
│ - 'underreview'                 │
│ - 'approved'                    │
│ - 'rejected'                    │
└─────────────────────────────────┘


MYSQL MODEL (PlatformComment.php)
┌─────────────────────────────────┐
│ protected $fillable = [          │
│     'firebase_id',              │
│     'video_id',                 │
│     'user_id',                  │
│     'parent_id',                │
│     'comment_text',             │
│     'like_count',               │
│ ]                               │
│                                 │
│ Migration defines:              │
│ $table->boolean(                │
│   'is_approved'                 │
│ )->default(true);  ◄── BOOLEAN  │
│                                 │
│ NO 'status' field!              │
└─────────────────────────────────┘


FRONTEND (watch.blade.php)
┌─────────────────────────────────┐
│ @if($comment->status            │
│     === 'underreview')          │
│     <!-- Show yellow badge -->   │
│ @endif                          │
│                                 │
│ Expects: String 'status' field  │
│ But gets: Boolean is_approved   │
│           (from MySQL)          │
│                                 │
│ Result: Never matches! Badge    │
│         never shows!            │
└─────────────────────────────────┘
```

---

## What SHOULD Happen

```
┌─────────────────────────────┐
│   User Creates Comment      │
└──────────────┬──────────────┘
               │
               ▼
        ┌─────────────┐
        │  Save to:   │
        │ 1. Firestore│
        │ 2. MySQL    │
        └──────┬──────┘
               │
        ┌──────▼──────┐
        │ Admin       │
        │ Approves    │
        └──────┬──────┘
               │
        ┌──────▼──────┐
        │  Update:    │
        │ 1. Firestore│
        │ 2. MySQL    │
        └──────┬──────┘
               │
        ┌──────▼──────┐
        │  User views │
        │  video page │
        └──────┬──────┘
               │
        ┌──────▼──────┐
        │  Query MySQL│
        │  FINDS:     │
        │  Comments!  │
        └──────┬──────┘
               │
        ┌──────▼──────┐
        │  Display on │
        │  watch page │
        │  SUCCESS!   │
        └─────────────┘
```

---

## Files Involved

```
┌───────────────────────────────────────────────────────────────┐
│                    COMMENT SYSTEM FILES                        │
├───────────────────────────────────────────────────────────────┤
│                                                                │
│  MODELS                                                        │
│  ├─ app/Models/Comment.php (Firestore)                        │
│  ├─ app/Models/PlatformComment.php (MySQL)                    │
│  ├─ app/Models/CommentLike.php (MySQL)                        │
│  └─ app/Models/VideoLike.php (MySQL)                          │
│                                                                │
│  CONTROLLERS                                                   │
│  ├─ app/Http/Controllers/Platform/CommentController.php       │
│  │  └─ store() - Creates comment (Firestore only)             │
│  │  └─ like() - Adds like (Firestore only)                    │
│  │  └─ dislike() - Adds dislike (Firestore only)              │
│  │                                                             │
│  ├─ app/Http/Controllers/Platform/VideoController.php         │
│  │  └─ watch() - Displays video + comments (MySQL query)      │
│  │             - QUERIES WRONG DATABASE!                      │
│  │                                                             │
│  └─ app/Http/Controllers/Web/CommentModerationController.php  │
│     └─ approve() - Approves comment (Firestore only)          │
│     └─ reject() - Rejects comment (Firestore only)            │
│        - DOESN'T UPDATE MYSQL!                                │
│                                                                │
│  VIEWS                                                         │
│  └─ resources/views/platform/watch.blade.php                  │
│     ├─ Line 206-207: Renders comments                         │
│     └─ Line 207: Expects $comment->status field               │
│        But gets $comment->is_approved (boolean)               │
│                                                                │
│  MIGRATIONS                                                    │
│  └─ database/migrations/2025_10_30_214928_...php              │
│     └─ Creates platform_comments table                        │
│        With is_approved (boolean, default TRUE)               │
│                                                                │
└───────────────────────────────────────────────────────────────┘
```

---

## Comment Status Flow (Current - BROKEN)

```
USER CREATES
    │
    ▼
CommentController::store()
    │
    ├─ Firestore Comment: status = 'underreview'
    │
    └─ MySQL: (NOTHING)
         │
         └─ BUG #1: No MySQL record created

ADMIN APPROVES
    │
    ▼
CommentModerationController::approve()
    │
    ├─ Firestore Comment: status = 'approved'
    │
    └─ MySQL: (STILL NOTHING)
         │
         └─ BUG #2: No MySQL update

USER VIEWS VIDEO
    │
    ▼
VideoController::watch()
    │
    ├─ Query: SELECT * FROM platform_comments
    │         WHERE is_approved = true
    │
    └─ Result: 0 rows
         │
         └─ BUG #3: Comment not found

WATCH PAGE
    │
    ▼
@foreach($comments) - EMPTY COLLECTION
    │
    └─ No comments displayed
         │
         └─ BUG #4: No pending badge for author
```

---

## Approval Status Field Values

```
FIRESTORE: status field (string)
┌──────────────────────┬────────────────────────────────┐
│ Value                │ When Set                       │
├──────────────────────┼────────────────────────────────┤
│ 'underreview'        │ When comment is first created  │
│ 'approved'           │ When admin approves            │
│ 'rejected'           │ When admin rejects             │
└──────────────────────┴────────────────────────────────┘

MYSQL: is_approved field (boolean)
┌──────────────────────┬────────────────────────────────┐
│ Value                │ When Set                       │
├──────────────────────┼────────────────────────────────┤
│ true (default)       │ When MySQL record created      │
│                      │ (but records are NEVER         │
│                      │  created!)                     │
│ false                │ Never set (no sync mechanism)  │
└──────────────────────┴────────────────────────────────┘

FRONTEND: expects status (string)
┌──────────────────────┬────────────────────────────────┐
│ Line 207             │ $comment->status ===           │
│                      │ 'underreview'                  │
│                      │                                │
│ But $comment is      │ PlatformComment object        │
│ from MySQL           │ (which has is_approved)        │
└──────────────────────┴────────────────────────────────┘
```

---

## The Three-Way Mismatch

```
WHAT GETS CREATED          WHAT GETS QUERIED         WHAT'S EXPECTED
─────────────────          ──────────────────        ────────────────

Firestore Comment:         MySQL PlatformComment:    Frontend expects:
- status = string          - is_approved = boolean   - status = string
- 'underreview'            - true (default)          - 'underreview'
- 'approved'               - false (never set)       - 'approved'
- 'rejected'               - (records never exist)   - 'rejected'

   ↓                          ↓                          ↓
   
Saved in:               Queried from:             Used in:
FIRESTORE              MYSQL                     watch.blade.php

   ↓                          ↓                          ↓
   
None of these match!   Comments not found!   Status check never works!
```

---

## Pending Visibility Issue (Why Author Can't See Own Comments)

```
CODE LOGIC (VideoController, Line 63-77):
────────────────────────────────────────

if (Auth::guard('platform')->check()) {
    $currentUser = Auth::guard('platform')->user();

    $userPendingComments = PlatformComment::with('user')
        ->where('video_id', $videoId)
        ->where('user_id', $currentUser->id)
        ->where('is_approved', false)  // ← Looking in MySQL for is_approved=false
        ->orderByDesc('created_at')
        ->get();

    // Merge with approved comments
    $comments = $userPendingComments->concat($approvedComments);
}


ACTUAL DATA STATE:
──────────────────

When user creates comment:
  Firestore: ✓ Comment exists (status='underreview')
  MySQL:     ✗ Comment NEVER created

When code tries to fetch user's pending comments:
  Query: SELECT * FROM platform_comments
         WHERE video_id = 7885
         AND user_id = '123'
         AND is_approved = false
  Result: 0 rows (because no MySQL record ever created)

Expected: User sees their pending comment with yellow "Pending Approval" badge
Actual:   No comments displayed (empty array)
```

---

## Dependencies & Timing

```
COMMENT CREATION SEQUENCE:
─────────────────────────

1. User fills textarea
2. JavaScript calls POST /comment
3. CommentController::store() runs
   ├─ Create new Comment instance (Firestore model)
   ├─ Set status = 'underreview'
   ├─ Save to Firestore ✓
   └─ Return JSON response
4. JavaScript shows "Pending approval" message
5. Comment exists in Firestore but NOT in MySQL ✗


COMMENT APPROVAL SEQUENCE:
──────────────────────────

1. Admin visits /admin/comments/moderate
2. Loads pending comments from Firestore ✓
3. Admin clicks "Approve" button
4. CommentModerationController::approve() runs
   ├─ Find comment in Firestore ✓
   ├─ Set status = 'approved'
   ├─ Save to Firestore ✓
   ├─ Send FCM notification ✓
   └─ Return JSON response
5. Comment updated in Firestore but NOT in MySQL ✗


COMMENT DISPLAY SEQUENCE:
─────────────────────────

1. User visits /watch/7885
2. VideoController::watch() runs
   ├─ Query Firestore for video data ✓
   ├─ Query MySQL for approved comments:
   │  SELECT * FROM platform_comments
   │  WHERE video_id = 7885
   │  AND is_approved = true
   └─ Result: 0 rows (comments don't exist in MySQL) ✗
3. Render view with $comments = [] (empty)
4. No comments displayed ✗
```

