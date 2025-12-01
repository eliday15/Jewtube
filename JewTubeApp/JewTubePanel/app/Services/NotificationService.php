<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Comment;
use App\Models\Video;

class NotificationService
{
    /**
     * Create a notification when a comment is approved
     */
    public static function commentApproved($commentId)
    {
        try {
            $comment = Comment::find($commentId);

            if (!$comment) {
                \Log::warning("Cannot create notification: Comment {$commentId} not found");
                return false;
            }

            // Get video details
            $video = Video::find($comment->videoId);
            $videoTitle = $video ? $video->getTitle() : 'a video';

            // Create notification
            Notification::create([
                'user_id' => $comment->userId,
                'type' => 'comment_approved',
                'message' => 'Your comment has been approved',
                'comment_id' => $commentId,
                'video_id' => $comment->videoId,
                'video_title' => $videoTitle,
                'read' => false
            ]);

            \Log::info("Notification created for user {$comment->userId} - comment {$commentId} approved");

            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to create comment approval notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a notification when a comment is rejected
     */
    public static function commentRejected($commentId, $reason = null)
    {
        try {
            $comment = Comment::find($commentId);

            if (!$comment) {
                \Log::warning("Cannot create notification: Comment {$commentId} not found");
                return false;
            }

            // Get video details
            $video = Video::find($comment->videoId);
            $videoTitle = $video ? $video->getTitle() : 'a video';

            // Create notification
            $message = 'Your comment was not approved';
            if ($reason) {
                $message .= ': ' . $reason;
            }

            Notification::create([
                'user_id' => $comment->userId,
                'type' => 'comment_rejected',
                'message' => $message,
                'comment_id' => $commentId,
                'video_id' => $comment->videoId,
                'video_title' => $videoTitle,
                'read' => false
            ]);

            \Log::info("Notification created for user {$comment->userId} - comment {$commentId} rejected");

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
