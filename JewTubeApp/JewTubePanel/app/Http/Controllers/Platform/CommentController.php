<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Kreait\Laravel\Firebase\Facades\Firebase;

class CommentController extends Controller
{
    public function store(Request $request)
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Please login'], 401);
        }

        try {
            $validated = $request->validate([
                'videoId' => 'required|string',
                'content' => 'required|string|max:500'
            ]);

            $user = Auth::guard('platform')->user();

            // Generate comment ID
            $commentId = Str::uuid()->toString();

            // Create comment data matching Flutter app structure
            $commentData = [
                'id' => $commentId,
                'videoId' => $validated['videoId'],        // camelCase!
                'userId' => $user->firebase_uid,           // Firebase UID for Firestore
                'comment' => $validated['content'],        // 'comment' field (not 'content')
                'likedBy' => [],                           // Empty array initially
                'dislikedBy' => [],                        // Empty array initially
                'commentTime' => now(),                    // Laravel Carbon timestamp
                'edited' => false,                         // Not edited yet
                'status' => 'underreview'                  // Lowercase! Requires admin approval
            ];

            \Log::info('Creating comment:', $commentData);

            // Save to Firestore using FirebaseModel
            $comment = new Comment($commentData);
            $comment->save();
            \Log::info('Saved to Firestore successfully');

            return response()->json([
                'success' => true,
                'message' => 'Comment submitted successfully and is pending approval',
                'comment' => [
                    'id' => $commentId,
                    'status' => 'underreview'
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            \Log::error('Comment creation error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to create comment: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Please login'], 401);
        }

        try {
            $user = Auth::guard('platform')->user();
            $comment = Comment::find($id);

            if (!$comment) {
                return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
            }

            // Verify user owns the comment
            if ($comment->userId !== $user->id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            // Delete comment from Firestore
            $comment->delete();

            return response()->json([
                'success' => true,
                'message' => 'Comment deleted successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Comment deletion error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete comment: ' . $e->getMessage()
            ], 500);
        }
    }

    public function like($id)
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Please login'], 401);
        }

        try {
            $user = Auth::guard('platform')->user();
            $userId = $user->id;

            $comment = Comment::find($id);

            if (!$comment) {
                return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
            }

            // Only approved comments can be liked
            if ($comment->status !== 'approved') {
                return response()->json(['success' => false, 'message' => 'Cannot like pending comment'], 403);
            }

            $likedBy = $comment->likedBy ?? [];
            $dislikedBy = $comment->dislikedBy ?? [];

            // Remove from dislikedBy if present (user is switching from dislike to like)
            $dislikedBy = array_values(array_filter($dislikedBy, function($id) use ($userId) {
                return $id !== $userId;
            }));

            // Toggle like
            if (in_array($userId, $likedBy)) {
                // User is unliking
                $likedBy = array_values(array_filter($likedBy, function($id) use ($userId) {
                    return $id !== $userId;
                }));
                $liked = false;
            } else {
                // User is liking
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
            return response()->json([
                'success' => false,
                'message' => 'Failed to like comment: ' . $e->getMessage()
            ], 500);
        }
    }

    public function dislike($id)
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Please login'], 401);
        }

        try {
            $user = Auth::guard('platform')->user();
            $userId = $user->id;

            $comment = Comment::find($id);

            if (!$comment) {
                return response()->json(['success' => false, 'message' => 'Comment not found'], 404);
            }

            // Only approved comments can be disliked
            if ($comment->status !== 'approved') {
                return response()->json(['success' => false, 'message' => 'Cannot dislike pending comment'], 403);
            }

            $likedBy = $comment->likedBy ?? [];
            $dislikedBy = $comment->dislikedBy ?? [];

            // Remove from likedBy if present (user is switching from like to dislike)
            $likedBy = array_values(array_filter($likedBy, function($id) use ($userId) {
                return $id !== $userId;
            }));

            // Toggle dislike
            if (in_array($userId, $dislikedBy)) {
                // User is removing dislike
                $dislikedBy = array_values(array_filter($dislikedBy, function($id) use ($userId) {
                    return $id !== $userId;
                }));
                $disliked = false;
            } else {
                // User is disliking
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
            return response()->json([
                'success' => false,
                'message' => 'Failed to dislike comment: ' . $e->getMessage()
            ], 500);
        }
    }
}