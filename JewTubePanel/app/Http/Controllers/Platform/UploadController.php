<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformChannel;
use App\Models\PlatformCategory;
use App\Models\PlatformVideo;
use App\Services\Api\S3Service;
use App\Services\Api\VideoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    protected $s3Service;
    protected $videoService;

    public function __construct(
        S3Service $s3Service,
        VideoService $videoService,
    ) {
        $this->middleware("auth:platform");
        $this->s3Service = $s3Service;
        $this->videoService = $videoService;
    }

    public function index()
    {
        try {
            $user = Auth::guard("platform")->user();

            // Get user's approved channels from MySQL
            $userChannels = PlatformChannel::where("owner_id", $user->id)
                ->where("status", "approved")
                ->get();

            // Get all enabled categories from MySQL
            $categories = PlatformCategory::enabled()->orderBy("name")->get();

            return view("platform.upload", [
                "userChannels" => $userChannels,
                "categories" => $categories,
            ]);
        } catch (\Exception $e) {
            \Log::error("Upload page error: " . $e->getMessage());

            return view("platform.upload", [
                "userChannels" => collect([]),
                "categories" => collect([]),
            ]);
        }
    }

    public function store(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                "channelId" => "required|string",
                "title" => "required|string|max:100",
                "description" => "nullable|string|max:5000",
                "category" => "required|string",
                "language" => "required|string",
                "visibility" => "required|in:public,unlisted,private",
                "video" =>
                    "required|file|mimes:mp4,mov,avi,wmv,flv|max:2097152", // 2GB max
                "thumbnail" => "nullable|image|mimes:jpg,jpeg,png|max:10240", // 10MB max
            ]);

            $user = Auth::guard("platform")->user();

            // Verify user owns the channel (from MySQL)
            $channel = PlatformChannel::find($validated["channelId"]);
            if (!$channel || $channel->owner_id !== $user->id) {
                return response()->json(
                    [
                        "success" => false,
                        "message" =>
                            "You do not have permission to upload to this channel",
                    ],
                    403,
                );
            }

            // Generate video ID
            $videoId = Str::uuid()->toString();

            // Upload video to S3
            $videoFile = $request->file("video");
            $videoPath = "{$validated["channelId"]}/videos/{$videoId}.mp4";

            $videoUrl = $this->s3Service->uploadFile(
                $videoFile,
                $videoPath,
                "video/mp4",
            );

            if (!$videoUrl) {
                throw new \Exception("Failed to upload video to S3");
            }

            // Upload thumbnail to S3 (or use default)
            $thumbnailUrl = null;
            if ($request->hasFile("thumbnail")) {
                $thumbnailFile = $request->file("thumbnail");
                $thumbnailPath = "{$validated["channelId"]}/thumbnails/{$videoId}.png";

                $thumbnailUrl = $this->s3Service->uploadFile(
                    $thumbnailFile,
                    $thumbnailPath,
                    "image/png",
                );
            }

            // Get video duration
            $duration = 0;
            try {
                $duration = $this->videoService->getVideoDuration(
                    $videoFile->getRealPath(),
                );
            } catch (\Exception $e) {
                \Log::warning(
                    "Could not get video duration: " . $e->getMessage(),
                );
            }

            // Find category by name to get the ID
            $category = PlatformCategory::where(
                "name",
                $validated["category"],
            )->first();
            $categoryId = $category ? $category->id : null;

            // Create video in MySQL
            $video = PlatformVideo::create([
                "firebase_id" => $videoId,
                "channel_id" => $validated["channelId"],
                "category_id" => $categoryId,
                "video_title" => $validated["title"],
                "description" => $validated["description"] ?? "",
                "video_url" => $videoUrl, // Store full CloudFront URL (S3Service already returns full URL)
                "thumbnail_url" => $thumbnailUrl, // Store full URL if available (model has fallback logic)
                "duration_ms" => $duration * 1000, // Convert to milliseconds
                "language" => $validated["language"],
                "upload_time" => now(),
                "view_count" => 0,
                "like_count" => 0,
                "dislike_count" => 0,
                "comment_count" => 0,
                "is_public" => $validated["visibility"] === "public",
                "is_unlisted" => $validated["visibility"] === "unlisted",
                "is_private" => $validated["visibility"] === "private",
                "is_mp4" => true,
                "random_order" => rand(1, 1000000),
            ]);

            // Update channel video count
            $channel->increment("video_count");

            // TODO: Index video in Algolia for search
            // TODO: Send notifications to subscribers

            return response()->json([
                "success" => true,
                "message" => "Video uploaded successfully!",
                "redirect" => route("platform.watch", $videoId),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(
                [
                    "success" => false,
                    "message" => "Validation failed",
                    "errors" => $e->errors(),
                ],
                422,
            );
        } catch (\Exception $e) {
            \Log::error("Upload error: " . $e->getMessage());

            return response()->json(
                [
                    "success" => false,
                    "message" => "Upload failed: " . $e->getMessage(),
                ],
                500,
            );
        }
    }
}
