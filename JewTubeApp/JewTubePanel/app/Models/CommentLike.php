<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentLike extends Model
{
    protected $table = 'comment_likes';

    protected $fillable = [
        'user_id',
        'comment_id',
        'like_type',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who liked/disliked the comment
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    /**
     * Get the comment that was liked/disliked
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(PlatformComment::class, 'comment_id');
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
     * Scope: Get likes for a specific comment
     */
    public function scopeForComment($query, int $commentId)
    {
        return $query->where('comment_id', $commentId);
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
