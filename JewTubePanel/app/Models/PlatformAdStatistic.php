<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformAdStatistic extends Model
{
    use HasFactory;

    protected $table = 'platform_ad_statistics';

    protected $fillable = [
        'ad_id',
        'user_id',
        'event_type',
        'event_time',
        'user_agent',
        'ip_address',
        'device_type',
        'platform',
    ];

    protected $casts = [
        'event_time' => 'datetime',
    ];

    /**
     * Get the ad this statistic belongs to
     */
    public function ad()
    {
        return $this->belongsTo(PlatformAd::class, 'ad_id');
    }

    /**
     * Get the user who triggered this event (if logged in)
     */
    public function user()
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    /**
     * Scope to get impressions only
     */
    public function scopeImpressions($query)
    {
        return $query->where('event_type', 'impression');
    }

    /**
     * Scope to get clicks only
     */
    public function scopeClicks($query)
    {
        return $query->where('event_type', 'click');
    }

    /**
     * Scope to filter by date range
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('event_time', [$startDate, $endDate]);
    }
}
