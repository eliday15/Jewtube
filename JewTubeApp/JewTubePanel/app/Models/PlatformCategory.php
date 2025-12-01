<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlatformCategory extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'categories';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'enabled',
        'firebase_id'
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'enabled' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get videos in this category
     */
    public function videos()
    {
        return $this->hasMany(PlatformVideo::class, 'category_id');
    }

    /**
     * Scope for enabled categories
     */
    public function scopeEnabled($query)
    {
        return $query->where('enabled', true);
    }

    /**
     * Get category name (for compatibility with Firebase Category model)
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * Get category icon (hardcoded mapping for now)
     */
    public function getIcon()
    {
        // Icon mapping based on category name
        $iconMap = [
            'Torah Classes' => 'fas fa-book-open',
            'Daily Dose' => 'fas fa-calendar-day',
            'Watch Your Eyes' => 'fas fa-eye',
            'For Women' => 'fas fa-female',
            'Reflexiones' => 'fas fa-lightbulb',
            'Music' => 'fas fa-music',
            'Perashat Hashabua' => 'fas fa-scroll',
            'Asking The Rabbi' => 'fas fa-question-circle',
            'Tishá Be\'av' => 'fas fa-pray',
            'ERETZ ISRAEL 🇮🇱' => 'fas fa-flag',
            'Chanukah' => 'fas fa-menorah',
            'Rosh Hashana' => 'fas fa-apple-alt',
            'Yom Kippur' => 'fas fa-pray',
            'Documentaries' => 'fas fa-film',
            'Entretainament' => 'fas fa-laugh',
            'NATURE' => 'fas fa-tree',
            'JewTube Originals' => 'fas fa-star',
            'World of Kids' => 'fas fa-child',
            'Recipes' => 'fas fa-utensils',
            'Other' => 'fas fa-folder',
            'Movies' => 'fas fa-film',
            'Sukkot' => 'fas fa-home',
            'Shavuot' => 'fas fa-torah',
            'Lag Baomer' => 'fas fa-fire',
            'Purim' => 'fas fa-mask',
            'Pesach' => 'fas fa-bread-slice',
        ];

        return $iconMap[$this->name] ?? 'fas fa-folder';
    }
}
