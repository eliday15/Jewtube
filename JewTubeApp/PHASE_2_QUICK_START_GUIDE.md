# Phase 2 Backend API Development - Quick Start Guide

**Quick Reference for Implementing New Endpoints**

---

## Template: New V1 Controller

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformComment;
use App\Models\PlatformVideo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class CommentController extends BaseApiController
{
    /**
     * Create a new comment on a video
     *
     * @param Request $request
     * @param string $videoId
     * @return JsonResponse
     */
    public function store(Request $request, string $videoId): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Validate input
        $validator = Validator::make($request->all(), [
            'comment_text' => 'required|string|min:1|max:5000',
            'parent_id' => 'nullable|integer|exists:platform_comments,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Check video exists
        $video = PlatformVideo::find($videoId);
        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        try {
            // Create comment
            $comment = PlatformComment::create([
                'video_id' => $videoId,
                'user_id' => $user->id,
                'parent_id' => $request->input('parent_id'),
                'comment_text' => $request->input('comment_text'),
            ]);

            // Increment video comment count
            $video->increment('comment_count');

            return $this->successResponse(
                $this->formatCommentResponse($comment, $user),
                'Comment created successfully',
                201
            );
        } catch (\Exception $e) {
            \Log::error('Comment creation error: ' . $e->getMessage());
            return $this->serverErrorResponse('Failed to create comment');
        }
    }

    /**
     * Get comments for a video
     *
     * @param Request $request
     * @param string $videoId
     * @return JsonResponse
     */
    public function index(Request $request, string $videoId): JsonResponse
    {
        $video = PlatformVideo::find($videoId);
        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        // Get only top-level comments
        $comments = PlatformComment::where('video_id', $videoId)
            ->whereNull('parent_id')
            ->with(['user', 'likes', 'replies.user'])
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $user = $this->getAuthUser();
        $data = $comments->map(function ($comment) use ($user) {
            return $this->formatCommentResponse($comment, $user);
        });

        return $this->paginatedResponse($comments->setCollection($data), 'Comments retrieved successfully');
    }

    /**
     * Get a single comment by ID
     *
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        $comment = PlatformComment::with(['user', 'likes'])->find($id);

        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        $user = $this->getAuthUser();
        return $this->successResponse(
            $this->formatCommentResponse($comment, $user),
            'Comment retrieved successfully'
        );
    }

    /**
     * Update a comment
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $comment = PlatformComment::find($id);
        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        // Check ownership
        if ($comment->user_id !== $user->id && !$user->is_admin) {
            return $this->forbiddenResponse('You cannot modify this comment');
        }

        // Validate input
        $validator = Validator::make($request->all(), [
            'comment_text' => 'required|string|min:1|max:5000',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        try {
            $comment->update([
                'comment_text' => $request->input('comment_text'),
            ]);

            return $this->successResponse(
                $this->formatCommentResponse($comment, $user),
                'Comment updated successfully'
            );
        } catch (\Exception $e) {
            \Log::error('Comment update error: ' . $e->getMessage());
            return $this->serverErrorResponse('Failed to update comment');
        }
    }

    /**
     * Delete a comment
     *
     * @param string $id
     * @return JsonResponse
     */
    public function destroy(string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $comment = PlatformComment::find($id);
        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        // Check ownership
        if ($comment->user_id !== $user->id && !$user->is_admin) {
            return $this->forbiddenResponse('You cannot delete this comment');
        }

        try {
            $video = $comment->video;
            $comment->delete();

            // Decrement video comment count
            if ($video) {
                $video->decrement('comment_count');
            }

            return $this->successResponse(null, 'Comment deleted successfully');
        } catch (\Exception $e) {
            \Log::error('Comment deletion error: ' . $e->getMessage());
            return $this->serverErrorResponse('Failed to delete comment');
        }
    }

    /**
     * Format comment for response
     *
     * @param PlatformComment $comment
     * @param PlatformUser|null $user
     * @return array
     */
    private function formatCommentResponse($comment, $user = null): array
    {
        $isLiked = false;
        if ($user) {
            $isLiked = $comment->likes()
                ->where('user_id', $user->id)
                ->where('like_type', 'like')
                ->exists();
        }

        return [
            'id' => $comment->id,
            'text' => $comment->comment_text,
            'user' => [
                'id' => $comment->user->id,
                'name' => $comment->user->display_name,
                'avatar' => $comment->user->photo_url,
            ],
            'video_id' => $comment->video_id,
            'parent_id' => $comment->parent_id,
            'like_count' => $comment->like_count ?? 0,
            'dislike_count' => $comment->dislike_count ?? 0,
            'is_liked' => $isLiked,
            'is_own' => $user && $comment->user_id === $user->id,
            'reply_count' => $comment->replies()->count(),
            'created_at' => $comment->created_at->toIso8601String(),
            'updated_at' => $comment->updated_at->toIso8601String(),
        ];
    }
}
```

---

## Template: New Routes

Add to `routes/api.php` in the V1 group:

```php
/*
|--------------------------------------------------------------------------
| Comment Routes
|--------------------------------------------------------------------------
*/
Route::prefix('videos/{videoId}/comments')->name('comments.')->group(function () {
    Route::post('/', [V1CommentController::class, 'store'])->name('store');
    Route::get('/', [V1CommentController::class, 'index'])->name('index');
});

Route::prefix('comments')->name('comments.')->group(function () {
    Route::get('/{id}', [V1CommentController::class, 'show'])->name('show');
    Route::put('/{id}', [V1CommentController::class, 'update'])->name('update');
    Route::delete('/{id}', [V1CommentController::class, 'destroy'])->name('destroy');
    Route::post('/{id}/like', [V1CommentController::class, 'toggleLike'])->name('toggleLike');
    Route::get('/{id}/replies', [V1CommentController::class, 'replies'])->name('replies');
});
```

---

## Common Patterns

### Authentication Check
```php
$user = $this->getAuthUser();
if (!$user) {
    return $this->unauthorizedResponse('Authentication required');
}
```

### Ownership Check
```php
if ($resource->user_id !== $user->id && !$user->is_admin) {
    return $this->forbiddenResponse('You cannot modify this resource');
}
```

### Pagination Setup
```php
$perPage = $request->get('per_page', 20);
$perPage = min($perPage, 50); // Max 50

$items = Model::paginate($perPage);
return $this->paginatedResponse($items, 'Items retrieved');
```

### Database Transaction
```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () {
    // Multiple operations that must all succeed or all fail
});
```

### Error Handling
```php
try {
    // Operation
    return $this->successResponse($data, 'Success', 201);
} catch (\Exception $e) {
    \Log::error('Operation error: ' . $e->getMessage());
    return $this->serverErrorResponse('Operation failed');
}
```

---

## Response Methods Reference

```php
// Success
$this->successResponse($data, 'Message', 200)
$this->successResponse($data, 'Created', 201)
$this->successResponse(null, 'Deleted')

// Error - Specific
$this->validationErrorResponse($errors)
$this->notFoundResponse('Not found')
$this->unauthorizedResponse('Unauthorized')
$this->forbiddenResponse('Forbidden')
$this->serverErrorResponse('Server error')

// Error - Generic
$this->errorResponse('Message', 'ERROR_CODE', 400, $errors)

// Paginated
$this->paginatedResponse($paginator, 'Message')
```

---

## Import Statements

```php
use App\Http\Controllers\Api\V1\BaseApiController;
use App\Models\PlatformUser;
use App\Models\PlatformVideo;
use App\Models\PlatformComment;
use App\Models\WatchHistory;
use App\Models\VideoLike;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
```

---

## Database Increment/Decrement

```php
// Increment
$video->increment('comment_count');
$video->increment('like_count', 5); // Increment by 5

// Decrement
$video->decrement('comment_count');
$video->decrement('like_count', 3); // Decrement by 3
```

---

## Common Validations

```php
'comment_text' => 'required|string|min:1|max:5000',
'watch_duration_ms' => 'integer|min:0',
'video_position_ms' => 'integer|min:0',
'completed' => 'boolean',
'like_type' => 'required|in:like,dislike',
'video_id' => 'required|integer|exists:platform_videos,id',
'user_id' => 'required|integer|exists:platform_users,id',
```

---

## Eager Loading Examples

```php
// Single relationship
->with('user')

// Multiple relationships
->with(['user', 'likes', 'replies'])

// Nested relationships
->with(['user', 'likes' => function($query) {
    $query->where('like_type', 'like');
}])

// Count relationships
->withCount('replies')
```

---

## Query Helpers

```php
// Check existence
if ($model->exists()) { }
if (Model::where(...)->exists()) { }

// Count
$count = Model::where(...)->count();

// Get first or fail
$model = Model::findOrFail($id);

// Update or create
Model::updateOrCreate(
    ['unique_field' => $value],  // Find by
    ['other_field' => $value2]   // Create/update with
)

// Delete with cascade
$model->delete(); // Soft delete

// Force delete
$model->forceDelete();

// Restore soft deleted
$model->restore();
```

---

## Status Codes Reference

```
200 OK              - Success GET, PUT, DELETE
201 Created         - Success POST
400 Bad Request     - Invalid input
401 Unauthorized    - Missing auth
403 Forbidden       - Auth ok but no permission
404 Not Found       - Resource doesn't exist
422 Validation      - Validation errors
500 Server Error    - Internal error
```

---

## Testing Endpoints with cURL

```bash
# Get with pagination
curl -X GET "http://localhost:8081/api/v1/videos?per_page=10&page=1" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN"

# Create
curl -X POST "http://localhost:8081/api/v1/videos/{id}/comments" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"comment_text": "Great video!"}'

# Update
curl -X PUT "http://localhost:8081/api/v1/comments/{id}" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"comment_text": "Updated text"}'

# Delete
curl -X DELETE "http://localhost:8081/api/v1/comments/{id}" \
  -H "Authorization: Bearer YOUR_FIREBASE_TOKEN"
```

---

## Checklist for New Endpoint

- [ ] Created controller extending `BaseApiController`
- [ ] Added route in `routes/api.php`
- [ ] Implemented input validation
- [ ] Added authentication check if needed
- [ ] Added ownership/permission check if needed
- [ ] Formatted response using `formatXxxResponse()` method
- [ ] Added error handling with try-catch
- [ ] Implemented pagination for list endpoints
- [ ] Added eager loading to prevent N+1 queries
- [ ] Updated counts (increment/decrement) where applicable
- [ ] Added docstrings to all methods
- [ ] Tested with valid and invalid input
- [ ] Tested authorization scenarios

---

## File Creation Checklist

1. Create controller: `app/Http/Controllers/Api/V1/NewController.php`
2. Add routes: Update `routes/api.php`
3. Import controller in `routes/api.php`
4. Test locally with cURL
5. Update documentation
6. Test with Flutter app

---

**Quick Questions?**

- Where is Base Controller? → `app/Http/Controllers/Api/V1/BaseApiController.php`
- How to get auth user? → `$user = $this->getAuthUser()`
- What's max pagination? → 50 per page
- How to format response? → Create `formatXxxResponse()` method
- Where are migrations? → `database/migrations/2025_10_30_*`
- How to validate? → Use `Validator::make()` + `validationErrorResponse()`

**Last Updated:** November 6, 2025
