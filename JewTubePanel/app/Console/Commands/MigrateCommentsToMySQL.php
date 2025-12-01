<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\PlatformComment;
use App\Models\PlatformVideo;
use App\Models\PlatformUser;
use Carbon\Carbon;

class MigrateCommentsToMySQL extends Command
{
    protected $signature = 'migrate:comments-to-mysql
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of comments to migrate (0 = all)}
                            {--skip=0 : Skip first N comments}';

    protected $description = 'Migrate comments from Firebase Firestore to MySQL platform_comments table';

    protected FirestoreRestService $firestore;
    protected int $migrated = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $commentIdMap = [];  // Maps Firebase comment IDs to MySQL IDs for parent_id resolution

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

        $this->info('🚀 Starting Firebase → MySQL Comment Migration');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) $this->info('Limit: ' . $limit . ' comments');
        if ($skip > 0) $this->info('Skip: First ' . $skip . ' comments');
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
            // Fetch all comments from Firebase
            $this->info('📥 Fetching comments from Firestore...');
            $firebaseComments = $this->firestore->getDocuments('comments');
            $totalComments = count($firebaseComments);
            $this->info("Found {$totalComments} comments in Firebase");
            $this->newLine();

            // Apply skip and limit
            if ($skip > 0) {
                $firebaseComments = array_slice($firebaseComments, $skip);
            }
            if ($limit > 0) {
                $firebaseComments = array_slice($firebaseComments, 0, $limit);
            }

            $processCount = count($firebaseComments);
            $this->info("Processing {$processCount} comments...");

            // Two-pass approach for nested comments:
            // Pass 1: Migrate top-level comments (no parent)
            // Pass 2: Migrate nested comments (with parent_id)

            // Separate comments into top-level and nested
            $topLevelComments = [];
            $nestedComments = [];

            foreach ($firebaseComments as $comment) {
                $parentId = $comment['parentId'] ?? null;
                if (!$parentId) {
                    $topLevelComments[] = $comment;
                } else {
                    $nestedComments[] = $comment;
                }
            }

            $this->info("Top-level comments: " . count($topLevelComments));
            $this->info("Nested comments: " . count($nestedComments));
            $this->newLine();

            // Pass 1: Migrate top-level comments
            if (!empty($topLevelComments)) {
                $this->info("📝 Pass 1: Migrating top-level comments...");
                $bar = $this->output->createProgressBar(count($topLevelComments));
                $bar->start();

                foreach ($topLevelComments as $firebaseComment) {
                    $this->migrateComment($firebaseComment, $dryRun, null);
                    $bar->advance();
                }

                $bar->finish();
                $this->newLine(2);
            }

            // Pass 2: Migrate nested comments
            if (!empty($nestedComments)) {
                $this->info("📝 Pass 2: Migrating nested comments...");
                $bar = $this->output->createProgressBar(count($nestedComments));
                $bar->start();

                foreach ($nestedComments as $firebaseComment) {
                    $parentFirebaseId = $firebaseComment['parentId'] ?? null;
                    $this->migrateComment($firebaseComment, $dryRun, $parentFirebaseId);
                    $bar->advance();
                }

                $bar->finish();
                $this->newLine(2);
            }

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

    protected function migrateComment(array $firebaseComment, bool $dryRun, ?string $parentFirebaseId): void
    {
        try {
            $firebaseId = $firebaseComment['_firestore_id'] ?? null;

            if (!$firebaseId) {
                $this->errors++;
                $this->errorLog[] = "Comment missing Firebase ID";
                return;
            }

            // Check if already migrated
            if (!$dryRun) {
                $existingComment = PlatformComment::where('firebase_id', $firebaseId)->first();
                if ($existingComment) {
                    $this->skipped++;
                    // Store mapping for nested comments
                    $this->commentIdMap[$firebaseId] = $existingComment->id;
                    return;
                }
            }

            // Transform Firebase data to MySQL format
            $commentData = $this->transformCommentData($firebaseComment, $parentFirebaseId);

            if (!$dryRun) {
                $comment = PlatformComment::create($commentData);
                // Store mapping for nested comments
                $this->commentIdMap[$firebaseId] = $comment->id;
            }

            $this->migrated++;

        } catch (\Exception $e) {
            $this->errors++;
            $errorMsg = "Comment {$firebaseId}: " . $e->getMessage();
            $this->errorLog[] = $errorMsg;
        }
    }

    protected function transformCommentData(array $firebaseComment, ?string $parentFirebaseId): array
    {
        $firebaseId = $firebaseComment['_firestore_id'];

        // CRITICAL: Map video ID to MySQL ID
        // videoId can be either Firebase ID (alphanumeric) or MySQL ID (numeric)
        $videoId = $firebaseComment['videoId'] ?? null;

        if (!$videoId) {
            throw new \Exception("Comment has no videoId");
        }

        // Try to find video by Firebase ID first, then by MySQL ID
        $video = null;
        if (is_numeric($videoId)) {
            // Could be MySQL ID - try that first
            $video = PlatformVideo::find($videoId);
            if (!$video) {
                // Maybe it's a numeric Firebase ID
                $video = PlatformVideo::where('firebase_id', (string) $videoId)->first();
            }
        } else {
            // Alphanumeric - definitely Firebase ID
            $video = PlatformVideo::where('firebase_id', $videoId)->first();
        }

        if (!$video) {
            throw new \Exception("Video not found in MySQL: {$videoId}");
        }

        // CRITICAL: Map user Firebase UID to MySQL ID
        $userFirebaseUid = $firebaseComment['userId'] ?? null;

        if (!$userFirebaseUid) {
            throw new \Exception("Comment has no userId");
        }

        $user = PlatformUser::where('firebase_uid', $userFirebaseUid)->first();

        if (!$user) {
            throw new \Exception("User not found in MySQL: {$userFirebaseUid}");
        }

        // Map parent comment if exists
        $parentId = null;
        if ($parentFirebaseId) {
            // Try to find parent in our mapping cache first
            if (isset($this->commentIdMap[$parentFirebaseId])) {
                $parentId = $this->commentIdMap[$parentFirebaseId];
            } else {
                // Fallback: lookup in database
                $parentComment = PlatformComment::where('firebase_id', $parentFirebaseId)->first();
                if ($parentComment) {
                    $parentId = $parentComment->id;
                    $this->commentIdMap[$parentFirebaseId] = $parentComment->id;
                } else {
                    // Parent not found - this nested comment will become top-level
                    $this->warn("Warning: Parent comment {$parentFirebaseId} not found for comment {$firebaseId}");
                }
            }
        }

        // Handle like count (can be array or integer)
        $likeCount = $this->extractCount($firebaseComment['likes'] ?? 0);

        // Map Firebase status to MySQL status
        $firebaseStatus = $firebaseComment['status'] ?? 'approved';
        $status = match (strtolower($firebaseStatus)) {
            'approved' => 'approved',
            'underreview', 'pending' => 'underreview',
            'rejected' => 'rejected',
            default => 'approved'
        };

        return [
            'firebase_id' => $firebaseId,
            'video_id' => $video->id,  // Foreign key to platform_videos
            'user_id' => $user->id,  // Foreign key to platform_users
            'parent_id' => $parentId,  // Foreign key to platform_comments (nullable)
            'comment_text' => $firebaseComment['text'] ?? $firebaseComment['comment'] ?? '',
            'edited' => $firebaseComment['edited'] ?? false,
            'like_count' => $likeCount,
            'status' => $status,
            'rejection_reason' => $firebaseComment['rejectionReason'] ?? null,
            'created_at' => $this->parseFirebaseTimestamp($firebaseComment['createdAt'] ?? $firebaseComment['commentTime'] ?? null),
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
        $this->info("✅ Comments migrated: {$this->migrated}");
        $this->info("⏭️  Comments skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Migration completed!');

            // Verify count
            $mysqlCount = PlatformComment::count();
            $this->info("MySQL platform_comments table now has {$mysqlCount} records");
        }
    }
}
