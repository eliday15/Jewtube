import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';

class ChannelListTile extends StatelessWidget {
  final Channel channel;
  final void Function()? onTap;
  const ChannelListTile({required this.channel, required this.onTap, Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        // color: Colors.white,
        child: Padding(
          padding: EdgeInsets.symmetric(horizontal: 24.0, vertical: 8.0),
          child: Row(
            children: [
              //DP with Verified badge
              Stack(
                clipBehavior: Clip.none,
                children: [
                  CircleAvatar(
                    maxRadius: 25,
                    child: ClipOval(
                      child: CachedNetworkImage(
                        imageUrl: AWSPath.channelAvatarURL(
                          channel.id,
                          avatarUrl: channel.profileurl,
                        ),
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
                child: Text(
                  channel.channelName,
                  style: TextStyle(fontWeight: FontWeight.bold),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),

              // channel status
              Container(
                decoration: BoxDecoration(
                  color: MyColors.statusColor(channel.status).withOpacity(0.2),
                  borderRadius: BorderRadius.circular(8.0),
                ),
                padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 8),
                child: Text(
                  reviewStatusToSpaceString(channel.status),
                  style: TextStyle(
                    color: MyColors.statusColor(channel.status),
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
        ),
      ),
    );
  }
}
