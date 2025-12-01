<?php

namespace App\Models;

use App\Models\Base\FirebaseModel;

class Comment extends FirebaseModel
{
    // Must match Flutter app collection name (lowercase)
    protected $collection = 'comments';

    protected $fillable = [
        'id',
        'videoId',        // camelCase (Flutter app uses this)
        'userId',         // camelCase (Flutter app uses this)
        'comment',        // Flutter app uses 'comment' not 'content'
        'likedBy',        // camelCase array field
        'dislikedBy',     // camelCase array field
        'commentTime',    // camelCase timestamp field
        'edited',         // boolean field
        'status'          // approval status: 'underreview', 'approved', 'rejected'
    ];

    protected $casts = [
        // Keep commentTime as string for Flutter compatibility
        'edited' => 'boolean',
        'likedBy' => 'array',
        'dislikedBy' => 'array'
    ];

    public function video()
    {
        return $this->belongsTo(Video::class, 'videoId', 'id');
    }

    public function user()
    {
        return $this->belongsTo(NormalUser::class, 'userId', 'userId');
    }

    // Dynamic likes count based on likedBy array
    public function getLikesCount()
    {
        return count($this->likedBy ?? []);
    }

    // Dynamic dislikes count based on dislikedBy array
    public function getDislikesCount()
    {
        return count($this->dislikedBy ?? []);
    }

    // Check if approved
    public function isApproved()
    {
        return $this->status === 'approved';
    }

    // Check if under review
    public function isUnderReview()
    {
        return $this->status === 'underreview';
    }
}