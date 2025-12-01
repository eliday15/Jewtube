<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\PlatformUser;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SubscriptionController extends Controller
{
    /**
     * Show subscriptions page with videos from subscribed channels
     */
    public function index(Request $request)
    {
        try {
            // Check if user is authenticated
            if (!Auth::guard('platform')->check()) {
                $videos = collect();
                $channels = collect();
                return view('platform.subscriptions', compact('videos', 'channels'));
            }

            $user = Auth::guard('platform')->user();
            $userId = $user->id;
            $page = $request->get('page', 1);
            $perPage = 20;

            // Get subscribed channel IDs from MySQL subscriptions table
            $subscribedChannelIds = Subscription::where('user_id', $userId)
                ->pluck('channel_id')
                ->toArray();

            if (empty($subscribedChannelIds)) {
                $videos = collect();
                $channels = collect();
                $subscribedChannels = collect();

                if ($request->ajax()) {
                    return view('platform.partials.video-list', compact('videos', 'channels'))->render();
                }

                return view('platform.subscriptions', compact('videos', 'channels', 'subscribedChannels'));
            }

            // Cache subscription feed for 3 minutes per user
            $cacheKey = "subscriptions:user:{$userId}:page:{$page}";
            $pageData = Cache::remember($cacheKey, 180, function () use ($subscribedChannelIds, $perPage) {
                // Get videos from subscribed channels with eager loading
                $videos = PlatformVideo::with('channel')
                    ->whereIn('channel_id', $subscribedChannelIds)
                    ->where('is_public', true)
                    ->orderByDesc('created_at')
                    ->paginate($perPage);

                return $videos;
            });

            $videos = $pageData;
            $videos->appends($request->query());

            // Get subscribed channels
            $subscribedChannels = PlatformChannel::whereIn('id', $subscribedChannelIds)->get();
            $channels = $subscribedChannels->keyBy('id');

            if ($request->ajax()) {
                return view('platform.partials.video-list', compact('videos', 'channels'))->render();
            }

            return view('platform.subscriptions', compact('videos', 'channels', 'subscribedChannels'));

        } catch (\Exception $e) {
            \Log::error('Subscriptions page error: ' . $e->getMessage());

            $videos = collect();
            $channels = collect();
            $subscribedChannels = collect();

            return view('platform.subscriptions', compact('videos', 'channels', 'subscribedChannels'));
        }
    }

    /**
     * Subscribe to a channel
     */
    public function subscribe($channelId)
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Please login'], 401);
        }

        try {
            $user = Auth::guard('platform')->user();
            $userId = $user->id;

            // Check if channel exists
            $channel = PlatformChannel::findOrFail($channelId);

            // Check if already subscribed
            $existing = Subscription::where('user_id', $userId)
                ->where('channel_id', $channelId)
                ->first();

            if ($existing) {
                return response()->json(['success' => false, 'message' => 'Already subscribed']);
            }

            // Create subscription
            Subscription::create([
                'user_id' => $userId,
                'channel_id' => $channelId
            ]);

            // Don't update subscriber_count column - let getSubscriberCount() method handle display
            // This preserves the fake_subscribers + real count + boosting logic
            $subscriberCount = $channel->getSubscriberCount();

            // Invalidate subscription feed cache
            Cache::forget("subscriptions:user:{$userId}:page:1");
            for ($page = 2; $page <= 10; $page++) {
                Cache::forget("subscriptions:user:{$userId}:page:{$page}");
            }

            return response()->json([
                'success' => true,
                'message' => 'Subscribed successfully',
                'subscriberCount' => $subscriberCount
            ]);

        } catch (\Exception $e) {
            \Log::error('Subscribe error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to subscribe: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unsubscribe from a channel
     */
    public function unsubscribe($channelId)
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Please login'], 401);
        }

        try {
            $user = Auth::guard('platform')->user();
            $userId = $user->id;

            // Check if channel exists
            $channel = PlatformChannel::findOrFail($channelId);

            // Delete subscription
            $deleted = Subscription::where('user_id', $userId)
                ->where('channel_id', $channelId)
                ->delete();

            if (!$deleted) {
                return response()->json(['success' => false, 'message' => 'Not subscribed']);
            }

            // Don't update subscriber_count column - let getSubscriberCount() method handle display
            // This preserves the fake_subscribers + real count + boosting logic
            $subscriberCount = $channel->getSubscriberCount();

            // Invalidate subscription feed cache
            Cache::forget("subscriptions:user:{$userId}:page:1");
            for ($page = 2; $page <= 10; $page++) {
                Cache::forget("subscriptions:user:{$userId}:page:{$page}");
            }

            return response()->json([
                'success' => true,
                'message' => 'Unsubscribed successfully',
                'subscriberCount' => $subscriberCount
            ]);

        } catch (\Exception $e) {
            \Log::error('Unsubscribe error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to unsubscribe: ' . $e->getMessage()
            ], 500);
        }
    }
}