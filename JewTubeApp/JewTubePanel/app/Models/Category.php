<?php

namespace App\Models;

use App\Models\Base\FirebaseModel;

class Category extends FirebaseModel
{
    protected $collection = 'categories';
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';

    protected $fillable = [
        'categoryName',
        'imageUrl',
        'totalVideos',
        // Legacy fields for compatibility
        'name',
        'enabled',
        'order',
        'icon'
    ];

    protected $casts = [
        'totalVideos' => 'integer',
        'enabled' => 'boolean',
        'order' => 'integer'
    ];

    /**
     * Get category image URL
     */
    public function getCategoryImageUrl()
    {
        if ($this->imageUrl) {
            return $this->imageUrl;
        }
        // Default category image path from CloudFront
        return $this->baseUrl . '/categories/avatar/' . $this->id . '.png';
    }

    /**
     * Get display name (handle both field names)
     */
    public function getName()
    {
        return $this->categoryName ?? $this->name ?? 'Unknown';
    }

    /**
     * Get total videos count
     */
    public function getTotalVideos()
    {
        return $this->totalVideos ?? 0;
    }

    /**
     * Get category icon (for sidebar display)
     */
    public function getIcon()
    {
        // Map category names to icons
        $iconMap = [
            'Torah Study' => 'fas fa-torah',
            'Jewish History' => 'fas fa-history',
            'Kosher Cooking' => 'fas fa-utensils',
            'Hebrew Language' => 'fas fa-language',
            'Jewish Music' => 'fas fa-music',
            'Philosophy' => 'fas fa-brain',
            'Holidays' => 'fas fa-calendar-alt',
            'Kids Content' => 'fas fa-child',
            'Talmud' => 'fas fa-book',
            'Education' => 'fas fa-graduation-cap',
            'Shabbat' => 'fas fa-star-of-david',
            'Prayer' => 'fas fa-pray',
        ];

        $name = $this->getName();
        return $iconMap[$name] ?? 'fas fa-video';
    }

    public function videos()
    {
        return Video::where('category', '==', $this->categoryName ?? $this->name);
    }

    /**
     * Scope to get only enabled categories
     */
    public static function enabled()
    {
        // Since we're using static methods, return all categories
        return static::all();
    }

    /**
     * Scope to order by priority
     */
    public static function ordered()
    {
        $categories = static::all();
        return $categories->sortBy(function ($category) {
            return [$category->order ?? 999, $category->getName()];
        });
    }
}