<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TrendingController extends Controller
{
    /**
     * Calculate trending score for a video based on multiple factors
     *
     * Algorithm factors:
     * 1. View velocity (views per hour since upload)
     * 2. Recency boost (newer videos get priority)
     * 3. Absolute view count (raw popularity)
     * 4. Time decay (older videos lose score over time)
     *
     * @param PlatformVideo $video
     * @param string $period
     * @param Carbon $now
     * @return float
     */
    private function calculateTrendingScore($video, $period, $now)
    {
        $views = $video->view_count ?? 0;
        $uploadTime = $video->created_at ? Carbon::parse($video->created_at) : null;

        if (!$uploadTime) {
            return 0;
        }

        // Calculate hours since upload
        $hoursSinceUpload = max(1, $now->diffInHours($uploadTime));

        // 1. View velocity (views per hour) - Primary trending indicator
        // This ensures videos gaining views quickly rank higher
        $viewVelocity = $views / $hoursSinceUpload;

        // 2. Recency boost - Newer videos get exponential boost
        // Videos uploaded in the last 24 hours get significant boost
        // Gradually decreases for older content
        $recencyBoost = 1.0;
        if ($hoursSinceUpload <= 24) {
            // Very fresh content (0-24 hours): 3x boost
            $recencyBoost = 3.0;
        } elseif ($hoursSinceUpload <= 48) {
            // Recent content (24-48 hours): 2x boost
            $recencyBoost = 2.0;
        } elseif ($hoursSinceUpload <= 168) {
            // This week (up to 7 days): 1.5x boost
            $recencyBoost = 1.5;
        }

        // 3. Time decay factor - Exponential decay for older content
        // Ensures old videos don't dominate trending forever
        $decayRate = 0.99; // 1% decay per hour
        $timeDecay = pow($decayRate, $hoursSinceUpload);

        // 4. Base view weight - Logarithmic to prevent viral videos from dominating completely
        // This balances between small trending videos and mega-viral ones
        $viewWeight = log10($views + 1) * 1000; // +1 to handle log(0), *1000 to scale up

        // 5. Period-specific adjustments
        $periodMultiplier = 1.0;
        switch ($period) {
            case 'today':
                // Today: Heavily favor view velocity and recency
                $periodMultiplier = 2.0;
                break;
            case 'week':
                // This week: Balanced between velocity and total views
                $periodMultiplier = 1.5;
                break;
            case 'month':
                // This month: More weight on total views
                $periodMultiplier = 1.2;
                break;
            case 'all':
                // All time: Focus on total views with some velocity consideration
                $periodMultiplier = 1.0;
                break;
        }

        // Final trending score calculation
        // Formula: (View Velocity × Recency Boost × Time Decay) + (View Weight × Period Multiplier)
        // This balances:
        // - Fast-growing new videos (velocity + recency)
        // - Popular established videos (view weight)
        // - Time-appropriate content (period multiplier + decay)
        $trendingScore = ($viewVelocity * $recencyBoost * $timeDecay) + ($viewWeight * $periodMultiplier);

        return $trendingScore;
    }

    public function index(Request $request)
    {
        $period = $request->get('period', 'all');
        $page = $request->get('page', 1);
        $perPage = 20;

        // Cache key includes period and page
        $cacheKey = "trending:period:{$period}:page:{$page}";

        try {
            // Cache trending results for 5 minutes
            $result = Cache::remember($cacheKey, 300, function() use ($period, $page, $perPage) {
                // Build MySQL query with date filtering at database level
                $query = PlatformVideo::with('channel')
                    ->where('is_public', true);

                // Create timestamp once for all calculations
                $now = Carbon::now();

                // Filter by period at database level
                switch ($period) {
                    case 'today':
                        $query->whereDate('created_at', $now->toDateString());
                        break;

                    case 'week':
                        $query->where('created_at', '>=', $now->copy()->subWeek());
                        break;

                    case 'month':
                        $query->where('created_at', '>=', $now->copy()->subMonth());
                        break;

                    case 'all':
                    default:
                        // No date filter for 'all'
                        break;
                }

                // Fetch videos from database (only filtered set, not all videos)
                $videos = $query->get();

                // Calculate trending score for each video in PHP
                // (This is the complex algorithm that can't be done purely in SQL)
                $trendingVideos = $videos->sortByDesc(function ($video) use ($period, $now) {
                    return $this->calculateTrendingScore($video, $period, $now);
                });

                // Manual pagination
                $total = $trendingVideos->count();
                $paginatedVideos = $trendingVideos->slice(($page - 1) * $perPage, $perPage);

                return [
                    'videos' => $paginatedVideos,
                    'total' => $total
                ];
            });

            // Create paginator from cached result
            $paginatedVideos = new \Illuminate\Pagination\LengthAwarePaginator(
                $result['videos'],
                $result['total'],
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            return view('platform.trending', [
                'videos' => $paginatedVideos,
                'period' => $period
            ]);

        } catch (\Exception $e) {
            \Log::error('Trending page error: ' . $e->getMessage());

            // Return empty page on error
            $paginatedVideos = new \Illuminate\Pagination\LengthAwarePaginator(
                collect([]),
                0,
                20,
                1,
                ['path' => $request->url()]
            );

            return view('platform.trending', [
                'videos' => $paginatedVideos,
                'period' => $period
            ]);
        }
    }
}
