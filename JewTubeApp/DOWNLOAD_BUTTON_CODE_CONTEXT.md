# Download Button - Complete Code Context

## Location in watch.blade.php

The download button is part of the "Action Buttons" section within the video metadata area.

### Full Action Buttons Section (watch.blade.php, lines 46-73)

```blade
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

    <!-- DOWNLOAD BUTTON - THIS NEEDS AUTH PROTECTION -->
    <button onclick="showDownloadModal()" class="flex items-center px-3 sm:px-4 py-2 hover:bg-gray-100 rounded-full text-sm sm:text-base min-h-[44px]">
        <i class="fas fa-download mr-2"></i>
        <span class="hidden sm:inline">Download</span>
    </button>
</div>
```

---

## Download Modal HTML (watch.blade.php, lines 344-382)

```blade
<!-- Download Modal -->
<div id="download-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full p-6 relative">
        <button onclick="closeDownloadModal()" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700">
            <i class="fas fa-times text-xl"></i>
        </button>

        <h3 class="text-xl font-semibold mb-4">Download Video</h3>
        <p class="text-gray-600 mb-6">Choose download format:</p>

        <div class="space-y-3">
            <!-- VIDEO DOWNLOAD BUTTON -->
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

            <!-- AUDIO DOWNLOAD BUTTON -->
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
```

---

## JavaScript Functions (watch.blade.php, lines 1370-1479)

### Modal Control Functions

```javascript
// Download modal functions
function showDownloadModal() {
    document.getElementById('download-modal').classList.remove('hidden');
}

function closeDownloadModal() {
    document.getElementById('download-modal').classList.add('hidden');
}
```

### Video Download Function (Direct Download from URL)

```javascript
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
```

### Audio Download Function (Server-Processed)

```javascript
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
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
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
```

---

## Backend Controller Method

### VideoController::downloadAudio() (VideoController.php, lines 253-376)

```php
public function downloadAudio($videoId)
{
    try {
        // Check if user is authenticated
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to download audio'
            ], 401);
        }

        // Get video
        $video = PlatformVideo::findOrFail($videoId);

        // Check if audio_url already exists (cached conversion)
        if ($video->audio_url) {
            return response()->json([
                'success' => true,
                'audioUrl' => $video->audio_url,
                'cached' => true
            ]);
        }

        // Get video URL
        $videoUrl = $video->getVideoUrl();
        if (!$videoUrl) {
            return response()->json([
                'success' => false,
                'message' => 'Video file not found'
            ], 404);
        }

        // Create temporary directory for processing
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $tempVideoPath = $tempDir . '/video_' . $videoId . '_' . time() . '.mp4';
        $tempAudioPath = $tempDir . '/audio_' . $videoId . '_' . time() . '.mp3';

        // Download video from S3/CloudFront
        $videoContent = @file_get_contents($videoUrl);
        if ($videoContent === false) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to download video file'
            ], 500);
        }

        file_put_contents($tempVideoPath, $videoContent);

        // Convert video to audio using FFMpeg
        try {
            $ffmpeg = \FFMpeg\FFMpeg::create([
                'ffmpeg.binaries'  => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),
                'ffprobe.binaries' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
                'timeout'          => 3600,
                'ffmpeg.threads'   => 12,
            ]);

            $videoObj = $ffmpeg->open($tempVideoPath);
            $format = new \FFMpeg\Format\Audio\Mp3();
            $format->setAudioCodec('libmp3lame');
            $format->setAudioKiloBitrate(192);

            $videoObj->save($format, $tempAudioPath);

        } catch (\Exception $e) {
            // Cleanup temp files
            @unlink($tempVideoPath);
            @unlink($tempAudioPath);

            \Log::error('FFMpeg conversion failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to convert video to audio: ' . $e->getMessage()
            ], 500);
        }

        // Upload audio to S3
        try {
            $s3Service = new \App\Services\Api\S3Service();
            $channelId = $video->channel_id;
            $audioFileName = $video->firebase_id . '.mp3';
            $s3Path = $channelId . '/audio/' . $audioFileName;

            $audioContent = file_get_contents($tempAudioPath);
            $audioUrl = $s3Service->uploadFile($audioContent, $s3Path, 'audio/mpeg');

            // Save audio_url to database for future downloads
            $video->audio_url = $audioUrl;
            $video->save();

            // Cleanup temp files
            @unlink($tempVideoPath);
            @unlink($tempAudioPath);

            return response()->json([
                'success' => true,
                'audioUrl' => $audioUrl,
                'cached' => false
            ]);

        } catch (\Exception $e) {
            // Cleanup temp files
            @unlink($tempVideoPath);
            @unlink($tempAudioPath);

            \Log::error('S3 upload failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload audio to storage'
            ], 500);
        }

    } catch (\Exception $e) {
        \Log::error('Audio download error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to process audio download'
        ], 500);
    }
}
```

---

## Route Definition

### routes/web.php (Line 179)

```php
Route::middleware(['auth:platform'])->group(function () {
    Route::post('/subscribe/{channelId}', [App\Http\Controllers\Platform\SubscriptionController::class, 'subscribe'])->name('subscribe');
    Route::post('/unsubscribe/{channelId}', [App\Http\Controllers\Platform\SubscriptionController::class, 'unsubscribe'])->name('unsubscribe');
    Route::post('/like/{videoId}', [App\Http\Controllers\Platform\VideoController::class, 'like'])->name('like');
    Route::post('/dislike/{videoId}', [App\Http\Controllers\Platform\VideoController::class, 'dislike'])->name('dislike');
    
    // DOWNLOAD AUDIO ROUTE - Protected by auth:platform middleware
    Route::post('/video/{videoId}/download-audio', [App\Http\Controllers\Platform\VideoController::class, 'downloadAudio'])
        ->name('video.download-audio');
    
    Route::post('/comment', [App\Http\Controllers\Platform\CommentController::class, 'store'])->name('comment.store');
    // ... other routes
});
```

---

## Key Technical Points

1. **Frontend shows button to everyone** but backend protects the endpoint
2. **No 401 check in JavaScript** before JSON parsing on the response
3. **Backend returns 401 + JSON** when unauthenticated user tries to download
4. **Frontend treats 401 as a failed request** showing generic error message
5. **Pattern exists in codebase** (subscribe button) for proper 401 handling
6. **Pattern exists in codebase** (comments) for hiding from unauthenticated users

