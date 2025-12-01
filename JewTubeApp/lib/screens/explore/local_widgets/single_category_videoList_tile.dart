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

class SingleCategoryVideoListTile extends StatelessWidget {
  final Video video;
  final Channel channel;
  const SingleCategoryVideoListTile({required this.video, required this.channel, Key? key})
      : super(key: key);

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
    
    var width = MediaQuery.of(context).size.width;
    return GestureDetector(
      onTap: () => statusCode != 403
          ? videoPlayModel.playVideoFromAnyScreen(context, video: video, channel: channel)
          : null,
      child: SizedBox(
        width: 185.0,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(8.0),
              child: AspectRatio(
                aspectRatio: 16 / 9,
                child: CachedNetworkImage(
                  imageUrl: AWSPath.thumbnailFromVideoData(video),
                  fit: BoxFit.cover,
                  width: width,
                  height: 180.0,
                  errorWidget: (context, url, error) {
                    // Show generic image error icon for all errors (including 403)
                    if (error is Exception) {
                      if (error.toString().contains('403')) {
                        return Container(
                          color: MyColors.lightGreyColor,
                          child: Center(child: Icon(Icons.image_not_supported, color: Colors.grey[600], size: 50)),
                        );
                      }
                    }
                    // For other errors, show broken image icon
                    return Container(
                      color: MyColors.lightGreyColor,
                      child: Center(child: Icon(Icons.broken_image, color: Colors.grey[600], size: 50)),
                    );
                  },
                ),
              ),
            ),
            SizedBox(height: 5.0),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Flexible(
                  child: Text(
                    video.videoTitle,
                    style:
                        TextStyle(fontWeight: FontWeight.bold, fontSize: 13.0),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            Row(
              children: [
                Padding(
                  padding: const EdgeInsets.only(right: 20.0),
                  child: Text(
                    video.channelName,
                    style: TextStyle(color: MyColors.greyColor),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Spacer(),
                Padding(
                  padding: const EdgeInsets.only(right: 20.0),
                  child: Text(
                    "Views: ${video.views}",
                    style: TextStyle(color: MyColors.greyColor),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            )
          ],
        ),
      ),
    );
  }
}
