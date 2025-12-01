<?php

namespace App\Console\Commands;

use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\CommandLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Str;

class YoutubeFetchLatestMySQL extends Command
{
    protected $signature = 'youtube:fetch-latest-mysql
                            {--dry-run : Run without downloading or saving}
                            {--channel= : Fetch from specific channel only (MySQL channel ID)}
                            {--limit=10 : Videos per channel}
                            {--force : Fetch even if recent fetch exists}';

    protected $description = 'Fetch latest YouTube videos and save to MySQL (no Firebase)';

    protected $videoService;

    /**
     * YouTube channel ID to MySQL channel ID mapping
     * Format: 'youtube_channel_id' => mysql_channel_id
     */
    protected $youtubeChannelMapping = [
        'UCgApn8_gjpkBGfoL1IUlo4Q' => null, // Hidabroot (English) - needs mapping
        'UCWST0XCpm732TKZbAp8vE2Q' => null, // הלויין של מרן - needs mapping
        'UCca-blTOzoIcD3ZsI1hNubQ' => null, // Rab Yonatan Galed - needs mapping
        'UCO8P03TN2v5cUsfUN0sK-xQ' => null, // Simcha Leiner - needs mapping
        'UCroZAf3dp3rUxq41e-_4ZCA' => null, // Ohad Moskowitz - needs mapping
        'UC3c10D1z17aWhHj74Jli-Qg' => null, // Yonatan Shainfeld - needs mapping
        'UCLqB_Qenw29UP7Cm3xi5hKw' => null, // Dovid Pearlman - needs mapping
        'UCOi9GoDIdlVvZMx1m9r03PA' => null, // Yedidia Jaiat - needs mapping
        'UCuI-wtqkUJfonhMIvBXLzMQ' => null, // Itzik Orlev - needs mapping
        'UCyYxopnm7RssXFvUJ5gr_1Q' => null, // Itzik Dadya - needs mapping
        'UCYCWdJniUxe41JbVwO0_SLA' => null, // Avraham Fried - needs mapping
        'UCHwxQ7twj_VWIPMcJ3Zdyqg' => null, // Ishay Ribo - needs mapping
        'UChiOXQSmZu339O0T_5I4LVA' => null, // Gad Elbaz - needs mapping
        'UCxvYf2PZyp5_BC_pKXL85mQ' => null, // חיים ישראל - needs mapping
        'UCefarW8iWzuNO7NedV-om-w' => null, // Benny Friedman - needs mapping
        'UCTVRe7FcTlGJ3fbTpdVLpTQ' => null, // Mordechai Shapiro - needs mapping
        'UCAnRqJ-SIowmwBnBVemb_zA' => null, // Nissim Black - needs mapping
        'UC-iTQfrv8pVLjlErZquyJ6Q' => null, // Yaakov Shwekey - needs mapping
        'UCSzgpXBkBeQEI7gE_KoTMhQ' => null, // Rab Shalom Arush (Español) - needs mapping
        'UCKWKIdKAkpPuEZoRpFHq9bg' => null, // Rab Abraham Cohen - needs mapping
        'UCZ7htjd2fwJJiWKIcBxH6WQ' => null, // Rab Suri Cattan - needs mapping
        'UCSW8rrZNdJPjVwARM12rTJg' => null, // רב מיכאל לסרי - needs mapping
        'UCjftf4k2ZNX32zFwXjWXxLA' => null, // ברדק - needs mapping
        'UCXoovWO8gIYhYh3hCKiZmIg' => null, // רב שניר גואטה - needs mapping
        'UCLlBotitx4zAGffm_Wdh7Bg' => null, // רב מאיר אליהו - needs mapping
    ];

    public function __construct(\App\Services\Api\VideoService $videoService)
    {
        parent::__construct();
        $this->videoService = $videoService;
    }

    public function handle()
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', 7200); // 2 hours

        $isDryRun = $this->option('dry-run');
        $specificChannel = $this->option('channel');
        $videosPerChannel = (int) $this->option('limit');
        $force = $this->option('force');

        $this->showBanner($isDryRun);

        // Build channel mapping
        $this->buildChannelMapping();

        // Check for recent successful fetch
        if (!$force && !$isDryRun) {
            $recentFetch = CommandLog::where('command_name', CommandLog::COMMAND_YOUTUBE)
                ->where('status', 'completed')
                ->where('created_at', '>=', now()->subHours(2))
                ->first();

            if ($recentFetch) {
                $this->warn('Recent successful fetch found within last 2 hours.');
                if (!$this->confirm('Do you want to proceed anyway?', false)) {
                    $this->info('Aborted by user');
                    return Command::SUCCESS;
                }
            }
        }

        // Start command logging
        $commandLog = CommandLog::start(CommandLog::COMMAND_YOUTUBE, [
            'dry-run' => $isDryRun,
            'videos_per_channel' => $videosPerChannel,
            'specific_channel' => $specificChannel,
            'mysql_only' => true,
        ]);

        $apiKey = config('services.youtube.api_key');
        if (empty($apiKey)) {
            $this->error('YouTube API key not configured. Set YOUTUBE_API_KEY in .env');
            $commandLog->markFailed('Missing API key');
            return Command::FAILURE;
        }

        // Filter channels if specific channel requested
        $channelsToProcess = $this->youtubeChannelMapping;
        if ($specificChannel) {
            $channelsToProcess = array_filter($channelsToProcess, fn($id) => $id == $specificChannel);
            if (empty($channelsToProcess)) {
                $this->error("Channel ID {$specificChannel} not found in mapping");
                return Command::FAILURE;
            }
        }

        $stats = [
            'channels_processed' => 0,
            'channels_skipped' => 0,
            'videos_created' => 0,
            'videos_skipped_duplicate' => 0,
            'videos_skipped_download' => 0,
            'videos_skipped_upload' => 0,
            'videos_failed' => 0,
        ];

        $this->info('Processing ' . count($channelsToProcess) . ' YouTube channels...');
        $this->newLine();

        try {
            foreach ($channelsToProcess as $youtubeChannelId => $mysqlChannelId) {
                if ($mysqlChannelId === null) {
                    $this->warn("Skipping {$youtubeChannelId} - no MySQL channel mapping");
                    $stats['channels_skipped']++;
                    continue;
                }

                $channel = PlatformChannel::find($mysqlChannelId);
                if (!$channel) {
                    $this->warn("Skipping {$youtubeChannelId} - MySQL channel {$mysqlChannelId} not found");
                    $stats['channels_skipped']++;
                    continue;
                }

                $this->info("📺 Processing channel: {$channel->channel_name} (YouTube: {$youtubeChannelId})");

                $channelStats = $this->processYoutubeChannel(
                    $youtubeChannelId,
                    $channel,
                    $apiKey,
                    $videosPerChannel,
                    $isDryRun,
                    $commandLog
                );

                $stats['channels_processed']++;
                $stats['videos_created'] += $channelStats['created'];
                $stats['videos_skipped_duplicate'] += $channelStats['skipped_duplicate'];
                $stats['videos_skipped_download'] += $channelStats['skipped_download'];
                $stats['videos_skipped_upload'] += $channelStats['skipped_upload'];
                $stats['videos_failed'] += $channelStats['failed'];

                $commandLog->incrementStat('channels_processed');
                $commandLog->saveProgress();

                // Sleep between channels to avoid rate limiting (unless last channel)
                if ($youtubeChannelId !== array_key_last($channelsToProcess) && !$isDryRun) {
                    $this->info('Waiting 60s before next channel...');
                    sleep(60);
                }

                $this->newLine();
            }

            $commandLog->markCompleted();
            $this->displaySummary($stats, $isDryRun);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $commandLog->markFailed($e->getMessage());
            $this->error('YouTube fetch failed: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Process a single YouTube channel
     */
    protected function processYoutubeChannel(
        string $youtubeChannelId,
        PlatformChannel $channel,
        string $apiKey,
        int $maxResults,
        bool $isDryRun,
        CommandLog $commandLog
    ): array {
        $stats = [
            'created' => 0,
            'skipped_duplicate' => 0,
            'skipped_download' => 0,
            'skipped_upload' => 0,
            'failed' => 0,
        ];

        try {
            // Fetch videos from YouTube API
            $response = Http::timeout(30)->get('https://www.googleapis.com/youtube/v3/search', [
                'key' => $apiKey,
                'channelId' => $youtubeChannelId,
                'part' => 'snippet',
                'order' => 'date',
                'maxResults' => $maxResults,
                'type' => 'video',
            ]);

            if (!$response->successful()) {
                $this->error("   Failed to fetch from YouTube API: " . $response->status());
                return $stats;
            }

            $videos = $response->json()['items'] ?? [];

            if (empty($videos)) {
                $this->warn("   No videos found for this channel");
                return $stats;
            }

            $this->info("   Found {$videos->count()} videos");

            foreach ($videos as $video) {
                $youtubeVideoId = $video['id']['videoId'] ?? null;
                if (!$youtubeVideoId) {
                    continue;
                }

                // Check for duplicate using firebase_id (yt_{videoId})
                $firebaseId = 'yt_' . $youtubeVideoId;
                $existing = PlatformVideo::where('firebase_id', $firebaseId)->first();

                if ($existing) {
                    $stats['skipped_duplicate']++;
                    $commandLog->skipVideo($youtubeVideoId, 'duplicate');
                    continue;
                }

                $this->line("   → Processing: {$video['snippet']['title']}");

                if ($isDryRun) {
                    $stats['created']++;
                    $this->info("      [DRY RUN] Would download and process");
                    continue;
                }

                // Download video
                $downloadResult = $this->downloadYoutubeVideo($youtubeVideoId);
                if (!$downloadResult['success']) {
                    $stats['skipped_download']++;
                    $commandLog->failVideo($youtubeVideoId, $downloadResult['error']);
                    $this->error("      ❌ Download failed: {$downloadResult['error']}");
                    continue;
                }

                $localPath = $downloadResult['path'];

                // Extract duration
                $durationMs = $this->videoService->getVideoDuration($localPath);

                // Upload to S3
                $s3Url = $this->uploadToS3($localPath, $firebaseId, $channel->id);
                if (!$s3Url) {
                    $stats['skipped_upload']++;
                    $commandLog->failVideo($youtubeVideoId, 'S3 upload failed');
                    $this->error("      ❌ S3 upload failed");
                    @unlink($localPath);
                    continue;
                }

                // Clean up local file
                @unlink($localPath);

                // Parse publish date
                $publishedAt = Carbon::parse($video['snippet']['publishedAt']);

                // Create video record
                $videoData = [
                    'firebase_id' => $firebaseId,
                    'channel_id' => $channel->id,
                    'category_id' => null, // Categories still in Firebase
                    'video_title' => html_entity_decode($video['snippet']['title'], ENT_QUOTES, 'UTF-8'),
                    'description' => html_entity_decode($video['snippet']['description'] ?? '', ENT_QUOTES, 'UTF-8'),
                    'video_url' => $s3Url,
                    'audio_url' => null,
                    'thumbnail_url' => $video['snippet']['thumbnails']['high']['url'] ?? null,
                    'duration_ms' => $durationMs,
                    'is_mp4' => true,
                    'is_audio_only' => false,
                    'language' => 'Hebrew',
                    'is_public' => true,
                    'is_approved' => true,
                    'is_deleted' => false,
                    'view_count' => 0,
                    'like_count' => 0,
                    'dislike_count' => 0,
                    'comment_count' => 0,
                    'random_seed' => rand(1, 1000000),
                    'upload_time' => $publishedAt,
                ];

                $platformVideo = PlatformVideo::create($videoData);

                // Update channel stats
                $channel->increment('video_count');
                $channel->update(['recent_upload_time' => now()]);

                $stats['created']++;
                $commandLog->addVideo($platformVideo->id, $platformVideo->video_title);
                $commandLog->incrementStat('videos_fetched');

                $this->info("      ✅ Created video ID {$platformVideo->id}");

            } // End foreach video

        } catch (\Exception $e) {
            $this->error("   Exception: " . $e->getMessage());
            $stats['failed']++;
        }

        return $stats;
    }

    /**
     * Download YouTube video using yt-dlp
     */
    protected function downloadYoutubeVideo(string $videoId): array
    {
        $videoUrl = 'https://www.youtube.com/watch?v=' . $videoId;
        $localPath = storage_path("app/tmp/yt_{$videoId}.mp4");

        // Ensure tmp directory exists
        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        // Find yt-dlp
        $ytDlpPath = trim(shell_exec('command -v yt-dlp')) ?: '/usr/local/bin/yt-dlp';

        if (!file_exists($ytDlpPath)) {
            return ['success' => false, 'error' => 'yt-dlp not found'];
        }

        // Check for cookies file
        $cookiesFile = __DIR__ . '/cookies.txt';
        $cookiesArg = file_exists($cookiesFile) ? "--cookies {$cookiesFile}" : '';

        // Execute yt-dlp
        $command = "$ytDlpPath $cookiesArg --match-filter \"original_url!*=/shorts/ & url!*=/shorts/\" -f best -o \"$localPath\" \"$videoUrl\" 2>&1";
        exec($command, $output, $returnCode);

        if (!file_exists($localPath) || $returnCode !== 0) {
            return [
                'success' => false,
                'error' => 'Download failed: ' . implode(' ', $output)
            ];
        }

        return ['success' => true, 'path' => $localPath];
    }

    /**
     * Upload file to S3
     */
    protected function uploadToS3(string $filePath, string $firebaseId, int $channelId): ?string
    {
        try {
            $filename = $firebaseId . '.mp4';
            $destination = "{$channelId}/videos/{$filename}";

            if (!file_exists($filePath)) {
                $this->error("File not found: $filePath");
                return null;
            }

            $disk = Storage::disk('s3_videos');
            $stream = fopen($filePath, 'r');

            if (!$stream) {
                $this->error("Failed to open stream for: $filePath");
                return null;
            }

            $result = $disk->put($destination, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }

            if (!$result) {
                return null;
            }

            $baseUrl = config('filesystems.disks.s3_videos.custom_url', 'https://dpaskz9rj5m2w.cloudfront.net');
            return "{$baseUrl}/{$destination}";

        } catch (\Exception $e) {
            $this->error("S3 upload exception: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Build channel mapping by matching channel names
     * This auto-discovers MySQL channel IDs based on channel names
     */
    protected function buildChannelMapping()
    {
        $this->info('Building channel mapping from MySQL...');

        // Get all channels from MySQL
        $channels = PlatformChannel::all();

        // Channel name hints for matching (YouTube channel ID => expected channel name substring)
        $nameHints = [
            'UCgApn8_gjpkBGfoL1IUlo4Q' => 'Hidabroot',
            'UCWST0XCpm732TKZbAp8vE2Q' => 'הלויין',
            'UCca-blTOzoIcD3ZsI1hNubQ' => 'Galed',
            'UCO8P03TN2v5cUsfUN0sK-xQ' => 'Simcha Leiner',
            'UCroZAf3dp3rUxq41e-_4ZCA' => 'Ohad Moskowitz',
            'UC3c10D1z17aWhHj74Jli-Qg' => 'Shainfeld',
            'UCLqB_Qenw29UP7Cm3xi5hKw' => 'Pearlman',
            'UCOi9GoDIdlVvZMx1m9r03PA' => 'Jaiat',
            'UCuI-wtqkUJfonhMIvBXLzMQ' => 'Orlev',
            'UCyYxopnm7RssXFvUJ5gr_1Q' => 'Dadya',
            'UCYCWdJniUxe41JbVwO0_SLA' => 'Avraham Fried',
            'UCHwxQ7twj_VWIPMcJ3Zdyqg' => 'Ishay Ribo',
            'UChiOXQSmZu339O0T_5I4LVA' => 'Gad Elbaz',
            'UCxvYf2PZyp5_BC_pKXL85mQ' => 'חיים ישראל',
            'UCefarW8iWzuNO7NedV-om-w' => 'Benny Friedman',
            'UCTVRe7FcTlGJ3fbTpdVLpTQ' => 'Mordechai Shapiro',
            'UCAnRqJ-SIowmwBnBVemb_zA' => 'Nissim Black',
            'UC-iTQfrv8pVLjlErZquyJ6Q' => 'Yaakov Shwekey',
            'UCSzgpXBkBeQEI7gE_KoTMhQ' => 'Arush',
            'UCKWKIdKAkpPuEZoRpFHq9bg' => 'Abraham Cohen',
            'UCZ7htjd2fwJJiWKIcBxH6WQ' => 'Cattan',
            'UCSW8rrZNdJPjVwARM12rTJg' => 'לסרי',
            'UCjftf4k2ZNX32zFwXjWXxLA' => 'ברדק',
            'UCXoovWO8gIYhYh3hCKiZmIg' => 'גואטה',
            'UCLlBotitx4zAGffm_Wdh7Bg' => 'מאיר אליהו',
        ];

        $mapped = 0;
        foreach ($nameHints as $youtubeId => $hint) {
            foreach ($channels as $channel) {
                if (stripos($channel->channel_name, $hint) !== false) {
                    $this->youtubeChannelMapping[$youtubeId] = $channel->id;
                    $mapped++;
                    break;
                }
            }
        }

        $this->info("Mapped {$mapped} YouTube channels to MySQL channels");
    }

    /**
     * Display banner
     */
    protected function showBanner(bool $isDryRun)
    {
        $mode = $isDryRun ? 'DRY RUN' : 'LIVE';
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║  YOUTUBE FETCH - MySQL Only (No Firebase)                 ║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info(sprintf('║  Mode: %-51s ║', $mode));
        $this->info('║  Downloads YouTube videos and saves to MySQL              ║');
        $this->info('╚════════════════════════════════════════════════════════════╝');
        $this->newLine();
    }

    /**
     * Display summary
     */
    protected function displaySummary(array $stats, bool $isDryRun)
    {
        $mode = $isDryRun ? '[DRY RUN]' : '';

        $this->newLine();
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║  YOUTUBE FETCH SUMMARY ' . str_pad($mode, 32) . '║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info(sprintf('║  Channels Processed:  %-36d ║', $stats['channels_processed']));
        $this->info(sprintf('║  Channels Skipped:    %-36d ║', $stats['channels_skipped']));
        $this->info(sprintf('║  ✅ Videos Created:   %-36d ║', $stats['videos_created']));
        $this->info(sprintf('║  ⏩ Skipped (dup):    %-36d ║', $stats['videos_skipped_duplicate']));
        $this->info(sprintf('║  ⏩ Skipped (dl):     %-36d ║', $stats['videos_skipped_download']));
        $this->info(sprintf('║  ⏩ Skipped (upload): %-36d ║', $stats['videos_skipped_upload']));
        $this->info(sprintf('║  ❌ Failed:           %-36d ║', $stats['videos_failed']));
        $this->info('╚════════════════════════════════════════════════════════════╝');

        $this->newLine();

        if ($stats['videos_created'] > 0 && !$isDryRun) {
            $this->info('✅ YouTube import completed successfully!');
        } elseif ($isDryRun) {
            $this->warn('⚠️  DRY RUN - No data was actually saved');
        }

        if ($stats['channels_skipped'] > 0) {
            $this->newLine();
            $this->warn("⚠️  {$stats['channels_skipped']} channels skipped (no MySQL mapping)");
            $this->line('   Run buildChannelMapping() or update youtubeChannelMapping array');
        }
    }
}
