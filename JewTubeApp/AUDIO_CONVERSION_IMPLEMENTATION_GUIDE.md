# Audio Conversion Implementation Guide

**Quick Reference for Developers**  
**Date**: November 10, 2025

---

## Executive Summary

This guide provides code examples and implementation details for adding progress tracking to the audio conversion system.

### Key Changes
1. Switch from client-initiated to server-coordinated conversion
2. Add real-time progress updates via Firestore
3. Implement streaming download to prevent memory overflow
4. Secure AWS credentials in environment variables

---

## 1. Converter Server Implementation

### File: `Converter server/functions/index.js`

#### Complete Rewritten Implementation

```javascript
const functions = require("firebase-functions");
const ffmpeg = require("fluent-ffmpeg");
const path = require("path");
const os = require("os");
const fs = require("fs");
const axios = require("axios");
const { v4: uuidv4 } = require("uuid");
const AWS = require("aws-sdk");
const admin = require("firebase-admin");
const serviceAccount = require("./firebase.json");

// Initialize Firebase
admin.initializeApp({
  credential: admin.credential.cert(serviceAccount),
});

const ffmpegPath = require("ffmpeg-static");
ffmpeg.setFfmpegPath(ffmpegPath);

// Get environment variables
const AWS_ACCESS_KEY_ID = process.env.AWS_ACCESS_KEY_ID;
const AWS_SECRET_ACCESS_KEY = process.env.AWS_SECRET_ACCESS_KEY;
const AWS_BUCKET = process.env.AWS_BUCKET || "video-origin-cdn";
const AWS_REGION = process.env.AWS_REGION || "us-west-2";
const CLOUDFRONT_DOMAIN = process.env.CLOUDFRONT_DOMAIN || "dpaskz9rj5m2w.cloudfront.net";
const FIRESTORE_VIDEOS_COLLECTION = process.env.FIRESTORE_VIDEOS_COLLECTION || "platform_videos";

// Configure AWS
const s3 = new AWS.S3({
  accessKeyId: AWS_ACCESS_KEY_ID,
  secretAccessKey: AWS_SECRET_ACCESS_KEY,
  region: AWS_REGION,
});

const db = admin.firestore();
const CONVERSION_TIMEOUT = 30 * 60 * 1000; // 30 minutes

/**
 * Update conversion task progress in Firestore
 */
async function updateConversionTask(taskId, updates) {
  try {
    const timestamp = admin.firestore.Timestamp.now();
    await db.collection("audioConversionTasks").doc(taskId).update({
      ...updates,
      updatedAt: timestamp,
    });
    console.log(`Updated task ${taskId}:`, updates);
  } catch (error) {
    console.error(`Failed to update task ${taskId}:`, error);
    // Don't throw - allow conversion to continue even if update fails
  }
}

/**
 * Download file with progress tracking
 */
async function downloadFileWithProgress(url, outputPath, onProgress) {
  return new Promise((resolve, reject) => {
    const writeStream = fs.createWriteStream(outputPath);
    let totalBytes = 0;
    let downloadedBytes = 0;

    axios({
      url: url,
      method: "GET",
      responseType: "stream",
      timeout: 300000, // 5 minutes timeout for download
    })
      .then((response) => {
        totalBytes = parseInt(response.headers["content-length"], 10);

        response.data.on("data", (chunk) => {
          downloadedBytes += chunk.length;
          const progress = totalBytes > 0 ? Math.round((downloadedBytes / totalBytes) * 100) : 0;
          if (onProgress) {
            onProgress(progress);
          }
        });

        response.data.pipe(writeStream);

        writeStream.on("finish", () => {
          writeStream.close();
          resolve();
        });

        writeStream.on("error", (error) => {
          fs.unlink(outputPath, () => {}); // Delete incomplete file
          reject(error);
        });

        response.data.on("error", (error) => {
          fs.unlink(outputPath, () => {}); // Delete incomplete file
          reject(error);
        });
      })
      .catch((error) => {
        fs.unlink(outputPath, () => {}); // Delete incomplete file
        reject(error);
      });
  });
}

/**
 * Main conversion function
 */
exports.convertToMp3 = functions.https.onRequest(
  { memory: "2GB", timeoutSeconds: 1800 }, // 30 minutes
  async (req, res) => {
    const taskId = uuidv4();
    const startTime = Date.now();

    // Only accept POST requests
    if (req.method !== "POST") {
      return res.status(405).json({
        success: false,
        error: "Method not allowed. Use POST.",
      });
    }

    const { videoURL, videoID, channelID } = req.body;

    // Validate request
    if (!videoURL || !videoID || !channelID) {
      return res.status(400).json({
        success: false,
        error: "Missing required fields: videoURL, videoID, channelID",
      });
    }

    const tempMp4Path = path.join(os.tmpdir(), `video_${taskId}.mp4`);
    const tempMp3Path = path.join(os.tmpdir(), `audio_${taskId}.mp3`);

    try {
      // Create initial task record
      await db.collection("audioConversionTasks").doc(taskId).set({
        videoID: videoID,
        channelID: channelID,
        taskId: taskId,
        status: "pending",
        progress: 0,
        currentStage: "Initializing...",
        startTime: admin.firestore.Timestamp.now(),
        retryCount: 0,
        maxRetries: 3,
      });

      console.log(`Started conversion task: ${taskId}`);

      // ========== STAGE 1: Download Video ==========
      await updateConversionTask(taskId, {
        status: "downloading",
        progress: 0,
        currentStage: "Downloading video file...",
      });

      console.log(`Downloading video from: ${videoURL}`);

      await downloadFileWithProgress(tempMp4Path, (progress) => {
        console.log(`Download progress: ${progress}%`);
        updateConversionTask(taskId, {
          progress: Math.min(progress, 30), // Download is 0-30% of total
          currentStage: `Downloading... ${progress}%`,
        });
      });

      console.log(`Video downloaded to: ${tempMp4Path}`);

      // Check file exists and has content
      const videoStats = fs.statSync(tempMp4Path);
      if (videoStats.size === 0) {
        throw new Error("Downloaded video file is empty");
      }

      console.log(`Video file size: ${videoStats.size} bytes`);

      // ========== STAGE 2: Convert to MP3 ==========
      await updateConversionTask(taskId, {
        status: "converting",
        progress: 30,
        currentStage: "Converting to MP3...",
      });

      console.log(`Converting video to MP3: ${tempMp4Path} -> ${tempMp3Path}`);

      await new Promise((resolve, reject) => {
        ffmpeg(tempMp4Path)
          .output(tempMp3Path)
          .audioCodec("libmp3lame")
          .audioBitrate("192k")
          .audioChannels(2)
          .audioFrequency(44100)
          .on("start", () => {
            console.log("Conversion started");
          })
          .on("progress", (progress) => {
            console.log(`Conversion progress:`, progress);
            // Assume conversion is 30-75% of total time
            const convertProgress = 30 + Math.min(progress.percent || 0, 100) * 0.45;
            updateConversionTask(taskId, {
              progress: Math.round(convertProgress),
              currentStage: `Converting... ${Math.round(progress.percent || 0)}%`,
            });
          })
          .on("error", (error) => {
            console.error("Conversion error:", error);
            reject(error);
          })
          .on("end", () => {
            console.log("Conversion completed");
            resolve();
          })
          .run();
      });

      // Check converted file
      const audioStats = fs.statSync(tempMp3Path);
      if (audioStats.size === 0) {
        throw new Error("Converted MP3 file is empty");
      }

      console.log(`Audio file size: ${audioStats.size} bytes`);

      // ========== STAGE 3: Upload to S3 ==========
      await updateConversionTask(taskId, {
        status: "uploading",
        progress: 75,
        currentStage: "Uploading to S3...",
      });

      console.log(`Uploading to S3...`);

      const fileBuffer = fs.readFileSync(tempMp3Path);
      const s3Key = `${channelID}/audios/${videoID}.mp3`;

      const uploadParams = {
        Bucket: AWS_BUCKET,
        Key: s3Key,
        Body: fileBuffer,
        ContentType: "audio/mpeg",
        ACL: "private", // Access via CloudFront
        CacheControl: "max-age=86400", // Cache for 1 day
      };

      const uploadResult = await s3.upload(uploadParams).promise();
      console.log(`File uploaded to S3:`, uploadResult.Location);

      // ========== STAGE 4: Generate CloudFront URL ==========
      const audioURL = `https://${CLOUDFRONT_DOMAIN}/${s3Key}`;
      console.log(`CloudFront URL: ${audioURL}`);

      // ========== STAGE 5: Update Database ==========
      await updateConversionTask(taskId, {
        status: "updating_db",
        progress: 90,
        currentStage: "Updating database...",
      });

      // Update video record with audio URL
      try {
        // Try Firebase ID first, fall back to videoID
        const videoRef = db.collection(FIRESTORE_VIDEOS_COLLECTION).doc(videoID);
        await videoRef.update({
          audioURL: audioURL,
          audio_url: audioURL, // Also update MySQL style field name
          updatedAt: admin.firestore.Timestamp.now(),
        });
        console.log(`Updated Firestore document: ${videoID}`);
      } catch (dbError) {
        console.warn(`Failed to update Firestore: ${dbError.message}`);
        // Continue - conversion is complete even if DB update fails
      }

      // ========== COMPLETION ==========
      const duration = Math.round((Date.now() - startTime) / 1000);
      await updateConversionTask(taskId, {
        status: "complete",
        progress: 100,
        currentStage: "Complete",
        audioURL: audioURL,
        fileSize: audioStats.size,
        duration: duration,
        completedAt: admin.firestore.Timestamp.now(),
      });

      console.log(`Conversion completed successfully in ${duration} seconds`);

      // Return success response
      return res.status(200).json({
        success: true,
        taskId: taskId,
        audioURL: audioURL,
        fileSize: audioStats.size,
        uploadedAt: new Date().toISOString(),
        duration: duration,
      });
    } catch (error) {
      console.error("Conversion error:", error);

      const errorCode = error.code || "UNKNOWN_ERROR";
      const errorMessage = error.message || "Unknown error occurred";

      // Update task with error
      await updateConversionTask(taskId, {
        status: "failed",
        error: errorMessage,
        errorCode: errorCode,
        failedAt: admin.firestore.Timestamp.now(),
      });

      // Return error response
      return res.status(500).json({
        success: false,
        error: errorMessage,
        errorCode: errorCode,
        taskId: taskId,
      });
    } finally {
      // Cleanup temporary files
      console.log(`Cleaning up temporary files...`);
      if (fs.existsSync(tempMp4Path)) {
        fs.unlinkSync(tempMp4Path);
        console.log(`Deleted: ${tempMp4Path}`);
      }
      if (fs.existsSync(tempMp3Path)) {
        fs.unlinkSync(tempMp3Path);
        console.log(`Deleted: ${tempMp3Path}`);
      }
    }
  }
);

/**
 * Get conversion task status
 */
exports.getConversionStatus = functions.https.onRequest(async (req, res) => {
  const { taskId } = req.query;

  if (!taskId) {
    return res.status(400).json({
      success: false,
      error: "Missing taskId parameter",
    });
  }

  try {
    const doc = await db.collection("audioConversionTasks").doc(taskId).get();

    if (!doc.exists) {
      return res.status(404).json({
        success: false,
        error: "Task not found",
      });
    }

    const data = doc.data();
    return res.status(200).json({
      success: true,
      taskId: taskId,
      status: data.status,
      progress: data.progress,
      currentStage: data.currentStage,
      audioURL: data.audioURL || null,
      error: data.error || null,
      completedAt: data.completedAt || null,
    });
  } catch (error) {
    console.error("Error fetching status:", error);
    return res.status(500).json({
      success: false,
      error: error.message,
    });
  }
});
```

### Firebase Cloud Functions Configuration

Create `.env` file in Converter server directory:

```env
AWS_ACCESS_KEY_ID=your_aws_access_key
AWS_SECRET_ACCESS_KEY=your_aws_secret_key
AWS_BUCKET=video-origin-cdn
AWS_REGION=us-west-2
CLOUDFRONT_DOMAIN=dpaskz9rj5m2w.cloudfront.net
FIRESTORE_VIDEOS_COLLECTION=platform_videos
```

Deploy with:
```bash
cd "Converter server/functions"
npm install
firebase deploy --only functions --project your-project-id
```

---

## 2. Laravel AudioConversionController

### File: `JewTubePanel/app/Http/Controllers/Api/V1/AudioConversionController.php`

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlatformVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AudioConversionController extends Controller
{
    /**
     * Start audio conversion task
     * POST /api/v1/audio/convert
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function startConversion(Request $request)
    {
        // Validate request
        $validated = $request->validate([
            'video_id' => 'required|integer|exists:platform_videos,id',
        ]);

        // Check authentication
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
                'data' => null
            ], 401);
        }

        try {
            // Get video
            $video = PlatformVideo::findOrFail($validated['video_id']);

            // Check if audio already exists (cached)
            if ($video->audio_url) {
                return response()->json([
                    'success' => true,
                    'message' => 'Audio already converted',
                    'data' => [
                        'audioURL' => $video->audio_url,
                        'cached' => true,
                    ]
                ]);
            }

            // Check if conversion is already in progress
            $taskId = session()->get("audio_conversion_{$video->id}");
            if ($taskId) {
                // Return existing task ID
                return response()->json([
                    'success' => true,
                    'message' => 'Conversion already in progress',
                    'data' => [
                        'taskId' => $taskId,
                        'inProgress' => true,
                    ]
                ]);
            }

            // Generate unique task ID
            $taskId = 'audio_' . $video->id . '_' . Str::random(8);

            // Call Converter Server Cloud Function
            $converterUrl = config('services.converter_server.url');

            $response = Http::timeout(30)
                ->retries(2, 100)
                ->post("{$converterUrl}/convertToMp3", [
                    'videoURL' => $video->getVideoUrl(),
                    'videoID' => $video->firebase_id ?? $video->id,
                    'channelID' => $video->channel_id,
                    'taskId' => $taskId,
                ]);

            if (!$response->successful()) {
                \Log::error('Converter server error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to start conversion',
                    'data' => null
                ], 500);
            }

            $data = $response->json();

            // Save task ID in session for tracking
            session()->put("audio_conversion_{$video->id}", $taskId);

            return response()->json([
                'success' => true,
                'message' => 'Conversion started',
                'data' => [
                    'taskId' => $taskId,
                    'videoId' => $video->id,
                    'audioURL' => $data['audioURL'] ?? null, // May be set if already converted
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Video not found',
                'data' => null
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Audio conversion error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error starting conversion',
                'data' => null
            ], 500);
        }
    }

    /**
     * Get conversion progress
     * GET /api/v1/audio/convert/{taskId}/progress
     *
     * @param Request $request
     * @param string $taskId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProgress(Request $request, $taskId)
    {
        // Check authentication
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
                'data' => null
            ], 401);
        }

        try {
            // Get task from Firestore
            $firestore = app('firebase.firestore');
            $taskDoc = $firestore
                ->collection('audioConversionTasks')
                ->document($taskId)
                ->snapshot();

            if (!$taskDoc->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found',
                    'data' => null
                ], 404);
            }

            $taskData = $taskDoc->data();

            // If complete, update video record
            if ($taskData['status'] === 'complete' && !empty($taskData['audioURL'])) {
                $this->updateVideoAudioUrl($taskData['videoID'], $taskData['audioURL']);

                // Clear session
                $videoId = $this->extractVideoIdFromTaskId($taskId);
                session()->forget("audio_conversion_{$videoId}");
            }

            return response()->json([
                'success' => true,
                'message' => 'Progress retrieved',
                'data' => [
                    'taskId' => $taskId,
                    'status' => $taskData['status'],
                    'progress' => $taskData['progress'] ?? 0,
                    'currentStage' => $taskData['currentStage'] ?? 'Processing...',
                    'audioURL' => $taskData['audioURL'] ?? null,
                    'error' => $taskData['error'] ?? null,
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Get progress error', [
                'taskId' => $taskId,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching progress',
                'data' => null
            ], 500);
        }
    }

    /**
     * Cancel conversion task
     * POST /api/v1/audio/convert/{taskId}/cancel
     *
     * @param Request $request
     * @param string $taskId
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancelConversion(Request $request, $taskId)
    {
        // Check authentication
        if (!Auth::guard('platform')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
                'data' => null
            ], 401);
        }

        try {
            $firestore = app('firebase.firestore');

            // Update task status
            $firestore
                ->collection('audioConversionTasks')
                ->document($taskId)
                ->update([
                    'status' => 'cancelled',
                    'cancelledAt' => new \Google\Cloud\Firestore\FieldValue\ServerTimestamp(),
                ]);

            // Clear session
            $videoId = $this->extractVideoIdFromTaskId($taskId);
            session()->forget("audio_conversion_{$videoId}");

            return response()->json([
                'success' => true,
                'message' => 'Conversion cancelled',
                'data' => null
            ]);

        } catch (\Exception $e) {
            \Log::error('Cancel conversion error', [
                'taskId' => $taskId,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error cancelling conversion',
                'data' => null
            ], 500);
        }
    }

    /**
     * Update video with audio URL
     */
    private function updateVideoAudioUrl($videoId, $audioUrl)
    {
        try {
            // Get video by Firebase ID or MySQL ID
            $video = PlatformVideo::where('firebase_id', $videoId)
                ->orWhere('id', $videoId)
                ->first();

            if ($video) {
                $video->update(['audio_url' => $audioUrl]);
            }
        } catch (\Exception $e) {
            \Log::warning('Failed to update video audio URL', [
                'videoId' => $videoId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Extract video ID from task ID
     * Task ID format: audio_{videoId}_{random}
     */
    private function extractVideoIdFromTaskId($taskId)
    {
        $parts = explode('_', $taskId);
        return $parts[1] ?? null;
    }
}
```

### Update routes/api.php

Add these routes:

```php
// Audio Conversion Routes
Route::prefix('audio')->name('audio.')->middleware(['api', 'auth:platform'])->group(function () {
    Route::post('convert', [AudioConversionController::class, 'startConversion'])->name('convert');
    Route::get('convert/{taskId}/progress', [AudioConversionController::class, 'getProgress'])->name('progress');
    Route::post('convert/{taskId}/cancel', [AudioConversionController::class, 'cancelConversion'])->name('cancel');
});
```

---

## 3. Flutter Client Implementation

### File: `jewtubefiestore-abdullah_work/lib/core/services/courses/video_service.dart`

Add this method:

```dart
Future<String> convertVideoToMp3WithProgress(
  String videoURL,
  String videoID,
  String channelID,
  Function(double progress, String status) onProgress,
) async {
  try {
    // 1. Start conversion task on server
    const apiUrl = 'https://mercadoprotest.bluemango.com.mx/api/v1/audio/convert';
    
    final user = FirebaseAuth.instance.currentUser;
    if (user == null) {
      throw Exception('User not authenticated');
    }

    final idToken = await user.getIdToken();

    final startResponse = await http.post(
      Uri.parse(apiUrl),
      headers: {
        'Content-Type': 'application/json',
        'Authorization': 'Bearer $idToken',
      },
      body: jsonEncode({
        'video_id': videoID,
      }),
    );

    if (startResponse.statusCode != 200) {
      final errorData = jsonDecode(startResponse.body);
      throw Exception(errorData['message'] ?? 'Failed to start conversion');
    }

    final startData = jsonDecode(startResponse.body);

    // If already cached
    if (startData['data']['cached'] == true) {
      onProgress(1.0, 'Already converted');
      return startData['data']['audioURL'];
    }

    final taskId = startData['data']['taskId'];

    // 2. Poll for progress updates
    bool isComplete = false;
    int attempts = 0;
    const maxAttempts = 3600; // 1 hour polling
    const pollInterval = Duration(seconds: 1);

    while (!isComplete && attempts < maxAttempts) {
      await Future.delayed(pollInterval);

      final progressResponse = await http.get(
        Uri.parse('$apiUrl/$taskId/progress'),
        headers: {
          'Authorization': 'Bearer $idToken',
        },
      );

      if (progressResponse.statusCode == 200) {
        final progressData = jsonDecode(progressResponse.body);
        final data = progressData['data'];

        final progress = (data['progress'] ?? 0).toDouble() / 100.0;
        final status = data['currentStage'] ?? 'Processing...';

        onProgress(progress, status);

        if (data['status'] == 'complete') {
          isComplete = true;
          return data['audioURL'];
        } else if (data['status'] == 'failed' || data['status'] == 'timeout') {
          throw Exception(data['error'] ?? 'Conversion failed');
        }
      } else if (progressResponse.statusCode == 401) {
        throw Exception('Authentication failed');
      } else if (progressResponse.statusCode == 404) {
        throw Exception('Conversion task not found');
      }

      attempts++;
    }

    if (!isComplete) {
      throw Exception('Conversion timeout after ${attempts} seconds');
    }

    return '';
  } catch (e) {
    print('Error during conversion: $e');
    throw Exception('Error during conversion: $e');
  }
}
```

### Update PlayerController

```dart
Future<String> convertVideoToAudio(Video video, Channel channel) async {
  final task = CDownloadTask(
    type: DownloadType.audio,
    id: video.id! + '_audio',
    url: AWSPath.urlFromVideo(video),
    fileName: video.id! + '.mp3',
    video: video,
    channel: channel,
    status: DownloadTaskStatus.enqueued,
  );
  activeDownloadTask = task;
  _downloads[task.id] = task;
  notifyListeners();
  await saveDownloadTasks();

  try {
    final videoService = VideoService();

    String audioURL = await videoService.convertVideoToMp3WithProgress(
      AWSPath.urlFromVideo(video),
      video.id!,
      channel.id!,
      (progress, status) {
        // Update download task with progress
        task.progress = (progress * 100).toInt();
        task.currentStage = status;
        task.status = DownloadTaskStatus.running;
        notifyListeners();
        saveDownloadTasks();
      },
    );

    task.status = DownloadTaskStatus.complete;
    notifyListeners();
    await saveDownloadTasks();

    return audioURL;
  } catch (e) {
    print('Conversion failed: $e');
    task.status = DownloadTaskStatus.failed;
    notifyListeners();
    await saveDownloadTasks();
    rethrow;
  }
}
```

---

## 4. Configuration Files

### Laravel: `config/services.php`

Add:

```php
'converter_server' => [
    'url' => env('CONVERTER_SERVER_URL', 'https://converttomp3-hxzy4xkzyq-uc.a.run.app'),
],
```

### `.env` file

```env
CONVERTER_SERVER_URL=https://converttomp3-hxzy4xkzyq-uc.a.run.app
```

---

## 5. Firestore Collection Schema

### Document: `audioConversionTasks/{taskId}`

```javascript
{
  // Task identification
  taskId: "audio_123_abc123",
  videoID: 123,
  channelID: 1,
  
  // Status tracking
  status: "complete",  // pending, downloading, converting, uploading, complete, failed, cancelled
  progress: 100,       // 0-100
  currentStage: "Complete",
  
  // Timing
  startTime: Timestamp(2025-11-10, 10:30:00),
  updatedAt: Timestamp(2025-11-10, 10:35:45),
  completedAt: Timestamp(2025-11-10, 10:35:45),
  
  // Results
  audioURL: "https://dpaskz9rj5m2w.cloudfront.net/1/audios/123.mp3",
  fileSize: 5242880,    // 5MB in bytes
  duration: 345,        // in seconds
  
  // Error handling
  error: null,
  errorCode: null,
  retryCount: 0,
  maxRetries: 3,
  
  // Logs (optional, for debugging)
  logs: [
    "Downloaded 100%",
    "Starting conversion",
    "Conversion progress: 50%",
    "Upload started"
  ]
}
```

---

## 6. Testing Endpoints

### Start Conversion

```bash
curl -X POST https://mercadoprotest.bluemango.com.mx/api/v1/audio/convert \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "video_id": 123
  }'
```

**Response:**

```json
{
  "success": true,
  "message": "Conversion started",
  "data": {
    "taskId": "audio_123_abc123",
    "videoId": 123,
    "audioURL": null
  }
}
```

### Get Progress

```bash
curl -X GET https://mercadoprotest.bluemango.com.mx/api/v1/audio/convert/audio_123_abc123/progress \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Response:**

```json
{
  "success": true,
  "message": "Progress retrieved",
  "data": {
    "taskId": "audio_123_abc123",
    "status": "converting",
    "progress": 50,
    "currentStage": "Converting... 50%",
    "audioURL": null,
    "error": null
  }
}
```

### Cancel Conversion

```bash
curl -X POST https://mercadoprotest.bluemango.com.mx/api/v1/audio/convert/audio_123_abc123/cancel \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## 7. Error Handling

### Common Errors

| Status | Error | Cause | Solution |
|--------|-------|-------|----------|
| 400 | Missing required fields | Bad request | Check request body |
| 401 | Unauthenticated | No auth token | Add Authorization header |
| 404 | Video not found | Invalid video ID | Check video ID exists |
| 500 | Conversion failed | Server error | Check server logs |

### Retry Logic (Client-Side)

```dart
Future<String> convertWithRetry(
  Video video,
  Channel channel,
  Function(double, String) onProgress,
  {int maxRetries = 3}
) async {
  int attempts = 0;
  
  while (attempts < maxRetries) {
    try {
      return await convertVideoToAudio(video, channel, onProgress);
    } catch (e) {
      attempts++;
      if (attempts >= maxRetries) {
        rethrow;
      }
      // Exponential backoff: 1s, 2s, 4s
      await Future.delayed(Duration(seconds: 1 << (attempts - 1)));
    }
  }
  
  throw Exception('Max retries exceeded');
}
```

---

## 8. Monitoring & Debugging

### Cloud Function Logs

```bash
firebase functions:log --project your-project-id
```

### Firestore Monitoring

```bash
# Watch Firestore updates in real-time
firebase emulators:firestore --project your-project-id
```

### Check Conversion Task Status

In Firebase Console:
1. Go to Cloud Firestore
2. Look at collection: `audioConversionTasks`
3. Find your task by taskId
4. Monitor status and progress fields

---

## Performance Targets

| Metric | Target | Notes |
|--------|--------|-------|
| Download Time | < 2 min | Depends on video size |
| Conversion Time | < 5 min | For 1-hour video |
| Upload Time | < 1 min | For average file size |
| Total Time | < 10 min | All stages combined |
| Memory Usage | < 500MB | Peak usage |
| CloudFront Cache | 1 day | Configurable |

---

## References

- **Converter Server**: `/Users/ech/Documents/Programacion/Jewtube/Converter server/functions/index.js`
- **Laravel Controller**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Api/V1/AudioConversionController.php`
- **Flutter Service**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/courses/video_service.dart`
- **Main Analysis**: `AUDIO_CONVERSION_SERVER_ARCHITECTURE.md`

---

**Last Updated**: November 10, 2025  
**Status**: Ready for Implementation
