<?php

namespace App\Http\Controllers\Web;

use App\Models\CommandLog;
use App\Services\AuthService;
use Illuminate\Http\Request;

class LogController
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Display command execution logs index page
     */
    public function index(Request $request)
    {
        // Check authentication
        if ($this->authService->checkNotLoggedIn('admin')) {
            $relativeUrl = $this->authService->getRedirectUrl(url()->current(), $request->getQueryString());
            return redirect('/login?redirect=' . urlencode($relativeUrl));
        }

        // Get filter parameters
        $commandFilter = $request->get('command', 'all');
        $statusFilter = $request->get('status', 'all');
        $perPage = $request->get('per_page', 20);

        // Get logs (Firebase Model doesn't support query builder like Eloquent)
        if ($commandFilter !== 'all') {
            $logs = CommandLog::getByCommand($commandFilter, 100);
        } else {
            $logs = CommandLog::getRecent(100);
        }

        // Apply status filter manually (after fetching)
        if ($statusFilter !== 'all') {
            $logs = $logs->filter(function ($log) use ($statusFilter) {
                return $log->status === $statusFilter;
            });
        }

        // Apply pagination limit
        $logs = $logs->take((int)$perPage);

        // Get dashboard statistics
        $stats = CommandLog::getDashboardStats();

        // Get command-specific stats
        $youtubeStats = $this->getCommandStats(CommandLog::COMMAND_YOUTUBE);
        $torahAnytimeStats = $this->getCommandStats(CommandLog::COMMAND_TORAHANYTIME);

        return view('web.logs.index', compact(
            'logs',
            'stats',
            'youtubeStats',
            'torahAnytimeStats',
            'commandFilter',
            'statusFilter',
            'perPage'
        ));
    }

    /**
     * Display single command execution log details
     */
    public function show(Request $request, $id)
    {
        // Check authentication
        if ($this->authService->checkNotLoggedIn('admin')) {
            $relativeUrl = $this->authService->getRedirectUrl(url()->current(), $request->getQueryString());
            return redirect('/login?redirect=' . urlencode($relativeUrl));
        }

        // Get the log
        $log = CommandLog::find($id);

        if (!$log) {
            return redirect()->route('logs.index')->with('error', 'Log not found');
        }

        return view('web.logs.show', compact('log'));
    }

    /**
     * Get statistics for a specific command
     */
    private function getCommandStats(string $commandName): array
    {
        $logs = CommandLog::getByCommand($commandName, 50);

        $totalExecutions = $logs->count();
        $successfulExecutions = $logs->where('status', CommandLog::STATUS_COMPLETED)->count();
        $failedExecutions = $logs->where('status', CommandLog::STATUS_FAILED)->count();
        $runningExecutions = $logs->where('status', CommandLog::STATUS_RUNNING)->count();

        $totalVideosAdded = $logs->sum(fn($log) => $log->statistics['videos_added'] ?? 0);
        $totalVideosSkipped = $logs->sum(fn($log) => $log->statistics['videos_skipped'] ?? 0);
        $totalVideosFailed = $logs->sum(fn($log) => $log->statistics['videos_failed'] ?? 0);

        $completedLogs = $logs->where('status', CommandLog::STATUS_COMPLETED);
        $avgDuration = $completedLogs->count() > 0
            ? $completedLogs->avg('duration_seconds')
            : 0;

        $lastExecution = $logs->first();

        return [
            'total_executions' => $totalExecutions,
            'successful_executions' => $successfulExecutions,
            'failed_executions' => $failedExecutions,
            'running_executions' => $runningExecutions,
            'total_videos_added' => $totalVideosAdded,
            'total_videos_skipped' => $totalVideosSkipped,
            'total_videos_failed' => $totalVideosFailed,
            'avg_duration' => $avgDuration,
            'last_execution' => $lastExecution,
            'success_rate' => $totalExecutions > 0
                ? round(($successfulExecutions / $totalExecutions) * 100, 1)
                : 0,
        ];
    }
}
