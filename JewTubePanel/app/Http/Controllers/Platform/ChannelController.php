<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformChannel;
use App\Models\PlatformVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ChannelController extends Controller
{
    public function show($id, Request $request)
    {
        $page = $request->get('page', 1);
        $perPage = 20;

        try {
            // Get channel from MySQL
            $channel = PlatformChannel::findOrFail($id);

            // Cache channel videos for 5 minutes
            $cacheKey = "channel:{$id}:videos:page:{$page}";
            $pageData = Cache::remember($cacheKey, 300, function () use ($id, $page, $perPage) {
                // Get channel videos with database-level query
                $paginatedVideos = PlatformVideo::query()
                    ->where('channel_id', $id)
                    ->where('is_public', true)
                    ->orderByDesc('created_at')
                    ->paginate($perPage, ['*'], 'page', $page);

                return [
                    'videos' => $paginatedVideos,
                    'total' => $paginatedVideos->total()
                ];
            });

            $paginatedVideos = $pageData['videos'];
            $paginatedVideos->appends($request->query());

            // For AJAX requests (infinite scroll)
            if ($request->ajax()) {
                $videos = $paginatedVideos;

                // Render video cards HTML
                $html = '';
                foreach ($videos as $video) {
                    $html .= view('platform.partials.video-card', compact('video'))->render();
                }

                return response()->json([
                    'html' => $html,
                    'hasMorePages' => $paginatedVideos->hasMorePages(),
                    'currentPage' => $paginatedVideos->currentPage(),
                    'lastPage' => $paginatedVideos->lastPage()
                ], 200, ['Content-Type' => 'application/json']);
            }

            return view('platform.channel', compact('channel', 'paginatedVideos'));

        } catch (\Exception $e) {
            \Log::error('Channel show error: ' . $e->getMessage());
            abort(404, 'Channel not found');
        }
    }
}