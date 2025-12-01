<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoLike extends Model
{
    protected $table = 'video_likes';

    protected $fillable = [
        'user_id',
        'video_id',
        'like_type',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who liked/disliked the video
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    /**
     * Get the video that was liked/disliked
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(PlatformVideo::class, 'video_id');
    }

    /**
     * Check if this is a like (not a dislike)
     */
    public function isLike(): bool
    {
        return $this->like_type === 'like';
    }

    /**
     * Check if this is a dislike (not a like)
     */
    public function isDislike(): bool
    {
        return $this->like_type === 'dislike';
    }

    /**
     * Scope: Get only likes
     */
    public function scopeLikes($query)
    {
        return $query->where('like_type', 'like');
    }

    /**
     * Scope: Get only dislikes
     */
    public function scopeDislikes($query)
    {
        return $query->where('like_type', 'dislike');
    }

    /**
     * Scope: Get likes for a specific user
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Get likes for a specific video
     */
    public function scopeForVideo($query, int $videoId)
    {
        return $query->where('video_id', $videoId);
    }

    /**
     * Toggle like type (like ↔ dislike)
     */
    public function toggle(): void
    {
        $this->like_type = $this->like_type === 'like' ? 'dislike' : 'like';
        $this->save();
    }
}
