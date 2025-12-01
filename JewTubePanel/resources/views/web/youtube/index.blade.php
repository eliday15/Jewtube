@extends('layouts.admin')

@section('title', 'YouTube Videos')
@section('page-title', 'YouTube Videos')
@section('breadcrumb', 'YouTube')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">YouTube Video Management</h2>
        <p class="text-muted">Manage and monitor your YouTube video content and analytics.</p>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Videos</div>
                        <div class="stat-value">{{ $totalVideos }}</div>
                    </div>
                    <div class="stat-icon-wrapper danger">
                        <i class="bi bi-youtube"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Views</div>
                        <div class="stat-value">{{ number_format($totalViews) }}</div>
                    </div>
                    <div class="stat-icon-wrapper primary">
                        <i class="bi bi-eye-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Likes</div>
                        <div class="stat-value">{{ number_format($totalLikes) }}</div>
                    </div>
                    <div class="stat-icon-wrapper success">
                        <i class="bi bi-hand-thumbs-up-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Avg Views</div>
                        <div class="stat-value">{{ number_format($avgViews) }}</div>
                    </div>
                    <div class="stat-icon-wrapper info">
                        <i class="bi bi-graph-up"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <form method="GET" action="{{ route('web.youtube.index') }}">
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
                                   placeholder="Search videos...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="published" {{ $status == 'published' ? 'selected' : '' }}>Published</option>
                            <option value="scheduled" {{ $status == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                            <option value="draft" {{ $status == 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-modern w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('web.youtube.index') }}" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-success w-100" onclick="syncYouTube()">
                            <i class="bi bi-arrow-repeat"></i> Sync
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Videos Grid -->
    <div class="modern-card">
        <div class="card-header-modern d-flex justify-content-between align-items-center">
            <h5 class="mb-0">YouTube Videos</h5>
            <div>
                <a href="{{ route('web.youtube.create') }}" class="btn btn-primary-modern btn-sm">
                    <i class="bi bi-plus-circle"></i> Add Video
                </a>
                <button class="btn btn-outline-primary btn-sm ms-2">
                    <i class="bi bi-download"></i> Export
                </button>
            </div>
        </div>
        <div class="card-body-modern">
            @if($videos->count() > 0)
                <div class="row g-4">
                    @foreach($videos as $video)
                        <div class="col-lg-4 col-md-6">
                            <div class="video-card">
                                <div class="video-thumbnail">
                                    <img src="{{ $video->thumbnail }}" alt="{{ $video->title }}" class="w-100">
                                    <div class="video-duration">{{ $video->duration }}</div>
                                    @if($video->status == 'published')
                                        <div class="video-status published">
                                            <i class="bi bi-check-circle"></i> Live
                                        </div>
                                    @elseif($video->status == 'scheduled')
                                        <div class="video-status scheduled">
                                            <i class="bi bi-clock"></i> Scheduled
                                        </div>
                                    @else
                                        <div class="video-status draft">
                                            <i class="bi bi-file-earmark"></i> Draft
                                        </div>
                                    @endif
                                </div>
                                <div class="video-info">
                                    <h6 class="video-title">{{ $video->title }}</h6>
                                    <p class="video-channel">
                                        <i class="bi bi-broadcast"></i> {{ $video->channel }}
                                    </p>
                                    <div class="video-stats">
                                        <span><i class="bi bi-eye"></i> {{ number_format($video->views) }}</span>
                                        <span><i class="bi bi-hand-thumbs-up"></i> {{ number_format($video->likes) }}</span>
                                        <span><i class="bi bi-calendar3"></i> {{ date('M d', strtotime($video->published_at)) }}</span>
                                    </div>
                                    <div class="video-actions mt-3">
                                        <a href="{{ route('web.youtube.show', $video->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        <button class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteVideo('{{ $video->id }}')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-5">
                    <i class="bi bi-youtube text-muted" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">No YouTube Videos Found</h5>
                    <p class="text-muted">
                        @if($search)
                            No videos match your search criteria.
                        @else
                            Start by adding or syncing your YouTube videos.
                        @endif
                    </p>
                    <div class="mt-3">
                        <a href="{{ route('web.youtube.create') }}" class="btn btn-primary-modern">
                            <i class="bi bi-plus-circle"></i> Add Your First Video
                        </a>
                        <button class="btn btn-success ms-2" onclick="syncYouTube()">
                            <i class="bi bi-arrow-repeat"></i> Sync from YouTube
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('styles')
<style>
    .video-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s, box-shadow 0.3s;
    }
    
    .video-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }
    
    .video-thumbnail {
        position: relative;
        aspect-ratio: 16/9;
        background: #f5f5f5;
        overflow: hidden;
    }
    
    .video-thumbnail img {
        object-fit: cover;
        height: 100%;
    }
    
    .video-duration {
        position: absolute;
        bottom: 8px;
        right: 8px;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .video-status {
        position: absolute;
        top: 8px;
        left: 8px;
        padding: 4px 8px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    
    .video-status.published {
        background: rgba(40, 167, 69, 0.9);
        color: white;
    }
    
    .video-status.scheduled {
        background: rgba(255, 193, 7, 0.9);
        color: #333;
    }
    
    .video-status.draft {
        background: rgba(108, 117, 125, 0.9);
        color: white;
    }
    
    .video-info {
        padding: 1rem;
    }
    
    .video-title {
        font-weight: 600;
        margin-bottom: 0.5rem;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        line-height: 1.4;
        min-height: 2.8em;
    }
    
    .video-channel {
        color: #6c757d;
        font-size: 0.875rem;
        margin-bottom: 0.5rem;
    }
    
    .video-stats {
        display: flex;
        gap: 1rem;
        font-size: 0.813rem;
        color: #6c757d;
    }
    
    .video-stats span {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    
    .video-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    .video-actions .btn {
        flex: 1;
        padding: 0.25rem 0.5rem;
        font-size: 0.813rem;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function syncYouTube() {
        Swal.fire({
            title: 'Sync YouTube Videos',
            text: 'This will fetch the latest videos from your YouTube channel.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#667eea',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sync Now'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Syncing...',
                    text: 'Fetching videos from YouTube',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                        // Simulate sync process
                        setTimeout(() => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Sync Complete!',
                                text: 'Your YouTube videos have been synced.',
                                confirmButtonColor: '#667eea'
                            });
                        }, 2000);
                    }
                });
            }
        });
    }
    
    function deleteVideo(videoId) {
        Swal.fire({
            title: 'Are you sure?',
            text: 'This will remove the video from your dashboard (not from YouTube).',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, remove it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    icon: 'success',
                    title: 'Removed!',
                    text: 'The video has been removed from your dashboard.',
                    confirmButtonColor: '#667eea'
                });
            }
        });
    }
</script>
@endpush