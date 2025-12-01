@extends('layouts.admin')

@section('title', 'Channel Approval')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Channel Approval</h2>
        <p class="text-muted">Review and manage channel approval requests.</p>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Channels</div>
                        <div class="stat-value">{{ $channels->total() }}</div>
                    </div>
                    <div class="stat-icon-wrapper primary">
                        <i class="bi bi-collection-play-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Pending</div>
                        <div class="stat-value">{{ $statusCounts['pending'] ?? 0 }}</div>
                    </div>
                    <div class="stat-icon-wrapper warning">
                        <i class="bi bi-clock-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Approved</div>
                        <div class="stat-value">{{ $statusCounts['approved'] ?? 0 }}</div>
                    </div>
                    <div class="stat-icon-wrapper success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Rejected</div>
                        <div class="stat-value">{{ $statusCounts['rejected'] ?? 0 }}</div>
                    </div>
                    <div class="stat-icon-wrapper danger">
                        <i class="bi bi-x-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <ul class="nav nav-pills mb-3">
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'pending' ? 'active' : '' }}"
                       href="{{ route('web.reviews.channels.index', ['status' => 'pending']) }}">
                        <i class="bi bi-clock"></i> Pending ({{ $statusCounts['pending'] ?? 0 }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'approved' ? 'active' : '' }}"
                       href="{{ route('web.reviews.channels.index', ['status' => 'approved']) }}">
                        <i class="bi bi-check-circle"></i> Approved ({{ $statusCounts['approved'] ?? 0 }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'rejected' ? 'active' : '' }}"
                       href="{{ route('web.reviews.channels.index', ['status' => 'rejected']) }}">
                        <i class="bi bi-x-circle"></i> Rejected ({{ $statusCounts['rejected'] ?? 0 }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'suspended' ? 'active' : '' }}"
                       href="{{ route('web.reviews.channels.index', ['status' => 'suspended']) }}">
                        <i class="bi bi-pause-circle"></i> Suspended ({{ $statusCounts['suspended'] ?? 0 }})
                    </a>
                </li>
            </ul>

            <form method="GET" action="{{ route('web.reviews.channels.index') }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   value="{{ $search }}"
                                   class="form-control border-start-0"
                                   placeholder="Search by channel name or description...">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-modern w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('web.reviews.channels.index', ['status' => $status]) }}"
                           class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                    @if($status === 'pending')
                        <div class="col-md-2">
                            <button type="button" class="btn btn-success w-100" onclick="bulkApprove()">
                                <i class="bi bi-check-all"></i> Bulk Approve
                            </button>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Channels Table -->
    <div class="modern-card">
        <div class="card-header-modern d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                @if($status === 'pending')
                    Pending Channels
                @elseif($status === 'approved')
                    Approved Channels
                @elseif($status === 'rejected')
                    Rejected Channels
                @else
                    Suspended Channels
                @endif
            </h5>
            <div>
                @php
                    $badgeClass = match($status) {
                        'approved' => 'bg-success',
                        'rejected' => 'bg-danger',
                        'suspended' => 'bg-secondary',
                        default => 'bg-warning text-dark'
                    };
                @endphp
                <span class="badge {{ $badgeClass }}">{{ $channels->total() }} Total</span>
            </div>
        </div>
        <div class="card-body-modern p-0">
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            @if($status === 'pending')
                                <th width="5%">
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                </th>
                            @endif
                            <th width="35%">Channel</th>
                            <th width="15%">Owner</th>
                            <th width="10%">Videos</th>
                            <th width="10%">Subscribers</th>
                            <th width="10%">Created</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($channels as $channel)
                            <tr id="channel-row-{{ $channel->id }}">
                                @if($status === 'pending')
                                    <td>
                                        <input type="checkbox" class="channel-checkbox" value="{{ $channel->id }}">
                                    </td>
                                @endif
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $channel->getProfileImageUrl() }}"
                                             alt="{{ $channel->channel_name }}"
                                             class="rounded me-3"
                                             style="width: 50px; height: 50px; object-fit: cover;">
                                        <div>
                                            <h6 class="mb-0">{{ $channel->channel_name }}</h6>
                                            <small class="text-muted">{{ Str::limit($channel->description, 60) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted">ID: {{ $channel->owner_id }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $channel->video_count ?? 0 }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-primary">{{ number_format($channel->subscriber_count ?? 0) }}</span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $channel->created_at ? $channel->created_at->format('M d, Y') : 'N/A' }}
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @if($status === 'pending')
                                            <button class="btn btn-sm btn-success" title="Approve"
                                                    onclick="approveChannel({{ $channel->id }})">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" title="Reject"
                                                    onclick="rejectChannel({{ $channel->id }})">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        @elseif($status === 'approved')
                                            <button class="btn btn-sm btn-warning" title="Suspend"
                                                    onclick="suspendChannel({{ $channel->id }})">
                                                <i class="bi bi-pause"></i>
                                            </button>
                                        @elseif($status === 'rejected')
                                            <button class="btn btn-sm btn-success" title="Re-approve"
                                                    onclick="approveChannel({{ $channel->id }})">
                                                <i class="bi bi-arrow-clockwise"></i>
                                            </button>
                                        @endif
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"
                                                onclick="deleteChannel({{ $channel->id }})">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $status === 'pending' ? '7' : '6' }}" class="text-center py-5">
                                    <i class="bi bi-collection-play text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No channels found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($channels->hasPages())
            <div class="card-footer bg-white border-top">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        Showing {{ $channels->firstItem() }} to {{ $channels->lastItem() }} of {{ $channels->total() }} channels
                    </div>
                    <div>
                        {{ $channels->appends(['status' => $status, 'search' => $search])->links('pagination::bootstrap-5') }}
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
        const checkboxes = document.querySelectorAll('.channel-checkbox');
        const selectAll = document.getElementById('selectAll');
        checkboxes.forEach(cb => cb.checked = selectAll.checked);
    }

    // Approve channel
    function approveChannel(channelId) {
        Swal.fire({
            title: 'Approve Channel?',
            text: "This channel will be published and visible to all users.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/channels/${channelId}/approve`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Approved!', data.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to approve channel', 'error');
                });
            }
        });
    }

    // Reject channel
    function rejectChannel(channelId) {
        Swal.fire({
            title: 'Reject Channel?',
            html: `
                <p>Please select reason(s) for rejection:</p>
                <div class="text-start">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Inappropriate content" id="reason1">
                        <label class="form-check-label" for="reason1">Inappropriate content</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Copyright infringement" id="reason2">
                        <label class="form-check-label" for="reason2">Copyright infringement</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Spam or misleading" id="reason3">
                        <label class="form-check-label" for="reason3">Spam or misleading</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Other" id="reason4">
                        <label class="form-check-label" for="reason4">Other</label>
                    </div>
                    <textarea id="otherReason" class="form-control mt-2" placeholder="Specify other reason..."></textarea>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Reject Channel',
            preConfirm: () => {
                const reasons = [];
                document.querySelectorAll('.form-check-input:checked').forEach(cb => {
                    reasons.push(cb.value);
                });
                const otherReason = document.getElementById('otherReason').value;
                if (document.getElementById('reason4').checked && otherReason) {
                    reasons.push(otherReason);
                }
                if (reasons.length === 0) {
                    Swal.showValidationMessage('Please select at least one reason');
                    return false;
                }
                return reasons;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/channels/${channelId}/reject`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ reasons: result.value })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Rejected!', data.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to reject channel', 'error');
                });
            }
        });
    }

    // Suspend channel
    function suspendChannel(channelId) {
        Swal.fire({
            title: 'Suspend Channel?',
            text: "Channel will be temporarily disabled. Enter suspension reason:",
            input: 'textarea',
            inputPlaceholder: 'Enter suspension reason...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Suspend',
            inputValidator: (value) => {
                if (!value) {
                    return 'You need to provide a reason!'
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/channels/${channelId}/suspend`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ reason: result.value })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Suspended!', data.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to suspend channel', 'error');
                });
            }
        });
    }

    // Delete channel
    function deleteChannel(channelId) {
        Swal.fire({
            title: 'Delete Channel?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/channels/${channelId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Deleted!', data.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to delete channel', 'error');
                });
            }
        });
    }

    // Bulk approve
    function bulkApprove() {
        const checkboxes = document.querySelectorAll('.channel-checkbox:checked');
        const ids = Array.from(checkboxes).map(cb => cb.value);

        if (ids.length === 0) {
            Swal.fire('No Selection', 'Please select channels to approve', 'info');
            return;
        }

        Swal.fire({
            title: 'Bulk Approve?',
            text: `Approve ${ids.length} selected channel(s)?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve them!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('/reviews/channels/bulk-approve', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ids: ids })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Success!', data.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to bulk approve channels', 'error');
                });
            }
        });
    }
</script>
@endpush
