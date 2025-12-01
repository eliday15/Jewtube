<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WatchHistory extends Model
{
    protected $table = 'watch_history';

    protected $fillable = [
        'user_id',
        'video_id',
        'watch_duration_ms',
        'video_position_ms',
        'completed',
        'watched_at',
    ];

    protected $casts = [
        'watch_duration_ms' => 'integer',
        'video_position_ms' => 'integer',
        'completed' => 'boolean',
        'watched_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who watched the video
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    /**
     * Get the video that was watched
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(PlatformVideo::class, 'video_id');
    }

    /**
     * Get watch duration in seconds (for display)
     */
    public function getWatchDurationSeconds(): ?int
    {
        return $this->watch_duration_ms ? (int) ($this->watch_duration_ms / 1000) : null;
    }

    /**
     * Get video position in seconds (for display)
     */
    public function getVideoPositionSeconds(): ?int
    {
        return $this->video_position_ms ? (int) ($this->video_position_ms / 1000) : null;
    }

    /**
     * Calculate watch percentage if we have both duration and video duration
     */
    public function getWatchPercentage(): ?float
    {
        if (!$this->watch_duration_ms || !$this->video || !$this->video->duration_ms) {
            return null;
        }

        $percentage = ($this->watch_duration_ms / $this->video->duration_ms) * 100;
        return round($percentage, 2);
    }

    /**
     * Check if user watched most of the video (>80%)
     */
    public function isSubstantiallyWatched(): bool
    {
        $percentage = $this->getWatchPercentage();
        return $percentage !== null && $percentage > 80;
    }

    /**
     * Format watched_at for display
     */
    public function getWatchedAtFormatted(): string
    {
        return $this->watched_at->diffForHumans();
    }

    /**
     * Scope: Get watch history for a specific user
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Get watch history for a specific video
     */
    public function scopeForVideo($query, int $videoId)
    {
        return $query->where('video_id', $videoId);
    }

    /**
     * Scope: Get completed watches only
     */
    public function scopeCompleted($query)
    {
        return $query->where('completed', true);
    }

    /**
     * Scope: Get recent watch history
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('watched_at', '>=', now()->subDays($days));
    }
}
