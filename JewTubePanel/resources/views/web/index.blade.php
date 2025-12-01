<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - JewTube Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    @vite(['resources/css/admin-dashboard.css', 'resources/css/app.css'])
</head>

<body>
    <div class="admin-wrapper">
        @include('web.includes.sidebar')
        
        <!-- Main Content -->
        <main class="main-content">
            @include('web.includes.topbar')
            
            <!-- Content Area -->
            <div class="content-area">
                <!-- Welcome Section -->
                <div class="mb-4">
                    <h2 class="fw-bold mb-2">Welcome back, {{ Auth::user()->name ?? 'Admin' }}!</h2>
                    <p class="text-muted">Here's what's happening with your platform today.</p>
                </div>

                <!-- Stats Grid -->
                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-lg-6">
                        <div class="stat-card-modern">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-label">Total Users</div>
                                    <div class="stat-value">{{ is_numeric($totalUsers) ? number_format($totalUsers) : $totalUsers }}</div>
                                    <div class="stat-change positive">
                                        <i class="bi bi-arrow-up"></i>
                                        12% from last month
                                    </div>
                                </div>
                                <div class="stat-icon-wrapper primary">
                                    <i class="bi bi-people-fill"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-6">
                        <div class="stat-card-modern">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-label">Total Courses</div>
                                    <div class="stat-value">{{ number_format($totalCourses) }}</div>
                                    <div class="stat-change positive">
                                        <i class="bi bi-arrow-up"></i>
                                        {{ $totalCategories }} categories
                                    </div>
                                </div>
                                <div class="stat-icon-wrapper info">
                                    <i class="bi bi-book-half"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-6">
                        <div class="stat-card-modern">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-label">Total Episodes</div>
                                    <div class="stat-value">{{ number_format($totalEpisodes) }}</div>
                                    <div class="stat-change positive">
                                        <i class="bi bi-arrow-up"></i>
                                        {{ $totalYoutubeVideos }} videos
                                    </div>
                                </div>
                                <div class="stat-icon-wrapper success">
                                    <i class="bi bi-play-circle-fill"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-6">
                        <div class="stat-card-modern">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-label">Total Revenue</div>
                                    <div class="stat-value">${{ number_format($totalEarnings, 0) }}</div>
                                    <div class="stat-change {{ $growthRate >= 0 ? 'positive' : 'negative' }}">
                                        <i class="bi {{ $growthRate >= 0 ? 'bi-arrow-up' : 'bi-arrow-down' }}"></i>
                                        {{ abs($growthRate) }}% this month
                                    </div>
                                </div>
                                <div class="stat-icon-wrapper warning">
                                    <i class="bi bi-currency-dollar"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row g-4 mb-4">
                    <!-- Revenue Chart -->
                    <div class="col-xl-8">
                        <div class="chart-container-modern">
                            <div class="chart-header">
                                <h5 class="chart-title">Revenue Overview</h5>
                                <div class="chart-options">
                                    <button class="chart-option-btn active">Monthly</button>
                                    <button class="chart-option-btn">Weekly</button>
                                    <button class="chart-option-btn">Daily</button>
                                </div>
                            </div>
                            <canvas id="revenueChart" height="100"></canvas>
                        </div>
                    </div>

                    <!-- Top Courses -->
                    <div class="col-xl-4">
                        <div class="modern-card">
                            <div class="card-header-modern">
                                <h5 class="mb-0">Top Performing Courses</h5>
                            </div>
                            <div class="card-body-modern">
                                @if(count($topCourses) > 0)
                                    @foreach($topCourses as $index => $course)
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="me-3">
                                                <div class="stat-icon-wrapper {{ $index == 0 ? 'warning' : ($index == 1 ? 'info' : 'success') }}" style="width: 40px; height: 40px; font-size: 1rem;">
                                                    {{ $index + 1 }}
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-0">{{ Str::limit($course['title'], 25) }}</h6>
                                                <small class="text-muted">{{ $course['purchases'] }} purchases</small>
                                            </div>
                                            <div>
                                                <span class="badge bg-success-subtle text-success px-3 py-2">
                                                    ${{ number_format($course['revenue'], 0) }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="text-center py-4">
                                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2">No course data available</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Row -->
                <div class="row g-4 mb-4">
                    <!-- Recent Activity - Full Width -->
                    <div class="col-12">
                        <div class="modern-card">
                            <div class="card-header-modern d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Activity</h5>
                                <span class="badge bg-primary-subtle text-primary">{{ count($recentActivity) }} new</span>
                            </div>
                            <div class="card-body-modern" style="max-height: 400px; overflow-y: auto;">
                                @if(count($recentActivity) > 0)
                                    <div class="timeline">
                                        @foreach($recentActivity as $activity)
                                            <div class="timeline-item mb-3 pb-3 border-bottom">
                                                <div class="d-flex align-items-start">
                                                    <div class="timeline-icon me-3">
                                                        <div class="stat-icon-wrapper success" style="width: 36px; height: 36px; font-size: 0.9rem;">
                                                            <i class="bi bi-cart-check"></i>
                                                        </div>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <p class="mb-1">{{ $activity }}</p>
                                                        <small class="text-muted">Just now</small>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center py-5">
                                        <i class="bi bi-clock-history text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2">No recent activity</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Courses Table -->
                <div class="row g-4">
                    <div class="col-12">
                        <div class="modern-card">
                            <div class="card-header-modern d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Courses</h5>
                                <a href="{{ route('web.courses.new') }}" class="btn btn-primary-modern btn-sm">
                                    <i class="bi bi-plus-circle"></i> Add New Course
                                </a>
                            </div>
                            <div class="card-body-modern p-0">
                                <div class="table-responsive">
                                    <table class="modern-table">
                                        <thead>
                                            <tr>
                                                <th>Course</th>
                                                <th>Category</th>
                                                <th>Episodes</th>
                                                <th>Price</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if(count($recentCourses) > 0)
                                                @foreach($recentCourses as $course)
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <div class="stat-icon-wrapper info me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                                                    <i class="bi bi-book"></i>
                                                                </div>
                                                                <div>
                                                                    <h6 class="mb-0">{{ Str::limit($course->title ?? 'Untitled', 30) }}</h6>
                                                                    <small class="text-muted">Created {{ $course->created_at ? $course->created_at->diffForHumans() : 'recently' }}</small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-primary-subtle text-primary">General</span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-info-subtle text-info">
                                                                {{ isset($course->episodes) ? count($course->episodes) : 0 }} episodes
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <strong>${{ number_format($course->price ?? 0, 2) }}</strong>
                                                        </td>
                                                        <td>
                                                            <span class="badge {{ $course->active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                                {{ $course->active ? 'Active' : 'Inactive' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="{{ route('web.courses.course', $course->id) }}" 
                                                                   class="btn btn-sm btn-outline-primary">
                                                                    <i class="bi bi-eye"></i>
                                                                </a>
                                                                <button class="btn btn-sm btn-outline-secondary">
                                                                    <i class="bi bi-pencil"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-outline-danger">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @else
                                                <tr>
                                                    <td colspan="6" class="text-center py-5">
                                                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                                        <p class="text-muted mt-2">No courses available</p>
                                                    </td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="position-fixed bottom-0 end-0 p-4" style="z-index: 100;">
                    <button class="btn btn-primary-modern rounded-circle shadow-lg" 
                            style="width: 60px; height: 60px;"
                            data-bs-toggle="dropdown">
                        <i class="bi bi-plus fs-4"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('web.courses.new') }}"><i class="bi bi-book me-2"></i>New Course</a></li>
                        <li><a class="dropdown-item" href="{{ route('web.categories.new') }}"><i class="bi bi-folder-plus me-2"></i>New Category</a></li>
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#bannerModal"><i class="bi bi-image me-2"></i>Update Banner</a></li>
                    </ul>
                </div>
            </div>
        </main>
    </div>

    <!-- Banner Modal -->
    <div class="modal fade" id="bannerModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Update Main Banner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('api.settings.editMainBanner') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Banner Image</label>
                            <input type="file" class="form-control" name="banner" accept="image/*" required>
                            <small class="text-muted">Recommended size: 1920x400px</small>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary-modern" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary-modern">Upload Banner</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Success/Error Toasts -->
    @if (session('success') || session('error'))
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
            <div class="toast show align-items-center text-white {{ session('success') ? 'bg-success' : 'bg-danger' }} border-0">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi {{ session('success') ? 'bi-check-circle' : 'bi-x-circle' }} me-2"></i>
                        {{ session('success') ?? session('error') }}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
    @endif

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Revenue Chart - with proper cleanup to prevent memory leaks
        let revenueChart = null;
        let chartInitialized = false;
        
        function initRevenueChart() {
            // Prevent multiple initializations
            if (chartInitialized) {
                return;
            }
            
            const ctx = document.getElementById('revenueChart');
            if (!ctx) return;
            
            // Destroy existing chart instance if it exists
            if (revenueChart) {
                revenueChart.destroy();
                revenueChart = null;
            }
            
            const context = ctx.getContext('2d');
            const monthlyData = @json($monthlyEarnings);
            
            const gradient = context.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(102, 126, 234, 0.4)');
            gradient.addColorStop(1, 'rgba(102, 126, 234, 0)');
            
            const labels = Object.keys(monthlyData).map(month => {
                const date = new Date(month + '-01');
                return date.toLocaleDateString('en-US', { month: 'short' });
            });
            
            revenueChart = new Chart(context, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Revenue',
                        data: Object.values(monthlyData),
                        borderColor: '#667eea',
                        backgroundColor: gradient,
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#667eea',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 0 // Disable animations to prevent infinite growth
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            padding: 12,
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#667eea',
                            borderWidth: 1,
                            displayColors: false,
                            callbacks: {
                                label: function(context) {
                                    return 'Revenue: $' + context.parsed.y.toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)',
                                drawBorder: false
                            },
                            ticks: {
                                callback: function(value) {
                                    return '$' + value;
                                },
                                color: '#718096'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#718096'
                            }
                        }
                    }
                }
            });
            
            // Mark as initialized
            chartInitialized = true;
        }
        
        // Initialize chart on page load - use once to prevent multiple calls
        document.addEventListener('DOMContentLoaded', function() {
            if (!chartInitialized) {
                initRevenueChart();
            }
        });
        
        // Clean up chart on page unload
        window.addEventListener('beforeunload', function() {
            if (revenueChart) {
                revenueChart.destroy();
                revenueChart = null;
                chartInitialized = false;
            }
        });
        
        // Additional safety: prevent multiple event listeners
        window.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible' && !chartInitialized) {
                // Only reinitialize if chart was destroyed and page is visible
                setTimeout(() => {
                    if (!chartInitialized) {
                        initRevenueChart();
                    }
                }, 100);
            }
        });

        // Add hover effect to tables and cards
        document.querySelectorAll('.hover-bg').forEach(element => {
            element.addEventListener('mouseenter', function() {
                this.style.backgroundColor = '#f8f9fa';
            });
            element.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });

        // Auto-hide toasts
        setTimeout(function() {
            document.querySelectorAll('.toast').forEach(function(toast) {
                const bsToast = new bootstrap.Toast(toast);
                bsToast.hide();
            });
        }, 5000);

        // Chart option buttons
        document.querySelectorAll('.chart-option-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.chart-option-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>

    <style>
        .hover-bg {
            transition: background-color 0.2s;
            cursor: pointer;
        }
        .hover-bg:hover {
            background-color: #f8f9fa;
        }
        .timeline-item:last-child {
            border-bottom: none !important;
        }
        
        /* Prevent chart canvas from growing infinitely */
        #revenueChart {
            max-width: 100% !important;
            max-height: 400px !important;
            display: block !important;
        }
        
        .chart-container-modern {
            position: relative;
            overflow: hidden;
            max-height: 450px;
        }
    </style>
</body>
</html>