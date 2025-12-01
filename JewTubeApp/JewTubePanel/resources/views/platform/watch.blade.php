@extends('platform.layouts.app')

@section('title', $video->getTitle() . ' - JewTube')

@section('content')
    <div class="flex flex-col lg:flex-row">
        <!-- Main Video Section -->
        <div class="flex-1 p-6">
            <!-- Video Player Container -->
            <div class="bg-black rounded-lg overflow-hidden" style="aspect-ratio: 16/9;">
                <video id="video-player"
                       class="w-full h-full"
                       controls
                       autoplay
                       poster="{{ $video->getThumbnailUrl() }}">
                    <source src="{{ $video->getVideoUrl() }}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>

            <!-- Video Info -->
            <div class="mt-4">
                <!-- Title -->
                <h1 class="text-xl font-semibold">{{ $video->getTitle() }}</h1>

                <!-- Stats & Actions Bar -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mt-3 pb-3 border-b gap-3">
                    <div class="text-gray-600 text-sm sm:text-base">
                        <span>{{ $video->getFormattedViews() }} views</span>
                        <span class="mx-2">•</span>
                        @php
                            $uploadTime = $video->getUploadTime();
                            // Handle Unix timestamps (integers), string timestamps, and DateTime objects
                            if (is_int($uploadTime) || is_float($uploadTime)) {
                                $uploadTime = \Carbon\Carbon::createFromTimestamp($uploadTime);
                            } elseif (is_string($uploadTime)) {
                                $uploadTime = \Carbon\Carbon::parse($uploadTime);
                            } elseif ($uploadTime instanceof \DateTime && !$uploadTime instanceof \Carbon\Carbon) {
                                $uploadTime = \Carbon\Carbon::instance($uploadTime);
                            }
                            $timeAgo = $uploadTime ? $uploadTime->format('M d, Y') : 'Unknown';
                        @endphp
                        <span>{{ $timeAgo }}</span>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center flex-wrap gap-2">
                        @php
                            $hasLiked = $userLike && $userLike->isLike();
                            $hasDisliked = $userLike && $userLike->isDislike();
                        @endphp

                        <button onclick="likeVideo()" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
                            <i class="{{ $hasLiked ? 'fas text-blue-600' : 'far' }} fa-thumbs-up mr-2"></i>
                            <span id="like-count">{{ number_format($video->like_count ?? 0) }}</span>
                        </button>

                        <button onclick="dislikeVideo()" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
                            <i class="{{ $hasDisliked ? 'fas text-red-600' : 'far' }} fa-thumbs-down mr-2"></i>
                            <span id="dislike-count">{{ number_format($video->dislike_count ?? 0) }}</span>
                        </button>

                        <button onclick="shareVideo()" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
                            <i class="fas fa-share mr-2"></i>
                            <span class="hidden sm:inline">Share</span>
                        </button>

                        @auth('platform')
                            <button onclick="showDownloadModal()" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
                                <i class="fas fa-download mr-2"></i>
                                <span class="hidden sm:inline">Download</span>
                            </button>
                        @else
                            <a href="{{ route('platform.auth.login') }}" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
                                <i class="fas fa-download mr-2"></i>
                                <span class="hidden sm:inline">Sign In to Download</span>
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Channel Info & Subscribe -->
                @if($channel)
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mt-4 gap-3">
                        <div class="flex items-start w-full sm:w-auto">
                            <a href="{{ route('platform.channel', $channel->id ?? $video->getChannelId()) }}"
                               class="flex-shrink-0">
                                <img src="{{ $channel->getChannelThumbnail() }}"
                                     alt="{{ $channel->getChannelName() }}"
                                     class="w-12 h-12 rounded-full mr-3">
                            </a>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center">
                                    <a href="{{ route('platform.channel', $channel->id ?? $video->getChannelId()) }}"
                                       class="font-semibold hover:underline truncate">
                                        {{ $channel->getChannelName() }}
                                    </a>
                                    @if($channel->is_verified)
                                        <svg class="w-4 h-4 ml-1 text-gray-600 flex-shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                        </svg>
                                    @endif
                                </div>
                                <div class="text-sm text-gray-600">
                                    <span id="subscriber-count" data-count="{{ $channel->getSubscriberCount() }}">{{ number_format($channel->getSubscriberCount()) }} subscribers</span>
                                </div>
                            </div>
                        </div>

                        @php
                            $isSubscribed = false;
                            if (Auth::guard('platform')->check()) {
                                $user = Auth::guard('platform')->user();
                                $userId = $user->id;
                                $channelId = $channel->id ?? $video->getChannelId();
                                $isSubscribed = App\Models\Subscription::where('user_id', $userId)
                                    ->where('channel_id', $channelId)
                                    ->exists();
                            }
                        @endphp

                        <button id="subscribe-btn"
                                onclick="toggleSubscription('{{ $channel->id ?? $video->getChannelId() }}')"
                                class="px-4 py-2 font-medium rounded-full hover:opacity-80 transition-all duration-300 min-h-[44px] w-full sm:w-auto {{ $isSubscribed ? 'bg-gray-200 text-gray-700' : 'bg-red-600 text-white hover:bg-red-700' }}">
                            <span id="subscribe-text">{{ $isSubscribed ? 'SUBSCRIBED' : 'SUBSCRIBE' }}</span>
                            <i id="subscribe-spinner" class="fas fa-spinner fa-spin hidden ml-2"></i>
                        </button>
                    </div>
                @endif

                <!-- Description -->
                <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                    <div id="description-short" class="line-clamp-3">
                        {{ $video->description ?? 'No description available.' }}
                    </div>
                    <div id="description-full" class="hidden">
                        {{ $video->description ?? 'No description available.' }}
                    </div>
                    @if(strlen($video->description ?? '') > 200)
                        <button onclick="toggleDescription()"
                                id="description-toggle"
                                class="mt-2 text-gray-700 font-medium hover:underline">
                            SHOW MORE
                        </button>
                    @endif
                </div>

                <!-- Comments Section -->
                <div class="mt-6">
                    <div class="flex items-center mb-4">
                        <span class="text-lg font-medium">{{ $comments->count() }} Comments</span>
                        <button class="ml-8 flex items-center text-gray-700 hover:bg-gray-100 px-3 py-1 rounded">
                            <i class="fas fa-sort-amount-down mr-2"></i>
                            Sort by
                        </button>
                    </div>

                    <!-- Add Comment -->
                    @auth('platform')
                        @php
                            $user = Auth::guard('platform')->user();
                            $photoURL = $user->getPhotoURL();
                            if (!$photoURL) {
                                $name = $user->getDisplayName() ?? $user->getEmail() ?? 'User';
                                $photoURL = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&size=128&background=0D8ABC&color=fff';
                            }
                        @endphp
                        <div class="flex mb-6">
                            <img src="{{ $photoURL }}"
                                 alt="Your avatar"
                                 class="w-10 h-10 rounded-full mr-3">
                            <div class="flex-1">
                                <div id="comment-input-container">
                                    <textarea id="comment-text"
                                              placeholder="Add a comment..."
                                              class="w-full p-2 border-b border-gray-300 resize-none focus:outline-none focus:border-gray-600 transition-all"
                                              rows="1"
                                              onfocus="expandCommentBox()"
                                              onblur="collapseCommentBox()"></textarea>
                                    <div id="comment-actions" class="hidden mt-2 space-x-2 flex justify-end">
                                        <button onclick="cancelComment()" class="px-4 py-2 hover:bg-gray-100 rounded">
                                            Cancel
                                        </button>
                                        <button id="submit-comment-btn" onclick="submitComment()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition-all">
                                            <span id="submit-comment-text">Comment</span>
                                            <i id="submit-comment-spinner" class="fas fa-spinner fa-spin hidden ml-2"></i>
                                        </button>
                                    </div>
                                    <div id="comment-pending-message" class="hidden mt-2 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                                        <p class="text-sm text-yellow-800">
                                            <i class="fas fa-clock mr-2"></i>
                                            Your comment has been submitted and is pending approval.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="mb-6 p-4 bg-gray-50 rounded">
                            <p class="text-gray-600">Please <a href="{{ route('platform.auth.login') }}" class="text-blue-600 hover:underline">sign in</a> to comment</p>
                        </div>
                    @endauth

                    <!-- Comments List -->
                    <div id="comments-container">
                        @foreach($comments as $comment)
                            <div class="flex mb-4 {{ $comment->status === 'underreview' ? 'bg-yellow-50 border border-yellow-200 rounded-lg p-3' : '' }}">
                                <img src="{{ $comment->userAvatar ?? 'https://via.placeholder.com/40' }}"
                                     alt="{{ $comment->userName }}"
                                     class="w-10 h-10 rounded-full mr-3">
                                <div class="flex-1">
                                    <div class="flex items-center mb-1">
                                        <span class="font-medium text-sm">{{ $comment->userName }}</span>
                                        <span class="text-xs text-gray-500 ml-2">
                                            {{ $comment->commentTime->diffForHumans() }}
                                        </span>
                                        @if($comment->status === 'underreview')
                                            <span class="ml-2 text-xs bg-yellow-200 text-yellow-800 px-2 py-1 rounded">
                                                <i class="fas fa-clock mr-1"></i>
                                                Pending Approval
                                            </span>
                                        @endif
                                        @if($comment->edited)
                                            <span class="ml-2 text-xs text-gray-500">(edited)</span>
                                        @endif

                                        <!-- Delete button - only show to comment owner -->
                                        @auth('platform')
                                            @php
                                                $currentUser = Auth::guard('platform')->user();
                                                // Support both Firebase UID and MySQL ID for comment ownership check
                                                $isOwner = $comment->userId === $currentUser->firebase_uid || $comment->userId == $currentUser->id;
                                            @endphp
                                            @if($isOwner)
                                                <button onclick="deleteComment('{{ $comment->id }}')"
                                                        class="ml-auto text-xs {{ $comment->status === 'underreview' ? 'text-red-600 hover:text-red-800' : 'text-gray-500 hover:text-red-600' }} transition-colors"
                                                        title="Delete comment">
                                                    <i class="fas fa-trash-alt"></i>
                                                    <span class="ml-1">Delete</span>
                                                </button>
                                            @endif
                                        @endauth
                                    </div>
                                    <p class="text-sm {{ $comment->status === 'underreview' ? 'text-gray-600' : '' }}">
                                        {{ $comment->comment }}
                                    </p>

                                    <!-- Like/Dislike buttons - ONLY show for approved comments -->
                                    @if($comment->status === 'approved')
                                        <div class="flex items-center mt-2 space-x-4">
                                            @auth('platform')
                                                @php
                                                    $currentUser = Auth::guard('platform')->user();
                                                    // Support both Firebase UID and MySQL ID in likedBy/dislikedBy arrays
                                                    $likedBy = $comment->likedBy ?? [];
                                                    $dislikedBy = $comment->dislikedBy ?? [];
                                                    $hasLiked = in_array($currentUser->firebase_uid, $likedBy) || in_array($currentUser->id, $likedBy);
                                                    $hasDisliked = in_array($currentUser->firebase_uid, $dislikedBy) || in_array($currentUser->id, $dislikedBy);
                                                @endphp
                                                <button onclick="likeComment('{{ $comment->id }}')"
                                                        class="text-gray-600 hover:text-gray-800"
                                                        data-comment-id="{{ $comment->id }}">
                                                    <i class="{{ $hasLiked ? 'fas text-blue-600' : 'far' }} fa-thumbs-up text-sm"></i>
                                                    <span class="ml-1 text-xs comment-like-count-{{ $comment->id }}">{{ $comment->getLikesCount() }}</span>
                                                </button>
                                                <button onclick="dislikeComment('{{ $comment->id }}')"
                                                        class="text-gray-600 hover:text-gray-800"
                                                        data-comment-id="{{ $comment->id }}">
                                                    <i class="{{ $hasDisliked ? 'fas text-red-600' : 'far' }} fa-thumbs-down text-sm"></i>
                                                    @if($comment->getDislikesCount() > 0)
                                                        <span class="ml-1 text-xs comment-dislike-count-{{ $comment->id }}">{{ $comment->getDislikesCount() }}</span>
                                                    @endif
                                                </button>
                                            @else
                                                <button class="text-gray-600 hover:text-gray-800">
                                                    <i class="far fa-thumbs-up text-sm"></i>
                                                    <span class="ml-1 text-xs">{{ $comment->getLikesCount() }}</span>
                                                </button>
                                                <button class="text-gray-600 hover:text-gray-800">
                                                    <i class="far fa-thumbs-down text-sm"></i>
                                                    @if($comment->getDislikesCount() > 0)
                                                        <span class="ml-1 text-xs">{{ $comment->getDislikesCount() }}</span>
                                                    @endif
                                                </button>
                                            @endauth
                                        </div>
                                    @else
                                        <div class="mt-2 text-xs text-yellow-700">
                                            <i class="fas fa-info-circle mr-1"></i>
                                            Interactions will be available once approved
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Videos Sidebar -->
        <div class="lg:w-96 p-6 pt-0 lg:pt-6">
            <h3 class="font-medium mb-4">Related Videos</h3>
            <div class="space-y-3">
                @foreach($relatedVideos as $relatedVideo)
                    <a href="{{ route('platform.watch', $relatedVideo->id) }}"
                       class="flex space-x-2 hover:bg-gray-50 p-1 -m-1 rounded">
                        <!-- Thumbnail -->
                        <div class="relative w-40 flex-shrink-0">
                            <div class="relative pb-[56.25%] bg-gray-200 rounded">
                                <img src="{{ $relatedVideo->getThumbnailUrl() }}"
                                     alt="{{ $relatedVideo->getTitle() }}"
                                     class="absolute inset-0 w-full h-full object-cover rounded">
                                @if($relatedVideo->getDuration())
                                    <span class="absolute bottom-1 right-1 bg-black bg-opacity-80 text-white text-xs px-1 rounded">
                                        {{ $relatedVideo->getFormattedDuration() }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Info -->
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-medium line-clamp-2 mb-1">
                                {{ $relatedVideo->getTitle() }}
                            </h4>
                            @if(isset($relatedChannels[$relatedVideo->getChannelId()]))
                                <p class="text-xs text-gray-600 truncate">
                                    {{ $relatedChannels[$relatedVideo->getChannelId()]->channelName ?? $relatedVideo->getChannelName() }}
                                </p>
                            @else
                                <p class="text-xs text-gray-600 truncate">
                                    {{ $relatedVideo->getChannelName() }}
                                </p>
                            @endif
                            <p class="text-xs text-gray-600">
                                {{ $relatedVideo->getFormattedViews() }} views
                                <span class="mx-1">•</span>
                                @php
                                    $uploadTime = $relatedVideo->getUploadTime();
                                    // Handle Unix timestamps (integers), string timestamps, and DateTime objects
                                    if (is_int($uploadTime) || is_float($uploadTime)) {
                                        $uploadTime = \Carbon\Carbon::createFromTimestamp($uploadTime);
                                    } elseif (is_string($uploadTime)) {
                                        $uploadTime = \Carbon\Carbon::parse($uploadTime);
                                    } elseif ($uploadTime instanceof \DateTime && !$uploadTime instanceof \Carbon\Carbon) {
                                        $uploadTime = \Carbon\Carbon::instance($uploadTime);
                                    }
                                    $timeAgo = $uploadTime?->diffForHumans() ?? 'Unknown';
                                @endphp
                                <span>{{ $timeAgo }}</span>
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Download Modal -->
    <div id="download-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg max-w-md w-full p-6 relative">
            <button onclick="closeDownloadModal()" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-xl"></i>
            </button>

            <h3 class="text-xl font-semibold mb-4">Download Video</h3>
            <p class="text-gray-600 mb-6">Choose download format:</p>

            <div class="space-y-3">
                <button onclick="downloadVideo()" class="w-full flex items-center justify-between p-4 border-2 border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-all">
                    <div class="flex items-center">
                        <i class="fas fa-video text-blue-600 text-2xl mr-4"></i>
                        <div class="text-left">
                            <div class="font-semibold">Video (MP4)</div>
                            <div class="text-sm text-gray-500">Download full video with audio</div>
                        </div>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400"></i>
                </button>

                <button onclick="downloadAudio()" class="w-full flex items-center justify-between p-4 border-2 border-gray-200 rounded-lg hover:border-green-500 hover:bg-green-50 transition-all">
                    <div class="flex items-center">
                        <i class="fas fa-music text-green-600 text-2xl mr-4"></i>
                        <div class="text-left">
                            <div class="font-semibold">Audio Only (MP3)</div>
                            <div class="text-sm text-gray-500">Extract and download audio only</div>
                        </div>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400"></i>
                </button>
            </div>

            <button onclick="closeDownloadModal()" class="mt-6 w-full py-2 px-4 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-all">
                Cancel
            </button>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Toggle description
    function toggleDescription() {
        const shortDesc = document.getElementById('description-short');
        const fullDesc = document.getElementById('description-full');
        const toggleBtn = document.getElementById('description-toggle');

        if (fullDesc.classList.contains('hidden')) {
            shortDesc.classList.add('hidden');
            fullDesc.classList.remove('hidden');
            toggleBtn.textContent = 'SHOW LESS';
        } else {
            shortDesc.classList.remove('hidden');
            fullDesc.classList.add('hidden');
            toggleBtn.textContent = 'SHOW MORE';
        }
    }

    // Comment box expand/collapse
    let commentBoxExpanded = false;
    let blurTimeout = null;

    function expandCommentBox() {
        const textarea = document.getElementById('comment-text');
        const actions = document.getElementById('comment-actions');

        clearTimeout(blurTimeout);
        commentBoxExpanded = true;

        textarea.rows = 3;
        textarea.classList.remove('border-b');
        textarea.classList.add('border', 'rounded-lg');
        actions.classList.remove('hidden');
    }

    function collapseCommentBox() {
        blurTimeout = setTimeout(() => {
            const textarea = document.getElementById('comment-text');
            const actions = document.getElementById('comment-actions');

            if (!textarea.value.trim() && commentBoxExpanded) {
                textarea.rows = 1;
                textarea.classList.add('border-b');
                textarea.classList.remove('border', 'rounded-lg');
                actions.classList.add('hidden');
                commentBoxExpanded = false;
            }
        }, 200);
    }

    function cancelComment() {
        const textarea = document.getElementById('comment-text');
        const actions = document.getElementById('comment-actions');
        const pendingMessage = document.getElementById('comment-pending-message');

        textarea.value = '';
        textarea.rows = 1;
        textarea.classList.add('border-b');
        textarea.classList.remove('border', 'rounded-lg');
        actions.classList.add('hidden');
        pendingMessage.classList.add('hidden');
        commentBoxExpanded = false;
    }

    // Submit comment
    function submitComment() {
        const content = document.getElementById('comment-text').value;
        const btn = document.getElementById('submit-comment-btn');
        const btnText = document.getElementById('submit-comment-text');
        const spinner = document.getElementById('submit-comment-spinner');
        const pendingMessage = document.getElementById('comment-pending-message');

        if (!content.trim()) return;

        // Show loading state
        btn.disabled = true;
        btn.classList.add('opacity-70', 'cursor-not-allowed');
        spinner.classList.remove('hidden');

        console.log('Submitting comment to:', '/comment');
        console.log('Comment data:', { videoId: '{{ $video->id }}', content: content });

        fetch('/comment', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                videoId: '{{ $video->id }}',
                content: content
            })
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);

            // Hide loading state
            spinner.classList.add('hidden');
            btn.disabled = false;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');

            if (data.success) {
                // Show pending approval message
                pendingMessage.classList.remove('hidden');

                // Clear textarea and reset form
                const textarea = document.getElementById('comment-text');
                const actions = document.getElementById('comment-actions');

                textarea.value = '';
                textarea.rows = 1;
                textarea.classList.add('border-b');
                textarea.classList.remove('border', 'rounded-lg');
                actions.classList.add('hidden');
                commentBoxExpanded = false;

                // Auto-hide pending message after 5 seconds
                setTimeout(() => {
                    pendingMessage.classList.add('hidden');
                }, 5000);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Failed to submit comment',
                    text: data.message || 'Please try again',
                    confirmButtonColor: '#3b82f6'
                });
            }
        })
        .catch(error => {
            console.error('Comment submission error:', error);
            spinner.classList.add('hidden');
            btn.disabled = false;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred. Please try again.',
                confirmButtonColor: '#3b82f6'
            });
        });
    }

    // Like comment - Optimistic UI
    function likeComment(commentId) {
        const likeBtn = event.currentTarget;
        const icon = likeBtn.querySelector('i');
        const likeCountEl = document.querySelector('.comment-like-count-' + commentId);
        const parent = likeBtn.closest('.flex');
        const dislikeBtn = parent.querySelector('button:nth-child(2)');
        const dislikeIcon = dislikeBtn ? dislikeBtn.querySelector('i') : null;
        const dislikeCountEl = document.querySelector('.comment-dislike-count-' + commentId);

        // Store original state
        const wasLiked = icon.classList.contains('fas') && icon.classList.contains('text-blue-600');
        const wasDisliked = dislikeIcon && dislikeIcon.classList.contains('fas') && dislikeIcon.classList.contains('text-red-600');
        const originalLikeCount = likeCountEl ? parseInt(likeCountEl.textContent) : 0;
        const originalDislikeCount = dislikeCountEl ? parseInt(dislikeCountEl.textContent) : 0;

        // Disable buttons
        likeBtn.disabled = true;
        if (dislikeBtn) dislikeBtn.disabled = true;

        // Optimistic update
        if (wasLiked) {
            // Unlike
            icon.classList.remove('fas', 'text-blue-600');
            icon.classList.add('far');
            if (likeCountEl) {
                likeCountEl.textContent = originalLikeCount - 1;
            }
        } else {
            // Like
            icon.classList.remove('far');
            icon.classList.add('fas', 'text-blue-600');
            if (likeCountEl) {
                likeCountEl.textContent = originalLikeCount + 1;
            }

            // Remove dislike if present
            if (wasDisliked && dislikeIcon) {
                dislikeIcon.classList.remove('fas', 'text-red-600');
                dislikeIcon.classList.add('far');
                if (dislikeCountEl) {
                    const newCount = Math.max(0, originalDislikeCount - 1);
                    if (newCount === 0) {
                        dislikeCountEl.remove();
                    } else {
                        dislikeCountEl.textContent = newCount;
                    }
                }
            }
        }

        // Process in background
        fetch(`/comment/${commentId}/like`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            if (response.status === 401) {
                window.location.href = '{{ route("platform.auth.login") }}';
                return null;
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;

            likeBtn.disabled = false;
            if (dislikeBtn) dislikeBtn.disabled = false;

            if (!data.success) {
                // Rollback on error
                if (wasLiked) {
                    icon.classList.remove('far');
                    icon.classList.add('fas', 'text-blue-600');
                } else {
                    icon.classList.remove('fas', 'text-blue-600');
                    icon.classList.add('far');
                }
                if (likeCountEl) {
                    likeCountEl.textContent = originalLikeCount;
                }

                if (wasDisliked && dislikeIcon) {
                    dislikeIcon.classList.remove('far');
                    dislikeIcon.classList.add('fas', 'text-red-600');
                    if (dislikeCountEl && dislikeCountEl.parentNode) {
                        dislikeCountEl.textContent = originalDislikeCount;
                    } else if (originalDislikeCount > 0) {
                        // Re-create dislike count if it was removed
                        const span = document.createElement('span');
                        span.className = 'ml-1 text-xs comment-dislike-count-' + commentId;
                        span.textContent = originalDislikeCount;
                        dislikeBtn.appendChild(span);
                    }
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to like comment',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        })
        .catch(error => {
            console.error('Comment like error:', error);
            likeBtn.disabled = false;
            if (dislikeBtn) dislikeBtn.disabled = false;

            // Rollback
            if (wasLiked) {
                icon.classList.remove('far');
                icon.classList.add('fas', 'text-blue-600');
            } else {
                icon.classList.remove('fas', 'text-blue-600');
                icon.classList.add('far');
            }
            if (likeCountEl) {
                likeCountEl.textContent = originalLikeCount;
            }

            if (wasDisliked && dislikeIcon) {
                dislikeIcon.classList.remove('far');
                dislikeIcon.classList.add('fas', 'text-red-600');
                if (dislikeCountEl && dislikeCountEl.parentNode) {
                    dislikeCountEl.textContent = originalDislikeCount;
                } else if (originalDislikeCount > 0) {
                    const span = document.createElement('span');
                    span.className = 'ml-1 text-xs comment-dislike-count-' + commentId;
                    span.textContent = originalDislikeCount;
                    dislikeBtn.appendChild(span);
                }
            }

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

    // Dislike comment - Optimistic UI
    function dislikeComment(commentId) {
        const dislikeBtn = event.currentTarget;
        const icon = dislikeBtn.querySelector('i');
        let dislikeCountEl = document.querySelector('.comment-dislike-count-' + commentId);
        const parent = dislikeBtn.closest('.flex');
        const likeBtn = parent.querySelector('button:nth-child(1)');
        const likeIcon = likeBtn ? likeBtn.querySelector('i') : null;
        const likeCountEl = document.querySelector('.comment-like-count-' + commentId);

        // Store original state
        const wasDisliked = icon.classList.contains('fas') && icon.classList.contains('text-red-600');
        const wasLiked = likeIcon && likeIcon.classList.contains('fas') && likeIcon.classList.contains('text-blue-600');
        const originalDislikeCount = dislikeCountEl ? parseInt(dislikeCountEl.textContent) : 0;
        const originalLikeCount = likeCountEl ? parseInt(likeCountEl.textContent) : 0;
        const dislikeCountExisted = !!dislikeCountEl;

        // Disable buttons
        dislikeBtn.disabled = true;
        if (likeBtn) likeBtn.disabled = true;

        // Optimistic update
        if (wasDisliked) {
            // Remove dislike
            icon.classList.remove('fas', 'text-red-600');
            icon.classList.add('far');
            if (dislikeCountEl) {
                const newCount = Math.max(0, originalDislikeCount - 1);
                if (newCount === 0) {
                    dislikeCountEl.remove();
                    dislikeCountEl = null;
                } else {
                    dislikeCountEl.textContent = newCount;
                }
            }
        } else {
            // Dislike
            icon.classList.remove('far');
            icon.classList.add('fas', 'text-red-600');
            if (!dislikeCountEl) {
                dislikeCountEl = document.createElement('span');
                dislikeCountEl.className = 'ml-1 text-xs comment-dislike-count-' + commentId;
                dislikeBtn.appendChild(dislikeCountEl);
            }
            dislikeCountEl.textContent = originalDislikeCount + 1;

            // Remove like if present
            if (wasLiked && likeIcon) {
                likeIcon.classList.remove('fas', 'text-blue-600');
                likeIcon.classList.add('far');
                if (likeCountEl) {
                    likeCountEl.textContent = Math.max(0, originalLikeCount - 1);
                }
            }
        }

        // Process in background
        fetch(`/comment/${commentId}/dislike`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            if (response.status === 401) {
                window.location.href = '{{ route("platform.auth.login") }}';
                return null;
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;

            dislikeBtn.disabled = false;
            if (likeBtn) likeBtn.disabled = false;

            if (!data.success) {
                // Rollback on error
                if (wasDisliked) {
                    icon.classList.remove('far');
                    icon.classList.add('fas', 'text-red-600');
                } else {
                    icon.classList.remove('fas', 'text-red-600');
                    icon.classList.add('far');
                }

                // Restore dislike count
                dislikeCountEl = document.querySelector('.comment-dislike-count-' + commentId);
                if (dislikeCountExisted) {
                    if (!dislikeCountEl && originalDislikeCount > 0) {
                        const span = document.createElement('span');
                        span.className = 'ml-1 text-xs comment-dislike-count-' + commentId;
                        span.textContent = originalDislikeCount;
                        dislikeBtn.appendChild(span);
                    } else if (dislikeCountEl) {
                        dislikeCountEl.textContent = originalDislikeCount;
                    }
                } else if (dislikeCountEl) {
                    dislikeCountEl.remove();
                }

                // Restore like state
                if (wasLiked && likeIcon) {
                    likeIcon.classList.remove('far');
                    likeIcon.classList.add('fas', 'text-blue-600');
                    if (likeCountEl) {
                        likeCountEl.textContent = originalLikeCount;
                    }
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to dislike comment',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        })
        .catch(error => {
            console.error('Comment dislike error:', error);
            dislikeBtn.disabled = false;
            if (likeBtn) likeBtn.disabled = false;

            // Rollback
            if (wasDisliked) {
                icon.classList.remove('far');
                icon.classList.add('fas', 'text-red-600');
            } else {
                icon.classList.remove('fas', 'text-red-600');
                icon.classList.add('far');
            }

            dislikeCountEl = document.querySelector('.comment-dislike-count-' + commentId);
            if (dislikeCountExisted) {
                if (!dislikeCountEl && originalDislikeCount > 0) {
                    const span = document.createElement('span');
                    span.className = 'ml-1 text-xs comment-dislike-count-' + commentId;
                    span.textContent = originalDislikeCount;
                    dislikeBtn.appendChild(span);
                } else if (dislikeCountEl) {
                    dislikeCountEl.textContent = originalDislikeCount;
                }
            } else if (dislikeCountEl) {
                dislikeCountEl.remove();
            }

            if (wasLiked && likeIcon) {
                likeIcon.classList.remove('far');
                likeIcon.classList.add('fas', 'text-blue-600');
                if (likeCountEl) {
                    likeCountEl.textContent = originalLikeCount;
                }
            }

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

    // Delete comment - Optimistic UI update
    function deleteComment(commentId) {
        const commentContainer = document.getElementById('comments-container');
        const commentElements = commentContainer.querySelectorAll('.flex.mb-4');
        let deletedElement = null;

        // Find the comment element
        commentElements.forEach(element => {
            const deleteBtn = element.querySelector(`button[onclick*="${commentId}"]`);
            if (deleteBtn) {
                deletedElement = element;
            }
        });

        if (!deletedElement) return;

        // Optimistic update - Remove immediately from UI
        deletedElement.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
        deletedElement.style.opacity = '0';
        deletedElement.style.transform = 'translateX(-20px)';

        // Store element for potential rollback
        const elementClone = deletedElement.cloneNode(true);
        const elementParent = deletedElement.parentNode;
        const nextSibling = deletedElement.nextSibling;

        setTimeout(() => {
            deletedElement.remove();

            // Update comment count
            const commentCountEl = document.querySelector('.comment-count');
            if (commentCountEl) {
                const currentCount = parseInt(commentCountEl.textContent);
                commentCountEl.textContent = currentCount - 1;
            }

            // Show message if no comments left
            if (commentContainer.children.length === 0) {
                commentContainer.innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-comments text-4xl mb-2"></i><p>No comments yet. Be the first to comment!</p></div>';
            }
        }, 300);

        // Delete in background
        fetch(`/comment/${commentId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                // Rollback - restore the comment
                if (nextSibling) {
                    elementParent.insertBefore(elementClone, nextSibling);
                } else {
                    elementParent.appendChild(elementClone);
                }

                // Restore count
                const commentCountEl = document.querySelector('.comment-count');
                if (commentCountEl) {
                    const currentCount = parseInt(commentCountEl.textContent);
                    commentCountEl.textContent = currentCount + 1;
                }

                // Animate back in
                elementClone.style.opacity = '0';
                elementClone.style.transform = 'translateX(-20px)';
                setTimeout(() => {
                    elementClone.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
                    elementClone.style.opacity = '1';
                    elementClone.style.transform = 'translateX(0)';
                }, 10);

                // Show error toast
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to delete comment',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        })
        .catch(error => {
            console.error('Comment deletion error:', error);
            // Rollback on error
            if (nextSibling) {
                elementParent.insertBefore(elementClone, nextSibling);
            } else {
                elementParent.appendChild(elementClone);
            }

            // Restore count
            const commentCountEl = document.querySelector('.comment-count');
            if (commentCountEl) {
                const currentCount = parseInt(commentCountEl.textContent);
                commentCountEl.textContent = currentCount + 1;
            }

            // Animate back in
            elementClone.style.opacity = '0';
            elementClone.style.transform = 'translateX(-20px)';
            setTimeout(() => {
                elementClone.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
                elementClone.style.opacity = '1';
                elementClone.style.transform = 'translateX(0)';
            }, 10);

            // Show error toast
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Network error - comment restored',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        });
    }

    // Like video - Optimistic UI
    function likeVideo() {
        const likeBtn = event.currentTarget;
        const likeIcon = likeBtn.querySelector('i');
        const likeCountSpan = document.getElementById('like-count');
        const dislikeBtn = document.querySelector('button[onclick="dislikeVideo()"]');
        const dislikeIcon = dislikeBtn.querySelector('i');
        const dislikeCountSpan = document.getElementById('dislike-count');

        // Store original state
        const originalLikeCount = parseInt(likeCountSpan.textContent.replace(/,/g, ''));
        const originalDislikeCount = parseInt(dislikeCountSpan.textContent.replace(/,/g, ''));
        const wasLiked = likeIcon.classList.contains('fas');
        const wasDisliked = dislikeIcon.classList.contains('fas');

        // Disable buttons during request
        likeBtn.disabled = true;
        dislikeBtn.disabled = true;

        // Optimistic update
        if (wasLiked) {
            // Unlike
            likeIcon.classList.remove('fas', 'text-blue-600');
            likeIcon.classList.add('far');
            likeCountSpan.textContent = new Intl.NumberFormat().format(originalLikeCount - 1);
        } else {
            // Like
            likeIcon.classList.remove('far');
            likeIcon.classList.add('fas', 'text-blue-600');
            likeCountSpan.textContent = new Intl.NumberFormat().format(originalLikeCount + 1);

            // If was disliked, remove dislike
            if (wasDisliked) {
                dislikeIcon.classList.remove('fas', 'text-red-600');
                dislikeIcon.classList.add('far');
                dislikeCountSpan.textContent = new Intl.NumberFormat().format(Math.max(0, originalDislikeCount - 1));
            }
        }

        // Process in background
        fetch('/like/{{ $video->id }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            likeBtn.disabled = false;
            dislikeBtn.disabled = false;

            if (!data.success) {
                // Rollback on error
                if (wasLiked) {
                    likeIcon.classList.remove('far');
                    likeIcon.classList.add('fas', 'text-blue-600');
                } else {
                    likeIcon.classList.remove('fas', 'text-blue-600');
                    likeIcon.classList.add('far');
                }
                likeCountSpan.textContent = new Intl.NumberFormat().format(originalLikeCount);

                if (wasDisliked) {
                    dislikeIcon.classList.remove('far');
                    dislikeIcon.classList.add('fas', 'text-red-600');
                    dislikeCountSpan.textContent = new Intl.NumberFormat().format(originalDislikeCount);
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to update like',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        })
        .catch(error => {
            console.error('Like error:', error);
            likeBtn.disabled = false;
            dislikeBtn.disabled = false;

            // Rollback
            if (wasLiked) {
                likeIcon.classList.remove('far');
                likeIcon.classList.add('fas', 'text-blue-600');
            } else {
                likeIcon.classList.remove('fas', 'text-blue-600');
                likeIcon.classList.add('far');
            }
            likeCountSpan.textContent = new Intl.NumberFormat().format(originalLikeCount);

            if (wasDisliked) {
                dislikeIcon.classList.remove('far');
                dislikeIcon.classList.add('fas', 'text-red-600');
                dislikeCountSpan.textContent = new Intl.NumberFormat().format(originalDislikeCount);
            }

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

    // Dislike video - Optimistic UI
    function dislikeVideo() {
        const dislikeBtn = event.currentTarget;
        const dislikeIcon = dislikeBtn.querySelector('i');
        const dislikeCountSpan = document.getElementById('dislike-count');
        const likeBtn = document.querySelector('button[onclick="likeVideo()"]');
        const likeIcon = likeBtn.querySelector('i');
        const likeCountSpan = document.getElementById('like-count');

        // Store original state
        const originalLikeCount = parseInt(likeCountSpan.textContent.replace(/,/g, ''));
        const originalDislikeCount = parseInt(dislikeCountSpan.textContent.replace(/,/g, ''));
        const wasLiked = likeIcon.classList.contains('fas');
        const wasDisliked = dislikeIcon.classList.contains('fas');

        // Disable buttons during request
        likeBtn.disabled = true;
        dislikeBtn.disabled = true;

        // Optimistic update
        if (wasDisliked) {
            // Remove dislike
            dislikeIcon.classList.remove('fas', 'text-red-600');
            dislikeIcon.classList.add('far');
            dislikeCountSpan.textContent = new Intl.NumberFormat().format(Math.max(0, originalDislikeCount - 1));
        } else {
            // Dislike
            dislikeIcon.classList.remove('far');
            dislikeIcon.classList.add('fas', 'text-red-600');
            dislikeCountSpan.textContent = new Intl.NumberFormat().format(originalDislikeCount + 1);

            // If was liked, remove like
            if (wasLiked) {
                likeIcon.classList.remove('fas', 'text-blue-600');
                likeIcon.classList.add('far');
                likeCountSpan.textContent = new Intl.NumberFormat().format(Math.max(0, originalLikeCount - 1));
            }
        }

        // Process in background
        fetch('/dislike/{{ $video->id }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            likeBtn.disabled = false;
            dislikeBtn.disabled = false;

            if (!data.success) {
                // Rollback on error
                if (wasDisliked) {
                    dislikeIcon.classList.remove('far');
                    dislikeIcon.classList.add('fas', 'text-red-600');
                } else {
                    dislikeIcon.classList.remove('fas', 'text-red-600');
                    dislikeIcon.classList.add('far');
                }
                dislikeCountSpan.textContent = new Intl.NumberFormat().format(originalDislikeCount);

                if (wasLiked) {
                    likeIcon.classList.remove('far');
                    likeIcon.classList.add('fas', 'text-blue-600');
                    likeCountSpan.textContent = new Intl.NumberFormat().format(originalLikeCount);
                }

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to update dislike',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }
        })
        .catch(error => {
            console.error('Dislike error:', error);
            likeBtn.disabled = false;
            dislikeBtn.disabled = false;

            // Rollback
            if (wasDisliked) {
                dislikeIcon.classList.remove('far');
                dislikeIcon.classList.add('fas', 'text-red-600');
            } else {
                dislikeIcon.classList.remove('fas', 'text-red-600');
                dislikeIcon.classList.add('far');
            }
            dislikeCountSpan.textContent = new Intl.NumberFormat().format(originalDislikeCount);

            if (wasLiked) {
                likeIcon.classList.remove('far');
                likeIcon.classList.add('fas', 'text-blue-600');
                likeCountSpan.textContent = new Intl.NumberFormat().format(originalLikeCount);
            }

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

    // Toggle subscription - Optimistic UI
    function toggleSubscription(channelId) {
        const btn = document.getElementById('subscribe-btn');
        const btnText = document.getElementById('subscribe-text');
        const spinner = document.getElementById('subscribe-spinner');
        const isSubscribed = btnText.textContent.trim() === 'SUBSCRIBED';

        // Store original state for rollback
        const originalText = btnText.textContent;
        const originalClasses = {
            bg: isSubscribed ? ['bg-gray-200'] : ['bg-red-600'],
            text: isSubscribed ? ['text-gray-700'] : ['text-white'],
            hover: isSubscribed ? [] : ['hover:bg-red-700']
        };

        // OPTIMISTIC UPDATE - Update UI immediately
        btn.disabled = true;
        if (isSubscribed) {
            // Unsubscribe
            btnText.textContent = 'SUBSCRIBE';
            btn.classList.remove('bg-gray-200', 'text-gray-700');
            btn.classList.add('bg-red-600', 'text-white', 'hover:bg-red-700');
        } else {
            // Subscribe
            btnText.textContent = 'SUBSCRIBED';
            btn.classList.remove('bg-red-600', 'text-white', 'hover:bg-red-700');
            btn.classList.add('bg-gray-200', 'text-gray-700');
        }

        // Brief animation
        btn.classList.add('scale-105');
        setTimeout(() => btn.classList.remove('scale-105'), 200);

        // Re-enable button immediately (optimistic)
        setTimeout(() => {
            btn.disabled = false;
        }, 300);

        // Process request in background
        const subscribeUrl = `/subscribe/${channelId}`;
        const unsubscribeUrl = `/unsubscribe/${channelId}`;
        const url = isSubscribed ? unsubscribeUrl : subscribeUrl;

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            // Check for 401 - need to login
            if (response.status === 401) {
                // Rollback UI changes
                btnText.textContent = originalText;
                btn.classList.remove('bg-gray-200', 'text-gray-700', 'bg-red-600', 'text-white', 'hover:bg-red-700');
                originalClasses.bg.forEach(cls => btn.classList.add(cls));
                originalClasses.text.forEach(cls => btn.classList.add(cls));
                originalClasses.hover.forEach(cls => btn.classList.add(cls));

                window.location.href = '{{ route("platform.auth.login") }}';
                return null;
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;

            if (!data.success) {
                // ROLLBACK on error
                btnText.textContent = originalText;
                btn.classList.remove('bg-gray-200', 'text-gray-700', 'bg-red-600', 'text-white', 'hover:bg-red-700');
                originalClasses.bg.forEach(cls => btn.classList.add(cls));
                originalClasses.text.forEach(cls => btn.classList.add(cls));
                originalClasses.hover.forEach(cls => btn.classList.add(cls));

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to update subscription',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            } else {
                // SUCCESS - Update subscriber count from API response
                if (data.subscriberCount !== undefined) {
                    const subscriberCountEl = document.getElementById('subscriber-count');
                    if (subscriberCountEl) {
                        const formattedCount = new Intl.NumberFormat().format(data.subscriberCount);
                        subscriberCountEl.textContent = formattedCount + ' subscribers';
                        subscriberCountEl.setAttribute('data-count', data.subscriberCount);
                    }
                }
            }
        })
        .catch(error => {
            console.error('Subscription error:', error);

            // ROLLBACK on network error
            btnText.textContent = originalText;
            btn.classList.remove('bg-gray-200', 'text-gray-700', 'bg-red-600', 'text-white', 'hover:bg-red-700');
            originalClasses.bg.forEach(cls => btn.classList.add(cls));
            originalClasses.text.forEach(cls => btn.classList.add(cls));
            originalClasses.hover.forEach(cls => btn.classList.add(cls));
            btn.disabled = false;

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

    // Share video
    function shareVideo() {
        const videoUrl = window.location.href;
        const videoTitle = '{{ $video->getTitle() }}';

        // Check if Web Share API is supported
        if (navigator.share) {
            navigator.share({
                title: videoTitle,
                url: videoUrl
            }).catch(error => {
                console.log('Share cancelled or failed:', error);
            });
        } else {
            // Fallback: Copy link to clipboard
            navigator.clipboard.writeText(videoUrl).then(() => {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Link copied to clipboard!',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }).catch(error => {
                console.error('Copy failed:', error);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to copy link',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            });
        }
    }

    // Download modal functions
    function showDownloadModal() {
        document.getElementById('download-modal').classList.remove('hidden');
    }

    function closeDownloadModal() {
        document.getElementById('download-modal').classList.add('hidden');
    }

    // Download video
    function downloadVideo() {
        const videoUrl = '{{ $video->getVideoUrl() }}';
        const videoTitle = '{{ $video->getTitle() }}';

        // Create temporary link and trigger download
        const a = document.createElement('a');
        a.href = videoUrl;
        a.download = videoTitle + '.mp4';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);

        closeDownloadModal();

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Video download started',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }

    // Download audio
    function downloadAudio() {
        const videoId = '{{ $video->id }}';
        const videoTitle = '{{ $video->getTitle() }}';

        closeDownloadModal();

        // Show loading state
        Swal.fire({
            title: 'Preparing audio download...',
            html: 'This may take a moment if it\'s the first time downloading audio from this video.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Call backend to get/create audio file
        fetch(`/video/${videoId}/download-audio`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            // Check if user is authenticated
            if (response.status === 401) {
                Swal.close();
                Swal.fire({
                    icon: 'warning',
                    title: 'Authentication Required',
                    text: 'Please log in to download audio',
                    confirmButtonColor: '#3b82f6'
                }).then(() => {
                    window.location.href = '{{ route("platform.auth.login") }}';
                });
                return null;
            }

            // Check for other errors
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            return response.json();
        })
        .then(data => {
            // If null (401 redirect), stop here
            if (!data) return;

            Swal.close();

            if (data.success && data.audioUrl) {
                // Create temporary link and trigger download
                const a = document.createElement('a');
                a.href = data.audioUrl;
                a.download = videoTitle + '.mp3';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Audio download started',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Download failed',
                    text: data.message || 'Failed to prepare audio download',
                    confirmButtonColor: '#3b82f6'
                });
            }
        })
        .catch(error => {
            console.error('Audio download error:', error);
            Swal.close();
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while preparing the audio download',
                confirmButtonColor: '#3b82f6'
            });
        });
    }

    // Close modal on outside click
    document.getElementById('download-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDownloadModal();
        }
    });
</script>
@endpush