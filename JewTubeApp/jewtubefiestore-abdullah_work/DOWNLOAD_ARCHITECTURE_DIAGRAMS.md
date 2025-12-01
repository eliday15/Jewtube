# Download Architecture Diagrams

## 1. Current Download Architecture (Dio-based)

```
USER INTERACTION
    ↓
VideoPlayScreen
    ↓
_buildDownloadButtons()
    ↓ onVideoDownload / onAudioDownload
    ↓
PlayerController
    ├─ startDownload()
    ├─ pauseDownload()
    ├─ resumeDownload()
    └─ deleteDownload()
    ↓
DownloadService (Dio)
    ↓
HTTP GET + Range Headers (resume)
    ↓
getApplicationDocumentsDirectory()
    ├─ {videoId}_video.mp4
    └─ {videoId}.mp3
    ↓
SharedPreferences
    ├─ active_download_tasks (JSON)
    └─ downloaded_videos (list of IDs)
    ↓
UI Updates
    ├─ Progress bar
    ├─ Download button state
    └─ Status indicators
```

**Characteristics**:
- Blocking/Foreground only
- No system notifications
- Progress via callback
- Serialized task storage

---

## 2. Course Download Architecture (flutter_downloader - Reference)

```
USER INTERACTION
    ↓
CourseDownloadProvider (ChangeNotifier)
    ├─ _taskIdToEpisodeId: Map<String, int>
    ├─ _currentDownloadingIds: List<int>
    ├─ _downloadProgress: Map<int, int>
    └─ _port: ReceivePort
    ↓
IsolateNameServer.registerPortWithName()
    └─ 'downloader_send_port1'
    ↓
FlutterDownloader.enqueue()
    ├─ url
    ├─ savedDir
    ├─ fileName
    ├─ showNotification: true
    └─ timeout: 10800000
    ↓ ← Returns taskId
    ↓
Native Downloader (Android/iOS)
    ├─ Background service
    ├─ System notification
    ├─ Pause/resume support
    └─ Progress tracking
    ↓
@pragma('vm:entry-point')
downloadCallback(id, status, progress)
    ├─ Runs in isolate
    ├─ Looks up port by name
    └─ SendPort.send([id, status, progress])
    ↓
_port.listen()
    ├─ Receives: [taskId, status, progress]
    ├─ Maps: taskId → episodeId
    ├─ Updates: _downloadProgress
    └─ Handles statuses:
    │   ├─ enqueued
    │   ├─ running → progress update
    │   ├─ paused
    │   ├─ complete → encrypt → storage
    │   ├─ failed
    │   └─ canceled
    ↓
Post-Download Processing
    ├─ File validation
    ├─ Encryption (FastVideoService)
    └─ Delete original
    ↓
SharedPreferences
    └─ downloadedEpisodes (JSON)
    ↓
UI Updates
    └─ notifyListeners() → rebuild
```

**Characteristics**:
- Background-capable
- System notifications
- Native pause/resume
- Isolate-based communication
- Post-download processing

---

## 3. Proposed Video Download Architecture (flutter_downloader)

```
USER INTERACTION
    ↓
VideoPlayScreen
    ├─ onVideoDownload()
    └─ onAudioDownload()
    ↓
PlayerController (Orchestrator)
    ├─ startDownload()
    ├─ pauseDownload()
    ├─ resumeDownload()
    └─ deleteDownload()
    ↓
VideoDownloadManager (NEW)
    ├─ _taskIdToVideoId: Map<String, String>
    ├─ _currentDownloadingIds: Set<String>
    ├─ _downloadProgress: Map<String, int>
    ├─ _lastTotalSize: Map<String, int>
    ├─ _port: ReceivePort
    └─ activeDownloadTask: CDownloadTask?
    ↓
IsolateNameServer.registerPortWithName()
    └─ 'jewtube_downloader_send_port'
    ↓
FlutterDownloader.enqueue()
    ├─ url: AWSPath.urlFromVideo(video)
    ├─ savedDir: getApplicationDocumentsDirectory()
    ├─ fileName: '{videoId}_video.mp4'
    ├─ showNotification: true ← SYSTEM NOTIFICATION
    ├─ clickToResume: true
    ├─ requiresStorageNotLow: false
    └─ timeout: 10800000
    ↓ ← Returns taskId
    ↓
CDownloadTask (In-Memory Model)
    ├─ type: DownloadType (video/audio)
    ├─ id: String
    ├─ url: String
    ├─ fileName: String
    ├─ video: Video (metadata)
    ├─ channel: Channel (metadata)
    ├─ progress: int (0-100)
    ├─ status: DownloadTaskStatus
    ├─ downloadedBytes: int
    └─ cancelToken: CancelToken?
    ↓
Native Downloader (Background Service)
    ├─ Android: DownloadManager
    ├─ iOS: NSURLSessionDownloadTask
    ├─ System notification (auto)
    ├─ Pause/resume support (auto)
    └─ Robust error handling
    ↓
@pragma('vm:entry-point')
downloadCallback(String taskId, int status, int progress)
    ├─ Lightweight isolate function
    ├─ Lookup port: 'jewtube_downloader_send_port'
    └─ Send: [taskId, status, progress]
    ↓
_port.listen()
    ├─ Receive: [taskId, status, progress]
    ├─ Map: taskId → videoId
    ├─ Update: progress, status
    ├─ Handle statuses:
    │   ├─ enqueued: Add to active list
    │   ├─ running: Update progress
    │   ├─ paused: Mark paused
    │   ├─ complete: Save to downloaded list
    │   ├─ failed: Mark failed
    │   └─ canceled: Clean up
    ├─ Save to SharedPreferences
    └─ notifyListeners()
    ↓
File Storage
    └─ getApplicationDocumentsDirectory()
    ├─ {videoId}_video.mp4
    └─ {videoId}.mp3
    ↓
Persistence Layer
    ├─ SharedPreferences
    │   ├─ active_download_tasks (JSON list)
    │   └─ downloaded_videos (list of IDs)
    └─ File system
    └─ Physical files
    ↓
UI Updates (via Provider)
    ├─ _buildDownloadButtons()
    │   ├─ Show download/pause/resume/delete
    │   └─ Current status indicator
    └─ _buildProgressBar()
    └─ LinearProgressIndicator(progress/100)
```

---

## 4. Audio Download Flow (Special Case)

```
User taps "Download Audio"
    ↓
onAudioDownload()
    ↓
PlayerController.convertVideoToAudio()
    ↓
VideoService.convertVideoToMp3()
    ├─ Send video URL to backend
    ├─ Wait for MP3 URL response
    └─ Return audioUrl
    ↓ (URL obtained)
    ↓
PlayerController.startDownload()
    ├─ type: DownloadType.audio
    ├─ url: audioUrl (MP3)
    ├─ fileName: '{videoId}.mp3'
    └─ id: '{videoId}_audio'
    ↓
VideoDownloadManager.startDownload()
    └─ [Same as video flow above]
```

**Note**: Audio requires URL conversion before download can start (backend dependency)

---

## 5. Download State Machine

```
              ┌────────────────────────────┐
              │      INITIAL STATE         │
              │  (Not downloaded)          │
              └────────┬───────────────────┘
                       │
                       │ startDownload()
                       ↓
              ┌────────────────────┐
              │    ENQUEUED        │ ← UI: Waiting indicator
              │ (Queued, not yet   │
              │  running)          │
              └────────┬───────────┘
                       │
                       │ (native downloader starts)
                       ↓
              ┌────────────────────┐
              │    RUNNING         │ ← UI: Progress bar + Pause button
              │ (0-100%)           │
              └────────┬───────────┘
                       │
             ┌─────────┼─────────┐
             │         │         │
    pauseDownload() │  SUCCESS   │  ERROR
             │       ↓         ↓
             │    ┌──────┐  ┌───────┐
             │    │PAUSED│  │FAILED │
             │    └──┬───┘  └───┬───┘
             │       │          │
             │       │ resume   │ retry
             │       │          │
             └───────┴──────────┴──→ RUNNING
                     │
                 (after 100%)
                     ↓
              ┌────────────────────┐
              │    COMPLETE        │ ← UI: Delete button
              │ (File saved)       │
              └────────┬───────────┘
                       │
                deleteDownload()
                       ↓
              ┌────────────────────┐
              │    DELETED         │
              │ (File removed)     │
              └────────────────────┘

pauseDownload() during RUNNING
    └─ Cancel native download
    └─ Save progress bytes
    └─ Status → PAUSED

resumeDownload() during PAUSED
    └─ Use saveResume information
    └─ Enqueue new download with Range header
    └─ Status → RUNNING
```

---

## 6. Memory Management Strategy

```
DOWNLOAD TASK LIFECYCLE (PlayerController)
    ↓
┌─────────────────────────────────────────┐
│ In-Memory Limit: 20 concurrent tasks    │
└─────────────────────────────────────────┘
    ↓
    ├─ Active/Running tasks
    │   └─ Keep in memory
    │
    ├─ Paused tasks
    │   └─ Keep in memory
    │
    ├─ Completed tasks
    │   ├─ Keep for Downloads screen view
    │   └─ Cleanup after 30 seconds
    │
    └─ Failed tasks
        └─ Auto-cleanup immediately
    ↓
Over limit? → Remove oldest completed/failed tasks
    ↓
Periodic cleanup:
    └─ _cleanupExcessDownloadTasks() every startDownload()
    └─ _performMemoryCleanup() on video change
    └─ clearCompletedDownloads() manual method
```

---

## 7. IsolateNameServer Communication Flow

```
Main Isolate (UI)
    ├─ VideoDownloadManager
    ├─ ReceivePort _port
    └─ IsolateNameServer.registerPortWithName(
       _port.sendPort, 'jewtube_downloader_send_port')
    ↓
    ├─ FlutterDownloader.registerCallback(downloadCallback)
    └─ _port.listen((data) { ... })

Native Downloader (Background)
    └─ Calls downloadCallback(id, status, progress)
    └─ Function runs in isolate

Isolate (Separate thread)
    ├─ @pragma('vm:entry-point')
    ├─ downloadCallback(id, status, progress)
    └─ IsolateNameServer.lookupPortByName(
       'jewtube_downloader_send_port')
    └─ send([id, status, progress])

Back to Main Isolate
    └─ _port receives message
    └─ Processes in _port.listen()
    └─ Updates _downloadProgress[videoId] = progress
    └─ Updates _downloads[id].status
    └─ notifyListeners() → UI rebuild
```

**Key Points**:
- Download callback runs in isolate (can't access main thread data)
- Must use IsolateNameServer for cross-isolate communication
- @pragma required for callback to survive native code boundaries

---

## 8. Comparison Matrix

| Feature | Current (Dio) | Proposed (flutter_downloader) |
|---------|---------------|------------------------------|
| **Execution** | Foreground | Background |
| **App State** | Blocking | Non-blocking |
| **Notifications** | None | System (native) |
| **Pause/Resume** | Cancel only | Native support |
| **Memory Usage** | High (streams in app) | Low (native handles) |
| **Resume on Crash** | Manual | Automatic |
| **Progress Updates** | Callback | IsolateNameServer |
| **File Persistence** | App controlled | Native + SharedPrefs |
| **Retry Logic** | Manual | Native (configurable) |
| **Concurrent Downloads** | Single | Multiple |
| **Bandwidth Control** | No | OS level |

---

## 9. Integration Points

### PlayerController Methods
```dart
// Current (Dio)
startDownload(DownloadType type, String id, String url, ...)
    → DownloadService._dio.download()

// New (flutter_downloader)
startDownload(DownloadType type, String id, String url, ...)
    → VideoDownloadManager.startDownload()
    → FlutterDownloader.enqueue()
```

### VideoPlayScreen Callbacks
```dart
onVideoDownload() {
    if (downloaded) {
        playerController.deleteDownload(id);
    } else if (running) {
        playerController.pauseDownload(id);
    } else if (paused) {
        playerController.resumeDownload(id);
    } else {
        playerController.startDownload(...);
    }
}
```

---

## 10. Error Handling Flow

```
Download Task Start
    ↓
FlutterDownloader.enqueue() throws?
    ├─ No → Return taskId
    └─ Yes → Catch exception
    └─ Set status: FAILED
    └─ Notify UI
    └─ Return null
    ↓
IsolateNameServer fails?
    └─ Port not found
    └─ Send fails silently (native resumes)
    └─ UI shows last known progress
    └─ On app restart: load from SharedPrefs
    ↓
Download fails midway
    └─ Native downloader sets status: FAILED
    └─ Callback: downloadCallback(..., status=4, ...)
    └─ UI shows: "Failed" button
    └─ User can retry: resumeDownload()
    ↓
File save fails
    └─ Catch in _port.listen()
    └─ Delete partial file
    └─ Set status: FAILED
    └─ Notify user
```

---

## 11. Testing Scenarios

```
Test 1: Normal Download
    Start → Enqueued → Running (0-100%) → Complete ✓

Test 2: Pause/Resume
    Running → Pause → Paused → Resume → Running → Complete ✓

Test 3: App Kill During Download
    Running → [Kill app]
    → [Restart app]
    → Load from SharedPrefs
    → Status: PAUSED
    → Resume button available ✓

Test 4: Multiple Downloads
    Video + Audio simultaneously
    → Both progress tracked
    → Both complete ✓

Test 5: File Already Exists
    → Delete existing
    → Start new download ✓

Test 6: Cancel Download
    Running → Delete → File removed ✓

Test 7: Storage Full
    Running → Status: FAILED
    → Error message ✓

Test 8: Low Battery
    → Pause on OS level
    → Resume when battery good ✓
```

---

## 12. Notification Behavior

```
DOWNLOAD START
    ↓
System notification appears:
    ┌────────────────────────┐
    │ JewTube                │
    │ Downloading video...   │
    │ [████░░░░░░░░░░░░░░░] │
    │ 45% · 25 MB/s          │
    │ [Pause]     [×]        │
    └────────────────────────┘
    ↓
PROGRESS UPDATE (per second)
    └─ Notification updates automatically
    ├─ Progress bar moves
    ├─ Speed updates
    └─ ETA updates
    ↓
USER PAUSE FROM NOTIFICATION
    └─ User taps [Pause]
    └─ Native downloader pauses
    └─ Status → PAUSED
    └─ Notification shows [Resume]
    └─ Callback: downloadCallback(..., status=6, progress)
    ↓
COMPLETION
    ├─ Notification shows: "Download complete"
    ├─ Optionally: Sound + Vibration
    └─ Tapping opens downloads screen
    ↓
FAILURE
    ├─ Notification: "Download failed"
    └─ Retry option available
```

---

## 13. File Organization

```
getApplicationDocumentsDirectory()
│
├─ {videoId}_video.mp4
│   └─ Stores video file
│
├─ {videoId}.mp3
│   └─ Stores audio file
│
└─ (No subdirectory needed)
   └─ App-specific folder handles isolation

SharedPreferences (Device)
│
├─ active_download_tasks
│   └─ JSON: [CDownloadTask, ...]
│
└─ downloaded_videos
    └─ List: [videoId_video, videoId_audio, ...]
```

---

## Conclusion

The proposed flutter_downloader architecture:
- Maintains current UI/UX patterns
- Adds background capability
- Includes system notifications
- Improves performance
- Simplifies resume logic
- Follows existing course download pattern
