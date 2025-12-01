<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlatformVideo;
use App\Services\Api\FirestoreRestService;

class MigrateVideoUrls extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:video-urls
                            {--limit=100 : Number of videos to process}
                            {--verify : Verify URLs before saving}
                            {--batch-size=50 : Number of videos per batch}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate video URLs from Firebase Firestore to MySQL';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $firestore = new FirestoreRestService();
        $limit = (int) $this->option('limit');
        $verify = $this->option('verify');
        $batchSize = (int) $this->option('batch-size');

        // Get videos with NULL video_url
        $totalVideosWithoutUrl = PlatformVideo::whereNull('video_url')->count();

        $this->info("Total videos without URL: {$totalVideosWithoutUrl}");
        $this->info("Processing up to {$limit} videos...");
        $this->newLine();

        $videos = PlatformVideo::whereNull('video_url')
            ->limit($limit)
            ->get();

        if ($videos->isEmpty()) {
            $this->info('No videos to migrate!');
            return Command::SUCCESS;
        }

        $bar = $this->output->createProgressBar($videos->count());
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
        $bar->setMessage('Starting...');

        $updated = 0;
        $failed = 0;
        $skipped = 0;
        $errors = [];

        foreach ($videos as $video) {
            $bar->setMessage("Processing video #{$video->id} ({$video->firebase_id})");

            try {
                // Get video data from Firebase
                $firebaseData = $firestore->getDocument('all_videos', $video->firebase_id);

                if ($firebaseData && isset($firebaseData['videoURL'])) {
                    $videoUrl = $firebaseData['videoURL'];

                    // Optional: Verify URL is accessible
                    if ($verify) {
                        $headers = @get_headers($videoUrl, 1);
                        if (!$headers || (!str_contains($headers[0], '200') && !str_contains($headers[0], '302'))) {
                            $this->newLine();
                            $this->warn("Skipping video #{$video->id}: URL not accessible - {$videoUrl}");
                            $errors[] = "Video #{$video->id}: URL not accessible";
                            $skipped++;
                            $bar->advance();
                            continue;
                        }
                    }

                    // Update MySQL
                    $video->video_url = $videoUrl;
                    $video->save();

                    $updated++;
                } else {
                    $errors[] = "Video #{$video->id}: No videoURL in Firebase (firebase_id: {$video->firebase_id})";
                    $failed++;
                }
            } catch (\Exception $e) {
                $this->newLine();
                $this->error("Error processing video #{$video->id}: " . $e->getMessage());
                $errors[] = "Video #{$video->id}: {$e->getMessage()}";
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // Summary
        $this->info('=== Migration Summary ===');
        $this->info("✅ Successfully updated: {$updated}");
        if ($skipped > 0) {
            $this->warn("⚠️  Skipped (unverifiable): {$skipped}");
        }
        if ($failed > 0) {
            $this->error("❌ Failed: {$failed}");
        }

        // Show remaining videos
        $remainingVideosWithoutUrl = PlatformVideo::whereNull('video_url')->count();
        $this->newLine();
        $this->info("📊 Remaining videos without URL: {$remainingVideosWithoutUrl}");

        // Show errors if any
        if (!empty($errors) && count($errors) <= 20) {
            $this->newLine();
            $this->warn('Error details:');
            foreach ($errors as $error) {
                $this->line("  - {$error}");
            }
        } elseif (count($errors) > 20) {
            $this->newLine();
            $this->warn("Too many errors (" . count($errors) . ") to display. Check logs for details.");
        }

        return Command::SUCCESS;
    }
}
