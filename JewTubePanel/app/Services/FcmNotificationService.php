<?php

namespace App\Services;

use App\Models\PlatformUser;
use Illuminate\Support\Facades\DB;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;
use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    protected $messaging;

    public function __construct()
    {
        try {
            // Initialize Firebase using existing credentials
            $credentialsPath = storage_path(
                "app/firebase/firebase-credentials.json",
            );

            if (!file_exists($credentialsPath)) {
                Log::warning(
                    "Firebase credentials file not found at: " .
                        $credentialsPath,
                );
                // Don't throw exception in constructor - fail gracefully
                $this->messaging = null;
                return;
            }

            $factory = new Factory()->withServiceAccount($credentialsPath);
            $this->messaging = $factory->createMessaging();
        } catch (\Exception $e) {
            Log::error("Failed to initialize FCM service: " . $e->getMessage());
            // Don't throw exception in constructor - fail gracefully
            $this->messaging = null;
        }
    }

    /**
     * Send notification when a comment is approved
     *
     * @param string $userId Firebase user ID
     * @param string $commentId
     * @param string $videoTitle
     * @return bool
     */
    public function sendCommentApprovedNotification(
        $userId,
        $commentId,
        $videoTitle,
    ) {
        try {
            $title = "Comment Approved!";
            $body = "Your comment on '{$videoTitle}' has been approved and is now visible.";

            $data = [
                "type" => "approval",
                "contentType" => "comment",
                "action" => "approved",
                "contentId" => $commentId,
                "videoTitle" => $videoTitle,
            ];

            return $this->sendToUser($userId, $title, $body, $data);
        } catch (\Exception $e) {
            Log::error(
                "Failed to send comment approved notification: " .
                    $e->getMessage(),
            );
            return false;
        }
    }

    /**
     * Send notification when a comment is rejected
     *
     * @param string $userId Firebase user ID
     * @param string $commentId
     * @param string $videoTitle
     * @param string $reason
     * @return bool
     */
    public function sendCommentRejectedNotification(
        $userId,
        $commentId,
        $videoTitle,
        $reason,
    ) {
        try {
            $title = "Comment Not Approved";
            $body = "Your comment on '{$videoTitle}' was not approved. Reason: {$reason}";

            $data = [
                "type" => "approval",
                "contentType" => "comment",
                "action" => "rejected",
                "contentId" => $commentId,
                "videoTitle" => $videoTitle,
                "reason" => $reason,
            ];

            return $this->sendToUser($userId, $title, $body, $data);
        } catch (\Exception $e) {
            Log::error(
                "Failed to send comment rejected notification: " .
                    $e->getMessage(),
            );
            return false;
        }
    }

    /**
     * Send notification when a channel is approved
     *
     * @param string $userId Firebase user ID
     * @param string $channelId
     * @param string $channelName
     * @return bool
     */
    public function sendChannelApprovedNotification(
        $userId,
        $channelId,
        $channelName,
    ) {
        try {
            $title = "Channel Approved! 🎉";
            $body = "Congratulations! Your channel '{$channelName}' has been approved and is now live.";

            $data = [
                "type" => "approval",
                "contentType" => "channel",
                "action" => "approved",
                "contentId" => (string) $channelId,
                "channelName" => $channelName,
            ];

            return $this->sendToUser($userId, $title, $body, $data);
        } catch (\Exception $e) {
            Log::error(
                "Failed to send channel approved notification: " .
                    $e->getMessage(),
            );
            return false;
        }
    }

    /**
     * Send notification when a channel is rejected
     *
     * @param string $userId Firebase user ID
     * @param string $channelId
     * @param string $channelName
     * @param array $reasons
     * @return bool
     */
    public function sendChannelRejectedNotification(
        $userId,
        $channelId,
        $channelName,
        $reasons,
    ) {
        try {
            $reasonText = is_array($reasons)
                ? implode(", ", $reasons)
                : $reasons;

            $title = "Channel Not Approved";
            $body = "Your channel '{$channelName}' was not approved. Reasons: {$reasonText}";

            $data = [
                "type" => "approval",
                "contentType" => "channel",
                "action" => "rejected",
                "contentId" => (string) $channelId,
                "channelName" => $channelName,
                "reason" => $reasonText,
            ];

            return $this->sendToUser($userId, $title, $body, $data);
        } catch (\Exception $e) {
            Log::error(
                "Failed to send channel rejected notification: " .
                    $e->getMessage(),
            );
            return false;
        }
    }

    /**
     * Send notification when a channel is suspended
     *
     * @param string $userId Firebase user ID
     * @param string $channelId
     * @param string $channelName
     * @param string $reason
     * @return bool
     */
    public function sendChannelSuspendedNotification(
        $userId,
        $channelId,
        $channelName,
        $reason,
    ) {
        try {
            $title = "Channel Suspended";
            $body = "Your channel '{$channelName}' has been suspended. Reason: {$reason}";

            $data = [
                "type" => "approval",
                "contentType" => "channel",
                "action" => "suspended",
                "contentId" => (string) $channelId,
                "channelName" => $channelName,
                "reason" => $reason,
            ];

            return $this->sendToUser($userId, $title, $body, $data);
        } catch (\Exception $e) {
            Log::error(
                "Failed to send channel suspended notification: " .
                    $e->getMessage(),
            );
            return false;
        }
    }

    /**
     * Send notification when a video is approved
     *
     * @param string $userId Firebase user ID
     * @param string $videoId
     * @param string $videoTitle
     * @return bool
     */
    public function sendVideoApprovedNotification(
        $userId,
        $videoId,
        $videoTitle,
    ) {
        try {
            $title = "Video Approved! ✅";
            $body = "Your video '{$videoTitle}' has been approved and is now live.";

            $data = [
                "type" => "approval",
                "contentType" => "video",
                "action" => "approved",
                "contentId" => (string) $videoId,
                "videoTitle" => $videoTitle,
            ];

            return $this->sendToUser($userId, $title, $body, $data);
        } catch (\Exception $e) {
            Log::error(
                "Failed to send video approved notification: " .
                    $e->getMessage(),
            );
            return false;
        }
    }

    /**
     * Send notification when a video is rejected
     *
     * @param string $userId Firebase user ID
     * @param string $videoId
     * @param string $videoTitle
     * @param array $reasons
     * @return bool
     */
    public function sendVideoRejectedNotification(
        $userId,
        $videoId,
        $videoTitle,
        $reasons,
    ) {
        try {
            $reasonText = is_array($reasons)
                ? implode(", ", $reasons)
                : $reasons;

            $title = "Video Not Approved";
            $body = "Your video '{$videoTitle}' was not approved. Reasons: {$reasonText}";

            $data = [
                "type" => "approval",
                "contentType" => "video",
                "action" => "rejected",
                "contentId" => (string) $videoId,
                "videoTitle" => $videoTitle,
                "reason" => $reasonText,
            ];

            return $this->sendToUser($userId, $title, $body, $data);
        } catch (\Exception $e) {
            Log::error(
                "Failed to send video rejected notification: " .
                    $e->getMessage(),
            );
            return false;
        }
    }

    /**
     * Send FCM message to all user's devices
     *
     * @param string $userId Firebase user ID
     * @param string $title
     * @param string $body
     * @param array $data
     * @return bool
     */
    protected function sendToUser($userId, $title, $body, $data = [])
    {
        try {
            // Check if service is initialized
            if (!$this->messaging) {
                Log::warning(
                    "FCM service not initialized - skipping notification",
                );
                return false;
            }

            // Get user's FCM tokens from MySQL
            $tokens = $this->getUserFcmTokens($userId);

            if (empty($tokens)) {
                Log::warning("No FCM tokens found for user: {$userId}");
                return false;
            }

            // Create notification
            $notification = FcmNotification::create($title, $body);

            // Send to all user's devices
            $successCount = 0;
            foreach ($tokens as $token) {
                try {
                    $message = CloudMessage::withTarget("token", $token)
                        ->withNotification($notification)
                        ->withData($data);

                    $this->messaging->send($message);
                    $successCount++;
                } catch (\Exception $e) {
                    Log::warning(
                        "Failed to send to token {$token}: " . $e->getMessage(),
                    );
                    // Continue to next token
                }
            }

            Log::info(
                "Sent notification to {$successCount}/" .
                    count($tokens) .
                    " devices for user {$userId}",
            );
            return $successCount > 0;
        } catch (\Exception $e) {
            Log::error("Failed to send FCM notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user's FCM tokens from MySQL
     *
     * @param string $firebaseUid Firebase UID of the user
     * @return array
     */
    protected function getUserFcmTokens($firebaseUid)
    {
        try {
            // First find the user by firebase_uid
            $user = PlatformUser::where("firebase_uid", $firebaseUid)->first();

            if (!$user) {
                Log::warning(
                    "User not found with firebase_uid: {$firebaseUid}",
                );
                return [];
            }

            // Get tokens from user_fcm_tokens table
            $tokens = DB::table("user_fcm_tokens")
                ->where("user_id", $user->id)
                ->pluck("token")
                ->toArray();

            return $tokens;
        } catch (\Exception $e) {
            Log::error(
                "Failed to get FCM tokens for user {$firebaseUid}: " .
                    $e->getMessage(),
            );
            return [];
        }
    }
}
