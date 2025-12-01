<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlatformVideo;
use App\Models\VideoLike;
use App\Models\PlatformComment;
use Illuminate\Support\Facades\DB;

class SyncVideoStatsCounts extends Command
{
    protected $signature = 'videos:sync-stats
                            {--dry-run : Run without making changes}';

    protected $description = 'Sync like_count and comment_count in platform_videos based on related tables';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        $this->info('🚀 Syncing video stats counts (likes, comments)');
        $this->info('Mode: ' . ($dryRun ? 'DRY RUN (no changes)' : 'LIVE'));
        $this->newLine();

        // Update like counts from video_likes table
        $this->info('📝 Updating like_count from video_likes table...');

        $likeCounts = DB::table('video_likes')
            ->select('video_id', DB::raw('COUNT(*) as count'))
            ->where('like_type', 'like')
            ->groupBy('video_id')
            ->get();

        $likeUpdates = 0;
        foreach ($likeCounts as $row) {
            if (!$dryRun) {
                PlatformVideo::where('id', $row->video_id)
                    ->update(['like_count' => $row->count]);
            }
            $likeUpdates++;
        }
        $this->info("✅ Updated like_count for {$likeUpdates} videos");

        // Update dislike counts from video_likes table
        $this->info('📝 Updating dislike_count from video_likes table...');

        $dislikeCounts = DB::table('video_likes')
            ->select('video_id', DB::raw('COUNT(*) as count'))
            ->where('like_type', 'dislike')
            ->groupBy('video_id')
            ->get();

        $dislikeUpdates = 0;
        foreach ($dislikeCounts as $row) {
            if (!$dryRun) {
                PlatformVideo::where('id', $row->video_id)
                    ->update(['dislike_count' => $row->count]);
            }
            $dislikeUpdates++;
        }
        $this->info("✅ Updated dislike_count for {$dislikeUpdates} videos");

        // Update comment counts from platform_comments table
        $this->info('📝 Updating comment_count from platform_comments table...');

        $commentCounts = DB::table('platform_comments')
            ->select('video_id', DB::raw('COUNT(*) as count'))
            ->groupBy('video_id')
            ->get();

        $commentUpdates = 0;
        foreach ($commentCounts as $row) {
            if (!$dryRun) {
                PlatformVideo::where('id', $row->video_id)
                    ->update(['comment_count' => $row->count]);
            }
            $commentUpdates++;
        }
        $this->info("✅ Updated comment_count for {$commentUpdates} videos");

        $this->newLine();
        $this->info('═══════════════════════════════════════════');
        $this->info('📊 Summary');
        $this->info('═══════════════════════════════════════════');
        $this->info("Videos with likes updated: {$likeUpdates}");
        $this->info("Videos with dislikes updated: {$dislikeUpdates}");
        $this->info("Videos with comments updated: {$commentUpdates}");

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN. No changes were made.');
        } else {
            $this->info('✅ Sync completed!');

            // Show some sample stats
            $this->newLine();
            $this->info('Sample videos with stats:');
            $samples = PlatformVideo::where('like_count', '>', 0)
                ->orWhere('comment_count', '>', 0)
                ->limit(5)
                ->get(['firebase_id', 'video_title', 'like_count', 'dislike_count', 'comment_count']);

            foreach ($samples as $video) {
                $title = mb_substr($video->video_title, 0, 40);
                $this->line("  - {$title}... | Likes: {$video->like_count} | Dislikes: {$video->dislike_count} | Comments: {$video->comment_count}");
            }
        }

        return 0;
    }
}
