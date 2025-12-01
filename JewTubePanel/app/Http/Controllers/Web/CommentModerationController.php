<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PlatformComment;
use App\Services\AuthService;
use App\Services\FcmNotificationService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CommentModerationController extends Controller
{
    protected $authService;
    protected $fcmNotificationService;

    public function __construct(
        AuthService $authService,
        FcmNotificationService $fcmNotificationService,
    ) {
        $this->authService = $authService;
        $this->fcmNotificationService = $fcmNotificationService;
    }

    /**
     * Show pending comments (MySQL - optimized)
     */
    public function index(Request $request)
    {
        // Check admin authentication
        if ($this->authService->checkNotLoggedIn("admin")) {
            $relativeUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($relativeUrl));
        }

        try {
            $search = $request->get("search", "");
            $status = $request->get("status", "underreview");

            // Build query with eager loading to avoid N+1 problems
            $query = PlatformComment::with(["user", "video"])->where(
                "status",
                $status,
            );

            // Apply search filter if provided
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where("comment", "like", "%{$search}%")
                        ->orWhereHas("user", function ($userQuery) use (
                            $search,
                        ) {
                            $userQuery
                                ->where("display_name", "like", "%{$search}%")
                                ->orWhere("email", "like", "%{$search}%");
                        })
                        ->orWhereHas("video", function ($videoQuery) use (
                            $search,
                        ) {
                            $videoQuery->where("title", "like", "%{$search}%");
                        });
                });
            }

            // Get paginated comments (sorted by created_at descending - newest first)
            $comments = $query->orderBy("created_at", "desc")->paginate(20);

            // Get status counts with caching (1 minute cache)
            $statusCounts = Cache::remember(
                "comment_status_counts",
                60,
                function () {
                    return [
                        "pending" => PlatformComment::where(
                            "status",
                            "underreview",
                        )->count(),
                        "approved" => PlatformComment::where(
                            "status",
                            "approved",
                        )->count(),
                        "rejected" => PlatformComment::where(
                            "status",
                            "rejected",
                        )->count(),
                        "total" => PlatformComment::count(),
                    ];
                },
            );

            return view("web.comments.moderate", [
                "comments" => $comments,
                "search" => $search,
                "status" => $status,
                "statusCounts" => $statusCounts,
            ]);
        } catch (\Exception $e) {
            Log::error("Comment moderation index error: " . $e->getMessage());
            return back()->with(
                "error",
                "Failed to load comments: " . $e->getMessage(),
            );
        }
    }

    /**
     * Approve a comment
     */
    public function approve($id)
    {
        try {
            $comment = PlatformComment::with(["user", "video"])->find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            $comment->status = "approved";
            $comment->save();

            // Clear cache
            Cache::forget("comment_status_counts");

            Log::info("Comment {$id} approved by admin");

            // Send FCM notification to user (mobile app)
            try {
                if (
                    $comment->user &&
                    $comment->user->firebase_uid &&
                    $comment->video
                ) {
                    $this->fcmNotificationService->sendCommentApprovedNotification(
                        $comment->user->firebase_uid,
                        $comment->firebase_id ?? (string) $comment->id,
                        $comment->video->video_title ?? "Video",
                    );
                }
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to send FCM notification for comment {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the approval if notification fails
            }

            // Create web notification (admin panel notification bell)
            try {
                NotificationService::commentApproved($comment->firebase_id);
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to create web notification for comment {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the approval if notification fails
            }

            return response()->json([
                "success" => true,
                "message" => "Comment approved successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Comment approve error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to approve comment: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Reject a comment
     */
    public function reject(Request $request, $id)
    {
        try {
            $comment = PlatformComment::with(["user", "video"])->find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            $comment->status = "rejected";
            $comment->rejection_reason = $request->input(
                "reason",
                "Violates community guidelines",
            );
            $comment->save();

            // Clear cache
            Cache::forget("comment_status_counts");

            Log::info("Comment {$id} rejected by admin");

            // Send FCM notification to user (mobile app)
            try {
                if (
                    $comment->user &&
                    $comment->user->firebase_uid &&
                    $comment->video
                ) {
                    $this->fcmNotificationService->sendCommentRejectedNotification(
                        $comment->user->firebase_uid,
                        $comment->firebase_id ?? (string) $comment->id,
                        $comment->video->video_title ?? "Video",
                        $comment->rejection_reason,
                    );
                }
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to send FCM notification for comment {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the rejection if notification fails
            }

            // Create web notification (admin panel notification bell)
            try {
                NotificationService::commentRejected(
                    $comment->firebase_id,
                    $comment->rejection_reason,
                );
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to create web notification for comment {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the rejection if notification fails
            }

            return response()->json([
                "success" => true,
                "message" => "Comment rejected successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Comment reject error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to reject comment: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Delete a comment permanently
     */
    public function destroy($id)
    {
        try {
            $comment = PlatformComment::find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            $comment->delete();

            // Clear cache
            Cache::forget("comment_status_counts");

            Log::info("Comment {$id} deleted by admin");

            return response()->json([
                "success" => true,
                "message" => "Comment deleted successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Comment delete error: " . $e->getMessage());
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

    /**
     * Bulk approve comments (optimized)
     */
    public function bulkApprove(Request $request)
    {
        try {
            $ids = $request->input("ids", []);

            // Bulk update using Eloquent (single query)
            $approved = PlatformComment::whereIn("id", $ids)->update([
                "status" => "approved",
            ]);

            // Clear cache
            Cache::forget("comment_status_counts");

            Log::info("Bulk approved {$approved} comments");

            return response()->json([
                "success" => true,
                "message" => "{$approved} comments approved successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Bulk approve error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to bulk approve: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Bulk reject comments (optimized)
     */
    public function bulkReject(Request $request)
    {
        try {
            $ids = $request->input("ids", []);
            $reason = $request->input(
                "reason",
                "Violates community guidelines",
            );

            // Bulk update using Eloquent (single query)
            $rejected = PlatformComment::whereIn("id", $ids)->update([
                "status" => "rejected",
                "rejection_reason" => $reason,
            ]);

            // Clear cache
            Cache::forget("comment_status_counts");

            Log::info("Bulk rejected {$rejected} comments");

            return response()->json([
                "success" => true,
                "message" => "{$rejected} comments rejected successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Bulk reject error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to bulk reject: " . $e->getMessage(),
                ],
                500,
            );
        }
    }
}
