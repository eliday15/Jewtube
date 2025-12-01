@extends('layouts.admin')

@section('title', 'Report Details #' . $report->id)

@section('content')
    <!-- Page Header with Back Button -->
    <div class="mb-4">
        <a href="{{ route('web.reports.index') }}" class="btn btn-sm btn-outline-secondary mb-3">
            <i class="bi bi-arrow-left"></i> Back to Reports
        </a>
        <h2 class="fw-bold mb-2">Report Details #{{ $report->id }}</h2>
        <p class="text-muted">Detailed information about this user-submitted report</p>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Left Column: Report Details -->
        <div class="col-lg-8">
            <!-- Report Information Card -->
            <div class="modern-card mb-4">
                <div class="card-header-modern">
                    <h5 class="mb-0">Report Information</h5>
                </div>
                <div class="card-body-modern">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">Report Type</label>
                            <div>
                                @php
                                    $typeIcons = [
                                        'video' => 'bi-camera-video text-danger',
                                        'comment' => 'bi-chat-left-text text-primary',
                                        'channel' => 'bi-collection-play text-success',
                                        'user' => 'bi-person text-info'
                                    ];
                                @endphp
                                <i class="bi {{ $typeIcons[$report->report_type] ?? 'bi-flag' }}"></i>
                                <strong>{{ ucfirst($report->report_type) }}</strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">Status</label>
                            <div>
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
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="text-muted small mb-1">Report Reason</label>
                            <div class="alert alert-light mb-0">
                                <i class="bi bi-exclamation-circle"></i> <strong>{{ $report->reason }}</strong>
                            </div>
                        </div>
                    </div>

                    @if($report->description)
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label class="text-muted small mb-1">Additional Description</label>
                                <div class="p-3 bg-light rounded">
                                    {{ $report->description }}
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">Submitted On</label>
                            <div>{{ $report->created_at->format('F d, Y \a\t h:i A') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">Last Updated</label>
                            <div>{{ $report->updated_at->format('F d, Y \a\t h:i A') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reporter Information Card -->
            <div class="modern-card mb-4">
                <div class="card-header-modern">
                    <h5 class="mb-0">Reporter Information</h5>
                </div>
                <div class="card-body-modern">
                    @if($report->reportedBy)
                        <div class="d-flex align-items-center mb-3">
                            <div class="me-3">
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                                     style="width: 50px; height: 50px; font-size: 1.5rem;">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                            </div>
                            <div>
                                <h6 class="mb-1">{{ $report->reportedBy->display_name ?? 'Unknown User' }}</h6>
                                <small class="text-muted">{{ $report->reportedBy->email }}</small>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="text-muted small mb-1">User ID</label>
                                <div><code>{{ $report->reportedBy->id }}</code></div>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted small mb-1">Firebase UID</label>
                                <div><code>{{ Str::limit($report->reportedBy->firebase_uid, 20) }}</code></div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle"></i> Reporter account has been deleted
                        </div>
                    @endif
                </div>
            </div>

            <!-- Reported Item Card -->
            <div class="modern-card mb-4">
                <div class="card-header-modern">
                    <h5 class="mb-0">Reported {{ ucfirst($report->report_type) }}</h5>
                </div>
                <div class="card-body-modern">
                    @if($report->report_type === 'video' && $report->video)
                        <div class="row">
                            <div class="col-md-4">
                                @if($report->video->thumbnail_url)
                                    <img src="{{ $report->video->thumbnail_url }}"
                                         alt="Video Thumbnail"
                                         class="img-fluid rounded"
                                         style="max-height: 120px; object-fit: cover;">
                                @else
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                         style="height: 120px;">
                                        <i class="bi bi-camera-video text-muted" style="font-size: 2rem;"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-8">
                                <h6>{{ $report->video->video_title }}</h6>
                                <p class="text-muted small mb-2">{{ Str::limit($report->video->video_description, 150) }}</p>
                                <div class="mt-2">
                                    <span class="badge bg-light text-dark me-2">
                                        <i class="bi bi-eye"></i> {{ number_format($report->video->video_views_count) }} views
                                    </span>
                                    <span class="badge bg-light text-dark me-2">
                                        <i class="bi bi-hand-thumbs-up"></i> {{ $report->video->video_like_count ?? 0 }} likes
                                    </span>
                                    <a href="{{ route('platform.watch', $report->video->id) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-box-arrow-up-right"></i> View Video
                                    </a>
                                </div>
                            </div>
                        </div>
                    @elseif($report->report_type === 'comment' && $report->comment)
                        <div class="p-3 bg-light rounded">
                            <p class="mb-2">{{ $report->comment->comment }}</p>
                            <small class="text-muted">
                                Posted {{ \Carbon\Carbon::parse($report->comment->commentTime)->diffForHumans() }}
                            </small>
                        </div>
                    @elseif($report->report_type === 'channel' && $report->channel)
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                @if($report->channel->channel_profile_image_url)
                                    <img src="{{ $report->channel->channel_profile_image_url }}"
                                         alt="Channel Avatar"
                                         class="rounded-circle"
                                         style="width: 60px; height: 60px; object-fit: cover;">
                                @else
                                    <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center"
                                         style="width: 60px; height: 60px;">
                                        <i class="bi bi-collection-play text-white" style="font-size: 1.5rem;"></i>
                                    </div>
                                @endif
                            </div>
                            <div>
                                <h6 class="mb-1">{{ $report->channel->channel_name }}</h6>
                                <p class="text-muted small mb-2">{{ $report->channel->channel_description }}</p>
                                <a href="{{ route('platform.channel', $report->channel->id) }}"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-box-arrow-up-right"></i> View Channel
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle"></i> The reported {{ $report->report_type }} has been deleted
                        </div>
                    @endif
                </div>
            </div>

            <!-- Resolution History (if resolved/dismissed) -->
            @if(in_array($report->status, ['resolved', 'dismissed']) && $report->resolvedBy)
                <div class="modern-card mb-4">
                    <div class="card-header-modern">
                        <h5 class="mb-0">Resolution History</h5>
                    </div>
                    <div class="card-body-modern">
                        <div class="d-flex align-items-start mb-3">
                            <div class="me-3">
                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center"
                                     style="width: 40px; height: 40px;">
                                    <i class="bi bi-person-check"></i>
                                </div>
                            </div>
                            <div>
                                <h6 class="mb-1">{{ $report->status === 'resolved' ? 'Resolved' : 'Dismissed' }} by Admin</h6>
                                <small class="text-muted">
                                    {{ $report->resolvedBy->name }} on {{ $report->resolved_at->format('F d, Y \a\t h:i A') }}
                                </small>
                            </div>
                        </div>
                        @if($report->admin_notes)
                            <div class="p-3 bg-light rounded">
                                <label class="text-muted small mb-1">Admin Notes:</label>
                                <p class="mb-0">{{ $report->admin_notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Column: Actions -->
        <div class="col-lg-4">
            <!-- Quick Actions Card -->
            <div class="modern-card mb-4 sticky-top" style="top: 20px;">
                <div class="card-header-modern">
                    <h5 class="mb-0">Actions</h5>
                </div>
                <div class="card-body-modern">
                    @if($report->status === 'pending')
                        <button class="btn btn-info w-100 mb-2" onclick="markAsUnderReview()">
                            <i class="bi bi-eye"></i> Mark as Under Review
                        </button>
                    @endif

                    @if(in_array($report->status, ['pending', 'under_review']))
                        <button class="btn btn-success w-100 mb-2" onclick="markAsResolved()">
                            <i class="bi bi-check-circle"></i> Mark as Resolved
                        </button>
                        <button class="btn btn-secondary w-100 mb-2" onclick="markAsDismissed()">
                            <i class="bi bi-x-circle"></i> Dismiss Report
                        </button>
                    @endif

                    <hr>

                    <button class="btn btn-danger w-100" onclick="deleteReport()">
                        <i class="bi bi-trash"></i> Delete Report
                    </button>
                </div>
            </div>

            <!-- Report Metadata Card -->
            <div class="modern-card">
                <div class="card-header-modern">
                    <h5 class="mb-0">Metadata</h5>
                </div>
                <div class="card-body-modern">
                    <div class="mb-3">
                        <label class="text-muted small mb-1">Report ID</label>
                        <div><code>#{{ $report->id }}</code></div>
                    </div>
                    @if($report->firebase_id)
                        <div class="mb-3">
                            <label class="text-muted small mb-1">Firebase ID</label>
                            <div><code class="small">{{ Str::limit($report->firebase_id, 25) }}</code></div>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="text-muted small mb-1">Created</label>
                        <div>{{ $report->created_at->diffForHumans() }}</div>
                        <small class="text-muted">{{ $report->created_at->format('M d, Y h:i A') }}</small>
                    </div>
                    <div>
                        <label class="text-muted small mb-1">Last Updated</label>
                        <div>{{ $report->updated_at->diffForHumans() }}</div>
                        <small class="text-muted">{{ $report->updated_at->format('M d, Y h:i A') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Mark as under review
    function markAsUnderReview() {
        Swal.fire({
            title: 'Mark as Under Review?',
            text: "This will change the status to 'Under Review'",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#0dcaf0',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, mark it!'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('web.reports.under-review', $report->id) }}';

                const csrfField = document.createElement('input');
                csrfField.type = 'hidden';
                csrfField.name = '_token';
                csrfField.value = '{{ csrf_token() }}';
                form.appendChild(csrfField);

                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Mark as resolved
    function markAsResolved() {
        Swal.fire({
            title: 'Mark as Resolved?',
            text: "Please provide resolution notes:",
            input: 'textarea',
            inputPlaceholder: 'Enter resolution notes...',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, resolve it!',
            inputValidator: (value) => {
                if (!value) {
                    return 'Please provide resolution notes!'
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('web.reports.resolved', $report->id) }}';

                const csrfField = document.createElement('input');
                csrfField.type = 'hidden';
                csrfField.name = '_token';
                csrfField.value = '{{ csrf_token() }}';
                form.appendChild(csrfField);

                const notesField = document.createElement('input');
                notesField.type = 'hidden';
                notesField.name = 'admin_notes';
                notesField.value = result.value;
                form.appendChild(notesField);

                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Mark as dismissed
    function markAsDismissed() {
        Swal.fire({
            title: 'Dismiss Report?',
            text: "Please provide a reason for dismissal:",
            input: 'textarea',
            inputPlaceholder: 'Enter dismissal reason...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#6c757d',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, dismiss it!',
            inputValidator: (value) => {
                if (!value) {
                    return 'Please provide a dismissal reason!'
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('web.reports.dismissed', $report->id) }}';

                const csrfField = document.createElement('input');
                csrfField.type = 'hidden';
                csrfField.name = '_token';
                csrfField.value = '{{ csrf_token() }}';
                form.appendChild(csrfField);

                const notesField = document.createElement('input');
                notesField.type = 'hidden';
                notesField.name = 'admin_notes';
                notesField.value = result.value;
                form.appendChild(notesField);

                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Delete report
    function deleteReport() {
        Swal.fire({
            title: 'Delete Report?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('web.reports.destroy', $report->id) }}';

                const csrfField = document.createElement('input');
                csrfField.type = 'hidden';
                csrfField.name = '_token';
                csrfField.value = '{{ csrf_token() }}';
                form.appendChild(csrfField);

                const methodField = document.createElement('input');
                methodField.type = 'hidden';
                methodField.name = '_method';
                methodField.value = 'DELETE';
                form.appendChild(methodField);

                document.body.appendChild(form);
                form.submit();
            }
        });
    }
</script>
@endpush
