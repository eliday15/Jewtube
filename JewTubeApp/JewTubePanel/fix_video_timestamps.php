<?php

/*
 * This script fixes uploadTime fields that are stored as ISO strings
 * by converting them to Unix timestamps (seconds since epoch).
 *
 * The Flutter app expects uploadTime to be a Firestore Timestamp or integer,
 * not an ISO string like "2025-08-08T05:31:00Z".
 *
 * Run with: php fix_video_timestamps.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Video;

echo "Fetching all videos from Firebase...\n";
$videos = Video::all();
echo "Found " . $videos->count() . " videos.\n\n";

$fixed = 0;
$skipped = 0;
$errors = 0;

foreach ($videos as $video) {
    try {
        $uploadTime = $video->uploadTime;

        // Check if uploadTime is a string (ISO format)
        if (is_string($uploadTime)) {
            echo "Video {$video->id} has string uploadTime: {$uploadTime}\n";

            // Convert ISO string to Unix timestamp
            $timestamp = strtotime($uploadTime);

            if ($timestamp === false) {
                echo "  ❌ ERROR: Could not parse date string\n";
                $errors++;
                continue;
            }

            // Update the video with Unix timestamp
            $video->uploadTime = $timestamp;
            $video->save();

            echo "  ✅ Fixed: Converted to timestamp {$timestamp}\n";
            $fixed++;

        } elseif (is_int($uploadTime) || is_float($uploadTime)) {
            echo "Video {$video->id} already has numeric timestamp: {$uploadTime} (skipping)\n";
            $skipped++;

        } else {
            $type = gettype($uploadTime);
            echo "Video {$video->id} has unexpected uploadTime type: {$type} (skipping)\n";
            $skipped++;
        }

    } catch (\Exception $e) {
        echo "  ❌ ERROR processing video {$video->id}: " . $e->getMessage() . "\n";
        $errors++;
    }
}

echo "\n===============================\n";
echo "Summary:\n";
echo "  Fixed: {$fixed}\n";
echo "  Skipped: {$skipped}\n";
echo "  Errors: {$errors}\n";
echo "===============================\n";

if ($fixed > 0) {
    echo "\n✅ Successfully fixed {$fixed} video(s) with string timestamps.\n";
    echo "The Flutter app should now work correctly!\n";
} else {
    echo "\n✅ No videos needed fixing. All timestamps are already in the correct format.\n";
}
