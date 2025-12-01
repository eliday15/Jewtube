@extends('layouts.admin')

@section('title', 'Episodes')
@section('page-title', 'Episodes Management')
@section('breadcrumb', 'Episodes')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Episode Management</h2>
        <p class="text-muted">Manage all episodes across your courses. Episodes are the core content units of your educational platform.</p>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Episodes</div>
                        <div class="stat-value">{{ $totalEpisodes }}</div>
                    </div>
                    <div class="stat-icon-wrapper primary">
                        <i class="bi bi-play-btn-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Duration</div>
                        <div class="stat-value">{{ floor($totalDuration / 3600) }}h {{ floor(($totalDuration % 3600) / 60) }}m</div>
                    </div>
                    <div class="stat-icon-wrapper success">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Avg Duration</div>
                        <div class="stat-value">{{ floor($averageDuration / 60) }} min</div>
                    </div>
                    <div class="stat-icon-wrapper info">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Active Courses</div>
                        <div class="stat-value">{{ $courses->count() }}</div>
                    </div>
                    <div class="stat-icon-wrapper warning">
                        <i class="bi bi-book"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <form method="GET" action="{{ route('web.episodes.index') }}">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" 
                                   name="search" 
                                   value="{{ $search }}" 
                                   class="form-control border-start-0" 
                                   placeholder="Search episodes...">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="course" class="form-select" onchange="this.form.submit()">
                            <option value="">All Courses</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}" {{ request('course') == $course->id ? 'selected' : '' }}>
                                    {{ $course->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-modern w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('web.episodes.index') }}" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($selectedCourse)
        <!-- Selected Course Info -->
        <div class="modern-card mb-4">
            <div class="card-body-modern">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">{{ $selectedCourse->title }}</h5>
                        <p class="text-muted mb-0">{{ $episodes->count() }} episodes in this course</p>
                    </div>
                    <a href="{{ route('web.episodes.new', $selectedCourse->id) }}" class="btn btn-primary-modern">
                        <i class="bi bi-plus-circle"></i> Add Episode
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- Episodes Grid/List -->
    <div class="modern-card">
        <div class="card-header-modern d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Episodes</h5>
            <div>
                @if(!$selectedCourse && $courses->count() > 0)
                    <div class="dropdown">
                        <button class="btn btn-primary-modern btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-plus-circle"></i> Add Episode to Course
                        </button>
                        <ul class="dropdown-menu">
                            @foreach($courses as $course)
                                <li>
                                    <a class="dropdown-item" href="{{ route('web.episodes.new', $course->id) }}">
                                        <i class="bi bi-book me-2"></i> {{ $course->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
        <div class="card-body-modern p-0">
            @if($episodes->count() > 0)
                <div class="table-responsive">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="10%">Thumbnail</th>
                                <th width="25%">Title</th>
                                <th width="20%">Course</th>
                                <th width="15%">Duration</th>
                                <th width="10%">Order</th>
                                <th width="15%">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($episodes as $index => $episode)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        @if($episode->thumbnail_path ?? null)
                                            @php
                                                // Always use S3
                                                $s3Service = app(\App\Services\Api\S3Service::class);
                                                $thumbnailUrl = $s3Service->generateTemporaryUrl($episode->thumbnail_path, '1 hour');
                                            @endphp
                                            <img src="{{ $thumbnailUrl }}" 
                                                 alt="{{ $episode->title }}" 
                                                 class="rounded"
                                                 style="width: 60px; height: 40px; object-fit: cover;"
                                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'bg-secondary rounded d-flex align-items-center justify-content-center\' style=\'width: 60px; height: 40px;\'><i class=\'bi bi-play-btn text-white\'></i></div>';">
                                        @else
                                            <div class="bg-secondary rounded d-flex align-items-center justify-content-center"
                                                 style="width: 60px; height: 40px;">
                                                <i class="bi bi-play-btn text-white"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <h6 class="mb-0">{{ $episode->title }}</h6>
                                        @if($episode->description)
                                            <small class="text-muted">{{ Str::limit($episode->description, 50) }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($episode->course ?? null)
                                            <span class="badge bg-primary-subtle text-primary">
                                                {{ $episode->course->title }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            @if($episode->duration ?? null)
                                                {{ floor($episode->duration / 60) }}:{{ str_pad($episode->duration % 60, 2, '0', STR_PAD_LEFT) }}
                                            @else
                                                -
                                            @endif
                                        </small>
                                    </td>
                                    <td>
                                        @if($episode->course ?? null)
                                            @php
                                                $order = json_decode($episode->course->episode_order ?? '[]', true);
                                                $position = array_search($episode->id, $order);
                                            @endphp
                                            <span class="badge bg-secondary">
                                                {{ $position !== false ? $position + 1 : '-' }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('web.episodes.show', $episode->id) }}" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{{ route('web.episodes.edit', $episode->id) }}" 
                                               class="btn btn-sm btn-outline-secondary" 
                                               title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    title="Delete"
                                                    onclick="deleteEpisode('{{ $episode->id }}')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="bi bi-play-btn text-muted" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">No Episodes Found</h5>
                    <p class="text-muted">
                        @if($selectedCourse)
                            This course doesn't have any episodes yet.
                        @elseif($search)
                            No episodes match your search criteria.
                        @else
                            Start by adding episodes to your courses.
                        @endif
                    </p>
                    @if($courses->count() > 0)
                        <div class="dropdown d-inline-block mt-3">
                            <button class="btn btn-primary-modern dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-plus-circle"></i> Add Your First Episode
                            </button>
                            <ul class="dropdown-menu">
                                @foreach($courses as $course)
                                    <li>
                                        <a class="dropdown-item" href="{{ route('web.episodes.new', $course->id) }}">
                                            <i class="bi bi-book me-2"></i> {{ $course->title }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p class="text-warning mt-3">
                            <i class="bi bi-exclamation-triangle"></i> You need to create a course first before adding episodes.
                        </p>
                        <a href="{{ route('web.courses.new') }}" class="btn btn-primary-modern mt-2">
                            <i class="bi bi-plus-circle"></i> Create Course
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function deleteEpisode(episodeId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will permanently delete the episode and its content!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/api/episodes/delete/${episodeId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Episode has been deleted.',
                            confirmButtonColor: '#667eea'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to delete episode',
                            confirmButtonColor: '#667eea'
                        });
                    }
                });
            }
        });
    }
</script>
@endpush