<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lecture extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_id',
        'title',
        'speaker_name_first',
        'speaker_name_last',
        'speaker_title',
        'video_url',
        'audio_url',
        'video_duration',
        'thumbnail_url',
        'slug',
        'date_recorded',
        'date_to_show',
        'female',
        'language_name',
    ];
}
