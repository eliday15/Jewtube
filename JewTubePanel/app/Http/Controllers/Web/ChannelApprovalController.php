<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PlatformChannel;
use App\Services\AuthService;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ChannelApprovalController extends Controller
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
     * Show pending channels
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
            $status = $request->get("status", "pending");

            $query = PlatformChannel::with(["owner", "videos"])
                ->where("status", $status)
                ->orderBy("created_at", "desc");

            // Apply search filter
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where("channel_name", "like", "%{$search}%")->orWhere(
                        "description",
                        "like",
                        "%{$search}%",
                    );
                });
            }

            $channels = $query->paginate(20);

            // Get status counts with caching (1 minute cache)
            $statusCounts = Cache::remember(
                "channel_status_counts",
                60,
                function () {
                    return [
                        "pending" => PlatformChannel::where(
                            "status",
                            "pending",
                        )->count(),
                        "approved" => PlatformChannel::where(
                            "status",
                            "approved",
                        )->count(),
                        "rejected" => PlatformChannel::where(
                            "status",
                            "rejected",
                        )->count(),
                        "total" => PlatformChannel::count(),
                    ];
                },
            );

            return view("web.channels.approval", [
                "channels" => $channels,
                "search" => $search,
                "status" => $status,
                "statusCounts" => $statusCounts,
            ]);
        } catch (\Exception $e) {
            Log::error("Channel approval index error: " . $e->getMessage());
            return back()->with(
                "error",
                "Failed to load channels: " . $e->getMessage(),
            );
        }
    }

    /**
     * Approve a channel
     */
    public function approve($id)
    {
        try {
            $channel = PlatformChannel::with("owner")->findOrFail($id);

            $channel->status = "approved";
            $channel->approved_at = now();
            $channel->rejection_reasons = null;
            $channel->save();

            // Clear cache
            Cache::forget("channel_status_counts");

            Log::info(
                "Channel {$id} ({$channel->channel_name}) approved by admin",
            );

            // Send FCM notification to channel owner
            try {
                if ($channel->owner && $channel->owner->firebase_uid) {
                    $this->fcmNotificationService->sendChannelApprovedNotification(
                        $channel->owner->firebase_uid,
                        $channel->firebase_id ?? (string) $channel->id,
                        $channel->channel_name,
                    );
                }
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to send approval notification for channel {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the approval if notification fails
            }

            return response()->json([
                "success" => true,
                "message" => "Channel approved successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Channel approve error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to approve channel: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Reject a channel
     */
    public function reject(Request $request, $id)
    {
        try {
            $request->validate([
                "reasons" => "required|array|min:1",
                "reasons.*" => "string",
            ]);

            $channel = PlatformChannel::with("owner")->findOrFail($id);

            $channel->status = "rejected";
            $channel->rejection_reasons = $request->input("reasons");
            $channel->approved_at = null;
            $channel->save();

            // Clear cache
            Cache::forget("channel_status_counts");

            Log::info(
                "Channel {$id} ({$channel->channel_name}) rejected by admin",
            );

            // Send FCM notification to channel owner
            try {
                if ($channel->owner && $channel->owner->firebase_uid) {
                    $this->fcmNotificationService->sendChannelRejectedNotification(
                        $channel->owner->firebase_uid,
                        $channel->firebase_id ?? (string) $channel->id,
                        $channel->channel_name,
                        $channel->rejection_reasons,
                    );
                }
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to send rejection notification for channel {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the rejection if notification fails
            }

            return response()->json([
                "success" => true,
                "message" => "Channel rejected successfully",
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
            Log::error("Channel reject error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to reject channel: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Suspend an approved channel
     */
    public function suspend(Request $request, $id)
    {
        try {
            $request->validate([
                "reasons" => "required|array|min:1",
                "reasons.*" => "string",
            ]);

            $channel = PlatformChannel::with("owner")->findOrFail($id);

            $channel->status = "suspended";
            $channel->rejection_reasons = $request->input("reasons");
            $channel->save();

            Log::info(
                "Channel {$id} ({$channel->channel_name}) suspended by admin",
            );

            // Send FCM notification to channel owner
            try {
                if ($channel->owner && $channel->owner->firebase_uid) {
                    $reasonText = is_array($channel->rejection_reasons)
                        ? implode(", ", $channel->rejection_reasons)
                        : $channel->rejection_reasons;

                    $this->fcmNotificationService->sendChannelSuspendedNotification(
                        $channel->owner->firebase_uid,
                        $channel->firebase_id ?? (string) $channel->id,
                        $channel->channel_name,
                        $reasonText,
                    );
                }
            } catch (\Exception $e) {
                Log::warning(
                    "Failed to send suspension notification for channel {$id}: " .
                        $e->getMessage(),
                );
                // Don't fail the suspension if notification fails
            }

            return response()->json([
                "success" => true,
                "message" => "Channel suspended successfully",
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
            Log::error("Channel suspend error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to suspend channel: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Delete a channel permanently
     */
    public function destroy($id)
    {
        try {
            $channel = PlatformChannel::findOrFail($id);
            $channelName = $channel->channel_name;

            $channel->delete();

            Log::info("Channel {$id} ({$channelName}) deleted by admin");

            return response()->json([
                "success" => true,
                "message" => "Channel deleted successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Channel delete error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" =>
                        "Failed to delete channel: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /**
     * Bulk approve channels
     */
    public function bulkApprove(Request $request)
    {
        try {
            $ids = $request->input("ids", []);
            $approved = PlatformChannel::whereIn("id", $ids)->update([
                "status" => "approved",
                "approved_at" => now(),
                "rejection_reasons" => null,
            ]);

            Log::info("Bulk approved {$approved} channels");

            return response()->json([
                "success" => true,
                "message" => "{$approved} channels approved successfully",
            ]);
        } catch (\Exception $e) {
            Log::error("Bulk approve channels error: " . $e->getMessage());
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
     * Bulk reject channels
     */
    public function bulkReject(Request $request)
    {
        try {
            $request->validate([
                "ids" => "required|array|min:1",
                "reasons" => "required|array|min:1",
                "reasons.*" => "string",
            ]);

            $ids = $request->input("ids");
            $reasons = $request->input("reasons");

            $rejected = PlatformChannel::whereIn("id", $ids)->update([
                "status" => "rejected",
                "rejection_reasons" => $reasons,
                "approved_at" => null,
            ]);

            Log::info("Bulk rejected {$rejected} channels");

            return response()->json([
                "success" => true,
                "message" => "{$rejected} channels rejected successfully",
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
            Log::error("Bulk reject channels error: " . $e->getMessage());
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
