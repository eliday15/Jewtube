<!-- Modern Topbar -->
<header class="modern-topbar">
    <div class="topbar-left">
        <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
        <nav class="breadcrumb-modern">
            <a href="/dashboard">Home</a>
            <span>/</span>
            <span>@yield('breadcrumb', 'Dashboard')</span>
        </nav>
    </div>

    <div class="topbar-right">
        <!-- Search -->
        <div class="topbar-search">
            <i class="bi bi-search topbar-search-icon"></i>
            <input type="text" placeholder="Search...">
        </div>

        <!-- Notifications -->
        <div class="topbar-notifications" id="notification-container">
            <button class="notification-btn" id="notification-bell" onclick="toggleNotifications()">
                <i class="bi bi-bell"></i>
                <span class="notification-badge" id="notification-badge" style="display: none;">0</span>
            </button>

            <!-- Notification Dropdown -->
            <div id="notification-dropdown" class="dropdown-menu dropdown-menu-end shadow-lg border-0" style="display: none; position: absolute; right: 0; top: 100%; min-width: 400px; max-height: 32rem; overflow: hidden; margin-top: 0.5rem; z-index: 1050;">
                <!-- Header -->
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="background-color: #f8f9fa;">
                    <h6 class="mb-0 fw-bold">Notifications</h6>
                    <button onclick="markAllAsRead()" class="btn btn-link btn-sm text-primary p-0 text-decoration-none">
                        Mark all as read
                    </button>
                </div>

                <!-- Notifications List -->
                <div id="notifications-list" class="overflow-auto" style="max-height: 24rem;">
                    <!-- Loading state -->
                    <div id="notifications-loading" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="text-muted mt-2 mb-0">Loading notifications...</p>
                    </div>

                    <!-- Empty state -->
                    <div id="notifications-empty" class="text-center py-5" style="display: none;">
                        <i class="bi bi-bell-slash display-4 text-muted"></i>
                        <p class="text-muted mt-2 mb-0">No notifications yet</p>
                    </div>

                    <!-- Notifications will be inserted here -->
                </div>

                <!-- Footer -->
                <div class="p-2 border-top text-center" style="background-color: #f8f9fa;">
                    <button onclick="markAllAsRead()" class="btn btn-link btn-sm text-decoration-none">
                        Mark all as read
                    </button>
                </div>
            </div>
        </div>

        <!-- User Menu -->
        <div class="dropdown">
            <div class="user-menu" data-bs-toggle="dropdown">
                <div class="user-avatar">
                    {{ strtoupper(substr(Auth::user()->email ?? 'A', 0, 1)) }}
                </div>
                <div class="user-info">
                    <div class="user-name">{{ Auth::user()->name ?? 'Admin User' }}</div>
                    <div class="user-role">Administrator</div>
                </div>
                <i class="bi bi-chevron-down"></i>
            </div>
            
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0" style="min-width: 200px;">
                <li class="px-3 py-2">
                    <div class="d-flex align-items-center">
                        <div class="user-avatar me-3" style="width: 40px; height: 40px;">
                            {{ strtoupper(substr(Auth::user()->email ?? 'A', 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold">{{ Auth::user()->name ?? 'Admin User' }}</div>
                            <small class="text-muted">{{ Auth::user()->email ?? 'admin@example.com' }}</small>
                        </div>
                    </div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="#">
                        <i class="bi bi-person me-2"></i> Profile
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="#">
                        <i class="bi bi-gear me-2"></i> Settings
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="#">
                        <i class="bi bi-question-circle me-2"></i> Help
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('web.admin.logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>