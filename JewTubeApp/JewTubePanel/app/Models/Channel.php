<?php

namespace App\Models;

use App\Models\Base\FirebaseModel;

class Channel extends FirebaseModel
{
    protected $collection = 'channels';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';

    protected $fillable = [
        // Actual Firestore fields (lowercase)
        'channelname',
        'profileurl',
        'owner',
        'subscriberlist',
        'fakeSubscribers',
        'status',
        'rejectionReasonList',
        'createdAt',
        'approvedAt',
        'recentUploadTime',
        // Legacy fields for compatibility
        'channelName',
        'channelDescription',
        'channelThumbnail',
        'channelBanner',
        'ownerId',
        'ownerName',
        'subscribersCount',
        'videosCount',
        'totalViews',
        'isApproved',
        'isVerified',
        'isSuspended',
        'categoryId',
        'socialLinks',
        'about'
    ];

    protected $casts = [
        'subscribersCount' => 'integer',
        'videosCount' => 'integer',
        'totalViews' => 'integer',
        'createdAt' => 'datetime',
        'approvedAt' => 'datetime',
        'recentUploadTime' => 'datetime',
        'isApproved' => 'boolean',
        'isVerified' => 'boolean',
        'isSuspended' => 'boolean',
        'socialLinks' => 'array'
    ];

    public function owner()
    {
        return $this->belongsTo(NormalUser::class, 'ownerId', 'id');
    }

    public function videos()
    {
        return $this->hasMany(Video::class, 'channelId', 'id');
    }

    public function subscribers()
    {
        return $this->hasMany(Subscription::class, 'channelId', 'id');
    }

    public function scopeApproved($query)
    {
        return $query->where('isApproved', true);
    }

    public function scopeActive($query)
    {
        return $query->where('isSuspended', false);
    }

    public function incrementSubscribers()
    {
        $this->increment('subscribersCount');
        $this->save();
    }

    public function decrementSubscribers()
    {
        if ($this->subscribersCount > 0) {
            $this->decrement('subscribersCount');
            $this->save();
        }
    }

    // Getter methods for compatibility with controllers
    public function getOwnerId()
    {
        // Try lowercase Firestore field first, then legacy field
        return $this->owner ?? $this->ownerId ?? '';
    }

    public function getChannelName()
    {
        // Try lowercase Firestore field first, then legacy field
        return $this->channelname ?? $this->channelName ?? 'Unnamed Channel';
    }

    public function getChannelThumbnail()
    {
        // If channel has an ID, construct CloudFront CDN URL
        if ($this->id) {
            return $this->baseUrl . '/' . $this->id . '/avatar/' . $this->id . '.png';
        }

        // Fallback to UI Avatars with channel name
        $channelName = $this->getChannelName();
        return 'https://ui-avatars.com/api/?name=' . urlencode($channelName) . '&background=0D8ABC&color=fff';
    }

    public function getSubscriberCount()
    {
        // Calculate from actual Firestore data: subscriberlist array + fakeSubscribers
        $realSubscribers = 0;
        if (isset($this->subscriberlist) && is_array($this->subscriberlist)) {
            $realSubscribers = count($this->subscriberlist);
        }

        $fakeCount = $this->fakeSubscribers ?? 0;
        $total = $realSubscribers + $fakeCount;

        // Fallback to legacy field if no Firestore data
        $total = $total > 0 ? $total : ($this->subscribersCount ?? 0);

        // If still 0, generate random subscriber count between 500-1000
        if ($total === 0) {
            // Use channel ID as seed for consistent random number
            $seed = crc32($this->id ?? 'default');
            mt_srand($seed);
            $total = mt_rand(500, 1000);
            mt_srand(); // Reset seed
        }

        return $total;
    }

    public function getVideoCount()
    {
        // Return cached video count field
        // This avoids expensive real-time queries that fetch all videos
        $count = $this->videosCount ?? 0;

        // If 0, generate a random count for display purposes (500-1000)
        // Similar to subscriber count fallback logic
        if ($count === 0) {
            $seed = crc32($this->id ?? 'default');
            mt_srand($seed);
            $count = mt_rand(5, 50); // Reasonable video count range
            mt_srand(); // Reset seed
        }

        return $count;
    }

    public function isVerified()
    {
        return $this->isVerified ?? false;
    }

    public function isApproved()
    {
        // Firestore uses 'status' field with values: 'approved', 'pending', 'rejected'
        return ($this->status ?? 'pending') === 'approved';
    }

    public function getDescription()
    {
        return $this->channelDescription ?? $this->description ?? $this->about ?? '';
    }

    public function getBannerImage()
    {
        // If channel has explicit banner field
        if ($this->channelBanner) {
            return $this->channelBanner;
        }

        // Construct CloudFront CDN URL if channel has ID
        if ($this->id) {
            return $this->baseUrl . '/' . $this->id . '/banner/' . $this->id . '.png';
        }

        return null;
    }
}