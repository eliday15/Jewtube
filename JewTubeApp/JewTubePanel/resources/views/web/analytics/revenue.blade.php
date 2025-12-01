@extends('layouts.admin')

@section('title', 'Revenue Analytics')
@section('page-title', 'Revenue Analytics')
@section('breadcrumb', 'Analytics / Revenue')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Revenue Analytics</h2>
        <p class="text-muted">Track your revenue performance and financial metrics.</p>
    </div>

    <!-- Date Range Filter -->
    <div class="mb-4">
        <div class="btn-group" role="group">
            <a href="{{ route('web.analytics.revenue', ['range' => '7days']) }}" 
               class="btn {{ $range == '7days' ? 'btn-primary-modern' : 'btn-outline-secondary' }}">
                7 Days
            </a>
            <a href="{{ route('web.analytics.revenue', ['range' => '30days']) }}" 
               class="btn {{ $range == '30days' ? 'btn-primary-modern' : 'btn-outline-secondary' }}">
                30 Days
            </a>
            <a href="{{ route('web.analytics.revenue', ['range' => '90days']) }}" 
               class="btn {{ $range == '90days' ? 'btn-primary-modern' : 'btn-outline-secondary' }}">
                90 Days
            </a>
            <a href="{{ route('web.analytics.revenue', ['range' => 'year']) }}" 
               class="btn {{ $range == 'year' ? 'btn-primary-modern' : 'btn-outline-secondary' }}">
                1 Year
            </a>
        </div>
    </div>

    <!-- Revenue Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-value">${{ number_format($totalRevenue, 2) }}</div>
                        <div class="stat-change positive">
                            <i class="bi bi-arrow-up"></i> 12.5%
                        </div>
                    </div>
                    <div class="stat-icon-wrapper success">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Monthly Revenue</div>
                        <div class="stat-value">${{ number_format($monthlyRevenue, 2) }}</div>
                        <div class="stat-change positive">
                            <i class="bi bi-arrow-up"></i> 8.3%
                        </div>
                    </div>
                    <div class="stat-icon-wrapper primary">
                        <i class="bi bi-calendar-month"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Avg Order Value</div>
                        <div class="stat-value">${{ number_format($averageOrderValue, 2) }}</div>
                        <div class="stat-change negative">
                            <i class="bi bi-arrow-down"></i> 2.1%
                        </div>
                    </div>
                    <div class="stat-icon-wrapper info">
                        <i class="bi bi-cart-check"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Transactions</div>
                        <div class="stat-value">{{ number_format($totalTransactions) }}</div>
                        <div class="stat-change positive">
                            <i class="bi bi-arrow-up"></i> 15.7%
                        </div>
                    </div>
                    <div class="stat-icon-wrapper warning">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Chart -->
    <div class="modern-card mb-4">
        <div class="card-header-modern">
            <h5 class="mb-0">Revenue Trend</h5>
        </div>
        <div class="card-body-modern">
            <canvas id="revenueChart" height="80"></canvas>
        </div>
    </div>

    <div class="row">
        <!-- Top Performing Courses -->
        <div class="col-lg-6 mb-4">
            <div class="modern-card h-100">
                <div class="card-header-modern">
                    <h5 class="mb-0">Top Performing Courses</h5>
                </div>
                <div class="card-body-modern">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Sales</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topCourses as $course)
                                    <tr>
                                        <td>
                                            <h6 class="mb-0">{{ Str::limit($course->title, 30) }}</h6>
                                            <small class="text-muted">${{ $course->price }}</small>
                                        </td>
                                        <td>{{ $course->sales }}</td>
                                        <td class="fw-bold">${{ number_format($course->revenue, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue by Category -->
        <div class="col-lg-6 mb-4">
            <div class="modern-card h-100">
                <div class="card-header-modern">
                    <h5 class="mb-0">Revenue by Category</h5>
                </div>
                <div class="card-body-modern">
                    <canvas id="categoryChart"></canvas>
                    <div class="mt-3">
                        @foreach($revenueByCategory as $category)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">{{ $category['category'] }}</span>
                                <strong>${{ number_format($category['revenue'], 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Section -->
    <div class="modern-card">
        <div class="card-body-modern">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-1">Export Revenue Report</h5>
                    <p class="text-muted mb-0">Download detailed revenue reports in various formats.</p>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </button>
                    <button class="btn btn-outline-success ms-2">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </button>
                    <button class="btn btn-outline-info ms-2">
                        <i class="bi bi-file-earmark-text"></i> CSV
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .stat-change {
        font-size: 0.875rem;
        font-weight: 600;
        margin-top: 0.25rem;
    }
    
    .stat-change.positive {
        color: #28a745;
    }
    
    .stat-change.negative {
        color: #dc3545;
    }
    
    .stat-change i {
        font-size: 0.75rem;
    }
</style>
@endpush

@push('scripts')
<script>
    // Revenue Trend Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    const revenueData = @json($dailyRevenue);
    
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: revenueData.map(d => d.date),
            datasets: [{
                label: 'Revenue',
                data: revenueData.map(d => d.revenue),
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return '$' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                },
                x: {
                    display: false
                }
            }
        }
    });
    
    // Category Pie Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    const categoryData = @json($revenueByCategory);
    
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: categoryData.map(c => c.category),
            datasets: [{
                data: categoryData.map(c => c.revenue),
                backgroundColor: [
                    '#667eea',
                    '#764ba2',
                    '#f093fb',
                    '#4facfe',
                    '#00f2fe'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': $' + context.parsed.toFixed(2);
                        }
                    }
                }
            }
        }
    });
</script>
@endpush