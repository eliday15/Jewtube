<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\WatchHistory;
use App\Models\PlatformUser;
use App\Models\PlatformVideo;
use Carbon\Carbon;

class ExtractWatchHistoryToMySQL extends Command
{
    protected $signature = 'migrate:extract-watch-history
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of users to process (0 = all)}
                            {--skip=0 : Skip first N users}';

    protected $description = 'Extract watch history from Firebase arrays to MySQL watch_history table';

    protected FirestoreRestService $firestore;
    protected int $created = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $videoCache = [];  // Cache video lookups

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

        $this->info('🚀 Starting Firebase → MySQL Watch History Extraction');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) $this->info('Limit: ' . $limit . ' users');
        if ($skip > 0) $this->info('Skip: First ' . $skip . ' users');
        $this->newLine();

        // Check if users have been migrated
        $userCount = PlatformUser::count();
        if ($userCount == 0) {
            $this->error('❌ No users found in platform_users table!');
            $this->error('Please migrate users first: php artisan migrate:users-to-mysql');
            return 1;
        }
        $this->info("✅ Found {$userCount} users in MySQL");

        // Check if videos have been migrated
        $videoCount = PlatformVideo::count();
        if ($videoCount == 0) {
            $this->error('❌ No videos found in platform_videos table!');
            $this->error('Please migrate videos first: php artisan migrate:videos-to-mysql');
            return 1;
        }
        $this->info("✅ Found {$videoCount} videos in MySQL");
        $this->newLine();

        try {
            // Build video cache for performance
            $this->info('📝 Building video cache...');
            $this->buildVideoCache();
            $this->info("✅ Cached {$videoCount} videos");
            $this->newLine();

            // Extract watch history from users
            $this->extractWatchHistory($dryRun, $limit, $skip);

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

    protected function buildVideoCache(): void
    {
        $videos = PlatformVideo::select('id', 'firebase_id')->get();
        foreach ($videos as $video) {
            $this->videoCache[$video->firebase_id] = $video->id;
        }
    }

    protected function extractWatchHistory(bool $dryRun, int $limit, int $skip): void
    {
        $this->info('📝 Extracting watch history from users.recent_watch_videos[] arrays...');

        // Get all users from MySQL
        $usersQuery = PlatformUser::orderBy('id');
        if ($skip > 0) {
            $usersQuery->skip($skip);
        }
        if ($limit > 0) {
            $usersQuery->limit($limit);
        }

        $users = $usersQuery->get();
        $this->info("Processing {$users->count()} users...");

        $bar = $this->output->createProgressBar($users->count());
        $bar->start();

        foreach ($users as $user) {
            try {
                // Fetch Firebase user document to get recent_watch_videos array
                $firebaseUser = $this->firestore->getDocument('users', $user->firebase_uid);

                // Firestore uses recent_watch_videos, fallback to watchHistory
                $watchHistory = $firebaseUser['recent_watch_videos'] ?? $firebaseUser['watchHistory'] ?? [];

                if (empty($watchHistory) || !is_array($watchHistory)) {
                    $bar->advance();
                    continue;
                }

                // Process each watch history entry
                foreach ($watchHistory as $entry) {
                    $this->createWatchHistoryEntry($user->id, $entry, $dryRun);
                }

            } catch (\Exception $e) {
                $this->errors++;
                $this->errorLog[] = "User {$user->firebase_uid}: " . $e->getMessage();
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
    }

    protected function createWatchHistoryEntry(int $userId, $entry, bool $dryRun): void
    {
        try {
            // Firebase watch history format can vary:
            // Option 1: { videoId: "video123", watchedAt: timestamp, duration: 12345, position: 5000 }
            // Option 2: Simple string "video123"
            // Option 3: { video: "video123", timestamp: ... }

            $videoFirebaseId = null;
            $watchedAt = null;
            $watchDuration = null;
            $videoPosition = null;
            $completed = false;

            // Handle different formats
            if (is_string($entry)) {
                // Simple format: just video ID
                $videoFirebaseId = $entry;
                $watchedAt = Carbon::now();
            } elseif (is_array($entry)) {
                // Complex format with metadata
                $videoFirebaseId = $entry['videoId'] ?? $entry['video'] ?? $entry['id'] ?? null;

                // Extract timestamp
                $timestamp = $entry['watchedAt'] ?? $entry['timestamp'] ?? $entry['date'] ?? null;
                if ($timestamp) {
                    $watchedAt = $this->parseTimestamp($timestamp);
                } else {
                    $watchedAt = Carbon::now();
                }

                // Extract watch duration (how long they watched)
                $duration = $entry['duration'] ?? $entry['watchDuration'] ?? $entry['watchTime'] ?? null;
                if ($duration && is_numeric($duration)) {
                    $watchDuration = (int) $duration;
                    // If duration is in seconds, convert to milliseconds
                    if ($watchDuration > 0 && $watchDuration < 10000) {
                        $watchDuration = $watchDuration * 1000;
                    }
                }

                // Extract video position (where they stopped)
                $position = $entry['position'] ?? $entry['videoPosition'] ?? $entry['lastPosition'] ?? null;
                if ($position && is_numeric($position)) {
                    $videoPosition = (int) $position;
                    // If position is in seconds, convert to milliseconds
                    if ($videoPosition > 0 && $videoPosition < 10000) {
                        $videoPosition = $videoPosition * 1000;
                    }
                }

                // Check if completed
                $completed = $entry['completed'] ?? $entry['finished'] ?? false;
                if (is_string($completed)) {
                    $completed = ($completed === 'true' || $completed === '1');
                }
            } else {
                // Unknown format - skip
                return;
            }

            if (!$videoFirebaseId) {
                return;
            }

            // Find video by Firebase ID using cache
            if (!isset($this->videoCache[$videoFirebaseId])) {
                // Video not found - might not be migrated
                return;
            }

            $videoId = $this->videoCache[$videoFirebaseId];

            if ($dryRun) {
                $this->created++;
                return;
            }

            // Check if this exact watch entry already exists
            // Note: We allow multiple watch entries for same video (user can watch multiple times)
            // But avoid exact duplicates based on user_id + video_id + watched_at
            $existing = WatchHistory::where('user_id', $userId)
                ->where('video_id', $videoId)
                ->where('watched_at', $watchedAt)
                ->first();

            if ($existing) {
                $this->skipped++;
                return;
            }

            // Create watch history entry
            WatchHistory::create([
                'user_id' => $userId,
                'video_id' => $videoId,
                'watch_duration_ms' => $watchDuration,
                'video_position_ms' => $videoPosition,
                'completed' => $completed,
                'watched_at' => $watchedAt,
            ]);

            $this->created++;

        } catch (\Exception $e) {
            $this->errors++;
            $this->errorLog[] = "Watch history (user:{$userId}): " . $e->getMessage();
        }
    }

    protected function parseTimestamp($timestamp)
    {
        try {
            // Handle Firestore timestamp format
            if (is_array($timestamp)) {
                if (isset($timestamp['_seconds'])) {
                    return Carbon::createFromTimestamp($timestamp['_seconds']);
                }
                if (isset($timestamp['seconds'])) {
                    return Carbon::createFromTimestamp($timestamp['seconds']);
                }
            }

            // Handle numeric timestamp (seconds or milliseconds)
            if (is_numeric($timestamp)) {
                $ts = (int) $timestamp;
                // If looks like milliseconds (> year 2100 in seconds)
                if ($ts > 4000000000) {
                    return Carbon::createFromTimestampMs($ts);
                }
                return Carbon::createFromTimestamp($ts);
            }

            // Handle string date
            if (is_string($timestamp)) {
                return Carbon::parse($timestamp);
            }

            // Default to now
            return Carbon::now();

        } catch (\Exception $e) {
            return Carbon::now();
        }
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Extraction Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Watch history entries created: {$this->created}");
        $this->info("⏭️  Entries skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Extraction completed!');

            // Verify count
            $mysqlCount = WatchHistory::count();
            $this->info("MySQL watch_history table now has {$mysqlCount} records");

            // Show some statistics
            $uniqueUsers = WatchHistory::distinct('user_id')->count('user_id');
            $uniqueVideos = WatchHistory::distinct('video_id')->count('video_id');
            $avgWatchesPerUser = $mysqlCount > 0 ? round($mysqlCount / $uniqueUsers, 2) : 0;
            $completedCount = WatchHistory::where('completed', true)->count();

            $this->newLine();
            $this->info("📈 Statistics:");
            $this->info("   Users with watch history: {$uniqueUsers}");
            $this->info("   Videos watched: {$uniqueVideos}");
            $this->info("   Average watches per user: {$avgWatchesPerUser}");
            $this->info("   Completed videos: {$completedCount}");
        }
    }
}
