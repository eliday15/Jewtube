<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class PlatformVideo extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    protected $table = 'platform_videos';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';

    protected $fillable = [
        'firebase_id',
        'channel_id',
        'category_id',
        'video_title',
        'description',
        'video_url',
        'audio_url',
        'thumbnail_url',
        'duration_ms',
        'is_mp4',
        'is_audio_only',
        'language',
        'is_public',
        'is_approved',
        'is_deleted',
        'has_valid_file',
        'view_count',
        'like_count',
        'dislike_count',
        'comment_count',
        'random_seed',
        'upload_time',
    ];

    protected $casts = [
        'duration_ms' => 'integer',
        'is_mp4' => 'boolean',
        'is_audio_only' => 'boolean',
        'is_public' => 'boolean',
        'is_approved' => 'boolean',
        'is_deleted' => 'boolean',
        'has_valid_file' => 'boolean',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'dislike_count' => 'integer',
        'comment_count' => 'integer',
        'random_seed' => 'integer',
        'upload_time' => 'datetime',
    ];

    /**
     * Get the channel this video belongs to
     */
    public function channel()
    {
        return $this->belongsTo(PlatformChannel::class, 'channel_id');
    }

    /**
     * Get the category
     * Note: Category is still a Firebase model, so we can't use Eloquent relationship
     * Use Category::find($video->category_id) when needed
     */
    // Removed: category() relationship - Category model is Firebase, not MySQL

    /**
     * Get all comments
     */
    public function comments()
    {
        return $this->hasMany(PlatformComment::class, 'video_id');
    }

    /**
     * Get all likes
     */
    public function likes()
    {
        return $this->hasMany(VideoLike::class, 'video_id');
    }

    /**
     * Get watch history entries
     */
    public function watchHistory()
    {
        return $this->hasMany(WatchHistory::class, 'video_id');
    }

    // ============================================
    // Scout / Algolia Search Configuration
    // ============================================

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
    {
        return [
            'objectID' => $this->id,
            'video_title' => $this->video_title,
            'description' => $this->description,
            'channel_id' => $this->channel_id,
            'channel_name' => $this->getChannelName(),
            'category_id' => $this->category_id,
            'is_public' => $this->is_public,
            'audio_only' => $this->is_audio_only,
            'view_count' => $this->view_count ?? 0,
            'created_at' => $this->created_at ? $this->created_at->timestamp : null,
            'thumbnail_url' => $this->getThumbNail(),
            'duration_ms' => $this->duration_ms,
        ];
    }

    /**
     * Get the index name for the model.
     *
     * @return string
     */
    public function searchableAs()
    {
        return 'all_videos';
    }

    /**
     * Determine if the model should be searchable.
     *
     * @return bool
     */
    public function shouldBeSearchable()
    {
        // Only index public, approved, non-deleted videos
        return $this->is_public && !$this->is_deleted;
    }

    // ============================================
    // Compatibility Methods for Views
    // ============================================

    /**
     * Get video title (compatibility method for views)
     */
    public function getTitle()
    {
        return $this->video_title ?? 'Untitled';
    }

    /**
     * Get channel ID (compatibility method for views)
     */
    public function getChannelId()
    {
        return $this->channel_id;
    }

    /**
     * Get channel name (compatibility method for views)
     */
    public function getChannelName()
    {
        return $this->channel ? $this->channel->channel_name : 'Unknown Channel';
    }

    /**
     * Get channel avatar URL (compatibility method for views)
     */
    public function getChannelAvatarUrl()
    {
        if (!$this->channel) {
            return 'https://ui-avatars.com/api/?name=Channel&background=0D8ABC&color=fff';
        }

        // Use the channel's getProfileImageUrl() method or fall back to profile_url field
        return $this->channel->getProfileImageUrl();
    }

    /**
     * Get upload time (compatibility method for views)
     */
    public function getUploadTime()
    {
        return $this->upload_time;
    }

    /**
     * Get upload time as Carbon instance (compatibility method for views)
     */
    public function getUploadTimeCarbon()
    {
        return $this->upload_time ? \Carbon\Carbon::parse($this->upload_time) : null;
    }

    /**
     * Get thumbnail URL (compatibility method for views)
     * Matches Firebase Video model logic exactly
     */
    public function getThumbNail()
    {
        if ($this->thumbnail_url) {
            // Check if thumbnail is from TorahAnytime
            if (str_starts_with($this->thumbnail_url, 'https://ta-lectures')) {
                return $this->thumbnail_url;
            }
            // Check if thumbnail is from YouTube
            if (str_starts_with($this->thumbnail_url, 'https://i.ytimg.com')) {
                return $this->thumbnail_url;
            }
            // Convert old S3 URLs to CloudFront URLs
            if (str_contains($this->thumbnail_url, '.s3-us-west-2.amazonaws.com') ||
                str_contains($this->thumbnail_url, '.s3.us-west-2.amazonaws.com')) {
                // Extract path after bucket name
                $path = preg_replace('#^https?://[^/]+/(.+)$#', '$1', $this->thumbnail_url);
                return $this->baseUrl . '/' . $path;
            }
            // Check if it's already a full CloudFront URL
            if (str_starts_with($this->thumbnail_url, 'https://')) {
                return $this->thumbnail_url;
            }
            // AWS S3/CloudFront thumbnail - extract ID from path
            // Use channel's firebase_id for URL construction
            $channelFirebaseId = $this->getChannelFirebaseId();
            $parts = explode('/', $this->thumbnail_url);
            $thumbId = str_replace('.png', '', end($parts));
            return $this->baseUrl . '/' . $channelFirebaseId . '/thumbnails/' . $thumbId . '.png';
        } else {
            // Default thumbnail path - construct from channel ID and video ID
            $videoId = $this->firebase_id ?? $this->id;
            $channelFirebaseId = $this->getChannelFirebaseId();
            return $this->baseUrl . '/' . $channelFirebaseId . '/thumbnails/' . $videoId . '.png';
        }
    }

    /**
     * Get channel's firebase_id for URL construction
     * Helper method to avoid code duplication
     */
    protected function getChannelFirebaseId(): string
    {
        if ($this->channel) {
            return $this->channel->firebase_id;
        }
        // Fetch channel's firebase_id directly from DB to avoid loading full model
        $firebaseId = PlatformChannel::where('id', $this->channel_id)->value('firebase_id');
        return $firebaseId ?? (string) $this->channel_id;
    }

    /**
     * Get thumbnail URL - alias for getThumbNail() (compatibility method for views)
     */
    public function getThumbnailUrl()
    {
        return $this->getThumbNail();
    }

    /**
     * Get video duration (compatibility method for views)
     */
    public function getDuration()
    {
        return $this->duration_ms;
    }

    /**
     * Get view count (compatibility method for views)
     * Adds random boosting (500-1000) for videos with <100 views
     */
    public function getViews()
    {
        $views = $this->view_count ?? 0;

        // If video has less than 100 views, boost to random 500-1000
        if ($views < 100) {
            // Use video ID as seed for consistent random number
            mt_srand(crc32('views_' . $this->id));
            $boosted = mt_rand(500, 1000);
            mt_srand(); // Reset seed
            return $boosted;
        }

        return $views;
    }

    /**
     * Get view count - alias for getViews() (compatibility method for views)
     */
    public function getViewsCount()
    {
        return $this->getViews();
    }

    /**
     * Get formatted view count (compatibility method for views)
     * Examples: "1.2K views", "1M views", "523 views"
     */
    public function getFormattedViews()
    {
        $views = $this->getViews();

        if ($views >= 1000000) {
            return number_format($views / 1000000, 1) . 'M';
        } elseif ($views >= 1000) {
            return number_format($views / 1000, 1) . 'K';
        }

        return number_format($views);
    }

    /**
     * Get formatted duration (compatibility method for views)
     * Converts duration_ms to human-readable format (MM:SS or HH:MM:SS)
     */
    public function getFormattedDuration()
    {
        $milliseconds = $this->duration_ms ?? 0;
        $seconds = floor($milliseconds / 1000);

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
        }

        return sprintf('%d:%02d', $minutes, $secs);
    }

    /**
     * Get video URL (compatibility method for views)
     * Returns CloudFront URL for video playback
     */
    public function getVideoUrl()
    {
        if ($this->video_url) {
            // Convert old S3 URLs to CloudFront URLs
            if (str_contains($this->video_url, '.s3-us-west-2.amazonaws.com') ||
                str_contains($this->video_url, '.s3.us-west-2.amazonaws.com')) {
                // Extract path after bucket name
                $path = preg_replace('#^https?://[^/]+/(.+)$#', '$1', $this->video_url);
                return $this->baseUrl . '/' . $path;
            }
            // Check if it's already a full URL
            if (str_starts_with($this->video_url, 'https://') || str_starts_with($this->video_url, 'http://')) {
                return $this->video_url;
            }
            // Construct CloudFront URL from path
            return $this->baseUrl . '/' . $this->video_url;
        }

        // If no video_url, construct default path using channel's firebase_id
        $videoId = $this->firebase_id ?? $this->id;
        $channelFirebaseId = $this->getChannelFirebaseId();

        // Use .mp4 extension if is_mp4 is true, otherwise .m3u8 for HLS streams
        $extension = $this->is_mp4 ? '.mp4' : '.m3u8';
        return $this->baseUrl . '/' . $channelFirebaseId . '/videos/' . $videoId . $extension;
    }

    /**
     * Get audio URL (compatibility method for views)
     * Returns CloudFront URL for audio-only playback
     */
    public function getAudioUrl()
    {
        if ($this->audio_url) {
            // Convert old S3 URLs to CloudFront URLs
            if (str_contains($this->audio_url, '.s3-us-west-2.amazonaws.com') ||
                str_contains($this->audio_url, '.s3.us-west-2.amazonaws.com')) {
                // Extract path after bucket name
                $path = preg_replace('#^https?://[^/]+/(.+)$#', '$1', $this->audio_url);
                return $this->baseUrl . '/' . $path;
            }
            // Check if it's already a full URL
            if (str_starts_with($this->audio_url, 'https://') || str_starts_with($this->audio_url, 'http://')) {
                return $this->audio_url;
            }
            // Construct CloudFront URL from path
            return $this->baseUrl . '/' . $this->audio_url;
        }

        return null;
    }
}
