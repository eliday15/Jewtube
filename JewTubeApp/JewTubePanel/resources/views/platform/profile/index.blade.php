@extends('platform.layouts.app')

@section('title', 'My Profile - JewTube')

@section('content')
    <div class="max-w-6xl mx-auto p-6">
        <!-- Profile Header -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <!-- Cover Photo -->
            <div class="h-48 bg-gradient-to-r from-red-500 to-red-700"></div>

            <!-- Profile Info -->
            <div class="px-8 py-6">
                <div class="flex items-start justify-between">
                    <div class="flex items-start space-x-6">
                        <!-- Profile Picture -->
                        <div class="relative -mt-20">
                            <img src="{{ $user->getPhotoURL() ?? 'https://ui-avatars.com/api/?name=' . urlencode($user->getDisplayName()) . '&size=128&background=0D8ABC&color=fff' }}"
                                 alt="{{ $user->getDisplayName() }}"
                                 class="w-32 h-32 rounded-full border-4 border-white shadow-lg object-cover">
                        </div>

                        <!-- User Details -->
                        <div class="pt-4">
                            <h1 class="text-2xl font-semibold text-gray-900">{{ $user->getDisplayName() }}</h1>
                            <p class="text-gray-600">{{ $user->getEmail() }}</p>

                            <div class="flex items-center space-x-6 mt-4 text-sm text-gray-600">
                                <div>
                                    <i class="fas fa-video mr-2"></i>
                                    <span class="font-semibold">{{ $videoCount ?? 0 }}</span> videos
                                </div>
                                <div>
                                    <i class="fas fa-users mr-2"></i>
                                    <span class="font-semibold">{{ $subscriberCount ?? 0 }}</span> subscribers
                                </div>
                                <div>
                                    <i class="fas fa-calendar mr-2"></i>
                                    Joined {{ $user->getCreatedAt() ? $user->getCreatedAt()->format('M Y') : 'Recently' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Button -->
                    <a href="{{ route('platform.profile.edit') }}"
                       class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200">
                        <i class="fas fa-edit mr-2"></i>Edit Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200">
                <nav class="flex space-x-8 px-8" aria-label="Tabs">
                    <a href="{{ route('platform.profile') }}"
                       class="py-4 px-1 border-b-2 border-red-600 font-medium text-sm text-red-600">
                        <i class="fas fa-home mr-2"></i>Home
                    </a>
                    <a href="{{ route('platform.profile.videos') }}"
                       class="py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-video mr-2"></i>My Videos
                    </a>
                    <a href="{{ route('platform.profile.channel') }}"
                       class="py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-tv mr-2"></i>My Channel
                    </a>
                    <a href="{{ route('platform.subscriptions') }}"
                       class="py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-bell mr-2"></i>Subscriptions
                    </a>
                </nav>
            </div>

            <!-- Tab Content -->
            <div class="p-8">
                <!-- Recent Activity -->
                <div class="mb-8">
                    <h2 class="text-lg font-semibold mb-4">Recent Activity</h2>

                    @if($recentVideos && $recentVideos->count() > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($recentVideos as $video)
                                <a href="{{ route('platform.watch', $video->id) }}" class="group">
                                    <div class="bg-gray-100 rounded-lg overflow-hidden hover:shadow-lg transition">
                                        <!-- Thumbnail -->
                                        <div class="relative pb-[56.25%]">
                                            <img src="{{ $video->getThumbnailUrl() }}"
                                                 alt="{{ $video->getTitle() }}"
                                                 class="absolute inset-0 w-full h-full object-cover group-hover:opacity-90">
                                            <span class="absolute bottom-2 right-2 bg-black bg-opacity-75 text-white text-xs px-2 py-1 rounded">
                                                {{ $video->getFormattedDuration() }}
                                            </span>
                                        </div>
                                        <!-- Info -->
                                        <div class="p-3">
                                            <h3 class="font-medium text-sm line-clamp-2 group-hover:text-red-600">
                                                {{ $video->getTitle() }}
                                            </h3>
                                            <div class="flex items-center text-xs text-gray-600 mt-2">
                                                <span>{{ $video->getViewCount() }} views</span>
                                                <span class="mx-2">•</span>
                                                <span>{{ $video->getUploadTimeCarbon()?->diffForHumans() ?? 'Recently' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-history text-4xl mb-3"></i>
                            <p>No recent activity</p>
                            <p class="text-sm mt-2">Videos you upload or watch will appear here</p>
                        </div>
                    @endif
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Total Views -->
                    <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-lg p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-red-600 font-medium">Total Views</p>
                                <p class="text-3xl font-bold text-red-700 mt-2">{{ number_format($totalViews ?? 0) }}</p>
                            </div>
                            <i class="fas fa-eye text-3xl text-red-300"></i>
                        </div>
                    </div>

                    <!-- Total Videos -->
                    <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-lg p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-blue-600 font-medium">Total Videos</p>
                                <p class="text-3xl font-bold text-blue-700 mt-2">{{ $videoCount ?? 0 }}</p>
                            </div>
                            <i class="fas fa-video text-3xl text-blue-300"></i>
                        </div>
                    </div>

                    <!-- Subscribers -->
                    <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-lg p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-green-600 font-medium">Subscribers</p>
                                <p class="text-3xl font-bold text-green-700 mt-2">{{ number_format($subscriberCount ?? 0) }}</p>
                            </div>
                            <i class="fas fa-users text-3xl text-green-300"></i>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('platform.upload') }}"
                       class="flex items-center justify-center p-4 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                        <i class="fas fa-upload mr-3"></i>
                        Upload Video
                    </a>
                    <a href="{{ route('platform.profile.channel') }}"
                       class="flex items-center justify-center p-4 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                        <i class="fas fa-tv mr-3"></i>
                        Manage Channel
                    </a>
                    <a href="{{ route('platform.profile.videos') }}"
                       class="flex items-center justify-center p-4 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                        <i class="fas fa-film mr-3"></i>
                        View All Videos
                    </a>
                    <a href="{{ route('platform.profile.edit') }}"
                       class="flex items-center justify-center p-4 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                        <i class="fas fa-cog mr-3"></i>
                        Settings
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
