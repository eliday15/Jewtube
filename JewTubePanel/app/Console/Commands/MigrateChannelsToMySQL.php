<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\PlatformChannel;
use App\Models\PlatformUser;
use Carbon\Carbon;

class MigrateChannelsToMySQL extends Command
{
    protected $signature = 'migrate:channels-to-mysql
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of channels to migrate (0 = all)}
                            {--skip=0 : Skip first N channels}';

    protected $description = 'Migrate channels from Firebase Firestore to MySQL platform_channels table';

    protected FirestoreRestService $firestore;
    protected int $migrated = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $firebaseUserEmailCache = [];  // Cache Firebase UID -> email mapping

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

        $this->info('🚀 Starting Firebase → MySQL Channel Migration');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) $this->info('Limit: ' . $limit . ' channels');
        if ($skip > 0) $this->info('Skip: First ' . $skip . ' channels');
        $this->newLine();

        // Check if users have been migrated
        $userCount = PlatformUser::count();
        if ($userCount == 0) {
            $this->error('❌ No users found in platform_users table!');
            $this->error('Please migrate users first: php artisan migrate:users-to-mysql');
            return 1;
        }
        $this->info("✅ Found {$userCount} users in MySQL");
        $this->newLine();

        // Build Firebase user email cache for fallback lookup
        $this->info('📝 Building Firebase user email cache for duplicate handling...');
        $this->buildFirebaseUserEmailCache();
        $this->info("✅ Cached " . count($this->firebaseUserEmailCache) . " Firebase users");
        $this->newLine();

        try {
            // Fetch all channels from Firebase
            $this->info('📥 Fetching channels from Firestore...');
            $firebaseChannels = $this->firestore->getDocuments('channels');
            $totalChannels = count($firebaseChannels);
            $this->info("Found {$totalChannels} channels in Firebase");
            $this->newLine();

            // Apply skip and limit
            if ($skip > 0) {
                $firebaseChannels = array_slice($firebaseChannels, $skip);
            }
            if ($limit > 0) {
                $firebaseChannels = array_slice($firebaseChannels, 0, $limit);
            }

            $processCount = count($firebaseChannels);
            $this->info("Processing {$processCount} channels...");

            // Progress bar
            $bar = $this->output->createProgressBar($processCount);
            $bar->start();

            foreach ($firebaseChannels as $firebaseChannel) {
                $this->migrateChannel($firebaseChannel, $dryRun);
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

    protected function migrateChannel(array $firebaseChannel, bool $dryRun): void
    {
        try {
            $firebaseId = $firebaseChannel['_firestore_id'] ?? null;

            if (!$firebaseId) {
                $this->errors++;
                $this->errorLog[] = "Channel missing Firebase ID";
                return;
            }

            // Check if already migrated
            if (!$dryRun && PlatformChannel::where('firebase_id', $firebaseId)->exists()) {
                $this->skipped++;
                return;
            }

            // Transform Firebase data to MySQL format
            $channelData = $this->transformChannelData($firebaseChannel);

            if (!$dryRun) {
                PlatformChannel::create($channelData);
            }

            $this->migrated++;

        } catch (\Exception $e) {
            $this->errors++;
            $errorMsg = "Channel {$firebaseId}: " . $e->getMessage();
            $this->errorLog[] = $errorMsg;
        }
    }

    /**
     * Build a cache of Firebase UID -> email for fallback lookup of duplicate users.
     */
    protected function buildFirebaseUserEmailCache(): void
    {
        $firebaseUsers = $this->firestore->getDocuments('users');
        foreach ($firebaseUsers as $user) {
            $uid = $user['_firestore_id'] ?? null;
            $email = $user['email'] ?? null;
            if ($uid && $email) {
                $this->firebaseUserEmailCache[$uid] = $email;
            }
        }
    }

    /**
     * Find MySQL user by Firebase UID, with fallback to email lookup for duplicates.
     */
    protected function findOwnerByFirebaseUid(string $firebaseUid): ?PlatformUser
    {
        // First try direct lookup
        $owner = PlatformUser::where('firebase_uid', $firebaseUid)->first();
        if ($owner) {
            return $owner;
        }

        // Fallback: Find the email of this Firebase user and lookup by email
        $email = $this->firebaseUserEmailCache[$firebaseUid] ?? null;
        if ($email) {
            $owner = PlatformUser::where('email', $email)->first();
            if ($owner) {
                return $owner;
            }
        }

        return null;
    }

    protected function transformChannelData(array $firebaseChannel): array
    {
        $firebaseId = $firebaseChannel['_firestore_id'];

        // CRITICAL: Map owner Firebase UID to MySQL user ID
        $ownerFirebaseUid = $firebaseChannel['owner'] ?? null;

        $owner = null;
        if ($ownerFirebaseUid) {
            $owner = $this->findOwnerByFirebaseUid($ownerFirebaseUid);
        }

        if (!$owner) {
            // Fallback: Assign to first admin user to preserve the channel data
            $owner = PlatformUser::where('is_admin', true)->first();
            if (!$owner) {
                // Ultimate fallback: Use first user
                $owner = PlatformUser::first();
            }
            if (!$owner) {
                throw new \Exception("Owner not found in MySQL: {$ownerFirebaseUid}");
            }
        }

        // Calculate subscriber count from array
        $subscriberList = $firebaseChannel['subscriberlist'] ?? [];
        $subscriberCount = is_array($subscriberList) ? count($subscriberList) : 0;

        // Handle rejection reasons (array or single string)
        $rejectionReasons = $firebaseChannel['rejectionReasons'] ?? null;
        if ($rejectionReasons && !is_array($rejectionReasons)) {
            $rejectionReasons = [$rejectionReasons];
        }

        return [
            'firebase_id' => $firebaseId,
            'owner_id' => $owner->id,  // Foreign key to platform_users
            'channel_name' => $firebaseChannel['channelname'] ?? 'Unnamed Channel',
            'profile_url' => $firebaseChannel['profileurl'] ?? null,
            'banner_url' => $firebaseChannel['bannerurl'] ?? null,
            'description' => $firebaseChannel['channeldescription'] ?? null,
            'subscriber_count' => $subscriberCount,
            'fake_subscribers' => $firebaseChannel['fakesubscriber'] ?? 0,
            'video_count' => $firebaseChannel['numberofcounts'] ?? 0,
            'total_views' => 0,  // Will be calculated from videos later
            'status' => $this->mapStatus($firebaseChannel['status'] ?? 'pending'),
            'rejection_reasons' => $rejectionReasons ? json_encode($rejectionReasons) : null,
            'is_verified' => $firebaseChannel['isverified'] ?? false,
            'approved_at' => $this->parseFirebaseTimestamp($firebaseChannel['approvedAt'] ?? null),
            'recent_upload_time' => $this->parseFirebaseTimestamp($firebaseChannel['recentUploadTime'] ?? null),
            'created_at' => $this->parseFirebaseTimestamp($firebaseChannel['createdAt'] ?? null),
            'updated_at' => Carbon::now(),
        ];
    }

    protected function mapStatus($status): string
    {
        // Firebase might have different status values
        $statusMap = [
            'pending' => 'pending',
            'approved' => 'approved',
            'rejected' => 'rejected',
            'suspended' => 'suspended',
            'Pending' => 'pending',
            'Approved' => 'approved',
            'Rejected' => 'rejected',
            'Suspended' => 'suspended',
        ];

        return $statusMap[$status] ?? 'pending';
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
        $this->info("✅ Channels migrated: {$this->migrated}");
        $this->info("⏭️  Channels skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Migration completed!');

            // Verify count
            $mysqlCount = PlatformChannel::count();
            $this->info("MySQL platform_channels table now has {$mysqlCount} records");
        }
    }
}
