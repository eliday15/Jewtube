<?php

namespace App\Console\Commands;

use App\Models\PlatformVideo;
use App\Models\PlatformChannel;
use App\Models\CommandLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TorahAnytimeFetchLatestMySQL extends Command
{
    protected $signature = 'torahanytime:fetch-latest-mysql
                            {--dry-run : Run without saving to database}
                            {--limit=200 : Number of lectures to fetch}
                            {--offset=0 : Offset for pagination}
                            {--force : Fetch even if recent fetch exists}';

    protected $description = 'Fetch latest TorahAnytime lectures and save to MySQL (no Firebase)';

    /**
     * Hebrew name mappings for speaker-to-channel matching
     */
    protected $hebrewNamesMap = [
        // Exact matches with R' prefix
        "R' Meir Eliahu" => 'רב מאיר אליהו',
        "R' Yitzjak Yosef" => 'רב יצחק יוסף',
        "R' David Yosef" => 'רב דוד יוסף',
        "R' Ovadia Yosef" => 'הרב עובדיה יוסף',
        "R' Igal Cohen" => 'הרב יגאל כהן',
        "R' Shalom Arush" => 'הרב שלום ארוש',
        "R' Zamir Cohen" => 'רב זמיר כהן',
        "R' mordechai Eliahu" => 'רב מרדכי אליהו',
        "R' yitzchak fanger" => 'רב יצחק פנגר',

        // Rabbi prefix
        "Rabbi Meir Eliahu" => 'רב מאיר אליהו',
        "Rabbi Yitzchak Yosef" => 'רב יצחק יוסף',
        "Rabbi David Yosef" => 'רב דוד יוסף',
        "Rabbi Ovadia Yosef" => 'הרב עובדיה יוסף',
        "Rabbi Igal Cohen" => 'הרב יגאל כהן',
        "Rabbi Shalom Arush" => 'הרב שלום ארוש',
        "Rabbi Zamir Cohen" => 'רב זמיר כהן',
        "Rabbi Mordechai Eliahu" => 'רב מרדכי אליהו',
        "Rabbi Yitzchak Fanger" => 'רב יצחק פנגר',

        // Without titles
        "Meir Eliahu" => 'רב מאיר אליהו',
        "Yitzchak Yosef" => 'רב יצחק יוסף',
        "David Yosef" => 'רב דוד יוסף',
        "Ovadia Yosef" => 'הרב עובדיה יוסף',
        "Igal Cohen" => 'הרב יגאל כהן',
        "Shalom Arush" => 'הרב שלום ארוש',
        "Zamir Cohen" => 'רב זמיר כהן',
        "Mordechai Eliahu" => 'רב מרדכי אליהו',
        "Yitzchak Fanger" => 'רב יצחק פנגר',

        // Rav prefix
        "Rav Meir Eliahu" => 'רב מאיר אליהו',
        "Rav Yitzchak Yosef" => 'רב יצחק יוסף',
        "Rav David Yosef" => 'רב דוד יוסף',
        "Rav Ovadia Yosef" => 'הרב עובדיה יוסף',
        "Rav Igal Cohen" => 'הרב יגאל כהן',
        "Rav Shalom Arush" => 'הרב שלום ארוש',
        "Rav Zamir Cohen" => 'רב זמיר כהן',
        "Rav Mordechai Eliahu" => 'רב מרדכי אליהו',
        "Rav Yitzchak Fanger" => 'רב יצחק פנגר',
    ];

    public function handle()
    {
        // Increase memory limit for processing large batches
        ini_set('memory_limit', '512M');

        $isDryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $offset = (int) $this->option('offset');
        $force = $this->option('force');

        $this->showBanner($isDryRun);

        // Check for recent successful fetch (unless --force)
        if (!$force && !$isDryRun) {
            $recentFetch = CommandLog::where('command_name', CommandLog::COMMAND_TORAHANYTIME)
                ->where('status', 'completed')
                ->where('created_at', '>=', now()->subHour())
                ->first();

            if ($recentFetch) {
                $this->warn('Recent successful fetch found within last hour.');
                if (!$this->confirm('Do you want to proceed anyway?', false)) {
                    $this->info('Aborted by user');
                    return Command::SUCCESS;
                }
            }
        }

        // Start command logging
        $commandLog = CommandLog::start(CommandLog::COMMAND_TORAHANYTIME, [
            'dry-run' => $isDryRun,
            'limit' => $limit,
            'offset' => $offset,
            'mysql_only' => true,
        ]);

        $this->info("Fetching TorahAnytime lectures (limit: $limit, offset: $offset)...");

        try {
            // Fetch from TorahAnytime API
            $response = Http::timeout(30)->get('https://api.torahanytime.com/lectures/latest-list', [
                'limit' => $limit,
                'offset' => $offset,
                'project_id' => 1,
            ]);

            if (!$response->successful()) {
                $errorMsg = 'Failed to fetch lectures. Status: ' . $response->status();
                $this->error($errorMsg);
                $commandLog->markFailed($errorMsg);
                return Command::FAILURE;
            }

            $lectures = $response->json();
            $this->info('Fetched ' . count($lectures) . ' lectures from TorahAnytime API');
            $this->newLine();

            // Cache channels and categories in memory
            $channels = PlatformChannel::whereNotNull('channel_name')->get()->keyBy('id');
            $this->info('Loaded ' . $channels->count() . ' channels from MySQL');

            // Statistics
            $stats = [
                'processed' => 0,
                'created' => 0,
                'skipped_duplicate' => 0,
                'skipped_no_media' => 0,
                'skipped_no_channel' => 0,
                'failed' => 0,
            ];

            $bar = $this->output->createProgressBar(count($lectures));
            $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% - %message%');
            $bar->setMessage('Starting...');

            foreach ($lectures as $lecture) {
                $lectureId = $lecture['id'];
                $bar->setMessage("Processing lecture #{$lectureId}");

                try {
                    // Check for duplicates using firebase_id (TA lectures use ta_{id})
                    $firebaseId = 'ta_' . $lectureId;
                    $existing = PlatformVideo::where('firebase_id', $firebaseId)->first();

                    if ($existing) {
                        $stats['skipped_duplicate']++;
                        $commandLog->skipVideo((string)$lectureId, 'duplicate');
                        $bar->advance();
                        continue;
                    }

                    // Validate media URLs
                    if (empty($lecture['video_url']) && empty($lecture['audio_url'])) {
                        $stats['skipped_no_media']++;
                        $commandLog->skipVideo((string)$lectureId, 'no_media_url');
                        $bar->advance();
                        continue;
                    }

                    // Match speaker to channel
                    $speakerFullName = $this->buildSpeakerName($lecture);
                    $matchedChannel = $this->matchSpeakerToChannel($speakerFullName, $channels);

                    if (!$matchedChannel) {
                        $stats['skipped_no_channel']++;
                        $commandLog->skipVideo((string)$lectureId, 'no_channel_match');
                        $bar->advance();
                        continue;
                    }

                    // Prepare video data
                    $videoData = $this->prepareVideoData($lecture, $matchedChannel, $firebaseId);

                    if (!$isDryRun) {
                        // Save to MySQL
                        $video = PlatformVideo::create($videoData);

                        // Update channel stats
                        $matchedChannel->increment('video_count');
                        $matchedChannel->update(['recent_upload_time' => now()]);

                        $stats['created']++;
                        $commandLog->addVideo($video->id, $lecture['title']);
                    } else {
                        $stats['created']++;
                    }

                    $commandLog->incrementStat('videos_fetched');

                } catch (\Exception $e) {
                    $stats['failed']++;
                    $commandLog->failVideo((string)$lectureId, $e->getMessage());
                    $this->newLine();
                    $this->error("Failed to process lecture {$lectureId}: " . $e->getMessage());
                }

                $stats['processed']++;
                $commandLog->saveProgress();
                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            // Mark command as completed
            $commandLog->markCompleted();

            // Display summary
            $this->displaySummary($stats, $isDryRun);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $commandLog->markFailed($e->getMessage());
            $this->error('TorahAnytime fetch failed: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Build full speaker name from lecture data
     */
    protected function buildSpeakerName(array $lecture): string
    {
        return trim(
            ($lecture['speaker_title'] ?? '') . ' ' .
            ($lecture['speaker_name_first'] ?? '') . ' ' .
            ($lecture['speaker_name_last'] ?? '')
        );
    }

    /**
     * Match speaker name to channel using Hebrew mapping + similarity
     */
    protected function matchSpeakerToChannel(string $speakerName, $channels)
    {
        // Normalize speaker name
        $normalizedSpeaker = $this->normalizeName($speakerName);

        // Build normalized Hebrew map
        $normalizedMap = [];
        foreach ($this->hebrewNamesMap as $englishName => $hebrewName) {
            $normalizedKey = $this->normalizeName($englishName);
            $normalizedMap[$normalizedKey] = [
                'hebrew' => $hebrewName,
                'english' => $englishName
            ];
        }

        // Phase 1: Exact match via Hebrew mapping
        if (isset($normalizedMap[$normalizedSpeaker])) {
            $hebrewName = $normalizedMap[$normalizedSpeaker]['hebrew'];
            foreach ($channels as $channel) {
                if ($channel->channel_name === $hebrewName) {
                    return $channel;
                }
            }
        }

        // Phase 2: Exact English name match
        foreach ($channels as $channel) {
            if (strtolower($channel->channel_name) === strtolower($speakerName)) {
                return $channel;
            }
        }

        // Phase 3: Similarity matching (threshold 75%)
        $bestScore = -1;
        $bestMatch = null;

        // Check similarity with Hebrew mapped names first
        foreach ($normalizedMap as $normalizedEnglish => $names) {
            similar_text($normalizedSpeaker, $normalizedEnglish, $percent);
            if ($percent > 80) {
                $hebrewName = $names['hebrew'];
                foreach ($channels as $channel) {
                    if ($channel->channel_name === $hebrewName && $percent > $bestScore) {
                        $bestScore = $percent;
                        $bestMatch = $channel;
                    }
                }
            }
        }

        // Check direct channel name similarity
        if (!$bestMatch) {
            $speakerParts = explode(' ', $speakerName);
            $speakerLastName = count($speakerParts) > 1 ? end($speakerParts) : '';

            foreach ($channels as $channel) {
                $channelParts = explode(' ', $channel->channel_name);
                $channelLastName = count($channelParts) > 1 ? end($channelParts) : '';

                $lastNameMatch = !empty($speakerLastName) && !empty($channelLastName) &&
                                 strtolower($speakerLastName) === strtolower($channelLastName);

                similar_text(strtolower($speakerName), strtolower($channel->channel_name), $percent);

                if (($percent > 85 || ($lastNameMatch && $percent > 75)) && $percent > $bestScore) {
                    $bestScore = $percent;
                    $bestMatch = $channel;
                }
            }
        }

        return ($bestScore >= 75) ? $bestMatch : null;
    }

    /**
     * Prepare video data for MySQL insertion
     */
    protected function prepareVideoData(array $lecture, $channel, string $firebaseId): array
    {
        // Determine if it's MP4 or audio-only
        $isMp4 = !empty($lecture['video_url']);
        $isAudioOnly = empty($lecture['video_url']) && !empty($lecture['audio_url']);

        // Parse duration (TorahAnytime provides seconds)
        $durationMs = isset($lecture['duration']) ? (int)$lecture['duration'] * 1000 : null;

        // Parse upload time
        $uploadTime = null;
        if (!empty($lecture['date_to_show'])) {
            try {
                $uploadTime = Carbon::parse($lecture['date_to_show']);
            } catch (\Exception $e) {
                $uploadTime = now();
            }
        } else {
            $uploadTime = now();
        }

        return [
            'firebase_id' => $firebaseId,
            'channel_id' => $channel->id,
            'category_id' => null, // Categories still in Firebase - will be set during full migration
            'video_title' => $lecture['title'] ?? 'Untitled Lecture',
            'description' => null, // TorahAnytime API doesn't provide descriptions
            'video_url' => $lecture['video_url'] ?? null,
            'audio_url' => $lecture['audio_url'] ?? null,
            'thumbnail_url' => $lecture['thumbnail_url'] ?? null,
            'duration_ms' => $durationMs,
            'is_mp4' => $isMp4,
            'is_audio_only' => $isAudioOnly,
            'language' => $lecture['language_name'] ?? 'Hebrew',
            'is_public' => true,
            'is_approved' => true, // TorahAnytime content is pre-approved
            'is_deleted' => false,
            'view_count' => 0, // Start at 0, will increment naturally
            'like_count' => 0,
            'dislike_count' => 0,
            'comment_count' => 0,
            'random_seed' => rand(1, 1000000),
            'upload_time' => $uploadTime,
        ];
    }

    /**
     * Normalize name for matching (remove accents, punctuation, lowercase)
     */
    protected function normalizeName(string $name): string
    {
        $normalized = mb_strtolower($name);
        $normalized = preg_replace('/[^\p{L}\s]/u', '', $normalized);
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        return trim($normalized);
    }

    /**
     * Display banner
     */
    protected function showBanner(bool $isDryRun)
    {
        $mode = $isDryRun ? 'DRY RUN' : 'LIVE';
        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║  TORAHANYTIME FETCH - MySQL Only (No Firebase)            ║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info(sprintf('║  Mode: %-51s ║', $mode));
        $this->info('║  Fetches lectures and saves directly to MySQL             ║');
        $this->info('╚════════════════════════════════════════════════════════════╝');
        $this->newLine();
    }

    /**
     * Display summary statistics
     */
    protected function displaySummary(array $stats, bool $isDryRun)
    {
        $mode = $isDryRun ? '[DRY RUN]' : '';

        $this->info('╔════════════════════════════════════════════════════════════╗');
        $this->info('║  TORAHANYTIME FETCH SUMMARY ' . str_pad($mode, 32) . '║');
        $this->info('╠════════════════════════════════════════════════════════════╣');
        $this->info(sprintf('║  Processed:          %-37d ║', $stats['processed']));
        $this->info(sprintf('║  ✅ Created:         %-37d ║', $stats['created']));
        $this->info(sprintf('║  ⏩ Skipped (dup):   %-37d ║', $stats['skipped_duplicate']));
        $this->info(sprintf('║  ⏩ Skipped (media): %-37d ║', $stats['skipped_no_media']));
        $this->info(sprintf('║  ⏩ Skipped (chan):  %-37d ║', $stats['skipped_no_channel']));
        $this->info(sprintf('║  ❌ Failed:          %-37d ║', $stats['failed']));
        $this->info('╚════════════════════════════════════════════════════════════╝');

        $this->newLine();

        if ($stats['created'] > 0 && !$isDryRun) {
            $this->info('✅ TorahAnytime import completed successfully!');
        } elseif ($isDryRun) {
            $this->warn('⚠️  DRY RUN - No data was actually saved');
        }

        if ($stats['skipped_no_channel'] > 0) {
            $this->newLine();
            $this->warn("⚠️  {$stats['skipped_no_channel']} lectures skipped due to no channel match");
            $this->line('   Consider adding more channels or updating Hebrew name mappings');
        }
    }
}
