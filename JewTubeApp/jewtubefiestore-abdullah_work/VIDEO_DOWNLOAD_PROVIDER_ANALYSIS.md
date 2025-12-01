# VideoDownloadProvider Complete Analysis

## Overview

The `VideoDownloadProvider` is a singleton state management class that handles video and audio downloads with background support using Flutter Downloader. It uses a combination of isolates (for cross-process communication) and SharedPreferences for persistent storage.

**File Location**: `/lib/core/viewmodels/video_download_provider.dart`

---

## State Variables & Data Structures

### 1. Download Task Mapping
```dart
Map<String, Map<String, dynamic>> _taskIdToVideoInfo = {};
```
- **Purpose**: Maps Flutter Downloader's `taskId` to video metadata
- **Structure**: `taskId -> {videoId, type, title}`
- **Usage**: Lookup table when receiving progress callbacks from the isolate
- **Lifecycle**: Removed when download completes/fails/cancels

### 2. Downloaded Items Registry
```dart
Map<String, Map<String, dynamic>> _downloadedItems = {};
```
- **Purpose**: Persistent registry of all downloaded videos/audio files
- **Key Format**: `"videoId_video"` or `"videoId_audio"`
- **Value Structure**: 
  ```dart
  {
    'filePath': '/path/to/file.mp4',
    'downloadDate': DateTime,
    'size': 1024,
    'title': 'video title'
  }
  ```
- **Persistence**: Saved to SharedPreferences as JSON with key `'downloadedVideoItems'`
- **Lifecycle**: Persists across app restarts until manually deleted

### 3. Currently Downloading IDs
```dart
List<String> _currentDownloadingIds = [];
```
- **Purpose**: Tracks which videos/audio are actively being downloaded
- **Format**: List of `"videoId_video"` or `"videoId_audio"` strings
- **Lifecycle**: Added on download start, removed on completion/failure/cancellation

### 4. Download Progress Tracking
```dart
Map<String, int> _downloadProgress = {};
```
- **Purpose**: Maps download ID to progress percentage (0-100)
- **Key Format**: `"videoId_type"` (e.g., `"video123_video"`)
- **Updates**: Updated on each progress callback from isolate
- **Lifecycle**: Removed when download completes/fails

### 5. Isolate Port for IPC
```dart
final ReceivePort _port = ReceivePort();
```
- **Purpose**: Receives progress updates from the background download service
- **Communication**: Isolate callback sends `[taskId, status, progress]` tuples
- **Registration**: Registered in NameServer with key `'video_downloader_send_port'`

---

## Progress Tracking Mechanism

### Flow Diagram

```
FlutterDownloader (native) 
    ↓
    ├─→ Progress Update (native callback)
    │
    ↓
downloadCallback() (top-level static function)
    │ (called from native isolate)
    ↓
IsolateNameServer.lookupPortByName('video_downloader_send_port')
    │
    ↓
_port.send([taskId, status, progress])
    │
    ↓
_port.listen() (async callback in provider)
    │
    ├─→ Extract: taskId, status, progress
    ├─→ Lookup: videoInfo from _taskIdToVideoInfo[taskId]
    ├─→ Build: downloadId = "${videoId}_${type}"
    │
    ├─→ IF status == complete:
    │   ├─→ Verify file exists at path
    │   ├─→ Save to _downloadedItems[downloadId]
    │   ├─→ Call _saveDownloadedItems() (persist)
    │   ├─→ Remove from _currentDownloadingIds
    │   ├─→ Remove from _downloadProgress
    │   ├─→ Remove from _taskIdToVideoInfo
    │   └─→ notifyListeners()
    │
    ├─→ ELSE IF status == failed|canceled:
    │   ├─→ Remove from _currentDownloadingIds
    │   ├─→ Remove from _downloadProgress
    │   ├─→ Remove from _taskIdToVideoInfo
    │   └─→ notifyListeners()
    │
    └─→ ELSE (progress update):
        ├─→ _downloadProgress[downloadId] = progress
        └─→ notifyListeners()
```

### Callback Registration

```dart
void _registerCallback() {
  // Register port in NameServer for isolate communication
  IsolateNameServer.removePortNameMapping('video_downloader_send_port');
  IsolateNameServer.registerPortWithName(_port.sendPort, 'video_downloader_send_port');

  // Listen for updates from background service
  _port.listen((dynamic data) async {
    final String taskId = data[0];
    final int status = data[1];
    final int progress = data[2];
    // ... process update
  });

  // Register the static callback with FlutterDownloader
  FlutterDownloader.registerCallback(downloadCallback);
}
```

### Static Callback (Entry Point)
```dart
@pragma('vm:entry-point')
static void downloadCallback(String id, int status, int progress) {
  final SendPort? send = IsolateNameServer.lookupPortByName('video_downloader_send_port');
  send?.send([id, status, progress]);
}
```

---

## Download Completion Detection

### Completion Sequence

1. **FlutterDownloader emits completion status**
   - Status code `3` = `DownloadTaskStatus.complete`

2. **Provider receives callback**
   ```dart
   if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.complete) {
     // Get file path (reconstructed from metadata)
     final file = File(filePath);
     
     // Verify file exists
     if (!await file.exists()) {
       // Error handling - file not found
       return;
     }
     
     // Get file size
     final fileSize = await file.length();
     
     // Save to registry
     _downloadedItems[downloadId] = {
       'filePath': filePath,
       'downloadDate': DateTime.now(),
       'size': fileSize,
       'title': title,
     };
     
     // Persist to storage
     await _saveDownloadedItems();
     
     // Clean up tracking
     _currentDownloadingIds.remove(downloadId);
     _downloadProgress.remove(downloadId);
     _taskIdToVideoInfo.remove(taskId);
     
     // Notify UI
     notifyListeners();
   }
   ```

### Failure Handling
```dart
if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.failed ||
    DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.canceled) {
  _currentDownloadingIds.remove(downloadId);
  _downloadProgress.remove(downloadId);
  _taskIdToVideoInfo.remove(taskId);
  notifyListeners();
}
```

---

## State Persistence

### Saving Downloaded Items

```dart
Future<void> _saveDownloadedItems() async {
  final prefs = await SharedPreferences.getInstance();
  
  // Convert DateTime to ISO8601 strings for JSON serialization
  final Map<String, Map<String, dynamic>> toSave = _downloadedItems.map(
    (key, value) => MapEntry(
      key,
      {
        'filePath': value['filePath'],
        'downloadDate': value['downloadDate'].toIso8601String(),
        'size': value['size'],
        'title': value['title'],
      },
    ),
  );
  
  // Store as JSON string
  prefs.setString('downloadedVideoItems', json.encode(toSave));
}
```

### Loading Downloaded Items

```dart
Future<void> _loadDownloadedItems() async {
  final prefs = await SharedPreferences.getInstance();
  final jsonItems = prefs.getString('downloadedVideoItems') ?? "{}";
  final Map<String, dynamic> decoded = Map<String, dynamic>.from(json.decode(jsonItems));

  _downloadedItems = decoded.map((key, value) => MapEntry(
    key,
    {
      'filePath': value['filePath'],
      'downloadDate': DateTime.parse(value['downloadDate']),
      'size': value['size'] ?? 0,
      'title': value['title'] ?? '',
    },
  ));
  
  notifyListeners();
}
```

**Called in**: Constructor on initialization

---

## Public API Methods

### Status Query Methods

```dart
/// Check if a video file is downloaded
bool isVideoDownloaded(String videoId)
  // Returns: _downloadedItems.containsKey('${videoId}_video')

/// Check if audio file is downloaded
bool isAudioDownloaded(String videoId)
  // Returns: _downloadedItems.containsKey('${videoId}_audio')

/// Check if video is currently downloading
bool isVideoDownloading(String videoId)
  // Returns: _currentDownloadingIds.contains('${videoId}_video')

/// Check if audio is currently downloading
bool isAudioDownloading(String videoId)
  // Returns: _currentDownloadingIds.contains('${videoId}_audio')
```

### Progress Query Methods

```dart
/// Get download progress for video (0-100)
int getVideoProgress(String videoId)
  // Returns: _downloadProgress['${videoId}_video'] ?? 0

/// Get download progress for audio (0-100)
int getAudioProgress(String videoId)
  // Returns: _downloadProgress['${videoId}_audio'] ?? 0
```

### Download Methods

```dart
Future<bool> downloadVideo(
  String videoId,
  String videoUrl,
  String videoTitle
)
  // 1. Check storage permissions
  // 2. Get app documents directory
  // 3. Create file path with sanitized title
  // 4. Delete existing file if present
  // 5. Enqueue with FlutterDownloader
  // 6. Store taskId mapping
  // 7. Add to _currentDownloadingIds
  // 8. Initialize _downloadProgress to 0
  // 9. notifyListeners()
  // Returns: true if task enqueued successfully

Future<bool> downloadAudio(
  String videoId,
  String audioUrl,
  String videoTitle
)
  // Same as downloadVideo but for audio
  // File extension: .mp3
  // Storage key includes: _audio
```

### Deletion Methods

```dart
Future<void> deleteVideo(String videoId)
  // 1. Build downloadId = '${videoId}_video'
  // 2. Get filePath from _downloadedItems
  // 3. Delete physical file
  // 4. Remove from _downloadedItems
  // 5. Call _saveDownloadedItems()
  // 6. notifyListeners()

Future<void> deleteAudio(String videoId)
  // Same as deleteVideo but for audio
```

### Storage Permission Check

```dart
Future<bool> _checkAndRequestStoragePermission()
  // Android 13+: Returns true (app-specific directory)
  // Android 11-12: Requests MANAGE_EXTERNAL_STORAGE
  // Android 10: Requests STORAGE permission
  // iOS: Returns true (no special permissions needed)
```

---

## Getters (Observable State)

```dart
Map<String, Map<String, dynamic>> get downloadedItems => _downloadedItems;
// All downloaded video/audio files with metadata

List<String> get currentDownloadingIds => _currentDownloadingIds;
// List of IDs currently being downloaded

Map<String, int> get downloadProgress => _downloadProgress;
// Map of downloadId -> progress percentage
```

---

## Integration Points with PlayerController

### Current Integration Pattern

The `PlayerController` (in `player_controller.dart`) **does NOT directly use** `VideoDownloadProvider`. Instead:

1. **PlayerController maintains its own download tracking** via `CDownloadTask` objects
2. **PlayerController delegates actual downloads** to `VideoDownloadProvider`:
   ```dart
   final downloadProvider = locator<VideoDownloadProvider>();
   
   if (type == DownloadType.video) {
     success = await downloadProvider.downloadVideo(
       video.id!,
       url,
       video.videoTitle,
     );
   }
   ```

3. **PlayerController handles UI state** via `_downloads` map of `CDownloadTask` objects

### Architectural Separation

```
VideoDownloadProvider (lib/core/viewmodels/)
├─ Handles: Actual download via FlutterDownloader
├─ Tracks: Downloaded files in persistent storage
├─ Notifies: Download completion via notifyListeners()
└─ Data: SharedPreferences persistence

PlayerController (lib/screens/video_player_2/player/)
├─ Handles: Download task state for UI
├─ Tracks: CDownloadTask objects with progress/status
├─ Delegates: Actual downloads to VideoDownloadProvider
├─ Notifies: UI via notifyListeners()
└─ Data: SharedPreferences for task serialization
```

### Why Two Systems?

1. **VideoDownloadProvider**: System-wide download notifications, background service integration, persistent file registry
2. **PlayerController**: UI-specific task management, pause/resume logic, cleanup strategies

---

## Usage Example

### In UI (Video Bottom View)

```dart
// Watch VideoDownloadProvider
final downloadProvider = context.watch<VideoDownloadProvider>();

// Check status
final isVideoDownloaded = downloadProvider.isVideoDownloaded(videoId);
final isVideoDownloading = downloadProvider.isVideoDownloading(videoId);
final videoProgress = downloadProvider.getVideoProgress(videoId);

// Display UI based on state
if (isVideoDownloaded) {
  // Show delete button
} else if (isVideoDownloading) {
  // Show progress: ${videoProgress}%
} else {
  // Show download button
}
```

### Starting a Download

```dart
final downloadProvider = context.read<VideoDownloadProvider>();

// Start download
final success = await downloadProvider.downloadVideo(
  videoId,
  videoUrl,
  videoTitle,
);

if (success) {
  // FlutterDownloader will show notification
  // Progress updates available via provider
} else {
  // Handle permission denied or other error
}
```

### Monitoring Progress

```dart
// In a Consumer or watch pattern
Consumer<VideoDownloadProvider>(
  builder: (context, provider, _) {
    final progress = provider.getVideoProgress(videoId);
    final isDownloading = provider.isVideoDownloading(videoId);
    
    if (isDownloading) {
      return LinearProgressIndicator(value: progress / 100);
    }
    return SizedBox.shrink();
  },
)
```

---

## Key Implementation Details

### File Naming Convention

```dart
String _sanitizeFileName(String fileName)
// Removes: < > : " / \ | ? *
// Replaces spaces with underscores
// Limits to 50 characters

// Final format:
// Videos: "${videoId}_video_${sanitizedTitle}.mp4"
// Audio:  "${videoId}_audio_${sanitizedTitle}.mp3"
```

### Download Path

```dart
final directory = await getApplicationDocumentsDirectory();
// Android: /data/data/com.jewtube/app_flutter/
// iOS: /var/mobile/Containers/Data/Documents/
```

### Timeout Configuration

```dart
timeout: 10800000, // 3 hours in milliseconds
```

### FlutterDownloader Configuration

```dart
FlutterDownloader.enqueue(
  url: videoUrl,
  savedDir: directory.path,
  fileName: fileName,
  showNotification: true,           // System notification
  openFileFromNotification: true,   // Tap opens file
  saveInPublicStorage: false,       // App-specific directory
  requiresStorageNotLow: false,     // Allow low storage
  timeout: 10800000,
)
```

---

## State Transitions

### Download Task State Machine

```
Initial State: Not Downloaded, Not Downloading

When downloadVideo() called:
  Task Enqueued
  └─ _currentDownloadingIds += "videoId_video"
  └─ _downloadProgress["videoId_video"] = 0
  └─ _taskIdToVideoInfo[taskId] = {videoId, type, title}

During Download (progress callback):
  In Progress (0-99%)
  └─ _downloadProgress["videoId_video"] = progress
  └─ notifyListeners()

On Completion (status == 3):
  Complete
  └─ _downloadedItems["videoId_video"] = {filePath, date, size, title}
  └─ _saveDownloadedItems()
  └─ _currentDownloadingIds -= "videoId_video"
  └─ _downloadProgress.remove("videoId_video")
  └─ notifyListeners()

On Failure/Cancel (status == 4 or 5):
  Failed
  └─ _currentDownloadingIds -= "videoId_video"
  └─ _downloadProgress.remove("videoId_video")
  └─ notifyListeners()

On Delete:
  Not Downloaded
  └─ _downloadedItems.remove("videoId_video")
  └─ _saveDownloadedItems()
  └─ notifyListeners()
```

---

## Cleanup & Lifecycle

### Constructor
- Calls `_loadDownloadedItems()` to restore from SharedPreferences
- Calls `_registerCallback()` to set up isolate communication

### Dispose
```dart
@override
void dispose() {
  IsolateNameServer.removePortNameMapping('video_downloader_send_port');
  super.dispose();
}
```
- Called when provider is destroyed (usually app shutdown)
- Removes port mapping from NameServer

### Memory Considerations

- **_taskIdToVideoInfo**: Entries removed when download completes (small memory footprint)
- **_downloadedItems**: Persists permanently (stored in SharedPreferences)
- **_downloadProgress**: Cleared when download completes (temporary)
- **_currentDownloadingIds**: Cleared when download completes (temporary)

---

## Testing Considerations

### What to Verify

1. **Progress tracking**: `getVideoProgress()` increases from 0-100
2. **Completion detection**: File exists verification prevents false positives
3. **State persistence**: `_downloadedItems` survives app restart
4. **Download status**: `isVideoDownloaded()` returns correct value
5. **Isolation**: Progress callbacks don't block main thread

### Mock Points

- `FlutterDownloader.enqueue()`: Return fake taskId
- `IsolateNameServer`: Mock port registration
- `SharedPreferences`: Use testing library
- `File.exists()`: Control via mocks

---

## Common Issues & Solutions

### Issue 1: Progress Updates Not Appearing
- **Cause**: Not watching provider in Consumer/watch pattern
- **Solution**: Use `context.watch<VideoDownloadProvider>()` for reactive updates

### Issue 2: Downloads Disappear After App Restart
- **Cause**: _currentDownloadingIds not persisted (by design)
- **Solution**: Re-sync with PlayerController's persisted task list

### Issue 3: Download Completes But Not Marked
- **Cause**: File verification fails (file not at expected path)
- **Solution**: Check file path construction in completion callback

### Issue 4: Isolate Port Not Found
- **Cause**: _registerCallback() not called before any download
- **Solution**: Called in constructor, happens automatically

---

## Summary

The VideoDownloadProvider implements a robust download management system with:

- **Three-tier state tracking**: Task IDs, Download progress, Completed items
- **Isolate-based progress**: Cross-process communication without blocking UI
- **Persistent storage**: SharedPreferences for downloaded files registry
- **Clean API**: Simple query methods for UI integration
- **Error handling**: File verification, permission checks, failed download cleanup
- **Architecture separation**: Delegates actual downloads to FlutterDownloader, handles metadata locally

The provider serves as the source of truth for downloaded files and can be queried at any time via its public API methods.
