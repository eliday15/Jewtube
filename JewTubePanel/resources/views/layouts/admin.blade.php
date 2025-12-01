<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Dashboard') - JewTube Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Vite Assets -->
    @vite(['resources/css/admin-dashboard.css', 'resources/css/app.css'])
    
    @stack('styles')
</head>

<body>
    <div class="admin-wrapper">
        @include('web.includes.sidebar')
        
        <!-- Main Content -->
        <main class="main-content">
            @include('web.includes.topbar')
            
            <!-- Content Area -->
            <div class="content-area">
                @yield('content')
            </div>
        </main>
    </div>

    <!-- Success/Error Toasts -->
    @if (session('success'))
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div class="toast show align-items-center text-white bg-success border-0">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi bi-check-circle me-2"></i>
                        {{ session('success') }}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div class="toast show align-items-center text-white bg-danger border-0">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi bi-x-circle me-2"></i>
                        {{ session('error') }}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
    @endif

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide toasts after 5 seconds
        setTimeout(function() {
            document.querySelectorAll('.toast').forEach(function(toast) {
                const bsToast = new bootstrap.Toast(toast);
                bsToast.hide();
            });
        }, 5000);
    </script>

    <!-- Notification System JavaScript -->
    <script>
        let notificationPolling = null;

        // Toggle notification dropdown
        function toggleNotifications() {
            const dropdown = document.getElementById('notification-dropdown');
            const isHidden = dropdown.style.display === 'none';

            if (isHidden) {
                dropdown.style.display = 'block';
                loadNotifications();
            } else {
                dropdown.style.display = 'none';
            }
        }

        // Load notifications from API
        function loadNotifications() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]');

            fetch('{{ route("web.notifications.api") }}', {
                headers: {
                    'X-CSRF-TOKEN': csrfToken ? csrfToken.content : '',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderNotifications(data.notifications);
                }
            })
            .catch(error => {
                console.error('Error loading notifications:', error);
                document.getElementById('notifications-loading').style.display = 'none';
                document.getElementById('notifications-list').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-exclamation-circle display-4 text-danger"></i>
                        <p class="text-muted mt-2 mb-0">Failed to load notifications</p>
                        <button onclick="loadNotifications()" class="btn btn-sm btn-primary mt-2">
                            Retry
                        </button>
                    </div>
                `;
            });
        }

        // Render notifications
        function renderNotifications(notifications) {
            const loading = document.getElementById('notifications-loading');
            const empty = document.getElementById('notifications-empty');
            const list = document.getElementById('notifications-list');

            loading.style.display = 'none';

            if (notifications.length === 0) {
                empty.style.display = 'block';
                return;
            }

            empty.style.display = 'none';

            // Clear existing notifications except loading/empty states
            const existingNotifications = list.querySelectorAll('.notification-item');
            existingNotifications.forEach(item => item.remove());

            // Render each notification
            notifications.forEach(notification => {
                const html = createNotificationHTML(notification);
                loading.insertAdjacentHTML('beforebegin', html);
            });
        }

        // Create notification HTML
        function createNotificationHTML(notification) {
            const unreadClass = notification.read ? '' : 'bg-light';
            const unreadIndicator = notification.read ? '' : '<div class="badge bg-primary rounded-circle" style="width: 8px; height: 8px;"></div>';

            let icon = 'bi-chat-dots';
            let iconColor = 'text-primary';

            if (notification.type === 'comment_approved') {
                icon = 'bi-check-circle';
                iconColor = 'text-success';
            }

            return `
                <div class="notification-item p-3 border-bottom ${unreadClass}"
                     style="cursor: pointer;"
                     data-notification-id="${notification.id}"
                     onclick="handleNotificationClick('${notification.id}', '${notification.video_id || ''}', ${notification.read})">
                    <div class="d-flex align-items-start">
                        <div class="flex-shrink-0 me-3">
                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="bi ${icon} ${iconColor}"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <p class="mb-1">${notification.message}</p>
                            ${notification.video_title ? `<p class="text-muted mb-1" style="font-size: 0.875rem;">${notification.video_title}</p>` : ''}
                            <p class="text-muted mb-0" style="font-size: 0.75rem;">${notification.time_ago}</p>
                        </div>
                        ${unreadIndicator}
                    </div>
                </div>
            `;
        }

        // Handle notification click
        function handleNotificationClick(notificationId, videoId, isRead) {
            // Mark as read if not already
            if (!isRead) {
                markAsRead(notificationId);
            }

            // Close dropdown
            document.getElementById('notification-dropdown').style.display = 'none';

            // Navigate to video if available
            if (videoId) {
                window.location.href = `/watch/${videoId}`;
            }
        }

        // Mark single notification as read - Optimistic UI
        function markAsRead(notificationId) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]');

            // Optimistic update
            const notificationElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (notificationElement && notificationElement.classList.contains('bg-light')) {
                notificationElement.classList.remove('bg-light');

                // Update badge count optimistically
                const badge = document.getElementById('notification-badge');
                if (badge && badge.style.display !== 'none') {
                    const currentCount = parseInt(badge.textContent) || 0;
                    if (currentCount > 1) {
                        badge.textContent = currentCount - 1;
                    } else {
                        badge.style.display = 'none';
                    }
                }
            }

            // Process in background
            fetch(`/notifications/api/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken ? csrfToken.content : '',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success && notificationElement) {
                    // Rollback on error
                    notificationElement.classList.add('bg-light');
                    updateUnreadCount();
                }
            })
            .catch(error => {
                console.error('Mark as read error:', error);
                if (notificationElement) {
                    notificationElement.classList.add('bg-light');
                    updateUnreadCount();
                }
            });
        }

        // Mark all notifications as read - Optimistic UI
        function markAllAsRead() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]');

            // Optimistic update
            const unreadNotifications = document.querySelectorAll('.bg-light[data-notification-id]');
            unreadNotifications.forEach(notification => {
                notification.classList.remove('bg-light');
            });

            // Hide badge immediately
            const badge = document.getElementById('notification-badge');
            if (badge) {
                badge.style.display = 'none';
            }

            // Process in background
            fetch('{{ route("web.notifications.markall") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken ? csrfToken.content : '',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    // Rollback on error
                    unreadNotifications.forEach(notification => {
                        notification.classList.add('bg-light');
                    });
                    updateUnreadCount();
                }
            })
            .catch(error => {
                console.error('Mark all as read error:', error);
                // Rollback
                unreadNotifications.forEach(notification => {
                    notification.classList.add('bg-light');
                });
                updateUnreadCount();
            });
        }

        // Update unread count badge
        function updateUnreadCount() {
            fetch('{{ route("web.notifications.unread") }}', {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById('notification-badge');
                    if (data.count > 0) {
                        badge.textContent = data.count > 99 ? '99+' : data.count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            });
        }

        // Poll for new notifications every 30 seconds
        function startNotificationPolling() {
            updateUnreadCount(); // Initial load

            notificationPolling = setInterval(() => {
                if (document.visibilityState === 'visible') {
                    updateUnreadCount();
                }
            }, 30000); // 30 seconds
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const container = document.getElementById('notification-container');
            const dropdown = document.getElementById('notification-dropdown');

            if (container && !container.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });

        // Start polling on page load
        document.addEventListener('DOMContentLoaded', function() {
            startNotificationPolling();
        });
    </script>

    @stack('scripts')
</body>
</html>