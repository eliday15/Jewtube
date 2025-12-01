@extends('platform.layouts.app')

@section('title', 'Edit Profile - JewTube')

@section('content')
    <div class="max-w-4xl mx-auto p-6">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-semibold">
                <i class="fas fa-user-edit mr-2"></i>Edit Profile
            </h1>
            <p class="text-gray-600 mt-2">Manage your personal information and preferences</p>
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

        <!-- Edit Form -->
        <div class="bg-white rounded-lg shadow">
            <form action="{{ route('platform.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Profile Picture Section -->
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-semibold mb-4">Profile Picture</h2>

                    <div class="flex items-center space-x-6">
                        <!-- Current Picture -->
                        <div class="relative">
                            <img id="profilePicturePreview"
                                 src="{{ $user->getPhotoURL() ?? 'https://ui-avatars.com/api/?name=' . urlencode($user->getDisplayName()) . '&size=128&background=0D8ABC&color=fff' }}"
                                 alt="Profile Picture"
                                 class="w-24 h-24 rounded-full object-cover border-4 border-gray-200">
                        </div>

                        <!-- Upload Button -->
                        <div>
                            <input type="file" name="profile_picture" id="profilePictureInput" accept="image/*" class="hidden">
                            <button type="button" onclick="document.getElementById('profilePictureInput').click()"
                                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                <i class="fas fa-camera mr-2"></i>Change Picture
                            </button>
                            <p class="text-sm text-gray-500 mt-2">JPG or PNG. Max size 2MB.</p>
                        </div>
                    </div>
                </div>

                <!-- Personal Information Section -->
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-semibold mb-4">Personal Information</h2>

                    <div class="space-y-4">
                        <!-- Display Name -->
                        <div>
                            <label for="displayName" class="block text-sm font-medium text-gray-700 mb-2">
                                Display Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="displayName" id="displayName" required
                                   value="{{ old('displayName', $user->getDisplayName()) }}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="text-sm text-gray-500 mt-1">This is how your name will appear on the platform</p>
                        </div>

                        <!-- Email (Read-only) -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email Address
                            </label>
                            <input type="email" id="email" readonly
                                   value="{{ $user->getEmail() }}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 cursor-not-allowed">
                            <p class="text-sm text-gray-500 mt-1">Email cannot be changed</p>
                        </div>

                        <!-- First Name -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="firstName" class="block text-sm font-medium text-gray-700 mb-2">
                                    First Name
                                </label>
                                <input type="text" name="firstName" id="firstName"
                                       value="{{ old('firstName', $user->firstName ?? '') }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <!-- Last Name -->
                            <div>
                                <label for="lastName" class="block text-sm font-medium text-gray-700 mb-2">
                                    Last Name
                                </label>
                                <input type="text" name="lastName" id="lastName"
                                       value="{{ old('lastName', $user->lastName ?? '') }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bio Section -->
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-semibold mb-4">About You</h2>

                    <div>
                        <label for="bio" class="block text-sm font-medium text-gray-700 mb-2">
                            Bio
                        </label>
                        <textarea name="bio" id="bio" rows="4" maxlength="500"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Tell viewers about yourself...">{{ old('bio', $user->bio ?? '') }}</textarea>
                        <p class="text-sm text-gray-500 mt-1"><span id="bioCount">0</span>/500 characters</p>
                    </div>
                </div>

                <!-- Preferences Section -->
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-semibold mb-4">Preferences</h2>

                    <div class="space-y-4">
                        <!-- Language Preference -->
                        <div>
                            <label for="language" class="block text-sm font-medium text-gray-700 mb-2">
                                Preferred Language
                            </label>
                            <select name="language" id="language"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="en" {{ old('language', $user->language ?? 'en') == 'en' ? 'selected' : '' }}>English</option>
                                <option value="es" {{ old('language', $user->language) == 'es' ? 'selected' : '' }}>Español</option>
                                <option value="he" {{ old('language', $user->language) == 'he' ? 'selected' : '' }}>עברית (Hebrew)</option>
                            </select>
                        </div>

                        <!-- Email Notifications -->
                        <div class="space-y-3">
                            <label class="flex items-center">
                                <input type="checkbox" name="email_notifications" value="1"
                                       {{ old('email_notifications', $user->emailNotifications ?? true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                                <span class="ml-3 text-sm text-gray-700">Receive email notifications</span>
                            </label>

                            <label class="flex items-center">
                                <input type="checkbox" name="subscribe_notifications" value="1"
                                       {{ old('subscribe_notifications', $user->subscribeNotifications ?? true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                                <span class="ml-3 text-sm text-gray-700">Notify me when channels I subscribe to upload</span>
                            </label>

                            <label class="flex items-center">
                                <input type="checkbox" name="comment_notifications" value="1"
                                       {{ old('comment_notifications', $user->commentNotifications ?? true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                                <span class="ml-3 text-sm text-gray-700">Notify me about comments on my videos</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Privacy Settings -->
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-semibold mb-4">Privacy</h2>

                    <div class="space-y-3">
                        <label class="flex items-center">
                            <input type="checkbox" name="show_subscriptions" value="1"
                                   {{ old('show_subscriptions', $user->showSubscriptions ?? true) ? 'checked' : '' }}
                                   class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                            <span class="ml-3 text-sm text-gray-700">Show my subscriptions publicly</span>
                        </label>

                        <label class="flex items-center">
                            <input type="checkbox" name="show_watch_history" value="1"
                                   {{ old('show_watch_history', $user->showWatchHistory ?? false) ? 'checked' : '' }}
                                   class="w-4 h-4 text-blue-600 focus:ring-blue-500 rounded">
                            <span class="ml-3 text-sm text-gray-700">Make watch history public</span>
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

        <!-- Danger Zone -->
        <div class="bg-red-50 border border-red-200 rounded-lg p-6 mt-6">
            <h2 class="text-lg font-semibold text-red-900 mb-4">
                <i class="fas fa-exclamation-triangle mr-2"></i>Danger Zone
            </h2>

            <div class="flex items-center justify-between">
                <div>
                    <p class="font-medium text-red-900">Delete Account</p>
                    <p class="text-sm text-red-700 mt-1">Once you delete your account, there is no going back. Please be certain.</p>
                </div>
                <button type="button" onclick="confirmDelete()"
                        class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                    Delete Account
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Profile picture preview
    document.getElementById('profilePictureInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('profilePicturePreview').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });

    // Bio character counter
    const bioTextarea = document.getElementById('bio');
    const bioCount = document.getElementById('bioCount');

    bioTextarea.addEventListener('input', function() {
        bioCount.textContent = this.value.length;
    });

    // Initial count
    bioCount.textContent = bioTextarea.value.length;

    // Delete account confirmation
    function confirmDelete() {
        if (confirm('Are you absolutely sure you want to delete your account? This action cannot be undone.')) {
            if (confirm('This will permanently delete all your videos, comments, and data. Type DELETE in the prompt to confirm.')) {
                const confirmation = prompt('Type DELETE to confirm account deletion:');
                if (confirmation === 'DELETE') {
                    // Submit delete form
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("platform.profile.delete") }}';

                    const csrfToken = document.createElement('input');
                    csrfToken.type = 'hidden';
                    csrfToken.name = '_token';
                    csrfToken.value = '{{ csrf_token() }}';

                    const methodField = document.createElement('input');
                    methodField.type = 'hidden';
                    methodField.name = '_method';
                    methodField.value = 'DELETE';

                    form.appendChild(csrfToken);
                    form.appendChild(methodField);
                    document.body.appendChild(form);
                    form.submit();
                } else {
                    alert('Account deletion cancelled.');
                }
            }
        }
    }
</script>
@endpush
