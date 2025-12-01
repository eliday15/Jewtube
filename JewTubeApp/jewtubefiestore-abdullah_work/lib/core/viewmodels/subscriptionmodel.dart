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

  // Pagination state for API
  int _currentPage = 1;
  bool _hasMoreData = true;

  loadSubscribedChannelsList(BuildContext context,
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
