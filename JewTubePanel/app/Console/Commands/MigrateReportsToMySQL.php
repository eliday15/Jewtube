<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\PlatformReport;
use App\Models\PlatformUser;
use App\Models\PlatformVideo;
use App\Models\PlatformComment;
use App\Models\PlatformChannel;
use Carbon\Carbon;

/**
 * Migrate reports from Firebase Firestore to MySQL.
 *
 * This command extracts reports from the 'reports' collection in Firestore
 * and creates corresponding records in the platform_reports MySQL table.
 */
class MigrateReportsToMySQL extends Command
{
    protected $signature = 'migrate:reports-to-mysql
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of reports to migrate (0 = all)}
                            {--skip=0 : Skip first N reports}';

    protected $description = 'Migrate reports from Firebase Firestore to MySQL platform_reports table';

    protected FirestoreRestService $firestore;
    protected int $migrated = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $userCache = [];
    protected array $videoCache = [];
    protected array $commentCache = [];
    protected array $channelCache = [];

    public function __construct()
    {
        parent::__construct();
        $this->firestore = new FirestoreRestService();
    }

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $skip = (int) $this->option('skip');

        $this->info('🚀 Starting Firebase → MySQL Reports Migration');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) {
            $this->info('Limit: ' . $limit . ' reports');
        }
        if ($skip > 0) {
            $this->info('Skip: First ' . $skip . ' reports');
        }
        $this->newLine();

        // Check prerequisites
        $userCount = PlatformUser::count();
        if ($userCount == 0) {
            $this->error('❌ No users found in platform_users table!');
            $this->error('Please migrate users first: php artisan migrate:users-to-mysql');
            return Command::FAILURE;
        }
        $this->info("✅ Found {$userCount} users in MySQL");

        try {
            // Build caches for performance
            $this->info('📝 Building lookup caches...');
            $this->buildCaches();
            $this->info("✅ Caches built");
            $this->newLine();

            // Fetch reports from Firebase
            $this->info('📥 Fetching reports from Firestore...');
            $firebaseReports = $this->firestore->getDocuments('reports');
            $totalReports = count($firebaseReports);

            if ($totalReports == 0) {
                $this->info('ℹ️  No reports found in Firestore. Nothing to migrate.');
                return Command::SUCCESS;
            }

            $this->info("Found {$totalReports} reports in Firebase");
            $this->newLine();

            // Apply skip and limit
            if ($skip > 0) {
                $firebaseReports = array_slice($firebaseReports, $skip);
            }
            if ($limit > 0) {
                $firebaseReports = array_slice($firebaseReports, 0, $limit);
            }

            $processCount = count($firebaseReports);
            $this->info("Processing {$processCount} reports...");

            // Progress bar
            $bar = $this->output->createProgressBar($processCount);
            $bar->start();

            foreach ($firebaseReports as $firebaseReport) {
                $this->migrateReport($firebaseReport, $dryRun);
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

            return $this->errors > 0 ? Command::FAILURE : Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('❌ Migration failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Build lookup caches for performance.
     */
    protected function buildCaches(): void
    {
        // Cache users
        $users = PlatformUser::select('id', 'firebase_uid')->get();
        foreach ($users as $user) {
            $this->userCache[$user->firebase_uid] = $user->id;
        }

        // Cache videos
        $videos = PlatformVideo::select('id', 'firebase_id')->get();
        foreach ($videos as $video) {
            $this->videoCache[$video->firebase_id] = $video->id;
        }

        // Cache comments
        $comments = PlatformComment::select('id', 'firebase_id')->get();
        foreach ($comments as $comment) {
            $this->commentCache[$comment->firebase_id] = $comment->id;
        }

        // Cache channels
        $channels = PlatformChannel::select('id', 'firebase_id')->get();
        foreach ($channels as $channel) {
            $this->channelCache[$channel->firebase_id] = $channel->id;
        }
    }

    /**
     * Migrate a single report.
     */
    protected function migrateReport(array $firebaseReport, bool $dryRun): void
    {
        try {
            $firebaseId = $firebaseReport['_firestore_id'] ?? null;

            if (!$firebaseId) {
                $this->errors++;
                $this->errorLog[] = "Report missing Firebase ID";
                return;
            }

            // Check if already migrated
            if (!$dryRun && PlatformReport::where('firebase_id', $firebaseId)->exists()) {
                $this->skipped++;
                return;
            }

            // Transform Firebase data to MySQL format
            $reportData = $this->transformReportData($firebaseReport);

            if ($reportData === null) {
                // Missing required data (user not found, etc.)
                return;
            }

            if (!$dryRun) {
                PlatformReport::create($reportData);
            }

            $this->migrated++;

        } catch (\Exception $e) {
            $this->errors++;
            $errorMsg = "Report {$firebaseId}: " . $e->getMessage();
            $this->errorLog[] = $errorMsg;
        }
    }

    /**
     * Transform Firebase report data to MySQL format.
     */
    protected function transformReportData(array $firebaseReport): ?array
    {
        $firebaseId = $firebaseReport['_firestore_id'];

        // Get reporter user ID
        $reporterFirebaseUid = $firebaseReport['userId'] ?? $firebaseReport['reportedBy'] ?? null;

        if (!$reporterFirebaseUid) {
            $this->errors++;
            $this->errorLog[] = "Report {$firebaseId}: Missing reporter user ID";
            return null;
        }

        if (!isset($this->userCache[$reporterFirebaseUid])) {
            $this->errors++;
            $this->errorLog[] = "Report {$firebaseId}: Reporter not found: {$reporterFirebaseUid}";
            return null;
        }

        $reportedByUserId = $this->userCache[$reporterFirebaseUid];

        // Determine report type and get related entity ID
        $reportType = $this->determineReportType($firebaseReport);
        $videoId = null;
        $commentId = null;
        $channelId = null;

        switch ($reportType) {
            case PlatformReport::TYPE_VIDEO:
                $videoFirebaseId = $firebaseReport['videoId'] ?? null;
                if ($videoFirebaseId && isset($this->videoCache[$videoFirebaseId])) {
                    $videoId = $this->videoCache[$videoFirebaseId];
                }
                break;

            case PlatformReport::TYPE_COMMENT:
                $commentFirebaseId = $firebaseReport['commentId'] ?? null;
                if ($commentFirebaseId && isset($this->commentCache[$commentFirebaseId])) {
                    $commentId = $this->commentCache[$commentFirebaseId];
                }
                break;

            case PlatformReport::TYPE_CHANNEL:
                $channelFirebaseId = $firebaseReport['channelId'] ?? null;
                if ($channelFirebaseId && isset($this->channelCache[$channelFirebaseId])) {
                    $channelId = $this->channelCache[$channelFirebaseId];
                }
                break;
        }

        // Map reason
        $reason = $this->mapReason($firebaseReport['reason'] ?? $firebaseReport['category'] ?? 'Other');

        // Map status
        $status = $this->mapStatus($firebaseReport['status'] ?? 'pending');

        return [
            'firebase_id' => $firebaseId,
            'reported_by_user_id' => $reportedByUserId,
            'video_id' => $videoId,
            'comment_id' => $commentId,
            'channel_id' => $channelId,
            'report_type' => $reportType,
            'reason' => $reason,
            'description' => $firebaseReport['description'] ?? $firebaseReport['details'] ?? null,
            'status' => $status,
            'resolved_by_user_id' => null,  // Will be set by admin
            'resolved_at' => null,
            'admin_notes' => $firebaseReport['adminNotes'] ?? null,
            'created_at' => $this->parseTimestamp($firebaseReport['createdAt'] ?? $firebaseReport['timestamp'] ?? null),
            'updated_at' => Carbon::now(),
        ];
    }

    /**
     * Determine report type from Firebase data.
     */
    protected function determineReportType(array $firebaseReport): string
    {
        // Check for explicit type field
        $type = $firebaseReport['type'] ?? $firebaseReport['reportType'] ?? null;

        if ($type) {
            $typeMap = [
                'video' => PlatformReport::TYPE_VIDEO,
                'comment' => PlatformReport::TYPE_COMMENT,
                'channel' => PlatformReport::TYPE_CHANNEL,
                'user' => PlatformReport::TYPE_USER,
            ];

            return $typeMap[strtolower($type)] ?? PlatformReport::TYPE_VIDEO;
        }

        // Infer from available IDs
        if (isset($firebaseReport['videoId'])) {
            return PlatformReport::TYPE_VIDEO;
        }
        if (isset($firebaseReport['commentId'])) {
            return PlatformReport::TYPE_COMMENT;
        }
        if (isset($firebaseReport['channelId'])) {
            return PlatformReport::TYPE_CHANNEL;
        }

        // Default to video
        return PlatformReport::TYPE_VIDEO;
    }

    /**
     * Map Firebase reason to platform reason.
     */
    protected function mapReason(string $reason): string
    {
        $reasonMap = [
            'sexual' => PlatformReport::REASON_SEXUAL_CONTENT,
            'sexual_content' => PlatformReport::REASON_SEXUAL_CONTENT,
            'violence' => PlatformReport::REASON_VIOLENCE,
            'violent' => PlatformReport::REASON_VIOLENCE,
            'misinformation' => PlatformReport::REASON_MISINFORMATION,
            'terrorism' => PlatformReport::REASON_TERRORISM,
            'rights' => PlatformReport::REASON_RIGHTS_INFRINGEMENT,
            'copyright' => PlatformReport::REASON_RIGHTS_INFRINGEMENT,
            'spam' => PlatformReport::REASON_SPAM,
            'harmful' => PlatformReport::REASON_HARMFUL_ACTS,
            'dangerous' => PlatformReport::REASON_HARMFUL_ACTS,
            'harassment' => PlatformReport::REASON_HARASSMENT,
            'bullying' => PlatformReport::REASON_HARASSMENT,
            'hateful' => PlatformReport::REASON_HATEFUL_CONTENT,
            'hate' => PlatformReport::REASON_HATEFUL_CONTENT,
            'abusive' => PlatformReport::REASON_HATEFUL_CONTENT,
        ];

        $lowerReason = strtolower($reason);

        foreach ($reasonMap as $key => $mappedReason) {
            if (str_contains($lowerReason, $key)) {
                return $mappedReason;
            }
        }

        // Check if it's already a valid reason
        $validReasons = PlatformReport::getReasons();
        if (in_array($reason, $validReasons)) {
            return $reason;
        }

        return PlatformReport::REASON_OTHER;
    }

    /**
     * Map Firebase status to platform status.
     */
    protected function mapStatus(string $status): string
    {
        $statusMap = [
            'pending' => PlatformReport::STATUS_PENDING,
            'under_review' => PlatformReport::STATUS_UNDER_REVIEW,
            'reviewing' => PlatformReport::STATUS_UNDER_REVIEW,
            'resolved' => PlatformReport::STATUS_RESOLVED,
            'dismissed' => PlatformReport::STATUS_DISMISSED,
            'rejected' => PlatformReport::STATUS_DISMISSED,
        ];

        return $statusMap[strtolower($status)] ?? PlatformReport::STATUS_PENDING;
    }

    /**
     * Parse Firebase timestamp.
     */
    protected function parseTimestamp($timestamp): ?Carbon
    {
        if (!$timestamp) {
            return Carbon::now();
        }

        if (is_numeric($timestamp)) {
            return Carbon::createFromTimestamp($timestamp);
        }

        if (is_string($timestamp)) {
            try {
                return Carbon::parse($timestamp);
            } catch (\Exception $e) {
                return Carbon::now();
            }
        }

        if (is_array($timestamp) && isset($timestamp['_seconds'])) {
            return Carbon::createFromTimestamp($timestamp['_seconds']);
        }

        return Carbon::now();
    }

    /**
     * Display migration summary.
     */
    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Migration Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Reports migrated: {$this->migrated}");
        $this->info("⏭️  Reports skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Migration completed!');

            // Verify count
            $mysqlCount = PlatformReport::count();
            $this->info("MySQL platform_reports table now has {$mysqlCount} records");

            // Show statistics
            $pendingCount = PlatformReport::pending()->count();
            $resolvedCount = PlatformReport::resolved()->count();

            $this->newLine();
            $this->info("📈 Statistics:");
            $this->info("   Pending reports: {$pendingCount}");
            $this->info("   Resolved reports: {$resolvedCount}");
        }
    }
}
