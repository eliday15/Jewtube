# Notification UI Templates & Visual Examples

## Overview
This document provides ready-to-use HTML templates for different notification types in the JewTubePanel platform.

---

## Notification Type Templates

### 1. New Video Upload Notification

**Template:**
```html
<div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer bg-blue-50"
     data-notification-id="{{ notification.id }}"
     onclick="handleNotificationClick('{{ notification.id }}')">
    <div class="flex items-start space-x-3">
        <!-- Channel Avatar -->
        <div class="flex-shrink-0">
            <div class="relative">
                <img src="{{ channel.avatar }}"
                     alt="{{ channel.name }}"
                     class="w-10 h-10 rounded-full">
                <!-- Video icon overlay -->
                <div class="absolute -bottom-1 -right-1 bg-red-600 rounded-full p-1">
                    <i class="fas fa-video text-white text-xs"></i>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-900">
                <span class="font-semibold">{{ channel.name }}</span>
                uploaded a new video
            </p>
            <p class="text-sm text-gray-700 font-medium mt-1 truncate">
                {{ video.title }}
            </p>
            <p class="text-xs text-gray-500 mt-1 flex items-center">
                <i class="far fa-clock mr-1"></i>
                {{ time_ago }}
            </p>
        </div>

        <!-- Unread indicator -->
        <div class="flex-shrink-0">
            <span class="w-2 h-2 bg-blue-600 rounded-full unread-dot"></span>
        </div>
    </div>
</div>
```

**Example rendered:**
```
┌────────────────────────────────────────────────────────┐
│  🎬  Torah Channel uploaded a new video              • │
│      "Understanding Passover: Complete Guide"          │
│      ⏰ 2 hours ago                                    │
└────────────────────────────────────────────────────────┘
```

---

### 2. New Comment Notification

**Template:**
```html
<div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer bg-blue-50"
     data-notification-id="{{ notification.id }}"
     onclick="handleNotificationClick('{{ notification.id }}')">
    <div class="flex items-start space-x-3">
        <!-- Commenter Avatar -->
        <div class="flex-shrink-0">
            <div class="relative">
                <img src="{{ user.avatar }}"
                     alt="{{ user.name }}"
                     class="w-10 h-10 rounded-full">
                <!-- Comment icon overlay -->
                <div class="absolute -bottom-1 -right-1 bg-blue-500 rounded-full p-1">
                    <i class="fas fa-comment text-white text-xs"></i>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-900">
                <span class="font-semibold">{{ user.name }}</span>
                commented on your video
            </p>
            <p class="text-sm text-gray-600 mt-1 line-clamp-2 italic">
                "{{ comment.excerpt }}"
            </p>
            <p class="text-xs text-gray-500 mt-1 flex items-center">
                <i class="far fa-clock mr-1"></i>
                {{ time_ago }}
            </p>
        </div>

        <!-- Unread indicator -->
        <div class="flex-shrink-0">
            <span class="w-2 h-2 bg-blue-600 rounded-full unread-dot"></span>
        </div>
    </div>
</div>
```

**Example rendered:**
```
┌────────────────────────────────────────────────────────┐
│  💬  David Cohen commented on your video             • │
│      "Great explanation! This helped me understand..." │
│      ⏰ 5 minutes ago                                  │
└────────────────────────────────────────────────────────┘
```

---

### 3. New Subscriber Notification

**Template:**
```html
<div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer bg-blue-50"
     data-notification-id="{{ notification.id }}"
     onclick="handleNotificationClick('{{ notification.id }}')">
    <div class="flex items-start space-x-3">
        <!-- Subscriber Avatar -->
        <div class="flex-shrink-0">
            <div class="relative">
                <img src="{{ user.avatar }}"
                     alt="{{ user.name }}"
                     class="w-10 h-10 rounded-full">
                <!-- User plus icon overlay -->
                <div class="absolute -bottom-1 -right-1 bg-green-500 rounded-full p-1">
                    <i class="fas fa-user-plus text-white text-xs"></i>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-900">
                <span class="font-semibold">{{ user.name }}</span>
                subscribed to your channel
            </p>
            <p class="text-xs text-gray-500 mt-1 flex items-center">
                <i class="far fa-clock mr-1"></i>
                {{ time_ago }}
            </p>
        </div>

        <!-- Unread indicator -->
        <div class="flex-shrink-0">
            <span class="w-2 h-2 bg-blue-600 rounded-full unread-dot"></span>
        </div>
    </div>
</div>
```

**Example rendered:**
```
┌────────────────────────────────────────────────────────┐
│  ➕  Rachel Goldstein subscribed to your channel     • │
│      ⏰ 1 day ago                                      │
└────────────────────────────────────────────────────────┘
```

---

### 4. Video Like Notification

**Template:**
```html
<div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer bg-blue-50"
     data-notification-id="{{ notification.id }}"
     onclick="handleNotificationClick('{{ notification.id }}')">
    <div class="flex items-start space-x-3">
        <!-- User Avatar -->
        <div class="flex-shrink-0">
            <div class="relative">
                <img src="{{ user.avatar }}"
                     alt="{{ user.name }}"
                     class="w-10 h-10 rounded-full">
                <!-- Thumbs up icon overlay -->
                <div class="absolute -bottom-1 -right-1 bg-blue-500 rounded-full p-1">
                    <i class="fas fa-thumbs-up text-white text-xs"></i>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-900">
                <span class="font-semibold">{{ user.name }}</span>
                liked your video
            </p>
            <p class="text-sm text-gray-700 mt-1 truncate">
                {{ video.title }}
            </p>
            <p class="text-xs text-gray-500 mt-1 flex items-center">
                <i class="far fa-clock mr-1"></i>
                {{ time_ago }}
            </p>
        </div>

        <!-- Unread indicator -->
        <div class="flex-shrink-0">
            <span class="w-2 h-2 bg-blue-600 rounded-full unread-dot"></span>
        </div>
    </div>
</div>
```

---

### 5. Comment Reply Notification

**Template:**
```html
<div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer bg-blue-50"
     data-notification-id="{{ notification.id }}"
     onclick="handleNotificationClick('{{ notification.id }}')">
    <div class="flex items-start space-x-3">
        <!-- Replier Avatar -->
        <div class="flex-shrink-0">
            <div class="relative">
                <img src="{{ user.avatar }}"
                     alt="{{ user.name }}"
                     class="w-10 h-10 rounded-full">
                <!-- Reply icon overlay -->
                <div class="absolute -bottom-1 -right-1 bg-purple-500 rounded-full p-1">
                    <i class="fas fa-reply text-white text-xs"></i>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-900">
                <span class="font-semibold">{{ user.name }}</span>
                replied to your comment
            </p>
            <p class="text-sm text-gray-600 mt-1 line-clamp-2 italic">
                "{{ reply.excerpt }}"
            </p>
            <p class="text-xs text-gray-500 mt-1 flex items-center">
                <i class="far fa-clock mr-1"></i>
                {{ time_ago }}
            </p>
        </div>

        <!-- Unread indicator -->
        <div class="flex-shrink-0">
            <span class="w-2 h-2 bg-blue-600 rounded-full unread-dot"></span>
        </div>
    </div>
</div>
```

---

### 6. Channel Verification Notification

**Template:**
```html
<div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer"
     data-notification-id="{{ notification.id }}"
     onclick="handleNotificationClick('{{ notification.id }}')">
    <div class="flex items-start space-x-3">
        <!-- JewTube Logo -->
        <div class="flex-shrink-0">
            <div class="bg-red-600 rounded-full p-2">
                <i class="fas fa-check-circle text-white"></i>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-900 font-semibold">
                Your channel has been verified! ✓
            </p>
            <p class="text-sm text-gray-600 mt-1">
                You can now access premium features and display the verification badge.
            </p>
            <p class="text-xs text-gray-500 mt-1 flex items-center">
                <i class="far fa-clock mr-1"></i>
                {{ time_ago }}
            </p>
        </div>
    </div>
</div>
```

---

### 7. Multiple Likes (Grouped) Notification

**Template:**
```html
<div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer bg-blue-50"
     data-notification-id="{{ notification.id }}"
     onclick="handleNotificationClick('{{ notification.id }}')">
    <div class="flex items-start space-x-3">
        <!-- Stacked Avatars -->
        <div class="flex-shrink-0">
            <div class="relative w-10 h-10">
                <img src="{{ users[0].avatar }}"
                     alt=""
                     class="absolute w-7 h-7 rounded-full border-2 border-white top-0 left-0 z-10">
                <img src="{{ users[1].avatar }}"
                     alt=""
                     class="absolute w-7 h-7 rounded-full border-2 border-white bottom-0 right-0">
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <p class="text-sm text-gray-900">
                <span class="font-semibold">{{ users[0].name }}</span>
                and
                <span class="font-semibold">{{ count - 1 }} others</span>
                liked your video
            </p>
            <p class="text-sm text-gray-700 mt-1 truncate">
                {{ video.title }}
            </p>
            <p class="text-xs text-gray-500 mt-1 flex items-center">
                <i class="far fa-clock mr-1"></i>
                {{ time_ago }}
            </p>
        </div>

        <!-- Unread indicator -->
        <div class="flex-shrink-0">
            <span class="w-2 h-2 bg-blue-600 rounded-full unread-dot"></span>
        </div>
    </div>
</div>
```

---

## JavaScript Helper Function

### Create Notification HTML Dynamically

```javascript
function createNotificationHTML(notification) {
    const isUnread = !notification.read;
    const bgClass = isUnread ? 'bg-blue-50' : '';
    const unreadDot = isUnread ? '<span class="w-2 h-2 bg-blue-600 rounded-full unread-dot"></span>' : '';

    // Icon mapping
    const iconMap = {
        'new_video': { icon: 'fa-video', color: 'bg-red-600' },
        'new_comment': { icon: 'fa-comment', color: 'bg-blue-500' },
        'new_subscriber': { icon: 'fa-user-plus', color: 'bg-green-500' },
        'video_like': { icon: 'fa-thumbs-up', color: 'bg-blue-500' },
        'comment_reply': { icon: 'fa-reply', color: 'bg-purple-500' },
        'channel_verified': { icon: 'fa-check-circle', color: 'bg-red-600' }
    };

    const iconInfo = iconMap[notification.type] || { icon: 'fa-bell', color: 'bg-gray-500' };

    return `
        <div class="notification-item px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer ${bgClass}"
             data-notification-id="${notification.id}"
             onclick="handleNotificationClick('${notification.id}')">
            <div class="flex items-start space-x-3">
                <!-- Avatar/Icon -->
                <div class="flex-shrink-0">
                    <div class="relative">
                        <img src="${notification.actor.avatar}"
                             alt="${notification.actor.name}"
                             class="w-10 h-10 rounded-full"
                             onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(notification.actor.name)}'">
                        <!-- Icon overlay -->
                        <div class="absolute -bottom-1 -right-1 ${iconInfo.color} rounded-full p-1">
                            <i class="fas ${iconInfo.icon} text-white text-xs"></i>
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-900">
                        <span class="font-semibold">${notification.actor.name}</span>
                        ${notification.action}
                    </p>
                    ${notification.excerpt ? `
                        <p class="text-sm text-gray-600 mt-1 line-clamp-2">
                            ${notification.excerpt}
                        </p>
                    ` : ''}
                    <p class="text-xs text-gray-500 mt-1 flex items-center">
                        <i class="far fa-clock mr-1"></i>
                        ${notification.time_ago}
                    </p>
                </div>

                <!-- Unread indicator -->
                <div class="flex-shrink-0">
                    ${unreadDot}
                </div>
            </div>
        </div>
    `;
}
```

---

## Empty State Template

```html
<div class="text-center py-12">
    <div class="inline-block bg-gray-100 rounded-full p-6 mb-4">
        <i class="fas fa-bell-slash text-6xl text-gray-400"></i>
    </div>
    <h3 class="text-lg font-semibold text-gray-700 mb-2">No notifications yet</h3>
    <p class="text-sm text-gray-500">We'll notify you when something new happens</p>
</div>
```

---

## Loading State Template

```html
<div class="py-8">
    <div class="flex items-center justify-center">
        <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-600"></div>
    </div>
    <p class="text-center text-sm text-gray-500 mt-3">Loading notifications...</p>
</div>
```

---

## Error State Template

```html
<div class="text-center py-12 px-4">
    <div class="inline-block bg-red-100 rounded-full p-6 mb-4">
        <i class="fas fa-exclamation-triangle text-6xl text-red-500"></i>
    </div>
    <h3 class="text-lg font-semibold text-gray-700 mb-2">Failed to load notifications</h3>
    <p class="text-sm text-gray-500 mb-4">Something went wrong. Please try again.</p>
    <button onclick="loadNotifications()"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
        Retry
    </button>
</div>
```

---

## Complete Dropdown Structure with All States

```html
<div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-96 bg-white rounded-lg shadow-lg border border-gray-200 z-50">
    <!-- Header -->
    <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 bg-gray-50">
        <h3 class="text-lg font-semibold text-gray-800">Notifications</h3>
        <button id="mark-all-read"
                class="text-sm text-blue-600 hover:text-blue-700 font-medium transition-colors"
                onclick="markAllAsRead()">
            Mark all as read
        </button>
    </div>

    <!-- Notification List -->
    <div id="notification-list" class="overflow-y-auto max-h-96">
        <!-- Dynamic content will be inserted here -->
        <!-- Default: Loading state -->
        <div id="loading-state" class="py-8">
            <div class="flex items-center justify-center">
                <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-600"></div>
            </div>
            <p class="text-center text-sm text-gray-500 mt-3">Loading notifications...</p>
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
```

---

## Notification Badge Variants

### Basic Badge
```html
<span id="notification-badge"
      class="absolute top-0 right-0 bg-red-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-semibold">
    5
</span>
```

### Badge with 99+ Support
```html
<span id="notification-badge"
      class="absolute top-0 right-0 bg-red-600 text-white text-xs rounded-full min-w-5 h-5 px-1 flex items-center justify-center font-semibold">
    99+
</span>
```

### Animated Badge (Pulse)
```html
<span id="notification-badge"
      class="absolute top-0 right-0 bg-red-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-semibold animate-pulse">
    3
</span>
```

---

## Notification Settings Button (Optional)

```html
<!-- Add to dropdown header -->
<div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 bg-gray-50">
    <h3 class="text-lg font-semibold text-gray-800">Notifications</h3>
    <div class="flex items-center space-x-2">
        <button id="notification-settings"
                class="p-2 hover:bg-gray-200 rounded-full transition-colors"
                onclick="window.location.href='/settings/notifications'"
                title="Notification Settings">
            <i class="fas fa-cog text-gray-600"></i>
        </button>
        <button id="mark-all-read"
                class="text-sm text-blue-600 hover:text-blue-700 font-medium">
            Mark all as read
        </button>
    </div>
</div>
```

---

## CSS Utilities

```css
/* Line clamp for notification excerpts */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Notification item transition */
.notification-item {
    transition: background-color 0.15s ease;
}

/* Unread dot animation */
@keyframes pulse-dot {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.unread-dot {
    animation: pulse-dot 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

/* Badge pulse animation */
@keyframes pulse-badge {
    0%, 100% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.9;
        transform: scale(1.05);
    }
}

.animate-pulse-badge {
    animation: pulse-badge 2s ease-in-out infinite;
}
```

---

## Sample API Response for Reference

```json
{
    "success": true,
    "notifications": [
        {
            "id": "notif_1",
            "type": "new_video",
            "actor": {
                "name": "Torah Insights Channel",
                "avatar": "https://example.com/avatar1.jpg"
            },
            "action": "uploaded a new video",
            "excerpt": "Understanding Shabbat: Complete Guide",
            "url": "/watch/video_xyz",
            "read": false,
            "created_at": "2025-10-05T08:30:00Z",
            "time_ago": "2 hours ago"
        },
        {
            "id": "notif_2",
            "type": "new_comment",
            "actor": {
                "name": "David Cohen",
                "avatar": "https://example.com/avatar2.jpg"
            },
            "action": "commented on your video",
            "excerpt": "Great explanation! This really helped me understand the concept better.",
            "url": "/watch/video_abc#comment_123",
            "read": false,
            "created_at": "2025-10-05T07:15:00Z",
            "time_ago": "3 hours ago"
        },
        {
            "id": "notif_3",
            "type": "new_subscriber",
            "actor": {
                "name": "Rachel Goldstein",
                "avatar": "https://example.com/avatar3.jpg"
            },
            "action": "subscribed to your channel",
            "excerpt": null,
            "url": "/profile/user_456",
            "read": true,
            "created_at": "2025-10-04T14:20:00Z",
            "time_ago": "1 day ago"
        }
    ],
    "unread_count": 12,
    "total_count": 45
}
```

---

**Document Version:** 1.0
**Created:** 2025-10-05
**Last Updated:** 2025-10-05
