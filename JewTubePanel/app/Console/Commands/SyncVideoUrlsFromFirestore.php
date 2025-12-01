<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlatformVideo;
use App\Services\Api\FirestoreRestService;
use Illuminate\Support\Facades\Http;

class SyncVideoUrlsFromFirestore extends Command
{
    protected $signature = 'videos:sync-urls-from-firestore
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of videos to process (0 = all)}
                            {--verify : Verify URLs are accessible before saving}
                            {--batch-size=100 : Number of videos per batch}';

    protected $description = 'Sync video URLs from Firestore to MySQL and validate accessibility';

    protected FirestoreRestService $firestore;
    protected int $synced = 0;
    protected int $skipped = 0;
    protected int $notFound = 0;
    protected int $invalid = 0;
    protected int $errors = 0;
    protected array $errorLog = [];

    public function __construct()
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->firestore = new FirestoreRestService();
        $dryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $verify = $this->option('verify');
        $batchSize = (int) $this->option('batch-size');

        $this->info('🔄 Syncing Video URLs from Firestore to MySQL');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        $this->info('Verify URLs: ' . ($verify ? 'YES' : 'NO'));
        $this->newLine();

        // Get videos from MySQL that need URL sync
        $query = PlatformVideo::query()
            ->where('is_deleted', false);

        if ($limit > 0) {
            $query->limit($limit);
        }

        $totalVideos = $query->count();
        $this->info("Found {$totalVideos} videos to process");
        $this->newLine();

        // Fetch all Firestore videos into memory for faster lookup
        $this->info('📥 Fetching videos from Firestore...');
        $firestoreVideos = $this->firestore->getDocuments('all_videos');
        $firestoreMap = [];
        foreach ($firestoreVideos as $video) {
            $id = $video['_firestore_id'] ?? null;
            if ($id) {
                $firestoreMap[$id] = $video;
            }
        }
        $this->info('✅ Loaded ' . count($firestoreMap) . ' videos from Firestore');
        $this->newLine();

        // Process videos
        $bar = $this->output->createProgressBar($totalVideos);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - Synced: %synced% | Invalid: %invalid%');
        $bar->setMessage('0', 'synced');
        $bar->setMessage('0', 'invalid');
        $bar->start();

        $query->chunk($batchSize, function ($videos) use ($firestoreMap, $dryRun, $verify, $bar) {
            foreach ($videos as $video) {
                $this->processVideo($video, $firestoreMap, $dryRun, $verify);
                $bar->setMessage((string) $this->synced, 'synced');
                $bar->setMessage((string) $this->invalid, 'invalid');
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);

        $this->displaySummary($dryRun);

        return $this->errors > 0 ? 1 : 0;
    }

    protected function processVideo(PlatformVideo $video, array $firestoreMap, bool $dryRun, bool $verify): void
    {
        try {
            $firebaseId = $video->firebase_id;

            if (!isset($firestoreMap[$firebaseId])) {
                $this->notFound++;
                return;
            }

            $firestoreData = $firestoreMap[$firebaseId];
            $firestoreUrl = $firestoreData['videoURL'] ?? $firestoreData['videourl'] ?? null;

            if (empty($firestoreUrl)) {
                $this->skipped++;
                return;
            }

            // Check if URL is accessible (if verify is enabled)
            $isValid = true;
            if ($verify) {
                try {
                    $response = Http::timeout(10)
                        ->withOptions(['verify' => false])
                        ->head($firestoreUrl);
                    $isValid = $response->status() === 200;
                } catch (\Exception $e) {
                    $isValid = false;
                }
            }

            if (!$isValid) {
                $this->invalid++;
                if (!$dryRun) {
                    $video->has_valid_file = false;
                    $video->save();
                }
                return;
            }

            // Update MySQL with Firestore URL
            if (!$dryRun) {
                $video->video_url = $firestoreUrl;
                $video->has_valid_file = true;
                $video->save();
            }

            $this->synced++;

        } catch (\Exception $e) {
            $this->errors++;
            $this->errorLog[] = "Video #{$video->id}: " . $e->getMessage();
        }
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Sync Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ URLs synced: {$this->synced}");
        $this->info("⏭️  Skipped (no URL in Firestore): {$this->skipped}");
        $this->info("🔍 Not found in Firestore: {$this->notFound}");
        $this->info("❌ Invalid URLs: {$this->invalid}");
        $this->info("⚠️  Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        // Show URL distribution
        if (!$dryRun) {
            $cloudFrontCount = PlatformVideo::where('video_url', 'LIKE', '%cloudfront.net%')->count();
            $backblazeCount = PlatformVideo::where('video_url', 'LIKE', '%backblazeb2.com%')->count();
            $youtubeCount = PlatformVideo::where('video_url', 'LIKE', '%youtube%')->count();
            $otherCount = PlatformVideo::whereNotNull('video_url')
                ->where('video_url', 'NOT LIKE', '%cloudfront.net%')
                ->where('video_url', 'NOT LIKE', '%backblazeb2.com%')
                ->where('video_url', 'NOT LIKE', '%youtube%')
                ->count();

            $this->newLine();
            $this->info('📊 URL Distribution:');
            $this->info("  CloudFront: {$cloudFrontCount}");
            $this->info("  Backblaze B2 (TorahAnytime): {$backblazeCount}");
            $this->info("  YouTube: {$youtubeCount}");
            $this->info("  Other: {$otherCount}");
        }

        if (!empty($this->errorLog)) {
            $this->newLine();
            $this->error('Errors (first 10):');
            foreach (array_slice($this->errorLog, 0, 10) as $error) {
                $this->line("  - {$error}");
            }
        }

        $this->newLine();

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->info('Run without --dry-run to sync URLs.');
        } else {
            $this->info('✅ Sync completed!');

            $validCount = PlatformVideo::where('has_valid_file', true)->count();
            $withUrlCount = PlatformVideo::whereNotNull('video_url')->count();
            $totalCount = PlatformVideo::count();
            $this->info("📊 Videos with URL: {$withUrlCount}/{$totalCount}");
            $this->info("📊 Videos with has_valid_file=true: {$validCount}/{$totalCount}");
        }
    }
}
