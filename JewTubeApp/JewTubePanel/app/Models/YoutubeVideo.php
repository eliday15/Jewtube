<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YoutubeVideo extends Model
{
    protected $fillable = [
        'youtube_video_id',
        'title',
        'thumbnail_url',
        'video_url',
        'channel_id',
        'channel_name',
        'slug',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];
}