@extends('platform.layouts.app')

@section('title', 'Browse Categories - JewTube')

@section('content')
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-4xl font-bold text-gray-900 mb-2">Browse Categories</h1>
            <p class="text-gray-600">Explore videos by topic</p>
        </div>

        @if($categories && $categories->count() > 0)
            <!-- Categories Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
                @foreach($categories as $category)
                    <a href="{{ route('platform.home', ['category' => $category->id]) }}" 
                       class="category-card group cursor-pointer">
                        <!-- Category Image Container (Square 1:1) -->
                        <div class="category-image-container rounded-xl overflow-hidden bg-gradient-to-br from-red-500 to-red-700 relative">
                            @if($category->imageUrl)
                                <!-- Category Image -->
                                <img src="{{ $category->getCategoryImageUrl() }}"
                                     alt="{{ $category->getName() }}"
                                     class="category-image object-cover transition-all duration-300 group-hover:scale-110 group-hover:opacity-75"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                
                                <!-- Fallback Icon (hidden by default, shown if image fails) -->
                                <div class="category-fallback hidden absolute inset-0 items-center justify-center">
                                    @if($category->icon)
                                        <i class="{{ $category->icon }} text-6xl text-white opacity-90"></i>
                                    @else
                                        <i class="fas fa-folder text-6xl text-white opacity-90"></i>
                                    @endif
                                </div>
                            @else
                                <!-- No image - show icon -->
                                <div class="category-fallback absolute inset-0 flex items-center justify-center">
                                    @if($category->icon)
                                        <i class="{{ $category->icon }} text-6xl text-white opacity-90"></i>
                                    @else
                                        <i class="fas fa-folder text-6xl text-white opacity-90"></i>
                                    @endif
                                </div>
                            @endif

                            <!-- Hover Overlay -->
                            <div class="category-overlay absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-all duration-300 flex items-center justify-center">
                                <span class="text-white font-semibold opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                    View
                                </span>
                            </div>
                        </div>

                        <!-- Category Info -->
                        <div class="mt-3">
                            <h3 class="font-semibold text-gray-900 group-hover:text-red-600 transition-colors duration-200 line-clamp-2">
                                {{ $category->getName() }}
                            </h3>
                            @if($category->totalVideos)
                                <p class="text-sm text-gray-600 mt-1">
                                    {{ $category->totalVideos }} {{ $category->totalVideos == 1 ? 'video' : 'videos' }}
                                </p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <!-- No categories message -->
            <div class="text-center py-12">
                <i class="fas fa-folder-open text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">No categories available</p>
            </div>
        @endif
    </div>
@endsection

@push('styles')
<style>
    /* Category card styles */
    .category-image-container {
        position: relative;
        padding-bottom: 100%; /* 1:1 aspect ratio (square) */
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    }

    .category-image {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .category-fallback {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }

    .category-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }

    /* Hover effects */
    .category-card:hover .category-image-container {
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    /* Text truncation */
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    /* Responsive adjustments */
    @media (max-width: 640px) {
        .category-image-container {
            border-radius: 0.75rem; /* Slightly smaller radius on mobile */
        }
    }
</style>
@endpush
