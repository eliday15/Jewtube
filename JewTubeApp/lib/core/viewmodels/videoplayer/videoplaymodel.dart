import 'dart:io';

import 'package:flutter/cupertino.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/comment.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_comment_repository.dart';
import 'package:jewtubefirestore/core/viewmodels/download_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/screens/channel_owner/upload_video_screen.dart';
import 'package:jewtubefirestore/screens/video_player_2/player/video_play_screen.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/router/router.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:path_provider/path_provider.dart';
import 'package:provider/provider.dart';

import '../../../screens/video_player_2/player/download_task.dart';
import '../../../screens/video_player_2/player/player_controller.dart';
import '../video_download_provider.dart';

class VideoPlayViewModel extends BaseModel {
  // Repositories (injected)
  final IVideoRepository _videoRepository;
  final IChannelRepository _channelRepository;
  final ICommentRepository _commentRepository;

  // Constructor with dependency injection
  VideoPlayViewModel(
    this._videoRepository,
    this._channelRepository,
    this._commentRepository,
  );

  /// With help of this value we will run following
  ///
  /// miniPlayerController.animateToHeight(state: PanelState.MAX); at [MiniPlayerView]
  ///
  /// which will open video player at fullscreen on first open case
  bool miniPlayerPanelStateToMaxAtFirstPlayerOpen = false;
  bool miniPlayerPanelStateToMin = false;

  // This value should always be intialized but At Miniplayer at ho
  Video? video;
  Channel? channel;
  Comment? comment;
  List<Video> recommendedVideosList = [];

  // Comment management state
  List<Comment> comments = [];
  int _currentCommentsPage = 1;
  bool hasMoreComments = true;
  bool isLoadingComments = false;

  // Separate loading state for recommended videos (doesn't block main UI)
  bool isLoadingRecommendedVideos = false;

  // Legacy Firebase service (still needed for upload/edit/delete until those are migrated)

  void updateMiniPlayerStateToMin() {
    miniPlayerPanelStateToMin = true;
    notifyListeners();
  }

  /// Load recommended videos from the same channel using REST API
  /// This uses a separate loading state to not block the video player
  Future<void> loadRecommendedVideosList({bool withDelay = false}) async {
    // Add delay to let the video player initialize first
    if (withDelay) {
      await Future.delayed(const Duration(milliseconds: 800));
    }

    if (video == null) return;

    isLoadingRecommendedVideos = true;
    notifyListeners();

    debugPrint("[RecommendedVideos] Loading for channel: ${video!.channelID}");

    try {
      final response = await _channelRepository.getChannelVideos(
        video!.channelID,
        page: 1,
        perPage: 20, // Limit to 20 for performance
      );

      recommendedVideosList = response.items;
      debugPrint("[RecommendedVideos] Loaded ${recommendedVideosList.length} videos");
    } on ApiException catch (e) {
      debugPrint('[RecommendedVideos] API Error: ${e.message}');
      recommendedVideosList = []; // Fail gracefully
    } catch (e) {
      debugPrint('[RecommendedVideos] Error: $e');
      recommendedVideosList = []; // Fail gracefully
    }

    isLoadingRecommendedVideos = false;
    notifyListeners();
  }

  loadDownloadTasks(BuildContext context, DownloadViewModel provider) async {
    await provider.loadDownloadedFilesList();
    try {
      // var contain = provider.downloadTaskList!
      //     .where((task) => task.url.contains(video.id!));
      if (provider.downloadTaskList!.isEmpty) {
        //notifyListeners();
      } else {
        int index = provider.downloadTaskList!
            .indexWhere((element) => element.url.contains(video!.id!));
        if (index != -1) {
          //DownloadTask downloadTask = provider.downloadTaskList![index];
          // DownloadTask downloadTask = contain.first;
        } else {
          //notifyListeners();
        }
      }
    } catch (e) {
      debugPrint(e.toString());
      debugPrint(video!.id);
    }
  }

  Future<void> playVideoFromAnyScreen(
      BuildContext context, {
        required Video video,
        Channel? channel,
      }) async {
    debugPrint('playVideoFromAnyScreen called for video: ${video.id} - ${video.videoTitle}');

    final playerController = context.read<PlayerController>();
    await playerController.loadDownloadTasks();

    this.video = video;

    // Load recommended videos with delay to let video player start first
    loadRecommendedVideosList(withDelay: true);

    // 2. Reproducir (use audioURL if videoURL is null for audio-only content)
    final playbackUrl = video.videoURL ?? video.audioURL ?? '';

    // Validate URL before attempting to load
    if (playbackUrl.isEmpty) {
      debugPrint('ERROR: Video has no URL! videoURL: ${video.videoURL}, audioURL: ${video.audioURL}');
      debugPrint('Video data: id=${video.id}, title=${video.videoTitle}, channel=${channel?.channelName ?? "unknown"}');
      Methods.showToast(message: 'Cannot play video: No video URL available');
      return;
    }

    debugPrint('Loading video with URL: $playbackUrl');
    playerController.loadVideo(
      video: video,
      url: playbackUrl,
      title: video.videoTitle,
      channel: channel,
    );

    playerController.requestExpandOnFirstOpen();
  }

  /// Get platform-appropriate download directory (must match VideoDownloadProvider)
  Future<Directory?> _getDownloadDirectory() async {
    if (Platform.isIOS) {
      return await getApplicationDocumentsDirectory();
    } else {
      return await getExternalStorageDirectory();
    }
  }

  Future<void> playDownloadedVideoFromAnyScreen(
      BuildContext context, {
        required CDownloadTask downloadTask,
        required Video video,
        required Channel channel,
      }) async {
    final playerController = context.read<PlayerController>();
    await playerController.loadDownloadTasks();

    // Get the actual file path from VideoDownloadProvider
    final downloadProvider = locator<VideoDownloadProvider>();
    final downloadId = downloadTask.type == DownloadType.video
        ? '${video.id}_video'
        : '${video.id}_audio';

    String? filePath;

    // First try to get from VideoDownloadProvider's downloaded items
    if (downloadProvider.downloadedItems.containsKey(downloadId)) {
      filePath = downloadProvider.downloadedItems[downloadId]?['filePath'];
      debugPrint('[Playback] Found path in downloadedItems: $filePath');
    }

    // Fallback: construct path using the task's fileName and correct platform directory
    if (filePath == null || filePath.isEmpty) {
      final dir = await _getDownloadDirectory();
      if (dir != null) {
        filePath = '${dir.path}/${downloadTask.fileName}';
        debugPrint('[Playback] Constructed path from fileName: $filePath');
      }
    }

    if (filePath == null) {
      throw Exception('Could not determine download directory');
    }

    final file = File(filePath);

    if (!await file.exists()) {
      debugPrint('[Playback] File not found at primary path: $filePath');

      // Try alternate path patterns in both directories
      final docDir = await getApplicationDocumentsDirectory();
      final extDir = await getExternalStorageDirectory();

      final alternatePatterns = <String>[];

      // Add patterns for documents directory
      alternatePatterns.add('${docDir.path}/${downloadTask.fileName}');

      // Add patterns for external storage directory (Android)
      if (extDir != null) {
        alternatePatterns.add('${extDir.path}/${downloadTask.fileName}');
      }

      bool found = false;
      for (final pattern in alternatePatterns) {
        debugPrint('[Playback] Trying alternate path: $pattern');
        final altFile = File(pattern);
        if (await altFile.exists()) {
          filePath = pattern;
          found = true;
          debugPrint('[Playback] Found file at: $pattern');
          break;
        }
      }

      if (!found) {
        debugPrint('[Playback] File not found in any location');
        throw Exception('File does not exist: ${file.path}');
      }
    } else {
      debugPrint('[Playback] File exists at: $filePath');
    }

    playerController.loadVideo(
      video: video,
      url: filePath!,
      title: video.videoTitle,
      channel: channel,
    );

    playerController.requestExpandOnFirstOpen();
  }

  /// loadDownloadTasks, loadRecommendedVideosList and naviate to [VideoPlayScreen]
  toVideoPlayPage1(BuildContext context, Video videoFile, Channel channel,
      {bool isNavigatedFromRecent = false, Comment? comment}) async {
    debugPrint("toVideoPlayPage:videoFile: ${videoFile.toString()}");
    AppData.openNewVideo = true;

    // Clean up some memory before loading new video
    if (recommendedVideosList.length > 20) {
      recommendedVideosList = recommendedVideosList.take(20).toList();
    }

    bool reloadRecommendedVideos = this.video?.channelID != videoFile.channelID;
    this.video = videoFile;
    this.channel = await getChannelWithCache(videoFile.channelID);
    this.comment = comment;

    miniPlayerPanelStateToMaxAtFirstPlayerOpen = true;
    if (context.mounted) {
      await loadDownloadTasks(context, Provider.of<DownloadViewModel>(context, listen: false));
    }

    /// if navigation is triggered from Recent Watch it will not have video views
    /// In that case we need request the record again from API
    debugPrint("isNavigatedFromRecent: $isNavigatedFromRecent");
    if (isNavigatedFromRecent) {
      debugPrint("Before loadVideosByID::videoFile.id: ${videoFile.id}");
      try {
        final videoUpdated = await _videoRepository.getVideoById(videoFile.id!);
        debugPrint("After loading from API:videoUpdated.id: ${videoUpdated.id}");
        this.video = videoUpdated;
      } on ApiException catch (e) {
        debugPrint('API Error loading video: ${e.message}');
        // Use the passed-in video as fallback
        this.video = videoFile;
      } catch (e) {
        debugPrint('Error loading video: $e');
        // Use the passed-in video as fallback
        this.video = videoFile;
      }
    }

    if (reloadRecommendedVideos) {
      // Clear old recommended videos before loading new ones
      recommendedVideosList.clear();
      // Load with delay to let video player start first
      loadRecommendedVideosList(withDelay: true);
    }

    // hide floating button
    Future.delayed(Duration.zero, () {
      Provider.of<NavBarViewModel>(context, listen: false)
          .toggleFloatingButton(false);
    });
    notifyListeners();
  }

  // openRecommendedVideo(context, Video video) {
  //   AppData.openNewVideo = true;
  //   this.video = video;
  //   Provider.of<NavBarViewModel>(context, listen: false)
  //       .toggleFloatingButton(false);
  // }

  closeVideoPlayer(context) {
    video = null;
    // show bottom navbar
    Provider.of<NavBarViewModel>(context, listen: false)
        .toggleFloatingButton(true);

    setState(ViewState.Idle);
  }

  // openVideoPlayerScreen(BuildContext context, Video video) {
  //   this.video = video;
  //   // navigateWithCupertinoRoute(context, page: VideoPlayerScreen(video: video));
  // }

  /////////////////// for dynamic link ////////////////////
  /// Load video by ID and navigate to video player (used for dynamic links)
  getVideoFromFirebaseAndNavigateToVideoPlayer(context, String? videoId) async {
    setState(ViewState.Busy);

    try {
      this.video = await _videoRepository.getVideoById(videoId!);
      if (video != null) {
        // Load channel info
        this.channel = await getChannelWithCache(video!.channelID);
        playVideoFromAnyScreen(context, video: video!, channel: channel!);
      }
    } on ApiException catch (e) {
      debugPrint('API Error loading video for dynamic link: ${e.message}');
      if (context.mounted) {
        Methods.showToast(message: 'Failed to load video');
      }
    } catch (e) {
      debugPrint('Error loading video for dynamic link: $e');
      if (context.mounted) {
        Methods.showToast(message: 'Failed to load video');
      }
    }

    setState(ViewState.Idle);
  }

  /// This method will retrieve channel info from video and then navigate to [UploadVideoView]
  void editVideo(context, Video video) async {
    // Navigate to New Video Upload UI
    // Channel? channel = await database.loadChannelRecord(video.channelID);
    // if (channel != null) {
    //   navigateTo(context, page: UploadVideoView(channel, video: video));
    // }

    final channel = Channel(
      channelName: video.channelName,
      profileurl: video.channelImage!,
      id: video.channelID,
    );

    navigateTo(context, page: UploadVideoView(channel, video: video));
  }

  deleteVideo(Video video) async {
    try {
      // TODO: Implement with video repository
      // await _videoRepository.deleteVideo(video.id!);
      debugPrint('deleteVideo needs video repository implementation');

      recommendedVideosList.remove(video);
      setState(ViewState.Idle);

      print("HOLA DELETE VIDEO");
    } catch (e) {
      Methods.showToast(message: 'Failed to delete video');
    }
  }

  Map<String, Channel> _channelCache = {};
  static const int _maxChannelCacheSize = 50;
  List<String> _channelCacheOrder = []; // For LRU tracking

  // Track pending requests to avoid duplicate concurrent calls
  final Map<String, Future<Channel>> _pendingChannelRequests = {};

  Channel? getChannelFromCache(String channelId) {
    if (_channelCache.containsKey(channelId)) {
      // Move to end (most recently used)
      _channelCacheOrder.remove(channelId);
      _channelCacheOrder.add(channelId);
      return _channelCache[channelId];
    }
    return null;
  }

  List<Channel?> getChannelListFromCache(List<String> channelIds) {
    return channelIds.map((e) => getChannelFromCache(e)).toList();
  }

  /// Get channel with caching using REST API
  Future<Channel> getChannelWithCache(String channelId) async {
    // If the channel is already cached, return it immediately
    if (_channelCache.containsKey(channelId)) {
      return _channelCache[channelId]!;
    }

    // If there's already a pending request for this channel, wait for it
    if (_pendingChannelRequests.containsKey(channelId)) {
      return _pendingChannelRequests[channelId]!;
    }

    // Create the request and track it
    final Future<Channel> request = _fetchAndCacheChannel(channelId);
    _pendingChannelRequests[channelId] = request;

    try {
      final channel = await request;
      return channel;
    } finally {
      _pendingChannelRequests.remove(channelId);
    }
  }

  /// Internal method to fetch and cache channel
  Future<Channel> _fetchAndCacheChannel(String channelId) async {
    try {
      // Fetch from API (repository has its own caching)
      final channel = await _channelRepository.getChannelById(channelId);

      // Add to local cache for quick synchronous access
      _addChannelToCache(channelId, channel);

      return channel;
    } on ApiException catch (e) {
      debugPrint('API Error loading channel: ${e.message}');
      rethrow;
    } catch (e) {
      debugPrint('Error loading channel: $e');
      rethrow;
    }
  }

  Future<List<Channel>> getChannelListWithCache(List<String> channelIds) async {
    // Get unique channel IDs that are not already cached
    final uniqueIds = channelIds.toSet().toList();
    final uncachedIds = uniqueIds.where((id) => !_channelCache.containsKey(id)).toList();

    // If all channels are cached, return immediately
    if (uncachedIds.isEmpty) {
      return uniqueIds
          .map((id) => _channelCache[id])
          .whereType<Channel>()
          .toList();
    }

    // Fetch uncached channels in parallel for better performance
    final futures = uncachedIds.map((channelId) async {
      try {
        return await getChannelWithCache(channelId);
      } catch (e) {
        debugPrint('Error loading channel $channelId: $e');
        return null;
      }
    });

    await Future.wait(futures);

    // Return all channels from cache
    return uniqueIds
        .map((id) => _channelCache[id])
        .whereType<Channel>()
        .toList();
  }

  Map<String, Widget> _recommendedVideosCache = {};
  static const int _maxRecommendedVideosCache = 30;
  List<String> _recommendedVideosCacheOrder = []; // For LRU tracking

  Widget? getRecommendedVideoFromCache(String videoId) {
    if (_recommendedVideosCache.containsKey(videoId)) {
      // Move to end (most recently used)
      _recommendedVideosCacheOrder.remove(videoId);
      _recommendedVideosCacheOrder.add(videoId);
      return _recommendedVideosCache[videoId];
    }
    return null;
  }

  void addRecommendedVideoToCache(String videoId, Widget widget) {
    _addRecommendedVideoToCache(videoId, widget);
  }

  // LRU cache management for channels
  void _addChannelToCache(String channelId, Channel channel) {
    if (_channelCache.containsKey(channelId)) {
      // Update existing entry
      _channelCacheOrder.remove(channelId);
    } else if (_channelCache.length >= _maxChannelCacheSize) {
      // Remove least recently used
      final oldestKey = _channelCacheOrder.removeAt(0);
      _channelCache.remove(oldestKey);
    }
    
    _channelCache[channelId] = channel;
    _channelCacheOrder.add(channelId);
  }

  // LRU cache management for recommended videos
  void _addRecommendedVideoToCache(String videoId, Widget widget) {
    if (_recommendedVideosCache.containsKey(videoId)) {
      // Update existing entry
      _recommendedVideosCacheOrder.remove(videoId);
    } else if (_recommendedVideosCache.length >= _maxRecommendedVideosCache) {
      // Remove least recently used
      final oldestKey = _recommendedVideosCacheOrder.removeAt(0);
      _recommendedVideosCache.remove(oldestKey);
    }
    
    _recommendedVideosCache[videoId] = widget;
    _recommendedVideosCacheOrder.add(videoId);
  }

  /// Cache channel data from videos without making API calls
  /// This is much faster than fetching channels individually
  void cacheChannelsFromVideos(List<Video> videos) {
    for (final video in videos) {
      // Only cache if we have the channel data and it's not already cached
      if (video.channelID.isNotEmpty &&
          video.channelName.isNotEmpty &&
          !_channelCache.containsKey(video.channelID)) {
        // Create a minimal Channel object from video data
        final channel = Channel(
          id: video.channelID,
          channelName: video.channelName,
          profileurl: video.channelImage ?? '',
          fakeSubscribers: video.channelSubscriberCount ?? 0,
        );
        _addChannelToCache(video.channelID, channel);
      }
    }
  }

  // Manual cache cleanup methods
  void clearChannelCache() {
    _channelCache.clear();
    _channelCacheOrder.clear();
  }

  void clearRecommendedVideosCache() {
    _recommendedVideosCache.clear();
    _recommendedVideosCacheOrder.clear();
  }

  void clearAllCaches() {
    clearChannelCache();
    clearRecommendedVideosCache();
  }

  // Get cache statistics for debugging
  Map<String, int> getCacheStats() {
    return {
      'channelCacheSize': _channelCache.length,
      'recommendedVideosCacheSize': _recommendedVideosCache.length,
    };
  }

  // ==================== Comment Management Methods ====================

  /// Load comments for the current video
  Future<void> loadComments({bool refresh = false}) async {
    if (video?.id == null) {
      debugPrint('Cannot load comments: video ID is null');
      return;
    }

    if (isLoadingComments) {
      debugPrint('Already loading comments, skipping...');
      return;
    }

    if (!refresh && !hasMoreComments) {
      debugPrint('No more comments to load');
      return;
    }

    isLoadingComments = true;
    notifyListeners();

    try {
      if (refresh) {
        _currentCommentsPage = 1;
        comments.clear();
        hasMoreComments = true;
      }

      final response = await _commentRepository.getCommentsForVideo(
        video!.id!,
        page: _currentCommentsPage,
        perPage: 20,
      );

      if (refresh) {
        comments = response.items;
      } else {
        comments.addAll(response.items);
      }

      hasMoreComments = response.hasMore;
      _currentCommentsPage++;

      debugPrint('Loaded ${response.items.length} comments, total: ${comments.length}');
    } catch (e) {
      debugPrint('Error loading comments: $e');
      Methods.showToast(message: 'Failed to load comments');
    } finally {
      isLoadingComments = false;
      notifyListeners();
    }
  }

  /// Post a new comment on the current video
  Future<bool> postComment(String commentText) async {
    if (video?.id == null) {
      Methods.showToast(message: 'Cannot post comment: video not loaded');
      return false;
    }

    if (commentText.trim().isEmpty) {
      Methods.showToast(message: 'Comment cannot be empty');
      return false;
    }

    try {
      final newComment = await _commentRepository.createComment(
        videoId: video!.id!,
        commentText: commentText.trim(),
      );

      // Add new comment to the beginning of the list
      comments.insert(0, newComment);
      notifyListeners();

      Methods.showToast(message: 'Comment posted successfully');
      return true;
    } catch (e) {
      debugPrint('Error posting comment: $e');
      Methods.showToast(message: e.toString().replaceAll('Exception: ', ''));
      return false;
    }
  }

  /// Reply to an existing comment
  Future<bool> replyToComment(String commentId, String replyText) async {
    if (replyText.trim().isEmpty) {
      Methods.showToast(message: 'Reply cannot be empty');
      return false;
    }

    try {
      final reply = await _commentRepository.replyToComment(
        commentId: commentId,
        commentText: replyText.trim(),
      );

      // Add reply to comments list (it's a top-level comment that references the parent)
      comments.insert(0, reply);
      notifyListeners();

      Methods.showToast(message: 'Reply posted successfully');
      return true;
    } catch (e) {
      debugPrint('Error posting reply: $e');
      Methods.showToast(message: e.toString().replaceAll('Exception: ', ''));
      return false;
    }
  }

  /// Update an existing comment
  Future<bool> updateComment(String commentId, String newText) async {
    if (newText.trim().isEmpty) {
      Methods.showToast(message: 'Comment cannot be empty');
      return false;
    }

    try {
      final updatedComment = await _commentRepository.updateComment(
        commentId: commentId,
        commentText: newText.trim(),
      );

      // Update comment in list
      final index = comments.indexWhere((c) => c.id == commentId);
      if (index != -1) {
        comments[index] = updatedComment;
        notifyListeners();
      }

      Methods.showToast(message: 'Comment updated successfully');
      return true;
    } catch (e) {
      debugPrint('Error updating comment: $e');
      Methods.showToast(message: e.toString().replaceAll('Exception: ', ''));
      return false;
    }
  }

  /// Delete a comment
  Future<bool> deleteComment(String commentId) async {
    try {
      final success = await _commentRepository.deleteComment(commentId);

      if (success) {
        // Remove comment from list
        comments.removeWhere((c) => c.id == commentId);
        notifyListeners();

        Methods.showToast(message: 'Comment deleted successfully');
        return true;
      }

      return false;
    } catch (e) {
      debugPrint('Error deleting comment: $e');
      Methods.showToast(message: e.toString().replaceAll('Exception: ', ''));
      return false;
    }
  }

  /// Toggle like/unlike on a comment
  Future<void> toggleCommentLike(String commentId) async {
    try {
      final result = await _commentRepository.toggleLike(commentId);

      // Update comment in list - simply refresh the like status
      // The backend returns is_liked flag that reflects current state
      final index = comments.indexWhere((c) => c.id == commentId);
      if (index != -1) {
        // Note: The Comment model's likedBy list is managed by the backend
        // We just need to notify listeners to refresh UI
        notifyListeners();
      }

      debugPrint('Comment ${result.isLiked ? "liked" : "unliked"}, total likes: ${result.likeCount}');
    } catch (e) {
      debugPrint('Error toggling comment like: $e');
      Methods.showToast(message: 'Failed to update like');
    }
  }

  /// Get replies for a specific comment
  Future<List<Comment>> getRepliesForComment(String commentId) async {
    try {
      final response = await _commentRepository.getRepliesForComment(
        commentId,
        page: 1,
        perPage: 50,
      );

      return response.items;
    } catch (e) {
      debugPrint('Error loading replies: $e');
      Methods.showToast(message: 'Failed to load replies');
      return [];
    }
  }

  /// Clear comments (useful when changing videos)
  void clearComments() {
    comments.clear();
    _currentCommentsPage = 1;
    hasMoreComments = true;
    isLoadingComments = false;
    notifyListeners();
  }
}
