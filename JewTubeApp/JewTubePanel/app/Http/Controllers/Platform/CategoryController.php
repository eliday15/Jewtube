<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PlatformCategory;
use App\Models\PlatformVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function show($id, Request $request)
    {
        try {
            // First, try to find MySQL category by ID
            $mysqlCategory = PlatformCategory::find($id);

            if (!$mysqlCategory) {
                // If not found by ID, try to find by Firebase ID
                $mysqlCategory = PlatformCategory::where('firebase_id', $id)->first();
            }

            if (!$mysqlCategory) {
                abort(404, 'Category not found');
            }

            // Use MySQL category ID for querying videos
            $mysqlCategoryId = $mysqlCategory->id;

            // Get category metadata from Firebase (for display name, etc.)
            $category = Category::find($mysqlCategory->firebase_id ?? $id);

            // If Firebase category not found, use MySQL category data
            if (!$category) {
                $category = $mysqlCategory;
            }

            // Cache complete category page data for 5 minutes (300 seconds)
            $page = $request->get('page', 1);
            $perPage = 12;
            $cacheKey = "category:{$mysqlCategoryId}:videos:page:{$page}";

            $paginatedVideos = Cache::remember($cacheKey, 300, function () use ($mysqlCategoryId, $page, $perPage) {
                // Query videos from MySQL with eager loading
                return PlatformVideo::with('channel')
                    ->where('is_public', true)
                    ->where('category_id', $mysqlCategoryId)
                    ->orderByDesc('created_at')
                    ->paginate($perPage, ['*'], 'page', $page);
            });

            // Check if it's an AJAX request for infinite scroll
            if ($request->ajax()) {
                return view('platform.partials.video-list', compact('paginatedVideos'))->render();
            }

            return view('platform.category', compact('category', 'paginatedVideos'));

        } catch (\Exception $e) {
            \Log::error('Category show error: ' . $e->getMessage());
            abort(404, 'Category not found');
        }
    }
}