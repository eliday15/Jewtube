<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\PlatformComment;
use App\Models\PlatformVideo;

class NotificationService
{
    /**
     * Create a notification when a comment is approved.
     * Uses MySQL PlatformComment and PlatformVideo models (migrated from Firebase).
     */
    public static function commentApproved($commentId)
    {
        try {
            $comment = PlatformComment::find($commentId);

            if (!$comment) {
                \Log::warning("Cannot create notification: Comment {$commentId} not found");
                return false;
            }

            // Get video details using MySQL relationship
            $video = $comment->video;
            $videoTitle = $video ? $video->getTitle() : 'a video';

            // Get user's firebase_uid for notification (notifications table uses firebase uid)
            $user = $comment->user;
            $userId = $user ? $user->firebase_uid : null;

            if (!$userId) {
                \Log::warning("Cannot create notification: User not found for comment {$commentId}");
                return false;
            }

            // Create notification
            Notification::create([
                'user_id' => $userId,
                'type' => 'comment_approved',
                'message' => 'Your comment has been approved',
                'comment_id' => $comment->firebase_id ?? (string) $commentId,
                'video_id' => $video ? ($video->firebase_id ?? (string) $video->id) : null,
                'video_title' => $videoTitle,
                'read' => false
            ]);

            \Log::info("Notification created for user {$userId} - comment {$commentId} approved");

            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to create comment approval notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a notification when a comment is rejected.
     * Uses MySQL PlatformComment and PlatformVideo models (migrated from Firebase).
     */
    public static function commentRejected($commentId, $reason = null)
    {
        try {
            $comment = PlatformComment::find($commentId);

            if (!$comment) {
                \Log::warning("Cannot create notification: Comment {$commentId} not found");
                return false;
            }

            // Get video details using MySQL relationship
            $video = $comment->video;
            $videoTitle = $video ? $video->getTitle() : 'a video';

            // Get user's firebase_uid for notification
            $user = $comment->user;
            $userId = $user ? $user->firebase_uid : null;

            if (!$userId) {
                \Log::warning("Cannot create notification: User not found for comment {$commentId}");
                return false;
            }

            // Create notification
            $message = 'Your comment was not approved';
            if ($reason) {
                $message .= ': ' . $reason;
            }

            Notification::create([
                'user_id' => $userId,
                'type' => 'comment_rejected',
                'message' => $message,
                'comment_id' => $comment->firebase_id ?? (string) $commentId,
                'video_id' => $video ? ($video->firebase_id ?? (string) $video->id) : null,
                'video_title' => $videoTitle,
                'read' => false
            ]);

            \Log::info("Notification created for user {$userId} - comment {$commentId} rejected");

            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to create comment rejection notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a test notification (for development/testing)
     */
    public static function createTestNotification($userId, $videoId = null, $videoTitle = null)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => 'comment_approved',
            'message' => 'Your comment has been approved',
            'comment_id' => 'test-comment-id',
            'video_id' => $videoId ?? 'test-video-id',
            'video_title' => $videoTitle ?? 'Test Video Title',
            'read' => false
        ]);
    }
}
