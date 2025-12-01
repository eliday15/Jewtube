<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformComment;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class CommentModerationController extends Controller
{
    /**
     * Display pending comments
     */
    public function index()
    {
        $pendingComments = PlatformComment::with(["user", "video"])
            ->where("status", "underreview")
            ->orderByDesc("created_at")
            ->get();

        return view("admin.comments.moderate", compact("pendingComments"));
    }

    /**
     * Approve a comment
     */
    public function approve($id)
    {
        try {
            $comment = PlatformComment::find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            // Update comment status
            $comment->status = "approved";
            $comment->save();

            // Create notification for the user
            NotificationService::commentApproved($id);

            return response()->json([
                "success" => true,
                "message" => "Comment approved and user notified",
            ]);
        } catch (\Exception $e) {
            \Log::error("Comment approval error: " . $e->getMessage());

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
    public function reject($id)
    {
        try {
            $comment = PlatformComment::find($id);

            if (!$comment) {
                return response()->json(
                    ["success" => false, "message" => "Comment not found"],
                    404,
                );
            }

            // Update comment status
            $comment->status = "rejected";
            $comment->save();

            return response()->json([
                "success" => true,
                "message" => "Comment rejected",
            ]);
        } catch (\Exception $e) {
            \Log::error("Comment rejection error: " . $e->getMessage());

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
     * Bulk approve comments
     */
    public function bulkApprove(Request $request)
    {
        $commentIds = $request->input("comment_ids", []);

        if (empty($commentIds)) {
            return response()->json(
                ["success" => false, "message" => "No comments selected"],
                400,
            );
        }

        $approvedCount = 0;

        foreach ($commentIds as $commentId) {
            $comment = PlatformComment::find($commentId);

            if ($comment) {
                $comment->status = "approved";
                $comment->save();

                // Create notification
                NotificationService::commentApproved($commentId);

                $approvedCount++;
            }
        }

        return response()->json([
            "success" => true,
            "message" => "{$approvedCount} comments approved and users notified",
        ]);
    }
}
