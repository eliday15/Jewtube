import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_owner_view_model.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:provider/provider.dart';

import '../../generated/l10n.dart';

class MyChannelDialogBox extends StatefulWidget {
  final Function(Channel) onChannelSelection;
  const MyChannelDialogBox({required this.onChannelSelection, Key? key})
      : super(key: key);

  @override
  _MyChannelDialogBoxState createState() => _MyChannelDialogBoxState();
}

class _MyChannelDialogBoxState extends State<MyChannelDialogBox> {
  @override
  Widget build(BuildContext context) {
    return Dialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: contentBox(context),
    );
  }

  contentBox(context) {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(10.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(height: 10.0),
            Text(
              'SELECT CHANNEL',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 10.0),
            Consumer<ChannelOwnerViewModel>(
              builder: (context, channelVM, child) {
                List<Channel>? channelsList = channelVM.userChannelsList;
                if (channelsList == null) {
                  channelVM.loadUserChannelList(context);
                  return Center(child: spinkitcircle);
                }
                if (channelsList.length == 0) {
                  return Center(child: Text(S.of(context).no_channel_created_yet));
                }
                return Center(
                  child: StatefulBuilder(
                    builder: (BuildContext context, StateSetter setState) {
                      return channelListView(channelsList);
                    },
                  ),
                );
              },
            ),
          ],
        ),
      ),
    );
  }

  channelListView(List<Channel> channelsList) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: channelsList
          .map((channel) => InkWell(
                onTap: () => widget.onChannelSelection(channel),
                child: Padding(
                  padding: const EdgeInsets.all(10.0),
                  child: Row(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(200.0),
                        child: Container(
                          width: 60,
                          height: 60,
                          child: CachedNetworkImage(
                            fit: BoxFit.cover,
                            memCacheHeight: 200,
                            memCacheWidth: 200,
                            imageUrl: AWSPath.channelAvatarURL(channel.id),
                          ),
                        ),
                      ),
                      SizedBox(width: 10.0),
                      Flexible(
                        child: Text(channel.channelName,
                            overflow: TextOverflow.ellipsis),
                      ),
                    ],
                  ),
                ),
              ))
          .toList(),
    );
  }
}
