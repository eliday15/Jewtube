<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformComment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "platform_comments";

    protected $fillable = [
        "firebase_id",
        "video_id",
        "user_id",
        "parent_id",
        "comment_text",
        "edited",
        "like_count",
        "status",
        "rejection_reason",
    ];

    protected $casts = [
        "like_count" => "integer",
        "edited" => "boolean",
    ];

    /**
     * Get the video this comment belongs to
     */
    public function video()
    {
        return $this->belongsTo(PlatformVideo::class, "video_id");
    }

    /**
     * Get the user who wrote this comment
     */
    public function user()
    {
        return $this->belongsTo(PlatformUser::class, "user_id");
    }

    /**
     * Get the parent comment (for nested comments)
     */
    public function parent()
    {
        return $this->belongsTo(PlatformComment::class, "parent_id");
    }

    /**
     * Get all replies to this comment
     */
    public function replies()
    {
        return $this->hasMany(PlatformComment::class, "parent_id");
    }

    /**
     * Get all likes for this comment
     */
    public function likes()
    {
        return $this->hasMany(CommentLike::class, "comment_id");
    }

    /**
     * Check if this is a top-level comment
     */
    public function isTopLevel(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * Check if this is a nested/reply comment
     */
    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    /**
     * Get all nested comments (replies and their replies recursively)
     */
    public function allReplies()
    {
        return $this->replies()->with("allReplies");
    }

    /**
     * Accessor for backward compatibility with Firebase field name 'comment'
     */
    public function getCommentAttribute(): ?string
    {
        return $this->comment_text;
    }

    /**
     * Accessor for backward compatibility with Firebase field name 'commentTime'
     */
    public function getCommentTimeAttribute()
    {
        return $this->created_at;
    }

    /**
     * Accessor for backward compatibility with Firebase field name 'userId'
     */
    public function getUserIdAttribute()
    {
        return $this->attributes["user_id"] ?? null;
    }

    /**
     * Accessor for backward compatibility with Firebase field name 'videoId'
     */
    public function getVideoIdAttribute()
    {
        return $this->attributes["video_id"] ?? null;
    }
}
