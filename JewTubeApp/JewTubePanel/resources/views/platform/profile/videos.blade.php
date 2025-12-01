@extends('platform.layouts.app')

@section('title', 'My Videos - JewTube')

@section('content')
    <div class="max-w-7xl mx-auto p-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold">
                    <i class="fas fa-video mr-2"></i>My Videos
                </h1>
                <p class="text-gray-600 mt-2">Manage all your uploaded videos</p>
            </div>
            <a href="{{ route('platform.upload') }}"
               class="px-6 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                <i class="fas fa-upload mr-2"></i>Upload New Video
            </a>
        </div>

        <!-- Filter and Sort -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <div class="flex items-center justify-between">
                <!-- Search -->
                <div class="flex-1 max-w-md">
                    <div class="relative">
                        <input type="text" id="searchVideos" placeholder="Search your videos..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>

                <!-- Filters -->
                <div class="flex items-center space-x-4">
                    <!-- Status Filter -->
                    <select id="statusFilter"
                            class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="all">All Status</option>
                        <option value="public">Public</option>
                        <option value="unlisted">Unlisted</option>
                        <option value="private">Private</option>
                    </select>

                    <!-- Sort -->
                    <select id="sortBy"
                            class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="newest">Newest First</option>
                        <option value="oldest">Oldest First</option>
                        <option value="most_viewed">Most Viewed</option>
                        <option value="title">Title A-Z</option>
                    </select>

                    <!-- View Toggle -->
                    <div class="flex border border-gray-300 rounded">
                        <button id="gridView" class="px-3 py-2 hover:bg-gray-100 border-r">
                            <i class="fas fa-th"></i>
                        </button>
                        <button id="listView" class="px-3 py-2 hover:bg-gray-100">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @if($videos && $videos->count() > 0)
            <!-- Video Grid/List -->
            <div id="videosContainer" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($videos as $video)
                    <div class="video-item bg-white rounded-lg shadow hover:shadow-lg transition"
                         data-video-id="{{ $video->id }}"
                         data-status="{{ $video->getVisibility() ?? 'public' }}"
                         data-title="{{ $video->getTitle() }}"
                         data-views="{{ $video->getViewCount() }}"
                         data-date="{{ $video->getUploadTimeCarbon()?->timestamp ?? 0 }}">

                        <!-- Thumbnail -->
                        <div class="relative pb-[56.25%]">
                            <img src="{{ $video->getThumbnailUrl() }}"
                                 alt="{{ $video->getTitle() }}"
                                 class="absolute inset-0 w-full h-full object-cover rounded-t-lg">

                            <!-- Duration Badge -->
                            <span class="absolute bottom-2 right-2 bg-black bg-opacity-75 text-white text-xs px-2 py-1 rounded">
                                {{ $video->getFormattedDuration() }}
                            </span>

                            <!-- Status Badge -->
                            @if($video->getVisibility() == 'private')
                                <span class="absolute top-2 left-2 bg-gray-800 text-white text-xs px-2 py-1 rounded">
                                    <i class="fas fa-lock mr-1"></i>Private
                                </span>
                            @elseif($video->getVisibility() == 'unlisted')
                                <span class="absolute top-2 left-2 bg-yellow-600 text-white text-xs px-2 py-1 rounded">
                                    <i class="fas fa-link mr-1"></i>Unlisted
                                </span>
                            @endif
                        </div>

                        <!-- Video Info -->
                        <div class="p-4">
                            <h3 class="font-medium text-sm line-clamp-2 mb-2">
                                {{ $video->getTitle() }}
                            </h3>

                            <!-- Stats -->
                            <div class="flex items-center text-xs text-gray-600 mb-3">
                                <span><i class="fas fa-eye mr-1"></i>{{ number_format($video->getViewCount()) }} views</span>
                                <span class="mx-2">•</span>
                                <span>{{ $video->getUploadTimeCarbon()?->diffForHumans() ?? 'Recently' }}</span>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center justify-between pt-3 border-t border-gray-200">
                                <a href="{{ route('platform.watch', $video->id) }}" target="_blank"
                                   class="text-sm text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt mr-1"></i>View
                                </a>
                                <button onclick="editVideo('{{ $video->id }}')"
                                        class="text-sm text-gray-600 hover:text-gray-800">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </button>
                                <button onclick="getShareLink('{{ route("platform.watch", $video->id) }}')"
                                        class="text-sm text-gray-600 hover:text-gray-800">
                                    <i class="fas fa-share mr-1"></i>Share
                                </button>
                                <button onclick="deleteVideo('{{ $video->id }}')"
                                        class="text-sm text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            @if($videos instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div class="mt-8">
                    {{ $videos->links() }}
                </div>
            @endif
        @else
            <!-- No Videos -->
            <div class="bg-white rounded-lg shadow p-12 text-center">
                <i class="fas fa-film text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">No videos yet</h3>
                <p class="text-gray-500 mb-6">Start sharing your content with the world!</p>
                <a href="{{ route('platform.upload') }}"
                   class="inline-block px-6 py-3 bg-red-600 text-white rounded hover:bg-red-700">
                    <i class="fas fa-upload mr-2"></i>Upload Your First Video
                </a>
            </div>
        @endif
    </div>

    <!-- Edit Video Modal -->
    <div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold">Edit Video</h2>
                    <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <form id="editForm" method="POST">
                    @csrf
                    @method('PUT')

                    <!-- Form fields will be loaded dynamically -->
                    <div id="editFormFields"></div>

                    <div class="flex justify-end space-x-4 mt-6">
                        <button type="button" onclick="closeEditModal()"
                                class="px-4 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Search functionality
    document.getElementById('searchVideos').addEventListener('input', filterVideos);
    document.getElementById('statusFilter').addEventListener('change', filterVideos);
    document.getElementById('sortBy').addEventListener('change', sortVideos);

    function filterVideos() {
        const searchTerm = document.getElementById('searchVideos').value.toLowerCase();
        const statusFilter = document.getElementById('statusFilter').value;
        const videoItems = document.querySelectorAll('.video-item');

        videoItems.forEach(item => {
            const title = item.dataset.title.toLowerCase();
            const status = item.dataset.status || 'public';

            const matchesSearch = title.includes(searchTerm);
            const matchesStatus = statusFilter === 'all' || status === statusFilter;

            item.style.display = (matchesSearch && matchesStatus) ? 'block' : 'none';
        });
    }

    function sortVideos() {
        const sortBy = document.getElementById('sortBy').value;
        const container = document.getElementById('videosContainer');
        const items = Array.from(container.querySelectorAll('.video-item'));

        items.sort((a, b) => {
            switch(sortBy) {
                case 'newest':
                    return parseInt(b.dataset.date) - parseInt(a.dataset.date);
                case 'oldest':
                    return parseInt(a.dataset.date) - parseInt(b.dataset.date);
                case 'most_viewed':
                    return parseInt(b.dataset.views) - parseInt(a.dataset.views);
                case 'title':
                    return a.dataset.title.localeCompare(b.dataset.title);
                default:
                    return 0;
            }
        });

        items.forEach(item => container.appendChild(item));
    }

    // View toggle
    document.getElementById('gridView').addEventListener('click', function() {
        document.getElementById('videosContainer').className = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4';
    });

    document.getElementById('listView').addEventListener('click', function() {
        document.getElementById('videosContainer').className = 'grid grid-cols-1 gap-4';
    });

    // Edit video
    function editVideo(videoId) {
        // Show modal and load video data
        document.getElementById('editModal').classList.remove('hidden');
        // In a real implementation, you'd fetch the video data via AJAX
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    // Delete video - Optimistic UI
    function deleteVideo(videoId) {
        Swal.fire({
            title: 'Delete Video?',
            text: 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Find video card
                const videoCard = document.querySelector(`[data-video-id="${videoId}"]`);
                if (!videoCard) return;

                // Store for rollback
                const videoCardClone = videoCard.cloneNode(true);
                const parent = videoCard.parentNode;
                const nextSibling = videoCard.nextSibling;

                // Optimistic update - fade out immediately
                videoCard.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
                videoCard.style.opacity = '0';
                videoCard.style.transform = 'scale(0.95)';

                setTimeout(() => {
                    videoCard.remove();

                    // Check if grid is empty
                    const videoGrid = document.getElementById('videosContainer');
                    if (videoGrid && videoGrid.children.length === 0) {
                        videoGrid.innerHTML = '<div class="col-span-full text-center py-12 text-gray-500"><i class="fas fa-video-slash text-4xl mb-2"></i><p>No videos yet</p></div>';
                    }
                }, 300);

                // Delete in background
                fetch(`/videos/${videoId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        // Rollback - restore video
                        if (nextSibling) {
                            parent.insertBefore(videoCardClone, nextSibling);
                        } else {
                            parent.appendChild(videoCardClone);
                        }

                        // Remove empty state if it was added
                        const emptyState = videoGrid.querySelector('.col-span-full');
                        if (emptyState) {
                            emptyState.remove();
                        }

                        // Animate back in
                        videoCardClone.style.opacity = '0';
                        videoCardClone.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            videoCardClone.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
                            videoCardClone.style.opacity = '1';
                            videoCardClone.style.transform = 'scale(1)';
                        }, 10);

                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: 'Failed to delete video',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }
                })
                .catch(error => {
                    console.error('Delete error:', error);

                    // Rollback
                    if (nextSibling) {
                        parent.insertBefore(videoCardClone, nextSibling);
                    } else {
                        parent.appendChild(videoCardClone);
                    }

                    const emptyState = videoGrid.querySelector('.col-span-full');
                    if (emptyState) {
                        emptyState.remove();
                    }

                    videoCardClone.style.opacity = '0';
                    videoCardClone.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        videoCardClone.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
                        videoCardClone.style.opacity = '1';
                        videoCardClone.style.transform = 'scale(1)';
                    }, 10);

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: 'Network error',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                });
            }
        });
    }

    // Share link
    function getShareLink(url) {
        navigator.clipboard.writeText(url).then(() => {
            alert('Link copied to clipboard!');
        }).catch(() => {
            prompt('Copy this link:', url);
        });
    }
</script>
@endpush
