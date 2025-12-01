<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands and task scheduling. Each command runs via the Artisan CLI.
|
*/

/**
 * Scheduled Tasks
 *
 * These commands fetch content from external sources and save to MySQL.
 * The scheduler should be configured in your crontab:
 *
 * * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
 */

// Fetch latest YouTube videos daily at 3:00 AM
Schedule::command('youtube:fetch-latest-mysql --limit=10')
    ->dailyAt('03:00')
    ->timezone('America/New_York')
    ->withoutOverlapping()
    ->onFailure(function () {
        \Log::error('YouTube fetch command failed');
    })
    ->onSuccess(function () {
        \Log::info('YouTube fetch completed successfully');
    });

// Fetch latest TorahAnytime lectures every hour
Schedule::command('torahanytime:fetch-latest-mysql --limit=50')
    ->hourly()
    ->timezone('America/New_York')
    ->withoutOverlapping()
    ->onFailure(function () {
        \Log::error('TorahAnytime fetch command failed');
    })
    ->onSuccess(function () {
        \Log::info('TorahAnytime fetch completed successfully');
    });

// Optional: Run YouTube fetch multiple times per day (every 6 hours)
// Uncomment if you want more frequent updates
// Schedule::command('youtube:fetch-latest-mysql --limit=5')
//     ->cron('0 */6 * * *') // Every 6 hours
//     ->timezone('America/New_York')
//     ->withoutOverlapping();

// Optional: Run TorahAnytime fetch multiple times per day (every 12 hours)
// Uncomment if you want more frequent updates
// Schedule::command('torahanytime:fetch-latest-mysql --limit=100')
//     ->cron('0 */12 * * *') // Every 12 hours
//     ->timezone('America/New_York')
//     ->withoutOverlapping();
