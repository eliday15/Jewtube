@extends('platform.layouts.app')

@section('title', 'Upload Video - JewTube')

@section('content')
    <div class="max-w-4xl mx-auto p-6">
        <!-- Upload Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-semibold">
                <i class="fas fa-upload mr-2"></i>Upload Video
            </h1>
            <p class="text-gray-600 mt-2">Share your content with the world</p>
        </div>

        <!-- Upload Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <form action="{{ route('platform.upload.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                @csrf

                <!-- Channel Selection -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Select Channel <span class="text-red-500">*</span>
                    </label>
                    <select name="channelId" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="">Choose a channel...</option>
                        @if(isset($userChannels) && $userChannels->count() > 0)
                            @foreach($userChannels as $channel)
                                <option value="{{ $channel->id }}">{{ $channel->getChannelName() }}</option>
                            @endforeach
                        @endif
                    </select>
                    <p class="text-sm text-gray-500 mt-1">
                        Don't have a channel? <a href="{{ route('platform.profile.channel') }}" class="text-red-600 hover:underline">Create one here</a>
                    </p>
                </div>

                <!-- Video File Upload -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Video File <span class="text-red-500">*</span>
                    </label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-red-500 transition">
                        <input type="file" name="video" id="videoFile" accept="video/mp4" required class="hidden">
                        <label for="videoFile" class="cursor-pointer">
                            <i class="fas fa-cloud-upload-alt text-5xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600">Click to select video file or drag and drop</p>
                            <p class="text-sm text-gray-500 mt-2">MP4 format only. Max size: 2GB</p>
                            <p class="text-xs text-yellow-600 mt-1">
                                <i class="fas fa-info-circle"></i> Other formats coming soon
                            </p>
                        </label>
                        <div id="videoFileName" class="mt-4 text-sm text-gray-700 hidden"></div>
                        <div id="videoFileError" class="mt-2 text-sm text-red-600 hidden"></div>
                    </div>
                </div>

                <!-- Video Title -->
                <div class="mb-6">
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-2">
                        Title <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="title" id="title" required maxlength="100"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500"
                           placeholder="Add a title that describes your video">
                    <p class="text-sm text-gray-500 mt-1"><span id="titleCount">0</span>/100 characters</p>
                </div>

                <!-- Video Description -->
                <div class="mb-6">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="5" maxlength="5000"
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500"
                              placeholder="Tell viewers about your video"></textarea>
                    <p class="text-sm text-gray-500 mt-1"><span id="descCount">0</span>/5000 characters</p>
                </div>

                <!-- Thumbnail Upload -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Thumbnail
                    </label>
                    <div class="flex items-start space-x-4">
                        <div class="w-40 h-24 bg-gray-200 rounded flex items-center justify-center overflow-hidden">
                            <img id="thumbnailPreview" src="" alt="Thumbnail preview" class="hidden w-full h-full object-cover">
                            <i class="fas fa-image text-gray-400 text-3xl" id="thumbnailPlaceholder"></i>
                        </div>
                        <div>
                            <input type="file" name="thumbnail" id="thumbnailFile" accept="image/*" class="hidden">
                            <button type="button" onclick="document.getElementById('thumbnailFile').click()"
                                    class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200">
                                Upload Thumbnail
                            </button>
                            <p class="text-sm text-gray-500 mt-2">JPG or PNG, 1280x720 recommended</p>
                        </div>
                    </div>
                </div>

                <!-- Category Selection -->
                <div class="mb-6">
                    <label for="category" class="block text-sm font-medium text-gray-700 mb-2">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <select name="category" id="category" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="">Select a category...</option>
                        @if(isset($categories))
                            @foreach($categories as $category)
                                <option value="{{ $category->getCategoryName() }}">{{ $category->getCategoryName() }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <!-- Language Selection -->
                <div class="mb-6">
                    <label for="language" class="block text-sm font-medium text-gray-700 mb-2">
                        Language <span class="text-red-500">*</span>
                    </label>
                    <select name="language" id="language" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="English">English</option>
                        <option value="Spanish">Spanish</option>
                        <option value="Hebrew">Hebrew</option>
                        <option value="Yiddish">Yiddish</option>
                    </select>
                </div>

                <!-- Visibility Settings -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Visibility
                    </label>
                    <div class="space-y-3">
                        <label class="flex items-center">
                            <input type="radio" name="visibility" value="public" checked
                                   class="w-4 h-4 text-red-600 focus:ring-red-500">
                            <span class="ml-3">
                                <span class="block text-sm font-medium text-gray-700">Public</span>
                                <span class="block text-sm text-gray-500">Everyone can watch your video</span>
                            </span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="visibility" value="unlisted"
                                   class="w-4 h-4 text-red-600 focus:ring-red-500">
                            <span class="ml-3">
                                <span class="block text-sm font-medium text-gray-700">Unlisted</span>
                                <span class="block text-sm text-gray-500">Anyone with the link can watch</span>
                            </span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="visibility" value="private"
                                   class="w-4 h-4 text-red-600 focus:ring-red-500">
                            <span class="ml-3">
                                <span class="block text-sm font-medium text-gray-700">Private</span>
                                <span class="block text-sm text-gray-500">Only you can watch</span>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Upload Progress -->
                <div id="uploadProgress" class="hidden mb-6">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-gray-700">Uploading...</span>
                        <span class="text-sm text-gray-700"><span id="progressPercent">0</span>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div id="progressBar" class="bg-red-600 h-2 rounded-full transition-all" style="width: 0%"></div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end space-x-4 border-t pt-6">
                    <a href="{{ route('platform.home') }}"
                       class="px-6 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" id="uploadBtn"
                            class="px-6 py-2 bg-red-600 text-white rounded hover:bg-red-700 disabled:bg-gray-300 disabled:cursor-not-allowed">
                        <i class="fas fa-upload mr-2"></i>Upload Video
                    </button>
                </div>
            </form>
        </div>

        <!-- Guidelines Card -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
            <h3 class="font-semibold text-blue-900 mb-2">
                <i class="fas fa-info-circle mr-2"></i>Upload Guidelines
            </h3>
            <ul class="text-sm text-blue-800 space-y-1">
                <li>• Ensure your video follows our community guidelines</li>
                <li>• Use a clear, descriptive title and add tags for better discovery</li>
                <li>• High-quality thumbnails get more views (1280x720 pixels recommended)</li>
                <li>• Videos may take a few minutes to process after upload</li>
            </ul>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // File input handlers
    document.getElementById('videoFile').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const errorDiv = document.getElementById('videoFileError');
        const fileNameDiv = document.getElementById('videoFileName');

        if (file) {
            // Validate MP4 format
            const fileName = file.name.toLowerCase();
            const isMP4 = fileName.endsWith('.mp4') || file.type === 'video/mp4';

            if (!isMP4) {
                errorDiv.textContent = '⚠️ Only MP4 format is currently supported. Please convert your video to MP4.';
                errorDiv.classList.remove('hidden');
                fileNameDiv.classList.add('hidden');
                e.target.value = ''; // Clear the invalid file
                return;
            }

            // Validate file size (2GB = 2147483648 bytes)
            if (file.size > 2147483648) {
                errorDiv.textContent = '⚠️ File size exceeds 2GB limit. Please upload a smaller file.';
                errorDiv.classList.remove('hidden');
                fileNameDiv.classList.add('hidden');
                e.target.value = '';
                return;
            }

            // File is valid
            errorDiv.classList.add('hidden');
            fileNameDiv.textContent = '✓ ' + file.name + ' (' + (file.size / (1024*1024)).toFixed(2) + ' MB)';
            fileNameDiv.classList.remove('hidden');
        }
    });

    document.getElementById('thumbnailFile').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('thumbnailPreview').src = e.target.result;
                document.getElementById('thumbnailPreview').classList.remove('hidden');
                document.getElementById('thumbnailPlaceholder').classList.add('hidden');
            }
            reader.readAsDataURL(file);
        }
    });

    // Character counters
    document.getElementById('title').addEventListener('input', function(e) {
        document.getElementById('titleCount').textContent = e.target.value.length;
    });

    document.getElementById('description').addEventListener('input', function(e) {
        document.getElementById('descCount').textContent = e.target.value.length;
    });

    // Form submission with progress
    document.getElementById('uploadForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const uploadBtn = document.getElementById('uploadBtn');
        const progressDiv = document.getElementById('uploadProgress');
        const progressBar = document.getElementById('progressBar');
        const progressPercent = document.getElementById('progressPercent');

        // Show progress
        progressDiv.classList.remove('hidden');
        uploadBtn.disabled = true;
        uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Uploading...';

        // Create XMLHttpRequest for progress tracking
        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                progressBar.style.width = percent + '%';
                progressPercent.textContent = percent;
            }
        });

        xhr.addEventListener('load', function() {
            if (xhr.status === 200) {
                progressBar.style.width = '100%';
                progressPercent.textContent = '100';
                uploadBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Upload Complete!';

                // Redirect after success
                setTimeout(() => {
                    const response = JSON.parse(xhr.responseText);
                    if (response.redirect) {
                        window.location.href = response.redirect;
                    } else {
                        window.location.href = '{{ route("platform.profile.videos") }}';
                    }
                }, 1500);
            } else {
                let errorMessage = 'Please try again';
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.message) {
                        errorMessage = response.message;
                    }
                    if (response.errors) {
                        errorMessage += '\n\n' + Object.values(response.errors).flat().join('\n');
                    }
                } catch (e) {
                    // Use default message if parsing fails
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Upload Failed',
                    text: errorMessage,
                    confirmButtonColor: '#dc2626'
                });
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = '<i class="fas fa-upload mr-2"></i>Upload Video';
                progressDiv.classList.add('hidden');
            }
        });

        xhr.open('POST', this.action);
        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);
        xhr.send(formData);
    });

    // Drag and drop for video file
    const dropZone = document.querySelector('[for="videoFile"]').parentElement;

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => dropZone.classList.add('border-red-500'), false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => dropZone.classList.remove('border-red-500'), false);
    });

    dropZone.addEventListener('drop', function(e) {
        const dt = e.dataTransfer;
        const files = dt.files;

        if (files.length > 0) {
            document.getElementById('videoFile').files = files;
            document.getElementById('videoFileName').textContent = files[0].name;
            document.getElementById('videoFileName').classList.remove('hidden');
        }
    });
</script>
@endpush
