import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/comment.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';

import '../../../core/enum/channel_status.dart';

class CommentListTile extends StatelessWidget {
  final Comment comment;
  final String profileUrl;
  final String userName;
  final String videoThumbnail;
  final String channelId;
  final String videoTitle;
  final void Function()? onTap;
  const CommentListTile({
    required this.comment,
    required this.profileUrl,
    required this.userName,
    required this.videoThumbnail,
    required this.channelId,
    required this.videoTitle,
    required this.onTap,
    Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        // color: Colors.white,
        child: Padding(
          padding: EdgeInsets.symmetric(horizontal: 24.0, vertical: 8.0),
          child: Column(
            children: [
              Row(
                children: [
                  //DP with Verified badge
                  Stack(
                    clipBehavior: Clip.none,
                    children: [
                      CircleAvatar(
                        maxRadius: 25,
                        child: ClipOval(
                          child: CachedNetworkImage(
                            imageUrl: profileUrl,
                            height: double.infinity,
                            width: double.infinity,
                            fit: BoxFit.cover,
                            placeholder: (context, url) => Container(
                              height: 138,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: MyColors.lightGreyColor,
                              ),
                            ),
                            errorWidget: (context, url, error) => Container(
                              height: 138,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: MyColors.lightGreyColor,
                              ),
                              child: Center(
                                child: Icon(Icons.person, color: Colors.red),
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                  SizedBox(width: 15.0),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          "Comment: ${comment.comment}",
                          style: TextStyle(fontWeight: FontWeight.bold),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        SizedBox(height: 5.0),
                        Text(
                          "User: $userName",
                          style: TextStyle(color: Colors.grey),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),

                  // comment status
                  Container(
                    decoration: BoxDecoration(
                      color: MyColors.statusColor(comment.status).withOpacity(0.2),
                      borderRadius: BorderRadius.circular(8.0),
                    ),
                    padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 8),
                    child: Text(
                      reviewStatusToSpaceString(comment.status),
                      style: TextStyle(
                        color: MyColors.statusColor(comment.status),
                        fontSize: 12,
                      ),
                    ),
                  ),
                  SizedBox(width: 8.0),
                  Icon(
                    Icons.keyboard_arrow_down,
                    color: Colors.grey,
                  )
                ],
              ),
              SizedBox(height: 8.0),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      "Video: $videoTitle",
                      style: TextStyle(color: Colors.grey),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
              SizedBox(height: 8.0),
              /*Row(
                mainAxisAlignment: MainAxisAlignment.start,
                children: [
                  Image.network(
                    AWSPath.thumbnailFromThumbnailUrl(videoThumbnail, channelId),
                    height: 100,
                    width: 200,
                    fit: BoxFit.cover,
                  )
                ],
              ),*/
            ],
          ),
        ),
      ),
    );
  }
}
