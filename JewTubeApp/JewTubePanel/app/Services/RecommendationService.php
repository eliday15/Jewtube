<?php

namespace App\Services;

use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\WatchHistory;
use App\Models\VideoLike;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Recommendation Service
 * Provides personalized video recommendations based on user behavior and video metrics
 */
class RecommendationService
{
    /**
     * Get personalized recommendations for a user
     *
     * @param int|null $userId
     * @param int $limit
     * @param string|null $categoryId
     * @return array
     */
    public function getPersonalizedRecommendations(?int $userId = null, int $limit = 20, ?string $categoryId = null): array
    {
        $cacheKey = "recommendations:user:{$userId}:category:{$categoryId}:limit:{$limit}";
        
        return Cache::remember($cacheKey, 900, function () use ($userId, $limit, $categoryId) {
            $query = PlatformVideo::with('channel')
                ->where('is_public', true)
                ->where('is_approved', true)
                ->where('is_deleted', false);

            // Filter by category if specified
            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            if ($userId) {
                // Get user's watch history and liked videos for personalization
                $watchedVideoIds = WatchHistory::where('user_id', $userId)
                    ->pluck('video_id')
                    ->toArray();

                $likedVideoIds = VideoLike::where('user_id', $userId)
                    ->pluck('video_id')
                    ->toArray();

                // Get categories user watches
                $userCategories = WatchHistory::where('user_id', $userId)
                    ->join('platform_videos', 'watch_history.video_id', '=', 'platform_videos.id')
                    ->select('platform_videos.category_id')
                    ->distinct()
                    ->pluck('category_id')
                    ->toArray();

                // Boost videos from categories user likes
                if (!empty($userCategories)) {
                    $query->whereIn('category_id', $userCategories);
                }

                // Exclude recently watched (keep fresh)
                if (count($watchedVideoIds) > 0) {
                    $query->whereNotIn('id', array_slice($watchedVideoIds, 0, 50));
                }
            }

            // Calculate weighted score and order by it
            $videos = $query->get()->map(function ($video) {
                $video->recommendation_score = $this->calculateScore($video);
                return $video;
            })->sortByDesc('recommendation_score')->take($limit)->values();

            return $videos->toArray();
        });
    }

    /**
     * Calculate recommendation score for a video
     * Uses weighted factors: views (30%), likes (25%), recency (20%), engagement (15%), quality (10%)
     *
     * @param PlatformVideo $video
     * @return float
     */
    private function calculateScore(PlatformVideo $video): float
    {
        $score = 0;

        // Factor 1: View Count (30% weight)
        // Normalize to 0-100 scale (log scale for fairness)
        $viewScore = $video->view_count > 0 ? min(100, log10($video->view_count + 1) * 20) : 0;
        $score += $viewScore * 0.30;

        // Factor 2: Like Ratio (25% weight)
        $totalLikes = ($video->like_count ?? 0) + ($video->dislike_count ?? 0);
        if ($totalLikes > 0) {
            $likeRatio = ($video->like_count ?? 0) / $totalLikes;
            $likeScore = $likeRatio * 100;
            $score += $likeScore * 0.25;
        }

        // Factor 3: Recency (20% weight)
        // Newer videos get higher score (decay over 30 days)
        $daysOld = $video->upload_time ? now()->diffInDays($video->upload_time) : 999;
        $recencyScore = max(0, 100 - ($daysOld * 3.33)); // 100 at day 0, 0 at day 30
        $score += $recencyScore * 0.20;

        // Factor 4: Engagement Rate (15% weight)
        // Comments + likes relative to views
        if ($video->view_count > 0) {
            $engagementCount = ($video->comment_count ?? 0) + ($video->like_count ?? 0);
            $engagementRate = min(1, $engagementCount / $video->view_count);
            $engagementScore = $engagementRate * 100;
            $score += $engagementScore * 0.15;
        }

        // Factor 5: Video Quality (10% weight)
        // Has description, good duration, approved
        $qualityScore = 0;
        if ($video->description && strlen($video->description) > 50) $qualityScore += 30;
        if ($video->duration_ms >= 60000 && $video->duration_ms <= 3600000) $qualityScore += 40; // 1-60 min
        if ($video->is_approved) $qualityScore += 30;
        $score += $qualityScore * 0.10;

        return round($score, 2);
    }

    /**
     * Get trending videos (time-decayed popularity)
     *
     * @param int $limit
     * @param int $daysWindow
     * @param string|null $categoryId
     * @return array
     */
    public function getTrendingVideos(int $limit = 20, int $daysWindow = 7, ?string $categoryId = null): array
    {
        $cacheKey = "trending:days:{$daysWindow}:category:{$categoryId}:limit:{$limit}";

        return Cache::remember($cacheKey, 900, function () use ($limit, $daysWindow, $categoryId) {
            $cutoffDate = now()->subDays($daysWindow);

            $query = PlatformVideo::with('channel')
                ->where('is_public', true)
                ->where('is_approved', true)
                ->where('is_deleted', false)
                ->where('upload_time', '>=', $cutoffDate);

            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            // Trending score: views in time window with recency boost
            $videos = $query->get()->map(function ($video) use ($cutoffDate) {
                $daysOld = now()->diffInDays($video->upload_time);
                $recencyMultiplier = max(0.1, 1 - ($daysOld / 30)); // Decays over 30 days
                $video->trending_score = ($video->view_count ?? 0) * $recencyMultiplier;
                return $video;
            })->sortByDesc('trending_score')->take($limit)->values();

            return $videos->toArray();
        });
    }

    /**
     * Get related videos based on similarity
     *
     * @param string $videoId
     * @param int $limit
     * @return array
     */
    public function getRelatedVideos(string $videoId, int $limit = 10): array
    {
        $cacheKey = "related:video:{$videoId}:limit:{$limit}";

        return Cache::remember($cacheKey, 1800, function () use ($videoId, $limit) {
            $video = PlatformVideo::find($videoId);

            if (!$video) {
                return [];
            }

            // Find similar videos based on:
            // 1. Same category (highest priority)
            // 2. Same channel (medium priority)
            // 3. Similar view count (low priority)

            $relatedVideos = PlatformVideo::with('channel')
                ->where('is_public', true)
                ->where('is_approved', true)
                ->where('is_deleted', false)
                ->where('id', '!=', $videoId)
                ->where(function ($query) use ($video) {
                    // Prioritize same category
                    if ($video->category_id) {
                        $query->where('category_id', $video->category_id);
                    }
                })
                ->orderByRaw('
                    CASE 
                        WHEN category_id = ? THEN 3
                        WHEN channel_id = ? THEN 2
                        ELSE 1
                    END DESC
                ', [$video->category_id, $video->channel_id])
                ->orderByDesc('view_count')
                ->limit($limit)
                ->get();

            return $relatedVideos->toArray();
        });
    }

    /**
     * Get recommended videos for channel page
     *
     * @param string $channelId
     * @param int $limit
     * @param string|null $excludeVideoId
     * @return array
     */
    public function getChannelRecommendations(string $channelId, int $limit = 10, ?string $excludeVideoId = null): array
    {
        $cacheKey = "channel_recommendations:{$channelId}:exclude:{$excludeVideoId}:limit:{$limit}";

        return Cache::remember($cacheKey, 1800, function () use ($channelId, $limit, $excludeVideoId) {
            $query = PlatformVideo::with('channel')
                ->where('channel_id', $channelId)
                ->where('is_public', true)
                ->where('is_approved', true)
                ->where('is_deleted', false);

            if ($excludeVideoId) {
                $query->where('id', '!=', $excludeVideoId);
            }

            $videos = $query->orderByDesc('view_count')
                ->limit($limit)
                ->get();

            return $videos->toArray();
        });
    }

    /**
     * Clear recommendation caches
     *
     * @param int|null $userId
     * @return void
     */
    public function clearCache(?int $userId = null): void
    {
        if ($userId) {
            Cache::forget("recommendations:user:{$userId}");
        } else {
            // Clear all recommendation caches
            Cache::tags(['recommendations', 'trending', 'related'])->flush();
        }
    }
}
