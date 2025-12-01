import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
import 'package:jewtubefirestore/widgets/videoItemWidget.dart';
import 'package:provider/provider.dart';

import '../../../core/model/channel.dart';

class VideosListView extends StatefulWidget {
  final List<Video>? videosList;
  final List<Channel>? channelList;
  final Function(Video) onDeleteVideo;

  const VideosListView({
    required this.videosList,
    required this.channelList,
    required this.onDeleteVideo,
    Key? key,
  }) : super(key: key);

  @override
  State<VideosListView> createState() => _VideosListViewState();
}

class _VideosListViewState extends State<VideosListView> {
  Map<String, Channel> _channelMap = {};
  List<Video> _cachedVideosList = [];
  bool _isTablet = false;

  @override
  void initState() {
    super.initState();
    _buildChannelMap();
  }

  @override
  void didUpdateWidget(VideosListView oldWidget) {
    super.didUpdateWidget(oldWidget);

    // Only rebuild channel map if data actually changed
    if (widget.channelList != oldWidget.channelList) {
      _buildChannelMap();
    }

    if (widget.videosList != oldWidget.videosList) {
      _cachedVideosList = widget.videosList ?? [];
    }
  }

  void _buildChannelMap() {
    if (widget.channelList != null) {
      _channelMap = {
        for (final channel in widget.channelList!) channel.id: channel
      };
      _cachedVideosList = widget.videosList ?? [];
    }
  }

  @override
  Widget build(BuildContext context) {
    debugPrint('VideosListView rebuild');

    if (widget.videosList == null ||
        widget.videosList!.isEmpty ||
        widget.channelList == null ||
        widget.channelList!.isEmpty) {
      return const SizedBox.shrink();
    }

    // Cache screen width check to avoid multiple MediaQuery calls
    if (!_isTablet) {
      final screenWidth = MediaQuery.of(context).size.width;
      _isTablet = screenWidth >= 600;
    }

    if (_isTablet) {
      return _buildGridView();
    }

    return _buildListView();
  }

  Widget _buildGridView() {
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: _cachedVideosList.length,
      padding: const EdgeInsets.all(8),
      addAutomaticKeepAlives: false,
      addRepaintBoundaries: true,
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
        childAspectRatio: 4 / 3,
      ),
      itemBuilder: (context, index) {
        final video = _cachedVideosList[index];
        final channel = _channelMap[video.channelID];

        if (channel == null) return const SizedBox.shrink();

        return OptimizedVideoItem(
          key: ValueKey(video.id),
          video: video,
          channel: channel,
          onDeleteVideo: widget.onDeleteVideo,
          isSubscriptionBtnVisible: false,
        );
      },
    );
  }

  Widget _buildListView() {
    return ListView.builder(
      itemCount: _cachedVideosList.length,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      addAutomaticKeepAlives: false,
      addRepaintBoundaries: true,
      itemBuilder: (context, index) {
        final video = _cachedVideosList[index];
        final channel = _channelMap[video.channelID];

        if (channel == null) return const SizedBox.shrink();

        return Padding(
          padding: const EdgeInsets.symmetric(vertical: 10.0),
          child: Container(
            padding: const EdgeInsets.only(top: 16),
            child: OptimizedVideoItem(
              key: ValueKey(video.id),
              video: video,
              channel: channel,
              onDeleteVideo: widget.onDeleteVideo,
              isSubscriptionBtnVisible: false,
            ),
          ),
        );
      },
    );
  }
}

// Separate widget to isolate rebuilds and prevent Provider access on every rebuild
class OptimizedVideoItem extends StatefulWidget {
  final Video video;
  final Channel channel;
  final Function(Video) onDeleteVideo;
  final bool isSubscriptionBtnVisible;

  const OptimizedVideoItem({
    required this.video,
    required this.channel,
    required this.onDeleteVideo,
    required this.isSubscriptionBtnVisible,
    Key? key,
  }) : super(key: key);

  @override
  State<OptimizedVideoItem> createState() => _OptimizedVideoItemState();
}

class _OptimizedVideoItemState extends State<OptimizedVideoItem> {
  // Cache the callbacks to prevent recreation
  late final VoidCallback _onPlayCallback;
  late final void Function(Video) _onChannelAvatarCallback;
  late final void Function(Video) _onDeleteCallback;

  @override
  void initState() {
    super.initState();

    _onPlayCallback = () {
      Provider.of<VideoPlayViewModel>(context, listen: false)
          .playVideoFromAnyScreen(context, video: widget.video, channel: widget.channel);
    };

    _onChannelAvatarCallback = (video) => _moveToChannelPage(context, video: video);

    _onDeleteCallback = (video) => _showDeleteAlert(context, video);
  }

  @override
  Widget build(BuildContext context) {
    return VideoItemView(
      video: widget.video,
      onPlay: _onPlayCallback,
      onChannelAvatarClick: _onChannelAvatarCallback,
      onDeletePressed: _onDeleteCallback,
      isSubscriptionBtnVisible: widget.isSubscriptionBtnVisible,
    );
  }

  void _showDeleteAlert(BuildContext context, Video video) {
    Methods.showAlertDialog(
      context: context,
      dialog: CustomAlertDialog(
        content: 'Are you sure you want to delete this video?',
        onConfirmClick: () {
          Navigator.pop(context);
          widget.onDeleteVideo(video);
        },
      ),
    );
  }

  void _moveToChannelPage(BuildContext context, {required Video video}) {
    // Implement your channel page navigation here
    // This was missing from your original moveToChannelPage call
  }
}

// Alternative: If you want to keep it as StatelessWidget but optimize it
class OptimizedVideosListViewStateless extends StatelessWidget {
  final List<Video>? videosList;
  final List<Channel>? channelList;
  final Function(Video) onDeleteVideo;

  const OptimizedVideosListViewStateless({
    required this.videosList,
    required this.channelList,
    required this.onDeleteVideo,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    debugPrint('VideosListView rebuild');

    if (videosList == null || videosList!.isEmpty ||
        channelList == null || channelList!.isEmpty) {
      return const SizedBox.shrink();
    }

    // Build channel map once
    final channelMap = <String, Channel>{
      for (final channel in channelList!) channel.id: channel
    };

    final screenWidth = MediaQuery.of(context).size.width;
    final isTablet = screenWidth >= 600;

    if (isTablet) {
      return GridView.builder(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        itemCount: videosList!.length,
        padding: const EdgeInsets.all(8),
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          crossAxisSpacing: 12,
          mainAxisSpacing: 12,
          childAspectRatio: 4 / 3,
        ),
        itemBuilder: (context, index) {
          final video = videosList![index];
          final channel = channelMap[video.channelID];
          if (channel == null) return const SizedBox.shrink();

          return _CachedVideoItemWidget(
            key: ValueKey(video.id),
            video: video,
            channel: channel,
            onDeleteVideo: onDeleteVideo,
          );
        },
      );
    }

    return ListView.builder(
      itemCount: videosList!.length,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemBuilder: (context, index) {
        final video = videosList![index];
        final channel = channelMap[video.channelID];
        if (channel == null) return Container();

        return Padding(
          padding: const EdgeInsets.symmetric(vertical: 10.0),
          child: Container(
            padding: const EdgeInsets.only(top: 16),
            child: _CachedVideoItemWidget(
              key: ValueKey(video.id),
              video: video,
              channel: channel,
              onDeleteVideo: onDeleteVideo,
            ),
          ),
        );
      },
    );
  }
}

class _CachedVideoItemWidget extends StatelessWidget {
  final Video video;
  final Channel channel;
  final Function(Video) onDeleteVideo;

  const _CachedVideoItemWidget({
    required this.video,
    required this.channel,
    required this.onDeleteVideo,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return VideoItemView(
      video: video,
      onPlay: () {
        Provider.of<VideoPlayViewModel>(context, listen: false)
            .playVideoFromAnyScreen(context, video: video, channel: channel);
      },
      onChannelAvatarClick: (video) {
        // moveToChannelPage(context, video: video); // Implement this method
      },
      onDeletePressed: (video) => _showDeleteAlert(context, video),
      isSubscriptionBtnVisible: false,
    );
  }

  void _showDeleteAlert(BuildContext context, Video video) {
    Methods.showAlertDialog(
      context: context,
      dialog: CustomAlertDialog(
        content: 'Are you sure you want to delete this video?',
        onConfirmClick: () {
          Navigator.pop(context);
          onDeleteVideo(video);
        },
      ),
    );
  }
}