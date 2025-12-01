<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Course;
use App\Models\Episode;
use App\Services\CloudFrontService;

class MigrateToCloudFront extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cloudfront:migrate {--dry-run : Show what would be migrated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate S3 URLs to CloudFront URLs in the database';

    /**
     * The CloudFront service instance.
     *
     * @var CloudFrontService
     */
    protected $cloudFront;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(CloudFrontService $cloudFront)
    {
        parent::__construct();
        $this->cloudFront = $cloudFront;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->info('🔍 Running in DRY RUN mode - no changes will be made');
        }
        
        $this->info('Starting CloudFront migration...');
        
        $totalMigrated = 0;
        
        // Migrate course thumbnails
        $this->info('📷 Migrating course thumbnails...');
        $courseCount = $this->migrateCourses($dryRun);
        $totalMigrated += $courseCount;
        
        // Migrate episode thumbnails and videos
        $this->info('🎬 Migrating episode data...');
        $episodeCount = $this->migrateEpisodes($dryRun);
        $totalMigrated += $episodeCount;
        
        if ($dryRun) {
            $this->info("✨ Dry run complete! {$totalMigrated} URLs would be migrated.");
        } else {
            $this->info("✅ Migration complete! {$totalMigrated} URLs migrated to CloudFront.");
        }
        
        return 0;
    }
    
    /**
     * Migrate course URLs
     */
    protected function migrateCourses($dryRun = false)
    {
        $migrated = 0;
        $courses = Course::all();
        $bar = $this->output->createProgressBar($courses->count());
        
        foreach ($courses as $course) {
            $changed = false;
            
            // Check thumbnail path
            if ($course->thumbnail_path && $this->cloudFront->needsMigration($course->thumbnail_path)) {
                $newUrl = $this->cloudFront->convertS3UrlToCloudFront($course->thumbnail_path);
                if (!$dryRun) {
                    $course->thumbnail_path = $newUrl;
                    $changed = true;
                }
                $migrated++;
                $this->line("\n  Thumbnail: {$course->title}");
                $this->line("    Old: {$course->thumbnail_path}");
                $this->line("    New: {$newUrl}");
            }
            
            // Check inside thumbnail path
            if ($course->inside_thumbnail_path && $this->cloudFront->needsMigration($course->inside_thumbnail_path)) {
                $newUrl = $this->cloudFront->convertS3UrlToCloudFront($course->inside_thumbnail_path);
                if (!$dryRun) {
                    $course->inside_thumbnail_path = $newUrl;
                    $changed = true;
                }
                $migrated++;
            }
            
            // Check trailer path
            if ($course->trailer_path && $this->cloudFront->needsMigration($course->trailer_path)) {
                $newUrl = $this->cloudFront->convertS3UrlToCloudFront($course->trailer_path);
                if (!$dryRun) {
                    $course->trailer_path = $newUrl;
                    $changed = true;
                }
                $migrated++;
                $this->line("\n  Trailer: {$course->title}");
                $this->line("    Old: {$course->trailer_path}");
                $this->line("    New: {$newUrl}");
            }
            
            if ($changed && !$dryRun) {
                $course->save();
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->line('');
        
        return $migrated;
    }
    
    /**
     * Migrate episode URLs
     */
    protected function migrateEpisodes($dryRun = false)
    {
        $migrated = 0;
        $episodes = Episode::all();
        $bar = $this->output->createProgressBar($episodes->count());
        
        foreach ($episodes as $episode) {
            $changed = false;
            
            // Check thumbnail path
            if ($episode->thumbnail_path && $this->cloudFront->needsMigration($episode->thumbnail_path)) {
                $newUrl = $this->cloudFront->convertS3UrlToCloudFront($episode->thumbnail_path);
                if (!$dryRun) {
                    $episode->thumbnail_path = $newUrl;
                    $changed = true;
                }
                $migrated++;
            }
            
            // Check video path
            if ($episode->video_path && $this->cloudFront->needsMigration($episode->video_path)) {
                $newUrl = $this->cloudFront->convertS3UrlToCloudFront($episode->video_path);
                if (!$dryRun) {
                    $episode->video_path = $newUrl;
                    $changed = true;
                }
                $migrated++;
            }
            
            if ($changed && !$dryRun) {
                $episode->save();
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->line('');
        
        return $migrated;
    }
}