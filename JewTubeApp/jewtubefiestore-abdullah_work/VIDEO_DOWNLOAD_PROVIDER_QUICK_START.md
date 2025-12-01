# VideoDownloadProvider Quick Start Guide

## Dependency Injection

The provider is already registered as a singleton in `locator.dart`:

```dart
locator.registerLazySingleton(() => VideoDownloadProvider());
```

## Getting the Provider

### Option 1: Using read() (One-time)
```dart
final provider = context.read<VideoDownloadProvider>();
```

### Option 2: Using watch() (Reactive - Recommended for UI)
```dart
final provider = context.watch<VideoDownloadProvider>();
```

### Option 3: Using Provider Consumer
```dart
Consumer<VideoDownloadProvider>(
  builder: (context, provider, _) {
    // Rebuilds when provider notifies
    return Text('Downloaded: ${provider.downloadedItems.length}');
  },
)
```

### Option 4: Direct access via locator
```dart
final provider = locator<VideoDownloadProvider>();
```

---

## Common UI Patterns

### Pattern 1: Show Download/Delete Button

```dart
final provider = context.watch<VideoDownloadProvider>();
final isDownloaded = provider.isVideoDownloaded(videoId);

if (isDownloaded) {
  ElevatedButton(
    onPressed: () => provider.deleteVideo(videoId),
    child: Text('Delete Video'),
  );
} else {
  ElevatedButton(
    onPressed: () => startDownload(),
    child: Text('Download Video'),
  );
}
```

### Pattern 2: Show Progress Bar

```dart
final provider = context.watch<VideoDownloadProvider>();
final progress = provider.getVideoProgress(videoId);
final isDownloading = provider.isVideoDownloading(videoId);

if (isDownloading) {
  LinearProgressIndicator(value: progress / 100)
} else {
  SizedBox.shrink()
}
```

### Pattern 3: Start Download with Error Handling

```dart
Future<void> downloadVideo(String videoId, String url, String title) async {
  final provider = context.read<VideoDownloadProvider>();
  
  try {
    final success = await provider.downloadVideo(videoId, url, title);
    
    if (success) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Download started'))
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Permission denied or download failed'))
      );
    }
  } catch (e) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('Error: $e'))
    );
  }
}
```

### Pattern 4: Show Downloaded Files List

```dart
final provider = context.watch<VideoDownloadProvider>();

ListView.builder(
  itemCount: provider.downloadedItems.length,
  itemBuilder: (context, index) {
    final entry = provider.downloadedItems.entries.elementAt(index);
    final key = entry.key;
    final data = entry.value;
    
    return ListTile(
      title: Text(data['title']),
      subtitle: Text(
        'Downloaded: ${data['downloadDate']} - '
        'Size: ${(data['size'] as int) / 1024 / 1024}MB'
      ),
      trailing: IconButton(
        icon: Icon(Icons.delete),
        onPressed: () {
          final videoId = key.split('_').first;
          final type = key.split('_').last;
          
          if (type == 'video') {
            provider.deleteVideo(videoId);
          } else {
            provider.deleteAudio(videoId);
          }
        },
      ),
    );
  },
)
```

### Pattern 5: Download Status Widget

```dart
class DownloadStatusWidget extends StatelessWidget {
  final String videoId;
  
  const DownloadStatusWidget({required this.videoId});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<VideoDownloadProvider>();
    
    final isDownloaded = provider.isVideoDownloaded(videoId);
    final isDownloading = provider.isVideoDownloading(videoId);
    final progress = provider.getVideoProgress(videoId);

    if (isDownloaded) {
      return Chip(label: Text('Downloaded'), backgroundColor: Colors.green);
    } else if (isDownloading) {
      return Chip(
        label: Text('$progress%'),
        backgroundColor: Colors.orange,
      );
    } else {
      return Chip(label: Text('Not Downloaded'));
    }
  }
}
```

---

## State Query API

### Check Download Status

```dart
// Check if video file is downloaded
bool isDownloaded = provider.isVideoDownloaded(videoId);

// Check if audio file is downloaded
bool isDownloaded = provider.isAudioDownloaded(videoId);

// Check if currently downloading
bool isDownloading = provider.isVideoDownloading(videoId);
bool isDownloading = provider.isAudioDownloading(videoId);
```

### Get Progress

```dart
// Get progress percentage (0-100)
int progress = provider.getVideoProgress(videoId);

// Get progress for audio
int progress = provider.getAudioProgress(videoId);
```

### Access Raw Data

```dart
// Get all downloaded items
Map<String, Map<String, dynamic>> items = provider.downloadedItems;

// Get currently downloading IDs
List<String> downloadingIds = provider.currentDownloadingIds;

// Get progress map
Map<String, int> progressMap = provider.downloadProgress;

// Iterate through downloads
for (var entry in provider.downloadedItems.entries) {
  final key = entry.key;      // "videoId_video" or "videoId_audio"
  final data = entry.value;   // {filePath, downloadDate, size, title}
  
  print('Video: $key');
  print('Path: ${data['filePath']}');
  print('Date: ${data['downloadDate']}');
  print('Size: ${data['size']} bytes');
  print('Title: ${data['title']}');
}
```

---

## Download Operations

### Start Video Download

```dart
final provider = context.read<VideoDownloadProvider>();

final success = await provider.downloadVideo(
  videoId,      // string: unique video ID
  videoUrl,     // string: AWS S3 or CloudFront URL
  videoTitle,   // string: used for filename sanitization
);

if (success) {
  // Download enqueued, FlutterDownloader will show notification
} else {
  // Permission denied or other error
}
```

### Start Audio Download

```dart
final success = await provider.downloadAudio(
  videoId,
  audioUrl,
  videoTitle,
);
```

### Delete Downloaded Video

```dart
await provider.deleteVideo(videoId);
// Deletes file and removes from _downloadedItems
// Persists change to SharedPreferences
```

### Delete Downloaded Audio

```dart
await provider.deleteAudio(videoId);
```

---

## Understanding Key Naming Convention

All keys in the provider use the pattern: `"videoId_type"`

```dart
// Examples:
"video123_video"   // Video file for video 123
"video123_audio"   // Audio file for video 123
"abc456_video"     // Video file for video abc456
"abc456_audio"     // Audio file for video abc456
```

So when building a key:
```dart
String getVideoKey(String videoId) => "${videoId}_video";
String getAudioKey(String videoId) => "${videoId}_audio";
```

---

## Data Structure Reference

### Downloaded Item Structure
```dart
_downloadedItems["videoId_video"] = {
  'filePath': '/data/data/com.jewtube/app_flutter/video123_video_title.mp4',
  'downloadDate': DateTime(2024, 11, 7, 15, 30, 0),
  'size': 1024000,  // bytes
  'title': 'My Video Title'
}
```

### Accessing Downloaded Item Data
```dart
final item = provider.downloadedItems["videoId_video"];
final path = item['filePath'] as String;
final date = item['downloadDate'] as DateTime;
final size = item['size'] as int;
final title = item['title'] as String;

// Format size for display
final sizeMB = (size / 1024 / 1024).toStringAsFixed(2);
print('Size: ${sizeMB}MB');

// Format date
final dateStr = DateFormat('yyyy-MM-dd HH:mm').format(date);
print('Downloaded: $dateStr');
```

---

## Integration with PlayerController

The `PlayerController` uses VideoDownloadProvider for actual downloads:

```dart
// In PlayerController.startDownload()
final downloadProvider = locator<VideoDownloadProvider>();

if (type == DownloadType.video) {
  success = await downloadProvider.downloadVideo(
    video.id!,
    url,
    video.videoTitle,
  );
}
```

**UI watches both providers**:
- `VideoDownloadProvider`: For persistent download state
- `PlayerController`: For UI-specific download task state

---

## Progress Tracking Details

### How Progress Works

1. **FlutterDownloader** sends progress updates (0-100) via native callback
2. **downloadCallback()** receives update and sends through isolate port
3. **_port.listen()** updates `_downloadProgress[downloadId]`
4. **notifyListeners()** triggers UI rebuild
5. **getVideoProgress()** returns current percentage

### Progress Lifecycle

```dart
final progress = provider.getVideoProgress(videoId);

// Before download: returns 0
// During download: returns 1-99
// After completion: returns 0 (removed from map)
// After deletion: returns 0 (removed from map)
```

---

## Common Gotchas

### ❌ Gotcha 1: Accessing progress after download
```dart
// WRONG: Progress is removed when download completes!
await downloadVideo(...);
final progress = provider.getVideoProgress(videoId); // Returns 0

// RIGHT: Check isDownloaded() instead
bool isDownloaded = provider.isVideoDownloaded(videoId);
```

### ❌ Gotcha 2: Not watching provider in UI
```dart
// WRONG: Won't rebuild when download completes
final provider = context.read<VideoDownloadProvider>();

// RIGHT: Use watch for reactive updates
final provider = context.watch<VideoDownloadProvider>();
```

### ❌ Gotcha 3: Wrong key format
```dart
// WRONG: Missing underscore
provider.isVideoDownloaded("video123-video");

// RIGHT: Use underscore separator
provider.isVideoDownloaded("video123");
// (provider adds the "_video" suffix internally)
```

### ❌ Gotcha 4: Concurrent downloads
```dart
// The provider works fine with multiple concurrent downloads
// Each has its own key in the maps
// Progress updates are handled independently

// Video download
await provider.downloadVideo("video1", url1, title1);

// Audio download (different ID)
await provider.downloadAudio("video1", audioUrl, title1);

// Both tracked separately
provider.getVideoProgress("video1");  // Video progress
provider.getAudioProgress("video1");  // Audio progress
```

---

## Memory & Performance

### When Data is Cleared

```dart
// Cleared after download completes:
_downloadProgress["videoId_video"]      // ✓ Cleared
_currentDownloadingIds "videoId_video"  // ✓ Cleared
_taskIdToVideoInfo[taskId]              // ✓ Cleared

// Persists permanently (survives restart):
_downloadedItems["videoId_video"]       // ✗ Not cleared
```

### File Storage Location

```dart
// Android: /data/data/com.jewtube/app_flutter/
// iOS:     /var/mobile/Containers/Data/Documents/

// File naming:
// videoId_video_sanitizedTitle.mp4
// videoId_audio_sanitizedTitle.mp3

// Maximum title length: 50 characters
// Invalid characters: < > : " / \ | ? *
```

---

## Debugging

### Print All Downloaded Items
```dart
final provider = context.read<VideoDownloadProvider>();

for (var entry in provider.downloadedItems.entries) {
  print('Key: ${entry.key}');
  print('Data: ${entry.value}');
}
```

### Check Current Downloads
```dart
print('Currently downloading: ${provider.currentDownloadingIds}');
print('Progress map: ${provider.downloadProgress}');
```

### Monitor Progress Changes
```dart
Consumer<VideoDownloadProvider>(
  builder: (context, provider, _) {
    debugPrint('Progress update: ${provider.downloadProgress}');
    return Container();
  },
)
```

---

## Best Practices

1. **Always use `context.watch()`** for UI that depends on download state
2. **Use `context.read()`** for one-time operations (start download)
3. **Verify permissions** - provider returns `false` if permission denied
4. **Handle errors** - wrap downloads in try-catch for unexpected issues
5. **Don't directly access internal maps** - use the public query methods
6. **Remember video ID format** - keys are built automatically by provider
7. **Check isDownloaded() not progress** - progress is cleared after completion
8. **Use downloaded items for file access** - don't reconstruct file paths
