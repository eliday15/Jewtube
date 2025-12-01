# Admin Review Section - Code Examples

## 1. Database Migration Example

**File**: `database/migrations/YYYY_MM_DD_HHmmss_add_approval_status_to_platform_comments.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('platform_comments', function (Blueprint $table) {
            // Add approval status fields
            $table->enum('status', ['pending', 'approved', 'rejected'])
                ->default('pending')
                ->after('comment_text');
            
            $table->text('rejection_reason')
                ->nullable()
                ->after('status');
            
            $table->timestamp('reviewed_at')
                ->nullable()
                ->after('rejection_reason');
        });

        // Also enhance platform_videos if needed
        if (!Schema::hasColumn('platform_videos', 'rejection_reason')) {
            Schema::table('platform_videos', function (Blueprint $table) {
                $table->text('rejection_reason')->nullable()->after('is_approved');
                $table->timestamp('reviewed_at')->nullable()->after('rejection_reason');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('platform_comments', function (Blueprint $table) {
            $table->dropColumn(['status', 'rejection_reason', 'reviewed_at']);
        });

        Schema::table('platform_videos', function (Blueprint $table) {
            if (Schema::hasColumn('platform_videos', 'rejection_reason')) {
                $table->dropColumn(['rejection_reason', 'reviewed_at']);
            }
        });
    }
};
```

---

## 2. Model Updates Example

**File**: `app/Models/PlatformComment.php` (additions)

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlatformComment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'platform_comments';

    protected $fillable = [
        'firebase_id',
        'video_id',
        'user_id',
        'parent_id',
        'comment_text',
        'like_count',
        // NEW FIELDS
        'status',              // 'pending', 'approved', 'rejected'
        'rejection_reason',    // null or reason text
        'reviewed_at',         // null or timestamp
    ];

    protected $casts = [
        'like_count' => 'integer',
        'reviewed_at' => 'datetime',  // NEW
    ];

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function video()
    {
        return $this->belongsTo(PlatformVideo::class, 'video_id');
    }

    public function user()
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    public function parent()
    {
        return $this->belongsTo(PlatformComment::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(PlatformComment::class, 'parent_id');
    }

    public function likes()
    {
        return $this->hasMany(CommentLike::class, 'comment_id');
    }

    // ============================================
    // QUERY SCOPES - NEW
    // ============================================

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    // ============================================
    // APPROVAL METHODS - NEW
    // ============================================

    public function approve()
    {
        $this->update([
            'status' => 'approved',
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);
        return $this;
    }

    public function reject($reason = null)
    {
        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
        ]);
        return $this;
    }

    // ============================================
    // STATUS CHECK METHODS - NEW
    // ============================================

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isTopLevel(): bool
    {
        return $this->parent_id === null;
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    public function getLikesCount()
    {
        return count($this->likedBy ?? []);
    }

    public function getDislikesCount()
    {
        return count($this->dislikedBy ?? []);
    }

    public function allReplies()
    {
        return $this->replies()->with('allReplies');
    }
}
```

---

## 3. Service Class Example

**File**: `app/Services/Web/ReviewService.php` (new file)

```php
<?php

namespace App\Services\Web;

use App\Models\PlatformComment;
use App\Models\PlatformChannel;
use App\Models\PlatformVideo;
use Illuminate\Pagination\LengthAwarePaginator;

class ReviewService
{
    // ============================================
    // COMMENT REVIEW QUERIES
    // ============================================

    /**
     * Get pending comments with relationships
     */
    public function getPendingComments($perPage = 15, $search = null)
    {
        $query = PlatformComment::pending()
            ->with(['user', 'video' => function ($q) {
                $q->select('id', 'firebase_id', 'video_title', 'channel_id');
            }, 'video.channel'])
            ->latest('created_at');

        if ($search) {
            $query->where('comment_text', 'like', "%{$search}%")
                ->orWhereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get all comments with status breakdown
     */
    public function getCommentStats()
    {
        return [
            'pending' => PlatformComment::pending()->count(),
            'approved' => PlatformComment::approved()->count(),
            'rejected' => PlatformComment::rejected()->count(),
            'total' => PlatformComment::count(),
        ];
    }

    /**
     * Get single comment with context
     */
    public function getCommentWithContext($commentId)
    {
        return PlatformComment::with([
            'user' => function ($q) {
                $q->select('id', 'firebase_id', 'name', 'email');
            },
            'video' => function ($q) {
                $q->select('id', 'firebase_id', 'video_title', 'channel_id', 'upload_time');
            },
            'video.channel',
            'replies' => function ($q) {
                $q->with(['user'])->latest();
            }
        ])->findOrFail($commentId);
    }

    // ============================================
    // CHANNEL REVIEW QUERIES
    // ============================================

    /**
     * Get pending channels with relationships
     */
    public function getPendingChannels($perPage = 15, $search = null)
    {
        $query = PlatformChannel::where('status', 'pending')
            ->with(['owner' => function ($q) {
                $q->select('id', 'firebase_id', 'name', 'email');
            }])
            ->latest('created_at');

        if ($search) {
            $query->where('channel_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('owner', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get all channels with status breakdown
     */
    public function getChannelStats()
    {
        return [
            'pending' => PlatformChannel::where('status', 'pending')->count(),
            'approved' => PlatformChannel::where('status', 'approved')->count(),
            'rejected' => PlatformChannel::where('status', 'rejected')->count(),
            'total' => PlatformChannel::count(),
        ];
    }

    /**
     * Get single channel with context
     */
    public function getChannelWithContext($channelId)
    {
        return PlatformChannel::with([
            'owner' => function ($q) {
                $q->select('id', 'firebase_id', 'name', 'email');
            },
            'videos' => function ($q) {
                $q->latest('upload_time')->limit(5);
            }
        ])->findOrFail($channelId);
    }

    // ============================================
    // VIDEO REVIEW QUERIES
    // ============================================

    /**
     * Get pending videos with relationships
     */
    public function getPendingVideos($perPage = 15, $search = null)
    {
        $query = PlatformVideo::where('is_approved', false)
            ->with(['channel' => function ($q) {
                $q->select('id', 'firebase_id', 'channel_name', 'owner_id');
            }, 'channel.owner'])
            ->latest('upload_time');

        if ($search) {
            $query->where('video_title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('channel', function ($q) use ($search) {
                    $q->where('channel_name', 'like', "%{$search}%");
                });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get all videos with approval breakdown
     */
    public function getVideoStats()
    {
        return [
            'pending' => PlatformVideo::where('is_approved', false)->count(),
            'approved' => PlatformVideo::where('is_approved', true)->count(),
            'total' => PlatformVideo::count(),
        ];
    }

    /**
     * Get single video with context
     */
    public function getVideoWithContext($videoId)
    {
        return PlatformVideo::with([
            'channel' => function ($q) {
                $q->select('id', 'firebase_id', 'channel_name', 'owner_id');
            },
            'channel.owner'
        ])->findOrFail($videoId);
    }

    // ============================================
    // APPROVAL ACTIONS
    // ============================================

    /**
     * Approve a comment
     */
    public function approveComment($commentId)
    {
        $comment = PlatformComment::findOrFail($commentId);
        $comment->approve();
        return $comment;
    }

    /**
     * Reject a comment
     */
    public function rejectComment($commentId, $reason = null)
    {
        $comment = PlatformComment::findOrFail($commentId);
        $comment->reject($reason);
        return $comment;
    }

    /**
     * Approve a channel
     */
    public function approveChannel($channelId)
    {
        $channel = PlatformChannel::findOrFail($channelId);
        $channel->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);
        return $channel;
    }

    /**
     * Reject a channel
     */
    public function rejectChannel($channelId, $reasons = [])
    {
        $channel = PlatformChannel::findOrFail($channelId);
        $channel->update([
            'status' => 'rejected',
            'rejection_reasons' => $reasons,
        ]);
        return $channel;
    }

    /**
     * Approve a video
     */
    public function approveVideo($videoId)
    {
        $video = PlatformVideo::findOrFail($videoId);
        $video->update([
            'is_approved' => true,
            'reviewed_at' => now(),
        ]);
        return $video;
    }

    /**
     * Reject a video
     */
    public function rejectVideo($videoId, $reason = null)
    {
        $video = PlatformVideo::findOrFail($videoId);
        $video->update([
            'is_approved' => false,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
        ]);
        return $video;
    }

    // ============================================
    // DASHBOARD STATS
    // ============================================

    /**
     * Get all pending review counts
     */
    public function getTotalPendingCounts()
    {
        return [
            'comments' => PlatformComment::pending()->count(),
            'channels' => PlatformChannel::where('status', 'pending')->count(),
            'videos' => PlatformVideo::where('is_approved', false)->count(),
        ];
    }

    /**
     * Get combined pending count
     */
    public function getTotalPendingCount()
    {
        $counts = $this->getTotalPendingCounts();
        return array_sum($counts);
    }
}
```

---

## 4. Web Controller Example

**File**: `app/Http/Controllers/Web/ReviewController.php` (new file)

```php
<?php

namespace App\Http\Controllers\Web;

use App\Services\AuthService;
use App\Services\Web\ReviewService;
use Illuminate\Http\Request;

class ReviewController
{
    protected $authService;
    protected $reviewService;

    public function __construct(
        AuthService $authService,
        ReviewService $reviewService
    ) {
        $this->authService = $authService;
        $this->reviewService = $reviewService;
    }

    // ============================================
    // REVIEW DASHBOARD
    // ============================================

    public function index(Request $request)
    {
        if ($this->authService->checkNotLoggedIn('admin')) {
            return redirect('/login?redirect=' . urlencode(url()->current()));
        }

        $stats = [
            'comments' => $this->reviewService->getCommentStats(),
            'channels' => $this->reviewService->getChannelStats(),
            'videos' => $this->reviewService->getVideoStats(),
        ];

        $totalPending = $this->reviewService->getTotalPendingCount();

        return view('web.reviews.index', [
            'stats' => $stats,
            'totalPending' => $totalPending,
        ]);
    }

    // ============================================
    // COMMENTS
    // ============================================

    public function pendingComments(Request $request)
    {
        if ($this->authService->checkNotLoggedIn('admin')) {
            return redirect('/login?redirect=' . urlencode(url()->current()));
        }

        $search = $request->input('search');
        $perPage = $request->input('perPage', 15);

        $comments = $this->reviewService->getPendingComments($perPage, $search);

        return view('web.reviews.comments', [
            'comments' => $comments,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function commentDetail(Request $request, $id)
    {
        if ($this->authService->checkNotLoggedIn('admin')) {
            return redirect('/login?redirect=' . urlencode(url()->current()));
        }

        $comment = $this->reviewService->getCommentWithContext($id);

        return view('web.reviews.comments-detail', [
            'comment' => $comment,
        ]);
    }

    // ============================================
    // CHANNELS
    // ============================================

    public function pendingChannels(Request $request)
    {
        if ($this->authService->checkNotLoggedIn('admin')) {
            return redirect('/login?redirect=' . urlencode(url()->current()));
        }

        $search = $request->input('search');
        $perPage = $request->input('perPage', 15);

        $channels = $this->reviewService->getPendingChannels($perPage, $search);

        return view('web.reviews.channels', [
            'channels' => $channels,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function channelDetail(Request $request, $id)
    {
        if ($this->authService->checkNotLoggedIn('admin')) {
            return redirect('/login?redirect=' . urlencode(url()->current()));
        }

        $channel = $this->reviewService->getChannelWithContext($id);

        return view('web.reviews.channels-detail', [
            'channel' => $channel,
        ]);
    }

    // ============================================
    // VIDEOS
    // ============================================

    public function pendingVideos(Request $request)
    {
        if ($this->authService->checkNotLoggedIn('admin')) {
            return redirect('/login?redirect=' . urlencode(url()->current()));
        }

        $search = $request->input('search');
        $perPage = $request->input('perPage', 15);

        $videos = $this->reviewService->getPendingVideos($perPage, $search);

        return view('web.reviews.videos', [
            'videos' => $videos,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function videoDetail(Request $request, $id)
    {
        if ($this->authService->checkNotLoggedIn('admin')) {
            return redirect('/login?redirect=' . urlencode(url()->current()));
        }

        $video = $this->reviewService->getVideoWithContext($id);

        return view('web.reviews.videos-detail', [
            'video' => $video,
        ]);
    }
}
```

---

## 5. API Controller Example

**File**: `app/Http/Controllers/Api/ReviewController.php` (new file)

```php
<?php

namespace App\Http\Controllers\Api;

use App\Services\Web\ReviewService;
use Illuminate\Http\Request;

class ReviewController
{
    protected $reviewService;

    public function __construct(ReviewService $reviewService)
    {
        $this->reviewService = $reviewService;
    }

    // ============================================
    // COMMENT APPROVAL
    // ============================================

    public function approveComment($id)
    {
        try {
            $comment = $this->reviewService->approveComment($id);
            
            return response()->json([
                'success' => true,
                'message' => 'Comment approved successfully',
                'data' => $comment,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error approving comment: ' . $e->getMessage(),
            ], 400);
        }
    }

    public function rejectComment($id, Request $request)
    {
        try {
            $reason = $request->input('reason');
            $comment = $this->reviewService->rejectComment($id, $reason);
            
            return response()->json([
                'success' => true,
                'message' => 'Comment rejected successfully',
                'data' => $comment,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error rejecting comment: ' . $e->getMessage(),
            ], 400);
        }
    }

    // ============================================
    // CHANNEL APPROVAL
    // ============================================

    public function approveChannel($id)
    {
        try {
            $channel = $this->reviewService->approveChannel($id);
            
            return response()->json([
                'success' => true,
                'message' => 'Channel approved successfully',
                'data' => $channel,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error approving channel: ' . $e->getMessage(),
            ], 400);
        }
    }

    public function rejectChannel($id, Request $request)
    {
        try {
            $reasons = $request->input('reasons', []);
            $channel = $this->reviewService->rejectChannel($id, $reasons);
            
            return response()->json([
                'success' => true,
                'message' => 'Channel rejected successfully',
                'data' => $channel,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error rejecting channel: ' . $e->getMessage(),
            ], 400);
        }
    }

    // ============================================
    // VIDEO APPROVAL
    // ============================================

    public function approveVideo($id)
    {
        try {
            $video = $this->reviewService->approveVideo($id);
            
            return response()->json([
                'success' => true,
                'message' => 'Video approved successfully',
                'data' => $video,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error approving video: ' . $e->getMessage(),
            ], 400);
        }
    }

    public function rejectVideo($id, Request $request)
    {
        try {
            $reason = $request->input('reason');
            $video = $this->reviewService->rejectVideo($id, $reason);
            
            return response()->json([
                'success' => true,
                'message' => 'Video rejected successfully',
                'data' => $video,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error rejecting video: ' . $e->getMessage(),
            ], 400);
        }
    }
}
```

---

## 6. Routes Configuration

**File**: `routes/web.php` (add to existing routes)

```php
/*
Review & Moderation Routes
*/
Route::prefix('reviews')->name('reviews.')->group(function () {
    Route::get('/', [App\Http\Controllers\Web\ReviewController::class, 'index'])->name('index');
    
    // Comment routes
    Route::get('/comments', [App\Http\Controllers\Web\ReviewController::class, 'pendingComments'])->name('comments');
    Route::get('/comments/{id}', [App\Http\Controllers\Web\ReviewController::class, 'commentDetail'])->name('comment');
    
    // Channel routes
    Route::get('/channels', [App\Http\Controllers\Web\ReviewController::class, 'pendingChannels'])->name('channels');
    Route::get('/channels/{id}', [App\Http\Controllers\Web\ReviewController::class, 'channelDetail'])->name('channel');
    
    // Video routes
    Route::get('/videos', [App\Http\Controllers\Web\ReviewController::class, 'pendingVideos'])->name('videos');
    Route::get('/videos/{id}', [App\Http\Controllers\Web\ReviewController::class, 'videoDetail'])->name('video');
});
```

**File**: `routes/api.php` (add to existing routes)

```php
/*
Review API Routes
*/
Route::prefix('reviews')->name('reviews.')->group(function () {
    // Comment approval endpoints
    Route::post('comments/{id}/approve', [App\Http\Controllers\Api\ReviewController::class, 'approveComment']);
    Route::post('comments/{id}/reject', [App\Http\Controllers\Api\ReviewController::class, 'rejectComment']);
    
    // Channel approval endpoints
    Route::post('channels/{id}/approve', [App\Http\Controllers\Api\ReviewController::class, 'approveChannel']);
    Route::post('channels/{id}/reject', [App\Http\Controllers\Api\ReviewController::class, 'rejectChannel']);
    
    // Video approval endpoints
    Route::post('videos/{id}/approve', [App\Http\Controllers\Api\ReviewController::class, 'approveVideo']);
    Route::post('videos/{id}/reject', [App\Http\Controllers\Api\ReviewController::class, 'rejectVideo']);
});
```

