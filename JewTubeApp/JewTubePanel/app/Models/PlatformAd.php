<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformAd extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'platform_ads';

    protected $fillable = [
        'firebase_id',
        'title',
        'image_url',
        'video_url',
        'is_video',
        'link_url',
        'ad_type',
        'created_by',
        'is_active',
        'is_approved',
        'impression_count',
        'click_count',
        'click_through_rate',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'is_video' => 'boolean',
        'is_active' => 'boolean',
        'is_approved' => 'boolean',
        'impression_count' => 'integer',
        'click_count' => 'integer',
        'click_through_rate' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Get the user who created this ad
     */
    public function creator()
    {
        return $this->belongsTo(PlatformUser::class, 'created_by');
    }

    /**
     * Get all statistics for this ad
     */
    public function statistics()
    {
        return $this->hasMany(PlatformAdStatistic::class, 'ad_id');
    }

    /**
     * Get impressions for this ad
     */
    public function impressions()
    {
        return $this->hasMany(PlatformAdStatistic::class, 'ad_id')
            ->where('event_type', 'impression');
    }

    /**
     * Get clicks for this ad
     */
    public function clicks()
    {
        return $this->hasMany(PlatformAdStatistic::class, 'ad_id')
            ->where('event_type', 'click');
    }

    /**
     * Increment impression count
     */
    public function recordImpression(?int $userId = null, ?string $userAgent = null, ?string $ipAddress = null): void
    {
        $this->increment('impression_count');
        $this->updateClickThroughRate();

        // Create detailed statistic record
        PlatformAdStatistic::create([
            'ad_id' => $this->id,
            'user_id' => $userId,
            'event_type' => 'impression',
            'user_agent' => $userAgent,
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * Increment click count
     */
    public function recordClick(?int $userId = null, ?string $userAgent = null, ?string $ipAddress = null): void
    {
        $this->increment('click_count');
        $this->updateClickThroughRate();

        // Create detailed statistic record
        PlatformAdStatistic::create([
            'ad_id' => $this->id,
            'user_id' => $userId,
            'event_type' => 'click',
            'user_agent' => $userAgent,
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * Update click-through rate
     */
    protected function updateClickThroughRate(): void
    {
        if ($this->impression_count > 0) {
            $ctr = ($this->click_count / $this->impression_count) * 100;
            $this->update(['click_through_rate' => round($ctr, 2)]);
        }
    }

    /**
     * Get media URL (image or video)
     */
    public function getMediaUrl(): ?string
    {
        return $this->is_video ? $this->video_url : $this->image_url;
    }

    /**
     * Check if ad is currently active (considering date range)
     */
    public function isCurrentlyActive(): bool
    {
        if (!$this->is_active || !$this->is_approved) {
            return false;
        }

        $now = now();

        if ($this->start_date && $now->lt($this->start_date)) {
            return false; // Not started yet
        }

        if ($this->end_date && $now->gt($this->end_date)) {
            return false; // Already ended
        }

        return true;
    }

    /**
     * Scope to get only active ads
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('is_approved', true);
    }

    /**
     * Scope to get image ads only
     */
    public function scopeImages($query)
    {
        return $query->where('is_video', false);
    }

    /**
     * Scope to get video ads only
     */
    public function scopeVideos($query)
    {
        return $query->where('is_video', true);
    }

    /**
     * Scope to filter by ad type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('ad_type', $type);
    }

    /**
     * Scope to get ads within date range
     */
    public function scopeScheduled($query)
    {
        $now = now();
        return $query->where(function($q) use ($now) {
            $q->whereNull('start_date')
              ->orWhere('start_date', '<=', $now);
        })->where(function($q) use ($now) {
            $q->whereNull('end_date')
              ->orWhere('end_date', '>=', $now);
        });
    }
}
