<?php

namespace App\Console\Commands;

use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class IndexAlgoliaFromMySQL extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scout:index-algolia
                            {--flush : Flush existing indices before importing}
                            {--dry-run : Show what would be indexed without executing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Index videos and channels from MySQL to Algolia search';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->showBanner();

        if ($this->option('dry-run')) {
            $this->info('🔍 DRY RUN MODE - No indexing will be performed');
            $this->newLine();
        }

        // Show index plan
        $this->displayIndexPlan();

        // Confirm execution
        if (!$this->option('dry-run') && !$this->confirm('Do you want to proceed with indexing to Algolia?', true)) {
            $this->warn('❌ Indexing cancelled by user');
            return Command::FAILURE;
        }

        $this->newLine();
        $startTime = now();

        // Track statistics
        $stats = [
            'channels' => ['indexed' => 0, 'skipped' => 0, 'failed' => false],
            'videos' => ['indexed' => 0, 'skipped' => 0, 'failed' => false],
        ];

        // Flush indices if requested
        if ($this->option('flush')) {
            $this->flushIndices();
        }

        // Index channels
        $this->info('🔍 Indexing Channels to Algolia...');
        $stats['channels'] = $this->indexChannels();

        $this->newLine();

        // Index videos
        $this->info('🔍 Indexing Videos to Algolia...');
        $stats['videos'] = $this->indexVideos();

        // Display summary
        $this->displaySummary($stats, $startTime);

        $failed = $stats['channels']['failed'] || $stats['videos']['failed'];
        return $failed ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * Display banner
     */
    protected function showBanner()
    {
        $this->info('╔══════════════════════════════════════════════════════════════════╗');
        $this->info('║  ALGOLIA SEARCH INDEXING - MySQL → Algolia                      ║');
        $this->info('╠══════════════════════════════════════════════════════════════════╣');
        $this->info('║  This will index all searchable content to Algolia              ║');
        $this->info('║  Channels → Videos                                               ║');
        $this->info('╚══════════════════════════════════════════════════════════════════╝');
        $this->newLine();
    }

    /**
     * Display index plan
     */
    protected function displayIndexPlan()
    {
        $this->info('📋 Indexing Plan:');
        $this->newLine();

        // Count records to index
        $channelsCount = PlatformChannel::where('status', 'approved')->count();
        $videosCount = PlatformVideo::where('is_public', true)
            ->where('is_deleted', false)
            ->count();

        $this->line(sprintf(
            '1. [✅ RUN] Index Channels to Algolia (%d approved channels)',
            $channelsCount
        ));
        $this->line('   Index: all_channels');
        $this->line('   Filter: status = approved');
        $this->newLine();

        $this->line(sprintf(
            '2. [✅ RUN] Index Videos to Algolia (%d public videos)',
            $videosCount
        ));
        $this->line('   Index: all_videos');
        $this->line('   Filter: is_public = true AND is_deleted = false');
        $this->newLine();

        if ($this->option('flush')) {
            $this->warn('⚠️  FLUSH MODE: Existing indices will be cleared before indexing');
            $this->newLine();
        }
    }

    /**
     * Flush Algolia indices
     */
    protected function flushIndices()
    {
        $this->warn('🗑️  Flushing existing Algolia indices...');

        if ($this->option('dry-run')) {
            $this->line('   [DRY RUN] Would flush PlatformChannel index');
            $this->line('   [DRY RUN] Would flush PlatformVideo index');
            return;
        }

        try {
            // Flush channels
            $this->line('   Flushing channels index...');
            Artisan::call('scout:flush', ['model' => 'App\\Models\\PlatformChannel'], $this->output);
            $this->info('   ✅ Channels index flushed');

            // Flush videos
            $this->line('   Flushing videos index...');
            Artisan::call('scout:flush', ['model' => 'App\\Models\\PlatformVideo'], $this->output);
            $this->info('   ✅ Videos index flushed');

        } catch (\Exception $e) {
            $this->error('   ❌ Error flushing indices: ' . $e->getMessage());
        }

        $this->newLine();
    }

    /**
     * Index channels to Algolia
     */
    protected function indexChannels(): array
    {
        $stats = ['indexed' => 0, 'skipped' => 0, 'failed' => false];

        if ($this->option('dry-run')) {
            $count = PlatformChannel::where('status', 'approved')->count();
            $this->line("   [DRY RUN] Would index {$count} approved channels");
            $stats['indexed'] = $count;
            return $stats;
        }

        try {
            $startTime = now();

            // Get count before indexing
            $totalChannels = PlatformChannel::count();
            $approvedChannels = PlatformChannel::where('status', 'approved')->count();
            $stats['skipped'] = $totalChannels - $approvedChannels;

            $this->line("   Total channels: {$totalChannels}");
            $this->line("   Approved channels: {$approvedChannels}");
            $this->line("   Skipped (not approved): {$stats['skipped']}");
            $this->newLine();

            // Import to Algolia
            $this->line('   Importing to Algolia...');
            $exitCode = Artisan::call('scout:import', [
                'model' => 'App\\Models\\PlatformChannel'
            ], $this->output);

            $duration = now()->diffInSeconds($startTime);

            if ($exitCode === Command::SUCCESS) {
                $stats['indexed'] = $approvedChannels;
                $this->info("   ✅ Indexed {$approvedChannels} channels to Algolia (Duration: {$duration}s)");
            } else {
                $stats['failed'] = true;
                $this->error("   ❌ Channel indexing failed (Exit code: {$exitCode})");
            }

        } catch (\Exception $e) {
            $stats['failed'] = true;
            $this->error('   ❌ Exception during channel indexing: ' . $e->getMessage());
        }

        return $stats;
    }

    /**
     * Index videos to Algolia
     */
    protected function indexVideos(): array
    {
        $stats = ['indexed' => 0, 'skipped' => 0, 'failed' => false];

        if ($this->option('dry-run')) {
            $count = PlatformVideo::where('is_public', true)
                ->where('is_deleted', false)
                ->count();
            $this->line("   [DRY RUN] Would index {$count} public videos");
            $stats['indexed'] = $count;
            return $stats;
        }

        try {
            $startTime = now();

            // Get count before indexing
            $totalVideos = PlatformVideo::count();
            $publicVideos = PlatformVideo::where('is_public', true)
                ->where('is_deleted', false)
                ->count();
            $stats['skipped'] = $totalVideos - $publicVideos;

            $this->line("   Total videos: {$totalVideos}");
            $this->line("   Public videos: {$publicVideos}");
            $this->line("   Skipped (not public/deleted): {$stats['skipped']}");
            $this->newLine();

            // Import to Algolia
            $this->line('   Importing to Algolia...');
            $exitCode = Artisan::call('scout:import', [
                'model' => 'App\\Models\\PlatformVideo'
            ], $this->output);

            $duration = now()->diffInSeconds($startTime);

            if ($exitCode === Command::SUCCESS) {
                $stats['indexed'] = $publicVideos;
                $this->info("   ✅ Indexed {$publicVideos} videos to Algolia (Duration: {$duration}s)");
            } else {
                $stats['failed'] = true;
                $this->error("   ❌ Video indexing failed (Exit code: {$exitCode})");
            }

        } catch (\Exception $e) {
            $stats['failed'] = true;
            $this->error('   ❌ Exception during video indexing: ' . $e->getMessage());
        }

        return $stats;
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
        $this->info('║  ALGOLIA INDEXING SUMMARY                                  ║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info(sprintf('║  📺 Channels Indexed:  %-35d ║', $stats['channels']['indexed']));
        $this->info(sprintf('║  🎬 Videos Indexed:    %-35d ║', $stats['videos']['indexed']));
        $this->info(sprintf('║  ⏩ Total Skipped:     %-35d ║',
            $stats['channels']['skipped'] + $stats['videos']['skipped']
        ));
        $this->info(sprintf('║  ⏱️  Duration:          %dm %ds%29s ║', $minutes, $seconds, ''));
        $this->info('╚════════════════════════════════════════════════════════════╝');

        $this->newLine();

        // Detailed status
        $this->info('📊 Detailed Status:');
        $channelIcon = $stats['channels']['failed'] ? '❌' : '✅';
        $videoIcon = $stats['videos']['failed'] ? '❌' : '✅';

        $this->line("   {$channelIcon} Channels: {$stats['channels']['indexed']} indexed, {$stats['channels']['skipped']} skipped");
        $this->line("   {$videoIcon} Videos: {$stats['videos']['indexed']} indexed, {$stats['videos']['skipped']} skipped");

        $this->newLine();

        if ($stats['channels']['failed'] || $stats['videos']['failed']) {
            $this->error('⚠️  Some indexing failed. Check logs for details.');
            $this->newLine();
            $this->line('💡 Troubleshooting:');
            $this->line('   1. Verify Algolia credentials in .env (ALGOLIA_APP_ID, ALGOLIA_SECRET)');
            $this->line('   2. Check network connectivity to Algolia');
            $this->line('   3. Review Laravel logs: storage/logs/laravel.log');
            $this->line('   4. Try re-running: php artisan scout:index-algolia --flush');
        } else {
            $this->info('🎉 All content successfully indexed to Algolia!');
            $this->newLine();
            $this->info('📝 Next Steps:');
            $this->line('   1. Test search: php artisan tinker --execute="echo App\\Models\\PlatformVideo::search(\'Torah\')->count();"');
            $this->line('   2. Visit search page: /platform/search?q=Torah');
            $this->line('   3. Test autocomplete: /platform/search/suggestions?q=Torah');
            $this->line('   4. Monitor Algolia dashboard for usage statistics');
        }

        $this->newLine();

        // Show Algolia info
        $this->info('🔗 Algolia Information:');
        $this->line('   App ID: ' . config('scout.algolia.id'));
        $this->line('   Indices: all_videos, all_channels');
        $this->line('   Dashboard: https://www.algolia.com/');
    }
}
