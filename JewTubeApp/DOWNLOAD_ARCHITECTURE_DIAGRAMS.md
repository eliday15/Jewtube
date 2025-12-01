# Download Architecture - Visual Diagrams

## 1. Download State Flow Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                    DOWNLOAD STATE MACHINE                       │
└─────────────────────────────────────────────────────────────────┘

                            START DOWNLOAD
                                  ↓
                    ┌─────────────────────────┐
                    │   undefined/enqueued    │
                    │    (initial state)      │
                    └────────────┬────────────┘
                                 ↓
                           [User clicks]
                                 ↓
                    ┌─────────────────────────┐
                    │       running           │
                    │  (actively downloading) │
                    └────────────┬────────────┘
                                 ↓
                    ┌────────────────────────────────┐
                    │ Choice: Continue or Interrupt  │
                    └────────────────────────────────┘
                           ↙          ↖
                    [User Pause]   [Network/Error]
                        ↓                 ↓
              ┌──────────────────┐  ┌──────────────┐
              │     paused       │  │     failed   │
              │ (resumable)      │  │ (retry only) │
              └────────┬─────────┘  └──────┬───────┘
                       ↓                   ↓
                [Resume/Delete]     [Retry Button]
                       ↓                   ↓
              ┌──────────────────┐  ┌──────────────┐
              │    running       │  │   running    │
              │  (continues)     │  │ (retry loop) │
              └────────┬─────────┘  └──────┬───────┘
                       ↓                   ↓
                    (progress updates and final state)
                       ↓
              ┌──────────────────┐
              │    complete      │
              │ (file saved)     │
              └────────┬─────────┘
                       ↓
            [Show "Done" / Allow Delete]
                       ↓
              ┌──────────────────┐
              │   DELETED or     │
              │  Auto-cleanup    │
              └──────────────────┘

Statuses: undefined → enqueued → running ─┬→ complete → deleted
                                           ├→ paused → running
                                           └→ failed → running (retry)
```

---

## 2. Component Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────────┐
│                        VIDEO PLAY SCREEN                           │
│  ┌─────────────────────────────────────────────────────────────┐   │
│  │ onVideoDownload()     │     onAudioDownload()               │   │
│  │ • Get/create task     │     • Convert if needed             │   │
│  │ • Start/Pause/Resume  │     • Similar flow to video         │   │
│  │ • Delete              │                                      │   │
│  └───────────┬───────────────────────────┬──────────────────────┘   │
└──────────────┼───────────────────────────┼──────────────────────────┘
               ↓                           ↓
┌─────────────────────────────────────────────────────────────────────┐
│                    PLAYER CONTROLLER                               │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │ Download State Management:                                   │  │
│  │ • _downloads: Map<String, CDownloadTask>                     │  │
│  │ • activeDownloadTask: CDownloadTask?                         │  │
│  │ • _lastTotalSize: Map<String, int>                           │  │
│  │                                                               │  │
│  │ Methods:                                                      │  │
│  │ • startDownload(type, id, url, fileName, video, channel)    │  │
│  │ • pauseDownload(id)                                          │  │
│  │ • resumeDownload(id)                                         │  │
│  │ • deleteDownload(id)                                         │  │
│  │ • getDownload(id) → CDownloadTask?                           │  │
│  │ • isDownloaded(id) → bool                                    │  │
│  │ • convertVideoToAudio(video, channel) → audioURL             │  │
│  │ • loadDownloadTasks() / saveDownloadTasks()                  │  │
│  │ • _cleanupExcessDownloadTasks()                              │  │
│  └──────────────────────────────────────────────────────────────┘  │
└──────────┬──────────────────────────────┬─────────────────────────┘
           ↓                              ↓
    ┌─────────────────┐      ┌──────────────────────────┐
    │ DOWNLOAD SERVICE│      │  SHARED PREFERENCES      │
    ├─────────────────┤      ├──────────────────────────┤
    │ Dio HTTP Client │      │ Key: active_download_... │
    │                 │      │ Value: JSON CDownloadTask│
    │ downloadFile(): │      │                          │
    │ • URL fetch     │      │ Key: downloaded_videos   │
    │ • Range headers │      │ Value: List<String> IDs  │
    │ • Progress CB   │      └──────────────────────────┘
    │ • Error delete  │              ↓
    └─────────────────┘      ┌──────────────────────┐
           ↓                 │  CLOUDFRONT/S3 URLs  │
    ┌─────────────────┐      │  • video mp4 file    │
    │ LOCAL FILE      │      │  • audio mp3 file    │
    ├─────────────────┤      └──────────────────────┘
    │ App documents   │
    │ directory:      │
    │ {videoId}.mp4   │
    │ {videoId}.mp3   │
    └─────────────────┘
```

---

## 3. Download Task Model Diagram

```
┌─────────────────────────────────────────────────────────────┐
│              CDownloadTask (Data Class)                     │
├─────────────────────────────────────────────────────────────┤
│ Properties:                                                 │
│                                                              │
│ • type: DownloadType                                        │
│   ├── video (mp4)                                           │
│   └── audio (mp3)                                           │
│                                                              │
│ • id: String                                                │
│   ├── "{videoId}_video"                                     │
│   └── "{videoId}_audio"                                     │
│                                                              │
│ • url: String                                               │
│   ├── CloudFront: https://d111111.cloudfront.net/...        │
│   └── Audio: https://api.server.com/audio/mp3/...           │
│                                                              │
│ • fileName: String                                          │
│   ├── "{videoId}.mp4"                                       │
│   └── "{videoId}.mp3"                                       │
│                                                              │
│ • video: Video (metadata object)                            │
│ • channel: Channel (metadata object)                        │
│                                                              │
│ • progress: int (0-100)                                     │
│ • status: DownloadTaskStatus                                │
│   ├── undefined (unknown)                                   │
│   ├── enqueued (waiting)                                    │
│   ├── running (active)                                      │
│   ├── complete (done)                                       │
│   ├── failed (error)                                        │
│   ├── canceled (user stop)                                  │
│   └── paused (resumable)                                    │
│                                                              │
│ • downloadedBytes: int (for resume position)                │
│ • cancelToken: CancelToken? (Dio cancellation)              │
├─────────────────────────────────────────────────────────────┤
│ Methods:                                                    │
│ • toJson() → Map<String, dynamic>                           │
│ • fromJson(json) → CDownloadTask                            │
└─────────────────────────────────────────────────────────────┘
```

---

## 4. UI Component Hierarchy

```
┌────────────────────────────────────────────────────────────┐
│            VideoPlayScreen (Main Player)                  │
├────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌──────────────────────────────────────────────────────┐ │
│  │ BetterPlayer (Video Display)                        │ │
│  │ • Handles playback controls                         │ │
│  │ • Shows ads before content                          │ │
│  └──────────────────────────────────────────────────────┘ │
│                                                             │
│  ┌──────────────────────────────────────────────────────┐ │
│  │ VideoBottomView (Metadata & Controls)               │ │
│  │                                                      │ │
│  │  Title, Views, Upload Time                          │ │
│  │  Channel Info, Subscribe Button                     │ │
│  │                                                      │ │
│  │  ┌──────────────────────────────────────────────┐  │ │
│  │  │ _buildDownloadButtons()                      │  │ │
│  │  │                                               │  │ │
│  │  │ PopupMenu (idle)     │ Running State Buttons │  │ │
│  │  │ ├─ Download Video   │ ├─ Pause (red)       │  │ │
│  │  │ ├─ Download Audio   │ ├─ Resume (green)    │  │ │
│  │  │ └─ Delete (if done) │ ├─ Failed (retry)    │  │ │
│  │  │                     │ └─ Enqueued (orange) │  │ │
│  │  └──────────────────────────────────────────────┘  │ │
│  │                                                      │ │
│  │  ┌──────────────────────────────────────────────┐  │ │
│  │  │ _buildProgressBar()                          │  │ │
│  │  │ • Shows LinearProgressIndicator              │  │ │
│  │  │ • Only visible when running/paused           │  │ │
│  │  │ • Progress value from task.progress (0-100)  │  │ │
│  │  └──────────────────────────────────────────────┘  │ │
│  │                                                      │ │
│  │  Share, Report, Comments Buttons                    │ │
│  └──────────────────────────────────────────────────────┘ │
│                                                             │
└────────────────────────────────────────────────────────────┘


┌────────────────────────────────────────────────────────────┐
│           MyDownloadScreen (Downloads Library)             │
├────────────────────────────────────────────────────────────┤
│                                                             │
│  AppBar: "Downloads"                                       │
│                                                             │
│  ┌──────────────────────────────────────────────────────┐ │
│  │ ListView (Download Items)                            │ │
│  │                                                       │ │
│  │  ┌─────────────────────────────────────────────────┐│ │
│  │  │ MyDownloadItem (Item 1)                         ││ │
│  │  │ • Dismissible (swipe-to-delete)                 ││ │
│  │  │ • Status text: "Downloading...", "Done", etc.   ││ │
│  │  │ • Action button: Pause/Resume/Retry             ││ │
│  │  │                                                 ││ │
│  │  │ _buildActionForTask():                          ││ │
│  │  │ ├─ Running: Pause icon + progress %             ││ │
│  │  │ ├─ Paused: Resume icon + progress %             ││ │
│  │  │ ├─ Complete: Share + Play icons + "Done"        ││ │
│  │  │ ├─ Failed: Retry button + "Failed" text         ││ │
│  │  │ └─ Enqueued: "Pending" text                     ││ │
│  │  └─────────────────────────────────────────────────┘│ │
│  │                                                       │ │
│  │  [Item 2, Item 3, ...]                              │ │
│  │                                                       │ │
│  └──────────────────────────────────────────────────────┘ │
│                                                             │
└────────────────────────────────────────────────────────────┘
```

---

## 5. Data Flow: Video Download

```
USER INITIATES DOWNLOAD
     ↓
VideoPlayScreen.onVideoDownload()
     ↓
PlayerController.getDownload("{videoId}_video")
     ├─ null? → startDownload()
     ├─ running? → pauseDownload()
     ├─ paused? → resumeDownload()
     └─ complete? → deleteDownload()
     ↓
[Assuming new task]
PlayerController.startDownload()
     ↓
1. Create CDownloadTask
   - type: DownloadType.video
   - id: "{videoId}_video"
   - url: AWSPath.urlFromVideo(video)  ← CloudFront
   - fileName: "{videoId}.mp4"
   - status: DownloadTaskStatus.running
     ↓
2. Store in _downloads map
3. Set as activeDownloadTask
4. notifyListeners()
5. saveDownloadTasks() → SharedPreferences
     ↓
6. Call DownloadService.downloadFile()
     ↓
DownloadService
     ├─ Get app documents directory
     ├─ Get file path: "{dir}/{videoId}.mp4"
     ├─ Create Dio request with headers
     │  ├─ Range header (if resuming)
     │  ├─ Progress callback
     │  └─ CancelToken
     ├─ Start download
     └─ Delete file if error
     ↓
HTTP DOWNLOAD LOOP
   Progress Updates (onProgress callback)
     ├─ Calculate percentage: (received / total) * 100
     ├─ Update task.progress
     ├─ notifyListeners()
     └─ saveDownloadTasks()
     ↓
   File Complete or Error
     ↓
PlayerController (in startDownload callback)
     ├─ Success:
     │  ├─ task.status = complete
     │  ├─ _markAsDownloaded(id)
     │  ├─ Add to downloaded_videos list
     │  ├─ saveDownloadTasks()
     │  └─ notifyListeners()
     │
     └─ Error:
        ├─ If DioException: task.status = failed
        ├─ If Cancel: (handled in pauseDownload)
        ├─ notifyListeners()
        └─ saveDownloadTasks()
     ↓
UI UPDATES
   ├─ Progress bar shows 100%
   ├─ Status changes to "Done"
   ├─ Button shows delete icon
   └─ Item appears in Downloads screen
     ↓
FILE SAVED TO STORAGE
   Location: {AppDocuments}/{videoId}.mp4
   Ready for playback
```

---

## 6. Data Flow: Audio Download (with Conversion)

```
USER INITIATES AUDIO DOWNLOAD
     ↓
VideoPlayScreen.onAudioDownload()
     ↓
Check if video.audioURL exists
     ├─ No? → Call PlayerController.convertVideoToAudio()
     │  ↓
     │  1. Create CDownloadTask (status: enqueued)
     │  2. Call VideoService.convertVideoToMp3()
     │  │  └─ Backend processes conversion
     │  │     (This is async, may take time)
     │  3. Returns MP3 URL
     │  4. Set video.audioURL = returned URL
     │  ↓
     └─ Yes? → Use cached audioURL
     ↓
Get audio URL
   ├─ If TorahAnytime: Use direct URL
   └─ Else: Use converted MP3 URL
     ↓
PlayerController.startDownload()
   ├─ type: DownloadType.audio
   ├─ id: "{videoId}_audio"
   ├─ url: AWSPath.audioUrlFromVideo(video)
   ├─ fileName: "{videoId}.mp3"
   └─ [Same download flow as video]
     ↓
FILE SAVED TO STORAGE
   Location: {AppDocuments}/{videoId}.mp3
     ↓
PLAYBACK
   On Downloads screen, tap to play
   └─ OpenFile.open(filePath)
      └─ System opens with default audio player
```

---

## 7. Storage Architecture

```
┌─────────────────────────────────────────────────────────┐
│                   iOS File System                       │
├─────────────────────────────────────────────────────────┤
│ ~/Library/Application Support/                          │
│ └── com.example.jewtubefirestore.app_flutter/          │
│     ├── videoId1.mp4                                   │
│     ├── videoId2.mp4                                   │
│     ├── videoId3.mp3  (audio)                          │
│     ├── videoId4.mp4                                   │
│     └── ...                                            │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                 Android File System                     │
├─────────────────────────────────────────────────────────┤
│ /data/data/com.example.jewtubefirestore/                │
│ └── app_flutter/                                        │
│     ├── videoId1.mp4                                   │
│     ├── videoId2.mp4                                   │
│     ├── videoId3.mp3  (audio)                          │
│     ├── videoId4.mp4                                   │
│     └── ...                                            │
│                                                         │
│ (SharedPreferences)                                    │
│ /data/data/com.example.jewtubefirestore/               │
│ └── shared_prefs/                                       │
│     └── SharedPreferences.xml                          │
│         ├── <set name="active_download_tasks">         │
│         │   [JSON arrays of CDownloadTask objects]     │
│         │   </set>                                     │
│         └── <set name="downloaded_videos">             │
│             [{videoId}_video, {videoId}_audio, ...]    │
│             </set>                                     │
└─────────────────────────────────────────────────────────┘
```

---

## 8. Memory Management Flow

```
┌─────────────────────────────────────────────────────────┐
│         Memory Lifecycle for Download Tasks             │
└─────────────────────────────────────────────────────────┘

Task Created
     ↓
Added to _downloads map
     ↓
Set as activeDownloadTask (single)
     ↓
Saved to SharedPreferences (JSON)
     ↓
     ┌─────────────────────┬──────────────┐
     ↓                     ↓              ↓
Task Running          Task Complete    Task Failed
     ↓                     ↓              ↓
Progress Updates    Marked as Downloaded
     ├─ Periodic         Added to     Cleanup after
     │  saveDownloadTasks()  "downloaded_videos"   delay (30s)
     │  notifyListeners()    Visible in Downloads  ─→ _downloads.remove()
     └─ Cleanup if         Screen               _lastTotalSize.remove()
        exceeds 20 tasks    ↓                  activeDownloadTask = null
                       _performMemoryCleanup()
                       (only clears failed tasks)
                            ↓
                       Manual cleanup if:
                       • Limit 20 exceeded
                       • clearCompletedDownloads()
                       • Manual deleteDownload()
                            ↓
                       Removed from:
                       • _downloads map
                       • _lastTotalSize map
                       • SharedPreferences
                       • File system (if delete)
                       • downloaded_videos list

Rules:
• Max 20 tasks in memory (_maxDownloadTasksInMemory)
• Completed tasks kept for Downloads screen visibility
• Only failed tasks auto-removed on cleanup
• App restart: tasks reloaded from SharedPreferences
• Running tasks paused → paused on restart
```

---

## 9. Error Handling Flow

```
┌─────────────────────────────────────────────────────────┐
│              Download Error Handling                    │
└─────────────────────────────────────────────────────────┘

DownloadService.downloadFile()
     ↓
try {
  await _dio.download(...)
       ↓
   SUCCESS
   ├─ task.status = complete
   ├─ _markAsDownloaded(id)
   └─ notifyListeners()
}
on DioException catch (e) {
       ↓
   ├─ CancelToken.isCancel(e)?
   │  ├─ Yes: User paused (expected)
   │  │   └─ Print "Download paused"
   │  │
   │  └─ No: Network error
   │      ├─ task.status = failed
   │      ├─ notifyListeners()
   │      └─ User sees "Failed" + Retry button
   │
   └─ Exceptions:
      • SocketException (no network)
      • TimeoutException (timeout)
      • HttpException (HTTP error)
      • Other Dio exceptions
}
catch (e) {
       ↓
   Unexpected error
   ├─ Print "Unexpected error: $e"
   ├─ task.status = failed
   ├─ notifyListeners()
   └─ saveDownloadTasks()
}

File Cleanup:
├─ deleteOnError: true
│  └─ Dio auto-deletes file on error
│     (unless partial/resume)
│
└─ Manual delete() on failure:
   ├─ User clicks delete
   └─ PlayerController.deleteDownload()
      ├─ Delete file from disk
      ├─ Remove from downloaded list
      └─ Remove from _downloads map

NO AUTOMATIC RETRY:
• Single attempt only
• User must manually retry
• No exponential backoff
• No retry counter
```

---

## 10. Integration Points

```
┌──────────────────────────────────────────────────────────┐
│            Where Downloads Are Used                      │
└──────────────────────────────────────────────────────────┘

VideoPlayScreen
   ├─ onVideoDownload() callback
   ├─ onAudioDownload() callback
   └─ Passes to VideoBottomView

VideoBottomView
   ├─ Renders download button
   ├─ Shows progress bar
   ├─ Watches PlayerController for state
   └─ Calls handlers on button click

MyDownloadScreen
   ├─ Lists all PlayerController.downloadTasks
   ├─ Loads from SharedPreferences via PlayerController
   ├─ Handles pause/resume/delete actions
   ├─ Handles file playback (OpenFile)
   └─ Listens to PlayerController changes

PlayerController
   ├─ Manages _downloads state
   ├─ Persists to SharedPreferences
   ├─ Integrates with DownloadService
   ├─ Called from download handlers
   └─ Observed by UI widgets (Consumer/watch)

DownloadService
   ├─ Called by PlayerController.startDownload()
   ├─ Performs actual HTTP download
   ├─ Provides progress callbacks
   └─ Returns success/failure to PlayerController

Local File System
   ├─ Receives files from DownloadService
   ├─ Accessed by playback screen
   ├─ Cleaned up by deleteDownload()
   └─ Persists across app restarts

SharedPreferences
   ├─ Stores active_download_tasks JSON
   ├─ Stores downloaded_videos list
   ├─ Loaded on app start
   └─ Updated after each state change

AWSPath (Utilities)
   ├─ Generates CloudFront URLs
   └─ Generates S3 fallback URLs
```

---

## 11. Comparison: Current vs. Ideal

```
┌─────────────────────────────────────────────────────────┐
│              Current Implementation                     │
└─────────────────────────────────────────────────────────┘

        ┌─────────────────────────────────────┐
        │    App Foreground Only              │
        │    (Dio HTTP Client)                │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ Single Active Task          │  │
        │    │ (activeDownloadTask)        │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ No Notifications            │  │
        │    │ No System Integration       │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ Plain File Storage          │  │
        │    │ No Encryption               │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ No Retry Logic              │  │
        │    │ Single Attempt              │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ Basic Error Handling        │  │
        │    │ No Integrity Check          │  │
        │    └────────────────────────────┘  │
        │                                     │
        └─────────────────────────────────────┘


┌─────────────────────────────────────────────────────────┐
│          Ideal Implementation (Phase 1 Goals)           │
└─────────────────────────────────────────────────────────┘

        ┌─────────────────────────────────────┐
        │    Background Support               │
        │    (flutter_downloader)             │
        │    (app can be closed)              │
        │    ┌────────────────────────────┐  │
        │    │ Works when backgrounded    │  │
        │    │ Works when killed          │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ Multiple Concurrent        │  │
        │    │ Downloads                  │  │
        │    │ (task queue)               │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ System Notifications        │  │
        │    │ + Persistent Progress      │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ Encrypted Storage           │  │
        │    │ (FastVideoService pattern) │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ Automatic Retry with       │  │
        │    │ Exponential Backoff         │  │
        │    └────────────────────────────┘  │
        │                                     │
        │    ┌────────────────────────────┐  │
        │    │ File Integrity Verification│  │
        │    │ (SHA-256 hash)             │  │
        │    └────────────────────────────┘  │
        │                                     │
        └─────────────────────────────────────┘
```

---

## 12. Package Dependency Diagram

```
┌────────────────────────────────────────────────────────┐
│          JewTube Download Dependencies                │
└────────────────────────────────────────────────────────┘

pubspec.yaml
     ├─ dio: ^5.8.0+1              ✅ ACTIVE
     │  └─ HTTP client for downloads
     │
     ├─ path_provider: ^2.1.5       ✅ ACTIVE
     │  └─ Get app documents directory
     │
     ├─ shared_preferences: ^2.0.15 ✅ ACTIVE
     │  └─ Persist download tasks
     │
     ├─ open_file: ^3.5.10          ✅ ACTIVE
     │  └─ Open downloaded files
     │
     ├─ permission_handler: ^11.0.0 ✅ ACTIVE
     │  └─ Request storage permissions
     │
     ├─ flutter_downloader: ^1.11.8 ⚠️  INSTALLED BUT NOT USED
     │  └─ Has code but commented out
     │     └─ Used only in courses (course_download_provider.dart)
     │
     ├─ flutter_local_notifications ❌ MISSING (for download notifications)
     │  └─ Needed for system notifications
     │
     ├─ crypto: ^3.0.1              ❌ NOT USED FOR DOWNLOADS
     │  └─ Could be used for file verification
     │
     └─ encrypt: ^5.0.3             ⚠️  INSTALLED BUT UNUSED
        └─ Could encrypt downloaded files
           (FastVideoService in courses uses custom encryption)


Recommended Additions:
┌────────────────────────────────────────────┐
│ Phase 1 (Critical)                         │
├────────────────────────────────────────────┤
│ • flutter_local_notifications              │
│   └─ System download notifications         │
│                                            │
│ • Better error messages                    │
│   └─ User-friendly error dialogs           │
└────────────────────────────────────────────┘

Phase 2 (Important)
├────────────────────────────────────────────┤
│ • Encryption library (already have crypto)│
│   └─ Secure downloaded files               │
│                                            │
│ • Background_fetch or workmanager          │
│   └─ Background task scheduling            │
└────────────────────────────────────────────┘
```

---

## Summary

These diagrams illustrate:
1. **State Flow**: How downloads progress through states
2. **Architecture**: Component relationships and data flow
3. **UI Hierarchy**: Widget composition and structure
4. **Data Paths**: How data flows from user action to file system
5. **Storage**: Where data is persisted
6. **Memory**: How objects are managed in memory
7. **Error Handling**: Exception flows
8. **Integration**: How downloads fit into the app
9. **Comparisons**: Current vs. ideal implementations
10. **Dependencies**: Package relationships

All diagrams use ASCII art for easy reading and maintenance in markdown.
