import 'dart:async';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
import 'package:jewtubefirestore/widgets/recommended_video_thumbnail.dart';
import 'package:provider/provider.dart';

class RecommendedVideosListView extends StatefulWidget {
  final Video currentVideoPlaying;
  final Channel currentChannel;
  final Function(BuildContext context, Video, Channel) onPlay;
  final Function(Video, Channel) onDelete;

  const RecommendedVideosListView({
    required this.currentVideoPlaying,
    required this.currentChannel,
    required this.onPlay,
    required this.onDelete,
    Key? key,
  }) : super(key: key);

  @override
  State<RecommendedVideosListView> createState() => _RecommendedVideosListViewState();
}

class _RecommendedVideosListViewState extends State<RecommendedVideosListView> {
  bool _isLoadingFirstTime = true;
  List<Video> _cachedVideosList = [];
  ViewState _lastState = ViewState.Idle;

  @override
  void initState() {
    super.initState();
    Future.delayed(const Duration(seconds: 1), () {
      if (mounted) {
        setState(() => _isLoadingFirstTime = false);
      }
    });
  }

  void _handlePlay(BuildContext context, Video video, Channel channel) {
    widget.onPlay(context, video, channel);
  }

  @override
  Widget build(BuildContext context) {
    return Selector<VideoPlayViewModel, ({ViewState state, List<Video> videos})>(
      selector: (_, model) => (
      state: model.state,
      videos: model.recommendedVideosList,
      ),
      shouldRebuild: (previous, next) {
        // Only rebuild if state changes or video list actually changes
        return previous.state != next.state ||
            previous.videos.length != next.videos.length ||
            !_listsEqual(previous.videos, next.videos);
      },
      builder: (context, data, child) {
        if (data.state == ViewState.Busy || _isLoadingFirstTime) {
          return const Padding(
            padding: EdgeInsets.all(16),
            child: Center(child: spinkitcircle),
          );
        }

        // Cache the filtered list to avoid recalculating
        if (_lastState != data.state || !_listsEqual(_cachedVideosList, data.videos)) {
          _cachedVideosList = data.videos
              .where((video) => widget.currentVideoPlaying.id != video.id)
              .toList();
          _lastState = data.state;
        }

        return ListView.builder(
          shrinkWrap: true,
          physics: const ScrollPhysics(),
          itemCount: _cachedVideosList.length,
          addAutomaticKeepAlives: false,
          addRepaintBoundaries: true,
          itemBuilder: (context, index) {
            final video = _cachedVideosList[index];
            return OptimizedVideoItem(
              key: ValueKey(video.id),
              video: video,
              onPlay: _handlePlay,
              onDelete: widget.onDelete,
            );
          },
        );
      },
    );
  }

  bool _listsEqual(List<Video> list1, List<Video> list2) {
    if (list1.length != list2.length) return false;
    for (int i = 0; i < list1.length; i++) {
      if (list1[i].id != list2[i].id) return false;
    }
    return true;
  }
}

// Separate widget to isolate rebuilds per item
class OptimizedVideoItem extends StatefulWidget {
  final Video video;
  final Function(BuildContext context, Video, Channel) onPlay;
  final Function(Video, Channel) onDelete;

  const OptimizedVideoItem({
    required this.video,
    required this.onPlay,
    required this.onDelete,
    Key? key,
  }) : super(key: key);

  @override
  State<OptimizedVideoItem> createState() => _OptimizedVideoItemState();
}

class _OptimizedVideoItemState extends State<OptimizedVideoItem> {
  Channel? _cachedChannel;
  Widget? _cachedWidget;
  String? _lastChannelId;

  @override
  Widget build(BuildContext context) {
    return Selector<VideoPlayViewModel, Channel?>(
      selector: (_, model) => model.getChannelFromCache(widget.video.channelID),
      shouldRebuild: (previous, next) => previous?.id != next?.id,
      builder: (context, cachedChannel, child) {
        if (cachedChannel != null) {
          return _buildCachedVideoItem(context, cachedChannel);
        }

        return FutureBuilder<Channel>(
          key: ValueKey(widget.video.channelID),
          future: context.read<VideoPlayViewModel>().getChannelWithCache(widget.video.channelID),
          builder: (context, snapshot) {
            if (!snapshot.hasData) {
              return const SizedBox.shrink();
            }
            return _buildCachedVideoItem(context, snapshot.data!);
          },
        );
      },
    );
  }

  Widget _buildCachedVideoItem(BuildContext context, Channel channel) {
    // Cache the widget if channel hasn't changed
    if (_cachedWidget == null || _lastChannelId != channel.id) {
      _cachedChannel = channel;
      _lastChannelId = channel.id;

      _cachedWidget = RecommendedVideoItemWidget(
        video: widget.video,
        onDeletePressed: (_) {
          Methods.showAlertDialog(
            context: context,
            dialog: CustomAlertDialog(
              content: 'Are you sure you want to delete this video?',
              onConfirmClick: () {
                Navigator.pop(context);
                widget.onDelete(widget.video, channel);
              },
            ),
          );
        },
        onEditPressed: (video) => context.read<VideoPlayViewModel>().editVideo(context, video),
        onPlay: () => widget.onPlay(context, widget.video, channel),
      );
    }

    return Container(
      padding: const EdgeInsets.only(top: 16),
      child: _cachedWidget,
    );
  }
}