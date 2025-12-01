<?php

// Final test simulating actual VideoController logic
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PlatformVideo;
use App\Models\Comment;
use App\Models\PlatformUser;

$videoId = 5067;
$userId = 932;

echo "=== FINAL TEST: Video $videoId, User $userId ===\n\n";

// Simulate VideoController logic
$video = PlatformVideo::find($videoId);
$user = PlatformUser::find($userId);

echo "Video: {$video->video_title}\n";
echo "Video Firebase ID: {$video->firebase_id}\n";
echo "Video MySQL ID: {$videoId}\n\n";

echo "User: {$user->email}\n";
echo "User Firebase UID: {$user->firebase_uid}\n";
echo "User MySQL ID: {$user->id}\n\n";

// NEW LOGIC: Support both Firebase ID and MySQL ID for videos
$allComments = Comment::all()->filter(function($comment) use ($video, $videoId) {
    return $comment->videoId === $video->firebase_id  // New format
        || $comment->videoId == $videoId;              // Legacy format (MySQL ID)
});

echo "Step 1: All comments for this video: " . $allComments->count() . "\n";
foreach ($allComments as $c) {
    echo "  - Comment videoId: '{$c->videoId}', userId: '{$c->userId}', status: '{$c->status}'\n";
}
echo "\n";

// Filter approved
$approvedComments = $allComments->filter(function($comment) {
    return $comment->status === 'approved';
});
echo "Step 2: Approved comments: " . $approvedComments->count() . "\n\n";

// Filter user's pending (NEW LOGIC: Support both UID and MySQL ID for users)
$userPendingComments = $allComments->filter(function($comment) use ($user) {
    $isUserMatch = $comment->userId === $user->firebase_uid
        || $comment->userId == $user->id;
    return $isUserMatch && $comment->status === 'underreview';
});
echo "Step 3: User's pending comments: " . $userPendingComments->count() . "\n";
foreach ($userPendingComments as $c) {
    echo "  - ✅ PENDING: '{$c->comment}' (ID: {$c->id})\n";
}
echo "\n";

// Merge
$comments = $userPendingComments->concat($approvedComments)->values();
echo "Step 4: Total comments to display: " . $comments->count() . "\n";
echo "  (Pending first, then approved)\n\n";

if ($userPendingComments->count() > 0) {
    echo "✅ SUCCESS: User WILL see their pending comment(s)\n";
} else {
    echo "❌ PROBLEM: User will NOT see pending comments\n";
}
