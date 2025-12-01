<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;

class CleanupCorruptedVideos extends Command
{
    protected $signature = 'firestore:cleanup-corrupted-videos
                            {--dry-run : Run without making changes}
                            {--delete : Delete corrupted videos instead of fixing them}
                            {--check-titles : Also check for placeholder titles like "Video Deleted"}';

    protected $description = 'Fix or delete videos with empty fields or placeholder titles';

    protected FirestoreRestService $firestore;
    protected int $videosFixed = 0;
    protected int $videosDeleted = 0;
    protected array $errors = [];

    public function __construct()
    {
        parent::__construct();
        $this->firestore = new FirestoreRestService();
    }

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $deleteMode = $this->option('delete');
        $checkTitles = $this->option('check-titles');

        $this->info('🔄 Starting Corrupted Videos Cleanup');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes will be made)' : 'LIVE'));
        $this->info('Action: ' . ($deleteMode ? 'DELETE corrupted videos' : 'FIX by setting to null'));
        $this->info('Title Check: ' . ($checkTitles ? 'ENABLED (checking for placeholder titles)' : 'DISABLED'));
        $this->newLine();

        try {
            $videos = $this->firestore->getDocuments('all_videos');
            $this->info('Found ' . count($videos) . ' total videos');
            $this->newLine();

            $bar = $this->output->createProgressBar(count($videos));
            $bar->start();

            foreach ($videos as $video) {
                $videoId = $video['_firestore_id'] ?? null;
                if (!$videoId) {
                    $bar->advance();
                    continue;
                }

                $needsCleanup = false;
                $issues = [];

                // Check for empty videoURL
                if (isset($video['videoURL']) && $video['videoURL'] === '') {
                    $needsCleanup = true;
                    $issues[] = 'empty videoURL';
                }

                // Check for empty thumbNail
                if (isset($video['thumbNail']) && $video['thumbNail'] === '') {
                    $needsCleanup = true;
                    $issues[] = 'empty thumbNail';
                }

                // Check for empty audioURL
                if (isset($video['audioURL']) && $video['audioURL'] === '') {
                    $needsCleanup = true;
                    $issues[] = 'empty audioURL';
                }

                // Check for placeholder/corrupted titles
                if ($checkTitles && isset($video['videoTitle'])) {
                    $title = strtolower(trim($video['videoTitle']));
                    $placeholderTitles = ['video deleted', 'deleted', 'untitled', 'no title', 'null', 'undefined'];

                    if (in_array($title, $placeholderTitles)) {
                        $needsCleanup = true;
                        $issues[] = "placeholder title: '{$video['videoTitle']}'";
                    }
                }

                if ($needsCleanup) {
                    $videoTitle = $video['videoTitle'] ?? 'Unknown';
                    $this->line("\n🔧 Video: {$videoTitle} (ID: {$videoId})");
                    $this->line("   Issues: " . implode(', ', $issues));

                    if (!$dryRun) {
                        if ($deleteMode) {
                            // Delete the video
                            $success = $this->firestore->deleteDocument('all_videos', $videoId);
                            if ($success) {
                                $this->videosDeleted++;
                                $this->line("   ✅ Deleted");
                            } else {
                                $this->errors[] = "Failed to delete video: {$videoId}";
                                $this->line("   ❌ Failed to delete");
                            }
                        } else {
                            // Fix by setting empty strings to null
                            $updates = [];
                            if (isset($video['videoURL']) && $video['videoURL'] === '') {
                                $updates[] = ['path' => 'videoURL', 'value' => null];
                            }
                            if (isset($video['thumbNail']) && $video['thumbNail'] === '') {
                                $updates[] = ['path' => 'thumbNail', 'value' => null];
                            }
                            if (isset($video['audioURL']) && $video['audioURL'] === '') {
                                $updates[] = ['path' => 'audioURL', 'value' => null];
                            }

                            if (!empty($updates)) {
                                $success = $this->firestore->updateDocument('all_videos', $videoId, $updates);
                                if ($success) {
                                    $this->videosFixed++;
                                    $this->line("   ✅ Fixed (set to null)");
                                } else {
                                    $this->errors[] = "Failed to update video: {$videoId}";
                                    $this->line("   ❌ Failed to update");
                                }
                            }
                        }
                    }
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

        } catch (\Exception $e) {
            $this->error('Error during cleanup: ' . $e->getMessage());
            $this->errors[] = 'Cleanup error: ' . $e->getMessage();
        }

        $this->displaySummary();

        return 0;
    }

    protected function displaySummary()
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Cleanup Summary');
        $this->info('═══════════════════════════════════════════');

        if ($this->option('delete')) {
            $this->info('Videos deleted: ' . $this->videosDeleted);
        } else {
            $this->info('Videos fixed: ' . $this->videosFixed);
        }

        if (!empty($this->errors)) {
            $this->newLine();
            $this->error('❌ Errors encountered: ' . count($this->errors));
            foreach ($this->errors as $error) {
                $this->error('  - ' . $error);
            }
        }

        $this->newLine();

        if ($this->option('dry-run')) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->info('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Cleanup completed successfully!');
        }
    }
}
