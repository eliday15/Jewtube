import 'dart:math';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_downloader/flutter_downloader.dart';
import 'package:jewtubefirestore/core/enum/extension.dart';
import 'package:jewtubefirestore/core/enum/uploadFileType.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/model/video_watch_info.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/services/shared_pref_service.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_video_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_channel_repository.dart';
import 'package:jewtubefirestore/core/viewmodels/download_view_model.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';

import '../model/user.dart';
import '../services/recommendation_service.dart';

class HomeViewModel extends BaseModel {
  // Repositories (injected)
  final IVideoRepository _videoRepository;
  final IChannelRepository _channelRepository;

  // Constructor with dependency injection
  HomeViewModel(this._videoRepository, this._channelRepository);

  List<Video>? recommendedVideosList;
  List<Video>? categoryVideosList;
  List<Video>? videosList = [];
  Set<String> loadedVideoIds = {};
  static const int _maxVideoListSize = 100; // Limit video list size to prevent memory buildup
  List<Video> channelVideoList = [];
  bool channelVideoLoading = true;
  bool isUploading = false;
  List<String> selectedLanguages = SharedPreferencesService.instance.languageFilter;
  String? selectedCategory;
  int inProgressBytes = 0;
  int totalFileBytes = 0;
  bool isFilterDropDownOpen = false;

  // Legacy Firebase services (still needed for upload/edit/delete until those are migrated)
  final RecommendationService recommendationService = RecommendationService.instance;
  final Map<String, Channel> _channelCache = {};

  List<Category> listOfcategories = [];
  List<String> categoryNamesList = [];
  int videoLimit = 10;

  // Pagination state
  bool isFetchingMoreData = false;
  int _currentPage = 1;
  bool _hasMoreData = true;
  String? _lastError;

  // Flag to pause background loading when user is watching a video
  bool _isVideoPlaying = false;
  bool get isVideoPlaying => _isVideoPlaying;

  void setVideoPlaying(bool value) {
    _isVideoPlaying = value;
    notifyListeners();
  }

  /// Load more videos (pagination) using REST API
  Future<void> loadMoreVideos({required BuildContext context}) async {
    // Don't load more if user is watching a video or already loading
    if (isFetchingMoreData || !_hasMoreData || _isVideoPlaying) return;

    isFetchingMoreData = true;
    notifyListeners();

    try {
      final PaginatedApiResponse<Video> response;

      // Use category filter if selected
      if (selectedCategory != null && selectedCategory!.isNotEmpty) {
        response = await _videoRepository.getVideosByCategory(
          selectedCategory!,
          page: _currentPage + 1,
          perPage: 20,
        );
      } else {
        response = await _videoRepository.getHomeVideos(
          page: _currentPage + 1,
          perPage: 20,
        );
      }

      // Filter out duplicates
      final newVideos = response.items
          .where((video) => !loadedVideoIds.contains(video.id))
          .toList();

      if (newVideos.isNotEmpty) {
        // Check memory limits
        if (videosList!.length >= _maxVideoListSize) {
          _trimVideoList();
        }

        videosList?.addAll(newVideos);
        loadedVideoIds.addAll(newVideos.map((video) => video.id!));
        _currentPage++;
      }

      _hasMoreData = response.hasMore;
      _lastError = null;
    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error loading more videos: ${e.message}');
    } catch (e) {
      _lastError = 'Failed to load more videos';
      debugPrint('Error loading more videos: $e');
    } finally {
      isFetchingMoreData = false;
      notifyListeners();
    }
  }

  /// Load initial videos using REST API with pull-to-refresh support
  Future<void> loadVideos({
    bool clearCachedData = false,
    String? category,
    bool notifyState = true,
    required BuildContext context,
  }) async {
    if (notifyState) setState(ViewState.Busy);

    selectedCategory = category;

    // Reset pagination state
    if (clearCachedData) {
      clearVideoList();
      _currentPage = 1;
      _hasMoreData = true;
      _lastError = null;
    }

    try {
      // Load downloaded files list
      await Provider.of<DownloadViewModel>(context, listen: false)
          .loadDownloadedFilesList();

      // Fetch videos from API
      final PaginatedApiResponse<Video> response;

      if (category != null && category.isNotEmpty) {
        response = await _videoRepository.getVideosByCategory(
          category,
          page: 1,
          perPage: 20,
        );
      } else {
        response = await _videoRepository.getHomeVideos(
          page: 1,
          perPage: 20,
        );
      }

      videosList = response.items;
      loadedVideoIds.clear();
      loadedVideoIds.addAll(response.items.map((video) => video.id!));

      _currentPage = 1;
      _hasMoreData = response.hasMore;
      _lastError = null;

      // Check memory limits
      if (videosList!.length > _maxVideoListSize) {
        _trimVideoList();
      }
    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error loading videos: ${e.message}');

      // Set error state
      if (notifyState) {
        setState(ViewState.Idle);
        // Show error to user
        if (context.mounted) {
          Methods.showSnackbar(context, message: 'Failed to load videos: ${e.message}');
        }
      }
      return;
    } catch (e) {
      _lastError = 'Failed to load videos';
      debugPrint('Error loading videos: $e');

      if (notifyState) {
        setState(ViewState.Idle);
        if (context.mounted) {
          Methods.showSnackbar(context, message: 'Failed to load videos');
        }
      }
      return;
    }

    if (notifyState) setState(ViewState.Idle);
  }

  /// Check if there are more videos to load
  bool get hasMoreVideos => _hasMoreData;

  /// Get last error message if any
  String? get lastError => _lastError;

  // Trim video list to prevent excessive memory usage
  void _trimVideoList() {
    if (videosList != null && videosList!.length > _maxVideoListSize) {
      // Keep only the last 80% of videos to maintain some buffer
      final keepCount = (_maxVideoListSize * 0.8).round();
      final videosToRemove = videosList!.take(videosList!.length - keepCount).toList();
      
      // Remove IDs of trimmed videos from loadedVideoIds
      for (final video in videosToRemove) {
        loadedVideoIds.remove(video.id);
      }
      
      // Keep only the most recent videos
      videosList = videosList!.skip(videosList!.length - keepCount).toList();
      
      debugPrint('Trimmed video list from ${videosList!.length + videosToRemove.length} to ${videosList!.length} videos');
    }
  }

  // Manual cleanup method - also clears repository caches for fresh data
  void clearVideoList() {
    videosList?.clear();
    loadedVideoIds.clear();
    // Clear repository caches for fresh API data
    ApiVideoRepository.clearCache();
    ApiChannelRepository.clearCache();
  }

  // Get memory usage statistics
  Map<String, int> getVideoListStats() {
    return {
      'videoListSize': videosList?.length ?? 0,
      'loadedVideoIdsSize': loadedVideoIds.length,
      'channelCacheSize': _channelCache.length,
    };
  }
  
  // Get channel from cache or fetch if needed
  Channel? getChannelFromCache(String? channelId) {
    if (channelId == null) return null;
    return _channelCache[channelId];
  }
  
  Future<Channel?> getChannelWithCache(String? channelId) async {
    if (channelId == null) return null;

    if (_channelCache.containsKey(channelId)) {
      return _channelCache[channelId];
    }

    try {
      final channel = await _channelRepository.getChannelById(channelId);

      if (channel != null) {
        _channelCache[channelId] = channel;
      }
      return channel;
    } catch (e) {
      debugPrint('Error fetching channel $channelId: $e');
      return null;
    }
  }

  uploadVideo(
      context,
      String filePath,
      Video video,
      Channel channel,
      PlatformFile customthumbnail,
      ) async {
    // TODO: Implement video upload via API
    // This requires:
    // 1. Direct AWS S3 upload from Flutter
    // 2. API endpoint to create video record
    // 3. Media conversion job integration

    isUploading = true;
    notifyListeners();

    try {
      // Placeholder - needs implementation
      Methods.showSnackbar(context, message: 'Video upload requires AWS S3 integration');
      throw UnimplementedError('Video upload requires AWS S3 upload to be implemented');
    } catch (e) {
      debugPrint('Upload error: $e');
      Methods.showSnackbar(context, message: 'Uploading failed: $e');
    }

    isUploading = false;
    notifyListeners();
  }

  Future<void> editVideo(
      context, Video video, PlatformFile? customthumbnail) async {
    // TODO: Implement video edit via API
    // This requires AWS S3 upload and API endpoint

    isUploading = true;
    notifyListeners();

    try {
      // Placeholder - needs implementation
      Methods.showSnackbar(context, message: 'Video edit requires AWS S3 integration');
      throw UnimplementedError('Video edit requires AWS S3 upload to be implemented');
    } catch (e) {
      debugPrint(e.toString());
      Methods.showSnackbar(context, message: 'Edit failed: $e');
    }

    isUploading = false;
    notifyListeners();
  }

  Future<void> deleteVideo(context, {required Video video}) async {
    try {
      await _videoRepository.deleteVideo(video.id!);

      List<Video> dummylist = [];
      dummylist.addAll(videosList!);
      videosList = null;
      notifyListeners();

      dummylist.remove(video);

      Future.delayed(Duration(seconds: 1), () {
        videosList = [];
        videosList!.addAll(dummylist);
        setState(ViewState.Idle);
      });
    } catch (e) {
      debugPrint('Error deleting video: $e');
      Methods.showSnackbar(context, message: 'Delete failed: $e');
    }
  }

  /// Increment view count using REST API (fail-silent)
  Future<bool> increaseViewCountInFirestore(context,
      {required Video video}) async {
    try {
      // Optimistically update local count
      video.views = (video.views ?? 0) + 1;

      // Call API to increment view (fail-silent)
      await _videoRepository.incrementView(video.id!);

      return true;
    } catch (e) {
      debugPrint('Error incrementing view count: $e');
      // Don't show error to user, fail silently
      return false;
    }
  }

  /// Add video watch info to watch history
  Future<void> addVideoWatchInfoToFirestore(
      context, VideoWatchInfo watchInfo) async {
    // TODO: Implement watch history API endpoint
    debugPrint('Watch history tracking needs API implementation');
    // For now, just skip this functionality
  }

  updateVideoRecordInVideoList(Video video) {
    int index = videosList!.indexOf(video);
    print('index: ' + index.toString());
    videosList?[index] = video;
    notifyListeners();
  }

  deleteVideoRecordDownloadInfoWithTaskID(String taskID) {
    try {
      /*Video video =
          videosList!.where((video) => video.downloadTaskID == taskID).first;
      video.downloadProgress = 0;
      video.downloadTaskStatus = DownloadTaskStatus.undefined;
      video.downloadTaskID = null;
      updateVideoRecordInVideoList(video);*/
    } catch (e) {
      notifyListeners();
    }
  }

  double getInprogressValue() => inProgressBytes / totalFileBytes;

  String getInprogressPercentage() {
    double bytes = (inProgressBytes / totalFileBytes) * 100.0;
    if (bytes < 100.0) {
      return bytes.toStringAsFixed(0) + ' %';
    } else {
      return '100 %';
    }
  }

  loadAllCategories() async {
    // TODO: Implement via category repository
    // This should use ICategoryRepository.getCategories()
    debugPrint('loadAllCategories needs category repository implementation');
    listOfcategories = [];
    categoryNamesList = [];
  }

  int addRandomViewsToVideo(String videoId) {
    final views =  Random().nextInt(4501) + 500;
    // TODO: Implement via video repository if needed
    debugPrint('setViews needs API implementation');
    return views;
  }

  void fixVideoDuration(String videoId, int duration) {
    // TODO: Implement via video repository if needed
    debugPrint('setDuration needs API implementation');
  }

  int addRandomSubscribersToChannel(String channelId) {
    final subscribers = Random().nextInt(1001) + 200;
    // TODO: Implement via channel repository if needed
    debugPrint('setSubscribers needs API implementation');
    return subscribers;
  }


}
