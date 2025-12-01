<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformComment;
use App\Models\PlatformVideo;
use App\Models\CommentLike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

/**
 * Comment API Controller for Flutter mobile app
 * Handles all comment-related operations including nested replies
 */
class CommentController extends BaseApiController
{
    /**
     * Get comments for a video (paginated)
     * Includes top-level comments and their reply counts
     *
     * @param Request $request
     * @param string $videoId
     * @return JsonResponse
     */
    public function index(Request $request, string $videoId): JsonResponse
    {
        // Verify video exists (try firebase_id first, then numeric id)
        $video = PlatformVideo::where('firebase_id', $videoId)->first();

        if (!$video && is_numeric($videoId)) {
            $video = PlatformVideo::find($videoId);
        }

        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50); // Max 50 per page

        // Get top-level comments only (parent_id is null)
        // Use $video->id (MySQL integer) NOT $videoId (firebase_id string)
        $comments = PlatformComment::with(['user', 'replies.user'])
            ->where('video_id', $video->id)
            ->whereNull('parent_id')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = $comments->map(function ($comment) {
            return $this->formatCommentResponse($comment, true);
        });

        return $this->paginatedResponse($comments->setCollection($data), 'Comments retrieved successfully');
    }

    /**
     * Create a new comment on a video
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Validate request - video_id can be numeric id OR firebase_id
        $validator = Validator::make($request->all(), [
            'video_id' => 'required|string',
            'comment_text' => 'required|string|min:1|max:5000',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Verify video exists and is accessible (try firebase_id first, then numeric id)
        $video = PlatformVideo::where('firebase_id', $request->video_id)->first();

        if (!$video && is_numeric($request->video_id)) {
            $video = PlatformVideo::find($request->video_id);
        }

        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        if ($video->is_deleted) {
            return $this->errorResponse('Cannot comment on deleted video', 'VIDEO_DELETED', 400);
        }

        // Create comment - use MySQL video id
        // Generate a unique firebase_id for new comments (MySQL-native comments)
        $comment = PlatformComment::create([
            'firebase_id' => 'mysql_' . uniqid() . '_' . time(),
            'video_id' => $video->id,
            'user_id' => $user->id,
            'parent_id' => null,
            'comment_text' => $request->comment_text,
            'like_count' => 0,
            'status' => 'approved', // Auto-approve for now
        ]);

        // Increment video comment count
        $video->increment('comment_count');

        // Load relationships
        $comment->load('user');

        return $this->successResponse(
            $this->formatCommentResponse($comment),
            'Comment posted successfully',
            201
        );
    }

    /**
     * Create a reply to an existing comment
     *
     * @param Request $request
     * @param string $commentId
     * @return JsonResponse
     */
    public function reply(Request $request, string $commentId): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            'comment_text' => 'required|string|min:1|max:5000',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Verify parent comment exists
        $parentComment = PlatformComment::find($commentId);
        if (!$parentComment) {
            return $this->notFoundResponse('Parent comment not found');
        }

        // Verify video still exists (try firebase_id first, then numeric id)
        $video = PlatformVideo::where('firebase_id', $parentComment->video_id)->first();

        if (!$video && is_numeric($parentComment->video_id)) {
            $video = PlatformVideo::find($parentComment->video_id);
        }

        if (!$video || $video->is_deleted) {
            return $this->errorResponse('Cannot reply - video not accessible', 'VIDEO_NOT_ACCESSIBLE', 400);
        }

        // Create reply - use the same video_id as parent
        $reply = PlatformComment::create([
            'firebase_id' => 'mysql_' . uniqid() . '_' . time(),
            'video_id' => $parentComment->video_id,
            'user_id' => $user->id,
            'parent_id' => $commentId,
            'comment_text' => $request->comment_text,
            'like_count' => 0,
            'status' => 'approved', // Auto-approve for now
        ]);

        // Increment video comment count
        $video->increment('comment_count');

        // Load relationships
        $reply->load('user', 'parent.user');

        return $this->successResponse(
            $this->formatCommentResponse($reply),
            'Reply posted successfully',
            201
        );
    }

    /**
     * Update a comment (owner only)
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

        // Validate request
        $validator = Validator::make($request->all(), [
            'comment_text' => 'required|string|min:1|max:5000',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Find comment
        $comment = PlatformComment::find($id);
        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        // Check ownership
        if ($comment->user_id !== $user->id) {
            return $this->forbiddenResponse('You can only edit your own comments');
        }

        // Update comment
        $comment->update([
            'comment_text' => $request->comment_text,
        ]);

        // Load relationships
        $comment->load('user');

        return $this->successResponse(
            $this->formatCommentResponse($comment),
            'Comment updated successfully'
        );
    }

    /**
     * Delete a comment (owner only or video owner)
     * Uses soft delete to preserve data integrity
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

        // Find comment
        $comment = PlatformComment::find($id);
        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        // Load video and channel to check permissions
        $video = PlatformVideo::with('channel')->find($comment->video_id);
        $isOwner = $comment->user_id === $user->id;
        $isVideoOwner = $video && $video->channel && $video->channel->user_id === $user->id;

        // Check if user can delete (comment owner or video owner)
        if (!$isOwner && !$isVideoOwner) {
            return $this->forbiddenResponse('You can only delete your own comments or comments on your videos');
        }

        // Soft delete comment
        $comment->delete();

        // Decrement video comment count
        if ($video) {
            $video->decrement('comment_count');
        }

        // If this comment has replies, also soft delete them
        $replyCount = $comment->replies()->count();
        if ($replyCount > 0) {
            $comment->replies()->delete();
            // Decrement for replies too
            if ($video) {
                $video->decrement('comment_count', $replyCount);
            }
        }

        return $this->successResponse(
            [
                'deleted_count' => 1 + $replyCount,
            ],
            'Comment deleted successfully'
        );
    }

    /**
     * Toggle like on a comment (like/unlike)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function toggleLike(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Find comment
        $comment = PlatformComment::find($id);
        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        // Check if user already liked this comment
        $existingLike = CommentLike::where('user_id', $user->id)
            ->where('comment_id', $comment->id)
            ->first();

        if ($existingLike) {
            // Unlike
            $existingLike->delete();
            $comment->decrement('like_count');
            $isLiked = false;
        } else {
            // Like
            CommentLike::create([
                'user_id' => $user->id,
                'comment_id' => $comment->id,
                'like_type' => 'like',
            ]);
            $comment->increment('like_count');
            $isLiked = true;
        }

        return $this->successResponse([
            'is_liked' => $isLiked,
            'like_count' => $comment->like_count ?? 0,
        ], $isLiked ? 'Comment liked' : 'Comment unliked');
    }

    /**
     * Get likes for a comment
     * Returns list of users who liked the comment
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function likes(Request $request, string $id): JsonResponse
    {
        // Find comment
        $comment = PlatformComment::find($id);
        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        // Get likes with user info
        $likes = CommentLike::where('comment_id', $id)
            ->where('like_type', 'like')
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = $likes->map(function ($like) {
            return [
                'user_id' => $like->user->id,
                'user_name' => $like->user->name,
                'user_avatar' => $like->user->photo_url ?? null,
                'liked_at' => $like->created_at?->toIso8601String(),
            ];
        });

        return $this->paginatedResponse($likes->setCollection($data), 'Comment likes retrieved successfully');
    }

    /**
     * Get replies for a comment (paginated)
     *
     * @param Request $request
     * @param string $commentId
     * @return JsonResponse
     */
    public function replies(Request $request, string $commentId): JsonResponse
    {
        // Verify parent comment exists
        $parentComment = PlatformComment::find($commentId);
        if (!$parentComment) {
            return $this->notFoundResponse('Comment not found');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        // Get replies
        $replies = PlatformComment::with('user')
            ->where('parent_id', $commentId)
            ->orderBy('created_at', 'asc') // Replies show oldest first
            ->paginate($perPage);

        $data = $replies->map(function ($reply) {
            return $this->formatCommentResponse($reply);
        });

        return $this->paginatedResponse($replies->setCollection($data), 'Replies retrieved successfully');
    }

    /**
     * Format comment for response
     *
     * @param PlatformComment $comment
     * @param bool $includeReplies
     * @return array
     */
    private function formatCommentResponse(PlatformComment $comment, bool $includeReplies = false): array
    {
        $user = $this->getAuthUser();
        $isLiked = false;
        $canEdit = false;
        $canDelete = false;

        if ($user) {
            // Check if current user liked this comment
            $isLiked = CommentLike::where('user_id', $user->id)
                ->where('comment_id', $comment->id)
                ->exists();

            // Check edit/delete permissions
            $canEdit = $comment->user_id === $user->id;
            $canDelete = $comment->user_id === $user->id;

            // Video owner can also delete comments on their videos
            if (!$canDelete && $comment->video) {
                $video = $comment->video->load('channel');
                $canDelete = $video->channel && $video->channel->user_id === $user->id;
            }
        }

        $data = [
            'id' => $comment->id,
            'firebase_id' => $comment->firebase_id,
            'video_id' => $comment->video_id,
            'parent_id' => $comment->parent_id,
            'comment_text' => $comment->comment_text,
            'like_count' => $comment->like_count ?? 0,
            'reply_count' => $comment->replies()->count(),
            'is_reply' => $comment->isReply(),
            'is_liked' => $isLiked,
            'can_edit' => $canEdit,
            'can_delete' => $canDelete,
            'created_at' => $comment->created_at?->toIso8601String(),
            'updated_at' => $comment->updated_at?->toIso8601String(),
            'user' => [
                'id' => $comment->user->id,
                'name' => $comment->user->name,
                'avatar_url' => $comment->user->photo_url ?? null,
            ],
        ];

        // Include sample replies if requested and this is a top-level comment
        if ($includeReplies && !$comment->isReply()) {
            $sampleReplies = $comment->replies()
                ->with('user')
                ->take(2)
                ->orderBy('created_at', 'asc')
                ->get();

            $data['sample_replies'] = $sampleReplies->map(function ($reply) {
                return $this->formatCommentResponse($reply, false);
            })->toArray();
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Methods for Comment Review
    |--------------------------------------------------------------------------
    */

    /**
     * Get comments by status for admin review (includes user and video data to avoid N+1)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingComments(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        $status = $request->get('status', 'underreview'); // underreview, approved, rejected
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50); // Max 50 per page

        // Build query with eager loading to avoid N+1 queries
        $query = PlatformComment::with(['user', 'video.channel'])
            ->where('status', $status);

        // Order by newest first
        $query->orderBy('created_at', 'desc');

        $comments = $query->paginate($perPage);

        $data = $comments->map(function ($comment) {
            return [
                'id' => $comment->id,
                'firebase_id' => $comment->firebase_id,
                'comment_text' => $comment->comment_text,
                'status' => $comment->status,
                'rejection_reason' => $comment->rejection_reason,
                'created_at' => $comment->created_at ? $comment->created_at->toIso8601String() : null,
                'user' => $comment->user ? [
                    'id' => $comment->user->id,
                    'firebase_id' => $comment->user->firebase_id,
                    'display_name' => $comment->user->display_name,
                    'email' => $comment->user->email,
                    'profile_image_url' => $comment->user->photo_url,
                ] : null,
                'video' => $comment->video ? [
                    'id' => $comment->video->id,
                    'firebase_id' => $comment->video->firebase_id,
                    'title' => $comment->video->title,
                    'thumbnail_url' => $comment->video->getThumbnailUrl(),
                    'channel' => $comment->video->channel ? [
                        'id' => $comment->video->channel->id,
                        'firebase_id' => $comment->video->channel->firebase_id,
                        'channel_name' => $comment->video->channel->channel_name,
                    ] : null,
                ] : null,
            ];
        });

        return $this->paginatedResponse($comments->setCollection($data), 'Comments retrieved successfully');
    }

    /**
     * Approve a comment (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function approveComment(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        // Find comment by firebase_id or numeric id
        $comment = PlatformComment::where('firebase_id', $id)->first();
        if (!$comment && is_numeric($id)) {
            $comment = PlatformComment::find($id);
        }

        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        $comment->status = 'approved';
        $comment->rejection_reason = null;
        $comment->save();

        return $this->successResponse([
            'id' => $comment->id,
            'firebase_id' => $comment->firebase_id,
            'status' => $comment->status,
        ], 'Comment approved successfully');
    }

    /**
     * Reject a comment (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function rejectComment(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        $validator = Validator::make($request->all(), [
            'reason' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Find comment by firebase_id or numeric id
        $comment = PlatformComment::where('firebase_id', $id)->first();
        if (!$comment && is_numeric($id)) {
            $comment = PlatformComment::find($id);
        }

        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        $comment->status = 'rejected';
        $comment->rejection_reason = $request->input('reason', 'Violates community guidelines');
        $comment->save();

        return $this->successResponse([
            'id' => $comment->id,
            'firebase_id' => $comment->firebase_id,
            'status' => $comment->status,
            'rejection_reason' => $comment->rejection_reason,
        ], 'Comment rejected successfully');
    }

    /**
     * Delete a comment permanently (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function deleteComment(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        // Find comment by firebase_id or numeric id
        $comment = PlatformComment::where('firebase_id', $id)->first();
        if (!$comment && is_numeric($id)) {
            $comment = PlatformComment::find($id);
        }

        if (!$comment) {
            return $this->notFoundResponse('Comment not found');
        }

        // Delete the comment and all its replies
        $comment->delete();

        return $this->successResponse([], 'Comment deleted successfully');
    }
}
