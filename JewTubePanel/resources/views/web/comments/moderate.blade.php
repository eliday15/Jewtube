@extends('layouts.admin')

@section('title', 'Comment Moderation')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Comment Moderation</h2>
        <p class="text-muted">Review and moderate user comments submitted for approval.</p>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Pending Comments</div>
                        <div class="stat-value">{{ $comments->total() }}</div>
                    </div>
                    <div class="stat-icon-wrapper warning">
                        <i class="bi bi-chat-dots-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Pages</div>
                        <div class="stat-value">{{ $comments->lastPage() }}</div>
                    </div>
                    <div class="stat-icon-wrapper info">
                        <i class="bi bi-files"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Current Page</div>
                        <div class="stat-value">{{ $comments->currentPage() }}</div>
                    </div>
                    <div class="stat-icon-wrapper success">
                        <i class="bi bi-file-earmark-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <form method="GET" action="{{ route('web.reviews.comments.index') }}">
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
                                   placeholder="Search by comment text...">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-modern w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('web.reviews.comments.index') }}" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-success w-100" onclick="bulkApprove()">
                            <i class="bi bi-check-all"></i> Bulk Approve
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Comments Table -->
    <div class="modern-card">
        <div class="card-header-modern d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Pending Comments</h5>
            <div>
                <span class="badge bg-warning text-dark">{{ $comments->total() }} Pending</span>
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
                            <th width="40%">Comment</th>
                            <th width="15%">User</th>
                            <th width="15%">Video</th>
                            <th width="10%">Date</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($comments as $comment)
                            <tr id="comment-row-{{ $comment->id }}">
                                <td>
                                    <input type="checkbox" class="comment-checkbox" value="{{ $comment->id }}">
                                </td>
                                <td>
                                    <div class="comment-text">
                                        {{ Str::limit($comment->comment_text, 150) }}
                                    </div>
                                    @if($comment->like_count > 0)
                                        <small class="text-muted">
                                            <i class="bi bi-hand-thumbs-up"></i> {{ $comment->like_count }} likes
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">{{ $comment->user->display_name ?? 'User #' . $comment->user_id }}</small>
                                </td>
                                <td>
                                    <small class="text-muted">{{ Str::limit($comment->video->video_title ?? 'Video #' . $comment->video_id, 20) }}</small>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $comment->created_at->format('M d, Y') }}
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-success" title="Approve"
                                                onclick="approveComment('{{ $comment->id }}')">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" title="Reject"
                                                onclick="rejectComment('{{ $comment->id }}')">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"
                                                onclick="deleteComment('{{ $comment->id }}')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-chat-dots text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No pending comments found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($comments->hasPages())
            <div class="card-footer bg-white border-top">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        Showing {{ $comments->firstItem() }} to {{ $comments->lastItem() }} of {{ $comments->total() }} comments
                    </div>
                    <div>
                        {{ $comments->appends(['search' => $search])->links('pagination::bootstrap-5') }}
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
        const checkboxes = document.querySelectorAll('.comment-checkbox');
        const selectAll = document.getElementById('selectAll');
        checkboxes.forEach(cb => cb.checked = selectAll.checked);
    }

    // Approve comment
    function approveComment(commentId) {
        Swal.fire({
            title: 'Approve Comment?',
            text: "This comment will be published and visible to all users.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/comments/${commentId}/approve`, {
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
                            document.getElementById(`comment-row-${commentId}`).remove();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to approve comment', 'error');
                });
            }
        });
    }

    // Reject comment
    function rejectComment(commentId) {
        Swal.fire({
            title: 'Reject Comment?',
            text: "Please provide a reason for rejection:",
            input: 'textarea',
            inputPlaceholder: 'Enter rejection reason...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, reject it!',
            inputValidator: (value) => {
                if (!value) {
                    return 'You need to provide a reason!'
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/comments/${commentId}/reject`, {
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
                        Swal.fire('Rejected!', data.message, 'success').then(() => {
                            document.getElementById(`comment-row-${commentId}`).remove();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to reject comment', 'error');
                });
            }
        });
    }

    // Delete comment
    function deleteComment(commentId) {
        Swal.fire({
            title: 'Delete Comment?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/reviews/comments/${commentId}`, {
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
                            document.getElementById(`comment-row-${commentId}`).remove();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error!', 'Failed to delete comment', 'error');
                });
            }
        });
    }

    // Bulk approve
    function bulkApprove() {
        const checkboxes = document.querySelectorAll('.comment-checkbox:checked');
        const ids = Array.from(checkboxes).map(cb => cb.value);

        if (ids.length === 0) {
            Swal.fire('No Selection', 'Please select comments to approve', 'info');
            return;
        }

        Swal.fire({
            title: 'Bulk Approve?',
            text: `Approve ${ids.length} selected comment(s)?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve them!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('/reviews/comments/bulk-approve', {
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
                    Swal.fire('Error!', 'Failed to bulk approve comments', 'error');
                });
            }
        });
    }
</script>
@endpush
