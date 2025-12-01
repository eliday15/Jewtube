<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'subscriptions';

    protected $fillable = [
        'user_id',
        'channel_id',
        'notifications_enabled',
        'subscribed_at',
    ];

    protected $casts = [
        'notifications_enabled' => 'boolean',
        'subscribed_at' => 'datetime',
    ];

    /**
     * Get the user who subscribed
     */
    public function user()
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    /**
     * Get the channel that was subscribed to
     */
    public function channel()
    {
        return $this->belongsTo(PlatformChannel::class, 'channel_id');
    }

    /**
     * Check if notifications are enabled for this subscription
     */
    public function hasNotificationsEnabled(): bool
    {
        return $this->notifications_enabled === true;
    }

    /**
     * Enable notifications for this subscription
     */
    public function enableNotifications(): void
    {
        $this->update(['notifications_enabled' => true]);
    }

    /**
     * Disable notifications for this subscription
     */
    public function disableNotifications(): void
    {
        $this->update(['notifications_enabled' => false]);
    }
}
