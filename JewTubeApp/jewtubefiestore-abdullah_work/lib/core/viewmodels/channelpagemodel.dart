import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/services/shared_pref_service.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';

class ChannelViewModel extends BaseModel {
  final IChannelRepository _channelRepository;

  ChannelViewModel(this._channelRepository);

  late String channelID;
  List<Video> channelVideoList = [];

  // Pagination state for API
  int _currentPage = 1;
  bool _hasMoreData = true;

  loadChannelVideosById({bool clearCachedData = false}) async {
    setState(ViewState.Busy);
    try {
      final selectedLanguages = SharedPreferencesService.instance.languageFilter;

      if (clearCachedData) {
        channelVideoList = [];
        _currentPage = 1;
        _hasMoreData = true;
      }

      debugPrint("[API] Loading channel videos for channelID: $channelID");
      debugPrint("[API] Selected languages: $selectedLanguages");
      debugPrint("[API] Current page: $_currentPage");

      // Use API to load channel videos with pagination
      final response = await _channelRepository.getChannelVideos(
        channelID,
        page: _currentPage,
        perPage: 20,
        // Note: Language filtering is handled server-side in the API
      );

      debugPrint("[API] Loaded ${response.items.length} videos from channel $channelID");
      debugPrint("[API] Has more videos: ${response.hasMore}");

      if (clearCachedData) {
        channelVideoList = response.items;
      } else {
        channelVideoList.addAll(response.items);
      }

      _hasMoreData = response.hasMore;
      if (response.items.isNotEmpty) {
        _currentPage++;
      }

    } on ApiException catch (e) {
      debugPrint('[API] Error loading channel videos: ${e.message}');
      // Don't clear the list on error, keep showing what we have
    } catch (e) {
      debugPrint('loadChannelVideosById Exception: $e');
    }
    setState(ViewState.Idle);
  }

  /// Check if there are more videos to load
  bool get hasMoreVideos => _hasMoreData;

  deleteVideo(context, {required Video video}) async {
    // TODO: Implement with video repository
    // await _videoRepository.deleteVideo(video.id!);
    debugPrint('deleteVideo needs video repository implementation');
    channelVideoList.remove(video);
    notifyListeners();
  }

  /// This method loads the Channel Videos list and loads channel data for loading subscriber count (All the other data is already attached with video Model)
  void moveToChannelPage(context, Video video, {bool isFromHome = true}) async {
    debugPrint('[API] moveToChannelPage for channel: ${video.channelID}');
    channelID = video.channelID;
    loadChannelVideosById(clearCachedData: true);

    try {
      // Load channel from API
      Channel channel = await _channelRepository.getChannelById(channelID);
      debugPrint("[API] Channel loaded successfully: ${channel.channelName}");
      debugPrint("Before push to OpenChannelRoute");

      Navigator.pushNamed(context, OpenChannelRoute, arguments: {
        'channel': channel,
        'isFromHome': isFromHome
      });
    } on ApiException catch (e) {
      debugPrint('[API] Error loading channel: ${e.message}');
      // Show error to user if channel can't be loaded
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load channel: ${e.message}')),
        );
      }
    } catch (e) {
      debugPrint('moveToChannelPage Exception: $e');
    }
  }

  moveToChannelPage2(context, Channel channel, {bool isFromHome = true}) async {
    debugPrint('moveToChannelPage1');
    channelID = channel.id;
    loadChannelVideosById(clearCachedData: true);

    Navigator.pushNamed(context, OpenChannelRoute, arguments: {
      'channel': channel,
      'isFromHome': isFromHome
    });
  }
}