@extends('layouts.admin')

@section('title', 'Video Approval')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Video Approval</h2>
        <p class="text-muted">Review and manage video approval requests.</p>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Videos</div>
                        <div class="stat-value">{{ $videos->total() }}</div>
                    </div>
                    <div class="stat-icon-wrapper primary">
                        <i class="bi bi-camera-video-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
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
        <div class="col-md-4">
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
    </div>

    <!-- Filter Tabs -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <ul class="nav nav-pills mb-3">
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'pending' ? 'active' : '' }}"
                       href="{{ route('web.reviews.videos.index', ['status' => 'pending']) }}">
                        <i class="bi bi-clock"></i> Pending ({{ $statusCounts['pending'] ?? 0 }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'approved' ? 'active' : '' }}"
                       href="{{ route('web.reviews.videos.index', ['status' => 'approved']) }}">
                        <i class="bi bi-check-circle"></i> Approved ({{ $statusCounts['approved'] ?? 0 }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ !in_array($status, ['pending', 'approved']) ? 'active' : '' }}"
                       href="{{ route('web.reviews.videos.index') }}">
                        <i class="bi bi-grid"></i> All Videos
                    </a>
                </li>
            </ul>

            <form method="GET" action="{{ route('web.reviews.videos.index') }}">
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
                                   placeholder="Search by video title or description...">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-modern w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('web.reviews.videos.index', ['status' => $status]) }}"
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

    <!-- Videos Table -->
    <div class="modern-card">
        <div class="card-header-modern d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                @if($status === 'pending')
                    Pending Videos
                @elseif($status === 'approved')
                    Approved Videos
                @else
                    All Videos
                @endif
            </h5>
            <div>
                @php
                    $badgeClass = match($status) {
                        'approved' => 'bg-success',
                        'pending' => 'bg-warning text-dark',
                        default => 'bg-primary'
                    };
                @endphp
                <span class="badge {{ $badgeClass }}">{{ $videos->total() }} Total</span>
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
                            <th width="40%">Video</th>
                            <th width="15%">Channel</th>
                            <th width="10%">Views</th>
                            <th width="10%">Status</th>
                            <th width="10%">Uploaded</th>
                            <th width="10%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($videos as $video)
                            <tr id="video-row-{{ $video->id }}">
                                @if($status === 'pending')
                                    <td>
                                        <input type="checkbox" class="video-checkbox" value="{{ $video->id }}">
                                    </td>
                                @endif
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $video->getThumbnailUrl() }}"
                                             alt="{{ $video->getTitle() }}"
                                             class="rounded me-3"
                                             style="width: 120px; height: 68px; object-fit: cover;">
                                        <div>
                                            <h6 class="mb-0">{{ Str::limit($video->getTitle(), 50) }}</h6>
                                            <small class="text-muted">{{ Str::limit($video->description, 80) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($video->channel)
                                        <div class="d-flex align-items-center">
                                            <img src="{{ $video->channel->getProfileImageUrl() }}"
                                                 alt="{{ $video->channel->channel_name }}"
                                                 class="rounded-circle me-2"
                                                 style="width: 30px; height: 30px; object-fit: cover;">
                                            <small>{{ Str::limit($video->channel->channel_name, 20) }}</small>
                                        </div>
                                    @else
                                        <small class="text-muted">Unknown</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ number_format($video->view_count ?? 0) }}</span>
                                </td>
                                <td>
                                    @if($video->is_public)
                                        <span class="badge bg-success">Public</span>
                                    @else
                                        <span class="badge bg-secondary">Private</span>
                                    @endif
                                    @if($video->trashed())
                                        <span class="badge bg-danger">Deleted</span>
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $video->created_at ? $video->created_at->format('M d, Y') : 'N/A' }}
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @if($status === 'pending')
                                            <button class="btn btn-sm btn-success" title="Approve"
                                                    onclick="approveVideo({{ $video->id }})">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" title="Reject"
                                                    onclick="rejectVideo({{ $video->id }})">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        @elseif($video->trashed())
                                            <button class="btn btn-sm btn-success" title="Restore"
                                                    onclick="restoreVideo({{ $video->id }})">
                                                <i class="bi bi-arrow-clockwise"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" title="Permanently Delete"
                                                    onclick="forceDeleteVideo({{ $video->id }})">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        @else
                                            <button class="btn btn-sm btn-outline-danger" title="Delete"
                                                    onclick="deleteVideo({{ $video->id }})">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $status === 'pending' ? '7' : '6' }}" class="text-center py-5">
                                    <i class="bi bi-camera-video text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No videos found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($videos->hasPages())
            <div class="card-footer bg-white border-top">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        Showing {{ $videos->firstItem() }} to {{ $videos->lastItem() }} of {{ $videos->total() }} videos
                    </div>
                    <div>
                        {{ $videos->appends(['status' => $status, 'search' => $search])->links('pagination::bootstrap-5') }}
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
        const checkboxes = document.querySelectorAll('.video-checkbox');
        const selectAll = document.getElementById('selectAll');
        checkboxes.forEach(cb => cb.checked = selectAll.checked);
    }

    // Approve video
    function approveVideo(videoId) {
        Swal.fire({
            title: 'Approve Video?',
            text: "This video will be published and visible to all users.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/videos/${videoId}/approve`, {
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
                    Swal.fire('Error!', 'Failed to approve video', 'error');
                });
            }
        });
    }

    // Reject video
    function rejectVideo(videoId) {
        Swal.fire({
            title: 'Reject Video?',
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
                        <input class="form-check-input" type="checkbox" value="Low quality" id="reason4">
                        <label class="form-check-label" for="reason4">Low quality</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Other" id="reason5">
                        <label class="form-check-label" for="reason5">Other</label>
                    </div>
                    <textarea id="otherReason" class="form-control mt-2" placeholder="Specify other reason..."></textarea>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Reject Video',
            preConfirm: () => {
                const reasons = [];
                document.querySelectorAll('.form-check-input:checked').forEach(cb => {
                    reasons.push(cb.value);
                });
                const otherReason = document.getElementById('otherReason').value;
                if (document.getElementById('reason5').checked && otherReason) {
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
                fetch(`/reviews/videos/${videoId}/reject`, {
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
                    Swal.fire('Error!', 'Failed to reject video', 'error');
                });
            }
        });
    }

    // Delete video
    function deleteVideo(videoId) {
        Swal.fire({
            title: 'Delete Video?',
            text: "This video will be moved to trash.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/videos/${videoId}`, {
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
                    Swal.fire('Error!', 'Failed to delete video', 'error');
                });
            }
        });
    }

    // Restore video
    function restoreVideo(videoId) {
        Swal.fire({
            title: 'Restore Video?',
            text: "This video will be restored from trash.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, restore it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/videos/${videoId}/restore`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Restored!', data.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to restore video', 'error');
                });
            }
        });
    }

    // Force delete video
    function forceDeleteVideo(videoId) {
        Swal.fire({
            title: 'Permanently Delete?',
            text: "This action cannot be undone! Video will be permanently deleted.",
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete permanently!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/videos/${videoId}/force-destroy`, {
                    method: 'POST',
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
                    Swal.fire('Error!', 'Failed to permanently delete video', 'error');
                });
            }
        });
    }

    // Bulk approve
    function bulkApprove() {
        const checkboxes = document.querySelectorAll('.video-checkbox:checked');
        const ids = Array.from(checkboxes).map(cb => cb.value);

        if (ids.length === 0) {
            Swal.fire('No Selection', 'Please select videos to approve', 'info');
            return;
        }

        Swal.fire({
            title: 'Bulk Approve?',
            text: `Approve ${ids.length} selected video(s)?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve them!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('/reviews/videos/bulk-approve', {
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
                    Swal.fire('Error!', 'Failed to bulk approve videos', 'error');
                });
            }
        });
    }
</script>
@endpush
