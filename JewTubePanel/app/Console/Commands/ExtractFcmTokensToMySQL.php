<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\UserFcmToken;
use App\Models\PlatformUser;

class ExtractFcmTokensToMySQL extends Command
{
    protected $signature = 'migrate:extract-fcm-tokens
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of users to process (0 = all)}';

    protected $description = 'Extract FCM tokens from Firebase users array to MySQL user_fcm_tokens table';

    protected FirestoreRestService $firestore;
    protected int $extracted = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];

    public function __construct()
    {
        parent::__construct();
        $this->firestore = new FirestoreRestService();
    }

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');

        $this->info('🚀 Starting FCM Token Extraction from Firebase');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) $this->info('Limit: ' . $limit . ' users');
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

        try {
            // Fetch all users from Firebase to get their tokens
            $this->info('📥 Fetching users from Firestore...');
            $firebaseUsers = $this->firestore->getDocuments('users');
            $totalUsers = count($firebaseUsers);
            $this->info("Found {$totalUsers} users in Firebase");

            if ($limit > 0) {
                $firebaseUsers = array_slice($firebaseUsers, 0, $limit);
                $this->info("Processing first {$limit} users");
            }

            $this->newLine();

            // Build cache of Firebase UID to MySQL user ID
            $this->info('📋 Building user cache...');
            $userCache = [];
            PlatformUser::select('id', 'firebase_uid')->chunk(1000, function ($users) use (&$userCache) {
                foreach ($users as $user) {
                    if ($user->firebase_uid) {
                        $userCache[$user->firebase_uid] = $user->id;
                    }
                }
            });
            $this->info("Cached " . count($userCache) . " users");
            $this->newLine();

            // Process users
            $this->info('📝 Extracting FCM tokens...');
            $bar = $this->output->createProgressBar(count($firebaseUsers));
            $bar->start();

            foreach ($firebaseUsers as $firebaseUser) {
                $this->processUserTokens($firebaseUser, $userCache, $dryRun);
                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            // Display summary
            $this->displaySummary($dryRun);

            // Display errors if any
            if ($this->errors > 0 && !empty($this->errorLog)) {
                $this->newLine();
                $this->error('❌ Sample errors:');
                foreach (array_slice($this->errorLog, 0, 5) as $error) {
                    $this->error("  - {$error}");
                }
                if (count($this->errorLog) > 5) {
                    $this->warn("  ... and " . (count($this->errorLog) - 5) . " more errors");
                }
            }

            return $this->errors > 0 ? 1 : 0;

        } catch (\Exception $e) {
            $this->error('❌ Extraction failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }

    protected function processUserTokens(array $firebaseUser, array $userCache, bool $dryRun): void
    {
        $firebaseUid = $firebaseUser['_firestore_id'] ?? null;

        if (!$firebaseUid) {
            return;
        }

        // Get tokens array from Firebase user
        $tokens = $firebaseUser['tokens'] ?? [];

        if (empty($tokens) || !is_array($tokens)) {
            return; // No tokens to process
        }

        // Find MySQL user
        $mysqlUserId = $userCache[$firebaseUid] ?? null;

        if (!$mysqlUserId) {
            $this->errors++;
            $this->errorLog[] = "User not found in MySQL: {$firebaseUid}";
            return;
        }

        // Process each token
        foreach ($tokens as $token) {
            if (empty($token) || !is_string($token)) {
                continue;
            }

            try {
                if ($dryRun) {
                    $this->extracted++;
                    continue;
                }

                // Check if token already exists
                $exists = UserFcmToken::where('token', $token)->exists();
                if ($exists) {
                    $this->skipped++;
                    continue;
                }

                // Create token record
                UserFcmToken::create([
                    'user_id' => $mysqlUserId,
                    'token' => $token,
                    'device_type' => $this->detectDeviceType($token),
                ]);

                $this->extracted++;

            } catch (\Exception $e) {
                $this->errors++;
                if (count($this->errorLog) < 20) {
                    $this->errorLog[] = "Token for user {$firebaseUid}: " . $e->getMessage();
                }
            }
        }
    }

    /**
     * Try to detect device type from token format.
     */
    protected function detectDeviceType(string $token): ?string
    {
        // FCM tokens have different formats for different platforms
        // This is a best-effort detection
        if (str_starts_with($token, 'c') || str_starts_with($token, 'd') || str_starts_with($token, 'e') || str_starts_with($token, 'f')) {
            // Most FCM tokens for Android/iOS start with these characters
            return null; // Can't reliably detect
        }
        return null;
    }

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Extraction Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ FCM tokens extracted: {$this->extracted}");
        $this->info("⏭️  Tokens skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Extraction completed!');

            // Verify count
            $mysqlCount = UserFcmToken::count();
            $this->info("MySQL user_fcm_tokens table now has {$mysqlCount} records");
        }
    }
}
