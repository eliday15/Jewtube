<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Course;
use App\Models\Episode;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register() {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS in production OR when request comes through HTTPS proxy
        if (app()->environment('production') || request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Share categories with all platform views
        View::composer('platform.layouts.*', function ($view) {
            try {
                // Get categories from Firebase
                $categories = Category::ordered()->values();

                // If no categories in Firebase, use sample data
                if ($categories->isEmpty()) {
                    $categories = collect([
                        new Category(['id' => 'torah-study', 'categoryName' => 'Torah Study', 'totalVideos' => 0]),
                        new Category(['id' => 'jewish-history', 'categoryName' => 'Jewish History', 'totalVideos' => 0]),
                        new Category(['id' => 'kosher-cooking', 'categoryName' => 'Kosher Cooking', 'totalVideos' => 0]),
                        new Category(['id' => 'hebrew-language', 'categoryName' => 'Hebrew Language', 'totalVideos' => 0]),
                        new Category(['id' => 'jewish-music', 'categoryName' => 'Jewish Music', 'totalVideos' => 0]),
                        new Category(['id' => 'philosophy', 'categoryName' => 'Philosophy', 'totalVideos' => 0]),
                        new Category(['id' => 'holidays', 'categoryName' => 'Holidays', 'totalVideos' => 0]),
                        new Category(['id' => 'kids-content', 'categoryName' => 'Kids Content', 'totalVideos' => 0]),
                    ]);
                }

                $view->with('categories', $categories);
            } catch (\Exception $e) {
                \Log::error('Failed to load categories: ' . $e->getMessage());
                $view->with('categories', collect());
            }
        });
    }
}
