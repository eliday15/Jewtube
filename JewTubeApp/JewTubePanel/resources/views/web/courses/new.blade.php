@extends('layouts.admin')

@section('title', 'Add New Course')
@section('page-title', 'Add New Course')
@section('breadcrumb', 'Courses / New')

@section('content')
    @if (count($categories) == 0)
        <!-- No Categories Warning -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="modern-card text-center py-5">
                    <div class="card-body-modern">
                        <div class="mb-4">
                            <div class="stat-icon-wrapper warning mx-auto mb-4" style="width: 100px; height: 100px; font-size: 3rem;">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-3">No Categories Available</h3>
                        <p class="text-muted mb-4 fs-5">
                            You need to create at least one category before you can add courses.
                            <br>Categories help organize your content and make it easier for users to find what they're looking for.
                        </p>
                        <div class="d-flex gap-3 justify-content-center">
                            <a href="{{ route('web.categories.new') }}" class="btn btn-primary-modern btn-lg">
                                <i class="bi bi-folder-plus me-2"></i>
                                Create Your First Category
                            </a>
                            <a href="/courses" class="btn btn-outline-secondary btn-lg">
                                <i class="bi bi-arrow-left me-2"></i>
                                Back to Courses
                            </a>
                        </div>
                        
                        <!-- Help Section -->
                        <div class="mt-5 pt-4 border-top">
                            <h5 class="fw-bold mb-3">Why Categories Matter</h5>
                            <div class="row g-4 text-start">
                                <div class="col-md-4">
                                    <div class="d-flex">
                                        <div class="stat-icon-wrapper info me-3" style="width: 40px; height: 40px; font-size: 1.2rem;">
                                            <i class="bi bi-tags"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold">Better Organization</h6>
                                            <p class="text-muted small mb-0">Group related courses together for easier management</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex">
                                        <div class="stat-icon-wrapper success me-3" style="width: 40px; height: 40px; font-size: 1.2rem;">
                                            <i class="bi bi-search"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold">Improved Discovery</h6>
                                            <p class="text-muted small mb-0">Help users find relevant content quickly</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex">
                                        <div class="stat-icon-wrapper primary me-3" style="width: 40px; height: 40px; font-size: 1.2rem;">
                                            <i class="bi bi-graph-up"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold">Better Analytics</h6>
                                            <p class="text-muted small mb-0">Track performance by category</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Success/Error Messages -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <span>{{ session('success') }}</span>
                <a href="/courses" class="btn btn-success btn-sm ms-auto me-2">View Courses</a>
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
            <h2 class="fw-bold mb-2">Create New Course</h2>
            <p class="text-muted">Fill in the details below to add a new course to your platform.</p>
        </div>

        <!-- Form to Add Course -->
        <form action="{{ route('api.courses.new') }}" method="POST" enctype="multipart/form-data" id="addCourseForm">
            @csrf
            
            <div class="row">
                <!-- Main Form Section -->
                <div class="col-lg-8">
                    <div class="modern-card mb-4">
                        <div class="card-header-modern">
                            <h5 class="mb-0">Course Information</h5>
                        </div>
                        <div class="card-body-modern">
                            <div class="mb-4">
                                <label for="title" class="form-label fw-bold">
                                    Course Title <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="title" id="title" class="form-control form-control-lg"
                                    placeholder="Enter an engaging course title" required maxlength="255">
                                <small class="text-muted">Choose a clear, descriptive title (max 255 characters)</small>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label for="price" class="form-label fw-bold">
                                        Price <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" name="price" id="price" class="form-control"
                                            placeholder="0.00" required min="0" step="0.01">
                                    </div>
                                    <small class="text-muted">Set to 0 for free courses</small>
                                </div>
                                
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">
                                        Status
                                    </label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="active" name="active" checked>
                                        <label class="form-check-label" for="active">
                                            Course is active and visible
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label fw-bold">
                                    Description
                                </label>
                                <textarea name="description" id="description" class="form-control" rows="5"
                                    placeholder="Provide a detailed description of what students will learn..."></textarea>
                                <small class="text-muted">Help students understand the value of your course</small>
                            </div>
                        </div>
                    </div>

                    <!-- Media Upload Section -->
                    <div class="modern-card mb-4">
                        <div class="card-header-modern">
                            <h5 class="mb-0">Course Media</h5>
                        </div>
                        <div class="card-body-modern">
                            <div class="mb-4">
                                <label for="thumbnail" class="form-label fw-bold">
                                    Course Thumbnail <span class="text-danger">*</span>
                                </label>
                                <div class="upload-area" id="thumbnailArea">
                                    <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*" required>
                                    <div class="upload-placeholder text-center py-4">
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
                                <label for="inside_thumbnail" class="form-label fw-bold">
                                    Inside Thumbnail <span class="text-danger">*</span>
                                </label>
                                <div class="upload-area" id="insideThumbnailArea">
                                    <input type="file" name="inside_thumbnail" id="inside_thumbnail" class="form-control" accept="image/*" required>
                                    <div class="upload-placeholder text-center py-4">
                                        <i class="bi bi-image-fill fs-1 text-muted"></i>
                                        <p class="text-muted mb-0">Click to upload or drag and drop</p>
                                        <small class="text-muted">JPEG, PNG, GIF (Max 2GB)</small>
                                    </div>
                                </div>
                                <div class="progress mt-2 d-none" id="insideThumbnailProgress">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="trailer" class="form-label fw-bold">
                                    Course Trailer Video <span class="text-danger">*</span>
                                </label>
                                <div class="upload-area" id="trailerArea">
                                    <input type="file" name="trailer" id="trailer" class="form-control" accept="video/*" required>
                                    <div class="upload-placeholder text-center py-4">
                                        <i class="bi bi-play-circle fs-1 text-muted"></i>
                                        <p class="text-muted mb-0">Click to upload or drag and drop</p>
                                        <small class="text-muted">MP4, AVI, MOV (Max 2GB)</small>
                                    </div>
                                </div>
                                <div class="progress mt-2 d-none" id="trailerProgress">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Section -->
                <div class="col-lg-4">
                    <!-- Category Selection -->
                    <div class="modern-card mb-4">
                        <div class="card-header-modern">
                            <h5 class="mb-0">Categories <span class="text-danger">*</span></h5>
                        </div>
                        <div class="card-body-modern">
                            <p class="text-muted small mb-3">Select at least one category for your course</p>
                            <input type="hidden" name="category_id" id="category_id">
                            <div class="categories-container" style="max-height: 400px; overflow-y: auto;">
                                @foreach ($categories as $category)
                                    <div class="category-checkbox mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input category-input" type="checkbox" 
                                                   name="categories[]" 
                                                   value="{{ $category['id'] }}" 
                                                   id="category_{{ $category['id'] }}">
                                            <label class="form-check-label d-flex align-items-center" for="category_{{ $category['id'] }}">
                                                <span class="badge bg-primary-subtle text-primary me-2">
                                                    <i class="bi bi-folder"></i>
                                                </span>
                                                {{ $category['name'] }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 pt-3 border-top">
                                <a href="{{ route('web.categories.new') }}" class="btn btn-outline-primary btn-sm w-100">
                                    <i class="bi bi-plus-circle me-1"></i> Add New Category
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="modern-card">
                        <div class="card-body-modern">
                            <button type="submit" class="btn btn-primary-modern w-100 mb-2" id="submitBtn">
                                <i class="bi bi-save me-2"></i> Create Course
                            </button>
                            <button type="button" class="btn btn-outline-secondary w-100" onclick="window.location.href='/courses'">
                                <i class="bi bi-x-circle me-2"></i> Cancel
                            </button>
                        </div>
                    </div>

                    <!-- Help Tips -->
                    <div class="modern-card mt-4">
                        <div class="card-body-modern">
                            <h6 class="fw-bold mb-3">
                                <i class="bi bi-lightbulb text-warning"></i> Quick Tips
                            </h6>
                            <ul class="small text-muted ps-3">
                                <li>Use high-quality images for better engagement</li>
                                <li>Keep trailer videos under 2 minutes</li>
                                <li>Select relevant categories for better discovery</li>
                                <li>Set competitive pricing based on content value</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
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
    
    .category-checkbox {
        padding: 0.5rem;
        border-radius: 8px;
        transition: background 0.2s;
    }
    
    .category-checkbox:hover {
        background: #f8f9fa;
    }
    
    .category-input:checked + label {
        font-weight: 600;
        color: #667eea;
    }
    
    .form-check-input:checked {
        background-color: #667eea;
        border-color: #667eea;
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
<script>
    // Form validation
    document.getElementById('addCourseForm').addEventListener('submit', function(e) {
        // Check if files are selected
        const thumbnail = document.getElementById('thumbnail').files[0];
        const insideThumbnail = document.getElementById('inside_thumbnail').files[0];
        const trailer = document.getElementById('trailer').files[0];
        
        // Debug log
        console.log('Files selected:', {
            thumbnail: thumbnail ? thumbnail.name : 'None',
            insideThumbnail: insideThumbnail ? insideThumbnail.name : 'None',
            trailer: trailer ? trailer.name : 'None'
        });
        
        // Check categories
        const categories = document.querySelectorAll('input[name="categories[]"]:checked');
        
        if (categories.length === 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'No Category Selected',
                text: 'Please select at least one category for your course.',
                confirmButtonColor: '#667eea'
            });
            return false;
        }
        
        // Check if all files are selected
        if (!thumbnail || !insideThumbnail || !trailer) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Missing Files',
                text: 'Please select all required files (Thumbnail, Inside Thumbnail, and Trailer).',
                confirmButtonColor: '#667eea'
            });
            return false;
        }
        
        // Update category_id with first selected category
        if (categories.length > 0) {
            document.getElementById('category_id').value = categories[0].value;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating Course...';
        submitBtn.disabled = true;
        
        // Allow form to submit
        return true;
    });
    
    // File upload preview and validation
    function handleFileUpload(inputId, progressId, maxSize, fileType) {
        const input = document.getElementById(inputId);
        const progress = document.getElementById(progressId);
        // Handle the different ID formats
        let areaId = inputId + 'Area';
        if (inputId === 'inside_thumbnail') {
            areaId = 'insideThumbnailArea';
        }
        const uploadArea = document.getElementById(areaId);
        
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
        // Handle the different ID formats
        let areaId = inputId + 'Area';
        if (inputId === 'inside_thumbnail') {
            areaId = 'insideThumbnailArea';
        }
        const uploadArea = document.getElementById(areaId);
        const fileType = inputId === 'trailer' ? 'video' : 'image';
        const maxSize = inputId === 'trailer' ? 2048 : 2048;  // 2GB for all files
        
        // Determine the correct icon based on input type
        let iconClass = 'bi-image';
        if (inputId === 'inside_thumbnail') {
            iconClass = 'bi-image-fill';
        } else if (inputId === 'trailer') {
            iconClass = 'bi-play-circle';
        }
        
        // Clear the file input
        input.value = '';
        input.type = 'text';
        input.type = 'file';  // Reset the input
        
        uploadArea.style.borderColor = '#dee2e6';
        uploadArea.style.backgroundColor = 'transparent';
        uploadArea.querySelector('.upload-placeholder').innerHTML = `
            <i class="bi ${iconClass} fs-1 text-muted"></i>
            <p class="text-muted mb-0">Click to upload or drag and drop</p>
            <small class="text-muted">${fileType === 'image' ? 'JPEG, PNG, GIF (Max ' + maxSize + 'MB)' : 'MP4, MOV, AVI (Max ' + maxSize + 'MB)'}</small>
        `;
    }
    
    // Initialize file upload handlers
    handleFileUpload('thumbnail', 'thumbnailProgress', 2048, 'image');  // 2GB
    handleFileUpload('inside_thumbnail', 'insideThumbnailProgress', 2048, 'image');  // 2GB
    handleFileUpload('trailer', 'trailerProgress', 2048, 'video');  // 2GB
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush