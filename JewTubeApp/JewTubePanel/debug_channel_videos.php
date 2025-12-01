<?php
/**
 * Channel Video Count Debugger
 *
 * This script helps diagnose video count discrepancies between
 * the mobile app and web panel for any channel.
 *
 * Usage: php debug_channel_videos.php [CHANNEL_ID]
 * Example: php debug_channel_videos.php PYbXsfCOVKE5vaDGAABE
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Video;
use App\Models\Channel;
use App\Services\Api\FirebaseFirestoreService;

// Get channel ID from command line or use default
$channelId = $argv[1] ?? 'PYbXsfCOVKE5vaDGAABE';

echo "\n╔══════════════════════════════════════════════════════════════════╗\n";
echo "║          CHANNEL VIDEO COUNT DEBUGGER                            ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

echo "Channel ID: $channelId\n";
echo str_repeat("─", 70) . "\n\n";

// Get channel info
echo "📋 CHANNEL INFORMATION:\n";
$channel = Channel::find($channelId);
if ($channel) {
    echo "   Name: " . $channel->getChannelName() . "\n";
    echo "   Status: " . ($channel->getAttribute('status') ?? 'unknown') . "\n";
    echo "   Videos Count (stored): " . $channel->getVideoCount() . "\n";
    echo "   Is Approved: " . ($channel->isApproved() ? 'Yes' : 'No') . "\n";
} else {
    echo "   ❌ Channel not found in Firebase!\n";
}
echo "\n";

// Direct Firebase query
echo "🔍 DIRECT FIREBASE QUERY:\n";
$firestore = new FirebaseFirestoreService();

// Query with channelID (uppercase D)
$videosUppercase = $firestore->query('all_videos', [
    ['field' => 'channelID', 'operator' => '==', 'value' => $channelId]
]);
echo "   Videos with 'channelID' field: " . count($videosUppercase) . "\n";

// Query with channelId (lowercase d) - for legacy support
$videosLowercase = $firestore->query('all_videos', [
    ['field' => 'channelId', 'operator' => '==', 'value' => $channelId]
]);
echo "   Videos with 'channelId' field: " . count($videosLowercase) . "\n";

echo "\n";

// Mobile app simulation
echo "📱 MOBILE APP QUERY SIMULATION:\n";
echo "   Query: .where('isPublic', isEqualTo: true).where('channelID', isEqualTo: channelID)\n";
$mobileAppResults = $firestore->query('all_videos', [
    ['field' => 'isPublic', 'operator' => '==', 'value' => true],
    ['field' => 'channelID', 'operator' => '==', 'value' => $channelId]
]);
echo "   Results: " . count($mobileAppResults) . " videos\n";
echo "\n";

// Web panel simulation
echo "🌐 WEB PANEL QUERY SIMULATION:\n";
echo "   Query: Video::visible()->filter(channelId == '$channelId')\n";
$allVideos = Video::visible();
$webPanelResults = $allVideos->filter(function ($video) use ($channelId) {
    return $video->getChannelId() === $channelId;
});
echo "   Results: " . $webPanelResults->count() . " videos\n";
echo "\n";

// List all videos
if (count($mobileAppResults) > 0) {
    echo "📹 VIDEO DETAILS:\n";
    foreach ($mobileAppResults as $video) {
        $videoId = $video['_firestore_id'] ?? 'unknown';
        echo "   • ID: $videoId\n";
        echo "     Title: " . ($video['videoTitle'] ?? 'untitled') . "\n";
        echo "     isPublic: " . var_export($video['isPublic'] ?? null, true) . "\n";
        echo "     isApproved: " . var_export($video['isApproved'] ?? null, true) . "\n";
        echo "     isPrivate: " . var_export($video['isPrivate'] ?? null, true) . "\n";
        echo "     isDeleted: " . var_export($video['isDeleted'] ?? null, true) . "\n";
        echo "     Upload Time: " . ($video['uploadTime'] ?? 'N/A') . "\n";
        echo "\n";
    }
} else {
    echo "❌ No videos found for this channel.\n\n";
}

// Comparison summary
echo "📊 COMPARISON SUMMARY:\n";
$mobileCount = count($mobileAppResults);
$webCount = $webPanelResults->count();

if ($mobileCount === $webCount) {
    echo "   ✅ Mobile app and web panel show SAME count: $mobileCount videos\n";
    echo "   Status: CONSISTENT - No discrepancy detected\n";
} else {
    echo "   ⚠️  DISCREPANCY DETECTED!\n";
    echo "   Mobile app would show: $mobileCount videos\n";
    echo "   Web panel shows: $webCount videos\n";
    echo "   Difference: " . abs($mobileCount - $webCount) . " videos\n";
}
echo "\n";

// Recommendations
if ($mobileCount !== $webCount) {
    echo "💡 RECOMMENDATIONS:\n";
    echo "   1. Check visible() scope filters in FirebaseModel\n";
    echo "   2. Verify field naming consistency (channelID vs channelId)\n";
    echo "   3. Check for videos with isPublic=false but passing visible() filter\n";
    echo "   4. Review any recent changes to Video model or ChannelController\n";
} else {
    echo "💡 IF USER REPORTS DIFFERENT COUNT:\n";
    echo "   1. Ask user to clear app cache and retry\n";
    echo "   2. Check if user has downloaded videos (offline mode)\n";
    echo "   3. Verify user is looking at correct channel\n";
    echo "   4. Check if app is using different Firebase environment\n";
    echo "   5. Ask user to take screenshot of what they see\n";
}

echo "\n" . str_repeat("─", 70) . "\n";
echo "Debug completed at: " . date('Y-m-d H:i:s') . "\n\n";
