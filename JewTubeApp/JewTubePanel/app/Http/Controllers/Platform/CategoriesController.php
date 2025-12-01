<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class CategoriesController extends Controller
{
    /**
     * Display all categories in a grid view
     */
    public function index()
    {
        try {
            // Cache categories for 1 hour (3600 seconds)
            $categories = Cache::remember('platform:categories:all', 3600, function() {
                return Category::where('enabled', '==', true)
                    ->orderBy('order')
                    ->get();
            });

            return view('platform.categories', compact('categories'));

        } catch (\Exception $e) {
            \Log::error('Categories page error: ' . $e->getMessage());

            // Return empty categories on error
            $categories = collect([]);
            return view('platform.categories', compact('categories'));
        }
    }
}
