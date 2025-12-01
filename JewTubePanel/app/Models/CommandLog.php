<?php

namespace App\Models;

use App\Models\Base\FirebaseModel;

/**
 * CommandLog Model
 *
 * Tracks execution history of artisan commands (YouTube fetch, TorahAnytime fetch, etc.)
 *
 * Firestore Collection: command_logs
 *
 * @property string $id                    Firestore document ID
 * @property string $command_name          Command name (e.g., 'youtube:fetch-latest')
 * @property string $status                Status: 'running', 'completed', 'failed'
 * @property \Google\Cloud\Core\Timestamp $started_at        When command started
 * @property \Google\Cloud\Core\Timestamp|null $completed_at When command finished
 * @property int $duration_seconds         Duration in seconds (null if still running)
 * @property array $statistics             Statistics (videos_fetched, videos_added, videos_skipped, etc.)
 * @property array $videos_added           Array of video IDs added in this execution
 * @property array $videos_skipped         Array of video IDs skipped (duplicates)
 * @property array $errors                 Array of error messages
 * @property array $options                Command options used (e.g., ['dry-run' => true, 'limit' => 10])
 * @property string|null $triggered_by     How command was triggered ('manual', 'scheduler', 'api')
 * @property \Google\Cloud\Core\Timestamp $createdAt
 * @property \Google\Cloud\Core\Timestamp $updatedAt
 */
class CommandLog extends FirebaseModel
{
    protected $collection = 'command_logs';

    protected $fillable = [
        'command_name',
        'status',
        'started_at',
        'completed_at',
        'duration_seconds',
        'statistics',
        'videos_added',
        'videos_skipped',
        'errors',
        'options',
        'triggered_by',
    ];

    /**
     * Command status constants
     */
    const STATUS_RUNNING = 'running';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    /**
     * Command name constants
     */
    const COMMAND_YOUTUBE = 'youtube:fetch-latest';
    const COMMAND_TORAHANYTIME = 'torahanytime:fetch-latest';

    /**
     * Create a new command log entry
     *
     * @param string $commandName
     * @param array $options
     * @param string|null $triggeredBy
     * @return self
     */
    public static function start(string $commandName, array $options = [], ?string $triggeredBy = 'manual'): self
    {
        $log = new self();
        $log->fill([
            'command_name' => $commandName,
            'status' => self::STATUS_RUNNING,
            'started_at' => new \DateTime(),
            'statistics' => [
                'videos_fetched' => 0,
                'videos_added' => 0,
                'videos_skipped' => 0,
                'videos_failed' => 0,
                'channels_processed' => 0,
            ],
            'videos_added' => [],
            'videos_skipped' => [],
            'errors' => [],
            'options' => $options,
            'triggered_by' => $triggeredBy,
        ]);
        $log->save();

        return $log;
    }

    /**
     * Mark command as completed
     *
     * @return void
     */
    public function markCompleted(): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completed_at = new \DateTime();

        // Calculate duration if started_at is available
        if ($this->started_at) {
            $startedAt = $this->started_at instanceof \DateTime
                ? $this->started_at
                : new \DateTime($this->started_at);
            $now = new \DateTime();
            $this->duration_seconds = $now->getTimestamp() - $startedAt->getTimestamp();
        }

        $this->save();
    }

    /**
     * Mark command as failed
     *
     * @param string $errorMessage
     * @return void
     */
    public function markFailed(string $errorMessage): void
    {
        $this->status = self::STATUS_FAILED;
        $this->completed_at = new \DateTime();

        // Calculate duration if started_at is available
        if ($this->started_at) {
            $startedAt = $this->started_at instanceof \DateTime
                ? $this->started_at
                : new \DateTime($this->started_at);
            $now = new \DateTime();
            $this->duration_seconds = $now->getTimestamp() - $startedAt->getTimestamp();
        }

        $this->addError($errorMessage);
        $this->save();
    }

    /**
     * Add a video to the added list
     *
     * @param string $videoId
     * @param string $title
     * @return void
     */
    public function addVideo(string $videoId, string $title): void
    {
        $videos = $this->videos_added ?? [];
        $videos[] = [
            'id' => $videoId,
            'title' => $title,
            'added_at' => now()->toIso8601String(),
        ];
        $this->videos_added = $videos;

        $stats = $this->statistics ?? [];
        $stats['videos_added'] = ($stats['videos_added'] ?? 0) + 1;
        $this->statistics = $stats;
    }

    /**
     * Add a video to the skipped list
     *
     * @param string $videoId
     * @param string $reason
     * @return void
     */
    public function skipVideo(string $videoId, string $reason = 'duplicate'): void
    {
        $videos = $this->videos_skipped ?? [];
        $videos[] = [
            'id' => $videoId,
            'reason' => $reason,
        ];
        $this->videos_skipped = $videos;

        $stats = $this->statistics ?? [];
        $stats['videos_skipped'] = ($stats['videos_skipped'] ?? 0) + 1;
        $this->statistics = $stats;
    }

    /**
     * Add an error message
     *
     * @param string $message
     * @return void
     */
    public function addError(string $message): void
    {
        $errors = $this->errors ?? [];
        $errors[] = [
            'message' => $message,
            'timestamp' => now()->toIso8601String(),
        ];
        $this->errors = $errors;

        $stats = $this->statistics ?? [];
        $stats['videos_failed'] = ($stats['videos_failed'] ?? 0) + 1;
        $this->statistics = $stats;
    }

    /**
     * Update statistics
     *
     * @param array $stats
     * @return void
     */
    public function updateStatistics(array $stats): void
    {
        $currentStats = $this->statistics ?? [];
        $this->statistics = array_merge($currentStats, $stats);
    }

    /**
     * Increment a statistic counter
     *
     * @param string $key
     * @param int $amount
     * @return void
     */
    public function incrementStat(string $key, int $amount = 1): void
    {
        $stats = $this->statistics ?? [];
        $stats[$key] = ($stats[$key] ?? 0) + $amount;
        $this->statistics = $stats;
    }

    /**
     * Save changes to Firestore (batch updates for performance)
     *
     * @return bool
     */
    public function saveProgress(): bool
    {
        return $this->save();
    }

    /**
     * Get logs for a specific command
     *
     * @param string $commandName
     * @param int $limit
     * @return \Illuminate\Support\Collection
     */
    public static function getByCommand(string $commandName, int $limit = 50)
    {
        // Fetch all logs and filter by command name
        $allLogs = self::all();

        // Filter by command name
        $filtered = $allLogs->filter(function ($log) use ($commandName) {
            return $log->command_name === $commandName;
        });

        // Sort by started_at descending
        $sorted = $filtered->sortByDesc(function ($log) {
            return $log->started_at instanceof \Google\Cloud\Firestore\Timestamp
                ? $log->started_at->get()->getTimestamp()
                : (is_numeric($log->started_at) ? $log->started_at : strtotime($log->started_at));
        });

        // Limit results
        return $sorted->take($limit)->values();
    }

    /**
     * Get recent logs (all commands)
     *
     * @param int $limit
     * @return \Illuminate\Support\Collection
     */
    public static function getRecent(int $limit = 50)
    {
        // Fetch all logs
        $allLogs = self::all();

        // Sort by started_at descending
        $sorted = $allLogs->sortByDesc(function ($log) {
            return $log->started_at instanceof \Google\Cloud\Firestore\Timestamp
                ? $log->started_at->get()->getTimestamp()
                : (is_numeric($log->started_at) ? $log->started_at : strtotime($log->started_at));
        });

        // Limit results
        return $sorted->take($limit)->values();
    }

    /**
     * Get statistics for dashboard
     *
     * @return array
     */
    public static function getDashboardStats(): array
    {
        $logs = self::getRecent(100);

        return [
            'total_executions' => $logs->count(),
            'successful_executions' => $logs->where('status', self::STATUS_COMPLETED)->count(),
            'failed_executions' => $logs->where('status', self::STATUS_FAILED)->count(),
            'running_executions' => $logs->where('status', self::STATUS_RUNNING)->count(),
            'total_videos_added' => $logs->sum(fn($log) => $log->statistics['videos_added'] ?? 0),
            'total_videos_skipped' => $logs->sum(fn($log) => $log->statistics['videos_skipped'] ?? 0),
            'avg_duration' => $logs->where('duration_seconds', '>', 0)->avg('duration_seconds'),
            'last_execution' => $logs->first(),
        ];
    }
}
