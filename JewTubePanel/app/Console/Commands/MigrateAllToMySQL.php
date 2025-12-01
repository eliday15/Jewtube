<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MigrateAllToMySQL extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:all-to-mysql
                            {--skip-users : Skip user migration}
                            {--skip-channels : Skip channel migration}
                            {--skip-categories : Skip category migration}
                            {--skip-videos : Skip video migration}
                            {--skip-comments : Skip comment migration}
                            {--skip-video-urls : Skip video URL population}
                            {--skip-subscriptions : Skip subscription extraction}
                            {--skip-video-likes : Skip video likes extraction}
                            {--skip-comment-likes : Skip comment likes extraction}
                            {--skip-watch-history : Skip watch history extraction}
                            {--skip-ads : Skip ads migration}
                            {--skip-reports : Skip reports migration}
                            {--skip-fcm-tokens : Skip FCM tokens extraction}
                            {--skip-timestamps : Skip timestamp normalization}
                            {--skip-algolia : Skip Algolia search indexing}
                            {--users-limit=500 : Users per batch}
                            {--channels-limit=100 : Channels per batch}
                            {--videos-limit=500 : Videos per batch}
                            {--comments-limit=1000 : Comments per batch}
                            {--video-urls-limit=1000 : Video URLs per batch}
                            {--subscriptions-limit=0 : Subscriptions users per batch (0 = all)}
                            {--video-likes-limit=0 : Video likes videos per batch (0 = all)}
                            {--comment-likes-limit=0 : Comment likes comments per batch (0 = all)}
                            {--watch-history-limit=0 : Watch history users per batch (0 = all)}
                            {--fcm-tokens-limit=0 : FCM tokens users per batch (0 = all)}
                            {--dry-run : Show what would be migrated without executing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Master command to migrate all data from Firebase to MySQL in the correct order';

    /**
     * Migration definitions with dependencies
     */
    protected $migrations = [
        'users' => [
            'command' => 'migrate:users-to-mysql',
            'description' => 'Migrate users from Firebase to MySQL',
            'depends_on' => [],
            'skip_option' => 'skip-users',
            'limit_option' => 'users-limit',
            'default_limit' => 500
        ],
        'channels' => [
            'command' => 'migrate:channels-to-mysql',
            'description' => 'Migrate channels from Firebase to MySQL',
            'depends_on' => ['users'],
            'skip_option' => 'skip-channels',
            'limit_option' => 'channels-limit',
            'default_limit' => 100
        ],
        'categories' => [
            'command' => 'migrate:categories-to-mysql',
            'description' => 'Migrate categories from Firebase to MySQL',
            'depends_on' => ['channels'],
            'skip_option' => 'skip-categories',
            'limit_option' => null,
            'default_limit' => null
        ],
        'videos' => [
            'command' => 'migrate:videos-to-mysql',
            'description' => 'Migrate videos from Firebase to MySQL',
            'depends_on' => ['channels', 'categories'],
            'skip_option' => 'skip-videos',
            'limit_option' => 'videos-limit',
            'default_limit' => 500
        ],
        'comments' => [
            'command' => 'migrate:comments-to-mysql',
            'description' => 'Migrate comments from Firebase to MySQL',
            'depends_on' => ['videos', 'users'],
            'skip_option' => 'skip-comments',
            'limit_option' => 'comments-limit',
            'default_limit' => 1000
        ],
        'video-urls' => [
            'command' => 'migrate:video-urls',
            'description' => 'Populate missing video URLs from Firebase',
            'depends_on' => ['videos'],
            'skip_option' => 'skip-video-urls',
            'limit_option' => 'video-urls-limit',
            'default_limit' => 1000
        ],
        'subscriptions' => [
            'command' => 'migrate:extract-subscriptions',
            'description' => 'Extract subscriptions from Firebase arrays to MySQL',
            'depends_on' => ['users', 'channels'],
            'skip_option' => 'skip-subscriptions',
            'limit_option' => 'subscriptions-limit',
            'default_limit' => 0
        ],
        'video-likes' => [
            'command' => 'migrate:extract-video-likes',
            'description' => 'Extract video likes from Firebase arrays to MySQL',
            'depends_on' => ['videos', 'users'],
            'skip_option' => 'skip-video-likes',
            'limit_option' => 'video-likes-limit',
            'default_limit' => 0
        ],
        'comment-likes' => [
            'command' => 'migrate:extract-comment-likes',
            'description' => 'Extract comment likes from Firebase arrays to MySQL',
            'depends_on' => ['comments', 'users'],
            'skip_option' => 'skip-comment-likes',
            'limit_option' => 'comment-likes-limit',
            'default_limit' => 0
        ],
        'watch-history' => [
            'command' => 'migrate:extract-watch-history',
            'description' => 'Extract watch history from Firebase arrays to MySQL',
            'depends_on' => ['videos', 'users'],
            'skip_option' => 'skip-watch-history',
            'limit_option' => 'watch-history-limit',
            'default_limit' => 0
        ],
        'ads' => [
            'command' => 'migrate:ads-to-mysql',
            'description' => 'Migrate ads from Firebase to MySQL',
            'depends_on' => [],
            'skip_option' => 'skip-ads',
            'limit_option' => null,
            'default_limit' => null
        ],
        'reports' => [
            'command' => 'migrate:reports-to-mysql',
            'description' => 'Migrate reports from Firebase to MySQL',
            'depends_on' => ['users', 'videos', 'comments', 'channels'],
            'skip_option' => 'skip-reports',
            'limit_option' => null,
            'default_limit' => null
        ],
        'fcm-tokens' => [
            'command' => 'migrate:extract-fcm-tokens',
            'description' => 'Extract FCM tokens from Firebase users to MySQL',
            'depends_on' => ['users'],
            'skip_option' => 'skip-fcm-tokens',
            'limit_option' => 'fcm-tokens-limit',
            'default_limit' => 0
        ],
        'timestamps' => [
            'command' => 'firestore:migrate-timestamps',
            'description' => 'Normalize timestamps in Firestore',
            'depends_on' => [],
            'skip_option' => 'skip-timestamps',
            'limit_option' => null,
            'default_limit' => null
        ],
        'algolia' => [
            'command' => 'scout:index-algolia',
            'description' => 'Index videos and channels to Algolia search',
            'depends_on' => ['videos', 'channels'],
            'skip_option' => 'skip-algolia',
            'limit_option' => null,
            'default_limit' => null
        ]
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->showBanner();

        if ($this->option('dry-run')) {
            $this->info('🔍 DRY RUN MODE - No migrations will be executed');
            $this->newLine();
        }

        // Display migration plan
        $this->displayMigrationPlan();

        // Confirm execution
        if (!$this->option('dry-run') && !$this->confirm('Do you want to proceed with the migration?', true)) {
            $this->warn('❌ Migration cancelled by user');
            return Command::FAILURE;
        }

        $this->newLine();
        $startTime = now();

        // Track overall statistics
        $stats = [
            'total' => 0,
            'completed' => 0,
            'skipped' => 0,
            'failed' => 0,
            'migrations' => []
        ];

        // Execute migrations in dependency order
        $executed = [];
        foreach ($this->migrations as $key => $migration) {
            $stats['total']++;

            // Check if should skip
            if ($this->option($migration['skip_option'])) {
                $this->warn("⏩ Skipping: {$migration['description']}");
                $stats['skipped']++;
                $stats['migrations'][$key] = 'skipped';
                continue;
            }

            // Check dependencies
            $missingDeps = array_diff($migration['depends_on'], $executed);
            if (!empty($missingDeps)) {
                $this->error("❌ Cannot run {$key}: Missing dependencies: " . implode(', ', $missingDeps));
                $stats['failed']++;
                $stats['migrations'][$key] = 'failed';
                continue;
            }

            // Execute migration
            $result = $this->executeMigration($key, $migration);

            if ($result === Command::SUCCESS) {
                $stats['completed']++;
                $stats['migrations'][$key] = 'completed';
                $executed[] = $key;
            } else {
                $stats['failed']++;
                $stats['migrations'][$key] = 'failed';

                // Ask if should continue
                if (!$this->confirm("Migration '{$key}' failed. Continue with remaining migrations?", false)) {
                    $this->error('Migration process aborted by user');
                    break;
                }
            }

            $this->newLine();
        }

        // Display summary
        $this->displaySummary($stats, $startTime);

        return $stats['failed'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * Display banner
     */
    protected function showBanner()
    {
        $this->info('╔═══════════════════════════════════════════════════════════════════════════╗');
        $this->info('║  JEWTUBE MASTER MIGRATION - Firebase → MySQL                             ║');
        $this->info('╠═══════════════════════════════════════════════════════════════════════════╣');
        $this->info('║  This will migrate all data in the correct order:                        ║');
        $this->info('║                                                                           ║');
        $this->info('║  PHASE 1: Core Entities                                                  ║');
        $this->info('║    Users → Channels → Categories → Videos → Comments → Video URLs        ║');
        $this->info('║                                                                           ║');
        $this->info('║  PHASE 2: Relational Data                                                ║');
        $this->info('║    Subscriptions → Video Likes → Comment Likes → Watch History          ║');
        $this->info('║    Ads → Reports → FCM Tokens                                           ║');
        $this->info('║                                                                           ║');
        $this->info('║  PHASE 3: Post-Processing                                                ║');
        $this->info('║    Timestamp Normalization → Algolia Search Indexing                     ║');
        $this->info('╚═══════════════════════════════════════════════════════════════════════════╝');
        $this->newLine();
    }

    /**
     * Display migration plan
     */
    protected function displayMigrationPlan()
    {
        $this->info('📋 Migration Plan:');
        $this->newLine();

        $number = 1;
        foreach ($this->migrations as $key => $migration) {
            $status = $this->option($migration['skip_option']) ? '⏩ SKIP' : '✅ RUN';
            $limit = $migration['limit_option'] ? $this->option($migration['limit_option']) : 'N/A';
            $deps = empty($migration['depends_on']) ? 'None' : implode(', ', $migration['depends_on']);

            $this->line(sprintf(
                '%d. [%s] %s',
                $number++,
                $status,
                $migration['description']
            ));

            $this->line(sprintf(
                '   Command: %s | Batch: %s | Depends on: %s',
                $migration['command'],
                $limit,
                $deps
            ));

            $this->newLine();
        }
    }

    /**
     * Execute a single migration
     */
    protected function executeMigration(string $key, array $migration): int
    {
        $this->info("🚀 Starting: {$migration['description']}");
        $this->line("   Command: {$migration['command']}");

        if ($this->option('dry-run')) {
            $this->line('   [DRY RUN] Would execute migration');
            return Command::SUCCESS;
        }

        // Build command with options
        $commandOptions = [];
        if ($migration['limit_option']) {
            $limit = $this->option($migration['limit_option']);
            $commandOptions['--limit'] = $limit;
        }

        try {
            $startTime = now();

            // Execute the migration command
            $exitCode = Artisan::call($migration['command'], $commandOptions, $this->output);

            $duration = now()->diffInSeconds($startTime);

            if ($exitCode === Command::SUCCESS) {
                $this->info("✅ Completed: {$migration['description']} (Duration: {$duration}s)");
            } else {
                $this->error("❌ Failed: {$migration['description']} (Exit code: {$exitCode})");
            }

            return $exitCode;

        } catch (\Exception $e) {
            $this->error("❌ Exception during {$key}: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Display final summary
     */
    protected function displaySummary(array $stats, $startTime)
    {
        $duration = now()->diffInSeconds($startTime);
        $minutes = floor($duration / 60);
        $seconds = $duration % 60;

        $this->newLine(2);
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║  MIGRATION SUMMARY                                         ║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info(sprintf('║  Total Migrations:  %-38d ║', $stats['total']));
        $this->info(sprintf('║  ✅ Completed:      %-38d ║', $stats['completed']));
        $this->info(sprintf('║  ⏩ Skipped:        %-38d ║', $stats['skipped']));
        $this->info(sprintf('║  ❌ Failed:         %-38d ║', $stats['failed']));
        $this->info(sprintf('║  ⏱️  Duration:       %dm %ds%29s ║', $minutes, $seconds, ''));
        $this->info('╚════════════════════════════════════════════════════════════╝');

        $this->newLine();

        // Detailed status
        $this->info('📊 Detailed Status:');
        foreach ($stats['migrations'] as $key => $status) {
            $icon = match($status) {
                'completed' => '✅',
                'skipped' => '⏩',
                'failed' => '❌',
                default => '❓'
            };
            $this->line("   {$icon} {$key}: " . strtoupper($status));
        }

        $this->newLine();

        if ($stats['failed'] > 0) {
            $this->error('⚠️  Some migrations failed. Check logs for details.');
        } elseif ($stats['completed'] > 0) {
            $this->info('🎉 All migrations completed successfully!');
        }

        // Next steps
        if ($stats['completed'] > 0 && !$this->option('dry-run')) {
            $this->newLine();
            $this->info('📝 Next Steps:');
            $this->line('   1. Verify data integrity in MySQL tables');
            $this->line('   2. Test application functionality');
            $this->line('   3. Update fetch commands to use MySQL (if not done)');
            $this->line('   4. Clear application cache: php artisan cache:clear');
            $this->line('   5. Monitor for any issues in production');
        }
    }
}
