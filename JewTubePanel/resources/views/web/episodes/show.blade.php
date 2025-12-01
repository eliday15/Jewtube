@extends('layouts.admin')

@section('title', 'Episode Details')
@section('page-title', 'Episode Details')
@section('breadcrumb', 'Episodes / View')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold mb-2">{{ $episode->title }}</h2>
                <p class="text-muted mb-0">Part of <strong>{{ $course->title ?? 'Unknown Course' }}</strong></p>
            </div>
            <div>
                <a href="{{ route('web.episodes.edit', $episode->id) }}" class="btn btn-primary-modern">
                    <i class="bi bi-pencil"></i> Edit Episode
                </a>
                <a href="{{ route('web.episodes.index', ['course' => $course->id ?? '']) }}" class="btn btn-outline-secondary ms-2">
                    <i class="bi bi-arrow-left"></i> Back to Episodes
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Video Player Card -->
            <div class="modern-card mb-4">
                <div class="card-header-modern">
                    <h5 class="mb-0">Episode Video</h5>
                </div>
                <div class="card-body-modern">
                    <div class="ratio ratio-16x9 mb-3">
                        @php
                            $s3Service = app(\App\Services\Api\S3Service::class);
                            $videoUrl = $s3Service->generateTemporaryUrl($episode->video_path, '2 hours');
                        @endphp
                        <video controls class="rounded">
                            <source src="{{ $videoUrl }}" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                    <button onclick="openFullscreen()" class="btn btn-outline-primary">
                        <i class="bi bi-fullscreen"></i> Fullscreen
                    </button>
                    <button onclick="downloadVideo()" class="btn btn-outline-secondary ms-2">
                        <i class="bi bi-download"></i> Download
                    </button>
                </div>
            </div>

            <!-- Description Card -->
            @if($episode->description)
            <div class="modern-card mb-4">
                <div class="card-header-modern">
                    <h5 class="mb-0">Description</h5>
                </div>
                <div class="card-body-modern">
                    <p class="mb-0">{{ $episode->description }}</p>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Thumbnail Card -->
            <div class="modern-card mb-4">
                <div class="card-header-modern">
                    <h5 class="mb-0">Thumbnail</h5>
                </div>
                <div class="card-body-modern">
                    @php
                        $thumbnailUrl = $s3Service->generateTemporaryUrl($episode->thumbnail_path, '1 hour');
                    @endphp
                    <img src="{{ $thumbnailUrl }}" 
                         alt="{{ $episode->title }}" 
                         class="img-fluid rounded mb-2">
                    <button onclick="window.open('{{ $thumbnailUrl }}', '_blank')" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-eye"></i> View Full Size
                    </button>
                </div>
            </div>

            <!-- Episode Info Card -->
            <div class="modern-card mb-4">
                <div class="card-header-modern">
                    <h5 class="mb-0">Episode Information</h5>
                </div>
                <div class="card-body-modern">
                    <div class="mb-3">
                        <label class="text-muted small">Title</label>
                        <p class="mb-0 fw-bold">{{ $episode->title }}</p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Duration</label>
                        <p class="mb-0 fw-bold">
                            <i class="bi bi-clock me-1"></i>
                            {{ floor($episode->duration / 60) }}:{{ str_pad($episode->duration % 60, 2, '0', STR_PAD_LEFT) }}
                        </p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Course</label>
                        <p class="mb-0">
                            <a href="{{ route('web.courses.course', $course->id ?? 0) }}" class="text-decoration-none">
                                {{ $course->title ?? 'Not assigned' }}
                            </a>
                        </p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">Created</label>
                        <p class="mb-0">{{ $episode->created_at->format('M d, Y h:i A') }}</p>
                    </div>
                    <div>
                        <label class="text-muted small">Last Updated</label>
                        <p class="mb-0">{{ $episode->updated_at->format('M d, Y h:i A') }}</p>
                    </div>
                </div>
            </div>

            <!-- Actions Card -->
            <div class="modern-card">
                <div class="card-body-modern">
                    <a href="{{ route('web.episodes.edit', $episode->id) }}" class="btn btn-primary-modern w-100 mb-2">
                        <i class="bi bi-pencil"></i> Edit Episode
                    </a>
                    <button onclick="deleteEpisode('{{ $episode->id }}')" class="btn btn-outline-danger w-100">
                        <i class="bi bi-trash"></i> Delete Episode
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function openFullscreen() {
        const video = document.querySelector('video');
        if (video.requestFullscreen) {
            video.requestFullscreen();
        } else if (video.webkitRequestFullscreen) {
            video.webkitRequestFullscreen();
        } else if (video.msRequestFullscreen) {
            video.msRequestFullscreen();
        }
    }

    function downloadVideo() {
        @php
            $downloadUrl = $s3Service->generateTemporaryUrl($episode->video_path, '30 minutes');
        @endphp
        window.open('{{ $downloadUrl }}', '_blank');
    }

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
                            window.location.href = '{{ route("web.episodes.index") }}';
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to delete episode',
                            confirmButtonColor: '#667eea'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while deleting the episode',
                        confirmButtonColor: '#667eea'
                    });
                });
            }
        });
    }
</script>
@endpush