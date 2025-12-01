@extends('platform.layouts.app')

@section('title', 'My Channel - JewTube')

@section('content')
    <div class="max-w-6xl mx-auto p-6">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-semibold">
                <i class="fas fa-tv mr-2"></i>Channel Management
            </h1>
            <p class="text-gray-600 mt-2">Customize your channel and manage settings</p>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <ul>
                    @foreach($errors->all() as $error)
                        <li><i class="fas fa-exclamation-circle mr-2"></i>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(isset($channel) && $channel)
            <!-- Existing Channel -->
            <div class="bg-white rounded-lg shadow">
                <!-- Channel Banner -->
                <div class="relative h-48 bg-gradient-to-r from-red-500 to-red-700 rounded-t-lg overflow-hidden">
                    @if($channel->getBannerImage())
                        <img src="{{ $channel->getBannerImage() }}" alt="Channel Banner"
                             class="w-full h-full object-cover">
                    @endif

                    <div class="absolute bottom-4 right-4">
                        <button onclick="document.getElementById('bannerInput').click()"
                                class="px-4 py-2 bg-white bg-opacity-90 rounded hover:bg-opacity-100">
                            <i class="fas fa-camera mr-2"></i>Change Banner
                        </button>
                        <input type="file" id="bannerInput" accept="image/*" class="hidden">
                    </div>
                </div>

                <!-- Channel Header -->
                <div class="px-8 py-6 border-b border-gray-200">
                    <div class="flex items-start space-x-6">
                        <!-- Channel Avatar -->
                        <div class="relative">
                            <img src="{{ $channel->getChannelThumbnail() ?? 'https://ui-avatars.com/api/?name=' . urlencode($channel->getChannelName()) . '&size=128&background=FF0000&color=fff' }}"
                                 alt="{{ $channel->getChannelName() }}"
                                 class="w-24 h-24 rounded-full object-cover border-4 border-white shadow-lg"
                                 id="channelAvatarPreview">

                            <button onclick="document.getElementById('avatarInput').click()"
                                    class="absolute bottom-0 right-0 p-2 bg-white rounded-full shadow hover:bg-gray-100">
                                <i class="fas fa-camera text-gray-600"></i>
                            </button>
                            <input type="file" id="avatarInput" accept="image/*" class="hidden">
                        </div>

                        <!-- Channel Info -->
                        <div class="flex-1">
                            <h2 class="text-2xl font-semibold">{{ $channel->getChannelName() }}</h2>

                            <div class="flex items-center space-x-6 mt-2 text-sm text-gray-600">
                                <span>
                                    <i class="fas fa-users mr-1"></i>
                                    {{ number_format($channel->getRealSubscriberCount()) }} subscribers
                                </span>
                                <span>
                                    <i class="fas fa-video mr-1"></i>
                                    {{ $channel->getVideoCount() }} videos
                                </span>
                                @if($channel->isVerified())
                                    <span class="text-blue-600">
                                        <i class="fas fa-check-circle mr-1"></i>Verified
                                    </span>
                                @endif
                            </div>

                            <!-- Channel Status -->
                            <div class="mt-3">
                                @if($channel->isApproved())
                                    <span class="inline-flex items-center px-3 py-1 bg-green-100 text-green-800 text-sm font-medium rounded-full">
                                        <i class="fas fa-check-circle mr-2"></i>Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 bg-yellow-100 text-yellow-800 text-sm font-medium rounded-full">
                                        <i class="fas fa-clock mr-2"></i>Pending Approval
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- View Channel Button -->
                        <a href="{{ route('platform.channel', $channel->id) }}" target="_blank"
                           class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200">
                            <i class="fas fa-external-link-alt mr-2"></i>View Channel
                        </a>
                    </div>
                </div>

                <!-- Edit Form -->
                <form action="{{ route('platform.profile.channel.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <!-- Basic Information -->
                    <div class="p-8 border-b border-gray-200">
                        <h3 class="text-lg font-semibold mb-4">Basic Information</h3>

                        <div class="space-y-4">
                            <!-- Channel Name -->
                            <div>
                                <label for="channelName" class="block text-sm font-medium text-gray-700 mb-2">
                                    Channel Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="channelName" id="channelName" required
                                       value="{{ old('channelName', $channel->getChannelName()) }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <!-- Description -->
                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                    Description
                                </label>
                                <textarea name="description" id="description" rows="4" maxlength="1000"
                                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                          placeholder="Tell viewers about your channel...">{{ old('description', $channel->getDescription()) }}</textarea>
                                <p class="text-sm text-gray-500 mt-1"><span id="descCount">0</span>/1000 characters</p>
                            </div>
                        </div>
                    </div>

                    <!-- Social Links -->
                    <div class="p-8 border-b border-gray-200">
                        <h3 class="text-lg font-semibold mb-4">Social Links</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fab fa-facebook text-blue-600 mr-2"></i>Facebook
                                </label>
                                <input type="url" name="social_facebook"
                                       value="{{ old('social_facebook', $channel->socialLinks['facebook'] ?? '') }}"
                                       placeholder="https://facebook.com/yourpage"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fab fa-twitter text-blue-400 mr-2"></i>Twitter
                                </label>
                                <input type="url" name="social_twitter"
                                       value="{{ old('social_twitter', $channel->socialLinks['twitter'] ?? '') }}"
                                       placeholder="https://twitter.com/yourhandle"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fab fa-instagram text-pink-600 mr-2"></i>Instagram
                                </label>
                                <input type="url" name="social_instagram"
                                       value="{{ old('social_instagram', $channel->socialLinks['instagram'] ?? '') }}"
                                       placeholder="https://instagram.com/yourprofile"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-globe text-gray-600 mr-2"></i>Website
                                </label>
                                <input type="url" name="social_website"
                                       value="{{ old('social_website', $channel->socialLinks['website'] ?? '') }}"
                                       placeholder="https://yourwebsite.com"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <!-- Settings -->
                    <div class="p-8 border-b border-gray-200">
                        <h3 class="text-lg font-semibold mb-4">Channel Settings</h3>

                        <div class="space-y-3">
                            <label class="flex items-center">
                                <input type="checkbox" name="allow_comments" value="1"
                                       {{ old('allow_comments', $channel->allowComments ?? true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                                <span class="ml-3 text-sm text-gray-700">Allow comments on videos</span>
                            </label>

                            <label class="flex items-center">
                                <input type="checkbox" name="show_subscriber_count" value="1"
                                       {{ old('show_subscriber_count', $channel->showSubscriberCount ?? true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                                <span class="ml-3 text-sm text-gray-700">Show subscriber count</span>
                            </label>

                            <label class="flex items-center">
                                <input type="checkbox" name="notify_subscribers" value="1"
                                       {{ old('notify_subscribers', $channel->notifySubscribers ?? true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                                <span class="ml-3 text-gray-700">Send notifications to subscribers on new uploads</span>
                            </label>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="p-6 flex justify-end space-x-4">
                        <a href="{{ route('platform.profile') }}"
                           class="px-6 py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50">
                            Cancel
                        </a>
                        <button type="submit"
                                class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>

        @else
            <!-- Create New Channel -->
            <div class="bg-white rounded-lg shadow p-8">
                <div class="text-center mb-8">
                    <div class="w-24 h-24 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-tv text-4xl text-red-600"></i>
                    </div>
                    <h2 class="text-2xl font-semibold mb-2">Create Your Channel</h2>
                    <p class="text-gray-600">Start sharing your content with the world!</p>
                </div>

                <form action="{{ route('platform.profile.channel.create') }}" method="POST">
                    @csrf

                    <div class="max-w-xl mx-auto space-y-4">
                        <!-- Channel Name -->
                        <div>
                            <label for="newChannelName" class="block text-sm font-medium text-gray-700 mb-2">
                                Channel Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="channelName" id="newChannelName" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Enter a unique name for your channel">
                            <p class="text-sm text-gray-500 mt-1">This will be your channel's public name</p>
                        </div>

                        <!-- Initial Description -->
                        <div>
                            <label for="newDescription" class="block text-sm font-medium text-gray-700 mb-2">
                                Description
                            </label>
                            <textarea name="description" id="newDescription" rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                      placeholder="Tell viewers what your channel is about..."></textarea>
                        </div>

                        <!-- Guidelines -->
                        <div class="bg-blue-50 border border-blue-200 rounded p-4">
                            <h4 class="font-semibold text-blue-900 mb-2">
                                <i class="fas fa-info-circle mr-2"></i>Before you start
                            </h4>
                            <ul class="text-sm text-blue-800 space-y-1">
                                <li>• Choose a name that represents your content</li>
                                <li>• Your channel will be reviewed before going live</li>
                                <li>• Follow our community guidelines</li>
                                <li>• You can customize your channel after creation</li>
                            </ul>
                        </div>

                        <!-- Terms Agreement -->
                        <div class="pt-4">
                            <label class="flex items-start">
                                <input type="checkbox" name="agree_terms" required
                                       class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded mt-1">
                                <span class="ml-3 text-sm text-gray-700">
                                    I agree to the <a href="#" class="text-blue-600 hover:underline">Terms of Service</a>
                                    and <a href="#" class="text-blue-600 hover:underline">Community Guidelines</a>
                                </span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-6">
                            <button type="submit"
                                    class="w-full px-6 py-3 bg-red-600 text-white rounded hover:bg-red-700">
                                <i class="fas fa-plus mr-2"></i>Create Channel
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    // Description character counter
    const descTextarea = document.getElementById('description');
    if (descTextarea) {
        const descCount = document.getElementById('descCount');
        descTextarea.addEventListener('input', function() {
            descCount.textContent = this.value.length;
        });
        descCount.textContent = descTextarea.value.length;
    }

    // Avatar upload preview
    document.getElementById('avatarInput')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('channelAvatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });

    // Banner upload (would need AJAX implementation)
    document.getElementById('bannerInput')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // In a real implementation, upload via AJAX
            alert('Banner upload functionality would be implemented here');
        }
    });
</script>
@endpush
