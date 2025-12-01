import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/channelpagemodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jiffy/jiffy.dart';
import 'package:provider/provider.dart';

import '../core/model/channel.dart';
import '../core/viewmodels/homeviewmodel.dart';
import 'alertdialogs/CustomAlertDialog.dart';
import 'status_container_widget.dart';

class RecommendedVideoItemWidget extends StatefulWidget {
  final Video video;
  final VoidCallback onPlay;
  // final VoidCallback onSubscribe; //subscribe is managed inside this widget
  final Function(Video) onDeletePressed;
  final Function(Video) onEditPressed;

  const RecommendedVideoItemWidget({
    required this.video,
    required this.onPlay,
    // this.onSubscribe,
    required this.onDeletePressed,
    required this.onEditPressed,
  });

  @override
  _RecommendedVideoItemWidgetState createState() =>
      _RecommendedVideoItemWidgetState();
}

class _RecommendedVideoItemWidgetState
    extends State<RecommendedVideoItemWidget> {
  double width = 160;

  @override
  Widget build(BuildContext context) {
    final homeViewModel = Provider.of<HomeViewModel>(context, listen: false);
    if (widget.video.views == null || widget.video.views! < 500) {
      final views = homeViewModel.addRandomViewsToVideo(widget.video.id!);
      widget.video.views = views;
    }

    return Container(
      // color: Colors.yellow.withOpacity(0.2),
      margin: EdgeInsets.symmetric(horizontal: 16),
      child: GestureDetector(
        onTap: widget.onPlay ,
        child: Row(
          children: <Widget>[
            //thumbnail
            Stack(
              children: [
                Container(
                  color: Colors.transparent,
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(8.0),
                    child: CachedNetworkImage(
                      fit: BoxFit.cover,
                      width: width,
                      height: 90,
                      imageUrl: AWSPath.thumbnailFromVideoData(widget.video),
                      errorWidget: (context, url, error) => Icon(Icons.error),
                    ),
                  ),
                ),
                //Video Duration
                Positioned(
                  bottom: 0.0,
                  right: 0.0,
                  child: widget.video.videoduration != null
                      ? Container(
                    color: Colors.black,
                    child: Padding(
                      padding: const EdgeInsets.only(
                          left: 8.0, right: 8.0, top: 5.0, bottom: 5.0),
                      child: Text(
                        Methods.secondsToHMS(
                            widget.video.videoduration!),
                        style: TextStyle(
                            color: Colors.white, fontSize: 12.0),
                      ),
                    ),
                  )
                      : Container(width: 0, height: 0),
                ),

                // Video Watch Duration RedLine
                Positioned(
                  bottom: 0,
                  left: 0,
                  // right: 0,
                  child: SizedBox(
                    child: Container(
                      color: MyColors.watchTimeColor,
                      height: 6,
                      width: getVideoWatchLineWidth(widget.video,
                          videoViewWidth: width),
                    ),
                  ),
                ),
              ],
            ),
            //video title
            SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start, // Aligns text to the start of the column
                children: [
                  Text(
                    widget.video.videoTitle,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 14.0, // Adjust the font size as needed
                    ),
                  ),
                  Text(
                    "Views: ${widget.video.views}",
                    style: TextStyle(
                      fontSize: 10.0, // Adjust the font size as needed
                    ),
                  ),
                ],
              ),
            ),
            SizedBox(width: 8.0),
            AppData.isAdmin
                ? InkWell(
              highlightColor: Colors.transparent,
              onTap: () => widget.onDeletePressed(widget.video),
              child: Container(
                padding: EdgeInsets.all(2),
                child: Icon(Icons.delete, color: Colors.red),
              ),
            )
                : Container(),
            SizedBox(width: 6.0),
            AppData.isAdmin
                ? InkWell(
              highlightColor: Colors.transparent,
              onTap: () => widget.onEditPressed(widget.video),
              child: Container(
                padding: EdgeInsets.only(left: 2, top: 2, bottom: 2),
                child: Icon(Icons.edit, color: Colors.blue),
              ),
            )
                : Container()
          ],
        ),
      ),
    );
  }
}

class VideoItemWidget3 extends StatelessWidget {
  final Video video;
  final Channel channel;
  final bool showIconMore;
  final EdgeInsets? margin;
  final bool approving;
  final bool isFromHome;

  const VideoItemWidget3({
    required this.video,
    required this.channel,
    this.margin,
    this.showIconMore = true,
    this.approving = false,
    this.isFromHome = false,
  });

  @override
  Widget build(BuildContext context) {
    // Set random views to video
    final homeViewModel = Provider.of<HomeViewModel>(context, listen: false);
    if (video.views == null || video.views! < 500) {
      final views = homeViewModel.addRandomViewsToVideo(video.id!);
      video.views = views;
    }

    final videoModelService =
    Provider.of<VideoPlayViewModel>(context, listen: false);

    var videoWidth = 160.0;

    return GestureDetector(
      onTap: () {
        videoModelService.playVideoFromAnyScreen(context, video: video, channel: channel);

        if (isFromHome) {
          Navigator.of(context).pop();
        }
        else {
          Navigator.of(context, rootNavigator: true).pop();
        }
      },
      child: Container(
        margin: margin ?? EdgeInsets.only(left: 24),
        height: 105,
        child: Row(
          mainAxisAlignment: MainAxisAlignment.start,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Stack(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(8.0),
                  child: CachedNetworkImage(
                    fit: BoxFit.cover,
                    width: videoWidth,
                    height: 90,
                    imageUrl: AWSPath.thumbnailFromVideoData(video),
                    placeholder: (context, url) =>
                        Container(color: MyColors.lightGreyColor),
                    errorWidget: (context, url, error) =>
                        Center(child: Icon(Icons.error)),
                  ),
                ),
                //Video Duration
                Positioned(
                  bottom: 0.0,
                  right: 0.0,
                  child: video.videoduration != null
                      ? Container(
                    color: Colors.black,
                    child: Padding(
                      padding: const EdgeInsets.only(
                          left: 8.0, right: 8.0, top: 5.0, bottom: 5.0),
                      child: Text(
                        Methods.secondsToHMS(video.videoduration!),
                        style: TextStyle(
                            color: Colors.white, fontSize: 12.0),
                      ),
                    ),
                  )
                      : Container(width: 0, height: 0),
                ),

                // Video Watch Duration RedLine
                Positioned(
                  bottom: 0,
                  left: 0,
                  // right: 0,
                  child: SizedBox(
                    child: Container(
                      color: MyColors.watchTimeColor,
                      height: 6,
                      width: getVideoWatchLineWidth(video,
                          videoViewWidth: videoWidth),
                    ),
                  ),
                ),
              ],
            ),
            SizedBox(width: 14),
            Expanded(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Visibility(
                        visible: !video.isPublic,
                        child: Padding(
                          padding: const EdgeInsets.only(bottom: 6.0),
                          child: StatusContainer(
                            text: reviewStatusToSpaceString(
                                ReviewStatus.underreview),
                            textColor:
                            MyColors.statusColor(ReviewStatus.underreview),
                            backgroundColor: MyColors
                                .statusColor(ReviewStatus.underreview)
                                .withOpacity(0.2),
                          ),
                        ),
                      ),
                      Text(
                        video.videoTitle,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: 16,
                          fontWeight: FontWeight.w400,
                        ),
                      ),
                      SizedBox(height: 4.0),
                      Text(
                        video.uploadTime != null 
                            ? '${Jiffy.parse(video.uploadTime.toString()).fromNow()}'
                            : 'Recently',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          color: MyColors.greyColor,
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
                  Spacer(),
                  if (video.isPublic)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 14.0),
                      child: Text(
                        "Views: ${video.views}",
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontFamily: 'Poppins',
                          color: MyColors.greyColor,
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ),
                ],
              ),
            ),
            SizedBox(width: 6),
            Visibility(
              visible: showIconMore,
              child: IconButton(
                onPressed: () => showModalBottomSheet(
                  context: context,
                  elevation: 0,
                  backgroundColor: Colors.transparent,
                  builder: (c) {
                    debugPrint("videoID isPublic: ${video.isPublic}");
                    return ReviewVideoModalView(
                      isEditMode: video.isPublic || !AppData.isAdmin,
                      onTile1Tap: () async {
                        if (video.isPublic || !AppData.isAdmin) {
                          videoModelService.editVideo(context, video);
                        } else {
                          video.isPublic = true;

                          late String message;
                          // approve the video
                          // TODO: Implement via API
                          // final result = await _videoRepository.markVideoPublic(video.id!);
                          debugPrint('Mark video public not yet implemented');
                          message = 'Video approval temporarily disabled';
                          final result = false;

                          final algolia = AppData.algolia;
                          final index = algolia.instance.index('all_videos');
                          await index.addObject(video.toJson());

                          Navigator.pop(context);
                          Methods.showSnackbar(context, message: message);
                        }
                      },
                      onTile2Tap: () => onDeleteVideo(context, video),
                    );
                  },
                ),
                icon: Icon(Icons.more_vert),
              ),
            ),
          ],
        ),
      ),
    );
  }

  onDeleteVideo(context, Video video) {
    Methods.showAlertDialog(
      context: context,
      dialog: CustomAlertDialog(
        content: 'Are you sure you want to delete this video',
        onConfirmClick: () async {
          if (video.isPublic) {
            // run this when on Channel View
            Provider.of<ChannelViewModel>(context, listen: false)
                .deleteVideo(context, video: video);
          } else {
            // TODO: Implement via API
            // await _videoRepository.deleteVideo(video.id!);
            debugPrint('Video deletion not yet implemented for non-public videos');
          }

          // Navigator.pop(context);
          Navigator.pop(context);
          // Navigator.of(context, rootNavigator: true).pop();
          Navigator.of(context, rootNavigator: true).pop();
        },
      ),
    );
  }
}

class ReviewVideoModalView extends StatelessWidget {
  final bool isEditMode;

  /// Edit or Approve Button
  final VoidCallback? onTile1Tap;

  /// Delete or Reject Button
  final VoidCallback onTile2Tap;
  const ReviewVideoModalView({
    this.isEditMode = true,
    required this.onTile1Tap,
    required this.onTile2Tap,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    debugPrint("isEditMode: $isEditMode");
    return SingleChildScrollView(
      child: Container(
        // height: 220,
        decoration: BoxDecoration(
          color: Theme.of(context).scaffoldBackgroundColor,
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(10.0),
            topRight: const Radius.circular(10.0),
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.all(16.0),
              child: Text(
                isEditMode ? 'Actions' : 'Change Status',
                style: TextStyle(fontWeight: FontWeight.w600, fontSize: 20.0),
              ),
            ),
            // Divider(),
            Column(
              children: [
                ListTile(
                  onTap: onTile1Tap,
                  leading: Icon(isEditMode ? Icons.edit : Icons.check_circle),
                  title: Text(isEditMode ? 'Edit' : 'Approve'),
                ),
                Divider(),
                ListTile(
                  onTap: onTile2Tap,
                  leading: Icon(Icons.cancel),
                  title: Text(isEditMode ? 'Delete' : 'Reject'),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
