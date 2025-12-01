<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\VideoLike;
use App\Models\PlatformUser;
use App\Models\PlatformVideo;
use Carbon\Carbon;

class ExtractVideoLikesToMySQL extends Command
{
    protected $signature = 'migrate:extract-video-likes
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of videos to process (0 = all)}
                            {--skip=0 : Skip first N videos}';

    protected $description = 'Extract video likes from Firebase arrays to MySQL video_likes table';

    protected FirestoreRestService $firestore;
    protected int $created = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $userCache = [];  // Cache user lookups

    public function __construct()
    {
        parent::__construct();
        $this->firestore = new FirestoreRestService();
    }

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $skip = (int) $this->option('skip');

        $this->info('🚀 Starting Firebase → MySQL Video Likes Extraction');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) $this->info('Limit: ' . $limit . ' videos');
        if ($skip > 0) $this->info('Skip: First ' . $skip . ' videos');
        $this->newLine();

        // Check if videos have been migrated
        $videoCount = PlatformVideo::count();
        if ($videoCount == 0) {
            $this->error('❌ No videos found in platform_videos table!');
            $this->error('Please migrate videos first: php artisan migrate:videos-to-mysql');
            return 1;
        }
        $this->info("✅ Found {$videoCount} videos in MySQL");

        // Check if users have been migrated
        $userCount = PlatformUser::count();
        if ($userCount == 0) {
            $this->error('❌ No users found in platform_users table!');
            $this->error('Please migrate users first: php artisan migrate:users-to-mysql');
            return 1;
        }
        $this->info("✅ Found {$userCount} users in MySQL");
        $this->newLine();

        try {
            // Build user cache for performance
            $this->info('📝 Building user cache...');
            $this->buildUserCache();
            $this->info("✅ Cached {$userCount} users");
            $this->newLine();

            // Extract video likes
            $this->extractVideoLikes($dryRun, $limit, $skip);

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

    protected function extractVideoLikes(bool $dryRun, int $limit, int $skip): void
    {
        $this->info('📝 Extracting likes from videos.likes[] and videos.dislikes[] arrays...');

        // Get all videos from MySQL
        $videosQuery = PlatformVideo::orderBy('id');
        if ($skip > 0) {
            $videosQuery->skip($skip);
        }
        if ($limit > 0) {
            $videosQuery->limit($limit);
        }

        $videos = $videosQuery->get();
        $this->info("Processing {$videos->count()} videos...");

        $bar = $this->output->createProgressBar($videos->count());
        $bar->start();

        foreach ($videos as $video) {
            try {
                // Fetch Firebase video document to get likes and dislikes arrays
                $firebaseVideo = $this->firestore->getDocument('videos', $video->firebase_id);

                // Extract likes array
                $likes = $firebaseVideo['likes'] ?? [];
                if (is_array($likes)) {
                    foreach ($likes as $userFirebaseUid) {
                        $this->createVideoLike($video->id, $userFirebaseUid, 'like', $dryRun);
                    }
                }

                // Extract dislikes array
                $dislikes = $firebaseVideo['dislikes'] ?? [];
                if (is_array($dislikes)) {
                    foreach ($dislikes as $userFirebaseUid) {
                        $this->createVideoLike($video->id, $userFirebaseUid, 'dislike', $dryRun);
                    }
                }

            } catch (\Exception $e) {
                $this->errors++;
                $this->errorLog[] = "Video {$video->firebase_id}: " . $e->getMessage();
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
    }

    protected function createVideoLike(int $videoId, $userFirebaseUid, string $likeType, bool $dryRun): void
    {
        try {
            // Handle different formats
            // Sometimes it's a string UID, sometimes an array with user info
            if (is_array($userFirebaseUid)) {
                $userFirebaseUid = $userFirebaseUid['uid'] ?? $userFirebaseUid['userId'] ?? null;
            }

            if (!$userFirebaseUid || !is_string($userFirebaseUid)) {
                return;
            }

            // Find user by Firebase UID using cache
            if (!isset($this->userCache[$userFirebaseUid])) {
                // User not found - might not be migrated
                return;
            }

            $userId = $this->userCache[$userFirebaseUid];

            if ($dryRun) {
                $this->created++;
                return;
            }

            // Check if this like already exists
            // Note: unique constraint on (user_id, video_id) prevents duplicates
            $existing = VideoLike::where('user_id', $userId)
                ->where('video_id', $videoId)
                ->first();

            if ($existing) {
                // Update like type if different (user changed from like to dislike or vice versa)
                if ($existing->like_type !== $likeType) {
                    $existing->update(['like_type' => $likeType]);
                    $this->created++;  // Count as update
                } else {
                    $this->skipped++;
                }
                return;
            }

            // Create video like record
            VideoLike::create([
                'user_id' => $userId,
                'video_id' => $videoId,
                'like_type' => $likeType,
            ]);

            $this->created++;

        } catch (\Exception $e) {
            $this->errors++;
            $this->errorLog[] = "Video like (video:{$videoId}, user:{$userFirebaseUid}, type:{$likeType}): " . $e->getMessage();
        }
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Extraction Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Video likes created/updated: {$this->created}");
        $this->info("⏭️  Likes skipped (already exist): {$this->skipped}");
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
