# Category 0 Videos - Code Location Reference

## Exact File Locations and Line Numbers

### 1. CategoryController.php - The Problematic Query

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/CategoryController.php`

**Lines 13-35** (The entire show() method):

```php
public function show($id, Request $request)
{
    try {
        // Get category from Firebase (Category model still uses Firebase)
        $category = Category::find($id);  // Line 17: Firebase lookup ✓

        if (!$category) {
            abort(404, 'Category not found');
        }

        // Cache complete category page data for 5 minutes (300 seconds)
        $page = $request->get('page', 1);
        $perPage = 12;
        $cacheKey = "category:{$id}:videos:page:{$page}";

        $paginatedVideos = Cache::remember($cacheKey, 300, function () use ($id, $page, $perPage) {
            // Query videos from MySQL with eager loading
            return PlatformVideo::with('channel')
                ->where('is_public', true)
                ->where('category_id', $id)  // Line 32: ✗ PROBLEMATIC
                ->orderByDesc('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
        });

        // Check if it's an AJAX request for infinite scroll
        if ($request->ajax()) {
            return view('platform.partials.video-list', compact('paginatedVideos'))->render();
        }

        return view('platform.category', compact('category', 'paginatedVideos'));

    } catch (\Exception $e) {
        \Log::error('Category show error: ' . $e->getMessage());
        abort(404, 'Category not found');
    }
}
```

**Issue**: Line 32 uses `$id` (Firebase string ID) but MySQL expects integer ID

---

### 2. PlatformVideo.php - The Model

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/PlatformVideo.php`

**Lines 13-38** (Table and fillable properties):

```php
class PlatformVideo extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'platform_videos';  // Line 13: MySQL table
    protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';

    protected $fillable = [
        'firebase_id',
        'channel_id',
        'category_id',  // Line 19: Expects integer (MySQL FK)
        'video_title',
        'description',
        // ... more fields
    ];
```

**Key Point**: The `$table` is MySQL, but the controller passes Firebase IDs to queries

---

### 3. Category.php - Firebase Model

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Models/Category.php`

**Lines 7-9** (Model definition):

```php
class Category extends FirebaseModel  // Line 7: Uses Firebase
{
    protected $collection = 'categories';  // Line 9: Firestore collection
    // ...
}
```

**Key Point**: Category extends FirebaseModel, so `$category->id` is a Firebase document ID (string)

---

### 4. Migration Schema - platform_videos Table

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/database/migrations/2025_10_30_214927_create_platform_videos_table.php`

**Lines 19-22** (Foreign key constraint):

```php
// Foreign Keys
$table->foreignId('channel_id')->constrained('platform_channels')->onDelete('cascade')->onUpdate('cascade');
$table->foreignId('category_id')->nullable()  // Line 21: Integer FK to MySQL categories
    ->constrained('categories')
    ->onDelete('set null')
    ->onUpdate('cascade');
```

**Key Point**: `foreignId('category_id')` creates an integer column, NOT a string column

---

### 5. Migration Script - MigrateVideosToMySQL.php

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Console/Commands/MigrateVideosToMySQL.php`

#### Section A: cacheCategories() - Lines 252-278

```php
protected function cacheCategories(): void  // Line 252
{
    // Try to get categories from MySQL first
    try {
        $categories = \DB::table('categories')->get();  // Line 256: MySQL categories table
        foreach ($categories as $category) {
            $name = $category->name ?? $category->categoryName ?? null;  // Line 258
            if ($name) {
                $this->categoryCache[$name] = $category->id;  // Line 260: Maps name => MySQL ID
            }
        }
    } catch (\Exception $e) {
        // Fallback to Firebase categories...
    }
}
```

**Result**: `categoryCache['Torah Study'] = 1` (integer)

#### Section B: transformVideoData() - Lines 165-170

```php
// Map category name to MySQL ID (nullable)
$categoryId = null;
$categoryName = $firebaseVideo['category'] ?? null;  // Line 167: Name from Firebase
if ($categoryName && isset($this->categoryCache[$categoryName])) {
    $categoryId = $this->categoryCache[$categoryName];  // Line 169: Gets MySQL integer ID
}
```

**Result**: Stores MySQL integer ID in `category_id`

#### Section C: transformVideoData() - Lines 176-201

```php
return [
    'firebase_id' => $firebaseId,
    'channel_id' => $channel->id,  // MySQL integer ID
    'category_id' => $categoryId,  // Line 179: MySQL integer ID (e.g., 1, 2, 3)
    'video_title' => $firebaseVideo['videoTitle'] ?? 'Untitled Video',
    // ...
];
```

**Key Point**: Migration stores MySQL integer IDs in the database

---

### 6. MySQL categories Table Structure

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/database/migrations/2024_12_14_015241_create_categories_table.php`

```php
Schema::create('categories', function (Blueprint $table) {  // Line 11
    $table->id();                              // Line 12: Auto-increment integer
    $table->string('name');                    // Line 13: Category name
    $table->boolean('enabled')->default(true);  // Line 14
    $table->timestamps();
});
```

**Sample data**:
```
id  | name                | enabled | created_at            | updated_at
1   | Torah Study         | true    | 2024-10-30 10:00:00   | 2024-10-30 10:00:00
2   | Jewish History      | true    | 2024-10-30 10:00:00   | 2024-10-30 10:00:00
3   | Kosher Cooking      | true    | 2024-10-30 10:00:00   | 2024-10-30 10:00:00
```

---

### 7. Route Definition - web.php

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/routes/web.php`

**Line**: Category route definition (location varies)

```php
Route::get('/category/{id}', [CategoryController::class, 'show'])->name('category.show');
```

**What happens**: 
- `{id}` = Firebase category ID (string) passed from view
- Example URL: `/category/XbRd1gYSqIRBBVj5tr5N`

---

### 8. Category Blade Template

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/categories.blade.php`

**Line 17**:

```blade
<a href="{{ route('platform.home', ['category' => $category->id]) }}" 
   class="category-card group cursor-pointer">
```

**What happens**:
- Passes `$category->id` (Firebase string ID)
- Example: `category=XbRd1gYSqIRBBVj5tr5N`

---

### 9. Category Show View

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/resources/views/platform/category.blade.php`

**Line 14**:

```blade
{{ number_format($paginatedVideos->total()) }} {{ $paginatedVideos->total() == 1 ? 'video' : 'videos' }}
```

**What happens**: Displays the count from the query result (0 because query found nothing)

---

## Data Type Comparison

### At Each Stage

| Stage | File | Line | Type | Value |
|-------|------|------|------|-------|
| **Route Parameter** | web.php | - | String | "XbRd1gYSqIRBBVj5tr5N" |
| **Controller Receives** | CategoryController.php | 13 | String | "XbRd1gYSqIRBBVj5tr5N" |
| **Firebase Category Lookup** | CategoryController.php | 17 | String | "XbRd1gYSqIRBBVj5tr5N" ✓ |
| **MySQL Query Parameter** | CategoryController.php | 32 | String | "XbRd1gYSqIRBBVj5tr5N" |
| **Database Column Type** | PlatformVideo model | 19 | Integer | 1, 2, 3... |
| **Migration Maps** | MigrateVideosToMySQL.php | 260 | Integer | 1, 2, 3... |
| **Query Executes** | CategoryController.php | 32 | String → Integer (coercion) | "XbRd1gYSqIRBBVj5tr5N" → 0 |
| **Query Result** | CategoryController.php | 32 | Integer | 0 rows |

---

## The Problem in One Picture

```
┌─────────────────────────────────────────────────────────────────┐
│                     CATEGORY DISPLAY FLOW                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  View (categories.blade.php:17)                                 │
│  └─> Passes: $category->id = "XbRd1gYSqIRBBVj5tr5N"  (String)  │
│                                                                  │
│  Route (web.php)                                                │
│  └─> Receives: $id = "XbRd1gYSqIRBBVj5tr5N"  (String)           │
│                                                                  │
│  Controller (CategoryController.php:17)                         │
│  ├─> Line 17: Category::find($id)  ✓ WORKS                     │
│  │           Uses Firebase lookup                               │
│  │           Returns: Category object                           │
│  │                                                              │
│  └─> Line 32: PlatformVideo::where('category_id', $id)  ✗ FAILS│
│              Tries to match String against Integer column       │
│              "XbRd1gYSqIRBBVj5tr5N" ≠ 1 (or 2, 3...)           │
│              Type coercion: "XbRd1gYSqIRBBVj5tr5N" → 0          │
│              Finds: 0 videos                                    │
│                                                                  │
│  View (category.blade.php:14)                                   │
│  └─> Displays: 0 videos found                                   │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## Files Involved in the Issue

### Core Files
1. **CategoryController.php** - Lines 13-35
   - Receives Firebase ID but queries MySQL with it

2. **PlatformVideo.php** - Lines 13-38
   - Model for MySQL platform_videos table
   - Expects integer category_id

3. **Category.php** - Lines 7-9
   - Firebase model
   - Returns string IDs

4. **platform_videos migration** - Lines 19-22
   - Defines category_id as integer FK

5. **categories migration** - Lines 11-14
   - Defines categories table with integer ID

6. **MigrateVideosToMySQL.php** - Lines 165-170, 252-278
   - Shows how category_id is mapped to integers during migration

### Template/Route Files
7. **categories.blade.php** - Line 17
   - Passes Firebase category ID to route

8. **category.blade.php** - Line 14
   - Displays video count (0)

9. **web.php** - Category route
   - Receives Firebase ID from template

---

## How to Verify the Issue

### Check the Query Execution
Add this debug code in CategoryController::show():

```php
// Before the query
\Log::info('Category Query Debug', [
    'id_received' => $id,
    'id_type' => gettype($id),
    'expected_type' => 'integer (from MySQL)',
    'actual_type' => 'string (from Firebase)'
]);

// After the query
$paginatedVideos = Cache::remember($cacheKey, 300, function () use ($id, $page, $perPage) {
    $query = PlatformVideo::with('channel')
        ->where('is_public', true)
        ->where('category_id', $id);
    
    \Log::info('SQL Query', [
        'query' => $query->toSql(),
        'bindings' => $query->getBindings()
    ]);
    
    return $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);
});
```

### Check Database Data
```sql
-- See what IDs are in the database
SELECT DISTINCT category_id FROM platform_videos;
-- Result: 1, 2, 3, 4 (integers)

-- See what's being queried
SELECT * FROM platform_videos WHERE category_id = 'XbRd1gYSqIRBbbVj5tr5N';
-- Result: 0 rows (no match because string converted to 0)

SELECT * FROM platform_videos WHERE category_id = 0;
-- Result: 0 rows (no category has ID 0)
```

