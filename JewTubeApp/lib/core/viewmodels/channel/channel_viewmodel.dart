import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/extension.dart';
import 'package:jewtubefirestore/core/enum/uploadFileType.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:provider/provider.dart';
import '../../services/base_model.dart';

class CreateChannelViewModel extends BaseModel {
  final IChannelRepository _channelRepository;

  CreateChannelViewModel(this._channelRepository);

  // Keep Firebase for createChannel (write operation - Week 8+)

  List<Channel>? channelsList;
  List<Channel>? subscribedChannelList;
  List<Video>? subscribedChannelVideosList = [];

  bool isRefresh = false;

  /// This will load all channels list for admin to upload videos too
  loadChannelList() async {
    try {
      debugPrint("[API] Loading channels list");

      // Use API to load all channels
      final response = await _channelRepository.getChannels(
        page: 1,
        perPage: 100, // Load many for admin dropdown
      );

      channelsList = response.items;
      debugPrint("[API] Loaded ${channelsList?.length ?? 0} channels");
    } on ApiException catch (e) {
      debugPrint('[API] Error loading channels list: ${e.message}');
      channelsList = [];
    } catch (e) {
      debugPrint('loadChannelList Exception: $e');
      channelsList = [];
    }
    notifyListeners();
  }

  loadSubscribedChannelData(context) async {
    setState(ViewState.Busy);
    try {
      debugPrint("[API] Loading subscription feed");

      // Use API to load subscription feed (videos from subscribed channels)
      final response = await _channelRepository.getSubscriptionFeed(
        page: 1,
        perPage: 50, // Load 50 videos from subscription feed
      );

      subscribedChannelVideosList = response.items;
      debugPrint("[API] Loaded ${subscribedChannelVideosList?.length ?? 0} subscription videos");

    } on ApiException catch (e) {
      debugPrint('[API] Error loading subscription feed: ${e.message}');
      subscribedChannelVideosList = [];
    } catch (e) {
      debugPrint('loadSubscribedChannelData Exception: $e');
      subscribedChannelVideosList = [];
    }

    setState(ViewState.Idle);
  }

  Future<Channel?> createChannel(context,
      {required String channelName, PlatformFile? imagefile}) async {
    try {
      debugPrint('[API] Creating channel: $channelName');
      setState(ViewState.Busy);

      // Create channel via API (handles S3 upload on backend)
      final channel = await _channelRepository.createChannel(
        channelName: channelName,
        avatarPath: imagefile?.path,
      );

      debugPrint('[API] Channel created successfully: ${channel.id}');

      // Add to local list
      channelsList?.add(channel);
      notifyListeners();

      setState(ViewState.Idle);
      return channel;
    } on ApiException catch (e) {
      debugPrint('[API] Error creating channel: ${e.message}');
      setState(ViewState.Idle);
      rethrow;
    } catch (e) {
      debugPrint('[API] Unexpected error creating channel: $e');
      setState(ViewState.Idle);
      rethrow;
    }
  }

  // Future<Channel> createChannelByOwner(context,
  //     {required Channel channel, PlatformFile? imagefile}) async {
  //   //Ref
  //   final db = FirebaseFirestore.instance;
  //   final channelDocRef = db.collection("channels").doc();
  //   channel.id = channelDocRef.id;

  //   //Upload to storage
  //   String? downloadUrl;
  //   if (imagefile != null) {
  //     downloadUrl = await database.uploadFileToAWS(
  //       imagefile.path!,
  //       DateTime.now().millisecondsSinceEpoch.toString(), //channelDocRef.id,
  //       channelDocRef.id,
  //       fileType: UploadFileType.avatar,
  //       extension: FileExtension.png,
  //     );
  //   }

  //   if (downloadUrl != null) channel.profileurl = downloadUrl;
  //   channel.ownerID =
  //       Provider.of<AppUser>(context, listen: false).reference.id ??
  //           FirebaseAuth.instance.currentUser?.uid;

  //   await channelDocRef.set(channel.toMap());

  //   channelsList?.add(channel);
  //   notifyListeners();
  //   return channel;
  // }

  /// Delete channel via API
  deleteChannel(Channel channel) async {
    // TODO: Implement with channel repository
    // await _channelRepository.deleteChannel(channel.id!);
    debugPrint('deleteChannel needs channel repository implementation');
    channelsList!.remove(channel);
    notifyListeners();
  }

  clearSubscribedChannelsData() {
    subscribedChannelList = null;
    subscribedChannelVideosList = [];
  }

  // // Channel Admin Control
  // void rejectChannel(context, Channel channel) async {
  //   bool result = await database.rejectChannelStatus(channel);

  //   Navigator.pop(context);

  //   if (!result) {
  //     Methods.showSnackbar(context, message: 'Failed to update channel status');
  //   } else {
  //     Methods.showSnackbar(context, message: 'Channel Approved Successfully');
  //   }
  // }
}
