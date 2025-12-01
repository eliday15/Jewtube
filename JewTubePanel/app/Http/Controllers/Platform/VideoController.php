<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\PlatformCategory;
use App\Models\PlatformComment;
use App\Models\PlatformUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class VideoController extends Controller
{
    public function watch($id)
    {
        try {
            // Get the video from MySQL with eager loading
            // Support both MySQL ID (numeric) and Firebase ID (alphanumeric)
            // Note: Category is Firebase model, so we don't eager load it
            if (is_numeric($id)) {
                // MySQL primary key lookup
                $video = PlatformVideo::with("channel")->findOrFail($id);
            } else {
                // Firebase ID lookup
                $video = PlatformVideo::with("channel")
                    ->where("firebase_id", $id)
                    ->firstOrFail();
            }

            // Increment view count
            $video->increment("view_count");

            // Use MySQL ID for all subsequent operations
            $videoId = $video->id;

            // Cache related videos for 10 minutes
            $cacheKey =
                "video:related:{$videoId}:category:" .
                ($video->category_id ?? "none");
            $relatedVideos = Cache::remember($cacheKey, 600, function () use (
                $video,
                $videoId,
            ) {
                // Get related videos (same category) with eager loading
                return PlatformVideo::with("channel")
                    ->where("is_public", true)
                    ->where("category_id", $video->category_id)
                    ->where("id", "!=", $videoId)
                    ->inRandomOrder()
                    ->limit(10)
                    ->get();
            });

            // Channel is already loaded via relationship
            $channel = $video->channel;

            // Get comments for this video from MySQL
            $commentsQuery = PlatformComment::with("user")
                ->where("video_id", $videoId)
                ->whereNull("parent_id"); // Only top-level comments

            // If user is authenticated, show their pending comments + all approved
            if (Auth::guard("platform")->check()) {
                $currentUser = Auth::guard("platform")->user();
                $commentsQuery->where(function ($q) use ($currentUser) {
                    $q->where("status", "approved")->orWhere(function (
                        $q2,
                    ) use ($currentUser) {
                        $q2->where("user_id", $currentUser->id)->where(
                            "status",
                            "underreview",
                        );
                    });
                });
            } else {
                $commentsQuery->where("status", "approved");
            }

            // Sort by created_at (newest first)
            $comments = $commentsQuery->orderByDesc("created_at")->get();

            // Process comments - add user data
            foreach ($comments as $comment) {
                $user = $comment->user;
                if ($user) {
                    $comment->userName = $user->display_name ?? $user->email;
                    $comment->userAvatar =
                        $user->photo_url ??
                        "https://ui-avatars.com/api/?name=" .
                            urlencode($comment->userName) .
                            "&size=128&background=0D8ABC&color=fff";
                } else {
                    $comment->userName = "User";
                    $comment->userAvatar =
                        "https://ui-avatars.com/api/?name=User&size=128&background=0D8ABC&color=fff";
                }
                // Add commentTime alias for view compatibility
                $comment->commentTime = $comment->created_at;
            }

            // Channels for related videos already loaded via relationship
            $relatedChannels = collect();

            // Get user's like/dislike status for this video
            $userLike = null;
            if (Auth::guard("platform")->check()) {
                $user = Auth::guard("platform")->user();
                $userLike = \App\Models\VideoLike::forUser($user->id)
                    ->forVideo($videoId)
                    ->first();
            }

            return view(
                "platform.watch",
                compact(
                    "video",
                    "channel",
                    "comments",
                    "relatedVideos",
                    "relatedChannels",
                    "userLike",
                ),
            );
        } catch (\Exception $e) {
            \Log::error("Video watch error: " . $e->getMessage());
            abort(404, "Video not found");
        }
    }

    public function like($videoId)
    {
        try {
            // Check if user is authenticated
            if (!Auth::guard("platform")->check()) {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Please log in to like videos",
                    ],
                    401,
                );
            }

            $user = Auth::guard("platform")->user();
            $userId = $user->id;

            // Get video
            $video = PlatformVideo::findOrFail($videoId);

            // Check if user already has a like/dislike record
            $existingLike = \App\Models\VideoLike::forUser($userId)
                ->forVideo($videoId)
                ->first();

            if ($existingLike) {
                if ($existingLike->isLike()) {
                    // Already liked, so unlike (remove)
                    $existingLike->delete();
                    $video->decrement("like_count");

                    return response()->json([
                        "success" => true,
                        "action" => "unliked",
                        "likeCount" => $video->like_count,
                        "dislikeCount" => $video->dislike_count,
                    ]);
                } else {
                    // Was disliked, change to like
                    $existingLike->like_type = "like";
                    $existingLike->save();
                    $video->decrement("dislike_count");
                    $video->increment("like_count");

                    return response()->json([
                        "success" => true,
                        "action" => "liked",
                        "likeCount" => $video->like_count,
                        "dislikeCount" => $video->dislike_count,
                    ]);
                }
            } else {
                // No existing record, create new like
                \App\Models\VideoLike::create([
                    "user_id" => $userId,
                    "video_id" => $videoId,
                    "like_type" => "like",
                ]);
                $video->increment("like_count");

                return response()->json([
                    "success" => true,
                    "action" => "liked",
                    "likeCount" => $video->like_count,
                    "dislikeCount" => $video->dislike_count,
                ]);
            }
        } catch (\Exception $e) {
            \Log::error("Video like error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to update like",
                ],
                500,
            );
        }
    }

    public function dislike($videoId)
    {
        try {
            // Check if user is authenticated
            if (!Auth::guard("platform")->check()) {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Please log in to dislike videos",
                    ],
                    401,
                );
            }

            $user = Auth::guard("platform")->user();
            $userId = $user->id;

            // Get video
            $video = PlatformVideo::findOrFail($videoId);

            // Check if user already has a like/dislike record
            $existingLike = \App\Models\VideoLike::forUser($userId)
                ->forVideo($videoId)
                ->first();

            if ($existingLike) {
                if ($existingLike->isDislike()) {
                    // Already disliked, so remove dislike
                    $existingLike->delete();
                    $video->decrement("dislike_count");

                    return response()->json([
                        "success" => true,
                        "action" => "undisliked",
                        "likeCount" => $video->like_count,
                        "dislikeCount" => $video->dislike_count,
                    ]);
                } else {
                    // Was liked, change to dislike
                    $existingLike->like_type = "dislike";
                    $existingLike->save();
                    $video->decrement("like_count");
                    $video->increment("dislike_count");

                    return response()->json([
                        "success" => true,
                        "action" => "disliked",
                        "likeCount" => $video->like_count,
                        "dislikeCount" => $video->dislike_count,
                    ]);
                }
            } else {
                // No existing record, create new dislike
                \App\Models\VideoLike::create([
                    "user_id" => $userId,
                    "video_id" => $videoId,
                    "like_type" => "dislike",
                ]);
                $video->increment("dislike_count");

                return response()->json([
                    "success" => true,
                    "action" => "disliked",
                    "likeCount" => $video->like_count,
                    "dislikeCount" => $video->dislike_count,
                ]);
            }
        } catch (\Exception $e) {
            \Log::error("Video dislike error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to update dislike",
                ],
                500,
            );
        }
    }

    public function downloadAudio($videoId)
    {
        try {
            // Check if user is authenticated
            if (!Auth::guard("platform")->check()) {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Please log in to download audio",
                    ],
                    401,
                );
            }

            // Get video
            $video = PlatformVideo::findOrFail($videoId);

            // Check if audio_url already exists (cached conversion)
            if ($video->audio_url) {
                return response()->json([
                    "success" => true,
                    "audioUrl" => $video->audio_url,
                    "cached" => true,
                ]);
            }

            // Get video URL
            $videoUrl = $video->getVideoUrl();
            if (!$videoUrl) {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Video file not found",
                    ],
                    404,
                );
            }

            // Create temporary directory for processing
            $tempDir = storage_path("app/temp");
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            $tempVideoPath =
                $tempDir . "/video_" . $videoId . "_" . time() . ".mp4";
            $tempAudioPath =
                $tempDir . "/audio_" . $videoId . "_" . time() . ".mp3";

            // Download video from S3/CloudFront using streaming to avoid memory issues
            set_time_limit(300); // 5 minutes for download

            $sourceHandle = @fopen($videoUrl, "rb");
            if ($sourceHandle === false) {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Failed to download video file",
                    ],
                    500,
                );
            }

            $destHandle = fopen($tempVideoPath, "wb");
            if ($destHandle === false) {
                fclose($sourceHandle);
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Failed to create temporary file",
                    ],
                    500,
                );
            }

            // Stream the file in chunks to avoid memory issues
            while (!feof($sourceHandle)) {
                $chunk = fread($sourceHandle, 8192); // 8KB chunks
                fwrite($destHandle, $chunk);
            }

            fclose($sourceHandle);
            fclose($destHandle);

            // Convert video to audio using FFMpeg
            set_time_limit(600); // 10 minutes for conversion

            try {
                $ffmpeg = \FFMpeg\FFMpeg::create([
                    "ffmpeg.binaries" => env(
                        "FFMPEG_BINARIES",
                        "/usr/bin/ffmpeg",
                    ),
                    "ffprobe.binaries" => env(
                        "FFPROBE_BINARIES",
                        "/usr/bin/ffprobe",
                    ),
                    "timeout" => 3600,
                    "ffmpeg.threads" => 12,
                ]);

                $videoObj = $ffmpeg->open($tempVideoPath);
                $format = new \FFMpeg\Format\Audio\Mp3();
                $format->setAudioCodec("libmp3lame");
                $format->setAudioKiloBitrate(192);

                $videoObj->save($format, $tempAudioPath);
            } catch (\Exception $e) {
                // Cleanup temp files
                @unlink($tempVideoPath);
                @unlink($tempAudioPath);

                \Log::error("FFMpeg conversion failed: " . $e->getMessage());
                return response()->json(
                    [
                        "success" => false,
                        "message" =>
                            "Failed to convert video to audio: " .
                            $e->getMessage(),
                    ],
                    500,
                );
            }

            // Upload audio to S3
            try {
                $s3Service = new \App\Services\Api\S3Service();
                $channelId = $video->channel_id;
                $audioFileName = $video->firebase_id . ".mp3";
                $s3Path = $channelId . "/audio/" . $audioFileName;

                $audioContent = file_get_contents($tempAudioPath);
                $audioUrl = $s3Service->uploadFile(
                    $audioContent,
                    $s3Path,
                    "audio/mpeg",
                );

                // Save audio_url to database for future downloads
                $video->audio_url = $audioUrl;
                $video->save();

                // Cleanup temp files
                @unlink($tempVideoPath);
                @unlink($tempAudioPath);

                return response()->json([
                    "success" => true,
                    "audioUrl" => $audioUrl,
                    "cached" => false,
                ]);
            } catch (\Exception $e) {
                // Cleanup temp files
                @unlink($tempVideoPath);
                @unlink($tempAudioPath);

                \Log::error("S3 upload failed: " . $e->getMessage());
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Failed to upload audio to storage",
                    ],
                    500,
                );
            }
        } catch (\Exception $e) {
            \Log::error("Audio download error: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Failed to process audio download",
                ],
                500,
            );
        }
    }
}
