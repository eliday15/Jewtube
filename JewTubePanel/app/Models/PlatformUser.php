<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformUser extends Model implements Authenticatable
{
    use HasFactory, SoftDeletes;

    /**
     * Get the name of the unique identifier for the user.
     */
    public function getAuthIdentifierName()
    {
        return 'firebase_uid';
    }

    /**
     * Get the unique identifier for the user.
     */
    public function getAuthIdentifier()
    {
        return $this->firebase_uid;
    }

    /**
     * Get the password for the user.
     * Firebase handles passwords, so we return null.
     */
    public function getAuthPassword()
    {
        return null;
    }

    /**
     * Get the token value for the "remember me" session.
     */
    public function getRememberToken()
    {
        return null;
    }

    /**
     * Set the token value for the "remember me" session.
     */
    public function setRememberToken($value)
    {
        // Not applicable for Firebase authentication
    }

    /**
     * Get the column name for the "remember me" token.
     */
    public function getRememberTokenName()
    {
        return null;
    }

    /**
     * Get the name of the unique identifier for authentication display.
     */
    public function getAuthPasswordName()
    {
        return null;
    }

    protected $table = 'platform_users';

    protected $fillable = [
        'firebase_uid',
        'email',
        'email_verified_at',
        'first_name',
        'last_name',
        'display_name',
        'photo_url',
        'bio',
        'language',
        'theme',
        'email_notifications',
        'subscribe_notifications',
        'comment_notifications',
        'show_subscriptions',
        'show_watch_history',
        'is_admin',
        'stripe_id',
        'coins',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'email_notifications' => 'boolean',
        'subscribe_notifications' => 'boolean',
        'comment_notifications' => 'boolean',
        'show_subscriptions' => 'boolean',
        'show_watch_history' => 'boolean',
        'is_admin' => 'boolean',
        'coins' => 'integer',
    ];

    /**
     * Get all channels owned by this user
     */
    public function channels()
    {
        return $this->hasMany(PlatformChannel::class, 'owner_id');
    }

    /**
     * Get all subscriptions (channels subscribed to)
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'user_id');
    }

    /**
     * Get all subscribed channels directly
     */
    public function subscribedChannels()
    {
        return $this->belongsToMany(PlatformChannel::class, 'subscriptions', 'user_id', 'channel_id')
            ->withTimestamps()
            ->withPivot(['notifications_enabled', 'subscribed_at']);
    }

    /**
     * Get user's watch history
     */
    public function watchHistory()
    {
        return $this->hasMany(WatchHistory::class, 'user_id');
    }

    /**
     * Get user's video likes
     */
    public function videoLikes()
    {
        return $this->hasMany(VideoLike::class, 'user_id');
    }

    /**
     * Get user's comments
     */
    public function comments()
    {
        return $this->hasMany(PlatformComment::class, 'user_id');
    }

    /**
     * Get user's comment likes
     */
    public function commentLikes()
    {
        return $this->hasMany(CommentLike::class, 'user_id');
    }

    /**
     * Get user's photo URL
     */
    public function getPhotoURL()
    {
        return $this->photo_url;
    }

    /**
     * Get user's display name
     */
    public function getDisplayName()
    {
        return $this->display_name ?? $this->email;
    }

    /**
     * Get user's email
     */
    public function getEmail()
    {
        return $this->email;
    }
}
