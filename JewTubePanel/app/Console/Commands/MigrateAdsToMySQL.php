<?php

namespace App\Console\Commands;

use App\Models\PlatformAd;
use App\Services\Api\FirestoreRestService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class MigrateAdsToMySQL extends Command
{
    protected $signature = 'migrate:ads-to-mysql {--dry-run : Run without saving to database}';
    protected $description = 'Migrate ads data from Firestore to MySQL';

    protected FirestoreRestService $firestore;

    public function __construct()
    {
        parent::__construct();
        $this->firestore = new FirestoreRestService();
    }

    public function handle()
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE - No data will be saved');
        }

        $this->info('🚀 Starting ads migration from Firestore to MySQL...');

        try {
            // Get ads from Firestore using REST API
            $this->info('📥 Fetching ads from Firestore...');
            $ads = $this->firestore->getDocuments('advertisements');
            $totalAds = count($ads);

            if ($totalAds == 0) {
                $this->info('ℹ️  No ads found in Firestore. Nothing to migrate.');
                return Command::SUCCESS;
            }

            $this->info("Found {$totalAds} ads in Firebase");
            $this->newLine();

            $migrated = 0;
            $skipped = 0;
            $errors = 0;

            $bar = $this->output->createProgressBar($totalAds);
            $bar->start();

            foreach ($ads as $ad) {
                $firebaseId = $ad['_firestore_id'] ?? null;

                if (!$firebaseId) {
                    $errors++;
                    $bar->advance();
                    continue;
                }

                try {
                    // Check if already migrated
                    if (!$isDryRun && PlatformAd::where('firebase_id', $firebaseId)->exists()) {
                        $skipped++;
                        $bar->advance();
                        continue;
                    }

                    // Parse timestamps
                    $createdAt = $this->parseTimestamp($ad['timestamp'] ?? null);
                    $startDate = $this->parseTimestamp($ad['start_date'] ?? null);
                    $endDate = $this->parseTimestamp($ad['end_date'] ?? null);

                    // Prepare ad data
                    $adData = [
                        'firebase_id' => $firebaseId,
                        'title' => $ad['title'] ?? 'Untitled Ad',
                        'image_url' => $ad['image_url'] ?? null,
                        'video_url' => $ad['video_url'] ?? null,
                        'is_video' => $ad['is_video'] ?? false,
                        'link_url' => $ad['link_url'] ?? '',
                        'ad_type' => $ad['ad_type'] ?? 'browser',
                        'is_active' => $ad['is_active'] ?? true,
                        'impressions' => $ad['impressions'] ?? 0,
                        'clicks' => $ad['clicks'] ?? 0,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'created_at' => $createdAt ?? now(),
                        'updated_at' => now(),
                    ];

                    if (!$isDryRun) {
                        PlatformAd::create($adData);
                    }

                    $migrated++;

                } catch (\Exception $e) {
                    $errors++;
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            $this->info('📊 Migration Summary:');
            $this->table(
                ['Status', 'Count'],
                [
                    ['Migrated', $migrated],
                    ['Skipped (already exists)', $skipped],
                    ['Errors', $errors],
                ]
            );

            if ($isDryRun) {
                $this->warn('🔍 This was a DRY RUN - no data was saved');
                $this->info('💡 Run without --dry-run to actually migrate the data');
            } else {
                $this->info('✨ Ads migration complete!');
                $mysqlCount = PlatformAd::count();
                $this->info("MySQL platform_ads table now has {$mysqlCount} records");
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('❌ Migration failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Parse timestamp to Carbon instance.
     */
    private function parseTimestamp($timestamp): ?Carbon
    {
        if (!$timestamp) {
            return null;
        }

        try {
            if (is_string($timestamp)) {
                return Carbon::parse($timestamp);
            }

            if (is_numeric($timestamp)) {
                return Carbon::createFromTimestamp($timestamp);
            }

            if (is_array($timestamp) && isset($timestamp['_seconds'])) {
                return Carbon::createFromTimestamp($timestamp['_seconds']);
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
