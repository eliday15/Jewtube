<?php

namespace App\Models;

use App\Models\Base\FirebaseModel;

class NormalUser extends FirebaseModel
{
    protected $collection = 'users';

    /**
     * Atributos asignables.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'userId',
        'email',
        'displayName',
        'firstName',
        'lastName',
        'photoURL',
        'bio',
        'language',
        'emailNotifications',
        'subscribeNotifications',
        'commentNotifications',
        'showSubscriptions',
        'showWatchHistory',
        'subscribedTo',
        'watchHistory',
        'likedVideos',
        'dislikedVideos',
        'createdAt',
        'updatedAt',
        // Legacy SQL fields for backward compatibility
        'coins',
        'stripe_id'
    ];

    protected $casts = [
        'emailNotifications' => 'boolean',
        'subscribeNotifications' => 'boolean',
        'commentNotifications' => 'boolean',
        'showSubscriptions' => 'boolean',
        'showWatchHistory' => 'boolean',
        'subscribedTo' => 'array',
        'watchHistory' => 'array',
        'likedVideos' => 'array',
        'dislikedVideos' => 'array',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime'
    ];

    public function getDisplayName()
    {
        return $this->displayName ?? $this->firstName . ' ' . $this->lastName ?? 'User';
    }
}
