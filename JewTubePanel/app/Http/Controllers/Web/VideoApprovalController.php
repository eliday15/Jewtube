<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use App\Services\AuthService;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VideoApprovalController extends Controller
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
     * Show pending videos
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
            $status = $request->get("status", "pending"); // pending, approved, all

            $query = PlatformVideo::with(["channel", "channel.owner"])
                ->where("is_deleted", false)
                ->orderBy("upload_time", "desc");

            // Apply approval filter
            if ($status === "pending") {
                $query->where("is_approved", false);
            } elseif ($status === "approved") {
                $query->where("is_approved", true);
            }

            // Apply search filter
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where("video_title", "like", "%{$search}%")->orWhere(
                        "description",
                        "like",
                        "%{$search}%",
                    );
                });
            }

            $videos = $query->paginate(20);

            // Get status counts for the stats cards
            $statusCounts = [
                "pending" => PlatformVideo::where("is_deleted", false)
                    ->where("is_approved", false)
                    ->count(),
                "approved" => PlatformVideo::where("is_deleted", false)
                    ->where("is_approved", true)
                    ->count(),
            ];

            return view("web.videos.approval", [
                "videos" => $videos,
                "search" => $search,
                "status" => $status,
                "statusCounts" => $statusCounts,
            ]);
        } catch (\Exception $e) {
            Log::error("Video approval index error: " . $e->getMessage());
            return back()->with(
                "error",
                "Failed to load videos: " . $e->getMessage(),
            );
        }
    }

    /**
     * Approve a video
     */
    public function approve($id)
    {
        try {
            $video = PlatformVideo::with([
                "channel",
                "channel.owner",
            ])->findOrFail($id);

            $video->is_approved = true;
            $video->save();

            Log::info("Video {$id} ({$video->video_title}) approved by admin");

            // Send FCM notification to video owner
            try {
                if (
                    $video->channel &&
                    $video->channel->owner &&
                    $video->channel->owner->firebase_uid
                ) {
                    $this->fcmNotificationService->sendVideoApprovedNotification(
                        $video->channel->owner->firebase_uid,
                        $video->firebase_id ?? (string) $video->id,
                        $video->video_title,
                    );
                }
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to send approval notification for video {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the approval if notification fails
            }

            return response()->json([
                "success" => true,
                "message" => "Video approved successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Video approve error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to approve video: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Reject (unapprove) a video
     */
    public function reject(Request $request, $id)
    {
        try {
            $video = PlatformVideo::with([
                "channel",
                "channel.owner",
            ])->findOrFail($id);

            $video->is_approved = false;
            $video->save();

            Log::info("Video {$id} ({$video->video_title}) rejected by admin");

            // Send FCM notification to video owner
            try {
                if (
                    $video->channel &&
                    $video->channel->owner &&
                    $video->channel->owner->firebase_uid
                ) {
                    $reasons = $request->input("reasons", [
                        "Does not meet content guidelines",
                    ]);
                    $this->fcmNotificationService->sendVideoRejectedNotification(
                        $video->channel->owner->firebase_uid,
                        $video->firebase_id ?? (string) $video->id,
                        $video->video_title,
                        $reasons,
                    );
                }
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to send rejection notification for video {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the rejection if notification fails
            }

            return response()->json([
                "success" => true,
                "message" => "Video rejected successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Video reject error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to reject video: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Soft delete a video
     */
    public function destroy($id)
    {
        try {
            $video = PlatformVideo::findOrFail($id);
            $videoTitle = $video->video_title;

            $video->delete(); // Soft delete

            Log::info("Video {$id} ({$videoTitle}) deleted by admin");

            return response()->json([
                "success" => true,
                "message" => "Video deleted successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Video delete error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to delete video: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Hard delete a video (permanent)
     */
    public function forceDestroy($id)
    {
        try {
            $video = PlatformVideo::withTrashed()->findOrFail($id);
            $videoTitle = $video->video_title;

            $video->forceDelete(); // Hard delete

            Log::info(
                "Video {$id} ({$videoTitle}) permanently deleted by admin",
            );

            return response()->json([
                "success" => true,
                "message" => "Video permanently deleted",
            ]);
        } catch (\Exception $e) {
            Log::error("Video force delete error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to permanently delete video: " .
                        $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Restore a soft-deleted video
     */
    public function restore($id)
    {
        try {
            $video = PlatformVideo::withTrashed()->findOrFail($id);

            if (!$video->trashed()) {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Video is not deleted",
                    ],
                    400,
                );
            }

            $video->restore();

            Log::info("Video {$id} ({$video->video_title}) restored by admin");

            return response()->json([
                "success" => true,
                "message" => "Video restored successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Video restore error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to restore video: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Bulk approve videos
     */
    public function bulkApprove(Request $request)
    {
        try {
            $ids = $request->input("ids", []);
            $approved = PlatformVideo::whereIn("id", $ids)->update([
                "is_approved" => true,
            ]);

            Log::info("Bulk approved {$approved} videos");

            return response()->json([
                "success" => true,
                "message" => "{$approved} videos approved successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Bulk approve videos error: " . $e->getMessage());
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
     * Bulk reject videos
     */
    public function bulkReject(Request $request)
    {
        try {
            $ids = $request->input("ids", []);
            $rejected = PlatformVideo::whereIn("id", $ids)->update([
                "is_approved" => false,
            ]);

            Log::info("Bulk rejected {$rejected} videos");

            return response()->json([
                "success" => true,
                "message" => "{$rejected} videos rejected successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Bulk reject videos error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to bulk reject: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Bulk delete videos
     */
    public function bulkDelete(Request $request)
    {
        try {
            $ids = $request->input("ids", []);
            $deleted = PlatformVideo::whereIn("id", $ids)->delete(); // Soft delete

            Log::info("Bulk deleted {$deleted} videos");

            return response()->json([
                "success" => true,
                "message" => "{$deleted} videos deleted successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Bulk delete videos error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to bulk delete: " . $e->getMessage(),
                ],
                500,
            );
        }
    }
}
