import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';

class ChannelsListTile extends StatelessWidget {
  final Channel channel;
  const ChannelsListTile({required this.channel, Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    // int statusCode = 0;
    return SizedBox(
      width: 100.0,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          FadeInNetworkImageView(
              url: AWSPath.channelAvatarURL(
                channel.id,
                avatarUrl: channel.profileurl,
              ),
              radius: 60.0),
          SizedBox(height: 10.0),
          Text(
            channel.channelName,
            textAlign: TextAlign.center,
            style: TextStyle(
              // color: Theme.of(context).buttonColor,
              color: Theme.of(context).colorScheme.secondary,
              fontWeight: FontWeight.w600,
            ),
            overflow: TextOverflow.ellipsis,
            maxLines: 2,
          ),
        ],
      ),
    );
  }
}
