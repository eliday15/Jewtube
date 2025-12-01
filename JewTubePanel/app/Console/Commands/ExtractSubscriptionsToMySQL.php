<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\Subscription;
use App\Models\PlatformUser;
use App\Models\PlatformChannel;
use Carbon\Carbon;

class ExtractSubscriptionsToMySQL extends Command
{
    protected $signature = 'migrate:extract-subscriptions
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of users to process (0 = all)}
                            {--skip=0 : Skip first N users}
                            {--source=both : Source to extract from (users|channels|both)}';

    protected $description = 'Extract subscriptions from Firebase arrays to MySQL subscriptions table';

    protected FirestoreRestService $firestore;
    protected int $created = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];
    protected array $processedPairs = [];  // Track user_id+channel_id pairs to prevent duplicates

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
        $source = $this->option('source');

        $this->info('🚀 Starting Firebase → MySQL Subscriptions Extraction');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        $this->info('Source: ' . $source);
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

        // Check if channels have been migrated
        $channelCount = PlatformChannel::count();
        if ($channelCount == 0) {
            $this->error('❌ No channels found in platform_channels table!');
            $this->error('Please migrate channels first: php artisan migrate:channels-to-mysql');
            return 1;
        }
        $this->info("✅ Found {$channelCount} channels in MySQL");
        $this->newLine();

        try {
            // Extract from users.subscribedTo[] arrays
            if ($source === 'users' || $source === 'both') {
                $this->extractFromUsers($dryRun, $limit, $skip);
            }

            // Extract from channels.subscriberlist[] arrays
            if ($source === 'channels' || $source === 'both') {
                $this->extractFromChannels($dryRun, $limit, $skip);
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
            $this->error('❌ Extraction failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }

    protected function extractFromUsers(bool $dryRun, int $limit, int $skip): void
    {
        $this->info('📝 Extracting from users.subscribedTo[] arrays...');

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
                // Fetch Firebase user document to get subscribedTo array
                $firebaseUser = $this->firestore->getDocument('users', $user->firebase_uid);

                $subscribedTo = $firebaseUser['subscribedTo'] ?? [];

                if (empty($subscribedTo) || !is_array($subscribedTo)) {
                    $bar->advance();
                    continue;
                }

                // Process each subscribed channel
                foreach ($subscribedTo as $channelFirebaseId) {
                    $this->createSubscription($user->id, $channelFirebaseId, $dryRun);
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

    protected function extractFromChannels(bool $dryRun, int $limit, int $skip): void
    {
        $this->info('📝 Extracting from channels.subscriberlist[] arrays...');

        // Get all channels from MySQL
        $channelsQuery = PlatformChannel::orderBy('id');
        if ($skip > 0) {
            $channelsQuery->skip($skip);
        }
        if ($limit > 0) {
            $channelsQuery->limit($limit);
        }

        $channels = $channelsQuery->get();
        $this->info("Processing {$channels->count()} channels...");

        $bar = $this->output->createProgressBar($channels->count());
        $bar->start();

        foreach ($channels as $channel) {
            try {
                // Fetch Firebase channel document to get subscriberlist array
                $firebaseChannel = $this->firestore->getDocument('channels', $channel->firebase_id);

                $subscriberList = $firebaseChannel['subscriberlist'] ?? [];

                if (empty($subscriberList) || !is_array($subscriberList)) {
                    $bar->advance();
                    continue;
                }

                // Process each subscriber
                foreach ($subscriberList as $userFirebaseUid) {
                    // Find user by Firebase UID
                    $user = PlatformUser::where('firebase_uid', $userFirebaseUid)->first();

                    if (!$user) {
                        // User not found - skip silently (might not be migrated)
                        continue;
                    }

                    $this->createSubscription($user->id, $channel->firebase_id, $dryRun);
                }

            } catch (\Exception $e) {
                $this->errors++;
                $this->errorLog[] = "Channel {$channel->firebase_id}: " . $e->getMessage();
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
    }

    protected function createSubscription(int $userId, string $channelFirebaseId, bool $dryRun): void
    {
        try {
            // Find channel by Firebase ID
            $channel = PlatformChannel::where('firebase_id', $channelFirebaseId)->first();

            if (!$channel) {
                // Channel not found - might not be migrated or doesn't exist
                return;
            }

            // Create unique pair identifier for deduplication
            $pairKey = "{$userId}_{$channel->id}";

            // Check if we've already processed this pair in this run
            if (isset($this->processedPairs[$pairKey])) {
                $this->skipped++;
                return;
            }

            // Mark as processed (for deduplication within this run)
            $this->processedPairs[$pairKey] = true;

            if ($dryRun) {
                $this->created++;
                return;
            }

            // Check if subscription already exists in database
            $existing = Subscription::where('user_id', $userId)
                ->where('channel_id', $channel->id)
                ->first();

            if ($existing) {
                $this->skipped++;
                return;
            }

            // Create subscription record
            Subscription::create([
                'user_id' => $userId,
                'channel_id' => $channel->id,
                'notifications_enabled' => true,  // Default to enabled
                'subscribed_at' => Carbon::now(),
            ]);

            $this->created++;

        } catch (\Exception $e) {
            $this->errors++;
            $this->errorLog[] = "Subscription (user:{$userId}, channel:{$channelFirebaseId}): " . $e->getMessage();
        }
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Extraction Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Subscriptions created: {$this->created}");
        $this->info("⏭️  Subscriptions skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Extraction completed!');

            // Verify count
            $mysqlCount = Subscription::count();
            $this->info("MySQL subscriptions table now has {$mysqlCount} records");

            // Show some statistics
            $uniqueUsers = Subscription::distinct('user_id')->count('user_id');
            $uniqueChannels = Subscription::distinct('channel_id')->count('channel_id');
            $avgSubsPerUser = $mysqlCount > 0 ? round($mysqlCount / $uniqueUsers, 2) : 0;

            $this->newLine();
            $this->info("📈 Statistics:");
            $this->info("   Users with subscriptions: {$uniqueUsers}");
            $this->info("   Channels with subscribers: {$uniqueChannels}");
            $this->info("   Average subscriptions per user: {$avgSubsPerUser}");
        }
    }
}
