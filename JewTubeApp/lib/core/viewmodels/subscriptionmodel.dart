import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/viewmodels/download_view_model.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:provider/provider.dart';

class SubscriptionViewModel extends BaseModel {
  final IChannelRepository _channelRepository;

  SubscriptionViewModel(this._channelRepository);

  List<Channel> subscribedChannelsList = [];
  List<Video> subscriptionFeedVideos = [];

  // Videos for a specific selected channel
  List<Video> selectedChannelVideos = [];
  String? _selectedChannelId;

  // Pagination state for channels
  int _currentPage = 1;
  bool _hasMoreData = true;

  // Pagination state for feed
  int _feedCurrentPage = 1;
  bool _hasMoreFeedData = true;

  // Pagination state for selected channel videos
  int _channelVideosPage = 1;
  bool _hasMoreChannelVideos = true;

  Future<void> loadSubscribedChannelsList(BuildContext context,
      {bool clearCachedData = false}) async {
    if (!clearCachedData) setState(ViewState.Busy);
    if (clearCachedData) {
      subscribedChannelsList = [];
      _currentPage = 1;
      _hasMoreData = true;
      setState(ViewState.Busy);
    }

    try {
      debugPrint("[API] Loading subscribed channels");
      debugPrint("[API] Current page: $_currentPage");

      // Use API to load subscribed channels with pagination
      final response = await _channelRepository.getSubscriptions(
        page: _currentPage,
        perPage: 20,
      );

      debugPrint("[API] Loaded ${response.items.length} subscribed channels");
      debugPrint("[API] Has more channels: ${response.hasMore}");

      if (clearCachedData) {
        subscribedChannelsList = response.items;
      } else {
        subscribedChannelsList.addAll(response.items);
      }

      _hasMoreData = response.hasMore;
      if (response.items.isNotEmpty) {
        _currentPage++;
      }

    } on ApiException catch (e) {
      debugPrint('[API] Error loading subscribed channels: ${e.message}');
      // Don't clear the list on error, keep showing what we have
    } catch (e) {
      debugPrint('loadSubscribedChannelsList Exception: $e');
    }

    setState(ViewState.Idle);
  }

  /// Check if there are more subscribed channels to load
  bool get hasMoreSubscribedChannels => _hasMoreData;

  /// Check if there are more feed videos to load
  bool get hasMoreFeedVideos => _hasMoreFeedData;

  /// Check if there are more videos for the selected channel
  bool get hasMoreChannelVideos => _hasMoreChannelVideos;

  /// Get current selected channel ID
  String? get selectedChannelId => _selectedChannelId;

  /// Load videos from a specific channel with pagination
  Future<void> loadChannelVideos(String channelId, {bool clearCachedData = false}) async {
    // If switching channels, always clear and reset
    if (_selectedChannelId != channelId) {
      clearCachedData = true;
    }

    if (clearCachedData) {
      selectedChannelVideos = [];
      _channelVideosPage = 1;
      _hasMoreChannelVideos = true;
      _selectedChannelId = channelId;
    }

    if (!_hasMoreChannelVideos) return;
    if (state == ViewState.Busy && !clearCachedData) return;

    setState(ViewState.Busy);

    try {
      debugPrint("[API] Loading videos for channel: $channelId");
      debugPrint("[API] Channel videos page: $_channelVideosPage");

      final response = await _channelRepository.getChannelVideos(
        channelId,
        page: _channelVideosPage,
        perPage: 10,
      );

      debugPrint("[API] Loaded ${response.items.length} channel videos");
      debugPrint("[API] Has more channel videos: ${response.hasMore}");

      if (clearCachedData || _channelVideosPage == 1) {
        selectedChannelVideos = response.items;
      } else {
        selectedChannelVideos.addAll(response.items);
      }

      _hasMoreChannelVideos = response.hasMore;
      if (response.items.isNotEmpty) {
        _channelVideosPage++;
      }

    } on ApiException catch (e) {
      debugPrint('[API] Error loading channel videos: ${e.message}');
    } catch (e) {
      debugPrint('loadChannelVideos Exception: $e');
    }

    setState(ViewState.Idle);
  }

  /// Clear selected channel and go back to feed view
  void clearSelectedChannel() {
    _selectedChannelId = null;
    selectedChannelVideos = [];
    _channelVideosPage = 1;
    _hasMoreChannelVideos = true;
    notifyListeners();
  }

  /// Load subscription feed (videos from all subscribed channels)
  Future<void> loadSubscriptionFeed({bool clearCachedData = false}) async {
    if (!clearCachedData && state == ViewState.Busy) return;

    if (clearCachedData) {
      subscriptionFeedVideos = [];
      _feedCurrentPage = 1;
      _hasMoreFeedData = true;
    }

    if (!_hasMoreFeedData) return;

    setState(ViewState.Busy);

    try {
      debugPrint("[API] Loading subscription feed");
      debugPrint("[API] Feed page: $_feedCurrentPage");

      final response = await _channelRepository.getSubscriptionFeed(
        page: _feedCurrentPage,
        perPage: 20,
      );

      debugPrint("[API] Loaded ${response.items.length} feed videos");
      debugPrint("[API] Has more feed: ${response.hasMore}");

      if (clearCachedData) {
        subscriptionFeedVideos = response.items;
      } else {
        subscriptionFeedVideos.addAll(response.items);
      }

      _hasMoreFeedData = response.hasMore;
      if (response.items.isNotEmpty) {
        _feedCurrentPage++;
      }

    } on ApiException catch (e) {
      debugPrint('[API] Error loading subscription feed: ${e.message}');
    } catch (e) {
      debugPrint('loadSubscriptionFeed Exception: $e');
    }

    setState(ViewState.Idle);
  }

  clearSubscribedChannelsData() {
    subscribedChannelsList.clear();
    notifyListeners();
  }

  loadSubscribedDownloadedList(
      BuildContext context, Channel videoChannel) async {
    final provider = Provider.of<DownloadViewModel>(context, listen: false);
    // await provider.loadDownloadedFilesList();

    for (int i = 0; i < videoChannel.recentVideosList.length; i++) {
      for (var task in provider.downloadTaskList!) {
        if (task.url == videoChannel.recentVideosList[i].videoURL) {
          /*videoChannel.recentVideosList[i].downloadProgress = task.progress;
          videoChannel.recentVideosList[i].downloadTaskStatus = task.status;
          videoChannel.recentVideosList[i].downloadTaskID = task.taskId;*/
        }
      }
    }
    setState(ViewState.Idle);
  }

  updateVideoRecordInSubscribedVideoList(Video video, Channel videoChannel) {
    int channelIndex = subscribedChannelsList.indexWhere((channel) {
      return channel.id == videoChannel.id;
    });
    int videoIndex = subscribedChannelsList[channelIndex]
        .recentVideosList
        .indexWhere((singleVideo) {
      return singleVideo.id == video.id;
    });
    subscribedChannelsList[channelIndex].recentVideosList[videoIndex] = video;
    print('index: ' + videoIndex.toString());
    notifyListeners();
  }
}
