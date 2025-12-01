<?php

namespace App\Models;

use App\Models\Base\FirebaseModel;

class Video extends FirebaseModel
{
    protected $collection = 'all_videos';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';

    protected $fillable = [
        'videoTitle',
        'videoURL',
        'audioURL',
        'thumbNail',
        'channelID',
        'channelName',
        'channelImage',
        'category',
        'language',
        'videoduration',
        'views',
        'uploadTime',
        'isPublic',
        'isMp4',
        'random',
        // Legacy fields for compatibility
        'title',
        'description',
        'thumbnailUrl',
        'channelId',
        'duration',
        'uploadTimestamp',
        'isApproved',
        'isPrivate',
        'isDeleted'
    ];

    protected $casts = [
        'uploadTime' => 'datetime',
        'views' => 'integer',
        'videoduration' => 'float',
        'isPublic' => 'boolean',
        'isMp4' => 'boolean',
        'random' => 'integer'
    ];

    public function channel()
    {
        return $this->belongsTo(Channel::class, 'channelID', 'id');
    }

    /**
     * Get thumbnail URL (handles different thumbnail sources)
     */
    public function getThumbnailUrl()
    {
        if ($this->thumbNail) {
            // Check if thumbnail is from TorahAnytime
            if (str_starts_with($this->thumbNail, 'https://ta-lectures')) {
                return $this->thumbNail;
            }
            // Check if thumbnail is from YouTube
            if (str_starts_with($this->thumbNail, 'https://i.ytimg.com')) {
                return $this->thumbNail;
            }
            // AWS S3/CloudFront thumbnail
            $parts = explode('/', $this->thumbNail);
            $thumbId = str_replace('.png', '', end($parts));
            return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $thumbId . '.png';
        } else {
            // Default thumbnail path
            return $this->baseUrl . '/' . $this->channelID . '/thumbnails/' . $this->id . '.png';
        }
    }

    /**
     * Get video URL
     */
    public function getVideoUrl()
    {
        if ($this->videoURL) {
            // Check if video is from TorahAnytime
            if (str_starts_with($this->videoURL, 'https://ta-lectures')) {
                return $this->videoURL;
            }
        }
        return $this->baseUrl . '/' . $this->channelID . '/videos/' . $this->id . '.mp4';
    }

    /**
     * Get channel avatar URL
     */
    public function getChannelAvatarUrl()
    {
        if ($this->channelImage) {
            return $this->baseUrl . '/' . $this->channelID . '/avatar/' . $this->channelID . '.png';
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->channelName) . '&background=0D8ABC&color=fff';
    }

    /**
     * Format duration from milliseconds to HH:MM:SS or MM:SS
     */
    public function getFormattedDuration()
    {
        if (!$this->videoduration) {
            return '';
        }

        $totalSeconds = floor($this->videoduration / 1000);
        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);
        $seconds = $totalSeconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
        }
        return sprintf('%d:%02d', $minutes, $seconds);
    }

    /**
     * Get formatted views count
     */
    public function getFormattedViews()
    {
        // Use getViewsCount() to apply minimum view count logic
        $views = $this->getViewsCount();

        if ($views >= 1000000) {
            return number_format($views / 1000000, 1) . 'M';
        } elseif ($views >= 1000) {
            return number_format($views / 1000, 1) . 'K';
        }

        return number_format($views);
    }

    public function scopeVisible($query)
    {
        return $query->where('isPublic', '!=', false);
    }

    // Map Flutter field names to display values
    public function getTitle()
    {
        return $this->videoTitle ?? $this->title ?? 'Untitled';
    }

    public function getChannelId()
    {
        return $this->channelID ?? $this->channelId ?? '';
    }

    public function getChannelName()
    {
        return $this->channelName ?? '';
    }

    public function getUploadTime()
    {
        return $this->uploadTime ?? $this->uploadTimestamp ?? now();
    }

    public function getUploadTimeCarbon()
    {
        $uploadTime = $this->getUploadTime();

        // Handle Unix timestamps (integers)
        if (is_int($uploadTime) || is_float($uploadTime)) {
            return \Carbon\Carbon::createFromTimestamp($uploadTime);
        }

        // Handle string timestamps (ISO 8601 format)
        if (is_string($uploadTime)) {
            return \Carbon\Carbon::parse($uploadTime);
        }

        // Handle DateTime objects
        if ($uploadTime instanceof \DateTime && !$uploadTime instanceof \Carbon\Carbon) {
            return \Carbon\Carbon::instance($uploadTime);
        }

        // Already a Carbon instance or null
        return $uploadTime;
    }

    public function getViewsCount()
    {
        $views = $this->views ?? 0;

        // If 0 views, generate random view count between 500-1000
        if ($views === 0) {
            // Use video ID as seed for consistent random number
            $seed = crc32($this->id ?? 'default');
            mt_srand($seed);
            $views = mt_rand(500, 1000);
            mt_srand(); // Reset seed
        }

        return $views;
    }

    public function getViewCount()
    {
        return $this->getViewsCount();
    }

    public function getDuration()
    {
        return $this->videoduration ?? $this->duration ?? 0;
    }

    /**
     * Check if video has all required fields to be displayed
     * Filters out corrupted/incomplete videos
     *
     * @return bool
     */
    public function isComplete()
    {
        // Check title is not empty and not "Untitled"
        $title = $this->getTitle();
        if (empty($title) || $title === 'Untitled') {
            return false;
        }

        // Check channel ID exists
        if (empty($this->getChannelId())) {
            return false;
        }

        // Check thumbnail exists
        if (empty($this->thumbNail)) {
            return false;
        }

        // Check duration is valid (greater than 0)
        if ($this->getDuration() <= 0) {
            return false;
        }

        // Check upload time exists and is reasonable
        if (empty($this->getUploadTime())) {
            return false;
        }

        // Validate upload time is reasonable
        try {
            $uploadCarbon = $this->getUploadTimeCarbon();

            if ($uploadCarbon) {
                // Check if upload time is in the future
                if ($uploadCarbon->isFuture()) {
                    return false;
                }

                // Check if upload time is before year 2000 (likely corrupted timestamp)
                if ($uploadCarbon->year < 2000) {
                    return false;
                }

                // Check if upload time is less than 10 seconds ago (suspicious "0 seconds ago" videos)
                // This filters out videos with corrupted/invalid timestamps showing as "just now"
                if ($uploadCarbon->diffInSeconds(now()) < 10) {
                    return false;
                }
            } else {
                return false;
            }
        } catch (\Exception $e) {
            // If any error parsing the timestamp, consider it invalid
            return false;
        }

        return true;
    }
}