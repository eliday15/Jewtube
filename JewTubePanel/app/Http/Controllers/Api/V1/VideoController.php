<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformVideo;
use App\Models\VideoLike;
use App\Models\WatchHistory;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

/**
 * Video API Controller for Flutter mobile app
 * Handles all video-related operations
 */
class VideoController extends BaseApiController
{
    /**
     * Get home feed videos (paginated)
     * Supports random ordering for varied content discovery
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50); // Max 50 per page
        $page = $request->get('page', 1);
        $random = $request->get('random', 'false') === 'true'; // Default to chronological

        // Cache key based on parameters (don't cache random queries)
        $cacheKey = $random ? null : "videos_index_page_{$page}_per_{$perPage}";
        $cacheTTL = 300; // 5 minutes cache for faster home screen

        if ($cacheKey && \Cache::has($cacheKey)) {
            return \Cache::get($cacheKey);
        }

        $query = PlatformVideo::with('channel:id,firebase_id,channel_name,profile_url,subscriber_count,fake_subscribers')
            ->select(['id', 'firebase_id', 'video_title', 'description', 'video_url', 'audio_url', 'thumbnail_url', 'duration_ms', 'view_count', 'like_count', 'comment_count', 'is_audio_only', 'is_mp4', 'language', 'upload_time', 'channel_id'])
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->where('has_valid_file', true);

        // Apply ordering based on random parameter
        if ($random) {
            $query->inRandomOrder();
        } else {
            $query->orderByDesc('upload_time');
        }

        $videos = $query->paginate($perPage);

        $data = $videos->map(function ($video) {
            return $this->formatVideoResponse($video);
        });

        $response = $this->paginatedResponse($videos->setCollection($data), 'Videos retrieved successfully');

        // Cache the response
        if ($cacheKey) {
            \Cache::put($cacheKey, $response, $cacheTTL);
        }

        return $response;
    }

    /**
     * Get trending videos
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function trending(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);
        $page = $request->get('page', 1);

        // Cache trending videos for 5 minutes
        $cacheKey = "videos_trending_page_{$page}_per_{$perPage}";
        $cacheTTL = 300;

        if (\Cache::has($cacheKey)) {
            return \Cache::get($cacheKey);
        }

        $videos = PlatformVideo::with('channel:id,firebase_id,channel_name,profile_url,subscriber_count,fake_subscribers')
            ->select(['id', 'firebase_id', 'video_title', 'description', 'video_url', 'audio_url', 'thumbnail_url', 'duration_ms', 'view_count', 'like_count', 'comment_count', 'is_audio_only', 'is_mp4', 'language', 'upload_time', 'channel_id'])
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->where('has_valid_file', true)
            ->orderByDesc('view_count')
            ->paginate($perPage);

        $data = $videos->map(function ($video) {
            return $this->formatVideoResponse($video);
        });

        $response = $this->paginatedResponse($videos->setCollection($data), 'Trending videos retrieved successfully');
        \Cache::put($cacheKey, $response, $cacheTTL);

        return $response;
    }

    /**
     * Get video by ID
     *
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        $video = PlatformVideo::with('channel')
            ->where('id', $id)
            ->where('is_deleted', false)
            ->first();

        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        // Check if video is public or if user is the owner
        $user = $this->getAuthUser();
        if (!$video->is_public && (!$user || $video->channel->user_id !== $user->id)) {
            return $this->forbiddenResponse('This video is not public');
        }

        return $this->successResponse(
            $this->formatVideoDetailResponse($video),
            'Video retrieved successfully'
        );
    }

    /**
     * Get videos by category
     *
     * @param Request $request
     * @param string $categoryId - Can be category name, firebase_id, or MySQL id
     * @return JsonResponse
     */
    public function byCategory(Request $request, string $categoryId): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);
        $page = $request->get('page', 1);

        // Cache category videos for 5 minutes
        $cacheKey = "videos_category_{$categoryId}_page_{$page}_per_{$perPage}";
        $cacheTTL = 300;

        if (\Cache::has($cacheKey)) {
            return \Cache::get($cacheKey);
        }

        // Find category by name, firebase_id, or MySQL id
        $category = \App\Models\PlatformCategory::where('name', $categoryId)->first();

        if (!$category) {
            $category = \App\Models\PlatformCategory::where('firebase_id', $categoryId)->first();
        }

        if (!$category && is_numeric($categoryId)) {
            $category = \App\Models\PlatformCategory::find($categoryId);
        }

        if (!$category) {
            return $this->paginatedResponse(
                new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage),
                'Category not found'
            );
        }

        $videos = PlatformVideo::with('channel:id,firebase_id,channel_name,profile_url,subscriber_count,fake_subscribers')
            ->select(['id', 'firebase_id', 'video_title', 'description', 'video_url', 'audio_url', 'thumbnail_url', 'duration_ms', 'view_count', 'like_count', 'comment_count', 'is_audio_only', 'is_mp4', 'language', 'upload_time', 'channel_id'])
            ->where('category_id', $category->id)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->where('has_valid_file', true)
            ->orderByDesc('upload_time')
            ->paginate($perPage);

        $data = $videos->map(function ($video) {
            return $this->formatVideoResponse($video);
        });

        $response = $this->paginatedResponse($videos->setCollection($data), 'Videos retrieved successfully');
        \Cache::put($cacheKey, $response, $cacheTTL);

        return $response;
    }

    /**
     * Search videos
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);
        $categoryId = $request->get('category_id');
        $audioOnly = $request->get('audio_only');

        if (empty($query)) {
            return $this->errorResponse('Search query is required', 'MISSING_QUERY', 400);
        }

        try {
            // Try Algolia search first
            $searchQuery = PlatformVideo::search($query);

            if ($categoryId) {
                $searchQuery->where('category_id', $categoryId);
            }
            if ($audioOnly) {
                $searchQuery->where('audio_only', true);
            }

            $videos = $searchQuery->paginate($perPage);

            // Load relationships
            $videos->load('channel');

            // If Algolia returns empty, fall back to database search
            if ($videos->isEmpty()) {
                throw new \Exception('Algolia empty - using fallback');
            }

        } catch (\Exception $e) {
            // Fallback to database search
            $dbQuery = PlatformVideo::with('channel')
                ->where('is_public', true)
                ->where('is_approved', true)
                ->where('is_deleted', false)
                ->where('has_valid_file', true)
                ->where(function($q) use ($query) {
                    $q->where('video_title', 'LIKE', "%{$query}%")
                      ->orWhere('description', 'LIKE', "%{$query}%");
                });

            if ($categoryId) {
                $dbQuery->where('category_id', $categoryId);
            }
            if ($audioOnly) {
                $dbQuery->where('is_audio_only', true);
            }

            $videos = $dbQuery->orderByDesc('view_count')->paginate($perPage);
        }

        $data = $videos->map(function ($video) {
            return $this->formatVideoResponse($video);
        });

        return $this->paginatedResponse($videos->setCollection($data), 'Search results retrieved successfully');
    }

    /**
     * Increment view count
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function incrementView(Request $request, string $id): JsonResponse
    {
        // Find by firebase_id since mobile app sends firebase ID
        $video = PlatformVideo::where('firebase_id', $id)->first();

        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        // Increment view count
        $video->increment('view_count');

        // Record in watch history if user is authenticated
        $user = $this->getAuthUser();
        if ($user) {
            WatchHistory::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'video_id' => $video->id,
                ],
                [
                    'watched_at' => now(),
                ]
            );
        }

        return $this->successResponse(
            ['view_count' => $video->getViews()],
            'View count incremented successfully'
        );
    }

    /**
     * Like/unlike a video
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

        // Support both firebase_id and MySQL id
        $video = PlatformVideo::where('firebase_id', $id)->first();
        if (!$video && is_numeric($id)) {
            $video = PlatformVideo::find($id);
        }
        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        $like = VideoLike::where('user_id', $user->id)
            ->where('video_id', $video->id)
            ->first();

        if ($like) {
            // Unlike
            $like->delete();
            $video->decrement('like_count');
            $isLiked = false;
        } else {
            // Like
            VideoLike::create([
                'user_id' => $user->id,
                'video_id' => $video->id,
            ]);
            $video->increment('like_count');
            $isLiked = true;
        }

        return $this->successResponse([
            'is_liked' => $isLiked,
            'like_count' => $video->like_count ?? 0,
        ], $isLiked ? 'Video liked' : 'Video unliked');
    }

    /**
     * Get like status for a video (whether current user liked it and total count)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function getLikeStatus(Request $request, string $id): JsonResponse
    {
        // Support both firebase_id and MySQL id
        $video = PlatformVideo::where('firebase_id', $id)->first();
        if (!$video && is_numeric($id)) {
            $video = PlatformVideo::find($id);
        }
        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        $isLiked = false;
        $user = $this->getAuthUser();
        if ($user) {
            $isLiked = VideoLike::where('user_id', $user->id)
                ->where('video_id', $video->id)
                ->exists();
        }

        return $this->successResponse([
            'is_liked' => $isLiked,
            'like_count' => $video->like_count ?? 0,
        ], 'Like status retrieved successfully');
    }

    /**
     * Get user's liked videos
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function likedVideos(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        $likes = VideoLike::where('user_id', $user->id)
            ->with('video.channel')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $videos = $likes->map(function ($like) {
            return $this->formatVideoResponse($like->video);
        });

        return $this->paginatedResponse($likes->setCollection($videos), 'Liked videos retrieved successfully');
    }

    /**
     * Get user's watch history
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function watchHistory(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        $history = WatchHistory::where('user_id', $user->id)
            ->with('video.channel')
            ->orderByDesc('watched_at')
            ->paginate($perPage);

        $videos = $history->map(function ($item) {
            return $this->formatVideoResponse($item->video);
        });

        return $this->paginatedResponse($history->setCollection($videos), 'Watch history retrieved successfully');
    }

    /**
     * Format video for list response
     *
     * @param PlatformVideo $video
     * @return array
     */
    private function formatVideoResponse(PlatformVideo $video): array
    {
        return [
            'id' => $video->id,
            'firebase_id' => $video->firebase_id,
            'title' => $video->video_title,
            'description' => $video->description,
            'video_url' => $video->getVideoUrl(),
            'audio_url' => $video->audio_url,
            'thumbnail_url' => $video->getThumbNail(),
            'duration_ms' => $video->duration_ms,
            'duration_seconds' => $video->duration_ms ? ($video->duration_ms / 1000) : 0,
            'formatted_duration' => $video->getFormattedDuration(),
            'view_count' => $video->getViews(),
            'formatted_views' => $video->getFormattedViews(),
            'like_count' => $video->like_count ?? 0,
            'comment_count' => $video->comment_count ?? 0,
            'is_audio_only' => $video->is_audio_only,
            'is_mp4' => $video->is_mp4 ?? true,
            'language' => $video->language ?? 'English',
            'upload_time' => $video->upload_time?->toIso8601String(),
            'channel' => [
                'id' => $video->channel->id,
                'firebase_id' => $video->channel->firebase_id,
                'name' => $video->channel->channel_name,
                'avatar_url' => $video->channel->getProfileImageUrl(),
                'subscriber_count' => $video->channel->getSubscriberCount(),
            ],
        ];
    }

    /**
     * Format video for detail response (single video)
     * Uses same structure as list response for consistency
     *
     * @param PlatformVideo $video
     * @return array
     */
    private function formatVideoDetailResponse(PlatformVideo $video): array
    {
        return $this->formatVideoResponse($video);
    }

    /**
     * Upload a new video (mobile app)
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
            'channel_id' => 'required|string|exists:platform_channels,id',
            'video_title' => 'required|string|min:1|max:100',
            'description' => 'nullable|string|max:5000',
            'category_id' => 'required|string',
            'language' => 'required|string|max:10',
            'video' => 'required|file|mimes:mp4,mov,avi,wmv,flv|max:2097152', // 2GB max
            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png|max:10240', // 10MB max
            'is_public' => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Verify user owns the channel
        $channel = \App\Models\PlatformChannel::find($request->channel_id);
        if (!$channel || $channel->user_id !== $user->id) {
            return $this->forbiddenResponse('You can only upload videos to your own channel');
        }

        try {
            // Generate video ID
            $videoId = \Illuminate\Support\Str::uuid()->toString();

            // Upload video to S3
            $s3Service = app(\App\Services\Api\S3Service::class);
            $videoFile = $request->file('video');
            $videoPath = "{$request->channel_id}/videos/{$videoId}.mp4";

            $videoUrl = $s3Service->uploadFile($videoFile, $videoPath, 'video/mp4');

            if (!$videoUrl) {
                throw new \Exception('Failed to upload video to S3');
            }

            // Upload thumbnail if provided
            $thumbnailUrl = null;
            if ($request->hasFile('thumbnail')) {
                $thumbnailFile = $request->file('thumbnail');
                $thumbnailPath = "{$request->channel_id}/thumbnails/{$videoId}.png";
                $thumbnailUrl = $s3Service->uploadFile($thumbnailFile, $thumbnailPath, 'image/png');
            }

            // Get video duration
            $duration = 0;
            try {
                $videoService = app(\App\Services\Api\VideoService::class);
                $duration = $videoService->getVideoDuration($videoFile->getRealPath());
            } catch (\Exception $e) {
                \Log::warning('Could not get video duration: ' . $e->getMessage());
            }

            // Create video record
            $video = PlatformVideo::create([
                'firebase_id' => $videoId,
                'channel_id' => $request->channel_id,
                'category_id' => $request->category_id,
                'video_title' => $request->video_title,
                'description' => $request->description ?? '',
                'video_url' => $videoUrl,
                'thumbnail_url' => $thumbnailUrl,
                'duration_ms' => $duration, // VideoService already returns milliseconds
                'language' => $request->language,
                'is_public' => $request->get('is_public', true),
                'is_approved' => false, // Requires admin approval
                'is_deleted' => false,
                'is_mp4' => true,
                'is_audio_only' => false,
                'view_count' => 0,
                'like_count' => 0,
                'comment_count' => 0,
                'upload_time' => now(),
            ]);

            // Update channel video count
            $channel->increment('video_count');

            // Index in Algolia (if video becomes public)
            if ($video->is_public) {
                try {
                    $video->searchable();
                } catch (\Exception $e) {
                    \Log::error('Algolia indexing failed: ' . $e->getMessage());
                }
            }

            return $this->successResponse(
                $this->formatVideoDetailResponse($video->load('channel')),
                'Video uploaded successfully. Pending admin approval.',
                201
            );

        } catch (\Exception $e) {
            \Log::error('Video upload failed: ' . $e->getMessage());
            return $this->errorResponse('Video upload failed: ' . $e->getMessage(), 'UPLOAD_FAILED', 500);
        }
    }

    /**
     * Update video metadata (owner only)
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

        $video = PlatformVideo::with('channel')->find($id);
        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        // Check ownership
        if (!$video->channel || $video->channel->user_id !== $user->id) {
            return $this->forbiddenResponse('You can only update your own videos');
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            'video_title' => 'sometimes|string|min:1|max:100',
            'description' => 'sometimes|string|max:5000',
            'category_id' => 'sometimes|string',
            'language' => 'sometimes|string|max:10',
            'is_public' => 'sometimes|boolean',
            'thumbnail' => 'sometimes|image|mimes:jpg,jpeg,png|max:10240',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        try {
            // Update text fields
            if ($request->has('video_title')) {
                $video->video_title = $request->video_title;
            }
            if ($request->has('description')) {
                $video->description = $request->description;
            }
            if ($request->has('category_id')) {
                $video->category_id = $request->category_id;
            }
            if ($request->has('language')) {
                $video->language = $request->language;
            }
            if ($request->has('is_public')) {
                $video->is_public = $request->is_public;
            }

            // Upload new thumbnail if provided
            if ($request->hasFile('thumbnail')) {
                $s3Service = app(\App\Services\Api\S3Service::class);
                $thumbnailFile = $request->file('thumbnail');
                $thumbnailPath = "{$video->channel_id}/thumbnails/{$video->firebase_id}.png";

                // Delete old thumbnail if exists
                if ($video->thumbnail_url) {
                    $s3Service->deleteFile($thumbnailPath);
                }

                $thumbnailUrl = $s3Service->uploadFile($thumbnailFile, $thumbnailPath, 'image/png');
                $video->thumbnail_url = $thumbnailUrl;
            }

            $video->save();

            // Update Algolia index
            try {
                if ($video->is_public) {
                    $video->searchable();
                } else {
                    $video->unsearchable();
                }
            } catch (\Exception $e) {
                \Log::error('Algolia update failed: ' . $e->getMessage());
            }

            return $this->successResponse(
                $this->formatVideoDetailResponse($video),
                'Video updated successfully'
            );

        } catch (\Exception $e) {
            \Log::error('Video update failed: ' . $e->getMessage());
            return $this->errorResponse('Video update failed: ' . $e->getMessage(), 'UPDATE_FAILED', 500);
        }
    }

    /**
     * Delete video (owner only)
     * Soft deletes the video and removes from S3 and Algolia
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

        $video = PlatformVideo::with('channel')->find($id);
        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        // Check ownership
        if (!$video->channel || $video->channel->user_id !== $user->id) {
            return $this->forbiddenResponse('You can only delete your own videos');
        }

        try {
            // Mark as deleted (soft delete)
            $video->is_deleted = true;
            $video->save();

            // Perform actual soft delete
            $video->delete();

            // Remove from Algolia
            try {
                $video->unsearchable();
            } catch (\Exception $e) {
                \Log::error('Algolia removal failed: ' . $e->getMessage());
            }

            // Delete from S3 (async - don't block response if it fails)
            try {
                $s3Service = app(\App\Services\Api\S3Service::class);

                // Delete video file
                if ($video->video_url) {
                    $videoPath = "{$video->channel_id}/videos/{$video->firebase_id}.mp4";
                    $s3Service->deleteFile($videoPath);
                }

                // Delete thumbnail
                if ($video->thumbnail_url) {
                    $thumbnailPath = "{$video->channel_id}/thumbnails/{$video->firebase_id}.png";
                    $s3Service->deleteFile($thumbnailPath);
                }
            } catch (\Exception $e) {
                \Log::error('S3 deletion failed (non-blocking): ' . $e->getMessage());
            }

            // Decrement channel video count
            if ($video->channel) {
                $video->channel->decrement('video_count');
            }

            return $this->successResponse(
                ['video_id' => $id],
                'Video deleted successfully'
            );

        } catch (\Exception $e) {
            \Log::error('Video deletion failed: ' . $e->getMessage());
            return $this->errorResponse('Video deletion failed: ' . $e->getMessage(), 'DELETE_FAILED', 500);
        }
    }

    /**
     * Update video approval status (admin only)
     * This would typically be called from an admin interface
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        // Note: This endpoint should be protected by admin middleware in production
        // For now, we'll check if user is authenticated
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        $video = PlatformVideo::find($id);
        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            'is_approved' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        try {
            $video->is_approved = $request->is_approved;
            $video->save();

            // Update Algolia index based on approval status
            if ($video->is_approved && $video->is_public) {
                try {
                    $video->searchable();
                } catch (\Exception $e) {
                    \Log::error('Algolia indexing failed: ' . $e->getMessage());
                }
            }

            $message = $video->is_approved ? 'Video approved successfully' : 'Video approval revoked';

            return $this->successResponse(
                [
                    'video_id' => $id,
                    'is_approved' => $video->is_approved,
                ],
                $message
            );

        } catch (\Exception $e) {
            \Log::error('Video status update failed: ' . $e->getMessage());
            return $this->errorResponse('Status update failed: ' . $e->getMessage(), 'STATUS_UPDATE_FAILED', 500);
        }
    }

    /**
     * Convert video to audio (MP3) and return download URL
     * Replaces the Cloud Run function for audio conversion
     *
     * @param string $id Video Firebase ID
     * @return JsonResponse
     */
    public function downloadAudio($id): JsonResponse
    {
        try {
            // Get video by firebase_id
            $video = PlatformVideo::where('firebase_id', $id)->first();

            if (!$video) {
                return $this->errorResponse('Video not found', 'VIDEO_NOT_FOUND', 404);
            }

            // Check if audio_url already exists (cached conversion)
            if ($video->audio_url) {
                return $this->successResponse([
                    'audioUrl' => $video->audio_url,
                    'cached' => true
                ]);
            }

            // Get video URL
            $videoUrl = $video->getVideoUrl();
            if (!$videoUrl) {
                return $this->errorResponse('Video file not found', 'VIDEO_FILE_NOT_FOUND', 404);
            }

            // Create temporary directory for processing
            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            $tempVideoPath = $tempDir . '/video_' . $id . '_' . time() . '.mp4';
            $tempAudioPath = $tempDir . '/audio_' . $id . '_' . time() . '.mp3';

            // Download video from S3/CloudFront using streaming to avoid memory issues
            set_time_limit(300); // 5 minutes for download

            $sourceHandle = @fopen($videoUrl, 'rb');
            if ($sourceHandle === false) {
                \Log::error("Failed to open video URL: $videoUrl");
                return $this->errorResponse('Failed to download video file', 'VIDEO_DOWNLOAD_FAILED', 500);
            }

            $destHandle = fopen($tempVideoPath, 'wb');
            if ($destHandle === false) {
                fclose($sourceHandle);
                return $this->errorResponse('Failed to create temporary file', 'TEMP_FILE_CREATE_FAILED', 500);
            }

            // Stream the file in chunks to avoid memory issues
            while (!feof($sourceHandle)) {
                $chunk = fread($sourceHandle, 8192); // 8KB chunks
                fwrite($destHandle, $chunk);
            }

            fclose($sourceHandle);
            fclose($destHandle);

            // Convert video to audio using FFMpeg
            set_time_limit(600); // 10 minutes for conversion

            try {
                $ffmpeg = \FFMpeg\FFMpeg::create([
                    'ffmpeg.binaries'  => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),
                    'ffprobe.binaries' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
                    'timeout'          => 3600,
                    'ffmpeg.threads'   => 12,
                ]);

                $videoObj = $ffmpeg->open($tempVideoPath);
                $format = new \FFMpeg\Format\Audio\Mp3();
                $format->setAudioCodec('libmp3lame');
                $format->setAudioKiloBitrate(192);

                $videoObj->save($format, $tempAudioPath);

            } catch (\Exception $e) {
                // Cleanup temp files
                @unlink($tempVideoPath);
                @unlink($tempAudioPath);

                \Log::error('FFMpeg conversion failed: ' . $e->getMessage());
                return $this->errorResponse('Failed to convert video to audio: ' . $e->getMessage(), 'CONVERSION_FAILED', 500);
            }

            // Upload audio to S3
            try {
                $s3Service = new \App\Services\Api\S3Service();
                $channelId = $video->channel_id;
                $audioFileName = $video->firebase_id . '.mp3';
                $s3Path = $channelId . '/audios/' . $audioFileName; // Changed from /audio/ to /audios/ to match Cloud Run

                $audioContent = file_get_contents($tempAudioPath);
                $audioUrl = $s3Service->uploadFile($audioContent, $s3Path, 'audio/mpeg');

                // Save audio_url to video for future downloads
                $video->audio_url = $audioUrl;
                $video->save();

                // Cleanup temp files
                @unlink($tempVideoPath);
                @unlink($tempAudioPath);

                return $this->successResponse([
                    'audioUrl' => $audioUrl,
                    'cached' => false
                ]);

            } catch (\Exception $e) {
                // Cleanup temp files
                @unlink($tempVideoPath);
                @unlink($tempAudioPath);

                \Log::error('S3 upload failed: ' . $e->getMessage());
                return $this->errorResponse('Failed to upload audio to storage', 'STORAGE_UPLOAD_FAILED', 500);
            }

        } catch (\Exception $e) {
            \Log::error('Audio download error: ' . $e->getMessage());
            return $this->errorResponse('Failed to process audio download: ' . $e->getMessage(), 'AUDIO_DOWNLOAD_FAILED', 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Methods for Video Review
    |--------------------------------------------------------------------------
    */

    /**
     * Get pending videos for admin review (includes channel data to avoid N+1)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingVideos(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        $status = $request->get('status', 'pending'); // pending, approved, rejected
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50); // Max 50 per page

        // Build query with eager loading to avoid N+1 queries
        $query = PlatformVideo::with(['channel.owner', 'category'])
            ->where('is_deleted', false);

        // Filter by approval status
        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        // Order by newest first
        $query->orderBy('created_at', 'desc');

        $videos = $query->paginate($perPage);

        $data = $videos->map(function ($video) {
            return [
                'id' => $video->id,
                'firebase_id' => $video->firebase_id,
                'title' => $video->title,
                'description' => $video->description,
                'thumbnail_url' => $video->getThumbnailUrl(),
                'video_url' => $video->getVideoUrl(),
                'duration' => $video->duration,
                'view_count' => $video->view_count,
                'like_count' => $video->like_count,
                'is_approved' => $video->is_approved,
                'is_public' => $video->is_public,
                'created_at' => $video->created_at ? $video->created_at->toIso8601String() : null,
                'channel' => $video->channel ? [
                    'id' => $video->channel->id,
                    'firebase_id' => $video->channel->firebase_id,
                    'channel_name' => $video->channel->channel_name,
                    'profile_image_url' => $video->channel->getProfileImageUrl(),
                    'subscriber_count' => $video->channel->subscriber_count,
                ] : null,
                'category' => $video->category ? [
                    'id' => $video->category->id,
                    'name' => $video->category->name,
                ] : null,
            ];
        });

        return $this->paginatedResponse($videos->setCollection($data), 'Videos retrieved successfully');
    }

    /**
     * Approve a video (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function approveVideo(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        // Find video by firebase_id or numeric id
        $video = PlatformVideo::where('firebase_id', $id)->first();
        if (!$video && is_numeric($id)) {
            $video = PlatformVideo::find($id);
        }

        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        $video->is_approved = true;
        $video->save();

        // Update Algolia index if video is also public
        if ($video->is_public) {
            try {
                $video->searchable();
            } catch (\Exception $e) {
                \Log::warning('Failed to update Algolia index for video ' . $video->id . ': ' . $e->getMessage());
            }
        }

        return $this->successResponse([
            'id' => $video->id,
            'firebase_id' => $video->firebase_id,
            'title' => $video->title,
            'is_approved' => $video->is_approved,
        ], 'Video approved successfully');
    }

    /**
     * Reject a video (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function rejectVideo(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        // Find video by firebase_id or numeric id
        $video = PlatformVideo::where('firebase_id', $id)->first();
        if (!$video && is_numeric($id)) {
            $video = PlatformVideo::find($id);
        }

        if (!$video) {
            return $this->notFoundResponse('Video not found');
        }

        $video->is_approved = false;
        $video->is_public = false; // Also mark as not public
        $video->save();

        // Remove from Algolia index
        try {
            $video->unsearchable();
        } catch (\Exception $e) {
            \Log::warning('Failed to remove video from Algolia index: ' . $e->getMessage());
        }

        return $this->successResponse([
            'id' => $video->id,
            'firebase_id' => $video->firebase_id,
            'title' => $video->title,
            'is_approved' => $video->is_approved,
        ], 'Video rejected successfully');
    }

    /*
    |--------------------------------------------------------------------------
    | Recommendation Endpoints
    |--------------------------------------------------------------------------
    */

    /**
     * Get personalized recommendations for user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function recommendations(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        $userId = $user ? $user->id : null;

        $limit = $request->get('limit', 20);
        $limit = min($limit, 50);
        $categoryId = $request->get('category_id', null);

        $recommendationService = app(RecommendationService::class);
        $videos = $recommendationService->getPersonalizedRecommendations($userId, $limit, $categoryId);

        $data = collect($videos)->map(function ($video) {
            return $this->formatVideoResponse(PlatformVideo::find($video['id']));
        });

        return $this->successResponse([
            'videos' => $data,
            'total' => count($data),
        ], 'Recommendations retrieved successfully');
    }

    /**
     * Get related videos for a specific video
     *
     * @param string $id
     * @return JsonResponse
     */
    public function related(string $id): JsonResponse
    {
        $recommendationService = app(RecommendationService::class);
        $relatedVideos = $recommendationService->getRelatedVideos($id, 10);

        $data = collect($relatedVideos)->map(function ($video) {
            return $this->formatVideoResponse(PlatformVideo::find($video['id']));
        });

        return $this->successResponse([
            'videos' => $data,
            'total' => count($data),
        ], 'Related videos retrieved successfully');
    }
}
