<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Get user's notifications (API endpoint)
     */
    public function index()
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $user = Auth::guard('platform')->user();
        $userId = $user->id;

        $notifications = Notification::forUser($userId)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'notifications' => $notifications->map(function($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'message' => $notification->message,
                    'video_id' => $notification->video_id,
                    'video_title' => $notification->video_title,
                    'comment_id' => $notification->comment_id,
                    'read' => $notification->read,
                    'time_ago' => $notification->time_ago,
                    'created_at' => $notification->created_at->toIso8601String()
                ];
            })
        ]);
    }

    /**
     * Get unread notification count
     */
    public function unreadCount()
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'count' => 0], 401);
        }

        $user = Auth::guard('platform')->user();
        $userId = $user->id; // Use database ID, not Firebase UID

        $count = Notification::forUser($userId)
            ->unread()
            ->count();

        return response()->json([
            'success' => true,
            'count' => $count
        ]);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($id)
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $user = Auth::guard('platform')->user();
        $userId = $user->id;

        $notification = Notification::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$notification) {
            return response()->json(['success' => false, 'message' => 'Notification not found'], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        if (!Auth::guard('platform')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $user = Auth::guard('platform')->user();
        $userId = $user->id;

        // Use DB::table() for mass update to avoid Collection issues
        \DB::table('notifications')
            ->where('user_id', $userId)
            ->where('read', false)
            ->update(['read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
    }

    /**
     * View all notifications page
     */
    public function viewAll()
    {
        if (!Auth::guard('platform')->check()) {
            return redirect()->route('platform.auth.login');
        }

        $user = Auth::guard('platform')->user();
        $userId = $user->id;

        $notifications = Notification::forUser($userId)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('platform.notifications', compact('notifications'));
    }
}
