<?php

use App\Http\Controllers\Web\LoginController;
use App\Http\Controllers\Web\WebController;
use App\Http\Controllers\Web\LogController;
use App\Http\Controllers\Web\EpisodeController;
use App\Http\Controllers\Web\YouTubeController;
use App\Http\Controllers\Web\AnalyticsController;
use Illuminate\Support\Facades\Route;


Route::name('web.')->middleware(['web'])->group(function () {
    /*
    Admin Authentication routes
    */
    Route::get('/login', [App\Http\Controllers\Web\AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [App\Http\Controllers\Web\AdminAuthController::class, 'login'])->name('admin.login');
    Route::post('/logout', [App\Http\Controllers\Web\AdminAuthController::class, 'logout'])->name('admin.logout');

    /*
    Dashboard routes
    */
    Route::get('/dashboard', [WebController::class, 'index'])->name('dashboard');
    Route::get('/users', [WebController::class, 'users'])->name('users');

    /*
    Command Execution Logs routes
    */
    Route::prefix('logs')->name('logs.')->group(function () {
        Route::get('/', [LogController::class, 'index'])->name('index');
        Route::get('/{id}', [LogController::class, 'show'])->name('show');
    });

    /*
    Category routes
    */
    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [WebController::class, 'categories'])->name('categories');
        Route::get('new', [WebController::class, 'newCategory'])->name('new');
        Route::get('/{category}', [WebController::class, 'category'])->name('category');
    });

    /*
    Course routes
    */
    Route::prefix('courses')->name('courses.')->group(function () {
        Route::get('/', [WebController::class, 'courses'])->name('courses');
        Route::get('new', [WebController::class, 'newCourse'])->name('new');
        Route::get('/{course}', [WebController::class, 'course'])->name('course');
    });

    /*
    Episode routes
    */
    Route::prefix('episodes')->name('episodes.')->group(function () {
        Route::get('/', [EpisodeController::class, 'index'])->name('index');
        Route::get('/new/{course_id}', [EpisodeController::class, 'create'])->name('new');
        Route::get('/{episode}', [EpisodeController::class, 'show'])->name('show');
        Route::get('/{episode}/edit', [EpisodeController::class, 'edit'])->name('edit');
    });

    /*
    YouTube routes
    */
    Route::prefix('youtube')->name('youtube.')->group(function () {
        Route::get('/', [YouTubeController::class, 'index'])->name('index');
        Route::get('/create', [YouTubeController::class, 'create'])->name('create');
        Route::get('/{id}', [YouTubeController::class, 'show'])->name('show');
    });

    /*
    Analytics routes
    */
    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/revenue', [AnalyticsController::class, 'revenue'])->name('revenue');
        Route::get('/reports', [AnalyticsController::class, 'reports'])->name('reports');
    });

    /*
    Admin Notification routes
    */
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [App\Http\Controllers\Web\NotificationController::class, 'viewAll'])->name('index');
        Route::get('/api', [App\Http\Controllers\Web\NotificationController::class, 'index'])->name('api');
        Route::get('/api/unread-count', [App\Http\Controllers\Web\NotificationController::class, 'unreadCount'])->name('unread');
        Route::post('/api/{id}/read', [App\Http\Controllers\Web\NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/api/mark-all-read', [App\Http\Controllers\Web\NotificationController::class, 'markAllAsRead'])->name('markall');
    });

    /*
    Content Review/Moderation routes
    */
    // Comments Moderation
    Route::prefix('reviews/comments')->name('reviews.comments.')->group(function () {
        Route::get('/', [App\Http\Controllers\Web\CommentModerationController::class, 'index'])->name('index');
        Route::post('/{id}/approve', [App\Http\Controllers\Web\CommentModerationController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [App\Http\Controllers\Web\CommentModerationController::class, 'reject'])->name('reject');
        Route::delete('/{id}', [App\Http\Controllers\Web\CommentModerationController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-approve', [App\Http\Controllers\Web\CommentModerationController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('/bulk-reject', [App\Http\Controllers\Web\CommentModerationController::class, 'bulkReject'])->name('bulk-reject');
    });

    // Channels Approval
    Route::prefix('reviews/channels')->name('reviews.channels.')->group(function () {
        Route::get('/', [App\Http\Controllers\Web\ChannelApprovalController::class, 'index'])->name('index');
        Route::post('/{id}/approve', [App\Http\Controllers\Web\ChannelApprovalController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [App\Http\Controllers\Web\ChannelApprovalController::class, 'reject'])->name('reject');
        Route::post('/{id}/suspend', [App\Http\Controllers\Web\ChannelApprovalController::class, 'suspend'])->name('suspend');
        Route::delete('/{id}', [App\Http\Controllers\Web\ChannelApprovalController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-approve', [App\Http\Controllers\Web\ChannelApprovalController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('/bulk-reject', [App\Http\Controllers\Web\ChannelApprovalController::class, 'bulkReject'])->name('bulk-reject');
    });

    // Videos Approval
    /*
    Report Management routes
    */
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [App\Http\Controllers\Web\ReportController::class, 'index'])->name('index');
        Route::get('/{report}', [App\Http\Controllers\Web\ReportController::class, 'show'])->name('show');
        Route::post('/{report}/under-review', [App\Http\Controllers\Web\ReportController::class, 'markAsUnderReview'])->name('under-review');
        Route::post('/{report}/resolved', [App\Http\Controllers\Web\ReportController::class, 'markAsResolved'])->name('resolved');
        Route::post('/{report}/dismissed', [App\Http\Controllers\Web\ReportController::class, 'markAsDismissed'])->name('dismissed');
        Route::delete('/{report}', [App\Http\Controllers\Web\ReportController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-action', [App\Http\Controllers\Web\ReportController::class, 'bulkAction'])->name('bulk-action');
    });

    Route::prefix('reviews/videos')->name('reviews.videos.')->group(function () {
        Route::get('/', [App\Http\Controllers\Web\VideoApprovalController::class, 'index'])->name('index');
        Route::post('/{id}/approve', [App\Http\Controllers\Web\VideoApprovalController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [App\Http\Controllers\Web\VideoApprovalController::class, 'reject'])->name('reject');
        Route::delete('/{id}', [App\Http\Controllers\Web\VideoApprovalController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/force-destroy', [App\Http\Controllers\Web\VideoApprovalController::class, 'forceDestroy'])->name('force-destroy');
        Route::post('/{id}/restore', [App\Http\Controllers\Web\VideoApprovalController::class, 'restore'])->name('restore');
        Route::post('/bulk-approve', [App\Http\Controllers\Web\VideoApprovalController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('/bulk-reject', [App\Http\Controllers\Web\VideoApprovalController::class, 'bulkReject'])->name('bulk-reject');
        Route::post('/bulk-delete', [App\Http\Controllers\Web\VideoApprovalController::class, 'bulkDelete'])->name('bulk-delete');
    });

    /*
    Well known for apple
    */
    Route::get('/.well-known/apple-app-site-association', function () {
        return response()->json([
            "applinks" => [
                "apps" => [],
                "details" => [
                    [
                        "appID" => "R7UNH64XPA.com.videoapp.jewtube",
                        "paths" => [
                            "*"
                        ],
                        "components" => [
                            [
                                "/" => "/paySuccess",
                                "comment" => "paySuccess"
                            ],
                            [
                                "/" => "/payCancel",
                                "comment" => "payCancel"
                            ]
                        ]
                    ]
                ]
            ]
        ])->header('Content-Type', 'application/json');
    });
    Route::get('/paySuccess', [WebController::class, 'paySuccess'])->name('paySuccess');
    Route::get('/payCancel', [WebController::class, 'payCancel'])->name('payCancel');
});

/*
Public Video Platform Routes
*/
Route::name('platform.')->group(function () {
    // Authentication routes
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::get('/login', [App\Http\Controllers\Platform\AuthController::class, 'showLogin'])->name('login');
        Route::get('/register', [App\Http\Controllers\Platform\AuthController::class, 'showRegister'])->name('register');
        Route::post('/login', [App\Http\Controllers\Platform\AuthController::class, 'login']);
        Route::post('/logout', [App\Http\Controllers\Platform\AuthController::class, 'logout'])->name('logout');
        Route::get('/user', [App\Http\Controllers\Platform\AuthController::class, 'user'])->name('user');
    });

    // Main platform pages
    Route::get('/', [App\Http\Controllers\Platform\HomeController::class, 'index'])->name('home');
    Route::get('/watch/{id}', [App\Http\Controllers\Platform\VideoController::class, 'watch'])->name('watch');
    Route::get('/channel/{id}', [App\Http\Controllers\Platform\ChannelController::class, 'show'])->name('channel');
    Route::get('/search', [App\Http\Controllers\Platform\SearchController::class, 'index'])->name('search');
    Route::get('/search/suggestions', [App\Http\Controllers\Platform\SearchController::class, 'suggestions'])->name('search.suggestions');
    Route::get('/trending', [App\Http\Controllers\Platform\TrendingController::class, 'index'])->name('trending');
    Route::get('/subscriptions', [App\Http\Controllers\Platform\SubscriptionController::class, 'index'])->name('subscriptions');

    // Recent monitoring pages
    Route::get('/recent/channels', [App\Http\Controllers\Platform\HomeController::class, 'recentChannels'])->name('recent.channels');
    Route::get('/recent/videos', [App\Http\Controllers\Platform\HomeController::class, 'recentVideos'])->name('recent.videos');

    // Category pages
    Route::get('/categories', [App\Http\Controllers\Platform\CategoriesController::class, 'index'])->name('categories');
    Route::get('/category/{id}', [App\Http\Controllers\Platform\CategoryController::class, 'show'])->name('category.show');

    // User profile and upload (require auth)
    Route::middleware(['auth:platform'])->group(function () {
        // Upload
        Route::get('/upload', [App\Http\Controllers\Platform\UploadController::class, 'index'])->name('upload');
        Route::post('/upload', [App\Http\Controllers\Platform\UploadController::class, 'store'])->name('upload.store');

        // Profile
        Route::get('/profile', [App\Http\Controllers\Platform\ProfileController::class, 'index'])->name('profile');
        Route::get('/profile/edit', [App\Http\Controllers\Platform\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [App\Http\Controllers\Platform\ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [App\Http\Controllers\Platform\ProfileController::class, 'delete'])->name('profile.delete');

        // My Videos
        Route::get('/profile/videos', [App\Http\Controllers\Platform\ProfileController::class, 'videos'])->name('profile.videos');
        Route::delete('/videos/{id}', [App\Http\Controllers\Platform\ProfileController::class, 'deleteVideo'])->name('videos.delete');

        // Channel Management
        Route::get('/profile/channel', [App\Http\Controllers\Platform\ProfileController::class, 'channel'])->name('profile.channel');
        Route::post('/profile/channel', [App\Http\Controllers\Platform\ProfileController::class, 'createChannel'])->name('profile.channel.create');
        Route::put('/profile/channel', [App\Http\Controllers\Platform\ProfileController::class, 'updateChannel'])->name('profile.channel.update');
    });

    // User actions (require auth)
    Route::middleware(['auth:platform'])->group(function () {
        Route::post('/subscribe/{channelId}', [App\Http\Controllers\Platform\SubscriptionController::class, 'subscribe'])->name('subscribe');
        Route::post('/unsubscribe/{channelId}', [App\Http\Controllers\Platform\SubscriptionController::class, 'unsubscribe'])->name('unsubscribe');
        Route::post('/like/{videoId}', [App\Http\Controllers\Platform\VideoController::class, 'like'])->name('like');
        Route::post('/dislike/{videoId}', [App\Http\Controllers\Platform\VideoController::class, 'dislike'])->name('dislike');
        Route::post('/video/{videoId}/download-audio', [App\Http\Controllers\Platform\VideoController::class, 'downloadAudio'])->name('video.download-audio');
        Route::post('/comment', [App\Http\Controllers\Platform\CommentController::class, 'store'])->name('comment.store');

        // DIAGNOSTIC ENDPOINT - Check comment query logic
        Route::get('/debug-comments/{videoId}', function($videoId) {
            $user = Auth::guard('platform')->user();
            $video = \App\Models\PlatformVideo::find($videoId);

            if (!$video) {
                return response()->json(['error' => 'Video not found'], 404);
            }

            // Get all comments and filter
            $allComments = \App\Models\Comment::all()->filter(function($comment) use ($video, $videoId) {
                return $comment->videoId === $video->firebase_id  // New format
                    || $comment->videoId == $videoId;              // Legacy format (MySQL ID)
            });

            $approvedComments = $allComments->filter(function($comment) {
                return $comment->status === 'approved';
            });

            $userPendingComments = $allComments->filter(function($comment) use ($user) {
                $isUserMatch = $comment->userId === $user->firebase_uid
                    || $comment->userId == $user->id;
                return $isUserMatch && $comment->status === 'underreview';
            });

            return response()->json([
                'authenticated_user' => [
                    'id' => $user->id,
                    'firebase_uid' => $user->firebase_uid,
                    'email' => $user->email,
                    'display_name' => $user->display_name
                ],
                'video' => [
                    'mysql_id' => $video->id,
                    'firebase_id' => $video->firebase_id,
                    'title' => $video->video_title
                ],
                'total_comments_found' => $allComments->count(),
                'approved_comments' => $approvedComments->count(),
                'user_pending_comments' => $userPendingComments->count(),
                'all_comments_details' => $allComments->map(function($c) use ($user) {
                    $isUserMatch = $c->userId === $user->firebase_uid || $c->userId == $user->id;
                    return [
                        'id' => $c->id,
                        'videoId' => $c->videoId,
                        'userId' => $c->userId,
                        'status' => $c->status,
                        'comment_text' => substr($c->comment, 0, 50) . '...',
                        'matches_user' => $isUserMatch,
                        'is_numeric_userId' => is_numeric($c->userId),
                        'commentTime' => $c->commentTime
                    ];
                })->values()
            ], 200, [], JSON_PRETTY_PRINT);
        })->name('debug.comments');

        // Notifications
        Route::get('/notifications', [App\Http\Controllers\Platform\NotificationController::class, 'viewAll'])->name('notifications');
        Route::get('/api/notifications', [App\Http\Controllers\Platform\NotificationController::class, 'index'])->name('notifications.api');
        Route::get('/api/notifications/unread-count', [App\Http\Controllers\Platform\NotificationController::class, 'unreadCount'])->name('notifications.unread');
        Route::post('/api/notifications/{id}/read', [App\Http\Controllers\Platform\NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/api/notifications/mark-all-read', [App\Http\Controllers\Platform\NotificationController::class, 'markAllAsRead'])->name('notifications.markall');
        Route::delete('/comment/{id}', [App\Http\Controllers\Platform\CommentController::class, 'destroy'])->name('comment.destroy');
        Route::post('/comment/{id}/like', [App\Http\Controllers\Platform\CommentController::class, 'like'])->name('comment.like');
        Route::post('/comment/{id}/dislike', [App\Http\Controllers\Platform\CommentController::class, 'dislike'])->name('comment.dislike');
    });
});
