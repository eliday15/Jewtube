<?php

namespace App\Models;

use App\Services\Api\S3Service;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'price',
        'thumbnail_path',
        'inside_thumbnail_path',
        'trailer_path',
        'description',
        'published',
        'active',
        'episode_order',
        'category_id',
    ];

    public function category()
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    public function episodes()
    {
        return $this->hasMany(Episode::class);
    }

    /**
     * Obtener episodios en el orden definido por episode_order.
     *
     * @return \Illuminate\Support\Collection
     */
    public function orderedEpisodes()
    {
        if (!$this->episode_order) {
            // Devuelve los episodios ordenados por created_at si episode_order no está definido
            return $this->episodes()->orderBy('created_at', 'asc')->get();
        }

        $order = json_decode($this->episode_order, true);

        $s3Service = resolve(S3Service::class);

        // Devuelve los episodios ordenados según el array de IDs en $order
        $episodes = Episode::whereIn('id', $order)
            ->get()
            ->sortBy(function ($episode) use ($order) {
                return array_search($episode->id, $order);
            })->map(function ($episode) use ($s3Service) { // Utiliza la variable $s3Service
                $thumbnail_path = $episode->thumbnail_path;
                
                // Always use S3
                $episode->image = $s3Service->generateTemporaryUrl($thumbnail_path, '1 hour');
                
                return $episode; // Devuelve el episodio modificado
            });

        return $episodes;
    }

    /**
     * Relación many-to-many con User.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'normal_user_course')
                    ->withTimestamps()
                    ->withPivot('purchase_date');
    }
}
