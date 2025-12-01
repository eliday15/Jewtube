<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use Illuminate\Support\Facades\DB;

class SyncVideoUrlsFast extends Command
{
    protected $signature = 'videos:sync-urls-fast';

    protected $description = 'Fast sync of video URLs from Firestore to MySQL using batch updates';

    public function handle(): int
    {
        $this->info('🚀 Fast Video URL Sync from Firestore to MySQL');
        $this->newLine();

        // Step 1: Fetch all videos from Firestore
        $this->info('📥 Fetching videos from Firestore...');
        $firestore = new FirestoreRestService();
        $firestoreVideos = $firestore->getDocuments('all_videos');
        $this->info('✅ Loaded ' . count($firestoreVideos) . ' videos from Firestore');

        // Step 2: Build a map of firebase_id => videoURL
        $this->info('🔄 Building URL map...');
        $urlMap = [];
        foreach ($firestoreVideos as $video) {
            $id = $video['_firestore_id'] ?? null;
            $url = $video['videoURL'] ?? $video['videourl'] ?? null;
            if ($id && $url) {
                $urlMap[$id] = $url;
            }
        }
        $this->info('✅ Found ' . count($urlMap) . ' videos with URLs');
        $this->newLine();

        // Step 3: Update MySQL in batches using raw SQL for maximum speed
        $this->info('📤 Updating MySQL database...');

        $batchSize = 500;
        $totalUpdated = 0;
        $chunks = array_chunk($urlMap, $batchSize, true);

        $bar = $this->output->createProgressBar(count($chunks));
        $bar->start();

        foreach ($chunks as $chunk) {
            // Build CASE statement for batch update
            $cases = [];
            $ids = [];

            foreach ($chunk as $firebaseId => $url) {
                $escapedUrl = addslashes($url);
                $escapedId = addslashes($firebaseId);
                $cases[] = "WHEN firebase_id = '{$escapedId}' THEN '{$escapedUrl}'";
                $ids[] = "'{$escapedId}'";
            }

            if (!empty($cases)) {
                $caseStatement = implode(' ', $cases);
                $idList = implode(',', $ids);

                $sql = "UPDATE platform_videos
                        SET video_url = CASE {$caseStatement} END,
                            has_valid_file = 1,
                            updated_at = NOW()
                        WHERE firebase_id IN ({$idList})";

                $affected = DB::update($sql);
                $totalUpdated += $affected;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // Step 4: Mark videos without URLs as invalid
        $this->info('🔄 Marking videos without URLs as invalid...');
        $markedInvalid = DB::update("
            UPDATE platform_videos
            SET has_valid_file = 0, updated_at = NOW()
            WHERE video_url IS NULL OR video_url = ''
        ");
        $this->info("✅ Marked {$markedInvalid} videos as invalid (no URL)");

        // Summary
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Sync Complete!');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Videos updated: {$totalUpdated}");
        $this->info("❌ Videos marked invalid: {$markedInvalid}");

        // Show URL distribution
        $stats = DB::select("
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN video_url LIKE '%cloudfront.net%' THEN 1 ELSE 0 END) as cloudfront,
                SUM(CASE WHEN video_url LIKE '%backblazeb2.com%' THEN 1 ELSE 0 END) as backblaze,
                SUM(CASE WHEN video_url LIKE '%youtube%' THEN 1 ELSE 0 END) as youtube,
                SUM(CASE WHEN has_valid_file = 1 THEN 1 ELSE 0 END) as valid,
                SUM(CASE WHEN has_valid_file = 0 THEN 1 ELSE 0 END) as invalid
            FROM platform_videos
        ");

        if ($stats) {
            $s = $stats[0];
            $this->newLine();
            $this->info('📊 URL Distribution:');
            $this->info("  CloudFront: {$s->cloudfront}");
            $this->info("  Backblaze B2 (TorahAnytime): {$s->backblaze}");
            $this->info("  YouTube: {$s->youtube}");
            $this->info("  Valid files: {$s->valid}");
            $this->info("  Invalid files: {$s->invalid}");
        }

        return 0;
    }
}
