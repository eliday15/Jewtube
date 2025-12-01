import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/screens/home/local_widgets/subscribewidget.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';

import '../core/viewmodels/homeviewmodel.dart';

class VideoItemView extends StatefulWidget {
  final Video video;
  final VoidCallback onPlay;
  // final VoidCallback onSubscribe; //subscribe is managed inside this widget
  final Function(Video) onDeletePressed;
  final Function(Video)? onChannelAvatarClick;
  final bool isSubscriptionBtnVisible;

  const VideoItemView({
    required this.video,
    required this.onPlay,
    // this.onSubscribe,
    required this.onDeletePressed,
    this.onChannelAvatarClick,
    this.isSubscriptionBtnVisible = true,
  });

  @override
  _VideoItemViewState createState() => _VideoItemViewState(video);
}

class _VideoItemViewState extends State<VideoItemView> {
  Video videoModel;
  _VideoItemViewState(this.videoModel);
  late double width;

  @override
  void initState() {
    super.initState();

    final HomeViewModel homeViewModel =
    Provider.of<HomeViewModel>(context, listen: false);

    // Set random views to video
    if (widget.video.views == null || widget.video.views! < 500) {
      final views = homeViewModel.addRandomViewsToVideo(widget.video.id!);
      setState(() {
        widget.video.views = views;
      });
    }
  }

  @override
  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        width = constraints.maxWidth;

        return Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            buildThumbnail(),
            videoBottomView(),
          ],
        );
      },
    );
  }

  Widget buildThumbnail() {
    return Stack(
      children: [
        GestureDetector(
          child: ClipRRect(
            borderRadius: BorderRadius.circular(0.0),
            child: AspectRatio(
              aspectRatio: 16 / 9,
              child: Stack(
                children: [
                  CachedNetworkImage(
                    fit: BoxFit.cover,
                    width: width,
                    imageUrl: AWSPath.thumbnailFromVideoData(videoModel),
                    memCacheWidth: (width * MediaQuery.of(context).devicePixelRatio).toInt(),
                    memCacheHeight: ((width * 9/16) * MediaQuery.of(context).devicePixelRatio).toInt(),
                    maxHeightDiskCache: 600,
                    maxWidthDiskCache: 1066,
                    fadeInDuration: Duration.zero,
                    placeholderFadeInDuration: Duration.zero,
                    errorWidget: (context, url, error) => Container(
                      color: Colors.grey.shade800,
                      child: Center(
                        child: Icon(
                          videoModel.isAudioOnly ? Icons.headphones : Icons.error,
                          size: 64,
                          color: videoModel.isAudioOnly ? Colors.white70 : Colors.white,
                        ),
                      ),
                    ),
                    placeholder: (context, url) => Container(
                      color: Colors.grey.shade300,
                    ),
                  ),
                  Positioned(
                    bottom: 0,
                    left: 0,
                    child: Container(
                      color: MyColors.watchTimeColor,
                      height: 6,
                      width: getVideoWatchLineWidth(videoModel, videoViewWidth: width),
                    ),
                  ),
                ],
              ),
            ),
          ),
          onTap: widget.onPlay,
        ),
        if (widget.video.videoduration != null)
          Positioned(
            bottom: 0.0,
            right: 0.0,
            child: Container(
              color: Colors.black,
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
              child: Text(
                Methods.secondsToHMS(videoModel.videoduration!),
                style: TextStyle(color: Colors.white, fontSize: 12),
              ),
            ),
          ),
      ],
    );
  }

  Widget videoBottomView() {
    String? channelImageurl = widget.video.channelImage;
    return Padding(
      padding: const EdgeInsets.all(8.0),
      child: Container(
        width: width,
        child: Row(
          children: <Widget>[
            // Channel avatar
            GestureDetector(
              onTap: () => widget.onChannelAvatarClick != null
                  ? widget.onChannelAvatarClick!(widget.video)
                  : null,
              child: CircleAvatar(
                radius: 27,
                backgroundColor: Colors.white,
                backgroundImage: (channelImageurl == null || channelImageurl == "")
                    ? AssetImage("assets/no_img.png")
                    : CachedNetworkImageProvider(
                  AWSPath.channelAvatarURL(
                    widget.video.channelID,
                    avatarUrl: widget.video.channelImage,
                  ),
                  maxHeight: 200,
                  maxWidth: 200,
                ) as ImageProvider,
              ),
            ),
            // Video title and channel name
            Expanded(
              child: Padding(
                padding: const EdgeInsets.only(top: 8.0, left: 14, bottom: 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      widget.video.videoTitle,
                      style: TextStyle(fontWeight: FontWeight.bold),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    SizedBox(height: 4),
                    Row(
                      children: [
                        Text(
                          widget.video.channelName,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(fontSize: 12.0),
                        ),
                        Spacer(), // Spacer to push views count to the right
                        Text(
                          "Views: ${widget.video.views}",
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(fontSize: 12.0),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            // Subscription button or delete icon
            widget.isSubscriptionBtnVisible
                ? AppData.isAdmin
                ? IconButton(
              icon: Icon(Icons.delete, color: Colors.red),
              onPressed: () => widget.onDeletePressed(widget.video),
            )
                : SubscribeWidget(channelID: widget.video.channelID)
                : Container(width: 0, height: 0)
          ],
        ),
      ),
    );
  }
}
