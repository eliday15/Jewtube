import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:path_provider/path_provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/model/channel.dart';
import '../../../core/model/video.dart';
import '../../../core/services/courses/video_service.dart';
import '../../../core/viewmodels/video_download_provider.dart';
import '../../../utils/appdata.dart';
import '../../../utils/prefs.dart';
import '../../../utils/locator.dart';
import 'download_task.dart';

class PlayerController extends ChangeNotifier {
  Video? video;
  Channel? channel;
  String? videoUrl;
  String? videoTitle;
  String? channelName;
  bool isAd = false;

  bool isPlaying = true;
  bool isMinimized = false;
  bool isFullScreen = false;
  Duration currentPosition = Duration.zero;
  Duration totalDuration = Duration.zero;

  double playerHeight = 0.0;
  double percentage = 1.0;

  // NUEVOS FLAGS
  bool expandOnFirstOpen = false;
  bool minimizeNext = false;

  // Track initialization state with Completer for proper synchronization
  Completer<void>? _initCompleter;
  bool _isInitializing = false;

  PlayerController() {
    // Load downloads from storage on initialization
    _initDownloads();
  }

  /// Initialize downloads - safe to call multiple times, will only run once
  Future<void> _initDownloads() async {
    // If already initialized, return completed future
    if (_initCompleter?.isCompleted == true) {
      return _initCompleter!.future;
    }

    // If currently initializing, wait for existing initialization
    if (_isInitializing && _initCompleter != null) {
      return _initCompleter!.future;
    }

    // Start new initialization
    _isInitializing = true;
    _initCompleter = Completer<void>();

    try {
      await _loadDownloadTasksInternal();
      _initCompleter!.complete();
    } catch (e) {
      debugPrint('[Downloads] Error during initialization: $e');
      _initCompleter!.completeError(e);
    } finally {
      _isInitializing = false;
    }

    return _initCompleter!.future;
  }

  /// Ensures downloads are initialized before accessing them
  Future<void> ensureInitialized() async {
    return _initDownloads();
  }

  bool get hasVideo => videoUrl != null && videoUrl!.isNotEmpty;

  void loadVideo({
    required Video video,
    Channel? channel,
    required String url,
    required String title,
    bool ad = false,
  }) {
    // Clean up previous video data
    _performMemoryCleanup();
    
    AppData.openNewVideo = true;
    this.video = video;
    this.channel = channel;
    videoUrl = url;
    videoTitle = title;
    channelName = channel?.channelName ?? 'Unknown Channel';
    isAd = ad;
    isPlaying = true;
    currentPosition = Duration.zero;
    totalDuration = Duration.zero;
    notifyListeners();
  }

  void togglePlayPause() {
    isPlaying = !isPlaying;
    notifyListeners();
  }

  void setPlaying(bool playing) {
    isPlaying = playing;
    notifyListeners();
  }

  void updatePosition(Duration position) {
    currentPosition = position;
    notifyListeners();
  }

  void updateDuration(Duration duration) {
    totalDuration = duration;
    notifyListeners();
  }

  void setPlayerHeight(double height) {
    playerHeight = height;
    notifyListeners();
  }

  void setPercentage(double p) {
    percentage = p;
    notifyListeners();
  }

  void reset() {
    video = null;
    videoUrl = null;
    videoTitle = null;
    channelName = null;
    isPlaying = false;
    isAd = false;
    currentPosition = Duration.zero;
    totalDuration = Duration.zero;
    
    // Clean up memory when resetting
    _performMemoryCleanup();
    notifyListeners();
  }

  // Periodic memory cleanup for video player
  void _performMemoryCleanup() {
    // Don't clear completed downloads - they need to be visible in Downloads screen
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
    
    // Reset video-related data
    currentPosition = Duration.zero;
    totalDuration = Duration.zero;
    
    debugPrint('Performed video player memory cleanup');
  }

  // Manual memory cleanup method
  void clearVideoPlayerMemory() {
    _performMemoryCleanup();
    notifyListeners();
  }

  // NUEVA LÓGICA DE EXPANSIÓN/MINIMIZACIÓN

  void requestExpandOnFirstOpen() {
    expandOnFirstOpen = true;
    notifyListeners();
  }

  void requestMinimizeNext() {
    minimizeNext = true;
    notifyListeners();
  }

  void clearExpansionFlags() {
    expandOnFirstOpen = false;
    minimizeNext = false;
  }

  final Map<String, CDownloadTask> _downloads = {};
  static const int _maxDownloadTasksInMemory = 20; // Limit in-memory download tasks
  CDownloadTask? getDownload(String id) => _downloads[id];
  List<CDownloadTask> get downloadTasks => _downloads.values.toList();

  CDownloadTask? activeDownloadTask;
  Map<String, int> _lastTotalSize = {}; // Guarda el total por ID

  // Track manual status changes to avoid callback conflicts
  Map<String, DateTime> _manualStatusChangeTimestamp = {};

  /// Get platform-appropriate storage directory (must match VideoDownloadProvider)
  Future<Directory?> _getDownloadDirectory() async {
    if (Platform.isIOS) {
      return await getApplicationDocumentsDirectory();
    } else {
      // Android: Use external storage directory (same as VideoDownloadProvider)
      return await getExternalStorageDirectory();
    }
  }

  /// Public method to load download tasks - ensures initialization
  Future<void> loadDownloadTasks({bool forceReload = false}) async {
    if (forceReload) {
      // Reset initialization state and reload
      _initCompleter = null;
      _isInitializing = false;
      _downloads.clear();
      await _initDownloads();
    } else {
      // Wait for initialization to complete
      await _initDownloads();
    }
  }

  /// Internal method that actually loads downloads from storage
  Future<void> _loadDownloadTasksInternal() async {
    debugPrint('[Downloads] Starting to load download tasks...');

    final prefs = await SharedPreferences.getInstance();
    final rawList = prefs.getStringList('active_download_tasks') ?? [];

    debugPrint('[Downloads] Found ${rawList.length} download tasks in storage');

    if (rawList.isEmpty) {
      debugPrint('[Downloads] No tasks in storage');
      notifyListeners();
      return;
    }

    final dir = await _getDownloadDirectory();
    if (dir == null) {
      debugPrint('[Downloads] Failed to get download directory');
      notifyListeners();
      return;
    }

    debugPrint('[Downloads] Download directory: ${dir.path}');

    for (var raw in rawList) {
      try {
        final map = jsonDecode(raw) as Map<String, dynamic>;
        final task = CDownloadTask.fromJson(map);

        // Verify file exists for completed downloads
        if (task.status == DownloadTaskStatus.complete) {
          final file = File('${dir.path}/${task.fileName}');
          if (!await file.exists()) {
            debugPrint('[Downloads] File not found for ${task.id}, skipping: ${file.path}');
            continue; // Skip tasks where file no longer exists
          }
          debugPrint('[Downloads] File verified for ${task.id}: ${file.path}');
        }

        _downloads[task.id] = task;
        if (task.status == DownloadTaskStatus.running) {
          // Reinicia las que estaban corriendo como pausadas
          task.status = DownloadTaskStatus.paused;
        }
        debugPrint('[Downloads] Loaded task: ${task.id} - ${task.status}');
      } catch (e) {
        debugPrint('[Downloads] Error parsing download task: $e');
        debugPrint('[Downloads] Raw data: $raw');
      }
    }

    debugPrint('[Downloads] Total loaded: ${_downloads.length} tasks');
    notifyListeners();
  }

  Future<void> saveDownloadTasks() async {
    debugPrint('[Downloads] Saving ${_downloads.length} download tasks to storage');
    final prefs = await SharedPreferences.getInstance();
    final taskList = _downloads.values.map((t) => jsonEncode(t.toJson())).toList();
    await prefs.setStringList('active_download_tasks', taskList);
    debugPrint('[Downloads] Saved ${taskList.length} tasks to SharedPreferences');
  }

  /// Sanitize filename - must match VideoDownloadProvider._sanitizeFileName
  String _sanitizeFileName(String fileName) {
    return fileName
        .replaceAll(RegExp(r'[<>:"/\\|?*]'), '_')
        .replaceAll(RegExp(r'\s+'), '_')
        .substring(0, fileName.length > 50 ? 50 : fileName.length);
  }

  Future<String> convertVideoToAudio(Video video, Channel channel) async {
    // Create enqueued CDownloadTask with correct filename format
    final sanitizedTitle = _sanitizeFileName(video.videoTitle);
    final sanitizedChannel = _sanitizeFileName(channel.channelName);
    final fileName = '${sanitizedChannel}_${video.id!}_audio_$sanitizedTitle.mp3';

    final task = CDownloadTask(
      type: DownloadType.audio,
      id: video.id! + '_audio',
      url: AWSPath.urlFromVideo(video),
      fileName: fileName,
      video: video,
      channel: channel,
      status: DownloadTaskStatus.enqueued,
      conversionPhase: ConversionPhase.converting,
    );
    activeDownloadTask = task;
    _downloads[task.id] = task;
    notifyListeners();
    await saveDownloadTasks();

    final videoURL = AWSPath.urlFromVideo(video);
    final videoID = video.id;
    final channelID = channel.id;

    final videoService = VideoService();

    // Register conversion progress callback
    videoService.onConversionProgress = (String vId, int progress, String phase) {
      final downloadTask = _downloads[task.id];
      if (downloadTask != null) {
        // Update task status based on phase
        if (phase == 'starting' || phase == 'sending_request' || phase == 'converting') {
          downloadTask.status = DownloadTaskStatus.running;
          downloadTask.conversionPhase = ConversionPhase.converting;
          downloadTask.progress = progress;
        } else if (phase == 'complete') {
          // Conversion complete, ready to download
          downloadTask.progress = 100;
          downloadTask.conversionPhase = ConversionPhase.downloading;
        } else if (phase == 'error' || phase == 'timeout') {
          downloadTask.status = DownloadTaskStatus.failed;
          downloadTask.progress = 0;
        }
        notifyListeners();
        saveDownloadTasks();
      }
    };

    try {
      String audioURL = await videoService.convertVideoToMp3(videoURL, videoID!, channelID);

      // Update task with converted audio URL
      final downloadTask = _downloads[task.id];
      if (downloadTask != null) {
        downloadTask.conversionPhase = ConversionPhase.downloading;
        downloadTask.progress = 0; // Reset progress for download phase
        notifyListeners();
        await saveDownloadTasks();
      }

      return audioURL;
    } catch (e) {
      // Mark task as failed
      final downloadTask = _downloads[task.id];
      if (downloadTask != null) {
        downloadTask.status = DownloadTaskStatus.failed;
        downloadTask.progress = 0;
        notifyListeners();
        await saveDownloadTasks();
      }
      rethrow;
    }
  }

  void startDownload(DownloadType type, String id, String url, String fileName, Video video, Channel channel, {int resumeFrom = 0}) async {
    // Always create a new task with the correct fileName
    // This ensures the filename matches the actual downloaded file
    final existingTask = _downloads[id];
    final task = CDownloadTask(
      type: type,
      id: id,
      url: url,
      fileName: fileName,  // Use the provided fileName which should match VideoDownloadProvider
      video: video,
      channel: channel,
      status: DownloadTaskStatus.running,
      progress: existingTask?.progress ?? 0,
      downloadedBytes: existingTask?.downloadedBytes ?? 0,
      conversionPhase: existingTask?.conversionPhase ?? ConversionPhase.none,
    );

    activeDownloadTask = task;
    _downloads[id] = task;
    notifyListeners();
    await saveDownloadTasks();

    // Cleanup excess tasks periodically
    _cleanupExcessDownloadTasks();

    // Use VideoDownloadProvider for downloads with notifications
    final downloadProvider = locator<VideoDownloadProvider>();

    // Register callback to sync progress updates from VideoDownloadProvider to PlayerController
    downloadProvider.onProgressUpdate = (downloadId, progress, status) {
      final task = _downloads[downloadId];
      if (task != null) {
        // Check if there was a recent manual status change (within last 3 seconds)
        final manualChangeTime = _manualStatusChangeTimestamp[downloadId];
        final now = DateTime.now();
        final isRecentManualChange = manualChangeTime != null &&
            now.difference(manualChangeTime).inSeconds < 3;

        // Only update progress, don't override status if recently changed manually
        task.progress = progress;
        if (!isRecentManualChange) {
          task.status = status;

          // Mark as downloaded when complete
          if (status == DownloadTaskStatus.complete) {
            _markAsDownloaded(downloadId);
          }
        }
        notifyListeners();
        saveDownloadTasks();
      }
    };

    try {
      bool success = false;

      if (type == DownloadType.video) {
        success = await downloadProvider.downloadVideo(
          video.id!,
          url,
          video.videoTitle,
          channelName: channel.channelName,
        );
      } else if (type == DownloadType.audio) {
        success = await downloadProvider.downloadAudio(
          video.id!,
          url,
          video.videoTitle,
          channelName: channel.channelName,
        );
      }

      if (success) {
        print('Download started successfully with notifications');
        // Progress updates will come from VideoDownloadProvider callbacks
      } else {
        print('Failed to start download');
        _downloads[id]?.status = DownloadTaskStatus.failed;
        notifyListeners();
        await saveDownloadTasks();
      }
    } catch (e) {
      print('Unexpected error: $e');
      _downloads[id]?.status = DownloadTaskStatus.failed;
      notifyListeners();
      print('Download failed: $e');
      await saveDownloadTasks();
    }
  }

  void pauseDownload(String id) async {
    final task = _downloads[id];
    if (task == null) return;

    // Use VideoDownloadProvider for pause
    final downloadProvider = locator<VideoDownloadProvider>();
    final success = await downloadProvider.pauseDownload(id);

    if (success) {
      print('Download paused successfully: $id');
      // Record manual status change to prevent callback override
      _manualStatusChangeTimestamp[id] = DateTime.now();
      // Update UI immediately (callback may be delayed)
      task.status = DownloadTaskStatus.paused;
      notifyListeners();
      await saveDownloadTasks();
    } else {
      print('Failed to pause download: $id');
    }
  }

  void resumeDownload(String id) async {
    final task = _downloads[id];
    if (task == null) return;

    // Use VideoDownloadProvider for resume
    final downloadProvider = locator<VideoDownloadProvider>();
    final success = await downloadProvider.resumeDownload(id);

    if (success) {
      print('Download resumed successfully: $id');
      // Record manual status change to prevent callback override
      _manualStatusChangeTimestamp[id] = DateTime.now();
      // Update UI immediately (callback may be delayed)
      task.status = DownloadTaskStatus.running;
      notifyListeners();
      await saveDownloadTasks();
    } else {
      print('Failed to resume download: $id');
    }
  }

  void deleteDownload(String id) async {
    final task = _downloads[id];
    if (task == null) return;

    // 1. Eliminar archivo local (use platform-appropriate directory)
    final dir = await _getDownloadDirectory();
    if (dir == null) {
      debugPrint('[Downloads] Failed to get download directory for delete');
      return;
    }
    final file = File('${dir.path}/${task.fileName}');
    if (await file.exists()) {
      await file.delete();
      debugPrint('[Downloads] Deleted file: ${file.path}');
    }

    // 2. Remover de la lista de descargas completadas
    final list = Prefs.getStringList('downloaded_videos') ?? [];
    list.remove(id);
    await Prefs.setStringList('downloaded_videos', list);

    // 3. Remover del mapa de tareas activas
    _downloads.remove(id);
    _lastTotalSize.remove(id);
    if (activeDownloadTask?.id == id) {
      activeDownloadTask = null;
    }

    // 4. Guardar cambios y notificar
    await saveDownloadTasks();
    notifyListeners();
  }

  Future<void> _markAsDownloaded(String id) async {
    final list = Prefs.getStringList('downloaded_videos') ?? [];
    if (!list.contains(id)) {
      list.add(id);
      await Prefs.setStringList('downloaded_videos', list);
    }
  }

  bool isDownloaded(String id) {
    final list = Prefs.getStringList('downloaded_videos') ?? [];
    return list.contains(id);
  }

  // Clean up completed download from memory
  void _cleanupCompletedDownload(String id) {
    final task = _downloads[id];
    if (task?.status == DownloadTaskStatus.complete) {
      // Remove completed task from active memory after a delay
      Future.delayed(const Duration(seconds: 30), () {
        _downloads.remove(id);
        _lastTotalSize.remove(id);
        if (activeDownloadTask?.id == id) {
          activeDownloadTask = null;
        }
      });
    }
  }

  // Periodic cleanup of excess download tasks
  void _cleanupExcessDownloadTasks() {
    if (_downloads.length > _maxDownloadTasksInMemory) {
      // Keep only active, running, and recent completed tasks
      final tasksToRemove = <String>[];
      
      for (final entry in _downloads.entries) {
        final task = entry.value;
        if (task.status == DownloadTaskStatus.complete || 
            task.status == DownloadTaskStatus.failed) {
          tasksToRemove.add(entry.key);
        }
      }
      
      // Remove oldest completed/failed tasks first
      final excessCount = _downloads.length - _maxDownloadTasksInMemory;
      for (int i = 0; i < excessCount && i < tasksToRemove.length; i++) {
        final taskId = tasksToRemove[i];
        _downloads.remove(taskId);
        _lastTotalSize.remove(taskId);
        if (activeDownloadTask?.id == taskId) {
          activeDownloadTask = null;
        }
      }
    }
  }

  // Manual cleanup method
  void clearCompletedDownloads() {
    final completedTasks = _downloads.entries
        .where((entry) => entry.value.status == DownloadTaskStatus.complete)
        .map((entry) => entry.key)
        .toList();
    
    for (final taskId in completedTasks) {
      _downloads.remove(taskId);
      _lastTotalSize.remove(taskId);
      if (activeDownloadTask?.id == taskId) {
        activeDownloadTask = null;
      }
    }
  }

  // Get download memory usage statistics
  Map<String, int> getDownloadStats() {
    final statusCounts = <DownloadTaskStatus, int>{};
    for (final task in _downloads.values) {
      statusCounts[task.status] = (statusCounts[task.status] ?? 0) + 1;
    }
    
    return {
      'totalDownloadTasks': _downloads.length,
      'completedTasks': statusCounts[DownloadTaskStatus.complete] ?? 0,
      'runningTasks': statusCounts[DownloadTaskStatus.running] ?? 0,
      'pausedTasks': statusCounts[DownloadTaskStatus.paused] ?? 0,
      'failedTasks': statusCounts[DownloadTaskStatus.failed] ?? 0,
    };
  }
}
