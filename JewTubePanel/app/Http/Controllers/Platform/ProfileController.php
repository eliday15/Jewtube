<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformChannel;
use App\Models\PlatformVideo;
use App\Services\Api\S3Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    protected $s3Service;

    public function __construct(S3Service $s3Service)
    {
        $this->middleware("auth:platform");
        $this->s3Service = $s3Service;
    }

    /**
     * Show user profile dashboard
     */
    public function index()
    {
        try {
            $user = Auth::guard("platform")->user();

            // Get user's channels from MySQL
            $userChannels = PlatformChannel::where(
                "owner_id",
                $user->id,
            )->get();
            $channelIds = $userChannels->pluck("id");

            // Get stats using MySQL queries
            $videoCount = PlatformVideo::whereIn(
                "channel_id",
                $channelIds,
            )->count();
            $totalViews =
                PlatformVideo::whereIn("channel_id", $channelIds)->sum(
                    "view_count",
                ) ?? 0;

            // Calculate total subscribers (real + fake)
            $subscriberCount = $userChannels->sum(function ($channel) {
                return ($channel->subscriber_count ?? 0) +
                    ($channel->fake_subscribers ?? 0);
            });

            // Get recent videos (last 6) with eager loading
            $recentVideos = PlatformVideo::with("channel")
                ->whereIn("channel_id", $channelIds)
                ->orderByDesc("created_at")
                ->limit(6)
                ->get();

            return view("platform.profile.index", [
                "user" => $user,
                "videoCount" => $videoCount,
                "totalViews" => $totalViews,
                "subscriberCount" => $subscriberCount,
                "recentVideos" => $recentVideos,
            ]);
        } catch (\Exception $e) {
            \Log::error("Profile index error: " . $e->getMessage());

            return view("platform.profile.index", [
                "user" => Auth::guard("platform")->user(),
                "videoCount" => 0,
                "totalViews" => 0,
                "subscriberCount" => 0,
                "recentVideos" => collect([]),
            ]);
        }
    }

    /**
     * Show edit profile form
     */
    public function edit()
    {
        $user = Auth::guard("platform")->user();

        return view("platform.profile.edit", [
            "user" => $user,
        ]);
    }

    /**
     * Update user profile
     */
    public function update(Request $request)
    {
        try {
            $validated = $request->validate([
                "displayName" => "required|string|max:100",
                "firstName" => "nullable|string|max:50",
                "lastName" => "nullable|string|max:50",
                "bio" => "nullable|string|max:500",
                "language" => "nullable|in:en,es,he",
                "email_notifications" => "nullable|boolean",
                "subscribe_notifications" => "nullable|boolean",
                "comment_notifications" => "nullable|boolean",
                "show_subscriptions" => "nullable|boolean",
                "show_watch_history" => "nullable|boolean",
                "profile_picture" =>
                    "nullable|image|mimes:jpg,jpeg,png|max:2048",
            ]);

            $user = Auth::guard("platform")->user();

            // Upload profile picture if provided
            if ($request->hasFile("profile_picture")) {
                $file = $request->file("profile_picture");
                $path = "users/{$user->id}/profile.png";

                $photoURL = $this->s3Service->uploadFile(
                    $file,
                    $path,
                    "image/png",
                );

                if ($photoURL) {
                    $user->photoURL = $photoURL;
                }
            }

            // Update user fields
            $user->displayName = $validated["displayName"];
            $user->firstName = $validated["firstName"] ?? null;
            $user->lastName = $validated["lastName"] ?? null;
            $user->bio = $validated["bio"] ?? null;
            $user->language = $validated["language"] ?? "en";
            $user->emailNotifications = $request->has("email_notifications");
            $user->subscribeNotifications = $request->has(
                "subscribe_notifications",
            );
            $user->commentNotifications = $request->has(
                "comment_notifications",
            );
            $user->showSubscriptions = $request->has("show_subscriptions");
            $user->showWatchHistory = $request->has("show_watch_history");

            // Save to Firestore
            $user->save();

            return redirect()
                ->route("platform.profile.edit")
                ->with("success", "Profile updated successfully!");
        } catch (\Exception $e) {
            \Log::error("Profile update error: " . $e->getMessage());

            return back()->withErrors([
                "error" => "Failed to update profile: " . $e->getMessage(),
            ]);
        }
    }

    /**
     * Delete user account
     */
    public function delete()
    {
        try {
            $user = Auth::guard("platform")->user();

            // Get user's channels from MySQL
            $userChannels = PlatformChannel::where(
                "owner_id",
                $user->id,
            )->get();
            $channelIds = $userChannels->pluck("id");

            // Delete all videos from channels (MySQL will handle via foreign keys or manual deletion)
            PlatformVideo::whereIn("channel_id", $channelIds)->delete();

            // Delete channels
            PlatformChannel::whereIn("id", $channelIds)->delete();

            // Delete user (from Firebase)
            $user->delete();

            // Logout
            Auth::guard("platform")->logout();

            return redirect()
                ->route("platform.home")
                ->with("success", "Your account has been deleted.");
        } catch (\Exception $e) {
            \Log::error("Account deletion error: " . $e->getMessage());

            return back()->withErrors([
                "error" => "Failed to delete account: " . $e->getMessage(),
            ]);
        }
    }

    /**
     * Show user's videos
     */
    public function videos()
    {
        try {
            $user = Auth::guard("platform")->user();

            // Get user's channel IDs from MySQL
            $channelIds = PlatformChannel::where("owner_id", $user->id)->pluck(
                "id",
            );

            // Query videos with Eloquent pagination
            $paginatedVideos = PlatformVideo::with("channel")
                ->whereIn("channel_id", $channelIds)
                ->orderByDesc("created_at")
                ->paginate(20);

            return view("platform.profile.videos", [
                "videos" => $paginatedVideos,
            ]);
        } catch (\Exception $e) {
            \Log::error("My videos error: " . $e->getMessage());

            return view("platform.profile.videos", [
                "videos" => new \Illuminate\Pagination\LengthAwarePaginator(
                    collect([]),
                    0,
                    20,
                    1,
                    ["path" => route("platform.profile.videos")],
                ),
            ]);
        }
    }

    /**
     * Delete a video
     */
    public function deleteVideo($id)
    {
        try {
            $user = Auth::guard("platform")->user();
            $video = PlatformVideo::with("channel")->findOrFail($id);

            // Verify user owns the video
            if (!$video->channel || $video->channel->owner_id !== $user->id) {
                return back()->withErrors([
                    "error" =>
                        "You do not have permission to delete this video",
                ]);
            }

            // Delete video
            $video->delete();

            // Update channel video count
            $video->channel->decrement("video_count");

            return back()->with("success", "Video deleted successfully");
        } catch (\Exception $e) {
            \Log::error("Video deletion error: " . $e->getMessage());

            return back()->withErrors([
                "error" => "Failed to delete video: " . $e->getMessage(),
            ]);
        }
    }

    /**
     * Show channel management
     */
    public function channel()
    {
        try {
            $user = Auth::guard("platform")->user();

            // Get user's first channel from MySQL (users typically have one main channel)
            $channel = PlatformChannel::where("owner_id", $user->id)->first();

            return view("platform.profile.channel", [
                "channel" => $channel,
            ]);
        } catch (\Exception $e) {
            \Log::error("Channel management error: " . $e->getMessage());

            return view("platform.profile.channel", [
                "channel" => null,
            ]);
        }
    }

    /**
     * Create new channel
     */
    public function createChannel(Request $request)
    {
        try {
            $validated = $request->validate([
                "channelName" =>
                    "required|string|max:100|unique:platform_channels,channel_name",
                "description" => "nullable|string|max:1000",
                "agree_terms" => "required|accepted",
            ]);

            $user = Auth::guard("platform")->user();

            // Generate Firebase-style ID for compatibility
            $firebaseId = Str::random(20);

            // Create channel in MySQL
            $channel = PlatformChannel::create([
                "firebase_id" => $firebaseId,
                "owner_id" => $user->id,
                "channel_name" => $validated["channelName"],
                "description" => $validated["description"] ?? "",
                "profile_url" =>
                    "https://ui-avatars.com/api/?name=" .
                    urlencode($validated["channelName"]) .
                    "&size=128&background=FF0000&color=fff",
                "subscriber_count" => 0,
                "fake_subscribers" => 0,
                "video_count" => 0,
                "total_views" => 0,
                "status" => "pending", // Requires admin approval
                "is_verified" => false,
            ]);

            return redirect()
                ->route("platform.profile.channel")
                ->with(
                    "success",
                    "Channel created successfully! It will be reviewed by our team.",
                );
        } catch (\Exception $e) {
            \Log::error("Channel creation error: " . $e->getMessage());

            return back()->withErrors([
                "error" => "Failed to create channel: " . $e->getMessage(),
            ]);
        }
    }

    /**
     * Update channel
     */
    public function updateChannel(Request $request)
    {
        try {
            $validated = $request->validate([
                "channelName" => "required|string|max:100",
                "description" => "nullable|string|max:1000",
                "social_facebook" => "nullable|url",
                "social_twitter" => "nullable|url",
                "social_instagram" => "nullable|url",
                "social_website" => "nullable|url",
                "allow_comments" => "nullable|boolean",
                "show_subscriber_count" => "nullable|boolean",
                "notify_subscribers" => "nullable|boolean",
            ]);

            $user = Auth::guard("platform")->user();
            $channel = PlatformChannel::where("owner_id", $user->id)->first();

            if (!$channel) {
                return back()->withErrors(["error" => "Channel not found"]);
            }

            // Update channel fields
            $channel->channel_name = $validated["channelName"];
            $channel->description = $validated["description"] ?? "";

            $channel->social_links = [
                "facebook" => $validated["social_facebook"] ?? null,
                "twitter" => $validated["social_twitter"] ?? null,
                "instagram" => $validated["social_instagram"] ?? null,
                "website" => $validated["social_website"] ?? null,
            ];

            $channel->allow_comments = $request->has("allow_comments");
            $channel->show_subscriber_count = $request->has(
                "show_subscriber_count",
            );
            $channel->notify_subscribers = $request->has("notify_subscribers");

            $channel->save();

            return redirect()
                ->route("platform.profile.channel")
                ->with("success", "Channel updated successfully!");
        } catch (\Exception $e) {
            \Log::error("Channel update error: " . $e->getMessage());

            return back()->withErrors([
                "error" => "Failed to update channel: " . $e->getMessage(),
            ]);
        }
    }
}
