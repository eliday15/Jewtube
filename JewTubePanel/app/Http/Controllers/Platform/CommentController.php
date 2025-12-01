<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformComment;
use App\Models\PlatformVideo;
use App\Models\CommentLike;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function store(Request $request)
    {
        if (!Auth::guard("platform")->check()) {
            return response()->json(
                ["success" => false, "message" => "Please login"],
                401,
            );
        }

        try {
            $validated = $request->validate([
                "videoId" => "required|integer",
                "content" => "required|string|max:500",
            ]);

            $user = Auth::guard("platform")->user();

            // Verify video exists
            $video = PlatformVideo::findOrFail($validated["videoId"]);

            // Create comment in MySQL
            $comment = PlatformComment::create([
                "firebase_id" => Str::random(20),
                "video_id" => $video->id,
                "user_id" => $user->id,
                "comment_text" => $validated["content"],
                "status" => "underreview",
                "like_count" => 0,
                "dislike_count" => 0,
            ]);

            \Log::info("Comment created in MySQL:", [
                "id" => $comment->id,
                "video_id" => $video->id,
            ]);

            return response()->json([
                "success" => true,
                "message" =>
                    "Comment submitted successfully and is pending approval",
                "comment" => [
                    "id" => $comment->id,
                    "status" => "underreview",
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(
                [
                    "success" => false,
                    "message" => "Validation failed",
                    "errors" => $e->errors(),
                ],
                422,
            );
        } catch (\Exception $e) {
            \Log::error("Comment creation error: " . $e->getMessage());

            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to create comment: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    public function destroy($id)
    {
        if (!Auth::guard("platform")->check()) {
            return response()->json(
                ["success" => false, "message" => "Please login"],
                401,
            );
        }

        try {
            $user = Auth::guard("platform")->user();
            $comment = PlatformComment::find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            // Verify user owns the comment
            if ($comment->user_id !== $user->id) {
                return response()->json(
                    ["success" => false, "message" => "Unauthorized"],
                    403,
                );
            }

            // Delete comment
            $comment->delete();

            return response()->json([
                "success" => true,
                "message" => "Comment deleted successfully",
            ]);
        } catch (\Exception $e) {
            \Log::error("Comment deletion error: " . $e->getMessage());

            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to delete comment: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    public function like($id)
    {
        if (!Auth::guard("platform")->check()) {
            return response()->json(
                ["success" => false, "message" => "Please login"],
                401,
            );
        }

        try {
            $user = Auth::guard("platform")->user();
            $userId = $user->id;

            $comment = PlatformComment::find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            // Only approved comments can be liked
            if ($comment->status !== "approved") {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Cannot like pending comment",
                    ],
                    403,
                );
            }

            // Check existing like/dislike
            $existingLike = CommentLike::where("user_id", $userId)
                ->where("comment_id", $id)
                ->first();

            if ($existingLike) {
                if ($existingLike->like_type === "like") {
                    // User is unliking
                    $existingLike->delete();
                    $comment->decrement("like_count");
                    $liked = false;
                } else {
                    // Switching from dislike to like
                    $existingLike->like_type = "like";
                    $existingLike->save();
                    $comment->decrement("dislike_count");
                    $comment->increment("like_count");
                    $liked = true;
                }
            } else {
                // New like
                CommentLike::create([
                    "user_id" => $userId,
                    "comment_id" => $id,
                    "like_type" => "like",
                ]);
                $comment->increment("like_count");
                $liked = true;
            }

            return response()->json([
                "success" => true,
                "liked" => $liked,
                "likesCount" => $comment->fresh()->like_count,
                "dislikesCount" => $comment->fresh()->dislike_count,
            ]);
        } catch (\Exception $e) {
            \Log::error("Comment like error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to like comment: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    public function dislike($id)
    {
        if (!Auth::guard("platform")->check()) {
            return response()->json(
                ["success" => false, "message" => "Please login"],
                401,
            );
        }

        try {
            $user = Auth::guard("platform")->user();
            $userId = $user->id;

            $comment = PlatformComment::find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            // Only approved comments can be disliked
            if ($comment->status !== "approved") {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Cannot dislike pending comment",
                    ],
                    403,
                );
            }

            // Check existing like/dislike
            $existingLike = CommentLike::where("user_id", $userId)
                ->where("comment_id", $id)
                ->first();

            if ($existingLike) {
                if ($existingLike->like_type === "dislike") {
                    // User is removing dislike
                    $existingLike->delete();
                    $comment->decrement("dislike_count");
                    $disliked = false;
                } else {
                    // Switching from like to dislike
                    $existingLike->like_type = "dislike";
                    $existingLike->save();
                    $comment->decrement("like_count");
                    $comment->increment("dislike_count");
                    $disliked = true;
                }
            } else {
                // New dislike
                CommentLike::create([
                    "user_id" => $userId,
                    "comment_id" => $id,
                    "like_type" => "dislike",
                ]);
                $comment->increment("dislike_count");
                $disliked = true;
            }

            return response()->json([
                "success" => true,
                "disliked" => $disliked,
                "likesCount" => $comment->fresh()->like_count,
                "dislikesCount" => $comment->fresh()->dislike_count,
            ]);
        } catch (\Exception $e) {
            \Log::error("Comment dislike error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to dislike comment: " . $e->getMessage(),
                ],
                500,
            );
        }
    }
}
