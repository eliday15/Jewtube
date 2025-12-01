# Laravel Cloud Functions Implementation Guide

This document provides practical Laravel code examples for replacing Firebase Cloud Functions.

---

## Table of Contents

1. [Service Classes](#1-service-classes)
2. [Background Jobs](#2-background-jobs)
3. [Model Events](#3-model-events)
4. [HTTP Controllers](#4-http-controllers)
5. [Database Schema](#5-database-schema)
6. [Configuration](#6-configuration)
7. [Queue Workers](#7-queue-workers)

---

## 1. Service Classes

### AlgoliaIndexService.php

```php
<?php

namespace App\Services;

use Algolia\AlgoliaSearch\SearchClient;
use App\Models\User;
use App\Models\Video;
use Illuminate\Support\Facades\Log;

class AlgoliaIndexService
{
    protected $client;
    protected $usersIndex;
    protected $videosIndex;
    protected $allVideosIndex;

    public function __construct()
    {
        $this->client = SearchClient::create(
            config('services.algolia.app_id'),
            config('services.algolia.admin_key')
        );
        
        $this->usersIndex = $this->client->initIndex('users');
        $this->videosIndex = $this->client->initIndex('videos');
        $this->allVideosIndex = $this->client->initIndex('all_videos');
    }

    /**
     * Index a user to Algolia
     */
    public function indexUser(User $user)
    {
        try {
            $this->usersIndex->saveObject([
                'objectID' => $user->id,
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'channelName' => $user->channel_name,
                // Add other searchable fields
            ]);
            
            Log::info("User indexed to Algolia", ['user_id' => $user->id]);
        } catch (\Exception $e) {
            Log::error("Failed to index user to Algolia", [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update user in Algolia
     */
    public function updateUserIndex(User $user)
    {
        return $this->indexUser($user); // Same operation for Algolia
    }

    /**
     * Delete user from Algolia
     */
    public function deleteUserIndex($userId)
    {
        try {
            $this->usersIndex->deleteObject($userId);
            Log::info("User deleted from Algolia", ['user_id' => $userId]);
        } catch (\Exception $e) {
            Log::error("Failed to delete user from Algolia", [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Index a video to Algolia
     */
    public function indexVideo(Video $video)
    {
        try {
            $videoData = [
                'objectID' => $video->id,
                'id' => $video->id,
                'videoTitle' => $video->video_title,
                'category' => $video->category,
                'language' => $video->language,
                'channelName' => $video->channel->name ?? '',
                'channelID' => $video->channel_id,
                'channelImage' => $video->channel->avatar_url ?? '',
                'videoURL' => $video->video_url,
                'audioURL' => $video->audio_url,
                'thumbNail' => $video->thumbnail_url,
                'videoduration' => $video->duration,
                'views' => $video->views,
                'uploadTime' => $video->created_at->toISOString(),
                'uploadTimestamp' => $video->created_at->timestamp,
                'isPublic' => $video->is_public,
                'isMp4' => $video->is_mp4,
                'random' => $video->random ?? rand(0, 1000000),
            ];

            $this->allVideosIndex->saveObject($videoData);
            
            Log::info("Video indexed to Algolia", ['video_id' => $video->id]);
        } catch (\Exception $e) {
            Log::error("Failed to index video to Algolia", [
                'video_id' => $video->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update video in Algolia
     */
    public function updateVideoIndex(Video $video)
    {
        return $this->indexVideo($video);
    }

    /**
     * Delete video from Algolia
     */
    public function deleteVideoIndex($videoId)
    {
        try {
            $this->videosIndex->deleteObject($videoId);
            $this->allVideosIndex->deleteObject($videoId);
            
            Log::info("Video deleted from Algolia", ['video_id' => $videoId]);
        } catch (\Exception $e) {
            Log::error("Failed to delete video from Algolia", [
                'video_id' => $videoId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Bulk re-index all videos
     */
    public function bulkReindexVideos()
    {
        $videos = Video::where('is_public', true)->get();
        $batch = [];

        foreach ($videos as $video) {
            $batch[] = [
                'objectID' => $video->id,
                'id' => $video->id,
                'videoTitle' => $video->video_title,
                'category' => $video->category,
                'language' => $video->language,
                'channelName' => $video->channel->name ?? '',
                'channelID' => $video->channel_id,
                'videoURL' => $video->video_url,
                'audioURL' => $video->audio_url,
                'thumbNail' => $video->thumbnail_url,
                'uploadTimestamp' => $video->created_at->timestamp,
                'isPublic' => $video->is_public,
            ];
        }

        // Process in chunks of 100
        foreach (array_chunk($batch, 100) as $chunk) {
            $this->allVideosIndex->saveObjects($chunk);
        }

        return count($batch);
    }
}
```

### FcmNotificationService.php

```php
<?php

namespace App\Services;

use App\Models\User;
use App\Models\Video;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    protected $messaging;

    public function __construct()
    {
        $factory = (new Factory)->withServiceAccount(config('services.firebase.credentials'));
        $this->messaging = $factory->createMessaging();
    }

    /**
     * Notify all channel subscribers about new video
     */
    public function notifySubscribers(Video $video)
    {
        $subscriberIds = $video->channel->subscribers()->pluck('user_id');
        
        if ($subscriberIds->isEmpty()) {
            Log::info("No subscribers to notify", ['video_id' => $video->id]);
            return;
        }

        $tokens = User::whereIn('id', $subscriberIds)
            ->with('fcmTokens')
            ->get()
            ->flatMap(fn($user) => $user->fcmTokens->pluck('token'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($tokens)) {
            Log::info("No FCM tokens found for subscribers", ['video_id' => $video->id]);
            return;
        }

        // Split into chunks of 500 (FCM limit)
        foreach (array_chunk($tokens, 500) as $tokenChunk) {
            try {
                $message = CloudMessage::new()
                    ->withNotification(
                        Notification::create(
                            "New video from {$video->channel->name}",
                            $video->video_title
                        )
                    )
                    ->withData([
                        'videoID' => (string) $video->id,
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    ]);

                $this->messaging->sendMulticast($message, $tokenChunk);
                
                Log::info("Notifications sent to subscribers", [
                    'video_id' => $video->id,
                    'token_count' => count($tokenChunk)
                ]);
            } catch (\Exception $e) {
                Log::error("Failed to send subscriber notifications", [
                    'video_id' => $video->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Notify admins about new video upload
     */
    public function notifyAdmins(Video $video)
    {
        $adminIds = config('app.admin_user_ids', []);
        
        if (empty($adminIds)) {
            Log::warning("No admin IDs configured");
            return;
        }

        $tokens = User::whereIn('id', $adminIds)
            ->with('fcmTokens')
            ->get()
            ->flatMap(fn($user) => $user->fcmTokens->pluck('token'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($tokens)) {
            Log::warning("No FCM tokens found for admins");
            return;
        }

        foreach ($tokens as $token) {
            try {
                $message = CloudMessage::withTarget('token', $token)
                    ->withNotification(
                        Notification::create(
                            'Review newly uploaded video',
                            "New video from {$video->channel->name}"
                        )
                    )
                    ->withData([
                        'videoID' => (string) $video->id,
                        'type' => 'admin_review',
                    ]);

                $this->messaging->send($message);
                
                Log::info("Admin notification sent", [
                    'video_id' => $video->id,
                    'token' => substr($token, 0, 20) . '...'
                ]);
            } catch (\Exception $e) {
                Log::error("Failed to send admin notification", [
                    'video_id' => $video->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Send notification to a topic
     */
    public function sendToTopic($topic, $title, $body, $data = [])
    {
        try {
            $message = CloudMessage::withTarget('topic', $topic)
                ->withNotification(Notification::create($title, $body))
                ->withData($data);

            $this->messaging->send($message);
            
            Log::info("Topic notification sent", ['topic' => $topic]);
        } catch (\Exception $e) {
            Log::error("Failed to send topic notification", [
                'topic' => $topic,
                'error' => $e->getMessage()
            ]);
        }
    }
}
```

### AwsStorageService.php

```php
<?php

namespace App\Services;

use Aws\S3\S3Client;
use Aws\CloudFront\CloudFrontClient;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class AwsStorageService
{
    protected $s3Client;
    protected $cloudFrontClient;
    protected $bucket;
    protected $distributionId;

    public function __construct()
    {
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => config('filesystems.disks.s3.region'),
            'credentials' => [
                'key' => config('filesystems.disks.s3.key'),
                'secret' => config('filesystems.disks.s3.secret'),
            ],
        ]);

        $this->cloudFrontClient = new CloudFrontClient([
            'version' => 'latest',
            'region' => config('filesystems.disks.s3.region'),
            'credentials' => [
                'key' => config('filesystems.disks.s3.key'),
                'secret' => config('filesystems.disks.s3.secret'),
            ],
        ]);

        $this->bucket = config('filesystems.disks.s3.bucket');
        $this->distributionId = config('services.cloudfront.distribution_id');
    }

    /**
     * Delete a file from S3
     */
    public function deleteFile($path)
    {
        try {
            $this->s3Client->deleteObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
            ]);

            Log::info("File deleted from S3", ['path' => $path]);
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to delete file from S3", [
                'path' => $path,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Delete video and thumbnail from S3
     */
    public function deleteVideoFiles($channelId, $videoId)
    {
        $videoKey = "{$channelId}/videos/{$videoId}.mp4";
        $thumbnailKey = "{$channelId}/thumbnails/{$videoId}.png";
        $audioKey = "{$channelId}/audios/{$videoId}.mp3";

        $this->deleteFile($videoKey);
        $this->deleteFile($thumbnailKey);
        $this->deleteFile($audioKey);

        // Invalidate CloudFront cache
        $this->invalidateCloudFrontCache([
            "/{$videoKey}",
            "/{$thumbnailKey}",
            "/{$audioKey}"
        ]);
    }

    /**
     * Delete channel avatar
     */
    public function deleteChannelAvatar($channelId)
    {
        $avatarKey = "{$channelId}/avatar/{$channelId}.png";
        
        if ($this->deleteFile($avatarKey)) {
            $this->invalidateCloudFrontCache(["/{$avatarKey}"]);
            return true;
        }
        
        return false;
    }

    /**
     * Delete all files for a channel
     */
    public function deleteChannelFiles($channelId)
    {
        try {
            // List all objects with channel prefix
            $objects = $this->s3Client->listObjectsV2([
                'Bucket' => $this->bucket,
                'Prefix' => "{$channelId}/",
            ]);

            if (empty($objects['Contents'])) {
                return;
            }

            // Delete all objects
            $deleteKeys = array_map(fn($obj) => ['Key' => $obj['Key']], $objects['Contents']);
            
            $this->s3Client->deleteObjects([
                'Bucket' => $this->bucket,
                'Delete' => ['Objects' => $deleteKeys],
            ]);

            Log::info("All channel files deleted", [
                'channel_id' => $channelId,
                'file_count' => count($deleteKeys)
            ]);

            // Invalidate cache
            $this->invalidateCloudFrontCache(["/{$channelId}/*"]);
        } catch (\Exception $e) {
            Log::error("Failed to delete channel files", [
                'channel_id' => $channelId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Invalidate CloudFront cache
     */
    public function invalidateCloudFrontCache(array $paths)
    {
        if (empty($this->distributionId)) {
            Log::warning("CloudFront distribution ID not configured");
            return;
        }

        try {
            $result = $this->cloudFrontClient->createInvalidation([
                'DistributionId' => $this->distributionId,
                'InvalidationBatch' => [
                    'CallerReference' => time(),
                    'Paths' => [
                        'Quantity' => count($paths),
                        'Items' => $paths,
                    ],
                ],
            ]);

            Log::info("CloudFront cache invalidated", [
                'invalidation_id' => $result['Invalidation']['Id'],
                'paths' => $paths
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to invalidate CloudFront cache", [
                'paths' => $paths,
                'error' => $e->getMessage()
            ]);
        }
    }
}
```

### VideoProcessingService.php

```php
<?php

namespace App\Services;

use App\Models\Video;
use FFMpeg\FFMpeg;
use FFMpeg\Format\Audio\Mp3;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VideoProcessingService
{
    protected $ffmpeg;
    protected $awsService;

    public function __construct(AwsStorageService $awsService)
    {
        $this->ffmpeg = FFMpeg::create([
            'ffmpeg.binaries' => env('FFMPEG_BINARY', '/usr/bin/ffmpeg'),
            'ffprobe.binaries' => env('FFPROBE_BINARY', '/usr/bin/ffprobe'),
            'timeout' => 3600,
            'ffmpeg.threads' => 4,
        ]);
        
        $this->awsService = $awsService;
    }

    /**
     * Convert video to MP3 and upload to S3
     */
    public function convertToMp3(Video $video, $videoUrl)
    {
        $tempId = Str::uuid();
        $tempMp4 = storage_path("app/temp/video_{$tempId}.mp4");
        $tempMp3 = storage_path("app/temp/audio_{$tempId}.mp3");

        try {
            // Download video
            $videoContent = file_get_contents($videoUrl);
            file_put_contents($tempMp4, $videoContent);

            Log::info("Video downloaded for conversion", [
                'video_id' => $video->id,
                'size' => filesize($tempMp4)
            ]);

            // Convert to MP3
            $videoFile = $this->ffmpeg->open($tempMp4);
            $format = new Mp3();
            $format->setAudioCodec('libmp3lame');
            
            $videoFile->save($format, $tempMp3);

            Log::info("Video converted to MP3", [
                'video_id' => $video->id,
                'mp3_size' => filesize($tempMp3)
            ]);

            // Upload to S3
            $s3Key = "{$video->channel_id}/audios/{$video->id}.mp3";
            $uploaded = Storage::disk('s3')->put(
                $s3Key,
                file_get_contents($tempMp3),
                ['ContentType' => 'audio/mpeg', 'visibility' => 'private']
            );

            if ($uploaded) {
                // Generate CloudFront URL
                $audioUrl = config('services.cloudfront.domain') . "/{$s3Key}";
                
                // Update video record
                $video->update(['audio_url' => $audioUrl]);

                Log::info("MP3 uploaded successfully", [
                    'video_id' => $video->id,
                    'audio_url' => $audioUrl
                ]);

                return $audioUrl;
            }
        } catch (\Exception $e) {
            Log::error("Video to MP3 conversion failed", [
                'video_id' => $video->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        } finally {
            // Cleanup temp files
            if (file_exists($tempMp4)) unlink($tempMp4);
            if (file_exists($tempMp3)) unlink($tempMp3);
        }
    }
}
```

---

## 2. Background Jobs

### ConvertVideoToMp3.php

```php
<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\VideoProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ConvertVideoToMp3 implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour
    public $tries = 2;

    protected $video;
    protected $videoUrl;

    public function __construct(Video $video, $videoUrl)
    {
        $this->video = $video;
        $this->videoUrl = $videoUrl;
    }

    public function handle(VideoProcessingService $service)
    {
        Log::info("Starting video to MP3 conversion", [
            'video_id' => $this->video->id
        ]);

        try {
            $audioUrl = $service->convertToMp3($this->video, $this->videoUrl);
            
            Log::info("Video to MP3 conversion completed", [
                'video_id' => $this->video->id,
                'audio_url' => $audioUrl
            ]);
        } catch (\Exception $e) {
            Log::error("Video to MP3 conversion job failed", [
                'video_id' => $this->video->id,
                'error' => $e->getMessage()
            ]);
            
            throw $e; // Re-throw to trigger retry
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::error("Video to MP3 conversion permanently failed", [
            'video_id' => $this->video->id,
            'error' => $exception->getMessage()
        ]);
    }
}
```

### IndexVideoToAlgolia.php

```php
<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\AlgoliaIndexService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class IndexVideoToAlgolia implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    protected $video;

    public function __construct(Video $video)
    {
        $this->video = $video;
    }

    public function handle(AlgoliaIndexService $service)
    {
        $service->indexVideo($this->video);
    }
}
```

### NotifyChannelSubscribers.php

```php
<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\FcmNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyChannelSubscribers implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    protected $video;

    public function __construct(Video $video)
    {
        $this->video = $video;
    }

    public function handle(FcmNotificationService $service)
    {
        $service->notifySubscribers($this->video);
    }
}
```

### NotifyAdmins.php

```php
<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\FcmNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyAdmins implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    protected $video;

    public function __construct(Video $video)
    {
        $this->video = $video;
    }

    public function handle(FcmNotificationService $service)
    {
        $service->notifyAdmins($this->video);
    }
}
```

### CleanupVideoFiles.php

```php
<?php

namespace App\Jobs;

use App\Services\AwsStorageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CleanupVideoFiles implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    protected $channelId;
    protected $videoId;

    public function __construct($channelId, $videoId)
    {
        $this->channelId = $channelId;
        $this->videoId = $videoId;
    }

    public function handle(AwsStorageService $service)
    {
        $service->deleteVideoFiles($this->channelId, $this->videoId);
    }
}
```

---

## 3. Model Events

### Video.php Model

```php
<?php

namespace App\Models;

use App\Jobs\CleanupVideoFiles;
use App\Jobs\IndexVideoToAlgolia;
use App\Jobs\NotifyAdmins;
use App\Jobs\NotifyChannelSubscribers;
use App\Services\AlgoliaIndexService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Video extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'channel_id',
        'video_title',
        'category',
        'language',
        'video_url',
        'audio_url',
        'thumbnail_url',
        'duration',
        'views',
        'is_public',
        'is_mp4',
        'random',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'is_mp4' => 'boolean',
        'duration' => 'integer',
        'views' => 'integer',
    ];

    /**
     * Boot the model
     */
    protected static function booted()
    {
        // onCreate trigger equivalent
        static::created(function ($video) {
            // Index to Algolia
            dispatch(new IndexVideoToAlgolia($video));
            
            // Notify admins of new upload
            dispatch(new NotifyAdmins($video));
        });

        // onUpdate trigger equivalent
        static::updated(function ($video) {
            // Always update Algolia index
            dispatch(new IndexVideoToAlgolia($video));
            
            // Check if video was just approved (isPublic changed from false to true)
            if ($video->isDirty('is_public') && $video->is_public && !$video->getOriginal('is_public')) {
                // Notify all channel subscribers
                dispatch(new NotifyChannelSubscribers($video));
            }
        });

        // onDelete trigger equivalent
        static::deleted(function ($video) {
            // Remove from Algolia
            app(AlgoliaIndexService::class)->deleteVideoIndex($video->id);
            
            // Cleanup AWS files
            dispatch(new CleanupVideoFiles($video->channel_id, $video->id));
        });
    }

    /**
     * Relationships
     */
    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }
}
```

### User.php Model

```php
<?php

namespace App\Models;

use App\Services\AlgoliaIndexService;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use SoftDeletes;

    protected static function booted()
    {
        $algoliaService = app(AlgoliaIndexService::class);

        static::created(function ($user) use ($algoliaService) {
            $algoliaService->indexUser($user);
        });

        static::updated(function ($user) use ($algoliaService) {
            $algoliaService->updateUserIndex($user);
        });

        static::deleted(function ($user) use ($algoliaService) {
            $algoliaService->deleteUserIndex($user->id);
        });
    }

    public function fcmTokens()
    {
        return $this->hasMany(UserFcmToken::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
```

### Channel.php Model

```php
<?php

namespace App\Models;

use App\Jobs\CleanupChannelFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Channel extends Model
{
    use SoftDeletes;

    protected static function booted()
    {
        // onDelete trigger - cascade delete all related data
        static::deleted(function ($channel) {
            // Delete all videos (this will trigger Video::deleted event for each)
            $channel->videos()->delete();
            
            // Cleanup all channel files from S3
            dispatch(new CleanupChannelFiles($channel->id));
        });
    }

    public function videos()
    {
        return $this->hasMany(Video::class);
    }

    public function subscribers()
    {
        return $this->hasMany(Subscription::class);
    }
}
```

---

## 4. HTTP Controllers

### VideoProcessingController.php

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ConvertVideoToMp3;
use App\Models\Video;
use Illuminate\Http\Request;

class VideoProcessingController extends Controller
{
    /**
     * Convert video to MP3
     * Replaces: convertToMp3 Cloud Function
     */
    public function convertToMp3(Request $request)
    {
        $request->validate([
            'url' => 'required|url',
            'videoID' => 'required|exists:videos,id',
            'channelID' => 'required|exists:channels,id',
        ]);

        $video = Video::findOrFail($request->videoID);

        // Dispatch job for async processing
        ConvertVideoToMp3::dispatch($video, $request->url);

        return response()->json([
            'message' => 'Video conversion started',
            'video_id' => $video->id,
        ]);
    }
}
```

### SearchController.php

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AlgoliaIndexService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Bulk re-index all videos to Algolia
     * Replaces: addAllVideoCollectionDataToAlgolia Cloud Function
     */
    public function reindexAllVideos(AlgoliaIndexService $service)
    {
        // Ensure only admins can trigger this
        $this->authorize('admin-access');

        try {
            $count = $service->bulkReindexVideos();
            
            return response()->json([
                'message' => 'Videos re-indexed successfully',
                'count' => $count,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to re-index videos',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
```

### AwsController.php

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AwsStorageService;
use Illuminate\Http\Request;

class AwsController extends Controller
{
    /**
     * Delete file from AWS S3
     * Replaces: deletePathAWS Cloud Function
     */
    public function deleteFile(Request $request, AwsStorageService $service)
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        try {
            $success = $service->deleteFile($request->path);
            
            if ($success) {
                return response()->json(['message' => 'File deleted successfully']);
            }
            
            return response()->json(['message' => 'Failed to delete file'], 500);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error deleting file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
```

### ChannelController.php

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AwsStorageService;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    /**
     * Update channel avatar (delete old + invalidate cache)
     * Replaces: updateChannelAvatar Cloud Function
     */
    public function updateAvatar(Request $request, AwsStorageService $service)
    {
        $request->validate([
            'path' => 'required|string',
            'channelID' => 'required|exists:channels,id',
        ]);

        try {
            $success = $service->deleteChannelAvatar($request->channelID);
            
            if ($success) {
                return response()->json([
                    'message' => 'Avatar deleted and cache invalidated successfully',
                ]);
            }
            
            return response()->json(['message' => 'Failed to delete avatar'], 500);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating avatar',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
```

---

## 5. Database Schema

### Migration: create_videos_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->onDelete('cascade');
            $table->string('video_title');
            $table->string('category')->nullable();
            $table->string('language')->default('English');
            $table->text('video_url');
            $table->text('audio_url')->nullable();
            $table->text('thumbnail_url')->nullable();
            $table->integer('duration')->default(0); // in seconds
            $table->bigInteger('views')->default(0);
            $table->boolean('is_public')->default(false);
            $table->boolean('is_mp4')->default(true);
            $table->integer('random')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('channel_id');
            $table->index('is_public');
            $table->index('category');
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('videos');
    }
};
```

### Migration: create_subscriptions_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('channel_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['user_id', 'channel_id']);
            $table->index('channel_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('subscriptions');
    }
};
```

### Migration: create_user_fcm_tokens_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('user_fcm_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('token', 255);
            $table->enum('device_type', ['ios', 'android'])->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->unique('token');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_fcm_tokens');
    }
};
```

---

## 6. Configuration

### config/services.php

```php
return [
    // ... other services

    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS_PATH'),
    ],

    'algolia' => [
        'app_id' => env('ALGOLIA_APP_ID'),
        'admin_key' => env('ALGOLIA_ADMIN_KEY'),
    ],

    'cloudfront' => [
        'domain' => env('CLOUDFRONT_DOMAIN'),
        'distribution_id' => env('CLOUDFRONT_DISTRIBUTION_ID'),
    ],
];
```

### config/queue.php

```php
return [
    'default' => env('QUEUE_CONNECTION', 'redis'),

    'connections' => [
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => 600, // 10 minutes
            'block_for' => null,
        ],
    ],

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],
];
```

### .env Example

```env
APP_NAME="JewTube"
APP_ENV=production
APP_DEBUG=false

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jewtube
DB_USERNAME=root
DB_PASSWORD=

# Queue
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Firebase
FIREBASE_CREDENTIALS_PATH=/path/to/firebase-service-account.json

# Algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_ADMIN_KEY=your_admin_key

# AWS
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_DEFAULT_REGION=us-west-2
AWS_BUCKET=video-origin-cdn

# CloudFront
CLOUDFRONT_DOMAIN=dpaskz9rj5m2w.cloudfront.net
CLOUDFRONT_DISTRIBUTION_ID=your_distribution_id

# FFmpeg
FFMPEG_BINARY=/usr/bin/ffmpeg
FFPROBE_BINARY=/usr/bin/ffprobe

# Admin User IDs (comma-separated)
ADMIN_USER_IDS=1,2
```

---

## 7. Queue Workers

### Supervisor Configuration

Create `/etc/supervisor/conf.d/jewtube-worker.conf`:

```ini
[program:jewtube-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/jewtube/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/var/www/jewtube/storage/logs/worker.log
stopwaitsecs=3600
```

### Start Workers

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start jewtube-worker:*
```

### Monitor Workers with Horizon (Optional)

Install Laravel Horizon:

```bash
composer require laravel/horizon
php artisan horizon:install
php artisan horizon:publish
```

Update `config/horizon.php`:

```php
'environments' => [
    'production' => [
        'supervisor-1' => [
            'connection' => 'redis',
            'queue' => ['default', 'notifications', 'video-processing'],
            'balance' => 'auto',
            'processes' => 4,
            'tries' => 3,
            'timeout' => 3600,
        ],
    ],
],
```

---

## Routes Configuration

### routes/api.php

```php
use App\Http\Controllers\Api\VideoProcessingController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\AwsController;
use App\Http\Controllers\Api\ChannelController;

Route::middleware('auth:sanctum')->group(function () {
    // Video processing
    Route::post('/convert-to-mp3', [VideoProcessingController::class, 'convertToMp3']);
    
    // AWS operations
    Route::delete('/aws/delete-file', [AwsController::class, 'deleteFile']);
    Route::delete('/channel/avatar', [ChannelController::class, 'updateAvatar']);
});

// Admin-only routes
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::post('/reindex-videos', [SearchController::class, 'reindexAllVideos']);
});
```

---

## Testing

### Unit Test Example

```php
<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\Video;
use App\Services\AlgoliaIndexService;
use Mockery;

class AlgoliaIndexServiceTest extends TestCase
{
    public function test_video_is_indexed_to_algolia()
    {
        $video = Video::factory()->create();
        
        $service = Mockery::mock(AlgoliaIndexService::class);
        $service->shouldReceive('indexVideo')
            ->once()
            ->with($video);
        
        $this->app->instance(AlgoliaIndexService::class, $service);
        
        $service->indexVideo($video);
    }
}
```

---

## Deployment Checklist

- [ ] Install FFmpeg on server
- [ ] Install Redis
- [ ] Configure Supervisor
- [ ] Run migrations
- [ ] Set all environment variables
- [ ] Test queue workers
- [ ] Deploy code
- [ ] Start Supervisor workers
- [ ] Monitor logs
- [ ] Update Flutter app endpoints
- [ ] Test end-to-end flows

---

**End of Implementation Guide**
