# Flutter Download Code Reference

## Quick Start Guide

### 1. View Download Status
```dart
final playerController = context.read<PlayerController>();
final videoId = video.id! + "_video";
final task = playerController.getDownload(videoId);

if (task != null) {
  print('Status: ${task.status}');
  print('Progress: ${task.progress}%');
}
```

### 2. Start Download
```dart
final playerController = context.read<PlayerController>();
final video = widget.video;
final channel = widget.channel;

final url = AWSPath.urlFromVideo(video);
final fileName = video.id! + '.mp4';
final id = video.id! + "_video";

playerController.startDownload(
  DownloadType.video,
  id,
  url,
  fileName,
  video,
  channel,
);
```

### 3. Pause Download
```dart
playerController.pauseDownload(videoId);
```

### 4. Resume Download
```dart
playerController.resumeDownload(videoId);
```

### 5. Delete Download
```dart
playerController.deleteDownload(videoId);
```

---

## Class Reference

### PlayerController
**Location**: `/lib/screens/video_player_2/player/player_controller.dart`

#### Properties
```dart
class PlayerController extends ChangeNotifier {
  // Video/playback properties
  Video? video;
  Channel? channel;
  String? videoUrl;
  String? videoTitle;
  String? channelName;
  bool isPlaying = true;
  bool isMinimized = false;
  Duration currentPosition = Duration.zero;
  Duration totalDuration = Duration.zero;
  
  // Download properties
  final Map<String, CDownloadTask> _downloads = {};
  static const int _maxDownloadTasksInMemory = 20;
  CDownloadTask? activeDownloadTask;
  Map<String, int> _lastTotalSize = {};
}
```

#### Key Methods

**loadDownloadTasks()**
- Loads persisted download tasks from SharedPreferences
- Restarts paused tasks as paused (not running)
- Called during app initialization

**saveDownloadTasks()**
- Persists current downloads to SharedPreferences
- JSON serialization of CDownloadTask objects
- Called after every download state change

**startDownload()**
```dart
Future<void> startDownload(
  DownloadType type,           // video or audio
  String id,                   // unique task ID
  String url,                  // download URL
  String fileName,             // save as filename
  Video video,                 // video metadata
  Channel channel,             // channel metadata
  {int resumeFrom = 0}         // for resumable downloads
)
```
- Creates new task or uses existing one
- Sets status to `running`
- Uses DownloadService to fetch file
- Calls onProgress callback for UI updates
- Handles DioException for errors

**pauseDownload()**
```dart
void pauseDownload(String id)
```
- Cancels the CancelToken
- Sets status to `paused`
- Saves download position in `_lastTotalSize`

**resumeDownload()**
```dart
void resumeDownload(String id)
```
- Calls startDownload with resumeFrom parameter
- Uses byte position from pause

**deleteDownload()**
```dart
Future<void> deleteDownload(String id)
```
- Removes file from disk
- Removes from completed downloads list
- Removes from active tasks map
- Notifies listeners

**getDownload()**
```dart
CDownloadTask? getDownload(String id)
```
- Returns task by ID or null
- Used to check download status

**downloadTasks** (getter)
```dart
List<CDownloadTask> get downloadTasks => _downloads.values.toList()
```
- Returns list of all tasks (for Downloads screen)

**isDownloaded()**
```dart
bool isDownloaded(String id)
```
- Checks if video is in completed downloads list
- Used for UI state (delete icon vs download icon)

**convertVideoToAudio()**
```dart
Future<String> convertVideoToAudio(Video video, Channel channel)
```
- Creates audio task marked as `enqueued`
- Calls VideoService.convertVideoToMp3()
- Returns audio URL after conversion
- Sets video.audioURL

---

### CDownloadTask
**Location**: `/lib/screens/video_player_2/player/download_task.dart`

```dart
class CDownloadTask {
  final DownloadType type;              // video or audio
  final String id;                      // video.id + "_video" or "_audio"
  final String url;                     // CloudFront or S3 URL
  final String fileName;                // video.id + ".mp4" or ".mp3"
  final Video video;                    // full video metadata
  final Channel channel;                // full channel metadata
  int progress;                         // 0-100 percentage
  DownloadTaskStatus status;            // current state
  int downloadedBytes;                  // bytes downloaded (for resume)
  CancelToken? cancelToken;             // Dio CancelToken for cancellation
  
  Map<String, dynamic> toJson()         // JSON serialization
  static CDownloadTask fromJson()       // JSON deserialization
}
```

#### Status Enum
```dart
enum DownloadTaskStatus {
  undefined,    // Unknown state
  enqueued,     // Waiting to start (audio conversion)
  running,      // Currently downloading
  complete,     // Successfully finished
  failed,       // Download failed
  canceled,     // User canceled
  paused,       // User paused (resumable)
}
```

#### Type Enum
```dart
enum DownloadType {
  video,        // MP4 file
  audio,        // MP3 file (converted)
}
```

---

### DownloadService
**Location**: `/lib/core/services/download_service.dart`

```dart
class DownloadService {
  final Dio _dio = Dio();

  Future<void> downloadFile({
    required String url,                        // File URL
    required String fileName,                   // Save as name
    required Function(int received, int total) onProgress,  // Progress callback
    required CancelToken cancelToken,           // For pause/cancel
    int resumeFrom = 0,                         // For resume capability
  })
}
```

**How it works**:
1. Gets application documents directory
2. Creates file path: `{documentsDir}/{fileName}`
3. Sets HTTP range header if resuming: `"bytes={resumeFrom}-"`
4. Calls `_dio.download()` with progress callback
5. Deletes file if error occurs

**Key Features**:
- Resume via HTTP range headers
- Progress tracking with callback
- Automatic cleanup on error
- Non-background (foreground only)

---

### DownloadViewModel
**Location**: `/lib/core/viewmodels/download_view_model.dart`

```dart
class DownloadViewModel extends BaseModel {
  List<CDownloadTask>? downloadTaskList = [];

  Future<void> loadDownloadedFilesList() async {
    // Currently unused - commented out flutter_downloader code
  }

  Future<void> removeDownloadedTask(String taskId) async {
    // Currently unused - would use flutter_downloader
  }
}
```

**Status**: ⚠️ DEPRECATED/UNUSED
- Code is commented out for flutter_downloader
- Use PlayerController instead

---

## UI Components

### Video Download Button
**Location**: `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart`

```dart
Widget _buildDownloadButtons(
  BuildContext context,
  ThemeProviderViewModel themeProvider,
  {required Video video,
   required void Function()? onVideoDownload,
   void Function()? onAudioDownload}
)
```

**States Handled**:

1. **Idle State** (nothing downloading)
```dart
if ((somethingNotDownloaded && !somethingRunning) || allDownloaded) {
  return PopupMenuButton<String>(
    onSelected: (value) {
      if (value == 'Video') onVideoDownload?.call();
      else if (value == 'Audio') onAudioDownload?.call();
    },
    itemBuilder: (context) => [
      PopupMenuItem(
        value: 'Video',
        child: Row(
          children: [
            if (isVideoDownloaded)
              Icon(Icons.delete, color: Colors.red)
            else
              Icon(Icons.file_download),
            Text(isVideoDownloaded ? 'Delete Video' : 'Download Video'),
          ],
        ),
      ),
      // Audio option...
    ],
  );
}
```

2. **Enqueued State** (waiting to start)
```dart
else if (activeDownloadTaskStatus == DownloadTaskStatus.enqueued) {
  return OutlinedButton(
    onPressed: activeDownloadTaskType == DownloadType.video 
      ? onVideoDownload 
      : onAudioDownload,
    child: Icon(Icons.compare_arrows, color: Colors.orange),
  );
}
```

3. **Running State**
```dart
else if (activeDownloadTaskStatus == DownloadTaskStatus.running) {
  return OutlinedButton(
    onPressed: activeDownloadTaskType == DownloadType.video 
      ? onVideoDownload 
      : onAudioDownload,
    child: Icon(Icons.pause, color: Colors.red),
  );
}
```

4. **Paused State**
```dart
else if (activeDownloadTaskStatus == DownloadTaskStatus.paused) {
  return OutlinedButton(
    onPressed: activeDownloadTaskType == DownloadType.video 
      ? onVideoDownload 
      : onAudioDownload,
    child: Icon(Icons.play_arrow, color: Colors.green),
  );
}
```

5. **Failed State**
```dart
else if (activeDownloadTaskStatus == DownloadTaskStatus.failed) {
  return Row(
    mainAxisSize: MainAxisSize.min,
    children: [
      Text('Failed', style: TextStyle(color: Colors.red)),
      OutlinedButton(
        onPressed: activeDownloadTaskType == DownloadType.video 
          ? onVideoDownload 
          : onAudioDownload,
        child: Icon(Icons.refresh, color: Colors.green),
      ),
    ],
  );
}
```

### Progress Bar
**Location**: `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart`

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

### Downloads Screen
**Location**: `/lib/screens/library/my_download_screenview.dart`

```dart
class MyDownloadScreen extends StatefulWidget {
  // Lists all downloads
  // Tap to play completed files
  // Swipe-to-delete functionality
  // Shows pause/resume buttons for in-progress downloads
}
```

**Features**:
- FutureBuilder loads tasks from PlayerController
- ListView of MyDownloadItem widgets
- Isolate callback for background updates
- OnFileClick handlers for different media types

```dart
// For video downloads
videoModelService.playDownloadedVideoFromAnyScreen(
  context,
  downloadTask: task,
  video: video,
  channel: channel
);

// For audio downloads
final dir = await getApplicationDocumentsDirectory();
final file = File('${dir.path}/${task.fileName}');
final result = await OpenFile.open(file.path);
```

### Download Item Widget
**Location**: `/lib/screens/library/local_widgets/mydownload_item.dart`

```dart
class MyDownloadItem extends StatelessWidget {
  final CDownloadTask? downloadTask;
  final Function(String?)? onItemClick;              // Tap to play
  final Function(CDownloadTask)? onActionClick;      // Pause/Resume/Delete
  final Function(CDownloadTask)? onDissmisibleAction; // Swipe-to-delete
}
```

**Display Logic**:
```dart
Text(
  downloadTask!.status == DownloadTaskStatus.complete
    ? downloadTask!.fileName!
    : downloadTask!.status == DownloadTaskStatus.failed
      ? 'Download failed'
      : downloadTask!.status == DownloadTaskStatus.paused
        ? 'Download paused'
        : 'Downloading...',
)
```

**Action Buttons**:
- **Running**: Pause button + progress percentage
- **Paused**: Resume button + progress percentage
- **Complete**: Share + play icon + "Done" text
- **Failed**: Retry button

---

## Download Handlers

### Video Download Handler
**Location**: `/lib/screens/video_player_2/player/video_play_screen.dart`

```dart
onVideoDownload(BuildContext context) {
  final video = widget.video;
  final id = video.id! + "_video";
  
  final playerController = context.read<PlayerController>();
  final videoTask = playerController.getDownload(id);
  
  if (videoTask != null) {
    if (videoTask.status == DownloadTaskStatus.running) {
      playerController.pauseDownload(id);
    } else if (videoTask.status == DownloadTaskStatus.paused) {
      playerController.resumeDownload(id);
    } else if (videoTask.status == DownloadTaskStatus.complete) {
      playerController.deleteDownload(id);
    }
  } else {
    final url = AWSPath.urlFromVideo(video);
    final fileName = video.id! + '.mp4';
    playerController.startDownload(
      DownloadType.video,
      id,
      url,
      fileName,
      video,
      widget.channel
    );
  }
}
```

**Flow**:
1. Get video and task ID (`{videoId}_video`)
2. Check if task exists:
   - **If running**: Pause it
   - **If paused**: Resume it
   - **If complete**: Delete it
3. **If no task**: Start new download
   - Get CloudFront URL from AWSPath
   - Create filename: `{videoId}.mp4`
   - Call PlayerController.startDownload()

### Audio Download Handler
**Location**: `/lib/screens/video_player_2/player/video_play_screen.dart`

```dart
onAudioDownload(BuildContext context) async {
  final video = widget.video;
  final id = video.id! + "_audio";
  
  final playerController = context.read<PlayerController>();
  final audioTask = playerController.getDownload(id);
  
  if (audioTask != null) {
    if (audioTask.status == DownloadTaskStatus.running) {
      playerController.pauseDownload(id);
    } else if (audioTask.status == DownloadTaskStatus.paused) {
      playerController.resumeDownload(id);
    } else if (audioTask.status == DownloadTaskStatus.complete) {
      playerController.deleteDownload(id);
    }
  } else {
    // Convert to audio if needed
    if (video.audioURL == null) {
      final audioURL = await playerController.convertVideoToAudio(
        video,
        widget.channel
      );
      video.audioURL = audioURL;
    }
    
    final url = AWSPath.audioUrlFromVideo(video);
    final fileName = video.id! + '.mp3';
    playerController.startDownload(
      DownloadType.audio,
      id,
      url,
      fileName,
      video,
      widget.channel
    );
  }
}
```

**Flow**:
1. Get video and task ID (`{videoId}_audio`)
2. Check if task exists (same as video)
3. **If no task**:
   - Check if video.audioURL is set
   - **If not**: Call convertVideoToAudio() to trigger backend conversion
   - Get audio URL from AWSPath
   - Create filename: `{videoId}.mp3`
   - Call PlayerController.startDownload()

---

## Storage & Persistence

### File Storage
**Path**: Application documents directory
- iOS: `~/Library/Application Support/`
- Android: `/data/data/{packageName}/app_flutter/`

```dart
final dir = await getApplicationDocumentsDirectory();
final filePath = '${dir.path}/$fileName';  // e.g., {videoId}.mp4
```

### SharedPreferences Storage

**Active Tasks**:
```dart
// Key: 'active_download_tasks'
// Value: List<String> of JSON-serialized CDownloadTask
final prefs = await SharedPreferences.getInstance();
final rawList = prefs.getStringList('active_download_tasks') ?? [];

// Load
for (var raw in rawList) {
  final map = jsonDecode(raw) as Map<String, dynamic>;
  final task = CDownloadTask.fromJson(map);
  _downloads[task.id] = task;
}

// Save
final taskList = _downloads.values
  .map((t) => jsonEncode(t.toJson()))
  .toList();
await prefs.setStringList('active_download_tasks', taskList);
```

**Completed Downloads**:
```dart
// Key: 'downloaded_videos'
// Value: List<String> of video IDs (e.g., ["{videoId}_video", "{videoId}_audio"])
final list = Prefs.getStringList('downloaded_videos') ?? [];
list.add(id);
await Prefs.setStringList('downloaded_videos', list);
```

---

## Error Handling

### DioException Handling
```dart
try {
  await downloadService.downloadFile(...);
  _downloads[id]?.status = DownloadTaskStatus.complete;
  await _markAsDownloaded(id);
} on DioException catch (e) {
  if (CancelToken.isCancel(e)) {
    // User paused or resumed (expected cancellation)
    print('Download paused');
  } else {
    // Network error, timeout, etc.
    _downloads[id]?.status = DownloadTaskStatus.failed;
  }
  notifyListeners();
} catch (e) {
  // Other unexpected errors
  print('Download failed: $e');
  _downloads[id]?.status = DownloadTaskStatus.failed;
  notifyListeners();
}
```

### File Operations
```dart
// Delete with error handling
final dir = await getApplicationDocumentsDirectory();
final file = File('${dir.path}/${task.fileName}');
if (await file.exists()) {
  await file.delete();
}

// Load with error handling
try {
  final map = jsonDecode(raw) as Map<String, dynamic>;
  final task = CDownloadTask.fromJson(map);
  _downloads[task.id] = task;
} catch (_) {
  // Skip invalid JSON entries
}
```

---

## Provider Integration

### VideoPlayScreen Widget Integration
```dart
class _VideoPlayScreenState extends State<VideoPlayScreen> {
  // Handlers use context.read<PlayerController>()
  
  onVideoDownload(BuildContext context) {
    final playerController = context.read<PlayerController>();
    // ... rest of implementation
  }
  
  onAudioDownload(BuildContext context) async {
    final playerController = context.read<PlayerController>();
    // ... rest of implementation
  }
}

// Pass to VideoBottomView
VideoBottomView(
  video: widget.video,
  channel: widget.channel,
  onVideoDownload: () => onVideoDownload(context),
  onAudioDownload: () async => await onAudioDownload(context),
  // ... other callbacks
)
```

### MyDownloadScreen Widget Integration
```dart
class _MyDownloadScreenState extends State<MyDownloadScreen> {
  late PlayerController playerController;
  
  @override
  void initState() {
    _loadTasks();
  }
  
  Future<void> _loadTasks() async {
    final controller = Provider.of<PlayerController>(context, listen: false);
    await controller.loadDownloadTasks();
  }
  
  @override
  Widget build(BuildContext context) {
    playerController = Provider.of<PlayerController>(context);
    
    return ListView.builder(
      itemCount: playerController.downloadTasks.length,
      itemBuilder: (context, index) {
        final task = playerController.downloadTasks[index];
        return MyDownloadItem(
          downloadTask: task,
          onItemClick: (_) { /* play */ },
          onActionClick: (t) {
            if (t.status == DownloadTaskStatus.paused) {
              playerController.resumeDownload(t.id);
            } else if (t.status == DownloadTaskStatus.running) {
              playerController.pauseDownload(t.id);
            }
          },
          onDissmisibleAction: (t) {
            playerController.deleteDownload(t.id);
          },
        );
      },
    );
  }
}
```

---

## Memory Management

### Task Cleanup
```dart
// Limit in-memory tasks to 20
static const int _maxDownloadTasksInMemory = 20;

void _cleanupExcessDownloadTasks() {
  if (_downloads.length > _maxDownloadTasksInMemory) {
    final tasksToRemove = _downloads.entries
      .where((entry) => 
        entry.value.status == DownloadTaskStatus.complete ||
        entry.value.status == DownloadTaskStatus.failed
      )
      .map((entry) => entry.key)
      .toList();
    
    final excessCount = _downloads.length - _maxDownloadTasksInMemory;
    for (int i = 0; i < excessCount && i < tasksToRemove.length; i++) {
      final taskId = tasksToRemove[i];
      _downloads.remove(taskId);
      _lastTotalSize.remove(taskId);
    }
  }
}
```

### Video Player Cleanup
```dart
void _performMemoryCleanup() {
  // Don't clear completed downloads - needed for Downloads screen
  // Only clear failed downloads to save memory
  final failedTasks = _downloads.entries
    .where((entry) => entry.value.status == DownloadTaskStatus.failed)
    .map((entry) => entry.key)
    .toList();
  
  for (final taskId in failedTasks) {
    _downloads.remove(taskId);
    _lastTotalSize.remove(taskId);
    if (activeDownloadTask?.id == taskId) {
      activeDownloadTask = null;
    }
  }
}
```

---

## Testing Tips

### Test Download Start
```dart
final playerController = context.read<PlayerController>();
expect(playerController.getDownload(videoId), isNull);

playerController.startDownload(
  DownloadType.video,
  videoId + "_video",
  url,
  videoId + ".mp4",
  video,
  channel,
);

expect(playerController.getDownload(videoId + "_video"), isNotNull);
expect(playerController.getDownload(videoId + "_video")?.status, 
  DownloadTaskStatus.running);
```

### Test Pause/Resume
```dart
playerController.pauseDownload(videoId + "_video");
expect(playerController.getDownload(videoId + "_video")?.status, 
  DownloadTaskStatus.paused);

playerController.resumeDownload(videoId + "_video");
expect(playerController.getDownload(videoId + "_video")?.status, 
  DownloadTaskStatus.running);
```

### Test Progress Tracking
```dart
playerController.startDownload(...);

// Simulate progress updates
await Future.delayed(Duration(seconds: 1));
final task = playerController.getDownload(videoId + "_video");
expect(task?.progress, greaterThan(0));
```

### Test SharedPreferences Persistence
```dart
final prefs = await SharedPreferences.getInstance();
final playerController = PlayerController();

await playerController.loadDownloadTasks();
// Should load previously saved tasks

playerController.startDownload(...);
await playerController.saveDownloadTasks();

// Verify in prefs
final rawList = prefs.getStringList('active_download_tasks');
expect(rawList, isNotEmpty);
```

---

## Common Issues & Solutions

### Issue: Download stops when app is closed
**Cause**: Using Dio client instead of flutter_downloader
**Solution**: Implement background download support using flutter_downloader

### Issue: Download progress not updating
**Cause**: Missing notifyListeners() call
**Solution**: Ensure onProgress callback calls notifyListeners()

### Issue: Cannot resume download
**Cause**: Server doesn't support range requests
**Solution**: Check CloudFront/S3 configuration for range header support

### Issue: Downloaded file not found
**Cause**: Wrong file path or storage permission issue
**Solution**: Verify path with getApplicationDocumentsDirectory() and check permissions

### Issue: Multiple downloads interfere
**Cause**: Only one activeDownloadTask allowed
**Solution**: Refactor to support queue-based multiple downloads

---

## Integration Checklist

When implementing download features:
- [ ] Import PlayerController in widget
- [ ] Call context.read<PlayerController>() for download operations
- [ ] Update UI when download status changes (use Consumer/watch)
- [ ] Handle pause/resume/delete in button callbacks
- [ ] Show progress indicator while downloading
- [ ] Verify file exists before playing downloaded media
- [ ] Handle network errors gracefully
- [ ] Clear memory for completed downloads periodically
- [ ] Test with slow network (simulate in DevTools)
- [ ] Test app background transitions during download
