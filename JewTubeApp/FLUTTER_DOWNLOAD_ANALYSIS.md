# Flutter Download Implementation Analysis

## Executive Summary

The JewTube Flutter app has a **dual download architecture**:
1. **Dio-based downloads** for regular videos/audio (foreground downloads)
2. **flutter_downloader** for course content (background downloads with system notifications)

This analysis examines both systems to plan integration of background downloads with system notifications for video/audio content.

---

## 1. Current Download Architecture

### 1.1 Dio-Based Download System (Regular Videos/Audio)

**Location**: `lib/core/services/download_service.dart`
**Usage**: Video and audio downloads in video player

```dart
class DownloadService {
  final Dio _dio = Dio();

  Future<void> downloadFile({
    required String url,
    required String fileName,
    required Function(int received, int total) onProgress,
    required CancelToken cancelToken,
    int resumeFrom = 0,
  }) async {
    final dir = await getApplicationDocumentsDirectory();
    final file = File('${dir.path}/$fileName');

    final Map<String, dynamic> headers = resumeFrom > 0
        ? {"range": "bytes=$resumeFrom-"}
        : {};

    final response = await _dio.download(
      url,
      file.path,
      options: Options(headers: headers, responseType: ResponseType.bytes),
      cancelToken: cancelToken,
      onReceiveProgress: onProgress,
      deleteOnError: true,
    );
  }
}
```

**Characteristics**:
- Foreground-only (blocks app during download)
- Simple resume capability via `Range` headers
- No system notifications
- Progress callback-based tracking
- Used by `PlayerController` for video/audio downloads
- Storage: `getApplicationDocumentsDirectory()` (app-specific)

### 1.2 Flutter Downloader System (Course Content)

**Location**: `lib/core/viewmodels/courses/course_download_provider.dart`
**Usage**: Course video downloads with background support

**Key Features**:
- Uses `flutter_downloader: ^1.11.8` (already in pubspec.yaml)
- Background downloads via Isolates
- System notifications (native Android/iOS)
- Resume capability (paused downloads)
- Callback-based progress tracking through `IsolateNameServer`
- File encryption post-download
- Persistent download task tracking via SharedPreferences

**Architecture**:
```
CourseDownloadProvider (Provider pattern)
    ↓
FlutterDownloader.enqueue()
    ↓
Native downloader (background)
    ↓
DownloadCallback (top-level function with @pragma('vm:entry-point'))
    ↓
IsolateNameServer → ReceivePort → Provider listeners
```

---

## 2. Download Task Management

### 2.1 CDownloadTask Model

**Location**: `lib/screens/video_player_2/player/download_task.dart`

```dart
class CDownloadTask {
  final DownloadType type;      // video, audio
  final String id;              // video_id_video or video_id_audio
  final String url;             // download URL
  final String fileName;        // storage filename
  final Video video;            // metadata
  final Channel channel;        // metadata
  int progress;                 // 0-100%
  DownloadTaskStatus status;    // 8 statuses
  int downloadedBytes;          // for resume
  CancelToken? cancelToken;     // Dio cancellation
}

enum DownloadType { video, audio }

enum DownloadTaskStatus {
  undefined, enqueued, running, complete, failed, canceled, paused
}
```

**Serializable**: JSON methods for persistence via SharedPreferences

### 2.2 PlayerController Download Management

**Location**: `lib/screens/video_player_2/player/player_controller.dart`

**Responsibilities**:
- In-memory download task tracking
- Start/pause/resume/delete downloads
- Progress notification
- Persistence to SharedPreferences
- Download status queries

**Key Methods**:
```dart
startDownload(DownloadType type, String id, String url, String fileName, Video video, Channel channel)
pauseDownload(String id)
resumeDownload(String id)
deleteDownload(String id)
getDownload(String id) → CDownloadTask?
isDownloaded(String id) → bool
```

**Memory Management**:
- Limit: 20 concurrent in-memory tasks
- Auto-cleanup of failed downloads
- Completed downloads preserved for Downloads screen
- Statistics tracking: `getDownloadStats()`

---

## 3. UI Download Button Implementation

### 3.1 Download Button Location

**File**: `lib/screens/video_player_2/local_widgets/video_bottom_view.dart`

**Implementation**: `_buildDownloadButtons()` function

**Features**:
- PopupMenu with Video/Audio options
- Shows different states:
  - Not downloaded: Download button
  - Downloading: Progress with Pause button
  - Paused: Resume button
  - Failed: Retry button
  - Downloaded: Delete button

**States Handled**:
- `enqueued` (orange): Waiting to start
- `running` (red pause): In progress
- `paused` (green play): Resumable
- `complete`: Downloaded
- `failed` (red refresh): Retry
- `canceled`: Refresh to retry

### 3.2 Download Progress Tracking

**UI**: `_buildProgressBar()` function

**Display**: `LinearProgressIndicator` with progress value from `activeDownloadTask?.progress`

---

## 4. Video Play Screen Integration

**Location**: `lib/screens/video_player_2/player/video_play_screen.dart` (lines ~900-950)

**Download Triggers**:
```dart
onVideoDownload: () {
  // Get video URL
  final url = AWSPath.urlFromVideo(widget.video);
  final fileName = '${widget.video.id}_video.mp4';
  final id = '${widget.video.id}_video';
  
  if (isVideoDownloaded) {
    playerController.deleteDownload(id);
  } else if (task?.status == DownloadTaskStatus.running) {
    playerController.pauseDownload(id);
  } else if (task?.status == DownloadTaskStatus.paused) {
    playerController.resumeDownload(id);
  } else {
    playerController.startDownload(
      DownloadType.video, id, url, fileName, widget.video, widget.channel
    );
  }
}

onAudioDownload: () {
  // First convert video to MP3
  final audioUrl = await playerController.convertVideoToAudio(widget.video, widget.channel);
  final fileName = '${widget.video.id}.mp3';
  final id = '${widget.video.id}_audio';
  // Then download
  playerController.startDownload(
    DownloadType.audio, id, audioUrl, fileName, widget.video, widget.channel
  );
}
```

---

## 5. Course Download System (Reference Implementation)

### 5.1 Key Differences

| Aspect | Video Downloads | Course Downloads |
|--------|-----------------|------------------|
| **Downloader** | Dio | flutter_downloader |
| **Execution** | Foreground | Background |
| **System Notif** | None | Yes (native) |
| **Pause/Resume** | Cancel → restart | Native pause/resume |
| **Persistence** | SharedPreferences | SharedPreferences + Native |
| **Encryption** | None | Post-download AES-GCM then fast-enc |
| **Storage** | Documents dir | Documents dir |
| **Progress API** | Callback | IsolateNameServer |

### 5.2 Flutter Downloader Implementation

```dart
final taskId = await FlutterDownloader.enqueue(
  url: videoUrl,
  savedDir: directory.path,
  fileName: fileName,
  showNotification: true,          // Key feature
  openFileFromNotification: false,
  saveInPublicStorage: false,      // App-specific
  requiresStorageNotLow: false,
  timeout: 10800000,               // 3 hours
);

// Callback registration (top-level function)
@pragma('vm:entry-point')
static void downloadCallback(String id, int status, int progress) {
  final SendPort? send = IsolateNameServer.lookupPortByName('downloader_send_port1');
  send?.send([id, status, progress]);
}

// Listen to updates via IsolateNameServer
_port.listen((dynamic data) async {
  final String taskId = data[0];
  final int status = data[1];
  final int progress = data[2];
  // Handle status updates
});
```

---

## 6. Current Pubspec Dependencies

```yaml
dependencies:
  flutter_downloader: ^1.11.8    # Already included!
  dio: ^5.8.0+1                 # For current video/audio
  path_provider: ^2.1.5
  permission_handler: ^11.0.0
  shared_preferences: ^2.0.15
```

---

## 7. Storage Locations

### 7.1 Current Storage

**Path**: `getApplicationDocumentsDirectory()` (app-specific)

**Why**: 
- Doesn't require external storage permission on Android 11+
- Auto-cleaned when app is uninstalled
- iOS: `Documents` directory
- Android: `/data/data/com.example.app/files`

**Files**:
- Videos: `{videoId}_video.mp4`
- Audio: `{videoId}.mp3`
- Tasks: SharedPreferences key `active_download_tasks`
- Downloaded list: SharedPreferences key `downloaded_videos`

---

## 8. Permission Handling

### 8.1 Android Permissions

Checked in `CourseDownloadProvider._checkAndRequestStoragePermission()`:
- Android 13+ (API 33): No permission needed for app-specific dirs
- Android 11-12: `MANAGE_EXTERNAL_STORAGE`
- Android 10 and below: `STORAGE` permission

### 8.2 iOS Permissions

No special permissions needed for app documents directory.

---

## 9. What Needs to Change for Background Downloads

### 9.1 Architecture Changes

**Current State**:
```
VideoPlayScreen
  ↓
PlayerController (Dio-based, foreground only)
  ↓
DownloadService (single blocking download)
```

**Target State**:
```
VideoPlayScreen
  ↓
PlayerController (orchestrator)
  ↓
┌─────────────────────────────────┐
│   DownloadManager (new)         │
├─────────────────────────────────┤
│ FlutterDownloader (background)  │
│ + Notification Integration      │
│ + IsolateNameServer callbacks   │
│ + SharedPreferences persistence │
└─────────────────────────────────┘
```

### 9.2 Implementation Plan

**Phase 1: Core Integration**
1. Create `VideoDownloadProvider` (similar to `CourseDownloadProvider`)
2. Migrate `PlayerController.startDownload()` to use flutter_downloader
3. Register download callback with `@pragma('vm:entry-point')`
4. Set up IsolateNameServer communication

**Phase 2: Notification System**
1. Configure system notifications via flutter_downloader
2. Add custom notification for download progress
3. Handle notification actions (pause/resume/cancel)

**Phase 3: UI Updates**
1. Update download button logic
2. Ensure progress tracking still works
3. Test pause/resume/cancel flows

**Phase 4: Testing & Polish**
1. Test background downloads with screen off
2. Test resumable downloads
3. Verify notification behavior
4. Test app lifecycle (kill/restart)

### 9.3 Key Considerations

1. **Isolate Communication**: Must use `IsolateNameServer` for background callbacks
2. **Notification Config**: flutter_downloader handles native notifications automatically
3. **Task Persistence**: Continue using SharedPreferences for task metadata
4. **Resume Support**: flutter_downloader has native resume (better than Dio)
5. **Memory Management**: Background downloads don't affect app memory (major improvement)
6. **Video Conversion**: Audio conversion logic needs to trigger background download after URL is obtained

---

## 10. Files to Modify

### 10.1 New Files to Create
- `lib/core/viewmodels/video_download_provider.dart` (similar to CourseDownloadProvider)
- `lib/core/services/download_manager.dart` (orchestration)
- `lib/core/enum/download_notification_action.dart` (notification actions)

### 10.2 Files to Modify
- `lib/screens/video_player_2/player/player_controller.dart` (integrate with new provider)
- `lib/screens/video_player_2/player/video_play_screen.dart` (update callbacks)
- `lib/screens/video_player_2/local_widgets/video_bottom_view.dart` (if needed for new features)

### 10.3 Files to Remove/Deprecate
- `lib/core/services/download_service.dart` (replace with flutter_downloader)

---

## 11. Notification Features

### 11.1 Features Provided by flutter_downloader

**Automatic**:
- Progress notification
- Completion notification
- Failure notification
- Download speed display
- ETA calculation

**Configuration**:
```dart
await FlutterDownloader.enqueue(
  showNotification: true,         // Enable notifications
  openFileFromNotification: false, // Don't open on tap
  clickToResume: true,            // Allow pause/resume from notification
);
```

### 11.2 Custom Notification Enhancement

Could add:
- Thumbnail in notification
- Custom action buttons (pause/resume/cancel)
- Download success sound
- Grouped notifications for multiple downloads

---

## 12. Comparison: Courses vs Videos

### Why Courses Work Well

1. **Already uses flutter_downloader**: Proven in production
2. **Background-capable**: Handles app kill/restart
3. **System integration**: Native notifications
4. **File encryption**: Post-download processing
5. **Persistence**: SharedPreferences + native tracking

### Why Videos Need Migration

1. **Dio is foreground-only**: Blocks app during large downloads
2. **No system notifications**: Users don't know download status
3. **No graceful pause**: Only hard cancel
4. **Memory intensive**: Keeps full download in app memory
5. **Limited resume**: Manual byte offset tracking needed

---

## 13. Testing Checklist

- [ ] Download starts in background
- [ ] Progress updates shown in UI
- [ ] Pause/resume works from UI
- [ ] Pause/resume works from notification
- [ ] Cancel removes file
- [ ] App can be killed/restarted during download
- [ ] Download resumes on app restart
- [ ] Notification shows correct progress
- [ ] Audio conversion still works
- [ ] Multiple simultaneous downloads
- [ ] Storage permission handling
- [ ] Low-memory device handling

---

## 14. Risk Assessment

### Low Risk
- flutter_downloader already in pubspec
- CourseDownloadProvider is working reference
- File storage locations unchanged
- SharedPreferences API unchanged

### Medium Risk
- IsolateNameServer communication (must handle edge cases)
- App lifecycle during downloads (testing required)
- Notification customization (platform-specific)

### High Risk
- Breaking existing download state (must migration path)
- Audio conversion timing (ensure URL before download starts)
- Multi-file download coordination

---

## 15. Estimated Implementation Time

| Phase | Task | Hours |
|-------|------|-------|
| 1 | Create VideoDownloadProvider | 4-6 |
| 1 | Integrate with PlayerController | 3-4 |
| 1 | Test basic download flow | 2-3 |
| 2 | Notification configuration | 2-3 |
| 2 | Custom notification actions | 3-4 |
| 3 | UI integration & testing | 4-5 |
| 4 | Full testing & bug fixes | 4-6 |
| **Total** | | **22-31 hours** |

---

## 16. Files to Review for Implementation

### Essential
1. `lib/core/viewmodels/courses/course_download_provider.dart` - Reference implementation
2. `lib/screens/video_player_2/player/download_task.dart` - Task model
3. `lib/screens/video_player_2/player/player_controller.dart` - Current controller

### Related
1. `lib/screens/video_player_2/player/video_play_screen.dart` - Integration point
2. `lib/screens/video_player_2/local_widgets/video_bottom_view.dart` - UI
3. `lib/utils/locator.dart` - Dependency injection

---

## Conclusion

The project is well-positioned for this migration:

✅ **Advantages**:
- flutter_downloader already integrated for courses
- Proven in production
- No new dependencies needed
- Clear reference implementation
- Existing download UI patterns can be reused

⚠️ **Challenges**:
- IsolateNameServer callback setup (must be careful)
- App lifecycle management
- Testing background behavior

**Recommendation**: Proceed with implementation using CourseDownloadProvider as template, prioritizing careful testing of app lifecycle scenarios.
