import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:provider/provider.dart';

import '../../../core/model/channel.dart';
import '../../../core/viewmodels/homeviewmodel.dart';
import '../../../generated/l10n.dart';

class CustomVideosTile extends StatelessWidget {
  final Video video;
  final Channel channel;
  const CustomVideosTile({required this.video, required this.channel, Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    // Set random views to video
    final homeViewModel = Provider.of<HomeViewModel>(context, listen: false);
    if (video.views == null || video.views! < 500) {
      final views = homeViewModel.addRandomViewsToVideo(video.id!);
      video.views = views;
    }

    final videoPlayModel =
    Provider.of<VideoPlayViewModel>(context, listen: false);
    int statusCode = 0;

    return GestureDetector(
      onTap: () => statusCode != 403
          ? videoPlayModel.playVideoFromAnyScreen(context, video: video, channel: channel)
          : null,
      child: SizedBox(
        width: 200.0,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(5.0),
              child: CachedNetworkImage(
                imageUrl: AWSPath.thumbnailFromVideoData(video),
                fit: BoxFit.cover,
                width: 200.0,
                height: 120.0,
                placeholder: (context, url) => Container(
                  color: MyColors.lightGreyColor,
                ),
                errorWidget: (context, url, error) {
                  if (error is Exception) {
                    if (error.toString().contains('403')) {
                      statusCode = 403;
                      // Show generic image error icon instead of "video deleted" text
                      return Container(
                        color: MyColors.lightGreyColor,
                        child: Center(child: Icon(Icons.image_not_supported, color: Colors.grey[600], size: 40)),
                      );
                    }
                  }
                  // For other errors, show broken image icon
                  return Container(
                    color: MyColors.lightGreyColor,
                    child: Center(child: Icon(Icons.broken_image, color: Colors.grey[600], size: 40)),
                  );
                },
              ),
            ),
            SizedBox(height: 13.0),
            Container(
              height: 34.0, // Adjust this height as needed
              child: Align(
                alignment: Alignment.topLeft,
                child: Text(
                  video.videoTitle,
                  style: TextStyle(
                      fontWeight: FontWeight.bold, fontSize: 12.0),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ),
            SizedBox(height: 8.0),
            Row(
              children: [
                Expanded(
                  child: Text(
                    video.channelName,
                    style: TextStyle(color: MyColors.greyColor, fontSize: 11.0),
                    overflow: TextOverflow.ellipsis,
                    maxLines: 1,
                  ),
                ),
                SizedBox(width: 4.0),
                Text(
                  "Views ${video.views}",
                  style: TextStyle(color: MyColors.greyColor, fontSize: 11.0),
                  overflow: TextOverflow.ellipsis,
                  maxLines: 1,
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
