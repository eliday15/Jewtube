import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';

class ReviewChannelViewModel extends BaseModel {
  ReviewStatus reviewStatus = ReviewStatus.underreview;
  String search = "";

  // TODO: Replace with channel repository query
  // This should be replaced with API call for filtered channels
  // Example: _channelRepository.getChannelsByStatus(reviewStatus, search: search)
  // For now, this getter is disabled
  dynamic get queryChannelsWithoutCreatedAt {
    debugPrint('queryChannelsWithoutCreatedAt needs channel repository implementation');
    return null;
  }

  void applyFilter(ReviewStatus reviewStatus) {
    this.reviewStatus = reviewStatus;
    notifyListeners();
  }

  void applySearch(String search) {
    this.search = search;
    notifyListeners();
  }

  void updateChannelStatus(context, Channel channel) async {
    // TODO: Implement with channel repository
    // bool result = await _channelRepository.updateChannelStatus(channel.id!, channel.status);
    debugPrint('updateChannelStatus needs channel repository implementation');

    Navigator.pop(context);
    Navigator.pop(context);

    // For now, show error message since functionality is not yet implemented
    Methods.showSnackbar(context, message: 'Channel status update not yet implemented');
  }

  void deleteChannel(context, Channel channel) async {
    try {
      // TODO: Implement with channel repository
      // await _channelRepository.deleteChannel(channel.id!);
      debugPrint('deleteChannel needs channel repository implementation');

      Methods.showSnackbar(context, message: 'Channel deletion not yet implemented');
    } catch (e) {
      debugPrint("deleteChannel Exc: " + e.toString());
      Methods.showSnackbar(context, message: 'Failed to delete channel');
    }

    Navigator.pop(context);
  }
}
