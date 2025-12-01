<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformChannel;
use App\Models\PlatformVideo;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

/**
 * Channel API Controller for Flutter mobile app
 * Handles all channel-related operations
 */
class ChannelController extends BaseApiController
{
    /**
     * Get channel by ID
     *
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        $userId = $user ? $user->id : 0;

        // Cache channel detail for 10 minutes
        $cacheKey = "channel_show_{$id}_user_{$userId}";
        $cacheTTL = 600;

        if (\Cache::has($cacheKey)) {
            return \Cache::get($cacheKey);
        }

        // Try firebase_id first (what Flutter sends), then fall back to id for backward compatibility
        $channel = PlatformChannel::select([
            "id",
            "firebase_id",
            "channel_name",
            "profile_url",
            "banner_url",
            "description",
            "subscriber_count",
            "fake_subscribers",
            "video_count",
            "status",
            "created_at",
        ])
            ->where("firebase_id", $id)
            ->where("status", "approved")
            ->first();

        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::select([
                "id",
                "firebase_id",
                "channel_name",
                "profile_url",
                "banner_url",
                "description",
                "subscriber_count",
                "fake_subscribers",
                "video_count",
                "status",
                "created_at",
            ])
                ->where("id", $id)
                ->where("status", "approved")
                ->first();
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        $isSubscribed = false;
        if ($user) {
            $isSubscribed = Subscription::where("user_id", $user->id)
                ->where("channel_id", $channel->id)
                ->exists();
        }

        $response = $this->successResponse(
            $this->formatChannelDetailResponse($channel, $isSubscribed),
            "Channel retrieved successfully",
        );

        \Cache::put($cacheKey, $response, $cacheTTL);

        return $response;
    }

    /**
     * Get channel videos (paginated)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function videos(Request $request, string $id): JsonResponse
    {
        $perPage = $request->get("per_page", 20);
        $perPage = min($perPage, 50);
        $page = $request->get("page", 1);

        // Cache channel videos for 5 minutes
        $cacheKey = "channel_videos_{$id}_page_{$page}_per_{$perPage}";
        $cacheTTL = 300;

        if (\Cache::has($cacheKey)) {
            return \Cache::get($cacheKey);
        }

        // Try firebase_id first (what Flutter sends), then fall back to id for backward compatibility
        $channel = PlatformChannel::where("firebase_id", $id)->first();

        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::find($id);
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        $videos = PlatformVideo::with(
            "channel:id,firebase_id,channel_name,profile_url,subscriber_count,fake_subscribers",
        )
            ->select([
                "id",
                "firebase_id",
                "video_title",
                "description",
                "video_url",
                "audio_url",
                "thumbnail_url",
                "duration_ms",
                "view_count",
                "like_count",
                "comment_count",
                "is_audio_only",
                "is_mp4",
                "language",
                "upload_time",
                "channel_id",
            ])
            ->where("channel_id", $channel->id)
            ->where("is_public", true)
            ->where("is_approved", true)
            ->where("is_deleted", false)
            ->where("has_valid_file", true)
            ->orderByDesc("upload_time")
            ->paginate($perPage);

        $data = $videos->map(function ($video) {
            return $this->formatVideoResponse($video);
        });

        $response = $this->paginatedResponse(
            $videos->setCollection($data),
            "Channel videos retrieved successfully",
        );
        \Cache::put($cacheKey, $response, $cacheTTL);

        return $response;
    }

    /**
     * Subscribe/unsubscribe to a channel
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function toggleSubscription(
        Request $request,
        string $id,
    ): JsonResponse {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // Try firebase_id first (what Flutter sends), then fall back to id for backward compatibility
        $channel = PlatformChannel::where("firebase_id", $id)->first();

        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::find($id);
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        $subscription = Subscription::where("user_id", $user->id)
            ->where("channel_id", $channel->id)
            ->first();

        if ($subscription) {
            // Unsubscribe
            $subscription->delete();
            $channel->decrement("subscriber_count");
            $isSubscribed = false;
        } else {
            // Subscribe
            Subscription::create([
                "user_id" => $user->id,
                "channel_id" => $channel->id,
            ]);
            $channel->increment("subscriber_count");
            $isSubscribed = true;
        }

        return $this->successResponse(
            [
                "is_subscribed" => $isSubscribed,
                "subscriber_count" => $channel->getSubscriberCount(),
            ],
            $isSubscribed
                ? "Subscribed to channel"
                : "Unsubscribed from channel",
        );
    }

    /**
     * Get user's own channels (channels they own)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function myChannels(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();

        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        $channels = PlatformChannel::where("owner_id", $user->id)
            ->where("status", "approved")
            ->orderByDesc("created_at")
            ->get();

        $data = $channels->map(function ($channel) {
            return $this->formatChannelDetailResponse($channel, false);
        });

        return $this->successResponse(
            $data,
            "User channels retrieved successfully",
        );
    }

    /**
     * Get user's subscribed channels
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function subscriptions(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();

        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        $perPage = $request->get("per_page", 20);
        $perPage = min($perPage, 50);

        $subscriptions = Subscription::where("user_id", $user->id)
            ->with("channel")
            ->orderByDesc("created_at")
            ->paginate($perPage);

        // Filter out any null channels (orphaned subscriptions) and format response
        $channels = $subscriptions
            ->filter(function ($sub) {
                return $sub->channel !== null;
            })
            ->map(function ($sub) {
                return $this->formatChannelResponse($sub->channel, true);
            });

        return $this->paginatedResponse(
            $subscriptions->setCollection($channels),
            "Subscriptions retrieved successfully",
        );
    }

    /**
     * Search channels
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get("q", "");
        $perPage = $request->get("per_page", 20);
        $perPage = min($perPage, 50);

        if (empty($query)) {
            return $this->errorResponse(
                "Search query is required",
                "MISSING_QUERY",
                400,
            );
        }

        try {
            // Try Algolia search first
            $channels = PlatformChannel::search($query)->paginate($perPage);

            if ($channels->isEmpty()) {
                throw new \Exception("Algolia empty - using fallback");
            }
        } catch (\Exception $e) {
            // Fallback to database search
            $channels = PlatformChannel::where("status", "approved")
                ->where("channel_name", "LIKE", "%{$query}%")
                ->orderByDesc("subscriber_count")
                ->paginate($perPage);
        }

        $user = $this->getAuthUser();
        $data = $channels->map(function ($channel) use ($user) {
            $isSubscribed = false;
            if ($user) {
                $isSubscribed = Subscription::where("user_id", $user->id)
                    ->where("channel_id", $channel->id)
                    ->exists();
            }
            return $this->formatChannelResponse($channel, $isSubscribed);
        });

        return $this->paginatedResponse(
            $channels->setCollection($data),
            "Search results retrieved successfully",
        );
    }

    /**
     * Get all approved channels
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get("per_page", 20);
        $perPage = min($perPage, 50);
        $page = $request->get("page", 1);

        $user = $this->getAuthUser();
        $userId = $user ? $user->id : 0;

        // Cache channels list for 10 minutes (per user for subscription status)
        $cacheKey = "channels_index_page_{$page}_per_{$perPage}_user_{$userId}";
        $cacheTTL = 600;

        if (\Cache::has($cacheKey)) {
            return \Cache::get($cacheKey);
        }

        $channels = PlatformChannel::select([
            "id",
            "firebase_id",
            "channel_name",
            "profile_url",
            "banner_url",
            "description",
            "subscriber_count",
            "fake_subscribers",
            "video_count",
            "status",
        ])
            ->where("status", "approved")
            ->orderByDesc("subscriber_count")
            ->paginate($perPage);

        // Batch load subscriptions to avoid N+1 queries
        $subscribedChannelIds = [];
        if ($user) {
            $channelIds = $channels->pluck("id")->toArray();
            $subscribedChannelIds = Subscription::where("user_id", $user->id)
                ->whereIn("channel_id", $channelIds)
                ->pluck("channel_id")
                ->toArray();
        }

        $data = $channels->map(function ($channel) use ($subscribedChannelIds) {
            $isSubscribed = in_array($channel->id, $subscribedChannelIds);
            return $this->formatChannelResponse($channel, $isSubscribed);
        });

        $response = $this->paginatedResponse(
            $channels->setCollection($data),
            "Channels retrieved successfully",
        );
        \Cache::put($cacheKey, $response, $cacheTTL);

        return $response;
    }

    /**
     * Get subscription feed (videos from subscribed channels)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function subscriptionFeed(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        $perPage = $request->get("per_page", 20);
        $perPage = min($perPage, 50);

        // Get user's subscribed channel IDs
        $subscribedChannelIds = Subscription::where(
            "user_id",
            $user->id,
        )->pluck("channel_id");

        if ($subscribedChannelIds->isEmpty()) {
            return $this->paginatedResponse(
                new \Illuminate\Pagination\LengthAwarePaginator(
                    [],
                    0,
                    $perPage,
                ),
                "No subscriptions yet",
            );
        }

        // Get videos from subscribed channels
        $videos = PlatformVideo::with("channel")
            ->whereIn("channel_id", $subscribedChannelIds)
            ->where("is_public", true)
            ->where("is_approved", true)
            ->where("is_deleted", false)
            ->where("has_valid_file", true)
            ->orderByDesc("upload_time")
            ->paginate($perPage);

        $data = $videos->map(function ($video) {
            return $this->formatVideoResponse($video);
        });

        return $this->paginatedResponse(
            $videos->setCollection($data),
            "Subscription feed retrieved successfully",
        );
    }

    /**
     * Create a new channel (requires authentication)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        // Increase execution time for S3 upload (2 minutes)
        set_time_limit(120);

        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            "channel_name" => "required|string|min:3|max:50",
            "description" => "nullable|string|max:500",
            "avatar" => "nullable|file|mimes:jpg,jpeg,png,heic,heif|max:5120", // 5MB max, including iOS formats
            "banner" => "nullable|file|mimes:jpg,jpeg,png,heic,heif|max:10240", // 10MB max
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse(
                $validator->errors()->toArray(),
            );
        }

        try {
            // Generate channel ID
            $channelId = \Illuminate\Support\Str::uuid()->toString();

            // Upload avatar if provided
            $avatarUrl = null;
            if ($request->hasFile("avatar")) {
                $s3Service = app(\App\Services\Api\S3Service::class);
                $avatarFile = $request->file("avatar");
                $avatarPath = "{$channelId}/avatar.png";
                $avatarUrl = $s3Service->uploadFile(
                    $avatarFile,
                    $avatarPath,
                    "image/png",
                );
            }

            // Upload banner if provided
            $bannerUrl = null;
            if ($request->hasFile("banner")) {
                $s3Service = app(\App\Services\Api\S3Service::class);
                $bannerFile = $request->file("banner");
                $bannerPath = "{$channelId}/banner.png";
                $bannerUrl = $s3Service->uploadFile(
                    $bannerFile,
                    $bannerPath,
                    "image/png",
                );
            }

            // Create channel
            $channel = PlatformChannel::create([
                "firebase_id" => $channelId,
                "owner_id" => $user->id, // MySQL user ID (foreign key)
                "channel_name" => $request->channel_name,
                "description" => $request->description ?? "",
                "profile_url" => $avatarUrl,
                "banner_url" => $bannerUrl,
                "subscriber_count" => 0,
                "video_count" => 0,
                "status" => "pending", // Requires admin approval
            ]);

            return $this->successResponse(
                $this->formatChannelDetailResponse($channel, false),
                "Channel created successfully. Pending admin approval.",
                201,
            );
        } catch (\Exception $e) {
            \Log::error("Channel creation failed: " . $e->getMessage());
            return $this->errorResponse(
                "Channel creation failed: " . $e->getMessage(),
                "CREATE_FAILED",
                500,
            );
        }
    }

    /**
     * Update channel (owner only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // Try firebase_id first (what Flutter sends), then fall back to id for backward compatibility
        $channel = PlatformChannel::where("firebase_id", $id)->first();

        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::find($id);
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        // Check ownership
        if ($channel->user_id !== $user->id) {
            return $this->forbiddenResponse(
                "You can only update your own channel",
            );
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            "channel_name" => "sometimes|string|min:3|max:50",
            "description" => "sometimes|string|max:500",
            "avatar" => "sometimes|image|mimes:jpg,jpeg,png|max:5120",
            "banner" => "sometimes|image|mimes:jpg,jpeg,png|max:10240",
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse(
                $validator->errors()->toArray(),
            );
        }

        try {
            // Update text fields
            if ($request->has("channel_name")) {
                $channel->channel_name = $request->channel_name;
            }
            if ($request->has("description")) {
                $channel->description = $request->description;
            }

            // Upload new avatar if provided
            if ($request->hasFile("avatar")) {
                $s3Service = app(\App\Services\Api\S3Service::class);
                $avatarFile = $request->file("avatar");
                $avatarPath = "{$channel->id}/avatar.png";

                // Delete old avatar if exists
                if ($channel->profile_url) {
                    $s3Service->deleteFile($avatarPath);
                }

                $avatarUrl = $s3Service->uploadFile(
                    $avatarFile,
                    $avatarPath,
                    "image/png",
                );
                $channel->profile_url = $avatarUrl;
            }

            // Upload new banner if provided
            if ($request->hasFile("banner")) {
                $s3Service = app(\App\Services\Api\S3Service::class);
                $bannerFile = $request->file("banner");
                $bannerPath = "{$channel->id}/banner.png";

                // Delete old banner if exists
                if ($channel->banner_url) {
                    $s3Service->deleteFile($bannerPath);
                }

                $bannerUrl = $s3Service->uploadFile(
                    $bannerFile,
                    $bannerPath,
                    "image/png",
                );
                $channel->banner_url = $bannerUrl;
            }

            $channel->save();

            // Update Algolia index if approved
            try {
                if ($channel->status === "approved") {
                    $channel->searchable();
                }
            } catch (\Exception $e) {
                \Log::error("Algolia update failed: " . $e->getMessage());
            }

            return $this->successResponse(
                $this->formatChannelDetailResponse($channel, false),
                "Channel updated successfully",
            );
        } catch (\Exception $e) {
            \Log::error("Channel update failed: " . $e->getMessage());
            return $this->errorResponse(
                "Channel update failed: " . $e->getMessage(),
                "UPDATE_FAILED",
                500,
            );
        }
    }

    /**
     * Delete channel (owner only)
     * Soft deletes the channel and removes from S3 and Algolia
     *
     * @param string $id
     * @return JsonResponse
     */
    public function destroy(string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // Try firebase_id first (what Flutter sends), then fall back to id for backward compatibility
        $channel = PlatformChannel::where("firebase_id", $id)->first();

        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::find($id);
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        // Check ownership
        if ($channel->user_id !== $user->id) {
            return $this->forbiddenResponse(
                "You can only delete your own channel",
            );
        }

        try {
            // Soft delete the channel
            $channel->delete();

            // Remove from Algolia
            try {
                $channel->unsearchable();
            } catch (\Exception $e) {
                \Log::error("Algolia removal failed: " . $e->getMessage());
            }

            // Delete from S3 (async - don't block response if it fails)
            try {
                $s3Service = app(\App\Services\Api\S3Service::class);

                // Delete avatar
                if ($channel->profile_url) {
                    $avatarPath = "{$channel->id}/avatar.png";
                    $s3Service->deleteFile($avatarPath);
                }

                // Delete banner
                if ($channel->banner_url) {
                    $bannerPath = "{$channel->id}/banner.png";
                    $s3Service->deleteFile($bannerPath);
                }
            } catch (\Exception $e) {
                \Log::error(
                    "S3 deletion failed (non-blocking): " . $e->getMessage(),
                );
            }

            // Delete all subscriptions to this channel
            Subscription::where("channel_id", $channel->id)->delete();

            // Note: Videos are not automatically deleted - they remain in the system
            // This is intentional to preserve video data even if channel is deleted

            return $this->successResponse(
                ["channel_id" => $id],
                "Channel deleted successfully",
            );
        } catch (\Exception $e) {
            \Log::error("Channel deletion failed: " . $e->getMessage());
            return $this->errorResponse(
                "Channel deletion failed: " . $e->getMessage(),
                "DELETE_FAILED",
                500,
            );
        }
    }

    /**
     * Format channel for list response
     *
     * @param PlatformChannel $channel
     * @param bool $isSubscribed
     * @return array
     */
    private function formatChannelResponse(
        PlatformChannel $channel,
        bool $isSubscribed = false,
    ): array {
        return [
            "id" => $channel->id,
            "firebase_id" => $channel->firebase_id,
            "name" => $channel->channel_name,
            "description" => $channel->description,
            "avatar_url" => $channel->getProfileImageUrl(),
            "subscriber_count" => $channel->getSubscriberCount(),
            "video_count" => $channel
                ->videos()
                ->where("is_public", true)
                ->count(),
            "is_subscribed" => $isSubscribed,
        ];
    }

    /**
     * Format channel for detail response
     *
     * @param PlatformChannel $channel
     * @param bool $isSubscribed
     * @return array
     */
    private function formatChannelDetailResponse(
        PlatformChannel $channel,
        bool $isSubscribed = false,
    ): array {
        return [
            "id" => $channel->id,
            "firebase_id" => $channel->firebase_id,
            "name" => $channel->channel_name,
            "description" => $channel->description,
            "avatar_url" => $channel->getProfileImageUrl(),
            "subscriber_count" => $channel->getSubscriberCount(),
            "fake_subscribers" => $channel->fake_subscribers ?? 0,
            "video_count" => $channel
                ->videos()
                ->where("is_public", true)
                ->count(),
            "status" => $channel->status,
            "is_subscribed" => $isSubscribed,
            "created_at" => $channel->created_at?->toIso8601String(),
        ];
    }

    /**
     * Format video for response (same as VideoController)
     *
     * @param PlatformVideo $video
     * @return array
     */
    private function formatVideoResponse(PlatformVideo $video): array
    {
        return [
            "id" => $video->id,
            "firebase_id" => $video->firebase_id,
            "title" => $video->video_title,
            "description" => $video->description,
            "video_url" => $video->getVideoUrl(),
            "audio_url" => $video->audio_url,
            "thumbnail_url" => $video->getThumbNail(),
            "duration_ms" => $video->duration_ms,
            "duration_seconds" => $video->duration_ms
                ? $video->duration_ms / 1000
                : 0,
            "formatted_duration" => $video->getFormattedDuration(),
            "view_count" => $video->getViews(),
            "formatted_views" => $video->getFormattedViews(),
            "like_count" => $video->like_count ?? 0,
            "comment_count" => $video->comment_count ?? 0,
            "is_audio_only" => $video->is_audio_only,
            "is_mp4" => $video->is_mp4 ?? true,
            "language" => $video->language ?? "English",
            "upload_time" => $video->upload_time?->toIso8601String(),
            "channel" => [
                "id" => $video->channel->id,
                "firebase_id" => $video->channel->firebase_id,
                "name" => $video->channel->channel_name,
                "avatar_url" => $video->channel->getProfileImageUrl(),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Methods for Channel Review
    |--------------------------------------------------------------------------
    */

    /**
     * Get channels by status for admin review (includes owner data)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingChannels(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        $status = $request->get("status", "pending"); // pending, approved, rejected
        $search = $request->get("search", "");
        $perPage = $request->get("per_page", 20);
        $perPage = min($perPage, 50); // Max 50 per page

        // Build query with eager loading
        $query = PlatformChannel::with(["owner", "videos"])->where(
            "status",
            $status,
        );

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

        // Order by newest first
        $query->orderBy("created_at", "desc");

        $channels = $query->paginate($perPage);

        $data = $channels->map(function ($channel) {
            return [
                "id" => $channel->id,
                "firebase_id" => $channel->firebase_id,
                "channel_name" => $channel->channel_name,
                "description" => $channel->description,
                "profile_image_url" => $channel->getProfileImageUrl(),
                "subscriber_count" => $channel->subscriber_count,
                "video_count" => $channel->videos->count(),
                "status" => $channel->status,
                "rejection_reasons" => $channel->rejection_reasons,
                "created_at" => $channel->created_at
                    ? $channel->created_at->toIso8601String()
                    : null,
                "owner" => $channel->owner
                    ? [
                        "id" => $channel->owner->id,
                        "firebase_id" => $channel->owner->firebase_id,
                        "display_name" => $channel->owner->display_name,
                        "email" => $channel->owner->email,
                    ]
                    : null,
            ];
        });

        return $this->paginatedResponse(
            $channels->setCollection($data),
            "Channels retrieved successfully",
        );
    }

    /**
     * Approve a channel (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function approveChannel(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        // Find channel by firebase_id or numeric id
        $channel = PlatformChannel::where("firebase_id", $id)->first();
        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::find($id);
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        $channel->status = "approved";
        $channel->approved_at = now();
        $channel->rejection_reasons = null;
        $channel->save();

        // Update Algolia index
        try {
            $channel->searchable();
        } catch (\Exception $e) {
            \Log::warning(
                "Failed to update Algolia index for channel " .
                    $channel->id .
                    ": " .
                    $e->getMessage(),
            );
        }

        return $this->successResponse(
            [
                "id" => $channel->id,
                "firebase_id" => $channel->firebase_id,
                "channel_name" => $channel->channel_name,
                "status" => $channel->status,
            ],
            "Channel approved successfully",
        );
    }

    /**
     * Reject a channel (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function rejectChannel(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        $validator = Validator::make($request->all(), [
            "reasons" => "required|array|min:1",
            "reasons.*" => "string",
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse(
                $validator->errors()->toArray(),
            );
        }

        // Find channel by firebase_id or numeric id
        $channel = PlatformChannel::where("firebase_id", $id)->first();
        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::find($id);
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        $channel->status = "rejected";
        $channel->rejection_reasons = $request->input("reasons");
        $channel->approved_at = null;
        $channel->save();

        // Remove from Algolia index
        try {
            $channel->unsearchable();
        } catch (\Exception $e) {
            \Log::warning(
                "Failed to remove channel from Algolia index: " .
                    $e->getMessage(),
            );
        }

        return $this->successResponse(
            [
                "id" => $channel->id,
                "firebase_id" => $channel->firebase_id,
                "channel_name" => $channel->channel_name,
                "status" => $channel->status,
                "rejection_reasons" => $channel->rejection_reasons,
            ],
            "Channel rejected successfully",
        );
    }

    /**
     * Delete a channel permanently (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function deleteChannel(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse("Authentication required");
        }

        // TODO: Add admin permission check in production
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        // Find channel by firebase_id or numeric id
        $channel = PlatformChannel::where("firebase_id", $id)->first();
        if (!$channel && is_numeric($id)) {
            $channel = PlatformChannel::find($id);
        }

        if (!$channel) {
            return $this->notFoundResponse("Channel not found");
        }

        $channelName = $channel->channel_name;

        // Delete associated videos first
        $channel->videos()->delete();

        // Delete the channel
        $channel->delete();

        // Remove from Algolia index
        try {
            $channel->unsearchable();
        } catch (\Exception $e) {
            \Log::warning(
                "Failed to remove channel from Algolia index: " .
                    $e->getMessage(),
            );
        }

        return $this->successResponse(
            [],
            "Channel '{$channelName}' and all its videos deleted successfully",
        );
    }
}
