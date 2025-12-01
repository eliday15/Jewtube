# Notification System - Quick Start Guide

## Overview
This guide provides a step-by-step implementation checklist for adding the notification system to JewTubePanel.

**Related Documentation:**
- `NOTIFICATION_UI_ANALYSIS.md` - Comprehensive frontend analysis
- `NOTIFICATION_UI_TEMPLATES.md` - HTML templates and examples

---

## Implementation Checklist

### Phase 1: Frontend UI (Can be done first)

#### Step 1: Update Header Layout
**File:** `/resources/views/platform/layouts/app.blade.php`

**Location:** Lines 116-118 (Replace notification bell button)

**Action:** Replace this:
```blade
<button class="p-2 hover:bg-gray-100 rounded-full">
    <i class="fas fa-bell text-gray-700"></i>
</button>
```

**With:**
```blade
<!-- Notification Bell with Dropdown -->
<div class="relative" id="notification-container">
    <button id="notification-bell"
            class="p-2 hover:bg-gray-100 rounded-full relative"
            onclick="toggleNotifications()">
        <i class="fas fa-bell text-gray-700"></i>
        <!-- Badge for unread count -->
        <span id="notification-badge"
              class="hidden absolute top-0 right-0 bg-red-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-semibold">
            0
        </span>
    </button>

    <!-- Dropdown Panel -->
    <div id="notification-dropdown"
         class="hidden absolute right-0 mt-2 w-96 bg-white rounded-lg shadow-lg border border-gray-200 z-50">
        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-semibold text-gray-800">Notifications</h3>
            <button id="mark-all-read"
                    class="text-sm text-blue-600 hover:text-blue-700 font-medium"
                    onclick="markAllAsRead()">
                Mark all as read
            </button>
        </div>

        <!-- Notification List -->
        <div id="notification-list" class="overflow-y-auto max-h-96">
            <div class="text-center py-8">
                <div class="inline-block bg-gray-100 rounded-full p-6 mb-4">
                    <i class="fas fa-bell-slash text-6xl text-gray-400"></i>
                </div>
                <p class="text-sm text-gray-500">Loading notifications...</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-gray-200 px-4 py-3 bg-gray-50 rounded-b-lg">
            <a href="{{ route('platform.notifications') }}"
               class="text-sm text-blue-600 hover:text-blue-700 font-medium flex items-center justify-center">
                View all notifications
                <i class="fas fa-arrow-right ml-2 text-xs"></i>
            </a>
        </div>
    </div>
</div>
```

---

#### Step 2: Add JavaScript Functions
**File:** `/resources/views/platform/layouts/app.blade.php`

**Location:** Add before the closing `</body>` tag in `@stack('scripts')` section

**Code:**
```javascript
<script>
// ============================================================
// NOTIFICATION SYSTEM
// ============================================================

// Toggle notification dropdown
function toggleNotifications() {
    const dropdown = document.getElementById('notification-dropdown');
    dropdown.classList.toggle('hidden');

    if (!dropdown.classList.contains('hidden')) {
        loadNotifications();
    }
}

// Load notifications via AJAX
function loadNotifications() {
    const container = document.getElementById('notification-list');

    // Show loading state
    container.innerHTML = `
        <div class="py-8">
            <div class="flex items-center justify-center">
                <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-600"></div>
            </div>
            <p class="text-center text-sm text-gray-500 mt-3">Loading notifications...</p>
        </div>
    `;

    fetch('/api/notifications?limit=10', {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderNotifications(data.notifications);
            updateBadgeCount(data.unread_count);
        }
    })
    .catch(error => {
        console.error('Failed to load notifications:', error);
        container.innerHTML = `
            <div class="text-center py-8 px-4">
                <i class="fas fa-exclamation-triangle text-4xl text-red-500 mb-3"></i>
                <p class="text-sm text-gray-600">Failed to load notifications</p>
                <button onclick="loadNotifications()" class="mt-3 px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700">
                    Retry
                </button>
            </div>
        `;
    });
}

// Render notifications in dropdown
function renderNotifications(notifications) {
    const container = document.getElementById('notification-list');

    if (notifications.length === 0) {
        container.innerHTML = `
            <div class="text-center py-12">
                <div class="inline-block bg-gray-100 rounded-full p-6 mb-4">
                    <i class="fas fa-bell-slash text-6xl text-gray-400"></i>
                </div>
                <h3 class="text-sm font-semibold text-gray-700 mb-2">No notifications yet</h3>
                <p class="text-xs text-gray-500">We'll notify you when something new happens</p>
            </div>
        `;
        return;
    }

    container.innerHTML = notifications.map(notif => createNotificationHTML(notif)).join('');
}

// Create notification HTML
function createNotificationHTML(notification) {
    const isUnread = !notification.read;
    const bgClass = isUnread ? 'bg-blue-50' : '';
    const unreadDot = isUnread ? '<span class="w-2 h-2 bg-blue-600 rounded-full"></span>' : '';

    const iconMap = {
        'new_video': { icon: 'fa-video', color: 'bg-red-600' },
        'new_comment': { icon: 'fa-comment', color: 'bg-blue-500' },
        'new_subscriber': { icon: 'fa-user-plus', color: 'bg-green-500' },
        'video_like': { icon: 'fa-thumbs-up', color: 'bg-blue-500' },
        'comment_reply': { icon: 'fa-reply', color: 'bg-purple-500' }
    };

    const iconInfo = iconMap[notification.type] || { icon: 'fa-bell', color: 'bg-gray-500' };

    return `
        <div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer ${bgClass}"
             data-notification-id="${notification.id}"
             onclick="handleNotificationClick('${notification.id}')">
            <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                    <div class="relative">
                        <img src="${notification.actor.avatar}"
                             alt="${notification.actor.name}"
                             class="w-10 h-10 rounded-full"
                             onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(notification.actor.name)}'">
                        <div class="absolute -bottom-1 -right-1 ${iconInfo.color} rounded-full p-1">
                            <i class="fas ${iconInfo.icon} text-white text-xs"></i>
                        </div>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-900">
                        <span class="font-semibold">${notification.actor.name}</span>
                        ${notification.action}
                    </p>
                    ${notification.excerpt ? `<p class="text-sm text-gray-600 mt-1 line-clamp-2">${notification.excerpt}</p>` : ''}
                    <p class="text-xs text-gray-500 mt-1">
                        <i class="far fa-clock mr-1"></i>
                        ${notification.time_ago}
                    </p>
                </div>
                <div class="flex-shrink-0">${unreadDot}</div>
            </div>
        </div>
    `;
}

// Update badge count
function updateBadgeCount(count) {
    const badge = document.getElementById('notification-badge');

    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.classList.remove('hidden');
    } else {
        badge.classList.add('hidden');
    }
}

// Handle notification click
function handleNotificationClick(notificationId) {
    markAsRead(notificationId);

    fetch(`/api/notifications/${notificationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.url) {
                window.location.href = data.url;
            }
        });
}

// Mark notification as read
function markAsRead(notificationId) {
    fetch(`/api/notifications/${notificationId}/read`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notifElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (notifElement) {
                notifElement.classList.remove('bg-blue-50');
                notifElement.querySelector('.flex-shrink-0:last-child').innerHTML = '';
            }
            updateBadgeCount(data.unread_count);
        }
    });
}

// Mark all as read
function markAllAsRead() {
    fetch('/api/notifications/mark-all-read', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadNotifications();
        }
    });
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const container = document.getElementById('notification-container');
    const dropdown = document.getElementById('notification-dropdown');

    if (container && !container.contains(event.target) && dropdown && !dropdown.classList.contains('hidden')) {
        dropdown.classList.add('hidden');
    }
});

// Polling for new notifications
let notificationInterval;

function startNotificationPolling() {
    fetchUnreadCount(); // Initial fetch

    notificationInterval = setInterval(() => {
        if (document.visibilityState === 'visible') {
            fetchUnreadCount();
        }
    }, 30000); // Poll every 30 seconds
}

function fetchUnreadCount() {
    fetch('/api/notifications/unread-count', {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateBadgeCount(data.count);
        }
    })
    .catch(error => console.error('Failed to fetch unread count:', error));
}

// Initialize on page load
@auth('platform')
    document.addEventListener('DOMContentLoaded', function() {
        startNotificationPolling();
    });
@endauth
</script>
```

---

#### Step 3: Add CSS Styles
**File:** `/resources/views/platform/layouts/app.blade.php`

**Location:** Add in `<style>` section (after existing styles)

**Code:**
```css
/* Notification System Styles */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.notification-item {
    transition: background-color 0.15s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

#notification-dropdown:not(.hidden) {
    animation: slideDown 0.2s ease-out;
}

#notification-list::-webkit-scrollbar {
    width: 6px;
}

#notification-list::-webkit-scrollbar-thumb {
    background: #cbd5e0;
    border-radius: 3px;
}

#notification-list::-webkit-scrollbar-thumb:hover {
    background: #a0aec0;
}
```

---

### Phase 2: Backend Implementation

#### Step 4: Create Notification Controller
**File:** `/app/Http/Controllers/Platform/NotificationController.php`

```php
<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;

class NotificationController extends Controller
{
    /**
     * Get user's notifications
     */
    public function index(Request $request)
    {
        $user = auth('platform')->user();
        $limit = $request->input('limit', 10);

        // TODO: Fetch from Firestore
        // For now, return mock data for testing
        $notifications = [
            [
                'id' => 'notif_1',
                'type' => 'new_video',
                'actor' => [
                    'name' => 'Torah Insights Channel',
                    'avatar' => 'https://ui-avatars.com/api/?name=Torah+Insights'
                ],
                'action' => 'uploaded a new video',
                'excerpt' => 'Understanding Shabbat: Complete Guide',
                'url' => '/watch/sample_video',
                'read' => false,
                'created_at' => Carbon::now()->subHours(2)->toIso8601String(),
                'time_ago' => '2 hours ago'
            ],
            [
                'id' => 'notif_2',
                'type' => 'new_comment',
                'actor' => [
                    'name' => 'David Cohen',
                    'avatar' => 'https://ui-avatars.com/api/?name=David+Cohen'
                ],
                'action' => 'commented on your video',
                'excerpt' => 'Great explanation! This helped me understand.',
                'url' => '/watch/sample_video#comment_123',
                'read' => false,
                'created_at' => Carbon::now()->subHours(5)->toIso8601String(),
                'time_ago' => '5 hours ago'
            ]
        ];

        $unreadCount = collect($notifications)->where('read', false)->count();

        return response()->json([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    /**
     * Get unread notification count
     */
    public function unreadCount()
    {
        // TODO: Get from Firestore
        return response()->json([
            'success' => true,
            'count' => 2
        ]);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($id)
    {
        // TODO: Update in Firestore
        return response()->json([
            'success' => true,
            'unread_count' => 1
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        // TODO: Update all in Firestore
        return response()->json([
            'success' => true
        ]);
    }

    /**
     * Get single notification
     */
    public function show($id)
    {
        // TODO: Fetch from Firestore
        return response()->json([
            'success' => true,
            'url' => '/watch/sample_video'
        ]);
    }

    /**
     * Full page view of notifications
     */
    public function page()
    {
        return view('platform.notifications');
    }
}
```

---

#### Step 5: Add Routes
**File:** `/routes/web.php`

**Location:** Inside the `platform` middleware group

```php
Route::middleware('auth:platform')->group(function () {
    // Notification routes
    Route::get('/api/notifications', [Platform\NotificationController::class, 'index'])
        ->name('api.notifications.index');

    Route::get('/api/notifications/unread-count', [Platform\NotificationController::class, 'unreadCount'])
        ->name('api.notifications.unread-count');

    Route::post('/api/notifications/{id}/read', [Platform\NotificationController::class, 'markAsRead'])
        ->name('api.notifications.mark-read');

    Route::post('/api/notifications/mark-all-read', [Platform\NotificationController::class, 'markAllAsRead'])
        ->name('api.notifications.mark-all-read');

    Route::get('/api/notifications/{id}', [Platform\NotificationController::class, 'show'])
        ->name('api.notifications.show');

    Route::get('/notifications', [Platform\NotificationController::class, 'page'])
        ->name('platform.notifications');
});
```

---

#### Step 6: Create Notifications Page View
**File:** `/resources/views/platform/notifications.blade.php`

```blade
@extends('platform.layouts.app')

@section('title', 'Notifications - JewTube')

@section('content')
<div class="max-w-4xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-6">Notifications</h1>

    <div id="all-notifications" class="bg-white rounded-lg shadow">
        <!-- Notifications will be loaded here -->
        <div class="text-center py-12">
            <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-600 mx-auto"></div>
            <p class="text-gray-500 mt-3">Loading...</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Load all notifications on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadAllNotifications();
    });

    function loadAllNotifications() {
        fetch('/api/notifications?limit=50')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderAllNotifications(data.notifications);
                }
            });
    }

    function renderAllNotifications(notifications) {
        const container = document.getElementById('all-notifications');

        if (notifications.length === 0) {
            container.innerHTML = `
                <div class="text-center py-12">
                    <i class="fas fa-bell-slash text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No notifications</p>
                </div>
            `;
            return;
        }

        container.innerHTML = notifications.map(notif => createNotificationHTML(notif)).join('');
    }
</script>
@endpush
```

---

### Phase 3: Testing

#### Step 7: Test Frontend (Without Backend)

1. **Start servers:**
   ```bash
   php artisan serve --port=8081
   npm run dev
   ```

2. **Visit:** `http://localhost:8081`

3. **Test:**
   - Click bell icon → Dropdown should open
   - Click outside → Dropdown should close
   - Check console for API errors (expected at this stage)

---

#### Step 8: Test with Mock Backend

1. **Add controller to imports:**
   ```bash
   # In routes/web.php, add at top:
   use App\Http\Controllers\Platform\NotificationController;
   ```

2. **Create controller:**
   ```bash
   php artisan make:controller Platform/NotificationController
   ```

3. **Paste controller code** from Step 4

4. **Test:**
   - Click bell → Should see mock notifications
   - Badge should show "2"
   - Click notification → Should navigate
   - Click "Mark all as read" → Should reload

---

### Phase 4: Firestore Integration

#### Step 9: Create Firestore Collections

**Collection structure:**
```
notifications/
  ├── {userId}/
      ├── notifications/
          ├── {notificationId}
              ├── type: "new_video"
              ├── actorId: "channel_123"
              ├── actorName: "Channel Name"
              ├── actorAvatar: "https://..."
              ├── action: "uploaded a new video"
              ├── excerpt: "Video Title"
              ├── url: "/watch/video_id"
              ├── read: false
              ├── createdAt: Timestamp
```

---

#### Step 10: Implement Firestore Queries

Update `NotificationController.php`:

```php
public function index(Request $request)
{
    $user = auth('platform')->user();
    $limit = $request->input('limit', 10);

    $firestore = app('firebase.firestore')->database();

    $notifications = $firestore
        ->collection('notifications')
        ->document($user->id)
        ->collection('notifications')
        ->orderBy('createdAt', 'DESC')
        ->limit($limit)
        ->documents();

    $notificationData = [];

    foreach ($notifications as $notification) {
        if ($notification->exists()) {
            $data = $notification->data();
            $notificationData[] = [
                'id' => $notification->id(),
                'type' => $data['type'] ?? '',
                'actor' => [
                    'name' => $data['actorName'] ?? 'Unknown',
                    'avatar' => $data['actorAvatar'] ?? ''
                ],
                'action' => $data['action'] ?? '',
                'excerpt' => $data['excerpt'] ?? null,
                'url' => $data['url'] ?? '#',
                'read' => $data['read'] ?? false,
                'created_at' => $data['createdAt']->get()->toDateTime()->toIso8601String(),
                'time_ago' => Carbon::parse($data['createdAt']->get()->toDateTime())->diffForHumans()
            ];
        }
    }

    $unreadCount = collect($notificationData)->where('read', false)->count();

    return response()->json([
        'success' => true,
        'notifications' => $notificationData,
        'unread_count' => $unreadCount
    ]);
}
```

---

### Phase 5: Notification Triggers

#### Step 11: Create Notifications on Events

**Example: New Video Upload**

In `UploadController.php` (after video is saved):

```php
use App\Services\NotificationService;

public function store(Request $request)
{
    // ... existing video upload logic ...

    // Create notifications for subscribers
    $notificationService = new NotificationService();
    $notificationService->notifySubscribers($channel->id, [
        'type' => 'new_video',
        'videoId' => $video->id,
        'videoTitle' => $video->getTitle(),
        'channelName' => $channel->getChannelName(),
        'channelAvatar' => $channel->getChannelThumbnail()
    ]);

    return response()->json(['success' => true]);
}
```

---

## Testing Checklist

- [ ] Bell icon visible in header
- [ ] Clicking bell opens dropdown
- [ ] Clicking outside closes dropdown
- [ ] Badge shows correct count
- [ ] Badge hidden when count is 0
- [ ] Notifications load correctly
- [ ] "Mark as read" works
- [ ] "Mark all as read" works
- [ ] Notification click navigates to correct URL
- [ ] Polling updates badge every 30 seconds
- [ ] Mobile responsive design works

---

## Troubleshooting

### Dropdown doesn't close on outside click
**Fix:** Check that `notification-container` ID is correct

### CSRF token error
**Fix:** Ensure `<meta name="csrf-token">` exists in `<head>`

### Notifications not loading
**Fix:** Check browser console for errors, verify route names match

### Badge not updating
**Fix:** Check `updateBadgeCount()` function logic

---

## Next Steps

1. Implement Firestore integration
2. Add notification creation triggers
3. Create notification settings page
4. Add notification grouping
5. Implement push notifications (optional)

---

**Quick Start Version:** 1.0
**Last Updated:** 2025-10-05
