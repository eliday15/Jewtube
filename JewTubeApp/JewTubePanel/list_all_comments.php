<?php

// List all comments in Firestore
// Run with: php list_all_comments.php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Comment;
use App\Models\PlatformUser;
use App\Models\PlatformVideo;

echo "=== All Comments in Firestore ===\n\n";

try {
    // Get all comments (Comment model returns Collection directly)
    $allComments = Comment::all();

    if (!$allComments || $allComments->count() === 0) {
        echo "❌ No comments found in Firestore at all.\n";
        echo "This suggests comments are not being saved to Firestore.\n\n";
        echo "Check:\n";
        echo "1. Comment submission form is working\n";
        echo "2. CommentController::store() is saving to Firestore\n";
        echo "3. Firebase credentials are configured correctly\n";
        exit(0);
    }

    echo "✅ Found {$allComments->count()} total comments in Firestore\n\n";

    // Group by video
    $byVideo = $allComments->groupBy('videoId');

    echo "Comments grouped by video:\n";
    foreach ($byVideo as $videoId => $comments) {
        echo "\n📹 Video ID: {$videoId}\n";

        // Try to find video
        $video = PlatformVideo::where('firebase_id', $videoId)->first();
        if ($video) {
            echo "   Title: {$video->video_title}\n";
            echo "   MySQL ID: {$video->id}\n";
        } else {
            echo "   ⚠️  Video not found in MySQL\n";
        }

        echo "   Comments: {$comments->count()}\n";

        // Status breakdown
        $approved = $comments->where('status', 'approved')->count();
        $pending = $comments->where('status', 'underreview')->count();
        $rejected = $comments->where('status', 'rejected')->count();

        echo "   - Approved: {$approved}\n";
        echo "   - Pending: {$pending}\n";
        echo "   - Rejected: {$rejected}\n";
    }

    echo "\n\n=== Recent Comments (Last 10) ===\n";
    $recent = $allComments->sortByDesc('commentTime')->take(10);

    foreach ($recent as $index => $comment) {
        echo "\n" . ($index + 1) . ". Comment ID: {$comment->id}\n";
        echo "   Video ID: {$comment->videoId}\n";
        echo "   User ID: {$comment->userId}\n";
        echo "   Status: {$comment->status}\n";
        echo "   Text: " . substr($comment->comment, 0, 80) . "...\n";
        echo "   Time: {$comment->commentTime}\n";

        // Find user
        $user = PlatformUser::where('firebase_uid', $comment->userId)->first();
        if ($user) {
            echo "   User: {$user->display_name} ({$user->email})\n";
        }

        // Find video
        $video = PlatformVideo::where('firebase_id', $comment->videoId)->first();
        if ($video) {
            echo "   Video: {$video->video_title} (MySQL ID: {$video->id})\n";
        }
    }

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n\nDone.\n";
