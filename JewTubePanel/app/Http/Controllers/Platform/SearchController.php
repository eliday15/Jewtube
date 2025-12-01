<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->get("q", "");
        $page = $request->get("page", 1);
        $perPage = 12;
        $categoryFilter = $request->get("category");
        $channelFilter = $request->get("channel");
        $audioOnly = $request->get("audio_only");

        $channels = collect();

        if (!empty($query)) {
            try {
                // Build Algolia search query with filters
                $searchQuery = PlatformVideo::search($query);

                // Apply filters
                if ($categoryFilter) {
                    $searchQuery->where("category_id", $categoryFilter);
                }
                if ($channelFilter) {
                    $searchQuery->where("channel_id", $channelFilter);
                }
                if ($audioOnly) {
                    $searchQuery->where("audio_only", true);
                }

                // Execute Algolia search with pagination
                $algoliaResults = $searchQuery->paginate(
                    $perPage,
                    "page",
                    $page,
                );

                // Get the video IDs from Algolia results
                $videoIds = $algoliaResults->pluck("id");

                // Fetch full models from database with relationships
                $videos = PlatformVideo::with("channel")
                    ->whereIn("id", $videoIds)
                    ->get()
                    ->keyBy("id");

                // Maintain Algolia result order
                $orderedVideos = collect();
                foreach ($videoIds as $id) {
                    if (isset($videos[$id])) {
                        $orderedVideos->push($videos[$id]);
                    }
                }

                // If Algolia returned results but MySQL didn't find them, fall back to database search
                if (
                    $algoliaResults->total() > 0 &&
                    $orderedVideos->count() === 0
                ) {
                    \Log::warning(
                        "Algolia returned results but MySQL found none - falling back to database search",
                    );
                    throw new \Exception(
                        "Algolia-MySQL mismatch - triggering fallback",
                    );
                }

                // Create paginator with ordered results
                $paginatedResults = new \Illuminate\Pagination\LengthAwarePaginator(
                    $orderedVideos,
                    $algoliaResults->total(),
                    $perPage,
                    $page,
                    ["path" => $request->url()],
                );

                $paginatedResults->appends($request->query());
            } catch (\Exception $e) {
                \Log::error("Algolia search error: " . $e->getMessage());

                // Fallback to database search if Algolia fails
                try {
                    $dbQuery = PlatformVideo::with("channel")
                        ->where("is_public", true)
                        ->where(function ($q) use ($query) {
                            $q->where("video_title", "LIKE", "%{$query}%")
                                ->orWhere("description", "LIKE", "%{$query}%")
                                ->orWhereHas("channel", function ($q) use (
                                    $query,
                                ) {
                                    $q->where(
                                        "channel_name",
                                        "LIKE",
                                        "%{$query}%",
                                    );
                                });
                        });

                    // Apply filters
                    if ($categoryFilter) {
                        $dbQuery->where("category_id", $categoryFilter);
                    }
                    if ($channelFilter) {
                        $dbQuery->where("channel_id", $channelFilter);
                    }
                    if ($audioOnly) {
                        $dbQuery->where("is_audio_only", true);
                    }

                    $paginatedResults = $dbQuery
                        ->orderByDesc("view_count")
                        ->paginate($perPage);
                    $paginatedResults->appends($request->query());
                } catch (\Exception $dbError) {
                    \Log::error(
                        "Database search fallback error: " .
                            $dbError->getMessage(),
                    );
                    $paginatedResults = new \Illuminate\Pagination\LengthAwarePaginator(
                        collect([]),
                        0,
                        $perPage,
                        $page,
                        ["path" => $request->url()],
                    );
                }
            }
        } else {
            $paginatedResults = new \Illuminate\Pagination\LengthAwarePaginator(
                collect([]),
                0,
                $perPage,
                $page,
                ["path" => $request->url()],
            );
        }

        // Check if it's an AJAX request for infinite scroll
        if ($request->ajax()) {
            return view("platform.partials.video-list", [
                "videos" => $paginatedResults,
                "channels" => $channels,
            ])->render();
        }

        return view("platform.search", [
            "query" => $query,
            "results" => $paginatedResults,
            "channels" => $channels,
        ]);
    }

    /**
     * Get autocomplete suggestions for search query
     * Returns JSON response with video and channel suggestions
     */
    public function suggestions(Request $request)
    {
        $query = $request->get("q", "");

        if (empty($query) || strlen($query) < 2) {
            return response()->json([
                "videos" => [],
                "channels" => [],
            ]);
        }

        try {
            // Search videos with Algolia (limit to 5 results)
            $videoResults = PlatformVideo::search($query)->take(5)->get();

            // If Algolia returns no results, fall back to database
            if ($videoResults->isEmpty()) {
                throw new \Exception(
                    "Algolia returned no results - using database fallback",
                );
            }

            // Load the channel relationship for all videos
            $videoResults->load("channel");

            $videos = $videoResults->map(function ($video) {
                return [
                    "id" => $video->id,
                    "title" => $video->video_title,
                    "channel_name" => $video->getChannelName(),
                    "thumbnail" => $video->getThumbNail(),
                    "views" => $video->getFormattedViews(),
                    "url" => route("platform.watch", $video->id),
                ];
            });

            // Search channels with Algolia (limit to 3 results)
            $channelResults = PlatformChannel::search($query)->take(3)->get();

            $channels = $channelResults->map(function ($channel) {
                return [
                    "id" => $channel->id,
                    "name" => $channel->channel_name,
                    "avatar" => $channel->getProfileImageUrl(),
                    "subscribers" => number_format(
                        $channel->getSubscriberCount(),
                    ),
                    "url" => route("platform.channel", $channel->id),
                ];
            });

            return response()->json([
                "videos" => $videos,
                "channels" => $channels,
            ]);
        } catch (\Exception $e) {
            \Log::error("Suggestions error: " . $e->getMessage());

            // Fallback to database search
            $videos = PlatformVideo::with("channel")
                ->where("is_public", true)
                ->where("video_title", "LIKE", "%{$query}%")
                ->orderByDesc("view_count")
                ->limit(5)
                ->get()
                ->map(function ($video) {
                    return [
                        "id" => $video->id,
                        "title" => $video->video_title,
                        "channel_name" => $video->getChannelName(),
                        "thumbnail" => $video->getThumbNail(),
                        "views" => $video->getFormattedViews(),
                        "url" => route("platform.watch", $video->id),
                    ];
                });

            $channels = PlatformChannel::where("status", "approved")
                ->where("channel_name", "LIKE", "%{$query}%")
                ->orderByDesc("subscriber_count")
                ->limit(3)
                ->get()
                ->map(function ($channel) {
                    return [
                        "id" => $channel->id,
                        "name" => $channel->channel_name,
                        "avatar" => $channel->getProfileImageUrl(),
                        "subscribers" => number_format(
                            $channel->getSubscriberCount(),
                        ),
                        "url" => route("platform.channel", $channel->id),
                    ];
                });

            return response()->json([
                "videos" => $videos,
                "channels" => $channels,
            ]);
        }
    }
}
