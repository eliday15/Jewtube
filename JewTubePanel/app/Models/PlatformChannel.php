<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class PlatformChannel extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    protected $table = "platform_channels";
    protected $baseUrl = "https://dpaskz9rj5m2w.cloudfront.net";

    protected $fillable = [
        "firebase_id",
        "owner_id",
        "channel_name",
        "profile_url",
        "banner_url",
        "description",
        "subscriber_count",
        "fake_subscribers",
        "video_count",
        "total_views",
        "status",
        "rejection_reasons",
        "is_verified",
        "approved_at",
        "recent_upload_time",
    ];

    protected $casts = [
        "subscriber_count" => "integer",
        "fake_subscribers" => "integer",
        "video_count" => "integer",
        "total_views" => "integer",
        "is_verified" => "boolean",
        "approved_at" => "datetime",
        "recent_upload_time" => "datetime",
        "rejection_reasons" => "array",
    ];

    /**
     * Get the channel owner
     */
    public function owner()
    {
        return $this->belongsTo(PlatformUser::class, "owner_id");
    }

    /**
     * Get all videos in this channel
     */
    public function videos()
    {
        return $this->hasMany(PlatformVideo::class, "channel_id");
    }

    /**
     * Get all subscribers
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, "channel_id");
    }

    /**
     * Get all subscribers directly
     */
    public function subscribers()
    {
        return $this->belongsToMany(
            PlatformUser::class,
            "subscriptions",
            "channel_id",
            "user_id",
        )
            ->withTimestamps()
            ->withPivot(["notifications_enabled", "subscribed_at"]);
    }

    /**
     * Check if user is subscribed to this channel
     */
    public function isSubscribedBy($userId)
    {
        return $this->subscriptions()->where("user_id", $userId)->exists();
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
            "objectID" => $this->id,
            "channel_name" => $this->channel_name,
            "description" => $this->description,
            "subscriber_count" => $this->subscriber_count ?? 0,
            "video_count" => $this->video_count ?? 0,
            "is_approved" => $this->status === "approved",
            "profile_url" => $this->getProfileImageUrl(),
        ];
    }

    /**
     * Get the index name for the model.
     *
     * @return string
     */
    public function searchableAs()
    {
        return "all_channels";
    }

    /**
     * Determine if the model should be searchable.
     *
     * @return bool
     */
    public function shouldBeSearchable()
    {
        // Only index approved channels
        return $this->status === "approved";
    }

    // ============================================
    // Compatibility Methods for Views
    // ============================================

    /**
     * Get channel name (compatibility method for views)
     */
    public function getChannelName()
    {
        return $this->attributes["channel_name"] ?? "Unknown Channel";
    }

    /**
     * Get profile image URL (compatibility method for views)
     * Constructs CloudFront URL from channel ID like Firebase Channel model does
     */
    public function getProfileImageUrl()
    {
        // If we have stored profile_url and it's a full URL
        if (
            !empty($this->profile_url) &&
            str_starts_with($this->profile_url, "http")
        ) {
            // Convert old S3 URLs to CloudFront URLs
            if (
                str_contains(
                    $this->profile_url,
                    ".s3-us-west-2.amazonaws.com",
                ) ||
                str_contains($this->profile_url, ".s3.us-west-2.amazonaws.com")
            ) {
                // Extract path after bucket name
                $path = preg_replace(
                    '#^https?://[^/]+/(.+)$#',
                    '$1',
                    $this->profile_url,
                );
                return $this->baseUrl . "/" . $path;
            }
            return $this->profile_url;
        }

        // Construct CloudFront URL from channel ID (primary logic from Firebase model)
        if ($this->id || $this->firebase_id) {
            $channelId = $this->firebase_id ?? $this->id;
            return $this->baseUrl .
                "/" .
                $channelId .
                "/avatar/" .
                $channelId .
                ".png";
        }

        // Fallback to UI Avatars with channel name
        return "https://ui-avatars.com/api/?name=" .
            urlencode($this->attributes["channel_name"] ?? "Channel") .
            "&background=0D8ABC&color=fff";
    }

    /**
     * Get banner image URL (compatibility method for views)
     * Constructs CloudFront URL from channel ID like getProfileImageUrl() does
     */
    public function getBannerUrl()
    {
        // If we have stored banner_url and it's a full URL
        if (
            !empty($this->banner_url) &&
            str_starts_with($this->banner_url, "http")
        ) {
            // Convert old S3 URLs to CloudFront URLs
            if (
                str_contains(
                    $this->banner_url,
                    ".s3-us-west-2.amazonaws.com",
                ) ||
                str_contains($this->banner_url, ".s3.us-west-2.amazonaws.com")
            ) {
                // Extract path after bucket name
                $path = preg_replace(
                    '#^https?://[^/]+/(.+)$#',
                    '$1',
                    $this->banner_url,
                );
                return $this->baseUrl . "/" . $path;
            }
            return $this->banner_url;
        }

        // Construct CloudFront URL from channel ID (similar to profile images)
        if ($this->id || $this->firebase_id) {
            $channelId = $this->firebase_id ?? $this->id;
            return $this->baseUrl .
                "/" .
                $channelId .
                "/banner/" .
                $channelId .
                ".png";
        }

        // Return null if no banner available
        return null;
    }

    /**
     * Get channel description (compatibility method for views)
     */
    public function getDescription()
    {
        return $this->description;
    }

    /**
     * Get subscriber count (compatibility method for views)
     * Queries actual subscriptions from database + fake subscribers for display
     * Adds random boosting (500-1000) for channels with <100 total subscribers (public display only)
     */
    public function getSubscriberCount($includeBoost = true)
    {
        $realCount = $this->subscriptions()->count();
        $fakeCount = $this->fake_subscribers ?? 0;
        $total = $realCount + $fakeCount;

        // If channel has less than 100 subscribers, add boost (500-1000) to the total
        // Only for public display, not for channel management
        if ($includeBoost && $total < 100) {
            // Use channel ID as seed for consistent random number
            mt_srand(crc32("subscriber_" . $this->id));
            $boost = mt_rand(500, 1000);
            mt_srand(); // Reset seed
            return $total + $boost; // ADD boost to real count, don't replace
        }

        return $total;
    }

    /**
     * Get real subscriber count without boost (for channel management)
     */
    public function getRealSubscriberCount()
    {
        return $this->getSubscriberCount(false);
    }

    /**
     * Get video count (compatibility method for views)
     * Returns actual count of videos from relationship
     */
    public function getVideoCount()
    {
        return $this->videos()->count();
    }

    /**
     * Check if channel is verified (compatibility method for views)
     */
    public function isVerified()
    {
        return $this->is_verified ?? false;
    }

    /**
     * Get profile URL - alias for getProfileImageUrl() (compatibility method for views)
     */
    public function getProfileUrl()
    {
        return $this->getProfileImageUrl();
    }

    /**
     * Magic getter for profile_image_url (compatibility with old code)
     */
    public function getProfileImageUrlAttribute()
    {
        return $this->profile_url ??
            "https://ui-avatars.com/api/?name=" .
                urlencode($this->attributes["channel_name"] ?? "Channel") .
                "&background=0D8ABC&color=fff";
    }

    /**
     * Get channel thumbnail - alias for getProfileImageUrl() (compatibility method for views)
     */
    public function getChannelThumbnail()
    {
        return $this->getProfileImageUrl();
    }

    /**
     * Get banner image - alias for getBannerUrl() (compatibility method for views)
     */
    public function getBannerImage()
    {
        return $this->getBannerUrl();
    }

    /**
     * Check if channel is approved (compatibility method for views)
     */
    public function isApproved()
    {
        return $this->status === "approved";
    }

    // ============================================
    // Attribute Accessors for Blade Templates
    // ============================================

    /**
     * Accessor for channelName property
     */
    public function getChannelNameAttribute()
    {
        return $this->getChannelName();
    }

    /**
     * Accessor for channelThumbnail property
     */
    public function getChannelThumbnailAttribute()
    {
        return $this->getChannelThumbnail();
    }

    /**
     * Accessor for videoCount property
     */
    public function getVideoCountAttribute()
    {
        return $this->getVideoCount();
    }

    /**
     * Accessor for subscriberCount property
     */
    public function getSubscriberCountAttribute()
    {
        return $this->getSubscriberCount();
    }
}
