<?php

namespace App\Providers;

use App\Models\PlatformCategory;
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
        if (
            app()->environment("production") ||
            request()->isSecure() ||
            request()->header("X-Forwarded-Proto") === "https"
        ) {
            \Illuminate\Support\Facades\URL::forceScheme("https");
        }

        // Share categories with all platform views
        View::composer("platform.layouts.*", function ($view) {
            try {
                // Get categories from MySQL
                $categories = PlatformCategory::enabled()
                    ->orderBy("name")
                    ->get();

                $view->with("categories", $categories);
            } catch (\Exception $e) {
                \Log::error("Failed to load categories: " . $e->getMessage());
                $view->with("categories", collect());
            }
        });
    }
}
