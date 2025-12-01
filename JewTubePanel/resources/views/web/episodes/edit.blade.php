@extends('layouts.admin')

@section('title', 'Edit Episode')
@section('page-title', 'Edit Episode')
@section('breadcrumb', 'Episodes / Edit')

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <span>{{ session('success') }}</span>
            <a href="{{ route('web.episodes.index', ['course' => $course->id]) }}" class="btn btn-success btn-sm ms-auto me-2">View Episodes</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <span>{{ session('error') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Edit Episode</h2>
        <p class="text-muted">Update episode details for <strong>{{ $course->title }}</strong></p>
    </div>

    <!-- Form to Edit Episode -->
    <form action="{{ route('api.episodes.update', $episode->id) }}" method="POST" enctype="multipart/form-data" id="editEpisodeForm">
        @csrf
        
        <div class="row">
            <!-- Main Form Section -->
            <div class="col-lg-8">
                <div class="modern-card mb-4">
                    <div class="card-header-modern">
                        <h5 class="mb-0">Episode Information</h5>
                    </div>
                    <div class="card-body-modern">
                        <div class="mb-4">
                            <label for="title" class="form-label fw-bold">
                                Episode Title <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="title" id="title" class="form-control form-control-lg"
                                value="{{ $episode->title }}" required maxlength="255">
                            <small class="text-muted">Choose a clear, descriptive title for this episode</small>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-bold">
                                Description
                            </label>
                            <textarea name="description" id="description" class="form-control" rows="5">{{ $episode->description }}</textarea>
                            <small class="text-muted">Help students understand what they'll learn in this episode</small>
                        </div>
                    </div>
                </div>

                <!-- Media Upload Section -->
                <div class="modern-card mb-4">
                    <div class="card-header-modern">
                        <h5 class="mb-0">Episode Media</h5>
                    </div>
                    <div class="card-body-modern">
                        <div class="mb-4">
                            <label for="thumbnail" class="form-label fw-bold">
                                Episode Thumbnail
                            </label>
                            <div class="mb-2">
                                <button type="button" onclick="viewCurrentThumbnail()" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye"></i> View Current Thumbnail
                                </button>
                            </div>
                            <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*">
                            <small class="text-muted">Leave empty to keep current thumbnail. JPEG, PNG, GIF (Max 2GB)</small>
                        </div>

                        <div class="mb-4">
                            <label for="video" class="form-label fw-bold">
                                Episode Video
                            </label>
                            <div class="mb-2">
                                <button type="button" onclick="viewCurrentVideo()" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-play-circle"></i> View Current Video
                                </button>
                            </div>
                            <input type="file" name="video" id="video" class="form-control" accept="video/*">
                            <small class="text-muted">Leave empty to keep current video. MP4, MOV, AVI (Max 2GB)</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar Section -->
            <div class="col-lg-4">
                <!-- Episode Details -->
                <div class="modern-card mb-4">
                    <div class="card-header-modern">
                        <h5 class="mb-0">Episode Details</h5>
                    </div>
                    <div class="card-body-modern">
                        <p class="mb-2"><strong>Course:</strong> {{ $course->title }}</p>
                        <p class="mb-2"><strong>Duration:</strong> {{ floor($episode->duration / 60) }}:{{ str_pad($episode->duration % 60, 2, '0', STR_PAD_LEFT) }}</p>
                        <p class="mb-0"><strong>Created:</strong> {{ $episode->created_at->format('M d, Y') }}</p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="modern-card mb-4">
                    <div class="card-body-modern">
                        <button type="submit" class="btn btn-primary-modern w-100 mb-2" id="saveButton">
                            <i class="bi bi-save me-2"></i> Save Changes
                        </button>
                        <button type="button" class="btn btn-outline-secondary w-100" 
                                onclick="window.location.href='{{ route('web.episodes.index', ['course' => $course->id]) }}'">
                            <i class="bi bi-x-circle me-2"></i> Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Track form changes
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('editEpisodeForm');
        const titleInput = document.getElementById('title');
        const descriptionInput = document.getElementById('description');
        const thumbnailInput = document.getElementById('thumbnail');
        const videoInput = document.getElementById('video');
        const saveButton = document.getElementById('saveButton');

        // Original Data
        const originalData = {
            title: "{{ $episode->title }}",
            description: "{{ $episode->description }}"
        };

        // Monitor changes
        form.addEventListener('input', function() {
            const currentData = {
                title: titleInput.value,
                description: descriptionInput.value,
            };

            const thumbnail = thumbnailInput.files[0];
            const video = videoInput.files[0];

            // Enable button only if data changes or files are uploaded
            const hasChanges = JSON.stringify(originalData) !== JSON.stringify(currentData) || thumbnail || video;
            
            if (hasChanges) {
                saveButton.innerHTML = '<i class="bi bi-save me-2"></i> Save Changes';
                saveButton.classList.remove('btn-secondary');
                saveButton.classList.add('btn-primary-modern');
            } else {
                saveButton.innerHTML = '<i class="bi bi-save me-2"></i> No Changes';
                saveButton.classList.remove('btn-primary-modern');
                saveButton.classList.add('btn-secondary');
            }
        });

        // Form submit
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
            saveButton.disabled = true;
            
            // Submit form
            this.submit();
        });
    });

    function viewCurrentThumbnail() {
        @php
            $s3Service = app(\App\Services\Api\S3Service::class);
            $thumbnailUrl = $s3Service->generateTemporaryUrl($episode->thumbnail_path, '1 hour');
        @endphp
        window.open('{{ $thumbnailUrl }}', '_blank');
    }

    function viewCurrentVideo() {
        @php
            $videoUrl = $s3Service->generateTemporaryUrl($episode->video_path, '1 hour');
        @endphp
        window.open('{{ $videoUrl }}', '_blank');
    }
</script>
@endpush