<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'JewTube')</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom styles to match YouTube design -->
    <style>
        :root {
            --youtube-red: #FF0000;
            --youtube-dark: #282828;
            --youtube-light-bg: #F9F9F9;
            --youtube-border: #E5E5E5;
        }

        body {
            background-color: var(--youtube-light-bg);
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #999;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #666;
        }

        /* Video card hover effect */
        .video-card:hover {
            cursor: pointer;
        }

        .video-card:hover .video-thumbnail {
            opacity: 0.85;
        }

        /* Sidebar styles */
        .sidebar {
            scrollbar-width: thin;
            scrollbar-color: #999 transparent;
            transition: transform 0.3s ease-in-out;
        }

        /* Mobile sidebar - hidden by default */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            /* Sidebar overlay for mobile */
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 56px; /* Below navbar */
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 40;
            }

            .sidebar-overlay.active {
                display: block;
            }
        }

        /* Mini player styles */
        .mini-player {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 400px;
            z-index: 9999;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        /* Responsive mini player */
        @media (max-width: 640px) {
            .mini-player {
                width: calc(100vw - 40px);
                max-width: 400px;
            }
        }

        /* Touch target sizes - minimum 44px */
        @media (max-width: 768px) {
            button, a {
                min-height: 44px;
                min-width: 44px;
            }
        }

        /* Notification dropdown responsive */
        @media (max-width: 640px) {
            #notification-dropdown {
                width: calc(100vw - 32px);
                right: -16px;
                max-width: 384px;
            }
        }

        /* Search suggestions dropdown */
        #search-suggestions,
        #mobile-search-suggestions {
            scrollbar-width: thin;
            scrollbar-color: #999 transparent;
        }

        #search-suggestions::-webkit-scrollbar,
        #mobile-search-suggestions::-webkit-scrollbar {
            width: 8px;
        }

        #search-suggestions::-webkit-scrollbar-track,
        #mobile-search-suggestions::-webkit-scrollbar-track {
            background: transparent;
        }

        #search-suggestions::-webkit-scrollbar-thumb,
        #mobile-search-suggestions::-webkit-scrollbar-thumb {
            background: #999;
            border-radius: 4px;
        }

        .suggestion-item {
            text-decoration: none;
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>

    @stack('styles')
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="fixed top-0 left-0 right-0 bg-white z-50 border-b border-gray-200">
        <div class="flex items-center justify-between px-4 h-14">
            <!-- Left section -->
            <div class="flex items-center">
                <!-- Menu button -->
                <button id="menu-toggle" class="p-2 hover:bg-gray-100 rounded-full">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Logo -->
                <a href="{{ route('platform.home') }}" class="flex items-center ml-4">
                    <div class="bg-red-600 rounded px-1 py-0.5">
                        <span class="text-white font-bold text-lg">JewTube</span>
                    </div>
                </a>
            </div>

            <!-- Center section - Search (hidden on mobile) -->
            <div class="hidden md:flex flex-1 max-w-2xl mx-4">
                <div class="relative w-full">
                    <form action="{{ route('platform.search') }}" method="GET" class="flex w-full">
                        <input type="text"
                               name="q"
                               id="search-input"
                               placeholder="Search"
                               autocomplete="off"
                               class="flex-1 px-4 py-2 border border-gray-300 rounded-l-full focus:outline-none focus:border-blue-500"
                               value="{{ request('q') }}">
                        <button type="submit" class="px-6 py-2 bg-gray-50 border border-l-0 border-gray-300 rounded-r-full hover:bg-gray-100">
                            <i class="fas fa-search text-gray-600"></i>
                        </button>
                    </form>

                    <!-- Search Suggestions Dropdown -->
                    <div id="search-suggestions" class="hidden absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 max-h-96 overflow-y-auto">
                        <!-- Suggestions will be dynamically inserted here -->
                    </div>
                </div>
            </div>

            <!-- Mobile search button -->
            <button id="mobile-search-toggle" class="md:hidden p-2 hover:bg-gray-100 rounded-full">
                <i class="fas fa-search text-gray-700"></i>
            </button>

            <!-- Right section -->
            <div class="flex items-center space-x-2">
                <button class="p-2 hover:bg-gray-100 rounded-full">
                    <i class="fas fa-video text-gray-700"></i>
                </button>

                @auth('platform')
                    <!-- Notification Bell -->
                    <div class="relative" id="notification-container">
                        <button id="notification-bell" onclick="toggleNotifications()" class="p-2 hover:bg-gray-100 rounded-full relative">
                            <i class="fas fa-bell text-gray-700"></i>
                            <span id="notification-badge" class="hidden absolute top-0 right-0 bg-red-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-medium">
                                0
                            </span>
                        </button>

                        <!-- Notification Dropdown -->
                        <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-96 bg-white rounded-lg shadow-xl border border-gray-200 z-50 max-h-[32rem] overflow-hidden">
                            <!-- Header -->
                            <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                                <h3 class="font-semibold text-gray-800">Notifications</h3>
                                <button onclick="markAllAsRead()" class="text-xs text-blue-600 hover:text-blue-800">
                                    Mark all as read
                                </button>
                            </div>

                            <!-- Notifications List -->
                            <div id="notifications-list" class="overflow-y-auto max-h-96 custom-scrollbar">
                                <!-- Loading state -->
                                <div id="notifications-loading" class="flex items-center justify-center py-12">
                                    <div class="text-center">
                                        <i class="fas fa-spinner fa-spin text-3xl text-gray-400 mb-2"></i>
                                        <p class="text-sm text-gray-500">Loading notifications...</p>
                                    </div>
                                </div>

                                <!-- Empty state -->
                                <div id="notifications-empty" class="hidden text-center py-12">
                                    <i class="fas fa-bell-slash text-4xl text-gray-300 mb-2"></i>
                                    <p class="text-sm text-gray-500">No notifications yet</p>
                                </div>

                                <!-- Notifications will be inserted here -->
                            </div>

                            <!-- Footer -->
                            <div class="p-3 border-t border-gray-200 text-center">
                                <a href="{{ route('platform.notifications') }}" class="text-sm text-blue-600 hover:text-blue-800">
                                    View all notifications
                                </a>
                            </div>
                        </div>
                    </div>
                    <!-- Profile Dropdown -->
                    <div class="relative" id="profile-dropdown-container">
                        @php
                            $user = auth('platform')->user();
                            $photoURL = $user->getPhotoURL();
                            if (!$photoURL) {
                                // Generate avatar from user's name
                                $name = $user->getDisplayName() ?? $user->getEmail() ?? 'User';
                                $photoURL = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&size=128&background=0D8ABC&color=fff';
                            }
                        @endphp
                        <button id="profile-dropdown-toggle" class="focus:outline-none">
                            <img src="{{ $photoURL }}"
                                 alt="Profile"
                                 class="w-8 h-8 rounded-full cursor-pointer object-cover"
                                 onerror="this.src='https://ui-avatars.com/api/?name=User&size=128&background=0D8ABC&color=fff'">
                        </button>

                        <!-- Dropdown menu -->
                        <div id="profile-dropdown-menu" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 hidden">
                            <div class="px-4 py-2 text-sm text-gray-700 border-b">
                                <div class="font-medium">{{ auth('platform')->user()->getDisplayName() }}</div>
                                <div class="text-gray-500">{{ auth('platform')->user()->getEmail() }}</div>
                            </div>
                            <a href="{{ route('platform.profile') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-user mr-2"></i>Your Profile
                            </a>
                            <a href="{{ route('platform.upload') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-video mr-2"></i>Upload Video
                            </a>
                            <form action="{{ route('platform.auth.logout') }}" method="POST" class="block">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-sign-out-alt mr-2"></i>Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <button class="p-2 hover:bg-gray-100 rounded-full">
                        <i class="fas fa-bell text-gray-700"></i>
                    </button>
                    <a href="{{ route('platform.auth.login') }}" class="flex items-center px-4 py-1.5 border border-blue-500 text-blue-500 rounded-full hover:bg-blue-50">
                        <i class="fas fa-user-circle mr-2"></i>
                        Sign In
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Sidebar overlay for mobile -->
    <div id="sidebar-overlay" class="sidebar-overlay"></div>

    <!-- Main Container -->
    <div class="flex pt-14">
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed left-0 top-14 bottom-0 w-60 bg-white overflow-y-auto sidebar border-r border-gray-200 z-50">
            <div class="py-3">
                <!-- Main Navigation -->
                <div class="pb-3">
                    <a href="{{ route('platform.home') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.home') ? 'bg-gray-100' : '' }}">
                        <i class="fas fa-home w-6 text-gray-700"></i>
                        <span class="ml-6">Home</span>
                    </a>
                    <a href="{{ route('platform.trending') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.trending') ? 'bg-gray-100' : '' }}">
                        <i class="fas fa-fire w-6 text-gray-700"></i>
                        <span class="ml-6">Trending</span>
                    </a>
                    <a href="{{ route('platform.subscriptions') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.subscriptions') ? 'bg-gray-100' : '' }}">
                        <i class="fas fa-folder w-6 text-gray-700"></i>
                        <span class="ml-6">Subscriptions</span>
                    </a>
                </div>

                <hr class="border-gray-200">

                <!-- Recent Section -->
                <div class="py-3">
                    <h3 class="px-6 mb-2 text-sm font-semibold text-gray-500 uppercase">Recent</h3>
                    <a href="{{ route('platform.recent.channels') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.recent.channels') ? 'bg-gray-100' : '' }}">
                        <i class="fas fa-play-circle w-6 text-gray-700"></i>
                        <span class="ml-6">Recent Channels</span>
                    </a>
                    <a href="{{ route('platform.recent.videos') }}" class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request()->routeIs('platform.recent.videos') ? 'bg-gray-100' : '' }}">
                        <i class="fas fa-film w-6 text-gray-700"></i>
                        <span class="ml-6">Recent Videos</span>
                    </a>
                </div>

                <hr class="border-gray-200">

                <!-- Categories -->
                <div class="py-3">
                    <h3 class="px-6 mb-2 text-sm font-semibold text-gray-500 uppercase">Categories</h3>
                    @if(isset($categories) && $categories->count() > 0)
                        @foreach($categories as $category)
                            <a href="{{ route('platform.home', ['category' => $category->id]) }}"
                               class="flex items-center px-6 py-2 hover:bg-gray-100 {{ request('category') == $category->id ? 'bg-gray-100' : '' }}">
                                <i class="{{ $category->getIcon() }} w-6 text-gray-700"></i>
                                <span class="ml-6">{{ $category->getName() }}</span>
                            </a>
                        @endforeach
                    @else
                        <div class="px-6 py-2 text-sm text-gray-500">No categories available</div>
                    @endif
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 md:ml-60 min-h-screen">
            @yield('content')
        </main>
    </div>

    <!-- Mobile Search Overlay -->
    <div id="mobile-search-overlay" class="hidden fixed inset-0 bg-white z-50 pt-14">
        <div class="p-4">
            <div class="flex items-center space-x-2">
                <button id="mobile-search-close" class="p-2 hover:bg-gray-100 rounded-full">
                    <i class="fas fa-arrow-left text-gray-700"></i>
                </button>
                <div class="relative flex-1">
                    <form action="{{ route('platform.search') }}" method="GET" class="flex w-full">
                        <input type="text"
                               name="q"
                               id="mobile-search-input"
                               placeholder="Search"
                               autocomplete="off"
                               class="flex-1 px-4 py-2 border border-gray-300 rounded-l-full focus:outline-none focus:border-blue-500"
                               value="{{ request('q') }}">
                        <button type="submit" class="px-6 py-2 bg-gray-50 border border-l-0 border-gray-300 rounded-r-full hover:bg-gray-100">
                            <i class="fas fa-search text-gray-600"></i>
                        </button>
                    </form>

                    <!-- Mobile Search Suggestions Dropdown -->
                    <div id="mobile-search-suggestions" class="hidden absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 z-50 max-h-96 overflow-y-auto">
                        <!-- Suggestions will be dynamically inserted here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Toggle sidebar - responsive behavior
        document.getElementById('menu-toggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const isMobile = window.innerWidth < 768;

            if (isMobile) {
                // Mobile: toggle sidebar with overlay
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('mobile-open') ? 'hidden' : '';
            } else {
                // Desktop: collapse to icon-only
                const main = document.querySelector('main');
                sidebar.classList.toggle('w-60');
                sidebar.classList.toggle('w-16');
                main.classList.toggle('ml-60');
                main.classList.toggle('ml-16');

                // Toggle text visibility
                const texts = sidebar.querySelectorAll('span');
                texts.forEach(text => {
                    text.classList.toggle('hidden');
                });
            }
        });

        // Close sidebar on overlay click (mobile)
        document.getElementById('sidebar-overlay').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.remove('mobile-open');
            this.classList.remove('active');
            document.body.style.overflow = '';
        });

        // Mobile search overlay
        const mobileSearchToggle = document.getElementById('mobile-search-toggle');
        const mobileSearchOverlay = document.getElementById('mobile-search-overlay');
        const mobileSearchClose = document.getElementById('mobile-search-close');
        const mobileSearchInput = document.getElementById('mobile-search-input');

        if (mobileSearchToggle) {
            mobileSearchToggle.addEventListener('click', function() {
                mobileSearchOverlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                setTimeout(() => mobileSearchInput.focus(), 100);
            });
        }

        if (mobileSearchClose) {
            mobileSearchClose.addEventListener('click', function() {
                mobileSearchOverlay.classList.add('hidden');
                document.body.style.overflow = '';
            });
        }

        // Infinite scroll
        let page = 1;
        let loading = false;

        window.addEventListener('scroll', function() {
            if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 1000 && !loading) {
                loading = true;
                page++;

                fetch(`${window.location.pathname}?page=${page}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(html => {
                    document.getElementById('video-container').insertAdjacentHTML('beforeend', html);
                    loading = false;
                })
                .catch(() => {
                    loading = false;
                });
            }
        });

        // ===== SEARCH AUTOCOMPLETE FUNCTIONALITY =====
        let searchTimeout = null;
        let currentSearchRequest = null;

        // Initialize autocomplete for both desktop and mobile search inputs
        function initSearchAutocomplete(inputId, dropdownId) {
            const searchInput = document.getElementById(inputId);
            const suggestionsDropdown = document.getElementById(dropdownId);

            if (!searchInput || !suggestionsDropdown) return;

            // Handle input changes with debouncing
            searchInput.addEventListener('input', function(e) {
                const query = e.target.value.trim();

                // Clear previous timeout
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }

                // Hide dropdown if query is empty
                if (query.length < 2) {
                    suggestionsDropdown.classList.add('hidden');
                    return;
                }

                // Debounce: wait 300ms after user stops typing
                searchTimeout = setTimeout(() => {
                    fetchSuggestions(query, suggestionsDropdown);
                }, 300);
            });

            // Handle keyboard navigation
            searchInput.addEventListener('keydown', function(e) {
                const items = suggestionsDropdown.querySelectorAll('.suggestion-item');
                const activeItem = suggestionsDropdown.querySelector('.suggestion-item.active');
                let activeIndex = -1;

                if (activeItem) {
                    activeIndex = Array.from(items).indexOf(activeItem);
                }

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const nextIndex = activeIndex < items.length - 1 ? activeIndex + 1 : 0;
                    setActiveSuggestion(items, nextIndex);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prevIndex = activeIndex > 0 ? activeIndex - 1 : items.length - 1;
                    setActiveSuggestion(items, prevIndex);
                } else if (e.key === 'Enter') {
                    if (activeItem) {
                        e.preventDefault();
                        activeItem.click();
                    }
                } else if (e.key === 'Escape') {
                    suggestionsDropdown.classList.add('hidden');
                }
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestionsDropdown.contains(e.target)) {
                    suggestionsDropdown.classList.add('hidden');
                }
            });
        }

        // Fetch suggestions from API
        function fetchSuggestions(query, dropdownElement) {
            // Cancel previous request if still pending
            if (currentSearchRequest) {
                currentSearchRequest.abort();
            }

            // Create new AbortController for this request
            const controller = new AbortController();
            currentSearchRequest = controller;

            fetch(`{{ route('platform.search.suggestions') }}?q=${encodeURIComponent(query)}`, {
                signal: controller.signal,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                renderSuggestions(data, dropdownElement);
                currentSearchRequest = null;
            })
            .catch(error => {
                if (error.name !== 'AbortError') {
                    console.error('Search suggestions error:', error);
                    dropdownElement.classList.add('hidden');
                }
                currentSearchRequest = null;
            });
        }

        // Render suggestions in dropdown
        function renderSuggestions(data, dropdownElement) {
            const hasVideos = data.videos && data.videos.length > 0;
            const hasChannels = data.channels && data.channels.length > 0;

            if (!hasVideos && !hasChannels) {
                dropdownElement.innerHTML = `
                    <div class="p-4 text-center text-gray-500">
                        <i class="fas fa-search text-2xl mb-2"></i>
                        <p>No results found</p>
                    </div>
                `;
                dropdownElement.classList.remove('hidden');
                return;
            }

            let html = '';

            // Render video suggestions
            if (hasVideos) {
                html += '<div class="p-2">';
                html += '<div class="px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Videos</div>';
                data.videos.forEach(video => {
                    html += `
                        <a href="${video.url}" class="suggestion-item flex items-start p-3 hover:bg-gray-100 rounded-lg transition-colors">
                            <img src="${video.thumbnail}" alt="${escapeHtml(video.title)}" class="w-40 h-24 object-cover rounded flex-shrink-0">
                            <div class="ml-3 flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-900 line-clamp-2">${escapeHtml(video.title)}</div>
                                <div class="text-xs text-gray-500 mt-1">${escapeHtml(video.channel_name)}</div>
                                <div class="text-xs text-gray-400 mt-1">${escapeHtml(video.views)}</div>
                            </div>
                        </a>
                    `;
                });
                html += '</div>';
            }

            // Render channel suggestions
            if (hasChannels) {
                if (hasVideos) {
                    html += '<div class="border-t border-gray-200"></div>';
                }
                html += '<div class="p-2">';
                html += '<div class="px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Channels</div>';
                data.channels.forEach(channel => {
                    html += `
                        <a href="${channel.url}" class="suggestion-item flex items-center p-3 hover:bg-gray-100 rounded-lg transition-colors">
                            <img src="${channel.avatar}" alt="${escapeHtml(channel.name)}" class="w-10 h-10 rounded-full flex-shrink-0">
                            <div class="ml-3 flex-1">
                                <div class="text-sm font-medium text-gray-900">${escapeHtml(channel.name)}</div>
                                <div class="text-xs text-gray-500">${escapeHtml(channel.subscribers)} subscribers</div>
                            </div>
                            <i class="fas fa-arrow-right text-gray-400 text-xs"></i>
                        </a>
                    `;
                });
                html += '</div>';
            }

            dropdownElement.innerHTML = html;
            dropdownElement.classList.remove('hidden');
        }

        // Set active suggestion for keyboard navigation
        function setActiveSuggestion(items, index) {
            items.forEach((item, i) => {
                if (i === index) {
                    item.classList.add('active', 'bg-gray-100');
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.classList.remove('active', 'bg-gray-100');
                }
            });
        }

        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Initialize autocomplete for desktop and mobile
        document.addEventListener('DOMContentLoaded', function() {
            initSearchAutocomplete('search-input', 'search-suggestions');
            initSearchAutocomplete('mobile-search-input', 'mobile-search-suggestions');

            // Profile dropdown toggle
            const profileToggle = document.getElementById('profile-dropdown-toggle');
            const profileMenu = document.getElementById('profile-dropdown-menu');

            if (profileToggle && profileMenu) {
                profileToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    profileMenu.classList.toggle('hidden');
                });

                // Close dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if (!profileToggle.contains(e.target) && !profileMenu.contains(e.target)) {
                        profileMenu.classList.add('hidden');
                    }
                });
            }
        });
    </script>

    @auth('platform')
    <!-- Notification System JavaScript -->
    <script>
        let notificationPolling = null;

        // Toggle notification dropdown
        function toggleNotifications() {
            const dropdown = document.getElementById('notification-dropdown');
            const isHidden = dropdown.classList.contains('hidden');

            if (isHidden) {
                dropdown.classList.remove('hidden');
                loadNotifications();
            } else {
                dropdown.classList.add('hidden');
            }
        }

        // Load notifications from API
        function loadNotifications() {
            fetch('/api/notifications', {
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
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
                document.getElementById('notifications-loading').classList.add('hidden');
                document.getElementById('notifications-list').innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-exclamation-circle text-4xl text-red-300 mb-2"></i>
                        <p class="text-sm text-gray-500">Failed to load notifications</p>
                        <button onclick="loadNotifications()" class="mt-2 text-xs text-blue-600 hover:text-blue-800">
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

            loading.classList.add('hidden');

            if (notifications.length === 0) {
                empty.classList.remove('hidden');
                return;
            }

            empty.classList.add('hidden');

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
            const unreadClass = notification.read ? '' : 'bg-blue-50';
            const unreadIndicator = notification.read ? '' : '<div class="w-2 h-2 bg-blue-600 rounded-full"></div>';

            let icon = 'fa-comment';
            let iconColor = 'text-blue-600';

            if (notification.type === 'comment_approved') {
                icon = 'fa-check-circle';
                iconColor = 'text-green-600';
            }

            return `
                <div class="notification-item p-4 hover:bg-gray-50 cursor-pointer border-b border-gray-100 ${unreadClass}"
                     onclick="handleNotificationClick('${notification.id}', '${notification.video_id}', ${notification.read})">
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center">
                                <i class="fas ${icon} ${iconColor}"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-800">
                                ${notification.message}
                            </p>
                            ${notification.video_title ? `<p class="text-xs text-gray-500 mt-1 truncate">${notification.video_title}</p>` : ''}
                            <p class="text-xs text-gray-400 mt-1">${notification.time_ago}</p>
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
            document.getElementById('notification-dropdown').classList.add('hidden');

            // Navigate to video
            if (videoId) {
                window.location.href = `/watch/${videoId}`;
            }
        }

        // Mark single notification as read - Optimistic UI
        function markAsRead(notificationId) {
            // Optimistic update - remove blue background immediately
            const notificationElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (notificationElement && notificationElement.classList.contains('bg-blue-50')) {
                notificationElement.classList.remove('bg-blue-50');
                notificationElement.classList.add('bg-white');

                // Update badge count optimistically
                const badge = document.getElementById('notification-badge');
                if (badge && !badge.classList.contains('hidden')) {
                    const currentCount = parseInt(badge.textContent) || 0;
                    if (currentCount > 1) {
                        badge.textContent = currentCount - 1;
                    } else {
                        badge.classList.add('hidden');
                    }
                }
            }

            // Process in background
            fetch(`/api/notifications/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success && notificationElement) {
                    // Rollback on error
                    notificationElement.classList.remove('bg-white');
                    notificationElement.classList.add('bg-blue-50');
                    // Refresh count from server
                    updateUnreadCount();
                }
            })
            .catch(error => {
                console.error('Mark as read error:', error);
                if (notificationElement) {
                    // Rollback
                    notificationElement.classList.remove('bg-white');
                    notificationElement.classList.add('bg-blue-50');
                    updateUnreadCount();
                }
            });
        }

        // Mark all notifications as read - Optimistic UI
        function markAllAsRead() {
            // Store all unread notifications for potential rollback
            const unreadNotifications = document.querySelectorAll('.bg-blue-50[data-notification-id]');
            const originalStates = Array.from(unreadNotifications).map(el => ({
                element: el,
                wasUnread: true
            }));

            // Optimistic update - remove all blue backgrounds immediately
            unreadNotifications.forEach(notification => {
                notification.classList.remove('bg-blue-50');
                notification.classList.add('bg-white');
            });

            // Hide badge immediately
            const badge = document.getElementById('notification-badge');
            const originalBadgeCount = badge ? badge.textContent : '0';
            if (badge) {
                badge.classList.add('hidden');
            }

            // Process in background
            fetch('/api/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    // Rollback on error
                    originalStates.forEach(state => {
                        if (state.wasUnread) {
                            state.element.classList.remove('bg-white');
                            state.element.classList.add('bg-blue-50');
                        }
                    });
                    if (badge && originalBadgeCount !== '0') {
                        badge.textContent = originalBadgeCount;
                        badge.classList.remove('hidden');
                    }

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Failed to mark all as read',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                }
            })
            .catch(error => {
                console.error('Mark all as read error:', error);
                // Rollback
                originalStates.forEach(state => {
                    if (state.wasUnread) {
                        state.element.classList.remove('bg-white');
                        state.element.classList.add('bg-blue-50');
                    }
                });
                if (badge && originalBadgeCount !== '0') {
                    badge.textContent = originalBadgeCount;
                    badge.classList.remove('hidden');
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Network error',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            });
        }

        // Update unread count badge
        function updateUnreadCount() {
            fetch('/api/notifications/unread-count', {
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
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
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
                dropdown.classList.add('hidden');
            }
        });

        // Start polling on page load
        document.addEventListener('DOMContentLoaded', function() {
            startNotificationPolling();
        });
    </script>
    @endauth

    @stack('scripts')
</body>
</html>
