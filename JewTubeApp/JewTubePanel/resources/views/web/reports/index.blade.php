@extends('layouts.admin')

@section('title', 'Report Management')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Report Management</h2>
        <p class="text-muted">Review and manage user-submitted reports for videos, comments, channels, and users.</p>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">All Reports</div>
                        <div class="stat-value">{{ $statusCounts['all'] }}</div>
                    </div>
                    <div class="stat-icon-wrapper info">
                        <i class="bi bi-flag-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Pending</div>
                        <div class="stat-value">{{ $statusCounts['pending'] }}</div>
                    </div>
                    <div class="stat-icon-wrapper warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Under Review</div>
                        <div class="stat-value">{{ $statusCounts['under_review'] }}</div>
                    </div>
                    <div class="stat-icon-wrapper info">
                        <i class="bi bi-eye-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Resolved</div>
                        <div class="stat-value">{{ $statusCounts['resolved'] }}</div>
                    </div>
                    <div class="stat-icon-wrapper success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <ul class="nav nav-pills mb-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ request('status', 'all') === 'all' ? 'active' : '' }}"
                       href="{{ route('web.reports.index', array_merge(request()->except('status'), ['status' => 'all'])) }}">
                        All <span class="badge bg-secondary ms-1">{{ $statusCounts['all'] }}</span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ request('status') === 'pending' ? 'active' : '' }}"
                       href="{{ route('web.reports.index', array_merge(request()->except('status'), ['status' => 'pending'])) }}">
                        Pending <span class="badge bg-warning ms-1">{{ $statusCounts['pending'] }}</span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ request('status') === 'under_review' ? 'active' : '' }}"
                       href="{{ route('web.reports.index', array_merge(request()->except('status'), ['status' => 'under_review'])) }}">
                        Under Review <span class="badge bg-info ms-1">{{ $statusCounts['under_review'] }}</span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ request('status') === 'resolved' ? 'active' : '' }}"
                       href="{{ route('web.reports.index', array_merge(request()->except('status'), ['status' => 'resolved'])) }}">
                        Resolved <span class="badge bg-success ms-1">{{ $statusCounts['resolved'] }}</span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ request('status') === 'dismissed' ? 'active' : '' }}"
                       href="{{ route('web.reports.index', array_merge(request()->except('status'), ['status' => 'dismissed'])) }}">
                        Dismissed <span class="badge bg-secondary ms-1">{{ $statusCounts['dismissed'] }}</span>
                    </a>
                </li>
            </ul>

            <!-- Search and Filter Section -->
            <form method="GET" action="{{ route('web.reports.index') }}">
                <input type="hidden" name="status" value="{{ request('status', 'all') }}">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   value="{{ request('search') }}"
                                   class="form-control border-start-0"
                                   placeholder="Search by reporter name, email, or ID...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="type" class="form-select">
                            <option value="all" {{ request('type', 'all') === 'all' ? 'selected' : '' }}>All Types</option>
                            <option value="video" {{ request('type') === 'video' ? 'selected' : '' }}>Video</option>
                            <option value="comment" {{ request('type') === 'comment' ? 'selected' : '' }}>Comment</option>
                            <option value="channel" {{ request('type') === 'channel' ? 'selected' : '' }}>Channel</option>
                            <option value="user" {{ request('type') === 'user' ? 'selected' : '' }}>User</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-modern w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('web.reports.index') }}" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger w-100" onclick="showBulkActionModal()">
                            <i class="bi bi-gear"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Reports Table -->
    <div class="modern-card">
        <div class="card-header-modern d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Reports</h5>
            <div>
                @php
                    $statusBadgeClasses = [
                        'pending' => 'bg-warning text-dark',
                        'under_review' => 'bg-info',
                        'resolved' => 'bg-success',
                        'dismissed' => 'bg-secondary'
                    ];
                    $currentStatus = request('status', 'all');
                @endphp
                <span class="badge {{ $statusBadgeClasses[$currentStatus] ?? 'bg-secondary' }}">
                    {{ $reports->total() }} {{ $currentStatus === 'all' ? 'Total' : ucfirst(str_replace('_', ' ', $currentStatus)) }}
                </span>
            </div>
        </div>
        <div class="card-body-modern p-0">
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th width="5%">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            </th>
                            <th width="8%">ID</th>
                            <th width="12%">Type</th>
                            <th width="18%">Reason</th>
                            <th width="15%">Reported By</th>
                            <th width="17%">Reported Item</th>
                            <th width="10%">Status</th>
                            <th width="10%">Date</th>
                            <th width="5%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reports as $report)
                            <tr id="report-row-{{ $report->id }}">
                                <td>
                                    <input type="checkbox" class="report-checkbox" value="{{ $report->id }}">
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">#{{ $report->id }}</span>
                                </td>
                                <td>
                                    @php
                                        $typeIcons = [
                                            'video' => 'bi-camera-video text-danger',
                                            'comment' => 'bi-chat-left-text text-primary',
                                            'channel' => 'bi-collection-play text-success',
                                            'user' => 'bi-person text-info'
                                        ];
                                    @endphp
                                    <i class="bi {{ $typeIcons[$report->report_type] ?? 'bi-flag' }}"></i>
                                    {{ ucfirst($report->report_type) }}
                                </td>
                                <td>
                                    <strong>{{ $report->reason }}</strong>
                                    @if($report->description)
                                        <br><small class="text-muted">{{ Str::limit($report->description, 50) }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($report->reportedBy)
                                        <div>{{ $report->reportedBy->display_name ?? $report->reportedBy->email }}</div>
                                        <small class="text-muted">{{ $report->reportedBy->email }}</small>
                                    @else
                                        <span class="text-muted">User Deleted</span>
                                    @endif
                                </td>
                                <td>
                                    @if($report->report_type === 'video' && $report->video)
                                        <small class="text-muted">{{ Str::limit($report->video->video_title, 30) }}</small>
                                    @elseif($report->report_type === 'comment' && $report->comment)
                                        <small class="text-muted">{{ Str::limit($report->comment->comment, 30) }}</small>
                                    @elseif($report->report_type === 'channel' && $report->channel)
                                        <small class="text-muted">{{ Str::limit($report->channel->channel_name, 30) }}</small>
                                    @else
                                        <span class="text-muted">Item Deleted</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $statusColors = [
                                            'pending' => 'warning',
                                            'under_review' => 'info',
                                            'resolved' => 'success',
                                            'dismissed' => 'secondary'
                                        ];
                                    @endphp
                                    <span class="badge bg-{{ $statusColors[$report->status] }}">
                                        {{ ucfirst(str_replace('_', ' ', $report->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $report->created_at->format('M d, Y') }}<br>
                                        {{ $report->created_at->format('h:i A') }}
                                    </small>
                                </td>
                                <td>
                                    <a href="{{ route('web.reports.show', $report->id) }}"
                                       class="btn btn-sm btn-primary"
                                       title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <i class="bi bi-flag text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No reports found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($reports->hasPages())
            <div class="card-footer bg-white border-top">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        Showing {{ $reports->firstItem() }} to {{ $reports->lastItem() }} of {{ $reports->total() }} reports
                    </div>
                    <div>
                        {{ $reports->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Toggle select all
    function toggleSelectAll() {
        const checkboxes = document.querySelectorAll('.report-checkbox');
        const selectAll = document.getElementById('selectAll');
        checkboxes.forEach(cb => cb.checked = selectAll.checked);
    }

    // Show bulk action modal
    function showBulkActionModal() {
        const checkboxes = document.querySelectorAll('.report-checkbox:checked');
        const ids = Array.from(checkboxes).map(cb => cb.value);

        if (ids.length === 0) {
            Swal.fire('No Selection', 'Please select reports to perform bulk actions', 'info');
            return;
        }

        Swal.fire({
            title: 'Bulk Action',
            text: `Select action for ${ids.length} selected report(s):`,
            icon: 'question',
            showCancelButton: true,
            showDenyButton: true,
            showCloseButton: true,
            confirmButtonText: 'Mark as Under Review',
            denyButtonText: 'Mark as Resolved',
            cancelButtonText: 'Mark as Dismissed',
            confirmButtonColor: '#0dcaf0',
            denyButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            let action = '';
            if (result.isConfirmed) {
                action = 'mark_review';
            } else if (result.isDenied) {
                action = 'mark_resolved';
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                action = 'mark_dismissed';
            } else {
                return;
            }

            // Ask for admin notes if resolving or dismissing
            if (action === 'mark_resolved' || action === 'mark_dismissed') {
                Swal.fire({
                    title: 'Admin Notes',
                    text: 'Optional: Add notes about this action',
                    input: 'textarea',
                    inputPlaceholder: 'Enter admin notes...',
                    showCancelButton: true,
                    confirmButtonText: 'Confirm',
                }).then((notesResult) => {
                    if (notesResult.isConfirmed) {
                        performBulkAction(action, ids, notesResult.value);
                    }
                });
            } else {
                performBulkAction(action, ids, null);
            }
        });
    }

    // Perform bulk action
    function performBulkAction(action, ids, notes) {
        fetch('/reports/bulk-action', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                action: action,
                report_ids: ids,
                admin_notes: notes
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success || response.ok) {
                Swal.fire('Success!', 'Bulk action completed successfully', 'success').then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error!', data.message || 'Failed to perform bulk action', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error!', 'Failed to perform bulk action', 'error');
        });
    }
</script>
@endpush
