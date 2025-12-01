<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlatformReport;
use App\Models\PlatformVideo;
use App\Models\PlatformComment;
use App\Models\PlatformChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    /**
     * Submit a new report
     */
    public function store(Request $request)
    {
        // Accept both old (reportable_type/reportable_id) and new (report_type/video_id) formats
        $reportType = $request->input('report_type') ?? $request->input('reportable_type');
        $reportableId = $request->input('reportable_id'); // Firebase ID from mobile

        $request->validate([
            'report_type' => 'required_without:reportable_type|in:video,comment,channel,user',
            'reportable_type' => 'required_without:report_type|in:video,comment,channel,user',
            'reportable_id' => 'required_with:reportable_type|string',
            'video_id' => 'required_if:report_type,video|exists:platform_videos,id',
            'comment_id' => 'required_if:report_type,comment|exists:platform_comments,id',
            'channel_id' => 'required_if:report_type,channel|exists:platform_channels,id',
            'reason' => 'required|string|in:' . implode(',', PlatformReport::getReasons()),
            'description' => 'nullable|string|max:500',
        ]);

        // Convert Firebase IDs to MySQL IDs if using mobile API format
        $videoId = $request->video_id;
        $commentId = $request->comment_id;
        $channelId = $request->channel_id;

        if ($reportableId) {
            // Mobile app sends Firebase ID, need to look up MySQL ID
            switch ($reportType) {
                case 'video':
                    $video = PlatformVideo::where('firebase_id', $reportableId)->first();
                    if (!$video) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Video not found or has been deleted.',
                        ], 404);
                    }
                    $videoId = $video->id;
                    break;

                case 'comment':
                    $comment = PlatformComment::where('firebase_id', $reportableId)->first();
                    if (!$comment) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Comment not found or has been deleted.',
                        ], 404);
                    }
                    $commentId = $comment->id;
                    break;

                case 'channel':
                    $channel = PlatformChannel::where('firebase_id', $reportableId)->first();
                    if (!$channel) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Channel not found or has been deleted.',
                        ], 404);
                    }
                    $channelId = $channel->id;
                    break;
            }
        }

        // Check for duplicate report (same user, same item, within 24 hours)
        $existingReport = PlatformReport::where('reported_by_user_id', Auth::id())
            ->where('report_type', $reportType)
            ->where('video_id', $videoId)
            ->where('comment_id', $commentId)
            ->where('channel_id', $channelId)
            ->where('created_at', '>=', now()->subHours(24))
            ->first();

        if ($existingReport) {
            return response()->json([
                'success' => false,
                'message' => 'You have already reported this item recently.',
            ], 422);
        }

        // Create report
        $report = PlatformReport::create([
            'firebase_id' => Str::uuid()->toString(),
            'reported_by_user_id' => Auth::id(),
            'video_id' => $videoId,
            'comment_id' => $commentId,
            'channel_id' => $channelId,
            'report_type' => $reportType,
            'reason' => $request->reason,
            'description' => $request->description,
            'status' => PlatformReport::STATUS_PENDING,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Report submitted successfully. Our team will review it shortly.',
            'data' => [
                'report_id' => $report->id,
                'firebase_id' => $report->firebase_id,
                'status' => $report->status,
            ],
        ], 201);
    }

    /**
     * Get user's reports
     */
    public function myReports(Request $request)
    {
        $query = PlatformReport::where('reported_by_user_id', Auth::id())
            ->with(['video', 'comment', 'channel'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('report_type', $request->type);
        }

        $reports = $query->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $reports->items(),
            'pagination' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'per_page' => $reports->perPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    /**
     * Get report details
     */
    public function show($id)
    {
        $report = PlatformReport::where('id', $id)
            ->where('reported_by_user_id', Auth::id())
            ->with(['video', 'comment', 'channel'])
            ->first();

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Report not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $report->id,
                'firebase_id' => $report->firebase_id,
                'report_type' => $report->report_type,
                'reason' => $report->reason,
                'description' => $report->description,
                'status' => $report->status,
                'created_at' => $report->created_at->toIso8601String(),
                'resolved_at' => $report->resolved_at?->toIso8601String(),
                'admin_notes' => $report->status === PlatformReport::STATUS_RESOLVED || $report->status === PlatformReport::STATUS_DISMISSED
                    ? $report->admin_notes
                    : null,
            ],
        ]);
    }

    /**
     * Get available report reasons
     */
    public function reasons()
    {
        return response()->json([
            'success' => true,
            'data' => PlatformReport::getReasons(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Report Management Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Get all reports (admin only)
     */
    public function getAllReports(Request $request)
    {
        $query = PlatformReport::with(['reportedBy', 'video.channel', 'comment', 'channel', 'resolvedBy'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('report_type', $request->type);
        }

        $reports = $query->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'reports' => $reports->items(),
            'pagination' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'per_page' => $reports->perPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    /**
     * Resolve a report (admin only)
     */
    public function resolveReport(Request $request, $id)
    {
        $report = PlatformReport::find($id);

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Report not found.',
            ], 404);
        }

        $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $report->markAsResolved(Auth::id(), $request->admin_notes);

        return response()->json([
            'success' => true,
            'message' => 'Report marked as resolved.',
            'data' => [
                'id' => $report->id,
                'firebase_id' => $report->firebase_id,
                'status' => $report->status,
                'resolved_at' => $report->resolved_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Dismiss a report (admin only)
     */
    public function dismissReport(Request $request, $id)
    {
        $report = PlatformReport::find($id);

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Report not found.',
            ], 404);
        }

        $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $report->markAsDismissed(Auth::id(), $request->admin_notes);

        return response()->json([
            'success' => true,
            'message' => 'Report dismissed successfully.',
            'data' => [
                'id' => $report->id,
                'firebase_id' => $report->firebase_id,
                'status' => $report->status,
                'resolved_at' => $report->resolved_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Delete reported content (video) - admin only
     */
    public function deleteReportedVideo(Request $request, $id)
    {
        $report = PlatformReport::find($id);

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Report not found.',
            ], 404);
        }

        if (!$report->video) {
            return response()->json([
                'success' => false,
                'message' => 'Reported video not found or already deleted.',
            ], 404);
        }

        // Delete the video
        $video = $report->video;
        $video->delete(); // This will cascade delete if configured

        // Mark report as resolved
        $report->markAsResolved(Auth::id(), 'Reported video deleted by admin');

        return response()->json([
            'success' => true,
            'message' => 'Reported video deleted and report marked as resolved.',
        ]);
    }
}
