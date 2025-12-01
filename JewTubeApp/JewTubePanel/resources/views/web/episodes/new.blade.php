@extends('layouts.admin')

@section('title', 'Add New Episode')
@section('page-title', 'Add New Episode')
@section('breadcrumb', 'Episodes / New')

@section('content')
    <!-- Success/Error Messages -->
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

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h6 class="mb-2"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please fix the following errors:</h6>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">Add Episode to Course</h2>
        <p class="text-muted">Create a new episode for <strong>{{ $course->title }}</strong></p>
    </div>

    <!-- Course Info Card -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-1">{{ $course->title }}</h5>
                    <p class="text-muted mb-0">
                        <i class="bi bi-tag me-2"></i>Category: {{ $course->category->name ?? 'Uncategorized' }}
                        <span class="mx-2">•</span>
                        <i class="bi bi-play-btn me-2"></i>{{ $existingEpisodes->count() }} existing episodes
                        <span class="mx-2">•</span>
                        <i class="bi bi-currency-dollar me-2"></i>${{ number_format($course->price, 2) }}
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="{{ route('web.courses.course', $course->id) }}" class="btn btn-outline-primary">
                        <i class="bi bi-eye"></i> View Course
                    </a>
                    <a href="{{ route('web.episodes.index', ['course' => $course->id]) }}" class="btn btn-outline-secondary ms-2">
                        <i class="bi bi-list"></i> All Episodes
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Form to Add Episode -->
    <form action="{{ route('api.episodes.new') }}" method="POST" enctype="multipart/form-data" id="addEpisodeForm">
        @csrf
        <input type="hidden" name="course_id" value="{{ $course->id }}">
        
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
                                placeholder="Enter episode title" required maxlength="255">
                            <small class="text-muted">Choose a clear, descriptive title for this episode</small>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-bold">
                                Description
                            </label>
                            <textarea name="description" id="description" class="form-control" rows="5"
                                placeholder="Describe what will be covered in this episode..."></textarea>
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
                                Episode Thumbnail <span class="text-danger">*</span>
                            </label>
                            <div class="upload-area" id="thumbnailArea">
                                <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*" required>
                                <div class="upload-placeholder">
                                    <i class="bi bi-image fs-1 text-muted"></i>
                                    <p class="text-muted mb-0">Click to upload or drag and drop</p>
                                    <small class="text-muted">JPEG, PNG, GIF (Max 2GB)</small>
                                </div>
                            </div>
                            <div class="progress mt-2 d-none" id="thumbnailProgress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="video" class="form-label fw-bold">
                                Episode Video <span class="text-danger">*</span>
                            </label>
                            <div class="upload-area" id="videoArea">
                                <input type="file" name="video" id="video" class="form-control" accept="video/*" required>
                                <div class="upload-placeholder">
                                    <i class="bi bi-play-circle fs-1 text-muted"></i>
                                    <p class="text-muted mb-0">Click to upload or drag and drop</p>
                                    <small class="text-muted">MP4, MOV, AVI (Max 2GB)</small>
                                </div>
                            </div>
                            <div class="progress mt-2 d-none" id="videoProgress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar Section -->
            <div class="col-lg-4">
                <!-- Existing Episodes -->
                @if($existingEpisodes->count() > 0)
                    <div class="modern-card mb-4">
                        <div class="card-header-modern">
                            <h5 class="mb-0">Existing Episodes</h5>
                        </div>
                        <div class="card-body-modern p-0">
                            <div class="list-group list-group-flush" style="max-height: 300px; overflow-y: auto;">
                                @foreach($existingEpisodes as $index => $existingEpisode)
                                    <div class="list-group-item">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-secondary me-2">{{ $index + 1 }}</span>
                                            <div>
                                                <h6 class="mb-0">{{ $existingEpisode->title }}</h6>
                                                <small class="text-muted">
                                                    Duration: {{ floor($existingEpisode->duration / 60) }}:{{ str_pad($existingEpisode->duration % 60, 2, '0', STR_PAD_LEFT) }}
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Action Buttons -->
                <div class="modern-card mb-4">
                    <div class="card-body-modern">
                        <button type="submit" class="btn btn-primary-modern w-100 mb-2" id="submitBtn">
                            <i class="bi bi-save me-2"></i> Create Episode
                        </button>
                        <button type="button" class="btn btn-outline-secondary w-100" 
                                onclick="window.location.href='{{ route('web.episodes.index', ['course' => $course->id]) }}'">
                            <i class="bi bi-x-circle me-2"></i> Cancel
                        </button>
                    </div>
                </div>

                <!-- Help Tips -->
                <div class="modern-card">
                    <div class="card-body-modern">
                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-lightbulb text-warning"></i> Quick Tips
                        </h6>
                        <ul class="small text-muted ps-3">
                            <li>Keep episode videos focused on one topic</li>
                            <li>Use high-quality thumbnails for better engagement</li>
                            <li>Optimal video length is 5-15 minutes</li>
                            <li>Episodes will be ordered sequentially</li>
                            <li>You can reorder episodes after creation</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('styles')
<style>
    .upload-area {
        position: relative;
        border: 2px dashed #dee2e6;
        border-radius: 12px;
        transition: all 0.3s;
        overflow: hidden;
        min-height: 150px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .upload-area:hover {
        border-color: #667eea;
        background: rgba(102, 126, 234, 0.05);
    }
    
    .upload-area input[type="file"] {
        position: absolute;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 5;
    }
    
    .upload-placeholder {
        text-align: center;
        width: 100%;
        position: relative;
        z-index: 1;
    }
    
    .selected-file {
        text-align: center;
        padding: 1rem;
    }
    
    .selected-file .img-thumbnail {
        max-width: 200px;
        border: 2px solid #28a745;
    }
    
    .selected-file .file-info {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: 0.5rem;
        font-size: 0.9rem;
    }
    
    .progress {
        border-radius: 8px;
        height: 8px;
    }
    
    .progress-bar {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Form validation
    document.getElementById('addEpisodeForm').addEventListener('submit', function(e) {
        // Check if files are selected
        const thumbnail = document.getElementById('thumbnail').files[0];
        const video = document.getElementById('video').files[0];
        
        // Debug log
        console.log('Files selected:', {
            thumbnail: thumbnail ? thumbnail.name : 'None',
            video: video ? video.name : 'None'
        });
        
        // Check if all files are selected
        if (!thumbnail || !video) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Missing Files',
                text: 'Please select both thumbnail and video files.',
                confirmButtonColor: '#667eea'
            });
            return false;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating Episode...';
        submitBtn.disabled = true;
        
        // Allow form to submit
        return true;
    });
    
    // File upload preview and validation
    function handleFileUpload(inputId, progressId, maxSize, fileType) {
        const input = document.getElementById(inputId);
        const progress = document.getElementById(progressId);
        const uploadArea = document.getElementById(inputId + 'Area');
        
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validate file size
                if (file.size > maxSize * 1024 * 1024) {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Too Large',
                        text: `File size must be less than ${maxSize}MB`,
                        confirmButtonColor: '#667eea'
                    });
                    input.value = '';
                    uploadArea.querySelector('.upload-placeholder').innerHTML = `
                        <i class="bi bi-${fileType === 'image' ? 'image' : 'play-circle'} fs-1 text-muted"></i>
                        <p class="text-muted mb-0">Click to upload or drag and drop</p>
                        <small class="text-muted">${fileType === 'image' ? 'JPEG, PNG, GIF (Max ' + maxSize + 'MB)' : 'MP4, MOV, AVI (Max ' + maxSize + 'MB)'}</small>
                    `;
                    return;
                }
                
                // Show progress bar
                progress.classList.remove('d-none');
                const progressBar = progress.querySelector('.progress-bar');
                
                // Simulate file processing
                let width = 0;
                const interval = setInterval(function() {
                    if (width >= 100) {
                        clearInterval(interval);
                        // Show success state
                        progress.classList.add('d-none');
                        progressBar.style.width = '0%';
                        
                        // Update upload area to show file info
                        const fileSize = (file.size / (1024 * 1024)).toFixed(2);
                        const placeholder = uploadArea.querySelector('.upload-placeholder');
                        
                        if (fileType === 'image') {
                            // Preview image
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                placeholder.innerHTML = `
                                    <div class="selected-file" style="pointer-events: none;">
                                        <img src="${e.target.result}" class="img-thumbnail mb-2" style="max-height: 150px;">
                                        <div class="file-info">
                                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                                            <strong>${file.name}</strong>
                                            <span class="text-muted ms-2">(${fileSize} MB)</span>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="window.clearFileUpload('${inputId}')" style="pointer-events: auto; position: relative; z-index: 10;">
                                            <i class="bi bi-trash"></i> Remove
                                        </button>
                                    </div>
                                `;
                            };
                            reader.readAsDataURL(file);
                        } else {
                            // Show video file info
                            placeholder.innerHTML = `
                                <div class="selected-file" style="pointer-events: none;">
                                    <i class="bi bi-film fs-1 text-primary mb-2"></i>
                                    <div class="file-info">
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <strong>${file.name}</strong>
                                        <span class="text-muted ms-2">(${fileSize} MB)</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="window.clearFileUpload('${inputId}')" style="pointer-events: auto; position: relative; z-index: 10;">
                                        <i class="bi bi-trash"></i> Remove
                                    </button>
                                </div>
                            `;
                        }
                        
                        // Add success border
                        uploadArea.style.borderColor = '#28a745';
                        uploadArea.style.backgroundColor = 'rgba(40, 167, 69, 0.05)';
                    } else {
                        width += 20;
                        progressBar.style.width = width + '%';
                    }
                }, 100);
            }
        });
    }
    
    // Function to clear file upload - make it global
    window.clearFileUpload = function(inputId) {
        const input = document.getElementById(inputId);
        const uploadArea = document.getElementById(inputId + 'Area');
        const fileType = inputId === 'video' ? 'video' : 'image';
        const maxSize = inputId === 'video' ? 2048 : 2048;  // 2GB for all files
        
        // Clear the file input
        input.value = '';
        input.type = 'text';
        input.type = 'file';  // Reset the input
        
        uploadArea.style.borderColor = '#dee2e6';
        uploadArea.style.backgroundColor = 'transparent';
        uploadArea.querySelector('.upload-placeholder').innerHTML = `
            <i class="bi bi-${fileType === 'image' ? 'image' : 'play-circle'} fs-1 text-muted"></i>
            <p class="text-muted mb-0">Click to upload or drag and drop</p>
            <small class="text-muted">${fileType === 'image' ? 'JPEG, PNG, GIF (Max ' + maxSize + 'MB)' : 'MP4, MOV, AVI (Max ' + maxSize + 'MB)'}</small>
        `;
    }
    
    // Initialize file upload handlers
    handleFileUpload('thumbnail', 'thumbnailProgress', 2048, 'image');  // 2GB
    handleFileUpload('video', 'videoProgress', 2048, 'video');  // 2GB
</script>
@endpush