<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\VideoLike;
use App\Models\PlatformUser;
use App\Models\PlatformVideo;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ExtractVideoLikesToMySQL extends Command
{
    protected $signature = 'migrate:extract-video-likes
                            {--dry-run : Run without making changes}
                            {--batch-size=100 : Number of videos per batch}';

    protected $description = 'Extract video likes from Firebase arrays to MySQL video_likes table (BATCH MODE)';

    protected FirestoreRestService $firestore;
    protected int $created = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $userCache = [];
    protected array $videoIdMap = [];

    public function __construct()
    {
        parent::__construct();
        $this->firestore = new FirestoreRestService();
    }

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $batchSize = (int) $this->option('batch-size');

        $this->info('🚀 Starting Firebase → MySQL Video Likes Extraction (BATCH MODE)');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        $this->info('Batch size: ' . $batchSize);
        $this->newLine();

        // Check if videos have been migrated
        $videoCount = PlatformVideo::count();
        if ($videoCount == 0) {
            $this->error('❌ No videos found in platform_videos table!');
            return 1;
        }
        $this->info("✅ Found {$videoCount} videos in MySQL");

        // Check if users have been migrated
        $userCount = PlatformUser::count();
        if ($userCount == 0) {
            $this->error('❌ No users found in platform_users table!');
            return 1;
        }
        $this->info("✅ Found {$userCount} users in MySQL");
        $this->newLine();

        try {
            // Build caches for performance
            $this->info('📝 Building caches...');
            $this->buildUserCache();
            $this->buildVideoIdMap();
            $this->info("✅ Cached {$userCount} users and {$videoCount} video ID mappings");
            $this->newLine();

            // Extract video likes in batches
            $this->extractVideoLikesInBatches($dryRun, $batchSize);

            // Display summary
            $this->displaySummary($dryRun);

            // Display errors if any
            if ($this->errors > 0) {
                $this->newLine();
                $this->error('❌ Errors encountered:');
                foreach (array_slice($this->errorLog, 0, 10) as $error) {
                    $this->error("  - {$error}");
                }
                if (count($this->errorLog) > 10) {
                    $this->warn("  ... and " . (count($this->errorLog) - 10) . " more errors");
                }
            }

            return $this->errors > 0 ? 1 : 0;

        } catch (\Exception $e) {
            $this->error('❌ Extraction failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }

    protected function buildUserCache(): void
    {
        $users = PlatformUser::select('id', 'firebase_uid')->get();
        foreach ($users as $user) {
            $this->userCache[$user->firebase_uid] = $user->id;
        }
    }

    protected function buildVideoIdMap(): void
    {
        $videos = PlatformVideo::select('id', 'firebase_id')->get();
        foreach ($videos as $video) {
            $this->videoIdMap[$video->firebase_id] = $video->id;
        }
    }

    protected function extractVideoLikesInBatches(bool $dryRun, int $batchSize): void
    {
        $this->info('📝 Fetching all videos from Firestore with likes/dislikes arrays...');
        $this->info('This uses batch queries for faster processing...');
        $this->newLine();

        $offset = 0;
        $totalProcessed = 0;
        $hasMore = true;
        $allLikesToInsert = [];

        while ($hasMore) {
            $this->info("Fetching batch starting at offset {$offset}...");

            // Use queryLimited with pagination to get videos in batches
            $videos = $this->firestore->queryLimited('all_videos', [
                'limit' => $batchSize,
                'offset' => $offset,
            ]);

            if (empty($videos)) {
                $hasMore = false;
                break;
            }

            $this->info("  Processing " . count($videos) . " videos...");

            foreach ($videos as $video) {
                $firebaseId = $video['_firestore_id'] ?? null;
                if (!$firebaseId) continue;

                // Get MySQL video ID from cache
                $mysqlVideoId = $this->videoIdMap[$firebaseId] ?? null;
                if (!$mysqlVideoId) {
                    continue; // Video not in MySQL
                }

                // Extract likes
                $likes = $video['likes'] ?? [];
                if (is_array($likes)) {
                    foreach ($likes as $userFirebaseUid) {
                        $record = $this->prepareLikeRecord($mysqlVideoId, $userFirebaseUid, 'like');
                        if ($record) {
                            $allLikesToInsert[] = $record;
                        }
                    }
                }

                // Extract dislikes
                $dislikes = $video['dislikes'] ?? [];
                if (is_array($dislikes)) {
                    foreach ($dislikes as $userFirebaseUid) {
                        $record = $this->prepareLikeRecord($mysqlVideoId, $userFirebaseUid, 'dislike');
                        if ($record) {
                            $allLikesToInsert[] = $record;
                        }
                    }
                }

                $totalProcessed++;
            }

            // Insert batch every 1000 records to avoid memory issues
            if (count($allLikesToInsert) >= 1000) {
                $this->insertBatch($allLikesToInsert, $dryRun);
                $allLikesToInsert = [];
            }

            $offset += count($videos);

            // If we got fewer than batch size, we've reached the end
            if (count($videos) < $batchSize) {
                $hasMore = false;
            }
        }

        // Insert remaining records
        if (!empty($allLikesToInsert)) {
            $this->insertBatch($allLikesToInsert, $dryRun);
        }

        $this->newLine();
        $this->info("✅ Processed {$totalProcessed} videos from Firestore");
    }

    protected function prepareLikeRecord(int $videoId, $userFirebaseUid, string $likeType): ?array
    {
        // Handle different formats
        if (is_array($userFirebaseUid)) {
            $userFirebaseUid = $userFirebaseUid['uid'] ?? $userFirebaseUid['userId'] ?? null;
        }

        if (!$userFirebaseUid || !is_string($userFirebaseUid)) {
            return null;
        }

        // Find user by Firebase UID using cache
        if (!isset($this->userCache[$userFirebaseUid])) {
            return null; // User not found
        }

        $userId = $this->userCache[$userFirebaseUid];

        return [
            'user_id' => $userId,
            'video_id' => $videoId,
            'like_type' => $likeType,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    protected function insertBatch(array $records, bool $dryRun): void
    {
        if (empty($records)) return;

        $this->info("  Inserting batch of " . count($records) . " likes...");

        if ($dryRun) {
            $this->created += count($records);
            return;
        }

        try {
            // Use upsert to handle duplicates (update like_type if exists)
            DB::table('video_likes')->upsert(
                $records,
                ['user_id', 'video_id'],  // Unique keys
                ['like_type', 'updated_at']  // Columns to update on duplicate
            );

            $this->created += count($records);
        } catch (\Exception $e) {
            $this->errors++;
            $this->errorLog[] = "Batch insert error: " . $e->getMessage();

            // Fallback: try inserting one by one
            $this->info("  Falling back to individual inserts...");
            foreach ($records as $record) {
                try {
                    DB::table('video_likes')->upsert(
                        [$record],
                        ['user_id', 'video_id'],
                        ['like_type', 'updated_at']
                    );
                    $this->created++;
                } catch (\Exception $e2) {
                    $this->skipped++;
                }
            }
        }
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Extraction Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Video likes created/updated: {$this->created}");
        $this->info("⏭️  Likes skipped: {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Extraction completed!');

            // Verify count
            $mysqlCount = VideoLike::count();
            $this->info("MySQL video_likes table now has {$mysqlCount} records");

            // Show some statistics
            $uniqueUsers = VideoLike::distinct('user_id')->count('user_id');
            $uniqueVideos = VideoLike::distinct('video_id')->count('video_id');
            $likesCount = VideoLike::where('like_type', 'like')->count();
            $dislikesCount = VideoLike::where('like_type', 'dislike')->count();

            $this->newLine();
            $this->info("📈 Statistics:");
            $this->info("   Users who liked/disliked videos: {$uniqueUsers}");
            $this->info("   Videos with likes/dislikes: {$uniqueVideos}");
            $this->info("   Total likes: {$likesCount}");
            $this->info("   Total dislikes: {$dislikesCount}");

            if ($mysqlCount > 0) {
                $likeRatio = round($likesCount / $mysqlCount * 100, 2);
                $this->info("   Like ratio: {$likeRatio}%");
            }
        }
    }
}
