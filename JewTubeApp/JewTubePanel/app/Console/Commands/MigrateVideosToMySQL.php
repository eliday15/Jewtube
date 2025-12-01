<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\Category;
use Carbon\Carbon;

class MigrateVideosToMySQL extends Command
{
    protected $signature = 'migrate:videos-to-mysql
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of videos to migrate (0 = all)}
                            {--skip=0 : Skip first N videos}';

    protected $description = 'Migrate videos from Firebase Firestore to MySQL platform_videos table';

    protected FirestoreRestService $firestore;
    protected int $migrated = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $categoryCache = [];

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

        $this->info('🚀 Starting Firebase → MySQL Video Migration');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) $this->info('Limit: ' . $limit . ' videos');
        if ($skip > 0) $this->info('Skip: First ' . $skip . ' videos');
        $this->newLine();

        // Check if channels have been migrated
        $channelCount = PlatformChannel::count();
        if ($channelCount == 0) {
            $this->error('❌ No channels found in platform_channels table!');
            $this->error('Please migrate channels first: php artisan migrate:channels-to-mysql');
            return 1;
        }
        $this->info("✅ Found {$channelCount} channels in MySQL");

        // Cache categories for faster lookup
        $this->cacheCategories();
        $this->info("✅ Cached " . count($this->categoryCache) . " categories");
        $this->newLine();

        try {
            // Fetch all videos from Firebase
            $this->info('📥 Fetching videos from Firestore...');
            $firebaseVideos = $this->firestore->getDocuments('all_videos');
            $totalVideos = count($firebaseVideos);
            $this->info("Found {$totalVideos} videos in Firebase");
            $this->newLine();

            // Apply skip and limit
            if ($skip > 0) {
                $firebaseVideos = array_slice($firebaseVideos, $skip);
            }
            if ($limit > 0) {
                $firebaseVideos = array_slice($firebaseVideos, 0, $limit);
            }

            $processCount = count($firebaseVideos);
            $this->info("Processing {$processCount} videos...");

            // Progress bar
            $bar = $this->output->createProgressBar($processCount);
            $bar->start();

            foreach ($firebaseVideos as $firebaseVideo) {
                $this->migrateVideo($firebaseVideo, $dryRun);
                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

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
            $this->error('❌ Migration failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }

    protected function migrateVideo(array $firebaseVideo, bool $dryRun): void
    {
        try {
            $firebaseId = $firebaseVideo['_firestore_id'] ?? null;

            if (!$firebaseId) {
                $this->errors++;
                $this->errorLog[] = "Video missing Firebase ID";
                return;
            }

            // Check if already migrated
            if (!$dryRun && PlatformVideo::where('firebase_id', $firebaseId)->exists()) {
                $this->skipped++;
                return;
            }

            // Transform Firebase data to MySQL format
            $videoData = $this->transformVideoData($firebaseVideo);

            if (!$dryRun) {
                PlatformVideo::create($videoData);
            }

            $this->migrated++;

        } catch (\Exception $e) {
            $this->errors++;
            $errorMsg = "Video {$firebaseId}: " . $e->getMessage();
            $this->errorLog[] = $errorMsg;
        }
    }

    protected function transformVideoData(array $firebaseVideo): array
    {
        $firebaseId = $firebaseVideo['_firestore_id'];

        // CRITICAL: Map channel Firebase ID to MySQL ID
        $channelFirebaseId = $firebaseVideo['channelID'] ?? null;

        if (!$channelFirebaseId) {
            throw new \Exception("Video has no channelID");
        }

        $channel = PlatformChannel::where('firebase_id', $channelFirebaseId)->first();

        if (!$channel) {
            throw new \Exception("Channel not found in MySQL: {$channelFirebaseId}");
        }

        // Map category name to MySQL ID (nullable)
        $categoryId = null;
        $categoryName = $firebaseVideo['category'] ?? null;
        if ($categoryName && isset($this->categoryCache[$categoryName])) {
            $categoryId = $this->categoryCache[$categoryName];
        }

        // Handle like/dislike counts (can be arrays or integers)
        $likeCount = $this->extractCount($firebaseVideo['likes'] ?? 0);
        $dislikeCount = $this->extractCount($firebaseVideo['dislikes'] ?? 0);

        return [
            'firebase_id' => $firebaseId,
            'channel_id' => $channel->id,  // Foreign key to platform_channels
            'category_id' => $categoryId,  // Nullable FK to categories
            'video_title' => $firebaseVideo['videoTitle'] ?? 'Untitled Video',
            'description' => $firebaseVideo['description'] ?? null,
            'video_url' => $firebaseVideo['videourl'] ?? null,
            'audio_url' => $firebaseVideo['audioUrl'] ?? null,
            'thumbnail_url' => $firebaseVideo['thumbNail'] ?? null,
            'duration_ms' => $this->parseDuration($firebaseVideo['videoduration'] ?? 0),
            'is_mp4' => $firebaseVideo['ismp4'] ?? true,
            'is_audio_only' => $firebaseVideo['isAudioOnly'] ?? false,
            'language' => $firebaseVideo['language'] ?? 'English',
            'is_public' => !($firebaseVideo['isPrivate'] ?? false),
            'is_approved' => !($firebaseVideo['isDeleted'] ?? false),
            'is_deleted' => $firebaseVideo['isDeleted'] ?? false,
            'view_count' => $firebaseVideo['views'] ?? 0,
            'like_count' => $likeCount,
            'dislike_count' => $dislikeCount,
            'comment_count' => 0,  // Will be calculated from comments later
            'random_seed' => $firebaseVideo['random'] ?? rand(1, 1000000),
            'upload_time' => $this->parseFirebaseTimestamp($firebaseVideo['uploadTime'] ?? null),
            'created_at' => $this->parseFirebaseTimestamp($firebaseVideo['uploadTime'] ?? null),
            'updated_at' => Carbon::now(),
        ];
    }

    protected function extractCount($value): int
    {
        // Handle Firebase arrays (list of user IDs) or direct counts
        if (is_array($value)) {
            return count($value);
        }
        return (int) $value;
    }

    protected function parseDuration($duration): int
    {
        // Handle different duration formats:
        // 1. "MM:SS" or "HH:MM:SS" string format
        // 2. Integer in seconds
        // 3. Integer in milliseconds

        if (empty($duration)) {
            return 0;
        }

        // If it's a string with colons, parse time format
        if (is_string($duration) && strpos($duration, ':') !== false) {
            $parts = array_reverse(explode(':', $duration));
            $seconds = 0;
            $multipliers = [1, 60, 3600]; // seconds, minutes, hours

            foreach ($parts as $index => $part) {
                $seconds += (int)$part * $multipliers[$index];
            }

            return $seconds * 1000; // Convert to milliseconds
        }

        // If numeric
        if (is_numeric($duration)) {
            $durationInt = (int) $duration;

            // If > 10000, assume it's already in milliseconds
            if ($durationInt > 10000) {
                return $durationInt;
            }

            // Otherwise, assume seconds and convert to milliseconds
            return $durationInt * 1000;
        }

        return 0;
    }

    protected function cacheCategories(): void
    {
        // Try to get categories from MySQL first
        try {
            $categories = \DB::table('categories')->get();
            foreach ($categories as $category) {
                $name = $category->name ?? $category->categoryName ?? null;
                if ($name) {
                    $this->categoryCache[$name] = $category->id;
                }
            }
        } catch (\Exception $e) {
            // If MySQL categories don't exist, fetch from Firebase
            try {
                $firebaseCategories = $this->firestore->getDocuments('categories');
                foreach ($firebaseCategories as $category) {
                    $name = $category['name'] ?? $category['categoryName'] ?? null;
                    $firebaseId = $category['_firestore_id'] ?? null;
                    if ($name && $firebaseId) {
                        $this->categoryCache[$name] = $firebaseId;
                    }
                }
            } catch (\Exception $e) {
                $this->warn("⚠️  Could not cache categories: " . $e->getMessage());
            }
        }
    }

    protected function parseFirebaseTimestamp($timestamp): ?Carbon
    {
        if (!$timestamp) {
            return null;
        }

        // Handle different timestamp formats
        if (is_numeric($timestamp)) {
            return Carbon::createFromTimestamp($timestamp);
        }

        if (is_string($timestamp)) {
            try {
                return Carbon::parse($timestamp);
            } catch (\Exception $e) {
                return null;
            }
        }

        if (is_array($timestamp) && isset($timestamp['_seconds'])) {
            return Carbon::createFromTimestamp($timestamp['_seconds']);
        }

        return null;
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Migration Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Videos migrated: {$this->migrated}");
        $this->info("⏭️  Videos skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Migration completed!');

            // Verify count
            $mysqlCount = PlatformVideo::count();
            $this->info("MySQL platform_videos table now has {$mysqlCount} records");
        }
    }
}
