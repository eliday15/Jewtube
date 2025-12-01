# Video Category Assignment - Remediation Code Examples

## Problem Summary

The current category assignment system uses **strict string matching** which leaves videos unassigned when:
1. Category name has case differences (e.g., "torah study" vs "Torah Study")
2. Category name has whitespace issues (e.g., " Torah Study " vs "Torah Study")
3. Category is missing or NULL in Firebase
4. Category is not in the categories collection

**Result**: Videos with `category_id = NULL` are invisible in category filtering.

---

## Fix #1: Fuzzy Matching Helper Class

**File**: Create `app/Services/CategoryMatchingService.php`

```php
<?php

namespace App\Services;

class CategoryMatchingService
{
    /**
     * Find category ID with fuzzy matching
     * 
     * Tries multiple matching strategies in order:
     * 1. Exact match (fast path)
     * 2. Trimmed match (removes whitespace)
     * 3. Case-insensitive match
     * 4. Returns null if no match
     */
    public static function findCategoryId(?string $categoryName, array $categoryMap): ?int
    {
        if (empty($categoryName)) {
            return null;
        }

        // Strategy 1: Exact match (fast path)
        if (isset($categoryMap[$categoryName])) {
            return $categoryMap[$categoryName];
        }

        // Strategy 2: Trim whitespace
        $trimmed = trim($categoryName);
        if ($trimmed !== $categoryName && isset($categoryMap[$trimmed])) {
            return $categoryMap[$trimmed];
        }

        // Strategy 3: Case-insensitive match
        foreach ($categoryMap as $existingName => $categoryId) {
            if (strtolower($existingName) === strtolower($trimmed)) {
                return $categoryId;
            }
        }

        // No match found
        return null;
    }

    /**
     * Analyze category matching quality
     * Returns statistics about what would/wouldn't match
     */
    public static function analyzeMatching(
        array $firebaseVideos,
        array $categoryMap
    ): array {
        $stats = [
            'total' => count($firebaseVideos),
            'no_category' => 0,
            'exact_match' => 0,
            'trimmed_match' => 0,
            'case_insensitive_match' => 0,
            'no_match' => 0,
        ];

        foreach ($firebaseVideos as $video) {
            $categoryName = $video['category'] ?? null;

            if (empty($categoryName)) {
                $stats['no_category']++;
                continue;
            }

            if (isset($categoryMap[$categoryName])) {
                $stats['exact_match']++;
            } elseif (isset($categoryMap[trim($categoryName)])) {
                $stats['trimmed_match']++;
            } else {
                $found = false;
                foreach ($categoryMap as $existingName => $_) {
                    if (strtolower($existingName) === strtolower(trim($categoryName))) {
                        $stats['case_insensitive_match']++;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $stats['no_match']++;
                }
            }
        }

        return $stats;
    }
}
```

---

## Fix #2: Update MigrateVideosToMySQL Command

**File**: Update `app/Console/Commands/MigrateVideosToMySQL.php`

**Change in transformVideoData() method (around line 166-170)**:

```php
// OLD CODE:
$categoryId = null;
$categoryName = $firebaseVideo['category'] ?? null;
if ($categoryName && isset($this->categoryCache[$categoryName])) {
    $categoryId = $this->categoryCache[$categoryName];
}

// NEW CODE:
$categoryId = null;
$categoryName = $firebaseVideo['category'] ?? null;
if ($categoryName) {
    // Use fuzzy matching instead of strict matching
    $categoryId = \App\Services\CategoryMatchingService::findCategoryId(
        $categoryName,
        $this->categoryCache
    );
}
```

---

## Fix #3: Create Fallback Category

**File**: Create migration `database/migrations/2025_11_04_000000_create_uncategorized_category.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create "Uncategorized" category if it doesn't exist
        $table = 'categories';
        
        if (!Schema::hasTable($table)) {
            return; // Skip if table doesn't exist yet
        }

        \DB::table($table)->updateOrInsert(
            ['name' => 'Uncategorized'],
            [
                'firebase_id' => 'uncategorized',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        // Don't delete uncategorized in rollback
        // Leave it as a safety net
    }
};
```

Run with:
```bash
php artisan migrate
```

---

## Fix #4: Create Remediation Command

**File**: Create `app/Console/Commands/FixUnassignedVideoCategories.php`

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlatformVideo;
use App\Models\PlatformCategory;
use App\Models\Video;
use App\Services\CategoryMatchingService;

class FixUnassignedVideoCategories extends Command
{
    protected $signature = 'fix:unassigned-video-categories {--dry-run}';
    protected $description = 'Fix videos without category assignment using fuzzy matching';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        $this->info('=== Fixing Unassigned Video Categories ===');
        $this->newLine();

        // Step 1: Get unassigned videos
        $this->info('Step 1: Finding unassigned videos...');
        $unassigned = PlatformVideo::whereNull('category_id')->get();
        $this->info("Found {$unassigned->count()} unassigned videos");

        if ($unassigned->isEmpty()) {
            $this->info('✅ All videos have categories assigned!');
            return 0;
        }

        // Step 2: Build category cache
        $this->info('Step 2: Building category cache...');
        $categoryCache = [];
        foreach (PlatformCategory::all() as $cat) {
            $categoryCache[$cat->name] = $cat->id;
        }
        $this->info("Cached " . count($categoryCache) . " categories");

        // Step 3: Attempt to match with fuzzy logic
        $this->info('Step 3: Attempting fuzzy matching...');
        $matched = 0;
        $stillUnmatched = 0;
        $uncategorizedId = null;

        // Get/create uncategorized
        $uncategorized = PlatformCategory::where('name', 'Uncategorized')
            ->orWhere('firebase_id', 'uncategorized')
            ->first();

        if ($uncategorized) {
            $uncategorizedId = $uncategorized->id;
        }

        $bar = $this->output->createProgressBar($unassigned->count());
        $bar->start();

        foreach ($unassigned as $video) {
            $bar->advance();

            // Try to get category from Firebase
            $fbVideo = Video::find($video->firebase_id);
            $categoryName = $fbVideo?->category;

            if ($categoryName) {
                // Try fuzzy matching
                $categoryId = CategoryMatchingService::findCategoryId(
                    $categoryName,
                    $categoryCache
                );

                if ($categoryId) {
                    if (!$dryRun) {
                        $video->category_id = $categoryId;
                        $video->save();
                    }
                    $matched++;
                } else {
                    $stillUnmatched++;
                }
            } else {
                $stillUnmatched++;
            }
        }

        $bar->finish();
        $this->newLine(2);

        // Step 4: Assign remaining to Uncategorized
        if ($stillUnmatched > 0 && $uncategorizedId) {
            $this->info("Step 4: Assigning {$stillUnmatched} to Uncategorized...");

            if (!$dryRun) {
                // Get current unassigned (might be different after fuzzy matching)
                $stillUnassigned = PlatformVideo::whereNull('category_id')->get();
                foreach ($stillUnassigned as $video) {
                    $video->category_id = $uncategorizedId;
                    $video->save();
                }
            }

            $matched += $stillUnmatched;
            $stillUnmatched = 0;
        }

        // Display results
        $this->newLine();
        $this->info('═════════════════════════════════════════════');
        $this->info('📊 Results');
        $this->info('═════════════════════════════════════════════');
        $this->info("✅ Fuzzy matched: {$matched}");
        $this->info("⚠️  Still unassigned: {$stillUnmatched}");

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN - no changes were made');
            $this->info('Run without --dry-run to apply changes');
        }

        return 0;
    }
}
```

Run with:
```bash
# Dry run first to see what would change
php artisan fix:unassigned-video-categories --dry-run

# Then apply the fix
php artisan fix:unassigned-video-categories
```

---

## Fix #5: Create Verification Command

**File**: Create `app/Console/Commands/VerifyCategoryAssignment.php`

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlatformVideo;
use App\Models\PlatformCategory;

class VerifyCategoryAssignment extends Command
{
    protected $signature = 'verify:category-assignment';
    protected $description = 'Verify category assignment coverage and statistics';

    public function handle()
    {
        $this->info('═════════════════════════════════════════════');
        $this->info('📊 Category Assignment Verification');
        $this->info('═════════════════════════════════════════════');
        $this->newLine();

        // Total counts
        $totalVideos = PlatformVideo::count();
        $withCategory = PlatformVideo::whereNotNull('category_id')->count();
        $withoutCategory = PlatformVideo::whereNull('category_id')->count();
        $coverage = ($totalVideos > 0) ? ($withCategory / $totalVideos) * 100 : 0;

        $this->info('📹 Video Counts:');
        $this->line("  Total videos: {$totalVideos}");
        $this->line("  With category: {$withCategory}");
        $this->line("  Without category: {$withoutCategory}");
        $this->newLine();

        // Coverage percentage
        if ($coverage >= 95) {
            $this->info("✅ Coverage: {$coverage}%");
        } elseif ($coverage >= 80) {
            $this->warn("⚠️  Coverage: {$coverage}%");
        } else {
            $this->error("❌ Coverage: {$coverage}%");
        }

        $this->newLine();

        // Per-category breakdown
        $this->info('📂 Videos per Category:');
        $categories = PlatformCategory::withCount('videos')
            ->orderByDesc('videos_count')
            ->get();

        foreach ($categories as $cat) {
            $this->line("  {$cat->name}: {$cat->videos_count} videos");
        }

        $this->newLine();

        // Unassigned sample
        if ($withoutCategory > 0) {
            $this->warn('⚠️  Sample of unassigned videos:');
            $samples = PlatformVideo::whereNull('category_id')
                ->limit(5)
                ->get();

            foreach ($samples as $video) {
                $this->line("  - {$video->video_title} (ID: {$video->firebase_id})");
            }

            if ($withoutCategory > 5) {
                $this->line("  ... and " . ($withoutCategory - 5) . " more");
            }
        }

        $this->newLine();
        $this->info('═════════════════════════════════════════════');

        return $coverage >= 95 ? 0 : 1;
    }
}
```

Run with:
```bash
php artisan verify:category-assignment
```

---

## Fix #6: Update Video Model (Optional)

**File**: Update `app/Models/Video.php`

Add optional category validation:

```php
/**
 * Check if video has valid category
 * Used for videos where category is required
 */
public function hasValidCategory(): bool
{
    return !empty($this->category) && $this->category !== 'Uncategorized';
}

/**
 * Get category with fallback
 */
public function getCategoryOrFallback(string $fallback = 'Uncategorized'): string
{
    return !empty($this->category) ? $this->category : $fallback;
}
```

---

## Fix #7: Update PlatformVideo Model

**File**: Update `app/Models/PlatformVideo.php`

Enable the category relationship:

```php
/**
 * Get the category for this video
 */
public function platformCategory()
{
    return $this->belongsTo(PlatformCategory::class, 'category_id');
}

/**
 * Get category name with fallback
 */
public function getCategoryName(): string
{
    return $this->platformCategory?->name ?? 'Uncategorized';
}

/**
 * Scope: only videos with assigned categories
 */
public function scopeWithCategory($query)
{
    return $query->whereNotNull('category_id');
}

/**
 * Scope: only videos without assigned categories
 */
public function scopeWithoutCategory($query)
{
    return $query->whereNull('category_id');
}
```

---

## Application Steps

### Step 1: Add the Service Class (5 minutes)
```bash
# Create the CategoryMatchingService
# See: Fix #1
```

### Step 2: Create Migration (5 minutes)
```bash
php artisan make:migration create_uncategorized_category
# Copy code from Fix #3
```

### Step 3: Create Commands (10 minutes)
```bash
php artisan make:command FixUnassignedVideoCategories
php artisan make:command VerifyCategoryAssignment
# Copy code from Fix #4 and Fix #5
```

### Step 4: Update Migration Command (5 minutes)
```bash
# Edit MigrateVideosToMySQL.php
# Replace category matching logic (Fix #2)
```

### Step 5: Update Models (5 minutes)
```bash
# Update Video.php (Fix #6)
# Update PlatformVideo.php (Fix #7)
```

### Step 6: Run & Verify (10 minutes)
```bash
# Run migration
php artisan migrate

# Run verification BEFORE fix
php artisan verify:category-assignment

# Run fix (dry-run first)
php artisan fix:unassigned-video-categories --dry-run
php artisan fix:unassigned-video-categories

# Verify AFTER fix
php artisan verify:category-assignment
```

---

## Expected Results

### Before Fix:
```
📊 Category Assignment Verification
📹 Video Counts:
  Total videos: 900
  With category: 850
  Without category: 50
⚠️  Coverage: 94.44%

⚠️  Sample of unassigned videos:
  - Lecture on Torah Study (ID: abc123)
  - Jewish History Basics (ID: def456)
```

### After Fix:
```
📊 Category Assignment Verification
📹 Video Counts:
  Total videos: 900
  With category: 900
  Without category: 0
✅ Coverage: 100%

📂 Videos per Category:
  Torah Study: 350 videos
  Jewish History: 200 videos
  Uncategorized: 50 videos
  ...
```

---

## Rollback Plan

If something goes wrong:

```bash
# Rollback migration
php artisan migrate:rollback

# Restore from backup (if available)
# Reset category_id to NULL
php artisan tinker
# Then:
PlatformVideo::query()->update(['category_id' => null]);
```

