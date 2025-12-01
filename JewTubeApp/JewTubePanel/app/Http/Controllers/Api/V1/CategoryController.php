<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Category;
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
        // Categories are stored in Firebase-style collection
        // Get all categories (they don't have pagination typically)
        $categories = Category::all();

        $data = $categories->map(function ($category) {
            return $this->formatCategoryResponse($category);
        });

        return $this->successResponse($data, 'Categories retrieved successfully');
    }

    /**
     * Get category by ID
     *
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        $category = Category::find($id);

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
     * @param string $id
     * @return JsonResponse
     */
    public function videos(Request $request, string $id): JsonResponse
    {
        $category = Category::find($id);

        if (!$category) {
            return $this->notFoundResponse('Category not found');
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        // Get the category's Firebase ID to query videos
        $categoryId = $category->firebase_id ?? $category->id;

        $videos = PlatformVideo::with('channel')
            ->where('category_id', $categoryId)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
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
     * @param Category $category
     * @return array
     */
    private function formatCategoryResponse(Category $category): array
    {
        // Get video count for this category
        $categoryId = $category->firebase_id ?? $category->id;
        $videoCount = PlatformVideo::where('category_id', $categoryId)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->count();

        return [
            'id' => $category->id,
            'firebase_id' => $category->firebase_id ?? $category->id,
            'name' => $category->name,
            'video_count' => $videoCount,
        ];
    }

    /**
     * Format category for detail response
     *
     * @param Category $category
     * @return array
     */
    private function formatCategoryDetailResponse(Category $category): array
    {
        $categoryId = $category->firebase_id ?? $category->id;
        $videoCount = PlatformVideo::where('category_id', $categoryId)
            ->where('is_public', true)
            ->where('is_approved', true)
            ->where('is_deleted', false)
            ->count();

        return [
            'id' => $category->id,
            'firebase_id' => $category->firebase_id ?? $category->id,
            'name' => $category->name,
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
