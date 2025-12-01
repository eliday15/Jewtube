<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlatformVideo;
use Illuminate\Support\Facades\Http;

class ValidateVideoUrls extends Command
{
    protected $signature = 'videos:validate-urls
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of videos to process (0 = all)}
                            {--batch-size=50 : Number of videos per batch}
                            {--fix-all : Set has_valid_file=true for all videos first (for initial setup)}';

    protected $description = 'Validate video URLs on CloudFront and update has_valid_file field';

    protected int $validated = 0;
    protected int $valid = 0;
    protected int $invalid = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $invalidVideos = [];

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $batchSize = (int) $this->option('batch-size');
        $fixAll = $this->option('fix-all');

        $this->info('🔍 Starting Video URL Validation');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        $this->newLine();

        // If --fix-all is set, first set all videos to has_valid_file = true
        if ($fixAll && !$dryRun) {
            $this->info('Setting all videos to has_valid_file = true...');
            PlatformVideo::query()->update(['has_valid_file' => true]);
            $this->info('✅ All videos set to has_valid_file = true');
            $this->newLine();
        }

        // Get videos to validate (video_url may be NULL - getVideoUrl() constructs it)
        $query = PlatformVideo::query()
            ->where('is_deleted', false);

        if ($limit > 0) {
            $query->limit($limit);
        }

        $totalVideos = $query->count();
        $this->info("Found {$totalVideos} videos to validate");
        $this->newLine();

        // Process in batches
        $bar = $this->output->createProgressBar($totalVideos);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - Valid: %valid% | Invalid: %invalid%');
        $bar->setMessage('0', 'valid');
        $bar->setMessage('0', 'invalid');
        $bar->start();

        $query->chunk($batchSize, function ($videos) use ($dryRun, $bar) {
            foreach ($videos as $video) {
                $this->validateVideo($video, $dryRun);
                $bar->setMessage((string) $this->valid, 'valid');
                $bar->setMessage((string) $this->invalid, 'invalid');
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);

        $this->displaySummary($dryRun);

        return $this->errors > 0 ? 1 : 0;
    }

    protected function validateVideo(PlatformVideo $video, bool $dryRun): void
    {
        try {
            $videoUrl = $video->getVideoUrl();

            if (empty($videoUrl)) {
                $this->markInvalid($video, 'Empty URL', $dryRun);
                return;
            }

            // Use HEAD request to check if URL is accessible (faster than GET)
            $response = Http::timeout(10)
                ->withOptions(['verify' => false])
                ->head($videoUrl);

            $statusCode = $response->status();

            if ($statusCode === 200) {
                // Video is accessible
                if (!$dryRun && !$video->has_valid_file) {
                    $video->has_valid_file = true;
                    $video->save();
                }
                $this->valid++;
            } elseif ($statusCode === 403) {
                $this->markInvalid($video, "403 Forbidden - File not accessible", $dryRun);
            } elseif ($statusCode === 404) {
                $this->markInvalid($video, "404 Not Found - File missing", $dryRun);
            } else {
                $this->markInvalid($video, "HTTP {$statusCode}", $dryRun);
            }

            $this->validated++;

        } catch (\Exception $e) {
            $this->errors++;
            $errorMsg = "Video #{$video->id}: " . $e->getMessage();
            $this->errorLog[] = $errorMsg;
        }
    }

    protected function markInvalid(PlatformVideo $video, string $reason, bool $dryRun): void
    {
        $this->invalid++;
        $this->invalidVideos[] = [
            'id' => $video->id,
            'firebase_id' => $video->firebase_id,
            'title' => $video->video_title,
            'url' => $video->getVideoUrl(),
            'reason' => $reason,
        ];

        if (!$dryRun && $video->has_valid_file) {
            $video->has_valid_file = false;
            $video->save();
        }
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Validation Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Valid videos: {$this->valid}");
        $this->info("❌ Invalid videos: {$this->invalid}");
        $this->info("⚠️  Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        // Show invalid videos (first 20)
        if (!empty($this->invalidVideos)) {
            $this->newLine();
            $this->warn('Invalid videos (first 20):');
            foreach (array_slice($this->invalidVideos, 0, 20) as $video) {
                $this->line("  - [{$video['id']}] {$video['title']} - {$video['reason']}");
            }
            if (count($this->invalidVideos) > 20) {
                $this->warn("  ... and " . (count($this->invalidVideos) - 20) . " more invalid videos");
            }
        }

        // Show errors (first 10)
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
            $this->info('Run without --dry-run to update has_valid_file field.');
        } else {
            $this->info('✅ Validation completed! has_valid_file field updated.');

            // Show count of valid videos
            $validCount = PlatformVideo::where('has_valid_file', true)->count();
            $totalCount = PlatformVideo::count();
            $this->info("📊 Videos with has_valid_file=true: {$validCount}/{$totalCount}");
        }
    }
}
