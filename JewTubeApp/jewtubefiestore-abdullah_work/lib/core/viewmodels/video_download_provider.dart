import 'dart:io';
import 'dart:isolate';
import 'dart:ui';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_downloader/flutter_downloader.dart' as fd;
import 'package:path_provider/path_provider.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import '../../screens/video_player_2/player/download_task.dart' show DownloadTaskStatus;

/// Provider for managing video and audio downloads with background support
/// Uses flutter_downloader for system notifications and background downloading
@pragma('vm:entry-point')
class VideoDownloadProvider with ChangeNotifier {
  final ReceivePort _port = ReceivePort();

  // Maps task ID to video ID + type (video/audio)
  Map<String, Map<String, dynamic>> _taskIdToVideoInfo = {}; // taskId -> {videoId, type}

  // Maps download ID to flutter_downloader task ID for pause/resume
  Map<String, String> _downloadIdToTaskId = {}; // "videoId_type" -> taskId

  // Downloaded items: videoId_type -> {filePath, downloadDate, size}
  Map<String, Map<String, dynamic>> _downloadedItems = {};

  // Currently downloading video IDs with type
  List<String> _currentDownloadingIds = []; // "videoId_video" or "videoId_audio"

  // Download progress by download ID
  Map<String, int> _downloadProgress = {}; // "videoId_type" -> progress (0-100)

  // Callback for notifying external listeners (e.g., PlayerController)
  void Function(String downloadId, int progress, DownloadTaskStatus status)? onProgressUpdate;

  VideoDownloadProvider() {
    _loadDownloadedItems();
    _registerCallback();
  }

  /// Get platform-appropriate storage directory
  /// Android: External storage (for FileProvider compatibility)
  /// iOS: Application documents directory
  Future<Directory?> _getDownloadDirectory() async {
    if (Platform.isIOS) {
      // iOS: Use application documents directory
      return await getApplicationDocumentsDirectory();
    } else {
      // Android: Use external storage directory
      return await getExternalStorageDirectory();
    }
  }

  // Getters
  Map<String, Map<String, dynamic>> get downloadedItems => _downloadedItems;
  List<String> get currentDownloadingIds => _currentDownloadingIds;
  Map<String, int> get downloadProgress => _downloadProgress;

  /// Check if a video is downloaded
  bool isVideoDownloaded(String videoId) {
    return _downloadedItems.containsKey('${videoId}_video');
  }

  /// Check if audio is downloaded
  bool isAudioDownloaded(String videoId) {
    return _downloadedItems.containsKey('${videoId}_audio');
  }

  /// Check if video is currently downloading
  bool isVideoDownloading(String videoId) {
    return _currentDownloadingIds.contains('${videoId}_video');
  }

  /// Check if audio is currently downloading
  bool isAudioDownloading(String videoId) {
    return _currentDownloadingIds.contains('${videoId}_audio');
  }

  /// Get download progress for video (0-100)
  int getVideoProgress(String videoId) {
    return _downloadProgress['${videoId}_video'] ?? 0;
  }

  /// Get download progress for audio (0-100)
  int getAudioProgress(String videoId) {
    return _downloadProgress['${videoId}_audio'] ?? 0;
  }

  /// Check and request storage permissions
  Future<bool> _checkAndRequestStoragePermission() async {
    if (Platform.isAndroid) {
      final androidInfo = await DeviceInfoPlugin().androidInfo;
      if (androidInfo.version.sdkInt >= 33) {
        // Android 13+ doesn't need storage permission for app-specific directories
        return true;
      } else if (androidInfo.version.sdkInt >= 30) {
        // Android 11-12
        final status = await Permission.manageExternalStorage.status;
        if (!status.isGranted) {
          final result = await Permission.manageExternalStorage.request();
          return result.isGranted;
        }
        return true;
      } else {
        // Android 10 and below
        final status = await Permission.storage.status;
        if (!status.isGranted) {
          final result = await Permission.storage.request();
          return result.isGranted;
        }
        return true;
      }
    }
    // iOS doesn't need special permissions for app documents directory
    return true;
  }

  /// Download video file
  Future<bool> downloadVideo(String videoId, String videoUrl, String videoTitle, {String? channelName}) async {
    try {
      // Check permissions first
      final hasPermission = await _checkAndRequestStoragePermission();
      if (!hasPermission) {
        print("Storage permission denied");
        return false;
      }

      // Use platform-appropriate storage directory
      final directory = await _getDownloadDirectory();
      if (directory == null) {
        print("Failed to get storage directory");
        return false;
      }
      final sanitizedTitle = _sanitizeFileName(videoTitle);
      final sanitizedChannel = channelName != null ? _sanitizeFileName(channelName) : '';
      final fileName = channelName != null
          ? '${sanitizedChannel}_${videoId}_video_$sanitizedTitle.mp4'
          : '${videoId}_video_$sanitizedTitle.mp4';
      final savePath = "${directory.path}/$fileName";

      // Check if file already exists
      final file = File(savePath);
      if (await file.exists()) {
        await file.delete();
      }

      print("Starting video download for video $videoId");
      print("Download URL: $videoUrl");
      print("Save path: $savePath");

      // Enqueue download with FlutterDownloader
      final taskId = await fd.FlutterDownloader.enqueue(
        url: videoUrl,
        savedDir: directory.path,
        fileName: fileName,
        showNotification: true,
        openFileFromNotification: true,
        saveInPublicStorage: false,
        requiresStorageNotLow: false,
        timeout: 10800000, // 3 hours timeout
      );

      if (taskId != null) {
        print("Download task created with ID: $taskId");
        _taskIdToVideoInfo[taskId] = {
          'videoId': videoId,
          'type': 'video',
          'title': videoTitle,
          'channelName': channelName,
        };
        final downloadId = '${videoId}_video';
        _downloadIdToTaskId[downloadId] = taskId; // Map for pause/resume
        _currentDownloadingIds.add(downloadId);
        _downloadProgress[downloadId] = 0;
        notifyListeners();
        return true;
      } else {
        print("Failed to create download task");
        return false;
      }
    } catch (e) {
      print("Error downloading video: $e");
      _currentDownloadingIds.remove('${videoId}_video');
      notifyListeners();
      return false;
    }
  }

  /// Download audio file
  Future<bool> downloadAudio(String videoId, String audioUrl, String videoTitle, {String? channelName}) async {
    try {
      // Check permissions first
      final hasPermission = await _checkAndRequestStoragePermission();
      if (!hasPermission) {
        print("Storage permission denied");
        return false;
      }

      // Use platform-appropriate storage directory
      final directory = await _getDownloadDirectory();
      if (directory == null) {
        print("Failed to get storage directory");
        return false;
      }
      final sanitizedTitle = _sanitizeFileName(videoTitle);
      final sanitizedChannel = channelName != null ? _sanitizeFileName(channelName) : '';
      final fileName = channelName != null
          ? '${sanitizedChannel}_${videoId}_audio_$sanitizedTitle.mp3'
          : '${videoId}_audio_$sanitizedTitle.mp3';
      final savePath = "${directory.path}/$fileName";

      // Check if file already exists
      final file = File(savePath);
      if (await file.exists()) {
        await file.delete();
      }

      print("Starting audio download for video $videoId");
      print("Download URL: $audioUrl");
      print("Save path: $savePath");

      // Enqueue download with FlutterDownloader
      final taskId = await fd.FlutterDownloader.enqueue(
        url: audioUrl,
        savedDir: directory.path,
        fileName: fileName,
        showNotification: true,
        openFileFromNotification: true,
        saveInPublicStorage: false,
        requiresStorageNotLow: false,
        timeout: 10800000, // 3 hours timeout
      );

      if (taskId != null) {
        print("Download task created with ID: $taskId");
        _taskIdToVideoInfo[taskId] = {
          'videoId': videoId,
          'type': 'audio',
          'title': videoTitle,
          'channelName': channelName,
        };
        final downloadId = '${videoId}_audio';
        _downloadIdToTaskId[downloadId] = taskId; // Map for pause/resume
        _currentDownloadingIds.add(downloadId);
        _downloadProgress[downloadId] = 0;
        notifyListeners();
        return true;
      } else {
        print("Failed to create download task");
        return false;
      }
    } catch (e) {
      print("Error downloading audio: $e");
      _currentDownloadingIds.remove('${videoId}_audio');
      notifyListeners();
      return false;
    }
  }

  /// Sanitize file name to remove invalid characters
  String _sanitizeFileName(String fileName) {
    // Remove invalid characters for file names
    return fileName
        .replaceAll(RegExp(r'[<>:"/\\|?*]'), '_')
        .replaceAll(RegExp(r'\s+'), '_')
        .substring(0, fileName.length > 50 ? 50 : fileName.length);
  }

  /// Load downloaded items from SharedPreferences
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

  /// Save downloaded items to SharedPreferences
  Future<void> _saveDownloadedItems() async {
    final prefs = await SharedPreferences.getInstance();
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
    prefs.setString('downloadedVideoItems', json.encode(toSave));
  }

  /// Delete downloaded video
  Future<void> deleteVideo(String videoId) async {
    final downloadId = '${videoId}_video';
    if (_downloadedItems.containsKey(downloadId)) {
      final filePath = _downloadedItems[downloadId]!['filePath'];
      final file = File(filePath);

      if (file.existsSync()) {
        await file.delete();
      }

      _downloadedItems.remove(downloadId);
      await _saveDownloadedItems();
      notifyListeners();
    }
  }

  /// Delete downloaded audio
  Future<void> deleteAudio(String videoId) async {
    final downloadId = '${videoId}_audio';
    if (_downloadedItems.containsKey(downloadId)) {
      final filePath = _downloadedItems[downloadId]!['filePath'];
      final file = File(filePath);

      if (file.existsSync()) {
        await file.delete();
      }

      _downloadedItems.remove(downloadId);
      await _saveDownloadedItems();
      notifyListeners();
    }
  }

  /// Pause a download
  Future<bool> pauseDownload(String downloadId) async {
    try {
      final taskId = _downloadIdToTaskId[downloadId];
      if (taskId == null) {
        print("Cannot pause: No task ID found for $downloadId");
        return false;
      }

      await fd.FlutterDownloader.pause(taskId: taskId);
      print("Paused download: $downloadId (task: $taskId)");

      // Update status via callback
      onProgressUpdate?.call(downloadId, _downloadProgress[downloadId] ?? 0, DownloadTaskStatus.paused);
      notifyListeners();
      return true;
    } catch (e) {
      print("Error pausing download: $e");
      return false;
    }
  }

  /// Resume a paused download
  Future<bool> resumeDownload(String downloadId) async {
    try {
      final taskId = _downloadIdToTaskId[downloadId];
      if (taskId == null) {
        print("Cannot resume: No task ID found for $downloadId");
        return false;
      }

      final newTaskId = await fd.FlutterDownloader.resume(taskId: taskId);
      if (newTaskId != null) {
        // Update mapping with new task ID
        _downloadIdToTaskId[downloadId] = newTaskId;

        // Update task info mapping
        final oldVideoInfo = _taskIdToVideoInfo[taskId];
        if (oldVideoInfo != null) {
          _taskIdToVideoInfo.remove(taskId);
          _taskIdToVideoInfo[newTaskId] = oldVideoInfo;
        }

        print("Resumed download: $downloadId (new task: $newTaskId)");

        // Update status via callback
        onProgressUpdate?.call(downloadId, _downloadProgress[downloadId] ?? 0, DownloadTaskStatus.running);
        notifyListeners();
        return true;
      } else {
        print("Failed to resume download: $downloadId");
        return false;
      }
    } catch (e) {
      print("Error resuming download: $e");
      return false;
    }
  }

  /// Cancel a download
  Future<bool> cancelDownload(String downloadId) async {
    try {
      final taskId = _downloadIdToTaskId[downloadId];
      if (taskId == null) {
        print("Cannot cancel: No task ID found for $downloadId");
        return false;
      }

      await fd.FlutterDownloader.cancel(taskId: taskId);
      print("Canceled download: $downloadId (task: $taskId)");

      // Clean up tracking data
      _downloadIdToTaskId.remove(downloadId);
      _taskIdToVideoInfo.remove(taskId);
      _currentDownloadingIds.remove(downloadId);
      _downloadProgress.remove(downloadId);

      // Update status via callback
      onProgressUpdate?.call(downloadId, 0, DownloadTaskStatus.canceled);
      notifyListeners();
      return true;
    } catch (e) {
      print("Error canceling download: $e");
      return false;
    }
  }

  /// Register callback for FlutterDownloader
  void _registerCallback() {
    IsolateNameServer.removePortNameMapping('video_downloader_send_port');
    IsolateNameServer.registerPortWithName(_port.sendPort, 'video_downloader_send_port');

    _port.listen((dynamic data) async {
      final String taskId = data[0];
      final int status = data[1];
      final int progress = data[2];

      // Find the video info from the task ID mapping
      final videoInfo = _taskIdToVideoInfo[taskId];
      if (videoInfo == null) {
        print("Warning: Received update for unknown task ID: $taskId");
        return;
      }

      final videoId = videoInfo['videoId'];
      final type = videoInfo['type']; // 'video' or 'audio'
      final title = videoInfo['title'];
      final channelName = videoInfo['channelName'];
      final downloadId = '${videoId}_$type';

      if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.complete) {
        try {
          print("Download completed for $type: $videoId");

          // Get the downloaded file path (use platform-appropriate storage)
          final directory = await _getDownloadDirectory();
          if (directory == null) {
            print("Failed to get storage directory");
            return;
          }
          final sanitizedTitle = _sanitizeFileName(title);
          final sanitizedChannel = channelName != null ? _sanitizeFileName(channelName) : '';
          final extension = type == 'video' ? 'mp4' : 'mp3';
          final fileName = channelName != null
              ? '${sanitizedChannel}_${videoId}_${type}_$sanitizedTitle.$extension'
              : '${videoId}_${type}_$sanitizedTitle.$extension';
          final filePath = "${directory.path}/$fileName";

          // Verify the downloaded file exists
          final file = File(filePath);
          if (!await file.exists()) {
            print("Error: Downloaded file does not exist at $filePath");
            _currentDownloadingIds.remove(downloadId);
            _downloadProgress.remove(downloadId);
            _taskIdToVideoInfo.remove(taskId);
            onProgressUpdate?.call(downloadId, 0, DownloadTaskStatus.failed);
            notifyListeners();
            return;
          }

          final fileSize = await file.length();
          print("File size: $fileSize bytes");

          // Save the downloaded item
          _downloadedItems[downloadId] = {
            'filePath': filePath,
            'downloadDate': DateTime.now(),
            'size': fileSize,
            'title': title,
          };
          await _saveDownloadedItems();
          _currentDownloadingIds.remove(downloadId);
          _downloadProgress.remove(downloadId);
          _taskIdToVideoInfo.remove(taskId);
          _downloadIdToTaskId.remove(downloadId); // Clean up task ID mapping
          onProgressUpdate?.call(downloadId, 100, DownloadTaskStatus.complete);
          notifyListeners();

          print("$type $videoId saved successfully to downloads");
        } catch (e) {
          print("Error processing downloaded $type: $e");
          _currentDownloadingIds.remove(downloadId);
          _downloadProgress.remove(downloadId);
          _taskIdToVideoInfo.remove(taskId);
          _downloadIdToTaskId.remove(downloadId); // Clean up task ID mapping
          onProgressUpdate?.call(downloadId, 0, DownloadTaskStatus.failed);
          notifyListeners();
        }
      } else if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.failed) {
        print("Download failed for $type: $videoId");
        _currentDownloadingIds.remove(downloadId);
        _downloadProgress.remove(downloadId);
        _taskIdToVideoInfo.remove(taskId);
        _downloadIdToTaskId.remove(downloadId); // Clean up task ID mapping
        onProgressUpdate?.call(downloadId, 0, DownloadTaskStatus.failed);
        notifyListeners();
      } else if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.canceled) {
        print("Download canceled for $type: $videoId");
        _currentDownloadingIds.remove(downloadId);
        _downloadProgress.remove(downloadId);
        _taskIdToVideoInfo.remove(taskId);
        _downloadIdToTaskId.remove(downloadId); // Clean up task ID mapping
        onProgressUpdate?.call(downloadId, 0, DownloadTaskStatus.canceled);
        notifyListeners();
      } else {
        _downloadProgress[downloadId] = progress;
        onProgressUpdate?.call(downloadId, progress, DownloadTaskStatus.running);
        notifyListeners();
      }
    });

    fd.FlutterDownloader.registerCallback(downloadCallback);
  }

  /// Top-level callback for FlutterDownloader
  @pragma('vm:entry-point')
  static void downloadCallback(String id, int status, int progress) {
    final SendPort? send = IsolateNameServer.lookupPortByName('video_downloader_send_port');
    send?.send([id, status, progress]);
  }

  /// Clean up resources
  @override
  void dispose() {
    IsolateNameServer.removePortNameMapping('video_downloader_send_port');
    super.dispose();
  }
}
