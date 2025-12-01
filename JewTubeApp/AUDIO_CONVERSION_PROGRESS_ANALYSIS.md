# Audio Conversion Progress UI - Comprehensive Analysis

## Executive Summary

Currently, the audio conversion process in JewTube **lacks user-facing progress feedback**. The conversion happens synchronously in `convertVideoToAudio()` before the download begins, with no visual indication of:
- Conversion status (converting, completed, failed)
- Conversion progress
- Estimated time remaining
- Server-side processing status

This analysis provides a complete implementation roadmap for adding progress visualization and ensuring audio files are properly uploaded to S3 with audioURL tracking.

---

## 1. CURRENT AUDIO CONVERSION FLOW

### 1.1 Audio Download Trigger
**File**: `/lib/screens/video_player_2/player/video_play_screen.dart:918-950`

```dart
onAudioDownload(BuildContext context) async {
    final video = widget.video;
    final id = video.id! + "_audio";
    final playerController = context.read<PlayerController>();
    final audioTask = playerController.getDownload(id);
    
    if (audioTask != null) {
        // Handle existing task (pause/resume/delete)
        // ...
    } else {
        // NEW AUDIO - CONVERT FIRST
        if (video.audioURL == null) {
            final audioURL = await playerController.convertVideoToAudio(video, widget.channel);
            video.audioURL = audioURL;
        }
        
        // Then start download
        final url = AWSPath.audioUrlFromVideo(video);
        final fileName = video.id! + '.mp3';
        playerController.startDownload(DownloadType.audio, id, url, fileName, video, widget.channel);
    }
}
```

**Issues**:
1. ❌ No progress feedback during conversion (blocking call)
2. ❌ User sees no indication anything is happening
3. ❌ No error handling UI
4. ❌ Conversion completes before download starts

### 1.2 Conversion Service
**File**: `/lib/core/services/courses/video_service.dart:168-187`

```dart
Future<String> convertVideoToMp3(String videoURL, String videoID, String channelID) async {
    try {
        final uri = Uri.parse('https://converttomp3-hxzy4xkzyq-uc.a.run.app')
            .replace(queryParameters: {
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

**Issues**:
1. ❌ No timeout handling (could hang indefinitely)
2. ❌ Server doesn't return progress information
3. ❌ Response returns audioURL but it's not clear if file is already in S3
4. ❌ No retry mechanism

### 1.3 Download State Tracking
**File**: `/lib/screens/video_player_2/player/player_controller.dart:194-218`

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

**Issues**:
1. ❌ Task status never changes from `enqueued` to `running` or `complete`
2. ❌ Progress isn't updated (stays at 0%)
3. ❌ No status notification to UI during conversion

---

## 2. EXISTING PROGRESS PATTERNS (WE CAN REUSE)

### 2.1 Download Progress Pattern
**File**: `/lib/core/viewmodels/video_download_provider.dart`

```dart
// Download progress tracking:
Map<String, int> _downloadProgress = {}; // "videoId_type" -> progress (0-100)

// Callback for notifying external listeners
void Function(String downloadId, int progress, DownloadTaskStatus status)? onProgressUpdate;

// In download callback:
_downloadProgress[downloadId] = progress;
onProgressUpdate?.call(downloadId, progress, DownloadTaskStatus.running);
notifyListeners();
```

### 2.2 Download Status Enum
**File**: `/lib/screens/video_player_2/player/download_task.dart:62-105`

```dart
enum DownloadTaskStatus {
    undefined,
    enqueued,    // ← Conversion should use this
    running,     // ← Conversion should transition to this
    complete,    // ← Conversion should transition to this
    failed,      // ← Conversion should handle this
    canceled,
    paused;
}
```

### 2.3 Download Progress UI Pattern
**File**: `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart:616-634`

```dart
Widget _buildProgressBar(PlayerController playerController) {
    final activeDownloadTask = playerController.activeDownloadTask;
    final activeDownloadTaskStatus = activeDownloadTask?.status;

    if (activeDownloadTaskStatus == DownloadTaskStatus.running || 
        activeDownloadTaskStatus == DownloadTaskStatus.paused) {
        final value = activeDownloadTask?.progress;
        return LinearProgressIndicator(
            value: (value ?? 0) / 100, 
            color: Colors.red
        );
    }
    return Container();
}
```

### 2.4 Button Status Indicators
**File**: `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart:537-614`

Uses different icons/colors for each status:
- `enqueued` → Orange icon (compare_arrows)
- `running` → Red icon (pause)
- `paused` → Green icon (play_arrow)
- `failed` → Red text + refresh icon
- `complete` → Delete option in menu

---

## 3. STATE MANAGEMENT ARCHITECTURE

### 3.1 Key ViewModels
- **PlayerController**: Manages download tasks, active download state
- **VideoDownloadProvider**: Handles flutter_downloader callbacks and progress
- **VideoPlayScreen**: Triggers audio download, calls playerController

### 3.2 Current Conversion State Flow
```
UI (onAudioDownload)
    ↓
PlayerController.convertVideoToAudio()
    ├─ Create task with status=enqueued
    ├─ notifyListeners()
    ├─ Call VideoService.convertVideoToMp3() [BLOCKING]
    └─ Return audioURL
    
[NO PROGRESS UPDATES DURING CONVERSION!]
    ↓
PlayerController.startDownload(DownloadType.audio)
    ├─ Create/update task with status=running
    ├─ Call VideoDownloadProvider.downloadAudio()
    ├─ Register onProgressUpdate callback
    └─ Return success/failure
```

### 3.3 Download Progress Flow (for reference)
```
VideoDownloadProvider.downloadAudio()
    ↓
FlutterDownloader.enqueue()
    ↓
Background callback (updateCallback in downloadCallback)
    ↓
_port.listen() receives: [taskId, status, progress]
    ↓
Update _downloadProgress[downloadId] = progress
    ↓
onProgressUpdate?.call(downloadId, progress, status)
    ↓
PlayerController receives callback and updates task
    ↓
UI listeners notified (notifyListeners())
    ↓
_buildProgressBar and _buildDownloadButtons rebuild
```

---

## 4. CURRENT UI PROGRESS FEEDBACK

### 4.1 Download Button States
**File**: `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart`

Shows download button with state indicators:
- No download: Menu (Download Video / Download Audio)
- Running: Pause button (red)
- Paused: Play button (green)
- Failed: Refresh button (red)
- Complete: Delete option

### 4.2 Progress Bar
Only shows when status is `running` or `paused`:
```dart
LinearProgressIndicator(value: (value ?? 0) / 100, color: Colors.red)
```

### 4.3 Issues for Audio Conversion
1. ❌ No progress during conversion (0% → immediate completion)
2. ❌ No indication conversion is in progress
3. ❌ User thinks nothing is happening
4. ❌ No distinction between "converting" and "downloading"

---

## 5. NOTIFICATION PATTERNS

### 5.1 Awesome Notifications Integration
**File**: `/lib/core/services/notification_service.dart`

Already set up:
```dart
class NotificationService {
    AwesomeNotifications awesomeNotifications = AwesomeNotifications();
    
    _showNotification({
        required String title,
        required String body,
        required int id,
        String? channelKey,
        Map<String, String>? payload,
    })
}

class NotificationChannels {
    static String get generalChannelKey => "gaya_general_channel";
    static String get generalChannelName => "Gaya General Channel";
}
```

### 5.2 Usage Patterns
- FCM messages (Firebase Cloud Messaging)
- Background notification handling
- Permission management

---

## 6. RECOMMENDED IMPLEMENTATION STRATEGY

### Phase 1: Update Download Task Status Tracking

**Modify**: `/lib/screens/video_player_2/player/player_controller.dart`

Add conversion-specific status tracking:
```dart
// Add to PlayerController class
Map<String, int> _conversionProgress = {}; // "videoId_audio" -> progress (0-100)
Map<String, DateTime> _conversionStartTime = {}; // Track conversion time

// Add method to update conversion progress
void updateConversionProgress(String downloadId, int progress, {required String phase}) {
    _conversionProgress[downloadId] = progress;
    final task = _downloads[downloadId];
    if (task != null) {
        task.progress = progress;
        // Keep status as enqueued until conversion starts
        if (phase == 'running') {
            task.status = DownloadTaskStatus.running;
        }
        notifyListeners();
        saveDownloadTasks();
    }
}

// Add method to handle conversion completion
void onConversionComplete(String downloadId, String audioURL) {
    final task = _downloads[downloadId];
    if (task != null) {
        task.video.audioURL = audioURL;
        task.progress = 100;
        // Don't change status - let download take over
        notifyListeners();
        saveDownloadTasks();
    }
}

// Add method to handle conversion failure
void onConversionFailed(String downloadId, String error) {
    final task = _downloads[downloadId];
    if (task != null) {
        task.status = DownloadTaskStatus.failed;
        task.progress = 0;
        notifyListeners();
        saveDownloadTasks();
    }
}
```

### Phase 2: Enhance Conversion Service with Progress

**Modify**: `/lib/core/services/courses/video_service.dart`

```dart
class VideoService {
    // Callback for progress updates
    void Function(String videoId, int progress, String phase)? onConversionProgress;

    Future<String> convertVideoToMp3(
        String videoURL, 
        String videoID, 
        String channelID,
        {this.onConversionProgress}
    ) async {
        try {
            // Signal conversion started
            onConversionProgress?.call(videoID, 0, 'initializing');
            
            final uri = Uri.parse('https://converttomp3-hxzy4xkzyq-uc.a.run.app')
                .replace(queryParameters: {
                    'url': videoURL,
                    'videoID': videoID,
                    'channelID': channelID,
                });

            // Signal API call starting
            onConversionProgress?.call(videoID, 25, 'sending_request');
            
            final response = await http.get(uri).timeout(
                const Duration(minutes: 5),
                onTimeout: () {
                    onConversionProgress?.call(videoID, 0, 'timeout');
                    throw Exception('Conversion timeout (5 minutes)');
                }
            );

            onConversionProgress?.call(videoID, 50, 'processing_response');

            if (response.statusCode == 200) {
                final jsonResponse = json.decode(response.body);
                final audioURL = jsonResponse['audioURL'];
                
                onConversionProgress?.call(videoID, 100, 'complete');
                return audioURL;
            } else {
                onConversionProgress?.call(videoID, 0, 'server_error');
                throw Exception('Server error: ${response.statusCode}');
            }
        } catch (e) {
            onConversionProgress?.call(videoID, 0, 'error');
            throw Exception('Conversion error: $e');
        }
    }
}
```

### Phase 3: Update PlayerController Conversion Flow

**Modify**: `/lib/screens/video_player_2/player/player_controller.dart`

```dart
Future<String> convertVideoToAudio(Video video, Channel channel) async {
    final downloadId = video.id! + '_audio';
    
    // Create task with enqueued status
    final task = CDownloadTask(
        type: DownloadType.audio,
        id: downloadId,
        url: AWSPath.urlFromVideo(video),
        fileName: video.id! + '.mp3',
        video: video,
        channel: channel,
        status: DownloadTaskStatus.enqueued,
    );
    activeDownloadTask = task;
    _downloads[downloadId] = task;
    notifyListeners();
    await saveDownloadTasks();

    try {
        final videoURL = AWSPath.urlFromVideo(video);
        final videoID = video.id;
        final channelID = channel.id;

        final videoService = VideoService();
        
        // Set up progress callback
        videoService.onConversionProgress = (videoId, progress, phase) {
            print("Conversion progress: $progress% - Phase: $phase");
            
            // Update task progress
            task.progress = progress;
            
            // Update status based on phase
            if (phase == 'initializing' || phase == 'sending_request') {
                task.status = DownloadTaskStatus.running;
            } else if (phase == 'complete') {
                task.progress = 100; // Show 100% during conversion
            } else if (phase == 'error' || phase == 'timeout' || phase == 'server_error') {
                task.status = DownloadTaskStatus.failed;
            }
            
            notifyListeners();
            saveDownloadTasks();
        };

        // Perform conversion
        String audioURL = await videoService.convertVideoToMp3(
            videoURL,
            videoID!,
            channelID
        );
        
        // Mark conversion as complete
        task.video.audioURL = audioURL;
        task.progress = 100;
        // Status will change to running when download starts
        
        notifyListeners();
        await saveDownloadTasks();

        return audioURL;
    } catch (e) {
        print('Conversion failed: $e');
        task.status = DownloadTaskStatus.failed;
        task.progress = 0;
        notifyListeners();
        await saveDownloadTasks();
        rethrow;
    }
}
```

### Phase 4: Update UI to Show Conversion Progress

**Modify**: `/lib/screens/video_player_2/player/video_play_screen.dart`

```dart
onAudioDownload(BuildContext context) async {
    final video = widget.video;
    final id = video.id! + "_audio";
    final playerController = context.read<PlayerController>();
    final audioTask = playerController.getDownload(id);
    
    if (audioTask != null) {
        // Handle existing task
        if (audioTask.status == DownloadTaskStatus.running) {
            playerController.pauseDownload(id);
        }
        else if (audioTask.status == DownloadTaskStatus.paused) {
            playerController.resumeDownload(id);
        }
        else if (audioTask.status == DownloadTaskStatus.complete) {
            playerController.deleteDownload(id);
        }
        else if (audioTask.status == DownloadTaskStatus.failed) {
            // Retry conversion + download
            try {
                final audioURL = await playerController.convertVideoToAudio(video, widget.channel);
                video.audioURL = audioURL;
                
                final url = AWSPath.audioUrlFromVideo(video);
                final fileName = video.id! + '.mp3';
                playerController.startDownload(DownloadType.audio, id, url, fileName, video, widget.channel);
                
                // Show success message
                ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text('Retry started'))
                );
            } catch (e) {
                ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text('Retry failed: $e'))
                );
            }
        }
    } else {
        // NEW AUDIO - CONVERT FIRST
        try {
            // Show toast/snackbar that conversion is starting
            ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                    content: Text('Converting to audio...'),
                    duration: Duration(seconds: 30),
                )
            );
            
            if (video.audioURL == null) {
                final audioURL = await playerController.convertVideoToAudio(video, widget.channel);
                video.audioURL = audioURL;
            }

            // Then start download
            final url = AWSPath.audioUrlFromVideo(video);
            final fileName = video.id! + '.mp3';
            playerController.startDownload(DownloadType.audio, id, url, fileName, video, widget.channel);
            
            // Clear the snackbar and show download started
            ScaffoldMessenger.of(context).clearSnackBars();
            ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text('Download started'))
            );
        } catch (e) {
            // Clear snackbar and show error
            ScaffoldMessenger.of(context).clearSnackBars();
            ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                    content: Text('Failed to convert: $e'),
                    backgroundColor: Colors.red,
                    duration: Duration(seconds: 5),
                )
            );
        }
    }
}
```

### Phase 5: Update Download Button UI

**Modify**: `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart`

Add conversion status indicator:
```dart
// Update the _buildDownloadButtons function to show conversion status
// ...existing code...

else if (activeDownloadTaskStatus == DownloadTaskStatus.running && 
         activeDownloadTask?.type == DownloadType.audio &&
         activeDownloadTask?.progress! < 100) {
    // Still converting (progress < 100%)
    return OutlinedButton(
        onPressed: null, // Disable during conversion
        style: OutlinedButton.styleFrom(
            backgroundColor: buttonColor,
            side: BorderSide(color: Colors.orange, width: 2),
            shape: CircleBorder(),
            padding: EdgeInsets.all(12),
        ),
        child: SizedBox(
            width: 24,
            height: 24,
            child: CircularProgressIndicator(
                value: (activeDownloadTask?.progress ?? 0) / 100,
                strokeWidth: 2,
                valueColor: AlwaysStoppedAnimation<Color>(Colors.orange),
            ),
        ),
    );
}
// Downloading audio (progress >= 100% but not complete)
else if (activeDownloadTaskStatus == DownloadTaskStatus.running &&
         activeDownloadTask?.type == DownloadType.audio) {
    return OutlinedButton(
        onPressed: activeDownloadTaskType == DownloadType.audio ? onAudioDownload : null,
        style: OutlinedButton.styleFrom(
            backgroundColor: buttonColor,
            side: BorderSide(color: Colors.red, width: 2),
            shape: CircleBorder(),
            padding: EdgeInsets.all(12),
        ),
        child: Icon(Icons.pause, color: Colors.red),
    );
}
```

### Phase 6: Update Progress Bar to Show Conversion Progress

**Modify**: `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart`

```dart
Widget _buildProgressBar(PlayerController playerController) {
    final video = playerController.video!;
    final audioId = video.id! + "_audio";
    final audioTask = playerController.getDownload(audioId);

    final activeDownloadTask = playerController.activeDownloadTask;
    final activeDownloadTaskStatus = activeDownloadTask?.status;

    if (activeDownloadTaskStatus == DownloadTaskStatus.running || 
        activeDownloadTaskStatus == DownloadTaskStatus.paused) {
        
        final value = activeDownloadTask?.progress ?? 0;
        
        // Determine if we're converting or downloading
        final isAudio = activeDownloadTask?.type == DownloadType.audio;
        final isConverting = isAudio && value < 100; // Use 100 as threshold
        
        return Column(
            mainAxisSize: MainAxisSize.min,
            children: [
                LinearProgressIndicator(
                    value: value / 100,
                    color: isConverting ? Colors.orange : Colors.red,
                ),
                Padding(
                    padding: const EdgeInsets.all(8.0),
                    child: Text(
                        isConverting 
                            ? 'Converting to audio... ${value}%'
                            : 'Downloading... ${value}%',
                        style: TextStyle(fontSize: 12),
                    ),
                ),
            ],
        );
    }

    return Container();
}
```

---

## 7. SERVER-SIDE REQUIREMENTS

### 7.1 Cloud Function Update Needed
The conversion server at `https://converttomp3-hxzy4xkzyq-uc.a.run.app` should:

1. **Accept optional progress callback URL** (for real-time updates):
   ```
   GET /convert?url=...&videoID=...&callbackUrl=...
   ```

2. **Return conversion status endpoint**:
   ```
   GET /status?videoID=...
   Response: { progress: 0-100, status: "converting|complete|error" }
   ```

3. **Ensure S3 upload**:
   - Convert video to MP3
   - Upload to S3
   - Return S3 URL in response
   - Store URL in database for future reference

4. **Response format**:
   ```json
   {
       "audioURL": "https://cloudfront-url/converted/video-id.mp3",
       "status": "complete",
       "duration": 1234,
       "size": 5242880
   }
   ```

---

## 8. DATA PERSISTENCE STRATEGY

### 8.1 Video Model Update
Ensure `Video` model has:
```dart
String? audioURL;  // URL of converted/uploaded audio file
int? conversionProgress;  // 0-100 during conversion
String? conversionStatus;  // "pending", "converting", "complete", "failed"
DateTime? conversionStartedAt;  // When conversion started
DateTime? conversionCompletedAt;  // When conversion finished
```

### 8.2 Download Task Persistence
Already implemented in `player_controller.dart`:
```dart
Future<void> saveDownloadTasks() async {
    final prefs = await SharedPreferences.getInstance();
    final taskList = _downloads.values.map((t) => jsonEncode(t.toJson())).toList();
    await prefs.setStringList('active_download_tasks', taskList);
}
```

Ensures state survives app restart.

---

## 9. ERROR HANDLING STRATEGY

### 9.1 Conversion Errors
```dart
try {
    audioURL = await videoService.convertVideoToMp3(...)
} on TimeoutException {
    // Server took too long
    task.status = DownloadTaskStatus.failed;
    showError("Conversion timed out. Please try again.");
} on SocketException {
    // Network error
    task.status = DownloadTaskStatus.failed;
    showError("Network error. Please check connection.");
} on FormatException {
    // Bad response from server
    task.status = DownloadTaskStatus.failed;
    showError("Server error. Please try again.");
} catch (e) {
    // Unknown error
    task.status = DownloadTaskStatus.failed;
    showError("Failed to convert: $e");
}
```

### 9.2 User Retry Flow
If conversion fails:
1. Show error message with retry button
2. Button triggers conversion again
3. Or user can delete task and try later

---

## 10. UX DESIGN RECOMMENDATIONS

### 10.1 Progress Visualization

**During Conversion** (0-100%):
- Orange circular progress indicator
- Text: "Converting to audio... 45%"
- Progress bar with orange color
- User can dismiss (but not cancel) conversion

**After Conversion** (100% → Download starts):
- Transition to red color (indicates download)
- Text: "Downloading... 30%"
- Continue progress bar

### 10.2 Status Messages

```
Initial:     "Converting to audio..."
Processing:  "Converting to audio... 45%"
Complete:    "Download started" (optional toast)
Error:       "Failed to convert: [error]" (red snackbar)
Timeout:     "Conversion taking too long. Try again?" (yellow snackbar)
```

### 10.3 Button States

| State | Icon | Color | Enabled |
|-------|------|-------|---------|
| No task | Download menu | - | Yes |
| Converting | Circular progress | Orange | No |
| Downloading | Pause | Red | Yes |
| Paused | Play | Green | Yes |
| Complete | Delete option | - | Yes |
| Failed | Refresh | Red | Yes |

---

## 11. IMPLEMENTATION CHECKLIST

- [ ] **Step 1**: Add conversion progress tracking to `PlayerController`
  - Add `_conversionProgress` map
  - Add `updateConversionProgress()` method
  - Add `onConversionComplete()` method
  - Add `onConversionFailed()` method

- [ ] **Step 2**: Enhance `VideoService.convertVideoToMp3()`
  - Add callback mechanism
  - Add timeout handling
  - Add progress signaling
  - Add better error messages

- [ ] **Step 3**: Update `PlayerController.convertVideoToAudio()`
  - Register progress callback
  - Handle conversion lifecycle
  - Update task status properly
  - Handle errors gracefully

- [ ] **Step 4**: Update UI in `video_play_screen.dart`
  - Add try-catch for conversion
  - Show status messages (SnackBar)
  - Clear messages on completion/error
  - Handle retry for failed conversions

- [ ] **Step 5**: Update `_buildDownloadButtons()` in `video_bottom_view.dart`
  - Add conversion progress indicator
  - Show orange color during conversion
  - Show conversion text label
  - Disable button during conversion

- [ ] **Step 6**: Update `_buildProgressBar()` in `video_bottom_view.dart`
  - Show conversion progress differently
  - Add progress percentage text
  - Show "Converting..." vs "Downloading..." labels

- [ ] **Step 7**: Test end-to-end
  - Start audio download
  - Monitor conversion progress
  - Verify S3 upload
  - Check audioURL is stored
  - Test error scenarios
  - Test timeout handling
  - Test app restart persistence

- [ ] **Step 8**: Enhance Cloud Function
  - Return progress information
  - Ensure S3 upload
  - Store audioURL in database
  - Implement retry logic

---

## 12. CODE FILES THAT NEED UPDATES

1. `/lib/screens/video_player_2/player/player_controller.dart`
   - Add conversion progress tracking
   - Update `convertVideoToAudio()` method

2. `/lib/core/services/courses/video_service.dart`
   - Add progress callback
   - Improve error handling
   - Add timeout protection

3. `/lib/screens/video_player_2/player/video_play_screen.dart`
   - Update `onAudioDownload()` method
   - Add error handling UI

4. `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart`
   - Update `_buildDownloadButtons()` for conversion status
   - Update `_buildProgressBar()` to show conversion vs download

5. `/lib/core/model/video.dart`
   - Ensure `audioURL` property exists
   - Consider adding `conversionProgress`, `conversionStatus`

---

## 13. TESTING SCENARIOS

### Scenario 1: Successful Conversion
1. Open video without audioURL
2. Click "Download Audio"
3. See "Converting to audio..." with progress
4. Progress reaches 100%
5. Automatically starts download
6. Download completes
7. Audio available offline

### Scenario 2: Slow Network (Long Conversion)
1. Click "Download Audio"
2. See progress update slowly
3. Eventually reaches 100%
4. Download starts

### Scenario 3: Timeout/Error
1. Click "Download Audio"
2. Server doesn't respond (or times out)
3. Show error: "Conversion timeout. Try again?"
4. User can retry or dismiss

### Scenario 4: Already Converted
1. Previous conversion cached
2. `video.audioURL` already set
3. Skip conversion, start download immediately

### Scenario 5: App Restart During Conversion
1. Click "Download Audio"
2. Kill app mid-conversion
3. Reopen app
4. Download task persisted with current progress
5. Can resume or retry

---

## 14. PERFORMANCE CONSIDERATIONS

### 14.1 Conversion Time
- Typical video → MP3 conversion: 1-3 minutes
- Large videos: 3-5+ minutes
- Server-side processing (Cloud Function)

### 14.2 Network
- Conversion request: ~100ms
- Polling for progress (if implemented): 1-5s intervals
- Download: Depends on file size

### 14.3 Memory
- MP3 files smaller than videos
- Local storage: ~1-2 MB per hour of audio
- Cache cleared after download

### 14.4 Battery
- Conversion: Server-side (minimal battery impact)
- Download: FlutterDownloader handles efficiently

---

## 15. SUMMARY & NEXT STEPS

### Current State
❌ Audio conversion happens silently with no progress feedback
❌ User sees no indication conversion is happening
❌ Unclear if file is uploaded to S3 after conversion

### After Implementation
✅ Orange progress indicator during conversion
✅ Progress percentage displayed (0-100%)
✅ Automatic transition to red download indicator
✅ Clear status messages ("Converting..." → "Downloading...")
✅ Error handling with retry capability
✅ Persistent state across app restarts
✅ S3 uploaded file with audioURL tracked

### Immediate Action Items
1. Update `VideoService` with progress callback
2. Enhance `PlayerController.convertVideoToAudio()` with state tracking
3. Add conversion progress UI in `video_bottom_view.dart`
4. Add error handling and user feedback in `video_play_screen.dart`
5. Test end-to-end with real videos
6. Coordinate with backend team on Cloud Function updates
