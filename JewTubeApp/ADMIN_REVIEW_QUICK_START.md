# Admin Review Section - Quick Start Guide

## Files Overview

### 1. Database Layer
- **Migration**: `database/migrations/[timestamp]_add_approval_status_to_platform_comments.php`
- **Models**: 
  - `app/Models/PlatformComment.php` (update)
  - `app/Models/PlatformChannel.php` (already has status)
  - `app/Models/PlatformVideo.php` (already has is_approved)

### 2. Business Logic Layer
- **Services**: `app/Services/Web/ReviewService.php` (new)

### 3. Controller Layer
- **Web Controllers**: `app/Http/Controllers/Web/ReviewController.php` (new)
- **API Controllers**: `app/Http/Controllers/Api/ReviewController.php` (new)

### 4. View Layer
- **Templates**:
  - `resources/views/web/reviews/index.blade.php`
  - `resources/views/web/reviews/comments.blade.php`
  - `resources/views/web/reviews/comments-detail.blade.php`
  - `resources/views/web/reviews/channels.blade.php`
  - `resources/views/web/reviews/channels-detail.blade.php`
  - `resources/views/web/reviews/videos.blade.php`
  - `resources/views/web/reviews/videos-detail.blade.php`

### 5. Routes & Navigation
- **Routes**: `routes/web.php` and `routes/api.php` (update)
- **Navigation**: `resources/views/web/includes/sidebar.blade.php` (update)

---

## Key Architecture Decisions

### MySQL vs Firestore
- **Use MySQL Models** for admin review operations (more efficient for queries)
- **Reference Firestore** for context (user info, original content)
- Platform* models are the source of truth for approval status

### Status Values
- **Comments**: `pending`, `approved`, `rejected`
- **Channels**: `pending`, `approved`, `rejected` (uses `status` field)
- **Videos**: boolean `is_approved` (true/false)

### API Pattern
All review actions use POST with JSON responses:
```
POST /api/reviews/{type}/{id}/approve
POST /api/reviews/{type}/{id}/reject
```

Response format:
```json
{
    "success": true,
    "message": "Comment approved successfully",
    "data": { /* updated item */ }
}
```

---

## View Hierarchy

```
/reviews                    → Review Dashboard (overview of all pending items)
├── /reviews/comments       → List pending comments (with search/filter)
│   └── /reviews/comments/{id} → Single comment detail view
├── /reviews/channels       → List pending channels
│   └── /reviews/channels/{id} → Single channel detail view
└── /reviews/videos         → List pending videos
    └── /reviews/videos/{id} → Single video detail view
```

---

## Component Usage

### Status Badge
```blade
@if($item->status === 'pending')
    <span class="badge bg-warning">Pending Review</span>
@elseif($item->status === 'approved')
    <span class="badge bg-success">Approved</span>
@else
    <span class="badge bg-danger">Rejected</span>
@endif
```

### Action Buttons (Detail View)
```blade
@if($item->status === 'pending')
    <button onclick="approveItem({{ $item->id }})">
        <i class="bi bi-check-circle"></i> Approve
    </button>
    <button onclick="rejectItem({{ $item->id }})">
        <i class="bi bi-x-circle"></i> Reject
    </button>
@endif
```

### JavaScript Pattern
```javascript
function approveItem(id) {
    Swal.fire({
        title: 'Approve Item?',
        text: 'This action cannot be undone.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Approve'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/api/reviews/items/${id}/approve`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success', data.message, 'success');
                    // Reload or update UI
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        }
    });
}
```

---

## Controller Methods Template

### Web Controller
```php
// List view
public function pendingComments(Request $request)
{
    // Check auth
    // Get pending comments with relationships
    // Apply search/filter
    // Apply pagination
    // Return view
}

// Detail view
public function commentDetail($id)
{
    // Check auth
    // Get comment with video and user relationships
    // Get video context (for preview)
    // Return view
}
```

### API Controller
```php
// Approval action
public function approveComment($id)
{
    // Validate input
    // Find comment
    // Update status to 'approved'
    // Sync with Firebase if needed
    // Return JSON response
}

// Rejection action
public function rejectComment($id, Request $request)
{
    // Validate input
    // Find comment
    // Update status to 'rejected' with reason
    // Sync with Firebase if needed
    // Return JSON response
}
```

---

## Service Methods Template

```php
class ReviewService
{
    // Query methods
    public function getPendingComments($perPage = 15, $search = null)
    {
        return PlatformComment::pending()
            ->with('user', 'video')
            ->when($search, function($q) use ($search) {
                return $q->where('comment_text', 'like', "%$search%");
            })
            ->latest()
            ->paginate($perPage);
    }

    public function getPendingChannels($perPage = 15, $search = null)
    {
        return PlatformChannel::where('status', 'pending')
            ->with('owner')
            ->when($search, function($q) use ($search) {
                return $q->where('channel_name', 'like', "%$search%");
            })
            ->latest()
            ->paginate($perPage);
    }

    public function getPendingVideos($perPage = 15, $search = null)
    {
        return PlatformVideo::where('is_approved', false)
            ->with('channel')
            ->when($search, function($q) use ($search) {
                return $q->where('video_title', 'like', "%$search%");
            })
            ->latest('upload_time')
            ->paginate($perPage);
    }

    // Action methods
    public function approveComment($commentId)
    {
        $comment = PlatformComment::findOrFail($commentId);
        $comment->approve();
        return $comment;
    }

    public function rejectComment($commentId, $reason)
    {
        $comment = PlatformComment::findOrFail($commentId);
        $comment->reject($reason);
        return $comment;
    }
}
```

---

## Dashboard Stats Card

Add to dashboard to show pending review counts:

```blade
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-lg-6">
        <div class="stat-card-modern">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Pending Reviews</div>
                    <div class="stat-value">{{ $pendingCount }}</div>
                </div>
                <div class="stat-icon-wrapper warning">
                    <i class="bi bi-clipboard-check"></i>
                </div>
            </div>
        </div>
    </div>
</div>
```

---

## Sidebar Navigation Update

```blade
<!-- In Content Management or create Review section -->
<div class="nav-section">
    <div class="nav-section-title">Review & Moderation</div>
    <ul class="nav-menu">
        <li class="nav-item">
            <a href="{{ route('web.reviews.index') }}" class="nav-link {{ request()->is('reviews') ? 'active' : '' }}">
                <span class="nav-icon"><i class="bi bi-clipboard-check"></i></span>
                <span class="nav-text">Review Queue</span>
                @if($pendingCount > 0)
                    <span class="nav-badge">{{ $pendingCount }}</span>
                @endif
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('web.reviews.comments') }}" class="nav-link {{ request()->is('reviews/comments*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="bi bi-chat-left-text"></i></span>
                <span class="nav-text">Comments</span>
                @if($pendingComments > 0)
                    <span class="nav-badge">{{ $pendingComments }}</span>
                @endif
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('web.reviews.channels') }}" class="nav-link {{ request()->is('reviews/channels*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="bi bi-play-circle"></i></span>
                <span class="nav-text">Channels</span>
                @if($pendingChannels > 0)
                    <span class="nav-badge">{{ $pendingChannels }}</span>
                @endif
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('web.reviews.videos') }}" class="nav-link {{ request()->is('reviews/videos*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="bi bi-film"></i></span>
                <span class="nav-text">Videos</span>
                @if($pendingVideos > 0)
                    <span class="nav-badge">{{ $pendingVideos }}</span>
                @endif
            </a>
        </li>
    </ul>
</div>
```

---

## Implementation Checklist

- [ ] Create database migration for platform_comments approval fields
- [ ] Update PlatformComment model with approval methods
- [ ] Create ReviewService class
- [ ] Create Web ReviewController
- [ ] Create API ReviewController
- [ ] Create review views (7 templates)
- [ ] Update routes/web.php with review routes
- [ ] Update routes/api.php with review API routes
- [ ] Update sidebar.blade.php with review navigation
- [ ] Test all approval/rejection flows
- [ ] Add approval status checks to model relationships
- [ ] Test search/filter functionality
- [ ] Test pagination
- [ ] Verify Firebase sync if needed

---

## Testing Commands

```bash
# Create migration
php artisan make:migration add_approval_status_to_platform_comments

# Run migrations
php artisan migrate

# Clear cache
php artisan cache:clear
php artisan config:clear

# View logs
php artisan pail

# Run tests
php artisan test
```

