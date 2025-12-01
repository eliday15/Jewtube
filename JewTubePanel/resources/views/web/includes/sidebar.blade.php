<!-- Modern Sidebar -->
<aside class="modern-sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <a href="/dashboard" class="sidebar-logo">
            <div class="sidebar-logo-icon">
                <i class="bi bi-play-circle-fill"></i>
            </div>
            <span class="sidebar-logo-text">JewTube</span>
        </a>
    </div>

    <!-- Sidebar Navigation -->
    <nav class="sidebar-nav">
        <!-- Main Section -->
        <div class="nav-section">
            <div class="nav-section-title">Main</div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="/dashboard" class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="bi bi-speedometer2"></i></span>
                        <span class="nav-text">Dashboard</span>
                        <span class="nav-badge">New</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/users" class="nav-link {{ request()->is('users') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="bi bi-people"></i></span>
                        <span class="nav-text">Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('web.logs.index') }}" class="nav-link {{ request()->is('logs*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="bi bi-clock-history"></i></span>
                        <span class="nav-text">Command Logs</span>
                        <span class="nav-badge">New</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/" class="nav-link" target="_blank">
                        <span class="nav-icon"><i class="bi bi-globe"></i></span>
                        <span class="nav-text">Video Platform</span>
                        <span class="nav-badge">New</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Content Management Section -->
        <div class="nav-section">
            <div class="nav-section-title">Content Management</div>
            <ul class="nav-menu">
                <!-- Courses Dropdown -->
                <li class="nav-item nav-dropdown" id="coursesDropdown">
                    <button class="nav-link nav-dropdown-toggle" onclick="toggleDropdown('coursesDropdown')">
                        <span class="nav-icon"><i class="bi bi-book"></i></span>
                        <span class="nav-text">Courses</span>
                        <span class="nav-dropdown-icon"><i class="bi bi-chevron-down"></i></span>
                    </button>
                    <div class="nav-dropdown-menu">
                        <ul class="nav-menu">
                            <li class="nav-item">
                                <a href="/courses" class="nav-link {{ request()->is('courses') ? 'active' : '' }}">
                                    <span class="nav-icon"><i class="bi bi-list-ul"></i></span>
                                    <span class="nav-text">All Courses</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('web.courses.new') }}" class="nav-link {{ request()->is('courses/new') ? 'active' : '' }}">
                                    <span class="nav-icon"><i class="bi bi-plus-circle"></i></span>
                                    <span class="nav-text">Add Course</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="/categories" class="nav-link {{ request()->is('categories') ? 'active' : '' }}">
                                    <span class="nav-icon"><i class="bi bi-tags"></i></span>
                                    <span class="nav-text">Categories</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Episodes -->
                <li class="nav-item">
                    <a href="{{ route('web.episodes.index') }}" class="nav-link {{ request()->is('episodes*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="bi bi-play-btn"></i></span>
                        <span class="nav-text">Episodes</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Content Review Section -->
        <div class="nav-section">
            <div class="nav-section-title">Content Review</div>
            <ul class="nav-menu">
                <!-- Review Dropdown -->
                <li class="nav-item nav-dropdown" id="reviewDropdown">
                    <button class="nav-link nav-dropdown-toggle" onclick="toggleDropdown('reviewDropdown')">
                        <span class="nav-icon"><i class="bi bi-clipboard-check"></i></span>
                        <span class="nav-text">Moderation</span>
                        <span class="nav-dropdown-icon"><i class="bi bi-chevron-down"></i></span>
                    </button>
                    <div class="nav-dropdown-menu">
                        <ul class="nav-menu">
                            <li class="nav-item">
                                <a href="{{ route('web.reviews.comments.index') }}" class="nav-link {{ request()->is('reviews/comments*') ? 'active' : '' }}">
                                    <span class="nav-icon"><i class="bi bi-chat-left-text"></i></span>
                                    <span class="nav-text">Comments</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('web.reviews.channels.index') }}" class="nav-link {{ request()->is('reviews/channels*') ? 'active' : '' }}">
                                    <span class="nav-icon"><i class="bi bi-collection-play"></i></span>
                                    <span class="nav-text">Channels</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('web.reviews.videos.index') }}" class="nav-link {{ request()->is('reviews/videos*') ? 'active' : '' }}">
                                    <span class="nav-icon"><i class="bi bi-camera-video"></i></span>
                                    <span class="nav-text">Videos</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('web.reports.index') }}" class="nav-link {{ request()->is('reports*') ? 'active' : '' }}">
                                    <span class="nav-icon"><i class="bi bi-flag"></i></span>
                                    <span class="nav-text">Reports</span>
                                    <span class="nav-badge">New</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
            </ul>
        </div>

    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <button class="sidebar-toggle" onclick="toggleSidebar()">
            <i class="bi bi-chevron-left" id="toggleIcon"></i>
        </button>
    </div>
</aside>

<script>
function toggleDropdown(dropdownId) {
    const dropdown = document.getElementById(dropdownId);
    dropdown.classList.toggle('open');
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    const toggleIcon = document.getElementById('toggleIcon');
    
    sidebar.classList.toggle('collapsed');
    mainContent.classList.toggle('expanded');
    
    if (sidebar.classList.contains('collapsed')) {
        toggleIcon.className = 'bi bi-chevron-right';
    } else {
        toggleIcon.className = 'bi bi-chevron-left';
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.nav-dropdown')) {
        document.querySelectorAll('.nav-dropdown').forEach(dropdown => {
            dropdown.classList.remove('open');
        });
    }
});
</script>