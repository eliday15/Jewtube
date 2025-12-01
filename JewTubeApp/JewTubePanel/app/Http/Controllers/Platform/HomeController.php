<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\Category;
use App\Models\PlatformCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->get('page', 1);
        $perPage = 12;
        $categoryFilter = $request->get('category');

        try {
            // Fetch videos from MySQL with eager loading (NO CACHE for random order)
            // Note: Category is Firebase model, so we don't eager load it
            $query = PlatformVideo::with('channel')
                ->where('is_public', true);

            // Filter by category if requested
            if ($categoryFilter) {
                // Convert Firebase category ID to MySQL ID if needed
                $mysqlCategoryId = $this->getCategoryId($categoryFilter);
                if ($mysqlCategoryId) {
                    $query->where('category_id', $mysqlCategoryId);
                }
            }

            // Random ordering - changes on every page load for variety
            $query->inRandomOrder();

            // Get paginated results (much more efficient than fetching all then slicing)
            $videos = $query->paginate($perPage, ['*'], 'page', $page);
            $videos->appends($request->query());

            // Channels are already loaded via relationships
            $channels = collect();

        } catch (\Exception $e) {
            \Log::error('MySQL fetch error: ' . $e->getMessage());

            $videos = new \Illuminate\Pagination\LengthAwarePaginator(
                collect([]),
                0,
                $perPage,
                $page,
                ['path' => $request->url()]
            );
            $channels = collect();
        }

        // Get categories from MySQL
        try {
            $categories = Cache::remember('platform:categories', 3600, function() {
                return PlatformCategory::enabled()
                    ->orderBy('name')
                    ->get();
            });
        } catch (\Exception $e) {
            \Log::error('Categories fetch error: ' . $e->getMessage());
            $categories = collect([]);
        }

        $selectedCategory = null;
        if ($categoryFilter) {
            // Convert Firebase ID to MySQL ID if needed
            $mysqlCategoryId = $this->getCategoryId($categoryFilter);
            if ($mysqlCategoryId) {
                $selectedCategory = PlatformCategory::find($mysqlCategoryId);
            }
        }

        // AJAX response for infinite scroll
        if ($request->ajax()) {
            return view('platform.partials.video-list', compact('videos', 'channels'))->render();
        }

        return view('platform.home', compact('videos', 'channels', 'categories', 'selectedCategory'));
    }

    public function trending(Request $request)
    {
        $page = $request->get('page', 1);
        $perPage = 12;

        try {
            // Fetch trending videos (most viewed) with eager loading
            $videos = PlatformVideo::with('channel')
                ->where('is_public', true)
                ->orderByDesc('view_count') // Sort by views in MySQL
                ->paginate($perPage);

            $videos->appends($request->query());

            // Channels are already loaded via relationships
            $channels = collect();

            $categories = PlatformCategory::enabled()->orderBy('name')->get();

        } catch (\Exception $e) {
            \Log::error('Trending fetch error: ' . $e->getMessage());

            $videos = new \Illuminate\Pagination\LengthAwarePaginator(
                collect([]),
                0,
                $perPage,
                $page,
                ['path' => $request->url()]
            );
            $channels = collect();
            $categories = collect();
        }

        if ($request->ajax()) {
            return view('platform.partials.video-list', compact('videos', 'channels'))->render();
        }

        return view('platform.trending', compact('videos', 'channels', 'categories'));
    }

    public function recentChannels(Request $request)
    {
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('perPage', 20);
        $search = $request->input('search');

        // Cache key based on search
        $cacheKey = 'platform_recent_channels_search_' . md5($search ?? '');

        // Cache for 15 minutes
        $data = Cache::remember($cacheKey, 900, function () use ($search) {
            $query = PlatformChannel::query();

            // Apply search filter at database level
            if ($search) {
                $query->where('channel_name', 'LIKE', "%{$search}%");
            }

            // Sort by most recent upload time
            $query->orderByDesc('recent_upload_time')
                  ->orderByDesc('created_at');

            return $query->get();
        });

        // Manual pagination (since we cached all results)
        $total = $data->count();
        $items = $data->slice(($page - 1) * $perPage, $perPage);

        $channels = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url()]
        );

        $channels->appends(['search' => $search, 'perPage' => $perPage]);

        // AJAX response
        if ($request->ajax()) {
            return view('platform.partials.channel-list', compact('channels'))->render();
        }

        $categories = Cache::remember('platform:categories', 3600, function() {
            return Category::orderBy('name')->values();
        });

        return view('platform.recent-channels', compact('channels', 'search', 'perPage', 'categories'));
    }

    public function recentVideos(Request $request)
    {
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('perPage', 20);
        $search = $request->input('search');

        // Cache key based on search
        $cacheKey = 'platform_recent_videos_search_' . md5($search ?? '');

        // Cache for 15 minutes
        $data = Cache::remember($cacheKey, 900, function () use ($search) {
            $query = PlatformVideo::with('channel')
                ->where('is_public', true)
                ->whereNotNull('video_title');

            // Apply search filter at database level
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('video_title', 'LIKE', "%{$search}%")
                      ->orWhereHas('channel', function($q) use ($search) {
                          $q->where('channel_name', 'LIKE', "%{$search}%");
                      });
                });
            }

            // Sort by upload time (most recent first) and limit to 500
            return $query->orderByDesc('created_at')
                         ->limit(500)
                         ->get();
        });

        // Manual pagination
        $total = $data->count();
        $items = $data->slice(($page - 1) * $perPage, $perPage);

        $videos = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url()]
        );

        $videos->appends(['search' => $search, 'perPage' => $perPage]);

        // Channels are already loaded via relationships
        $channels = collect();

        // AJAX response
        if ($request->ajax()) {
            return view('platform.partials.video-list', compact('videos', 'channels'))->render();
        }

        $categories = Cache::remember('platform:categories', 3600, function() {
            return Category::orderBy('name')->values();
        });

        return view('platform.recent-videos', compact('videos', 'channels', 'search', 'perPage', 'categories'));
    }

    /**
     * Convert category ID (Firebase or MySQL) to MySQL category ID
     *
     * @param string|int $categoryId
     * @return int|null MySQL category ID or null if not found
     */
    private function getCategoryId($categoryId)
    {
        // If it's already a numeric MySQL ID, check if it exists
        if (is_numeric($categoryId)) {
            $category = PlatformCategory::find($categoryId);
            return $category ? $category->id : null;
        }

        // Otherwise, it's a Firebase ID - lookup by firebase_id column
        $category = PlatformCategory::where('firebase_id', $categoryId)->first();
        return $category ? $category->id : null;
    }
}