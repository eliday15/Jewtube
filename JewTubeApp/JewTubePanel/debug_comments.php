<?php

// Debug script to check comment visibility issue
// Run with: php debug_comments.php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PlatformVideo;
use App\Models\Comment;
use App\Models\PlatformUser;

echo "=== Comment Visibility Debug Tool ===\n\n";

// Video to check
$videoId = 5067;

echo "1. Checking video {$videoId} in MySQL...\n";
$video = PlatformVideo::find($videoId);

if (!$video) {
    echo "   ❌ Video {$videoId} not found in platform_videos table\n";
    exit(1);
}

echo "   ✅ Video found: {$video->video_title}\n";
echo "   Firebase ID: {$video->firebase_id}\n\n";

echo "2. Checking comments in Firestore...\n";
$allComments = Comment::where('videoId', $video->firebase_id);
echo "   Total comments: " . $allComments->count() . "\n\n";

if ($allComments->count() === 0) {
    echo "   ❌ No comments found in Firestore for this video\n";
    echo "   This means no comments have been submitted yet.\n";
    exit(0);
}

echo "3. Comment breakdown:\n";
$approved = $allComments->filter(fn($c) => $c->status === 'approved')->count();
$pending = $allComments->filter(fn($c) => $c->status === 'underreview')->count();
$rejected = $allComments->filter(fn($c) => $c->status === 'rejected')->count();

echo "   Approved: {$approved}\n";
echo "   Pending (underreview): {$pending}\n";
echo "   Rejected: {$rejected}\n\n";

echo "4. Detailed comment list:\n";
foreach ($allComments as $index => $comment) {
    echo "   Comment " . ($index + 1) . ":\n";
    echo "     ID: {$comment->id}\n";
    echo "     User ID: {$comment->userId}\n";
    echo "     Status: {$comment->status}\n";
    echo "     Text: " . substr($comment->comment, 0, 50) . "...\n";
    echo "     Time: {$comment->commentTime}\n";

    // Try to find user
    $user = PlatformUser::where('firebase_uid', $comment->userId)->first();
    if ($user) {
        echo "     User: {$user->display_name} ({$user->email})\n";
        echo "     User MySQL ID: {$user->id}\n";
    } else {
        echo "     ⚠️  User not found in platform_users table\n";
    }
    echo "\n";
}

echo "5. Testing authentication check:\n";
echo "   To see pending comments, user must:\n";
echo "   - Be logged in with Auth::guard('platform')->check() = true\n";
echo "   - Have firebase_uid matching comment.userId\n";
echo "   - Comment must have status = 'underreview'\n\n";

echo "6. Troubleshooting steps:\n";
echo "   a) Make sure you're logged in to the platform (not admin panel)\n";
echo "   b) Check that your user account has a firebase_uid set\n";
echo "   c) Verify the comment was created with your userId\n";
echo "   d) Confirm comment status is 'underreview' not 'pending'\n\n";

echo "Debug complete.\n";
