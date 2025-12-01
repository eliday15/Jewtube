# Categories Listing - Code Reference Guide

## Absolute File Paths for Quick Access

### Core Model
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Category.php`

### Controllers to Reference
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/CategoryController.php` - Single category display
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/HomeController.php` - Best grid patterns
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Web/WebController.php` - Admin category methods

### Services
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/Api/CategoryService.php`

### Views to Reference
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/home.blade.php` - Grid design pattern
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/category.blade.php` - Single category page
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/web/categories.blade.php` - Admin category list
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/partials/video-list.blade.php` - Reusable card partial

### Routes Configuration
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/web.php` - All web routes
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/api.php` - API routes

### Layout
- `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/layouts/app.blade.php` - Main layout template

---

## Key Code Snippets

### Category Model Methods Used
```php
// From /app/Models/Category.php

// Get image URL with fallback
$imageUrl = $category->getCategoryImageUrl();

// Get category name (handles legacy field)
$name = $category->getName();

// Get video count
$total = $category->getTotalVideos();

// Get Font Awesome icon
$icon = $category->getIcon();

// Get ordered categories
$ordered = Category::ordered();
```

### HomeController Caching Pattern
From: `/app/Http/Controllers/Platform/HomeController.php` (lines 144-165)

```php
$categories = Cache::remember('platform:categories', 3600, function() {
    $cats = Category::orderBy('name')->values();
    if ($cats->isEmpty()) {
        return collect([
            (object)['id' => '1', 'name' => 'Torah Study'],
            (object)['id' => '2', 'name' => 'Jewish History'],
            // ... more default categories
        ]);
    }
    return $cats;
});
```

### HomeController Grid Pattern
From: `/resources/views/platform/home.blade.php` (lines 10-12)

```blade
<div id="video-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    @include('platform.partials.video-list')
</div>
```

### Responsive Grid Tailwind Classes
```
Mobile (sm):  1 column  - grid-cols-1
Tablet (md):  2 columns - sm:grid-cols-2  lg:grid-cols-3
Desktop (xl): 4 columns - xl:grid-cols-4
Gap:          4px       - gap-4
```

### Video Card Hover Pattern
From: `/resources/views/platform/partials/video-list.blade.php`

```blade
<div class="video-card group cursor-pointer">
    <div class="video-thumbnail-container rounded-lg overflow-hidden bg-gray-200 relative">
        <img class="video-thumbnail transition-opacity duration-200">
        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-10 transition-all duration-200"></div>
    </div>
</div>
```

### Pagination Pattern
From: `/app/Http/Controllers/Platform/HomeController.php` (lines 91-100)

```php
$videos = new \Illuminate\Pagination\LengthAwarePaginator(
    $items,
    $total,
    $perPage,
    $page,
    [
        'path' => $request->url(),
        'pageName' => 'page'
    ]
);

$videos->appends($request->query());
```

---

## Route Definition Pattern

From: `/routes/web.php` (lines 105-166)

```php
Route::name('platform.')->group(function () {
    // Main platform pages
    Route::get('/', [HomeController::class, 'index'])->name('home');
    
    // Category pages
    Route::get('/category/{id}', [CategoryController::class, 'show'])->name('category.show');
    
    // Other routes...
});
```

**To add categories listing page, add:**
```php
Route::get('/categories', [CategoriesController::class, 'index'])->name('categories.index');
```

---

## Category View Helper Methods

### Get Image with Fallback
```php
public function getCategoryImageUrl()
{
    if ($this->imageUrl) {
        return $this->imageUrl;
    }
    return $this->baseUrl . '/categories/avatar/' . $this->id . '.png';
}
// Base URL: https://dpaskz9rj5m2w.cloudfront.net
```

### Icon Mapping
```php
public function getIcon()
{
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
```

---

## Category Controller Pattern

From: `/app/Http/Controllers/Platform/CategoryController.php` (lines 14-106)

```php
public function show($id, Request $request)
{
    try {
        $category = Category::find($id);
        if (!$category) {
            abort(404, 'Category not found');
        }
        
        // Cache with page-based key
        $page = $request->get('page', 1);
        $perPage = 12;
        $cacheKey = "category:{$id}:videos:page:{$page}";
        
        $pageData = Cache::remember($cacheKey, 300, function () use ($category, $page, $perPage) {
            // Get all visible videos
            $allVideos = Video::visible();
            
            // Filter by category name
            $categoryVideos = $allVideos->filter(function ($video) use ($category) {
                return $video->category === $category->getName();
            });
            
            // Sort by upload time (newest first)
            $categoryVideos = $categoryVideos->sortByDesc(function ($video) {
                $time = $video->getUploadTime();
                if ($time instanceof \DateTime || $time instanceof \Carbon\Carbon) {
                    return $time->getTimestamp();
                }
                return 0;
            });
            
            // Manual pagination
            $total = $categoryVideos->count();
            $videos = $categoryVideos->slice(($page - 1) * $perPage, $perPage);
            
            // Fetch related channels
            $channelIds = $videos->map(fn($v) => $v->getChannelId())->unique()->filter();
            
            // ... rest of implementation
            
            return [
                'videos' => $videos,
                'total' => $total,
                'channels' => $channels
            ];
        });
        
        // Handle AJAX vs regular requests
        if ($request->ajax()) {
            return view('platform.partials.video-list', compact('videos', 'channels'))->render();
        }
        
        return view('platform.category', compact('category', 'paginatedVideos', 'channels'));
    } catch (\Exception $e) {
        \Log::error('Category show error: ' . $e->getMessage());
        abort(404, 'Category not found');
    }
}
```

---

## Admin Web Controller Methods

From: `/app/Http/Controllers/Web/WebController.php`

```php
// List categories (lines ~170-210)
public function categories(Request $request)
{
    // Auth check
    if ($this->authService->checkNotLoggedIn('admin')) {
        return redirect('/login?redirect=' . urlencode($realtiveUrl));
    }
    
    // Get courses and categories
    $courses = $this->coursesService->getAllCoursesWithoutEpisodes();
    $categories = $this->categoryService->getAllCategories()->toArray();
    
    // Apply search
    $search = $request->input('search');
    if ($search) {
        $categories = array_filter($categories, function ($category) use ($search) {
            return stripos($category['name'], $search) !== false;
        });
    }
    
    // Pagination (10 per page)
    $collection = collect($categories);
    $currentPage = LengthAwarePaginator::resolveCurrentPage();
    $perPage = $request->input('perPage', 10);
    $paginatedItems = $collection->slice(($currentPage - 1) * $perPage, $perPage)->values();
    
    $categories = new LengthAwarePaginator(
        $paginatedItems,
        $collection->count(),
        $perPage,
        $currentPage,
        ['path' => request()->url(), 'query' => request()->query()]
    );
    
    return view('web.categories', [
        'courses' => $courses,
        'categories' => $categories,
        'perPage' => $perPage,
        'search' => $search
    ]);
}
```

---

## Video List Partial Template

From: `/resources/views/platform/partials/video-list.blade.php` (full file)

This is the reusable component for displaying video cards. Can be adapted for categories.

Key structure:
- Thumbnail container with 16:9 aspect ratio
- Duration badge
- Watch progress bar
- Channel avatar (circular)
- Video title (2-line ellipsis)
- Channel name + verification badge
- View count + time ago
- Three-dot menu

---

## Useful CSS Classes (Tailwind)

### Responsive Grids
```
grid-cols-1       - 1 column (mobile)
sm:grid-cols-2    - 2 columns (tablet)
lg:grid-cols-3    - 3 columns (large)
xl:grid-cols-4    - 4 columns (xl)
gap-4             - 16px gap
```

### Aspect Ratios
```
[aspect-ratio:_16_/_9]    - Videos (56.25% padding-bottom)
[aspect-ratio:_1_/_1]     - Categories (square)
[aspect-ratio:_3_/_4]     - Alternative portrait
```

### Hover Effects
```
group                     - Parent for group-hover
group-hover:scale-105     - Scale on parent hover
group-hover:opacity-50    - Opacity on parent hover
transition-all            - Smooth transitions
duration-300              - 300ms duration
```

### Text Truncation
```
-webkit-line-clamp: 2     - Limit to 2 lines
-webkit-box-orient: vertical
overflow: hidden
text-overflow: ellipsis
```

---

## Next Steps

1. Read `/CATEGORIES_LISTING_ANALYSIS.md` for complete analysis
2. Read `/CATEGORIES_QUICK_REFERENCE.md` for quick facts
3. Create new CategoriesController based on HomeController pattern
4. Create view based on video grid pattern from home.blade.php
5. Add route to web.php
6. Test on multiple devices
7. Implement caching
8. Add search/filter functionality (Phase 2)

