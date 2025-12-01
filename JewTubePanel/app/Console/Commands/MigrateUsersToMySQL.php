<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirestoreRestService;
use App\Models\PlatformUser;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateUsersToMySQL extends Command
{
    protected $signature = 'migrate:users-to-mysql
                            {--dry-run : Run without making changes}
                            {--limit=0 : Limit number of users to migrate (0 = all)}
                            {--skip=0 : Skip first N users}';

    protected $description = 'Migrate users from Firebase Firestore to MySQL platform_users table';

    protected FirestoreRestService $firestore;
    protected int $migrated = 0;
    protected int $skipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];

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

        $this->info('🚀 Starting Firebase → MySQL User Migration');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        if ($limit > 0) $this->info('Limit: ' . $limit . ' users');
        if ($skip > 0) $this->info('Skip: First ' . $skip . ' users');
        $this->newLine();

        try {
            // Fetch all users from Firebase
            $this->info('📥 Fetching users from Firestore...');
            $firebaseUsers = $this->firestore->getDocuments('users');
            $totalUsers = count($firebaseUsers);
            $this->info("Found {$totalUsers} users in Firebase");
            $this->newLine();

            // Apply skip and limit
            if ($skip > 0) {
                $firebaseUsers = array_slice($firebaseUsers, $skip);
            }
            if ($limit > 0) {
                $firebaseUsers = array_slice($firebaseUsers, 0, $limit);
            }

            $processCount = count($firebaseUsers);
            $this->info("Processing {$processCount} users...");

            // Progress bar
            $bar = $this->output->createProgressBar($processCount);
            $bar->start();

            foreach ($firebaseUsers as $firebaseUser) {
                $this->migrateUser($firebaseUser, $dryRun);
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
                foreach ($this->errorLog as $error) {
                    $this->error("  - {$error}");
                }
            }

            return $this->errors > 0 ? 1 : 0;

        } catch (\Exception $e) {
            $this->error('❌ Migration failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }

    protected function migrateUser(array $firebaseUser, bool $dryRun): void
    {
        try {
            $firebaseUid = $firebaseUser['_firestore_id'] ?? null;

            if (!$firebaseUid) {
                $this->errors++;
                $this->errorLog[] = "User missing Firebase ID";
                return;
            }

            // Check if already migrated
            if (!$dryRun && PlatformUser::where('firebase_uid', $firebaseUid)->exists()) {
                $this->skipped++;
                return;
            }

            // Transform Firebase data to MySQL format
            $userData = $this->transformUserData($firebaseUser);

            if (!$dryRun) {
                PlatformUser::create($userData);
            }

            $this->migrated++;

        } catch (\Exception $e) {
            $this->errors++;
            $errorMsg = "User {$firebaseUid}: " . $e->getMessage();
            $this->errorLog[] = $errorMsg;
        }
    }

    protected function transformUserData(array $firebaseUser): array
    {
        $firebaseUid = $firebaseUser['_firestore_id'];

        // Extract fields with safe defaults
        $email = $firebaseUser['email'] ?? "user_{$firebaseUid}@jewtube.app";
        $name = $firebaseUser['name'] ?? '';
        $profileUrl = $firebaseUser['profileurl'] ?? null;
        $isAdmin = $firebaseUser['isadmin'] ?? false;

        // Parse name into first/last
        $nameParts = explode(' ', trim($name), 2);
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? '';

        return [
            'firebase_uid' => $firebaseUid,
            'email' => $email,
            'email_verified_at' => isset($firebaseUser['emailVerified']) && $firebaseUser['emailVerified']
                ? Carbon::now()
                : null,
            'first_name' => $firstName ?: null,
            'last_name' => $lastName ?: null,
            'display_name' => $name ?: null,
            'photo_url' => $profileUrl,
            'bio' => $firebaseUser['bio'] ?? null,
            'language' => $firebaseUser['language'] ?? 'en',
            'theme' => $firebaseUser['theme'] ?? 'light',
            'email_notifications' => $firebaseUser['emailNotifications'] ?? true,
            'subscribe_notifications' => $firebaseUser['subscribeNotifications'] ?? true,
            'comment_notifications' => $firebaseUser['commentNotifications'] ?? true,
            'show_subscriptions' => $firebaseUser['showSubscriptions'] ?? true,
            'show_watch_history' => $firebaseUser['showWatchHistory'] ?? false,
            'is_admin' => $isAdmin,
            'stripe_id' => $firebaseUser['stripeId'] ?? null,
            'coins' => $firebaseUser['coins'] ?? 0,
            'created_at' => $this->parseFirebaseTimestamp($firebaseUser['createdAt'] ?? null),
            'updated_at' => Carbon::now(),
        ];
    }

    protected function parseFirebaseTimestamp($timestamp): ?Carbon
    {
        if (!$timestamp) {
            return Carbon::now();
        }

        // Handle different timestamp formats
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

    protected function displaySummary(bool $dryRun): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Migration Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("✅ Users migrated: {$this->migrated}");
        $this->info("⏭️  Users skipped (already exist): {$this->skipped}");
        $this->info("❌ Errors: {$this->errors}");
        $this->info('═══════════════════════════════════════════');

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            $this->info('✅ Migration completed!');

            // Verify count
            $mysqlCount = PlatformUser::count();
            $this->info("MySQL platform_users table now has {$mysqlCount} records");
        }
    }
}
