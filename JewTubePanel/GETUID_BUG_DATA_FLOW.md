# Comment System Data Flow & Bug Location Map

## User Authentication & ID Assignment

```
┌──────────────────────────────────────────────────┐
│ User authenticates via PlatformAuth              │
└──────────┬───────────────────────────────────────┘
           │
           ▼
┌──────────────────────────────────────────────────┐
│ PlatformUser object created from database        │
│                                                   │
│ Properties:                                      │
│  - id (integer)              ← Use this!        │
│  - firebase_uid (string)                        │
│  - email                                        │
│  - display_name                                 │
│  - photo_url                                    │
│  - ... more fields                              │
│                                                   │
│ Methods:                                         │
│  - getDisplayName()                             │
│  - getEmail()                                   │
│  - getPhotoURL()                                │
│  - getUid() ❌ DOES NOT EXIST!                  │
└──────────┬───────────────────────────────────────┘
           │
           ▼
┌──────────────────────────────────────────────────┐
│ Available in Auth::guard('platform')->user()    │
│                                                   │
│ Correct Usage:                                  │
│  $user->id              ✅                       │
│  $user->firebase_uid    ✅                       │
│                                                   │
│ Wrong Usage:                                    │
│  $user->getUid()        ❌                       │
└──────────────────────────────────────────────────┘
```

---

## Comment Submission Flow

```
┌─────────────────────────────────────────────────────────┐
│ User clicks "Submit Comment" on video page              │
└───────────────┬─────────────────────────────────────────┘
                │
                ▼
┌─────────────────────────────────────────────────────────┐
│ Frontend: AJAX POST to /comment                         │
│ {                                                       │
│   videoId: "abc123",                                    │
│   content: "Great video!"                               │
│ }                                                       │
└───────────────┬─────────────────────────────────────────┘
                │
                ▼
┌─────────────────────────────────────────────────────────┐
│ Backend: CommentController@store()                      │
│                                                         │
│ 1. Validate input                                       │
│ 2. Get authenticated user:                              │
│    $user = Auth::guard('platform')->user()              │
│                                                         │
│ 3. Build comment data:                                  │
│    [                                                    │
│      'id' => '...',                                     │
│      'videoId' => 'abc123',                             │
│      'userId' => $user->id,  ← BUG HERE (Line 35)      │
│      'comment' => 'Great video!',                       │
│      'status' => 'underreview',                         │
│      ...                                                │
│    ]                                                    │
│                                                         │
│ ❌ ERROR: Tries to call $user->getUid()                │
│    Method does not exist!                               │
└───────────────┬─────────────────────────────────────────┘
                │
                ▼
         [ EXCEPTION ]
│ Call to undefined method                        │
│ App\Models\PlatformUser::getUid()              │
└─────────────────────────────────────────────────┘
```

---

## Comment Deletion Flow (Ownership Check)

```
┌───────────────────────────────────────────────────────┐
│ User clicks "Delete" on their own comment              │
└─────────────┬───────────────────────────────────────────┘
              │
              ▼
┌───────────────────────────────────────────────────────┐
│ Frontend: AJAX DELETE /comment/{commentId}            │
└─────────────┬───────────────────────────────────────────┘
              │
              ▼
┌───────────────────────────────────────────────────────┐
│ Backend: CommentController@destroy()                  │
│                                                       │
│ 1. Get authenticated user:                            │
│    $user = Auth::guard('platform')->user()            │
│                                                       │
│ 2. Find comment from Firestore:                       │
│    $comment = Comment::find($id)                      │
│    {                                                  │
│      'userId': 42,   ← from Firestore                │
│      ...                                              │
│    }                                                  │
│                                                       │
│ 3. Verify ownership:                                  │
│    if ($comment->userId !== $user->getUid()) { ❌    │
│      ↑ BUG HERE (Line 92)                             │
│      Tries to call getUid() which doesn't exist!      │
│    }                                                  │
└─────────────┬───────────────────────────────────────────┘
              │
              ▼
         [ EXCEPTION ]
│ Call to undefined method                        │
│ App\Models\PlatformUser::getUid()              │
└───────────────────────────────────────────────────────┘
```

---

## Like Comment Flow

```
┌──────────────────────────────────────────────────────┐
│ User clicks "Like" on an approved comment            │
└────────────┬───────────────────────────────────────────┘
             │
             ▼
┌──────────────────────────────────────────────────────┐
│ Frontend: AJAX POST /comment/{commentId}/like        │
└────────────┬───────────────────────────────────────────┘
             │
             ▼
┌──────────────────────────────────────────────────────┐
│ Backend: CommentController@like()                    │
│                                                      │
│ 1. Get authenticated user:                           │
│    $user = Auth::guard('platform')->user()           │
│                                                      │
│ 2. Get userId:                                       │
│    $userId = $user->getUid();  ← BUG HERE!          │
│                             (Line 122)               │
│    Tries to call getUid() which doesn't exist!      │
│                                                      │
│ 3. [Would do] Find comment:                          │
│    $comment = Comment::find($id)                     │
│                                                      │
│ 4. [Would do] Update likedBy array:                  │
│    $comment->likedBy[] = $userId                     │
│    $comment->save()                                  │
└────────────┬───────────────────────────────────────────┘
             │
             ▼
         [ EXCEPTION ]
│ Call to undefined method                        │
│ App\Models\PlatformUser::getUid()              │
└──────────────────────────────────────────────────────┘
```

---

## Dislike Comment Flow

```
┌──────────────────────────────────────────────────────┐
│ User clicks "Dislike" on an approved comment         │
└────────────┬───────────────────────────────────────────┘
             │
             ▼
┌──────────────────────────────────────────────────────┐
│ Frontend: AJAX POST /comment/{commentId}/dislike     │
└────────────┬───────────────────────────────────────────┘
             │
             ▼
┌──────────────────────────────────────────────────────┐
│ Backend: CommentController@dislike()                 │
│                                                      │
│ 1. Get authenticated user:                           │
│    $user = Auth::guard('platform')->user()           │
│                                                      │
│ 2. Get userId:                                       │
│    $userId = $user->getUid();  ← BUG HERE!          │
│                             (Line 185)               │
│    Tries to call getUid() which doesn't exist!      │
│                                                      │
│ 3. [Would do] Find comment:                          │
│    $comment = Comment::find($id)                     │
│                                                      │
│ 4. [Would do] Update dislikedBy array:               │
│    $comment->dislikedBy[] = $userId                  │
│    $comment->save()                                  │
└────────────┬───────────────────────────────────────────┘
             │
             ▼
         [ EXCEPTION ]
│ Call to undefined method                        │
│ App\Models\PlatformUser::getUid()              │
└──────────────────────────────────────────────────────┘
```

---

## Firestore Comment Document Structure

```
Collection: comments
Document: {uuid}
{
  id: "550e8400-e29b-41d4-a716-446655440000",
  videoId: "abc123",           ← camelCase!
  userId: 42,                  ← Database ID (integer)
  comment: "Great video!",
  likedBy: [42, 43, 55],       ← Array of user IDs
  dislikedBy: [1, 2],          ← Array of user IDs
  commentTime: "2025-11-03T...",
  edited: false,
  status: "underreview"        ← Not yet approved
}
```

### userId Field
- Stores **database primary key** (integer: 42)
- NOT Firebase UID (which would be a string like "abc123def...")
- This is why `$user->id` is correct, not `$user->firebase_uid`

---

## Database: PlatformUser Table

```
id   | firebase_uid                    | email            | display_name | ...
-----|----------------------------------|------------------|--------------|-----
42   | C9Z7x3QnQXVzZ4j8K2P5F6M9L0A1B    | user@example.com | John Doe    | ...
43   | X2Y8a9BcDeF1gH2iJ3kL4mN5oP6qR7    | another@test.com | Jane Smith  | ...
```

- Column `id` = integer primary key ← **Use this**
- Column `firebase_uid` = Firebase UID string ← Also available
- Method `getUid()` = **DOES NOT EXIST** ← Don't use this

---

## After Fix - Correct Data Flow

```
PlatformUser Retrieved
  ↓
  ├─ $user->id = 42              ✅
  ├─ $user->firebase_uid = "..."  ✅
  └─ $user->getUid() = ERROR     ❌
  
FIX: Use $user->id instead
  ↓
Comment Created with userId: 42
  ↓
Comment Saved to Firestore
  ↓
Like/Dislike Operations Use userId: 42
  ↓
Ownership Verification Uses userId: 42
  ↓
✅ Everything Works!
```

---

## Summary of Bug Locations

| Method | Line | Bug | Fix |
|--------|------|-----|-----|
| `store()` | 35 | `$user->getUid()` | `$user->id` |
| `destroy()` | 92 | `$user->getUid()` | `$user->id` |
| `like()` | 122 | `$user->getUid()` | `$user->id` |
| `dislike()` | 185 | `$user->getUid()` | `$user->id` |

