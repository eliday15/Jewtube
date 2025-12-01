# Audio Conversion System Analysis - JewTube Project

## Executive Summary

The JewTube project has an existing audio conversion system that converts videos to MP3 files. Currently, the system:
- **Converts videos to audio** on the server-side using FFmpeg
- **Uploads to S3** with CloudFront CDN distribution
- **Updates the Video model** with the audioURL
- **Lacks progress tracking** for the conversion process

The request is to:
1. Add progress tracking during audio conversion
2. Ensure audio uploads to S3 during conversion
3. Set the audioUrl for future use

## Current Implementation Flow

### 1. Flutter App (Audio Download Initiation)

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/video_play_screen.dart`

**Lines 940-950**:
```dart
// Check if there's audio url and if not convert video to audio
if (video.audioURL == null) {
  final audioURL = await playerController.convertVideoToAudio(video, widget.channel);
  video.audioURL = audioURL;
}

final url = AWSPath.audioUrlFromVideo(video);
final fileName = video.id! + '.mp3';
playerController.startDownload(DownloadType.audio, id, url, fileName, video, widget.channel);
```

### 2. Player Controller (Audio Conversion Task Creation)

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/player_controller.dart`

**Lines 194-218**:
```dart
Future<String> convertVideoToAudio(Video video, Channel channel) async {
  // Create enqueued CDownloadTask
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

  final videoURL = AWSPath.urlFromVideo(video);
  final videoID = video.id;
  final channelID = channel.id;

  final videoService = VideoService();
  String audioURL = await videoService.convertVideoToMp3(videoURL, videoID!, channelID);

  return audioURL;
}
```

### 3. Video Service (Server API Call)

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/courses/video_service.dart`

**Lines 168-187**:
```dart
Future<String> convertVideoToMp3(String videoURL, String videoID, String channelID) async {
  try {
    final uri = Uri.parse('https://converttomp3-hxzy4xkzyq-uc.a.run.app').replace(queryParameters: {
      'url': videoURL,
      'videoID': videoID,
      'channelID': channelID,
    });

    final response = await http.get(uri);

    if (response.statusCode == 200) {
      final jsonResponse = json.decode(response.body);
      return jsonResponse['audioURL'];
    } else {
      throw Exception('Error del servidor: ${response.statusCode}');
    }
  } catch (e) {
    throw Exception('Error al convertir el video: $e');
  }
}
```

### 4. Firebase Cloud Function (Server-Side Conversion)

**File**: `/Users/ech/Documents/Programacion/Jewtube/Converter server/functions/index.js`

**Lines 26-95**:
```javascript
exports.convertToMp3 = functions.https.onRequest({memory: "1GB"}, async (req, res) => {
  const videoUrl = req.query.url;
  const videoID = req.query.videoID;
  const channelID = req.query.channelID;

  // ... validation ...

  try {
    // Download the video from CloudFront/S3
    const response = await axios({
      url: videoUrl,
      method: "GET",
      responseType: "stream",
    });

    const writeStream = fs.createWriteStream(tempMp4Path);
    response.data.pipe(writeStream);

    await new Promise((resolve, reject) => {
      writeStream.on("finish", resolve);
      writeStream.on("error", reject);
    });

    // Convert to MP3 using FFmpeg
    await new Promise((resolve, reject) => {
      ffmpeg(tempMp4Path)
          .output(tempMp3Path)
          .audioCodec("libmp3lame")
          .on("end", resolve)
          .on("error", reject)
          .run();
    });

    // Upload to AWS S3
    const fileBuffer = fs.readFileSync(tempMp3Path);
    const s3Key = `${channelID}/audios/${videoID}.mp3`;

    const uploadParams = {
      Bucket: "video-origin-cdn",
      Key: s3Key,
      Body: fileBuffer,
      ContentType: "audio/mpeg",
      ACL: "private",
    };

    await s3.upload(uploadParams).promise();

    // Generate CloudFront URL
    const audioUrl = `https://dpaskz9rj5m2w.cloudfront.net/${channelID}/audios/${videoID}.mp3`;

    // Save to Firestore
    await admin.firestore().collection("all_videos").doc(videoID).update({
      audioURL: audioUrl,
    });

    res.status(200).json({audioURL: audioUrl});
  } catch (error) {
    console.error("Error:", error);
    res.status(500).send("Error processing the request.");
  } finally {
    if (fs.existsSync(tempMp4Path)) fs.unlinkSync(tempMp4Path);
    if (fs.existsSync(tempMp3Path)) fs.unlinkSync(tempMp3Path);
  }
});
```

## Video Model

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/video.dart`

**Key Points**:
- **Line 14**: `String? audioURL;` - Field already exists!
- **Lines 25-26**: Getter for audio-only detection:
  ```dart
  /// Returns true if this is an audio-only lecture (has audioURL but no videoURL)
  bool get isAudioOnly => (videoURL == null || videoURL!.isEmpty) && (audioURL != null && audioURL!.isNotEmpty);
  ```
- **Lines 55-61**: Validation includes audioURL for audio-only content

## Current S3/CloudFront Integration

### Base URL Configuration

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/appdata.dart`

**Line 10**: `late String baseUrl;` - Set from Firebase admin data

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart`

**Lines 48-57**:
```dart
static audioUrlFromVideo(Video video) {
  // Check if audio is from TA
  if (video.audioURL != null) {
    if (video.audioURL!.startsWith('https://ta-lectures')) {
      return video.audioURL!;
    }
  }

  return '$baseUrl/${video.channelID}/audios/${video.id}.mp3';
}
```

### S3 Upload in Cloud Function
- **Bucket**: `video-origin-cdn`
- **Path Pattern**: `${channelID}/audios/${videoID}.mp3`
- **CloudFront URL**: `https://dpaskz9rj5m2w.cloudfront.net/${channelID}/audios/${videoID}.mp3`

## Existing Progress Tracking Patterns

### Download Progress Tracking

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/video_download_provider.dart`

**Key Features**:
- **Lines 31-32**: Progress tracking by download ID
  ```dart
  // Download progress by download ID
  Map<String, int> _downloadProgress = {}; // "videoId_type" -> progress (0-100)
  ```

- **Lines 34-35**: Callback mechanism
  ```dart
  // Callback for notifying external listeners (e.g., PlayerController)
  void Function(String downloadId, int progress, DownloadTaskStatus status)? onProgressUpdate;
  ```

- **Lines 67-75**: Getter methods for progress
  ```dart
  /// Get download progress for video (0-100)
  int getVideoProgress(String videoId) {
    return _downloadProgress['${videoId}_video'] ?? 0;
  }

  /// Get download progress for audio (0-100)
  int getAudioProgress(String videoId) {
    return _downloadProgress['${videoId}_audio'] ?? 0;
  }
  ```

### Download Task Status Tracking

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/download_task.dart`

**DownloadTaskStatus enum**:
```dart
enum DownloadTaskStatus {
  enqueued,      // Task created but not started
  running,       // Download in progress
  paused,        // Download paused
  complete,      // Download finished
  failed,        // Download failed
}
```

### CDownloadTask Class

**Lines 194-218** in player_controller.dart show:
```dart
final task = CDownloadTask(
  type: DownloadType.audio,
  id: video.id! + '_audio',
  url: AWSPath.urlFromVideo(video),
  fileName: video.id! + '.mp3',
  video: video,
  channel: channel,
  status: DownloadTaskStatus.enqueued,  // Status tracking
);
```

## Issues and Gaps

### 1. No Progress Tracking During Conversion

**Problem**: 
- The `convertVideoToAudio()` method awaits the entire conversion without any progress updates
- No way to know if conversion is processing, how long it will take, or handle timeouts
- No status updates to the UI during the conversion process

**Current State**: 
- Task is created with status `enqueued`
- After conversion, immediately starts download
- No intermediate status updates

### 2. No Progress Feedback from Server

**Problem**:
- The Firebase Cloud Function doesn't emit progress events
- It's a synchronous operation: download → convert → upload → return
- No streaming of progress back to client

### 3. Task Status Doesn't Reflect Conversion State

**Problem**:
- The CDownloadTask status jumps from `enqueued` to `running` (for download)
- Conversion step is hidden inside the VideoService call
- No separate status for "converting"

### 4. Limited Error Handling

**Problem**:
- No timeout handling for long conversions
- No retry mechanism
- Generic error messages

## Required Modifications Summary

### 1. Add New Download Type
- Add `DownloadType.audioConversion` to distinguish from audio download

### 2. Modify CDownloadTask
- Add `conversionProgress` field (0-100)
- Add `conversionStatus` field for conversion state tracking

### 3. Enhance PlayerController
- Update task status to `converting` before calling VideoService
- Add progress callback mechanism from server
- Add retry logic for failed conversions

### 4. Modify VideoService
- Add progress callback parameter
- Implement progress updates during conversion

### 5. Enhance Firebase Cloud Function
- Add streaming progress updates
- Consider WebSocket or Server-Sent Events (SSE) for progress
- Or use polling endpoint for progress status

### 6. Update Video Model (if needed)
- Already has `audioURL` field - no changes needed

### 7. Update UI Components
- Show conversion progress in download UI
- Display conversion percentage and estimated time
- Add cancel button for conversions

## Files That Need Modification

### Backend (Firebase Cloud Functions)
1. `/Users/ech/Documents/Programacion/Jewtube/Converter server/functions/index.js`
   - Add progress tracking mechanism
   - Implement job queue for conversions
   - Add progress endpoint or streaming

### Flutter App
1. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/download_task.dart`
   - Add conversion-specific fields

2. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/player_controller.dart`
   - Update `convertVideoToAudio()` method
   - Add progress tracking

3. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/courses/video_service.dart`
   - Add progress callback support
   - Add timeout handling

4. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/video_download_provider.dart`
   - Add conversion progress tracking if needed

5. UI Components (to be identified)
   - Any widget that displays download progress
   - Likely in `/lib/screens/video_player_2/local_widgets/`

## Technical Considerations

### Current S3 Integration
- **Confirmed Working**: The Cloud Function already uploads to S3 and sets audioURL
- **Path**: `${channelID}/audios/${videoID}.mp3`
- **CloudFront CDN**: `https://dpaskz9rj5m2w.cloudfront.net/${channelID}/audios/${videoID}.mp3`

### Progress Tracking Options

#### Option 1: Job Queue with Status Endpoint
- Store conversion jobs in Firestore
- Client polls progress endpoint periodically
- Simpler to implement, less real-time

#### Option 2: Server-Sent Events (SSE)
- Server streams progress updates to client
- More efficient, true real-time updates
- Requires HTTP/2 or persistent connection

#### Option 3: WebSocket
- Full-duplex connection for bidirectional updates
- Most real-time, more complex

#### Option 4: Polling with Status Cache
- Store conversion status in Firestore
- Client polls Firestore for updates
- Works well with Firebase infrastructure

**Recommendation**: Option 4 (Firestore-based polling) because:
- Already using Firestore in project
- Integrates naturally with existing architecture
- No additional infrastructure needed
- Proven pattern in project

## Data Structure for Conversion Progress

### Firestore Collection (New)
```
/conversions/{videoID}
  - status: "pending" | "converting" | "uploading" | "completed" | "failed"
  - progress: 0-100
  - currentStep: "downloading" | "converting" | "uploading"
  - startTime: timestamp
  - estimatedTimeRemaining: seconds
  - error: error message (if failed)
  - audioUrl: URL (if completed)
```

## Security Considerations

### Current Implementation
- S3 bucket: `video-origin-cdn` with ACL: "private"
- Access via CloudFront: `https://dpaskz9rj5m2w.cloudfront.net/`
- No exposed AWS credentials in Cloud Function (using service account)

### Progress Endpoint Security
- Should authenticate requests (user must own the video or be admin)
- Should rate-limit to prevent abuse
- Should validate channelID and videoID

## Next Steps for Implementation

1. **Phase 1**: Modify Firebase Cloud Function to support progress tracking
2. **Phase 2**: Create Firestore document for tracking conversion progress
3. **Phase 3**: Update Flutter VideoService to poll progress
4. **Phase 4**: Update PlayerController with progress callbacks
5. **Phase 5**: Enhance UI to show conversion progress
6. **Phase 6**: Add error handling and retry logic
7. **Phase 7**: Testing and optimization

## Conclusion

The audio conversion system is already functional and uploads to S3 with CloudFront CDN. The main gap is **progress tracking during the conversion process**. The implementation should leverage the existing Firestore infrastructure and follow the current download progress tracking pattern for consistency.
