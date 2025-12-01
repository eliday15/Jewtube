<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformCategory;
use App\Models\PlatformVideo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Category API Controller for Flutter mobile app
 * Handles all category-related operations
 */
class CategoryController extends BaseApiController
{
    /**
     * Get all categories
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Cache categories for 5 minutes (they rarely change)
        $cacheKey = 'categories_index';
        $cacheTTL = 300;

        if (\Cache::has($cacheKey)) {
            return \Cache::get($cacheKey);
        }

        // Use MySQL PlatformCategory for better performance
        $categories = PlatformCategory::where('enabled', true)->get();

        // Batch load video counts to avoid N+1 queries
        $categoryIds = $categories->pluck('id')->toArray();
        $videoCounts = PlatformVideo::selectRaw('category_id, COUNT(*) as count')
            ->whereIn('category_id', $categoryIds)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->where('has_valid_file', true)
            ->groupBy('category_id')
            ->pluck('count', 'category_id')
            ->toArray();

        $data = $categories->map(function ($category) use ($videoCounts) {
            return [
                'id' => $category->id,
                'firebase_id' => $category->firebase_id ?? $category->id,
                'name' => $category->name,
                'image_url' => $category->getImageUrl(),
                'video_count' => $videoCounts[$category->id] ?? 0,
            ];
        });

        $response = $this->successResponse($data, 'Categories retrieved successfully');
        \Cache::put($cacheKey, $response, $cacheTTL);

        return $response;
    }

    /**
     * Get category by ID
     *
     * @param string $id - Can be firebase_id (string) or MySQL id (numeric)
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        // Try to find by firebase_id first (Flutter sends this), then by MySQL id
        $category = PlatformCategory::where('firebase_id', $id)->first();

        if (!$category && is_numeric($id)) {
            $category = PlatformCategory::find($id);
        }

        if (!$category) {
            return $this->notFoundResponse('Category not found');
        }

        return $this->successResponse(
            $this->formatCategoryDetailResponse($category),
            'Category retrieved successfully'
        );
    }

    /**
     * Get videos by category
     *
     * @param Request $request
     * @param string $id - Can be firebase_id (string) or MySQL id (numeric)
     * @return JsonResponse
     */
    public function videos(Request $request, string $id): JsonResponse
    {
        // Try to find by firebase_id first (Flutter sends this), then by MySQL id
        $category = PlatformCategory::where('firebase_id', $id)->first();

        if (!$category && is_numeric($id)) {
            $category = PlatformCategory::find($id);
        }

        if (!$category) {
            return $this->notFoundResponse('Category not found');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        // Use the MySQL id to query videos (category_id is a foreign key to categories.id)
        $videos = PlatformVideo::with('channel')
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

        return $this->paginatedResponse($videos->setCollection($data), 'Category videos retrieved successfully');
    }

    /**
     * Format category for list response
     *
     * @param PlatformCategory|Category $category
     * @return array
     */
    private function formatCategoryResponse($category): array
    {
        // Get video count for this category using MySQL category_id
        $categoryId = $category->id;
        $videoCount = PlatformVideo::where('category_id', $categoryId)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->where('has_valid_file', true)
            ->count();

        return [
            'id' => $category->id,
            'firebase_id' => $category->firebase_id ?? $category->id,
            'name' => $category->name,
            'image_url' => $category->getImageUrl(),
            'video_count' => $videoCount,
        ];
    }

    /**
     * Format category for detail response
     *
     * @param PlatformCategory $category
     * @return array
     */
    private function formatCategoryDetailResponse(PlatformCategory $category): array
    {
        // Use MySQL id to count videos (category_id is a foreign key)
        $videoCount = PlatformVideo::where('category_id', $category->id)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->where('has_valid_file', true)
            ->count();

        return [
            'id' => $category->id,
            'firebase_id' => $category->firebase_id ?? $category->id,
            'name' => $category->name,
            'image_url' => $category->getImageUrl(),
            'video_count' => $videoCount,
            'created_at' => $category->created_at?->toIso8601String(),
        ];
    }

    /**
     * Format video for response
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
            'thumbnail_url' => $video->getThumbNail(),
            'duration_ms' => $video->duration_ms,
            'formatted_duration' => $video->getFormattedDuration(),
            'view_count' => $video->getViews(),
            'formatted_views' => $video->getFormattedViews(),
            'like_count' => $video->like_count ?? 0,
            'comment_count' => $video->comment_count ?? 0,
            'is_audio_only' => $video->is_audio_only,
            'upload_time' => $video->upload_time?->toIso8601String(),
            'channel' => [
                'id' => $video->channel->id,
                'firebase_id' => $video->channel->firebase_id,
                'name' => $video->channel->channel_name,
                'avatar_url' => $video->channel->getProfileImageUrl(),
            ],
        ];
    }
}
