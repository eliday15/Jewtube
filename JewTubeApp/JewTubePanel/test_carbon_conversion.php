<?php

// Test Carbon conversion for Firestore timestamps
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Comment;

echo "=== Testing Carbon Conversion for Comment Timestamps ===\n\n";

// Get a sample comment
$comment = Comment::where('videoId', '5067')->first();

if (!$comment) {
    echo "❌ No comment found for video 5067\n";
    exit(1);
}

echo "Comment ID: {$comment->id}\n";
echo "Comment Text: " . substr($comment->comment, 0, 30) . "...\n\n";

echo "Original commentTime:\n";
echo "  Type: " . gettype($comment->commentTime) . "\n";
echo "  Value: {$comment->commentTime}\n\n";

// Test conversion
if (is_string($comment->commentTime)) {
    echo "Converting string to Carbon...\n";
    $carbonTime = \Carbon\Carbon::parse($comment->commentTime);
    echo "  New Type: " . get_class($carbonTime) . "\n";
    echo "  diffForHumans(): " . $carbonTime->diffForHumans() . "\n";
    echo "  format('Y-m-d H:i:s'): " . $carbonTime->format('Y-m-d H:i:s') . "\n";
    echo "\n✅ SUCCESS: Carbon conversion works!\n";
} else {
    echo "  Already a Carbon instance\n";
    echo "  diffForHumans(): " . $comment->commentTime->diffForHumans() . "\n";
    echo "\n✅ Already working!\n";
}
