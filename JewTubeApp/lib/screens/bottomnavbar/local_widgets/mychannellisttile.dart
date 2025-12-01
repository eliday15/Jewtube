import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';

class ChannelListView extends StatelessWidget {
  final List<Channel> channellist;
  final Function(Channel) onDelete;
  const ChannelListView({
    required this.channellist,
    required this.onDelete,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return ListView.builder(
        itemCount: channellist.length,
        shrinkWrap: true,
        physics: NeverScrollableScrollPhysics(),
        itemBuilder: (context, index) {
          Channel channel = channellist[index];
          return ListTile(
            leading: CachedNetworkImage(
              imageUrl: AWSPath.channelAvatarURL(
                channel.id,
                avatarUrl: channel.profileurl,
              ),
              imageBuilder: (context, imageProvider) {
                return Container(
                  height: 45.0,
                  width: 45.0,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    image: DecorationImage(
                        image: imageProvider, fit: BoxFit.cover),
                  ),
                );
              },
              fit: BoxFit.cover,
              // width: 110.0,
              // height: 160.0,
              placeholder: (context, url) => Container(
                height: 45.0,
                width: 45.0,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: MyColors.lightGreyColor,
                ),
                // child:
                //     // Center(child: spinkitcircle),
                //     Center(
                //         child: Column(
                //   mainAxisAlignment: MainAxisAlignment.center,
                //   children: [
                //     Icon(Icons.image, color: Colors.red, size: 14),
                //     Text(
                //       'Loading...',
                //       style:
                //           TextStyle(fontSize: 8.0, color: MyColors.greyColor),
                //     ),
                //   ],
                // )),
              ),
            ),
            trailing: IconButton(
              icon: Icon(Icons.delete, color: Colors.red),
              onPressed: () => onDelete(channel),
            ),
            title: Text(channel.channelName),
            onTap: () {
              // print(channel.channelName);
              // scaffoldKey.currentState.openEndDrawer();
              // Resources.navigationKey.currentState.pushNamed(
              //     '/channel_page',
              //     arguments: channel.channelID);
            },
          );
        });
  }
}
