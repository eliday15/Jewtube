<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Category; // Firestore
use App\Models\PlatformCategory; // MySQL
use App\Models\PlatformVideo;

class MigrateCategoriesToMySQL extends Command
{
    protected $signature = 'migrate:categories-to-mysql {--dry-run}';
    protected $description = 'Migrate categories from Firestore to MySQL and update video category_id';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
        }

        $this->info('=== Category Migration from Firestore to MySQL ===');
        $this->newLine();

        // Step 1: Migrate categories
        $this->info('📋 Step 1: Migrating categories...');
        $categoryMap = $this->migrateCategories($dryRun);

        if (empty($categoryMap)) {
            $this->error('❌ No categories found in Firestore or migration failed');
            return 1;
        }

        $this->info("✅ Migrated " . count($categoryMap) . " categories");
        $this->newLine();

        // Step 2: Update video category_id
        $this->info('📹 Step 2: Updating video category assignments...');
        $updated = $this->updateVideoCategoryIds($categoryMap, $dryRun);

        $this->newLine();
        $this->info("✅ Updated category_id for {$updated} videos");

        if ($dryRun) {
            $this->newLine();
            $this->warn('⚠️  This was a DRY RUN - no actual changes were made');
            $this->info('Run without --dry-run to apply changes');
        } else {
            $this->newLine();
            $this->info('🎉 Migration complete!');
        }

        return 0;
    }

    /**
     * Migrate categories from Firestore to MySQL
     * Returns array mapping Firebase category name => MySQL ID
     */
    private function migrateCategories($dryRun)
    {
        $firestoreCategories = Category::all();
        $categoryMap = [];

        $this->info("Found {$firestoreCategories->count()} categories in Firestore");

        foreach ($firestoreCategories as $category) {
            $name = $category->categoryName ?? $category->name;

            if (empty($name)) {
                $this->warn("⚠️  Skipping category with no name (ID: {$category->id})");
                continue;
            }

            if ($dryRun) {
                $this->line("  - Would create: {$name}");
                // For dry run, simulate an ID
                $categoryMap[$name] = rand(1, 100);
            } else {
                // Check if category already exists
                $existing = PlatformCategory::where('name', $name)->first();

                if ($existing) {
                    // Update image_url if it's null and available in Firestore
                    $imageUrl = $category->imageUrl ?? $category->image_url ?? null;
                    if ($imageUrl && !$existing->image_url) {
                        $existing->update(['image_url' => $imageUrl]);
                        $this->line("  - Updated image_url: {$name} (ID: {$existing->id})");
                    } else {
                        $this->line("  - Exists: {$name} (ID: {$existing->id})");
                    }
                    $categoryMap[$name] = $existing->id;
                } else {
                    // Create new category
                    $platformCategory = PlatformCategory::create([
                        'name' => $name,
                        'image_url' => $category->imageUrl ?? $category->image_url ?? null,
                        'enabled' => $category->enabled ?? true,
                        'firebase_id' => $category->id
                    ]);

                    $this->line("  - Created: {$name} (ID: {$platformCategory->id})");
                    $categoryMap[$name] = $platformCategory->id;
                }
            }
        }

        return $categoryMap;
    }

    /**
     * Update video category_id based on Firebase category name
     * Uses FirestoreRestService to avoid memory issues with large datasets
     */
    private function updateVideoCategoryIds($categoryMap, $dryRun)
    {
        $updated = 0;
        $notFound = 0;
        $batchSize = 100;

        // Get total count
        $total = PlatformVideo::count();

        if ($total == 0) {
            $this->info("No videos to process");
            return 0;
        }

        $this->info("Processing {$total} videos...");

        // Process MySQL videos in batches and fetch Firebase data only for those
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $firestore = new \App\Services\Api\FirestoreRestService();

        PlatformVideo::chunk($batchSize, function($videos) use ($categoryMap, $firestore, $dryRun, &$updated, &$notFound, $bar) {
            foreach ($videos as $video) {
                $bar->advance();

                if (empty($video->firebase_id)) {
                    $notFound++;
                    continue;
                }

                try {
                    // Fetch only this specific video from Firebase
                    $firebaseVideo = $firestore->getDocument('videos', $video->firebase_id);
                    $categoryName = $firebaseVideo['category'] ?? null;

                    if (empty($categoryName)) {
                        $notFound++;
                        continue;
                    }

                    // Find MySQL category ID
                    if (isset($categoryMap[$categoryName])) {
                        $categoryId = $categoryMap[$categoryName];

                        if (!$dryRun) {
                            $video->category_id = $categoryId;
                            $video->save();
                        }

                        $updated++;
                    } else {
                        $notFound++;
                    }
                } catch (\Exception $e) {
                    $notFound++;
                }
            }
        });

        $bar->finish();
        $this->newLine();

        if ($notFound > 0) {
            $this->warn("⚠️  {$notFound} videos have no category or category not found in mapping");
        }

        return $updated;
    }
}
