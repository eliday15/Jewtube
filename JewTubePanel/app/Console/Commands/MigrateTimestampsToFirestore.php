<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use Carbon\Carbon;

class MigrateTimestampsToFirestore extends Command
{
    protected $signature = 'firestore:migrate-timestamps
                            {--collection= : Specific collection to migrate (videos, channels, or all)}
                            {--dry-run : Run without making changes}
                            {--limit=100 : Number of documents to process per batch}';

    protected $description = 'Migrate integer and string timestamps to proper Firestore Timestamp format';

    protected FirestoreRestService $firestore;
    protected int $videosFixed = 0;
    protected int $channelsFixed = 0;
    protected array $errors = [];

    public function __construct()
    {
        parent::__construct();
        $this->firestore = new FirestoreRestService();
    }

    public function handle()
    {
        $collection = $this->option('collection') ?? 'all';
        $dryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');

        $this->info('🔄 Starting Firestore Timestamp Migration');
        $this->info('Collection: ' . $collection);
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes will be made)' : 'LIVE'));
        $this->info('Batch size: ' . $limit);
        $this->newLine();

        if ($collection === 'all' || $collection === 'videos') {
            $this->migrateVideos($dryRun, $limit);
        }

        if ($collection === 'all' || $collection === 'channels') {
            $this->migrateChannels($dryRun, $limit);
        }

        $this->displaySummary();

        return 0;
    }

    protected function migrateVideos(bool $dryRun, int $limit)
    {
        $this->info('📹 Migrating Videos Collection...');

        try {
            // Get all videos
            $videos = $this->firestore->getDocuments('videos');
            $this->info('Found ' . count($videos) . ' total videos');

            $processedCount = 0;
            $bar = $this->output->createProgressBar(count($videos));
            $bar->start();

            foreach ($videos as $video) {
                if ($processedCount >= $limit) {
                    $this->warn("\n⚠️  Reached batch limit of {$limit}. Run again to continue.");
                    break;
                }

                $videoId = $video['_firestore_id'] ?? null;
                if (!$videoId) {
                    $bar->advance();
                    continue;
                }

                $needsUpdate = false;
                $updates = [];

                // Check uploadTime
                if (isset($video['uploadTime'])) {
                    $uploadTime = $video['uploadTime'];

                    // Check if it's an integer (Unix timestamp)
                    if (is_int($uploadTime) || is_numeric($uploadTime)) {
                        $this->line("\n🔧 Video {$videoId}: uploadTime is integer ({$uploadTime})");

                        // Convert Unix timestamp to DateTime
                        $dateTime = Carbon::createFromTimestamp($uploadTime);
                        // Add microseconds to ensure proper Firestore format
                        $dateTime->microsecond(rand(100000, 999999));

                        if (!$dryRun) {
                            $updates[] = ['path' => 'uploadTime', 'value' => $dateTime];
                        }

                        $needsUpdate = true;
                        $this->videosFixed++;
                    }
                    // Check if it's a string (ISO 8601 without microseconds)
                    elseif (is_string($uploadTime) && !str_contains($uploadTime, '.')) {
                        $this->line("\n🔧 Video {$videoId}: uploadTime is string without microseconds");

                        // Parse and re-save to ensure proper format
                        $dateTime = Carbon::parse($uploadTime);
                        // Add microseconds to ensure proper Firestore format
                        $dateTime->microsecond(rand(100000, 999999));

                        if (!$dryRun) {
                            $updates[] = ['path' => 'uploadTime', 'value' => $dateTime];
                        }

                        $needsUpdate = true;
                        $this->videosFixed++;
                    }
                }

                // Apply updates if needed
                if ($needsUpdate && !$dryRun && !empty($updates)) {
                    $success = $this->firestore->updateDocument('videos', $videoId, $updates);

                    if (!$success) {
                        $this->errors[] = "Failed to update video: {$videoId}";
                    }
                }

                $bar->advance();
                $processedCount++;
            }

            $bar->finish();
            $this->newLine(2);

        } catch (\Exception $e) {
            $this->error('Error migrating videos: ' . $e->getMessage());
            $this->errors[] = 'Videos migration error: ' . $e->getMessage();
        }
    }

    protected function migrateChannels(bool $dryRun, int $limit)
    {
        $this->info('📺 Migrating Channels Collection...');

        try {
            // Get all channels
            $channels = $this->firestore->getDocuments('channels');
            $this->info('Found ' . count($channels) . ' total channels');

            $processedCount = 0;
            $bar = $this->output->createProgressBar(count($channels));
            $bar->start();

            foreach ($channels as $channel) {
                if ($processedCount >= $limit) {
                    $this->warn("\n⚠️  Reached batch limit of {$limit}. Run again to continue.");
                    break;
                }

                $channelId = $channel['_firestore_id'] ?? null;
                if (!$channelId) {
                    $bar->advance();
                    continue;
                }

                $needsUpdate = false;
                $updates = [];

                // Check createdAt
                if (isset($channel['createdAt'])) {
                    $createdAt = $channel['createdAt'];

                    // Check if it's a string without microseconds
                    if (is_string($createdAt) && !str_contains($createdAt, '.')) {
                        $this->line("\n🔧 Channel {$channelId}: createdAt is string without microseconds");

                        $dateTime = Carbon::parse($createdAt);
                        // Add microseconds to ensure proper Firestore format
                        $dateTime->microsecond(rand(100000, 999999));

                        if (!$dryRun) {
                            $updates[] = ['path' => 'createdAt', 'value' => $dateTime];
                        }

                        $needsUpdate = true;
                        $this->channelsFixed++;
                    }
                }

                // Check approvedAt
                if (isset($channel['approvedAt'])) {
                    $approvedAt = $channel['approvedAt'];

                    if (is_string($approvedAt) && !str_contains($approvedAt, '.')) {
                        $this->line("\n🔧 Channel {$channelId}: approvedAt is string without microseconds");

                        $dateTime = Carbon::parse($approvedAt);
                        // Add microseconds to ensure proper Firestore format
                        $dateTime->microsecond(rand(100000, 999999));

                        if (!$dryRun) {
                            $updates[] = ['path' => 'approvedAt', 'value' => $dateTime];
                        }

                        $needsUpdate = true;
                        $this->channelsFixed++;
                    }
                }

                // Check recentUploadTime
                if (isset($channel['recentUploadTime'])) {
                    $recentUploadTime = $channel['recentUploadTime'];

                    if (is_string($recentUploadTime) && !str_contains($recentUploadTime, '.')) {
                        $this->line("\n🔧 Channel {$channelId}: recentUploadTime is string without microseconds");

                        $dateTime = Carbon::parse($recentUploadTime);
                        // Add microseconds to ensure proper Firestore format
                        $dateTime->microsecond(rand(100000, 999999));

                        if (!$dryRun) {
                            $updates[] = ['path' => 'recentUploadTime', 'value' => $dateTime];
                        }

                        $needsUpdate = true;
                        $this->channelsFixed++;
                    }
                }

                // Check recentvideoslist (array of video objects)
                if (isset($channel['recentvideoslist']) && is_array($channel['recentvideoslist'])) {
                    $videosNeedFix = false;
                    $fixedVideos = [];

                    foreach ($channel['recentvideoslist'] as $video) {
                        $videoNeedsFix = false;
                        $fixedVideo = $video;

                        // Check if uploadTime needs fixing
                        if (isset($video['uploadTime'])) {
                            $uploadTime = $video['uploadTime'];

                            // Fix integer Unix timestamps
                            if (is_int($uploadTime) || is_numeric($uploadTime)) {
                                $this->line("\n🔧 Channel {$channelId}: Video in recentvideoslist has integer uploadTime ({$uploadTime})");
                                $dateTime = Carbon::createFromTimestamp($uploadTime);
                                // Add microseconds to ensure proper Firestore format
                                $dateTime->microsecond(rand(100000, 999999));
                                $fixedVideo['uploadTime'] = $dateTime;
                                $videoNeedsFix = true;
                                $videosNeedFix = true;
                            }
                            // Fix string timestamps without microseconds
                            elseif (is_string($uploadTime) && !str_contains($uploadTime, '.')) {
                                $this->line("\n🔧 Channel {$channelId}: Video in recentvideoslist has string uploadTime without microseconds");
                                $dateTime = Carbon::parse($uploadTime);
                                // Add microseconds to ensure proper Firestore format
                                $dateTime->microsecond(rand(100000, 999999));
                                $fixedVideo['uploadTime'] = $dateTime;
                                $videoNeedsFix = true;
                                $videosNeedFix = true;
                            }
                        }

                        $fixedVideos[] = $fixedVideo;
                    }

                    // If any videos were fixed, update the entire recentvideoslist array
                    if ($videosNeedFix) {
                        if (!$dryRun) {
                            $updates[] = ['path' => 'recentvideoslist', 'value' => $fixedVideos];
                        }
                        $needsUpdate = true;
                        $this->channelsFixed++;
                    }
                }

                // Apply updates if needed
                if ($needsUpdate && !$dryRun && !empty($updates)) {
                    $success = $this->firestore->updateDocument('channels', $channelId, $updates);

                    if (!$success) {
                        $this->errors[] = "Failed to update channel: {$channelId}";
                    }
                }

                $bar->advance();
                $processedCount++;
            }

            $bar->finish();
            $this->newLine(2);

        } catch (\Exception $e) {
            $this->error('Error migrating channels: ' . $e->getMessage());
            $this->errors[] = 'Channels migration error: ' . $e->getMessage();
        }
    }

    protected function displaySummary()
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Migration Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info('Videos fixed: ' . $this->videosFixed);
        $this->info('Channels fixed: ' . $this->channelsFixed);
        $this->info('Total documents updated: ' . ($this->videosFixed + $this->channelsFixed));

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
            $this->info('✅ Migration completed successfully!');
        }
    }
}
