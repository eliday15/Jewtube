<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformAd;
use App\Models\PlatformAdStatistic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Ad API Controller for Flutter mobile app
 * Handles ad retrieval, statistics tracking, and admin management
 */
class AdController extends BaseApiController
{
    /**
     * Get all active ads (for home carousel and ad screens)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        $ads = PlatformAd::active()
            ->scheduled()
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = $ads->map(function ($ad) {
            return $this->formatAdResponse($ad);
        });

        return $this->paginatedResponse($ads->setCollection($data), 'Ads retrieved successfully');
    }

    /**
     * Get carousel ads (for home screen swiper)
     * Returns active ads ordered by impressions (least shown first for fair rotation)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function carousel(Request $request): JsonResponse
    {
        $limit = $request->get('limit', 10);
        $limit = min($limit, 20); // Max 20 ads in carousel

        $ads = PlatformAd::active()
            ->scheduled()
            ->orderBy('impression_count', 'asc') // Fair rotation: show least-seen first
            ->orderByDesc('created_at') // Then by newest
            ->limit($limit)
            ->get();

        $data = $ads->map(function ($ad) {
            return $this->formatAdResponse($ad);
        });

        return $this->successResponse([
            'ads' => $data,
            'total' => $data->count(),
        ], 'Carousel ads retrieved successfully');
    }

    /**
     * Get video ads only
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function videos(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        $ads = PlatformAd::active()
            ->scheduled()
            ->videos()
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = $ads->map(function ($ad) {
            return $this->formatAdResponse($ad);
        });

        return $this->paginatedResponse($ads->setCollection($data), 'Video ads retrieved successfully');
    }

    /**
     * Get image ads only
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function images(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        $ads = PlatformAd::active()
            ->scheduled()
            ->images()
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = $ads->map(function ($ad) {
            return $this->formatAdResponse($ad);
        });

        return $this->paginatedResponse($ads->setCollection($data), 'Image ads retrieved successfully');
    }

    /**
     * Get ads by type (whatsapp, instagram, jewtube, browser)
     *
     * @param Request $request
     * @param string $type
     * @return JsonResponse
     */
    public function byType(Request $request, string $type): JsonResponse
    {
        $validTypes = ['whatsapp', 'instagram', 'jewtube', 'browser'];

        if (!in_array($type, $validTypes)) {
            return $this->errorResponse('Invalid ad type', 'INVALID_TYPE', 400);
        }

        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        $ads = PlatformAd::active()
            ->scheduled()
            ->byType($type)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = $ads->map(function ($ad) {
            return $this->formatAdResponse($ad);
        });

        return $this->paginatedResponse($ads->setCollection($data), 'Ads retrieved successfully');
    }

    /**
     * Get single ad details
     *
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        // Try firebase_id first, then numeric id
        $ad = PlatformAd::where('firebase_id', $id)->first();

        if (!$ad && is_numeric($id)) {
            $ad = PlatformAd::find($id);
        }

        if (!$ad) {
            return $this->notFoundResponse('Ad not found');
        }

        return $this->successResponse([
            'ad' => $this->formatAdResponse($ad, true), // Include full details
        ], 'Ad retrieved successfully');
    }

    /**
     * Record ad impression
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function recordImpression(Request $request, string $id): JsonResponse
    {
        // Try firebase_id first, then numeric id
        $ad = PlatformAd::where('firebase_id', $id)->first();

        if (!$ad && is_numeric($id)) {
            $ad = PlatformAd::find($id);
        }

        if (!$ad) {
            return $this->notFoundResponse('Ad not found');
        }

        $user = $this->getAuthUser();
        $userId = $user ? $user->id : null;

        $ad->recordImpression(
            $userId,
            $request->header('User-Agent'),
            $request->ip()
        );

        return $this->successResponse([
            'impression_count' => $ad->fresh()->impression_count,
        ], 'Impression recorded');
    }

    /**
     * Record ad click
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function recordClick(Request $request, string $id): JsonResponse
    {
        // Try firebase_id first, then numeric id
        $ad = PlatformAd::where('firebase_id', $id)->first();

        if (!$ad && is_numeric($id)) {
            $ad = PlatformAd::find($id);
        }

        if (!$ad) {
            return $this->notFoundResponse('Ad not found');
        }

        $user = $this->getAuthUser();
        $userId = $user ? $user->id : null;

        $ad->recordClick(
            $userId,
            $request->header('User-Agent'),
            $request->ip()
        );

        return $this->successResponse([
            'click_count' => $ad->fresh()->click_count,
            'click_through_rate' => $ad->fresh()->click_through_rate,
        ], 'Click recorded');
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Methods for Ad Management
    |--------------------------------------------------------------------------
    */

    /**
     * Get all ads for admin (with filtering and sorting)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAllAds(Request $request): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // TODO: Add admin permission check
        // if (!$user->is_admin) {
        //     return $this->forbiddenResponse('Admin access required');
        // }

        $filter = $request->get('filter', 'all'); // all, image, video
        $sortBy = $request->get('sort_by', 'created_at'); // created_at, impressions, clicks
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 50);

        $query = PlatformAd::query();

        // Apply filter
        if ($filter === 'image') {
            $query->where('is_video', false);
        } elseif ($filter === 'video') {
            $query->where('is_video', true);
        }

        // Apply sorting
        switch ($sortBy) {
            case 'impressions':
                $query->orderByDesc('impression_count');
                break;
            case 'clicks':
                $query->orderByDesc('click_count');
                break;
            case 'ctr':
                $query->orderByDesc('click_through_rate');
                break;
            case 'created_at':
            default:
                $query->orderByDesc('created_at');
                break;
        }

        $ads = $query->paginate($perPage);

        $data = $ads->map(function ($ad) {
            return $this->formatAdResponse($ad, true);
        });

        return $this->paginatedResponse($ads->setCollection($data), 'Ads retrieved successfully');
    }

    /**
     * Create new ad (admin only)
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
            'title' => 'required|string|max:255',
            'image_url' => 'nullable|string|max:512',
            'video_url' => 'nullable|string|max:512',
            'is_video' => 'required|boolean',
            'link_url' => 'nullable|string|max:512',
            'ad_type' => 'required|in:whatsapp,instagram,jewtube,browser',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Create ad
        $ad = PlatformAd::create([
            'firebase_id' => Str::random(20), // Generate unique ID
            'title' => $request->title,
            'image_url' => $request->image_url,
            'video_url' => $request->video_url,
            'is_video' => $request->is_video,
            'link_url' => $request->link_url,
            'ad_type' => $request->ad_type,
            'created_by' => $user->id,
            'is_active' => $request->get('is_active', true),
            'is_approved' => true, // Auto-approve for now
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return $this->successResponse([
            'ad' => $this->formatAdResponse($ad, true),
        ], 'Ad created successfully');
    }

    /**
     * Update ad (admin only)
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

        // Find ad
        $ad = PlatformAd::where('firebase_id', $id)->first();
        if (!$ad && is_numeric($id)) {
            $ad = PlatformAd::find($id);
        }

        if (!$ad) {
            return $this->notFoundResponse('Ad not found');
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|string|max:255',
            'image_url' => 'nullable|string|max:512',
            'video_url' => 'nullable|string|max:512',
            'is_video' => 'sometimes|boolean',
            'link_url' => 'nullable|string|max:512',
            'ad_type' => 'sometimes|in:whatsapp,instagram,jewtube,browser',
            'is_active' => 'sometimes|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        // Update ad
        $ad->update($request->only([
            'title',
            'image_url',
            'video_url',
            'is_video',
            'link_url',
            'ad_type',
            'is_active',
            'start_date',
            'end_date',
        ]));

        return $this->successResponse([
            'ad' => $this->formatAdResponse($ad, true),
        ], 'Ad updated successfully');
    }

    /**
     * Delete ad (admin only)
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

        // Find ad
        $ad = PlatformAd::where('firebase_id', $id)->first();
        if (!$ad && is_numeric($id)) {
            $ad = PlatformAd::find($id);
        }

        if (!$ad) {
            return $this->notFoundResponse('Ad not found');
        }

        // Soft delete
        $ad->delete();

        return $this->successResponse([
            'ad_id' => $id,
        ], 'Ad deleted successfully');
    }

    /**
     * Get ad analytics (admin only)
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function analytics(Request $request, string $id): JsonResponse
    {
        $user = $this->getAuthUser();
        if (!$user) {
            return $this->unauthorizedResponse('Authentication required');
        }

        // Find ad
        $ad = PlatformAd::where('firebase_id', $id)->first();
        if (!$ad && is_numeric($id)) {
            $ad = PlatformAd::find($id);
        }

        if (!$ad) {
            return $this->notFoundResponse('Ad not found');
        }

        $days = $request->get('days', 7); // Last 7 days by default

        // Get statistics for date range
        $stats = PlatformAdStatistic::where('ad_id', $ad->id)
            ->whereBetween('event_time', [now()->subDays($days), now()])
            ->get();

        $impressionsByDay = $stats->where('event_type', 'impression')
            ->groupBy(fn($s) => $s->event_time->format('Y-m-d'))
            ->map(fn($group) => $group->count());

        $clicksByDay = $stats->where('event_type', 'click')
            ->groupBy(fn($s) => $s->event_time->format('Y-m-d'))
            ->map(fn($group) => $group->count());

        return $this->successResponse([
            'ad' => $this->formatAdResponse($ad, true),
            'total_impressions' => $ad->impression_count,
            'total_clicks' => $ad->click_count,
            'click_through_rate' => $ad->click_through_rate,
            'impressions_by_day' => $impressionsByDay,
            'clicks_by_day' => $clicksByDay,
            'date_range_days' => $days,
        ], 'Analytics retrieved successfully');
    }

    /**
     * Format ad for response
     *
     * @param PlatformAd $ad
     * @param bool $includeStatistics
     * @return array
     */
    private function formatAdResponse(PlatformAd $ad, bool $includeStatistics = false): array
    {
        $data = [
            'id' => $ad->id,
            'firebase_id' => $ad->firebase_id,
            'title' => $ad->title,
            'image_url' => $ad->image_url,
            'video_url' => $ad->video_url,
            'is_video' => $ad->is_video,
            'link_url' => $ad->link_url,
            'ad_type' => $ad->ad_type,
            'is_active' => $ad->is_active,
            'created_at' => $ad->created_at?->toIso8601String(),
        ];

        if ($includeStatistics) {
            $data['impression_count'] = $ad->impression_count;
            $data['click_count'] = $ad->click_count;
            $data['click_through_rate'] = $ad->click_through_rate;
            $data['start_date'] = $ad->start_date?->toIso8601String();
            $data['end_date'] = $ad->end_date?->toIso8601String();
        }

        return $data;
    }
}
