# Flutter Download Implementation Guide

Based on Laravel Web Panel Analysis

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [API Integration](#api-integration)
3. [UI/UX Components](#uiux-components)
4. [Implementation Code Examples](#implementation-code-examples)
5. [File Storage](#file-storage)
6. [Error Handling](#error-handling)
7. [State Management](#state-management)

---

## Architecture Overview

### Download Workflow

```
Video Player Screen
    ↓
Download Button (visible only if authenticated)
    ↓
Download Modal/BottomSheet
    ├─→ MP4 Download        ├─→ MP3 Download
    │   Direct URL          │   POST request
    │   Stream to file       │   Wait for processing
    │                        │   Stream to file
    ↓                        ↓
File Saved to Documents   File Saved to Documents
Show Success Toast        Show Success Toast
```

### State Flow

```
User Taps Download
    ↓
Check Authentication
    ├─ NOT AUTH: Show Login Screen
    └─ AUTH: Show Download Options Modal
    ↓
User Selects Format (MP4 or MP3)
    ↓
[MP4]                          [MP3]
Download from URL              Request Backend
No waiting                      Show "Processing..."
Direct to file                  Wait for response
                                Download from URL
                                Save to file
    ↓
Mark as Downloaded
Show File Location
Enable "Open" button
```

---

## API Integration

### Backend Endpoints

#### 1. Video Download (Direct URL)

**What**: Get video URL from model
**How**: Fetch video object from existing endpoint

```
GET /api/v1/videos/{id}
Response includes: video_url (CloudFront URL)
```

#### 2. Audio Download (With Processing)

**What**: Convert video to MP3 audio
**How**: New endpoint (or existing)

```
POST /video/{videoId}/download-audio
Headers:
  X-CSRF-TOKEN: {token}
  Content-Type: application/json

Response:
{
  "success": true,
  "audioUrl": "https://dpaskz9rj5m2w.cloudfront.net/...",
  "cached": true|false
}
```

### API Service Wrapper

```dart
class DownloadService {
  final ApiService apiService;
  
  DownloadService(this.apiService);

  // Get direct video URL
  Future<String> getVideoUrl(String videoId) async {
    try {
      final response = await apiService.getRequest('/v1/videos/$videoId');
      return response['data']['video_url'] ?? '';
    } catch (e) {
      throw Exception('Failed to get video URL: $e');
    }
  }

  // Request audio conversion
  Future<Map<String, dynamic>> requestAudioDownload(String videoId) async {
    try {
      final response = await apiService.postRequest(
        '/video/$videoId/download-audio',
        body: {},
      );
      
      if (response['success'] == true) {
        return {
          'audioUrl': response['audioUrl'],
          'cached': response['cached'] ?? false,
        };
      } else {
        throw Exception(response['message'] ?? 'Unknown error');
      }
    } catch (e) {
      throw Exception('Failed to request audio download: $e');
    }
  }
}
```

---

## UI/UX Components

### 1. Download Button

**Location**: Video Player overlay (bottom right or action bar)

```dart
class VideoPlayerScreen extends StatefulWidget {
  final String videoId;
  final String videoTitle;

  const VideoPlayerScreen({
    required this.videoId,
    required this.videoTitle,
  });

  @override
  State<VideoPlayerScreen> createState() => _VideoPlayerScreenState();
}

class _VideoPlayerScreenState extends State<VideoPlayerScreen> {
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Stack(
        children: [
          // Video player
          BetterPlayer(
            // ... player configuration
          ),
          
          // Download button overlay
          Positioned(
            bottom: 16,
            right: 16,
            child: Consumer<AuthProvider>(
              builder: (context, auth, _) {
                if (!auth.isAuthenticated) {
                  return FloatingActionButton(
                    onPressed: () {
                      Navigator.of(context).pushNamed('/login');
                    },
                    tooltip: 'Sign In to Download',
                    child: const Icon(Icons.sign_language),
                  );
                }
                
                return FloatingActionButton(
                  onPressed: _showDownloadModal,
                  tooltip: 'Download Video',
                  child: const Icon(Icons.download),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  void _showDownloadModal() {
    showModalBottomSheet(
      context: context,
      builder: (context) => DownloadModal(
        videoId: widget.videoId,
        videoTitle: widget.videoTitle,
        onDownloadVideo: _downloadVideo,
        onDownloadAudio: _downloadAudio,
      ),
    );
  }

  Future<void> _downloadVideo() async {
    // Implementation below
  }

  Future<void> _downloadAudio() async {
    // Implementation below
  }
}
```

### 2. Download Modal/BottomSheet

```dart
class DownloadModal extends StatelessWidget {
  final String videoId;
  final String videoTitle;
  final VoidCallback onDownloadVideo;
  final VoidCallback onDownloadAudio;

  const DownloadModal({
    required this.videoId,
    required this.videoTitle,
    required this.onDownloadVideo,
    required this.onDownloadAudio,
  });

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text(
              'Download Video',
              style: TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 24),
            
            // MP4 Download Option
            ListTile(
              leading: const Icon(Icons.videocam, color: Colors.blue),
              title: const Text('Video (MP4)'),
              subtitle: const Text('Download full video with audio'),
              onTap: () {
                Navigator.pop(context);
                onDownloadVideo();
              },
            ),
            
            const Divider(),
            
            // MP3 Download Option
            ListTile(
              leading: const Icon(Icons.music_note, color: Colors.green),
              title: const Text('Audio Only (MP3)'),
              subtitle: const Text('Extract and download audio only'),
              onTap: () {
                Navigator.pop(context);
                onDownloadAudio();
              },
            ),
            
            const SizedBox(height: 16),
            
            // Cancel Button
            ElevatedButton(
              onPressed: () => Navigator.pop(context),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.grey[300],
              ),
              child: const Text('Cancel'),
            ),
          ],
        ),
      ),
    );
  }
}
```

### 3. Download Progress Dialog

```dart
class DownloadProgressDialog extends StatefulWidget {
  final String message;
  final ValueNotifier<double> progress;
  final VoidCallback onCancel;

  const DownloadProgressDialog({
    required this.message,
    required this.progress,
    required this.onCancel,
  });

  @override
  State<DownloadProgressDialog> createState() => _DownloadProgressDialogState();
}

class _DownloadProgressDialogState extends State<DownloadProgressDialog> {
  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Downloading...'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(widget.message),
          const SizedBox(height: 20),
          ValueListenableBuilder<double>(
            valueListenable: widget.progress,
            builder: (context, progress, _) {
              return Column(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: LinearProgressIndicator(
                      value: progress,
                      minHeight: 8,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text('${(progress * 100).toStringAsFixed(1)}%'),
                ],
              );
            },
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: widget.onCancel,
          child: const Text('Cancel'),
        ),
      ],
    );
  }
}
```

---

## Implementation Code Examples

### 1. Video Download (Direct URL)

```dart
Future<void> _downloadVideo() async {
  try {
    // Show loading dialog
    _showLoadingDialog('Starting video download...');

    // Get video URL
    final downloadService = DownloadService(apiService);
    final videoUrl = await downloadService.getVideoUrl(widget.videoId);

    if (!mounted) return;
    Navigator.pop(context); // Close loading dialog

    // Download file using flutter_downloader or dio
    final filePath = await _downloadFile(
      videoUrl,
      '${widget.videoTitle}.mp4',
    );

    // Show success
    if (!mounted) return;
    _showSuccessSnackbar(
      'Video downloaded successfully',
      filePath,
    );
  } catch (e) {
    if (!mounted) return;
    Navigator.pop(context); // Close loading dialog
    _showErrorSnackbar('Failed to download video: $e');
  }
}

Future<String> _downloadFile(String url, String filename) async {
  try {
    // Using flutter_downloader
    final taskId = await FlutterDownloader.enqueueRequest(
      url: url,
      headers: {}, // No special headers needed for CloudFront
      savedDir: (await _getDownloadDir()).path,
      fileName: filename,
      showNotification: true,
      openFileFromNotification: false,
    );

    if (taskId == null) {
      throw Exception('Failed to start download');
    }

    // Wait for download to complete
    return await _waitForDownloadComplete(taskId);
  } catch (e) {
    // Alternative: Using dio
    return await _downloadFileWithDio(url, filename);
  }
}

Future<String> _downloadFileWithDio(String url, String filename) async {
  try {
    final dir = await _getDownloadDir();
    final filePath = '${dir.path}/$filename';

    final dio = Dio();
    final progress = ValueNotifier<double>(0);

    await dio.download(
      url,
      filePath,
      onReceiveProgress: (received, total) {
        if (total != -1) {
          progress.value = received / total;
        }
      },
    );

    return filePath;
  } catch (e) {
    throw Exception('Dio download failed: $e');
  }
}
```

### 2. Audio Download (With Backend Processing)

```dart
Future<void> _downloadAudio() async {
  try {
    // Show "Processing..." dialog
    final progressNotifier = ValueNotifier<double>(0.0);
    final messageNotifier = ValueNotifier<String>('Preparing audio...');

    if (!mounted) return;
    _showProcessingDialog(messageNotifier, progressNotifier);

    // Request audio conversion from backend
    final downloadService = DownloadService(apiService);
    messageNotifier.value = 'Converting video to audio...';

    final audioResponse = await downloadService.requestAudioDownload(
      widget.videoId,
    );

    final audioUrl = audioResponse['audioUrl'] as String;
    final isCached = audioResponse['cached'] as bool;

    messageNotifier.value = isCached ? 'Downloading...' : 'Downloading audio...';

    // Download the audio file
    final filePath = await _downloadFile(
      audioUrl,
      '${widget.videoTitle}.mp3',
    );

    if (!mounted) return;
    Navigator.pop(context); // Close processing dialog

    // Show success
    _showSuccessSnackbar(
      'Audio downloaded successfully\n${isCached ? '(from cache)' : '(newly converted)'}',
      filePath,
    );
  } catch (e) {
    if (!mounted) return;
    Navigator.pop(context); // Close processing dialog
    _showErrorSnackbar('Failed to download audio: $e');
  }
}

void _showProcessingDialog(
  ValueNotifier<String> message,
  ValueNotifier<double> progress,
) {
  showDialog(
    context: context,
    barrierDismissible: false,
    builder: (context) => AlertDialog(
      title: const Text('Processing...'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ValueListenableBuilder<String>(
            valueListenable: message,
            builder: (context, msg, _) => Text(msg),
          ),
          const SizedBox(height: 20),
          ValueListenableBuilder<double>(
            valueListenable: progress,
            builder: (context, progressValue, _) => Column(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: LinearProgressIndicator(
                    value: progressValue,
                    minHeight: 8,
                  ),
                ),
                const SizedBox(height: 8),
                if (progressValue > 0)
                  Text('${(progressValue * 100).toStringAsFixed(1)}%'),
                if (progressValue == 0)
                  const SizedBox(
                    height: 20,
                    width: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}
```

### 3. File Storage Helper

```dart
class FileStorageHelper {
  // Get download directory
  static Future<Directory> getDownloadDir() async {
    if (Platform.isAndroid) {
      // Android: /storage/emulated/0/Download
      return Directory('/storage/emulated/0/Download');
    } else if (Platform.isIOS) {
      // iOS: Documents directory
      return await getApplicationDocumentsDirectory();
    } else {
      throw UnsupportedError('Unsupported platform');
    }
  }

  // Get app documents directory for internal storage
  static Future<Directory> getAppDocumentsDir() async {
    return await getApplicationDocumentsDirectory();
  }

  // Check if file exists
  static Future<bool> fileExists(String filePath) async {
    return await File(filePath).exists();
  }

  // Get file size
  static Future<String> getFileSize(String filePath) async {
    final file = File(filePath);
    final bytes = await file.length();
    return _formatBytes(bytes);
  }

  // Format bytes to human-readable format
  static String _formatBytes(int bytes) {
    if (bytes <= 0) return '0 B';
    const suffixes = ['B', 'KB', 'MB', 'GB'];
    var i = (log(bytes) / log(1024)).floor();
    return '${(bytes / pow(1024, i)).toStringAsFixed(2)} ${suffixes[i]}';
  }

  // Open downloaded file
  static Future<void> openFile(String filePath) async {
    try {
      final result = await OpenFile.open(filePath);
      if (result.type != ResultType.done) {
        throw Exception('Could not open file: ${result.message}');
      }
    } catch (e) {
      throw Exception('Failed to open file: $e');
    }
  }

  // Get list of downloaded videos
  static Future<List<File>> getDownloadedVideos() async {
    final dir = await getAppDocumentsDir();
    final videoDir = Directory('${dir.path}/downloads');
    
    if (!await videoDir.exists()) {
      return [];
    }

    return videoDir
        .listSync()
        .whereType<File>()
        .where((file) => 
          file.path.endsWith('.mp4') || file.path.endsWith('.mp3')
        )
        .toList();
  }
}
```

### 4. ViewModel/State Management

```dart
class VideoDownloadViewModel extends ChangeNotifier {
  final DownloadService downloadService;
  final FileStorageHelper storageHelper;

  String? _downloadingVideoId;
  ValueNotifier<double> _downloadProgress = ValueNotifier(0.0);
  String? _lastDownloadedPath;

  bool get isDownloading => _downloadingVideoId != null;
  String? get downloadingVideoId => _downloadingVideoId;
  ValueNotifier<double> get downloadProgress => _downloadProgress;
  String? get lastDownloadedPath => _lastDownloadedPath;

  VideoDownloadViewModel({
    required this.downloadService,
    required this.storageHelper,
  });

  Future<void> downloadVideo(String videoId, String videoTitle) async {
    try {
      _downloadingVideoId = videoId;
      _downloadProgress.value = 0.0;
      notifyListeners();

      final videoUrl = await downloadService.getVideoUrl(videoId);
      final filePath = await _downloadFile(
        videoUrl,
        '$videoTitle.mp4',
      );

      _lastDownloadedPath = filePath;
      _downloadingVideoId = null;
      notifyListeners();
    } catch (e) {
      _downloadingVideoId = null;
      notifyListeners();
      rethrow;
    }
  }

  Future<void> downloadAudio(String videoId, String videoTitle) async {
    try {
      _downloadingVideoId = videoId;
      _downloadProgress.value = 0.0;
      notifyListeners();

      final audioResponse = await downloadService.requestAudioDownload(videoId);
      final audioUrl = audioResponse['audioUrl'] as String;

      final filePath = await _downloadFile(
        audioUrl,
        '$videoTitle.mp3',
      );

      _lastDownloadedPath = filePath;
      _downloadingVideoId = null;
      notifyListeners();
    } catch (e) {
      _downloadingVideoId = null;
      notifyListeners();
      rethrow;
    }
  }

  Future<String> _downloadFile(String url, String filename) async {
    // Implementation from FileDownloader class
    throw UnimplementedError();
  }

  Future<void> openLastDownloaded() async {
    if (_lastDownloadedPath != null) {
      await storageHelper.openFile(_lastDownloadedPath!);
    }
  }

  @override
  void dispose() {
    _downloadProgress.dispose();
    super.dispose();
  }
}
```

---

## File Storage

### Storage Locations

**Android**:
```
/storage/emulated/0/Download/     (Downloads folder)
/data/com.videoapp.jewtube/files/ (App documents)
```

**iOS**:
```
/Documents/                        (App documents)
/Library/Caches/                   (Temporary)
```

### Permissions Required

**AndroidManifest.xml**:
```xml
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.WRITE_EXTERNAL_STORAGE" />
<uses-permission android:name="android.permission.READ_EXTERNAL_STORAGE" />
```

**iOS Info.plist**:
```xml
<key>NSLocalNetworkUsageDescription</key>
<string>JewTube needs to download videos</string>

<key>NSBonjourServices</key>
<array>
  <string>_http._tcp</string>
</array>
```

### pubspec.yaml Dependencies

```yaml
dependencies:
  # Download management
  flutter_downloader: ^1.10.0
  dio: ^5.0.0
  
  # File handling
  path_provider: ^2.0.0
  file: ^6.1.0
  open_file: ^3.2.1
  
  # UI
  provider: ^6.0.0
  
  # Notifications
  flutter_local_notifications: ^14.0.0
```

---

## Error Handling

### Error Types and Recovery

```dart
enum DownloadErrorType {
  networkError,
  storageError,
  fileError,
  processingError,
  authenticationError,
}

class DownloadException implements Exception {
  final DownloadErrorType type;
  final String message;
  final Exception? originalException;

  DownloadException({
    required this.type,
    required this.message,
    this.originalException,
  });

  @override
  String toString() => 'DownloadException: $message';
}

// Usage in error handling
Future<void> handleDownloadError(
  dynamic error,
  BuildContext context,
) async {
  DownloadErrorType errorType = DownloadErrorType.networkError;
  String userMessage = 'An error occurred during download';

  if (error is DownloadException) {
    errorType = error.type;
    userMessage = error.message;
  } else if (error is TimeoutException) {
    errorType = DownloadErrorType.networkError;
    userMessage = 'Download timed out. Please try again.';
  } else if (error is DioException) {
    if (error.response?.statusCode == 401) {
      errorType = DownloadErrorType.authenticationError;
      userMessage = 'Session expired. Please log in again.';
    } else {
      errorType = DownloadErrorType.networkError;
      userMessage = 'Network error: ${error.message}';
    }
  }

  // Show error to user
  if (!context.mounted) return;
  
  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(
      content: Text(userMessage),
      duration: const Duration(seconds: 5),
      action: SnackBarAction(
        label: 'Retry',
        onPressed: () {
          // Retry logic
        },
      ),
    ),
  );
}
```

---

## State Management

### Provider Setup

```dart
class DownloadNotifier extends ChangeNotifier {
  final DownloadService _downloadService;
  final FileStorageHelper _storageHelper;

  Map<String, DownloadState> _downloadStates = {};

  DownloadNotifier({
    required DownloadService downloadService,
    required FileStorageHelper storageHelper,
  })  : _downloadService = downloadService,
        _storageHelper = storageHelper;

  DownloadState? getDownloadState(String videoId) =>
      _downloadStates[videoId];

  Future<void> downloadAudio(String videoId, String videoTitle) async {
    _downloadStates[videoId] = DownloadState.processing;
    notifyListeners();

    try {
      final response = await _downloadService.requestAudioDownload(videoId);
      final audioUrl = response['audioUrl'] as String;

      _downloadStates[videoId] = DownloadState.downloading;
      notifyListeners();

      final filePath = await _downloadFile(audioUrl, videoTitle);

      _downloadStates[videoId] = DownloadState.completed;
      notifyListeners();
    } catch (e) {
      _downloadStates[videoId] = DownloadState.failed;
      notifyListeners();
      rethrow;
    }
  }

  Future<String> _downloadFile(String url, String filename) async {
    // Implementation
    throw UnimplementedError();
  }
}

enum DownloadState { idle, processing, downloading, completed, failed }

// In main.dart
MultiProvider(
  providers: [
    ChangeNotifierProvider(
      create: (_) => DownloadNotifier(
        downloadService: DownloadService(ApiService()),
        storageHelper: FileStorageHelper(),
      ),
    ),
  ],
  child: const MyApp(),
)
```

---

## Summary Checklist

- [ ] Download service wrapping backend API
- [ ] Authentication check before download
- [ ] Download modal with MP4/MP3 options
- [ ] Video download (direct CloudFront URL)
- [ ] Audio download (backend processing + caching)
- [ ] Progress indicators for downloads
- [ ] File storage management
- [ ] Error handling and retry logic
- [ ] Storage permissions handling
- [ ] UI notifications (toast/snackbar)
- [ ] State management integration
- [ ] Network timeout handling
- [ ] Large file support (streaming)
- [ ] File cleanup on errors

