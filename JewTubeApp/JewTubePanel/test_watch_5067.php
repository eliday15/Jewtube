<?php

// Test the exact scenario: watch video 5067 as user 932
// Run with: php test_watch_5067.php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PlatformVideo;
use App\Models\Comment;
use App\Models\PlatformUser;

echo "=== Testing watch/5067 Comment Display ===\n\n";

$videoId = 5067;
$userId = 932;

// Step 1: Get video
echo "1. Loading video {$videoId}...\n";
$video = PlatformVideo::find($videoId);
if (!$video) {
    echo "   ❌ Video not found\n";
    exit(1);
}
echo "   ✅ Video: {$video->video_title}\n";
echo "   Firebase ID: {$video->firebase_id}\n\n";

// Step 2: Get user
echo "2. Loading user {$userId}...\n";
$user = PlatformUser::find($userId);
if (!$user) {
    echo "   ❌ User not found\n";
    exit(1);
}
echo "   ✅ User: {$user->display_name} ({$user->email})\n";
echo "   Firebase UID: {$user->firebase_uid}\n\n";

// Step 3: Query comments from Firestore
echo "3. Querying comments from Firestore...\n";
$allComments = Comment::where('videoId', $video->firebase_id);
echo "   Total comments for this video: " . $allComments->count() . "\n\n";

if ($allComments->count() === 0) {
    echo "   ❌ No comments found\n";
    exit(0);
}

// Step 4: Filter approved comments
echo "4. Filtering approved comments...\n";
$approvedComments = $allComments->filter(function($comment) {
    return $comment->status === 'approved';
});
echo "   Approved: " . $approvedComments->count() . "\n\n";

// Step 5: Filter user's pending comments (TEST BOTH FORMATS)
echo "5. Filtering user's pending comments...\n";
echo "   Testing OLD logic (Firebase UID only):\n";
$oldLogic = $allComments->filter(function($comment) use ($user) {
    return $comment->userId === $user->firebase_uid
        && $comment->status === 'underreview';
});
echo "     Found: " . $oldLogic->count() . " comments\n";

echo "   Testing NEW logic (Firebase UID OR MySQL ID):\n";
$newLogic = $allComments->filter(function($comment) use ($user) {
    $isUserMatch = $comment->userId === $user->firebase_uid
        || $comment->userId == $user->id;
    return $isUserMatch && $comment->status === 'underreview';
});
echo "     Found: " . $newLogic->count() . " comments\n\n";

// Step 6: Show what would be displayed
echo "6. What would be displayed to user:\n";
$comments = $newLogic->concat($approvedComments)->values();
echo "   Total comments: " . $comments->count() . "\n";
echo "   (Pending first, then approved)\n\n";

// Step 7: Detail each comment
echo "7. Comment details:\n";
foreach ($comments as $index => $comment) {
    echo "   Comment " . ($index + 1) . ":\n";
    echo "     ID: {$comment->id}\n";
    echo "     User ID: {$comment->userId}\n";
    echo "     Status: {$comment->status}\n";
    echo "     Text: " . substr($comment->comment, 0, 50) . "...\n";

    // Test user lookup
    echo "     User lookup test:\n";
    $lookupUser = PlatformUser::where('firebase_uid', $comment->userId)->first();
    if ($lookupUser) {
        echo "       ✅ Found by Firebase UID: {$lookupUser->display_name}\n";
    } else {
        echo "       ⚠️  Not found by Firebase UID\n";
        if (is_numeric($comment->userId)) {
            $lookupUser = PlatformUser::find($comment->userId);
            if ($lookupUser) {
                echo "       ✅ Found by MySQL ID: {$lookupUser->display_name}\n";
            } else {
                echo "       ❌ Not found by MySQL ID either\n";
            }
        }
    }

    // Check if this is the user's comment
    $isOwn = ($comment->userId === $user->firebase_uid || $comment->userId == $user->id);
    echo "     Is user's comment: " . ($isOwn ? "YES" : "NO") . "\n";
    echo "\n";
}

// Step 8: Authentication check
echo "8. Authentication requirement:\n";
echo "   For pending comments to show, user must be authenticated.\n";
echo "   In the actual page, check:\n";
echo "   - Auth::guard('platform')->check() returns true\n";
echo "   - Auth::guard('platform')->user()->id === {$userId}\n";
echo "   - Auth::guard('platform')->user()->firebase_uid === '{$user->firebase_uid}'\n\n";

echo "9. Summary:\n";
if ($newLogic->count() > 0) {
    echo "   ✅ Pending comments SHOULD be visible with the new logic\n";
    echo "   If still not showing:\n";
    echo "   a) Make sure you're logged in (not anonymous)\n";
    echo "   b) Clear browser cache (Ctrl+Shift+R)\n";
    echo "   c) Check browser console for JavaScript errors\n";
    echo "   d) Verify session is active (check cookies)\n";
} else {
    echo "   ⚠️  No pending comments found even with new logic\n";
    echo "   The comment may have been:\n";
    echo "   - Approved or rejected\n";
    echo "   - Deleted\n";
    echo "   - Saved for a different video\n";
}

echo "\nDone.\n";
