# Algolia Integration - Implementation Code Ready to Use

This document contains the complete, production-ready code for integrating Algolia indexing into the master sync pipeline.

---

## File 1: IndexAlgoliaFromMySQL.php (NEW FILE)

**Location**: `app/Console/Commands/IndexAlgoliaFromMySQL.php`

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use Carbon\Carbon;

class IndexAlgoliaFromMySQL extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'scout:index-algolia
                            {--dry-run : Show what would be indexed without executing}
                            {--videos : Index only videos}
                            {--channels : Index only channels}
                            {--force : Skip confirmation}';

    /**
     * The console command description.
     */
    protected $description = 'Index PlatformVideo and PlatformChannel models to Algolia';

    /**
     * Track indexing statistics
     */
    protected int $videosIndexed = 0;
    protected int $channelsIndexed = 0;
    protected int $videosSkipped = 0;
    protected int $channelsSkipped = 0;
    protected int $errors = 0;
    protected array $errorLog = [];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $videosOnly = $this->option('videos');
        $channelsOnly = $this->option('channels');

        $this->showBanner();

        if ($dryRun) {
            $this->info('🔍 DRY RUN MODE - No indexing will be executed');
            $this->newLine();
        }

        // Display what will be indexed
        $this->displayIndexingPlan($videosOnly, $channelsOnly);

        // Confirm execution
        if (!$dryRun && !$this->option('force') && !$this->confirm('Do you want to proceed with Algolia indexing?', true)) {
            $this->warn('❌ Indexing cancelled by user');
            return Command::FAILURE;
        }

        $this->newLine();
        $startTime = now();

        try {
            // Index videos (unless --channels-only)
            if (!$channelsOnly) {
                $this->indexVideos($dryRun);
            }

            // Index channels (unless --videos-only)
            if (!$videosOnly) {
                $this->indexChannels($dryRun);
            }

            // Display summary
            $this->displaySummary($startTime);

            return $this->errors > 0 ? Command::FAILURE : Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('❌ Indexing failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Display banner
     */
    protected function showBanner(): void
    {
        $this->info('╔══════════════════════════════════════════════════════════════════╗');
        $this->info('║  ALGOLIA INDEXING - MySQL to Algolia                            ║');
        $this->info('╠══════════════════════════════════════════════════════════════════╣');
        $this->info('║  This will index videos and channels from MySQL to Algolia       ║');
        $this->info('╚══════════════════════════════════════════════════════════════════╝');
        $this->newLine();
    }

    /**
     * Display indexing plan
     */
    protected function displayIndexingPlan(bool $videosOnly, bool $channelsOnly): void
    {
        $this->info('📋 Indexing Plan:');
        $this->newLine();

        if (!$channelsOnly) {
            $videoCount = PlatformVideo::count();
            $searchableCount = PlatformVideo::where('is_public', true)->where('is_deleted', false)->count();
            $this->line(sprintf('1. Videos: %d total (%d searchable)', $videoCount, $searchableCount));
            $this->line('   Index name: all_videos');
            $this->line('   Searchable if: is_public && !is_deleted');
            $this->newLine();
        }

        if (!$videosOnly) {
            $channelCount = PlatformChannel::count();
            $searchableCount = PlatformChannel::where('status', 'approved')->count();
            $step = $channelsOnly ? '1' : '2';
            $this->line(sprintf('%s. Channels: %d total (%d searchable)', $step, $channelCount, $searchableCount));
            $this->line('   Index name: all_channels');
            $this->line('   Searchable if: status === "approved"');
            $this->newLine();
        }
    }

    /**
     * Index videos to Algolia
     */
    protected function indexVideos(bool $dryRun): void
    {
        $this->info('🎬 Indexing videos to Algolia...');

        try {
            $videoCount = PlatformVideo::count();

            if ($videoCount === 0) {
                $this->warn('⚠️  No videos found in MySQL');
                return;
            }

            $bar = $this->output->createProgressBar($videoCount);
            $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
            $bar->setMessage('Initializing...');
            $bar->start();

            PlatformVideo::chunk(500, function ($videos) use ($bar, $dryRun) {
                foreach ($videos as $video) {
                    try {
                        if (!$dryRun) {
                            // Use Scout's searchable() method to index
                            if ($video->shouldBeSearchable()) {
                                $video->searchable();
                                $this->videosIndexed++;
                            } else {
                                $this->videosSkipped++;
                            }
                        } else {
                            // Dry run: count only searchable videos
                            if ($video->shouldBeSearchable()) {
                                $this->videosIndexed++;
                            } else {
                                $this->videosSkipped++;
                            }
                        }

                        $bar->setMessage("Video #{$video->id} ({$video->video_title})");
                    } catch (\Exception $e) {
                        $this->errors++;
                        $errorMsg = "Video #{$video->id}: " . $e->getMessage();
                        $this->errorLog[] = $errorMsg;
                        $bar->setMessage("ERROR: Video #{$video->id}");
                    }

                    $bar->advance();
                }
            });

            $bar->finish();
            $this->newLine();
            $this->info("✅ Videos indexed: {$this->videosIndexed}");

            if ($this->videosSkipped > 0) {
                $this->warn("⏭️  Videos skipped (private/deleted): {$this->videosSkipped}");
            }

        } catch (\Exception $e) {
            $this->error("❌ Video indexing failed: " . $e->getMessage());
            $this->errors++;
        }

        $this->newLine();
    }

    /**
     * Index channels to Algolia
     */
    protected function indexChannels(bool $dryRun): void
    {
        $this->info('📺 Indexing channels to Algolia...');

        try {
            $channelCount = PlatformChannel::count();

            if ($channelCount === 0) {
                $this->warn('⚠️  No channels found in MySQL');
                return;
            }

            $bar = $this->output->createProgressBar($channelCount);
            $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
            $bar->setMessage('Initializing...');
            $bar->start();

            PlatformChannel::chunk(500, function ($channels) use ($bar, $dryRun) {
                foreach ($channels as $channel) {
                    try {
                        if (!$dryRun) {
                            // Use Scout's searchable() method to index
                            if ($channel->shouldBeSearchable()) {
                                $channel->searchable();
                                $this->channelsIndexed++;
                            } else {
                                $this->channelsSkipped++;
                            }
                        } else {
                            // Dry run: count only searchable channels
                            if ($channel->shouldBeSearchable()) {
                                $this->channelsIndexed++;
                            } else {
                                $this->channelsSkipped++;
                            }
                        }

                        $bar->setMessage("Channel #{$channel->id} ({$channel->channel_name})");
                    } catch (\Exception $e) {
                        $this->errors++;
                        $errorMsg = "Channel #{$channel->id}: " . $e->getMessage();
                        $this->errorLog[] = $errorMsg;
                        $bar->setMessage("ERROR: Channel #{$channel->id}");
                    }

                    $bar->advance();
                }
            });

            $bar->finish();
            $this->newLine();
            $this->info("✅ Channels indexed: {$this->channelsIndexed}");

            if ($this->channelsSkipped > 0) {
                $this->warn("⏭️  Channels skipped (not approved): {$this->channelsSkipped}");
            }

        } catch (\Exception $e) {
            $this->error("❌ Channel indexing failed: " . $e->getMessage());
            $this->errors++;
        }

        $this->newLine();
    }

    /**
     * Display final summary
     */
    protected function displaySummary(Carbon $startTime): void
    {
        $duration = now()->diffInSeconds($startTime);
        $minutes = floor($duration / 60);
        $seconds = $duration % 60;

        $totalIndexed = $this->videosIndexed + $this->channelsIndexed;
        $totalSkipped = $this->videosSkipped + $this->channelsSkipped;

        $this->newLine(2);
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║  INDEXING SUMMARY                                          ║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info(sprintf('║  Total Indexed:     %-38d ║', $totalIndexed));
        $this->info(sprintf('║  ✅ Videos:        %-38d ║', $this->videosIndexed));
        $this->info(sprintf('║  ✅ Channels:      %-38d ║', $this->channelsIndexed));
        $this->info(sprintf('║  ⏭️  Skipped:       %-38d ║', $totalSkipped));
        $this->info(sprintf('║  ❌ Errors:        %-38d ║', $this->errors));
        $this->info(sprintf('║  ⏱️  Duration:      %dm %ds%29s ║', $minutes, $seconds, ''));
        $this->info('╚════════════════════════════════════════════════════════════╝');

        $this->newLine();

        if ($this->option('dry-run')) {
            $this->warn('⚠️  This was a DRY RUN. No indexing was performed.');
            $this->warn('Run without --dry-run to apply changes.');
        } else {
            if ($totalIndexed > 0) {
                $this->info("🎉 Successfully indexed {$totalIndexed} records to Algolia!");
            }
        }

        // Show errors if any
        if (!empty($this->errorLog)) {
            $this->newLine();
            $this->error('❌ Errors encountered:');
            foreach (array_slice($this->errorLog, 0, 10) as $error) {
                $this->error("  - {$error}");
            }
            if (count($this->errorLog) > 10) {
                $this->warn("  ... and " . (count($this->errorLog) - 10) . " more errors");
            }
        }
    }
}
```

---

## File 2: Update MigrateAllToMySQL.php

**Location**: `app/Console/Commands/MigrateAllToMySQL.php`

### Change 1: Update the $signature

Find this line:
```php
protected $signature = 'migrate:all-to-mysql
                        {--skip-users : Skip user migration}
                        {--skip-channels : Skip channel migration}
                        {--skip-categories : Skip category migration}
                        {--skip-videos : Skip video migration}
                        {--skip-comments : Skip comment migration}
                        {--skip-video-urls : Skip video URL population}
                        {--skip-timestamps : Skip timestamp normalization}
                        {--users-limit=500 : Users per batch}
                        {--channels-limit=100 : Channels per batch}
                        {--videos-limit=500 : Videos per batch}
                        {--comments-limit=1000 : Comments per batch}
                        {--video-urls-limit=1000 : Video URLs per batch}
                        {--dry-run : Show what would be migrated without executing}';
```

Replace with:
```php
protected $signature = 'migrate:all-to-mysql
                        {--skip-users : Skip user migration}
                        {--skip-channels : Skip channel migration}
                        {--skip-categories : Skip category migration}
                        {--skip-videos : Skip video migration}
                        {--skip-comments : Skip comment migration}
                        {--skip-video-urls : Skip video URL population}
                        {--skip-timestamps : Skip timestamp normalization}
                        {--skip-algolia : Skip Algolia indexing}
                        {--users-limit=500 : Users per batch}
                        {--channels-limit=100 : Channels per batch}
                        {--videos-limit=500 : Videos per batch}
                        {--comments-limit=1000 : Comments per batch}
                        {--video-urls-limit=1000 : Video URLs per batch}
                        {--dry-run : Show what would be migrated without executing}';
```

### Change 2: Add Algolia to migrations array

Find the `protected $migrations = [` section and add this entry AFTER the 'timestamps' entry:

```php
'algolia' => [
    'command' => 'scout:index-algolia',
    'description' => 'Index videos and channels to Algolia',
    'depends_on' => ['videos', 'channels'],
    'skip_option' => 'skip-algolia',
    'limit_option' => null,
    'default_limit' => null
],
```

The complete migrations array should look like:

```php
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
        'description' => 'Index videos and channels to Algolia',
        'depends_on' => ['videos', 'channels'],
        'skip_option' => 'skip-algolia',
        'limit_option' => null,
        'default_limit' => null
    ],
];
```

---

## Verification Checklist

After implementing, verify:

1. **New Command File**
   - [ ] File created: `app/Console/Commands/IndexAlgoliaFromMySQL.php`
   - [ ] File is valid PHP (no syntax errors)
   - [ ] Namespace is correct: `App\Console\Commands`

2. **Master Command Updated**
   - [ ] `--skip-algolia` added to signature
   - [ ] Algolia migration definition added to array
   - [ ] Dependencies set correctly: `['videos', 'channels']`

3. **Test Individual Command**
   ```bash
   php artisan scout:index-algolia --dry-run
   ```
   Expected: Shows plan without indexing

4. **Test Master Command**
   ```bash
   php artisan migrate:all-to-mysql --dry-run
   ```
   Expected: Shows Algolia as final step

5. **Test Skip Option**
   ```bash
   php artisan migrate:all-to-mysql --skip-algolia --dry-run
   ```
   Expected: Algolia step marked as "SKIP"

6. **Environment Variables**
   Check `.env` has:
   ```
   SCOUT_DRIVER=algolia
   ALGOLIA_APP_ID=your_app_id
   ALGOLIA_SECRET=your_secret_key
   ```

---

## Usage Examples

```bash
# Full migration with Algolia
php artisan migrate:all-to-mysql

# Skip Algolia
php artisan migrate:all-to-mysql --skip-algolia

# Index only (after migration)
php artisan scout:index-algolia

# Dry run everything
php artisan migrate:all-to-mysql --dry-run

# Index only videos
php artisan scout:index-algolia --videos

# Index only channels
php artisan scout:index-algolia --channels

# Without confirmation
php artisan scout:index-algolia --force
```

---

## Testing Algolia Connectivity

Before running, test Algolia credentials:

```bash
# Test if Scout is properly configured
php artisan tinker

>>> use App\Models\PlatformVideo;
>>> $video = PlatformVideo::first();
>>> $video->toSearchableArray();  // Should return array
>>> $video->searchableAs();       // Should return 'all_videos'
```

If you see output, Scout/Algolia is properly configured.

