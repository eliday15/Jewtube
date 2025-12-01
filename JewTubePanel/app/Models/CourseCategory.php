<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * CourseCategory model for courses feature (MySQL-based).
 *
 * This is separate from the main Category model which uses Firebase
 * for the video platform categories.
 */
class CourseCategory extends Model
{
    use HasFactory;

    protected $table = 'categories';

    protected $fillable = [
        'name',
        'enabled',
        'firebase_id',
        'image_url',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    /**
     * Get the courses in this category.
     */
    public function courses()
    {
        return $this->hasMany(Course::class, 'category_id');
    }
}
