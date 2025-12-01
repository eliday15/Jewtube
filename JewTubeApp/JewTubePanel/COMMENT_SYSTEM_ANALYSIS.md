# Comment System Analysis - Implementation Status & Requirements

**Date**: 2025-10-05
**User Request**: "Make that if the user has a pending comment on a video always appear but make some difference so it knows is pending, make sure approved comments appear and make the likes and dislikes work"

---

## Current Implementation Status

### ✅ What's Already Implemented

#### 1. Comment Model (`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Comment.php`)

**Firestore Structure**:
- Collection: `comments` (lowercase)
- Fields:
  - `id` (string): UUID comment identifier
  - `videoId` (camelCase): Video reference
  - `userId` (camelCase): User who created the comment
  - `comment` (string): Comment text (max 500 chars)
  - `likedBy` (array): Array of user IDs who liked the comment
  - `dislikedBy` (array): Array of user IDs who disliked the comment
  - `commentTime` (timestamp): Creation timestamp
  - `edited` (boolean): Whether comment was edited
  - `status` (string): `'underreview'`, `'approved'`, or `'rejected'`

**Helper Methods**:
- `getLikesCount()`: Returns count of `likedBy` array
- `getDislikesCount()`: Returns count of `dislikedBy` array
- `isApproved()`: Checks if `status === 'approved'`
- `isUnderReview()`: Checks if `status === 'underreview'`

#### 2. Comment Creation (`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/CommentController.php`)

**Implemented Methods**:
- ✅ `store()`: Creates new comments with status `'underreview'`
- ✅ `destroy()`: Deletes comments (with ownership verification)

**Routes**:
- ✅ `POST /comment` - Create comment
- ✅ `DELETE /comment/{id}` - Delete comment

#### 3. Frontend Comment Submission (`/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/watch.blade.php`)

**Implemented Features**:
- ✅ Comment textarea with expand/collapse
- ✅ AJAX submission (no page reload)
- ✅ Loading spinner during submission
- ✅ "Pending approval" message after submission
- ✅ Auto-hide message after 5 seconds

---

## ❌ What's Missing (Required Implementation)

### 1. **Fetching & Displaying Comments**

**Current State**: Line 52-53 in VideoController.php shows:
```php
// Get comments (placeholder for now)
$comments = collect([]);
```

**Required Implementation**:
- Fetch approved comments for the video
- Fetch user's own pending comments (if authenticated)
- Sort by `commentTime` (newest or oldest first)
- Pass user data for each comment (avatar, display name)

**Firestore Query Needed**:
```php
// 1. Get all approved comments
$approvedComments = Comment::where('videoId', '==', $videoId)
    ->where('status', '==', 'approved')
    ->orderBy('commentTime', 'desc')
    ->get();

// 2. Get current user's pending comments (if authenticated)
if (Auth::guard('platform')->check()) {
    $userId = Auth::guard('platform')->user()->getUid();
    $userPendingComments = Comment::where('videoId', '==', $videoId)
        ->where('userId', '==', $userId)
        ->where('status', '==', 'underreview')
        ->get();

    // Merge both collections
    $comments = $userPendingComments->concat($approvedComments);
} else {
    $comments = $approvedComments;
}
```

---

### 2. **Visual Distinction for Pending Comments**

**Current State**: Frontend displays comments but doesn't differentiate by status

**Required Implementation**:

#### Backend Changes:
- Pass `status` field to frontend
- Pass `userId` so frontend can identify user's own comments

#### Frontend Changes in `watch.blade.php`:
```blade
<!-- Comments List -->
<div id="comments-container">
    @foreach($comments as $comment)
        <div class="flex mb-4 {{ $comment->status === 'underreview' ? 'bg-yellow-50 border border-yellow-200 rounded-lg p-3' : '' }}">
            <img src="{{ $comment->userAvatar ?? 'https://via.placeholder.com/40' }}"
                 alt="{{ $comment->userName }}"
                 class="w-10 h-10 rounded-full mr-3">
            <div class="flex-1">
                <div class="flex items-center mb-1">
                    <span class="font-medium text-sm">{{ $comment->userName }}</span>
                    <span class="text-xs text-gray-500 ml-2">
                        {{ $comment->commentTime->diffForHumans() }}
                    </span>
                    @if($comment->status === 'underreview')
                        <span class="ml-2 text-xs bg-yellow-200 text-yellow-800 px-2 py-1 rounded">
                            <i class="fas fa-clock mr-1"></i>
                            Pending Approval
                        </span>
                    @endif
                    @if($comment->edited)
                        <span class="ml-2 text-xs text-gray-500">(edited)</span>
                    @endif
                </div>
                <p class="text-sm {{ $comment->status === 'underreview' ? 'text-gray-600' : '' }}">
                    {{ $comment->comment }}
                </p>

                <!-- Like/Dislike buttons - ONLY show for approved comments -->
                @if($comment->status === 'approved')
                    <div class="flex items-center mt-2 space-x-4">
                        <button onclick="likeComment('{{ $comment->id }}')"
                                class="text-gray-600 hover:text-gray-800">
                            <i class="far fa-thumbs-up text-sm"></i>
                            <span class="ml-1 text-xs">{{ $comment->getLikesCount() }}</span>
                        </button>
                        <button onclick="dislikeComment('{{ $comment->id }}')"
                                class="text-gray-600 hover:text-gray-800">
                            <i class="far fa-thumbs-down text-sm"></i>
                            <span class="ml-1 text-xs">{{ $comment->getDislikesCount() }}</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
```

**Visual Differences for Pending Comments**:
1. ✅ Yellow background (`bg-yellow-50`)
2. ✅ Yellow border (`border-yellow-200`)
3. ✅ Badge showing "Pending Approval" with clock icon
4. ✅ Slightly muted text color
5. ✅ **NO** like/dislike buttons (only shown for approved comments)

---

### 3. **Like/Dislike Functionality**

**Current State**: No implementation for comment likes/dislikes

**Required Endpoints** (Add to `CommentController.php`):

#### A. Like Comment Endpoint

```php
public function like(Request $request, $commentId)
{
    if (!Auth::guard('platform')->check()) {
        return response()->json(['success' => false, 'message' => 'Please login'], 401);
    }

    try {
        $user = Auth::guard('platform')->user();
        $userId = $user->getUid();

        $comment = Comment::find($commentId);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        // Only approved comments can be liked
        if ($comment->status !== 'approved') {
            return response()->json(['success' => false, 'message' => 'Cannot like pending comment'], 403);
        }

        $likedBy = $comment->likedBy ?? [];
        $dislikedBy = $comment->dislikedBy ?? [];

        // Remove from dislikedBy if present
        $dislikedBy = array_values(array_filter($dislikedBy, fn($id) => $id !== $userId));

        // Toggle like
        if (in_array($userId, $likedBy)) {
            // Unlike
            $likedBy = array_values(array_filter($likedBy, fn($id) => $id !== $userId));
            $liked = false;
        } else {
            // Like
            $likedBy[] = $userId;
            $liked = true;
        }

        // Update Firestore
        $comment->likedBy = $likedBy;
        $comment->dislikedBy = $dislikedBy;
        $comment->save();

        return response()->json([
            'success' => true,
            'liked' => $liked,
            'likesCount' => count($likedBy),
            'dislikesCount' => count($dislikedBy)
        ]);

    } catch (\Exception $e) {
        \Log::error('Comment like error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => 'Failed to like comment'], 500);
    }
}
```

#### B. Dislike Comment Endpoint

```php
public function dislike(Request $request, $commentId)
{
    if (!Auth::guard('platform')->check()) {
        return response()->json(['success' => false, 'message' => 'Please login'], 401);
    }

    try {
        $user = Auth::guard('platform')->user();
        $userId = $user->getUid();

        $comment = Comment::find($commentId);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
        }

        // Only approved comments can be disliked
        if ($comment->status !== 'approved') {
            return response()->json(['success' => false, 'message' => 'Cannot dislike pending comment'], 403);
        }

        $likedBy = $comment->likedBy ?? [];
        $dislikedBy = $comment->dislikedBy ?? [];

        // Remove from likedBy if present
        $likedBy = array_values(array_filter($likedBy, fn($id) => $id !== $userId));

        // Toggle dislike
        if (in_array($userId, $dislikedBy)) {
            // Remove dislike
            $dislikedBy = array_values(array_filter($dislikedBy, fn($id) => $id !== $userId));
            $disliked = false;
        } else {
            // Dislike
            $dislikedBy[] = $userId;
            $disliked = true;
        }

        // Update Firestore
        $comment->likedBy = $likedBy;
        $comment->dislikedBy = $dislikedBy;
        $comment->save();

        return response()->json([
            'success' => true,
            'disliked' => $disliked,
            'likesCount' => count($likedBy),
            'dislikesCount' => count($dislikedBy)
        ]);

    } catch (\Exception $e) {
        \Log::error('Comment dislike error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => 'Failed to dislike comment'], 500);
    }
}
```

**Required Routes** (Add to `routes/web.php`):
```php
Route::post('/comment/{id}/like', [App\Http\Controllers\Platform\CommentController::class, 'like'])->name('comment.like');
Route::post('/comment/{id}/dislike', [App\Http\Controllers\Platform\CommentController::class, 'dislike'])->name('comment.dislike');
```

---

### 4. **Frontend JavaScript for Like/Dislike**

**Add to `watch.blade.php` in `@push('scripts')` section**:

```javascript
// Like comment
function likeComment(commentId) {
    const likeBtn = event.currentTarget;
    const icon = likeBtn.querySelector('i');
    const countSpan = likeBtn.querySelector('span');

    fetch(`/comment/${commentId}/like`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (response.status === 401) {
            window.location.href = '{{ route("platform.auth.login") }}';
            return null;
        }
        return response.json();
    })
    .then(data => {
        if (!data) return;

        if (data.success) {
            // Update count
            countSpan.textContent = data.likesCount;

            // Toggle icon style
            if (data.liked) {
                icon.classList.remove('far');
                icon.classList.add('fas', 'text-blue-600');
            } else {
                icon.classList.remove('fas', 'text-blue-600');
                icon.classList.add('far');
            }

            // Update dislike count in same row
            const parent = likeBtn.closest('.flex');
            const dislikeCount = parent.querySelector('button:nth-child(2) span');
            if (dislikeCount) {
                dislikeCount.textContent = data.dislikesCount;
            }
        } else {
            alert(data.message || 'Failed to like comment');
        }
    })
    .catch(error => {
        console.error('Comment like error:', error);
        alert('An error occurred. Please try again.');
    });
}

// Dislike comment
function dislikeComment(commentId) {
    const dislikeBtn = event.currentTarget;
    const icon = dislikeBtn.querySelector('i');
    const countSpan = dislikeBtn.querySelector('span');

    fetch(`/comment/${commentId}/dislike`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (response.status === 401) {
            window.location.href = '{{ route("platform.auth.login") }}';
            return null;
        }
        return response.json();
    })
    .then(data => {
        if (!data) return;

        if (data.success) {
            // Update count (show count or nothing)
            if (data.dislikesCount > 0) {
                if (!countSpan) {
                    const newSpan = document.createElement('span');
                    newSpan.className = 'ml-1 text-xs';
                    newSpan.textContent = data.dislikesCount;
                    dislikeBtn.appendChild(newSpan);
                } else {
                    countSpan.textContent = data.dislikesCount;
                }
            } else if (countSpan) {
                countSpan.remove();
            }

            // Toggle icon style
            if (data.disliked) {
                icon.classList.remove('far');
                icon.classList.add('fas', 'text-red-600');
            } else {
                icon.classList.remove('fas', 'text-red-600');
                icon.classList.add('far');
            }

            // Update like count in same row
            const parent = dislikeBtn.closest('.flex');
            const likeCount = parent.querySelector('button:nth-child(1) span');
            if (likeCount) {
                likeCount.textContent = data.likesCount;
            }
        } else {
            alert(data.message || 'Failed to dislike comment');
        }
    })
    .catch(error => {
        console.error('Comment dislike error:', error);
        alert('An error occurred. Please try again.');
    });
}
```

---

## Implementation Checklist

### Backend Changes

- [ ] **VideoController.php** - Update `watch()` method:
  - [ ] Query approved comments for the video
  - [ ] Query user's pending comments (if authenticated)
  - [ ] Fetch user data for each comment (avatar, name)
  - [ ] Merge and sort comments
  - [ ] Pass comments to view

- [ ] **CommentController.php** - Add like/dislike methods:
  - [ ] `like($commentId)` method
  - [ ] `dislike($commentId)` method
  - [ ] Verify comment is approved before allowing interaction
  - [ ] Toggle user ID in `likedBy`/`dislikedBy` arrays
  - [ ] Remove from opposite array when toggling
  - [ ] Return updated counts

- [ ] **routes/web.php** - Add new routes:
  - [ ] `POST /comment/{id}/like`
  - [ ] `POST /comment/{id}/dislike`

### Frontend Changes

- [ ] **watch.blade.php** - Update comments display:
  - [ ] Add visual distinction for pending comments (yellow background, border)
  - [ ] Add "Pending Approval" badge
  - [ ] Show like/dislike buttons ONLY for approved comments
  - [ ] Display like/dislike counts
  - [ ] Show edited indicator
  - [ ] Add JavaScript functions for like/dislike
  - [ ] Update button styles on interaction
  - [ ] Show authentication prompt for unauthenticated users

---

## Data Flow Diagram

### Comment Display Flow

```
┌─────────────────────────────────────────────────────────────┐
│ User visits /watch/{videoId}                                │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│ VideoController@watch()                                      │
│  1. Get video                                                │
│  2. Query Firestore:                                         │
│     • WHERE videoId == {id} AND status == 'approved'         │
│     • WHERE videoId == {id} AND userId == {currentUserId}    │
│       AND status == 'underreview' (if authenticated)         │
│  3. Fetch user data for each comment (NormalUser model)      │
│  4. Merge and sort comments                                  │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│ watch.blade.php renders comments:                            │
│  • Approved comments: Normal display with like/dislike       │
│  • Pending comments: Yellow background, no interactions      │
└─────────────────────────────────────────────────────────────┘
```

### Like/Dislike Flow

```
┌─────────────────────────────────────────────────────────────┐
│ User clicks Like button on comment                          │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│ Frontend: likeComment(commentId)                             │
│  • AJAX POST to /comment/{id}/like                           │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│ Backend: CommentController@like()                            │
│  1. Check authentication                                     │
│  2. Find comment in Firestore                                │
│  3. Verify status == 'approved'                              │
│  4. Get current likedBy and dislikedBy arrays                │
│  5. Remove userId from dislikedBy (if present)               │
│  6. Toggle userId in likedBy:                                │
│     • If present: Remove (unlike)                            │
│     • If not present: Add (like)                             │
│  7. Update Firestore document                                │
│  8. Return new counts                                        │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│ Frontend: Update UI                                          │
│  • Change icon color (blue if liked, gray if not)            │
│  • Update like count                                         │
│  • Update dislike count                                      │
└─────────────────────────────────────────────────────────────┘
```

---

## Testing Checklist

### Backend Testing

- [ ] Test approved comments display correctly
- [ ] Test user's pending comments display alongside approved
- [ ] Test pending comments from other users do NOT display
- [ ] Test like endpoint adds user to `likedBy` array
- [ ] Test like endpoint removes user from `dislikedBy` array
- [ ] Test unlike removes user from `likedBy` array
- [ ] Test dislike endpoint adds user to `dislikedBy` array
- [ ] Test dislike endpoint removes user from `likedBy` array
- [ ] Test cannot like/dislike pending comments (403 error)
- [ ] Test unauthenticated users cannot like/dislike (401 error)
- [ ] Test counts return correctly

### Frontend Testing

- [ ] Test pending comments have yellow background
- [ ] Test pending comments show "Pending Approval" badge
- [ ] Test pending comments do NOT show like/dislike buttons
- [ ] Test approved comments show like/dislike buttons
- [ ] Test like button toggles blue when liked
- [ ] Test dislike button toggles red when disliked
- [ ] Test like count updates immediately
- [ ] Test dislike count updates immediately
- [ ] Test clicking like removes dislike (and vice versa)
- [ ] Test unauthenticated users redirect to login

---

## Security Considerations

### Already Implemented ✅
- Authentication required for commenting
- CSRF protection on all endpoints
- User ownership verification on delete
- Input validation (max 500 chars)

### Need to Verify ✅
- Only approved comments can be liked/disliked
- Users cannot like/dislike their own pending comments
- User IDs stored in arrays are validated as actual users
- Rate limiting on like/dislike actions (prevent spam)

---

## Performance Considerations

### Current Optimizations Needed

1. **Comment User Data Fetching**:
   - Fetch user data in batch (avoid N+1 queries)
   - Cache user avatars and display names

2. **Comment Pagination**:
   - Implement lazy loading for large comment sections
   - Load first 20 comments, then load more on scroll

3. **Real-time Updates** (Future Enhancement):
   - Consider Firestore snapshots for real-time comment updates
   - WebSocket/Pusher for live like/dislike counts

---

## Related Files

### Backend
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Comment.php`
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/CommentController.php`
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/VideoController.php`
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/web.php`

### Frontend
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/watch.blade.php`

### Documentation
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/COMMENT_IMPLEMENTATION.md`

---

## Conclusion

### Summary of Required Work

1. ✅ **Model & Database**: Already complete with proper Firestore structure
2. ✅ **Comment Creation**: Already complete with approval workflow
3. ❌ **Comment Display**: Needs implementation (fetch approved + user's pending)
4. ❌ **Visual Distinction**: Needs frontend styling for pending comments
5. ❌ **Like/Dislike Backend**: Needs controller methods + routes
6. ❌ **Like/Dislike Frontend**: Needs JavaScript functions + UI updates

### Estimated Implementation Time
- Backend changes (VideoController + CommentController): 1-2 hours
- Frontend changes (Blade template + JavaScript): 1-2 hours
- Testing & debugging: 1 hour
- **Total**: 3-5 hours

### Next Steps
1. Implement comment fetching in `VideoController@watch()`
2. Add like/dislike methods to `CommentController`
3. Add routes for like/dislike
4. Update `watch.blade.php` with visual distinctions
5. Add JavaScript for like/dislike interactions
6. Test thoroughly (backend + frontend)
7. Deploy and monitor
