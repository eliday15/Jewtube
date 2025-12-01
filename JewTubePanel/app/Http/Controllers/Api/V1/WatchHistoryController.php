<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\WatchHistory;
use App\Models\PlatformVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

/**
 * Watch History API Controller for Flutter mobile app
 * Handles video watch tracking and resume functionality
 */
class WatchHistoryController extends BaseApiController
{
    /**
     * Get user's watch history (paginated)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50); // Max 50 per page

        // Get watch history ordered by most recent first
        $history = WatchHistory::where('user_id', $user->id)
            ->with(['video.channel'])
            ->orderByDesc('watched_at')
            ->paginate($perPage);

        $data = $history->map(function ($item) {
            return $this->formatWatchHistoryResponse($item);
        });

        return $this->paginatedResponse($history->setCollection($data), 'Watch history retrieved successfully');
    }

    /**
     * Save watch progress for a video
     * Creates or updates watch history entry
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

        // Validate request
        $validator = Validator::make($request->all(), [
            'video_id' => 'required|string|exists:platform_videos,id',
            'watch_duration_ms' => 'required|integer|min:0',
            'video_position_ms' => 'required|integer|min:0',
            'completed' => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Verify video exists
        $video = PlatformVideo::find($request->video_id);
        if (!$video || $video->is_deleted) {
            return $this->notFoundResponse('Video not found');
        }

        // Auto-determine if completed (watched >95%)
        $completed = $request->get('completed', false);
        if (!$completed && $video->duration_ms) {
            $watchPercentage = ($request->watch_duration_ms / $video->duration_ms) * 100;
            $completed = $watchPercentage >= 95;
        }

        // Create or update watch history
        $watchHistory = WatchHistory::updateOrCreate(
            [
                'user_id' => $user->id,
                'video_id' => $request->video_id,
            ],
            [
                'watch_duration_ms' => $request->watch_duration_ms,
                'video_position_ms' => $request->video_position_ms,
                'completed' => $completed,
                'watched_at' => now(),
            ]
        );

        // Load relationships
        $watchHistory->load('video.channel');

        return $this->successResponse(
            $this->formatWatchHistoryResponse($watchHistory),
            'Watch progress saved successfully'
        );
    }

    /**
     * Get watch position for a specific video (for resume functionality)
     *
     * @param string $videoId
     * @return JsonResponse
     */
    public function show(string $videoId): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Find watch history for this user and video
        $watchHistory = WatchHistory::where('user_id', $user->id)
            ->where('video_id', $videoId)
            ->with('video')
            ->first();

        if (!$watchHistory) {
            return $this->notFoundResponse('No watch history found for this video');
        }

        return $this->successResponse(
            [
                'video_id' => $watchHistory->video_id,
                'video_position_ms' => $watchHistory->video_position_ms,
                'watch_duration_ms' => $watchHistory->watch_duration_ms,
                'completed' => $watchHistory->completed,
                'watch_percentage' => $watchHistory->getWatchPercentage(),
                'watched_at' => $watchHistory->watched_at?->toIso8601String(),
                'can_resume' => !$watchHistory->completed && $watchHistory->video_position_ms > 0,
            ],
            'Watch position retrieved successfully'
        );
    }

    /**
     * Clear all watch history for the authenticated user
     *
     * @return JsonResponse
     */
    public function destroyAll(): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Delete all watch history for this user
        $deletedCount = WatchHistory::where('user_id', $user->id)->delete();

        return $this->successResponse(
            [
                'deleted_count' => $deletedCount,
            ],
            'Watch history cleared successfully'
        );
    }

    /**
     * Remove a specific video from watch history
     *
     * @param string $videoId
     * @return JsonResponse
     */
    public function destroy(string $videoId): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Find and delete the watch history entry
        $watchHistory = WatchHistory::where('user_id', $user->id)
            ->where('video_id', $videoId)
            ->first();

        if (!$watchHistory) {
            return $this->notFoundResponse('Watch history entry not found');
        }

        $watchHistory->delete();

        return $this->successResponse(
            [
                'video_id' => $videoId,
            ],
            'Video removed from watch history'
        );
    }

    /**
     * Get recently watched videos (last 30 days)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function recent(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $days = $request->get('days', 30);
        $days = min($days, 365); // Max 1 year
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        // Get recent watch history
        $history = WatchHistory::where('user_id', $user->id)
            ->where('watched_at', '>=', now()->subDays($days))
            ->with(['video.channel'])
            ->orderByDesc('watched_at')
            ->paginate($perPage);

        $data = $history->map(function ($item) {
            return $this->formatWatchHistoryResponse($item);
        });

        return $this->paginatedResponse($history->setCollection($data), 'Recent watch history retrieved successfully');
    }

    /**
     * Get continue watching list (videos with progress but not completed)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function continueWatching(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        // Get videos with watch progress but not completed
        $history = WatchHistory::where('user_id', $user->id)
            ->where('completed', false)
            ->where('video_position_ms', '>', 0)
            ->with(['video.channel'])
            ->orderByDesc('watched_at')
            ->paginate($perPage);

        $data = $history->map(function ($item) {
            return $this->formatWatchHistoryResponse($item);
        });

        return $this->paginatedResponse($history->setCollection($data), 'Continue watching list retrieved successfully');
    }

    /**
     * Format watch history for response
     *
     * @param WatchHistory $watchHistory
     * @return array
     */
    private function formatWatchHistoryResponse(WatchHistory $watchHistory): array
    {
        $video = $watchHistory->video;

        if (!$video) {
            return [
                'id' => $watchHistory->id,
                'video_id' => $watchHistory->video_id,
                'video' => null,
                'watch_duration_ms' => $watchHistory->watch_duration_ms,
                'video_position_ms' => $watchHistory->video_position_ms,
                'completed' => $watchHistory->completed,
                'watch_percentage' => null,
                'watched_at' => $watchHistory->watched_at?->toIso8601String(),
            ];
        }

        return [
            'id' => $watchHistory->id,
            'video_id' => $watchHistory->video_id,
            'video' => [
                'id' => $video->id,
                'firebase_id' => $video->firebase_id,
                'title' => $video->video_title,
                'description' => $video->description,
                'thumbnail_url' => $video->getThumbNail(),
                'duration_ms' => $video->duration_ms,
                'formatted_duration' => $video->getFormattedDuration(),
                'view_count' => $video->getViews(),
                'is_audio_only' => $video->is_audio_only,
                'channel' => $video->channel ? [
                    'id' => $video->channel->id,
                    'name' => $video->channel->channel_name,
                    'avatar_url' => $video->channel->getProfileImageUrl(),
                ] : null,
            ],
            'watch_duration_ms' => $watchHistory->watch_duration_ms,
            'watch_duration_seconds' => $watchHistory->getWatchDurationSeconds(),
            'video_position_ms' => $watchHistory->video_position_ms,
            'video_position_seconds' => $watchHistory->getVideoPositionSeconds(),
            'completed' => $watchHistory->completed,
            'watch_percentage' => $watchHistory->getWatchPercentage(),
            'can_resume' => !$watchHistory->completed && $watchHistory->video_position_ms > 0,
            'watched_at' => $watchHistory->watched_at?->toIso8601String(),
            'watched_at_human' => $watchHistory->getWatchedAtFormatted(),
        ];
    }
}
